<?php
// ============================================================
//  MHIP – Manage Health Warning & Announcement
//  File: index.php  (Admin – List / Delete)
// ============================================================
require 'db.php';

// ── DELETE action ────────────────────────────────────────────
$toast = '';
$toast_type = '';

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM health_warnings WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $toast = 'Health warning has been deleted.';
    $toast_type = 'warning';
}

// ── FILTERS ──────────────────────────────────────────────────
$search  = trim($_GET['search']  ?? '');
$fSev    = $_GET['severity']     ?? '';
$fStatus = $_GET['status']       ?? '';

$where  = '1=1';
$params = [];

if ($search) {
    $where   .= ' AND (title LIKE ? OR location LIKE ? OR description LIKE ?)';
    $params   = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($fSev)    { $where .= ' AND severity = ?'; $params[] = $fSev; }
if ($fStatus) { $where .= ' AND status = ?';   $params[] = $fStatus; }

$stmt = $pdo->prepare("SELECT * FROM health_warnings WHERE $where ORDER BY created_at DESC");
$stmt->execute($params);
$warnings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── STATS ─────────────────────────────────────────────────────
$total    = $pdo->query("SELECT COUNT(*) FROM health_warnings")->fetchColumn();
$active   = $pdo->query("SELECT COUNT(*) FROM health_warnings WHERE status='Active'")->fetchColumn();
$critical = $pdo->query("SELECT COUNT(*) FROM health_warnings WHERE severity='Critical'")->fetchColumn();
$expired  = $pdo->query("SELECT COUNT(*) FROM health_warnings WHERE status='Expired'")->fetchColumn();

// ── HELPERS ───────────────────────────────────────────────────
function esc($v) { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

function sev_badge($s) {
    $map = [
        'Critical'      => 'badge-critical',
        'High'          => 'badge-high',
        'Medium'        => 'badge-medium',
        'Low'           => 'badge-low',
        'Informational' => 'badge-info',
    ];
    return $map[$s] ?? 'badge-info';
}
function status_badge($s) {
    return match($s) {
        'Active'  => 'badge-active',
        'Expired' => 'badge-expired',
        'Draft'   => 'badge-draft',
        default   => ''
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MHIP Admin – Health Warnings</title>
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
        <span class="sb-badge"><?= $total ?></span>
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
  </aside><!-- /sidebar -->

  <!-- ══ MAIN ═════════════════════════════════ -->
  <div class="main">

    <!-- Top Bar -->
    <div class="topbar">
      <div>
        <div class="tb-title">Health Warnings &amp; Announcements</div>
        <div class="tb-crumb">MHIP &rsaquo; Module 3 &rsaquo; Manage Health Warnings</div>
      </div>
      <div class="tb-right">
        <a href="user.php" class="btn btn-ghost" target="_blank">
          <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor">
            <path d="M8 3C4 3 1 8 1 8s3 5 7 5 7-5 7-5-3-5-7-5zm0 8a3 3 0 110-6 3 3 0 010 6z"/>
          </svg>
          User View
        </a>
        <a href="create.php" class="btn btn-primary">
          <svg width="11" height="11" viewBox="0 0 12 12" fill="currentColor">
            <path d="M5 0h2v5h5v2H7v5H5V7H0V5h5V0z"/>
          </svg>
          Post Warning
        </a>
      </div>
    </div>

    <!-- Page Content -->
    <div class="content">

      <!-- ── Toast notification ── -->
      <?php if ($toast): ?>
      <div class="toast toast-<?= $toast_type ?>">
        <?= $toast_type === 'success' ? '✓' : '⚠' ?> <?= esc($toast) ?>
      </div>
      <?php endif; ?>

      <!-- ── Stats row ── -->
      <div class="stats">
        <div class="stat-card">
          <div class="stat-icon si-blue">📋</div>
          <div>
            <div class="stat-val"><?= $total ?></div>
            <div class="stat-lbl">Total Warnings</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon si-green">🟢</div>
          <div>
            <div class="stat-val"><?= $active ?></div>
            <div class="stat-lbl">Active Alerts</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon si-red">🔴</div>
          <div>
            <div class="stat-val"><?= $critical ?></div>
            <div class="stat-lbl">Critical Level</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon si-gray">⌛</div>
          <div>
            <div class="stat-val"><?= $expired ?></div>
            <div class="stat-lbl">Expired</div>
          </div>
        </div>
      </div><!-- /stats -->

      <!-- ── Filter toolbar ── -->
      <div class="toolbar">
        <form method="GET" action="index.php">

          <!-- Search input -->
          <div class="search-wrap">
            <svg class="s-icon" width="9" height="14" viewBox="0 0 16 16" fill="currentColor">
              <path d="M11.5 7a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zm-1.2 3.72a6 6 0 111.42-1.42l2.78 2.8-1.41 1.41-2.79-2.79z"/>
            </svg>
            <input
              type="text"
              name="search"
              placeholder="Search title, location, description…"
              value="<?= esc($search) ?>">
          </div>

          <!-- Severity filter -->
          <select name="severity" style="width:150px">
            <option value="">All Severities</option>
            <?php foreach (['Critical','High','Medium','Low','Informational'] as $sv): ?>
            <option value="<?= $sv ?>" <?= $fSev === $sv ? 'selected' : '' ?>><?= $sv ?></option>
            <?php endforeach; ?>
          </select>

          <!-- Status filter -->
          <select name="status" style="width:140px">
            <option value="">All Statuses</option>
            <?php foreach (['Active','Expired','Draft'] as $st): ?>
            <option value="<?= $st ?>" <?= $fStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
          </select>

          <button type="submit" class="btn btn-ghost">
            <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor">
              <path d="M1 3h14v2L9 11v4l-2-1V11L1 5V3z"/>
            </svg>
            Filter
          </button>
          <a href="index.php" class="btn btn-ghost" style="color:var(--muted)">Reset</a>
        </form>
      </div><!-- /toolbar -->

      <!-- ── Data table ── -->
      <div class="table-card">

        <div class="table-header">
          <div class="th-title">
            <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor">
              <path d="M8 1L1 14h14L8 1zm0 3.5L12.1 13H3.9L8 4.5z"/>
            </svg>
            Health Warning Records
          </div>
          <span class="th-count"><?= count($warnings) ?> record<?= count($warnings) !== 1 ? 's' : '' ?> found</span>
        </div>

        <?php if (empty($warnings)): ?>
        <!-- Empty state -->
        <div class="empty">
          <div class="empty-icon">📭</div>
          <h3>No warnings found</h3>
          <p>Try adjusting your filters or <a href="create.php" style="color:var(--accent)">post a new warning</a>.</p>
        </div>

        <?php else: ?>
        <table>
          <thead>
            <tr>
              <th style="width:52px">ID</th>
              <th>Title &amp; Description</th>
              <th>Category</th>
              <th>Severity</th>
              <th>Location</th>
              <th>Status</th>
              <th>Posted</th>
              <th>Expires</th>
              <th style="width:155px">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($warnings as $w): ?>
            <tr>

              <!-- ID -->
              <td class="td-id">
                #<?= str_pad($w['id'], 3, '0', STR_PAD_LEFT) ?>
              </td>

              <!-- Title + preview -->
              <td>
                <div class="title-main"><?= esc($w['title']) ?></div>
                <div class="title-sub"><?= esc(mb_strimwidth($w['description'], 0, 60, '…')) ?></div>
              </td>

              <!-- Category -->
              <td>
                <span class="cat-pill"><?= esc($w['category']) ?></span>
              </td>

              <!-- Severity badge -->
              <td>
                <span class="badge <?= sev_badge($w['severity']) ?>">
                  <span class="badge-dot dot-<?= strtolower($w['severity']) ?>"></span>
                  <?= esc($w['severity']) ?>
                </span>
              </td>

              <!-- Location -->
              <td class="td-loc">📍 <?= esc($w['location']) ?></td>

              <!-- Status badge -->
              <td>
                <span class="badge <?= status_badge($w['status']) ?>">
                  <span class="badge-dot dot-<?= strtolower($w['status']) ?>"></span>
                  <?= esc($w['status']) ?>
                </span>
              </td>

              <!-- Date posted -->
              <td class="td-date">
                <?= date('d M Y', strtotime($w['created_at'])) ?>
              </td>

              <!-- Expiry date -->
              <td class="td-date">
                <?= $w['expires_at'] ? date('d M Y', strtotime($w['expires_at'])) : '—' ?>
              </td>

              <!-- Action buttons -->
              <td>
                <div class="td-actions">
                  <!-- View -->
                  <a href="view.php?id=<?= $w['id'] ?>"
                     class="btn btn-view btn-sm"
                     title="View details">
                    <svg width="11" height="11" viewBox="0 0 16 16" fill="currentColor">
                      <path d="M8 3C4 3 1 8 1 8s3 5 7 5 7-5 7-5-3-5-7-5zm0 8a3 3 0 110-6 3 3 0 010 6z"/>
                    </svg>
                    View
                  </a>

                  <!-- Edit -->
                  <a href="edit.php?id=<?= $w['id'] ?>"
                     class="btn btn-edit btn-sm"
                     title="Edit warning">
                    <svg width="11" height="11" viewBox="0 0 16 16" fill="currentColor">
                      <path d="M11.5 1.5l3 3L5 14H2v-3L11.5 1.5z"/>
                    </svg>
                    Edit
                  </a>

                  <!-- Delete (triggers JS confirm) -->
                  <button
                    class="btn btn-danger btn-sm"
                    onclick="confirmDelete(<?= $w['id'] ?>, '<?= esc(addslashes($w['title'])) ?>')"
                    title="Delete warning">
                    <svg width="11" height="11" viewBox="0 0 16 16" fill="currentColor">
                      <path d="M6 2h4l1 2H5L6 2zM2 5h12v1H3l1 9h8l1-9H2V5z"/>
                    </svg>
                    Delete
                  </button>
                </div>
              </td>

            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>

      </div><!-- /table-card -->

    </div><!-- /content -->
  </div><!-- /main -->
</div><!-- /layout -->


<!-- ══ DELETE CONFIRMATION MODAL ══════════════ -->
<div class="modal-overlay" id="deleteModal">
  <div class="confirm-box">
    <div class="confirm-icon">🗑️</div>
    <h3>Delete Warning?</h3>
    <p id="confirmText">Are you sure you want to delete this warning? This cannot be undone.</p>
    <div class="confirm-actions">
      <a id="confirmDeleteBtn" href="#" class="btn btn-danger">Yes, Delete</a>
      <button onclick="closeModal()" class="btn btn-ghost">Cancel</button>
    </div>
  </div>
</div>


<script>
// ── Delete confirmation ───────────────────────
function confirmDelete(id, title) {
    document.getElementById('confirmText').textContent =
        'Are you sure you want to delete "' + title + '"? This action cannot be undone.';
    document.getElementById('confirmDeleteBtn').href =
        'index.php?action=delete&id=' + id;
    document.getElementById('deleteModal').classList.add('show');
}

function closeModal() {
    document.getElementById('deleteModal').classList.remove('show');
}

// Close on backdrop click
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

// Close on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

// ── Auto-dismiss toast after 4 seconds ───────
const toast = document.querySelector('.toast');
if (toast) {
    setTimeout(() => {
        toast.style.transition = 'opacity .4s';
        toast.style.opacity    = '0';
        setTimeout(() => toast.remove(), 400);
    }, 4000);
}
</script>

</body>
</html>