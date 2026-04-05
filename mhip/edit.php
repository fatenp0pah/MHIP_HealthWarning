<?php
require 'db.php';

// ── GET the warning ID from URL ───────────────────────────────
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Redirect if no valid ID given
if ($id <= 0) {
    header('Location: index.php');
    exit();
}

// ── FETCH existing record ─────────────────────────────────────
$stmt = $pdo->prepare("SELECT * FROM health_warnings WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

// Redirect if record not found
if (!$row) {
    header('Location: index.php?error=not_found');
    exit();
}

$errors = [];
$old    = $row; // start with existing DB values

// ── PROCESS FORM SUBMISSION ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Overwrite $old with submitted values so form repopulates correctly on error
    $old['title']       = trim($_POST['title']       ?? '');
    $old['category']    = trim($_POST['category']    ?? '');
    $old['severity']    = trim($_POST['severity']    ?? '');
    $old['location']    = trim($_POST['location']    ?? '');
    $old['description'] = trim($_POST['description'] ?? '');
    $old['status']      = trim($_POST['status']      ?? 'Active');
    $old['expires_at']  = trim($_POST['expires_at']  ?? '');

    // ── Validation ────────────────────────────────────────────
    if ($old['title'] === '')
        $errors['title'] = 'Warning title is required.';
    elseif (strlen($old['title']) > 255)
        $errors['title'] = 'Title must be 255 characters or fewer.';

    $valid_cats = ['Infectious Disease','Environmental Health','Vaccination',
                   'Food Safety','Mental Health','Chronic Disease','Emergency','Other'];
    if (!in_array($old['category'], $valid_cats))
        $errors['category'] = 'Please select a valid category.';

    $valid_sevs = ['Critical','High','Medium','Low','Informational'];
    if (!in_array($old['severity'], $valid_sevs))
        $errors['severity'] = 'Please select a valid severity level.';

    if ($old['location'] === '')
        $errors['location'] = 'Affected location is required.';

    if ($old['description'] === '')
        $errors['description'] = 'Description is required.';
    elseif (strlen($old['description']) < 20)
        $errors['description'] = 'Description must be at least 20 characters.';

    $valid_statuses = ['Active','Draft','Expired'];
    if (!in_array($old['status'], $valid_statuses))
        $errors['status'] = 'Please select a valid status.';

    if ($old['expires_at'] !== '' && !strtotime($old['expires_at']))
        $errors['expires_at'] = 'Please enter a valid date.';

    // ── UPDATE if no errors ───────────────────────────────────
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE health_warnings SET
                title       = ?,
                category    = ?,
                severity    = ?,
                location    = ?,
                description = ?,
                status      = ?,
                expires_at  = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $old['title'],
            $old['category'],
            $old['severity'],
            $old['location'],
            $old['description'],
            $old['status'],
            $old['expires_at'] !== '' ? $old['expires_at'] : null,
            $id,
        ]);

        header('Location: index.php?updated=1');
        exit();
    }
}

// ── HELPERS ───────────────────────────────────────────────────
function esc($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
function old($key, $default = '') {
    global $old;
    return esc($old[$key] ?? $default);
}
function err($key) {
    global $errors;
    if (isset($errors[$key])) {
        echo '<p class="field-error">
            <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                <path d="M8 1a7 7 0 100 14A7 7 0 008 1zM7 4h2v4H7V4zm0 5h2v2H7V9z"/>
            </svg> '
            . esc($errors[$key]) . '</p>';
    }
}
function has_err($key) {
    global $errors;
    return isset($errors[$key]) ? 'has-error' : '';
}
function sel($key, $val) {
    global $old;
    return ($old[$key] ?? '') === $val ? 'selected' : '';
}
function radio_checked($key, $val) {
    global $old;
    return ($old[$key] ?? '') === $val ? 'checked' : '';
}

$categories = ['Infectious Disease','Environmental Health','Vaccination',
               'Food Safety','Mental Health','Chronic Disease','Emergency','Other'];
$severities  = ['Critical','High','Medium','Low','Informational'];
$statuses    = ['Active','Draft','Expired'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MHIP Admin – Edit Warning #<?= str_pad($id, 3, '0', STR_PAD_LEFT) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="layout">

  <!-- ══ SIDEBAR ══════════════════════════════ -->
  <aside class="sidebar">
    <div class="sb-logo">
      <div class="sb-icon">🏥</div>
      <div>
        <div class="sb-brand">MHIP</div>
        <div class="sb-sub">Admin Panel</div>
      </div>
    </div>
    <nav class="sb-nav">
      <div class="sb-label">Main Menu</div>
      <a href="#" class="sb-item">
        <svg viewBox="0 0 16 16" fill="currentColor"><path d="M2 2h5v5H2V2zm0 7h5v5H2V9zm7-7h5v5H9V2zm0 7h5v5H9V9z"/></svg>
        Dashboard
      </a>
      <a href="index.php" class="sb-item active">
        <svg viewBox="0 0 16 16" fill="currentColor"><path d="M8 1L1 14h14L8 1zm0 3.5L12.1 13H3.9L8 4.5z"/></svg>
        Health Warnings
      </a>
      <a href="#" class="sb-item">
        <svg viewBox="0 0 16 16" fill="currentColor"><path d="M2 3h12v2H2V3zm0 4h12v2H2V7zm0 4h8v2H2v-2z"/></svg>
        Medical Articles
      </a>
      <a href="#" class="sb-item">
        <svg viewBox="0 0 16 16" fill="currentColor"><path d="M2 2h12v10H9l-3 3v-3H2V2zm4 3h4v2H6V5zm0 3h3v2H6V8z"/></svg>
        Q&amp;A
      </a>
      <div class="sb-label" style="margin-top:16px">Account</div>
      <a href="#" class="sb-item">
        <svg viewBox="0 0 16 16" fill="currentColor"><path d="M8 1a3 3 0 110 6A3 3 0 018 1zM2 13a6 6 0 0112 0H2z"/></svg>
        Users
      </a>
    </nav>
    <div class="sb-footer">
      <div class="sb-user">
        <div class="sb-avatar">FA</div>
        <div>
          <div class="sb-uname">Fatin Afifah</div>
          <div class="sb-urole">Administrator</div>
        </div>
      </div>
    </div>
  </aside>

  <!-- ══ MAIN ═════════════════════════════════ -->
  <div class="main">

    <!-- Topbar -->
    <div class="topbar">
      <div>
        <div class="tb-title">Edit Health Warning</div>
        <div class="tb-crumb">
          MHIP &rsaquo; Health Warnings &rsaquo;
          <a href="index.php" style="color:var(--accent)">List</a>
          &rsaquo; Edit #<?= str_pad($id, 3, '0', STR_PAD_LEFT) ?>
        </div>
      </div>
      <div class="tb-right">
        <a href="view.php?id=<?= $id ?>" class="btn btn-ghost">
          <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor"><path d="M8 3C4 3 1 8 1 8s3 5 7 5 7-5 7-5-3-5-7-5zm0 8a3 3 0 110-6 3 3 0 010 6z"/></svg>
          View
        </a>
        <a href="index.php" class="btn btn-ghost">
          <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor"><path d="M10 3L5 8l5 5"/></svg>
          Back to List
        </a>
      </div>
    </div>

    <!-- Content -->
    <div class="content">

      <!-- Page header -->
      <div class="page-header">
        <div>
          <h1>Edit Warning</h1>
          <p>Update the details below. Changed fields are highlighted in amber.</p>
        </div>
      </div>

      <!-- Record info badge -->
      <div class="record-badge">
        <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor">
          <path d="M8 1L1 14h14L8 1zm0 3.5L12.1 13H3.9L8 4.5z"/>
        </svg>
        Editing record #<?= str_pad($id, 3, '0', STR_PAD_LEFT) ?>
        &nbsp;·&nbsp;
        Originally posted <?= date('d F Y', strtotime($row['created_at'])) ?>
        &nbsp;·&nbsp;
        Category: <?= esc($row['category']) ?>
      </div>

      <!-- Original record quick-view -->
      <div class="change-info">
        <span>
          <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor"><path d="M8 1a7 7 0 100 14A7 7 0 008 1zM7 4h2v5H7V4zm0 6h2v2H7v-2z"/></svg>
          Original severity: <strong><?= esc($row['severity']) ?></strong>
        </span>
        <span class="ci-divider">|</span>
        <span>Original status: <strong><?= esc($row['status']) ?></strong></span>
        <span class="ci-divider">|</span>
        <span>Original location: <strong><?= esc($row['location']) ?></strong></span>
      </div>

      <!-- Validation error banner -->
      <?php if (!empty($errors)): ?>
      <div class="error-banner">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
          <path d="M8 1a7 7 0 100 14A7 7 0 008 1zM7 4h2v5H7V4zm0 6h2v2H7v-2z"/>
        </svg>
        <div>
          <strong>Please fix the following errors:</strong>
          <ul>
            <?php foreach ($errors as $e): ?>
            <li><?= esc($e) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
      <?php endif; ?>

      <!-- ══ EDIT FORM ════════════════════════ -->
      <form method="POST" action="edit.php?id=<?= $id ?>" id="editForm" novalidate>

        <div class="form-card">

          <!-- Card header -->
          <div class="form-card-head">
            <div class="form-card-icon">✏️</div>
            <div>
              <h2>Warning Details</h2>
              <p>Fields marked <span style="color:var(--red)">*</span> are required. Amber highlight = unsaved changes.</p>
            </div>
            <span class="form-card-id">ID #<?= str_pad($id, 3, '0', STR_PAD_LEFT) ?></span>
          </div>

          <div class="form-body">

            <!-- ── SECTION 1: Basic Info ── -->
            <div class="form-section">
              <div class="section-title">Basic Information</div>
              <div class="form-grid">

                <!-- Title -->
                <div class="form-group form-full <?= has_err('title') ?>">
                  <label>
                    Warning Title <span class="required-star">*</span>
                    <span class="changed-pill" id="pill-title">changed</span>
                  </label>
                  <input
                    type="text"
                    name="title"
                    id="f-title"
                    maxlength="255"
                    placeholder="e.g. Dengue Fever Outbreak Alert"
                    value="<?= old('title') ?>"
                    data-original="<?= esc($row['title']) ?>"
                    autocomplete="off">
                  <?php err('title') ?>
                  <div class="original-val" id="orig-title">
                    Original: <span><?= esc($row['title']) ?></span>
                  </div>
                </div>

                <!-- Category -->
                <div class="form-group <?= has_err('category') ?>">
                  <label>
                    Category <span class="required-star">*</span>
                    <span class="changed-pill" id="pill-category">changed</span>
                  </label>
                  <select name="category" id="f-category" data-original="<?= esc($row['category']) ?>">
                    <option value="" disabled>— Select category —</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= esc($cat) ?>" <?= sel('category', $cat) ?>><?= esc($cat) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <?php err('category') ?>
                  <div class="original-val" id="orig-category">
                    Original: <span><?= esc($row['category']) ?></span>
                  </div>
                </div>

                <!-- Location -->
                <div class="form-group <?= has_err('location') ?>">
                  <label>
                    Affected Location <span class="required-star">*</span>
                    <span class="changed-pill" id="pill-location">changed</span>
                  </label>
                  <input
                    type="text"
                    name="location"
                    id="f-location"
                    placeholder="e.g. Kuantan, Pahang"
                    value="<?= old('location') ?>"
                    data-original="<?= esc($row['location']) ?>">
                  <?php err('location') ?>
                  <div class="original-val" id="orig-location">
                    Original: <span><?= esc($row['location']) ?></span>
                  </div>
                  <span class="field-hint">District, state, or "All Areas" for nationwide alerts.</span>
                </div>

              </div>
            </div><!-- /section 1 -->

            <!-- ── SECTION 2: Severity ── -->
            <div class="form-section">
              <div class="section-title">
                Severity Level
                <span class="changed-pill" id="pill-severity" style="display:inline-flex">
                  <?php if ($old['severity'] !== $row['severity']): ?>changed<?php endif; ?>
                </span>
              </div>

              <div class="form-group <?= has_err('severity') ?>">
                <label>
                  Severity <span class="required-star">*</span>
                </label>

                <div class="sev-preview" id="sevChips">
                  <?php
                  $chipMap = [
                      'Critical'      => 'c',
                      'High'          => 'h',
                      'Medium'        => 'm',
                      'Low'           => 'l',
                      'Informational' => 'i',
                  ];
                  foreach ($chipMap as $sevVal => $cls):
                  ?>
                  <span class="sev-chip <?= $cls ?> <?= old('severity') === $sevVal ? 'active' : '' ?>"
                        onclick="setSeverity('<?= $sevVal ?>')">
                    <span class="sev-dot"></span> <?= $sevVal ?>
                  </span>
                  <?php endforeach; ?>
                </div>

                <!-- Hidden select (submitted with form) -->
                <select name="severity" id="severitySelect"
                        data-original="<?= esc($row['severity']) ?>"
                        style="display:none">
                  <?php foreach ($severities as $sv): ?>
                  <option value="<?= $sv ?>" <?= sel('severity', $sv) ?>><?= $sv ?></option>
                  <?php endforeach; ?>
                </select>
                <?php err('severity') ?>

                <span class="field-hint" id="sevHint" style="margin-top:8px">
                  <?php
                  $hints = [
                      'Critical'      => '🔴 Critical — immediate public danger.',
                      'High'          => '🟠 High — serious risk, strong advisory.',
                      'Medium'        => '🟡 Medium — moderate risk, precautions recommended.',
                      'Low'           => '🟢 Low — minor risk, general awareness.',
                      'Informational' => '🔵 Informational — public notice only.',
                  ];
                  echo $hints[old('severity')] ?? 'Select a severity level.';
                  ?>
                </span>

                <div class="original-val" id="orig-severity" style="margin-top:6px">
                  Original severity: <span><?= esc($row['severity']) ?></span>
                </div>
              </div>
            </div><!-- /section 2 -->

            <!-- ── SECTION 3: Description ── -->
            <div class="form-section">
              <div class="section-title">Announcement Content</div>

              <div class="form-group form-full <?= has_err('description') ?>">
                <label>
                  Description / Announcement <span class="required-star">*</span>
                  <span class="changed-pill" id="pill-description">changed</span>
                </label>
                <div class="char-wrap">
                  <textarea
                    name="description"
                    id="f-description"
                    maxlength="3000"
                    data-original="<?= esc($row['description']) ?>"
                    placeholder="Full details of the warning…"><?= old('description') ?></textarea>
                  <span class="char-count" id="charCount">0 / 3000</span>
                </div>
                <?php err('description') ?>
                <div class="original-val" id="orig-description">
                  Original description saved — changes highlighted above.
                </div>
              </div>
            </div><!-- /section 3 -->

            <!-- ── SECTION 4: Publishing ── -->
            <div class="form-section">
              <div class="section-title">Publishing Options</div>
              <div class="form-grid">

                <!-- Status -->
                <div class="form-group <?= has_err('status') ?>">
                  <label>
                    Publication Status <span class="required-star">*</span>
                    <span class="changed-pill" id="pill-status">changed</span>
                  </label>
                  <div class="status-group" id="statusGroup" data-original="<?= esc($row['status']) ?>">
                    <input type="radio" name="status" id="st_active"  class="status-opt" value="Active"
                           <?= radio_checked('status','Active') ?>>
                    <label for="st_active">
                      <span class="status-dot" style="background:var(--green)"></span> Active
                    </label>

                    <input type="radio" name="status" id="st_draft"   class="status-opt" value="Draft"
                           <?= radio_checked('status','Draft') ?>>
                    <label for="st_draft">
                      <span class="status-dot" style="background:var(--purple)"></span> Draft
                    </label>

                    <input type="radio" name="status" id="st_expired" class="status-opt" value="Expired"
                           <?= radio_checked('status','Expired') ?>>
                    <label for="st_expired">
                      <span class="status-dot" style="background:var(--faint)"></span> Expired
                    </label>
                  </div>
                  <?php err('status') ?>
                  <span class="field-hint">Active = visible to public. Draft = saved but hidden.</span>
                  <div class="original-val" id="orig-status">
                    Original status: <span><?= esc($row['status']) ?></span>
                  </div>
                </div>

                <!-- Expiry date -->
                <div class="form-group <?= has_err('expires_at') ?>">
                  <label>
                    Expiry Date
                    <span style="color:var(--faint);font-weight:400;text-transform:none;letter-spacing:0">(optional)</span>
                    <span class="changed-pill" id="pill-expires_at">changed</span>
                  </label>
                  <input
                    type="date"
                    name="expires_at"
                    id="f-expires_at"
                    value="<?= old('expires_at') ? substr(old('expires_at'), 0, 10) : ($row['expires_at'] ? substr($row['expires_at'], 0, 10) : '') ?>"
                    data-original="<?= $row['expires_at'] ? esc(substr($row['expires_at'], 0, 10)) : '' ?>">
                  <?php err('expires_at') ?>
                  <span class="field-hint">Leave blank if there is no fixed expiry.</span>
                  <div class="original-val" id="orig-expires_at">
                    Original expiry: <span><?= $row['expires_at'] ? date('d M Y', strtotime($row['expires_at'])) : 'None set' ?></span>
                  </div>
                </div>

              </div>
            </div><!-- /section 4 -->

          </div><!-- /form-body -->

          <!-- Form footer -->
          <div class="form-footer">
            <div class="form-footer-left">
              <div class="changes-count" id="changesCount">
                <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                  <path d="M8 1L1 14h14L8 1zm0 3.5L12.1 13H3.9L8 4.5z"/>
                </svg>
                <span id="changesNum">0</span> unsaved change<span id="changesPl">s</span>
              </div>
            </div>
            <div class="form-footer-right">
              <a href="index.php" class="btn btn-ghost">Cancel</a>
              <button type="submit" class="btn btn-save btn-lg" id="submitBtn">
                <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor">
                  <path d="M2 8l4 4 8-8"/>
                </svg>
                Save Changes
              </button>
            </div>
          </div>

        </div><!-- /form-card -->
      </form>

      <!-- Danger zone -->
      <div class="danger-zone">
        <div class="dz-text">
          <strong>Delete this warning</strong>
          <p>Permanently remove this record. This action cannot be undone.</p>
        </div>
        <a href="javascript:void(0)"
           class="btn btn-danger-outline"
           onclick="confirmDelete(<?= $id ?>, '<?= esc(addslashes($row['title'])) ?>')">
          <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
            <path d="M6 2h4l1 2H5L6 2zM2 5h12v1H3l1 9h8l1-9H2V5z"/>
          </svg>
          Delete Warning
        </a>
      </div>

    </div><!-- /content -->
  </div><!-- /main -->
</div><!-- /layout -->

<!-- ══ DELETE CONFIRM MODAL ════════════════════ -->
<div id="deleteModal"
     style="position:fixed;inset:0;background:rgba(15,20,35,.45);z-index:200;
            display:none;align-items:center;justify-content:center;">
  <div style="background:#fff;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,.15);
              width:380px;max-width:95vw;padding:28px 24px;text-align:center;">
    <div style="font-size:36px;margin-bottom:12px">🗑️</div>
    <h3 style="font-size:16px;font-weight:700;margin-bottom:6px">Delete Warning?</h3>
    <p id="deleteMsg" style="font-size:13px;color:#6b7280;margin-bottom:22px;line-height:1.55"></p>
    <div style="display:flex;gap:10px;justify-content:center">
      <a id="deleteConfirmBtn" href="#"
         style="display:inline-flex;align-items:center;gap:6px;padding:9px 20px;
                background:#fef2f2;color:#dc2626;border:1px solid #fecaca;
                border-radius:6px;font-family:'Plus Jakarta Sans',sans-serif;
                font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;">
        Yes, Delete
      </a>
      <button onclick="document.getElementById('deleteModal').style.display='none'"
              style="display:inline-flex;align-items:center;padding:9px 20px;
                     background:transparent;border:1px solid #d0d4de;border-radius:6px;
                     font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;
                     font-weight:600;cursor:pointer;">
        Cancel
      </button>
    </div>
  </div>
</div>

<script>
// ── Original values stored from PHP ──────────
const originals = {
    title:       <?= json_encode($row['title']) ?>,
    category:    <?= json_encode($row['category']) ?>,
    location:    <?= json_encode($row['location']) ?>,
    severity:    <?= json_encode($row['severity']) ?>,
    description: <?= json_encode($row['description']) ?>,
    status:      <?= json_encode($row['status']) ?>,
    expires_at:  <?= json_encode($row['expires_at'] ? substr($row['expires_at'], 0, 10) : '') ?>,
};

// ── Track change count ────────────────────────
let changeCount = 0;

function updateChangeCount() {
    const n = countChanges();
    changeCount = n;
    const el = document.getElementById('changesCount');
    const numEl = document.getElementById('changesNum');
    const plEl = document.getElementById('changesPl');
    numEl.textContent = n;
    plEl.textContent = n === 1 ? '' : 's';
    el.classList.toggle('show', n > 0);
}

function countChanges() {
    let c = 0;
    const fields = ['title','category','location','description','expires_at'];
    fields.forEach(key => {
        const el = document.getElementById('f-' + key);
        if (el && el.value.trim() !== originals[key]) c++;
    });
    const sevEl = document.getElementById('severitySelect');
    if (sevEl && sevEl.value !== originals.severity) c++;
    const statusChecked = document.querySelector('input[name="status"]:checked');
    if (statusChecked && statusChecked.value !== originals.status) c++;
    return c;
}

// ── Show/hide "changed" pill and highlight ────
function markChanged(fieldKey, currentVal, origVal) {
    const pill = document.getElementById('pill-' + fieldKey);
    const orig = document.getElementById('orig-' + fieldKey);
    const el   = document.getElementById('f-' + fieldKey);
    const changed = currentVal.trim() !== origVal;
    if (pill) pill.style.display = changed ? 'inline-flex' : 'none';
    if (orig) orig.style.display = changed ? 'block' : 'none';
    if (el)   el.classList.toggle('changed', changed);
    updateChangeCount();
}

// ── Bind all text / select / textarea fields ──
['title','category','location','description','expires_at'].forEach(key => {
    const el = document.getElementById('f-' + key);
    if (!el) return;
    el.addEventListener('input',  () => markChanged(key, el.value, originals[key]));
    el.addEventListener('change', () => markChanged(key, el.value, originals[key]));
    // Run on page load (catches PHP-repopulated values after failed validation)
    markChanged(key, el.value, originals[key]);
});

// ── Severity chip selector ────────────────────
const sevHints = {
    Critical:      '🔴 Critical — immediate public danger.',
    High:          '🟠 High — serious risk, strong advisory.',
    Medium:        '🟡 Medium — moderate risk, precautions recommended.',
    Low:           '🟢 Low — minor risk, general awareness.',
    Informational: '🔵 Informational — public notice only.',
};

function setSeverity(val) {
    document.getElementById('severitySelect').value = val;
    document.querySelectorAll('.sev-chip').forEach(c =>
        c.classList.toggle('active', c.textContent.trim() === val));
    document.getElementById('sevHint').textContent = sevHints[val] || '';
    const changed = val !== originals.severity;
    const pill = document.getElementById('pill-severity');
    const orig = document.getElementById('orig-severity');
    const sel  = document.getElementById('severitySelect');
    if (pill) { pill.textContent = 'changed'; pill.style.display = changed ? 'inline-flex' : 'none'; }
    if (orig) orig.style.display = changed ? 'block' : 'none';
    if (sel)  sel.classList.toggle('changed', changed);
    updateChangeCount();
}

// Run severity on load
setSeverity(document.getElementById('severitySelect').value || originals.severity);

// ── Status radio change ───────────────────────
document.querySelectorAll('input[name="status"]').forEach(radio => {
    radio.addEventListener('change', () => {
        const changed = radio.value !== originals.status;
        const pill = document.getElementById('pill-status');
        const orig = document.getElementById('orig-status');
        if (pill) pill.style.display = changed ? 'inline-flex' : 'none';
        if (orig) orig.style.display = changed ? 'block' : 'none';
        updateChangeCount();
    });
});
// Run status on load
(function() {
    const checked = document.querySelector('input[name="status"]:checked');
    if (checked && checked.value !== originals.status) {
        const pill = document.getElementById('pill-status');
        const orig = document.getElementById('orig-status');
        if (pill) pill.style.display = 'inline-flex';
        if (orig) orig.style.display = 'block';
    }
    updateChangeCount();
})();

// ── Character counter ─────────────────────────
const descTA    = document.getElementById('f-description');
const charCount = document.getElementById('charCount');

function updateCount() {
    const len = descTA.value.length;
    charCount.textContent = len + ' / 3000';
    charCount.className = 'char-count' + (len > 2700 ? (len >= 3000 ? ' over' : ' near') : '');
}
descTA.addEventListener('input', updateCount);
updateCount();

// ── Prevent double-submit ─────────────────────
document.getElementById('editForm').addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor" style="animation:spin .8s linear infinite"><path d="M8 1v3a4 4 0 010 8v3a7 7 0 000-14z"/></svg> Saving…';
});

// ── Delete confirm ────────────────────────────
function confirmDelete(id, title) {
    document.getElementById('deleteMsg').textContent =
        'Are you sure you want to permanently delete "' + title + '"? This cannot be undone.';
    document.getElementById('deleteConfirmBtn').href =
        'index.php?action=delete&id=' + id;
    document.getElementById('deleteModal').style.display = 'flex';
}

document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.getElementById('deleteModal').style.display = 'none';
});
</script>

<style>
@keyframes spin { to { transform: rotate(360deg); } }
</style>

</body>
</html>