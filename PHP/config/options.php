<?php
/**
 * Fixed choice lists used by forms AND checked again on the server.
 * The server only accepts values that appear here.
 */

/** Short code of the barangay, used as the first part of staff ID numbers. */
const BARANGAY_CODE = 'HUM';

const APP_NAME     = 'Profiling & Records System';
const APP_VERSION  = '1.0.0';
const APP_UPDATED  = '2026-12-07';
const APP_TIMEZONE = 'Asia/Manila';

/** Contact details shown on the welcome page footer. REPLACE these placeholders with the barangay's real details. */
const SITE_CONTACT_EMAIL   = 'barangay.humilog@example.com';
const SITE_CONTACT_PHONE   = '0900 000 0000';
const SITE_CONTACT_ADDRESS = 'Barangay Hall, Humilog, Remedios T. Romualdez, Agusan del Norte';
const SITE_OFFICE_HOURS    = 'Monday – Friday, 8:00 AM – 5:00 PM';

/** System roles (users.role) and how they are shown. */
const ROLE_LABELS = [
    'superadmin' => 'Super Admin',
    'admin'      => 'Admin',
    'captain'    => 'Punong Barangay',
    'secretary'  => 'Secretary',
    'staff'      => 'Staff',
];

/** Database backups folder (protected by .htaccess) and the storage quota shown on the dashboard. */
const BACKUP_DIR          = __DIR__ . '/../../BACKUPS';
const BACKUP_KEEP_DAYS    = 30;
const STORAGE_QUOTA_BYTES = 10 * 1024 * 1024 * 1024;   // 10 GB

/**
 * Designations: CODE => label.
 * The code becomes part of the Barangay ID No., e.g. HUM-2026-BHW-014.
 */
const STAFF_POSITIONS = [
    // Not in the system's scope yet (no work handled here): PB Punong Barangay,
    // KGD Barangay Kagawad, SKK SK Kagawad, DCW Day Care Worker.
    'SEC' => 'Barangay Secretary',
    'TRS' => 'Barangay Treasurer',
    'SKC' => 'SK Chairperson',
    'BHW' => 'Barangay Health Worker (BHW)',
    'BNS' => 'Barangay Nutrition Scholar (BNS)',
    'ENC' => 'Records / Encoder Staff',
];

/** Areas a staff member can be assigned to. Edit to match Barangay Humilog's puroks. */
const PUROKS = [
    'Purok 1',
    'Purok 2',
    'Purok 3',
    'Purok 4',
    'Purok 5',
    'Purok 6',
    'Purok 7',
    'All Puroks (Barangay-wide)',
];

/**
 * Access level the applicant asks for: ROLE => label.
 * Keys must match users.role. The admin decides the final role on approval.
 * Admin and Super Admin are NOT here: only the Super Admin creates those accounts.
 */
const ACCESS_LEVELS = [
    'staff'     => 'Staff / Encoder',
    'secretary' => 'Records Officer / Secretary',
];

const NAME_SUFFIXES = ['Jr.', 'Sr.', 'II', 'III', 'IV', 'V'];

/** Proof-of-employment upload rules */
const STAFF_DOC_MAX_BYTES = 5 * 1024 * 1024;   // 5 MB
const STAFF_DOC_TYPES = [                     // real MIME type => saved extension
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'application/pdf' => 'pdf',
];
const STAFF_DOC_DIR = __DIR__ . '/../../UPLOADS/staff_documents';
