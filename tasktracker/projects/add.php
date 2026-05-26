<?php
// projects/add.php - Add New Project
$pageTitle  = 'เพิ่มโครงการใหม่';
$activeMenu = 'add_project';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();
$errors = [];
$success = false;
$fiscalYear = getSetting('current_fiscal_year', currentFiscalYear());

// Get departments with divisions
$depts = $pdo->query("
    SELECT d.id as dept_id, d.name as dept_name, dv.id as div_id, dv.name as div_name
    FROM departments d
    JOIN divisions dv ON dv.department_id = d.id AND dv.is_active=1
    WHERE d.is_active=1
    ORDER BY d.name, dv.name
")->fetchAll();

$grouped = [];
foreach ($depts as $row) {
    $grouped[$row['dept_id']]['name'] = $row['dept_name'];
    $grouped[$row['dept_id']]['divisions'][] = ['id' => $row['div_id'], 'name' => $row['div_name']];
}

$myDivisionId   = getUserDivisionId();
$myDepartmentId = getUserDepartmentId();

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = trim($_POST['name'] ?? '');
    $year       = (int)($_POST['fiscal_year'] ?? $fiscalYear);
    $budget     = (float)str_replace(',', '', $_POST['budget'] ?? '0');
    $startDate  = $_POST['start_date'] ?? '';
    $endDate    = $_POST['end_date']   ?? '';
    $desc       = trim($_POST['description'] ?? '');
    $notes      = trim($_POST['notes'] ?? '');
    $status     = $_POST['status'] ?? 'pending';
    $closeReason= trim($_POST['close_reason'] ?? '');
    $divisionIds= $_POST['division_ids'] ?? [];

    if (empty($name))   $errors[] = 'กรุณากรอกชื่อโครงการ';
    if ($myDivisionId) {
        // user: force own division
        $divisionIds = [$myDivisionId];
    } elseif ($myDepartmentId && isHead()) {
        // head: validate all chosen divisions belong to their department
        $divisionIds = array_filter(array_map('intval', $divisionIds));
        $validDivs = $pdo->prepare("SELECT id FROM divisions WHERE department_id = ? AND is_active = 1");
        $validDivs->execute([$myDepartmentId]);
        $allowed = $validDivs->fetchAll(PDO::FETCH_COLUMN);
        $divisionIds = array_values(array_intersect($divisionIds, $allowed));
    }
    if (empty($divisionIds)) $errors[] = 'กรุณาเลือกหน่วยงานรับผิดชอบอย่างน้อย 1 หน่วยงาน';
    if (!empty($startDate) && !empty($endDate) && $endDate < $startDate)
        $errors[] = 'วันที่สิ้นสุดต้องไม่ก่อนวันที่เริ่ม';
    if ($status === 'closed' && empty($closeReason))
        $errors[] = 'กรุณาระบุเหตุผลการปิดเรื่อง';

    if (empty($errors)) {
        // Generate project code
        $yearCode = $year;
        $codeCount = $pdo->prepare("SELECT COUNT(*)+1 as n FROM projects WHERE fiscal_year=?");
        $codeCount->execute([$yearCode]);
        $seq = str_pad($codeCount->fetchColumn(), 3, '0', STR_PAD_LEFT);
        $projectCode = "PRJ-{$yearCode}-{$seq}";

        // Insert project
        $stmt = $pdo->prepare("
            INSERT INTO projects (project_code, name, fiscal_year, budget, start_date, end_date,
                description, notes, status, close_reason, created_by, updated_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $projectCode, $name, $year, $budget,
            $startDate ?: null, $endDate ?: null,
            $desc, $notes, $status, $status==='closed'?$closeReason:null,
            $_SESSION['user_id'], $_SESSION['user_id']
        ]);
        $projectId = $pdo->lastInsertId();

        // Insert divisions
        $divStmt = $pdo->prepare("INSERT IGNORE INTO project_divisions (project_id, division_id) VALUES (?,?)");
        foreach ($divisionIds as $divId) {
            $divStmt->execute([$projectId, (int)$divId]);
        }

        // Handle file upload
        if (!empty($_FILES['attachments']['name'][0])) {
            $upDir = BASE_PATH . '/uploads/projects/' . $projectId . '/';
            if (!is_dir($upDir)) mkdir($upDir, 0755, true);

            foreach ($_FILES['attachments']['name'] as $idx => $fname) {
                if ($_FILES['attachments']['error'][$idx] !== UPLOAD_ERR_OK) continue;
                $origName = basename($fname);
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, ALLOWED_TYPES)) continue;
                if ($_FILES['attachments']['size'][$idx] > MAX_FILE_SIZE) continue;

                $newName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
                $dest = $upDir . $newName;

                if (move_uploaded_file($_FILES['attachments']['tmp_name'][$idx], $dest)) {
                    $pdo->prepare("INSERT INTO attachments (project_id, file_name, original_name, file_type, file_size, uploaded_by) VALUES (?,?,?,?,?,?)")
                        ->execute([$projectId, 'uploads/projects/'.$projectId.'/'.$newName, $origName, $ext, $_FILES['attachments']['size'][$idx], $_SESSION['user_id']]);
                }
            }
        }

        // Add to calendar if end date set
        if ($endDate) {
            $pdo->prepare("INSERT INTO calendar_events (title, event_date, event_type, project_id, color, created_by) VALUES (?,?,?,?,?,?)")
                ->execute(["สิ้นสุด: " . mb_substr($name,0,50), $endDate, 'deadline', $projectId, '#F44336', $_SESSION['user_id']]);
        }

        // Telegram Notification
        $creatorName = $_SESSION['user_name'] ?? 'เจ้าหน้าที่';
        $msg = "🆕 <b>มีโครงการใหม่เข้าในระบบ</b>\n";
        $msg .= "━━━━━━━━━━━━━━━\n";
        $msg .= "📁 <b>ชื่อ:</b> {$name}\n";
        $msg .= "🆔 <b>รหัส:</b> {$projectCode}\n";
        $msg .= "📅 <b>ปีงบประมาณ:</b> {$year}\n";
        $msg .= "💰 <b>งบประมาณ:</b> " . number_format($budget, 2) . " บาท\n";
        $msg .= "👤 <b>โดย:</b> {$creatorName}\n";
        $msg .= "🔗 <a href='" . BASE_URL . "/projects/view.php?id={$projectId}'>ดูรายละเอียด</a>";
        sendTelegram($msg);

        $_SESSION['flash_msg']  = "เพิ่มโครงการ \"{$name}\" เรียบร้อยแล้ว (รหัส: {$projectCode})";
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . BASE_URL . '/projects/view.php?id=' . $projectId);
        exit;
    }
}

$statusOptions = [
    'pending'     => 'ยังไม่ดำเนินการ',
    'in_progress' => 'กำลังดำเนินการ',
    'completed'   => 'ดำเนินการแล้วเสร็จ',
    'closed'      => 'ปิดเรื่อง (ไม่สามารถดำเนินการได้)',
];
?>

<div style="max-width:900px;margin:0 auto" class="fade-in-up">

  <?php if (!empty($errors)): ?>
  <div class="alert alert-danger mb-20">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <div><strong>กรุณาตรวจสอบข้อมูล:</strong><ul style="margin:6px 0 0 16px"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">
      <span class="card-title"><i class="bi bi-plus-circle-fill"></i> เพิ่มโครงการใหม่</span>
      <a href="<?= BASE_URL ?>/projects/list.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> ย้อนกลับ</a>
    </div>
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data" id="addProjectForm">
        <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">

        <!-- Section 1: Basic Info -->
        <div style="padding:16px;background:var(--primary-50);border-radius:var(--radius-md);margin-bottom:24px;border-left:4px solid var(--primary-500)">
          <h3 style="font-size:15px;font-weight:700;color:var(--primary-700);margin-bottom:16px"><i class="bi bi-info-circle"></i> ข้อมูลพื้นฐาน</h3>

          <div class="form-group">
            <label class="form-label">ชื่อโครงการ <span class="required">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="กรอกชื่อโครงการ" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
          </div>

          <div class="form-row form-row-2">
            <div class="form-group">
              <label class="form-label">ปีงบประมาณ</label>
              <select name="fiscal_year" class="form-control">
                <?php for ($y = (int)$fiscalYear + 1; $y >= (int)$fiscalYear - 3; $y--): ?>
                <option value="<?= $y ?>" <?= (($_POST['fiscal_year']??$fiscalYear)==$y)?'selected':'' ?>><?= $y ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">งบประมาณที่ใช้ (บาท)</label>
              <input type="number" name="budget" class="form-control" placeholder="0.00" step="0.01" min="0"
                     value="<?= htmlspecialchars($_POST['budget'] ?? '') ?>">
            </div>
          </div>

          <div class="form-row form-row-2">
            <div class="form-group">
              <label class="form-label"><i class="bi bi-calendar-check"></i> วันที่เริ่มโครงการ</label>
              <div class="datepicker-wrap">
                <input type="text" name="start_date" class="form-control" data-datepicker="thai" placeholder="วว/ดด/พศ" value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>">
              </div>
            </div>
            <div class="form-group">
              <label class="form-label"><i class="bi bi-calendar-x"></i> วันที่สิ้นสุดโครงการ</label>
              <div class="datepicker-wrap">
                <input type="text" name="end_date" class="form-control" data-datepicker="thai" placeholder="วว/ดด/พศ" value="<?= htmlspecialchars($_POST['end_date'] ?? '') ?>">
              </div>
            </div>
          </div>
        </div>

        <!-- Section 2: Responsible Units -->
        <div style="padding:16px;background:#E8F5E9;border-radius:var(--radius-md);margin-bottom:24px;border-left:4px solid var(--success)">
          <h3 style="font-size:15px;font-weight:700;color:#1B5E20;margin-bottom:12px"><i class="bi bi-building"></i> หน่วยงานรับผิดชอบ <span class="required">*</span></h3>
          <?php if ($myDivisionId): ?>
          <?php $myUser = getCurrentUser(); ?>
          <div style="display:flex;align-items:center;gap:8px;padding:10px 14px;background:#fff;border-radius:var(--radius-md);border:1px solid #A5D6A7">
            <i class="bi bi-check-circle-fill" style="color:var(--success)"></i>
            <span style="font-size:14px;font-weight:600;color:#1B5E20"><?= htmlspecialchars($myUser['division_name'] ?? '') ?></span>
            <small style="color:#4CAF50">(หน่วยงานของคุณ)</small>
          </div>
          <input type="hidden" name="division_ids[]" value="<?= $myDivisionId ?>">
          <?php else: ?>
          <p style="font-size:13px;color:#2E7D32;margin-bottom:12px">เลือกได้มากกว่า 1 หน่วยงาน<?= ($myDepartmentId && isHead()) ? ' (เฉพาะฝ่ายของคุณ)' : '' ?></p>
          <div class="multi-select-container">
            <?php foreach ($grouped as $deptId => $dept): ?>
            <?php if ($myDepartmentId && isHead() && $deptId != $myDepartmentId) continue; ?>
            <div class="multi-select-group-label"><?= htmlspecialchars($dept['name']) ?></div>
            <?php foreach ($dept['divisions'] as $div): ?>
            <div class="multi-select-item">
              <input type="checkbox" name="division_ids[]" id="div_<?= $div['id'] ?>"
                     value="<?= $div['id'] ?>"
                     <?= in_array($div['id'], $_POST['division_ids'] ?? []) ? 'checked' : '' ?>>
              <label for="div_<?= $div['id'] ?>"><?= htmlspecialchars($div['name']) ?></label>
            </div>
            <?php endforeach; ?>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Section 3: Status -->
        <div style="padding:16px;background:#FFF8E1;border-radius:var(--radius-md);margin-bottom:24px;border-left:4px solid var(--warning)">
          <h3 style="font-size:15px;font-weight:700;color:#E65100;margin-bottom:16px"><i class="bi bi-flag-fill"></i> สถานะโครงการ</h3>
          <div class="form-group mb-0">
            <label class="form-label">สถานะ</label>
            <select name="status" id="status" class="form-control">
              <?php foreach ($statusOptions as $k => $v): ?>
              <option value="<?= $k ?>" <?= (($_POST['status']??'pending')===$k)?'selected':'' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div id="close_reason_wrap" style="display:none;margin-top:14px">
            <label class="form-label">เหตุผลการปิดเรื่อง <span class="required">*</span></label>
            <textarea name="close_reason" class="form-control" rows="3" placeholder="ระบุเหตุผลที่ไม่สามารถดำเนินการได้"><?= htmlspecialchars($_POST['close_reason'] ?? '') ?></textarea>
          </div>
        </div>

        <!-- Section 4: Details -->
        <div class="form-group">
          <label class="form-label">รายละเอียดโครงการ / หมายเหตุ</label>
          <textarea name="description" class="form-control" rows="4" placeholder="อธิบายรายละเอียดโครงการ..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">หมายเหตุเพิ่มเติม</label>
          <textarea name="notes" class="form-control" rows="3" placeholder="หมายเหตุ..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
        </div>

        <!-- Section 5: File Upload -->
        <div class="form-group">
          <label class="form-label"><i class="bi bi-paperclip"></i> แนบเอกสาร (ถ้ามี)</label>
          <div class="upload-zone" id="uploadZone">
            <i class="bi bi-cloud-upload-fill"></i>
            <p>คลิกหรือลากไฟล์มาวางที่นี่</p>
            <p><span>เลือกไฟล์</span> PDF, รูปภาพ, Word, Excel</p>
            <small style="color:var(--gray-400)">ขนาดสูงสุด 10MB ต่อไฟล์</small>
            <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.xls,.xlsx">
          </div>
          <div class="file-list" id="fileList"></div>
        </div>

        <!-- Actions -->
        <div style="display:flex;gap:12px;justify-content:flex-end;padding-top:10px;border-top:1px solid var(--gray-100)">
          <a href="<?= BASE_URL ?>/projects/list.php" class="btn btn-secondary"><i class="bi bi-x-circle"></i> ยกเลิก</a>
          <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-save-fill"></i> บันทึกโครงการ</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
