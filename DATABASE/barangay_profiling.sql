-- ============================================================
--  Barangay Profiling & Records System — database schema
--  Import in phpMyAdmin (Import tab) or:
--    C:\xampp\mysql\bin\mysql.exe -u root < barangay_profiling.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS barangay_profiling
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE barangay_profiling;

-- Barangay officials / staff who can log in
CREATE TABLE IF NOT EXISTS users (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username       VARCHAR(50)  NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  full_name      VARCHAR(150) NOT NULL,
  role           ENUM('admin','captain','secretary','staff') NOT NULL DEFAULT 'staff',
  status         ENUM('pending','active','disabled')        NOT NULL DEFAULT 'pending',
  last_login_at  DATETIME NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- "All actions are logged" — audit trail
CREATE TABLE IF NOT EXISTS activity_logs (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NULL,
  username    VARCHAR(50)  NULL,
  action      VARCHAR(50)  NOT NULL,          -- LOGIN_SUCCESS, LOGIN_FAILED, LOGOUT, ...
  details     VARCHAR(255) NULL,
  ip_address  VARCHAR(45)  NULL,
  user_agent  VARCHAR(255) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_logs_user (user_id),
  INDEX idx_logs_action_time (action, created_at),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Default administrator account (CHANGE THE PASSWORD AFTER FIRST LOGIN)
--   username: admin
--   password: (not stored here — ask the project owner; change it after first login)
INSERT IGNORE INTO users (username, password_hash, full_name, role, status)
VALUES ('admin',
        '$2y$10$y3SO8rcMwugziVwyMSBeF.S9yki2HAy5RnLZmVLtiT82JAAKtVbqi',
        'System Administrator', 'admin', 'active');

-- ------------------------------------------------------------
-- v2: staff self-registration details
-- Safe to run again on an existing database (IF NOT EXISTS).
-- ------------------------------------------------------------
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS first_name   VARCHAR(60)  NULL AFTER full_name,
  ADD COLUMN IF NOT EXISTS middle_name  VARCHAR(60)  NULL AFTER first_name,
  ADD COLUMN IF NOT EXISTS last_name    VARCHAR(60)  NULL AFTER middle_name,
  ADD COLUMN IF NOT EXISTS suffix       VARCHAR(10)  NULL AFTER last_name,
  ADD COLUMN IF NOT EXISTS position     VARCHAR(100) NULL AFTER suffix,   -- what they applied as
  ADD COLUMN IF NOT EXISTS email        VARCHAR(150) NULL AFTER position,
  ADD COLUMN IF NOT EXISTS mobile       VARCHAR(20)  NULL AFTER email,
  ADD COLUMN IF NOT EXISTS approved_by  INT UNSIGNED NULL AFTER status,
  ADD COLUMN IF NOT EXISTS approved_at  DATETIME     NULL AFTER approved_by,
  ADD UNIQUE INDEX IF NOT EXISTS uq_users_email (email);

-- ------------------------------------------------------------
-- v3: barangay assignment, auto-generated staff ID, proof document
-- ------------------------------------------------------------
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS staff_id          VARCHAR(30)  NULL AFTER username,   -- e.g. HUM-2026-BHW-014
  ADD COLUMN IF NOT EXISTS position_code     VARCHAR(10)  NULL AFTER position,   -- e.g. BHW
  ADD COLUMN IF NOT EXISTS purok             VARCHAR(60)  NULL AFTER position_code,
  ADD COLUMN IF NOT EXISTS requested_role    ENUM('admin','captain','secretary','staff') NULL AFTER role,
  ADD COLUMN IF NOT EXISTS id_document_path  VARCHAR(255) NULL AFTER mobile,     -- file name inside UPLOADS/staff_documents
  ADD UNIQUE INDEX IF NOT EXISTS uq_users_staff_id (staff_id);

-- ------------------------------------------------------------
-- v4: strict validation support
-- ------------------------------------------------------------
-- One account per mobile number (stored normalized as 09XXXXXXXXX)
ALTER TABLE users
  ADD UNIQUE INDEX IF NOT EXISTS uq_users_mobile (mobile);

-- Fast lookups for login lockouts and registration rate limits
ALTER TABLE activity_logs
  ADD INDEX IF NOT EXISTS idx_logs_username_action_time (username, action, created_at),
  ADD INDEX IF NOT EXISTS idx_logs_ip_action_time (ip_address, action, created_at);

-- One running number per designation per year: HUM-<year>-<code>-<number>
CREATE TABLE IF NOT EXISTS staff_id_sequences (
  position_code  VARCHAR(10)       NOT NULL,
  year           SMALLINT UNSIGNED NOT NULL,
  last_no        INT UNSIGNED      NOT NULL DEFAULT 0,
  PRIMARY KEY (position_code, year)
) ENGINE=InnoDB;

--

--



-- ------------------------------------------------------------
-- v5: Super Admin role + default Super Admin account
-- ------------------------------------------------------------
ALTER TABLE users
  MODIFY role ENUM('superadmin','admin','captain','secretary','staff') NOT NULL DEFAULT 'staff';

-- Default Super Admin account (CHANGE THE PASSWORD AFTER FIRST LOGIN)
--   username: SuperAdmin1
--   password: (not stored here — ask the project owner; change it after first login)
INSERT IGNORE INTO users (username, password_hash, full_name, first_name, last_name, position, role, status, approved_at)
VALUES ('SuperAdmin1',
        '$2y$10$1jh6Wx61dZIdmNonA3znfenGHfbZBKrzauSY7rpZSvjK6sUOl7cK6',
        'Super Administrator', 'Super', 'Administrator', 'MIS Officer', 'superadmin', 'active', NOW());

-- ------------------------------------------------------------
-- v6: Residents & Households (staff dashboard data)
-- ------------------------------------------------------------
-- One row per household. household_no format: HH-<year>-<4 digits>, e.g. HH-2026-0451
CREATE TABLE IF NOT EXISTS households (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  household_no     VARCHAR(20)  NOT NULL UNIQUE,
  purok            VARCHAR(50)  NOT NULL,
  address_line     VARCHAR(150) NULL,               -- street / landmark
  is_4ps           TINYINT(1)   NOT NULL DEFAULT 0,  -- 4Ps (Pantawid Pamilya) household
  fourps_id        VARCHAR(30)  NULL,
  last_profiled_at DATE         NULL,               -- last census visit; this year = "profiled"
  encoded_by       INT UNSIGNED NULL,               -- staff who encoded it (NULL = imported/sample)
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_households_purok (purok),
  INDEX idx_households_profiled (last_profiled_at),
  CONSTRAINT fk_households_encoder FOREIGN KEY (encoded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- One row per person. Age is always computed from birth_date (never stored).
CREATE TABLE IF NOT EXISTS residents (
  id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  household_id           INT UNSIGNED NULL,
  first_name             VARCHAR(50)  NOT NULL,
  middle_name            VARCHAR(50)  NULL,
  last_name              VARCHAR(50)  NOT NULL,
  suffix                 VARCHAR(10)  NULL,
  sex                    ENUM('M','F') NOT NULL,
  birth_date             DATE         NOT NULL,
  civil_status           ENUM('single','married','widowed','separated','live-in') NOT NULL DEFAULT 'single',
  relationship_to_head   VARCHAR(30)  NULL,               -- Head, Spouse, Son, Daughter, ...
  occupation             VARCHAR(100) NULL,
  residency_since        DATE         NULL,               -- NULL = since birth (used for voter qualification)
  is_registered_voter    TINYINT(1)   NOT NULL DEFAULT 0,
  is_pwd                 TINYINT(1)   NOT NULL DEFAULT 0,
  pwd_id_no              VARCHAR(30)  NULL,
  is_solo_parent         TINYINT(1)   NOT NULL DEFAULT 0,
  is_4ps_member          TINYINT(1)   NOT NULL DEFAULT 0,
  is_out_of_school_youth TINYINT(1)   NOT NULL DEFAULT 0,
  is_social_pensioner    TINYINT(1)   NOT NULL DEFAULT 0,
  status                 ENUM('active','moved_out','deceased') NOT NULL DEFAULT 'active',
  encoded_by             INT UNSIGNED NULL,               -- NULL = imported/sample
  created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_residents_status_birth (status, birth_date),
  INDEX idx_residents_household (household_id),
  INDEX idx_residents_created (created_at),
  CONSTRAINT fk_residents_household FOREIGN KEY (household_id) REFERENCES households(id) ON DELETE SET NULL,
  CONSTRAINT fk_residents_encoder   FOREIGN KEY (encoded_by)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- v7: Default staff account (Barangay Secretary) for testing the staff dashboard
--   username: Maria.Santos1
--   password: (not stored here — ask the project owner; change or remove before going live)
-- ------------------------------------------------------------
INSERT IGNORE INTO users (username, staff_id, password_hash, full_name, first_name, last_name,
                          position, position_code, purok, email, mobile, role, status, approved_at)
VALUES ('Maria.Santos1', 'HUM-2026-SEC-001',
        '$2y$10$fBwTkT1CBiU4KT6.x2FHtux10tWCHA3.NXXNf0TbjYh8iLVlEoxiW',
        'Maria Santos', 'Maria', 'Santos', 'Barangay Secretary', 'SEC', 'All Puroks (Barangay-wide)',
        'maria.santos@example.com', '09170000001', 'secretary', 'active', NOW());

-- keep the ID counter in step so the next Secretary gets HUM-2026-SEC-002
INSERT INTO staff_id_sequences (position_code, year, last_no) VALUES ('SEC', 2026, 1)
  ON DUPLICATE KEY UPDATE last_no = GREATEST(last_no, 1);

-- ------------------------------------------------------------
-- v8: Demo account for visitors (Staff / Encoder — sees the staff dashboard only)
--   username: Demo.Viewer1
--   password: (not stored here — ask the project owner)
-- ------------------------------------------------------------
INSERT IGNORE INTO users (username, staff_id, password_hash, full_name, first_name, last_name,
                          position, position_code, purok, email, mobile, role, status, approved_at)
VALUES ('Demo.Viewer1', 'HUM-2026-ENC-001',
        '$2y$10$CZmlTwwsj7AnAj0e2/PxWOhobz1u6IlXqWjFGuzsQKNIYQwNS1rLi',
        'Demo Viewer', 'Demo', 'Viewer', 'Records / Encoder Staff', 'ENC', 'All Puroks (Barangay-wide)',
        'demo.viewer@example.com', '09170000002', 'staff', 'active', NOW());
INSERT INTO staff_id_sequences (position_code, year, last_no) VALUES ('ENC', 2026, 1)
  ON DUPLICATE KEY UPDATE last_no = GREATEST(last_no, 1);
