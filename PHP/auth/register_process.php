<?php
/**
 * Handles the Staff Registration form (POST, multipart, from barangay_registration.php).
 *
 * Order of checks:
 *  A. Request    — POST only, size within limits, CSRF token
 *  B. Anti-bot   — hidden honeypot field, minimum fill time, form age
 *  C. Rate limit — attempts per IP per hour, accounts per IP per day
 *  D. Fields     — every field validated & normalized (see includes/validation.php)
 *  E. Rules      — requested access allowed for the chosen designation
 *  F. Document   — type by content, extension match, size, image dimensions, PDF scripts
 *  G. Database   — username / email / mobile not already used
 *  H. Save       — inside one transaction: lock the designation counter, check the
 *                  designation's account limit, assign the Barangay ID No., insert as PENDING
 *
 * Any failure sends the user back with their typing kept and an error per field.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/staff_id.php';

const FORM_PAGE  = '../barangay_registration.php';
const LOGIN_PAGE = '../barangay_login.php';

function back_to_form(array $old, array $errors, string $message): never
{
    form_state_set('register', $old, $errors);   // passwords are never sent back
    flash('error', $message);
    redirect(FORM_PAGE);
}

/* ============ A. Request ============ */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(FORM_PAGE);
}
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    // PHP drops the whole POST when it is bigger than post_max_size
    flash('error', 'The uploaded file is too large. Maximum is 5 MB.');
    redirect(FORM_PAGE);
}
if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    flash('error', 'Your session expired. Please try again.');
    redirect(FORM_PAGE);
}

/* ============ Read + normalize input ============ */
$raw = [
    'first_name'     => post_str('first_name', 100),
    'middle_name'    => post_str('middle_name', 20),
    'last_name'      => post_str('last_name', 100),
    'suffix'         => post_str('suffix', 10),
    'mobile'         => post_str('mobile', 30),
    'email'          => post_str('email', 200),   // NOT lowercased: capitals are rejected, not fixed
    'position'       => post_str('position', 10),
    'purok'          => post_str('purok', 60),
    'requested_role' => post_str('requested_role', 20),
    'username'       => post_str('username', 50),
];
$password = post_raw('password', 200);
$confirm  = post_raw('confirm_password', 200);
$agreed   = ($_POST['agree'] ?? '') === 'on';
$mobile   = $raw['mobile'];           // numbers only, validated as 09XXXXXXXXX

/* ============ B. Anti-bot ============ */
$honeypot = $_POST['website'] ?? '';
if ($honeypot !== '') {
    // A bot filled the invisible field. Pretend it worked; save nothing.
    log_activity('REGISTER_BOT', null, $raw['username'], 'Honeypot filled');
    flash('success', 'Sign-up submitted! You can sign in once the barangay administrator approves your account.');
    redirect(LOGIN_PAGE);
}

$openedAt = (int)($_SESSION['register_form_at'] ?? 0);
$elapsed  = time() - $openedAt;
if ($openedAt === 0 || $elapsed > REGISTER_FORM_MAX_AGE_HOURS * 3600) {
    back_to_form($raw, [], 'The form expired. Please review your details and submit again.');
}
if ($elapsed < REGISTER_MIN_FILL_SECONDS) {
    log_activity('REGISTER_BOT', null, $raw['username'], "Submitted after {$elapsed}s");
    back_to_form($raw, [], 'That was too fast. Please review your details and submit again.');
}

/* ============ C. Rate limits ============ */
try {
    if (count_ip_actions(['REGISTER_SUBMITTED', 'REGISTER_REJECTED', 'REGISTER_BOT'], 60) >= REGISTER_MAX_ATTEMPTS_PER_IP_HOUR) {
        log_activity('REGISTER_THROTTLED', null, $raw['username'], 'Hourly attempt limit');
        back_to_form($raw, [], 'Too many sign-up attempts from this network. Please try again in an hour.');
    }
    if (count_ip_actions(['REGISTER_SUBMITTED'], 1440) >= REGISTER_MAX_SUCCESS_PER_IP_DAY) {
        log_activity('REGISTER_THROTTLED', null, $raw['username'], 'Daily account limit');
        back_to_form($raw, [], 'The maximum number of sign-ups from this network today has been reached. Please try again tomorrow or visit the barangay hall.');
    }
} catch (PDOException $ex) {
    error_log('Register rate-limit error: ' . $ex->getMessage());
    back_to_form($raw, [], 'The system is unavailable right now. Please try again later.');
}

/* ============ D. Field validation ============ */
$errors = [];
$set = function (string $key, ?string $msg) use (&$errors): void {
    if ($msg !== null && !isset($errors[$key])) {
        $errors[$key] = $msg;
    }
};

$set('first_name',  validate_first_name($raw['first_name']));
$set('middle_name', validate_middle_initial($raw['middle_name']));
$set('last_name',   validate_last_name($raw['last_name']));

if ($raw['suffix'] !== '') {
    $set('suffix', validate_choice($raw['suffix'], NAME_SUFFIXES, '', 'Please select a suffix from the list.'));
}

$set('mobile', validate_mobile($raw['mobile']));
$set('email',  validate_email_address($raw['email']));

$set('position', validate_choice($raw['position'], array_keys(STAFF_POSITIONS),
    'Please select your position.', 'Please select a position from the list.'));
$set('purok', validate_choice($raw['purok'], PUROKS,
    'Please select your assigned purok or area.', 'Please select a purok from the list.'));
$set('requested_role', validate_choice($raw['requested_role'], array_keys(ACCESS_LEVELS),
    'Please select the access you need.', 'Please select an access level from the list.'));

$set('username', validate_username($raw['username']));

$emailName = strstr($raw['email'], '@', true) ?: '';
$set('password', validate_password($password, [
    $raw['username'], $raw['first_name'], $raw['middle_name'], $raw['last_name'], $emailName,
]));

if ($confirm === '') {
    $set('confirm_password', 'Please re-type your password.');
} elseif (!hash_equals($password, $confirm)) {
    $set('confirm_password', 'Passwords do not match.');
}

if (!$agreed) {
    $set('agree', 'You must agree before submitting.');
}

/* ============ E. Access vs designation ============ */
if (!isset($errors['position']) && !isset($errors['requested_role'])
    && isset(STAFF_POSITIONS[$raw['position']], ACCESS_LEVELS[$raw['requested_role']])
    && !in_array($raw['position'], ACCESS_ALLOWED_POSITIONS[$raw['requested_role']] ?? [], true)) {
    $allowed = array_map(fn($c) => STAFF_POSITIONS[$c], ACCESS_ALLOWED_POSITIONS[$raw['requested_role']]);
    $set('requested_role', '“' . ACCESS_LEVELS[$raw['requested_role']] . '” access can only be requested by: '
        . implode(', ', $allowed) . '.');
}

/* ============ F. Document ============ */
$file = $_FILES['id_document'] ?? null;
[$docError, $docExt] = validate_staff_document(is_array($file) ? $file : null);
$set('id_document', $docError);

/* ============ G. Already used? (only when everything else passed) ============ */
if (!$errors) {
    try {
        $stmt = db()->prepare('SELECT username, email, mobile FROM users WHERE username = ? OR email = ? OR mobile = ?');
        $stmt->execute([$raw['username'], $raw['email'], $mobile]);
        foreach ($stmt->fetchAll() as $row) {
            if (strcasecmp((string)$row['username'], $raw['username']) === 0) $set('username', 'This username is already taken.');
            if (strcasecmp((string)$row['email'], $raw['email']) === 0)       $set('email', 'This email is already registered.');
            if ((string)$row['mobile'] === $mobile)                            $set('mobile', 'This mobile number is already registered.');
        }
    } catch (PDOException $ex) {
        error_log('Register lookup error: ' . $ex->getMessage());
        back_to_form($raw, [], 'The system is unavailable right now. Please try again later.');
    }
}

if ($errors) {
    if (!isset($errors['id_document']) && is_array($file) && ($file['error'] ?? 1) === UPLOAD_ERR_OK) {
        $errors['id_document'] = 'Please choose your file again.';   // browsers can't keep it
    }
    log_activity('REGISTER_REJECTED', null, $raw['username'], 'Fields: ' . implode(',', array_keys($errors)));
    back_to_form($raw, $errors, 'Please check the highlighted fields.');
}

/* ============ H. Save ============ */
if (!is_dir(STAFF_DOC_DIR) && !mkdir(STAFF_DOC_DIR, 0750, true)) {
    error_log('Cannot create upload dir ' . STAFF_DOC_DIR);
    back_to_form($raw, [], 'The system is unavailable right now. Please try again later.');
}
$docName = bin2hex(random_bytes(16)) . '.' . $docExt;   // random name, never the user's file name
$docPath = STAFF_DOC_DIR . '/' . $docName;
if (!move_uploaded_file($file['tmp_name'], $docPath)) {
    back_to_form($raw, ['id_document' => 'The upload failed. Please try again.'], 'Please check the highlighted fields.');
}

$fullName = implode(' ', array_filter([
    $raw['first_name'], $raw['middle_name'], $raw['last_name'], $raw['suffix'],
], fn($p) => $p !== ''));

$pdo = db();
try {
    $pdo->beginTransaction();

    // Locks this designation's counter row: registrations for the same
    // designation now run one at a time, so the limit check below is exact.
    $staffId = reserve_staff_id($pdo, $raw['position']);

    if (isset(POSITION_LIMITS[$raw['position']])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE position_code = ? AND status IN ('pending','active')");
        $stmt->execute([$raw['position']]);
        if ((int)$stmt->fetchColumn() >= POSITION_LIMITS[$raw['position']]) {
            $pdo->rollBack();
            @unlink($docPath);
            log_activity('REGISTER_REJECTED', null, $raw['username'], 'Position limit: ' . $raw['position']);
            $limit = POSITION_LIMITS[$raw['position']];
            back_to_form($raw, [
                'position'    => STAFF_POSITIONS[$raw['position']] . ' already has the maximum of ' . $limit
                               . ' account' . ($limit === 1 ? '' : 's') . '. Contact the barangay administrator if this is a mistake.',
                'id_document' => 'Please choose your file again.',
            ], 'Please check the highlighted fields.');
        }
    }

    $stmt = $pdo->prepare(
        'INSERT INTO users
            (username, staff_id, password_hash, full_name, first_name, middle_name, last_name, suffix,
             position, position_code, purok, email, mobile, id_document_path,
             role, requested_role, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'staff\', ?, \'pending\')'
    );
    $stmt->execute([
        $raw['username'],
        $staffId,
        password_hash($password, PASSWORD_DEFAULT),
        $fullName,
        $raw['first_name'],
        $raw['middle_name'] !== '' ? $raw['middle_name'] : null,
        $raw['last_name'],
        $raw['suffix'] !== '' ? $raw['suffix'] : null,
        STAFF_POSITIONS[$raw['position']],
        $raw['position'],
        $raw['purok'],
        $raw['email'],
        $mobile,                       // 09XXXXXXXXX
        $docName,
        $raw['requested_role'],
    ]);
    $newId = (int)$pdo->lastInsertId();

    $pdo->commit();
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();              // the ID number is not used up
    }
    @unlink($docPath);                 // don't keep files of failed registrations

    if ($ex->getCode() === '23000') {  // duplicate key: taken a moment ago
        back_to_form($raw, [
            'username'    => 'This username, email or mobile number is already registered.',
            'id_document' => 'Please choose your file again.',
        ], 'Please check the highlighted fields.');
    }
    error_log('Register insert error: ' . $ex->getMessage());
    back_to_form($raw, [], 'The system is unavailable right now. Please try again later.');
}

unset($_SESSION['register_form_at']);
log_activity('REGISTER_SUBMITTED', $newId, $raw['username'],
    $staffId . ' · ' . $raw['position'] . ' · requested ' . $raw['requested_role']);

flash('old_username', $raw['username']);
flash('success', 'Sign-up submitted! Your Barangay ID No. is ' . $staffId
    . '. You can sign in once the barangay administrator approves your account.');
redirect(LOGIN_PAGE);
