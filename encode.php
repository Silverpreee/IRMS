<?php
require 'config/db.php';
require 'config/functions.php';

$pageTitle = 'Encode Incident';
$errors    = [];
$success   = false;
$old       = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. CSRF check (dies on failure)
    verifyCSRFToken();

    // 2. Rate limiting — max 10 submissions per hour per IP
    checkRateLimit(10, 3600);

    $old          = $_POST;
    $date         = $_POST['incident_date']  ?? '';
    $time         = $_POST['incident_time']  ?? '';
    $name         = trim($_POST['name']      ?? '');
    $gender       = $_POST['gender']         ?? '';
    $municipality = $_POST['municipality']   ?? '';
    $address      = $_POST['address']        ?? '';
    $street       = trim($_POST['street']    ?? '');

    // 3. Whitelist incident types
    $types  = sanitiseTypes($_POST['incident_type'] ?? []);

    $place       = $_POST['place_of_incident']      ?? '';
    $mech        = trim($_POST['mechanism_of_injury'] ?? '');
    $driver      = trim($_POST['driver']             ?? '');
    $resp        = trim($_POST['responder']          ?? '');
    $driverOptions      = getListOptionValues($pdo, 'driver');
    $vehicleTypeOptions = getListOptionValues($pdo, 'vehicle_type');
    $responderOptions   = getListOptionValues($pdo, 'responder');
    $remarks     = trim($_POST['remarks']            ?? '');
    $vehicleType = trim($_POST['vehicle_type']       ?? '');
    $helmet      = $_POST['helmet']                  ?? '';
    $illness     = trim($_POST['nature_of_illness']  ?? '');

    // Fetch allowed values from DB for validation
    $municipalities = getMunicipalities($pdo);
    $addresses      = getAddresses($pdo);

    // ─── Validation ──────────────────────────────────────────────────────────
    if ($date === '') {
        $errors[] = "Date is required.";
    } elseif ($date > date('Y-m-d')) {
        $errors[] = "Date cannot be in the future.";
    }

    if ($time === '') $errors[] = "Time is required.";

    if ($name === '') {
        $errors[] = "Name is required.";
    } elseif (mb_strlen($name) > 255) {
        $errors[] = "Name must be 255 characters or fewer.";
    }

    if (!in_array($gender, ['Male', 'Female'], true))    $errors[] = "Valid gender is required.";
    if (!in_array($municipality, $municipalities, true)) $errors[] = "Valid municipality is required.";

    // Validate barangay belongs to the selected municipality
    if ($address === '') {
        $errors[] = "Barangay is required.";
    } else {
        $validBarangays = getBarangaysByMunicipality($pdo, $municipality);
        if (!in_array($address, $validBarangays, true)) {
            $errors[] = "Selected barangay does not belong to the chosen municipality.";
        }
    }

    if (mb_strlen($street) > 255) $errors[] = "Street/Purok must be 255 characters or fewer.";

    if (count($types) === 0) $errors[] = "Select at least one incident type.";
    if ($place === '')         $errors[] = "Place of Incident is required.";
    elseif (mb_strlen($place) > 255) $errors[] = "Place of Incident must be 255 characters or fewer.";

    $isVeh = in_array('Vehicular', $types);
    $isMed = in_array('Medical',   $types);

    if ($isVeh) {
        if ($vehicleType === '') {
            $errors[] = "Vehicle Type is required for Vehicular incidents.";
        } elseif (!in_array($vehicleType, $vehicleTypeOptions, true)) {
            $errors[] = "Selected vehicle type is not a valid option.";
        }
        if (!in_array($helmet, ['Yes', 'No'], true)) $errors[] = "Helmet (Yes/No) is required for Vehicular incidents.";
    } elseif ($vehicleType !== '' && !in_array($vehicleType, $vehicleTypeOptions, true)) {
        $errors[] = "Selected vehicle type is not a valid option.";
    }
    if ($isMed) {
        if ($illness === '') $errors[] = "Nature of Illness is required for Medical incidents.";
        elseif (mb_strlen($illness) > 255) $errors[] = "Nature of Illness must be 255 characters or fewer.";
    }

    // Clamp free-text fields
    if (mb_strlen($mech)    > 1000) $errors[] = "Mechanism of Injury must be 1 000 characters or fewer.";
    if ($driver !== '' && !in_array($driver, $driverOptions, true)) {
        $errors[] = "Selected driver is not a valid option.";
    }
    if ($resp !== '' && !in_array($resp, $responderOptions, true)) {
        $errors[] = "Selected responder is not a valid option.";
    }
    if (mb_strlen($remarks) > 1000) $errors[] = "Remarks must be 1 000 characters or fewer.";

    // ─── Persist ─────────────────────────────────────────────────────────────
    if (!$errors) {
        try {
            $ref = generateRefNumber($pdo);
            $ins = $pdo->prepare("
                INSERT INTO incidents
                    (reference_number, incident_date, incident_time, name, gender,
                     municipality, address, street,
                     incident_type, vehicle_type, helmet, nature_of_illness,
                     mechanism_of_injury, place_of_incident, driver, responder, remarks)
                VALUES
                    (:ref, :date, :time, :name, :gender,
                     :municipality, :address, :street,
                     :types, :vtype, :helmet, :illness,
                     :mech, :place, :driver, :resp, :remarks)
            ");
            $ins->execute([
                ':ref'          => $ref,
                ':date'         => $date,
                ':time'         => $time,
                ':name'         => $name,
                ':gender'       => $gender,
                ':municipality' => $municipality,
                ':address'      => $address,
                ':street'       => $street !== '' ? $street : null,
                ':types'        => implode(',', $types),
                ':vtype'        => $isVeh ? $vehicleType : null,
                ':helmet'       => $isVeh ? $helmet      : null,
                ':illness'      => $isMed ? $illness      : null,
                ':mech'         => $mech,
                ':place'        => $place,
                ':driver'       => $driver,
                ':resp'         => $resp,
                ':remarks'      => $remarks,
            ]);
            $success = $ref;
            $old = [];
        } catch (PDOException $e) {
            error_log('[IRMS encode] DB error: ' . $e->getMessage());
            $errors[] = "A database error occurred. Please try again.";
        }
    }
}

$municipalities = getMunicipalities($pdo);
$barangayMap   = getBarangayMap($pdo);   // ['Estancia' => [...], 'Batad' => [...]]
$driverOptions      = getListOptionValues($pdo, 'driver');
$vehicleTypeOptions = getListOptionValues($pdo, 'vehicle_type');
$responderOptions   = getListOptionValues($pdo, 'responder');
$selTypes      = $old['incident_type'] ?? [];
// Re-whitelist for display (prevents reflected XSS via checkboxes)
$selTypes = array_intersect($selTypes, ALLOWED_TYPES);

// Barangays to pre-populate on server-side repopulation after POST errors
$selMunicipality = $old['municipality'] ?? '';
$selBarangays    = $selMunicipality !== '' && isset($barangayMap[$selMunicipality])
                   ? $barangayMap[$selMunicipality]
                   : [];

require 'partials/header.php';
?>

<h1 class="page-title">Encode New Incident</h1>

<?php if ($success): ?>
  <div class="flash success" role="alert">
    ✅ Incident recorded successfully. Reference: <strong><?= e($success) ?></strong>
  </div>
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

<form method="POST" action="encode.php" class="card form-card" id="incidentForm"
      novalidate autocomplete="off">

  <!-- CSRF token -->
  <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

  <div class="form-grid">
    <!-- Row 1: Date / Time -->
    <div class="form-group">
      <label for="incident_date">Date *</label>
      <input type="date" id="incident_date" name="incident_date"
             max="<?= date('Y-m-d') ?>"
             value="<?= e($old['incident_date'] ?? '') ?>" required>
    </div>

    <div class="form-group">
      <label for="incident_time">Time *</label>
      <input type="time" id="incident_time" name="incident_time"
             value="<?= e($old['incident_time'] ?? '') ?>" required>
    </div>

    <!-- Row 2: Name / Gender -->
    <div class="form-group">
      <label for="name">Name *</label>
      <input type="text" id="name" name="name" maxlength="255"
             value="<?= e($old['name'] ?? '') ?>" required>
    </div>

    <div class="form-group">
      <label for="gender">Gender *</label>
      <select id="gender" name="gender" required>
        <option value="">-- Select --</option>
        <option value="Male"   <?= ($old['gender'] ?? '') === 'Male'   ? 'selected' : '' ?>>Male</option>
        <option value="Female" <?= ($old['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
      </select>
    </div>

    <!-- Patient's Address group -->
    <div class="form-group full address-group">
      <div class="address-group-legend">📍 Patient's Address</div>
      <div class="form-grid address-inner">

        <div class="form-group">
          <label for="municipality">Municipality *</label>
          <select id="municipality" name="municipality" required>
            <option value="">-- Select Municipality --</option>
            <?php foreach ($municipalities as $m): ?>
              <option value="<?= e($m) ?>" <?= ($old['municipality'] ?? '') === $m ? 'selected' : '' ?>><?= e($m) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="address">Barangay *</label>
          <select id="address" name="address" required
                  <?= $selMunicipality === '' ? 'disabled' : '' ?>>
            <option value="">-- Select Municipality first --</option>
            <?php foreach ($selBarangays as $b): ?>
              <option value="<?= e($b) ?>" <?= ($old['address'] ?? '') === $b ? 'selected' : '' ?>><?= e($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group full">
          <label for="street">Street / Purok <span class="optional">(optional)</span></label>
          <input type="text" id="street" name="street" maxlength="255"
                 placeholder="e.g. Purok 3, Rizal St."
                 value="<?= e($old['street'] ?? '') ?>">
        </div>

      </div>
    </div>

    <!-- Place of Incident -->
    <div class="form-group">
      <label for="place_of_incident">Place of Incident *</label>
      <div class="place-input-wrap">
        <label class="chk same-as-address-chk" id="sameAsAddressLabel">
          <input type="checkbox" id="sameAsAddress"> Same as address
        </label>
        <input type="text" id="place_of_incident" name="place_of_incident" maxlength="255"
               placeholder="e.g. National Highway, Pob. Zone III"
               value="<?= e($old['place_of_incident'] ?? '') ?>" required>
      </div>
    </div>

    <!-- Incident Types -->
    <div class="form-group full">
      <label>Type of Incident *</label>
      <div class="checkbox-row" role="group" aria-label="Incident types">
        <?php foreach (ALLOWED_TYPES as $t): ?>
          <label class="chk">
            <input type="checkbox" name="incident_type[]" value="<?= e($t) ?>"
                   class="incident-type-chk"
                   <?= in_array($t, $selTypes, true) ? 'checked' : '' ?>>
            <?= e($t) ?>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Vehicular section -->
    <div class="form-group full conditional" id="vehicular_fields"
         style="display:<?= in_array('Vehicular', $selTypes, true) ? 'block' : 'none' ?>">
      <fieldset>
        <legend>🚗 Vehicular Details</legend>
        <div class="form-grid">
          <div class="form-group">
            <label for="helmet">Helmet Worn?</label>
            <select id="helmet" name="helmet">
              <option value="">-- Select --</option>
              <option value="Yes" <?= ($old['helmet'] ?? '') === 'Yes' ? 'selected' : '' ?>>Yes</option>
              <option value="No"  <?= ($old['helmet'] ?? '') === 'No'  ? 'selected' : '' ?>>No</option>
            </select>
          </div>
        </div>
      </fieldset>
    </div>

    <!-- Medical section -->
    <div class="form-group full conditional" id="medical_fields"
         style="display:<?= in_array('Medical', $selTypes, true) ? 'block' : 'none' ?>">
      <fieldset>
        <legend>🏥 Medical Details</legend>
        <div class="form-grid">
          <div class="form-group full">
            <label for="nature_of_illness">Nature of Illness</label>
            <input type="text" id="nature_of_illness" name="nature_of_illness" maxlength="255"
                   placeholder="e.g. Hypertension, Fracture, Fever"
                   value="<?= e($old['nature_of_illness'] ?? '') ?>">
          </div>
        </div>
      </fieldset>
    </div>

    <div class="form-group full">
      <label for="mechanism_of_injury">Mechanism of Injury</label>
      <textarea id="mechanism_of_injury" name="mechanism_of_injury" maxlength="1000"
                placeholder="Briefly describe how the injury/incident happened"><?= e($old['mechanism_of_injury'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
      <label for="driver">Driver (if applicable)</label>
      <select id="driver" name="driver">
        <option value="">-- None / Not applicable --</option>
        <?php foreach ($driverOptions as $d): ?>
          <option value="<?= e($d) ?>" <?= ($old['driver'] ?? '') === $d ? 'selected' : '' ?>><?= e($d) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!$driverOptions): ?>
        <span class="optional">No drivers set up yet — add some in <a href="settings.php">Settings</a>.</span>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label for="vehicle_type">Vehicle Type <span class="optional">(required if Vehicular)</span></label>
      <select id="vehicle_type" name="vehicle_type">
        <option value="">-- None / Not applicable --</option>
        <?php foreach ($vehicleTypeOptions as $vt): ?>
          <option value="<?= e($vt) ?>" <?= ($old['vehicle_type'] ?? '') === $vt ? 'selected' : '' ?>><?= e($vt) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!$vehicleTypeOptions): ?>
        <span class="optional">No vehicle types set up yet — add some in <a href="settings.php">Settings</a>.</span>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label for="responder">Responder</label>
      <select id="responder" name="responder">
        <option value="">-- None / Not specified --</option>
        <?php foreach ($responderOptions as $r): ?>
          <option value="<?= e($r) ?>" <?= ($old['responder'] ?? '') === $r ? 'selected' : '' ?>><?= e($r) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!$responderOptions): ?>
        <span class="optional">No responders set up yet — add some in <a href="settings.php">Settings</a>.</span>
      <?php endif; ?>
    </div>

    <div class="form-group full">
      <label for="remarks">Remarks</label>
      <textarea id="remarks" name="remarks" maxlength="1000"
                placeholder="Additional notes (optional)"><?= e($old['remarks'] ?? '') ?></textarea>
    </div>
  </div>

  <div class="form-actions">
    <!-- DEBUG: Auto-fill button disabled -->
    <!-- <button type="button" class="btn debug" id="autoFillBtn" title="Fill form with random test data">🎲 Auto-Fill (Debug)</button> -->
    <div class="form-actions-right">
      <button type="reset" class="btn secondary" id="clearBtn">Clear Form</button>
      <button type="submit" class="btn gold" id="submitBtn">💾 Save Incident</button>
    </div>
  </div>
</form>

<!-- Barangay map embedded for instant client-side filtering (no AJAX needed on first load) -->
<script>
var BARANGAY_MAP = <?= json_encode($barangayMap, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?>;
</script>

<script>
(function () {
  'use strict';

  // ── Municipality → Barangay dependent dropdown ──────────────────────────
  var muniSel    = document.getElementById('municipality');
  var brgySel    = document.getElementById('address');
  var streetFld  = document.getElementById('street');
  var placeFld   = document.getElementById('place_of_incident');
  var sameChk    = document.getElementById('sameAsAddress');
  var savedBrgy  = <?= json_encode($old['address'] ?? '', JSON_UNESCAPED_UNICODE) ?>;

  // ── Same as Address ─────────────────────────────────────────────────────
  function buildAddressString() {
    var parts = [];
    if (muniSel.value)   parts.push(muniSel.value);
    if (brgySel.value)   parts.push(brgySel.value);
    if (streetFld.value.trim()) parts.push(streetFld.value.trim());
    return parts.join(', ');
  }

  function fillPlaceFromAddress() {
    var addr = buildAddressString();
    if (addr) {
      placeFld.value    = addr;
      placeFld.readOnly = true;
      placeFld.classList.add('field-readonly');
    }
  }

  function clearSameAs() {
    placeFld.readOnly = false;
    placeFld.classList.remove('field-readonly');
  }

  sameChk.addEventListener('change', function () {
    if (this.checked) {
      fillPlaceFromAddress();
    } else {
      placeFld.value = '';
      clearSameAs();
    }
  });

  // Keep place in sync while Same as address is ticked
  [brgySel, streetFld].forEach(function (el) {
    el.addEventListener('change', function () {
      if (sameChk.checked) fillPlaceFromAddress();
    });
  });
  streetFld.addEventListener('input', function () {
    if (sameChk.checked) fillPlaceFromAddress();
  });

  function populateBarangays(municipalityName, selectValue) {
    // Clear current options
    brgySel.innerHTML = '';

    var barangays = BARANGAY_MAP[municipalityName] || [];

    if (!municipalityName || barangays.length === 0) {
      brgySel.appendChild(new Option('-- Select Municipality first --', ''));
      brgySel.disabled = true;
      return;
    }

    brgySel.appendChild(new Option('-- Select Barangay --', ''));
    barangays.forEach(function (b) {
      var opt = new Option(b, b);
      if (b === selectValue) opt.selected = true;
      brgySel.appendChild(opt);
    });
    brgySel.disabled = false;
  }

  muniSel.addEventListener('change', function () {
    populateBarangays(this.value, '');
    brgySel.focus();
    if (sameChk && sameChk.checked) fillPlaceFromAddress();
  });

  // On page load: if a municipality is already selected (POST repopulation or draft restore),
  // immediately populate the barangay list and restore the previously chosen barangay.
  (function init() {
    var currentMuni = muniSel.value;
    if (currentMuni) {
      populateBarangays(currentMuni, savedBrgy);
    }
  })();

  // ── Conditional panels ──────────────────────────────────────────────────
  function toggleConditional(typeValue, panelId) {
    var chk   = document.querySelector('input.incident-type-chk[value="' + typeValue + '"]');
    var panel = document.getElementById(panelId);
    if (chk && panel) panel.style.display = chk.checked ? 'block' : 'none';
  }

  document.querySelectorAll('.incident-type-chk').forEach(function (chk) {
    chk.addEventListener('change', function () {
      toggleConditional('Vehicular', 'vehicular_fields');
      toggleConditional('Medical',   'medical_fields');
    });
  });

  // ── Loading state on submit ─────────────────────────────────────────────
  var form      = document.getElementById('incidentForm');
  var submitBtn = document.getElementById('submitBtn');

  form.addEventListener('submit', function () {
    submitBtn.disabled    = true;
    submitBtn.textContent = '⏳ Saving…';
  });

  // ── Draft auto-save (sessionStorage only — clears when tab closes) ──────
  var DRAFT_KEY = 'irms_encode_draft';

  function saveDraft() {
    try {
      var data = {};
      new FormData(form).forEach(function (v, k) {
        if (k === 'csrf_token') return;
        if (data[k]) {
          data[k] = [].concat(data[k], v);
        } else {
          data[k] = v;
        }
      });
      sessionStorage.setItem(DRAFT_KEY, JSON.stringify(data));
    } catch (e) { /* storage might be blocked */ }
  }

  function restoreDraft() {
    try {
      var raw = sessionStorage.getItem(DRAFT_KEY);
      if (!raw) return;
      var data = JSON.parse(raw);

      // Restore municipality first so barangay list is populated before selecting it
      if (data['municipality']) {
        muniSel.value = data['municipality'];
        populateBarangays(data['municipality'], data['address'] || '');
      }

      Object.keys(data).forEach(function (k) {
        if (k === 'municipality' || k === 'address') return; // handled above
        var vals   = [].concat(data[k]);
        var fields = form.querySelectorAll('[name="' + CSS.escape(k) + '"], [name="' + CSS.escape(k) + '[]"]');
        fields.forEach(function (field) {
          if (field.type === 'checkbox' || field.type === 'radio') {
            field.checked = vals.indexOf(field.value) !== -1;
          } else if (field.tagName === 'SELECT') {
            for (var i = 0; i < field.options.length; i++) {
              if (vals.indexOf(field.options[i].value) !== -1) {
                field.options[i].selected = true;
              }
            }
          } else {
            field.value = vals[0] || '';
          }
        });
      });

      toggleConditional('Vehicular', 'vehicular_fields');
      toggleConditional('Medical',   'medical_fields');
    } catch (e) { /* ignore corrupt drafts */ }
  }

  // Only restore draft when there is no server-side repopulation (no POST errors)
  <?php if (!$old): ?>
  restoreDraft();
  <?php endif; ?>

  // Save draft every 5 seconds
  setInterval(saveDraft, 5000);

  // Clear draft on successful save or explicit reset
  <?php if ($success): ?>
  sessionStorage.removeItem(DRAFT_KEY);
  <?php endif; ?>

  document.getElementById('clearBtn').addEventListener('click', function () {
    sessionStorage.removeItem(DRAFT_KEY);
    // Reset dependent dropdown state
    populateBarangays('', '');
    muniSel.value = '';
    // Reset same-as-address
    sameChk.checked = false;
    clearSameAs();
  });

  // ── DEBUG: Auto-Fill (Debug) disabled ─────────────────────────────────────────────────
  /*
  document.getElementById('autoFillBtn').addEventListener('click', function () {

    function pick(arr) { return arr[Math.floor(Math.random() * arr.length)]; }
    function rand(min, max) { return Math.floor(Math.random() * (max - min + 1)) + min; }

    // ── Date: random day in the past 90 days ──
    var d = new Date();
    d.setDate(d.getDate() - rand(0, 90));
    var yyyy = d.getFullYear();
    var mm   = String(d.getMonth() + 1).padStart(2, '0');
    var dd   = String(d.getDate()).padStart(2, '0');
    document.getElementById('incident_date').value = yyyy + '-' + mm + '-' + dd;

    // ── Time ──
    var hh = String(rand(0, 23)).padStart(2, '0');
    var mi = String(rand(0, 59)).padStart(2, '0');
    document.getElementById('incident_time').value = hh + ':' + mi;

    // ── Name ──
    var firstNames = ['Juan','Maria','Jose','Ana','Pedro','Rosa','Carlo','Liza',
                      'Rodel','Sunshine','Renz','Marites','Noel','Glenda','Mark'];
    var lastNames  = ['Dela Cruz','Santos','Reyes','Garcia','Lopez','Flores',
                      'Bautista','Ramos','Villanueva','Aquino','Tan','Castro'];
    document.getElementById('name').value = pick(firstNames) + ' ' + pick(lastNames);

    // ── Gender ──
    document.getElementById('gender').value = pick(['Male','Female']);

    // ── Municipality → Barangay (dependent) ──
    var munis = Object.keys(BARANGAY_MAP);
    var chosenMuni = pick(munis);
    muniSel.value = chosenMuni;
    var brgyList = BARANGAY_MAP[chosenMuni] || [];
    populateBarangays(chosenMuni, pick(brgyList));

    // ── Street ──
    var streets = ['Purok 1','Purok 2','Purok 3','Purok 4','Rizal St.',
                   'Mabini St.','Bonifacio St.','National Highway','Sitio Punta'];
    streetFld.value = pick(streets);

    // ── Place of Incident ──
    sameChk.checked = false;
    clearSameAs();
    var places = ['National Highway','Barangay Health Center','Brgy. Road',
                  'Poblacion Market','Near the Port','Public Plaza',
                  'Private Residence','School Vicinity','Basketball Court'];
    placeFld.value = pick(places);

    // ── Incident Types (pick 1–2) ──
    var allTypes = ['Medical','Vehicular','Others'];
    document.querySelectorAll('.incident-type-chk').forEach(function(c){ c.checked = false; });
    var howMany = rand(1, 2);
    var shuffled = allTypes.slice().sort(function(){ return 0.5 - Math.random(); });
    for (var i = 0; i < howMany; i++) {
      var chk = document.querySelector('.incident-type-chk[value="' + shuffled[i] + '"]');
      if (chk) chk.checked = true;
    }
    toggleConditional('Vehicular', 'vehicular_fields');
    toggleConditional('Medical',   'medical_fields');

    // ── Vehicular details ──
    var vTypes = ['Motorcycle','Tricycle','Car','Bicycle','Truck','Jeepney'];
    if (document.querySelector('.incident-type-chk[value="Vehicular"]').checked) {
      document.getElementById('vehicle_type').value = pick(vTypes);
      document.getElementById('helmet').value       = pick(['Yes','No']);
    }

    // ── Medical details ──
    var illnesses = ['Hypertension','Fever','Fracture','In Labor','Asthma',
                     'Stroke','Diabetes Attack','Seizure','Chest Pain','Wound'];
    if (document.querySelector('.incident-type-chk[value="Medical"]').checked) {
      document.getElementById('nature_of_illness').value = pick(illnesses);
    }

    // ── Mechanism of Injury ──
    var mechs = ['Fell from a motorcycle','Slipped on wet floor','Hit by a falling object',
                 'Collision at intersection','Sudden onset of symptoms','Work-related injury'];
    document.getElementById('mechanism_of_injury').value = pick(mechs);

    // ── Driver ──
    var drivers = ['','','',pick(firstNames) + ' ' + pick(lastNames)]; // mostly empty
    document.getElementById('driver').value = pick(drivers);

    // ── Responder ──
    var responders = ['BHW On-duty','MDRRMO Team','Brgy. Tanod','Jonathan','Josan','EMT'];
    document.getElementById('responder').value = pick(responders);

    // ── Remarks ──
    var remarks = ['','','Transported to JMCDH','For follow-up','Refused hospital transport',
                   'Patient stable on arrival','Bystander assisted'];
    document.getElementById('remarks').value = pick(remarks);
  });
  */
})();
</script>

<?php require 'partials/footer.php'; ?>