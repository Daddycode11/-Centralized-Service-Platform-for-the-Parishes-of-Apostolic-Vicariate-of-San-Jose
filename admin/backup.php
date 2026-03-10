<?php
$user = ['name' => 'Administrator', 'email' => 'admin@vicariate.ph'];
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['_action'] ?? '';
    if ($act === 'manual_backup') {
        /* Real: exec("mysqldump -u root -p dbname > backups/backup_" . date('Ymd_His') . ".sql"); */
        $flash = 'success:Backup triggered successfully. File saved to /backups/.';
    }
    if ($act === 'restore') {
        $flash = 'warning:Restore initiated. System may be briefly unavailable.';
    }
}

$backup_files = [
    ['file'=>'backup_20260225_020000.sql','size'=>'48.2 MB','date'=>'2026-02-25 02:00:00','type'=>'auto'],
    ['file'=>'backup_20260224_020000.sql','size'=>'47.9 MB','date'=>'2026-02-24 02:00:00','type'=>'auto'],
    ['file'=>'backup_20260223_020000.sql','size'=>'47.1 MB','date'=>'2026-02-23 02:00:00','type'=>'auto'],
    ['file'=>'backup_20260220_143200.sql','size'=>'46.8 MB','date'=>'2026-02-20 14:32:00','type'=>'manual'],
    ['file'=>'backup_20260215_020000.sql','size'=>'45.3 MB','date'=>'2026-02-15 02:00:00','type'=>'auto'],
];

$page_id    = 'backup';
$page_title = 'Backup & Restore';
$page_sub   = 'System';
include 'includes/layout.php';
?>

<?php if($flash): [$ftype,$fmsg] = explode(':',$flash,2); ?>
<div class="notice notice-<?php echo $ftype==='success'?'green':'amber'; ?> flash-msg" style="margin-bottom:20px;transition:opacity .5s">
  <span><?php echo $ftype==='success'?'✓':'⚠'; ?></span>
  <span><?php echo htmlspecialchars($fmsg); ?></span>
</div>
<?php endif; ?>

<div class="sec-head">
  <div class="sec-head-left">
    <div class="sec-tag">System</div>
    <h1 class="sec-title">Backup & Restore</h1>
    <p class="sec-sub">Manage database backups and system restore points.</p>
  </div>
</div>

<div class="grid-2" style="margin-bottom:18px">
  <!-- Manual Backup -->
  <div class="card">
    <div class="card-head"><h3>Manual Backup</h3></div>
    <div class="card-body">
      <div class="notice notice-navy" style="margin-bottom:16px">
        <span>ℹ</span>
        <span>Creates a full database snapshot immediately. May take a few moments depending on data size.</span>
      </div>
      <div style="background:#F8F6F2;border-radius:10px;padding:14px;margin-bottom:16px">
        <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:.07em;color:var(--ink-60);margin-bottom:4px">Last Backup</div>
        <div style="font-size:.88rem;font-weight:500;color:var(--ink)">Feb 25, 2026 — 2:00 AM</div>
        <div style="font-size:.75rem;color:var(--green);margin-top:2px">✓ Automatic · 48.2 MB</div>
      </div>
      <form method="POST" action="backup.php">
        <input type="hidden" name="_action" value="manual_backup">
        <button type="submit" class="btn-sm btn-navy" style="width:100%;padding:12px;margin-bottom:8px">⬇ Trigger Manual Backup Now</button>
      </form>
    </div>
  </div>

  <!-- Restore -->
  <div class="card">
    <div class="card-head"><h3>Restore Database</h3></div>
    <div class="card-body">
      <div class="notice notice-wine" style="margin-bottom:16px">
        <span>⚠</span>
        <span><strong>Warning:</strong> Restoring overwrites current data. This action cannot be undone. Take a fresh backup before restoring.</span>
      </div>
      <form method="POST" action="backup.php" enctype="multipart/form-data" onsubmit="return confirm('Are you sure? This will overwrite the current database and cannot be undone.')">
        <input type="hidden" name="_action" value="restore">
        <div class="form-group">
          <label>Upload Backup File (.sql / .gz)</label>
          <input type="file" name="backup_file" accept=".sql,.gz" required>
        </div>
        <button type="submit" class="btn-sm" style="width:100%;padding:11px;background:none;border:1.5px solid var(--wine);color:var(--wine);border-radius:30px;font-size:.78rem;cursor:pointer">
          ⚠ Restore from Backup
        </button>
      </form>
    </div>
  </div>
</div>

<!-- Backup History -->
<div class="card">
  <div class="card-head">
    <h3>Backup History</h3>
    <div style="display:flex;align-items:center;gap:8px">
      <span class="pill pill-green">Auto: Daily 2:00 AM</span>
      <span class="card-tag">30-day retention</span>
    </div>
  </div>
  <div class="card-body" style="padding:0">
    <div class="tbl-wrap">
      <table>
        <thead>
          <tr><th>File</th><th>Type</th><th>Size</th><th>Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach($backup_files as $b): ?>
          <tr>
            <td style="font-size:.8rem;font-family:monospace"><?php echo htmlspecialchars($b['file']); ?></td>
            <td>
              <span class="pill <?php echo $b['type']==='auto'?'pill-navy':'pill-gold'; ?>">
                <?php echo $b['type']==='auto'?'Automatic':'Manual'; ?>
              </span>
            </td>
            <td style="font-size:.8rem;color:var(--ink-60)"><?php echo $b['size']; ?></td>
            <td style="font-size:.75rem;color:var(--ink-30)"><?php echo date('M j, Y g:i A', strtotime($b['date'])); ?></td>
            <td>
              <a href="download_backup.php?file=<?php echo urlencode($b['file']); ?>" class="act-btn act-navy">⬇ Download</a>
              <button onclick="if(confirm('Restore from this backup?')) location.href='restore_from.php?file=<?php echo urlencode($b['file']); ?>'" class="act-btn act-gold">Restore</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include 'includes/layout_footer.php'; ?>