<?php
/**
 * AJAX endpoint for dashboard card counts — Estancia MDRRMO IRMS
 * Returns JSON with current incident counts for the stat cards.
 *
 * Does NOT require functions.php (avoids session_start() header conflicts
 * and the municipalities table query that may not exist yet).
 */
require 'config/db.php';

// Buffer output so any stray PHP warnings don't corrupt the JSON
ob_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

$response = [
    'success' => false,
    'error'   => null,
];

try {
    if (!isset($pdo)) {
        throw new Exception('Database connection not available');
    }

    $currentMonth = (int) date('m');
    $currentYear  = (int) date('Y');

    // Single query: total + all three type counts for the current month/year
    $s = $pdo->prepare(
        "SELECT
            COUNT(*)                                          AS total,
            SUM(FIND_IN_SET('Medical',   incident_type) > 0) AS medical,
            SUM(FIND_IN_SET('Vehicular', incident_type) > 0) AS vehicular,
            SUM(FIND_IN_SET('Others',    incident_type) > 0) AS others
         FROM incidents
         WHERE MONTH(incident_date) = :m
           AND YEAR(incident_date)  = :y"
    );
    $s->execute([':m' => $currentMonth, ':y' => $currentYear]);
    $row = $s->fetch(PDO::FETCH_ASSOC);

    $response['success']        = true;
    $response['totalThisMonth'] = (int) ($row['total']     ?? 0);
    $response['totalMedical']   = (int) ($row['medical']   ?? 0);
    $response['totalVehicular'] = (int) ($row['vehicular'] ?? 0);
    $response['totalOthers']    = (int) ($row['others']    ?? 0);
    $response['timestamp']      = date('Y-m-d H:i:s');

} catch (Exception $e) {
    http_response_code(500);
    $response['error'] = $e->getMessage();
    error_log('[API dashboard] ' . $e->getMessage());
}

// Discard any stray output (PHP warnings, notices) before sending JSON
ob_end_clean();

echo json_encode($response, JSON_THROW_ON_ERROR);
