<?php
// print_projects.php - Print All Projects (Official Format)
require_once __DIR__ . '/config/auth.php';
$pdo = getDB();

$orgName    = getSetting('org_name', 'กองการประปา เทศบาลนครภูเก็ต');
$fiscalYear = $_GET['year'] ?? getSetting('current_fiscal_year', currentFiscalYear());
$filterStatus = $_GET['status'] ?? '';
$orient       = ($_GET['orient'] ?? 'landscape') === 'portrait' ? 'portrait' : 'landscape';
$printedBy  = isLoggedIn() ? (getCurrentUser()['full_name'] ?? '') : 'ผู้เยี่ยมชม';
$printedAt  = thaiDate(date('Y-m-d H:i:s'), 'datetime');

// Build query — admin sees all, logged-in user sees own division, guest sees all
$where  = ['p.is_deleted = 0', 'p.fiscal_year = ?'];
$params = [$fiscalYear];
if ($filterStatus) { $where[] = 'p.status = ?'; $params[] = $filterStatus; }

$myDivisionId = getUserDivisionId();
if ($myDivisionId) {
    $where[] = 'pd.division_id = ?';
    $params[] = $myDivisionId;
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT p.*,
           GROUP_CONCAT(DISTINCT dv.name  ORDER BY dv.name SEPARATOR ', ') as divisions,
           GROUP_CONCAT(DISTINCT dv.id    ORDER BY dv.name SEPARATOR ', ') as division_ids,
           GROUP_CONCAT(DISTINCT d.name  ORDER BY d.name  SEPARATOR ', ') as departments,
           u.full_name as creator_name
    FROM projects p
    LEFT JOIN project_divisions pd ON p.id = pd.project_id
    LEFT JOIN divisions dv ON pd.division_id = dv.id
    LEFT JOIN departments d ON dv.department_id = d.id
    LEFT JOIN users u ON p.created_by = u.id
    $whereSQL
    GROUP BY p.id
    ORDER BY p.fiscal_year DESC, p.project_code ASC
");
$stmt->execute($params);
$projects = $stmt->fetchAll();

// Summary stats
$totalBudget   = array_sum(array_column($projects, 'budget'));
$totalUsed     = array_sum(array_column($projects, 'budget_used'));
$countByStatus = [];
foreach ($projects as $p) {
    $countByStatus[$p['status']] = ($countByStatus[$p['status']] ?? 0) + 1;
}

$statusLabels = [
    'pending'       => 'ยังไม่ดำเนินการ',
    'in_progress'   => 'กำลังดำเนินการ',
    'division_done' => 'เสร็จในส่วนที่รับผิดชอบ',
    'forwarded'     => 'ส่งต่อหน่วยงานอื่น',
    'completed'     => 'ดำเนินการแล้วเสร็จ',
    'closed'        => 'ปิดเรื่อง',
];

// All fiscal years for selector
$years = $pdo->query("SELECT DISTINCT fiscal_year FROM projects WHERE is_deleted=0 ORDER BY fiscal_year DESC")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>รายงานโครงการ ปีงบประมาณ <?= $fiscalYear ?> | <?= htmlspecialchars($orgName) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
  @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700;800&display=swap');

  :root {
    --primary: #1565C0;
    --primary-light: #E3F2FD;
    --success: #2E7D32;
    --warning: #E65100;
    --danger: #C62828;
    --gray-100: #F8FAFC;
    --gray-200: #E2E8F0;
    --gray-500: #64748B;
    --gray-700: #334155;
    --gray-900: #0F172A;
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'Sarabun', sans-serif;
    font-size: 14px;
    color: var(--gray-900);
    background: #f0f4f8;
  }

  /* ── Toolbar (screen only) ── */
  .toolbar {
    position: fixed; top: 0; left: 0; right: 0; z-index: 100;
    background: var(--primary);
    padding: 10px 24px;
    display: flex; align-items: center; gap: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,.2);
  }
  .toolbar-title { color: #fff; font-weight: 700; font-size: 15px; flex: 1; }
  .toolbar select, .toolbar-btn {
    padding: 7px 14px; border-radius: 8px; font-family: 'Sarabun', sans-serif;
    font-size: 13px; font-weight: 600; cursor: pointer; border: none;
  }
  .toolbar select { background: rgba(255,255,255,.15); color: #fff; }
  .toolbar select option { background: #1565C0; }
  .toolbar-btn {
    display: flex; align-items: center; gap: 6px;
    background: #fff; color: var(--primary);
    transition: .15s;
  }
  .toolbar-btn:hover { background: #E3F2FD; }
  .toolbar-btn.back { background: rgba(255,255,255,.15); color: #fff; }
  .toolbar-btn.back:hover { background: rgba(255,255,255,.25); }

  /* ── Page ── */
  .page-wrap {
    max-width: 1000px; margin: 80px auto 40px;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 24px rgba(0,0,0,.08);
    overflow: hidden;
  }

  /* ── Header ── */
  .doc-header {
    background: linear-gradient(135deg, #0D47A1 0%, #1565C0 50%, #1976D2 100%);
    padding: 36px 40px 28px;
    color: #fff;
    position: relative;
    overflow: hidden;
  }
  .doc-header::before {
    content: '';
    position: absolute; top: -60px; right: -60px;
    width: 220px; height: 220px;
    border-radius: 50%;
    background: rgba(255,255,255,.06);
  }
  .doc-header::after {
    content: '';
    position: absolute; bottom: -40px; left: 30%;
    width: 160px; height: 160px;
    border-radius: 50%;
    background: rgba(255,255,255,.04);
  }
  .doc-header-top {
    display: flex; align-items: flex-start; gap: 20px;
    margin-bottom: 20px;
  }
  .doc-logo {
    width: 80px; height: 80px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    background: #fff;
    padding: 3px;
    box-shadow: 0 2px 12px rgba(0,0,0,.2);
  }
  .doc-logo img {
    width: 100%; height: 100%;
    border-radius: 50%;
    object-fit: cover;
  }
  .doc-org { flex: 1; }
  .doc-org-name { font-size: 20px; font-weight: 800; line-height: 1.3; }
  .doc-org-sub  { font-size: 12px; opacity: .75; margin-top: 3px; }
  .doc-title-row {
    border-top: 1px solid rgba(255,255,255,.2);
    padding-top: 16px;
    display: flex; align-items: center; justify-content: space-between;
  }
  .doc-title { font-size: 22px; font-weight: 800; }
  .doc-year-badge {
    background: rgba(255,255,255,.2);
    border: 1px solid rgba(255,255,255,.3);
    border-radius: 20px;
    padding: 4px 16px;
    font-size: 13px; font-weight: 700;
  }

  /* ── Summary Cards ── */
  .summary-bar {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 0;
    border-bottom: 2px solid var(--gray-200);
  }
  .summary-card {
    padding: 20px 24px;
    border-right: 1px solid var(--gray-200);
    text-align: center;
  }
  .summary-card:last-child { border-right: none; }
  .summary-value {
    font-size: 26px; font-weight: 800;
    color: var(--primary); line-height: 1;
    margin-bottom: 4px;
  }
  .summary-label { font-size: 12px; color: var(--gray-500); font-weight: 500; }

  /* ── Status Summary ── */
  .status-row {
    display: flex; flex-wrap: wrap; gap: 8px;
    padding: 16px 32px;
    border-bottom: 1px solid var(--gray-200);
    background: var(--gray-100);
  }
  .status-chip {
    display: flex; align-items: center; gap: 6px;
    padding: 4px 12px; border-radius: 20px;
    font-size: 12px; font-weight: 600;
    border: 1px solid;
  }

  /* ── Table ── */
  .doc-body { padding: 0 32px 32px; }
  .section-title {
    font-size: 15px; font-weight: 700;
    color: var(--primary);
    padding: 20px 0 12px;
    display: flex; align-items: center; gap: 8px;
    border-bottom: 2px solid var(--primary-light);
    margin-bottom: 0;
  }
  .proj-table {
    width: 100%; border-collapse: collapse;
    font-size: 13px;
  }
  .proj-table thead tr {
    background: var(--primary);
    color: #fff;
  }
  .proj-table thead th {
    padding: 10px 12px;
    font-weight: 700; font-size: 12px;
    text-align: left; white-space: nowrap;
  }
  .proj-table tbody tr { border-bottom: 1px solid var(--gray-200); }
  .proj-table tbody tr:nth-child(even) { background: #FAFBFC; }
  .proj-table tbody tr:hover { background: var(--primary-light); }
  .proj-table td { padding: 10px 12px; vertical-align: top; }
  .proj-name { font-weight: 600; color: var(--gray-900); line-height: 1.4; }
  .proj-code { font-size: 11px; color: var(--gray-500); font-family: monospace; }
  .proj-creator { font-size: 11px; color: var(--gray-500); margin-top: 2px; }

  /* Progress bar */
  .pbar-wrap { display: flex; align-items: center; gap: 6px; min-width: 90px; }
  .pbar-bg { flex: 1; height: 6px; background: var(--gray-200); border-radius: 3px; overflow: hidden; }
  .pbar-fill { height: 100%; border-radius: 3px; }
  .pbar-pct { font-size: 11px; font-weight: 700; white-space: nowrap; }

  /* Status badge */
  .sbadge {
    display: inline-block; padding: 2px 8px;
    border-radius: 10px; font-size: 11px; font-weight: 600;
    white-space: nowrap;
  }
  .s-pending       { background:#FEF3C7; color:#92400E; }
  .s-in_progress   { background:#DBEAFE; color:#1E40AF; }
  .s-division_done { background:#EDE9FE; color:#5B21B6; }
  .s-forwarded     { background:#FEE2E2; color:#991B1B; }
  .s-completed     { background:#D1FAE5; color:#065F46; }
  .s-closed        { background:#F1F5F9; color:#475569; }

  /* Division pill */
  .dpill {
    display: inline-block; padding: 1px 7px;
    border-radius: 8px; font-size: 11px; font-weight: 600;
    background: var(--primary-light); color: var(--primary);
    margin: 1px 1px;
  }

  /* Division pill — print-safe (force colors) */
  .division-pill {
    display: inline-block; padding: 1px 7px;
    border-radius: 8px; font-size: 11px; font-weight: 600;
    margin: 1px;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .doc-footer {
    padding: 16px 32px;
    border-top: 2px solid var(--gray-200);
    display: flex; align-items: center; justify-content: space-between;
    background: var(--gray-100);
    font-size: 12px; color: var(--gray-500);
  }

  /* ── Print ── */
  @media print {
    <?php if ($orient === 'portrait'): ?>
    @page { size: A4 portrait; margin: 10mm 12mm; }
    <?php else: ?>
    @page { size: A4 landscape; margin: 12mm 14mm; }
    <?php endif; ?>
    body { background: #fff; font-size: <?= $orient === 'portrait' ? '9px' : '11px' ?>; }
    .toolbar { display: none !important; }
    .page-wrap { margin: 0; box-shadow: none; border-radius: 0; max-width: 100%; }
    .proj-table tbody tr:hover { background: inherit; }
    .doc-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .proj-table thead tr { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .sbadge, .dpill, .summary-card, .status-chip, .division-pill { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pbar-fill { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    tr { page-break-inside: avoid; }
    <?php if ($orient === 'portrait'): ?>
    /* Portrait-specific: tighter spacing */
    .doc-header { padding: 20px 24px 16px; }
    .doc-logo { width: 54px; height: 54px; }
    .doc-org-name { font-size: 15px; }
    .doc-title { font-size: 16px; }
    .doc-body { padding: 0 18px 18px; }
    .proj-table { font-size: 8.5px; }
    .proj-table thead th { padding: 7px 6px; font-size: 8px; }
    .proj-table td { padding: 6px; }
    .proj-name { font-size: 8.5px; }
    .summary-bar { grid-template-columns: repeat(4,1fr); }
    .summary-card { padding: 12px 10px; }
    .summary-value { font-size: 18px; }
    .status-row { padding: 10px 18px; }
    .doc-footer { padding: 10px 18px; font-size: 9px; }
    .pbar-wrap { min-width: 60px; }
    <?php endif; ?>
  }

  /* ── Portrait screen preview ── */
  <?php if ($orient === 'portrait'): ?>
  .page-wrap { max-width: 720px; }
  .proj-table { font-size: 12px; }
  .proj-table thead th { padding: 8px 8px; font-size: 11px; }
  .proj-table td { padding: 8px; }
  .doc-body { padding: 0 24px 24px; }
  <?php endif; ?>
</style>
</head>
<body>

<!-- Toolbar (screen only) -->
<div class="toolbar">
  <a href="javascript:history.back()" class="toolbar-btn back"><i class="bi bi-arrow-left"></i> กลับ</a>
  <span class="toolbar-title"><i class="bi bi-printer-fill"></i> รายงานโครงการ</span>
  <form method="GET" style="display:flex;gap:8px;align-items:center">
    <?php if ($filterStatus): ?><input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>"><?php endif; ?>
    <input type="hidden" name="orient" value="<?= $orient ?>">
    <select name="year" onchange="this.form.submit()" style="padding:7px 12px;border-radius:8px;background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3);font-family:Sarabun,sans-serif;font-size:13px">
      <?php foreach ($years as $y): ?>
      <option value="<?= $y ?>" <?= $y == $fiscalYear ? 'selected' : '' ?> style="background:#1565C0">ปีงบประมาณ <?= $y ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" onchange="this.form.submit()" style="padding:7px 12px;border-radius:8px;background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3);font-family:Sarabun,sans-serif;font-size:13px">
      <option value="" style="background:#1565C0">ทุกสถานะ</option>
      <?php foreach ($statusLabels as $k => $v): ?>
      <option value="<?= $k ?>" <?= $filterStatus === $k ? 'selected' : '' ?> style="background:#1565C0"><?= $v ?></option>
      <?php endforeach; ?>
    </select>
  </form>
  <!-- Orientation toggle -->
  <div style="display:flex;gap:4px;background:rgba(255,255,255,.12);border-radius:8px;padding:3px">
    <a href="?year=<?= $fiscalYear ?>&status=<?= urlencode($filterStatus) ?>&orient=landscape"
       style="display:flex;align-items:center;gap:5px;padding:5px 11px;border-radius:6px;font-size:12px;font-weight:700;text-decoration:none;
              <?= $orient==='landscape' ? 'background:#fff;color:#1565C0;' : 'color:rgba(255,255,255,.75);' ?>">
      <i class="bi bi-file-earmark-text" style="transform:rotate(90deg)"></i> แนวนอน
    </a>
    <a href="?year=<?= $fiscalYear ?>&status=<?= urlencode($filterStatus) ?>&orient=portrait"
       style="display:flex;align-items:center;gap:5px;padding:5px 11px;border-radius:6px;font-size:12px;font-weight:700;text-decoration:none;
              <?= $orient==='portrait' ? 'background:#fff;color:#1565C0;' : 'color:rgba(255,255,255,.75);' ?>">
      <i class="bi bi-file-earmark-text"></i> แนวตั้ง
    </a>
  </div>
  <button class="toolbar-btn" onclick="window.print()">
    <i class="bi bi-printer-fill"></i> พิมพ์ / บันทึก PDF
  </button>
</div>

<!-- Document -->
<div class="page-wrap">

  <!-- Header -->
  <div class="doc-header">
    <div class="doc-header-top">
      <div class="doc-logo">
        <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="<?= htmlspecialchars($orgName) ?>">
      </div>
      <div class="doc-org">
        <div class="doc-org-name"><?= htmlspecialchars($orgName) ?></div>
        <div class="doc-org-sub">Water Supply Division · Phuket City Municipality</div>
      </div>
    </div>
    <div class="doc-title-row">
      <div>
        <div class="doc-title">รายงานสรุปโครงการ</div>
        <div style="font-size:13px;opacity:.8;margin-top:4px">
          <?= $filterStatus ? 'สถานะ: ' . ($statusLabels[$filterStatus] ?? $filterStatus) : 'ทุกสถานะ' ?>
          &nbsp;·&nbsp; พิมพ์โดย <?= htmlspecialchars($printedBy) ?>
          &nbsp;·&nbsp; <?= $printedAt ?>
        </div>
      </div>
      <div class="doc-year-badge">ปีงบประมาณ <?= $fiscalYear ?></div>
    </div>
  </div>

  <!-- Summary Cards -->
  <div class="summary-bar">
    <div class="summary-card">
      <div class="summary-value"><?= count($projects) ?></div>
      <div class="summary-label">โครงการทั้งหมด</div>
    </div>
    <div class="summary-card">
      <div class="summary-value" style="color:var(--success)"><?= $countByStatus['completed'] ?? 0 ?></div>
      <div class="summary-label">ดำเนินการแล้วเสร็จ</div>
    </div>
    <div class="summary-card">
      <div class="summary-value" style="font-size:20px"><?= number_format($totalBudget) ?></div>
      <div class="summary-label">งบประมาณรวม (บาท)</div>
    </div>
    <div class="summary-card">
      <div class="summary-value" style="font-size:20px;color:var(--warning)"><?= number_format($totalUsed) ?></div>
      <div class="summary-label">งบประมาณที่ใช้แล้ว (บาท)</div>
    </div>
  </div>

  <!-- Status Summary -->
  <div class="status-row">
    <?php
    $chipStyles = [
      'pending'       => 'background:#FEF3C7;color:#92400E;border-color:#FDE68A',
      'in_progress'   => 'background:#DBEAFE;color:#1E40AF;border-color:#BFDBFE',
      'division_done' => 'background:#EDE9FE;color:#5B21B6;border-color:#DDD6FE',
      'forwarded'     => 'background:#FEE2E2;color:#991B1B;border-color:#FECACA',
      'completed'     => 'background:#D1FAE5;color:#065F46;border-color:#A7F3D0',
      'closed'        => 'background:#F1F5F9;color:#475569;border-color:#CBD5E1',
    ];
    foreach ($statusLabels as $k => $v):
      $cnt = $countByStatus[$k] ?? 0;
      if (!$cnt) continue;
    ?>
    <span class="status-chip" style="<?= $chipStyles[$k] ?? '' ?>">
      <?= $v ?> <strong><?= $cnt ?></strong>
    </span>
    <?php endforeach; ?>
  </div>

  <!-- Table -->
  <div class="doc-body">
    <div class="section-title">
      <i class="bi bi-table"></i> รายละเอียดโครงการทั้งหมด
    </div>

    <?php if (empty($projects)): ?>
    <div style="text-align:center;padding:60px;color:var(--gray-500)">
      <i class="bi bi-folder2-open" style="font-size:48px;opacity:.3"></i>
      <p style="margin-top:12px">ไม่พบโครงการในปีงบประมาณนี้</p>
    </div>
    <?php else: ?>
    <table class="proj-table">
      <thead>
        <tr>
          <th style="width:36px">#</th>
          <th>ชื่อโครงการ</th>
          <th style="width:140px">หน่วยงาน</th>
          <th style="width:100px;text-align:right">งบประมาณ</th>
          <th style="width:100px;text-align:right">ใช้แล้ว</th>
          <th style="width:110px">ความคืบหน้า</th>
          <th style="width:90px">กำหนดสิ้นสุด</th>
          <th style="width:110px">สถานะ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($projects as $i => $p):
          $pct = (int)$p['progress_percent'];
          $barColor = $pct >= 80 ? '#16A34A' : ($pct >= 40 ? '#2563EB' : '#D97706');
          $dr = $p['end_date'] ? daysRemaining($p['end_date']) : null;
          $overdue = $dr && $dr['overdue'] && !in_array($p['status'], ['completed','closed']);
        ?>
        <tr>
          <td style="color:var(--gray-500);font-size:12px;text-align:center"><?= $i + 1 ?></td>
          <td>
            <div class="proj-name"><?= htmlspecialchars($p['name']) ?></div>
            <?php if ($p['creator_name']): ?>
            <div class="proj-creator"><i class="bi bi-person"></i> <?= htmlspecialchars($p['creator_name']) ?></div>
            <?php endif; ?>
            <?php if ($p['description']): ?>
            <div style="font-size:11px;color:var(--gray-500);margin-top:2px;line-height:1.4">
              <?= htmlspecialchars(mb_substr($p['description'], 0, 80)) ?><?= mb_strlen($p['description']) > 80 ? '...' : '' ?>
            </div>
            <?php endif; ?>
          </td>
          <td>
            <?php
              $divNames = explode(', ', $p['divisions'] ?? '');
              $divIds   = explode(', ', $p['division_ids'] ?? '');
              foreach ($divNames as $idx => $dn):
                $did = $divIds[$idx] ?? null;
                if (trim($dn)): ?>
            <?= divBadgeHtml($did, trim($dn)) ?>
            <?php   endif;
              endforeach; ?>
          </td>
          <td style="text-align:right;font-weight:700;color:var(--primary)">
            <?= number_format($p['budget']) ?>
          </td>
          <td style="text-align:right;font-weight:600;color:var(--warning)">
            <?= $p['budget_used'] > 0 ? number_format($p['budget_used']) : '-' ?>
          </td>
          <td>
            <div class="pbar-wrap">
              <div class="pbar-bg">
                <div class="pbar-fill" style="width:<?= $pct ?>%;background:<?= $barColor ?>"></div>
              </div>
              <span class="pbar-pct" style="color:<?= $barColor ?>"><?= $pct ?>%</span>
            </div>
          </td>
          <td style="font-size:12px;<?= $overdue ? 'color:var(--danger);font-weight:700' : 'color:var(--gray-500)' ?>">
            <?= $p['end_date'] ? thaiDate($p['end_date']) : '-' ?>
            <?php if ($overdue): ?><br><small>(เกิน <?= abs($dr['days']) ?> วัน)</small><?php endif; ?>
          </td>
          <td>
            <span class="sbadge s-<?= $p['status'] ?>"><?= $statusLabels[$p['status']] ?? $p['status'] ?></span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr style="background:var(--primary-light);font-weight:700">
          <td colspan="4" style="padding:10px 12px;color:var(--primary)">รวมทั้งหมด <?= count($projects) ?> โครงการ</td>
          <td style="text-align:right;padding:10px 12px;color:var(--primary)"><?= number_format($totalBudget) ?></td>
          <td style="text-align:right;padding:10px 12px;color:var(--warning)"><?= number_format($totalUsed) ?></td>
          <td colspan="3"></td>
        </tr>
      </tfoot>
    </table>
    <?php endif; ?>
  </div>

  <!-- Footer -->
  <div class="doc-footer">
    <span><i class="bi bi-shield-check"></i> เอกสารนี้ออกโดยระบบติดตามงาน <?= htmlspecialchars($orgName) ?></span>
    <span>พิมพ์เมื่อ <?= $printedAt ?></span>
  </div>

</div>
</body>
</html>
