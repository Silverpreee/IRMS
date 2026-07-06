<?php
/**
 * calendar.php — Calendar Organizer — Estancia MDRRMO IRMS
 *
 * Month view that overlays two things on the same grid:
 *   - Incidents already recorded in `incidents` (read-only, small red pill)
 *   - MDRRMO events/reminders in `events` (Drill, Meeting, Duty Shift,
 *     Deployment, Others) which can be added and deleted here.
 *
 * Clicking any day opens a modal listing everything on that date.
 */
require 'config/db.php';
require 'config/functions.php';

$pageTitle = 'Calendar';
$errors    = [];
$success   = false;

// ── Resolve the month being viewed ───────────────────────────────────────
$today = new DateTime();
$year  = isset($_GET['y']) ? (int) $_GET['y'] : (int) $today->format('Y');
$month = isset($_GET['m']) ? (int) $_GET['m'] : (int) $today->format('n');

if ($month < 1)  { $month = 12; $year--; }
if ($month > 12) { $month = 1;  $year++; }
if ($year < 2000) $year = 2000;
if ($year > 2100) $year = 2100;

// ── Handle: Add Event ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_event') {
    verifyCSRFToken();
    checkRateLimit(30, 3600);

    $title = trim($_POST['title']       ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $date  = $_POST['event_date']       ?? '';
    $time  = $_POST['event_time']       ?? '';
    $cat   = $_POST['category']         ?? '';

    $parsedDate = DateTime::createFromFormat('Y-m-d', $date);

    if ($title === '') {
        $errors[] = "Event title is required.";
    } elseif (mb_strlen($title) > 255) {
        $errors[] = "Event title must be 255 characters or fewer.";
    }

    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
        $errors[] = "A valid event date is required.";
    }

    if (!in_array($cat, EVENT_CATEGORIES, true)) {
        $errors[] = "Please choose a valid category.";
    }

    if (mb_strlen($desc) > 1000) {
        $errors[] = "Description must be 1 000 characters or fewer.";
    }

    if (!$errors) {
        try {
            $ins = $pdo->prepare(
                "INSERT INTO events (title, description, event_date, event_time, category)
                 VALUES (:title, :desc, :date, :time, :cat)"
            );
            $ins->execute([
                ':title' => $title,
                ':desc'  => $desc !== '' ? $desc : null,
                ':date'  => $date,
                ':time'  => $time !== '' ? $time : null,
                ':cat'   => $cat,
            ]);
            $success = true;
            // Jump the view to the month the new event belongs to
            $year  = (int) $parsedDate->format('Y');
            $month = (int) $parsedDate->format('n');
        } catch (PDOException $e) {
            error_log('[IRMS calendar add_event] ' . $e->getMessage());
            $errors[] = "A database error occurred. Please try again.";
        }
    }
}

// ── Handle: Delete Event ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_event') {
    verifyCSRFToken();

    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        try {
            $del = $pdo->prepare("DELETE FROM events WHERE id = ?");
            $del->execute([$id]);
        } catch (PDOException $e) {
            error_log('[IRMS calendar delete_event] ' . $e->getMessage());
        }
    }
    header('Location: calendar.php?y=' . $year . '&m=' . $month);
    exit;
}

// ── Load data for the grid ────────────────────────────────────────────────
try {
    $incidentCounts = getIncidentCountsByDateForMonth($pdo, $year, $month);
    $eventsByDay    = getEventsForMonth($pdo, $year, $month);
    $upcoming       = getUpcomingEvents($pdo, 6);
} catch (PDOException $e) {
    error_log('[IRMS calendar] ' . $e->getMessage());
    $incidentCounts = [];
    $eventsByDay    = [];
    $upcoming       = [];
}

// ── Build the grid geometry ───────────────────────────────────────────────
$firstOfMonth = new DateTime(sprintf('%04d-%02d-01', $year, $month));
$daysInMonth  = (int) $firstOfMonth->format('t');
$startWeekday = (int) $firstOfMonth->format('w'); // 0=Sun ... 6=Sat
$monthLabel   = $firstOfMonth->format('F Y');
$todayStr     = $today->format('Y-m-d');

$prevMonth = $month - 1; $prevYear = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }
$nextMonth = $month + 1; $nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

$weekdayLabels = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

require 'partials/header.php';
?>

<h1 class="page-title">Calendar Organizer</h1>

<?php if ($success): ?>
  <div class="flash success" role="alert">✅ Event added to the calendar.</div>
<?php endif; ?>

<?php if ($errors): ?>
  <div class="flash error" role="alert">
    ❌ Please fix the following:
    <ul>
      <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="cal-toolbar">
  <div class="cal-nav">
    <a class="btn secondary" href="calendar.php?y=<?= $prevYear ?>&m=<?= $prevMonth ?>">‹ Prev</a>
    <span class="cal-month-label"><?= e($monthLabel) ?></span>
    <a class="btn secondary" href="calendar.php?y=<?= $nextYear ?>&m=<?= $nextMonth ?>">Next ›</a>
  </div>
  <div class="cal-actions">
    <a class="btn secondary" href="calendar.php">Today</a>
    <button type="button" class="btn gold" id="openAddEventBtn">＋ Add Event</button>
  </div>
</div>

<div class="cal-layout">
  <div class="cal-grid-card">
    <div class="cal-weekdays">
      <?php foreach ($weekdayLabels as $wl): ?><div><?= $wl ?></div><?php endforeach; ?>
    </div>
    <div class="cal-grid">
      <?php for ($i = 0; $i < $startWeekday; $i++): ?>
        <div class="cal-day empty"></div>
      <?php endfor; ?>

      <?php for ($day = 1; $day <= $daysInMonth; $day++):
        $dateStr  = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $isToday  = $dateStr === $todayStr;
        $incCount = $incidentCounts[$day] ?? 0;
        $dayEvents = $eventsByDay[$day] ?? [];
      ?>
        <div class="cal-day<?= $isToday ? ' today' : '' ?>" data-date="<?= e($dateStr) ?>">
          <div class="cal-day-num">
            <span><?= $day ?></span>
            <?php if ($incCount > 0): ?>
              <span class="cal-incident-pill">🚨 <?= $incCount ?></span>
            <?php endif; ?>
          </div>
          <div class="cal-day-chips">
            <?php foreach (array_slice($dayEvents, 0, 2) as $ev): ?>
              <span class="cal-chip <?= eventCategoryClass($ev['category']) ?>"><?= e($ev['title']) ?></span>
            <?php endforeach; ?>
            <?php if (count($dayEvents) > 2): ?>
              <span class="cal-chip-more">+<?= count($dayEvents) - 2 ?> more</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endfor; ?>
    </div>
  </div>

  <div class="cal-sidebar-card">
    <h3>📅 Upcoming Events</h3>
    <?php if (!$upcoming): ?>
      <p class="cal-detail-empty">No upcoming events scheduled.</p>
    <?php else: foreach ($upcoming as $u): ?>
      <div class="cal-upcoming-item">
        <span class="cal-upcoming-title"><?= e($u['title']) ?></span>
        <span class="cal-upcoming-meta">
          <span class="cal-chip <?= eventCategoryClass($u['category']) ?>"><?= e($u['category']) ?></span>
          <?= date('M j, Y', strtotime($u['event_date'])) ?>
          <?= $u['event_time'] ? '· ' . date('h:i A', strtotime($u['event_time'])) : '' ?>
        </span>
        <form method="POST" action="calendar.php?y=<?= $year ?>&m=<?= $month ?>" class="cal-delete-form"
              onsubmit="return confirm('Remove this event?');">
          <input type="hidden" name="action" value="delete_event">
          <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
          <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
          <button type="submit" class="cal-delete-btn">Remove</button>
        </form>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<!-- ── Add Event Modal ─────────────────────────────────────────────────── -->
<div class="cal-modal-overlay" id="addEventOverlay">
  <div class="cal-modal">
    <div class="cal-modal-header">
      <h3>＋ Add Event</h3>
      <button type="button" class="cal-modal-close" data-close="addEventOverlay">&times;</button>
    </div>
    <form method="POST" action="calendar.php?y=<?= $year ?>&m=<?= $month ?>" id="addEventForm" autocomplete="off">
      <input type="hidden" name="action" value="add_event">
      <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

      <div class="form-group" style="margin-bottom:14px;">
        <label for="ev_title">Title *</label>
        <input type="text" id="ev_title" name="title" maxlength="255" required>
      </div>

      <div class="form-grid" style="margin-bottom:14px;">
        <div class="form-group">
          <label for="ev_date">Date *</label>
          <input type="date" id="ev_date" name="event_date" required>
        </div>
        <div class="form-group">
          <label for="ev_time">Time <span class="optional">(optional)</span></label>
          <input type="time" id="ev_time" name="event_time">
        </div>
      </div>

      <div class="form-group" style="margin-bottom:14px;">
        <label for="ev_category">Category *</label>
        <select id="ev_category" name="category" required>
          <?php foreach (EVENT_CATEGORIES as $cat): ?>
            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom:8px;">
        <label for="ev_desc">Notes <span class="optional">(optional)</span></label>
        <textarea id="ev_desc" name="description" maxlength="1000" rows="3"></textarea>
      </div>

      <div class="form-actions">
        <div></div>
        <div class="form-actions-right">
          <button type="button" class="btn secondary" data-close="addEventOverlay">Cancel</button>
          <button type="submit" class="btn">Save Event</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- ── Day Details Modal ───────────────────────────────────────────────── -->
<div class="cal-modal-overlay" id="dayDetailsOverlay">
  <div class="cal-modal">
    <div class="cal-modal-header">
      <h3 id="dayDetailsTitle">Day Details</h3>
      <button type="button" class="cal-modal-close" data-close="dayDetailsOverlay">&times;</button>
    </div>
    <div id="dayDetailsBody">
      <p class="cal-detail-empty">Loading…</p>
    </div>
    <div class="form-actions" style="margin-top:18px;">
      <div></div>
      <div class="form-actions-right">
        <button type="button" class="btn gold" id="addEventForDayBtn">＋ Add Event This Day</button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  var CSRF = <?= json_encode(generateCSRFToken(), JSON_THROW_ON_ERROR) ?>;
  var YEAR  = <?= (int) $year ?>;
  var MONTH = <?= (int) $month ?>;

  var addOverlay   = document.getElementById('addEventOverlay');
  var dayOverlay    = document.getElementById('dayDetailsOverlay');
  var addForm       = document.getElementById('addEventForm');
  var evDateField   = document.getElementById('ev_date');
  var dayBody        = document.getElementById('dayDetailsBody');
  var dayTitle        = document.getElementById('dayDetailsTitle');
  var addForDayBtn    = document.getElementById('addEventForDayBtn');
  var selectedDate     = null;

  function openModal(el)  { el.classList.add('open'); }
  function closeModal(el) { el.classList.remove('open'); }

  document.querySelectorAll('[data-close]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      closeModal(document.getElementById(btn.getAttribute('data-close')));
    });
  });

  [addOverlay, dayOverlay].forEach(function (ov) {
    ov.addEventListener('click', function (e) {
      if (e.target === ov) closeModal(ov);
    });
  });

  document.getElementById('openAddEventBtn').addEventListener('click', function () {
    addForm.reset();
    evDateField.value = new Date().toISOString().slice(0, 10);
    openModal(addOverlay);
  });

  function escapeHtml(str) {
    var d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
  }

  function categoryClass(cat) {
    var map = {
      'Drill': 'evt-drill', 'Meeting': 'evt-meeting', 'Duty Shift': 'evt-duty',
      'Deployment': 'evt-deployment', 'Others': 'evt-others'
    };
    return map[cat] || 'evt-others';
  }

  function formatTime(t) {
    if (!t) return '';
    var parts = t.split(':');
    var h = parseInt(parts[0], 10);
    var m = parts[1];
    var ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12; if (h === 0) h = 12;
    return h + ':' + m + ' ' + ampm;
  }

  function renderDay(data) {
    dayTitle.textContent = data.dateLabel;
    selectedDate = data.date;

    var html = '';

    html += '<div class="cal-detail-section"><h4>🚨 Incidents (' + data.incidents.length + ')</h4>';
    if (data.incidents.length === 0) {
      html += '<p class="cal-detail-empty">No incidents recorded on this date.</p>';
    } else {
      data.incidents.forEach(function (inc) {
        html += '<div class="cal-detail-row"><span>' +
          '<strong>' + escapeHtml(inc.reference_number) + '</strong> · ' +
          escapeHtml(inc.name) + ' — ' + escapeHtml(inc.incident_type) +
          '</span><span>' + formatTime(inc.incident_time) + '</span></div>';
      });
    }
    html += '</div>';

    html += '<div class="cal-detail-section"><h4>📅 MDRRMO Events (' + data.events.length + ')</h4>';
    if (data.events.length === 0) {
      html += '<p class="cal-detail-empty">No events scheduled on this date.</p>';
    } else {
      data.events.forEach(function (ev) {
        html += '<div class="cal-detail-row"><span>' +
          '<span class="cal-chip ' + categoryClass(ev.category) + '">' + escapeHtml(ev.category) + '</span> ' +
          escapeHtml(ev.title) +
          '</span><span>' + formatTime(ev.event_time) +
          ' &nbsp;<form method="POST" action="calendar.php?y=' + YEAR + '&m=' + MONTH + '" ' +
          'class="cal-delete-form" onsubmit="return confirm(\'Remove this event?\');">' +
          '<input type="hidden" name="action" value="delete_event">' +
          '<input type="hidden" name="id" value="' + ev.id + '">' +
          '<input type="hidden" name="csrf_token" value="' + CSRF + '">' +
          '<button type="submit" class="cal-delete-btn">Remove</button></form></span></div>';
      });
    }
    html += '</div>';

    dayBody.innerHTML = html;
  }

  function loadDay(dateStr) {
    dayBody.innerHTML = '<p class="cal-detail-empty">Loading…</p>';
    dayTitle.textContent = 'Day Details';
    openModal(dayOverlay);

    fetch('./ajax_day_details.php?date=' + encodeURIComponent(dateStr), {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.success) {
          renderDay(data);
        } else {
          dayBody.innerHTML = '<p class="cal-detail-empty">Could not load this day.</p>';
        }
      })
      .catch(function () {
        dayBody.innerHTML = '<p class="cal-detail-empty">Could not load this day.</p>';
      });
  }

  document.querySelectorAll('.cal-day:not(.empty)').forEach(function (cell) {
    cell.addEventListener('click', function () {
      loadDay(cell.getAttribute('data-date'));
    });
  });

  addForDayBtn.addEventListener('click', function () {
    closeModal(dayOverlay);
    addForm.reset();
    evDateField.value = selectedDate || new Date().toISOString().slice(0, 10);
    openModal(addOverlay);
  });
})();
</script>

<?php require 'partials/footer.php'; ?>
