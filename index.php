<?php
require 'config/db.php';
require 'config/functions.php';

$pageTitle = 'Dashboard';

// ── Period selection ────────────────────────────────────────────────────
// Defaults to the current month. Pass ?month=&year= to browse history;
// out-of-range or future values silently fall back to "now".
$currentMonth = (int) date('m');
$currentYear  = (int) date('Y');

$selectedMonth = isset($_GET['month']) ? (int) $_GET['month'] : $currentMonth;
$selectedYear  = isset($_GET['year'])  ? (int) $_GET['year']  : $currentYear;

if ($selectedMonth < 1 || $selectedMonth > 12) {
    $selectedMonth = $currentMonth;
}
if ($selectedYear < 2000 || $selectedYear > $currentYear) {
    $selectedYear = $currentYear;
}
if ($selectedYear === $currentYear && $selectedMonth > $currentMonth) {
    $selectedMonth = $currentMonth;
}

$isCurrentPeriod = ($selectedMonth === $currentMonth && $selectedYear === $currentYear);

$prevMonth = $selectedMonth - 1;
$prevYear  = $selectedYear;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }

$nextMonth = $selectedMonth + 1;
$nextYear  = $selectedYear;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

try {
    function countTotal(PDO $pdo, int $m, int $y): int {
        $s = $pdo->prepare(
            "SELECT COUNT(*) FROM incidents
             WHERE MONTH(incident_date) = ? AND YEAR(incident_date) = ?"
        );
        $s->execute([$m, $y]);
        return (int) $s->fetchColumn();
    }

    function countType(PDO $pdo, string $type, int $m, int $y): int {
        $s = $pdo->prepare(
            "SELECT COUNT(*) FROM incidents
             WHERE FIND_IN_SET(?, incident_type)
               AND MONTH(incident_date) = ?
               AND YEAR(incident_date) = ?"
        );
        $s->execute([$type, $m, $y]);
        return (int) $s->fetchColumn();
    }

    // Selected period
    $totalThisMonth = countTotal($pdo, $selectedMonth, $selectedYear);
    $totalMedical   = countType($pdo, 'Medical',   $selectedMonth, $selectedYear);
    $totalVehicular = countType($pdo, 'Vehicular', $selectedMonth, $selectedYear);
    $totalOthers    = countType($pdo, 'Others',    $selectedMonth, $selectedYear);

    // Prior period, used only for the trend deltas on the stat cards
    $prevTotal     = countTotal($pdo, $prevMonth, $prevYear);
    $prevMedical   = countType($pdo, 'Medical',   $prevMonth, $prevYear);
    $prevVehicular = countType($pdo, 'Vehicular', $prevMonth, $prevYear);
    $prevOthers    = countType($pdo, 'Others',    $prevMonth, $prevYear);

    // ── Recent 5 ────────────────────────────────────────────────────────────
    $recentIncidents = $pdo->query(
        "SELECT reference_number, incident_date, name, incident_type, place_of_incident
         FROM incidents ORDER BY created_at DESC LIMIT 5"
    )->fetchAll();

    // ── Monthly chart (selected year) ──────────────────────────────────────
    $sm = $pdo->prepare(
        "SELECT MONTH(incident_date) m, COUNT(*) total
         FROM incidents WHERE YEAR(incident_date) = ?
         GROUP BY MONTH(incident_date)"
    );
    $sm->execute([$selectedYear]);
    $monthlyData = array_fill(1, 12, 0);
    foreach ($sm->fetchAll() as $r) {
        $monthlyData[(int) $r['m']] = (int) $r['total'];
    }

    // ── Type breakdown (selected year) ──────────────────────────────────────
    $st = $pdo->prepare(
        "SELECT
           SUM(FIND_IN_SET('Medical',incident_type)   > 0) medical,
           SUM(FIND_IN_SET('Vehicular',incident_type) > 0) vehicular,
           SUM(FIND_IN_SET('Others',incident_type)    > 0) others
         FROM incidents WHERE YEAR(incident_date) = ?"
    );
    $st->execute([$selectedYear]);
    $typeData = $st->fetch() ?: ['medical' => 0, 'vehicular' => 0, 'others' => 0];

    // ── Top places (selected year) ──────────────────────────────────────────
    $sp = $pdo->prepare(
        "SELECT place_of_incident, COUNT(*) total
         FROM incidents WHERE YEAR(incident_date) = ?
         GROUP BY place_of_incident ORDER BY total DESC LIMIT 5"
    );
    $sp->execute([$selectedYear]);
    $placesData  = $sp->fetchAll();
    $placeLabels = array_column($placesData, 'place_of_incident');
    $placeCounts = array_map('intval', array_column($placesData, 'total'));

    $dashboardError = false;

} catch (PDOException $e) {
    error_log('[IRMS dashboard] ' . $e->getMessage());
    $totalThisMonth = $totalMedical = $totalVehicular = $totalOthers = 0;
    $prevTotal = $prevMedical = $prevVehicular = $prevOthers = 0;
    $recentIncidents = [];
    $monthlyData = array_fill(1, 12, 0);
    $typeData    = ['medical' => 0, 'vehicular' => 0, 'others' => 0];
    $placeLabels = [];
    $placeCounts = [];
    $dashboardError = true;
}

/**
 * Trend delta for a stat card ("12% vs last month"). Direction is purely
 * descriptive here (up/down/flat) — the template decides what color that maps to.
 */
function trendDelta(int $current, int $previous): array {
    if ($previous === 0) {
        if ($current === 0) {
            return ['label' => 'No change', 'icon' => 'flat', 'tone' => 'flat'];
        }
        return ['label' => 'New this month', 'icon' => 'up', 'tone' => 'up'];
    }
    $pct = (int) round((($current - $previous) / $previous) * 100);
    if ($pct === 0) {
        return ['label' => 'No change', 'icon' => 'flat', 'tone' => 'flat'];
    }
    return $pct > 0
        ? ['label' => $pct . '% vs last month', 'icon' => 'up', 'tone' => 'up']
        : ['label' => abs($pct) . '% vs last month', 'icon' => 'down', 'tone' => 'down'];
}

$deltaTotal     = trendDelta($totalThisMonth, $prevTotal);
$deltaMedical   = trendDelta($totalMedical, $prevMedical);
$deltaVehicular = trendDelta($totalVehicular, $prevVehicular);
$deltaOthers    = trendDelta($totalOthers, $prevOthers);

$monthLabelsFull = ['', 'January', 'February', 'March', 'April', 'May', 'June',
                     'July', 'August', 'September', 'October', 'November', 'December'];
$periodLabel = $monthLabelsFull[$selectedMonth] . ' ' . $selectedYear;

/**
 * Small inline-SVG icon set, self-contained so the dashboard has no
 * dependency on an external icon font. Stroke-based, 24x24 viewbox.
 */
function dashIcon(string $name, int $size = 20): string {
    $paths = [
        'clipboard'  => '<rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4V3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v1"/><path d="M9 11h6M9 15h6"/>',
        'medical'    => '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M12 8v8M8 12h8"/>',
        'car'        => '<path d="M4 16V12l2-5h12l2 5v4"/><path d="M4 16h16"/><circle cx="8" cy="17" r="1.6"/><circle cx="16" cy="17" r="1.6"/>',
        'pin'        => '<path d="M12 21s-6.5-6.1-6.5-11A6.5 6.5 0 0 1 18.5 10c0 4.9-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
        'chart-bar'  => '<path d="M5 20V10M11 20V4M17 20v-7"/>',
        'chart-pie'  => '<path d="M12 3a9 9 0 1 0 9 9h-9V3z"/>',
        'clock'      => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'plus'       => '<path d="M12 5v14M5 12h14"/>',
        'chev-left'  => '<path d="M14 6l-6 6 6 6"/>',
        'chev-right' => '<path d="M10 6l6 6-6 6"/>',
        'up'         => '<path d="M6 17 17 6M9 6h8v8"/>',
        'down'       => '<path d="M6 6 17 17M9 17h8V9"/>',
        'flat'       => '<path d="M5 12h14"/>',
        'refresh'    => '<path d="M4 10a8 8 0 0 1 14.5-4.5M20 5v5h-5"/><path d="M20 14a8 8 0 0 1-14.5 4.5M4 19v-5h5"/>',
        'arrow-right'=> '<path d="M5 12h14M13 6l6 6-6 6"/>',
    ];
    $inner = $paths[$name] ?? '';
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" '
         . 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" '
         . 'aria-hidden="true" focusable="false">' . $inner . '</svg>';
}

require 'partials/header.php';
?>

<div class="dashboard-header">
  <div>
    <h1 class="page-title" style="margin-bottom:4px;">Dashboard <small>&middot; <?= e($periodLabel) ?></small></h1>
    <?php if ($isCurrentPeriod): ?>
      <div class="live-status" id="liveStatus">
        <span class="live-dot" aria-hidden="true"></span>
        <span id="liveStatusText">Updated just now</span>
      </div>
    <?php else: ?>
      <div class="live-status is-historical">
        <?= dashIcon('clock', 14) ?> Historical view &mdash; figures won't auto-update
      </div>
    <?php endif; ?>
  </div>

  <div class="dashboard-header-actions">
    <div class="period-nav" role="group" aria-label="Change month">
      <a class="icon-btn" href="?month=<?= $prevMonth ?>&year=<?= $prevYear ?>" aria-label="Previous month">
        <?= dashIcon('chev-left', 16) ?>
      </a>
      <span class="period-label"><?= e($periodLabel) ?></span>
      <?php if (!$isCurrentPeriod): ?>
        <a class="icon-btn" href="?month=<?= $nextMonth ?>&year=<?= $nextYear ?>" aria-label="Next month">
          <?= dashIcon('chev-right', 16) ?>
        </a>
      <?php else: ?>
        <span class="icon-btn disabled" aria-hidden="true"><?= dashIcon('chev-right', 16) ?></span>
      <?php endif; ?>
    </div>
    <a class="btn" href="add.php">
      <?= dashIcon('plus', 16) ?> New Incident
    </a>
  </div>
</div>

<?php if ($dashboardError): ?>
  <div class="flash error" role="alert">
    Couldn't load the latest dashboard data. Figures below may be incomplete &mdash; try refreshing the page.
  </div>
<?php endif; ?>

<div id="fetchErrorBanner" class="flash error" role="alert" hidden>
  <span>Live updates aren't going through right now &mdash; numbers on screen may be out of date.</span>
  <button type="button" id="retryFetchBtn" class="btn secondary btn-inline"><?= dashIcon('refresh', 14) ?> Retry</button>
</div>

<div class="stats-grid">
  <a class="stat-card total" data-card="total" href="list.php?month=<?= $selectedMonth ?>&year=<?= $selectedYear ?>" aria-label="View all incidents for <?= e($periodLabel) ?>">
    <div class="stat-icon"><?= dashIcon('clipboard') ?></div>
    <div class="stat-info">
      <span class="stat-number" aria-live="polite"><?= number_format($totalThisMonth) ?></span>
      <span class="stat-label">Total This Month</span>
    </div>
    <div class="stat-trend <?= $deltaTotal['tone'] ?>"><?= dashIcon($deltaTotal['icon'], 13) ?> <?= e($deltaTotal['label']) ?></div>
  </a>
  <a class="stat-card medical" data-card="medical" href="list.php?type=Medical&month=<?= $selectedMonth ?>&year=<?= $selectedYear ?>" aria-label="View medical incidents for <?= e($periodLabel) ?>">
    <div class="stat-icon"><?= dashIcon('medical') ?></div>
    <div class="stat-info">
      <span class="stat-number" aria-live="polite"><?= number_format($totalMedical) ?></span>
      <span class="stat-label">Medical</span>
    </div>
    <div class="stat-trend <?= $deltaMedical['tone'] ?>"><?= dashIcon($deltaMedical['icon'], 13) ?> <?= e($deltaMedical['label']) ?></div>
  </a>
  <a class="stat-card vehicular" data-card="vehicular" href="list.php?type=Vehicular&month=<?= $selectedMonth ?>&year=<?= $selectedYear ?>" aria-label="View vehicular incidents for <?= e($periodLabel) ?>">
    <div class="stat-icon"><?= dashIcon('car') ?></div>
    <div class="stat-info">
      <span class="stat-number" aria-live="polite"><?= number_format($totalVehicular) ?></span>
      <span class="stat-label">Vehicular</span>
    </div>
    <div class="stat-trend <?= $deltaVehicular['tone'] ?>"><?= dashIcon($deltaVehicular['icon'], 13) ?> <?= e($deltaVehicular['label']) ?></div>
  </a>
  <a class="stat-card others" data-card="others" href="list.php?type=Others&month=<?= $selectedMonth ?>&year=<?= $selectedYear ?>" aria-label="View other incidents for <?= e($periodLabel) ?>">
    <div class="stat-icon"><?= dashIcon('pin') ?></div>
    <div class="stat-info">
      <span class="stat-number" aria-live="polite"><?= number_format($totalOthers) ?></span>
      <span class="stat-label">Others</span>
    </div>
    <div class="stat-trend <?= $deltaOthers['tone'] ?>"><?= dashIcon($deltaOthers['icon'], 13) ?> <?= e($deltaOthers['label']) ?></div>
  </a>
</div>

<div class="charts-grid">
  <div class="chart-card wide">
    <h3><?= dashIcon('chart-bar', 16) ?> Monthly Incidents &mdash; <?= $selectedYear ?></h3>
    <div class="chart-wrap">
      <div class="chart-skeleton" data-skeleton-for="monthlyChart"></div>
      <canvas id="monthlyChart" height="110" aria-label="Monthly incident bar chart" role="img"></canvas>
    </div>
  </div>
  <div class="chart-card">
    <h3><?= dashIcon('chart-pie', 16) ?> Incident Types</h3>
    <div class="chart-wrap">
      <div class="chart-skeleton" data-skeleton-for="typeChart"></div>
      <canvas id="typeChart" height="200" aria-label="Incident type doughnut chart" role="img"></canvas>
    </div>
  </div>
  <div class="chart-card">
    <h3><?= dashIcon('pin', 16) ?> Top 5 Locations</h3>
    <div class="chart-wrap">
      <div class="chart-skeleton" data-skeleton-for="placesChart"></div>
      <canvas id="placesChart" height="200" aria-label="Top incident locations bar chart" role="img"></canvas>
    </div>
  </div>
</div>

<div class="recent-box">
  <div class="recent-box-header">
    <h3><?= dashIcon('clock', 16) ?> Recent Incidents</h3>
    <a class="view-all-link" href="list.php">View all <?= dashIcon('arrow-right', 14) ?></a>
  </div>
  <table class="recent-table" aria-label="Recent incidents">
    <thead>
      <tr>
        <th scope="col">Ref #</th>
        <th scope="col">Date</th>
        <th scope="col">Name</th>
        <th scope="col">Type</th>
        <th scope="col">Place</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$recentIncidents): ?>
        <tr><td colspan="5" class="empty">No incidents recorded yet. <a href="add.php">Log the first one</a>.</td></tr>
      <?php else: foreach ($recentIncidents as $r): ?>
      <tr class="clickable-row" data-href="view.php?ref=<?= urlencode($r['reference_number']) ?>" tabindex="0">
        <td><span class="ref-badge"><?= e($r['reference_number']) ?></span></td>
        <td><?= date('d/m/Y', strtotime($r['incident_date'])) ?></td>
        <td><?= e($r['name']) ?></td>
        <td><?= typeBadges($r['incident_type']) ?></td>
        <td><?= e($r['place_of_incident']) ?></td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<script src="assets/js/chart.min.js"></script>
<script>
(function () {
  'use strict';

  var isCurrentPeriod = <?= $isCurrentPeriod ? 'true' : 'false' ?>;
  var pollHandle = null;
  var tickHandle = null;
  var lastUpdate = Date.now();
  var consecutiveFailures = 0;

  // ── Clickable recent-incident rows ───────────────────────────────────────
  document.querySelectorAll('tr.clickable-row').forEach(function (row) {
    function go() {
      var href = row.getAttribute('data-href');
      if (href) window.location.href = href;
    }
    row.addEventListener('click', go);
    row.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); }
    });
  });

  // ── Live "Updated Xs ago" ticker ─────────────────────────────────────────
  function refreshTicker() {
    var el = document.getElementById('liveStatusText');
    if (!el) return;
    var secs = Math.round((Date.now() - lastUpdate) / 1000);
    el.textContent = secs < 3 ? 'Updated just now' : 'Updated ' + secs + 's ago';
  }

  // ── Poll the counts API every 30s (current-month view only) ─────────────
  function updateCardCounts() {
    fetch('./api_dashboard_counts.php', {
      method: 'GET',
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    })
      .then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then(function (data) {
        if (!data.success) throw new Error(data.error || 'API error');

        var map = {
          total: data.totalThisMonth,
          medical: data.totalMedical,
          vehicular: data.totalVehicular,
          others: data.totalOthers
        };
        Object.keys(map).forEach(function (key) {
          var el = document.querySelector('[data-card="' + key + '"] .stat-number');
          if (el) el.textContent = Number(map[key]).toLocaleString();
        });

        lastUpdate = Date.now();
        refreshTicker();
        consecutiveFailures = 0;
        var banner = document.getElementById('fetchErrorBanner');
        if (banner) banner.hidden = true;
      })
      .catch(function (err) {
        consecutiveFailures++;
        console.error('Dashboard update error:', err);
        if (consecutiveFailures >= 2) {
          var banner = document.getElementById('fetchErrorBanner');
          if (banner) banner.hidden = false;
        }
      });
  }

  function startPolling() {
    if (!isCurrentPeriod) return;
    updateCardCounts();
    pollHandle = setInterval(updateCardCounts, 30000);
    tickHandle = setInterval(refreshTicker, 1000);
  }

  function stopPolling() {
    if (pollHandle) clearInterval(pollHandle);
    if (tickHandle) clearInterval(tickHandle);
    pollHandle = tickHandle = null;
  }

  document.addEventListener('visibilitychange', function () {
    if (document.hidden) {
      stopPolling();
    } else if (isCurrentPeriod) {
      startPolling();
    }
  });

  var retryBtn = document.getElementById('retryFetchBtn');
  if (retryBtn) retryBtn.addEventListener('click', updateCardCounts);

  startPolling();

  // ── Charts ────────────────────────────────────────────────────────────
  var monthlyData = <?= json_encode(array_values($monthlyData), JSON_THROW_ON_ERROR) ?>;
  var typeData = {
    medical: <?= (int) $typeData['medical'] ?>,
    vehicular: <?= (int) $typeData['vehicular'] ?>,
    others: <?= (int) $typeData['others'] ?>
  };
  var placeLabels = <?= json_encode($placeLabels, JSON_THROW_ON_ERROR) ?>;
  var placeCounts = <?= json_encode($placeCounts, JSON_THROW_ON_ERROR) ?>;
  var monthLabels = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

  function hideSkeleton(canvasId) {
    var el = document.querySelector('[data-skeleton-for="' + canvasId + '"]');
    if (el) el.remove();
  }

  function showEmptyState(canvasId, message) {
    var wrap = document.getElementById(canvasId).closest('.chart-wrap');
    hideSkeleton(canvasId);
    var canvas = document.getElementById(canvasId);
    canvas.style.display = 'none';
    var div = document.createElement('div');
    div.className = 'chart-empty-state';
    div.textContent = message;
    wrap.appendChild(div);
  }

  var monthlyHasData = monthlyData.some(function (v) { return v > 0; });
  if (monthlyHasData) {
    new Chart(document.getElementById('monthlyChart'), {
      type: 'bar',
      data: {
        labels: monthLabels,
        datasets: [{ label: 'Incidents', data: monthlyData, backgroundColor: '#003366', borderRadius: 6 }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
      }
    });
    hideSkeleton('monthlyChart');
  } else {
    showEmptyState('monthlyChart', 'No incidents recorded for ' + <?= json_encode((string) $selectedYear) ?> + ' yet.');
  }

  var typeHasData = (typeData.medical + typeData.vehicular + typeData.others) > 0;
  if (typeHasData) {
    new Chart(document.getElementById('typeChart'), {
      type: 'doughnut',
      data: {
        labels: ['Medical', 'Vehicular', 'Others'],
        datasets: [{
          data: [typeData.medical, typeData.vehicular, typeData.others],
          backgroundColor: ['#e74c3c', '#f39c12', '#2ecc71'],
          borderWidth: 2
        }]
      },
      options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
    hideSkeleton('typeChart');
  } else {
    showEmptyState('typeChart', 'No incidents to break down yet.');
  }

  if (placeLabels.length > 0) {
    new Chart(document.getElementById('placesChart'), {
      type: 'bar',
      data: {
        labels: placeLabels,
        datasets: [{ label: 'Incidents', data: placeCounts, backgroundColor: '#FFD700', borderRadius: 6 }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
      }
    });
    hideSkeleton('placesChart');
  } else {
    showEmptyState('placesChart', 'No locations recorded yet.');
  }
})();
</script>

<?php require 'partials/footer.php'; ?>
