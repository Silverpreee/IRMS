<?php
/**
 * settings.php — Estancia MDRRMO IRMS
 * Lets an office user manage the option lists used as dropdowns elsewhere
 * in the app (currently: Driver, on the Encode Incident form). Built as a
 * generic list manager so more categories can be wired in later without a
 * schema change — just add an entry to SETTINGS_LIST_CATEGORIES.
 */
require 'config/db.php';
require 'config/functions.php';

$pageTitle = 'Settings';
$errors    = [];
$success   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken();

    $action   = $_POST['action']   ?? '';
    $category = $_POST['category'] ?? '';

    if (!isset(SETTINGS_LIST_CATEGORIES[$category])) {
        $errors[] = "Unknown settings category.";
    } else {
        $label = SETTINGS_LIST_CATEGORIES[$category];

        if ($action === 'add') {
            $value = trim($_POST['value'] ?? '');
            if ($value === '') {
                $errors[] = "Please enter a value to add.";
            } elseif (mb_strlen($value) > 255) {
                $errors[] = "Value must be 255 characters or fewer.";
            } else {
                try {
                    addListOption($pdo, $category, $value);
                    $success = '"' . $value . '" added to ' . $label . '.';
                } catch (PDOException $e) {
                    error_log('[IRMS settings] ' . $e->getMessage());
                    $errors[] = "A database error occurred while adding.";
                }
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                try {
                    deleteListOption($pdo, $category, $id);
                    $success = 'Removed from ' . $label . '.';
                } catch (PDOException $e) {
                    error_log('[IRMS settings] ' . $e->getMessage());
                    $errors[] = "A database error occurred while removing.";
                }
            } else {
                $errors[] = "Invalid item.";
            }
        } else {
            $errors[] = "Unknown action.";
        }
    }
}

// Load the current state of every manageable list for display.
$lists = [];
foreach (SETTINGS_LIST_CATEGORIES as $cat => $label) {
    try {
        $lists[$cat] = getListOptionsWithIds($pdo, $cat);
    } catch (PDOException $e) {
        error_log('[IRMS settings] ' . $e->getMessage());
        $lists[$cat] = [];
    }
}

$hints = [
    'driver'       => 'Powers the <strong>Driver</strong> dropdown on the Encode Incident form.',
    'vehicle_type' => 'Not wired up yet — ask to switch <strong>Vehicle Type</strong> to a dropdown and this list will be used.',
    'responder'    => 'Not wired up yet — ask to switch <strong>Responder</strong> to a dropdown and this list will be used.',
];

require 'partials/header.php';
?>

<h1 class="page-title">Settings</h1>
<p class="settings-intro">Manage the option lists used by dropdowns in the Encode Incident form.</p>

<?php if ($success): ?>
  <div class="flash success" role="alert">✅ <?= e($success) ?></div>
<?php endif; ?>

<?php if ($errors): ?>
  <div class="flash error" role="alert">
    ❌ Please fix the following:
    <ul>
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="settings-grid">
  <?php foreach (SETTINGS_LIST_CATEGORIES as $cat => $label): ?>
    <div class="card settings-card">
      <h3 class="settings-card-title"><?= e($label) ?> List</h3>
      <p class="settings-card-hint"><?= $hints[$cat] ?? '' ?></p>

      <ul class="settings-list">
        <?php if (!$lists[$cat]): ?>
          <li class="settings-list-empty">No options yet — add one below.</li>
        <?php else: foreach ($lists[$cat] as $item): ?>
          <li>
            <span><?= e($item['value']) ?></span>
            <form method="POST" action="settings.php"
                  onsubmit="return confirm('Remove &quot;<?= e($item['value']) ?>&quot; from the <?= e($label) ?> list?');">
              <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="category" value="<?= e($cat) ?>">
              <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
              <button type="submit" class="btn-remove" title="Remove" aria-label="Remove <?= e($item['value']) ?>">&times;</button>
            </form>
          </li>
        <?php endforeach; endif; ?>
      </ul>

      <form method="POST" action="settings.php" class="settings-add-form">
        <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="category" value="<?= e($cat) ?>">
        <input type="text" name="value" maxlength="255" placeholder="Add new <?= e(strtolower($label)) ?>…" required>
        <button type="submit" class="btn secondary">+ Add</button>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<?php require 'partials/footer.php'; ?>
