<?php
/**
 * Sends the visitor to the welcome page with a host-less redirect.
 * Apache's own redirects use the Host header, which is "localhost" behind a
 * VS Code port-forward link, so friends would be sent to their own device.
 */
$project = rtrim(str_replace(chr(92), '/',dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
header('Location: ' . str_replace(' ', '%20', $project) . '/PHP/welcome_barangay_page.php', true, 302);
exit;
