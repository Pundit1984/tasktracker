<?php
// admin/departments.php - Manage Departments & Divisions
$pageTitle  = 'จัดการหน่วยงาน';
$activeMenu = 'departments';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
$pdo = getDB();

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_dept') {
        $name  = trim($_POST['dept_name'] ?? '');
        $code  = trim($_POST['dept_code'] ?? '');
        $dir   = trim($_POST['dept_director'] ?? '');
        $title = trim($_POST['dept_title'] ?? '');
        if ($name) {
            $pdo->prepare("INSERT INTO departments (name, code, director_name, director_title) VALUES (?,?,?,?)")->execute([$name,$code,$dir,$title]);
            $_SESSION['flash_msg'] = "เพิ่มฝ่าย '{$name}' เรียบร้อยแล้ว"; $_SESSION['flash_type'] = 'success';
        }
    } elseif ($action === 'add_div') {
        $name  = trim($_POST['div_name'] ?? '');
        $deptId= (int)($_POST['div_dept'] ?? 0);
        $code  = trim($_POST['div_code'] ?? '');
        $head  = trim($_POST['div_head'] ?? '');
        $htitle= trim($_POST['div_head_title'] ?? '');
        if ($name && $deptId) {
            $pdo->prepare("INSERT INTO divisions (department_id, name, code, head_name, head_title) VALUES (?,?,?,?,?)")->execute([$deptId,$name,$code,$head,$htitle]);
            $_SESSION['flash_msg'] = "เพิ่มงาน '{$name}' เรียบร้อยแล้ว"; $_SESSION['flash_type'] = 'success';
        }
    } elseif ($action === 'del_dept') {
        $id = (int)($_POST['dept_id'] ?? 0);
        if ($id) { $pdo->prepare("UPDATE departments SET is_active=0 WHERE id=?")->execute([$id]); $_SESSION['flash_msg'] = 'ลบฝ่ายเรียบร้อยแล้ว'; }
    } elseif ($action === 'del_div') {
        $id = (int)($_POST['div_id'] ?? 0);
        if ($id) { $pdo->prepare("UPDATE divisions SET is_active=0 WHERE id=?")->execute([$id]); $_SESSION['flash_msg'] = 'ลบงานเรียบร้อยแล้ว'; }
    }
    header('Location: departments.php'); exit;
}

$depts = $pdo->query("SELECT d.*, COUNT(DISTINCT dv.id) as div_count FROM departments d LEFT JOIN divisions dv ON dv.department_id=d.id AND dv.is_active=1 WHERE d.is_active=1 GROUP BY d.id ORDER BY d.name")->fetchAll();
$allDivs = $pdo->query("SELECT dv.*, d.name as dept_name FROM divisions dv JOIN departments d ON dv.department_id=d.id WHERE dv.is_active=1 AND d.is_active=1 ORDER BY d.name, dv.name")->fetchAll();
?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px" class="fade-in-up">
  <!-- Departments -->
  <div>
    <div class="d-flex align-center justify-between mb-16">
      <h2 style="font-size:17px;font-weight:700"><i class="bi bi-building" style="color:var(--primary-500)"></i> ฝ่าย</h2>
      <button class="btn btn-primary btn-sm" data-modal-open="addDeptModal"><i class="bi bi-plus-circle-fill"></i> เพิ่มฝ่าย</button>
    </div>
    <div class="card">
      <div class="table-responsive">
        <table class="data-table">
          <thead><tr><th>#</th><th>ชื่อฝ่าย</th><th>รหัส</th><th>ผู้อำนวยการ</th><th>งาน</th><th></th></tr></thead>
          <tbody>
            <?php foreach($depts as $i=>$d): ?>
            <tr>
              <td><?=$i+1?></td>
              <td><strong><?= htmlspecialchars($d['name']) ?></strong></td>
              <td><code style="font-size:11px"><?= htmlspecialchars($d['code']??'-') ?></code></td>
              <td><small><?= htmlspecialchars($d['director_name']??'-') ?></small></td>
              <td class="text-center"><span class="badge badge-pending"><?= $d['div_count'] ?></span></td>
              <td>
                <form method="POST" onsubmit="return confirm('ลบฝ่าย: <?= addslashes($d['name']) ?>?')">
                  <input type="hidden" name="action" value="del_dept">
                  <input type="hidden" name="dept_id" value="<?=$d['id']?>">
                  <button type="submit" class="btn btn-danger btn-sm btn-icon"><i class="bi bi-trash3"></i></button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Divisions -->
  <div>
    <div class="d-flex align-center justify-between mb-16">
      <h2 style="font-size:17px;font-weight:700"><i class="bi bi-diagram-3-fill" style="color:var(--success)"></i> งาน</h2>
      <button class="btn btn-success btn-sm" data-modal-open="addDivModal"><i class="bi bi-plus-circle-fill"></i> เพิ่มงาน</button>
    </div>
    <div class="card">
      <div class="table-responsive" style="max-height:500px;overflow-y:auto">
        <table class="data-table">
          <thead><tr><th>#</th><th>ชื่องาน</th><th>สังกัด</th><th>หัวหน้า</th><th></th></tr></thead>
          <tbody>
            <?php foreach($allDivs as $i=>$dv): ?>
            <tr>
              <td><?=$i+1?></td>
              <td><strong><?= htmlspecialchars($dv['name']) ?></strong></td>
              <td><small class="text-muted"><?= htmlspecialchars($dv['dept_name']) ?></small></td>
              <td><small><?= htmlspecialchars($dv['head_name']??'-') ?></small></td>
              <td>
                <form method="POST" onsubmit="return confirm('ลบงาน: <?= addslashes($dv['name']) ?>?')">
                  <input type="hidden" name="action" value="del_div">
                  <input type="hidden" name="div_id" value="<?=$dv['id']?>">
                  <button type="submit" class="btn btn-danger btn-sm btn-icon"><i class="bi bi-trash3"></i></button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Add Department Modal -->
<div class="modal-overlay" id="addDeptModal">
  <div class="modal">
    <div class="modal-header"><span class="modal-title"><i class="bi bi-building" style="color:var(--primary-500)"></i> เพิ่มฝ่าย</span><button class="modal-close" data-modal-close="addDeptModal"><i class="bi bi-x"></i></button></div>
    <form method="POST">
      <input type="hidden" name="action" value="add_dept">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">ชื่อฝ่าย <span class="required">*</span></label><input type="text" name="dept_name" class="form-control" required></div>
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">รหัส</label><input type="text" name="dept_code" class="form-control" placeholder="เช่น ADMIN"></div>
          <div class="form-group"><label class="form-label">ตำแหน่งผู้บังคับบัญชา</label><input type="text" name="dept_title" class="form-control" placeholder="หัวหน้าฝ่าย" value="หัวหน้าฝ่าย"></div>
        </div>
        <div class="form-group"><label class="form-label">ชื่อผู้อำนวยการ/หัวหน้าฝ่าย</label><input type="text" name="dept_director" class="form-control"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close="addDeptModal">ยกเลิก</button><button type="submit" class="btn btn-primary"><i class="bi bi-save-fill"></i> บันทึก</button></div>
    </form>
  </div>
</div>

<!-- Add Division Modal -->
<div class="modal-overlay" id="addDivModal">
  <div class="modal">
    <div class="modal-header"><span class="modal-title"><i class="bi bi-diagram-3-fill" style="color:var(--success)"></i> เพิ่มงาน</span><button class="modal-close" data-modal-close="addDivModal"><i class="bi bi-x"></i></button></div>
    <form method="POST">
      <input type="hidden" name="action" value="add_div">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">สังกัดฝ่าย <span class="required">*</span></label>
          <select name="div_dept" class="form-control" required>
            <option value="">เลือกฝ่าย...</option>
            <?php foreach($depts as $d): ?><option value="<?=$d['id']?>"><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">ชื่องาน <span class="required">*</span></label><input type="text" name="div_name" class="form-control" required></div>
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">รหัส</label><input type="text" name="div_code" class="form-control"></div>
          <div class="form-group"><label class="form-label">ตำแหน่งหัวหน้า</label><input type="text" name="div_head_title" class="form-control" placeholder="หัวหน้างาน" value="หัวหน้างาน"></div>
        </div>
        <div class="form-group"><label class="form-label">ชื่อหัวหน้างาน</label><input type="text" name="div_head" class="form-control"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close="addDivModal">ยกเลิก</button><button type="submit" class="btn btn-success"><i class="bi bi-save-fill"></i> บันทึก</button></div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
