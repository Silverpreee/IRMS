<?php
require 'config/db.php';
require 'config/functions.php';

$pageTitle = 'Incident List';

try {
    $addresses = getAddresses($pdo);
    $places    = getPlaces($pdo);

    [$sqlWhere, $params] = buildFilters($_GET, $addresses, $places);

    // ── Pagination ───────────────────────────────────────────────────────────
    $perPage = 15;
    $page    = max(1, (int) ($_GET['page'] ?? 1));
    $offset  = ($page - 1) * $perPage;

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM incidents" . $sqlWhere);
    $countStmt->execute($params);
    $totalRows  = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));

    // Clamp page to valid range
    $page   = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    // ── Fetch rows ──────────────────────────────────────────────────────────
    $sql = "SELECT reference_number, incident_date, incident_time, name, gender, address,
                   incident_type, place_of_incident
            FROM incidents" . $sqlWhere . "
            ORDER BY incident_date DESC, incident_time DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    $incidents = $stmt->fetchAll();

    // ── Distinct years ──────────────────────────────────────────────────────
    $years = $pdo->query(
        "SELECT DISTINCT YEAR(incident_date) y FROM incidents ORDER BY y DESC"
    )->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    error_log('[IRMS list] ' . $e->getMessage());
    $incidents  = [];
    $years      = [];
    $addresses  = $addresses ?? [];
    $places     = $places ?? [];
    $totalRows  = 0;
    $totalPages = 1;
    $page       = 1;
}

$months = [
    1 => 'January', 2 => 'February', 3 => 'March',    4 => 'April',
    5 => 'May',     6 => 'June',     7 => 'July',      8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
];

/** Build query string preserving current filters but overriding specific keys. */
function qs(array $overrides = []): string {
    $merged = array_merge($_GET, $overrides);
    foreach ($merged as $k => $v) {
        if ($v === '' || $v === null) unset($merged[$k]);
    }
    return '?' . http_build_query($merged);
}

require 'partials/header.php';
?>

<h1 class="page-title">Incident List</h1>

<form method="GET" action="list.php" class="filters-bar" role="search">
  <div class="form-group">
    <label for="f_search">Search Name</label>
    <input type="search" id="f_search" name="search"
           placeholder="Enter name…" value="<?= e($_GET['search'] ?? '') ?>"
           maxlength="100">
  </div>
  <div class="form-group">
    <label for="f_year">Year</label>
    <select id="f_year" name="year">
      <option value="">All Years</option>
      <?php foreach ($years as $y): ?>
        <option value="<?= e((string) $y) ?>"
          <?= (string) ($_GET['year'] ?? '') === (string) $y ? 'selected' : '' ?>>
          <?= e((string) $y) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group">
    <label for="f_month">Month</label>
    <select id="f_month" name="month">
      <option value="">All Months</option>
      <?php foreach ($months as $num => $label): ?>
        <option value="<?= $num ?>"
          <?= (string) ($_GET['month'] ?? '') === (string) $num ? 'selected' : '' ?>>
          <?= e($label) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group">
    <label for="f_day">Day</label>
    <input type="number" id="f_day" name="day" min="1" max="31"
           placeholder="Day" value="<?= e($_GET['day'] ?? '') ?>">
  </div>
  <div class="form-group">
    <label for="f_address">Address</label>
    <select id="f_address" name="address">
      <option value="">All Addresses</option>
      <?php foreach ($addresses as $a): ?>
        <option value="<?= e($a) ?>" <?= ($_GET['address'] ?? '') === $a ? 'selected' : '' ?>><?= e($a) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group">
    <label for="f_place">Place of Incident</label>
    <select id="f_place" name="place">
      <option value="">All Places</option>
      <?php foreach ($places as $p): ?>
        <option value="<?= e($p) ?>" <?= ($_GET['place'] ?? '') === $p ? 'selected' : '' ?>><?= e($p) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group">
    <label for="f_type">Type</label>
    <select id="f_type" name="type">
      <option value="">All Types</option>
      <?php foreach (ALLOWED_TYPES as $t): ?>
        <option value="<?= e($t) ?>" <?= ($_GET['type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group" style="flex:0;">
    <label>&nbsp;</label>
    <div style="display:flex; gap:8px;">
      <button type="submit" class="btn">🔍 Filter</button>
      <a href="list.php" class="btn secondary">Reset</a>
    </div>
  </div>
</form>

<div class="recent-box">
  <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
    <h3 style="margin:0;">📋 <?= $totalRows ?> Incident<?= $totalRows === 1 ? '' : 's' ?> Found</h3>
    <a href="export_csv.php<?= e(qs()) ?>" class="btn secondary">⬇️ Export CSV</a>
  </div>

  <table class="data-table" aria-label="Incident list">
    <thead>
      <tr>
        <th scope="col">Ref #</th>
        <th scope="col">Date</th>
        <th scope="col">Time</th>
        <th scope="col">Name</th>
        <th scope="col">Gender</th>
        <th scope="col">Address</th>
        <th scope="col">Type</th>
        <th scope="col">Place</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$incidents): ?>
        <tr><td colspan="8" class="empty">No incidents match your filters.</td></tr>
      <?php else: foreach ($incidents as $r): ?>
      <tr>
        <td><span class="ref-badge"><?= e($r['reference_number']) ?></span></td>
        <td><?= date('d/m/Y', strtotime($r['incident_date'])) ?></td>
        <td><?= date('h:i A', strtotime($r['incident_time'])) ?></td>
        <td><?= e($r['name']) ?></td>
        <td><?= e($r['gender']) ?></td>
        <td><?= e($r['address']) ?></td>
        <td><?= typeBadges($r['incident_type']) ?></td>
        <td><?= e($r['place_of_incident']) ?></td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>

  <?php if ($totalPages > 1): ?>
  <nav class="pagination" aria-label="Pagination">
    <a href="<?= e(qs(['page' => max(1, $page - 1)])) ?>"
       class="btn secondary <?= $page <= 1 ? 'disabled' : '' ?>"
       <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>‹ Prev</a>
    <span class="page-info">Page <?= $page ?> of <?= $totalPages ?></span>
    <a href="<?= e(qs(['page' => min($totalPages, $page + 1)])) ?>"
       class="btn secondary <?= $page >= $totalPages ? 'disabled' : '' ?>"
       <?= $page >= $totalPages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Next ›</a>
  </nav>
  <?php endif; ?>
</div>

<?php require 'partials/footer.php'; ?>