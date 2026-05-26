<?php
/**
 * update_fy2569.php — อัปเดต current_fiscal_year เป็น 2569
 * รันครั้งเดียว แล้วลบไฟล์นี้ทิ้ง
 */
require_once __DIR__ . '/config/database.php';

$pdo    = getDB();
$before = getSetting('current_fiscal_year', '-');

$stmt = $pdo->prepare("UPDATE settings SET setting_value='2569', updated_at=NOW() WHERE setting_key='current_fiscal_year'");
$ok   = $stmt->execute();
$rows = $stmt->rowCount();

$after = getSetting('current_fiscal_year', '-');
?>
<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8">
<title>อัปเดตปีงบประมาณ 2569</title>
<style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f5f6fa;margin:0}
.box{background:#fff;border-radius:16px;padding:36px 44px;box-shadow:0 8px 32px rgba(0,0,0,.1);max-width:420px;width:100%;text-align:center}
a{display:inline-block;margin-top:20px;padding:10px 24px;background:#1A1A2E;color:#fff;border-radius:8px;text-decoration:none;font-weight:600}</style>
</head><body><div class="box">
<?php if ($ok && $rows > 0): ?>
  <div style="font-size:56px">✅</div>
  <h2 style="color:#276749">อัปเดตสำเร็จ!</h2>
  <p>ปีงบประมาณ: <b style="color:#c00"><?= $before ?></b> → <b style="color:#276749"><?= $after ?></b></p>
  <p style="color:#888;font-size:13px">ข้อมูลโครงการปีงบ 2568 ยังคงอยู่ครบถ้วน</p>
  <p style="color:#c00;font-size:13px">⚠️ กรุณาลบไฟล์นี้ออกทันที</p>
<?php else: ?>
  <div style="font-size:56px">ℹ️</div>
  <h2 style="color:#2b6cb0">ไม่มีการเปลี่ยนแปลง</h2>
  <p>ค่าปัจจุบัน: <b><?= $after ?></b> (อาจเป็น 2569 อยู่แล้ว หรือไม่พบ key)</p>
<?php endif; ?>
  <a href="index.php">← กลับหน้าหลัก</a>
</div></body></html>
