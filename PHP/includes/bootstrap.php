<?php
/**
 * Loaded at the top of every PHP page.
 * Starts a hardened session, sends security headers, and provides shared helpers.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/options.php';
require_once __DIR__ . '/../config/security.php';

date_default_timezone_set(APP_TIMEZONE);

/* On the live site never show PHP errors to visitors (they reveal file paths and SQL); log them instead */
if (!in_array($_SERVER['SERVER_NAME'] ?? 'localhost', ['localhost', '127.0.0.1', '::1'], true)) {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}            // Philippine time for every date shown/saved by PHP

/* ---------------- Security headers (every response) ---------------- */
header('X-Frame-Options: DENY');                     // no embedding in other sites (clickjacking)
header('X-Content-Type-Options: nosniff');           // browser must trust our Content-Type
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

/* ---------------- Session ---------------- */
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');         // reject session IDs the server didn't create
    ini_set('session.use_only_cookies', '1');        // never accept ?PHPSESSID= in URLs
    ini_set('session.gc_maxlifetime', (string)(SESSION_ABSOLUTE_HOURS * 3600));
    session_set_cookie_params([
        'lifetime' => 0,          // until the browser closes
        'path'     => '/',
        'httponly' => true,       // JavaScript cannot read the session cookie
        'samesite' => 'Lax',      // not sent on cross-site POSTs
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_name('BRGY_SESSID');
    session_start();
}

/** Escape output for HTML. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Redirect and stop. */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/** Visitor IP. Only REMOTE_ADDR is used — X-Forwarded-For can be faked by anyone. */
function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/** One-time messages carried across a redirect. */
function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

/**
 * Keep a form's typed values and per-field errors across a redirect
 * (Post → Redirect → Get), so the user doesn't retype everything.
 */
function form_state_set(string $form, array $old, array $errors): void
{
    $_SESSION['form_state'][$form] = ['old' => $old, 'errors' => $errors];
}

function form_state_pull(string $form): array
{
    $state = $_SESSION['form_state'][$form] ?? ['old' => [], 'errors' => []];
    unset($_SESSION['form_state'][$form]);
    return $state;
}

/** CSRF token: one per session, embedded in every form. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(mixed $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Write a row to the audit trail. Never breaks the request if logging fails. */
function log_activity(string $action, ?int $userId = null, ?string $username = null, ?string $details = null): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO activity_logs (user_id, username, action, details, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $username !== null ? mb_substr($username, 0, 50) : null,
            $action,
            $details !== null ? mb_substr($details, 0, 255) : null,
            client_ip(),
            mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable $ex) {
        error_log('Activity log failed: ' . $ex->getMessage());
    }
}

/** Sign the current user out completely (used by logout and by timeouts). */
function end_session(): void
{
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $p['path'],
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $p['secure'],
    ]);
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Put at the top of every protected page.
 * Signs the user out if the session is idle too long, too old,
 * or the account was disabled/deleted while they were signed in.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        flash('error', 'Please sign in to continue.');
        redirect(url('PHP/barangay_login.php'));
    }

    $now    = time();
    $reason = null;

    if ($now - (int)($_SESSION['last_activity'] ?? $now) > SESSION_IDLE_MINUTES * 60) {
        $reason = 'You were signed out after ' . SESSION_IDLE_MINUTES . ' minutes of inactivity.';
    } elseif ($now - (int)($_SESSION['login_at'] ?? $now) > SESSION_ABSOLUTE_HOURS * 3600) {
        $reason = 'Your session has expired. Please sign in again.';
    } else {
        // Re-read the account on every page: a disabled account or a changed role takes effect immediately
        $stmt = db()->prepare('SELECT status, role, full_name, position FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $acct = $stmt->fetch();
        if (!$acct || $acct['status'] !== 'active') {
            $reason = 'Your account is no longer active. Please contact the barangay administrator.';
        } else {
            $_SESSION['role']      = $acct['role'];
            $_SESSION['full_name'] = $acct['full_name'];
            $_SESSION['position']  = $acct['position'];
        }
    }

    if ($reason !== null) {
        log_activity('SESSION_ENDED', (int)$_SESSION['user_id'], $_SESSION['username'] ?? null, $reason);
        end_session();
        flash('error', $reason);
        redirect(url('PHP/barangay_login.php'));
    }

    $_SESSION['last_activity'] = $now;
}

/**
 * Relative URL to any project file, correct from whichever folder the current page is in
 * (PHP/, PHP/superadmin/, ...). Example: url('PHP/barangay_login.php').
 */
function url(string $path): string
{
    static $prefix = null;
    if ($prefix === null) {
        $root = str_replace('\\', '/', (string)realpath(__DIR__ . '/../..'));
        $dir  = str_replace('\\', '/', dirname((string)realpath($_SERVER['SCRIPT_FILENAME'] ?? '')));
        $rel  = trim(substr($dir, strlen($root)), '/');
        $prefix = $rel === '' ? '' : str_repeat('../', substr_count($rel, '/') + 1);
    }
    return $prefix . ltrim($path, '/');
}

/** URL of a CSS/JS/image file with its last-modified time, so browsers fetch the new copy after every change. */
function asset(string $path): string
{
    $file = __DIR__ . '/../../' . $path;
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Where each role lands after signing in. */
function home_url(?string $role = null): string
{
    return match ($role ?? ($_SESSION['role'] ?? '')) {
        'superadmin' => url('PHP/superadmin/dashboard.php'),
        default      => url('PHP/staff/dashboard.php'),   // admin, captain, secretary, staff
    };
}

/** Put after require_login() on pages that only some roles may open. */
function require_role(string ...$roles): void
{
    require_login();
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        log_activity('ACCESS_DENIED', (int)$_SESSION['user_id'], $_SESSION['username'] ?? null,
            substr('Page: ' . ($_SERVER['SCRIPT_NAME'] ?? ''), 0, 255));
        http_response_code(403);
        flash('error', 'You do not have permission to open that page.');
        redirect(home_url());
    }
}

/** Initials for avatars: "Ana Lim" → "AL", "Jessa Mae S. Dela Cruz" → "JC" (middle initials skipped). */
function initials(string $name): string
{
    $words = array_values(array_filter(
        preg_split('/\s+/u', trim($name)) ?: [],
        fn ($w) => !preg_match('/^(?:\p{L}\.?){1,3}$/u', $w) || !str_contains($w, '.') && mb_strlen($w) > 1
    ));
    if (!$words) {
        return '?';
    }
    $first = mb_substr($words[0], 0, 1);
    $last  = count($words) > 1 ? mb_substr(end($words), 0, 1) : '';
    return mb_strtoupper($first . $last);
}
