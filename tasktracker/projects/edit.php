<?php
// projects/edit.php - Edit Project
$pageTitle  = 'แก้ไขโครงการ';
$activeMenu = 'projects';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();
$id  = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/projects/list.php'); exit; }
$project = $pdo->prepare("SELECT * FROM projects WHERE id=? AND is_deleted=0");
$project->execute([$id]); $project = $project->fetch();
if (!$project) { header('Location: ' . BASE_URL . '/projects/list.php'); exit; }
if (!canEditProject($id)) {
    $_SESSION['flash_msg'] = 'คุณไม่มีสิทธิ์แก้ไขโครงการนี้';
    $_SESSION['flash_type'] = 'danger';
    header('Location: ' . BASE_URL . '/projects/view.php?id=' . $id);
    exit;
}

// Current divisions
$currentDivs = $pdo->prepare("SELECT division_id FROM project_divisions WHERE project_id=?");
$currentDivs->execute([$id]); $selectedDivs = $currentDivs->fetchAll(PDO::FETCH_COLUMN);

// Get departments/divisions
$depts = $pdo->query("SELECT d.id as dept_id, d.name as dept_name, dv.id as div_id, dv.name as div_name FROM departments d JOIN divisions dv ON dv.department_id=d.id AND dv.is_active=1 WHERE d.is_active=1 ORDER BY d.name, dv.name")->fetchAll();
$grouped = [];
foreach ($depts as $row) { $grouped[$row['dept_id']]['name'] = $row['dept_name']; $grouped[$row['dept_id']]['divisions'][] = ['id'=>$row['div_id'],'name'=>$row['div_name']]; }

$myDivisionId   = getUserDivisionId();
$myDepartmentId = getUserDepartmentId();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = trim($_POST['name'] ?? '');
    $year       = (int)($_POST['fiscal_year'] ?? $project['fiscal_year']);
    $budget     = (float)str_replace(',','', $_POST['budget'] ?? '0');
    $budgetUsed = (float)str_replace(',','', $_POST['budget_used'] ?? '0');
    $startDate  = $_POST['start_date'] ?? '';
    $endDate    = $_POST['end_date'] ?? '';
    $desc       = trim($_POST['description'] ?? '');
    $notes      = trim($_POST['notes'] ?? '');
    $status     = $_POST['status'] ?? 'pending';
    $closeReason= trim($_POST['close_reason'] ?? '');
    $progress   = max(0,min(100,(int)($_POST['progress_percent']??0)));
    if ($myDivisionId) {
        // user: cannot change divisions
        $divisionIds = $selectedDivs;
    } elseif ($myDepartmentId && isHead()) {
        // head: can reassign within their dept only
        $chosen = array_filter(array_map('intval', $_POST['division_ids'] ?? []));
        $validDivs = $pdo->prepare("SELECT id FROM divisions WHERE department_id = ? AND is_active = 1");
        $validDivs->execute([$myDepartmentId]);
        $allowed = $validDivs->fetchAll(PDO::FETCH_COLUMN);
        $divisionIds = array_values(array_intersect($chosen, $allowed)) ?: $selectedDivs;
    } else {
        $divisionIds = $_POST['division_ids'] ?? [];
    }

    if (empty($name)) $errors[] = 'กรุณากรอกชื่อโครงการ';
    if (empty($divisionIds)) $errors[] = 'กรุณาเลือกหน่วยงานรับผิดชอบ';
    if ($status === 'closed' && empty($closeReason)) $errors[] = 'กรุณาระบุเหตุผลการปิดเรื่อง';

    if (empty($errors)) {
        $pdo->prepare("UPDATE projects SET name=?,fiscal_year=?,budget=?,budget_used=?,start_date=?,end_date=?,description=?,notes=?,status=?,close_reason=?,progress_percent=?,updated_by=? WHERE id=?")
            ->execute([$name,$year,$budget,$budgetUsed,$startDate?:null,$endDate?:null,$desc,$notes,$status,$status==='closed'?$closeReason:null,$progress,$_SESSION['user_id'],$id]);
        $pdo->prepare("DELETE FROM project_divisions WHERE project_id=?")->execute([$id]);
        $divStmt = $pdo->prepare("INSERT IGNORE INTO project_divisions (project_id, division_id) VALUES (?,?)");
        foreach($divisionIds as $divId) $divStmt->execute([$id,(int)$divId]);

        if (!empty($_FILES['attachments']['name'][0])) {
            $upDir = BASE_PATH . '/uploads/projects/' . $id . '/';
            if (!is_dir($upDir)) mkdir($upDir,0755,true);
            foreach ($_FILES['attachments']['name'] as $idx => $fname) {
                if ($_FILES['attachments']['error'][$idx] !== UPLOAD_ERR_OK) continue;
                $ext = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
                if (!in_array($ext, ALLOWED_TYPES)) continue;
                $newName = uniqid().'_'.preg_replace('/[^a-zA-Z0-9._-]/','_',$fname);
                if (move_uploaded_file($_FILES['attachments']['tmp_name'][$idx], $upDir.$newName)) {
                    $pdo->prepare("INSERT INTO attachments (project_id, file_name, original_name, file_type, file_size, uploaded_by) VALUES (?,?,?,?,?,?)")
                        ->execute([$id,'uploads/projects/'.$id.'/'.$newName,$fname,$ext,$_FILES['attachments']['size'][$idx],$_SESSION['user_id']]);
                }
            }
        }

        // Telegram Notification
        $editorName = $_SESSION['user_name'] ?? 'เจ้าหน้าที่';
        $msg = "📝 <b>มีการแก้ไขข้อมูลโครงการ</b>\n";
        $msg .= "━━━━━━━━━━━━━━━\n";
        $msg .= "📁 <b>ชื่อ:</b> {$name}\n";
        $msg .= "🆔 <b>รหัส:</b> {$project['project_code']}\n";
        $msg .= "📊 <b>ความคืบหน้า:</b> {$progress}%\n";
        $msg .= "🚩 <b>สถานะ:</b> " . thaiStatus($status) . "\n";
        $msg .= "👤 <b>โดย:</b> {$editorName}\n";
        $msg .= "🔗 <a href='" . BASE_URL . "/projects/view.php?id={$id}'>ดูรายละเอียด</a>";
        sendTelegram($msg);

        $_SESSION['flash_msg'] = 'แก้ไขโครงการเรียบร้อยแล้ว'; $_SESSION['flash_type'] = 'success';
        header('Location: ' . BASE_URL . '/projects/view.php?id=' . $id); exit;
    }
    // Merge POST into project for redisplay
    $project = array_merge($project, $_POST);
    $selectedDivs = $divisionIds;
}

$statusOptions = ['pending'=>'ยังไม่ดำเนินการ','in_progress'=>'กำลังดำเนินการ','completed'=>'ดำเนินการแล้วเสร็จ','closed'=>'ปิดเรื่อง (ไม่สามารถดำเนินการได้)'];
$fiscalYear = getSetting('current_fiscal_year', currentFiscalYear());
?>

<div style="max-width:900px;margin:0 auto" class="fade-in-up">
  <?php if (!empty($errors)): ?>
  <div class="alert alert-danger mb-20"><i class="bi bi-exclamation-triangle-fill"></i><div><ul style="margin:0 0 0 16px"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div></div>
  <?php endif; ?>
  <div class="card">
    <div class="card-header">
      <span class="card-title"><i class="bi bi-pencil-square"></i> แก้ไขโครงการ</span>
      <a href="<?= BASE_URL ?>/projects/view.php?id=<?= $id ?>" class="btn btn-secondary btn-sm"><i class="bi bi-x-circle"></i> ยกเลิก</a>
    </div>
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
        <div class="form-group">
          <label class="form-label">ชื่อโครงการ <span class="required">*</span></label>
          <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($project['name']) ?>" required>
        </div>
        <div class="form-row form-row-3">
          <div class="form-group">
            <label class="form-label">ปีงบประมาณ</label>
            <select name="fiscal_year" class="form-control"><?php for($y=(int)$fiscalYear+1;$y>=(int)$fiscalYear-3;$y--): ?><option value="<?=$y?>" <?=$project['fiscal_year']==$y?'selected':''?>><?=$y?></option><?php endfor; ?></select>
          </div>
          <div class="form-group">
            <label class="form-label">งบประมาณ (บาท)</label>
            <input type="number" name="budget" class="form-control" value="<?= $project['budget'] ?>" step="0.01" min="0">
          </div>
          <div class="form-group">
            <label class="form-label">งบประมาณที่ใช้แล้ว (บาท)</label>
            <input type="number" name="budget_used" class="form-control" value="<?= $project['budget_used'] ?>" step="0.01" min="0">
          </div>
        </div>
        <div class="form-row form-row-2">
          <div class="form-group">
            <label class="form-label">วันที่เริ่ม</label>
            <div class="datepicker-wrap">
              <input type="text" name="start_date" class="form-control" data-datepicker="thai" placeholder="วว/ดด/พศ" value="<?= $project['start_date'] ?>">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">วันที่สิ้นสุด</label>
            <div class="datepicker-wrap">
              <input type="text" name="end_date" class="form-control" data-datepicker="thai" placeholder="วว/ดด/พศ" value="<?= $project['end_date'] ?>">
            </div>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">ความคืบหน้า: <span id="progress_display"><?= $project['progress_percent'] ?>%</span></label>
          <input type="range" name="progress_percent" id="progress_percent" class="form-control" min="0" max="100" step="5" value="<?= $project['progress_percent'] ?>" style="padding:4px">
        </div>
        <div class="form-group">
          <label class="form-label">หน่วยงานรับผิดชอบ <span class="required">*</span></label>
          <?php if ($myDivisionId): ?>
          <?php $myUser = getCurrentUser(); ?>
          <div style="display:flex;align-items:center;gap:8px;padding:10px 14px;background:var(--primary-50);border-radius:var(--radius-md);border:1px solid var(--primary-200)">
            <i class="bi bi-building-fill" style="color:var(--primary-600)"></i>
            <span style="font-size:14px;font-weight:600"><?= htmlspecialchars($myUser['division_name'] ?? '') ?></span>
            <small class="text-muted">(หน่วยงานของคุณ)</small>
          </div>
          <?php else: ?>
          <?php if ($myDepartmentId && isHead()): ?><small class="text-muted" style="display:block;margin-bottom:8px">เลือกได้เฉพาะหน่วยงานในฝ่ายของคุณ</small><?php endif; ?>
          <div class="multi-select-container">
            <?php foreach ($grouped as $deptId => $dept): ?>
            <?php if ($myDepartmentId && isHead() && $deptId != $myDepartmentId) continue; ?>
            <div class="multi-select-group-label"><?= htmlspecialchars($dept['name']) ?></div>
            <?php foreach ($dept['divisions'] as $div): ?>
            <div class="multi-select-item">
              <input type="checkbox" name="division_ids[]" id="ediv_<?= $div['id'] ?>" value="<?= $div['id'] ?>" <?= in_array($div['id'], $selectedDivs)?'checked':'' ?>>
              <label for="ediv_<?= $div['id'] ?>"><?= htmlspecialchars($div['name']) ?></label>
            </div>
            <?php endforeach; endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
        <div class="form-group">
          <label class="form-label">สถานะ</label>
          <select name="status" id="status" class="form-control"><?php foreach($statusOptions as $k=>$v): ?><option value="<?=$k?>" <?=$project['status']===$k?'selected':''?>><?=$v?></option><?php endforeach; ?></select>
        </div>
        <div id="close_reason_wrap" style="display:none">
          <div class="form-group">
            <label class="form-label">เหตุผลการปิดเรื่อง <span class="required">*</span></label>
            <textarea name="close_reason" class="form-control" rows="3"><?= htmlspecialchars($project['close_reason'] ?? '') ?></textarea>
          </div>
        </div>
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">รายละเอียดโครงการ</label><textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($project['description'] ?? '') ?></textarea></div>
          <div class="form-group"><label class="form-label">หมายเหตุ</label><textarea name="notes" class="form-control" rows="4"><?= htmlspecialchars($project['notes'] ?? '') ?></textarea></div>
        </div>
        <div class="form-group">
          <label class="form-label"><i class="bi bi-paperclip"></i> แนบเอกสารเพิ่มเติม</label>
          <div class="upload-zone" style="padding:16px">
            <i class="bi bi-cloud-upload-fill"></i><p><span>เลือกไฟล์</span></p>
            <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.xls,.xlsx">
          </div>
          <div class="file-list"></div>
        </div>
        <div style="display:flex;gap:12px;justify-content:flex-end;padding-top:10px;border-top:1px solid var(--gray-100)">
          <a href="<?= BASE_URL ?>/projects/view.php?id=<?= $id ?>" class="btn btn-secondary"><i class="bi bi-x-circle"></i> ยกเลิก</a>
          <button type="submit" class="btn btn-primary"><i class="bi bi-save-fill"></i> บันทึกการแก้ไข</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
