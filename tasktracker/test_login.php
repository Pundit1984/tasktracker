<?php
// test_login.php - Fast Login for Testing
require_once __DIR__ . '/config/auth.php';

// Handle auto-login if user_id is provided
if (isset($_GET['login_user_id'])) {
    $uid = (int)$_GET['login_user_id'];
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
    $stmt->execute([$uid]);
    $user = $stmt->fetch();

    if ($user) {
        // Log them in with standard session keys
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['username']  = $user['username'];
        
        // Update last login
        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

        $_SESSION['flash_msg'] = "ล็อกอินทดสอบในฐานะ: " . $user['full_name'];
        $_SESSION['flash_type'] = 'success';
        
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Test Login';
$publicPage = true;
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();
$users = $pdo->query("SELECT u.*, d.name as dept_name, dv.name as div_name FROM users u 
                      LEFT JOIN departments d ON u.department_id = d.id 
                      LEFT JOIN divisions dv ON u.division_id = dv.id 
                      WHERE u.is_active = 1 
                      ORDER BY u.role, u.username")->fetchAll();
?>

<div style="max-width: 600px; margin: 40px auto;" class="fade-in-up">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="bi bi-shield-lock-fill"></i> ระบบเข้าสู่ระบบสำหรับทดสอบ (Test Login)</span>
        </div>
        <div class="card-body">
            <p class="text-muted mb-20">คลิกที่รายชื่อผู้ใช้ด้านล่างเพื่อเข้าสู่ระบบทันทีโดยไม่ต้องใส่รหัสผ่าน</p>
            
            <div style="display: grid; gap: 12px;">
                <?php foreach ($users as $u): 
                    $color = ($u['role'] === 'admin') ? 'var(--primary-600)' : 'var(--success)';
                    $icon  = ($u['role'] === 'admin') ? 'bi-person-badge-fill' : 'bi-person-fill';
                ?>
                <a href="test_login.php?login_user_id=<?= $u['id'] ?>" 
                   style="display: flex; align-items: center; padding: 16px; border: 1px solid var(--gray-200); border-radius: var(--radius-md); text-decoration: none; color: inherit; transition: var(--transition);"
                   onmouseover="this.style.borderColor='<?= $color ?>'; this.style.backgroundColor='var(--gray-50)';"
                   onmouseout="this.style.borderColor='var(--gray-200)'; this.style.backgroundColor='transparent';">
                    
                    <div style="width: 48px; height: 48px; background: <?= $color ?>15; color: <?= $color ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-right: 16px;">
                        <i class="bi <?= $icon ?>"></i>
                    </div>
                    
                    <div style="flex: 1;">
                        <div style="font-weight: 700; font-size: 16px; color: var(--gray-800);"><?= htmlspecialchars($u['full_name']) ?></div>
                        <div style="font-size: 13px; color: var(--gray-500);">
                            Username: <strong><?= htmlspecialchars($u['username']) ?></strong> &bull; สิทธิ์: <?= $u['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'เจ้าหน้าที่' ?>
                        </div>
                        <?php if ($u['dept_name']): ?>
                        <div style="font-size: 12px; color: var(--primary-500); margin-top: 2px;">
                            <i class="bi bi-building"></i> <?= htmlspecialchars($u['dept_name']) ?> 
                            <?= $u['div_name'] ? ' &rsaquo; ' . htmlspecialchars($u['div_name']) : '' ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div style="color: var(--gray-300);">
                        <i class="bi bi-chevron-right"></i>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            
            <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--gray-100);">
                <a href="login.php" class="btn btn-outline-secondary w-100">กลับไปหน้าล็อกอินปกติ</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/header.php'; ?>
