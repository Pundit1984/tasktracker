  </main><!-- /page-content -->

  <!-- ══ Global Mobile Bottom Navigation Bar ══════════════
       Shown on mobile (≤768px) for ALL pages automatically.
       Active state driven by $activeMenu (set per-page).
       ══════════════════════════════════════════════════════ -->
  <?php
  $gnIsHome   = ($activeMenu === 'dashboard');
  $gnIsProj   = in_array($activeMenu, ['projects','add_project','admin_projects']);
  $gnIsBudget = ($activeMenu === 'budget');
  $gnIsReport = in_array($activeMenu, ['reports','calendar']);
  $gnIsLast   = in_array($activeMenu, ['admin','departments','users','settings','profile']) || $activeMenu === '';
  ?>
  <nav class="mob-global-nav" aria-label="Mobile navigation">

    <a href="<?= BASE_URL ?>/index.php"
       class="mob-gnav-item <?= $gnIsHome ? 'mob-gnav-active' : '' ?>">
      <span class="mob-gnav-icon">🏠</span>
      <span class="mob-gnav-label">หน้าหลัก</span>
    </a>

    <a href="<?= BASE_URL ?>/projects/list.php"
       class="mob-gnav-item <?= $gnIsProj ? 'mob-gnav-active' : '' ?>">
      <span class="mob-gnav-icon">📋</span>
      <span class="mob-gnav-label">โครงการ</span>
    </a>

    <a href="<?= BASE_URL ?>/budget.php"
       class="mob-gnav-item <?= $gnIsBudget ? 'mob-gnav-active' : '' ?>">
      <span class="mob-gnav-icon">💵</span>
      <span class="mob-gnav-label">งบประมาณ</span>
    </a>

    <a href="<?= BASE_URL ?>/calendar.php"
       class="mob-gnav-item <?= $gnIsReport ? 'mob-gnav-active' : '' ?>">
      <span class="mob-gnav-icon">📅</span>
      <span class="mob-gnav-label">ปฏิทิน</span>
    </a>

    <?php if (isAdmin()): ?>
    <a href="<?= BASE_URL ?>/admin/index.php"
       class="mob-gnav-item <?= $gnIsLast ? 'mob-gnav-active' : '' ?>">
      <span class="mob-gnav-icon">⚙️</span>
      <span class="mob-gnav-label">ตั้งค่า</span>
    </a>
    <?php else: ?>
    <a href="<?= BASE_URL ?>/profile.php"
       class="mob-gnav-item <?= $gnIsLast ? 'mob-gnav-active' : '' ?>">
      <span class="mob-gnav-icon">👤</span>
      <span class="mob-gnav-label">โปรไฟล์</span>
    </a>
    <?php endif; ?>

  </nav>

</div><!-- /main-wrapper -->

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<?php if (isLoggedIn()): ?>
<!-- Logout Confirmation Modal -->
<div id="logoutModal" style="display:none;position:fixed;inset:0;z-index:99999;align-items:center;justify-content:center">
  <!-- Backdrop -->
  <div id="logoutBackdrop" onclick="hideLogoutModal()"
    style="position:absolute;inset:0;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)"></div>
  <!-- Card -->
  <div style="position:relative;background:#fff;border-radius:20px;width:100%;max-width:360px;margin:16px;box-shadow:0 25px 60px rgba(0,0,0,.25);overflow:hidden;animation:logoutPop .25s cubic-bezier(.34,1.56,.64,1)">
    <!-- Top accent bar -->
    <div style="height:4px;background:linear-gradient(90deg,#ef4444,#f97316)"></div>
    <!-- Body -->
    <div style="padding:32px 28px 24px;text-align:center">
      <!-- Icon -->
      <div style="width:72px;height:72px;margin:0 auto 20px;background:linear-gradient(135deg,#fee2e2,#fecaca);border-radius:50%;display:flex;align-items:center;justify-content:center">
        <i class="bi bi-box-arrow-left" style="font-size:32px;color:#ef4444"></i>
      </div>
      <div style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:8px">ออกจากระบบ?</div>
      <div style="font-size:14px;color:#64748b;line-height:1.6">
        สวัสดี <strong style="color:#0f172a"><?= htmlspecialchars($currentUser['full_name'] ?? '') ?></strong><br>
        คุณต้องการออกจากระบบใช่หรือไม่
      </div>
    </div>
    <!-- Actions -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:0 28px 28px">
      <button onclick="hideLogoutModal()"
        style="padding:12px;border-radius:12px;border:2px solid #e2e8f0;background:#fff;font-size:14px;font-weight:600;color:#475569;cursor:pointer;transition:.15s"
        onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='#fff'">
        <i class="bi bi-x-circle"></i> ยกเลิก
      </button>
      <a href="<?= BASE_URL ?>/logout.php"
        style="padding:12px;border-radius:12px;border:none;background:linear-gradient(135deg,#ef4444,#dc2626);font-size:14px;font-weight:600;color:#fff;cursor:pointer;text-decoration:none;display:flex;align-items:center;justify-content:center;gap:6px;transition:.15s;box-shadow:0 4px 12px rgba(239,68,68,.35)"
        onmouseover="this.style.transform='translateY(-1px)';this.style.boxShadow='0 6px 16px rgba(239,68,68,.45)'"
        onmouseout="this.style.transform='';this.style.boxShadow='0 4px 12px rgba(239,68,68,.35)'">
        <i class="bi bi-box-arrow-left"></i> ออกจากระบบ
      </a>
    </div>
  </div>
</div>

<style>
@keyframes logoutPop {
  from { opacity:0; transform:scale(.85) translateY(20px) }
  to   { opacity:1; transform:scale(1)  translateY(0) }
}
</style>

<script>
function showLogoutModal() {
  var m = document.getElementById('logoutModal');
  m.style.display = 'flex';
  // close on Escape
  document.addEventListener('keydown', _logoutEsc);
}
function hideLogoutModal() {
  document.getElementById('logoutModal').style.display = 'none';
  document.removeEventListener('keydown', _logoutEsc);
}
function _logoutEsc(e) { if (e.key === 'Escape') hideLogoutModal(); }
</script>
<?php endif; ?>

<!-- ── Scripts ──────────────────────────────────────── -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/locales/th.global.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/th.js"></script>

<!-- Sidebar toggle wiring removed (now in main.js) -->
</body>
</html>
