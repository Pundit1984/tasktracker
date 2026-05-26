<?php
// admin/users.php - Manage Users
$pageTitle  = 'จัดการผู้ใช้งาน';
$activeMenu = 'users';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
$pdo = getDB();

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $uname  = trim($_POST['username'] ?? '');
        $fname  = trim($_POST['full_name'] ?? '');
        $role   = $_POST['role'] ?? 'user';
        $deptId = (int)($_POST['department_id'] ?? 0) ?: null;
        $divId  = (int)($_POST['division_id'] ?? 0) ?: null;
        $pos    = trim($_POST['position'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $errors = [];
        if (empty($uname)) $errors[] = 'กรุณากรอกชื่อผู้ใช้';
        if (empty($fname)) $errors[] = 'กรุณากรอกชื่อ-นามสกุล';

        if (empty($errors)) {
            if ($action === 'add') {
                $pwd = $_POST['password'] ?? 'password';
                $hash = password_hash($pwd, PASSWORD_DEFAULT);
                try {
                    $pdo->prepare("INSERT INTO users (username, password, full_name, role, department_id, division_id, position, email) VALUES (?,?,?,?,?,?,?,?)")
                        ->execute([$uname, $hash, $fname, $role, $deptId, $divId, $pos, $email]);
                    $_SESSION['flash_msg'] = "เพิ่มผู้ใช้ '{$uname}' เรียบร้อยแล้ว"; $_SESSION['flash_type'] = 'success';
                } catch (PDOException $e) {
                    $_SESSION['flash_msg'] = 'ชื่อผู้ใช้นี้มีอยู่แล้ว'; $_SESSION['flash_type'] = 'error';
                }
            } else {
                $uid = (int)($_POST['user_id'] ?? 0);
                $pdo->prepare("UPDATE users SET full_name=?,role=?,department_id=?,division_id=?,position=?,email=? WHERE id=?")
                    ->execute([$fname, $role, $deptId, $divId, $pos, $email, $uid]);
                if (!empty($_POST['password'])) {
                    $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $uid]);
                }
                $_SESSION['flash_msg'] = 'แก้ไขข้อมูลผู้ใช้เรียบร้อยแล้ว'; $_SESSION['flash_type'] = 'success';
            }
        }
    } elseif ($action === 'delete') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $hardDelete = ($_POST['delete_type'] ?? 'soft') === 'hard';
        if ($uid && $uid !== (int)$_SESSION['user_id']) {
            // ตรวจสอบว่าไม่ใช่ admin คนสุดท้าย
            $adminCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn();
            $targetUser = $pdo->prepare("SELECT role FROM users WHERE id=?");
            $targetUser->execute([$uid]);
            $targetRole = $targetUser->fetchColumn();
            if ($targetRole === 'admin' && $adminCount <= 1) {
                $_SESSION['flash_msg']  = 'ไม่สามารถลบได้ เนื่องจากเป็น Admin คนสุดท้ายในระบบ';
                $_SESSION['flash_type'] = 'error';
            } elseif ($hardDelete) {
                // Hard delete: nullify session references then delete
                $pdo->prepare("UPDATE projects SET created_by=NULL WHERE created_by=?")->execute([$uid]);
                $pdo->prepare("UPDATE projects SET updated_by=NULL WHERE updated_by=?")->execute([$uid]);
                $pdo->prepare("UPDATE project_updates SET created_by=NULL WHERE created_by=?")->execute([$uid]);
                $pdo->prepare("UPDATE project_handoffs SET created_by=NULL WHERE created_by=?")->execute([$uid]);
                $pdo->prepare("UPDATE attachments SET uploaded_by=NULL WHERE uploaded_by=?")->execute([$uid]);
                $pdo->prepare("UPDATE budget_items SET created_by=NULL WHERE created_by=?")->execute([$uid]);
                $pdo->prepare("UPDATE calendar_events SET created_by=NULL WHERE created_by=?")->execute([$uid]);
                $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
                $_SESSION['flash_msg']  = 'ลบผู้ใช้ออกจากระบบถาวรเรียบร้อยแล้ว';
                $_SESSION['flash_type'] = 'success';
            } else {
                // Soft delete
                $pdo->prepare("UPDATE users SET is_active=0 WHERE id=?")->execute([$uid]);
                $_SESSION['flash_msg']  = 'ระงับผู้ใช้เรียบร้อยแล้ว';
                $_SESSION['flash_type'] = 'success';
            }
        }
    } elseif ($action === 'toggle') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid) { $pdo->prepare("UPDATE users SET is_active = 1-is_active WHERE id=?")->execute([$uid]); }
    }
    header('Location: users.php'); exit;
}

$users = $pdo->query("SELECT u.*, d.name as dept_name, dv.name as div_name FROM users u LEFT JOIN departments d ON u.department_id=d.id LEFT JOIN divisions dv ON u.division_id=dv.id ORDER BY u.created_at DESC")->fetchAll();
$depts = $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$divs  = $pdo->query("SELECT dv.id, dv.name, dv.department_id FROM divisions dv WHERE dv.is_active=1 ORDER BY dv.name")->fetchAll();
?>

<div class="d-flex align-center justify-between mb-20 fade-in-up">
  <div><span class="text-muted">ผู้ใช้งานทั้งหมด <strong><?= count($users) ?></strong> คน</span></div>
  <button class="btn btn-primary" data-modal-open="addUserModal"><i class="bi bi-person-plus-fill"></i> เพิ่มผู้ใช้</button>
</div>

<div class="card fade-in-up">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>#</th><th>ผู้ใช้งาน</th><th>ชื่อ-นามสกุล</th><th>ฝ่าย/งาน</th><th>ตำแหน่ง</th><th style="width:1%;white-space:nowrap">สิทธิ์</th><th style="width:1%;white-space:nowrap">สถานะ</th><th style="white-space:nowrap">เข้าสู่ระบบล่าสุด</th><th class="col-actions">จัดการ</th></tr></thead>
      <tbody>
        <?php foreach($users as $i=>$u): ?>
        <tr <?= !$u['is_active']?'style="opacity:.5"':'' ?>>
          <td><?=$i+1?></td>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div class="avatar-circle" style="width:32px;height:32px;font-size:12px"><?= mb_strtoupper(mb_substr($u['full_name'],0,1)) ?></div>
              <code style="font-size:12px"><?= htmlspecialchars($u['username']) ?></code>
            </div>
          </td>
          <td><strong><?= htmlspecialchars($u['full_name']) ?></strong><?php if($u['email']): ?><br><small class="text-muted"><?= htmlspecialchars($u['email']) ?></small><?php endif; ?></td>
          <td><small><?= htmlspecialchars($u['dept_name']??'-') ?><?php if($u['div_name']): ?> / <?= htmlspecialchars($u['div_name']) ?><?php endif; ?></small></td>
          <td><small><?= htmlspecialchars($u['position']??'-') ?></small></td>
          <?php
            $roleBadge = match($u['role']) {
                'admin'    => ['badge-completed', 'Admin'],
                'director' => ['badge-in-progress', 'ผอ.กอง'],
                'head'     => ['badge-forwarded', 'หัวหน้าฝ่าย'],
                default    => ['badge-pending', 'User'],
            };
          ?>
          <td class="text-nowrap"><span class="badge <?= $roleBadge[0] ?>"><?= $roleBadge[1] ?></span></td>
          <td class="text-nowrap"><span class="badge <?= $u['is_active']?'badge-completed':'badge-closed' ?>"><?= $u['is_active']?'ใช้งาน':'ระงับ' ?></span></td>
          <td><small class="text-muted"><?= $u['last_login'] ? thaiDate($u['last_login'], 'datetime') : '-' ?></small></td>
          <td class="col-actions">
            <button class="btn btn-secondary btn-sm btn-icon" title="แก้ไข" onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)"><i class="bi bi-pencil"></i></button>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?=$u['id']?>">
              <button type="submit" class="btn <?=$u['is_active']?'btn-warning':'btn-success'?> btn-sm btn-icon" title="<?=$u['is_active']?'ระงับ':'เปิดใช้'?>"><i class="bi <?=$u['is_active']?'bi-pause-circle':'bi-play-circle'?>"></i></button>
            </form>
            <?php if($u['id'] != $_SESSION['user_id']): ?>
            <button type="button" class="btn btn-danger btn-sm btn-icon" title="ลบ"
              onclick="confirmDeleteUser(<?= $u['id'] ?>, '<?= addslashes(htmlspecialchars($u['username'])) ?>', '<?= addslashes(htmlspecialchars($u['full_name'])) ?>')">
              <i class="bi bi-trash3"></i>
            </button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add User Modal -->
<div class="modal-overlay" id="addUserModal">
  <div class="modal" style="max-width:540px">
    <div class="modal-header"><span class="modal-title"><i class="bi bi-person-plus-fill" style="color:var(--primary-500)"></i> เพิ่มผู้ใช้</span><button class="modal-close" data-modal-close="addUserModal"><i class="bi bi-x"></i></button></div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="modal-body">
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">ชื่อผู้ใช้ <span class="required">*</span></label><input type="text" name="username" class="form-control" required></div>
          <div class="form-group"><label class="form-label">รหัสผ่าน <span class="required">*</span></label><input type="password" name="password" class="form-control" placeholder="ตั้งรหัสผ่าน" required></div>
        </div>
        <div class="form-group"><label class="form-label">ชื่อ-นามสกุล <span class="required">*</span></label><input type="text" name="full_name" class="form-control" required></div>
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">สิทธิ์</label><select name="role" class="form-control"><option value="user">User (เจ้าหน้าที่)</option><option value="head">หัวหน้าฝ่าย</option><option value="director">ผอ.กอง (ผู้อำนวยการกอง)</option><option value="admin">Admin (ผู้ดูแลระบบ)</option></select></div>
          <div class="form-group"><label class="form-label">ตำแหน่ง</label><input type="text" name="position" class="form-control"></div>
        </div>
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">ฝ่าย</label>
            <select name="department_id" id="addDept" class="form-control" onchange="filterDivisions('addDept','addDiv')">
              <option value="">ไม่ระบุ</option>
              <?php foreach($depts as $d): ?>
              <option value="<?=$d['id']?>"><?= htmlspecialchars($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label class="form-label">งาน</label>
            <select name="division_id" id="addDiv" class="form-control">
              <option value="">ไม่ระบุ</option>
              <?php foreach($divs as $dv): ?>
              <option value="<?=$dv['id']?>" data-dept="<?=$dv['department_id']?>"><?= htmlspecialchars($dv['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group"><label class="form-label">อีเมล</label><input type="email" name="email" class="form-control"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close="addUserModal">ยกเลิก</button><button type="submit" class="btn btn-primary"><i class="bi bi-save-fill"></i> บันทึก</button></div>
    </form>
  </div>
</div>

<!-- Edit User Modal -->
<div class="modal-overlay" id="editUserModal">
  <div class="modal" style="max-width:540px">
    <div class="modal-header"><span class="modal-title"><i class="bi bi-pencil-square" style="color:var(--warning)"></i> แก้ไขผู้ใช้</span><button class="modal-close" data-modal-close="editUserModal"><i class="bi bi-x"></i></button></div>
    <form method="POST" id="editUserForm">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="user_id" id="editUserId">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">ชื่อผู้ใช้</label><input type="text" id="editUsername" class="form-control" readonly style="background:var(--gray-100)"></div>
        <div class="form-group"><label class="form-label">ชื่อ-นามสกุล <span class="required">*</span></label><input type="text" name="full_name" id="editFullName" class="form-control" required></div>
        <div class="form-group"><label class="form-label">รหัสผ่านใหม่ (เว้นว่างถ้าไม่ต้องการเปลี่ยน)</label><input type="password" name="password" class="form-control" placeholder="ใส่รหัสผ่านใหม่ถ้าต้องการเปลี่ยน"></div>
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">สิทธิ์</label><select name="role" id="editRole" class="form-control"><option value="user">User (เจ้าหน้าที่)</option><option value="head">หัวหน้าฝ่าย</option><option value="director">ผอ.กอง (ผู้อำนวยการกอง)</option><option value="admin">Admin (ผู้ดูแลระบบ)</option></select></div>
          <div class="form-group"><label class="form-label">ตำแหน่ง</label><input type="text" name="position" id="editPosition" class="form-control"></div>
        </div>
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">ฝ่าย</label>
            <select name="department_id" id="editDept" class="form-control" onchange="filterDivisions('editDept','editDiv')">
              <option value="">ไม่ระบุ</option>
              <?php foreach($depts as $d): ?>
              <option value="<?=$d['id']?>"><?= htmlspecialchars($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label class="form-label">งาน</label>
            <select name="division_id" id="editDiv" class="form-control">
              <option value="">ไม่ระบุ</option>
              <?php foreach($divs as $dv): ?>
              <option value="<?=$dv['id']?>" data-dept="<?=$dv['department_id']?>"><?= htmlspecialchars($dv['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group"><label class="form-label">อีเมล</label><input type="email" name="email" id="editEmail" class="form-control"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close="editUserModal">ยกเลิก</button><button type="submit" class="btn btn-primary"><i class="bi bi-save-fill"></i> บันทึก</button></div>
    </form>
  </div>
</div>

<!-- Delete User Modal -->
<div class="modal-overlay" id="deleteUserModal">
  <div class="modal" style="max-width:460px">
    <div class="modal-header" style="border-bottom:2px solid var(--danger)">
      <span class="modal-title" style="color:var(--danger)"><i class="bi bi-trash3-fill"></i> ลบผู้ใช้งาน</span>
      <button class="modal-close" data-modal-close="deleteUserModal"><i class="bi bi-x"></i></button>
    </div>
    <form method="POST" id="deleteUserForm">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="user_id" id="deleteUserId">
      <div class="modal-body">
        <div style="display:flex;align-items:center;gap:12px;padding:14px;background:#FEF2F2;border-radius:var(--radius-md);margin-bottom:16px;border:1px solid #FECACA">
          <i class="bi bi-exclamation-triangle-fill" style="font-size:28px;color:var(--danger);flex-shrink:0"></i>
          <div>
            <div style="font-weight:700;color:var(--danger)">ยืนยันการลบผู้ใช้</div>
            <div style="font-size:13px;color:var(--gray-600);margin-top:2px">ผู้ใช้: <strong id="deleteUserDisplay"></strong></div>
          </div>
        </div>

        <div class="form-group mb-0">
          <label class="form-label" style="font-weight:600">เลือกประเภทการลบ</label>
          <div style="display:flex;flex-direction:column;gap:10px;margin-top:8px">
            <label style="display:flex;align-items:flex-start;gap:10px;padding:12px;border:2px solid var(--gray-200);border-radius:var(--radius-md);cursor:pointer;transition:.15s" id="softDeleteLabel">
              <input type="radio" name="delete_type" value="soft" checked onchange="updateDeleteLabel()" style="margin-top:2px;flex-shrink:0">
              <div>
                <div style="font-weight:600;font-size:14px"><i class="bi bi-pause-circle" style="color:var(--warning)"></i> ระงับการใช้งาน (แนะนำ)</div>
                <div style="font-size:12px;color:var(--gray-500);margin-top:2px">ซ่อนผู้ใช้จากระบบ แต่ยังเก็บข้อมูลและประวัติการทำงานไว้ สามารถเปิดใช้งานคืนได้</div>
              </div>
            </label>
            <label style="display:flex;align-items:flex-start;gap:10px;padding:12px;border:2px solid var(--gray-200);border-radius:var(--radius-md);cursor:pointer;transition:.15s" id="hardDeleteLabel">
              <input type="radio" name="delete_type" value="hard" onchange="updateDeleteLabel()" style="margin-top:2px;flex-shrink:0">
              <div>
                <div style="font-weight:600;font-size:14px"><i class="bi bi-trash3-fill" style="color:var(--danger)"></i> ลบถาวร</div>
                <div style="font-size:12px;color:var(--gray-500);margin-top:2px">ลบออกจากฐานข้อมูลถาวร ไม่สามารถกู้คืนได้ โครงการและข้อมูลที่เกี่ยวข้องจะยังคงอยู่แต่จะไม่มีชื่อผู้บันทึก</div>
              </div>
            </label>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-modal-close="deleteUserModal">ยกเลิก</button>
        <button type="submit" id="deleteSubmitBtn" class="btn btn-warning"><i class="bi bi-pause-circle"></i> ระงับการใช้งาน</button>
      </div>
    </form>
  </div>
</div>

<script>
function confirmDeleteUser(uid, username, fullname) {
  document.getElementById('deleteUserId').value = uid;
  document.getElementById('deleteUserDisplay').textContent = fullname + ' (' + username + ')';
  // reset to soft delete
  document.querySelector('input[name="delete_type"][value="soft"]').checked = true;
  updateDeleteLabel();
  openModal('deleteUserModal');
}

function updateDeleteLabel() {
  var isHard = document.querySelector('input[name="delete_type"][value="hard"]').checked;
  var btn = document.getElementById('deleteSubmitBtn');
  var softLabel = document.getElementById('softDeleteLabel');
  var hardLabel = document.getElementById('hardDeleteLabel');
  if (isHard) {
    btn.className = 'btn btn-danger';
    btn.innerHTML = '<i class="bi bi-trash3-fill"></i> ลบถาวร';
    hardLabel.style.borderColor = 'var(--danger)';
    hardLabel.style.background = '#FEF2F2';
    softLabel.style.borderColor = 'var(--gray-200)';
    softLabel.style.background = '';
  } else {
    btn.className = 'btn btn-warning';
    btn.innerHTML = '<i class="bi bi-pause-circle"></i> ระงับการใช้งาน';
    softLabel.style.borderColor = 'var(--warning)';
    softLabel.style.background = '#FFFBEB';
    hardLabel.style.borderColor = 'var(--gray-200)';
    hardLabel.style.background = '';
  }
}

function filterDivisions(deptSelId, divSelId) {
  var deptId = document.getElementById(deptSelId).value;
  var divSel = document.getElementById(divSelId);
  var opts = divSel.querySelectorAll('option[data-dept]');
  opts.forEach(function(o) {
    o.style.display = (!deptId || o.dataset.dept === deptId) ? '' : 'none';
  });
  // reset if current selection is now hidden
  if (divSel.value && divSel.options[divSel.selectedIndex].style.display === 'none') {
    divSel.value = '';
  }
}

function editUser(u) {
  document.getElementById('editUserId').value = u.id;
  document.getElementById('editUsername').value = u.username;
  document.getElementById('editFullName').value = u.full_name;
  document.getElementById('editRole').value = u.role;
  document.getElementById('editPosition').value = u.position || '';
  document.getElementById('editEmail').value = u.email || '';
  // Set dept first, filter divisions, then set division
  document.getElementById('editDept').value = u.department_id || '';
  filterDivisions('editDept', 'editDiv');
  document.getElementById('editDiv').value = u.division_id || '';
  openModal('editUserModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
