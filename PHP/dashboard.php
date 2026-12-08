<?php
/**
 * Generic "dashboard" address: sends each signed-in user to their own home page
 * (Super Admin → superadmin/dashboard.php, everyone else → staff/dashboard.php).
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
redirect(home_url());
