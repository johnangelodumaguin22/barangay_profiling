<?php
/**
 * GET auth/staff_id_preview.php?position=BHW
 * → {"ok":true,"staff_id":"HUM-2026-BHW-015"}
 *
 * Used by the registration form to show the Barangay ID No. as soon as a
 * designation is chosen. The final ID is assigned when the form is saved.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/staff_id.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$code = (string)($_GET['position'] ?? '');

if (!array_key_exists($code, STAFF_POSITIONS)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Unknown position.']);
    exit;
}

try {
    echo json_encode(['ok' => true, 'staff_id' => preview_staff_id($code)]);
} catch (Throwable $ex) {
    error_log('Staff ID preview failed: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Could not generate an ID right now.']);
}
