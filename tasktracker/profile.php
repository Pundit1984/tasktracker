<?php
// profile.php - User Profile
$pageTitle  = 'โปรไฟล์ของฉัน';
$activeMenu = '';
require_once __DIR__ . '/includes/header.php';

$pdo  = getDB();
$user = getCurrentUser();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fname = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $pos   = trim($_POST['position'] ?? '');
        if (empty($fname)) $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
        if (empty($errors)) {
            $pdo->prepare("UPDATE users SET full_name=?,email=?,phone=?,position=? WHERE id=?")->execute([$fname,$email,$phone,$pos,$_SESSION['user_id']]);
            $_SESSION['flash_msg'] = 'อัปเดตโปรไฟล์เรียบร้อยแล้ว'; $_SESSION['flash_type'] = 'success';
            header('Location: profile.php'); exit;
        }
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $user['password'])) $errors[] = 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
        if (strlen($new) < 6) $errors[] = 'รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร';
        if ($new !== $confirm) $errors[] = 'รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน';
        if (empty($errors)) {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            $_SESSION['flash_msg'] = 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว'; $_SESSION['flash_type'] = 'success';
            header('Location: profile.php'); exit;
        }
    }
}
$user = getCurrentUser();
$projects = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE created_by=? AND is_deleted=0");
$projects->execute([$_SESSION['user_id']]); $myProjects = $projects->fetchColumn();
?>

<div style="max-width:800px;margin:0 auto" class="fade-in-up">
  <?php if (!empty($errors)): ?>
  <div class="alert alert-danger mb-20"><i class="bi bi-exclamation-triangle-fill"></i><div><ul style="margin:0 0 0 16px"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div></div>
  <?php endif; ?>

  <!-- Profile Card -->
  <div class="card mb-20" style="border-top:5px solid var(--primary-500)">
    <div class="card-body" style="display:flex;align-items:center;gap:24px;flex-wrap:wrap">
      <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--primary-400),var(--primary-700));display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:900;color:#fff;flex-shrink:0">
        <?= mb_strtoupper(mb_substr($user['full_name'],0,1)) ?>
      </div>
      <div style="flex:1">
        <div style="font-size:22px;font-weight:800"><?= htmlspecialchars($user['full_name']) ?></div>
        <div style="color:var(--gray-500);font-size:14px"><i class="bi bi-person-badge"></i> <?= htmlspecialchars($user['username']) ?></div>
        <div style="margin-top:8px;display:flex;gap:10px;flex-wrap:wrap">
          <span class="badge <?=$user['role']==='admin'?'badge-completed':'badge-pending'?>"><?=$user['role']==='admin'?'Admin':'User'?></span>
          <?php if($user['department_name']): ?><span class="badge badge-in_progress"><i class="bi bi-building"></i> <?= htmlspecialchars($user['department_name']) ?></span><?php endif; ?>
        </div>
      </div>
      <div style="text-align:center;padding:16px 24px;background:var(--primary-50);border-radius:var(--radius-md)">
        <div style="font-size:28px;font-weight:800;color:var(--primary-700)"><?=$myProjects?></div>
        <div style="font-size:12px;color:var(--gray-500)">โครงการที่บันทึก</div>
      </div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
    <!-- Edit Profile -->
    <div class="card">
      <div class="card-header"><span class="card-title"><i class="bi bi-person-fill"></i> แก้ไขข้อมูลส่วนตัว</span></div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="action" value="update_profile">
          <div class="form-group"><label class="form-label">ชื่อ-นามสกุล <span class="required">*</span></label><input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required></div>
          <div class="form-group"><label class="form-label">ตำแหน่ง</label><input type="text" name="position" class="form-control" value="<?= htmlspecialchars($user['position']??'') ?>"></div>
          <div class="form-group"><label class="form-label">อีเมล</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']??'') ?>"></div>
          <div class="form-group"><label class="form-label">เบอร์โทร</label><input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']??'') ?>"></div>
          <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save-fill"></i> บันทึก</button>
        </form>
      </div>
    </div>

    <!-- Change Password -->
    <div class="card">
      <div class="card-header"><span class="card-title"><i class="bi bi-lock-fill"></i> เปลี่ยนรหัสผ่าน</span></div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="action" value="change_password">
          <div class="form-group"><label class="form-label">รหัสผ่านปัจจุบัน</label><input type="password" name="current_password" class="form-control" required></div>
          <div class="form-group"><label class="form-label">รหัสผ่านใหม่</label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
          <div class="form-group"><label class="form-label">ยืนยันรหัสผ่านใหม่</label><input type="password" name="confirm_password" class="form-control" required minlength="6"></div>
          <button type="submit" class="btn btn-warning w-100"><i class="bi bi-shield-lock-fill"></i> เปลี่ยนรหัสผ่าน</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
