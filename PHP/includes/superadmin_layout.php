<?php
require_once __DIR__ . '/app_layout.php';

/**
 * Super Admin pages: menu + look, on top of the shared shell in app_layout.php.
 *
 *   require_once __DIR__ . '/../includes/superadmin_layout.php';
 *   sa_page_start('System Dashboard', 'Super Admin overview…', 'dashboard');
 *   …page content…
 *   sa_page_end();
 *
 * To add a module later: give its entry in sa_nav() a 'url', create the page,
 * and call sa_page_start() with the same key.
 */

/** Sidebar menu. 'url' => null means the module is not built yet. */
function sa_nav(): array
{
    return [
        'Overview' => [
            'dashboard' => ['System Dashboard', 'grid', 'PHP/superadmin/dashboard.php'],
        ],
        'Management' => [
            'accounts'  => ['Admin & Staff Accounts', 'users', null],
            'roles'     => ['Roles & Permissions', 'key', null],
            'barangay'  => ['Barangay Settings', 'building', null],
        ],
        'Data & Security' => [
            'backup'    => ['Backup & Restore', 'database', null],
            'audit'     => ['Audit Trail', 'clock', null],
            'settings'  => ['System Settings', 'sun', null],
        ],
    ];
}

function sa_page_start(string $title, string $subtitle, string $active, array $topbar = []): void
{
    $bell     = (int)($topbar['notifications'] ?? 0);
    $position = $_SESSION['position'] ?? '';
    app_page_start([
        'title' => $title, 'subtitle' => $subtitle, 'active' => $active, 'nav' => sa_nav(),
        'theme' => 'superadmin', 'badge' => 'Super Admin', 'avatar' => 'avatar--red',
        'role_text' => 'Super Admin' . ($position ? ' · ' . $position : ''),
        'notifications' => $bell,
        'bell_text' => $bell ? $bell . ' pending staff sign-up' . ($bell > 1 ? 's' : '') : 'No new notifications',
    ]);
}

function sa_page_end(): void
{
    app_page_end();
}
