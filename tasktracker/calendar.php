<?php
// calendar.php - Calendar View
$publicPage = true;
$pageTitle  = 'ปฏิทินกิจกรรม';
$activeMenu = 'calendar';
require_once __DIR__ . '/includes/header.php';
$pdo = getDB();

// Handle add event
if (isLoggedIn() && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event'])) {
    $title = trim($_POST['event_title'] ?? '');
    $date  = $_POST['event_date'] ?? '';
    $edate = $_POST['event_end_date'] ?? null;
    $type  = $_POST['event_type'] ?? 'other';
    $desc  = trim($_POST['event_desc'] ?? '');
    $color = $_POST['event_color'] ?? '#1976D2';
    if ($title && $date) {
        $pdo->prepare("INSERT INTO calendar_events (title, description, event_date, end_date, event_type, color, created_by) VALUES (?,?,?,?,?,?,?)")
            ->execute([$title, $desc, $date, $edate?:null, $type, $color, $_SESSION['user_id']]);
        $_SESSION['flash_msg'] = 'เพิ่มกิจกรรมเรียบร้อยแล้ว'; $_SESSION['flash_type'] = 'success';
        header('Location: calendar.php'); exit;
    }
}

// Upcoming events
$upcoming = $pdo->query("SELECT ce.*, p.name as project_name FROM calendar_events ce LEFT JOIN projects p ON ce.project_id=p.id WHERE ce.event_date >= CURDATE() ORDER BY ce.event_date LIMIT 10")->fetchAll();
?>

<div class="calendar-layout fade-in-up">
  <!-- Calendar -->
  <div class="card">
    <div class="card-header">
      <span class="card-title"><i class="bi bi-calendar3"></i> ปฏิทิน</span>
      <?php if (isLoggedIn()): ?>
      <button class="btn btn-primary btn-sm" data-modal-open="addEventModal"><i class="bi bi-plus-circle-fill"></i> เพิ่มกิจกรรม</button>
      <?php endif; ?>
    </div>
    <div class="card-body" style="padding:10px"><div id="calendar"></div></div>
  </div>

  <!-- Sidebar -->
  <div>
    <!-- Legend -->
    <div class="card mb-20">
      <div class="card-header"><span class="card-title"><i class="bi bi-circle-fill"></i> ประเภทกิจกรรม</span></div>
      <div class="card-body">
        <?php
        $types = ['project'=>['#2196F3','โครงการ'],'deadline'=>['#F44336','กำหนดส่งงาน'],'meeting'=>['#0288D1','ประชุม'],'other'=>['#4CAF50','อื่นๆ']];
        foreach ($types as $k=>[$c,$l]): ?>
        <div class="d-flex align-center gap-10 mb-10">
          <div style="width:14px;height:14px;border-radius:50%;background:<?=$c?>;flex-shrink:0"></div>
          <span style="font-size:14px"><?=$l?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Upcoming -->
    <div class="card">
      <div class="card-header"><span class="card-title"><i class="bi bi-clock-fill"></i> กิจกรรมที่กำลังจะมาถึง</span></div>
      <div class="card-body" style="padding:12px">
        <?php if(empty($upcoming)): ?>
        <p class="text-muted text-center" style="padding:20px">ไม่มีกิจกรรม</p>
        <?php else: foreach($upcoming as $ev): ?>
        <div style="display:flex;gap:10px;padding:10px;border-bottom:1px solid var(--gray-100);align-items:flex-start">
          <div style="width:4px;height:100%;min-height:40px;background:<?= htmlspecialchars($ev['color']) ?>;border-radius:4px;flex-shrink:0"></div>
          <div>
            <div style="font-size:13px;font-weight:600;color:var(--gray-800)"><?= htmlspecialchars($ev['title']) ?></div>
            <div style="font-size:12px;color:var(--gray-400)"><i class="bi bi-calendar3"></i> <?= thaiDate($ev['event_date']) ?></div>
            <?php if($ev['project_name']): ?><div style="font-size:11px;color:var(--primary-600)"><?= htmlspecialchars(mb_substr($ev['project_name'],0,30)) ?></div><?php endif; ?>
          </div>
        </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Add Event Modal -->
<div class="modal-overlay" id="addEventModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title"><i class="bi bi-calendar-plus-fill" style="color:var(--primary-500)"></i> เพิ่มกิจกรรม</span>
      <button class="modal-close" data-modal-close="addEventModal"><i class="bi bi-x"></i></button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="add_event" value="1">
        <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
        <div class="form-group"><label class="form-label">ชื่อกิจกรรม <span class="required">*</span></label><input type="text" name="event_title" class="form-control" placeholder="กรอกชื่อกิจกรรม" required></div>
        <div class="form-row form-row-2">
          <div class="form-group">
            <label class="form-label">วันที่เริ่ม <span class="required">*</span></label>
            <div class="datepicker-wrap">
              <input type="text" name="event_date" class="form-control" data-datepicker="thai" placeholder="วว/ดด/พศ" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">วันที่สิ้นสุด</label>
            <div class="datepicker-wrap">
              <input type="text" name="event_end_date" class="form-control" data-datepicker="thai" placeholder="วว/ดด/พศ">
            </div>
          </div>
        </div>
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">ประเภท</label>
            <select name="event_type" class="form-control"><?php foreach($types as $k=>[$c,$l]): ?><option value="<?=$k?>"><?=$l?></option><?php endforeach; ?></select></div>
          <div class="form-group"><label class="form-label">สี</label><input type="color" name="event_color" class="form-control" value="#1976D2" style="height:42px;padding:4px"></div>
        </div>
        <div class="form-group"><label class="form-label">รายละเอียด</label><textarea name="event_desc" class="form-control" rows="3"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-modal-close="addEventModal">ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save-fill"></i> บันทึก</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  fetch('<?= BASE_URL ?>/api/calendar.php')
    .then(r => r.json())
    .then(events => {
      const isMobile = window.innerWidth < 768;
      const calendarEl = document.getElementById('calendar');
      
      var cal = new FullCalendar.Calendar(calendarEl, {
        locale: 'th',
        initialView: isMobile ? 'listMonth' : 'dayGridMonth',
        headerToolbar: {
          left: isMobile ? 'prev,next' : 'prev,next today',
          center: 'title',
          right: isMobile ? 'dayGridMonth,listMonth' : 'dayGridMonth,listMonth'
        },
        events: events,
        eventClick: function(info) {
          alert('กิจกรรม: ' + info.event.title + '\nวันที่: ' + info.event.startStr + (info.event.extendedProps.description ? '\n\nรายละเอียด: ' + info.event.extendedProps.description : ''));
        },
        dayMaxEvents: isMobile ? 2 : 3,
        eventDisplay: 'block',
        height: 'auto',
        contentHeight: 'auto',
        handleWindowResize: true,
        stickyHeaderDates: true
      });
      cal.render();
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
