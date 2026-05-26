<?php
// projects/list.php - Project List with Filters
$publicPage = true;
$pageTitle  = 'รายการโครงการ';
$activeMenu = 'projects';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();
$fiscalYear = getSetting('current_fiscal_year', currentFiscalYear());

// Load divisions for modal form
$modalDepts = $pdo->query("
    SELECT d.id as dept_id, d.name as dept_name, dv.id as div_id, dv.name as div_name
    FROM departments d JOIN divisions dv ON dv.department_id=d.id AND dv.is_active=1
    WHERE d.is_active=1 ORDER BY d.name, dv.name
")->fetchAll();
$modalGrouped = [];
foreach ($modalDepts as $row) {
    $modalGrouped[$row['dept_id']]['name'] = $row['dept_name'];
    $modalGrouped[$row['dept_id']]['divisions'][] = ['id'=>$row['div_id'],'name'=>$row['div_name']];
}
$modalStatusOptions = ['pending'=>'ยังไม่ดำเนินการ','in_progress'=>'กำลังดำเนินการ','completed'=>'ดำเนินการแล้วเสร็จ','closed'=>'ปิดเรื่อง (ไม่สามารถดำเนินการได้)'];

// Filters
$search       = trim($_GET['search'] ?? '');
$filterStatus = $_GET['status'] ?? '';
$filterYear   = $_GET['year'] ?? $fiscalYear;
$filterDept   = $_GET['dept'] ?? '';
$filterDiv    = (int)($_GET['div'] ?? 0);
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 15;

$myDivisionId   = getUserDivisionId();   // null for admin/director/head
$myDepartmentId = getUserDepartmentId(); // null for admin/director; dept_id for head/user

// Build query
$where  = ['p.is_deleted = 0'];
$params = [];

if ($search) {
    $where[]  = '(p.name LIKE ? OR p.project_code LIKE ? OR p.description LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($filterStatus) { $where[] = 'p.status = ?'; $params[] = $filterStatus; }
if ($filterYear)   { $where[] = 'p.fiscal_year = ?'; $params[] = $filterYear; }

if ($myDivisionId) {
    // user: locked to own division
    $where[]  = 'pd.division_id = ?';
    $params[] = $myDivisionId;
} elseif ($myDepartmentId) {
    // head: locked to own department, but can sub-filter by division within it
    if ($filterDiv) {
        $where[]  = 'pd.division_id = ?';
        $params[] = $filterDiv;
    } else {
        $where[]  = 'pd.division_id IN (SELECT id FROM divisions WHERE department_id = ?)';
        $params[] = $myDepartmentId;
    }
} else {
    // admin / director: full access, allow URL filters
    if ($filterDiv) {
        $where[]  = 'pd.division_id = ?';
        $params[] = $filterDiv;
    } elseif ($filterDept) {
        $where[]  = 'pd.division_id IN (SELECT id FROM divisions WHERE department_id = ?)';
        $params[] = $filterDept;
    }
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

// Total count
$countStmt = $pdo->prepare("SELECT COUNT(DISTINCT p.id) FROM projects p LEFT JOIN project_divisions pd ON p.id=pd.project_id $whereSQL");
$countStmt->execute($params);
$totalItems = $countStmt->fetchColumn();
$totalPages = max(1, ceil($totalItems / $perPage));
$offset     = ($page - 1) * $perPage;

// Fetch projects
$stmt = $pdo->prepare("
    SELECT p.*, GROUP_CONCAT(DISTINCT dv.name ORDER BY dv.name SEPARATOR ', ') as divisions,
           GROUP_CONCAT(DISTINCT dv.id ORDER BY dv.name SEPARATOR ', ') as division_ids,
           u.full_name as creator_name
    FROM projects p
    LEFT JOIN project_divisions pd ON p.id=pd.project_id
    LEFT JOIN divisions dv ON pd.division_id=dv.id
    LEFT JOIN departments d ON dv.department_id=d.id
    LEFT JOIN users u ON p.created_by=u.id
    $whereSQL
    GROUP BY p.id
    ORDER BY p.updated_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$projects = $stmt->fetchAll();

// For filter dropdowns
$years = $pdo->query("SELECT DISTINCT fiscal_year FROM projects WHERE is_deleted=0 ORDER BY fiscal_year DESC")->fetchAll(PDO::FETCH_COLUMN);
$depts = $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$allDivsForFilter = $pdo->query("SELECT dv.id, dv.name, d.id as dept_id, d.name as dept_name FROM divisions dv JOIN departments d ON dv.department_id=d.id WHERE dv.is_active=1 AND d.is_active=1 ORDER BY d.name, dv.name")->fetchAll();

$statusLabels = ['pending'=>'ยังไม่ดำเนินการ','in_progress'=>'กำลังดำเนินการ','completed'=>'ดำเนินการแล้วเสร็จ','closed'=>'ปิดเรื่อง'];
function statusBadge($s) {
    $map = ['pending'=>'badge-pending','in_progress'=>'badge-in_progress','completed'=>'badge-completed','closed'=>'badge-closed'];
    global $statusLabels;
    return '<span class="badge '.($map[$s]??'badge-pending').'">'.($statusLabels[$s]??$s).'</span>';
}
function progressColor($p) { return $p>=80?'success':($p>=40?'':'warning'); }
?>

<!-- Filter Bar -->
<div class="card mb-20 fade-in-up">
  <div class="card-body" style="padding:16px">
    <?php if ($myDivisionId): ?>
    <?php $myUser = getCurrentUser(); ?>
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;padding:8px 12px;background:var(--primary-50);border-radius:var(--radius-md);border-left:3px solid var(--primary-500)">
      <i class="bi bi-building-fill" style="color:var(--primary-600)"></i>
      <span style="font-size:13px;color:var(--primary-700)">แสดงเฉพาะโครงการของ <strong><?= htmlspecialchars($myUser['division_name'] ?? '') ?></strong></span>
    </div>
    <?php endif; ?>
    <form method="GET" class="filter-bar" style="gap:10px;flex-wrap:wrap">
      <div class="search-box" style="flex:1;min-width:220px">
        <i class="bi bi-search"></i>
        <input type="text" name="search" class="form-control" placeholder="ค้นหาชื่อโครงการ, รหัส..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <select name="status" class="form-control filter-select" style="width:auto">
        <option value="">ทุกสถานะ</option>
        <?php foreach ($statusLabels as $k=>$v): ?>
        <option value="<?= $k ?>" <?= $filterStatus===$k?'selected':'' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
      <select name="year" class="form-control filter-select" style="width:auto">
        <?php foreach ($years as $y): ?>
        <option value="<?= $y ?>" <?= $filterYear==$y?'selected':'' ?>>ปี <?= $y ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!$myDivisionId): // Admin only: show dept/div filters ?>
      <select name="dept" id="filter_dept" class="form-control filter-select" style="width:auto">
        <option value="">ทุกฝ่าย</option>
        <?php foreach ($depts as $d): ?>
        <option value="<?= $d['id'] ?>" <?= $filterDept==$d['id']?'selected':'' ?>><?= htmlspecialchars($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="div" id="filter_div" class="form-control filter-select" style="width:auto">
        <option value="">ทุกงาน</option>
        <?php foreach ($allDivsForFilter as $dv): ?>
        <option value="<?= $dv['id'] ?>" data-dept="<?= $dv['dept_id'] ?>"
          <?= $filterDiv==$dv['id']?'selected':'' ?>
          <?= ($filterDept && $filterDept!=$dv['dept_id']) ? 'style="display:none"' : '' ?>>
          <?= htmlspecialchars($dv['name']) ?>
        </option>
        <?php endforeach; ?>
      </select>
      <?php endif; ?>
      <button type="submit" class="btn btn-primary"><i class="bi bi-funnel-fill"></i> กรอง</button>
      <a href="projects/list.php" class="btn btn-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
    </form>
  </div>
</div>

<script>
(function(){
  var deptSel = document.getElementById('filter_dept');
  var divSel  = document.getElementById('filter_div');
  if (!deptSel || !divSel) return;
  deptSel.addEventListener('change', function() {
    var deptId = this.value;
    var opts = divSel.querySelectorAll('option[data-dept]');
    opts.forEach(function(o) {
      o.style.display = (!deptId || o.dataset.dept === deptId) ? '' : 'none';
    });
    // reset div if current selection doesn't match
    if (divSel.value && divSel.options[divSel.selectedIndex].style.display === 'none') {
      divSel.value = '';
    }
  });
})();
</script>

<!-- Header Actions -->
<div class="d-flex align-center justify-between mb-20 fade-in-up" style="flex-wrap:wrap;gap:12px">
  <div>
    <span class="text-muted">พบทั้งหมด <strong><?= number_format($totalItems) ?></strong> โครงการ</span>
  </div>
  <div class="d-flex gap-10">
    <?php if (isLoggedIn()): ?>
    <button id="openAddModalBtn" class="btn btn-primary proj-add-desktop-btn">
      <i class="bi bi-plus-circle-fill"></i> เพิ่มโครงการ
    </button>
    <?php endif; ?>
  </div>
</div>

<!-- Project Table -->
<div class="card fade-in-up" id="desktop-proj-table">
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>#</th>
          <th style="width:30%">ชื่อโครงการ</th>
          <th style="width:15%">หน่วยงาน</th>
          <th>งบประมาณ</th>
          <th>ความคืบหน้า</th>
          <th style="white-space:nowrap">กำหนดสิ้นสุด</th>
          <th style="width:1%;white-space:nowrap">สถานะ</th>
          <th class="col-actions">จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($projects)): ?>
        <tr>
          <td colspan="8" class="text-center" style="padding:60px">
            <div style="font-size:48px;opacity:.2"><i class="bi bi-folder2-open"></i></div>
            <div class="text-muted mt-10">ไม่พบโครงการที่ค้นหา</div>
          </td>
        </tr>
        <?php else: foreach ($projects as $i => $p): ?>
        <tr>
          <td data-label="#"><?= $offset + $i + 1 ?></td>
          <td data-label="ชื่อโครงการ" style="max-width:320px">
            <a href="<?= BASE_URL ?>/projects/view.php?id=<?= $p['id'] ?>" style="font-weight:600;color:var(--primary-700);display:block;line-height:1.35">
              <?= htmlspecialchars(mb_substr($p['name'],0,70).(mb_strlen($p['name'])>70?'...':'')) ?>
              <?php if (!empty($p['created_at']) && strtotime($p['created_at']) >= strtotime('-7 days')): ?>
              <span class="badge badge-new">NEW</span>
              <?php endif; ?>
            </a>
            <small class="text-muted">ผู้บันทึก: <?= htmlspecialchars($p['creator_name'] ?? '-') ?></small>
          </td>
          <td data-label="หน่วยงาน" style="max-width:220px">
            <?php
              $ids   = explode(', ', $p['division_ids'] ?? '');
              $names = explode(', ', $p['divisions'] ?? '');
              foreach($names as $idx => $n):
                $cid = $ids[$idx] ?? null;
            ?>
              <?= divBadgeHtml($cid, $n) ?>
            <?php endforeach; ?>
          </td>
          <td data-label="งบประมาณ" style="text-align:right">
            <span class="fw-600" style="color:var(--primary-700)"><?= number_format($p['budget']) ?></span>
          </td>
          <td data-label="ความคืบหน้า" style="min-width:150px">
            <?php
              $pct = (int)$p['progress_percent'];
              $barClass  = $pct >= 80 ? 'success'   : ($pct >= 40 ? '' : 'warning');
              $pillClass = $pct >= 80 ? 'pct-success': ($pct >= 40 ? 'pct-primary' : ($pct > 0 ? 'pct-warning' : 'pct-danger'));
            ?>
            <div class="progress-badge-wrap">
              <div class="progress-bar-bg">
                <div class="progress-bar-fill <?= $barClass ?>" style="width:<?= $pct ?>%"></div>
              </div>
              <span class="progress-pct-pill <?= $pillClass ?>"><?= $pct ?>%</span>
            </div>
          </td>
          <td data-label="กำหนดสิ้นสุด">
            <?php if ($p['end_date']):
              $dr = daysRemaining($p['end_date']);
              $overdue = $dr && $dr['overdue'] && !in_array($p['status'],['completed','closed']);
            ?>
            <span <?= $overdue?'style="color:var(--danger);font-weight:600"':'class="text-muted"'?> style="font-size:12px;white-space:nowrap">
              <?= thaiDate($p['end_date']) ?>
              <?php if ($overdue): ?> <small style="color:var(--danger)">(เกิน <?= abs($dr['days']) ?>ว.)</small>
              <?php elseif ($dr && $dr['days']<=30 && $p['status']==='in_progress'): ?> <small style="color:var(--warning)">(คัด <?= $dr['days'] ?>ว.)</small>
              <?php endif; ?>
            </span>
            <?php else: ?><span class="text-muted">-</span><?php endif; ?>
          </td>
          <td data-label="สถานะ" class="text-nowrap"><?= statusBadgeHtml($p['status']) ?></td>
          <td class="col-actions">
            <a href="<?= BASE_URL ?>/projects/view.php?id=<?= $p['id'] ?>"  class="btn btn-primary btn-sm btn-icon" title="ดูรายละเอียด"><i class="bi bi-eye"></i></a>
            <?php if (canEditProject($p['id'])): ?>
            <a href="<?= BASE_URL ?>/projects/edit.php?id=<?= $p['id'] ?>"  class="btn btn-secondary btn-sm btn-icon" title="แก้ไข"><i class="bi bi-pencil"></i></a>
            <?php if (canDeleteProject()): ?>
            <button onclick="confirmDelete('<?= BASE_URL ?>/projects/delete.php?id=<?= $p['id'] ?>&csrf=<?= generateCSRF() ?>','ยืนยันการลบโครงการ: <?= addslashes(mb_substr($p['name'],0,30)) ?>?')" class="btn btn-danger btn-sm btn-icon" title="ลบ"><i class="bi bi-trash3"></i></button>
            <?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if (!empty($projects)): ?>
  <div class="card-footer d-flex align-center justify-between">
    <small class="text-muted">หน้า <?= $page ?> / <?= $totalPages ?></small>
    <div class="pagination">
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $page-1)])) ?>"
         class="page-link <?= $page <= 1 ? 'disabled' : '' ?>"><i class="bi bi-chevron-left"></i></a>
      <?php for ($pi = max(1, $page-2); $pi <= min($totalPages, $page+2); $pi++): ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => $pi])) ?>"
         class="page-link <?= $pi === $page ? 'active' : '' ?>"><?= $pi ?></a>
      <?php endfor; ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => min($totalPages, $page+1)])) ?>"
         class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>"><i class="bi bi-chevron-right"></i></a>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php
/* ── Mobile Project Cards ──────────────────────────── */
$statusBorderMap = [
  'pending'     => '#F5A623',
  'in_progress' => '#3182CE',
  'completed'   => '#38A169',
  'closed'      => '#E53E3E',
];
?>
<!-- Mobile Project Card List -->
<div class="mob-plist-container fade-in-up">

  <?php if (empty($projects)): ?>
  <div class="mob-plist-empty">
    <i class="bi bi-folder2-open"></i>
    <p>ไม่พบโครงการที่ค้นหา</p>
  </div>

  <?php else: foreach ($projects as $i => $p):
    $pct       = (int)$p['progress_percent'];
    $fillClass = $pct >= 80 ? 'fill-success' : ($pct >= 40 ? '' : 'fill-warning');
    $bColor    = $statusBorderMap[$p['status']] ?? '#3182CE';
    $dr2       = $p['end_date'] ? daysRemaining($p['end_date']) : null;
    $isOverdue = $dr2 && $dr2['overdue'] && !in_array($p['status'], ['completed','closed']);
    $isNearDue = !$isOverdue && $dr2 && $dr2['days'] <= 30 && $p['status'] === 'in_progress';
  ?>
  <div class="mob-pcard" style="--pcard-color:<?= $bColor ?>">

    <!-- Header: name + status -->
    <div class="mob-pcard-head">
      <div class="mob-pcard-name-wrap">
        <a href="<?= BASE_URL ?>/projects/view.php?id=<?= $p['id'] ?>" class="mob-pcard-name">
          <?= htmlspecialchars(mb_substr($p['name'], 0, 80) . (mb_strlen($p['name']) > 80 ? '...' : '')) ?>
          <?php if (!empty($p['created_at']) && strtotime($p['created_at']) >= strtotime('-7 days')): ?>
          <span class="badge badge-new" style="vertical-align:middle;font-size:9px">NEW</span>
          <?php endif; ?>
        </a>
        <?php if (!empty($p['creator_name'])): ?>
        <div class="mob-pcard-creator">
          <i class="bi bi-person-fill"></i> <?= htmlspecialchars($p['creator_name']) ?>
        </div>
        <?php endif; ?>
      </div>
      <div style="flex-shrink:0;margin-top:1px"><?= statusBadgeHtml($p['status']) ?></div>
    </div>

    <!-- Division tags -->
    <?php
      $divIds2   = explode(', ', $p['division_ids'] ?? '');
      $divNames2 = explode(', ', $p['divisions'] ?? '');
      if (!empty(trim($p['divisions'] ?? ''))): ?>
    <div class="mob-pcard-divs">
      <?php foreach ($divNames2 as $idx2 => $dn2):
        $dc2 = $divIds2[$idx2] ?? null; ?>
        <?= divBadgeHtml($dc2, $dn2) ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Progress bar -->
    <div class="mob-pcard-progress">
      <div class="mob-pcard-bar-bg">
        <div class="mob-pcard-bar-fill <?= $fillClass ?>" style="width:<?= $pct ?>%"></div>
      </div>
      <span class="mob-pcard-pct"><?= $pct ?>%</span>
    </div>

    <!-- Footer: budget / date / actions -->
    <div class="mob-pcard-footer">
      <div class="mob-pcard-meta">
        <span class="mob-pcard-budget">
          <i class="bi bi-cash-coin"></i>
          <?= number_format($p['budget']) ?> ฿
        </span>
        <?php if ($p['end_date']): ?>
        <span class="mob-pcard-date<?= $isOverdue ? ' is-overdue' : ($isNearDue ? ' near-due' : '') ?>">
          <i class="bi bi-calendar3"></i>
          <?= thaiDate($p['end_date']) ?>
          <?php if ($isOverdue): ?>
            <small>(เกิน <?= abs($dr2['days']) ?>ว.)</small>
          <?php elseif ($isNearDue): ?>
            <small>(อีก <?= $dr2['days'] ?>ว.)</small>
          <?php endif; ?>
        </span>
        <?php endif; ?>
      </div>
      <div class="mob-pcard-actions">
        <a href="<?= BASE_URL ?>/projects/view.php?id=<?= $p['id'] ?>" class="btn btn-primary btn-sm btn-icon" title="ดูรายละเอียด"><i class="bi bi-eye"></i></a>
        <?php if (canEditProject($p['id'])): ?>
        <a href="<?= BASE_URL ?>/projects/edit.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-sm btn-icon" title="แก้ไข"><i class="bi bi-pencil"></i></a>
        <?php if (canDeleteProject()): ?>
        <button onclick="confirmDelete('<?= BASE_URL ?>/projects/delete.php?id=<?= $p['id'] ?>&csrf=<?= generateCSRF() ?>','ยืนยันการลบโครงการ: <?= addslashes(mb_substr($p['name'],0,30)) ?>?')" class="btn btn-danger btn-sm btn-icon" title="ลบ"><i class="bi bi-trash3"></i></button>
        <?php endif; endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; endif; ?>

  <!-- Mobile pagination -->
  <?php if (!empty($projects)): ?>
  <div class="mob-plist-pager">
    <small class="text-muted">หน้า <?= $page ?> / <?= $totalPages ?></small>
    <div class="pagination">
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $page-1)])) ?>"
         class="page-link <?= $page <= 1 ? 'disabled' : '' ?>"><i class="bi bi-chevron-left"></i></a>
      <?php for ($pi2 = max(1, $page-2); $pi2 <= min($totalPages, $page+2); $pi2++): ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => $pi2])) ?>"
         class="page-link <?= $pi2 === $page ? 'active' : '' ?>"><?= $pi2 ?></a>
      <?php endfor; ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => min($totalPages, $page+1)])) ?>"
         class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>"><i class="bi bi-chevron-right"></i></a>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if (isLoggedIn()): ?>
<!-- FAB: Floating Add Project Button (mobile only) -->
<button id="openAddModalBtnFab" class="mob-proj-fab" title="เพิ่มโครงการ" aria-label="เพิ่มโครงการ">
  <i class="bi bi-plus-lg"></i>
</button>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php if (isLoggedIn()): ?>
<!-- Add Project Modal -->
<div id="addProjectModal" style="display:none;position:fixed;inset:0;z-index:9999;align-items:flex-start;justify-content:center;background:rgba(0,0,0,.5);padding:20px;overflow-y:auto">
  <div style="background:#fff;border-radius:12px;width:100%;max-width:860px;margin:auto;box-shadow:0 20px 60px rgba(0,0,0,.3)">
    <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 24px;border-bottom:1px solid var(--gray-100)">
      <span style="font-size:16px;font-weight:700;color:var(--gray-900)"><i class="bi bi-plus-circle-fill" style="color:var(--primary-500)"></i> เพิ่มโครงการใหม่</span>
      <button onclick="closeAddModal()" style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--gray-400);line-height:1">&times;</button>
    </div>
    <div style="padding:24px;max-height:80vh;overflow-y:auto">
      <form method="POST" action="<?= BASE_URL ?>/projects/add.php" enctype="multipart/form-data" id="modalAddForm">
        <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">

        <!-- Basic Info -->
        <div style="padding:16px;background:var(--primary-50);border-radius:var(--radius-md);margin-bottom:20px;border-left:4px solid var(--primary-500)">
          <h3 style="font-size:14px;font-weight:700;color:var(--primary-700);margin-bottom:14px"><i class="bi bi-info-circle"></i> ข้อมูลพื้นฐาน</h3>
          <div class="form-group">
            <label class="form-label">ชื่อโครงการ <span class="required">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="กรอกชื่อโครงการ" required>
          </div>
          <div class="form-row form-row-2">
            <div class="form-group">
              <label class="form-label">ปีงบประมาณ</label>
              <select name="fiscal_year" class="form-control">
                <?php for ($y = (int)$fiscalYear + 1; $y >= (int)$fiscalYear - 3; $y--): ?>
                <option value="<?= $y ?>" <?= $fiscalYear == $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">งบประมาณที่ใช้ (บาท)</label>
              <input type="number" name="budget" class="form-control" placeholder="0.00" step="0.01" min="0">
            </div>
          </div>
          <div class="form-row form-row-2">
            <div class="form-group">
              <label class="form-label"><i class="bi bi-calendar-check"></i> วันที่เริ่มโครงการ</label>
              <input type="text" name="start_date" class="form-control" data-datepicker="thai" placeholder="วว/ดด/พศ">
            </div>
            <div class="form-group">
              <label class="form-label"><i class="bi bi-calendar-x"></i> วันที่สิ้นสุดโครงการ</label>
              <input type="text" name="end_date" class="form-control" data-datepicker="thai" placeholder="วว/ดด/พศ">
            </div>
          </div>
        </div>

        <!-- Responsible Units -->
        <div style="padding:16px;background:#E8F5E9;border-radius:var(--radius-md);margin-bottom:20px;border-left:4px solid var(--success)">
          <h3 style="font-size:14px;font-weight:700;color:#1B5E20;margin-bottom:10px"><i class="bi bi-building"></i> หน่วยงานรับผิดชอบ <span class="required">*</span></h3>
          <?php $myDivisionId = getUserDivisionId(); $myUser = getCurrentUser(); ?>
          <?php if ($myDivisionId): ?>
          <div style="display:flex;align-items:center;gap:8px;padding:10px 14px;background:#fff;border-radius:var(--radius-md);border:1px solid #A5D6A7">
            <i class="bi bi-check-circle-fill" style="color:var(--success)"></i>
            <span style="font-size:14px;font-weight:600;color:#1B5E20"><?= htmlspecialchars($myUser['division_name'] ?? '') ?></span>
            <small style="color:#4CAF50">(หน่วยงานของคุณ)</small>
          </div>
          <input type="hidden" name="division_ids[]" value="<?= $myDivisionId ?>">
          <?php else: ?>
          <p style="font-size:12px;color:#2E7D32;margin-bottom:10px">เลือกได้มากกว่า 1 หน่วยงาน</p>
          <div class="multi-select-container">
            <?php foreach ($modalGrouped as $deptId => $dept): ?>
            <div class="multi-select-group-label"><?= htmlspecialchars($dept['name']) ?></div>
            <?php foreach ($dept['divisions'] as $div): ?>
            <div class="multi-select-item">
              <input type="checkbox" name="division_ids[]" id="mdiv_<?= $div['id'] ?>" value="<?= $div['id'] ?>">
              <label for="mdiv_<?= $div['id'] ?>"><?= htmlspecialchars($div['name']) ?></label>
            </div>
            <?php endforeach; ?>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Status -->
        <div style="padding:16px;background:#FFF8E1;border-radius:var(--radius-md);margin-bottom:20px;border-left:4px solid var(--warning)">
          <h3 style="font-size:14px;font-weight:700;color:#E65100;margin-bottom:14px"><i class="bi bi-flag-fill"></i> สถานะโครงการ</h3>
          <div class="form-group mb-0">
            <label class="form-label">สถานะ</label>
            <select name="status" id="modal_status" class="form-control">
              <?php foreach ($modalStatusOptions as $k => $v): ?>
              <option value="<?= $k ?>"><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div id="modal_close_reason_wrap" style="display:none;margin-top:14px">
            <label class="form-label">เหตุผลการปิดเรื่อง <span class="required">*</span></label>
            <textarea name="close_reason" class="form-control" rows="3" placeholder="ระบุเหตุผลที่ไม่สามารถดำเนินการได้"></textarea>
          </div>
        </div>

        <!-- Details -->
        <div class="form-row form-row-2">
          <div class="form-group">
            <label class="form-label">รายละเอียดโครงการ</label>
            <textarea name="description" class="form-control" rows="3" placeholder="อธิบายรายละเอียดโครงการ..."></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">หมายเหตุ</label>
            <textarea name="notes" class="form-control" rows="3" placeholder="หมายเหตุ..."></textarea>
          </div>
        </div>

        <!-- File Upload -->
        <div class="form-group">
          <label class="form-label"><i class="bi bi-paperclip"></i> แนบเอกสาร (ถ้ามี)</label>
          <div class="upload-zone" style="padding:16px">
            <i class="bi bi-cloud-upload-fill"></i>
            <p><span>เลือกไฟล์</span> PDF, รูปภาพ, Word, Excel</p>
            <small style="color:var(--gray-400)">ขนาดสูงสุด 10MB ต่อไฟล์</small>
            <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.xls,.xlsx">
          </div>
        </div>

        <div style="display:flex;gap:12px;justify-content:flex-end;padding-top:12px;border-top:1px solid var(--gray-100)">
          <button type="button" onclick="closeAddModal()" class="btn btn-secondary"><i class="bi bi-x-circle"></i> ยกเลิก</button>
          <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-save-fill"></i> บันทึกโครงการ</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function closeAddModal() {
  document.getElementById('addProjectModal').style.display = 'none';
}
// Open modal + init datepicker inside modal
document.getElementById('openAddModalBtn').addEventListener('click', function() {
  document.getElementById('addProjectModal').style.display = 'flex';
  setTimeout(function() {
    if (typeof initThaiDatePicker === 'function') {
      initThaiDatePicker(document.getElementById('addProjectModal'));
    }
  }, 50);
});
// Close on backdrop click
document.getElementById('addProjectModal').addEventListener('click', function(e) {
  if (e.target === this) closeAddModal();
});
// Close on Escape
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeAddModal();
});
// Status toggle
document.getElementById('modal_status').addEventListener('change', function() {
  document.getElementById('modal_close_reason_wrap').style.display = this.value === 'closed' ? 'block' : 'none';
});
// FAB button (mobile)
var fabBtn = document.getElementById('openAddModalBtnFab');
if (fabBtn) {
  fabBtn.addEventListener('click', function() {
    document.getElementById('addProjectModal').style.display = 'flex';
    setTimeout(function() {
      if (typeof initThaiDatePicker === 'function') {
        initThaiDatePicker(document.getElementById('addProjectModal'));
      }
    }, 50);
  });
}
</script>
<?php endif; ?>
