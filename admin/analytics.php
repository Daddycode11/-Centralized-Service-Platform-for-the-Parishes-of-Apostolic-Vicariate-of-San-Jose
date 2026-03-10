<?php
$user = ['name' => 'Administrator', 'email' => 'admin@vicariate.ph'];

$top_services = [
    ['service'=>'Baptism','total'=>57,'pct'=>100],
    ['service'=>'Confirmation','total'=>63,'pct'=>100],
    ['service'=>'Mass Intention','total'=>38,'pct'=>67],
    ['service'=>'Wedding','total'=>24,'pct'=>42],
    ['service'=>'Funeral Mass','total'=>16,'pct'=>28],
    ['service'=>'Blessing','total'=>31,'pct'=>54],
];
$max_svc = max(array_column($top_services,'total'));
foreach($top_services as &$s) $s['pct'] = round(($s['total']/$max_svc)*100);
unset($s);

$monthly_data = [
    'Sep'=>28,'Oct'=>35,'Nov'=>42,'Dec'=>31,'Jan'=>48,'Feb'=>39
];

$parish_compare = [
    ['parish'=>'San Jose Cathedral','apps'=>42,'revenue'=>45200],
    ['parish'=>'Sta. Rosa de Lima','apps'=>28,'revenue'=>32100],
    ['parish'=>'San Pedro Parish','apps'=>19,'revenue'=>21800],
    ['parish'=>'Immaculate Concepcion','apps'=>31,'revenue'=>18900],
    ['parish'=>'San Isidro Parish','apps'=>5,'revenue'=>6500],
];
$max_apps = max(array_column($parish_compare,'apps'));

$colors = ['#C9A84C','#1B2A4A','#2A7A52','#C97A20','#7A2A3A'];

$page_id    = 'analytics';
$page_title = 'Analytics';
$page_sub   = 'Advanced Analytics';
include 'includes/layout.php';
?>

<div class="sec-head">
  <div class="sec-head-left">
    <div class="sec-tag">Advanced Analytics</div>
    <h1 class="sec-title">Analytics</h1>
    <p class="sec-sub">Insights, trends, and performance across the Apostolic Vicariate of San Jose.</p>
  </div>
  <div style="display:flex;gap:8px;align-items:center">
    <select style="font-size:.8rem;padding:7px 14px;border:1.5px solid var(--ink-10);border-radius:8px;background:var(--white);outline:none;cursor:pointer">
      <option>Last 6 months</option>
      <option>This year</option>
      <option>Last year</option>
    </select>
  </div>
</div>

<!-- Summary stats -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px">
  <div class="stat-card stat-gold"><div class="stat-icon">📈</div><div class="stat-label">Growth Rate</div><div class="stat-value">+18%</div><div class="stat-delta">vs. last quarter</div></div>
  <div class="stat-card stat-green"><div class="stat-icon">📋</div><div class="stat-label">Peak Month</div><div class="stat-value">January</div><div class="stat-delta">48 applications</div></div>
  <div class="stat-card stat-blue"><div class="stat-icon">⛪</div><div class="stat-label">Top Parish</div><div class="stat-value">San Jose</div><div class="stat-delta">42 applications total</div></div>
  <div class="stat-card stat-amber"><div class="stat-icon">⭐</div><div class="stat-label">Top Service</div><div class="stat-value">Baptism</div><div class="stat-delta">57 applications total</div></div>
</div>

<div class="grid-2">
  <!-- Most Requested Services -->
  <div class="card">
    <div class="card-head"><h3>Most Requested Services</h3><span class="card-tag">All time</span></div>
    <div class="card-body">
      <div class="bar-list">
        <?php foreach($top_services as $i => $s): ?>
        <div class="bar-item">
          <div class="bar-top">
            <span class="bar-label"><?php echo htmlspecialchars($s['service']); ?></span>
            <span class="bar-val"><?php echo $s['total']; ?> apps</span>
          </div>
          <div class="bar-track">
            <div class="bar-fill" style="width:<?php echo $s['pct']; ?>%;background:<?php echo $colors[$i%5]; ?>"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Monthly Applications Chart (CSS-based) -->
  <div class="card">
    <div class="card-head"><h3>Monthly Applications</h3><span class="card-tag">Sep 2025 – Feb 2026</span></div>
    <div class="card-body">
      <?php $max_m = max($monthly_data); ?>
      <div style="display:flex;align-items:flex-end;gap:10px;height:140px;margin-bottom:12px">
        <?php foreach($monthly_data as $month => $val):
          $h = round(($val/$max_m)*100);
        ?>
        <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px">
          <span style="font-size:.72rem;color:var(--ink-60);font-weight:500"><?php echo $val; ?></span>
          <div style="width:100%;background:var(--navy);border-radius:6px 6px 0 0;height:<?php echo $h; ?>%;transition:height .6s ease;min-height:8px"></div>
          <span style="font-size:.65rem;color:var(--ink-30);text-transform:uppercase;letter-spacing:.05em"><?php echo $month; ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="notice notice-navy" style="font-size:.75rem;padding:10px 14px">
        <span>📌</span>
        <span>Connect Chart.js for interactive graphs with tooltips and zoom.</span>
      </div>
    </div>
  </div>
</div>

<!-- Parish Comparison -->
<div class="card">
  <div class="card-head">
    <h3>Parish Comparison</h3>
    <span class="card-tag">Applications vs Revenue</span>
  </div>
  <div class="card-body" style="padding:0">
    <div class="tbl-wrap">
      <table>
        <thead>
          <tr><th>Parish</th><th>Applications</th><th>Volume</th><th>Revenue</th><th>Avg per App</th></tr>
        </thead>
        <tbody>
          <?php foreach($parish_compare as $i => $p):
            $pct  = round(($p['apps']/$max_apps)*100);
            $avg  = $p['apps'] > 0 ? round($p['revenue']/$p['apps']) : 0;
          ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <div style="width:10px;height:10px;border-radius:50%;background:<?php echo $colors[$i%5]; ?>"></div>
                <span style="font-weight:500"><?php echo htmlspecialchars($p['parish']); ?></span>
              </div>
            </td>
            <td><?php echo $p['apps']; ?></td>
            <td style="width:200px">
              <div class="bar-track">
                <div class="bar-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $colors[$i%5]; ?>"></div>
              </div>
            </td>
            <td style="font-weight:600;color:var(--navy)">₱<?php echo number_format($p['revenue']); ?></td>
            <td style="color:var(--ink-60)">₱<?php echo number_format($avg); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Revenue Forecast notice -->
<div class="card">
  <div class="card-head"><h3>Revenue Forecast</h3><span class="card-tag">AI-assisted</span></div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px">
      <?php
      $forecasts = [
        ['label'=>'March 2026 (est.)','val'=>'₱42,000','trend'=>'+8%','class'=>'stat-green'],
        ['label'=>'Q2 2026 (est.)','val'=>'₱115,000','trend'=>'+12%','class'=>'stat-blue'],
        ['label'=>'Annual 2026 (est.)','val'=>'₱480,000','trend'=>'+15%','class'=>'stat-gold'],
      ];
      foreach($forecasts as $f):
      ?>
      <div style="background:#F8F6F2;border-radius:10px;padding:16px;text-align:center;border:1px solid var(--ink-10)">
        <div style="font-size:.7rem;color:var(--ink-60);text-transform:uppercase;letter-spacing:.07em;margin-bottom:6px"><?php echo $f['label']; ?></div>
        <div style="font-family:var(--fh);font-size:1.4rem;font-weight:600;color:var(--navy);margin-bottom:4px"><?php echo $f['val']; ?></div>
        <div style="font-size:.72rem;color:var(--green)"><?php echo $f['trend']; ?> projected</div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="notice notice-amber" style="font-size:.78rem">
      <span>⚠</span>
      <span>Forecast is based on 6 months of historical data. Accuracy improves as more data is collected. Connect to Chart.js for interactive revenue projection charts.</span>
    </div>
  </div>
</div>

<?php include 'includes/layout_footer.php'; ?>