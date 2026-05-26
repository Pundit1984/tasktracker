<?php
// admin/settings.php - System Settings
$pageTitle  = 'ตั้งค่าระบบ';
$activeMenu = 'settings';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keys = ['org_name','org_name_en','current_fiscal_year','items_per_page', 'telegram_bot_token', 'telegram_chat_id'];
    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            $v = trim($_POST[$k]);
            $existing = $pdo->prepare("SELECT id FROM settings WHERE setting_key=?");
            $existing->execute([$k]);
            if ($existing->fetch()) {
                $pdo->prepare("UPDATE settings SET setting_value=? WHERE setting_key=?")->execute([$v,$k]);
            } else {
                $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?)")->execute([$k,$v]);
            }
        }
    }
    $_SESSION['flash_msg'] = 'บันทึกการตั้งค่าเรียบร้อยแล้ว'; $_SESSION['flash_type'] = 'success';
    header('Location: settings.php'); exit;
}

$settings = [];
$rows = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
foreach ($rows as $r) { $settings[$r['setting_key']] = $r['setting_value']; }
?>

<div style="max-width:700px;margin:0 auto" class="fade-in-up">
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="bi bi-gear-fill"></i> ตั้งค่าระบบ</span></div>
    <div class="card-body">
      <form method="POST">
        <!-- องค์กร -->
        <div style="padding:16px;background:var(--primary-50);border-radius:var(--radius-md);margin-bottom:20px;border-left:4px solid var(--primary-500)">
          <h3 style="font-size:15px;font-weight:700;color:var(--primary-700);margin-bottom:16px"><i class="bi bi-building"></i> ข้อมูลองค์กร</h3>
          <div class="form-group"><label class="form-label">ชื่อองค์กร (ภาษาไทย)</label><input type="text" name="org_name" class="form-control" value="<?= htmlspecialchars($settings['org_name'] ?? '') ?>"></div>
          <div class="form-group"><label class="form-label">ชื่อองค์กร (ภาษาอังกฤษ)</label><input type="text" name="org_name_en" class="form-control" value="<?= htmlspecialchars($settings['org_name_en'] ?? '') ?>"></div>
        </div>

        <!-- ปีงบประมาณ -->
        <div style="padding:16px;background:var(--primary-50);border-radius:var(--radius-md);margin-bottom:20px;border-left:4px solid var(--primary-500)">
          <h3 style="font-size:15px;font-weight:700;color:var(--primary-700);margin-bottom:16px"><i class="bi bi-calendar3"></i> การตั้งค่าปีงบประมาณ</h3>
          <div class="form-group mb-0"><label class="form-label">ปีงบประมาณปัจจุบัน</label><input type="number" name="current_fiscal_year" class="form-control" value="<?= htmlspecialchars($settings['current_fiscal_year'] ?? currentFiscalYear()) ?>" min="2560" max="2580"><div class="form-hint">ปีงบประมาณไทย (พ.ศ.)</div></div>
        </div>

        <!-- Telegram -->
        <div style="padding:16px;background:#E3F2FD;border-radius:var(--radius-md);margin-bottom:20px;border-left:4px solid #1976D2">
          <h3 style="font-size:15px;font-weight:700;color:#1565C0;margin-bottom:16px"><i class="bi bi-telegram"></i> การแจ้งเตือน Telegram</h3>
          <div class="form-group">
            <label class="form-label">Bot Token</label>
            <input type="password" name="telegram_bot_token" class="form-control" value="<?= htmlspecialchars($settings['telegram_bot_token'] ?? '') ?>" placeholder="ตัวอย่าง: 123456789:ABCDefgh-IJKLmno...">
            <div class="form-hint">รับได้จาก @BotFather ใน Telegram</div>
          </div>
          <div class="form-group mb-0">
            <label class="form-label">Chat ID</label>
            <input type="text" name="telegram_chat_id" class="form-control" value="<?= htmlspecialchars($settings['telegram_chat_id'] ?? '') ?>" placeholder="ตัวอย่าง: -100123456789">
            <div class="form-hint">ระบุไอดีกลุ่มหรือไอดีผู้ใช้ที่จะให้บอทส่งข้อความหา</div>
          </div>
        </div>

        <!-- ทั่วไป -->
        <div style="padding:16px;background:#E8F5E9;border-radius:var(--radius-md);margin-bottom:20px;border-left:4px solid var(--success)">
          <h3 style="font-size:15px;font-weight:700;color:#1B5E20;margin-bottom:16px"><i class="bi bi-sliders"></i> การตั้งค่าทั่วไป</h3>
          <div class="form-group mb-0">
            <label class="form-label">จำนวนรายการต่อหน้า</label>
            <select name="items_per_page" class="form-control">
              <?php foreach([10,15,20,25,50] as $n): ?><option value="<?=$n?>" <?=($settings['items_per_page']??15)==$n?'selected':''?>><?=$n?> รายการ</option><?php endforeach; ?>
            </select>
          </div>
        </div>

        <div style="text-align:right">
          <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-save-fill"></i> บันทึกการตั้งค่า</button>
        </div>
      </form>
    </div>
  </div>

  <!-- System Info -->
  <div class="card mt-20">
    <div class="card-header"><span class="card-title"><i class="bi bi-info-circle-fill"></i> ข้อมูลระบบ</span></div>
    <div class="card-body">
      <table style="width:100%;font-size:14px">
        <tr><td style="padding:8px 0;color:var(--gray-500);width:40%">เวอร์ชันระบบ</td><td style="font-weight:600"><?= $settings['system_version'] ?? '1.0.0' ?></td></tr>
        <tr><td style="padding:8px 0;color:var(--gray-500)">PHP Version</td><td style="font-weight:600"><?= PHP_VERSION ?></td></tr>
        <tr><td style="padding:8px 0;color:var(--gray-500)">เวลาเซิร์ฟเวอร์</td><td style="font-weight:600"><?= thaiDate(date('Y-m-d H:i:s'), 'datetime') ?></td></tr>
        <tr><td style="padding:8px 0;color:var(--gray-500)">Database</td><td style="font-weight:600">MySQL / MariaDB</td></tr>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
