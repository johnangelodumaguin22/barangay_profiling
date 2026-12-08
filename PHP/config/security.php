<?php
/**
 * Security settings — every limit and list used by the validators.
 * Change values here; the login and registration code read them from here.
 */

/* ---------------- Login protection ---------------- */
const LOGIN_MAX_FAILS_PER_ACCOUNT = 5;    // wrong passwords before the username is locked
const LOGIN_MAX_FAILS_PER_IP      = 20;   // wrong passwords from one IP (any username) before the IP is blocked
const LOGIN_LOCK_MINUTES          = 15;   // how long a lock lasts / the counting window

/* ---------------- Session ---------------- */
const SESSION_IDLE_MINUTES     = 30;      // signed out after this long without activity
const SESSION_ABSOLUTE_HOURS   = 12;      // signed out after this long no matter what

/* ---------------- Registration anti-abuse ---------------- */
const REGISTER_MAX_ATTEMPTS_PER_IP_HOUR = 10;  // submissions (good or bad) per IP per hour
const REGISTER_MAX_SUCCESS_PER_IP_DAY   = 3;   // accounts created per IP per day
const REGISTER_MIN_FILL_SECONDS         = 5;   // faster than this = bot
const REGISTER_FORM_MAX_AGE_HOURS       = 2;   // form opened longer ago than this must be reloaded

/* ---------------- Field lengths ---------------- */
const NAME_MIN = 2;   const NAME_MAX = 50;
const MIDDLE_MIN = 1; const MIDDLE_MAX = 50;
const EMAIL_MAX = 150;
const USERNAME_MIN = 4; const USERNAME_MAX = 20;
const PASSWORD_MIN = 8; const PASSWORD_MAX = 64;   // bcrypt only reads 72 bytes

/* ---------------- Upload ---------------- */
const STAFF_DOC_MIN_IMAGE_PX = 300;     // images smaller than 300×300 are unreadable as IDs
const STAFF_DOC_MAX_IMAGE_PX = 8000;
const STAFF_DOC_EXTENSIONS = [          // allowed original extension => detected MIME it must match
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'pdf'  => 'application/pdf',
];
const PDF_FORBIDDEN_MARKERS = ['/JavaScript', '/JS', '/Launch', '/EmbeddedFile', '/OpenAction', '/AA', '/RichMedia', '/XFA'];

/* ---------------- Position rules ---------------- */
/** Max accounts (pending + active) per designation. Missing = no limit. */
const POSITION_LIMITS = [
    'PB'  => 1,
    'SEC' => 1,
    'TRS' => 1,
    'SKC' => 1,
    'KGD' => 7,
    'SKK' => 7,
];

/** Which designations may REQUEST each access level. */
const ACCESS_ALLOWED_POSITIONS = [
    'staff'     => ['PB', 'SEC', 'TRS', 'KGD', 'SKC', 'SKK', 'BHW', 'BNS', 'DCW', 'ENC'],
    'secretary' => ['SEC', 'ENC'],
    'captain'   => ['PB'],
    'admin'     => ['PB', 'SEC'],
];

/* ---------------- Word lists ---------------- */
const RESERVED_USERNAMES = [
    'admin', 'administrator', 'root', 'system', 'sysadmin', 'superuser', 'super', 'support',
    'barangay', 'brgy', 'humilog', 'captain', 'kapitan', 'secretary', 'treasurer', 'staff',
    'official', 'officials', 'test', 'tester', 'guest', 'user', 'null', 'undefined', 'anonymous',
    'webmaster', 'info', 'help', 'security', 'moderator', 'owner',
];

const COMMON_PASSWORDS = [
    'password', 'password1', 'password123', 'p@ssw0rd', 'p@ssword1', 'passw0rd!', 'admin123', 'admin@123',
    'qwerty123', 'qwerty@123', 'abc12345', 'abcd1234', 'iloveyou1', 'welcome1', 'welcome@1', 'letmein1',
    '12345678', '123456789', '1234567890', 'changeme1', 'barangay1', 'barangay123', 'barangay@123',
    'humilog123', 'humilog@123', 'pilipinas1', 'philippines1', 'mabuhay123', 'secret123', 'secret@123',
];

/**
 * Predictable base words. A password is rejected if, after removing numbers/symbols
 * and undoing look-alikes (@→a, 0→o, 1→i, 3→e, $→s…), it is exactly one of these.
 * Catches "Password123!", "P@ssw0rd", "Barangay2026!", "Qwerty#1".
 */
const COMMON_PASSWORD_WORDS = [
    'password', 'passw', 'pass', 'qwerty', 'admin', 'administrator', 'welcome', 'letmein', 'iloveyou',
    'barangay', 'brgy', 'humilog', 'romualdez', 'agusan', 'pilipinas', 'philippines', 'mabuhay',
    'secret', 'changeme', 'login', 'staff', 'user', 'monkey', 'dragon', 'master', 'sunshine', 'princess',
];

const DISPOSABLE_EMAIL_DOMAINS = [
    'mailinator.com', 'yopmail.com', 'guerrillamail.com', 'guerrillamail.net', '10minutemail.com',
    'tempmail.com', 'temp-mail.org', 'trashmail.com', 'getnada.com', 'sharklasers.com',
    'dispostable.com', 'maildrop.cc', 'fakeinbox.com', 'throwawaymail.com', 'mintemail.com',
];
