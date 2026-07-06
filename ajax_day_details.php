<?php
/**
 * ajax_day_details.php — Estancia MDRRMO IRMS
 * Returns JSON with the incidents and MDRRMO events recorded on one date.
 * Called by calendar.php when the user clicks a day cell.
 *
 * GET ?date=YYYY-MM-DD
 */
require 'config/db.php';
require 'config/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$date = $_GET['date'] ?? '';
$d    = DateTime::createFromFormat('Y-m-d', $date);

if (!$d || $d->format('Y-m-d') !== $date) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid date']);
    exit;
}

try {
    $details = getDayDetails($pdo, $date);

    echo json_encode([
        'success'   => true,
        'date'      => $date,
        'dateLabel' => $d->format('l, F j, Y'),
        'incidents' => $details['incidents'],
        'events'    => $details['events'],
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (PDOException $e) {
    error_log('[IRMS ajax_day_details] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
