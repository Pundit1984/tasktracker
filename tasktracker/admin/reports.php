<?php
// admin/reports.php - Reports & Export
$pageTitle  = 'รายงาน';
$activeMenu = 'reports';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
$pdo = getDB();

$fiscalYear = $_GET['year'] ?? getSetting('current_fiscal_year', currentFiscalYear());
$format     = $_GET['format'] ?? '';

// Data
$statusCount = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM projects WHERE is_deleted=0 AND fiscal_year=? GROUP BY status");
$statusCount->execute([$fiscalYear]); $statusCounts = [];
while($r = $statusCount->fetch()) $statusCounts[$r['status']] = $r['cnt'];

$budgetSum = $pdo->prepare("SELECT COALESCE(SUM(budget),0) as total, COALESCE(SUM(budget_used),0) as used FROM projects WHERE is_deleted=0 AND fiscal_year=?");
$budgetSum->execute([$fiscalYear]); $bSum = $budgetSum->fetch();

$allProjects = $pdo->prepare("
    SELECT p.*, GROUP_CONCAT(DISTINCT dv.name SEPARATOR ', ') as divisions, u.full_name as creator
    FROM projects p
    LEFT JOIN project_divisions pd ON p.id=pd.project_id
    LEFT JOIN divisions dv ON pd.division_id=dv.id
    LEFT JOIN users u ON p.created_by=u.id
    WHERE p.is_deleted=0 AND p.fiscal_year=?
    GROUP BY p.id ORDER BY p.status, p.name
");
$allProjects->execute([$fiscalYear]); $projects = $allProjects->fetchAll();

$statusLabels = ['pending'=>'ยังไม่ดำเนินการ','in_progress'=>'กำลังดำเนินการ','completed'=>'ดำเนินการแล้วเสร็จ','closed'=>'ปิดเรื่อง'];
$years = range((int)$fiscalYear + 1, (int)$fiscalYear - 3);
?>

<!-- Filter Row -->
<div class="d-flex align-center gap-10 mb-20 flex-wrap fade-in-up">
  <form method="GET" class="d-flex gap-10 align-center flex-wrap" style="flex:1">
    <select name="year" class="form-control" style="width:auto">
      <?php foreach(array_filter($years) as $y): ?><option value="<?=$y?>" <?=$fiscalYear==$y?'selected':''?>><?=$y?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-primary"><i class="bi bi-search"></i> ดูรายงาน</button>
    <a href="?year=<?=$fiscalYear?>&format=print" target="_blank" class="btn btn-secondary"><i class="bi bi-printer-fill"></i> พิมพ์</a>
    <a href="?year=<?=$fiscalYear?>&format=csv" class="btn btn-success"><i class="bi bi-download"></i> ดาวน์โหลด CSV</a>
  </form>
</div>

<?php if ($format === 'csv'):
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="projects_' . $fiscalYear . '.csv"');
    echo "\xEF\xBB\xBF"; // BOM for Thai UTF-8
    echo "รหัส,ชื่อโครงการ,ปีงบประมาณ,งบประมาณ,ใช้แล้ว,วันเริ่ม,วันสิ้นสุด,สถานะ,ความคืบหน้า%,หน่วยงาน,ผู้บันทึก\n";
    foreach ($projects as $p) {
        echo implode(',', [
            '"'.$p['project_code'].'"', '"'.$p['name'].'"', $p['fiscal_year'],
            $p['budget'], $p['budget_used'],
            $p['start_date']??'', $p['end_date']??'',
            '"'.($statusLabels[$p['status']]??$p['status']).'"',
            $p['progress_percent'], '"'.($p['divisions']??'').'"', '"'.($p['creator']??'').'"'
        ]) . "\n";
    }
    exit;
endif; ?>

<!-- Summary -->
<div class="stats-grid fade-in-up" style="margin-bottom:24px">
  <?php $total = array_sum($statusCounts); ?>
  <div class="stat-card stat-total"><div class="stat-icon"><i class="bi bi-folder2-open"></i></div><div class="stat-info"><div class="stat-value"><?=$total?></div><div class="stat-label">โครงการทั้งหมด</div></div></div>
  <div class="stat-card stat-completed"><div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div><div class="stat-info"><div class="stat-value"><?=$statusCounts['completed']??0?></div><div class="stat-label">แล้วเสร็จ</div><div class="stat-sub"><?= $total>0?round(($statusCounts['completed']??0)/$total*100):0 ?>%</div></div></div>
  <div class="stat-card stat-budget"><div class="stat-icon"><i class="bi bi-cash-coin"></i></div><div class="stat-info"><div class="stat-value" style="font-size:18px"><?= number_format($bSum['total']) ?></div><div class="stat-label">งบรวม (บาท)</div></div></div>
  <div class="stat-card stat-progress"><div class="stat-icon"><i class="bi bi-arrow-up-circle-fill"></i></div><div class="stat-info"><div class="stat-value" style="font-size:18px"><?= number_format($bSum['used']) ?></div><div class="stat-label">ใช้แล้ว (บาท)</div></div></div>
</div>

<!-- Project Table -->
<div class="card fade-in-up">
  <div class="card-header"><span class="card-title"><i class="bi bi-table"></i> รายงานโครงการ ปีงบประมาณ <?= $fiscalYear ?></span><span class="badge badge-pending"><?= count($projects) ?> รายการ</span></div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>#</th><th>รหัส</th><th style="width:25%">ชื่อโครงการ</th><th style="width:15%">หน่วยงาน</th><th>งบประมาณ</th><th>ใช้แล้ว</th><th>ความคืบหน้า</th><th style="width:1%;white-space:nowrap">สถานะ</th><th style="white-space:nowrap">กำหนดส่ง</th></tr></thead>
      <tbody>
        <?php foreach($projects as $i=>$p):
          $statusClass = ['pending'=>'badge-pending','in_progress'=>'badge-in_progress','completed'=>'badge-completed','closed'=>'badge-closed']; ?>
        <tr>
          <td><?=$i+1?></td>
          <td><code style="font-size:11px"><?= htmlspecialchars($p['project_code']??'-') ?></code></td>
          <td style="max-width:220px"><strong style="font-size:12px"><?= htmlspecialchars(mb_substr($p['name'],0,60)) ?></strong></td>
          <td><small class="text-muted"><?= htmlspecialchars(mb_substr($p['divisions']??'-',0,40)) ?></small></td>
          <td style="text-align:right"><strong><?= number_format($p['budget']) ?></strong></td>
          <td style="text-align:right"><?= number_format($p['budget_used']) ?></td>
          <td>
            <div class="progress-bar-bg"><div class="progress-bar-fill" style="width:<?=$p['progress_percent']?>%"></div></div>
            <small><?=$p['progress_percent']?>%</small>
          </td>
          <td class="text-nowrap"><span class="badge <?= $statusClass[$p['status']]??'badge-pending' ?>"><?= $statusLabels[$p['status']]??$p['status'] ?></span></td>
          <td><small class="text-muted"><?= $p['end_date'] ? thaiDate($p['end_date']) : '-' ?></small></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr style="background:var(--gray-50);font-weight:700">
          <td colspan="4" style="padding:12px 16px;text-align:right">รวม</td>
          <td style="padding:12px 16px;text-align:right"><?= number_format($bSum['total']) ?></td>
          <td style="padding:12px 16px;text-align:right"><?= number_format($bSum['used']) ?></td>
          <td colspan="3"></td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
