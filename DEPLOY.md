# Putting the system online (free hosting)

This puts the **real, working system** on the internet with a link you can share, e.g.
`https://brgy-humilog.infinityfreeapp.com`. It uses **InfinityFree** (free PHP + MySQL hosting);
any host with PHP 8.1+ and MySQL/MariaDB works the same way.

> Only fictional **sample data** should go online. Never upload real resident information to a free host.

---

## 1. Create the hosting account
1. Sign up at **infinityfree.com** and click **Create Account**.
2. Pick a free subdomain (e.g. `brgy-humilog.infinityfreeapp.com`) and finish the setup.
3. Open the account's **Control Panel**.

## 2. Create the database
1. Control Panel → **MySQL Databases** → create one (e.g. `barangay`).
2. Write down the 4 details shown on that page:
   | | example |
   |---|---|
   | MySQL Host | `sql123.infinityfree.com` |
   | Database name | `if0_12345678_barangay` |
   | MySQL Username | `if0_12345678` |
   | MySQL Password | your account / vPanel password |
3. Click **phpMyAdmin** next to the database → **Import** tab:
   - import **`DATABASE/install.sql`** → Go
   - then import **`DATABASE/sample_data.sql`** → Go (fictional demo residents)

## 3. Upload the files
Control Panel → **Online File Manager** (or FileZilla with the FTP details) → open the **`htdocs`** folder.
Upload these from the project folder into `htdocs`:

```
.htaccess      CSS/      IMAGES/      JS/      PHP/      UPLOADS/      BACKUPS/
```

Do **not** upload: `DATABASE/` (only needed for step 2), `.git/`, and anything inside
`UPLOADS/staff_documents/` (those are real uploaded IDs).
Delete InfinityFree's default `index2.html` from `htdocs` if it is there.

## 4. Connect the site to the database
In the File Manager, inside `htdocs/PHP/config/`, create a new file **`database.local.php`**:

```php
<?php
define('DB_HOST', 'sql123.infinityfree.com');   // MySQL Host
define('DB_NAME', 'if0_12345678_barangay');     // Database name
define('DB_USER', 'if0_12345678');              // MySQL Username
define('DB_PASS', 'your-password-here');        // MySQL Password
```

This file is git-ignored, so the password never ends up on GitHub.

## 5. Turn on HTTPS
Control Panel → **SSL/TLS** → request the free certificate for your subdomain and install it
(it can take a few minutes). Then open `https://your-subdomain…` — not `http://`.

## 6. Open and share
- `https://your-subdomain.infinityfreeapp.com/` → opens the welcome page.
- Give friends the **demo account** only: **`Demo.Viewer1`** (password: ask the project owner).
  It sees the staff dashboard only — no Super Admin pages.
- Keep `SuperAdmin1` and `Maria.Santos1` to yourself.

---

### If something goes wrong
| Problem | Fix |
|---|---|
| "The system is unavailable right now" on sign-in | Check the 4 values in `database.local.php` (host is **not** `localhost` on InfinityFree). |
| Import error in phpMyAdmin | Import into the database you created (select it on the left first); use `install.sql`, not `barangay_profiling.sql`. |
| Page shows a directory list or 404 | Files must be directly inside `htdocs` (you should see `htdocs/PHP/…`, not `htdocs/BARANGAY PROFILING/PHP/…`). |
| Sign-up upload fails | Make sure `UPLOADS/` (with its `.htaccess`) was uploaded; the site creates `staff_documents/` itself. |
| "500 Internal Server Error" on every page | The host doesn't allow one line of the root `.htaccess`: delete the line `Options -Indexes` and save. |
| Changes don't appear | The site has no build step — re-upload the changed file and press Ctrl+F5. |
