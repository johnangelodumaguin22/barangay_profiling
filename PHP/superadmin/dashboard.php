<?php
/**
 * Super Admin › System Dashboard
 *
 * Read-only overview. Every number comes from the live database / folders:
 *  - Stat cards     : user accounts, resident records, storage used, last backup
 *  - System Health  : database ping, backups, notifications, SSL, 2FA, app version
 *  - Backup & Restore: newest backup files in BACKUPS/
 *  - Admin Accounts : Super Admin + Admin users
 *  - Security Alerts: suspicious events from activity_logs (last 24 hours)
 *
 * Buttons for modules that are not built yet (Add Admin, Backup Now, Restore, …)
 * are shown but only display a "coming soon" note.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/superadmin_layout.php';

require_role('superadmin');

/* =========================================================
   Helpers
   ========================================================= */
function format_bytes(int $bytes): string
{
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 1) . ' GB';
    if ($bytes >= 1048576)    return round($bytes / 1048576, 1) . ' MB';
    return max(1, (int)round($bytes / 1024)) . ' KB';
}

function folder_size(string $dir): int
{
    if (!is_dir($dir)) return 0;
    $total = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
        $total += $f->getSize();
    }
    return $total;
}

/** "Today, 6:40 PM" · "Yesterday, 3:12 PM" · "Oct 22, 2026" · "Never" */
function when_text(?string $datetime, bool $withTime = true): string
{
    if (!$datetime) return 'Never';
    $t = strtotime($datetime);
    $time = date('g:i A', $t);
    if (date('Y-m-d', $t) === date('Y-m-d'))                      return $withTime ? "Today, $time" : 'Today';
    if (date('Y-m-d', $t) === date('Y-m-d', strtotime('-1 day'))) return $withTime ? "Yesterday, $time" : 'Yesterday';
    return date('M j, Y', $t);
}

function table_exists(string $table): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$table]);
    return (int)$stmt->fetchColumn() > 0;
}

/** Newest backup files (sql / sql.gz / zip), newest first. */
function backup_files(int $limit): array
{
    $files = glob(BACKUP_DIR . '/*.{sql,gz,zip}', GLOB_BRACE) ?: [];
    usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
    return array_map(fn ($f) => ['name' => basename($f), 'time' => filemtime($f), 'size' => filesize($f)],
        array_slice($files, 0, $limit));
}

/** "Android phone", "Windows · Edge", … from a user-agent string. */
function device_text(?string $ua): string
{
    $ua = (string)$ua;
    $os = match (true) {
        str_contains($ua, 'Android') => 'Android phone',
        str_contains($ua, 'iPhone')  => 'iPhone',
        str_contains($ua, 'iPad')    => 'iPad',
        str_contains($ua, 'Windows') => 'Windows',
        str_contains($ua, 'Mac OS')  => 'Mac',
        str_contains($ua, 'Linux')   => 'Linux',
        default                      => 'Unknown device',
    };
    $browser = match (true) {
        str_contains($ua, 'Edg/')     => 'Edge',
        str_contains($ua, 'OPR/')     => 'Opera',
        str_contains($ua, 'Firefox/') => 'Firefox',
        str_contains($ua, 'Chrome/')  => 'Chrome',
        str_contains($ua, 'Safari/')  => 'Safari',
        default                       => '',
    };
    return $browser ? "$os · $browser" : $os;
}

/* =========================================================
   Data
   ========================================================= */
$pdo = db();

// --- User accounts
$roleCounts = $pdo->query("SELECT role, COUNT(*) FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);
$pending    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
$totalUsers = array_sum($roleCounts);
$superCount = (int)($roleCounts['superadmin'] ?? 0);
$adminCount = (int)($roleCounts['admin'] ?? 0);
$staffCount = $totalUsers - $superCount - $adminCount;

// --- Resident records (module not built yet → table may not exist)
$hasResidents  = table_exists('residents');
$residentCount = $hasResidents ? (int)$pdo->query('SELECT COUNT(*) FROM residents')->fetchColumn() : 0;
$householdCount = table_exists('households') ? (int)$pdo->query('SELECT COUNT(*) FROM households')->fetchColumn() : 0;

// --- Storage: database + uploaded documents + backups
$dbBytes = (int)$pdo->query(
    'SELECT COALESCE(SUM(data_length + index_length), 0) FROM information_schema.tables WHERE table_schema = DATABASE()'
)->fetchColumn();
$storageBytes = $dbBytes + folder_size(__DIR__ . '/../../UPLOADS') + folder_size(BACKUP_DIR);
$storagePct   = $storageBytes / STORAGE_QUOTA_BYTES * 100;

// --- Backups
$backups    = backup_files(3);
$lastBackup = $backups[0] ?? null;
$backupFresh = $lastBackup && (time() - $lastBackup['time']) < 26 * 3600;

// --- Database response time
$t0 = microtime(true);
$pdo->query('SELECT 1')->fetchColumn();
$dbMs = max(1, (int)round((microtime(true) - $t0) * 1000));

// --- System health (status: ok | warn | bad | off)
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$health = [
    ['database', 'Database', 'Online · response ' . $dbMs . ' ms',
        $dbMs < 200 ? 'ok' : 'warn', $dbMs < 200 ? 'Healthy' : 'Slow'],
    ['shield', 'Backup service',
        $lastBackup ? 'Last backup ' . when_text(date('Y-m-d H:i:s', $lastBackup['time'])) : 'Automatic daily backups are not set up yet',
        $lastBackup ? ($backupFresh ? 'ok' : 'warn') : 'warn', $lastBackup ? ($backupFresh ? 'Running' : 'Overdue') : 'Not set up'],
    ['mail', 'SMS / Email notifications', 'Used for staff approvals', 'off', 'Not configured'],
    ['lock', 'SSL certificate', $isHttps ? 'Site is served over HTTPS' : 'Site is served over plain HTTP',
        $isHttps ? 'ok' : 'warn', $isHttps ? 'Secure' : 'Not secure'],
    ['key', 'Two-factor authentication', 'Planned for Admin & Super Admin', 'off', 'Not available'],
    ['sun', 'Application version', 'v' . APP_VERSION . ' · updated ' . date('M j, Y', strtotime(APP_UPDATED)), 'off', 'Up to date'],
];
$attention = count(array_filter($health, fn ($h) => in_array($h[3], ['warn', 'bad'], true)));

// --- Admin accounts
$admins = $pdo->query(
    "SELECT id, full_name, position, role, status, last_login_at
       FROM users WHERE role IN ('superadmin', 'admin')
      ORDER BY FIELD(role, 'superadmin', 'admin'), full_name"
)->fetchAll();

// --- Security alerts (last 24 hours), newest first
$alerts = [];

foreach ($pdo->query(
    "SELECT username, ip_address, COUNT(*) AS n, MAX(created_at) AS last
       FROM activity_logs
      WHERE action = 'LOGIN_FAILED' AND created_at > NOW() - INTERVAL 24 HOUR
      GROUP BY username, ip_address HAVING n >= 3"
) as $r) {
    $alerts[] = ['bad', $r['n'] . ' failed sign-in attempts',
        'Username "' . $r['username'] . '" · ' . $r['ip_address'] . ' · ' . date('g:i A', strtotime($r['last']))
        . ($r['n'] >= LOGIN_MAX_FAILS_PER_ACCOUNT ? ' · locked ' . LOGIN_LOCK_MINUTES . ' min' : ''), $r['last']];
}

foreach ($pdo->query(
    "SELECT ip_address, COUNT(*) AS n, MAX(created_at) AS last
       FROM activity_logs
      WHERE action = 'LOGIN_BLOCKED_IP' AND created_at > NOW() - INTERVAL 24 HOUR
      GROUP BY ip_address"
) as $r) {
    $alerts[] = ['bad', 'Network blocked', $r['ip_address'] . ' · ' . $r['n'] . ' blocked attempt' . ($r['n'] > 1 ? 's' : '')
        . ' · ' . date('g:i A', strtotime($r['last'])), $r['last']];
}

foreach ($pdo->query(
    "SELECT action, ip_address, COUNT(*) AS n, MAX(created_at) AS last
       FROM activity_logs
      WHERE action IN ('REGISTER_BOT', 'REGISTER_THROTTLED') AND created_at > NOW() - INTERVAL 24 HOUR
      GROUP BY action, ip_address"
) as $r) {
    $alerts[] = ['warn', $r['action'] === 'REGISTER_BOT' ? 'Bot sign-up blocked' : 'Sign-up rate limit hit',
        $r['ip_address'] . ' · ' . $r['n'] . ' attempt' . ($r['n'] > 1 ? 's' : '') . ' · ' . date('g:i A', strtotime($r['last'])), $r['last']];
}

foreach ($pdo->query(
    "SELECT username, details, created_at FROM activity_logs
      WHERE action = 'ACCESS_DENIED' AND created_at > NOW() - INTERVAL 24 HOUR
      ORDER BY created_at DESC LIMIT 5"
) as $r) {
    $alerts[] = ['warn', 'Blocked page access', ($r['username'] ?? 'Unknown') . ' · ' . date('g:i A', strtotime($r['created_at'])), $r['created_at']];
}

// New device: an admin/super admin signed in from an IP never used by that account before
foreach ($pdo->query(
    "SELECT l.user_id, u.full_name, l.ip_address, l.user_agent, l.created_at
       FROM activity_logs l JOIN users u ON u.id = l.user_id
      WHERE l.action = 'LOGIN_SUCCESS' AND u.role IN ('superadmin', 'admin')
        AND l.created_at > NOW() - INTERVAL 24 HOUR
        AND EXISTS (SELECT 1 FROM activity_logs p WHERE p.user_id = l.user_id AND p.action = 'LOGIN_SUCCESS' AND p.created_at < l.created_at)
        AND NOT EXISTS (SELECT 1 FROM activity_logs p WHERE p.user_id = l.user_id AND p.action = 'LOGIN_SUCCESS'
                          AND p.ip_address = l.ip_address AND p.created_at < l.created_at)
      ORDER BY l.created_at DESC LIMIT 5"
) as $r) {
    $alerts[] = ['warn', 'New device sign-in', $r['full_name'] . ' · ' . device_text($r['user_agent']) . ' · ' . date('g:i A', strtotime($r['created_at'])), $r['created_at']];
}

foreach ($pdo->query(
    "SELECT username, created_at FROM activity_logs
      WHERE action = 'REGISTER_SUBMITTED' AND created_at > NOW() - INTERVAL 24 HOUR
      ORDER BY created_at DESC LIMIT 5"
) as $r) {
    $alerts[] = ['info', 'New staff sign-up', $r['username'] . ' · waiting for approval · ' . date('g:i A', strtotime($r['created_at'])), $r['created_at']];
}

usort($alerts, fn ($a, $b) => strcmp($b[3], $a[3]));
$alerts = array_slice($alerts, 0, 5);

/* =========================================================
   View
   ========================================================= */
$badge = ['ok' => 'badge--green', 'warn' => 'badge--amber', 'bad' => 'badge--red', 'off' => 'badge--gray'];

sa_page_start('System Dashboard', 'Super Admin overview of accounts, data and system health', 'dashboard',
    ['notifications' => $pending]);
?>

<!-- ===================== STAT CARDS ===================== -->
<section class="stats" aria-label="Summary">
  <article class="stat">
    <div class="stat__head"><p class="stat__label">User Accounts</p><span class="stat__icon stat__icon--blue"><?= icon('users') ?></span></div>
    <p class="stat__value"><?= number_format($totalUsers) ?></p>
    <p class="stat__sub">
      <?= $superCount ?> super admin · <?= $adminCount ?> admin · <?= $staffCount ?> staff<?php if ($pending): ?>
      · <span class="text-amber"><?= $pending ?> pending</span><?php endif; ?>
    </p>
  </article>

  <article class="stat">
    <div class="stat__head"><p class="stat__label">Resident Records</p><span class="stat__icon stat__icon--green"><?= icon('database') ?></span></div>
    <p class="stat__value"><?= number_format($residentCount) ?></p>
    <p class="stat__sub"><?= $hasResidents ? number_format($householdCount) . ' households' : 'Resident module not set up yet' ?></p>
  </article>

  <article class="stat">
    <div class="stat__head"><p class="stat__label">Storage Used</p><span class="stat__icon stat__icon--purple"><?= icon('file') ?></span></div>
    <p class="stat__value"><?= format_bytes($storageBytes) ?></p>
    <p class="stat__sub">of <?= format_bytes(STORAGE_QUOTA_BYTES) ?> (<?= $storagePct < 1 ? '&lt;1' : round($storagePct) ?>%)</p>
    <div class="meter" role="meter" aria-label="Storage used" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= round($storagePct, 1) ?>">
      <span style="width: <?= max(1, min(100, round($storagePct, 1))) ?>%"></span>
    </div>
  </article>

  <article class="stat">
    <div class="stat__head">
      <p class="stat__label">Last Backup</p>
      <span class="stat__icon <?= $backupFresh ? 'stat__icon--green' : 'stat__icon--amber' ?>"><?= icon($backupFresh ? 'check' : 'alert') ?></span>
    </div>
    <?php if ($lastBackup): ?>
      <p class="stat__value"><?= date('g:i A', $lastBackup['time']) ?></p>
      <p class="stat__sub <?= $backupFresh ? 'text-green' : 'text-amber' ?>"><?= e(when_text(date('Y-m-d H:i:s', $lastBackup['time']), false)) ?></p>
    <?php else: ?>
      <p class="stat__value">None yet</p>
      <p class="stat__sub text-amber">No backup has been made</p>
    <?php endif; ?>
  </article>
</section>

<div class="grid">
  <!-- ===================== SYSTEM HEALTH ===================== -->
  <section class="panel panel--health" aria-labelledby="healthTitle">
    <header class="panel__head">
      <div><h2 id="healthTitle">System Health</h2></div>
      <span class="badge <?= $attention ? 'badge--amber' : 'badge--green' ?>">
        <?= $attention ? $attention . ' item' . ($attention > 1 ? 's' : '') . ' need attention' : 'All systems normal' ?>
      </span>
    </header>
    <ul class="health">
      <?php foreach ($health as [$ico, $name, $sub, $status, $label]): ?>
        <li class="health__item">
          <span class="health__icon"><?= icon($ico) ?></span>
          <div class="health__text"><p class="health__name"><?= e($name) ?></p><p class="health__sub"><?= e($sub) ?></p></div>
          <span class="badge <?= $badge[$status] ?>"><?= e($label) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <!-- ===================== BACKUP & RESTORE ===================== -->
  <section class="panel panel--backup" aria-labelledby="backupTitle">
    <header class="panel__head">
      <div>
        <h2 id="backupTitle">Backup &amp; Restore</h2>
        <p>Daily automatic backups, kept for <?= BACKUP_KEEP_DAYS ?> days</p>
      </div>
    </header>
    <?php if ($backups): ?>
      <ul class="backups">
        <?php foreach ($backups as $b): ?>
          <li class="backup">
            <?= icon('database', 'icon backup__icon') ?>
            <div class="backup__text">
              <p class="backup__name"><?= e($b['name']) ?></p>
              <p class="backup__meta"><?= e(when_text(date('Y-m-d H:i:s', $b['time']))) ?> · <?= format_bytes($b['size']) ?></p>
            </div>
            <button type="button" class="icon-btn" data-soon="Backup download" aria-label="Download <?= e($b['name']) ?>"><?= icon('download') ?></button>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="empty">
        <?= icon('database') ?>
        <p><strong>No backups yet</strong><br>Backups will be listed here once the Backup &amp; Restore module is set up.</p>
      </div>
    <?php endif; ?>
    <div class="panel__actions">
      <button type="button" class="btn btn--primary" data-soon="Backup Now"><?= icon('database') ?> Backup Now</button>
      <button type="button" class="btn btn--outline" data-soon="Restore"><?= icon('upload') ?> Restore</button>
    </div>
  </section>

  <!-- ===================== ADMIN ACCOUNTS ===================== -->
  <section class="panel panel--admins" aria-labelledby="adminsTitle">
    <header class="panel__head">
      <div>
        <h2 id="adminsTitle">Admin Accounts</h2>
        <p>Only the Super Admin can create or remove admins</p>
      </div>
      <button type="button" class="btn btn--primary btn--sm" data-soon="Add Admin"><?= icon('plus') ?> Add Admin</button>
    </header>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">2FA</th><th scope="col">Last Log</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr>
        </thead>
        <tbody>
          <?php foreach ($admins as $a): ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar <?= $a['role'] === 'superadmin' ? 'avatar--pink' : 'avatar--green' ?>"><?= e(initials($a['full_name'])) ?></span>
                  <div>
                    <p class="person__name"><?= e($a['full_name']) ?><?= (int)$a['id'] === (int)$_SESSION['user_id'] ? ' <span class="you">(you)</span>' : '' ?></p>
                    <p class="person__sub"><?= e($a['position'] ?: ROLE_LABELS[$a['role']]) ?></p>
                  </div>
                </div>
              </td>
              <td><span class="badge <?= $a['role'] === 'superadmin' ? 'badge--red' : 'badge--amber' ?>"><?= e(ROLE_LABELS[$a['role']]) ?></span></td>
              <td><span class="badge badge--gray">Not enrolled</span></td>
              <td class="nowrap"><?= e(when_text($a['last_login_at'])) ?></td>
              <td>
                <div class="row-actions">
                  <button type="button" class="icon-btn" data-soon="Edit account" aria-label="Edit <?= e($a['full_name']) ?>"><?= icon('pencil') ?></button>
                  <button type="button" class="icon-btn" data-soon="Lock account" aria-label="Lock <?= e($a['full_name']) ?>"><?= icon('lock') ?></button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- ===================== SECURITY ALERTS ===================== -->
  <section class="panel panel--alerts" aria-labelledby="alertsTitle">
    <header class="panel__head">
      <div><h2 id="alertsTitle">Security Alerts</h2><p>Last 24 hours</p></div>
    </header>
    <?php if ($alerts): ?>
      <ul class="alerts">
        <?php foreach ($alerts as [$level, $title, $detail]): ?>
          <li class="alert-item alert-item--<?= $level ?>">
            <?= icon($level === 'info' ? 'info' : 'alert') ?>
            <div><p class="alert-item__title"><?= e($title) ?></p><p class="alert-item__detail"><?= e($detail) ?></p></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="empty empty--ok">
        <?= icon('check') ?>
        <p><strong>No security alerts</strong><br>Nothing suspicious in the last 24 hours.</p>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php sa_page_end(); ?>
