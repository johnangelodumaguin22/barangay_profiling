<?php
/**
 * Server-side validators.
 *
 * Every validate_*() function returns NULL when the value is OK,
 * or a user-facing error message when it is not.
 * normalize_*() functions clean a value before it is checked and saved.
 *
 * The browser (JS) repeats the format rules for convenience,
 * but ONLY these functions decide what gets saved.
 */

require_once __DIR__ . '/../config/security.php';

/* =========================================================
   Reading input safely
   ========================================================= */

/**
 * Read a POST value as a plain string.
 * Arrays (name[]=x), missing values and non-strings become ''.
 * Removes invisible control characters. Spaces at the END are removed;
 * spaces at the START and double spaces are kept so validate_spacing() can reject them.
 */
function post_str(string $key, int $hardMax = 500): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    if (!mb_check_encoding($v, 'UTF-8')) {
        return '';
    }
    $v = rtrim($v);
    return mb_substr($v, 0, $hardMax);   // never process megabytes of text
}

/** Raw (untrimmed) string for passwords — spaces are significant and checked separately. */
function post_raw(string $key, int $hardMax = 200): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) {
        return '';
    }
    return mb_substr($v, 0, $hardMax);
}

/**
 * Applies to ALL text inputs:
 *  - must not start with a space
 *  - must not contain two or more spaces in a row
 */
function validate_spacing(string $value, string $label): ?string
{
    if ($value !== '' && preg_match('/^\s/u', $value)) {
        return ucfirst($label) . ' cannot start with a space.';
    }
    if (preg_match('/\s{2,}/u', $value)) {
        return ucfirst($label) . ' cannot contain double spaces.';
    }
    return null;
}

/* =========================================================
   Names
   ========================================================= */

/** Every word (split by space or hyphen) must start with a capital letter. */
/** True if any word with 2+ letters is written in ALL CAPS ("JESSA", "Dela CRUZ", "O'NEIL"). */
function has_all_caps_word(string $value): bool
{
    foreach (preg_split('/[ \-]/u', $value, -1, PREG_SPLIT_NO_EMPTY) as $word) {
        $letters = preg_replace('/[^\p{L}]/u', '', $word);
        if (mb_strlen($letters) >= 2 && !preg_match('/\p{Ll}/u', $letters)) {
            return true;
        }
    }
    return false;
}

function words_capitalized(string $value): bool
{
    foreach (preg_split('/[ \-]/u', $value, -1, PREG_SPLIT_NO_EMPTY) as $word) {
        if (!preg_match('/^\p{Lu}/u', $word)) {
            return false;
        }
    }
    return true;
}

/** First name: letters and single spaces ONLY (no special characters). */
function validate_first_name(string $v): ?string
{
    if ($v === '') {
        return 'Please enter your first name.';
    }
    if ($msg = validate_spacing($v, 'first name')) {
        return $msg;
    }
    $len = mb_strlen($v);
    if ($len < NAME_MIN || $len > NAME_MAX) {
        return 'First name must be ' . NAME_MIN . '–' . NAME_MAX . ' characters.';
    }
    if (preg_match('/\d/u', $v)) {
        return 'First name cannot contain numbers.';
    }
    if (!preg_match('/^\p{L}+(?: \p{L}+)*$/u', $v)) {
        return 'First name can only contain letters and single spaces — no special characters.';
    }
    if (!words_capitalized($v)) {
        return 'Each word in your first name must start with a capital letter (e.g. Jessa Mae).';
    }
    if (has_all_caps_word($v)) {
        return 'All caps is not allowed in your first name (e.g. Jessa Mae).';
    }
    if (preg_match('/(\p{L})\1{2,}/iu', $v)) {
        return 'First name looks invalid (same letter repeated 3+ times).';
    }
    return null;
}

/** Middle initial (optional): capital letter(s), each may be followed by a dot. "S", "S.", "D.C." */
function validate_middle_initial(string $v): ?string
{
    if ($v === '') {
        return null;
    }
    if ($msg = validate_spacing($v, 'middle initial')) {
        return $msg;
    }
    if (preg_match('/\s/u', $v)) {
        return 'Middle initial cannot contain spaces (e.g. S. or D.C.).';
    }
    if (preg_match('/[^\p{L}.]/u', $v)) {
        return 'Only letters and a dot (.) are allowed in the middle initial.';
    }
    if (preg_match('/\p{Ll}/u', $v)) {
        return 'Middle initial must be a capital letter (e.g. S.).';
    }
    if (!preg_match('/^(?:\p{Lu}\.?){1,3}$/u', $v)) {
        return 'Enter your middle initial like S. or D.C. (up to 3 letters).';
    }
    return null;
}

/** Last name: letters, single spaces, hyphen, apostrophe, period ("Dela Cruz", "O'Neil", "Sto. Domingo"). */
function validate_last_name(string $v): ?string
{
    if ($v === '') {
        return 'Please enter your last name.';
    }
    if ($msg = validate_spacing($v, 'last name')) {
        return $msg;
    }
    $len = mb_strlen($v);
    if ($len < NAME_MIN || $len > NAME_MAX) {
        return 'Last name must be ' . NAME_MIN . '–' . NAME_MAX . ' characters.';
    }
    if (preg_match('/\d/u', $v)) {
        return 'Last name cannot contain numbers.';
    }
    if (!preg_match("/^\\p{L}+(?:\\.?[ '\\-]?\\p{L}+)*\\.?$/u", $v)) {
        return 'Last name can only contain letters, single spaces, hyphens (-), apostrophes (\') and periods.';
    }
    if (!words_capitalized($v)) {
        return 'Each word in your last name must start with a capital letter (e.g. Dela Cruz).';
    }
    if (has_all_caps_word($v)) {
        return 'All caps is not allowed in your last name (e.g. Dela Cruz).';
    }
    if (preg_match('/(\p{L})\1{2,}/iu', $v)) {
        return 'Last name looks invalid (same letter repeated 3+ times).';
    }
    return null;
}

/* =========================================================
   Contact
   ========================================================= */

/** Numbers only: 11 digits starting with 09. No spaces, dashes or +63. */
function validate_mobile(string $v): ?string
{
    if ($v === '') {
        return 'Please enter your mobile number.';
    }
    if ($msg = validate_spacing($v, 'mobile number')) {
        return $msg;
    }
    if (!ctype_digit($v)) {
        return 'Mobile number must contain numbers only — no spaces, dashes or +.';
    }
    if (!preg_match('/^09\d{9}$/', $v)) {
        return 'Mobile number must be 11 digits starting with 09 (e.g. 09123456789).';
    }
    if (preg_match('/^09(\d)\1{8}$/', $v)) {
        return 'Please enter your real mobile number.';   // 09000000000, 09111111111…
    }
    return null;
}

function validate_email_address(string $email): ?string
{
    if ($email === '') {
        return 'Please enter your email address.';
    }
    if ($msg = validate_spacing($email, 'email')) {
        return $msg;
    }
    if (preg_match('/\p{Lu}/u', $email)) {
        return 'Email must not contain capital letters (e.g. name@gmail.com).';
    }
    if (mb_strlen($email) > EMAIL_MAX) {
        return 'Email must be ' . EMAIL_MAX . ' characters or fewer.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || !preg_match('/^[a-z0-9._%+\-]+@[a-z0-9\-]+(\.[a-z0-9\-]+)*\.[a-z]{2,}$/', $email)) {
        return 'Please enter a valid email address (e.g. name@gmail.com).';
    }
    $domain = substr(strrchr($email, '@'), 1);
    if (in_array($domain, DISPOSABLE_EMAIL_DOMAINS, true)) {
        return 'Temporary / disposable email addresses are not allowed.';
    }
    return null;
}

/* =========================================================
   Choices
   ========================================================= */

/** Value must be one of the allowed values (strict comparison). */
function validate_choice(string $value, array $allowed, string $emptyMessage, string $badMessage): ?string
{
    if ($value === '') {
        return $emptyMessage;
    }
    return in_array($value, $allowed, true) ? null : $badMessage;
}

/* =========================================================
   Username
   ========================================================= */

/**
 * Format only. Uniqueness is checked against the database separately
 * (case-insensitive: "Jessa.Ocampo1" and "jessa.ocampo1" are the same username).
 */
function validate_username(string $u): ?string
{
    if ($u === '') {
        return 'Please choose a username.';
    }
    if ($msg = validate_spacing($u, 'username')) {
        return $msg;
    }
    if (preg_match('/\s/u', $u)) {
        return 'Username cannot contain spaces.';
    }
    $len = strlen($u);
    if ($len < USERNAME_MIN || $len > USERNAME_MAX) {
        return 'Username must be ' . USERNAME_MIN . '–' . USERNAME_MAX . ' characters.';
    }
    if (!preg_match('/^[A-Za-z0-9._]+$/', $u)) {
        return 'Username can only contain letters, numbers, dot (.) and underscore (_).';
    }
    if (!preg_match('/^[A-Za-z]/', $u)) {
        return 'Username must start with a letter.';
    }
    if (preg_match('/[._]$/', $u)) {
        return 'Username cannot end with a dot (.) or underscore (_).';
    }
    if (preg_match('/[._]{2,}/', $u)) {
        return 'Username cannot have two dots/underscores in a row.';
    }
    if (!preg_match('/[A-Z]/', $u)) {
        return 'Username must have at least one capital letter (e.g. Jessa.Ocampo1).';
    }
    if (!preg_match('/[a-z]/', $u)) {
        return 'Username cannot be all caps — use small letters too (e.g. Jessa.Ocampo1).';
    }
    if (!preg_match('/\d/', $u)) {
        return 'Username must have at least one number (e.g. Jessa.Ocampo1).';
    }
    if (preg_match_all('/[A-Za-z]/', $u) < 3) {
        return 'Username must contain at least 3 letters (e.g. Jessa.Ocampo1).';
    }
    $base = strtolower(preg_replace('/[._\d]/', '', $u) ?? '');
    if (in_array(strtolower($u), RESERVED_USERNAMES, true) || in_array($base, RESERVED_USERNAMES, true)) {
        return 'This username is reserved. Please choose another.';
    }
    return null;
}

/** Shape check used by the LOGIN form (no capital/number rule, so the built-in "admin" can still sign in). */
function is_plausible_username(string $u): bool
{
    return strlen($u) >= 3 && strlen($u) <= USERNAME_MAX && preg_match('/^[A-Za-z0-9._]+$/', $u) === 1;
}

/* =========================================================
   Password
   ========================================================= */

/**
 * @param array $personal  words the password must NOT contain (username, names, email name)
 */
function validate_password(string $pw, array $personal = []): ?string
{
    if ($pw === '') {
        return 'Please create a password.';
    }
    $len = mb_strlen($pw);
    if ($len < PASSWORD_MIN) {
        return 'Password must be at least ' . PASSWORD_MIN . ' characters.';
    }
    if ($len > PASSWORD_MAX) {
        return 'Password must be ' . PASSWORD_MAX . ' characters or fewer.';
    }
    if (preg_match('/\s/u', $pw)) {
        return 'Password cannot contain spaces.';
    }
    $missing = [];
    if (!preg_match('/[A-Z]/', $pw))        $missing[] = 'an uppercase letter';
    if (!preg_match('/[a-z]/', $pw))        $missing[] = 'a lowercase letter';
    if (!preg_match('/\d/', $pw))           $missing[] = 'a number';
    if (!preg_match('/[^A-Za-z0-9]/', $pw)) $missing[] = 'a symbol (e.g. ! @ # $ %)';
    if ($missing) {
        return 'Password needs ' . implode(', ', $missing) . '.';
    }
    if (preg_match('/(.)\1{2,}/u', $pw)) {
        return 'Password cannot repeat the same character 3 times in a row.';
    }
    if (has_sequence($pw)) {
        return 'Password cannot contain easy sequences like 1234, abcd or qwer.';
    }
    if (in_array(mb_strtolower($pw), COMMON_PASSWORDS, true)
        || in_array(password_core_word($pw), COMMON_PASSWORD_WORDS, true)) {
        return 'This password is too common or predictable. Please choose another.';
    }
    $lower = mb_strtolower($pw);
    foreach ($personal as $word) {
        $word = mb_strtolower(trim((string)$word));
        if (mb_strlen($word) >= 3 && str_contains($lower, $word)) {
            return 'Password cannot contain your name, username or email.';
        }
    }
    return null;
}

/** "P@ssw0rd123!" → "password": undo look-alikes, then drop everything that isn't a letter. */
function password_core_word(string $pw): string
{
    $s = mb_strtolower($pw);
    $s = preg_replace('/^[^a-z@$]+|[^a-z]+$/', '', $s) ?? '';   // drop number/symbol prefix & suffix: "!Admin123#" → "admin"
    $s = strtr($s, ['@' => 'a', '4' => 'a', '0' => 'o', '1' => 'i', '!' => 'i',
                    '3' => 'e', '$' => 's', '5' => 's', '7' => 't', '9' => 'g']);
    return preg_replace('/[^a-z]/', '', $s) ?? '';
}

/** True if the password has 4+ consecutive keyboard/alphabet/number steps (1234, dcba, qwer, asdf). */
function has_sequence(string $pw): bool
{
    $lower = strtolower($pw);
    $rows  = ['0123456789', 'abcdefghijklmnopqrstuvwxyz', 'qwertyuiop', 'asdfghjkl', 'zxcvbnm'];
    foreach ($rows as $row) {
        $rev = strrev($row);
        for ($i = 0; $i + 4 <= strlen($row); $i++) {
            if (str_contains($lower, substr($row, $i, 4)) || str_contains($lower, substr($rev, $i, 4))) {
                return true;
            }
        }
    }
    return false;
}

/* =========================================================
   Uploaded document
   ========================================================= */

/**
 * Checks the uploaded proof document.
 * @return array{0: ?string, 1: ?string}  [error message, safe extension to save as]
 */
function validate_staff_document(?array $file): array
{
    if (!$file || !isset($file['error']) || is_array($file['error'])) {
        return ['Please upload your Barangay ID or appointment paper.', null];   // also blocks id_document[] arrays
    }
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['Please upload your Barangay ID or appointment paper.', null];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['The file is too large. Maximum is 5 MB.', null];
        default:
            return ['The upload failed. Please try again.', null];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['The upload failed. Please try again.', null];
    }
    $size = (int)$file['size'];
    if ($size <= 0) {
        return ['The file is empty.', null];
    }
    if ($size > STAFF_DOC_MAX_BYTES) {
        return ['The file is too large. Maximum is 5 MB.', null];
    }

    // Original name: only to check the extension (never used to save)
    $name = (string)$file['name'];
    if ($name === '' || strlen($name) > 255 || str_contains($name, "\0")) {
        return ['Invalid file name.', null];
    }
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!isset(STAFF_DOC_EXTENSIONS[$ext])) {
        return ['Only JPG, PNG or PDF files are allowed.', null];
    }

    // Real type from the file's bytes
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(STAFF_DOC_TYPES[$mime])) {
        return ['Only JPG, PNG or PDF files are allowed.', null];
    }
    if (STAFF_DOC_EXTENSIONS[$ext] !== $mime) {
        return ['The file extension does not match its content. Please upload the original file.', null];
    }

    if ($mime === 'application/pdf') {
        $data = file_get_contents($file['tmp_name']);
        if ($data === false || !str_starts_with($data, '%PDF-')) {
            return ['This PDF is damaged or not a real PDF.', null];
        }
        foreach (PDF_FORBIDDEN_MARKERS as $marker) {
            // marker must be followed by a non-letter so "/JS" doesn't match "/JSomething"
            if (preg_match('#' . preg_quote($marker, '#') . '(?![A-Za-z])#', $data)) {
                return ['This PDF contains scripts or embedded content and cannot be accepted. Please upload a plain scan or photo.', null];
            }
        }
        if (preg_match('#/Encrypt\b#', $data)) {
            return ['Password-protected PDFs cannot be accepted.', null];
        }
    } else {
        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            return ['This image is damaged or not a real image.', null];
        }
        [$w, $h] = $info;
        if ($w < STAFF_DOC_MIN_IMAGE_PX || $h < STAFF_DOC_MIN_IMAGE_PX) {
            return ['The image is too small to read. Minimum is ' . STAFF_DOC_MIN_IMAGE_PX . '×' . STAFF_DOC_MIN_IMAGE_PX . ' pixels.', null];
        }
        if ($w > STAFF_DOC_MAX_IMAGE_PX || $h > STAFF_DOC_MAX_IMAGE_PX) {
            return ['The image is too large. Maximum is ' . STAFF_DOC_MAX_IMAGE_PX . ' pixels per side.', null];
        }
    }

    return [null, STAFF_DOC_TYPES[$mime]];
}

/* =========================================================
   Rate limits (counted from activity_logs)
   ========================================================= */

/** How many times $actions happened from this IP within the last $minutes. */
function count_ip_actions(array $actions, int $minutes): int
{
    $in   = implode(',', array_fill(0, count($actions), '?'));
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM activity_logs
          WHERE ip_address = ? AND action IN ($in)
            AND created_at > NOW() - INTERVAL ? MINUTE"
    );
    $stmt->execute([client_ip(), ...$actions, $minutes]);
    return (int)$stmt->fetchColumn();
}
