<?php
/**
 * Sign out. POST + CSRF only, so other websites can't sign staff out
 * through a hidden link or image.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    redirect(is_logged_in() ? '../dashboard.php' : '../barangay_login.php');
}

if (is_logged_in()) {
    log_activity('LOGOUT', (int)$_SESSION['user_id'], $_SESSION['username'] ?? null);
}

end_session();
flash('success', 'You have been signed out.');
redirect('../barangay_login.php');
