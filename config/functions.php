<?php
/**
 * Helper functions — Estancia MDRRMO IRMS
 */

// ─── Session (start once) ────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
        // 'cookie_secure' => true,  // uncomment when HTTPS is enabled
    ]);
}

// ─── CSRF Protection ─────────────────────────────────────────────────────────

/**
 * Generate (or reuse) a CSRF token for the current session.
 */
function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify the submitted CSRF token; die on failure.
 */
function verifyCSRFToken(): void {
    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';

    if (!$expected || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        error_log('[IRMS CSRF] Token mismatch from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        die("Security check failed. Please go back and try again.");
    }

    // Rotate token after each successful POST
    unset($_SESSION['csrf_token']);
}

// ─── Rate Limiting ───────────────────────────────────────────────────────────

/**
 * Simple in-session rate limiter for form submissions.
 * Max $maxAttempts per $windowSeconds per IP.
 */
function checkRateLimit(int $maxAttempts = 10, int $windowSeconds = 3600): void {
    $ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $key = 'rl_' . md5($ip);
    $now = time();

    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 0, 'window_start' => $now];
    }

    // Reset window if expired
    if ($now - $_SESSION[$key]['window_start'] > $windowSeconds) {
        $_SESSION[$key] = ['count' => 0, 'window_start' => $now];
    }

    $_SESSION[$key]['count']++;

    if ($_SESSION[$key]['count'] > $maxAttempts) {
        http_response_code(429);
        error_log('[IRMS Rate] IP ' . $ip . ' exceeded ' . $maxAttempts . ' submissions/hour.');
        die("Too many submissions. Please wait before trying again.");
    }
}

// ─── Reference Number ────────────────────────────────────────────────────────

function generateRefNumber(PDO $pdo): string {
    $year = date('Y');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM incidents WHERE YEAR(incident_date) = ?");
    $stmt->execute([$year]);
    $count = (int) $stmt->fetchColumn();
    return 'IRMS-' . $year . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
}

// ─── Lookup tables (use prepared statements) ─────────────────────────────────

function getAddresses(PDO $pdo): array {
    $stmt = $pdo->prepare("SELECT barangay_name FROM addresses ORDER BY barangay_name");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Return barangays for a given municipality name (for AJAX endpoint).
 */
function getBarangaysByMunicipality(PDO $pdo, string $municipalityName): array {
    $stmt = $pdo->prepare(
        "SELECT a.barangay_name
         FROM addresses a
         JOIN municipalities m ON a.municipality_id = m.id
         WHERE m.municipality_name = :muni
         ORDER BY a.barangay_name"
    );
    $stmt->execute([':muni' => $municipalityName]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Return all barangays as municipality_name => [barangay, ...] map.
 * Embedded in the page for instant client-side filtering.
 */
function getBarangayMap(PDO $pdo): array {
    $stmt = $pdo->prepare(
        "SELECT m.municipality_name, a.barangay_name
         FROM addresses a
         JOIN municipalities m ON a.municipality_id = m.id
         ORDER BY m.id, a.barangay_name"
    );
    $stmt->execute();
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[$row['municipality_name']][] = $row['barangay_name'];
    }
    return $map;
}

function getPlaces(PDO $pdo): array {
    $stmt = $pdo->prepare("SELECT place_name FROM places ORDER BY id");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function getMunicipalities(PDO $pdo): array {
    $stmt = $pdo->prepare(
        "SELECT municipality_name FROM municipalities
         ORDER BY (municipality_name = 'Others'), municipality_name"
    );
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ─── Input validation helpers ────────────────────────────────────────────────

/** Allowed incident types — single source of truth */
const ALLOWED_TYPES = ['Medical', 'Vehicular', 'Others'];

/**
 * Sanitise and whitelist incident_type checkboxes.
 */
function sanitiseTypes(array $raw): array {
    return array_values(array_intersect($raw, ALLOWED_TYPES));
}

// ─── Filter builder for list.php ─────────────────────────────────────────────

function buildFilters(array $get, array $addresses = [], array $places = [], array $municipalities = []): array {
    $search       = trim($get['search']       ?? '');
    $year         = $get['year']              ?? '';
    $month        = $get['month']             ?? '';
    $day          = $get['day']               ?? '';
    $type         = $get['type']              ?? '';
    $municipality = $get['municipality']      ?? '';
    $address      = $get['address']           ?? '';
    $place        = $get['place']             ?? '';

    $where  = [];
    $params = [];

    if ($search !== '') {
        $where[] = "name LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }
    if ($year !== '' && ctype_digit((string)$year) && (int)$year >= 2000) {
        $where[] = "YEAR(incident_date) = :year";
        $params[':year'] = (int)$year;
    }
    if ($month !== '' && ctype_digit((string)$month) && (int)$month >= 1 && (int)$month <= 12) {
        $where[] = "MONTH(incident_date) = :month";
        $params[':month'] = (int)$month;
    }
    if ($day !== '' && ctype_digit((string)$day) && (int)$day >= 1 && (int)$day <= 31) {
        $where[] = "DAY(incident_date) = :day";
        $params[':day'] = (int)$day;
    }
    if (in_array($type, ALLOWED_TYPES, true)) {
        $where[] = "FIND_IN_SET(:type, incident_type)";
        $params[':type'] = $type;
    }
    // Municipality, Address, and Place are validated against their lookup tables.
    if ($municipality !== '' && in_array($municipality, $municipalities, true)) {
        $where[] = "municipality = :municipality";
        $params[':municipality'] = $municipality;
    }
    if ($address !== '' && in_array($address, $addresses, true)) {
        $where[] = "address = :address";
        $params[':address'] = $address;
    }
    if ($place !== '' && in_array($place, $places, true)) {
        $where[] = "place_of_incident = :place";
        $params[':place'] = $place;
    }

    $sqlWhere = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
    return [$sqlWhere, $params];
}

// ─── Calendar / Events (Calendar Organizer feature) ─────────────────────────

/** Allowed event categories — single source of truth */
const EVENT_CATEGORIES = ['Drill', 'Meeting', 'Duty Shift', 'Deployment', 'Others'];

/**
 * Map of day-of-month => incident count, for a given year/month.
 * Used to draw the small incident indicator on each calendar cell.
 */
function getIncidentCountsByDateForMonth(PDO $pdo, int $year, int $month): array {
    $stmt = $pdo->prepare(
        "SELECT DAY(incident_date) d, COUNT(*) total
         FROM incidents
         WHERE YEAR(incident_date) = :y AND MONTH(incident_date) = :m
         GROUP BY DAY(incident_date)"
    );
    $stmt->execute([':y' => $year, ':m' => $month]);
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[(int) $r['d']] = (int) $r['total'];
    }
    return $out;
}

/**
 * Map of day-of-month => array of events, for a given year/month.
 */
function getEventsForMonth(PDO $pdo, int $year, int $month): array {
    $stmt = $pdo->prepare(
        "SELECT id, title, description, event_date, event_time, category
         FROM events
         WHERE YEAR(event_date) = :y AND MONTH(event_date) = :m
         ORDER BY event_date, event_time"
    );
    $stmt->execute([':y' => $year, ':m' => $month]);

    $byDay = [];
    foreach ($stmt->fetchAll() as $r) {
        $d = (int) date('j', strtotime($r['event_date']));
        $byDay[$d][] = $r;
    }
    return $byDay;
}

/**
 * Everything happening on one specific date: incidents + MDRRMO events.
 * Used by ajax_day_details.php to populate the day-detail modal.
 */
function getDayDetails(PDO $pdo, string $date): array {
    $inc = $pdo->prepare(
        "SELECT reference_number, incident_time, name, incident_type, place_of_incident
         FROM incidents
         WHERE incident_date = :d
         ORDER BY incident_time"
    );
    $inc->execute([':d' => $date]);

    $ev = $pdo->prepare(
        "SELECT id, title, description, event_time, category
         FROM events
         WHERE event_date = :d
         ORDER BY event_time"
    );
    $ev->execute([':d' => $date]);

    return [
        'incidents' => $inc->fetchAll(),
        'events'    => $ev->fetchAll(),
    ];
}

/**
 * Next N upcoming events (today onward), for the sidebar widget.
 */
function getUpcomingEvents(PDO $pdo, int $limit = 5): array {
    $stmt = $pdo->prepare(
        "SELECT id, title, event_date, event_time, category
         FROM events
         WHERE event_date >= CURDATE()
         ORDER BY event_date, event_time
         LIMIT :lim"
    );
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/** CSS class for a given event category badge/chip. */
function eventCategoryClass(string $cat): string {
    $map = [
        'Drill'      => 'evt-drill',
        'Meeting'    => 'evt-meeting',
        'Duty Shift' => 'evt-duty',
        'Deployment' => 'evt-deployment',
        'Others'     => 'evt-others',
    ];
    return $map[$cat] ?? 'evt-others';
}

// ─── Settings — manageable dropdown lists ────────────────────────────────────

/**
 * Categories editable from settings.php, keyed by their `list_options.category`
 * value, mapped to a display label. Add an entry here to expose a new
 * manageable dropdown list in Settings.
 */
const SETTINGS_LIST_CATEGORIES = [
    'driver'       => 'Driver',
    'vehicle_type' => 'Vehicle Type',
    'responder'    => 'Responder',
];

/**
 * Options for a category as [{id, value}, ...], for rendering the
 * management UI (needs the id so each row can be deleted).
 */
function getListOptionsWithIds(PDO $pdo, string $category): array {
    $stmt = $pdo->prepare(
        "SELECT id, value FROM list_options
         WHERE category = :cat
         ORDER BY sort_order, value"
    );
    $stmt->execute([':cat' => $category]);
    return $stmt->fetchAll();
}

/**
 * Plain option values for a category, for populating a <select> on
 * the Encode Incident form (or validating a submitted value).
 */
function getListOptionValues(PDO $pdo, string $category): array {
    $stmt = $pdo->prepare(
        "SELECT value FROM list_options
         WHERE category = :cat
         ORDER BY sort_order, value"
    );
    $stmt->execute([':cat' => $category]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Add a new option to a category. Duplicate values are silently ignored
 * (case-sensitive exact match) thanks to the unique key on (category, value).
 */
function addListOption(PDO $pdo, string $category, string $value): bool {
    $value = trim($value);
    if ($value === '' || !isset(SETTINGS_LIST_CATEGORIES[$category])) {
        return false;
    }
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO list_options (category, value) VALUES (:cat, :val)"
    );
    return $stmt->execute([':cat' => $category, ':val' => $value]);
}

/**
 * Remove an option by id. Scoped to the given category so a stray/forged
 * id can't be used to delete a row belonging to a different list.
 */
function deleteListOption(PDO $pdo, string $category, int $id): bool {
    if (!isset(SETTINGS_LIST_CATEGORIES[$category])) {
        return false;
    }
    $stmt = $pdo->prepare("DELETE FROM list_options WHERE id = :id AND category = :cat");
    return $stmt->execute([':id' => $id, ':cat' => $category]);
}

// ─── Output helpers ──────────────────────────────────────────────────────────

/** HTML-escape shorthand */
function e(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Render coloured type badges */
function typeBadges(string $types): string {
    $colors = [
        'Medical'   => 'badge-medical',
        'Vehicular' => 'badge-vehicular',
        'Others'    => 'badge-others',
    ];
    $out = '';
    foreach (explode(',', $types) as $t) {
        $t = trim($t);
        if ($t === '') continue;
        $cls = $colors[$t] ?? 'badge-others';
        $out .= '<span class="badge ' . $cls . '">' . e($t) . '</span> ';
    }
    return $out;
}