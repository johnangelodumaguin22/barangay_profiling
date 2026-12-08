<?php
require_once __DIR__ . '/app_layout.php';

/**
 * Staff pages (Admin, Punong Barangay, Secretary, Staff): menu + look,
 * on top of the shared shell in app_layout.php.
 *
 *   require_once __DIR__ . '/../includes/staff_layout.php';
 *   staff_page_start('Dashboard', 'Overview of barangay population and sectors', 'dashboard');
 *   …page content…
 *   staff_page_end();
 *
 * To add a module later: give its entry in staff_nav() a path, create the page,
 * and call staff_page_start() with the same key.
 */

/** Roles that use the staff side of the system. */
const STAFF_ROLES = ['admin', 'captain', 'secretary', 'staff'];

/** Sidebar menu. A null path means the module is not built yet. */
function staff_nav(): array
{
    return [
        'Main' => [
            'dashboard'  => ['Dashboard', 'grid', 'PHP/staff/dashboard.php'],
            'residents'  => ['Residents', 'users', null],
            'households' => ['Households', 'home', null],
            'movement'   => ['Resident Movement', 'move', null],
        ],
        'Sectors' => [
            'fourps'     => ['4Ps Beneficiaries', 'heart', null],
            'youth'      => ['Youth (KK Profiling)', 'cap', null],
            'voters'     => ['Voters', 'vote', null],
            'seniors'    => ['Seniors & PWD', 'user', null],
            'solo'       => ['Solo Parents & Others', 'family', null],
        ],
        'System' => [
            'reports'    => ['Reports', 'report', null],
            'settings'   => ['Settings', 'gear', null],
        ],
    ];
}

function staff_page_start(string $title, string $subtitle, string $active): void
{
    $role = $_SESSION['role'] ?? 'staff';

    // Bell: pending staff sign-ups, for the roles that approve accounts
    $pending = 0;
    if ($role === 'admin') {
        $pending = (int)db()->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
    }

    app_page_start([
        'title' => $title, 'subtitle' => $subtitle, 'active' => $active, 'nav' => staff_nav(),
        'theme' => 'staff', 'avatar' => 'avatar--blue',
        'role_text' => ($_SESSION['position'] ?? '') ?: (ROLE_LABELS[$role] ?? 'Staff'),
        'notifications' => $pending,
        'bell_text' => $pending ? $pending . ' pending staff sign-up' . ($pending > 1 ? 's' : '') : 'No new notifications',
        'css' => ['CSS/staff.css'],
    ]);
}

function staff_page_end(): void
{
    app_page_end();
}
