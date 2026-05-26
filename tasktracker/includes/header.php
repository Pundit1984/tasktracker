<?php
// includes/header.php
require_once __DIR__ . '/../config/auth.php';
if (!isset($publicPage) || !$publicPage) {
    requireLogin();
}

// Force UTF-8 output
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
$currentUser = getCurrentUser();
$orgName     = getSetting('org_name', 'กองการประปา เทศบาลนครภูเก็ต');
$pageTitle   = $pageTitle ?? 'ระบบติดตามงาน';
$activeMenu  = $activeMenu ?? '';

// Flash message from session
$flashMsg  = $_SESSION['flash_msg']  ?? '';
$flashType = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

function setFlash($msg, $type = 'success') {
    $_SESSION['flash_msg']  = $msg;
    $_SESSION['flash_type'] = $type;
}

$initials = mb_strtoupper(mb_substr($currentUser['full_name'] ?? 'U', 0, 1));
?>
<!DOCTYPE html>
<html lang="th" dir="ltr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="ระบบติดตามงาน <?= htmlspecialchars($orgName) ?>">
<title><?= htmlspecialchars($pageTitle) ?> | <?= htmlspecialchars($orgName) ?></title>
<link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/logo.png">
<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<!-- FullCalendar CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css">
<!-- Chart.js (loaded via JS) -->
<!-- Flatpickr CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<!-- Custom CSS -->
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="<?= (isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === '1') ? 'sidebar-collapsed' : '' ?>">
<!-- Sidebar state handled via PHP cookie to prevent flicker -->

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ── Sidebar ─────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div style="width:36px;height:36px;background:var(--primary-500);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px">
      <i class="bi bi-water"></i>
    </div>
    <div class="sidebar-brand-text">
      <div class="brand-title" style="font-size:14px">ระบบติดตามงาน</div>
      <div class="brand-sub" style="font-size:10px;opacity:.5">กองการประปา เทศบาลนครภูเก็ต</div>
    </div>
    <button id="sidebarToggleInternal" class="sidebar-pinner" title="ย่อ/ขยายเมนู">
      <i class="bi bi-chevron-left"></i>
    </button>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">เมนูหลัก</div>

    <div class="nav-item">
      <a href="<?= BASE_URL ?>/index.php" class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" title="แดชบอร์ด">
        <i class="bi bi-speedometer2"></i> <span class="nav-text">แดชบอร์ด</span>
      </a>
    </div>

    <div class="nav-section-label">โครงการ</div>

    <div class="nav-item">
      <a href="<?= BASE_URL ?>/projects/list.php" class="nav-link <?= $activeMenu === 'projects' ? 'active' : '' ?>" title="รายการโครงการ">
        <i class="bi bi-kanban-fill"></i> <span class="nav-text">รายการโครงการ</span>
      </a>
    </div>

    <?php if (isLoggedIn()): ?>
    <div class="nav-item">
      <a href="<?= BASE_URL ?>/projects/add.php" class="nav-link <?= $activeMenu === 'add_project' ? 'active' : '' ?>" title="เพิ่มโครงการ">
        <i class="bi bi-plus-circle-fill"></i> <span class="nav-text">เพิ่มโครงการ</span>
      </a>
    </div>

    <div class="nav-section-label">การเงิน & แผน</div>

    <div class="nav-item">
      <a href="<?= BASE_URL ?>/budget.php" class="nav-link <?= $activeMenu === 'budget' ? 'active' : '' ?>" title="งบประมาณ">
        <i class="bi bi-wallet2"></i> <span class="nav-text">งบประมาณ</span>
      </a>
    </div>
    <?php endif; ?>

    <div class="nav-item">
      <a href="<?= BASE_URL ?>/calendar.php" class="nav-link <?= $activeMenu === 'calendar' ? 'active' : '' ?>" title="ปฏิทิน">
        <i class="bi bi-calendar3"></i> <span class="nav-text">ปฏิทิน</span>
      </a>
    </div>

    <?php if (isAdmin()): ?>
    <div class="nav-section-label">ผู้ดูแลระบบ</div>

    <div class="nav-item">
      <a href="<?= BASE_URL ?>/admin/index.php" class="nav-link <?= $activeMenu === 'admin' ? 'active' : '' ?>" title="แผงผู้ดูแล">
        <i class="bi bi-shield-lock-fill"></i> <span class="nav-text">แผงผู้ดูแล</span>
      </a>
    </div>

    <div class="nav-item">
      <a href="<?= BASE_URL ?>/admin/projects.php" class="nav-link <?= $activeMenu === 'admin_projects' ? 'active' : '' ?>" title="จัดการโครงการ">
        <i class="bi bi-person-workspace"></i> <span class="nav-text">จัดการโครงการ</span>
      </a>
    </div>

    <div class="nav-item">
      <a href="<?= BASE_URL ?>/admin/departments.php" class="nav-link <?= $activeMenu === 'departments' ? 'active' : '' ?>" title="จัดการหน่วยงาน">
        <i class="bi bi-building"></i> <span class="nav-text">จัดการหน่วยงาน</span>
      </a>
    </div>

    <div class="nav-item">
      <a href="<?= BASE_URL ?>/admin/users.php" class="nav-link <?= $activeMenu === 'users' ? 'active' : '' ?>" title="จัดการผู้ใช้">
        <i class="bi bi-people-fill"></i> <span class="nav-text">จัดการผู้ใช้</span>
      </a>
    </div>

    <div class="nav-item">
      <a href="<?= BASE_URL ?>/admin/reports.php" class="nav-link <?= $activeMenu === 'reports' ? 'active' : '' ?>" title="รายงาน">
        <i class="bi bi-file-earmark-bar-graph-fill"></i> <span class="nav-text">รายงาน</span>
      </a>
    </div>

    <div class="nav-item">
      <a href="<?= BASE_URL ?>/admin/settings.php" class="nav-link <?= $activeMenu === 'settings' ? 'active' : '' ?>" title="ตั้งค่าระบบ">
        <i class="bi bi-gear-fill"></i> <span class="nav-text">ตั้งค่าระบบ</span>
      </a>
    </div>
    <?php endif; ?>

    <?php if (isLoggedIn()): ?>
    <div class="nav-section-label">&nbsp;</div>
    <div class="nav-item">
      <a href="#" class="nav-link" onclick="showLogoutModal()" title="ออกจากระบบ">
        <i class="bi bi-box-arrow-left"></i> <span class="nav-text">ออกจากระบบ</span>
      </a>
    </div>
    <?php endif; ?>
  </nav>

  <?php if (isLoggedIn()): ?>
  <div class="sidebar-footer" style="text-align:left;padding:16px;border-top:1px solid rgba(255,255,255,.05);display:flex;align-items:center;gap:12px">
    <div style="width:38px;height:38px;background:var(--primary-600);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700">
      <?= $initials ?>
    </div>
    <div style="flex:1;overflow:hidden">
      <div style="color:#fff;font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($currentUser['full_name']) ?></div>
      <div style="color:rgba(255,255,255,.5);font-size:11px"><?= $currentUser['role'] === 'admin' ? 'Super Admin' : 'Staff' ?></div>
    </div>
    <a href="#" style="color:rgba(255,255,255,.3)" onclick="showLogoutModal()"><i class="bi bi-box-arrow-right"></i></a>
  </div>
  <?php else: ?>
  <div class="sidebar-footer">
    <div>ระบบติดตามงาน v1.1</div>
    <div><?= htmlspecialchars($orgName) ?></div>
  </div>
  <?php endif; ?>
</aside>

<!-- ── Main Wrapper ────────────────────────────────────── -->
<div class="main-wrapper">

  <!-- Topbar -->
  <header class="topbar">
    <button class="topbar-toggle" id="sidebarToggle" title="เปิด/ปิดเมนู">
      <i class="bi bi-list"></i>
    </button>

    <div class="topbar-breadcrumb">
      <h1><?= htmlspecialchars($pageTitle) ?></h1>
    </div>

    <div class="topbar-actions">
      <button class="topbar-btn" title="แจ้งเตือน">
        <i class="bi bi-bell-fill"></i>
      </button>

      <div class="topbar-user" id="userMenuBtn">
        <?php if (isLoggedIn()): ?>
        <div class="user-avatar"><?= $initials ?></div>
        <div class="user-info d-none d-sm-block">
          <div class="user-name"><?= htmlspecialchars(mb_substr($currentUser['full_name'] ?? '', 0, 20)) ?></div>
          <div class="user-role"><?= $currentUser['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'เจ้าหน้าที่' ?></div>
        </div>
        <i class="bi bi-chevron-down" style="font-size:11px;color:var(--gray-400)"></i>

        <div class="dropdown-menu user-dropdown" id="userDropdown">
          <a href="<?= BASE_URL ?>/profile.php" class="dropdown-item">
            <i class="bi bi-person-circle"></i> โปรไฟล์
          </a>
          <?php if (isAdmin()): ?>
          <a href="<?= BASE_URL ?>/admin/settings.php" class="dropdown-item">
            <i class="bi bi-gear"></i> ตั้งค่า
          </a>
          <?php endif; ?>
          <div class="dropdown-divider"></div>
          <a href="#" class="dropdown-item text-danger" onclick="showLogoutModal()">
            <i class="bi bi-box-arrow-left"></i> ออกจากระบบ
          </a>
        </div>
        <?php else: ?>
        <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary btn-sm" style="border-radius:20px;padding:6px 16px;font-size:14px;"><i class="bi bi-box-arrow-in-right"></i> เข้าสู่ระบบ</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <?php if ($flashMsg): ?>
  <div data-flash="<?= htmlspecialchars($flashMsg) ?>" data-flash-type="<?= htmlspecialchars($flashType) ?>"></div>
  <?php endif; ?>

  <!-- Page Content Wrapper -->
  <main class="page-content">
