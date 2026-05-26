<?php
// index.php - Dashboard
$publicPage = true;
$pageTitle  = 'แดชบอร์ด';
$activeMenu = 'dashboard';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();
$fiscalYear = getSetting('current_fiscal_year', currentFiscalYear());

$myDivisionId   = getUserDivisionId();   // null for admin/director/head
$myDepartmentId = getUserDepartmentId(); // null for admin/director; dept_id for head/user

$divJoin  = "LEFT JOIN project_divisions pd ON p.id = pd.project_id";
if ($myDivisionId) {
    $divWhere = "AND pd.division_id = $myDivisionId";
} elseif ($myDepartmentId) {
    $divWhere = "AND pd.division_id IN (SELECT id FROM divisions WHERE department_id = $myDepartmentId)";
} else {
    $divWhere = "";
}

// 1. Fetch Summary Stats
$stats = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT p.id) as total,
        SUM(CASE WHEN p.status='in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN p.status='completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN p.status='closed' THEN 1 ELSE 0 END) as closed,
        SUM(DISTINCT p.budget) as total_budget
    FROM projects p
    $divJoin
    WHERE p.is_deleted = 0 AND p.fiscal_year = ? $divWhere
");
$stats->execute([$fiscalYear]);
$s = $stats->fetch();

$totalProjects    = $s['total'] ?? 0;
$inProgressCount  = $s['in_progress'] ?? 0;
$completedCount   = $s['completed'] ?? 0;
$closedCount      = $s['closed'] ?? 0;
$totalBudget      = $s['total_budget'] ?? 0;

// 2. Monthly Trend Data (Created projects per month in current FY)
// Note: Created at is Gregorian, so we compare year appropriately
$currentYearGregorian = date('Y');
$monthlyData = $pdo->prepare("
    SELECT MONTH(p.created_at) as m, COUNT(DISTINCT p.id) as cnt 
    FROM projects p
    $divJoin
    WHERE p.is_deleted = 0 AND YEAR(p.created_at) = ? $divWhere
    GROUP BY m ORDER BY m
");
$monthlyData->execute([$currentYearGregorian]);
$monthlyCounts = array_fill(1, 12, 0);
while ($row = $monthlyData->fetch()) {
    $monthlyCounts[(int)$row['m']] = (int)$row['cnt'];
}
$monthlyJs = implode(',', array_values($monthlyCounts));

// 3. Division Workload Data (Donut Chart)
$divData = $pdo->query("
    SELECT dv.name, COUNT(pd.project_id) as cnt 
    FROM divisions dv 
    JOIN project_divisions pd ON dv.id = pd.division_id 
    JOIN projects p ON pd.project_id = p.id 
    WHERE p.is_deleted = 0 AND p.fiscal_year = $fiscalYear
    " . ($myDivisionId ? "AND dv.id = $myDivisionId" : ($myDepartmentId ? "AND dv.department_id = $myDepartmentId" : "")) . "
    GROUP BY dv.id ORDER BY cnt DESC LIMIT 8
")->fetchAll();
$divLabels = array_column($divData, 'name');
$divCounts = array_column($divData, 'cnt');

// 4. Recent Projects
$recentProjects = $pdo->prepare("
    SELECT p.*, GROUP_CONCAT(DISTINCT dv.name SEPARATOR ', ') as divisions
    FROM projects p
    LEFT JOIN project_divisions pd ON p.id = pd.project_id
    LEFT JOIN divisions dv ON pd.division_id = dv.id
    WHERE p.is_deleted = 0 $divWhere
    GROUP BY p.id
    ORDER BY p.updated_at DESC
    LIMIT 10
");
$recentProjects->execute();
$recent = $recentProjects->fetchAll();
?>

<div class="desktop-dashboard">

<!-- Greeting -->
<div class="dashboard-greeting fade-in-up">
  <div class="dashboard-greeting-left">
    <h2>ยินดีต้อนรับ, <?= htmlspecialchars($currentUser['full_name'] ?? 'ผู้ใช้งาน') ?> 👋</h2>
    <p><i class="bi bi-calendar3"></i> <?= thaiDate(date('Y-m-d')) ?> &nbsp;|&nbsp; ปีงบประมาณ <?= $fiscalYear ?>
    <?php if ($myDivisionId): ?>
    &nbsp;|&nbsp; <i class="bi bi-building-fill"></i> <?= htmlspecialchars($currentUser['division_name'] ?? '') ?>
    <?php endif; ?>
    </p>
  </div>
  <div class="dashboard-actions">
    <a href="projects/list.php" class="btn btn-secondary btn-sm">
      <i class="bi bi-file-earmark-spreadsheet"></i> รายงาน
    </a>
    <a href="<?= BASE_URL ?>/print_projects.php?year=<?= $fiscalYear ?>" target="_blank" class="btn btn-secondary btn-sm">
      <i class="bi bi-printer-fill"></i> พิมพ์รายงาน
    </a>
    <?php if (isLoggedIn()): ?>
    <a href="projects/add.php" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-circle-fill"></i> บันทึกใหม่
    </a>
    <?php endif; ?>
  </div>
</div>

<!-- Hero Stat Cards -->
<div class="stats-hero-grid fade-in-up">
  <div class="stat-card-hero hero-green">
    <div>
      <div class="hero-label"><i class="bi bi-folder2-open"></i> โครงการทั้งหมด</div>
      <div class="hero-value"><?= number_format($totalProjects) ?></div>
    </div>
    <div class="hero-sub"><i class="bi bi-arrow-up-short"></i> ปีงบประมาณ <?= $fiscalYear ?></div>
    <div class="hero-bg-icon"><i class="bi bi-folder2-open"></i></div>
  </div>

  <div class="stat-card-hero hero-coral">
    <div>
      <div class="hero-label"><i class="bi bi-arrow-repeat"></i> กำลังดำเนินการ</div>
      <div class="hero-value"><?= number_format($inProgressCount) ?></div>
    </div>
    <div class="hero-sub"><i class="bi bi-clock"></i> รอดำเนินการ <?= number_format($totalProjects - $inProgressCount - $completedCount - $closedCount) ?> รายการ</div>
    <div class="hero-bg-icon"><i class="bi bi-arrow-repeat"></i></div>
  </div>

  <div class="stat-card-hero hero-teal">
    <div>
      <div class="hero-label"><i class="bi bi-wallet2"></i> งบประมาณรวม</div>
      <div class="hero-value" style="font-size:28px"><?= number_format($totalBudget) ?></div>
    </div>
    <div class="hero-sub"><i class="bi bi-cash-coin"></i> บาท</div>
    <div class="hero-bg-icon"><i class="bi bi-wallet2"></i></div>
  </div>
</div>

<!-- Secondary Stat Row -->
<div class="stats-grid stats-grid-2 fade-in-up" style="grid-template-columns:repeat(2,1fr);max-width:500px;margin-bottom:24px">
  <div class="stat-card stat-completed">
    <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
    <div class="stat-info">
      <div class="stat-label">ดำเนินการแล้วเสร็จ</div>
      <div class="stat-value"><?= number_format($completedCount) ?></div>
    </div>
  </div>
  <div class="stat-card stat-closed">
    <div class="stat-icon"><i class="bi bi-x-octagon-fill"></i></div>
    <div class="stat-info">
      <div class="stat-label">ปิดเรื่อง</div>
      <div class="stat-value"><?= number_format($closedCount) ?></div>
    </div>
  </div>
</div>

<!-- Charts Row -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;margin-bottom:24px" class="fade-in-up">
  <!-- Line Chart -->
  <div class="card">
    <div class="card-header">
      <span class="card-title"><i class="bi bi-graph-up"></i> แนวโน้มรายเดือน</span>
    </div>
    <div class="card-body">
      <div style="height:300px"><canvas id="monthlyChart"></canvas></div>
    </div>
  </div>

  <!-- Donut Chart -->
  <div class="card">
    <div class="card-header">
      <span class="card-title"><i class="bi bi-pie-chart-fill"></i> สัดส่วนงานแยกตามหน่วยงาน</span>
    </div>
    <div class="card-body" style="padding:20px;position:relative;height:300px;display:flex;justify-content:center;">
      <div style="position:relative;width:100%;height:100%;">
        <canvas id="statusChart"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- Bottom Row -->
<div style="display:grid;grid-template-columns:1fr 2fr;gap:24px" class="fade-in-up">
  <!-- Budget Info -->
  <div class="card">
    <div class="card-header">
      <span class="card-title"><i class="bi bi-award-fill"></i> งบประมาณจำแนก</span>
    </div>
    <div class="card-body" style="padding:0">
       <div style="padding:20px;border-bottom:1px solid var(--gray-100);display:flex;align-items:center;gap:15px">
          <div style="width:40px;height:40px;background:#FEF3C7;color:#D97706;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700">1</div>
          <div style="flex:1">
            <div style="font-weight:700;font-size:14px">งบประมาณรวม</div>
            <div style="font-size:12px;color:var(--gray-500)">ปีงบประมาณ <?= $fiscalYear ?></div>
          </div>
          <div style="text-align:right">
            <div style="font-weight:800;color:var(--success);font-size:14px"><?= number_format($totalBudget) ?></div>
            <div style="font-size:10px;color:var(--gray-400)">บาท</div>
          </div>
       </div>
       <div style="padding:20px;text-align:center">
          <a href="budget.php" style="font-size:13px;font-weight:600">ดูรายละเอียดงบประมาณ <i class="bi bi-chevron-right"></i></a>
       </div>
    </div>
  </div>

  <!-- Recent Projects -->
  <div class="card">
    <div class="card-header">
      <span class="card-title"><i class="bi bi-clock-history"></i> บันทึกล่าสุด</span>
      <a href="projects/list.php" style="font-size:12px;font-weight:600">ดูทั้งหมด <i class="bi bi-chevron-right"></i></a>
    </div>
    <div class="table-responsive">
      <table class="data-table" style="font-size:13px">
        <thead>
          <tr>
            <th>วันที่</th>
            <th>ชื่อโครงการ</th>
            <th>หน่วยงาน</th>
            <th class="text-right">งบประมาณ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recent as $p): ?>
          <tr>
            <td><small class="text-muted"><?= date('d/m/y', strtotime($p['created_at'])) ?></small></td>
            <td>
              <a href="projects/view.php?id=<?= $p['id'] ?>" style="font-weight:700;color:var(--gray-800)">
                <?= htmlspecialchars(mb_substr($p['name'], 0, 80)) ?><?= mb_strlen($p['name']) > 80 ? '...' : '' ?>
              </a>
            </td>
            <td><?= htmlspecialchars($p['divisions'] ?? '-') ?></td>
            <td class="text-right" style="font-weight:700;color:var(--success)"><?= number_format($p['budget']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div><!-- /desktop-dashboard -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Division Proportions Donut Chart
const divLabels = <?= json_encode($divLabels) ?>;
const divCounts = <?= json_encode($divCounts) ?>;
const divColors = ['#0088FE', '#00C49F', '#FFBB28', '#FF8042', '#8884d8', '#82ca9d', '#ffc658', '#8dd1e1'];

// Center Text Plugin for Donat Chart
const centerTextPlugin = {
  id: 'centerText',
  afterDatasetsDraw(chart) {
    const { ctx, chartArea: { top, bottom, left, right, width, height } } = chart;
    ctx.save();
    
    // Draw Label
    ctx.font = 'bold 12px Sarabun';
    ctx.fillStyle = '#64748b'; // gray-500
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('โครงการทั้งหมด', width / 2 + left, height / 2 + top - 12);

    // Draw Count
    ctx.font = 'bold 28px Sarabun';
    ctx.fillStyle = '#1e293b'; // gray-800
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('<?= number_format($totalProjects) ?>', width / 2 + left, height / 2 + top + 15);
    
    ctx.restore();
  }
};

new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: divLabels,
    datasets: [{
      data: divCounts,
      backgroundColor: divColors,
      borderWidth: 3, borderColor: '#fff'
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    cutout: '70%',
    plugins: { 
      legend: { position: 'bottom', labels: { font: { family: 'Sarabun', size: 11 }, padding: 10 } }
    }
  },
  plugins: [centerTextPlugin]
});

// Monthly Bar/Line Chart
const months = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
new Chart(document.getElementById('monthlyChart'), {
  type: 'line',
  data: {
    labels: months,
    datasets: [{
      label: 'จำนวนโครงการ',
      data: [<?= $monthlyJs ?>],
      backgroundColor: 'rgba(33,150,243,0.1)',
      borderColor: '#2196F3',
      borderWidth: 4,
      tension: 0.4,
      fill: true
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { stepSize: 1 } }
    }
  }
});
</script>

<?php
/* ── Mobile Dashboard Prep ────────────────────────────────── */
$fyMonths     = [10, 11, 12, 1, 2, 3];
$fyMonthNames = ['ต.ค.', 'พ.ย.', 'ธ.ค.', 'ม.ค.', 'ก.พ.', 'มี.ค.'];
$fyValues     = array_map(fn($m) => $monthlyCounts[$m], $fyMonths);
$fyMax        = max(1, ...$fyValues);
$pendingCount = max(0, $totalProjects - $inProgressCount - $completedCount - $closedCount);

// Donut SVG segments (circumference of r=22 ≈ 138.23)
$circ  = 138.23;
$seg1  = $totalProjects > 0 ? round(($inProgressCount / $totalProjects) * $circ, 2) : 0;
$seg2  = $totalProjects > 0 ? round(($pendingCount     / $totalProjects) * $circ, 2) : 0;
$seg3  = $totalProjects > 0 ? round(($completedCount   / $totalProjects) * $circ, 2) : 0;
$pct1  = $totalProjects > 0 ? round(($inProgressCount  / $totalProjects) * 100) : 0;
$pct2  = $totalProjects > 0 ? round(($pendingCount     / $totalProjects) * 100) : 0;
$pct3  = $totalProjects > 0 ? round(($completedCount   / $totalProjects) * 100) : 0;
?>

<!-- ═══════════════════════════════════════════════════════════
     MOBILE DASHBOARD  (hidden on desktop, visible on mobile ≤768px)
     ═══════════════════════════════════════════════════════════ -->
<div id="mobile-dashboard">

  <!-- Gradient Header -->
  <div class="mob-header">
    <div class="mob-greeting">ยินดีต้อนรับ, <span><?= htmlspecialchars($currentUser['full_name'] ?? 'ผู้ใช้งาน') ?></span> 👋</div>
    <div class="mob-date-row">
      <span><?= thaiDate(date('Y-m-d')) ?></span>
      <div class="mob-date-dot"></div>
      <span>ปีงบประมาณ <?= $fiscalYear ?></span>
    </div>
  </div>

  <!-- Stats Grid (3 cards) -->
  <div class="mob-stats-grid">
    <div class="mob-stat-card mob-accent-orange">
      <div class="mob-stat-icon">📁</div>
      <div class="mob-stat-num"><?= number_format($totalProjects) ?></div>
      <div class="mob-stat-label">โครงการ ทั้งหมด</div>
      <div class="mob-stat-sub">ปีงบ <?= $fiscalYear ?></div>
    </div>
    <div class="mob-stat-card mob-accent-red">
      <div class="mob-stat-icon">⚡</div>
      <div class="mob-stat-num"><?= number_format($inProgressCount) ?></div>
      <div class="mob-stat-label">กำลังดำเนินการ</div>
      <div class="mob-stat-sub">รอ <?= $pendingCount ?> รายการ</div>
    </div>
    <div class="mob-stat-card mob-accent-blue">
      <div class="mob-stat-icon">💰</div>
      <?php if ($totalBudget >= 1000000): ?>
      <div class="mob-stat-num" style="font-size:15px;"><?= number_format($totalBudget/1000000, 1) ?><span style="font-size:10px;">ล.</span></div>
      <?php else: ?>
      <div class="mob-stat-num" style="font-size:13px;"><?= number_format($totalBudget) ?></div>
      <?php endif; ?>
      <div class="mob-stat-label">งบประมาณ รวม</div>
      <div class="mob-stat-sub">บาท</div>
    </div>
  </div>

  <!-- Status Section -->
  <div class="mob-section" style="margin-top:20px;">
    <div class="mob-section-header">
      <span class="mob-section-title">สถานะโครงการ</span>
    </div>
    <div class="mob-status-row">
      <div class="mob-status-pill">
        <div class="mob-pill-dot green"></div>
        <div class="mob-pill-info">
          <span class="mob-pill-num"><?= number_format($completedCount) ?></span>
          <span class="mob-pill-label">ดำเนินการแล้วเสร็จ</span>
        </div>
      </div>
      <div class="mob-status-pill">
        <div class="mob-pill-dot red"></div>
        <div class="mob-pill-info">
          <span class="mob-pill-num"><?= number_format($closedCount) ?></span>
          <span class="mob-pill-label">ปิดเรื่อง / ค้างอยู่</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Charts Section: Bar + Donut -->
  <div class="mob-section" style="margin-top:16px;">
    <div class="mob-two-col">

      <!-- Bar Chart -->
      <div class="mob-chart-card">
        <div class="mob-chart-label">แนวโน้มรายเดือน</div>
        <div class="mob-chart-area">
          <?php
          $maxVal = max($fyValues);
          foreach ($fyValues as $i => $v):
            $pct  = max(10, $maxVal > 0 ? round(($v / $maxVal) * 100) : 10);
            $isTop = ($v === $maxVal && $maxVal > 0);
          ?>
          <div class="mob-bar" style="height:<?= $pct ?>%;background:<?= $isTop ? '#3182CE' : '#BEE3F8' ?>;"></div>
          <?php endforeach; ?>
        </div>
        <div class="mob-chart-x">
          <?php foreach ($fyMonthNames as $n): ?><span><?= $n ?></span><?php endforeach; ?>
        </div>
      </div>

      <!-- Donut Chart (inline SVG) -->
      <div class="mob-chart-card">
        <div class="mob-chart-label">สัดส่วนงาน</div>
        <div style="display:flex;flex-direction:column;gap:8px;align-items:center;">
          <svg viewBox="0 0 60 60" width="65" height="65">
            <circle cx="30" cy="30" r="22" fill="none" stroke="#EEF" stroke-width="12"/>
            <?php if ($totalProjects > 0): ?>
            <circle cx="30" cy="30" r="22" fill="none" stroke="#3182CE" stroke-width="12"
              stroke-dasharray="<?= $seg1 ?> <?= $circ ?>" stroke-dashoffset="0"
              transform="rotate(-90 30 30)"/>
            <circle cx="30" cy="30" r="22" fill="none" stroke="#E85D26" stroke-width="12"
              stroke-dasharray="<?= $seg2 ?> <?= $circ ?>" stroke-dashoffset="-<?= $seg1 ?>"
              transform="rotate(-90 30 30)"/>
            <circle cx="30" cy="30" r="22" fill="none" stroke="#38A169" stroke-width="12"
              stroke-dasharray="<?= $seg3 ?> <?= $circ ?>" stroke-dashoffset="-<?= $seg1 + $seg2 ?>"
              transform="rotate(-90 30 30)"/>
            <?php endif; ?>
            <text x="30" y="33" text-anchor="middle" font-size="10" font-weight="600" fill="#1A1A2E"><?= number_format($totalProjects) ?></text>
          </svg>
          <div class="mob-legend-list">
            <div class="mob-legend-item">
              <div class="mob-legend-dot" style="background:#3182CE;"></div>
              <span class="mob-legend-text">ดำเนินการ</span>
              <span class="mob-legend-pct"><?= $pct1 ?>%</span>
            </div>
            <div class="mob-legend-item">
              <div class="mob-legend-dot" style="background:#E85D26;"></div>
              <span class="mob-legend-text">รอพิจารณา</span>
              <span class="mob-legend-pct"><?= $pct2 ?>%</span>
            </div>
            <div class="mob-legend-item">
              <div class="mob-legend-dot" style="background:#38A169;"></div>
              <span class="mob-legend-text">เสร็จแล้ว</span>
              <span class="mob-legend-pct"><?= $pct3 ?>%</span>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Budget Section -->
  <div class="mob-section" style="margin-top:16px;">
    <div class="mob-budget-card">
      <div class="mob-budget-header">
        <div>
          <div class="mob-budget-title">งบประมาณจำนวนรวม</div>
          <div class="mob-budget-amt"><?= number_format($totalBudget) ?></div>
          <div class="mob-budget-sub">บาท • ปีงบ <?= $fiscalYear ?></div>
        </div>
        <div style="font-size:24px;">📊</div>
      </div>
      <a href="<?= BASE_URL ?>/budget.php" style="display:block;text-align:center;font-size:12px;font-weight:600;color:#3182CE;padding-top:6px;">
        ดูรายละเอียดงบประมาณ →
      </a>
    </div>
  </div>

  <!-- Recent Projects -->
  <div class="mob-section" style="margin-top:16px;">
    <div class="mob-section-header">
      <span class="mob-section-title">บันทึกล่าสุด</span>
      <a href="<?= BASE_URL ?>/projects/list.php" class="mob-see-all">ดูทั้งหมด →</a>
    </div>
    <div class="mob-project-list mob-pb">
      <?php
      $mobColors = ['#3182CE', '#E85D26', '#38A169', '#805AD5', '#E53E3E'];
      $midx = 0;
      foreach (array_slice($recent, 0, 5) as $p):
        $bc = $mobColors[$midx % count($mobColors)];
        $midx++;
      ?>
      <a href="<?= BASE_URL ?>/projects/view.php?id=<?= $p['id'] ?>" class="mob-project-item" style="border-left-color:<?= $bc ?>;">
        <div class="mob-project-date"><?= date('d/m/y', strtotime($p['created_at'])) ?></div>
        <div class="mob-project-name"><?= htmlspecialchars(mb_substr($p['name'], 0, 55)) ?><?= mb_strlen($p['name']) > 55 ? '...' : '' ?></div>
        <div class="mob-project-footer">
          <span class="mob-project-type"><?= htmlspecialchars(mb_substr($p['divisions'] ?? 'ทั่วไป', 0, 14)) ?></span>
          <span class="mob-project-amt<?= ($p['budget'] == 0) ? ' zero' : '' ?>"><?= number_format($p['budget']) ?></span>
        </div>
      </a>
      <?php endforeach; ?>
      <?php if (empty($recent)): ?>
      <div style="text-align:center;padding:24px;color:#bbb;font-size:13px;">ยังไม่มีข้อมูลโครงการ</div>
      <?php endif; ?>
    </div>
  </div>

</div><!-- /mobile-dashboard -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
