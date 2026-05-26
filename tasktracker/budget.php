<?php
// budget.php - Budget Management
$pageTitle  = 'จัดการงบประมาณ';
$activeMenu = 'budget';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();
$fiscalYear = $_GET['year'] ?? getSetting('current_fiscal_year', currentFiscalYear());

// Overall budget summary from projects
$summary = $pdo->prepare("SELECT COALESCE(SUM(budget),0) as total, COALESCE(SUM(budget_used),0) as used, COUNT(*) as cnt FROM projects WHERE is_deleted=0 AND fiscal_year=?");
$summary->execute([$fiscalYear]); $sumRow = $summary->fetch();
$totalBudget = $sumRow['total']; $usedBudget = $sumRow['used'];

// Budget by department
$byDept = $pdo->prepare("
    SELECT d.name as dept_name, d.id as dept_id,
           COALESCE(SUM(p.budget),0) as total,
           COALESCE(SUM(p.budget_used),0) as used,
           COUNT(DISTINCT p.id) as cnt
    FROM departments d
    LEFT JOIN divisions dv ON dv.department_id=d.id
    LEFT JOIN project_divisions pd ON pd.division_id=dv.id
    LEFT JOIN projects p ON p.id=pd.project_id AND p.is_deleted=0 AND p.fiscal_year=?
    WHERE d.is_active=1
    GROUP BY d.id, d.name
    ORDER BY total DESC
");
$byDept->execute([$fiscalYear]); $deptBudgets = $byDept->fetchAll();

// Budget items
$items = $pdo->prepare("SELECT bi.*, d.name as dept_name, dv.name as div_name FROM budget_items bi LEFT JOIN departments d ON bi.department_id=d.id LEFT JOIN divisions dv ON bi.division_id=dv.id WHERE bi.fiscal_year=? ORDER BY bi.created_at DESC");
$items->execute([$fiscalYear]); $budgetItems = $items->fetchAll();

// Handle add budget item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin()) {
    $action = $_POST['action'] ?? 'add';

    if ($action === 'delete_item') {
        $biId = (int)($_POST['bi_id'] ?? 0);
        if ($biId) {
            $pdo->prepare("DELETE FROM budget_items WHERE id=?")->execute([$biId]);
            $_SESSION['flash_msg'] = 'ลบรายการงบประมาณเรียบร้อยแล้ว'; $_SESSION['flash_type'] = 'success';
        }
        header('Location: budget.php?year=' . $fiscalYear); exit;
    }

    $biName   = trim($_POST['bi_name'] ?? '');
    $biAmount = (float)str_replace(',','', $_POST['bi_amount'] ?? '0');
    $biDept   = (int)($_POST['bi_dept'] ?? 0);
    $biYear   = (int)($_POST['bi_year'] ?? $fiscalYear);
    $biDesc   = trim($_POST['bi_desc'] ?? '');
    if ($biName && $biAmount > 0) {
        $pdo->prepare("INSERT INTO budget_items (fiscal_year, department_id, name, allocated_amount, description, created_by) VALUES (?,?,?,?,?,?)")
            ->execute([$biYear, $biDept?:null, $biName, $biAmount, $biDesc, $_SESSION['user_id']]);
        $_SESSION['flash_msg'] = 'เพิ่มรายการงบประมาณเรียบร้อยแล้ว'; $_SESSION['flash_type'] = 'success';
        header('Location: budget.php?year=' . $biYear); exit;
    }
}

$depts = $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$years = range((int)$fiscalYear + 1, (int)$fiscalYear - 3);
$pct   = $totalBudget > 0 ? round($usedBudget / $totalBudget * 100) : 0;

// Chart data by department
$deptNames  = array_map(fn($d) => mb_substr($d['dept_name'],0,18), $deptBudgets);
$deptTotals = array_map(fn($d) => $d['total'], $deptBudgets);
$deptUsed   = array_map(fn($d) => $d['used'], $deptBudgets);
?>

<!-- Year Filter -->
<div class="d-flex align-center justify-between mb-20 fade-in-up" style="flex-wrap:wrap;gap:12px">
  <div><span class="text-muted">ปีงบประมาณ:</span>
    <div class="d-flex gap-10" style="display:inline-flex;margin-left:10px">
      <?php foreach(array_filter($years) as $y): ?>
      <a href="?year=<?=$y?>" class="btn <?=$fiscalYear==$y?'btn-primary':'btn-secondary'?> btn-sm"><?=$y?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php if(isAdmin()): ?>
  <button class="btn btn-primary" data-modal-open="addBudgetModal"><i class="bi bi-plus-circle-fill"></i> เพิ่มรายการงบ</button>
  <?php endif; ?>
</div>

<!-- Summary Cards -->
<div class="stats-grid fade-in-up" style="margin-bottom:24px">
  <div class="stat-card stat-budget">
    <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
    <div class="stat-info">
      <div class="stat-value" style="font-size:20px"><?= number_format($totalBudget) ?></div>
      <div class="stat-label">งบประมาณรวม (บาท)</div>
    </div>
  </div>
  <div class="stat-card stat-progress">
    <div class="stat-icon"><i class="bi bi-arrow-up-circle-fill"></i></div>
    <div class="stat-info">
      <div class="stat-value" style="font-size:20px"><?= number_format($usedBudget) ?></div>
      <div class="stat-label">งบที่ใช้แล้ว (บาท)</div>
      <div class="stat-sub"><?= $pct ?>% ของงบทั้งหมด</div>
    </div>
  </div>
  <div class="stat-card stat-completed">
    <div class="stat-icon"><i class="bi bi-piggy-bank-fill"></i></div>
    <div class="stat-info">
      <div class="stat-value" style="font-size:20px"><?= number_format($totalBudget - $usedBudget) ?></div>
      <div class="stat-label">คงเหลือ (บาท)</div>
    </div>
  </div>
  <div class="stat-card stat-total">
    <div class="stat-icon"><i class="bi bi-folder2-open"></i></div>
    <div class="stat-info">
      <div class="stat-value"><?= $sumRow['cnt'] ?></div>
      <div class="stat-label">จำนวนโครงการ</div>
    </div>
  </div>
</div>

<!-- Big Budget Bar -->
<div class="card mb-24 fade-in-up" style="border:none;overflow:visible">
  <div class="card-body" style="background:linear-gradient(135deg,var(--primary-800),var(--primary-600));border-radius:var(--radius-lg);color:#fff;padding:28px">
    <div class="d-flex justify-between" style="flex-wrap:wrap;gap:10px;margin-bottom:16px">
      <div><div style="opacity:.75;font-size:14px;margin-bottom:4px"><i class="bi bi-wallet2"></i> อัตราการใช้งบประมาณ ปี <?= $fiscalYear ?></div>
        <div style="font-size:13px;opacity:.65">ใช้แล้ว <?= number_format($usedBudget) ?> จาก <?= number_format($totalBudget) ?> บาท</div></div>
      <div style="font-size:40px;font-weight:900"><?= $pct ?>%</div>
    </div>
    <div style="background:rgba(255,255,255,.2);border-radius:20px;height:14px;overflow:hidden">
      <div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(90deg,rgba(255,255,255,.6),#fff);border-radius:20px;transition:width .8s"></div>
    </div>
  </div>
</div>

<!-- Dept Budget Chart + Table -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px" class="fade-in-up">
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="bi bi-bar-chart-fill"></i> งบประมาณตามฝ่าย</span></div>
    <div class="card-body"><canvas id="deptChart" height="280"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="bi bi-table"></i> สรุปงบประมาณตามฝ่าย</span></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>ฝ่าย</th><th>โครงการ</th><th>งบ (บาท)</th><th>ใช้แล้ว</th><th>%</th></tr></thead>
        <tbody>
          <?php foreach($deptBudgets as $dr): $dp = $dr['total']>0?round($dr['used']/$dr['total']*100):0; ?>
          <tr>
            <td><?= htmlspecialchars(mb_substr($dr['dept_name'],0,25)) ?></td>
            <td class="text-center"><?= $dr['cnt'] ?></td>
            <td style="text-align:right"><?= number_format($dr['total']) ?></td>
            <td style="text-align:right"><?= number_format($dr['used']) ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:6px">
                <div style="flex:1;background:var(--gray-100);height:6px;border-radius:6px">
                  <div style="width:<?=$dp?>%;height:100%;background:var(--primary-500);border-radius:6px"></div>
                </div>
                <small><?=$dp?>%</small>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Budget Items -->
<div class="card fade-in-up">
  <div class="card-header"><span class="card-title"><i class="bi bi-list-check"></i> รายการงบประมาณที่จัดสรร</span></div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>#</th><th>รายการ</th><th>ฝ่าย</th><th>จัดสรร (บาท)</th><th>หมายเหตุ</th><?php if(isAdmin()): ?><th class="col-actions">จัดการ</th><?php endif; ?></tr></thead>
      <tbody>
        <?php if(empty($budgetItems)): ?>
        <tr><td colspan="<?= isAdmin()?6:5 ?>" class="text-center text-muted" style="padding:40px">ยังไม่มีรายการงบประมาณ</td></tr>
        <?php else: foreach($budgetItems as $i=>$bi): ?>
        <tr>
          <td><?=$i+1?></td>
          <td><strong><?= htmlspecialchars($bi['name']) ?></strong></td>
          <td><small class="text-muted"><?= htmlspecialchars($bi['dept_name']??'-') ?></small></td>
          <td style="text-align:right;font-weight:700;color:var(--primary-700)"><?= number_format($bi['allocated_amount']) ?></td>
          <td><small class="text-muted"><?= htmlspecialchars(mb_substr($bi['description']??'',0,60)) ?></small></td>
          <?php if(isAdmin()): ?>
          <td class="col-actions">
            <form method="POST" style="display:inline" onsubmit="return confirm('ลบรายการ: <?= addslashes(htmlspecialchars($bi['name'])) ?>?')">
              <input type="hidden" name="action" value="delete_item">
              <input type="hidden" name="bi_id" value="<?= $bi['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm btn-icon" title="ลบ"><i class="bi bi-trash3"></i></button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Budget Modal -->
<?php if(isAdmin()): ?>
<div class="modal-overlay" id="addBudgetModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title"><i class="bi bi-plus-circle-fill" style="color:var(--primary-500)"></i> เพิ่มรายการงบประมาณ</span>
      <button class="modal-close" data-modal-close="addBudgetModal"><i class="bi bi-x"></i></button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">รายการงบประมาณ <span class="required">*</span></label>
          <input type="text" name="bi_name" class="form-control" placeholder="ชื่อรายการ" required></div>
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">ปีงบประมาณ</label>
            <select name="bi_year" class="form-control"><?php foreach(array_filter($years) as $y): ?><option value="<?=$y?>" <?=$fiscalYear==$y?'selected':''?>><?=$y?></option><?php endforeach; ?></select></div>
          <div class="form-group"><label class="form-label">จำนวนเงิน (บาท) <span class="required">*</span></label>
            <input type="number" name="bi_amount" class="form-control" placeholder="0.00" step="0.01" min="0" required></div>
        </div>
        <div class="form-group"><label class="form-label">ฝ่าย</label>
          <select name="bi_dept" class="form-control"><option value="">ทั้งองค์กร</option><?php foreach($depts as $d): ?><option value="<?=$d['id']?>"><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label class="form-label">หมายเหตุ</label><textarea name="bi_desc" class="form-control" rows="2"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-modal-close="addBudgetModal">ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save-fill"></i> บันทึก</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
new Chart(document.getElementById('deptChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($deptNames, JSON_UNESCAPED_UNICODE) ?>,
    datasets: [
      { label: 'งบที่ได้รับ', data: <?= json_encode($deptTotals) ?>, backgroundColor: 'rgba(33,150,243,0.3)', borderColor: 'rgba(21,101,192,0.8)', borderWidth: 2, borderRadius: 6 },
      { label: 'ใช้แล้ว', data: <?= json_encode($deptUsed) ?>, backgroundColor: 'rgba(16,185,129,0.4)', borderColor: 'rgba(5,150,105,0.8)', borderWidth: 2, borderRadius: 6 }
    ]
  },
  options: { responsive: true, scales: { y: { beginAtZero: true, ticks:{callback:v=>new Intl.NumberFormat('th').format(v)} }, x: { ticks:{font:{family:'Sarabun',size:11}} } }, plugins: { legend:{labels:{font:{family:'Sarabun'}}}} }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
