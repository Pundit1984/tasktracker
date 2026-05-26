<?php
// admin/projects.php - Manage Projects for Admin
$pageTitle  = 'จัดการโครงการ';
$activeMenu = 'admin_projects';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$pdo = getDB();
$fiscalYear = getSetting('current_fiscal_year', currentFiscalYear());

// Filters
$search      = trim($_GET['search'] ?? '');
$filterStatus = $_GET['status'] ?? '';
$filterYear   = $_GET['year'] ?? $fiscalYear;
$filterDept   = $_GET['dept'] ?? '';
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 15;

// Build query
$where  = ['p.is_deleted = 0'];
$params = [];

if ($search) {
    $where[]  = '(p.name LIKE ? OR p.project_code LIKE ? OR p.description LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($filterStatus) { $where[] = 'p.status = ?'; $params[] = $filterStatus; }
if ($filterYear)   { $where[] = 'p.fiscal_year = ?'; $params[] = $filterYear; }
if ($filterDept) {
    $where[] = 'pd.division_id IN (SELECT id FROM divisions WHERE department_id = ?)';
    $params[] = $filterDept;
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
      <select name="dept" class="form-control filter-select" style="width:auto">
        <option value="">ทุกฝ่าย</option>
        <?php foreach ($depts as $d): ?>
        <option value="<?= $d['id'] ?>" <?= $filterDept==$d['id']?'selected':'' ?>><?= htmlspecialchars($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary"><i class="bi bi-funnel-fill"></i> กรอง</button>
      <a href="projects.php" class="btn btn-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
    </form>
  </div>
</div>

<!-- Header Actions -->
<div class="d-flex align-center justify-between mb-20 fade-in-up" style="flex-wrap:wrap;gap:12px">
  <div>
    <span class="text-muted">พบทั้งหมด <strong><?= number_format($totalItems) ?></strong> โครงการ</span>
  </div>
  <div class="d-flex gap-10">
    <?php if (isLoggedIn()): ?>
    <a href="<?= BASE_URL ?>/print_projects.php?year=<?= $filterYear ?>&status=<?= urlencode($filterStatus) ?>" target="_blank" class="btn btn-secondary">
      <i class="bi bi-printer-fill"></i> พิมพ์รายงาน
    </a>
    <a href="<?= BASE_URL ?>/projects/add.php" class="btn btn-primary">
      <i class="bi bi-plus-circle-fill"></i> เพิ่มโครงการ
    </a>
    <?php endif; ?>
  </div>
</div>

<!-- Project Table -->
<div class="card fade-in-up">
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>#</th>
          <th>รหัส</th>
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
          <td colspan="9" class="text-center" style="padding:60px">
            <div style="font-size:48px;opacity:.2"><i class="bi bi-folder2-open"></i></div>
            <div class="text-muted mt-10">ไม่พบโครงการที่ค้นหา</div>
          </td>
        </tr>
        <?php else: foreach ($projects as $i => $p): ?>
        <tr>
          <td data-label="#"><?= $offset + $i + 1 ?></td>
          <td data-label="รหัส"><code style="font-size:12px"><?= htmlspecialchars($p['project_code'] ?? '-') ?></code></td>
          <td data-label="ชื่อโครงการ" style="max-width:320px">
            <a href="<?= BASE_URL ?>/projects/view.php?id=<?= $p['id'] ?>" style="font-weight:600;color:var(--primary-700);display:block;line-height:1.35">
              <?= htmlspecialchars(mb_substr($p['name'],0,70).(mb_strlen($p['name'])>70?'...':'')) ?>
            </a>
            <small class="text-muted">ผู้บันทึก: <?= htmlspecialchars($p['creator_name'] ?? '-') ?></small>
          </td>
          <td data-label="หน่วยงาน" style="max-width:200px">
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
          <td data-label="ความคืบหน้า" style="min-width:130px">
            <div class="progress-label"><span></span><span><?= $p['progress_percent'] ?>%</span></div>
            <div class="progress-bar-bg">
              <div class="progress-bar-fill <?= progressColor($p['progress_percent']) ?>" style="width:<?= $p['progress_percent'] ?>%"></div>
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
            <?php if (isAdmin()): ?>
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
  <?php if ($totalPages > 1): ?>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
