<?php
// projects/view.php - Project Detail + Progress Updates
$publicPage = true;
$pageTitle = 'รายละเอียดโครงการ';
$activeMenu = 'projects';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();

// ── Auto-migrate: สร้างตาราง project_update_images ถ้ายังไม่มี ──
$pdo->exec("CREATE TABLE IF NOT EXISTS `project_update_images` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `update_id`     INT NOT NULL,
  `project_id`    INT NOT NULL,
  `file_path`     VARCHAR(500) NOT NULL,
  `original_name` VARCHAR(500) DEFAULT '',
  `file_size`     INT DEFAULT 0,
  `sort_order`    INT DEFAULT 0,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`update_id`) REFERENCES `project_updates`(`id`) ON DELETE CASCADE,
  INDEX `idx_update_id` (`update_id`),
  INDEX `idx_project_id` (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
  header('Location: ' . BASE_URL . '/projects/list.php');
  exit;
}

$stmt = $pdo->prepare("SELECT * FROM projects WHERE id=? AND is_deleted=0");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) {
  header('Location: ' . BASE_URL . '/projects/list.php');
  exit;
}

// Access control: non-admin users can only view projects assigned to their division
if (!canViewProject($id)) {
  $_SESSION['flash_msg']  = 'คุณไม่มีสิทธิ์เข้าถึงโครงการนี้';
  $_SESSION['flash_type'] = 'error';
  header('Location: ' . BASE_URL . '/projects/list.php');
  exit;
}
$pageTitle = htmlspecialchars(mb_substr($project['name'], 0, 40));

// Divisions
$divs = $pdo->prepare("SELECT dv.id, dv.name, d.name as dept FROM project_divisions pd JOIN divisions dv ON pd.division_id=dv.id JOIN departments d ON dv.department_id=d.id WHERE pd.project_id=?");
$divs->execute([$id]);
$divisions = $divs->fetchAll();

// Attachments
$atts = $pdo->prepare("SELECT * FROM attachments WHERE project_id=? ORDER BY created_at DESC");
$atts->execute([$id]);
$attachments = $atts->fetchAll();

// Progress Updates
if (canEditProject($id) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_update'])) {
  $content = trim($_POST['update_content'] ?? '');
  $pct = max(0, min(100, (int) ($_POST['update_progress'] ?? $project['progress_percent'])));
  $title = trim($_POST['update_title'] ?? '');
  $problems = trim($_POST['update_problems'] ?? '');
  $solutions = trim($_POST['update_solutions'] ?? '');
  $newStatus = $_POST['update_status'] ?? $project['status'];
  $allowedStatuses = ['pending', 'in_progress', 'division_done', 'forwarded', 'completed', 'closed'];
  if (!in_array($newStatus, $allowedStatuses))
    $newStatus = $project['status'];
  if ($content) {

    // ถ้าเลือกส่งต่อหน่วยงาน — บันทึก handoff ก่อนเพื่อได้ handoff_id
    $toDivId = (int) ($_POST['handoff_to_division'] ?? 0);
    $handoffId = null;
    if ($newStatus === 'division_done' && $toDivId) {
      $user = getCurrentUser();
      $fromDivId = $user['division_id'] ?? null;
      $handoffNote = trim($_POST['handoff_note'] ?? '');

      // ดึงชื่อหน่วยงานปลายทาง
      $toDivName = $pdo->prepare("SELECT dv.name, d.name as dept FROM divisions dv JOIN departments d ON dv.department_id=d.id WHERE dv.id=?");
      $toDivName->execute([$toDivId]);
      $toDivRow = $toDivName->fetch();

      $pdo->prepare("INSERT INTO project_handoffs (project_id, from_division_id, to_division_id, note, created_by) VALUES (?,?,?,?,?)")
        ->execute([$id, $fromDivId, $toDivId, $handoffNote, $_SESSION['user_id']]);
      $handoffId = $pdo->lastInsertId();

      // เพิ่ม division ใหม่เข้าโครงการ (รับผิดชอบ)
      $pdo->prepare("INSERT IGNORE INTO project_divisions (project_id, division_id) VALUES (?,?)")
        ->execute([$id, $toDivId]);

      $newStatus = 'forwarded';
      // เติม content อัตโนมัติถ้าไม่ได้กรอก
      $handoffLine = "\n\n📤 ส่งต่องานไปยัง: " . ($toDivRow['dept'] ?? '') . " › " . ($toDivRow['name'] ?? '') . ($handoffNote ? "\nหมายเหตุ: $handoffNote" : '');
      $content .= $handoffLine;
      if (empty($title))
        $title = 'ส่งต่องานไปยัง ' . ($toDivRow['name'] ?? '');
    }

    $pdo->prepare("INSERT INTO project_updates (project_id, title, content, problems, solutions, progress_percent, image, handoff_id, created_by) VALUES (?,?,?,?,?,?,?,?,?)")
      ->execute([$id, $title, $content, $problems, $solutions, $pct, null, $handoffId, $_SESSION['user_id']]);
    $newUpdateId = (int) $pdo->lastInsertId();

    // ── อัปโหลดรูปภาพหลายรูป ─────────────────────────────────
    if (!empty($_FILES['update_images']['name'][0])) {
      $upDir = BASE_PATH . '/uploads/progress/' . $id . '/';
      if (!is_dir($upDir)) mkdir($upDir, 0755, true);
      $imgStmt = $pdo->prepare("INSERT INTO project_update_images (update_id, project_id, file_path, original_name, file_size) VALUES (?,?,?,?,?)");
      $allowedExt = ['jpg','jpeg','png','gif','webp'];
      foreach ($_FILES['update_images']['name'] as $idx => $fname) {
        if ($_FILES['update_images']['error'][$idx] !== UPLOAD_ERR_OK || !$fname) continue;
        $ext = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt)) continue;
        if ($_FILES['update_images']['size'][$idx] > MAX_FILE_SIZE) continue;
        $fn = uniqid('img_') . '.' . $ext;
        if (move_uploaded_file($_FILES['update_images']['tmp_name'][$idx], $upDir . $fn)) {
          $imgStmt->execute([$newUpdateId, $id, 'uploads/progress/'.$id.'/'.$fn, basename($fname), (int)$_FILES['update_images']['size'][$idx]]);
        }
      }
    }

    $pdo->prepare("UPDATE projects SET progress_percent=?, status=?, updated_by=? WHERE id=?")->execute([$pct, $newStatus, $_SESSION['user_id'], $id]);

    if ($newStatus === 'completed' && $project['status'] !== 'completed') {
      $_SESSION['show_celebration'] = true;
    }

    // Telegram Notification
    $userName = $_SESSION['user_name'] ?? 'เจ้าหน้าที่';
    $msg = "📈 <b>อัปเดตความคืบหน้าโครงการ</b>\n";
    $msg .= "━━━━━━━━━━━━━━━\n";
    $msg .= "📁 <b>ชื่อ:</b> " . htmlspecialchars($project['name']) . "\n";
    $msg .= "📍 <b>หัวข้อ:</b> " . ($title ? htmlspecialchars($title) : 'ไม่มีหัวข้อ') . "\n";
    $msg .= "📊 <b>ความคืบหน้าใหม่:</b> {$pct}%\n";
    $msg .= "🚩 <b>สถานะใหม่:</b> " . thaiStatus($newStatus) . "\n";
    $msg .= "👤 <b>โดย:</b> " . htmlspecialchars($userName) . "\n";
    if ($handoffId && isset($toDivRow)) {
      $msg .= "📤 <b>ส่งต่อไปยัง:</b> " . ($toDivRow['dept'] ?? '') . " › " . ($toDivRow['name'] ?? '') . "\n";
    }
    $msg .= "🔗 <a href='" . BASE_URL . "/projects/view.php?id={$id}'>ดูรายละเอียด</a>";
    sendTelegram($msg);

    $_SESSION['flash_msg'] = $handoffId ? 'บันทึกความคืบหน้าและส่งต่องานเรียบร้อยแล้ว' : 'บันทึกความคืบหน้าเรียบร้อยแล้ว';
    $_SESSION['flash_type'] = 'success';
    header('Location: ' . BASE_URL . '/projects/view.php?id=' . $id);
    exit;
  }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_update'])) {
  $_SESSION['flash_msg'] = 'คุณไม่มีสิทธิ์อัปเดตความคืบหน้าของโครงการนี้';
  $_SESSION['flash_type'] = 'danger';
  header('Location: ' . BASE_URL . '/projects/view.php?id=' . $id);
  exit;
}

// Handle edit progress update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_update'])) {
  $updId = (int) ($_POST['update_id'] ?? 0);
  $updRow = null;
  if ($updId) {
    $s = $pdo->prepare("SELECT * FROM project_updates WHERE id=? AND project_id=?");
    $s->execute([$updId, $id]);
    $updRow = $s->fetch();
  }
  if ($updRow && (isSuperUser() || ($updRow['created_by'] == ($_SESSION['user_id'] ?? 0)))) {
    $eTitle    = trim($_POST['edit_title']     ?? '');
    $eContent  = trim($_POST['edit_content']   ?? '');
    $eProblems = trim($_POST['edit_problems']  ?? '');
    $eSols     = trim($_POST['edit_solutions'] ?? '');
    $ePct      = max(0, min(100, (int) ($_POST['edit_progress'] ?? $updRow['progress_percent'])));
    if ($eContent) {
      $pdo->prepare("UPDATE project_updates SET title=?, content=?, problems=?, solutions=?, progress_percent=? WHERE id=?")
        ->execute([$eTitle, $eContent, $eProblems, $eSols, $ePct, $updId]);

      // ── ลบรูปที่เลือก ────────────────────────────────────────
      $deleteImgIds = array_map('intval', $_POST['delete_images'] ?? []);
      foreach ($deleteImgIds as $dImgId) {
        if (!$dImgId) continue;
        $imgRow = $pdo->prepare("SELECT * FROM project_update_images WHERE id=? AND update_id=?");
        $imgRow->execute([$dImgId, $updId]);
        $imgData = $imgRow->fetch();
        if ($imgData) {
          $fp = BASE_PATH . '/' . ltrim($imgData['file_path'], '/');
          if (file_exists($fp)) @unlink($fp);
          $pdo->prepare("DELETE FROM project_update_images WHERE id=?")->execute([$dImgId]);
        }
      }

      // ── เพิ่มรูปใหม่ ──────────────────────────────────────────
      if (!empty($_FILES['edit_images']['name'][0])) {
        $upDir = BASE_PATH . '/uploads/progress/' . $id . '/';
        if (!is_dir($upDir)) mkdir($upDir, 0755, true);
        $eImgStmt = $pdo->prepare("INSERT INTO project_update_images (update_id, project_id, file_path, original_name, file_size) VALUES (?,?,?,?,?)");
        $allowedExt = ['jpg','jpeg','png','gif','webp'];
        foreach ($_FILES['edit_images']['name'] as $idx => $fname) {
          if ($_FILES['edit_images']['error'][$idx] !== UPLOAD_ERR_OK || !$fname) continue;
          $ext = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
          if (!in_array($ext, $allowedExt)) continue;
          if ($_FILES['edit_images']['size'][$idx] > MAX_FILE_SIZE) continue;
          $fn = uniqid('img_') . '.' . $ext;
          if (move_uploaded_file($_FILES['edit_images']['tmp_name'][$idx], $upDir . $fn)) {
            $eImgStmt->execute([$updId, $id, 'uploads/progress/'.$id.'/'.$fn, basename($fname), (int)$_FILES['edit_images']['size'][$idx]]);
          }
        }
      }

      // ถ้าเป็น update ล่าสุด → อัพเดท project progress ด้วย
      $latestUpd = $pdo->prepare("SELECT id FROM project_updates WHERE project_id=? ORDER BY created_at DESC LIMIT 1");
      $latestUpd->execute([$id]);
      $latestRow = $latestUpd->fetch();
      if ($latestRow && $latestRow['id'] == $updId) {
        $pdo->prepare("UPDATE projects SET progress_percent=?, updated_by=? WHERE id=?")
          ->execute([$ePct, $_SESSION['user_id'], $id]);
      }
      $_SESSION['flash_msg']  = 'แก้ไขความคืบหน้าเรียบร้อยแล้ว';
      $_SESSION['flash_type'] = 'success';
    }
  } else {
    $_SESSION['flash_msg']  = 'ไม่มีสิทธิ์แก้ไขรายการนี้';
    $_SESSION['flash_type'] = 'danger';
  }
  header('Location: ' . BASE_URL . '/projects/view.php?id=' . $id);
  exit;
}

// Handle delete progress update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_update'])) {
  $updId = (int) ($_POST['update_id'] ?? 0);
  $updRow = null;
  if ($updId) {
    $s = $pdo->prepare("SELECT * FROM project_updates WHERE id=? AND project_id=?");
    $s->execute([$updId, $id]);
    $updRow = $s->fetch();
  }
  if ($updRow && (isSuperUser() || ($updRow['created_by'] == ($_SESSION['user_id'] ?? 0)))) {
    $pdo->prepare("DELETE FROM project_updates WHERE id=? AND project_id=?")->execute([$updId, $id]);
    $_SESSION['flash_msg']  = 'ลบรายการความคืบหน้าเรียบร้อยแล้ว';
    $_SESSION['flash_type'] = 'success';
  } else {
    $_SESSION['flash_msg']  = 'ไม่มีสิทธิ์ลบรายการนี้';
    $_SESSION['flash_type'] = 'danger';
  }
  header('Location: ' . BASE_URL . '/projects/view.php?id=' . $id);
  exit;
}

// Handle handoff (ส่งต่อหน่วยงาน)
if (canEditProject($id) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_handoff'])) {
  $toDivId = (int) ($_POST['handoff_to_division'] ?? 0);
  $note = trim($_POST['handoff_note'] ?? '');
  if ($toDivId) {
    $user = getCurrentUser();
    $fromDivId = $user['division_id'] ?? null;
    // บันทึก handoff
    $pdo->prepare("INSERT INTO project_handoffs (project_id, from_division_id, to_division_id, note, created_by) VALUES (?,?,?,?,?)")
      ->execute([$id, $fromDivId, $toDivId, $note, $_SESSION['user_id']]);
    // เพิ่ม division ใหม่เข้าโครงการ
    $pdo->prepare("INSERT IGNORE INTO project_divisions (project_id, division_id) VALUES (?,?)")
      ->execute([$id, $toDivId]);
    // อัพเดทสถานะเป็น forwarded
    $pdo->prepare("UPDATE projects SET status='forwarded', updated_by=? WHERE id=?")
      ->execute([$_SESSION['user_id'], $id]);
    $_SESSION['flash_msg'] = 'ส่งต่องานเรียบร้อยแล้ว';
    $_SESSION['flash_type'] = 'success';
  }
  header('Location: ' . BASE_URL . '/projects/view.php?id=' . $id);
  exit;
}


$updates = $pdo->prepare("
    SELECT pu.*, u.full_name,
           ph.to_division_id, ph.note as handoff_note,
           fd.name as handoff_from_div, td.name as handoff_to_div,
           td2.name as handoff_to_dept
    FROM project_updates pu
    LEFT JOIN users u ON pu.created_by=u.id
    LEFT JOIN project_handoffs ph ON pu.handoff_id=ph.id
    LEFT JOIN divisions fd ON ph.from_division_id=fd.id
    LEFT JOIN divisions td ON ph.to_division_id=td.id
    LEFT JOIN departments td2 ON td.department_id=td2.id
    WHERE pu.project_id=?
    ORDER BY pu.created_at DESC
");
$updates->execute([$id]);
$progressUpdates = $updates->fetchAll();

// โหลดรูปภาพทุก update ใน 1 query
$allImgsStmt = $pdo->prepare("SELECT * FROM project_update_images WHERE project_id=? ORDER BY update_id, sort_order, id");
$allImgsStmt->execute([$id]);
$imgsByUpdate = [];
foreach ($allImgsStmt->fetchAll() as $imgRow) {
  $imgsByUpdate[(int)$imgRow['update_id']][] = $imgRow;
}

// Handoff history
$handoffs = $pdo->prepare("SELECT ph.*, u.full_name as by_name, fd.name as from_div, td.name as to_div FROM project_handoffs ph LEFT JOIN users u ON ph.created_by=u.id LEFT JOIN divisions fd ON ph.from_division_id=fd.id LEFT JOIN divisions td ON ph.to_division_id=td.id WHERE ph.project_id=? ORDER BY ph.created_at DESC");
$handoffs->execute([$id]);
$handoffHistory = $handoffs->fetchAll();

// All divisions for handoff dropdown (exclude inactive)
$allDivisions = $pdo->query("SELECT dv.id, dv.name, d.name as dept_name FROM divisions dv JOIN departments d ON dv.department_id=d.id WHERE dv.is_active=1 AND d.is_active=1 ORDER BY d.name, dv.name")->fetchAll();

$statusLabels = ['pending' => 'ยังไม่ดำเนินการ', 'in_progress' => 'กำลังดำเนินการ', 'division_done' => 'เสร็จในส่วนที่รับผิดชอบ', 'forwarded' => 'ส่งต่อหน่วยงานอื่น', 'completed' => 'ดำเนินการแล้วเสร็จ', 'closed' => 'ปิดเรื่อง'];
$statusClasses = ['pending' => 'badge-pending', 'in_progress' => 'badge-in_progress', 'division_done' => 'badge-division_done', 'forwarded' => 'badge-forwarded', 'completed' => 'badge-completed', 'closed' => 'badge-closed'];
function fileIcon($ext)
{
  $m = ['pdf' => 'bi-file-pdf-fill text-danger', 'jpg' => 'bi-image text-success', 'jpeg' => 'bi-image text-success', 'png' => 'bi-image text-success', 'doc' => 'bi-file-word-fill text-primary', 'docx' => 'bi-file-word-fill text-primary', 'xls' => 'bi-file-excel-fill text-success', 'xlsx' => 'bi-file-excel-fill text-success'];
  return $m[$ext] ?? 'bi-file-earmark-fill text-muted';
}
function pColor($p)
{
  return $p >= 80 ? 'success' : ($p >= 40 ? '' : 'warning');
}

?>

<div class="d-flex align-center justify-between mb-20 fade-in-up" style="flex-wrap:wrap;gap:12px">
  <div>
    <a href="<?= BASE_URL ?>/projects/list.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i>
      รายการโครงการ</a>
  </div>
  <div class="d-flex gap-10">
    <?php if (canEditProject($id)): ?>
      <a href="<?= BASE_URL ?>/projects/edit.php?id=<?= $id ?>" class="btn btn-secondary"><i
          class="bi bi-pencil-fill"></i> แก้ไข</a>
      <?php if (canDeleteProject()): ?>
        <button
          onclick="confirmDelete('<?= BASE_URL ?>/projects/delete.php?id=<?= $id ?>&csrf=<?= generateCSRF() ?>','ยืนยันการลบโครงการนี้?')"
          class="btn btn-danger"><i class="bi bi-trash3-fill"></i> ลบ</button>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Project Header Card -->
<div class="card mb-20 fade-in-up" style="border-top:5px solid var(--primary-500)">
  <div class="card-body">
    <div class="d-flex justify-between align-center" style="flex-wrap:wrap;gap:12px;margin-bottom:20px">
      <div style="flex:1">
        <div style="font-size:12px;color:var(--gray-400);font-weight:600;letter-spacing:1px;margin-bottom:4px">
          <?= htmlspecialchars($project['project_code'] ?? '') ?> &bull; ปีงบประมาณ <?= $project['fiscal_year'] ?>
        </div>
        <h2 style="font-size:20px;font-weight:800;color:var(--gray-900);line-height:1.35">
          <?= htmlspecialchars($project['name']) ?>
        </h2>
      </div>
      <span class="badge <?= $statusClasses[$project['status']] ?? 'badge-pending' ?>"
        style="font-size:14px;padding:6px 16px">
        <?= $statusLabels[$project['status']] ?? $project['status'] ?>
      </span>
    </div>

    <!-- Progress -->
    <?php
    $pPct = (int) $project['progress_percent'];
    $pFillClass = $pPct >= 80 ? 'fill-success' : ($pPct >= 40 ? '' : 'fill-warning');
    $pPctClass = $pPct >= 80 ? 'pct-color-success' : ($pPct >= 40 ? '' : 'pct-color-warning');
    ?>
    <div class="progress-hero-wrap">
      <div class="progress-hero-header">
        <span class="progress-hero-label"><i class="bi bi-bar-chart-fill"></i> ความคืบหน้า</span>
        <span class="progress-hero-pct <?= $pPctClass ?>"><?= $pPct ?>%</span>
      </div>
      <div class="progress-hero-track">
        <div class="progress-hero-fill <?= $pFillClass ?>" style="width:<?= $pPct ?>%"></div>
      </div>
    </div>


    <!-- Info Grid -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px">
      <div style="padding:14px;background:var(--gray-50);border-radius:var(--radius-md)">
        <div style="font-size:11px;color:var(--gray-400);font-weight:700;text-transform:uppercase;margin-bottom:4px"><i
            class="bi bi-cash-coin"></i> งบประมาณ</div>
        <div style="font-size:20px;font-weight:800;color:var(--primary-700)"><?= number_format($project['budget']) ?>
        </div>
        <div style="font-size:12px;color:var(--gray-400)">บาท</div>
      </div>
      <div style="padding:14px;background:var(--gray-50);border-radius:var(--radius-md)">
        <div style="font-size:11px;color:var(--gray-400);font-weight:700;text-transform:uppercase;margin-bottom:4px"><i
            class="bi bi-calendar-check"></i> วันเริ่ม</div>
        <div style="font-size:16px;font-weight:700"><?= thaiDate($project['start_date']) ?></div>
      </div>
      <div style="padding:14px;background:var(--gray-50);border-radius:var(--radius-md)">
        <div style="font-size:11px;color:var(--gray-400);font-weight:700;text-transform:uppercase;margin-bottom:4px"><i
            class="bi bi-calendar-x"></i> วันสิ้นสุด</div>
        <div style="font-size:16px;font-weight:700"><?= thaiDate($project['end_date']) ?></div>
      </div>
      <div style="padding:14px;background:var(--gray-50);border-radius:var(--radius-md)">
        <div style="font-size:11px;color:var(--gray-400);font-weight:700;text-transform:uppercase;margin-bottom:4px"><i
            class="bi bi-clock"></i> อัปเดตล่าสุด</div>
        <div style="font-size:13px;font-weight:600"><?= thaiDate($project['updated_at'], 'datetime') ?></div>
      </div>
    </div>
  </div>
</div>

<!-- Divisions + Desc -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px" class="fade-in-up">
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="bi bi-building"></i> หน่วยงานรับผิดชอบ</span></div>
    <div class="card-body">
      <?php if (empty($divisions)): ?>
        <p class="text-muted">ยังไม่ได้กำหนดหน่วยงาน</p>
      <?php else:
        foreach ($divisions as $d): ?>
          <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--gray-100)">
            <div style="flex:1">
              <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
                <?= divBadgeHtml($d['id'], $d['name']) ?>
              </div>
              <small class="text-muted" style="margin-left:4px"><i class="bi bi-building"></i>
                <?= htmlspecialchars($d['dept']) ?></small>
            </div>
          </div>
        <?php endforeach; endif; ?>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="bi bi-card-text"></i> รายละเอียด</span></div>
    <div class="card-body">
      <?php if ($project['description']): ?>
        <p style="font-size:14px;color:var(--gray-700);line-height:1.7">
          <?= nl2br(htmlspecialchars($project['description'])) ?>
        </p>
      <?php endif; ?>
      <?php if ($project['notes']): ?>
        <div style="margin-top:12px;padding:10px;background:var(--primary-50);border-radius:var(--radius-sm)">
          <strong style="font-size:12px;color:var(--primary-700)">หมายเหตุ:</strong>
          <p style="font-size:13px;color:var(--gray-600);margin-top:4px"><?= nl2br(htmlspecialchars($project['notes'])) ?>
          </p>
        </div>
      <?php endif; ?>
      <?php if ($project['status'] === 'closed' && $project['close_reason']): ?>
        <div
          style="margin-top:12px;padding:10px;background:#FEF2F2;border-radius:var(--radius-sm);border-left:3px solid var(--danger)">
          <strong style="font-size:12px;color:var(--danger)"><i class="bi bi-x-octagon-fill"></i>
            เหตุผลการปิดเรื่อง:</strong>
          <p style="font-size:13px;color:var(--gray-600);margin-top:4px">
            <?= nl2br(htmlspecialchars($project['close_reason'])) ?>
          </p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Attachments -->
<?php if (!empty($attachments)): ?>
  <div class="card mb-20 fade-in-up">
    <div class="card-header"><span class="card-title"><i class="bi bi-paperclip"></i> เอกสารแนบ</span></div>
    <div class="card-body" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px">
      <?php foreach ($attachments as $att):
        $ext = strtolower(pathinfo($att['original_name'], PATHINFO_EXTENSION));
        ?>
        <a href="<?= BASE_URL ?>/<?= htmlspecialchars($att['file_name']) ?>" target="_blank"
          style="display:flex;align-items:center;gap:10px;padding:12px;border:1px solid var(--gray-200);border-radius:var(--radius-md);color:var(--gray-700);transition:var(--transition)"
          onmouseover="this.style.borderColor='var(--primary-400)'" onmouseout="this.style.borderColor='var(--gray-200)'">
          <i class="bi <?= fileIcon($ext) ?>" style="font-size:24px"></i>
          <div style="flex:1;overflow:hidden">
            <div style="font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
              <?= htmlspecialchars($att['original_name']) ?>
            </div>
            <div style="font-size:11px;color:var(--gray-400)">
              <?= $att['file_size'] ? round($att['file_size'] / 1024, 1) . ' KB' : '' ?>
            </div>
          </div>
          <i class="bi bi-download" style="color:var(--primary-500)"></i>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<!-- Add Progress Update -->
<?php if (canEditProject($id)): ?>
  <div class="card mb-20 fade-in-up">
    <div class="card-header">
      <span class="card-title"><i class="bi bi-plus-square-fill"></i> อัปเดตความคืบหน้า</span>
    </div>
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data" id="updateProgressForm" novalidate>
        <input type="hidden" name="add_update" value="1">
        <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
        <div class="form-row form-row-2">
          <div class="form-group">
            <label class="form-label">หัวข้อ</label>
            <input type="text" name="update_title" class="form-control" placeholder="หัวข้อความคืบหน้า (ไม่บังคับ)">
          </div>
          <div class="form-group">
            <label class="form-label">ความคืบหน้า (%)</label>
            <select name="update_progress" class="form-control">
              <?php
              $opts = array_merge([0, 1], range(10, 100, 10));
              foreach ($opts as $v):
                ?>
                <option value="<?= $v ?>" <?= $v == $project['progress_percent'] ? 'selected' : '' ?>><?= $v ?>%</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row form-row-2">
          <div class="form-group">
            <label class="form-label"><i class="bi bi-flag-fill"></i> สถานะโครงการ</label>
            <select name="update_status" id="update_status" class="form-control">
              <?php foreach (['pending' => 'ยังไม่ดำเนินการ', 'in_progress' => 'กำลังดำเนินการ', 'division_done' => 'เสร็จในส่วนที่รับผิดชอบ', 'forwarded' => 'ส่งต่อหน่วยงานอื่น', 'completed' => 'ดำเนินการแล้วเสร็จ', 'closed' => 'ปิดเรื่อง'] as $k => $v): ?>
                <option value="<?= $k ?>" <?= $project['status'] === $k ? 'selected' : '' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"></div>
        </div>

        <!-- Handoff section: แสดงเมื่อเลือก division_done -->
        <div id="handoff_section"
          style="display:none;padding:16px;background:#F5F3FF;border-radius:var(--radius-md);margin-bottom:16px;border-left:4px solid #7C3AED">
          <div style="font-size:14px;font-weight:700;color:#5B21B6;margin-bottom:12px"><i class="bi bi-send-fill"></i>
            ส่งต่องานให้หน่วยงานอื่น</div>
          <div class="form-row form-row-2">
            <div class="form-group mb-0">
              <label class="form-label">หน่วยงานที่ส่งต่อ</label>
              <select name="handoff_to_division" id="handoff_to_division" class="form-control">
                <option value="">-- ไม่ส่งต่อ --</option>
                <?php
                $currentDept = '';
                foreach ($allDivisions as $div):
                  if ($div['dept_name'] !== $currentDept):
                    if ($currentDept !== '')
                      echo '</optgroup>';
                    echo '<optgroup label="' . htmlspecialchars($div['dept_name']) . '">';
                    $currentDept = $div['dept_name'];
                  endif;
                  ?>
                  <option value="<?= $div['id'] ?>"><?= htmlspecialchars($div['name']) ?></option>
                <?php endforeach;
                if ($currentDept)
                  echo '</optgroup>'; ?>
              </select>
            </div>
            <div class="form-group mb-0">
              <label class="form-label">หมายเหตุการส่งต่อ</label>
              <input type="text" name="handoff_note" class="form-control"
                placeholder="ระบุรายละเอียดที่ต้องดำเนินการต่อ...">
            </div>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">รายละเอียดความคืบหน้า <span class="required">*</span></label>
          <textarea name="update_content" id="update_content" class="form-control" rows="3"
            placeholder="อธิบายความคืบหน้าของโครงการ..." required></textarea>
          <div id="update_content_error" style="display:none;color:var(--danger);font-size:12px;margin-top:4px">
            <i class="bi bi-exclamation-circle-fill"></i> กรุณากรอกรายละเอียดความคืบหน้า
          </div>
        </div>
        <div class="form-row form-row-2">
          <div class="form-group">
            <label class="form-label">ปัญหาและอุปสรรค</label>
            <textarea name="update_problems" class="form-control" rows="2"
              placeholder="ระบุปัญหาที่พบ (ถ้ามี)"></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">แนวทางแก้ไข</label>
            <textarea name="update_solutions" class="form-control" rows="2"
              placeholder="ระบุแนวทางแก้ไข (ถ้ามี)"></textarea>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label"><i class="bi bi-images"></i> แนบรูปภาพ <small style="color:var(--gray-400)">(เลือกได้หลายรูป · JPG, PNG, GIF, WEBP · สูงสุด 10MB/รูป)</small></label>
          <div class="upload-zone" id="imgDropZone" style="padding:20px;cursor:pointer" onclick="document.getElementById('update_images_input').click()">
            <i class="bi bi-images" style="font-size:32px;color:var(--primary-400)"></i>
            <p style="margin:8px 0 2px;font-weight:600">คลิกหรือลากรูปมาวางที่นี่</p>
            <p style="font-size:12px;color:var(--gray-400);margin:0">เลือกได้หลายรูปพร้อมกัน</p>
            <input type="file" name="update_images[]" id="update_images_input" multiple accept=".jpg,.jpeg,.png,.gif,.webp" style="display:none">
          </div>
          <div id="imgPreviewWrap" style="display:none;margin-top:10px">
            <div style="font-size:12px;color:var(--gray-500);margin-bottom:6px"><i class="bi bi-eye"></i> ตัวอย่างรูปที่เลือก <span id="imgCount"></span></div>
            <div id="imgPreviewGrid" style="display:flex;flex-wrap:wrap;gap:8px"></div>
          </div>
        </div>
        <div style="text-align:right">
          <button type="submit" class="btn btn-success" onclick="return validateUpdateForm(event)"><i class="bi bi-check-circle-fill"></i> บันทึกความคืบหน้า</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
function validateUpdateForm(e) {
  var field = document.getElementById('update_content');
  var errMsg = document.getElementById('update_content_error');
  if (!field || field.value.trim() !== '') {
    if (errMsg) errMsg.style.display = 'none';
    if (field) field.style.borderColor = '';
    return true;
  }
  e.preventDefault();
  // แสดง error
  errMsg.style.display = 'block';
  field.style.borderColor = 'var(--danger)';
  // scroll ไปที่ฟิลด์
  field.scrollIntoView({ behavior: 'smooth', block: 'center' });
  field.focus();
  // ลบ error เมื่อเริ่มพิมพ์
  field.addEventListener('input', function() {
    if (field.value.trim()) {
      errMsg.style.display = 'none';
      field.style.borderColor = '';
    }
  }, { once: true });
  return false;
}
</script>

<!-- Progress Timeline -->
<div class="card fade-in-up">
  <div class="card-header">
    <span class="card-title"><i class="bi bi-clock-history"></i> ประวัติความคืบหน้า</span>
    <span class="badge badge-pending"><?= count($progressUpdates) ?> รายการ</span>
  </div>
  <div class="card-body">
    <?php if (empty($progressUpdates)): ?>
      <div class="text-center" style="padding:40px">
        <div style="font-size:48px;opacity:.2"><i class="bi bi-clock"></i></div>
        <p class="text-muted mt-10">ยังไม่มีการอัปเดตความคืบหน้า</p>
      </div>
    <?php else: ?>
      <div class="timeline">
        <?php foreach ($progressUpdates as $upd): ?>
          <div class="timeline-item">
            <div class="timeline-dot"
              style="<?= !empty($upd['handoff_id']) ? 'background:#7C3AED;border-color:#7C3AED' : '' ?>"></div>
            <div class="timeline-content">
              <div class="timeline-header">
                <div>
                  <?php if ($upd['title']): ?>
                    <div class="timeline-title"><?= htmlspecialchars($upd['title']) ?></div>
                  <?php endif; ?>
                  <small class="text-muted"><i class="bi bi-person-fill"></i>
                    <?= htmlspecialchars($upd['full_name'] ?? '-') ?></small>
                </div>
                <div style="text-align:right">
                  <div class="timeline-date"><?= thaiDate($upd['created_at'], 'datetime') ?></div>
                  <?php
                  $updPct = (int) $upd['progress_percent'];
                  $updPillClass = $updPct >= 80 ? 'pct-success' : ($updPct >= 40 ? 'pct-primary' : ($updPct > 0 ? 'pct-warning' : 'pct-danger'));
                  ?>
                  <span class="progress-pct-pill <?= $updPillClass ?>" style="margin-top:4px"><?= $updPct ?>%</span>
                  <?php if (isSuperUser() || ($upd['created_by'] == ($_SESSION['user_id'] ?? -1))): ?>
                  <div style="margin-top:6px;display:flex;gap:6px;justify-content:flex-end">
                    <button type="button"
                      class="btn btn-secondary btn-sm"
                      style="padding:3px 10px;font-size:12px"
                      onclick="openEditModal(<?= htmlspecialchars(json_encode([
                        'id'       => (int)$upd['id'],
                        'title'    => $upd['title'],
                        'content'  => $upd['content'],
                        'problems' => $upd['problems'],
                        'solutions'=> $upd['solutions'],
                        'progress' => (int)$upd['progress_percent'],
                        'images'   => array_map(function($img){
                                        return ['id'=>(int)$img['id'],'file_path'=>$img['file_path']];
                                      }, $imgsByUpdate[(int)$upd['id']] ?? []),
                      ]), ENT_QUOTES) ?>)">
                      <i class="bi bi-pencil-fill"></i> แก้ไข
                    </button>
                    <button type="button"
                      class="btn btn-danger btn-sm"
                      style="padding:3px 10px;font-size:12px"
                      onclick="confirmDeleteUpdate(<?= (int)$upd['id'] ?>)">
                      <i class="bi bi-trash3-fill"></i>
                    </button>
                  </div>
                  <?php endif; ?>
                </div>
              </div>
              <p class="timeline-text" style="font-weight:600;margin-bottom:8px">
                <?= nl2br(htmlspecialchars($upd['content'])) ?>
              </p>

              <?php if (!empty($upd['handoff_id'])): ?>
                <div
                  style="margin-bottom:10px;padding:10px 14px;background:#F5F3FF;border-radius:var(--radius-md);border-left:4px solid #7C3AED;display:flex;align-items:center;gap:10px">
                  <i class="bi bi-send-fill" style="color:#7C3AED;font-size:18px"></i>
                  <div>
                    <div style="font-size:12px;font-weight:700;color:#5B21B6">ส่งต่องานไปยัง</div>
                    <div style="font-size:14px;font-weight:700;color:#3B0764">
                      <?= htmlspecialchars($upd['handoff_to_dept'] ?? '') ?> ›
                      <?= htmlspecialchars($upd['handoff_to_div'] ?? '') ?>
                    </div>
                    <?php if ($upd['handoff_note']): ?>
                      <div style="font-size:12px;color:#6D28D9;margin-top:2px"><?= htmlspecialchars($upd['handoff_note']) ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endif; ?>

              <?php if ($upd['problems']): ?>
                <div
                  style="margin-bottom:8px;padding:8px;background:#FFF3E0;border-radius:var(--radius-sm);border-left:3px solid #FF9800">
                  <strong style="font-size:12px;color:#E65100"><i class="bi bi-exclamation-triangle-fill"></i>
                    ปัญหาและอุปสรรค:</strong>
                  <p style="font-size:13px;color:var(--gray-700);margin-top:2px">
                    <?= nl2br(htmlspecialchars($upd['problems'])) ?>
                  </p>
                </div>
              <?php endif; ?>

              <?php if ($upd['solutions']): ?>
                <div
                  style="margin-bottom:8px;padding:8px;background:#E8F5E9;border-radius:var(--radius-sm);border-left:3px solid #4CAF50">
                  <strong style="font-size:12px;color:#1B5E20"><i class="bi bi-lightbulb-fill"></i> แนวทางแก้ไข:</strong>
                  <p style="font-size:13px;color:var(--gray-700);margin-top:2px">
                    <?= nl2br(htmlspecialchars($upd['solutions'])) ?>
                  </p>
                </div>
              <?php endif; ?>

              <?php
              // รวมรูปจากตาราง project_update_images + legacy image column
              $updImgs = $imgsByUpdate[(int)$upd['id']] ?? [];
              if ($upd['image'] && empty($updImgs)) {
                $updImgs = [['id' => 0, 'file_path' => $upd['image'], 'original_name' => 'รูปภาพ']];
              }
              if (!empty($updImgs)):
              $imgCount = count($updImgs);
              ?>
              <div style="margin-top:10px">
                <div style="display:grid;grid-template-columns:repeat(<?= min($imgCount,3) ?>,1fr);gap:6px;max-width:480px">
                  <?php foreach ($updImgs as $imgIdx => $img):
                    $imgUrl = BASE_URL . '/' . htmlspecialchars($img['file_path']);
                    $isExtra = ($imgIdx >= 3 && $imgCount > 4);
                    $isLast3 = ($imgIdx === 3 && $imgCount > 4);
                  ?>
                  <div style="position:relative;aspect-ratio:1;overflow:hidden;border-radius:var(--radius-md);cursor:pointer;background:#f0f0f0<?= $isExtra ? ';display:none' : '' ?>"
                       onclick="openLightbox('<?= $imgUrl ?>',<?= $imgIdx ?>,<?= htmlspecialchars(json_encode(array_column($updImgs,'file_path')), ENT_QUOTES) ?>)">
                    <img src="<?= $imgUrl ?>" alt="รูปที่ <?= $imgIdx+1 ?>"
                         style="width:100%;height:100%;object-fit:cover;transition:.2s"
                         onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform=''">
                    <?php if ($isLast3): ?>
                    <div style="position:absolute;inset:0;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;color:#fff;font-size:22px;font-weight:800;pointer-events:none">
                      +<?= $imgCount - 3 ?>
                    </div>
                    <?php endif; ?>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php if ($imgCount > 1): ?>
                <div style="font-size:11px;color:var(--gray-400);margin-top:4px"><i class="bi bi-images"></i> <?= $imgCount ?> รูป · คลิกเพื่อดูขนาดเต็ม</div>
                <?php endif; ?>
              </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- ── Edit Progress Modal ─────────────────────────────── -->
<div id="editUpdateModal" style="display:none;position:fixed;inset:0;z-index:9000;background:rgba(0,0,0,.45);overflow-y:auto;padding:30px 16px">
  <div style="max-width:640px;margin:0 auto;background:#fff;border-radius:var(--radius-lg);box-shadow:0 20px 60px rgba(0,0,0,.25);animation:fadeInUp .2s ease">
    <!-- Modal Header -->
    <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 24px;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:16px;font-weight:700;color:var(--gray-900);margin:0"><i class="bi bi-pencil-square" style="color:var(--primary-500)"></i> แก้ไขความคืบหน้า</h3>
      <button type="button" onclick="closeEditModal()" style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--gray-400);line-height:1">&times;</button>
    </div>
    <!-- Modal Body -->
    <form method="POST" enctype="multipart/form-data" id="editUpdateForm">
      <input type="hidden" name="edit_update" value="1">
      <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
      <input type="hidden" name="update_id" id="edit_update_id">
      <div style="padding:20px 24px;display:flex;flex-direction:column;gap:14px">
        <div class="form-row form-row-2">
          <div class="form-group mb-0">
            <label class="form-label">หัวข้อ</label>
            <input type="text" name="edit_title" id="edit_title" class="form-control" placeholder="หัวข้อ (ไม่บังคับ)">
          </div>
          <div class="form-group mb-0">
            <label class="form-label">ความคืบหน้า (%)</label>
            <select name="edit_progress" id="edit_progress" class="form-control">
              <?php
              $opts2 = array_merge([0, 1], range(10, 100, 10));
              foreach ($opts2 as $v): ?>
                <option value="<?= $v ?>"><?= $v ?>%</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group mb-0">
          <label class="form-label">รายละเอียดความคืบหน้า <span class="required">*</span></label>
          <textarea name="edit_content" id="edit_content" class="form-control" rows="4" required></textarea>
        </div>
        <div class="form-row form-row-2">
          <div class="form-group mb-0">
            <label class="form-label">ปัญหาและอุปสรรค</label>
            <textarea name="edit_problems" id="edit_problems" class="form-control" rows="3" placeholder="ระบุปัญหาที่พบ (ถ้ามี)"></textarea>
          </div>
          <div class="form-group mb-0">
            <label class="form-label">แนวทางแก้ไข</label>
            <textarea name="edit_solutions" id="edit_solutions" class="form-control" rows="3" placeholder="ระบุแนวทางแก้ไข (ถ้ามี)"></textarea>
          </div>
        </div>

        <!-- ── ส่วนจัดการรูปภาพ ── -->
        <div class="form-group mb-0">
          <label class="form-label"><i class="bi bi-images"></i> รูปภาพ</label>
          <!-- รูปปัจจุบัน -->
          <div id="editCurrentImgs" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px"></div>
          <!-- เพิ่มรูปใหม่ -->
          <div style="border:2px dashed var(--gray-200);border-radius:var(--radius-md);padding:12px;text-align:center;cursor:pointer;background:var(--gray-50)"
               onclick="document.getElementById('edit_images_input').click()">
            <i class="bi bi-plus-circle" style="font-size:20px;color:var(--primary-400)"></i>
            <p style="font-size:13px;margin:4px 0 0;color:var(--gray-500)">คลิกเพื่อเพิ่มรูปใหม่</p>
            <input type="file" name="edit_images[]" id="edit_images_input" multiple accept=".jpg,.jpeg,.png,.gif,.webp" style="display:none">
          </div>
          <div id="editNewImgPreview" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px"></div>
        </div>
      </div>
      <!-- Modal Footer -->
      <div style="display:flex;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid var(--gray-100)">
        <button type="button" onclick="closeEditModal()" class="btn btn-secondary"><i class="bi bi-x-circle"></i> ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save-fill"></i> บันทึกการแก้ไข</button>
      </div>
    </form>
  </div>
</div>

<!-- Hidden delete form -->
<form id="deleteUpdateForm" method="POST" style="display:none">
  <input type="hidden" name="delete_update" value="1">
  <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
  <input type="hidden" name="update_id" id="delete_update_id">
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
<script>
  (function () {
    var sel = document.getElementById('update_status');
    var sec = document.getElementById('handoff_section');
    if (!sel || !sec) return;
    function toggle() {
      sec.style.display = sel.value === 'division_done' ? 'block' : 'none';
    }

    sel.addEventListener('change', function () {
      toggle();
      if (sel.value === 'completed') {
        var progSel = document.querySelector('select[name="update_progress"]');
        if (progSel) progSel.value = '100';
      }
    });
    toggle();
  })();
</script>

<?php if (isset($_SESSION['show_celebration']) && $_SESSION['show_celebration']): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var cheer = new Audio('<?= BASE_URL ?>/assets/audio/applause.mp3');
      cheer.volume = 1.0;
      cheer.play().catch(function (e) { console.warn("Audio play failed:", e); });

      var duration = 15 * 1000;
      var animationEnd = Date.now() + duration;
      var defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 9999 };
      function randomInRange(min, max) { return Math.random() * (max - min) + min; }
      var interval = setInterval(function () {
        var timeLeft = animationEnd - Date.now();
        if (timeLeft <= 0) return clearInterval(interval);
        var particleCount = 100 * (timeLeft / duration);
        confetti(Object.assign({}, defaults, { particleCount: particleCount, origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } }));
        confetti(Object.assign({}, defaults, { particleCount: particleCount, origin: { x: randomInRange(0.4, 0.6), y: Math.random() - 0.2 } }));
        confetti(Object.assign({}, defaults, { particleCount: particleCount, origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } }));
      }, 250);

      Swal.fire({
        title: '🎊 ยินดีด้วยคุณได้ดำเนินการแล้วเสร็จ! 🎊',
        html: 'โครงการนี้ดำเนินการเสร็จสิ้นสมบูรณ์แล้ว<br><b>ขอขอบคุณสำหรับความทุ่มเทของคุณ!<br>ขอให้มีความสุขกับการทำงานต่อไปและต่อไปเรื่อยๆ<br>อย่าได้หยุดหย่อนเพื่อ<br>กองการประปาของพวกเรา</b>',
        icon: 'success',
        confirmButtonText: 'รับทราบ',
        confirmButtonColor: '#10B981',
        background: '#ECFDF5',
        color: '#065F46',
        backdrop: `rgba(16, 185, 129, 0.4)`
      });
    });
  </script>
  <?php unset($_SESSION['show_celebration']); endif; ?>

<!-- ── Lightbox ─────────────────────────────────────────────── -->
<div id="lightbox" style="display:none;position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.92);cursor:zoom-out;align-items:center;justify-content:center;flex-direction:column">
  <button onclick="closeLightbox()" style="position:absolute;top:16px;right:20px;background:none;border:none;color:#fff;font-size:32px;cursor:pointer;line-height:1;z-index:2">&times;</button>
  <button id="lbPrev" onclick="lbNav(-1)" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.15);border:none;color:#fff;font-size:28px;cursor:pointer;border-radius:50%;width:48px;height:48px;z-index:2;display:none">&#8249;</button>
  <button id="lbNext" onclick="lbNav(1)"  style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.15);border:none;color:#fff;font-size:28px;cursor:pointer;border-radius:50%;width:48px;height:48px;z-index:2;display:none">&#8250;</button>
  <img id="lbImg" src="" alt="" style="max-width:92vw;max-height:88vh;object-fit:contain;border-radius:8px;box-shadow:0 8px 40px rgba(0,0,0,.6);transition:opacity .2s">
  <div id="lbCaption" style="color:rgba(255,255,255,.6);font-size:13px;margin-top:12px"></div>
</div>

<script>
// ── Lightbox ─────────────────────────────────────────────────
var _lbPaths = [], _lbIdx = 0, _lbBase = '<?= BASE_URL ?>/';
function openLightbox(src, idx, paths) {
  _lbPaths = paths || [src.replace(_lbBase,'')];
  _lbIdx   = idx || 0;
  _showLb();
}
function _showLb() {
  var lb = document.getElementById('lightbox');
  var img = document.getElementById('lbImg');
  var cap = document.getElementById('lbCaption');
  img.style.opacity = '0';
  img.src = _lbBase + _lbPaths[_lbIdx];
  img.onload = function(){ img.style.opacity = '1'; };
  cap.textContent = (_lbPaths.length > 1) ? 'รูปที่ ' + (_lbIdx+1) + ' / ' + _lbPaths.length : '';
  document.getElementById('lbPrev').style.display = (_lbPaths.length > 1) ? 'block' : 'none';
  document.getElementById('lbNext').style.display = (_lbPaths.length > 1) ? 'block' : 'none';
  lb.style.display = 'flex';
  document.body.style.overflow = 'hidden';
}
function closeLightbox() {
  document.getElementById('lightbox').style.display = 'none';
  document.body.style.overflow = '';
}
function lbNav(dir) {
  _lbIdx = (_lbIdx + dir + _lbPaths.length) % _lbPaths.length;
  _showLb();
}
document.getElementById('lightbox').addEventListener('click', function(e){ if(e.target===this) closeLightbox(); });
document.addEventListener('keydown', function(e){
  var lb = document.getElementById('lightbox');
  if (lb.style.display !== 'flex') return;
  if (e.key === 'Escape')      closeLightbox();
  if (e.key === 'ArrowLeft')   lbNav(-1);
  if (e.key === 'ArrowRight')  lbNav(1);
});

// ── Image preview (add update form) ─────────────────────────
(function(){
  var input = document.getElementById('update_images_input');
  var zone  = document.getElementById('imgDropZone');
  var wrap  = document.getElementById('imgPreviewWrap');
  var grid  = document.getElementById('imgPreviewGrid');
  var count = document.getElementById('imgCount');
  if (!input) return;

  function renderPreviews(files) {
    grid.innerHTML = '';
    if (!files.length) { wrap.style.display = 'none'; return; }
    wrap.style.display = 'block';
    count.textContent = '(' + files.length + ' รูป)';
    Array.from(files).forEach(function(f){
      var div = document.createElement('div');
      div.style.cssText = 'position:relative;width:72px;height:72px;border-radius:8px;overflow:hidden;background:#eee;flex-shrink:0';
      var img = document.createElement('img');
      img.style.cssText = 'width:100%;height:100%;object-fit:cover';
      var r = new FileReader();
      r.onload = function(e){ img.src = e.target.result; };
      r.readAsDataURL(f);
      var label = document.createElement('div');
      label.style.cssText = 'position:absolute;bottom:0;left:0;right:0;background:rgba(0,0,0,.5);color:#fff;font-size:9px;padding:2px 3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis';
      label.textContent = f.name;
      div.appendChild(img); div.appendChild(label);
      grid.appendChild(div);
    });
  }

  input.addEventListener('change', function(){ renderPreviews(this.files); });

  // drag & drop
  ['dragover','dragenter'].forEach(function(ev){
    zone.addEventListener(ev, function(e){ e.preventDefault(); zone.style.borderColor='var(--primary-500)'; zone.style.background='var(--primary-50)'; });
  });
  ['dragleave','dragend','drop'].forEach(function(ev){
    zone.addEventListener(ev, function(e){ zone.style.borderColor=''; zone.style.background=''; });
  });
  zone.addEventListener('drop', function(e){
    e.preventDefault();
    var dt = new DataTransfer();
    Array.from(e.dataTransfer.files).forEach(function(f){ dt.items.add(f); });
    input.files = dt.files;
    renderPreviews(input.files);
  });
})();

// ── Edit Progress Modal ──────────────────────────────────────
var _editImgsBase = '<?= BASE_URL ?>/';

function openEditModal(data) {
  document.getElementById('edit_update_id').value = data.id;
  document.getElementById('edit_title').value     = data.title    || '';
  document.getElementById('edit_content').value   = data.content  || '';
  document.getElementById('edit_problems').value  = data.problems || '';
  document.getElementById('edit_solutions').value = data.solutions|| '';

  // set progress select
  var sel = document.getElementById('edit_progress');
  if (sel) {
    for (var i = 0; i < sel.options.length; i++) {
      if (parseInt(sel.options[i].value) === data.progress) { sel.selectedIndex = i; break; }
    }
  }

  // แสดงรูปปัจจุบัน
  var imgWrap = document.getElementById('editCurrentImgs');
  imgWrap.innerHTML = '';
  // ล้าง hidden delete inputs
  document.querySelectorAll('input[name="delete_images[]"]').forEach(function(el){ el.remove(); });
  // ล้าง preview รูปใหม่
  document.getElementById('editNewImgPreview').innerHTML = '';
  document.getElementById('edit_images_input').value = '';

  (data.images || []).forEach(function(img) {
    var wrap = document.createElement('div');
    wrap.style.cssText = 'position:relative;width:80px;height:80px;border-radius:8px;overflow:hidden;background:#eee;flex-shrink:0';
    wrap.dataset.imgId = img.id;

    var el = document.createElement('img');
    el.src = _editImgsBase + img.file_path;
    el.style.cssText = 'width:100%;height:100%;object-fit:cover';

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.innerHTML = '&times;';
    btn.title = 'ลบรูปนี้';
    btn.style.cssText = 'position:absolute;top:2px;right:2px;background:rgba(239,68,68,.85);color:#fff;border:none;border-radius:50%;width:20px;height:20px;font-size:14px;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0';
    btn.onclick = function() {
      // เพิ่ม hidden input สำหรับลบ
      var hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = 'delete_images[]';
      hidden.value = img.id;
      document.getElementById('editUpdateForm').appendChild(hidden);
      // ขีดทับรูป
      wrap.style.opacity = '0.35';
      btn.style.background = '#6B7280';
      btn.innerHTML = '↩';
      btn.title = 'ยกเลิกการลบ';
      btn.onclick = function() {
        document.querySelector('input[name="delete_images[]"][value="'+img.id+'"]')?.remove();
        wrap.style.opacity = '1';
        btn.style.background = 'rgba(239,68,68,.85)';
        btn.innerHTML = '&times;';
        btn.title = 'ลบรูปนี้';
        btn.onclick = arguments.callee; // re-assign doesn't work cleanly, reset:
        location.reload(); // simple: just close modal and reopen
      };
    };
    wrap.appendChild(el); wrap.appendChild(btn);
    imgWrap.appendChild(wrap);
  });

  if ((data.images||[]).length === 0) {
    imgWrap.innerHTML = '<p style="font-size:12px;color:var(--gray-400)">ไม่มีรูปภาพ</p>';
  }

  // preview รูปที่จะเพิ่มใหม่
  var newInput = document.getElementById('edit_images_input');
  var newPreview = document.getElementById('editNewImgPreview');
  newInput.onchange = function() {
    newPreview.innerHTML = '';
    Array.from(this.files).forEach(function(f){
      var d = document.createElement('div');
      d.style.cssText = 'width:60px;height:60px;border-radius:6px;overflow:hidden;background:#eee;flex-shrink:0;border:2px dashed var(--primary-300)';
      var img = document.createElement('img');
      img.style.cssText = 'width:100%;height:100%;object-fit:cover';
      var r = new FileReader(); r.onload = function(e){ img.src=e.target.result; }; r.readAsDataURL(f);
      d.appendChild(img); newPreview.appendChild(d);
    });
  };

  var modal = document.getElementById('editUpdateModal');
  modal.style.display = 'block';
  document.body.style.overflow = 'hidden';
  setTimeout(function(){ document.getElementById('edit_content').focus(); }, 100);
}

function closeEditModal() {
  document.getElementById('editUpdateModal').style.display = 'none';
  document.body.style.overflow = '';
}

// close on backdrop click
document.getElementById('editUpdateModal').addEventListener('click', function(e) {
  if (e.target === this) closeEditModal();
});

// close on ESC — ระวัง conflict กับ lightbox
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    if (document.getElementById('lightbox').style.display === 'flex') return; // lightbox จัดการเอง
    closeEditModal();
  }
});

// ── Delete confirm ───────────────────────────────────────────
function confirmDeleteUpdate(updId) {
  Swal.fire({
    title: 'ยืนยันการลบ?',
    text: 'รายการความคืบหน้านี้จะถูกลบถาวร ไม่สามารถกู้คืนได้',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#EF4444',
    cancelButtonColor: '#6B7280',
    confirmButtonText: '<i class="bi bi-trash3-fill"></i> ลบเลย',
    cancelButtonText: 'ยกเลิก',
  }).then(function(result) {
    if (result.isConfirmed) {
      document.getElementById('delete_update_id').value = updId;
      document.getElementById('deleteUpdateForm').submit();
    }
  });
}
</script>