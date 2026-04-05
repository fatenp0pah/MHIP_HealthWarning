<?php
// ============================================================
//  MHIP – Medivista Health Information Portal
//  File: user.php  (Public User View – Read Only)
//  Requires: db.php in the same folder
// ============================================================
require 'db.php';

// ── FILTERS (GET parameters) ──────────────────────────────────
$search   = trim($_GET['search']   ?? '');
$fSev     = trim($_GET['severity'] ?? '');
$fCat     = trim($_GET['category'] ?? '');
$view_id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ── VALID OPTIONS ─────────────────────────────────────────────
$valid_sevs = ['Critical','High','Medium','Low','Informational'];
$valid_cats = ['Infectious Disease','Environmental Health','Vaccination',
               'Food Safety','Mental Health','Chronic Disease','Emergency','Other'];

// ── BUILD QUERY — only Active warnings shown to public ─────────
$where  = "status = 'Active'";
$params = [];

if ($search) {
    $where   .= ' AND (title LIKE ? OR description LIKE ? OR location LIKE ?)';
    $params   = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($fSev && in_array($fSev, $valid_sevs)) {
    $where .= ' AND severity = ?';
    $params[] = $fSev;
}
if ($fCat && in_array($fCat, $valid_cats)) {
    $where .= ' AND category = ?';
    $params[] = $fCat;
}

// Sort: Critical first, then by newest
$stmt = $pdo->prepare("
    SELECT * FROM health_warnings
    WHERE $where
    ORDER BY
        FIELD(severity, 'Critical','High','Medium','Low','Informational'),
        created_at DESC
");
$stmt->execute($params);
$warnings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── SINGLE WARNING DETAIL (when ?id= is set) ──────────────────
$detail = null;
if ($view_id > 0) {
    $dstmt = $pdo->prepare("
        SELECT * FROM health_warnings
        WHERE id = ? AND status = 'Active'
    ");
    $dstmt->execute([$view_id]);
    $detail = $dstmt->fetch(PDO::FETCH_ASSOC);
}

// ── STATS for hero bar ─────────────────────────────────────────
$total_active   = $pdo->query("SELECT COUNT(*) FROM health_warnings WHERE status='Active'")->fetchColumn();
$total_critical = $pdo->query("SELECT COUNT(*) FROM health_warnings WHERE status='Active' AND severity='Critical'")->fetchColumn();
$latest_date    = $pdo->query("SELECT MAX(created_at) FROM health_warnings WHERE status='Active'")->fetchColumn();

// ── HELPERS ───────────────────────────────────────────────────
function esc($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }

function sev_color_class($s) {
    return match($s) {
        'Critical'      => 'sev-critical',
        'High'          => 'sev-high',
        'Medium'        => 'sev-medium',
        'Low'           => 'sev-low',
        'Informational' => 'sev-info',
        default         => 'sev-info',
    };
}

function sev_label_class($s) {
    return match($s) {
        'Critical'      => 'label-critical',
        'High'          => 'label-high',
        'Medium'        => 'label-medium',
        'Low'           => 'label-low',
        'Informational' => 'label-info',
        default         => 'label-info',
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

function time_ago($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff / 60) . ' min ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' hr ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('d M Y', strtotime($datetime));
}

// Current filter query string for links
function build_qs($overrides = []) {
    $base = array_filter([
        'search'   => $_GET['search']   ?? '',
        'severity' => $_GET['severity'] ?? '',
        'category' => $_GET['category'] ?? '',
    ]);
    $merged = array_merge($base, $overrides);
    $merged = array_filter($merged);
    return $merged ? '?' . http_build_query($merged) : '?';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MHIP – Health Warnings &amp; Announcements</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
/* ── RESET & TOKENS ─────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --bg:        #f5f6fa;
    --surface:   #ffffff;
    --border:    #e8eaef;
    --border2:   #d0d4de;
    --text:      #1a1d27;
    --muted:     #6b7280;
    --faint:     #9ca3af;
    --accent:    #2563eb;
    --accent-l:  #eff4ff;
    --accent-b:  #bfdbfe;
    --navy:      #1a1d27;
    --red:       #dc2626;
    --red-l:     #fef2f2;
    --red-b:     #fecaca;
    --red-d:     #991b1b;
    --orange:    #ea580c;
    --orange-l:  #fff7ed;
    --orange-b:  #fed7aa;
    --orange-d:  #9a3412;
    --yellow:    #ca8a04;
    --yellow-l:  #fefce8;
    --yellow-b:  #fde68a;
    --yellow-d:  #854d0e;
    --green:     #16a34a;
    --green-l:   #f0fdf4;
    --green-b:   #bbf7d0;
    --green-d:   #14532d;
    --purple:    #7c3aed;
    --purple-l:  #f5f3ff;
    --purple-b:  #ddd6fe;
    --purple-d:  #4c1d95;
    --r:         12px;
    --r-sm:      8px;
    --shadow:    0 1px 3px rgba(0,0,0,.08);
    --shadow-md: 0 4px 16px rgba(0,0,0,.10);
}

html { scroll-behavior: smooth; }
body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    font-size: 14px;
    line-height: 1.6;
    min-height: 100vh;
}
a { text-decoration: none; color: inherit; }

/* ── NAV ─────────────────────────────────────── */
.nav {
    background: var(--navy);
    position: sticky; top: 0; z-index: 100;
    border-bottom: 1px solid rgba(255,255,255,.08);
}
.nav-inner {
    max-width: 1100px; margin: 0 auto;
    padding: 0 24px;
    display: flex; align-items: center;
    justify-content: space-between; height: 56px;
}
.nav-brand {
    display: flex; align-items: center; gap: 10px;
}
.nav-logo {
    width: 34px; height: 34px; border-radius: 8px;
    background: var(--accent);
    display: grid; place-items: center; font-size: 16px;
    flex-shrink: 0;
}
.nav-name  { font-size: 15px; font-weight: 800; color: #fff; }
.nav-sub   { font-size: 10px; color: rgba(255,255,255,.45); margin-top: 1px; }
.nav-links { display: flex; gap: 0; }
.nav-link {
    display: flex; align-items: center;
    padding: 0 16px; height: 56px;
    font-size: 13px; font-weight: 500;
    color: rgba(255,255,255,.6);
    border-bottom: 2px solid transparent;
    transition: color .15s, border-color .15s;
    cursor: pointer;
}
.nav-link:hover  { color: #fff; }
.nav-link.active { color: #fff; border-bottom-color: var(--accent); }
.nav-right { display: flex; align-items: center; gap: 10px; }
.nav-user {
    display: flex; align-items: center; gap: 8px;
    font-size: 12px; color: rgba(255,255,255,.7);
}
.nav-avatar {
    width: 30px; height: 30px; border-radius: 50%;
    background: var(--accent);
    display: grid; place-items: center;
    font-size: 11px; font-weight: 700; color: #fff;
    flex-shrink: 0;
}

/* ── HERO ────────────────────────────────────── */
.hero {
    background: var(--navy);
    padding: 36px 24px 32px;
    border-bottom: 1px solid rgba(255,255,255,.06);
}
.hero-inner { max-width: 1100px; margin: 0 auto; }
.hero-eyebrow {
    font-size: 11px; font-weight: 700;
    letter-spacing: .8px; text-transform: uppercase;
    color: var(--accent); margin-bottom: 8px;
    display: flex; align-items: center; gap: 7px;
}
.live-dot {
    width: 7px; height: 7px; border-radius: 50%;
    background: var(--green); flex-shrink: 0;
    animation: pulse 1.8s ease-in-out infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50%       { opacity: .3; }
}
.hero h1 {
    font-size: 28px; font-weight: 800;
    color: #fff; line-height: 1.2; margin-bottom: 8px;
}
.hero p {
    font-size: 14px; color: rgba(255,255,255,.6);
    max-width: 540px; line-height: 1.65;
}
.hero-stats {
    display: flex; gap: 24px; margin-top: 20px;
    flex-wrap: wrap;
}
.hero-stat {
    display: flex; align-items: center; gap: 8px;
    font-size: 13px; color: rgba(255,255,255,.6);
}
.hero-stat strong { color: #fff; font-weight: 700; }
.hero-stat-divider { color: rgba(255,255,255,.2); }

/* ── MAIN WRAPPER ────────────────────────────── */
.wrapper { max-width: 1100px; margin: 0 auto; padding: 28px 24px 60px; }

/* ── FILTER BAR ──────────────────────────────── */
.filter-bar {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--r);
    padding: 14px 16px;
    margin-bottom: 20px;
    box-shadow: var(--shadow);
}
.filter-form {
    display: flex; gap: 10px; align-items: center; flex-wrap: wrap;
}
.search-wrap {
    position: relative; flex: 1; min-width: 220px;
}
.search-icon {
    position: absolute; left: 11px; top: 50%;
    transform: translateY(-50%);
    color: var(--faint); pointer-events: none;
}
.search-wrap input {
    width: 100%; padding: 9px 12px 9px 36px;
    border: 1px solid var(--border2);
    border-radius: var(--r-sm);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px; background: var(--bg);
    color: var(--text); outline: none;
    transition: border-color .18s, box-shadow .18s;
}
.search-wrap input:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(37,99,235,.1);
    background: var(--surface);
}
.filter-select {
    border: 1px solid var(--border2);
    border-radius: var(--r-sm);
    padding: 9px 32px 9px 12px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px; background: var(--bg);
    color: var(--text); outline: none; cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%236b7280'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-color: var(--bg);
    min-width: 150px;
    transition: border-color .18s;
}
.filter-select:focus { border-color: var(--accent); background-color: var(--surface); }
.btn-filter {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 9px 18px;
    background: var(--accent); color: #fff;
    border: none; border-radius: var(--r-sm);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px; font-weight: 600;
    cursor: pointer; white-space: nowrap;
    transition: background .15s;
}
.btn-filter:hover { background: #1d4ed8; }
.btn-reset {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 9px 14px;
    background: transparent; color: var(--muted);
    border: 1px solid var(--border2);
    border-radius: var(--r-sm);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px; font-weight: 500;
    cursor: pointer; white-space: nowrap;
    transition: all .15s; text-decoration: none;
}
.btn-reset:hover { border-color: var(--border); color: var(--text); background: var(--bg); }

/* ── QUICK FILTER CHIPS ──────────────────────── */
.quick-filters {
    display: flex; gap: 6px; align-items: center;
    flex-wrap: wrap; margin-bottom: 18px;
}
.qf-label { font-size: 11px; color: var(--muted); font-weight: 600; margin-right: 2px; }
.qf-chip {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 12px; border-radius: 20px;
    font-size: 12px; font-weight: 600;
    border: 1px solid var(--border2);
    background: var(--surface);
    color: var(--muted); cursor: pointer;
    text-decoration: none;
    transition: all .15s;
}
.qf-chip:hover    { border-color: var(--accent); color: var(--accent); background: var(--accent-l); }
.qf-chip.qf-all.active { background: var(--navy); color: #fff; border-color: var(--navy); }
.qf-chip.qf-c.active   { background: var(--red-l);    color: var(--red-d);    border-color: var(--red-b); }
.qf-chip.qf-h.active   { background: var(--orange-l); color: var(--orange-d); border-color: var(--orange-b); }
.qf-chip.qf-m.active   { background: var(--yellow-l); color: var(--yellow-d); border-color: var(--yellow-b); }
.qf-chip.qf-l.active   { background: var(--green-l);  color: var(--green-d);  border-color: var(--green-b); }
.qf-chip.qf-i.active   { background: var(--purple-l); color: var(--purple-d); border-color: var(--purple-b); }
.chip-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }

/* ── RESULTS BAR ─────────────────────────────── */
.results-bar {
    display: flex; align-items: center;
    justify-content: space-between;
    margin-bottom: 14px; flex-wrap: wrap; gap: 8px;
}
.results-label { font-size: 13px; color: var(--muted); }
.results-label strong { color: var(--text); }
.sort-note { font-size: 11px; color: var(--faint); font-style: italic; }

/* ── CRITICAL BANNER ─────────────────────────── */
.critical-section { margin-bottom: 20px; }
.critical-banner {
    background: var(--red-l);
    border: 1px solid var(--red-b);
    border-left: 4px solid var(--red);
    border-radius: var(--r);
    padding: 16px 18px;
    margin-bottom: 10px;
    cursor: pointer;
    transition: box-shadow .15s;
    text-decoration: none;
    display: block;
}
.critical-banner:hover { box-shadow: var(--shadow-md); }
.cb-top { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; flex-wrap: wrap; }
.cb-badge {
    font-size: 10px; font-weight: 700;
    background: var(--red); color: #fff;
    padding: 2px 9px; border-radius: 20px; text-transform: uppercase;
}
.cb-new {
    font-size: 10px; font-weight: 700;
    background: var(--red-l); color: var(--red);
    border: 1px solid var(--red-b);
    padding: 2px 9px; border-radius: 20px;
}
.cb-category { font-size: 11px; color: var(--red); }
.cb-title  { font-size: 15px; font-weight: 700; color: var(--red-d); margin-bottom: 5px; }
.cb-desc   { font-size: 13px; color: var(--orange-d); line-height: 1.6; }
.cb-footer {
    display: flex; align-items: center;
    justify-content: space-between; margin-top: 10px; flex-wrap: wrap; gap: 6px;
}
.cb-meta   { font-size: 11px; color: var(--red); }
.cb-cta    { font-size: 12px; font-weight: 700; color: var(--red); }

/* ── WARNINGS GRID ───────────────────────────── */
.section-label {
    font-size: 12px; font-weight: 700;
    text-transform: uppercase; letter-spacing: .5px;
    color: var(--muted); margin-bottom: 12px;
    display: flex; align-items: center; gap: 8px;
}
.section-label::after {
    content: ''; flex: 1;
    height: 1px; background: var(--border);
}

.cards-list { display: flex; flex-direction: column; gap: 10px; }

.warn-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-left: 4px solid transparent;
    border-radius: var(--r);
    padding: 16px 18px;
    cursor: pointer;
    transition: border-color .15s, box-shadow .15s;
    text-decoration: none;
    display: block;
    box-shadow: var(--shadow);
}
.warn-card:hover { box-shadow: var(--shadow-md); border-color: var(--border2); }
.warn-card.sev-critical { border-left-color: var(--red); }
.warn-card.sev-high     { border-left-color: var(--orange); }
.warn-card.sev-medium   { border-left-color: var(--yellow); }
.warn-card.sev-low      { border-left-color: var(--green); }
.warn-card.sev-info     { border-left-color: var(--purple); }

.wc-top {
    display: flex; align-items: flex-start;
    justify-content: space-between; gap: 10px; margin-bottom: 8px;
}
.wc-badges { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
.wc-date   { font-size: 11px; color: var(--faint); white-space: nowrap; flex-shrink: 0;
             font-family: 'JetBrains Mono', monospace; }
.wc-title  { font-size: 15px; font-weight: 700; margin-bottom: 5px; line-height: 1.3; }
.wc-desc   {
    font-size: 13px; color: var(--muted); line-height: 1.65;
    display: -webkit-box; line-clamp: 2;
    -webkit-box-orient: vertical; overflow: hidden;
}
.wc-footer {
    display: flex; align-items: center;
    justify-content: space-between; margin-top: 12px;
    padding-top: 10px; border-top: 1px solid var(--border);
    flex-wrap: wrap; gap: 6px;
}
.wc-loc { font-size: 12px; color: var(--muted); display: flex; align-items: center; gap: 4px; }
.wc-read { font-size: 12px; font-weight: 700; color: var(--accent); }

/* ── BADGES ──────────────────────────────────── */
.badge {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 9px; border-radius: 20px;
    font-size: 11px; font-weight: 700; white-space: nowrap;
}
.badge-dot { width: 5px; height: 5px; border-radius: 50%; flex-shrink: 0; }
.label-critical { background: var(--red-l);    color: var(--red-d);    border: 1px solid var(--red-b); }
.label-high     { background: var(--orange-l); color: var(--orange-d); border: 1px solid var(--orange-b); }
.label-medium   { background: var(--yellow-l); color: var(--yellow-d); border: 1px solid var(--yellow-b); }
.label-low      { background: var(--green-l);  color: var(--green-d);  border: 1px solid var(--green-b); }
.label-info     { background: var(--purple-l); color: var(--purple-d); border: 1px solid var(--purple-b); }
.dot-critical   { background: var(--red); }
.dot-high       { background: var(--orange); }
.dot-medium     { background: var(--yellow); }
.dot-low        { background: var(--green); }
.dot-info       { background: var(--purple); }
.cat-pill {
    background: var(--bg); border: 1px solid var(--border);
    border-radius: 20px; padding: 2px 9px;
    font-size: 11px; color: var(--muted);
    display: inline-block;
}

/* ── DETAIL OVERLAY ──────────────────────────── */
.overlay {
    position: fixed; inset: 0;
    background: rgba(15,20,35,.5);
    z-index: 200;
    display: flex; align-items: flex-end;
    justify-content: center;
    opacity: 0; pointer-events: none;
    transition: opacity .2s;
}
.overlay.show { opacity: 1; pointer-events: all; }
.detail-panel {
    background: var(--surface);
    border-radius: var(--r) var(--r) 0 0;
    width: 100%; max-width: 680px;
    max-height: 88vh;
    display: flex; flex-direction: column;
    overflow: hidden;
    transform: translateY(24px);
    transition: transform .25s ease;
}
.overlay.show .detail-panel { transform: translateY(0); }

.dp-handle {
    width: 40px; height: 4px; border-radius: 2px;
    background: var(--border2); margin: 10px auto 0;
    flex-shrink: 0;
}
.dp-head {
    display: flex; align-items: center; justify-content: space-between;
    padding: 14px 20px; border-bottom: 1px solid var(--border);
    flex-shrink: 0;
}
.dp-title { font-size: 14px; font-weight: 700; }
.dp-close {
    width: 30px; height: 30px; border-radius: var(--r-sm);
    border: 1px solid var(--border2); background: transparent;
    cursor: pointer; display: grid; place-items: center;
    font-size: 18px; line-height: 1; color: var(--muted);
    transition: background .15s;
}
.dp-close:hover { background: var(--bg); }
.dp-body { flex: 1; overflow-y: auto; padding: 20px; }

.dp-banner {
    border-radius: var(--r-sm);
    padding: 16px 18px; margin-bottom: 16px;
    border-left: 4px solid;
}
.dp-banner.sev-critical { background: var(--red-l);    border-color: var(--red); }
.dp-banner.sev-high     { background: var(--orange-l); border-color: var(--orange); }
.dp-banner.sev-medium   { background: var(--yellow-l); border-color: var(--yellow); }
.dp-banner.sev-low      { background: var(--green-l);  border-color: var(--green); }
.dp-banner.sev-info     { background: var(--purple-l); border-color: var(--purple); }
.dp-banner-title { font-size: 17px; font-weight: 800; margin-bottom: 4px; line-height: 1.3; }
.dp-banner-loc   { font-size: 12px; color: var(--muted); margin-top: 4px; }

.dp-badges { display: flex; gap: 7px; flex-wrap: wrap; margin-bottom: 16px; }

.dp-sec-label {
    font-size: 10px; font-weight: 700; text-transform: uppercase;
    letter-spacing: .5px; color: var(--faint); margin-bottom: 6px;
}
.dp-desc {
    font-size: 14px; line-height: 1.75; color: var(--text);
    background: var(--bg); border-radius: var(--r-sm);
    padding: 14px 16px; margin-bottom: 16px;
}
.dp-meta-grid {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 8px; margin-bottom: 16px;
}
.dp-meta-item {
    background: var(--bg); border-radius: var(--r-sm);
    padding: 10px 14px;
}
.dp-meta-lbl { font-size: 10px; font-weight: 700; text-transform: uppercase;
               letter-spacing: .4px; color: var(--faint); margin-bottom: 3px; }
.dp-meta-val { font-size: 13px; font-weight: 600; }

.advice-box {
    background: var(--accent-l);
    border: 1px solid var(--accent-b);
    border-radius: var(--r-sm);
    padding: 14px 16px;
}
.advice-title { font-size: 12px; font-weight: 700; color: var(--accent); margin-bottom: 8px; }
.advice-list  { list-style: none; display: flex; flex-direction: column; gap: 6px; }
.advice-list li {
    font-size: 13px; color: #1e3a8a;
    display: flex; align-items: flex-start; gap: 8px; line-height: 1.55;
}
.advice-list li::before {
    content: ''; width: 5px; height: 5px; border-radius: 50%;
    background: var(--accent); flex-shrink: 0; margin-top: 7px;
}

.dp-foot {
    padding: 12px 20px; border-top: 1px solid var(--border);
    display: flex; gap: 10px; justify-content: flex-end;
    flex-shrink: 0;
}
.btn-close {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 9px 18px;
    background: transparent; color: var(--text);
    border: 1px solid var(--border2); border-radius: var(--r-sm);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px; font-weight: 600; cursor: pointer;
    transition: background .15s;
}
.btn-close:hover { background: var(--bg); }
.btn-understood {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 9px 20px;
    background: var(--accent); color: #fff;
    border: none; border-radius: var(--r-sm);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px; font-weight: 700; cursor: pointer;
    transition: background .15s;
}
.btn-understood:hover { background: #1d4ed8; }

/* ── EMPTY STATE ─────────────────────────────── */
.empty {
    text-align: center; padding: 60px 24px;
    background: var(--surface); border: 1px solid var(--border);
    border-radius: var(--r); box-shadow: var(--shadow);
}
.empty-icon { font-size: 44px; margin-bottom: 12px; }
.empty h3   { font-size: 16px; font-weight: 700; margin-bottom: 6px; }
.empty p    { font-size: 13px; color: var(--muted); }
.empty a    { color: var(--accent); font-weight: 600; }

/* ── FOOTER ──────────────────────────────────── */
.site-footer {
    background: var(--navy);
    border-top: 1px solid rgba(255,255,255,.06);
    padding: 20px 24px;
    margin-top: 40px;
}
.footer-inner {
    max-width: 1100px; margin: 0 auto;
    display: flex; align-items: center; justify-content: space-between;
    flex-wrap: wrap; gap: 10px;
}
.footer-copy { font-size: 12px; color: rgba(255,255,255,.4); }
.footer-note { font-size: 11px; color: rgba(255,255,255,.3); }

/* ── RESPONSIVE ──────────────────────────────── */
@media (max-width: 720px) {
    .hero h1         { font-size: 22px; }
    .nav-links       { display: none; }
    .dp-meta-grid    { grid-template-columns: 1fr; }
    .filter-select   { min-width: 100%; }
    .search-wrap     { min-width: 100%; }
}
@media (max-width: 480px) {
    .wrapper   { padding: 16px 14px 40px; }
    .hero      { padding: 24px 14px 20px; }
    .nav-inner { padding: 0 14px; }
    .dp-body   { padding: 14px; }
}
</style>
</head>
<body>

<!-- ══ NAV ══════════════════════════════════════ -->
<nav class="nav">
  <div class="nav-inner">
    <div class="nav-brand">
      <div class="nav-logo">🏥</div>
      <div>
        <div class="nav-name">MHIP</div>
        <div class="nav-sub">Medivista Health Information Portal</div>
      </div>
    </div>
    <div class="nav-links">
      <a href="#" class="nav-link">Home</a>
      <a href="#" class="nav-link">Medical Articles</a>
      <a href="user.php" class="nav-link active">Health Warnings</a>
      <a href="#" class="nav-link">Q&amp;A</a>
    </div>
    <div class="nav-right">
      <div class="nav-user">
        <div class="nav-avatar">NA</div>
        <span>Nor Azman</span>
      </div>
    </div>
  </div>
</nav>

<!-- ══ HERO ═════════════════════════════════════ -->
<div class="hero">
  <div class="hero-inner">
    <div class="hero-eyebrow">
      <span class="live-dot"></span>
      Live Health Alerts
    </div>
    <h1>Health Warnings &amp;<br>Public Announcements</h1>
    <p>Stay informed about active health alerts, disease outbreaks, and public health announcements in your community.</p>
    <div class="hero-stats">
      <div class="hero-stat">
        <strong><?= $total_active ?></strong> active alert<?= $total_active != 1 ? 's' : '' ?>
      </div>
      <span class="hero-stat-divider">|</span>
      <div class="hero-stat">
        <strong><?= $total_critical ?></strong> critical level
      </div>
      <?php if ($latest_date): ?>
      <span class="hero-stat-divider">|</span>
      <div class="hero-stat">
        Last updated <strong><?= time_ago($latest_date) ?></strong>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ══ MAIN CONTENT ══════════════════════════════ -->
<div class="wrapper">

  <!-- ── Filter bar ── -->
  <div class="filter-bar">
    <form class="filter-form" method="GET" action="user.php">
      <div class="search-wrap">
        <svg class="search-icon" width="14" height="14" viewBox="0 0 16 16" fill="currentColor">
          <path d="M11.5 7a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zm-1.19 3.72a6 6 0 111.41-1.41l2.79 2.79-1.42 1.41-2.78-2.79z"/>
        </svg>
        <input
          type="text"
          name="search"
          placeholder="Search warnings, location, symptoms…"
          value="<?= esc($search) ?>">
      </div>

      <select class="filter-select" name="severity">
        <option value="">All Severities</option>
        <?php foreach ($valid_sevs as $sv): ?>
        <option value="<?= $sv ?>" <?= $fSev === $sv ? 'selected' : '' ?>><?= $sv ?></option>
        <?php endforeach; ?>
      </select>

      <select class="filter-select" name="category">
        <option value="">All Categories</option>
        <?php foreach ($valid_cats as $cat): ?>
        <option value="<?= esc($cat) ?>" <?= $fCat === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option>
        <?php endforeach; ?>
      </select>

      <button type="submit" class="btn-filter">
        <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor"><path d="M1 3h14v2L9 11v4l-2-1V11L1 5V3z"/></svg>
        Search
      </button>
      <?php if ($search || $fSev || $fCat): ?>
      <a href="user.php" class="btn-reset">✕ Clear</a>
      <?php endif; ?>
    </form>
  </div><!-- /filter-bar -->

  <!-- ── Quick severity filter chips ── -->
  <div class="quick-filters">
    <span class="qf-label">Quick filter:</span>
    <a href="user.php<?= build_qs(['severity'=>'']) ?>"
       class="qf-chip qf-all <?= !$fSev ? 'active' : '' ?>">
      All
    </a>
    <a href="user.php<?= build_qs(['severity'=>'Critical']) ?>"
       class="qf-chip qf-c <?= $fSev==='Critical' ? 'active' : '' ?>">
      <span class="chip-dot" style="background:var(--red)"></span> Critical
    </a>
    <a href="user.php<?= build_qs(['severity'=>'High']) ?>"
       class="qf-chip qf-h <?= $fSev==='High' ? 'active' : '' ?>">
      <span class="chip-dot" style="background:var(--orange)"></span> High
    </a>
    <a href="user.php<?= build_qs(['severity'=>'Medium']) ?>"
       class="qf-chip qf-m <?= $fSev==='Medium' ? 'active' : '' ?>">
      <span class="chip-dot" style="background:var(--yellow)"></span> Medium
    </a>
    <a href="user.php<?= build_qs(['severity'=>'Low']) ?>"
       class="qf-chip qf-l <?= $fSev==='Low' ? 'active' : '' ?>">
      <span class="chip-dot" style="background:var(--green)"></span> Low
    </a>
    <a href="user.php<?= build_qs(['severity'=>'Informational']) ?>"
       class="qf-chip qf-i <?= $fSev==='Informational' ? 'active' : '' ?>">
      <span class="chip-dot" style="background:var(--purple)"></span> Informational
    </a>
  </div>

  <!-- ── Results count ── -->
  <div class="results-bar">
    <div class="results-label">
      Showing <strong><?= count($warnings) ?></strong>
      <?= $fSev ? esc($fSev) : 'active' ?> warning<?= count($warnings) !== 1 ? 's' : '' ?>
      <?= $search ? 'matching <strong>' . esc($search) . '</strong>' : '' ?>
    </div>
    <div class="sort-note">Sorted by severity — critical first</div>
  </div>

  <?php if (empty($warnings)): ?>
  <!-- ── Empty state ── -->
  <div class="empty">
    <div class="empty-icon">📭</div>
    <h3>No active warnings found</h3>
    <p>
      <?php if ($search || $fSev || $fCat): ?>
        No warnings match your current filters. <a href="user.php">Clear all filters</a> to see all alerts.
      <?php else: ?>
        There are currently no active health warnings or announcements. Check back later.
      <?php endif; ?>
    </p>
  </div>

  <?php else: ?>

  <!-- ── Critical alerts section (shown first if any) ── -->
  <?php
  $criticals = array_filter($warnings, fn($w) => $w['severity'] === 'Critical');
  $others    = array_filter($warnings, fn($w) => $w['severity'] !== 'Critical');
  ?>

  <?php if ($criticals && !$fSev && !$search): ?>
  <div class="critical-section">
    <div class="section-label">🔴 Critical Alerts</div>
    <?php foreach ($criticals as $w): ?>
    <a href="javascript:void(0)" class="critical-banner"
       onclick="openDetail(<?= htmlspecialchars(json_encode($w), ENT_QUOTES) ?>)">
      <div class="cb-top">
        <span class="cb-badge">Critical</span>
        <span class="cb-new">Active</span>
        <span class="cb-category"><?= esc($w['category']) ?></span>
      </div>
      <div class="cb-title"><?= esc($w['title']) ?></div>
      <div class="cb-desc"><?= esc(mb_strimwidth($w['description'], 0, 180, '…')) ?></div>
      <div class="cb-footer">
        <span class="cb-meta">
          📍 <?= esc($w['location']) ?> &nbsp;·&nbsp;
          Posted <?= time_ago($w['created_at']) ?>
          <?= $w['expires_at'] ? ' &nbsp;·&nbsp; Expires ' . date('d M Y', strtotime($w['expires_at'])) : '' ?>
        </span>
        <span class="cb-cta">Read full alert →</span>
      </div>
    </a>
    <?php endforeach; ?>
  </div>

  <?php if ($others): ?>
  <div class="section-label">Other Announcements</div>
  <?php endif; ?>

  <?php endif; ?>

  <!-- ── Warning cards ── -->
  <?php
  $display = ($criticals && !$fSev && !$search) ? $others : $warnings;
  ?>
  <?php if ($display): ?>
  <div class="cards-list">
    <?php foreach ($display as $w): ?>
    <a href="javascript:void(0)" class="warn-card <?= sev_color_class($w['severity']) ?>"
       onclick="openDetail(<?= htmlspecialchars(json_encode($w), ENT_QUOTES) ?>)">
      <div class="wc-top">
        <div class="wc-badges">
          <span class="badge <?= sev_label_class($w['severity']) ?>">
            <span class="badge-dot dot-<?= strtolower($w['severity'] === 'Informational' ? 'info' : $w['severity']) ?>"></span>
            <?= esc($w['severity']) ?>
          </span>
          <span class="cat-pill"><?= esc($w['category']) ?></span>
        </div>
        <span class="wc-date"><?= time_ago($w['created_at']) ?></span>
      </div>
      <div class="wc-title"><?= esc($w['title']) ?></div>
      <div class="wc-desc"><?= esc($w['description']) ?></div>
      <div class="wc-footer">
        <span class="wc-loc">
          <svg width="11" height="11" viewBox="0 0 16 16" fill="currentColor"><path d="M8 1a5 5 0 00-5 5c0 3.5 5 9 5 9s5-5.5 5-9a5 5 0 00-5-5zm0 7a2 2 0 110-4 2 2 0 010 4z"/></svg>
          <?= esc($w['location']) ?>
          <?= $w['expires_at'] ? ' &nbsp;·&nbsp; Expires ' . date('d M Y', strtotime($w['expires_at'])) : '' ?>
        </span>
        <span class="wc-read">Read more →</span>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php endif; /* end empty check */ ?>

</div><!-- /wrapper -->

<!-- ══ DETAIL OVERLAY ════════════════════════════ -->
<div class="overlay" id="overlay" onclick="handleOverlayClick(event)">
  <div class="detail-panel" id="detailPanel">
    <div class="dp-handle"></div>
    <div class="dp-head">
      <span class="dp-title" id="dpTitle">Warning Details</span>
      <button class="dp-close" onclick="closeDetail()">×</button>
    </div>
    <div class="dp-body" id="dpBody">
      <!-- filled by JS -->
    </div>
    <div class="dp-foot">
      <button class="btn-close" onclick="closeDetail()">Close</button>
      <button class="btn-understood" onclick="closeDetail()">✓ Understood</button>
    </div>
  </div>
</div>

<!-- ══ SITE FOOTER ════════════════════════════════ -->
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-copy">© <?= date('Y') ?> MHIP – Medivista Health Information Portal</div>
    <div class="footer-note">Information is updated regularly by the MHIP administration team.</div>
  </div>
</footer>

<script>
// ── Detail panel open / close ─────────────────
function openDetail(w) {
    // Build severity class
    const sevMap = {
        Critical: 'sev-critical', High: 'sev-high',
        Medium: 'sev-medium', Low: 'sev-low', Informational: 'sev-info'
    };
    const labelMap = {
        Critical: 'label-critical', High: 'label-high',
        Medium: 'label-medium', Low: 'label-low', Informational: 'label-info'
    };
    const dotMap = {
        Critical: 'dot-critical', High: 'dot-high',
        Medium: 'dot-medium', Low: 'dot-low', Informational: 'dot-info'
    };

    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s || '';
        return d.innerHTML;
    }

    function fmtDate(d) {
        if (!d) return 'No expiry set';
        return new Date(d).toLocaleDateString('en-MY', {day:'2-digit', month:'long', year:'numeric'});
    }

    function timeAgo(dt) {
        const diff = Math.floor((Date.now() - new Date(dt).getTime()) / 1000);
        if (diff < 60)     return 'just now';
        if (diff < 3600)   return Math.floor(diff/60) + ' min ago';
        if (diff < 86400)  return Math.floor(diff/3600) + ' hr ago';
        if (diff < 604800) return Math.floor(diff/86400) + ' days ago';
        return fmtDate(dt);
    }

    document.getElementById('dpTitle').textContent = 'Warning Details';

    document.getElementById('dpBody').innerHTML = `
        <div class="dp-banner ${sevMap[w.severity] || 'sev-info'}">
            <div class="dp-banner-title">${esc(w.title)}</div>
            <div class="dp-banner-loc">📍 ${esc(w.location)}</div>
        </div>

        <div class="dp-badges">
            <span class="badge ${labelMap[w.severity]}">
                <span class="badge-dot ${dotMap[w.severity]}"></span>
                ${esc(w.severity)}
            </span>
            <span class="badge" style="background:var(--green-l);color:var(--green-d);border:1px solid var(--green-b)">
                <span class="badge-dot" style="background:var(--green)"></span>Active
            </span>
            <span class="cat-pill">${esc(w.category)}</span>
        </div>

        <div class="dp-sec-label">Full Announcement</div>
        <div class="dp-desc">${esc(w.description)}</div>

        <div class="dp-meta-grid">
            <div class="dp-meta-item">
                <div class="dp-meta-lbl">Warning ID</div>
                <div class="dp-meta-val">#${String(w.id).padStart(3,'0')}</div>
            </div>
            <div class="dp-meta-item">
                <div class="dp-meta-lbl">Category</div>
                <div class="dp-meta-val">${esc(w.category)}</div>
            </div>
            <div class="dp-meta-item">
                <div class="dp-meta-lbl">Date Posted</div>
                <div class="dp-meta-val">${timeAgo(w.created_at)}</div>
            </div>
            <div class="dp-meta-item">
                <div class="dp-meta-lbl">Expires</div>
                <div class="dp-meta-val">${fmtDate(w.expires_at)}</div>
            </div>
        </div>

        <div class="advice-box">
            <div class="advice-title">
                <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor">
                    <path d="M8 1a7 7 0 100 14A7 7 0 008 1zM7 4h2v5H7V4zm0 6h2v2H7v-2z"/>
                </svg>
                What you should do
            </div>
            <ul class="advice-list">
                <li>Follow all official instructions from the Ministry of Health Malaysia.</li>
                <li>Seek immediate medical attention if you experience related symptoms.</li>
                <li>Share this alert with family members and people in your community.</li>
                <li>Contact your nearest health clinic or hospital for further guidance.</li>
            </ul>
        </div>`;

    document.getElementById('overlay').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeDetail() {
    document.getElementById('overlay').classList.remove('show');
    document.body.style.overflow = '';
}

function handleOverlayClick(e) {
    if (e.target === document.getElementById('overlay')) closeDetail();
}

// Close on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeDetail();
});
</script>

</body>
</html>