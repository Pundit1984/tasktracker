<?php
// projects/delete.php
require_once __DIR__ . '/../config/auth.php';
requireLogin();
if (!canDeleteProject()) {
    $_SESSION['flash_msg']  = 'คุณไม่มีสิทธิ์ลบโครงการ';
    $_SESSION['flash_type'] = 'danger';
    header('Location: ' . BASE_URL . '/projects/list.php'); exit;
}
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
if ($id && verifyCSRF($_GET['csrf'] ?? '')) {
    // ดึงข้อมูลโครงการก่อนลบเพื่อเก็บไว้ส่งแจ้งเตือน
    $stmt = $pdo->prepare("SELECT name, project_code FROM projects WHERE id=?");
    $stmt->execute([$id]);
    $project = $stmt->fetch();

    $pdo->prepare("UPDATE projects SET is_deleted=1, updated_by=? WHERE id=?")->execute([$_SESSION['user_id'], $id]);

    if ($project) {
        $userName = $_SESSION['user_name'] ?? 'ผู้ดูแลระบบ';
        $msg  = "🗑️ <b>มีการลบโครงการออกจากระบบ</b>\n";
        $msg .= "━━━━━━━━━━━━━━━\n";
        $msg .= "📁 <b>ชื่อ:</b> " . htmlspecialchars($project['name']) . "\n";
        $msg .= "🆔 <b>รหัส:</b> " . htmlspecialchars($project['project_code']) . "\n";
        $msg .= "👤 <b>โดย:</b> " . htmlspecialchars($userName);
        sendTelegram($msg);
    }

    $_SESSION['flash_msg']  = 'ลบโครงการเรียบร้อยแล้ว';
    $_SESSION['flash_type'] = 'success';
}
header('Location: ' . BASE_URL . '/projects/list.php'); exit;
