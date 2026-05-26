<?php
// config/auth.php - Authentication & Session Helpers
ob_start();

require_once __DIR__ . '/database.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isDirector() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'director';
}

function isHead() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'head';
}

// admin or director: can see/edit/delete all projects
function isSuperUser() {
    return isAdmin() || isDirector();
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '/index.php?error=unauthorized');
        exit;
    }
}

function canEditProject($projectId) {
    if (!isLoggedIn()) return false;
    if (isSuperUser()) return true;

    $user = getCurrentUser();
    if (!$user) return false;
    $pdo = getDB();

    if (isHead()) {
        if (empty($user['department_id'])) return false;
        $stmt = $pdo->prepare("SELECT 1 FROM project_divisions pd JOIN divisions dv ON pd.division_id = dv.id WHERE pd.project_id = ? AND dv.department_id = ?");
        $stmt->execute([$projectId, $user['department_id']]);
        return (bool)$stmt->fetchColumn();
    }

    if (empty($user['division_id'])) return false;
    $stmt = $pdo->prepare("SELECT 1 FROM project_divisions WHERE project_id = ? AND division_id = ?");
    $stmt->execute([$projectId, $user['division_id']]);
    return (bool)$stmt->fetchColumn();
}

function canDeleteProject() {
    return isAdmin();
}

// Returns division_id for regular users only; null means see-all or dept-scoped
function getUserDivisionId() {
    if (!isLoggedIn()) return null;
    if (isAdmin() || isDirector() || isHead()) return null;
    $user = getCurrentUser();
    return $user['division_id'] ?? null;
}

// Returns department_id for head role; null for admin/director (see all) or user (division-scoped)
function getUserDepartmentId() {
    if (!isLoggedIn()) return null;
    if (isAdmin() || isDirector()) return null;
    $user = getCurrentUser();
    return $user['department_id'] ?? null;
}

// User can view a project:
// - Not logged in: allowed (public read-only)
// - Admin / Director: always
// - Head: any project whose division belongs to their department
// - User: only if their division is assigned to it
function canViewProject($projectId) {
    if (!isLoggedIn()) return true;
    if (isSuperUser()) return true;

    $user = getCurrentUser();
    if (!$user) return false;
    $pdo = getDB();

    if (isHead()) {
        if (empty($user['department_id'])) return false;
        $stmt = $pdo->prepare("SELECT 1 FROM project_divisions pd JOIN divisions dv ON pd.division_id = dv.id WHERE pd.project_id = ? AND dv.department_id = ?");
        $stmt->execute([$projectId, $user['department_id']]);
        return (bool)$stmt->fetchColumn();
    }

    if (empty($user['division_id'])) return false;
    $stmt = $pdo->prepare("SELECT 1 FROM project_divisions WHERE project_id = ? AND division_id = ?");
    $stmt->execute([$projectId, $user['division_id']]);
    return (bool)$stmt->fetchColumn();
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    static $user = null;
    if ($user === null) {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT u.*, d.name as department_name, dv.name as division_name 
                               FROM users u 
                               LEFT JOIN departments d ON u.department_id = d.id
                               LEFT JOIN divisions dv ON u.division_id = dv.id
                               WHERE u.id = ? AND u.is_active = 1");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
    return $user;
}

function login($username, $password) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['username']  = $user['username'];
        
        // Update last login
        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

        // Telegram notification — ส่งตรงๆ เหมือน logout (ไม่ใช้ deferred session)
        $time = thaiDate(date('Y-m-d H:i:s'), 'datetime');
        $role = match($user['role']) {
            'admin'    => '👑 Admin',
            'director' => '🏛️ ผอ.กอง',
            'head'     => '👨‍💼 หัวหน้าฝ่าย',
            default    => '👤 User',
        };
        $msg  = "🔐 <b>เข้าสู่ระบบ</b>\n";
        $msg .= "━━━━━━━━━━━━━━━\n";
        $msg .= "{$role} <b>{$user['full_name']}</b>\n";
        $msg .= "🕐 {$time}";
        sendTelegram($msg);

        return true;
    }
    return false;
}

function logout() {
    if (isLoggedIn()) {
        $user = getCurrentUser();
        if ($user) {
            $time = thaiDate(date('Y-m-d H:i:s'), 'datetime');
            $role = match($user['role']) {
                'admin'    => '👑 Admin',
                'director' => '🏛️ ผอ.กอง',
                'head'     => '👨‍💼 หัวหน้าฝ่าย',
                default    => '👤 User',
            };
            $msg  = "🚪 <b>ออกจากระบบ</b>\n";
            $msg .= "━━━━━━━━━━━━━━━\n";
            $msg .= "{$role} <b>{$user['full_name']}</b>\n";
            $msg .= "🕐 {$time}";
            sendTelegram($msg);
        }
    }
    session_destroy();
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// CSRF Token
function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Define base URL - always points to the app root regardless of which subdirectory is running
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Find the Task Tracker root from any subdirectory depth
    $scriptDir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRoot   = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    $appPath   = str_replace($docRoot, '', $scriptDir);
    $appPath   = '/' . trim($appPath, '/');
    define('BASE_URL', $protocol . '://' . $host . $appPath);
}
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_TYPES', ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'xls', 'xlsx']);
