<?php
/**
 * Barangay ID No. generator.
 *
 * Format:  <BARANGAY_CODE>-<YEAR>-<POSITION CODE>-<3-digit number>
 * Example: HUM-2026-BHW-014
 *
 * Each designation has its own counter that restarts every year
 * (table staff_id_sequences).
 */

function format_staff_id(string $positionCode, int $year, int $number): string
{
    return sprintf('%s-%d-%s-%03d', BARANGAY_CODE, $year, $positionCode, $number);
}

/**
 * The ID the NEXT registrant for this position would get.
 * Display only — nothing is reserved, so two people may see the same preview.
 */
function preview_staff_id(string $positionCode): string
{
    $year = (int)date('Y');
    $stmt = db()->prepare('SELECT last_no FROM staff_id_sequences WHERE position_code = ? AND year = ?');
    $stmt->execute([$positionCode, $year]);
    $last = (int)($stmt->fetchColumn() ?: 0);
    return format_staff_id($positionCode, $year, $last + 1);
}

/**
 * Take the next number for real. MUST be called inside a transaction:
 * the row lock (FOR UPDATE) makes simultaneous registrations wait their turn,
 * so no two accounts ever get the same ID.
 */
function reserve_staff_id(PDO $pdo, string $positionCode): string
{
    $year = (int)date('Y');

    // Make sure the counter row exists
    $pdo->prepare(
        'INSERT INTO staff_id_sequences (position_code, year, last_no) VALUES (?, ?, 0)
         ON DUPLICATE KEY UPDATE last_no = last_no'
    )->execute([$positionCode, $year]);

    // Lock it, read it, bump it
    $stmt = $pdo->prepare(
        'SELECT last_no FROM staff_id_sequences WHERE position_code = ? AND year = ? FOR UPDATE'
    );
    $stmt->execute([$positionCode, $year]);
    $next = (int)$stmt->fetchColumn() + 1;

    $pdo->prepare('UPDATE staff_id_sequences SET last_no = ? WHERE position_code = ? AND year = ?')
        ->execute([$next, $positionCode, $year]);

    return format_staff_id($positionCode, $year, $next);
}
