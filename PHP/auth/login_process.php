<?php
/**
 * Handles the Sign In form (POST from barangay_login.php).
 *
 * Checks, in order:
 *  1. POST only
 *  2. CSRF token
 *  3. Both fields filled; input must be plain text
 *  4. IP block      — too many failed logins from this IP (any username)
 *  5. Account lock  — too many failed logins for this username
 *  6. Format        — impossible usernames/passwords fail without a DB lookup
 *  7. Password      — verified against the hash (constant-time, even for unknown users)
 *  8. Status        — only ACTIVE accounts may sign in
 *  9. Success       — new session ID, new CSRF token, session timers, audit log
 *
 * The same "Invalid username or password." is shown whether the username
 * or the password is wrong, so attackers can't discover which usernames exist.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/validation.php';

const LOGIN_PAGE = '../barangay_login.php';

/** A valid bcrypt hash of a random string: used when the username doesn't exist,
 *  so the response takes the same time either way (no username discovery by timing). */
const DUMMY_HASH = '$2y$10$y3SO8rcMwugziVwyMSBeF.S9yki2HAy5RnLZmVLtiT82JAAKtVbqi';

function back_to_login(string $message): never
{
    flash('error', $message);
    redirect(LOGIN_PAGE);
}

function minutes_text(int $seconds): string
{
    $m = max(1, (int)ceil($seconds / 60));
    return $m . ' minute' . ($m === 1 ? '' : 's');
}

/** Failed logins for a username since its last success, within the lock window. */
function account_fail_state(string $username): array
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) AS fails,
                GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), MAX(created_at) + INTERVAL ? MINUTE)) AS wait_seconds
           FROM activity_logs
          WHERE action = \'LOGIN_FAILED\'
            AND username = ?
            AND created_at > NOW() - INTERVAL ? MINUTE
            AND created_at > COALESCE(
                  (SELECT MAX(created_at) FROM activity_logs WHERE action = \'LOGIN_SUCCESS\' AND username = ?),
                  \'1970-01-01\')'
    );
    $stmt->execute([LOGIN_LOCK_MINUTES, $username, LOGIN_LOCK_MINUTES, $username]);
    $row = $stmt->fetch();
    return ['fails' => (int)$row['fails'], 'wait' => (int)$row['wait_seconds']];
}

/** Failed logins from this IP within the lock window. */
function ip_fail_state(): array
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) AS fails,
                GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), MAX(created_at) + INTERVAL ? MINUTE)) AS wait_seconds
           FROM activity_logs
          WHERE action = \'LOGIN_FAILED\' AND ip_address = ?
            AND created_at > NOW() - INTERVAL ? MINUTE'
    );
    $stmt->execute([LOGIN_LOCK_MINUTES, client_ip(), LOGIN_LOCK_MINUTES]);
    $row = $stmt->fetch();
    return ['fails' => (int)$row['fails'], 'wait' => (int)$row['wait_seconds']];
}

// 1. POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(LOGIN_PAGE);
}

// 2. CSRF
if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    back_to_login('Your session expired. Please try again.');
}

// 3. Input (non-string values such as username[]=x become '')
$username = post_str('username', 100);   // case is kept; the lookup itself is case-insensitive
$password = post_raw('password', 200);
$remember = ($_POST['remember'] ?? '') === 'on';

flash('old_username', is_plausible_username($username) ? $username : '');

if ($username === '' || $password === '') {
    back_to_login('Please enter your username and password.');
}
if ($spaceError = validate_spacing($username, 'username')) {
    back_to_login($spaceError);
}
if (preg_match('/\s/u', $username)) {
    back_to_login('Username cannot contain spaces.');
}

try {
    // 4. IP block
    $ip = ip_fail_state();
    if ($ip['fails'] >= LOGIN_MAX_FAILS_PER_IP) {
        log_activity('LOGIN_BLOCKED_IP', null, $username, 'Too many failures from IP');
        back_to_login('Too many failed sign-in attempts from this network. Try again in ' . minutes_text($ip['wait']) . '.');
    }

    // 5. Account lock (checked BEFORE the password, so even the right password waits)
    $acct = account_fail_state($username);
    if ($acct['fails'] >= LOGIN_MAX_FAILS_PER_ACCOUNT) {
        log_activity('LOGIN_LOCKED', null, $username, 'Attempt while locked');
        back_to_login('This account is temporarily locked after too many failed attempts. Try again in '
            . minutes_text($acct['wait']) . '.');
    }

    // 6 + 7. Format check, then password check
    $user = null;
    $formatOk = is_plausible_username($username) && mb_strlen($password) <= PASSWORD_MAX;

    if ($formatOk) {
        $stmt = db()->prepare(
            'SELECT id, username, password_hash, full_name, position, role, status
               FROM users WHERE username = ? LIMIT 1'
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch() ?: null;
    }

    $hash  = $user['password_hash'] ?? DUMMY_HASH;
    $valid = password_verify($password, $hash) && $user !== null && $formatOk;

    if (!$valid) {
        log_activity('LOGIN_FAILED', $user ? (int)$user['id'] : null, $username,
            $formatOk ? 'Invalid credentials' : 'Invalid format');

        $left = LOGIN_MAX_FAILS_PER_ACCOUNT - ($acct['fails'] + 1);
        if ($left <= 0) {
            back_to_login('Invalid username or password. This account is now locked for '
                . LOGIN_LOCK_MINUTES . ' minutes.');
        }
        if ($left <= 2) {
            back_to_login('Invalid username or password. ' . $left . ' attempt' . ($left === 1 ? '' : 's')
                . ' left before the account is locked for ' . LOGIN_LOCK_MINUTES . ' minutes.');
        }
        back_to_login('Invalid username or password.');
    }
} catch (PDOException $ex) {
    error_log('Login DB error: ' . $ex->getMessage());
    back_to_login('The system is unavailable right now. Please try again later.');
}

// 8. Status (only revealed after the correct password)
if ($user['status'] !== 'active') {
    log_activity('LOGIN_BLOCKED', (int)$user['id'], $user['username'], 'Status: ' . $user['status']);
    back_to_login($user['status'] === 'pending'
        ? 'Your account is waiting for approval by the barangay administrator.'
        : 'Your account has been disabled. Please contact the barangay administrator.');
}

// Upgrade old hashes automatically when PHP's default algorithm changes
if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
}

// 9. Success
session_regenerate_id(true);                         // stops session fixation
unset($_SESSION['flash'], $_SESSION['form_state']);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // fresh CSRF token for the signed-in session

$_SESSION['user_id']       = (int)$user['id'];
$_SESSION['username']      = $user['username'];
$_SESSION['full_name']     = $user['full_name'];
$_SESSION['role']          = $user['role'];
$_SESSION['position']      = $user['position'];
$_SESSION['login_at']      = time();
$_SESSION['last_activity'] = time();

// "Remember me" — remember only the USERNAME on this device for 30 days
$cookie = ['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])];
if ($remember) {
    setcookie('brgy_remember_user', $user['username'], $cookie + ['expires' => time() + 60 * 60 * 24 * 30]);
} else {
    setcookie('brgy_remember_user', '', $cookie + ['expires' => time() - 3600]);
}

db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
log_activity('LOGIN_SUCCESS', (int)$user['id'], $user['username']);

redirect(home_url($user['role']));   // each role has its own home page
