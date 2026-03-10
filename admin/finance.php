<?php
/**
 * Finance — Dynamic version with AJAX payment verification and filters
 */

// require_once '../includes/auth.php';
// require_once '../includes/db.php';
// checkRole('admin');
// $user = currentUser();
$user = ['name' => 'Administrator', 'email' => 'admin@vicariate.ph', 'id' => 1];

// ── AJAX HANDLERS ─────────────────────────────
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');

    if ($_GET['ajax'] === 'verify_payment' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        // Real DB: $conn->query("UPDATE payments SET status='completed', verified_by={$user['id']}, verified_at=NOW() WHERE id=$id");
        echo json_encode(['success' => true, 'message' => "Payment #$id verified and marked as completed."]);
        exit;
    }

    if ($_GET['ajax'] === 'refund' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        // Real DB: $conn->query("UPDATE payments SET status='refunded' WHERE id=$id");
        echo json_encode(['success' => true, 'message' => "Refund processed for payment #$id."]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    exit;
}

// ── FILTER PARAMS ─────────────────────────────
$method_filter  = $_GET['method']  ?? '';
$status_filter  = $_GET['status']  ?? '';
$parish_filter  = $_GET['parish']  ?? '';
$date_from      = $_GET['date_from'] ?? date('Y-m-01');
$date_to        = $_GET['date_to']   ?? date('Y-m-t');
$page_num       = max(1,(int)($_GET['page'] ?? 1));
$per_page       = 12;

// ── DEMO DATA ─────────────────────────────────
$all_payments = [
    ['id'=>201,'app_id'=>1042,'name'=>'Maria Santos','service'=>'Baptism','parish'=>'San Jose Cathedral','amount'=>500,'method'=>'GCash','status'=>'completed','date'=>'2026-02-25'],
    ['id'=>202,'app_id'=>1043,'name'=>'Juan dela Cruz','service'=>'Wedding','parish'=>'Sta. Rosa de Lima Parish','amount'=>2500,'method'=>'Cash','status'=>'completed','date'=>'2026-02-25'],
    ['id'=>203,'app_id'=>1047,'name'=>'Carlos Bautista','service'=>'Mass Intention','parish'=>'San Jose Cathedral','amount'=>200,'method'=>'GCash','status'=>'completed','date'=>'2026-02-24'],
    ['id'=>204,'app_id'=>1048,'name'=>'Rosa Villanueva','service'=>'Blessing','parish'=>'Sta. Rosa de Lima Parish','amount'=>150,'method'=>'Cash','status'=>'pending','date'=>'2026-02-24'],
    ['id'=>205,'app_id'=>1046,'name'=>'Liza Ramos','service'=>'Baptism','parish'=>'Immaculate Concepcion','amount'=>500,'method'=>'GCash','status'=>'completed','date'=>'2026-02-23'],
    ['id'=>206,'app_id'=>1045,'name'=>'Pedro Gomez','service'=>'Funeral Mass','parish'=>'San Jose Cathedral','amount'=>800,'method'=>'—','status'=>'pending','date'=>'2026-02-22'],
    ['id'=>207,'app_id'=>1044,'name'=>'Ana Reyes','service'=>'Confirmation','parish'=>'San Pedro Parish','amount'=>300,'method'=>'GCash','status'=>'pending','date'=>'2026-02-21'],
    ['id'=>208,'app_id'=>1049,'name'=>'Miguel Santos','service'=>'Wedding','parish'=>'San Jose Cathedral','amount'=>2500,'method'=>'Cash','status'=>'completed','date'=>'2026-02-20'],
    ['id'=>209,'app_id'=>1050,'name'=>'Elena Cruz','service'=>'Baptism','parish'=>'San Pedro Parish','amount'=>500,'method'=>'GCash','status'=>'completed','date'=>'2026-02-20'],
    ['id'=>210,'app_id'=>1051,'name'=>'Roberto Ramos','service'=>'Confirmation','parish'=>'Immaculate Concepcion','amount'=>300,'method'=>'Cash','status'=>'completed','date'=>'2026-02-18'],
    ['id'=>211,'app_id'=>1052,'name'=>'Gloria Torres','service'=>'Baptism','parish'=>'San Jose Cathedral','amount'=>500,'method'=>'GCash','status'=>'completed','date'=>'2026-02-17'],
    ['id'=>212,'app_id'=>1053,'name'=>'Fernando Aquino','service'=>'Mass Intention','parish'=>'Sta. Rosa de Lima Parish','amount'=>200,'method'=>'—','status'=>'pending','date'=>'2026-02-15'],
];

$parishes_list = ['San Jose Cathedral','Sta. Rosa de Lima Parish','San Pedro Parish','Immaculate Concepcion','San Isidro Parish'];

// Filter
$filtered = $all_payments;
if($method_filter) $filtered = array_filter($filtered, fn($p) => strtolower($p['method']) === strtolower($method_filter));
if($status_filter) $filtered = array_filter($filtered, fn($p) => $p['status'] === $status_filter);
if($parish_filter) $filtered = array_filter($filtered, fn($p) => $p['parish'] === $parish_filter);
$filtered = array_values($filtered);

$total = count($filtered);
$total_pages = max(1, ceil($total / $per_page));
$page_num = min($page_num, $total_pages);
$paged = array_slice($filtered, ($page_num-1)*$per_page, $per_page);

// Summary stats
$total_collected = array_sum(array_map(fn($p)=>$p['status']==='completed'?$p['amount']:0, $all_payments));
$today_collected = array_sum(array_map(fn($p)=>$p['status']==='completed'&&$p['date']===date('Y-m-d')?$p['amount']:0, $all_payments));
$pending_count   = count(array_filter($all_payments, fn($p)=>$p['status']==='pending'));
$monthly_amt     = array_sum(array_map(fn($p)=>$p['status']==='completed'&&substr($p['date'],0,7)===date('Y-m')?$p['amount']:0, $all_payments));

$rev_by_service = [
    ['service'=>'Wedding','total'=>52000,'count'=>24],
    ['service'=>'Baptism','total'=>28500,'count'=>57],
    ['service'=>'Confirmation','total'=>18900,'count'=>63],
    ['service'=>'Funeral Mass','total'=>12800,'count'=>16],
    ['service'=>'Mass Intention','total'=>7600,'count'=>38],
    ['service'=>'Blessing','total'=>4650,'count'=>31],
];
$max_svc = max(array_column($rev_by_service,'total'));
$colors = ['#C9A84C','#1B2A4A','#2A7A52','#C97A20','#7A2A3A','#2A52A4'];

$page_id    = 'finance';
$page_title = 'Financial Oversight';
$page_sub   = 'Finance';
include 'includes/layout.php';
?>

<style>
.toast { position:fixed;bottom:28px;right:28px;padding:12px 20px;border-radius:10px;font-size:.82rem;font-weight:500;box-shadow:0 8px 24px rgba(0,0,0,.15);z-index:600;transform:translateY(80px);opacity:0;transition:.3s cubic-bezier(.4,0,.2,1);max-width:360px; }
.toast.show { transform:none;opacity:1; }
.toast-success { background:var(--green);color:white; }
.toast-error   { background:var(--wine);color:white; }
</style>
<div class="toast" id="toast"></div>

<div class="sec-head">
  <div class="sec-head-left">
    <div class="sec-tag">Financial Oversight</div>
    <h1 class="sec-title">Finance</h1>
    <p class="sec-sub">Consolidated financial overview and payment management across all parishes.</p>
  </div>
  <div style="display:flex;gap:8px">
    <a href="reports.php?type=financial" class="btn-sm btn-outline">Export Report</a>
    <a href="reports.php?type=financial&period=monthly" class="btn-sm btn-navy">Monthly Report</a>
  </div>
</div>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
  <div class="stat-card stat-gold">
    <div class="stat-icon">₱</div>
    <div class="stat-label">Total Collected</div>
    <div class="stat-value">₱<?php echo number_format($total_collected); ?></div>
    <div class="stat-delta">All completed payments</div>
  </div>
  <div class="stat-card stat-green">
    <div class="stat-icon">📅</div>
    <div class="stat-label">This Month</div>
    <div class="stat-value">₱<?php echo number_format($monthly_amt); ?></div>
    <div class="stat-delta"><?php echo date('F Y'); ?></div>
  </div>
  <div class="stat-card stat-navy">
    <div class="stat-icon">☀</div>
    <div class="stat-label">Today</div>
    <div class="stat-value">₱<?php echo number_format($today_collected); ?></div>
    <div class="stat-delta"><?php echo date('M j, Y'); ?></div>
  </div>
  <div class="stat-card stat-wine">
    <div class="stat-icon">⏳</div>
    <div class="stat-label">Pending</div>
    <div class="stat-value"><?php echo $pending_count; ?></div>
    <div class="stat-delta down">Awaiting verification</div>
  </div>
</div>

<div class="grid-2">
  <!-- Revenue by Service Chart -->
  <div class="card">
    <div class="card-head"><h3>Revenue by Service</h3><a href="reports.php?type=service_demand" class="card-tag" style="color:var(--gold)">View Report →</a></div>
    <div class="card-body">
      <div class="bar-list">
        <?php foreach($rev_by_service as $i => $r): $pct = round(($r['total']/$max_svc)*100); ?>
        <div class="bar-item">
          <div class="bar-top">
            <span class="bar-label"><?php echo htmlspecialchars($r['service']); ?> <span style="font-size:.7rem;color:var(--ink-30)">(<?php echo $r['count']; ?>)</span></span>
            <span class="bar-val">₱<?php echo number_format($r['total']); ?></span>
          </div>
          <div class="bar-track"><div class="bar-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $colors[$i%6]; ?>"></div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Monthly trend (CSS chart) -->
  <div class="card">
    <div class="card-head"><h3>Monthly Revenue Trend</h3><span class="card-tag">Sep 2025 – Feb 2026</span></div>
    <div class="card-body">
      <?php
      $monthly_trend = ['Sep'=>18200,'Oct'=>22100,'Nov'=>31400,'Dec'=>19800,'Jan'=>38750,'Feb'=>34100];
      $max_m = max($monthly_trend);
      ?>
      <div style="display:flex;align-items:flex-end;gap:8px;height:130px;margin-bottom:14px">
        <?php foreach($monthly_trend as $m => $v): $h = round(($v/$max_m)*100); ?>
        <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:5px">
          <span style="font-size:.66rem;color:var(--ink-60);font-weight:500">₱<?php echo number_format($v/1000,0); ?>k</span>
          <div style="width:100%;background:var(--navy);border-radius:5px 5px 0 0;height:<?php echo $h; ?>%;transition:height .6s ease;min-height:6px" title="<?php echo $m; ?>: ₱<?php echo number_format($v); ?>"></div>
          <span style="font-size:.64rem;color:var(--ink-30);text-transform:uppercase"><?php echo $m; ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <div style="border-top:1px solid var(--ink-10);padding-top:12px;display:flex;justify-content:space-between">
        <span style="font-size:.75rem;color:var(--ink-60)">6-month total: <strong>₱<?php echo number_format(array_sum($monthly_trend)); ?></strong></span>
        <span style="font-size:.75rem;color:var(--green)">↑ 18% vs prior period</span>
      </div>
    </div>
  </div>
</div>

<!-- Payments Table with Filters -->
<div class="card">
  <div class="card-head">
    <h3>Payment Transactions</h3>
    <div style="display:flex;gap:8px;align-items:center">
      <span class="card-tag"><?php echo $total; ?> transactions</span>
      <a href="reports.php?type=financial" class="act-btn act-navy" style="font-size:.72rem">Export ⬇</a>
    </div>
  </div>

  <!-- Filters -->
  <div style="padding:12px 22px;border-bottom:1px solid var(--ink-10);background:#FAFAF8">
    <form method="GET" action="finance.php" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <select name="status" onchange="this.form.submit()" style="font-size:.8rem;padding:6px 12px;border:1.5px solid var(--ink-10);border-radius:8px;background:var(--white);outline:none;cursor:pointer">
        <option value="">All Status</option>
        <option value="completed" <?php echo $status_filter==='completed'?'selected':''; ?>>Completed</option>
        <option value="pending"   <?php echo $status_filter==='pending'?'selected':''; ?>>Pending</option>
        <option value="refunded"  <?php echo $status_filter==='refunded'?'selected':''; ?>>Refunded</option>
      </select>
      <select name="method" onchange="this.form.submit()" style="font-size:.8rem;padding:6px 12px;border:1.5px solid var(--ink-10);border-radius:8px;background:var(--white);outline:none;cursor:pointer">
        <option value="">All Methods</option>
        <option value="GCash" <?php echo $method_filter==='GCash'?'selected':''; ?>>GCash</option>
        <option value="Cash"  <?php echo $method_filter==='Cash'?'selected':''; ?>>Cash</option>
      </select>
      <select name="parish" onchange="this.form.submit()" style="font-size:.8rem;padding:6px 12px;border:1.5px solid var(--ink-10);border-radius:8px;background:var(--white);outline:none;cursor:pointer">
        <option value="">All Parishes</option>
        <?php foreach($parishes_list as $pl): ?>
        <option value="<?php echo $pl; ?>" <?php echo $parish_filter===$pl?'selected':''; ?>><?php echo $pl; ?></option>
        <?php endforeach; ?>
      </select>
      <?php if($status_filter||$method_filter||$parish_filter): ?>
      <a href="finance.php" style="font-size:.75rem;color:var(--wine);padding:4px 10px;border:1px solid var(--wine-dim);border-radius:20px">✕ Clear</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="card-body" style="padding:0">
    <div class="tbl-wrap">
      <table>
        <thead>
          <tr><th>Ref #</th><th>Parishioner</th><th>Service</th><th>Parish</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if(empty($paged)): ?>
          <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--ink-30);font-style:italic">No transactions match the current filter.</td></tr>
          <?php endif; ?>
          <?php foreach($paged as $p):
            $pst = $p['status'];
            $ppill = match($pst) { 'completed'=>'pill-green','refunded'=>'pill-navy', default=>'pill-amber' };
          ?>
          <tr id="pay-row-<?php echo $p['id']; ?>">
            <td style="font-family:monospace;font-size:.72rem;color:var(--ink-30)">#<?php echo $p['id']; ?></td>
            <td style="font-weight:500"><?php echo htmlspecialchars($p['name']); ?></td>
            <td><?php echo htmlspecialchars($p['service']); ?></td>
            <td style="font-size:.78rem;color:var(--ink-60)"><?php echo htmlspecialchars($p['parish']); ?></td>
            <td style="font-weight:700;color:var(--navy)">₱<?php echo number_format($p['amount'],2); ?></td>
            <td>
              <?php if($p['method']==='GCash'): ?>
              <span style="display:inline-flex;align-items:center;gap:4px;font-size:.75rem"><span style="color:#007BFF">●</span> GCash</span>
              <?php elseif($p['method']==='Cash'): ?>
              <span style="display:inline-flex;align-items:center;gap:4px;font-size:.75rem"><span style="color:var(--green)">●</span> Cash</span>
              <?php else: ?><span style="font-size:.75rem;color:var(--ink-30)">—</span><?php endif; ?>
            </td>
            <td><span class="pill <?php echo $ppill; ?>" id="pay-status-<?php echo $p['id']; ?>"><?php echo ucfirst($pst); ?></span></td>
            <td style="font-size:.75rem;color:var(--ink-30)"><?php echo date('M j, Y', strtotime($p['date'])); ?></td>
            <td>
              <?php if($pst === 'pending'): ?>
              <button onclick="verifyPayment(<?php echo $p['id']; ?>)" class="act-btn act-green" title="Verify & complete payment">✓ Verify</button>
              <button onclick="if(confirm('Process refund for ₱<?php echo $p['amount']; ?>?')) refundPayment(<?php echo $p['id']; ?>)" class="act-btn act-wine" title="Refund">Refund</button>
              <?php elseif($pst === 'completed'): ?>
              <button onclick="if(confirm('Process refund for ₱<?php echo $p['amount']; ?>?')) refundPayment(<?php echo $p['id']; ?>)" class="act-btn act-wine" title="Refund">Refund</button>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr style="background:rgba(201,168,76,.05)">
            <td colspan="4" style="padding:12px 14px;font-size:.78rem;font-weight:600;color:var(--ink-60);text-align:right">
              Showing <?php echo count($paged); ?> transactions:
            </td>
            <td style="padding:12px 14px;font-weight:700;color:var(--navy)">
              ₱<?php echo number_format(array_sum(array_map(fn($p)=>$p['status']==='completed'?$p['amount']:0,$paged)),2); ?>
            </td>
            <td colspan="4"></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- Pagination -->
  <?php if($total_pages > 1): ?>
  <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 22px;border-top:1px solid var(--ink-10)">
    <span style="font-size:.78rem;color:var(--ink-30)">Page <?php echo $page_num; ?> of <?php echo $total_pages; ?></span>
    <div style="display:flex;gap:4px">
      <?php $bq = http_build_query(['status'=>$status_filter,'method'=>$method_filter,'parish'=>$parish_filter]);
      if($page_num > 1): ?><a href="?<?php echo $bq; ?>&page=<?php echo $page_num-1; ?>" class="act-btn act-navy">← Prev</a><?php endif;
      for($p = max(1,$page_num-2); $p <= min($total_pages,$page_num+2); $p++):
        $as = $p===$page_num ? 'background:var(--navy);color:var(--white);' : '';
      ?><a href="?<?php echo $bq; ?>&page=<?php echo $p; ?>" class="act-btn" style="<?php echo $as; ?>min-width:32px;justify-content:center;border:1px solid var(--ink-10)"><?php echo $p; ?></a><?php endfor;
      if($page_num < $total_pages): ?><a href="?<?php echo $bq; ?>&page=<?php echo $page_num+1; ?>" class="act-btn act-navy">Next →</a><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = `toast toast-${type} show`;
    setTimeout(() => t.classList.remove('show'), 3800);
}

function verifyPayment(id) {
    const fd = new FormData(); fd.append('id', id);
    fetch('finance.php?ajax=verify_payment', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const badge = document.getElementById(`pay-status-${id}`);
                if (badge) { badge.className = 'pill pill-green'; badge.textContent = 'Completed'; }
                const row = document.getElementById(`pay-row-${id}`);
                if (row) { const lastTd = row.cells[row.cells.length-1]; lastTd.innerHTML = '<span style="font-size:.72rem;color:var(--ink-30)">Verified ✓</span>'; }
                showToast(`✓ ${data.message}`, 'success');
            } else showToast(`✕ ${data.message}`, 'error');
        });
}

function refundPayment(id) {
    const fd = new FormData(); fd.append('id', id);
    fetch('finance.php?ajax=refund', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const badge = document.getElementById(`pay-status-${id}`);
                if (badge) { badge.className = 'pill pill-navy'; badge.textContent = 'Refunded'; }
                showToast(`✓ ${data.message}`, 'success');
            } else showToast(`✕ ${data.message}`, 'error');
        });
}
</script>

<?php include 'includes/layout_footer.php'; ?>