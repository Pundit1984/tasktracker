<?php
// admin/index.php - Admin Dashboard
$pageTitle  = 'แผงผู้ดูแลระบบ';
$activeMenu = 'admin';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
$pdo = getDB();

$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();
$totalDepts = $pdo->query("SELECT COUNT(*) FROM departments WHERE is_active=1")->fetchColumn();
$totalDivs  = $pdo->query("SELECT COUNT(*) FROM divisions WHERE is_active=1")->fetchColumn();
$totalProj  = $pdo->query("SELECT COUNT(*) FROM projects WHERE is_deleted=0")->fetchColumn();
$recentUsers = $pdo->query("SELECT u.*, d.name as dept FROM users u LEFT JOIN departments d ON u.department_id=d.id ORDER BY u.created_at DESC LIMIT 5")->fetchAll();
?>

<div class="stats-grid fade-in-up" style="grid-template-columns:repeat(4,1fr)">
  <div class="stat-card stat-total"><div class="stat-icon"><i class="bi bi-people-fill"></i></div><div class="stat-info"><div class="stat-value"><?=$totalUsers?></div><div class="stat-label">ผู้ใช้งาน</div></div></div>
  <div class="stat-card stat-progress"><div class="stat-icon"><i class="bi bi-building"></i></div><div class="stat-info"><div class="stat-value"><?=$totalDepts?></div><div class="stat-label">ฝ่าย</div></div></div>
  <div class="stat-card stat-completed"><div class="stat-icon"><i class="bi bi-diagram-3-fill"></i></div><div class="stat-info"><div class="stat-value"><?=$totalDivs?></div><div class="stat-label">งาน</div></div></div>
  <div class="stat-card stat-budget"><div class="stat-icon"><i class="bi bi-folder2-open"></i></div><div class="stat-info"><div class="stat-value"><?=$totalProj?></div><div class="stat-label">โครงการ</div></div></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:24px" class="fade-in-up">
  <!-- Quick Links -->
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="bi bi-lightning-fill"></i> เมนูด่วน</span></div>
    <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <?php
      $links = [
        ['url'=>'projects.php','icon'=>'bi-kanban-fill','label'=>'จัดการโครงการ','color'=>'#2196F3'],
        ['url'=>'../projects/add.php','icon'=>'bi-plus-circle-fill','label'=>'เพิ่มโครงการ','color'=>'var(--primary-500)'],
        ['url'=>'users.php','icon'=>'bi-person-plus-fill','label'=>'เพิ่มผู้ใช้','color'=>'var(--success)'],
        ['url'=>'departments.php','icon'=>'bi-building-add','label'=>'จัดการหน่วยงาน','color'=>'var(--warning)'],
        ['url'=>'reports.php','icon'=>'bi-file-earmark-bar-graph-fill','label'=>'รายงาน','color'=>'var(--primary-500)'],
        ['url'=>'settings.php','icon'=>'bi-gear-fill','label'=>'ตั้งค่าระบบ','color'=>'var(--gray-600)'],
        ['url'=>'../budget.php','icon'=>'bi-wallet2','label'=>'งบประมาณ','color'=>'var(--accent-500)'],
        ['url'=>'../print_projects.php','icon'=>'bi-printer-fill','label'=>'พิมพ์รายงาน','color'=>'#0D47A1'],
      ];
      foreach($links as $l): ?>
      <a href="<?= BASE_URL ?>/<?= $l['url'] ?>"
         <?= str_contains($l['url'], 'print') ? 'target="_blank"' : '' ?>
         style="display:flex;align-items:center;gap:12px;padding:14px;border:1px solid var(--gray-200);border-radius:var(--radius-md);color:var(--gray-700);transition:var(--transition)"
         onmouseover="this.style.borderColor='<?=$l['color']?>'" onmouseout="this.style.borderColor='var(--gray-200)'">
        <i class="bi <?=$l['icon']?>" style="font-size:22px;color:<?=$l['color']?>"></i>
        <span style="font-weight:600;font-size:14px"><?=$l['label']?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Recent Users -->
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="bi bi-people-fill"></i> ผู้ใช้งานล่าสุด</span>
      <a href="users.php" class="btn btn-outline-primary btn-sm">ดูทั้งหมด</a></div>
    <div class="card-body" style="padding:0">
      <?php foreach($recentUsers as $u): ?>
      <div style="display:flex;align-items:center;gap:12px;padding:12px 16px;border-bottom:1px solid var(--gray-100)">
        <div class="avatar-circle"><?= mb_strtoupper(mb_substr($u['full_name'],0,1)) ?></div>
        <div style="flex:1">
          <div style="font-weight:600;font-size:14px"><?= htmlspecialchars($u['full_name']) ?></div>
          <small class="text-muted"><?= htmlspecialchars($u['username']) ?> &bull; <?= $u['dept']??'-' ?></small>
        </div>
        <span class="badge <?= $u['role']==='admin'?'badge-completed':'badge-pending' ?>"><?= $u['role']==='admin'?'Admin':'User' ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
