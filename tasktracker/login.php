<?php
// login.php
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    } elseif (login($username, $password)) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    } else {
        $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}

$orgName = getSetting('org_name', 'กองการประปา เทศบาลนครภูเก็ต');
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>เข้าสู่ระบบ | ระบบติดตามงาน <?= htmlspecialchars($orgName) ?></title>
<link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/logo.png">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
  .login-waves { position:absolute; bottom:0; left:0; width:100%; overflow:hidden; line-height:0; }
  .login-waves svg { position:relative; display:block; width:calc(100% + 1.3px); height:80px; }
  .login-float { animation: float 6s ease-in-out infinite; }
  @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-10px)} }
</style>
</head>
<body>
<div class="login-page">
  
  <!-- Animated Circles BG -->
  <div style="position:absolute;top:-60px;right:-60px;width:300px;height:300px;border-radius:50%;background:rgba(255,255,255,.05);pointer-events:none;"></div>
  <div style="position:absolute;bottom:-80px;left:-80px;width:400px;height:400px;border-radius:50%;background:rgba(255,255,255,.04);pointer-events:none;"></div>

  <div class="login-card login-float">
    <!-- Logo & Org Name -->
    <div class="login-logo">
      <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="<?= htmlspecialchars($orgName) ?>">
      <div class="login-org"><?= htmlspecialchars($orgName) ?></div>
      <div class="login-org-sub">Water Supply Division · Phuket City Municipality</div>
    </div>

    <h2 class="login-title"><i class="bi bi-shield-lock" style="color:var(--primary-500)"></i> เข้าสู่ระบบ</h2>
    <p class="login-subtitle">ระบบติดตามงาน กองการประปา เทศบาลนครภูเก็ต</p>

    <?php if ($error): ?>
    <div class="alert alert-danger" data-auto-dismiss="5000">
      <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
      <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">

      <div class="form-group">
        <label class="form-label">ชื่อผู้ใช้</label>
        <div class="login-input-wrap">
          <i class="bi bi-person-fill"></i>
          <input type="text" name="username" class="form-control"
                 placeholder="กรอกชื่อผู้ใช้"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 autocomplete="username" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">รหัสผ่าน</label>
        <div class="login-input-wrap" style="position:relative">
          <i class="bi bi-lock-fill"></i>
          <input type="password" name="password" id="passwordInput" class="form-control"
                 placeholder="กรอกรหัสผ่าน"
                 autocomplete="current-password" required>
          <button type="button" id="togglePwd" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--gray-400);font-size:18px;">
            <i class="bi bi-eye-slash" id="eyeIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="login-btn">
        <i class="bi bi-box-arrow-in-right"></i> เข้าสู่ระบบ
      </button>
    </form>

    <div style="text-align:center;margin-top:20px;font-size:12px;color:var(--gray-400)">
      <i class="bi bi-info-circle"></i>
      ติดต่อผู้ดูแลระบบหากไม่สามารถเข้าสู่ระบบได้
    </div>

    <div style="text-align:center;margin-top:24px;padding-top:16px;border-top:1px solid var(--gray-100)">
      <a href="test_login.php" class="btn btn-outline-primary btn-sm" style="border-radius:20px;padding:6px 20px">
        <i class="bi bi-shield-lock-fill"></i> เข้าสู่ระบบสำหรับทดสอบ (Test Login)
      </a>
    </div>
  </div>

  <div class="login-waves">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
      <path d="M0,0V46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5C438.64,32.43,512.34,53.67,583,72.05c69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1113-14.29,1200,52.47V0Z" fill="rgba(255,255,255,0.07)"></path>
    </svg>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"></script>
<script>
(function(){
  const pwdInput = document.getElementById('passwordInput');
  const toggleBtn = document.getElementById('togglePwd');
  const eyeIcon  = document.getElementById('eyeIcon');
  if(toggleBtn){
    toggleBtn.addEventListener('click', function(){
      const isText = pwdInput.type === 'text';
      pwdInput.type = isText ? 'password' : 'text';
      eyeIcon.className = isText ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
  }

  // Auto-dismiss alerts
  document.querySelectorAll('[data-auto-dismiss]').forEach(el => {
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transition = 'opacity .5s';
      setTimeout(() => el.remove(), 500);
    }, parseInt(el.dataset.autoDismiss || 4000));
  });
})();
</script>
</body>
</html>
