<?php
/**
 * ajax_barangays.php — Estancia MDRRMO IRMS
 * Returns a JSON array of barangay names for the requested municipality.
 * Called by encode.php when the user changes the Municipality dropdown.
 *
 * GET ?municipality=Estancia  →  ["Barangay Bayas", "Barangay Bayuyan", ...]
 */
require 'config/db.php';
require 'config/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Only respond to GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$municipality = trim($_GET['municipality'] ?? '');

if ($municipality === '') {
    echo json_encode([]);
    exit;
}

// Validate municipality against known values before querying
$knownMunicipalities = getMunicipalities($pdo);
if (!in_array($municipality, $knownMunicipalities, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid municipality']);
    exit;
}

try {
    $barangays = getBarangaysByMunicipality($pdo, $municipality);
    echo json_encode($barangays, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (PDOException $e) {
    error_log('[IRMS ajax_barangays] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
exit;
