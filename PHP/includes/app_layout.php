<?php
/**
 * Shared page shell for signed-in pages (Super Admin and Staff):
 * sidebar, top bar, flash messages and the "coming soon" toast.
 *
 *   app_page_start([...options...]);  …page content…  app_page_end();
 *
 * Options
 *   title, subtitle  top bar heading
 *   active           key of the current menu item
 *   nav              [group => [key => [label, icon, path|null]]]  (null path = module not built yet)
 *   theme            body modifier: 'superadmin' | 'staff'
 *   badge            small label under the logo (e.g. "Super Admin"), or null
 *   role_text        second line of the user card
 *   avatar           avatar colour class
 *   notifications    number shown on the bell (0 = none)
 *   bell_text        tooltip text for the bell
 *   css              extra stylesheets (project paths)
 */

/** Inline SVG icons (stroke style), so no icon font or external request is needed. */
function icon(string $name, string $class = 'icon'): string
{
    static $paths = [
        'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'users'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'key'      => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/>',
        'building' => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4M10 10h4M10 14h4M10 18h4"/>',
        'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>',
        'shield'   => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
        'mail'     => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'bell'     => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'file'     => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M9 13h6M9 17h6"/>',
        'check'    => '<path d="M20 6 9 17l-5-5"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'pencil'   => '<path d="M21.17 6.81a1 1 0 0 0-3.99-3.99L3.84 16.17a2 2 0 0 0-.5.83l-1.32 4.35a.5.5 0 0 0 .62.62l4.35-1.32a2 2 0 0 0 .83-.5z"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'alert'    => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
        'info'     => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'userplus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
        'home'     => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>',
        'move'     => '<path d="m16 3 4 4-4 4"/><path d="M20 7H4"/><path d="m8 21-4-4 4-4"/><path d="M4 17h16"/>',
        'heart'    => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'cap'      => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5"/>',
        'vote'     => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="m9 12 2 2 4-4"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'access'   => '<circle cx="16" cy="4" r="1.5"/><path d="m18 19 1-7-6 1"/><path d="m5 8 3-3 5.5 3-2.36 3.5"/><path d="M4.24 14.5a5 5 0 0 0 6.88 6"/><path d="M13.76 17.5a5 5 0 0 0-6.88-6"/>',
        'report'   => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h2M8 17h2M14 13h2M14 17h2"/>',
        'gear'     => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
        'family'   => '<circle cx="9" cy="7" r="3"/><circle cx="17" cy="9" r="2"/><path d="M3 21v-2a5 5 0 0 1 10 0v2"/><path d="M14 21v-1.5a3.5 3.5 0 0 1 7 0V21"/>',
    ];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"'
         . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

function app_page_start(array $o): void
{
    $o += [
        'title' => '', 'subtitle' => '', 'active' => '', 'nav' => [], 'theme' => 'staff',
        'badge' => null, 'role_text' => '', 'avatar' => 'avatar--blue',
        'notifications' => 0, 'bell_text' => 'No new notifications', 'css' => [],
    ];
    $name    = $_SESSION['full_name'] ?? 'User';
    $error   = flash('error');
    $success = flash('success');
    $bell    = (int)$o['notifications'];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($o['title']) ?> · Brgy. Humilog <?= e(APP_NAME) ?></title>
  <link rel="icon" href="<?= e(asset('IMAGES/logos/barangay_seal.jpg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('CSS/app_shell.css')) ?>">
  <?php foreach ($o['css'] as $css): ?>
  <link rel="stylesheet" href="<?= e(asset($css)) ?>">
  <?php endforeach; ?>
</head>
<body class="sa sa--<?= e($o['theme']) ?>">
  <div class="sa-shell">
    <!-- ===================== SIDEBAR ===================== -->
    <aside class="sa-sidebar" id="saSidebar" aria-label="Main menu">
      <div class="sa-brand">
        <img src="<?= e(asset('IMAGES/logos/barangay_seal.jpg')) ?>" alt="Barangay Humilog seal" class="sa-brand__logo">
        <div>
          <p class="sa-brand__name">Brgy. Humilog</p>
          <p class="sa-brand__sub"><?= e(APP_NAME) ?></p>
        </div>
      </div>
      <?php if ($o['badge']): ?>
        <span class="sa-role-badge"><?= icon('shield') ?> <?= e($o['badge']) ?></span>
      <?php endif; ?>

      <nav class="sa-nav">
        <?php foreach ($o['nav'] as $group => $items): ?>
          <p class="sa-nav__group"><?= e($group) ?></p>
          <ul>
            <?php foreach ($items as $key => [$label, $ico, $path]): ?>
              <li>
                <?php if ($path !== null): ?>
                  <a href="<?= e(url($path)) ?>" class="sa-nav__link<?= $key === $o['active'] ? ' is-active' : '' ?>"
                     <?= $key === $o['active'] ? 'aria-current="page"' : '' ?>>
                    <?= icon($ico) ?><span><?= e($label) ?></span>
                  </a>
                <?php else: ?>
                  <a href="#" class="sa-nav__link is-soon" aria-disabled="true" data-soon="<?= e($label) ?>">
                    <?= icon($ico) ?><span><?= e($label) ?></span>
                  </a>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endforeach; ?>
      </nav>

      <div class="sa-user">
        <span class="avatar <?= e($o['avatar']) ?>"><?= e(initials($name)) ?></span>
        <div class="sa-user__info">
          <p class="sa-user__name"><?= e($name) ?></p>
          <p class="sa-user__role"><?= e($o['role_text']) ?></p>
        </div>
        <form action="<?= e(url('PHP/auth/logout.php')) ?>" method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button type="submit" class="sa-user__logout" aria-label="Sign out" title="Sign out"><?= icon('logout') ?></button>
        </form>
      </div>
    </aside>
    <div class="sa-backdrop" id="saBackdrop" hidden></div>

    <!-- ===================== MAIN ===================== -->
    <div class="sa-main">
      <header class="sa-topbar">
        <button type="button" class="sa-menu-btn" id="saMenuBtn" aria-label="Open menu" aria-controls="saSidebar" aria-expanded="false"><?= icon('menu') ?></button>
        <div class="sa-topbar__title">
          <h1><?= e($o['title']) ?></h1>
          <p><?= e($o['subtitle']) ?></p>
        </div>
        <form class="sa-search" role="search" id="saSearch">
          <?= icon('search') ?>
          <label for="saSearchInput" class="visually-hidden">Search residents or households</label>
          <input type="search" id="saSearchInput" placeholder="Search resident, household no..." maxlength="100" autocomplete="off">
        </form>
        <div class="sa-date"><?= icon('calendar') ?><time datetime="<?= date('Y-m-d') ?>"><?= date('M j, Y') ?></time></div>
        <button type="button" class="sa-bell" data-soon="Notifications"
                aria-label="Notifications<?= $bell ? " ($bell new)" : '' ?>" title="<?= e($o['bell_text']) ?>">
          <?= icon('bell') ?><?php if ($bell): ?><span class="sa-bell__dot"></span><?php endif; ?>
        </button>
      </header>

      <main class="sa-content" id="main">
        <?php if ($error): ?><div class="sa-flash sa-flash--error" role="alert"><?= icon('alert') ?><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="sa-flash sa-flash--success" role="status"><?= icon('check') ?><?= e($success) ?></div><?php endif; ?>
    <?php
}

function app_page_end(): void
{
    ?>
      </main>
    </div>
  </div>
  <div class="sa-toast" id="saToast" role="status" aria-live="polite" hidden></div>
  <script src="<?= e(asset('JS/app_shell.js')) ?>"></script>
</body>
</html>
    <?php
}
