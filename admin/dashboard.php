<?php
/**
 * Dashboard — Dynamic version with AJAX refresh and live stats
 */

// require_once '../includes/auth.php';
// require_once '../includes/db.php';
// checkRole('admin');
// $user = currentUser();
$user = ['name' => 'Administrator', 'email' => 'admin@vicariate.ph', 'id' => 1];

// ── AJAX: Live stats refresh ───────────────────
if (isset($_GET['ajax']) && $_GET['ajax'] === 'stats') {
    header('Content-Type: application/json');
    // Real DB:
    // $stats = [
    //   'total_parishes'     => $conn->query("SELECT COUNT(*) FROM parishes")->fetch_row()[0],
    //   'total_users'        => $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0],
    //   'total_applications' => $conn->query("SELECT COUNT(*) FROM applications")->fetch_row()[0],
    //   'total_revenue'      => $conn->query("SELECT IFNULL(SUM(amount),0) FROM payments WHERE status='completed'")->fetch_row()[0],
    //   'pending_apps'       => $conn->query("SELECT COUNT(*) FROM applications WHERE status='pending'")->fetch_row()[0],
    //   'today_revenue'      => $conn->query("SELECT IFNULL(SUM(amount),0) FROM payments WHERE status='completed' AND DATE(created_at)=CURDATE()")->fetch_row()[0],
    // ];
    echo json_encode([
        'total_parishes'     => 8,
        'total_users'        => 342 + rand(0, 3),
        'total_applications' => 156 + rand(0, 2),
        'total_revenue'      => 124500 + rand(0, 5000),
        'pending_apps'       => rand(10, 15),
        'today_revenue'      => 4200 + rand(0, 500),
        'last_updated'       => date('g:i A'),
    ]);
    exit;
}

// ── DEMO DATA ─────────────────────────────────
$total_parishes     = 8;
$total_users        = 342;
$total_applications = 156;
$total_revenue      = 124500;
$pending_apps       = 12;
$today_revenue      = 4200;

$page_id    = 'overview';
$page_title = 'Dashboard';
$page_sub   = 'Overview';
include 'includes/layout.php';
?>

<style>
.stat-value { transition: color .3s; }
.stat-value.updating { color: var(--gold) !important; }
.live-dot { display:inline-block;width:7px;height:7px;border-radius:50%;background:var(--green);animation:pulse 2s infinite; }
@keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(.8)} }
</style>

<div class="sec-head">
  <div class="sec-head-left">
    <div class="sec-tag">Central Dashboard</div>
    <h1 class="sec-title">Overview</h1>
    <p class="sec-sub">Welcome back, <?php echo htmlspecialchars($user['name']); ?> — real-time overview of all parishes.</p>
  </div>
  <div style="display:flex;align-items:center;gap:10px">
    <span style="font-size:.72rem;color:var(--ink-30);display:flex;align-items:center;gap:5px">
      <span class="live-dot"></span> Live · Updated <span id="lastUpdated"><?php echo date('g:i A'); ?></span>
    </span>
    <button onclick="refreshStats()" class="btn-sm btn-outline" id="refreshBtn">↺ Refresh</button>
    <a href="parishes.php?action=add" class="btn-sm btn-navy">+ Add Parish</a>
  </div>
</div>

<!-- STAT CARDS -->
<div class="stats-grid">
  <div class="stat-card stat-navy">
    <div class="stat-icon">⛪</div>
    <div class="stat-label">Total Parishes</div>
    <div class="stat-value" id="stat-parishes"><?php echo $total_parishes; ?></div>
    <div class="stat-delta">Active vicariate territories</div>
  </div>
  <div class="stat-card stat-blue">
    <div class="stat-icon">👤</div>
    <div class="stat-label">Total Users</div>
    <div class="stat-value" id="stat-users"><?php echo number_format($total_users); ?></div>
    <div class="stat-delta">Registered parishioners &amp; staff</div>
  </div>
  <div class="stat-card stat-amber">
    <div class="stat-icon">📋</div>
    <div class="stat-label">Applications</div>
    <div class="stat-value" id="stat-apps"><?php echo number_format($total_applications); ?></div>
    <div class="stat-delta"><span id="stat-pending-sub"><?php echo $pending_apps; ?></span> pending review</div>
  </div>
  <div class="stat-card stat-gold">
    <div class="stat-icon">₱</div>
    <div class="stat-label">Total Revenue</div>
    <div class="stat-value" id="stat-revenue">₱<?php echo number_format($total_revenue); ?></div>
    <div class="stat-delta">Completed payments</div>
  </div>
  <div class="stat-card stat-green">
    <div class="stat-icon">☀</div>
    <div class="stat-label">Today's Revenue</div>
    <div class="stat-value" id="stat-today">₱<?php echo number_format($today_revenue); ?></div>
    <div class="stat-delta"><?php echo date('F j, Y'); ?></div>
  </div>
  <div class="stat-card stat-wine">
    <div class="stat-icon">⏳</div>
    <div class="stat-label">Pending Apps</div>
    <div class="stat-value" id="stat-pending"><?php echo $pending_apps; ?></div>
    <div class="stat-delta down">Awaiting action</div>
  </div>
</div>

<?php if($pending_apps > 0): ?>
<div class="notice notice-amber" id="pendingNotice">
  <span>⚠</span>
  <span><strong id="pendingCount"><?php echo $pending_apps; ?> applications</strong> are pending review across parishes. Coordinate with parish secretaries to process them promptly.</span>
</div>
<?php endif; ?>

<div class="grid-2-1">
  <!-- Recent Applications -->
  <div class="card">
    <div class="card-head">
      <h3>Recent Applications</h3>
      <a href="applications.php" class="btn-sm btn-outline">View All</a>
    </div>
    <div class="card-body" style="padding:0">
      <div class="tbl-wrap">
        <table>
          <thead>
            <tr><th>#</th><th>Parishioner</th><th>Service</th><th>Parish</th><th>Status</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php
            $demo_apps = [
              ['id'=>1052,'name'=>'Gloria Torres','service'=>'Baptism','parish'=>'San Jose Cathedral','status'=>'pending'],
              ['id'=>1043,'name'=>'Juan dela Cruz','service'=>'Wedding','parish'=>'Sta. Rosa Parish','status'=>'approved'],
              ['id'=>1044,'name'=>'Ana Reyes','service'=>'Confirmation','parish'=>'San Pedro Parish','status'=>'pending'],
              ['id'=>1045,'name'=>'Pedro Gomez','service'=>'Funeral Mass','parish'=>'San Jose Cathedral','status'=>'rejected'],
              ['id'=>1046,'name'=>'Liza Ramos','service'=>'Baptism','parish'=>'Immaculate Concepcion','status'=>'approved'],
              ['id'=>1047,'name'=>'Carlos Bautista','service'=>'Mass Intention','parish'=>'San Jose Cathedral','status'=>'pending'],
            ];
            $pillMap = ['approved'=>'pill-green','rejected'=>'pill-wine','pending'=>'pill-amber'];
            foreach($demo_apps as $row):
              $pill = $pillMap[$row['status']] ?? 'pill-amber';
            ?>
            <tr>
              <td style="color:var(--ink-30);font-size:.72rem">#<?php echo $row['id']; ?></td>
              <td style="font-weight:500"><?php echo htmlspecialchars($row['name']); ?></td>
              <td><?php echo htmlspecialchars($row['service']); ?></td>
              <td style="font-size:.78rem;color:var(--ink-60)"><?php echo htmlspecialchars($row['parish']); ?></td>
              <td><span class="pill <?php echo $pill; ?>"><?php echo ucfirst($row['status']); ?></span></td>
              <td><a href="applications.php?view=<?php echo $row['id']; ?>" class="act-btn act-navy">View</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Right sidebar -->
  <div style="display:flex;flex-direction:column;gap:18px">

    <!-- Quick Actions -->
    <div class="card">
      <div class="card-head"><h3>Quick Actions</h3></div>
      <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px">
          <?php
          $qa = [
            ['⛪','parishes.php','Add Parish'],
            ['👤','users.php?action=add','Add Staff'],
            ['📢','announcements.php','Announce'],
            ['📊','reports.php','Reports'],
            ['💾','backup.php','Backup'],
            ['₱','finance.php','Finance'],
          ];
          foreach($qa as [$icon,$href,$label]): ?>
          <a href="<?php echo $href; ?>" style="display:flex;flex-direction:column;align-items:center;gap:5px;padding:13px 8px;border-radius:10px;background:#F0EDE8;border:1px solid var(--ink-10);font-size:.7rem;font-weight:500;color:var(--ink-60);text-align:center;transition:all .2s" onmouseover="this.style.background='var(--navy)';this.style.color='white'" onmouseout="this.style.background='#F0EDE8';this.style.color='var(--ink-60)'">
            <span style="font-size:1.1rem"><?php echo $icon; ?></span>
            <?php echo $label; ?>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Live Activity Feed -->
    <div class="card">
      <div class="card-head">
        <h3>Live Activity</h3>
        <span style="display:flex;align-items:center;gap:5px;font-size:.68rem;color:var(--green)"><span class="live-dot"></span>Live</span>
      </div>
      <div class="card-body" style="padding:0" id="activityFeed">
        <?php
        $activity = [
          ['green','New application #1053 submitted — Mass Intention','2m'],
          ['gold','Payment verified — Baptism #1052 (GCash ₱500)','8m'],
          ['navy','Wedding application #1049 approved','1h'],
          ['wine','Application #1045 rejected — Missing document','2h'],
          ['gold','Announcement sent — Holy Week Schedule 2026','5h'],
          ['green','New staff account — Ana Gomez, Sta. Rosa Parish','Yesterday'],
        ];
        foreach($activity as [$dot,$msg,$time]): ?>
        <div style="display:flex;gap:12px;padding:11px 20px;border-bottom:1px solid var(--ink-10)">
          <div style="width:7px;height:7px;border-radius:50%;background:var(--<?php echo $dot; ?>);flex-shrink:0;margin-top:5px"></div>
          <div style="font-size:.79rem;color:var(--ink);flex:1;line-height:1.4"><?php echo htmlspecialchars($msg); ?></div>
          <div style="font-size:.68rem;color:var(--ink-30);white-space:nowrap"><?php echo $time; ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

  </div>
</div>

<!-- Parish Performance Overview -->
<div class="card" style="margin-top:4px">
  <div class="card-head">
    <h3>Parish Performance Overview</h3>
    <a href="analytics.php" class="card-tag" style="color:var(--gold)">Full Analytics →</a>
  </div>
  <div class="card-body" style="padding:0">
    <div class="tbl-wrap">
      <table>
        <thead>
          <tr><th>Parish</th><th>Applications</th><th>Volume</th><th>Approval Rate</th><th>Revenue</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php
          $perf = [
            ['San Jose Cathedral', 42, 35, '83%', 45200, 'active'],
            ['Sta. Rosa de Lima Parish', 28, 22, '79%', 32100, 'active'],
            ['Immaculate Concepcion', 31, 26, '84%', 18900, 'active'],
            ['San Pedro Parish', 19, 16, '84%', 21800, 'active'],
            ['San Isidro Parish', 5, 4, '80%', 6500, 'inactive'],
          ];
          $max_app = max(array_column($perf, 1));
          foreach($perf as $pr):
            $pct = round(($pr[1]/$max_app)*100);
          ?>
          <tr>
            <td style="font-weight:500"><?php echo htmlspecialchars($pr[0]); ?></td>
            <td style="text-align:center;font-weight:600;color:var(--navy)"><?php echo $pr[1]; ?></td>
            <td style="width:120px">
              <div class="bar-track"><div class="bar-fill" style="width:<?php echo $pct; ?>%;background:var(--navy)"></div></div>
            </td>
            <td style="text-align:center">
              <span class="pill pill-green"><?php echo $pr[3]; ?></span>
            </td>
            <td style="font-weight:600;color:var(--green)">₱<?php echo number_format($pr[4]); ?></td>
            <td><span class="pill <?php echo $pr[5]==='active'?'pill-green':'pill-wine'; ?>"><?php echo ucfirst($pr[5]); ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
// ── AUTO-REFRESH STATS ────────────────────────
let refreshInterval;

function refreshStats() {
    const btn = document.getElementById('refreshBtn');
    btn.textContent = '↺ Refreshing…';
    btn.disabled = true;

    // Flash all stat values
    document.querySelectorAll('.stat-value').forEach(el => el.classList.add('updating'));

    fetch('dashboard.php?ajax=stats')
        .then(r => r.json())
        .then(data => {
            document.getElementById('stat-parishes').textContent = data.total_parishes;
            document.getElementById('stat-users').textContent    = data.total_users.toLocaleString();
            document.getElementById('stat-apps').textContent     = data.total_applications.toLocaleString();
            document.getElementById('stat-revenue').textContent  = '₱' + data.total_revenue.toLocaleString();
            document.getElementById('stat-today').textContent    = '₱' + data.today_revenue.toLocaleString();
            document.getElementById('stat-pending').textContent  = data.pending_apps;
            document.getElementById('stat-pending-sub').textContent = data.pending_apps;
            document.getElementById('lastUpdated').textContent   = data.last_updated;

            // Update pending notice
            const notice = document.getElementById('pendingNotice');
            const pCount = document.getElementById('pendingCount');
            if (notice && pCount) {
                pCount.textContent = data.pending_apps + ' applications';
                notice.style.display = data.pending_apps > 0 ? 'flex' : 'none';
            }

            setTimeout(() => document.querySelectorAll('.stat-value').forEach(el => el.classList.remove('updating')), 600);
        })
        .catch(() => {
            // Silent fail — keep existing values
        })
        .finally(() => {
            btn.textContent = '↺ Refresh';
            btn.disabled = false;
        });
}

// Auto-refresh every 60 seconds
refreshInterval = setInterval(refreshStats, 60000);

// Cleanup on page leave
window.addEventListener('beforeunload', () => clearInterval(refreshInterval));
</script>

<?php include 'includes/layout_footer.php'; ?>