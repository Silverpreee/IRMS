<?php
/**
 * CSV export for the Incident List — Estancia MDRRMO IRMS
 * Honours the exact same filters as list.php (search, year, month, day,
 * type, address, place) but exports every matching row, not just one page.
 */
require 'config/db.php';
require 'config/functions.php';

try {
    $municipalities = getMunicipalities($pdo);
    $addresses      = getAddresses($pdo);
    $places         = getPlaces($pdo);

    [$sqlWhere, $params] = buildFilters($_GET, $addresses, $places, $municipalities);

    $sql = "SELECT reference_number, incident_date, incident_time, name, gender,
                   municipality, address, street,
                   incident_type, place_of_incident, vehicle_type, helmet,
                   nature_of_illness, mechanism_of_injury, driver, responder, remarks
            FROM incidents" . $sqlWhere . "
            ORDER BY incident_date DESC, incident_time DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('[IRMS export] ' . $e->getMessage());
    http_response_code(500);
    die('Unable to generate export at this time. Please try again later.');
}

$filename = 'irms_incidents_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');

// UTF-8 BOM so Excel renders special characters correctly.
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'Reference Number', 'Date', 'Time', 'Name', 'Gender',
    'Municipality', 'Barangay', 'Street / Purok',
    'Type', 'Place of Incident', 'Vehicle Type', 'Helmet Worn',
    'Nature of Illness', 'Mechanism of Injury', 'Driver', 'Responder', 'Remarks',
]);

foreach ($rows as $r) {
    fputcsv($out, [
        $r['reference_number'],
        date('d/m/Y', strtotime($r['incident_date'])),
        date('h:i A', strtotime($r['incident_time'])),
        $r['name'],
        $r['gender'],
        $r['municipality'],
        $r['address'],
        $r['street'],
        $r['incident_type'],
        $r['place_of_incident'],
        $r['vehicle_type'],
        $r['helmet'],
        $r['nature_of_illness'],
        $r['mechanism_of_injury'],
        $r['driver'],
        $r['responder'],
        $r['remarks'],
    ]);
}

fclose($out);
exit;