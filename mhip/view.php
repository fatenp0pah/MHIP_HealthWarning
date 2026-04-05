<?php
// ============================================================
//  MHIP – Manage Health Warning & Announcement
//  File: view.php  (Admin – View Single Warning Detail)
//  Requires: db.php in the same folder
// ============================================================
require 'db.php';

// ── GET the ID from URL ───────────────────────────────────────
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Redirect if no valid ID
if ($id <= 0) {
    header('Location: index.php');
    exit();
}

// ── FETCH the record ──────────────────────────────────────────
$stmt = $pdo->prepare("SELECT * FROM health_warnings WHERE id = ?");
$stmt->execute([$id]);
$w = $stmt->fetch(PDO::FETCH_ASSOC);

// Redirect if not found
if (!$w) {
    header('Location: index.php?error=not_found');
    exit();
}

// ── FETCH adjacent records (prev / next) ──────────────────────
$prev = $pdo->prepare("SELECT id, title FROM health_warnings WHERE id < ? ORDER BY id DESC LIMIT 1");
$prev->execute([$id]);
$prev = $prev->fetch(PDO::FETCH_ASSOC);

$next = $pdo->prepare("SELECT id, title FROM health_warnings WHERE id > ? ORDER BY id ASC LIMIT 1");
$next->execute([$id]);
$next = $next->fetch(PDO::FETCH_ASSOC);

// ── HELPERS ───────────────────────────────────────────────────
function esc($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

function sev_colors($s) {
    return match($s) {
        'Critical'      => ['bg' => '#fef2f2', 'border' => '#fecaca', 'accent' => '#dc2626', 'text' => '#991b1b', 'left' => '#dc2626'],
        'High'          => ['bg' => '#fff7ed', 'border' => '#fed7aa', 'accent' => '#ea580c', 'text' => '#9a3412', 'left' => '#ea580c'],
        'Medium'        => ['bg' => '#fefce8', 'border' => '#fde68a', 'accent' => '#ca8a04', 'text' => '#854d0e', 'left' => '#ca8a04'],
        'Low'           => ['bg' => '#f0fdf4', 'border' => '#bbf7d0', 'accent' => '#16a34a', 'text' => '#14532d', 'left' => '#16a34a'],
        'Informational' => ['bg' => '#f5f3ff', 'border' => '#ddd6fe', 'accent' => '#7c3aed', 'text' => '#4c1d95', 'left' => '#7c3aed'],
        default         => ['bg' => '#f9fafb', 'border' => '#e5e7eb', 'accent' => '#6b7280', 'text' => '#374151', 'left' => '#6b7280'],
    };
}

function sev_badge_class($s) {
    return match($s) {
        'Critical'      => 'badge-critical',
        'High'          => 'badge-high',
        'Medium'        => 'badge-medium',
        'Low'           => 'badge-low',
        'Informational' => 'badge-info',
        default         => 'badge-info',
    };
}

function status_badge_class($s) {
    return match($s) {
        'Active'  => 'status-active',
        'Expired' => 'status-expired',
        'Draft'   => 'status-draft',
        default   => '',
    };
}

function sev_icon($s) {
    return match($s) {
        'Critical'      => '🔴',
        'High'          => '🟠',
        'Medium'        => '🟡',
        'Low'           => '🟢',
        'Informational' => '🔵',
        default         => '⚪',
    };
}

function time_since($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'Just now';
    if ($diff < 3600)   return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('d M Y, g:i A', strtotime($datetime));
}

function days_until($date) {
    if (!$date) return null;
    $diff = ceil((strtotime($date) - time()) / 86400);
    return $diff;
}

$colors     = sev_colors($w['severity']);
$days_left  = days_until($w['expires_at']);
$is_expired = $w['expires_at'] && strtotime($w['expires_at']) < time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MHIP – Warning #<?= str_pad($id, 3, '0', STR_PAD_LEFT) ?>: <?= esc($w['title']) ?></title>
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
      <div class="tb-crumb">
        <a href="index.php">Health Warnings</a>
        <span>&rsaquo;</span>
        <span>Warning #<?= str_pad($id, 3, '0', STR_PAD_LEFT) ?></span>
        <span>&rsaquo;</span>
        <span style="color:var(--text);font-weight:600">View Details</span>
      </div>
      <div class="tb-actions">
        <button class="print-btn" onclick="window.print()">
          <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor"><path d="M4 1h8v4H4V1zM1 6h14v7h-3v-3H4v3H1V6zm11 2H4v5h8V8z"/></svg>
          Print
        </button>
        <a href="edit.php?id=<?= $id ?>" class="btn btn-edit">
          <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor"><path d="M11.5 1.5l3 3L5 14H2v-3L11.5 1.5z"/></svg>
          Edit
        </a>
        <button class="btn btn-danger" onclick="confirmDelete(<?= $id ?>, '<?= esc(addslashes($w['title'])) ?>')">
          <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor"><path d="M6 2h4l1 2H5L6 2zM2 5h12v1H3l1 9h8l1-9H2V5z"/></svg>
          Delete
        </button>
        <a href="index.php" class="btn btn-ghost">
          <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor"><path d="M10 3L5 8l5 5"/></svg>
          Back
        </a>
      </div>
    </div>

    <!-- Page Content -->
    <div class="content">

      <!-- ── Severity header banner ── -->
      <div class="sev-header" style="
        background: <?= $colors['bg'] ?>;
        border-color: <?= $colors['left'] ?>;
        border: 1px solid <?= $colors['border'] ?>;
        border-left: 5px solid <?= $colors['left'] ?>;
        color: <?= $colors['text'] ?>;
      ">
        <div class="sh-eyebrow">
          <span class="badge <?= sev_badge_class($w['severity']) ?>">
            <span class="badge-dot dot-<?= strtolower($w['severity'] === 'Informational' ? 'info' : $w['severity']) ?>"></span>
            <?= sev_icon($w['severity']) ?> <?= esc($w['severity']) ?>
          </span>
          <span class="badge <?= status_badge_class($w['status']) ?>">
            <?= esc($w['status']) ?>
          </span>
          <span class="cat-badge"><?= esc($w['category']) ?></span>
          <?php if ($is_expired): ?>
          <span class="badge" style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca">⚠ Expired</span>
          <?php endif; ?>
        </div>

        <div class="sh-title" style="color:<?= $colors['text'] ?>"><?= esc($w['title']) ?></div>

        <div class="sh-meta" style="color:<?= $colors['accent'] ?>">
          <span class="sh-meta-item">
            <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor"><path d="M8 1a5 5 0 00-5 5c0 3.5 5 9 5 9s5-5.5 5-9a5 5 0 00-5-5zm0 7a2 2 0 110-4 2 2 0 010 4z"/></svg>
            <?= esc($w['location']) ?>
          </span>
          <span style="opacity:.4">|</span>
          <span class="sh-meta-item">
            <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor"><path d="M8 1a7 7 0 100 14A7 7 0 008 1zM7 4h2v5H7V4zm0 6h2v2H7v-2z"/></svg>
            Posted <?= time_since($w['created_at']) ?>
          </span>
          <?php if ($w['expires_at']): ?>
          <span style="opacity:.4">|</span>
          <span class="sh-meta-item">
            <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor"><path d="M8 1a7 7 0 100 14A7 7 0 008 1zM5 7h4V4H7v2H5V7z"/></svg>
            Expires <?= date('d M Y', strtotime($w['expires_at'])) ?>
          </span>
          <?php endif; ?>
        </div>
      </div>

      <!-- ── Main two-column grid ── -->
      <div class="main-grid">

        <!-- Left column -->
        <div style="display:flex;flex-direction:column;gap:16px;">

          <!-- Full Description -->
          <div class="card">
            <div class="card-head">
              <div class="card-head-icon" style="background:var(--accent-l)">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="color:var(--accent)"><path d="M2 3h12v2H2V3zm0 4h12v2H2V7zm0 4h8v2H2v-2z"/></svg>
              </div>
              <div>
                <h3>Full Announcement</h3>
                <p>Complete description and public advisory text</p>
              </div>
            </div>
            <div class="card-body">
              <div class="desc-text"><?= esc($w['description']) ?></div>
            </div>
          </div>

          <!-- Metadata grid -->
          <div class="card">
            <div class="card-head">
              <div class="card-head-icon" style="background:var(--gray-l)">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="color:var(--muted)"><path d="M8 1a7 7 0 100 14A7 7 0 008 1zM7 4h2v5H7V4zm0 6h2v2H7v-2z"/></svg>
              </div>
              <div>
                <h3>Warning Information</h3>
                <p>Record details and publication settings</p>
              </div>
            </div>
            <div class="card-body">
              <div class="meta-grid">

                <div class="meta-item">
                  <div class="meta-label">Warning ID</div>
                  <div class="meta-value mono">#<?= str_pad($w['id'], 3, '0', STR_PAD_LEFT) ?></div>
                </div>

                <div class="meta-item">
                  <div class="meta-label">Category</div>
                  <div class="meta-value"><?= esc($w['category']) ?></div>
                </div>

                <div class="meta-item">
                  <div class="meta-label">Severity Level</div>
                  <div class="meta-value">
                    <span class="badge <?= sev_badge_class($w['severity']) ?>">
                      <?= sev_icon($w['severity']) ?> <?= esc($w['severity']) ?>
                    </span>
                  </div>
                </div>

                <div class="meta-item">
                  <div class="meta-label">Publication Status</div>
                  <div class="meta-value">
                    <span class="badge <?= status_badge_class($w['status']) ?>"><?= esc($w['status']) ?></span>
                  </div>
                </div>

                <div class="meta-item">
                  <div class="meta-label">Affected Location</div>
                  <div class="meta-value">
                    <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor" style="color:var(--muted);flex-shrink:0"><path d="M8 1a5 5 0 00-5 5c0 3.5 5 9 5 9s5-5.5 5-9a5 5 0 00-5-5zm0 7a2 2 0 110-4 2 2 0 010 4z"/></svg>
                    <?= esc($w['location']) ?>
                  </div>
                </div>

                <div class="meta-item">
                  <div class="meta-label">Date Posted</div>
                  <div class="meta-value mono"><?= date('d M Y', strtotime($w['created_at'])) ?></div>
                </div>

                <div class="meta-item" style="grid-column:1/-1">
                  <div class="meta-label">Expiry Date</div>
                  <?php if ($w['expires_at']): ?>
                    <div class="meta-value mono <?= $is_expired ? 'danger' : ($days_left !== null && $days_left <= 14 ? 'warning' : 'success') ?>">
                      <?= date('d M Y', strtotime($w['expires_at'])) ?>
                      <?php if ($days_left !== null): ?>
                        <span style="font-size:11px;font-weight:500;margin-left:6px;font-family:'Plus Jakarta Sans',sans-serif">
                          (<?= $is_expired ? 'Expired ' . abs($days_left) . ' days ago' : $days_left . ' days remaining' ?>)
                        </span>
                      <?php endif; ?>
                    </div>
                  <?php else: ?>
                    <div class="meta-value" style="color:var(--faint)">No expiry date set</div>
                  <?php endif; ?>
                </div>

              </div><!-- /meta-grid -->

              <!-- Expiry status bar -->
              <?php if ($w['expires_at']): ?>
              <div class="expiry-bar <?= $is_expired ? 'eb-expired' : ($days_left <= 14 ? 'eb-soon' : 'eb-ok') ?>">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor">
                  <path d="M8 1a7 7 0 100 14A7 7 0 008 1zM7 4h2v5H7V4zm0 6h2v2H7v-2z"/>
                </svg>
                <?php if ($is_expired): ?>
                  This warning expired <?= abs($days_left) ?> day<?= abs($days_left) != 1 ? 's' : '' ?> ago. Consider updating the status to Expired or removing it.
                <?php elseif ($days_left <= 7): ?>
                  This warning expires in <?= $days_left ?> day<?= $days_left != 1 ? 's' : '' ?>. Review and extend if still active.
                <?php elseif ($days_left <= 14): ?>
                  Expiring in <?= $days_left ?> days. Monitor and update as needed.
                <?php else: ?>
                  Active until <?= date('d M Y', strtotime($w['expires_at'])) ?> — <?= $days_left ?> days remaining.
                <?php endif; ?>
              </div>
              <?php else: ?>
              <div class="expiry-bar eb-none">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor">
                  <path d="M8 1a7 7 0 100 14A7 7 0 008 1zM7 4h2v5H7V4zm0 6h2v2H7v-2z"/>
                </svg>
                No expiry date — this warning will remain visible until the status is manually changed.
              </div>
              <?php endif; ?>

            </div>
          </div><!-- /metadata card -->

        </div><!-- /left column -->

        <!-- Right column -->
        <div style="display:flex;flex-direction:column;gap:16px;">

          <!-- Quick Actions -->
          <div class="card">
            <div class="card-head">
              <div class="card-head-icon" style="background:var(--accent-l)">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="color:var(--accent)"><path d="M2 8l4 4 8-8"/></svg>
              </div>
              <div><h3>Quick Actions</h3></div>
            </div>
            <div class="action-card">
              <a href="edit.php?id=<?= $id ?>" class="action-btn ab-edit">
                <svg viewBox="0 0 16 16" fill="currentColor"><path d="M11.5 1.5l3 3L5 14H2v-3L11.5 1.5z"/></svg>
                Edit This Warning
              </a>
              <a href="user.php" class="action-btn ab-user" target="_blank">
                <svg viewBox="0 0 16 16" fill="currentColor"><path d="M8 3C4 3 1 8 1 8s3 5 7 5 7-5 7-5-3-5-7-5zm0 8a3 3 0 110-6 3 3 0 010 6z"/></svg>
                Preview on Public Page
              </a>
              <hr class="action-divider">
              <a href="index.php" class="action-btn ab-list">
                <svg viewBox="0 0 16 16" fill="currentColor"><path d="M2 2h12v2H2V2zm0 5h12v2H2V7zm0 5h12v2H2v-2z"/></svg>
                Back to All Warnings
              </a>
              <a href="create.php" class="action-btn ab-list">
                <svg viewBox="0 0 16 16" fill="currentColor"><path d="M7 0h2v7h7v2H9v7H7V9H0V7h7V0z"/></svg>
                Post New Warning
              </a>
              <hr class="action-divider">
              <button onclick="confirmDelete(<?= $id ?>, '<?= esc(addslashes($w['title'])) ?>')" class="action-btn ab-delete">
                <svg viewBox="0 0 16 16" fill="currentColor"><path d="M6 2h4l1 2H5L6 2zM2 5h12v1H3l1 9h8l1-9H2V5z"/></svg>
                Delete This Warning
              </button>
            </div>
          </div>

          <!-- Record info panel -->
          <div class="card">
            <div class="card-head">
              <div class="card-head-icon" style="background:var(--gray-l)">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="color:var(--muted)"><path d="M2 2h5v5H2V2zm0 7h5v5H2V9zm7-7h5v5H9V2zm0 7h5v5H9V9z"/></svg>
              </div>
              <div><h3>Record Details</h3></div>
            </div>
            <div class="record-info">
              <div class="ri-row">
                <span class="ri-label">Record ID</span>
                <span class="ri-value">#<?= str_pad($w['id'], 3, '0', STR_PAD_LEFT) ?></span>
              </div>
              <div class="ri-row">
                <span class="ri-label">Created</span>
                <span class="ri-value"><?= date('d/m/Y H:i', strtotime($w['created_at'])) ?></span>
              </div>
              <div class="ri-row">
                <span class="ri-label">Expires</span>
                <span class="ri-value"><?= $w['expires_at'] ? date('d/m/Y', strtotime($w['expires_at'])) : 'N/A' ?></span>
              </div>
              <div class="ri-row">
                <span class="ri-label">Severity</span>
                <span class="ri-value"><?= esc($w['severity']) ?></span>
              </div>
              <div class="ri-row">
                <span class="ri-label">Status</span>
                <span class="ri-value"><?= esc($w['status']) ?></span>
              </div>
              <div class="ri-row">
                <span class="ri-label">Category</span>
                <span class="ri-value"><?= esc($w['category']) ?></span>
              </div>
              <div class="ri-row">
                <span class="ri-label">Char count</span>
                <span class="ri-value"><?= number_format(strlen($w['description'])) ?> chars</span>
              </div>
            </div>
          </div>

        </div><!-- /right column -->
      </div><!-- /main-grid -->

      <!-- ── Prev / Next navigation ── -->
      <div class="pagination">
        <?php if ($prev): ?>
        <a href="view.php?id=<?= $prev['id'] ?>" class="pag-item">
          <span class="pag-dir">← Previous Warning</span>
          <span class="pag-title"><?= esc($prev['title']) ?></span>
        </a>
        <?php else: ?>
        <div class="pag-placeholder"><span>No previous warning</span></div>
        <?php endif; ?>

        <?php if ($next): ?>
        <a href="view.php?id=<?= $next['id'] ?>" class="pag-item next">
          <span class="pag-dir">Next Warning →</span>
          <span class="pag-title"><?= esc($next['title']) ?></span>
        </a>
        <?php else: ?>
        <div class="pag-placeholder"><span>No next warning</span></div>
        <?php endif; ?>
      </div>

    </div><!-- /content -->
  </div><!-- /main -->
</div><!-- /layout -->


<!-- ══ DELETE CONFIRM MODAL ════════════════════ -->
<div class="modal-overlay" id="deleteModal">
  <div class="confirm-box">
    <div class="confirm-icon">🗑️</div>
    <h3>Delete Warning?</h3>
    <p id="deleteMsg">This action cannot be undone.</p>
    <div class="confirm-btns">
      <a id="deleteConfirmBtn" href="#" class="btn btn-danger">Yes, Delete</a>
      <button onclick="document.getElementById('deleteModal').classList.remove('show')" class="btn btn-ghost">Cancel</button>
    </div>
  </div>
</div>


<script>
function confirmDelete(id, title) {
    document.getElementById('deleteMsg').textContent =
        'Are you sure you want to permanently delete "' + title + '"? This cannot be undone.';
    document.getElementById('deleteConfirmBtn').href =
        'index.php?action=delete&id=' + id;
    document.getElementById('deleteModal').classList.add('show');
}

document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('show');
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') document.getElementById('deleteModal').classList.remove('show');
});
</script>

</body>
</html>