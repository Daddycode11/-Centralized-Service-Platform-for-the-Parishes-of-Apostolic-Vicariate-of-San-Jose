<?php

require_once '../includes/db.php';
$user = ['name' => 'Administrator', 'email' => 'admin@vicariate.ph', 'id' => 1];
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $act = $_POST['_action'] ?? '';
  if ($act === 'send_announcement') {
    $subject  = trim($_POST['subject']);
    $message  = trim($_POST['message']);
    $target   = $_POST['target'];
    $channel  = $_POST['channel'];
    $stmt = $conn->prepare("INSERT INTO announcements (title,message,target,channel,sent_by,sent_at) VALUES (?,?,?,?,?,NOW())");
    $stmt->bind_param('ssssi', $subject,$message,$target,$channel,$user['id']);
    $stmt->execute();
    $flash = 'success:Announcement sent successfully to ' . htmlspecialchars($_POST['target']) . '.';
  }
  if ($act === 'delete_announcement') {
    $id = (int)$_POST['id'];
    $conn->query("DELETE FROM announcements WHERE id=$id");
    $flash = 'success:Announcement deleted.';
  }
}


// Fetch announcements from DB
$sent_announcements = [];
$res = $conn->query("SELECT a.*, u.name as sender FROM announcements a LEFT JOIN users u ON a.sent_by = u.id ORDER BY a.sent_at DESC");
while($row = $res->fetch_assoc()) $sent_announcements[] = $row;

// Fetch parishes from DB
$parishes_list = [];
$res = $conn->query("SELECT id, name FROM parishes ORDER BY name");
while($row = $res->fetch_assoc()) $parishes_list[] = $row;

$page_id    = 'announcements';
$page_title = 'Announcements';
$page_sub   = 'Communication';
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
    <div class="sec-tag">Communication</div>
    <h1 class="sec-title">Announcements</h1>
    <p class="sec-sub">Broadcast messages to all parishes, specific parishes, or staff only.</p>
  </div>
</div>

<div class="grid-1-2">
  <!-- Compose -->
  <div class="card">
    <div class="card-head"><h3>Compose Announcement</h3></div>
    <div class="card-body">
      <form method="POST" action="announcements.php">
        <input type="hidden" name="_action" value="send_announcement">
        <div class="form-group">
          <label>Send To *</label>
          <select name="target" required>
            <option value="All Parishes">All Parishes</option>
            <option value="Staff Only">Staff Only</option>
            <optgroup label="Specific Parish">
              <?php foreach($parishes_list as $pl): ?>
              <option value="<?php echo htmlspecialchars($pl['name']); ?>"><?php echo htmlspecialchars($pl['name']); ?></option>
              <?php endforeach; ?>
            </optgroup>
          </select>
        </div>
        <div class="form-group">
          <label>Subject *</label>
          <input type="text" name="subject" required placeholder="Announcement title…">
        </div>
        <div class="form-group">
          <label>Message *</label>
          <textarea name="message" rows="6" required placeholder="Write your announcement here…"></textarea>
        </div>
        <div class="form-group">
          <label>Channel</label>
          <select name="channel">
            <option value="In-App">In-App Notification</option>
            <option value="Email">Email</option>
            <option value="SMS">SMS</option>
            <option value="All Channels">All Channels</option>
          </select>
        </div>
        <button type="submit" class="btn-sm btn-navy" style="width:100%;padding:11px">📢 Send Announcement</button>
      </form>
    </div>
  </div>

  <!-- Sent list -->
  <div class="card">
    <div class="card-head">
      <h3>Sent Announcements</h3>
      <span class="card-tag"><?php echo count($sent_announcements); ?> total</span>
    </div>
    <div class="card-body" style="padding:0">
      <div class="tbl-wrap">
        <table>
          <thead>
            <tr><th>Subject</th><th>Target</th><th>Channel</th><th>Date</th></tr>
          </thead>
          <tbody>
            <?php foreach($sent_announcements as $a): ?>
            <tr>
              <td style="font-weight:500"><?php echo htmlspecialchars($a['subject']); ?></td>
              <td>
                <span class="pill <?php echo $a['target']==='All Parishes'?'pill-navy':($a['target']==='Staff Only'?'pill-gold':'pill-green'); ?>">
                  <?php echo htmlspecialchars($a['target']); ?>
                </span>
              </td>
              <td style="font-size:.75rem;color:var(--ink-60)"><?php echo htmlspecialchars($a['channel']); ?></td>
              <td style="font-size:.73rem;color:var(--ink-30)"><?php echo date('M j, Y', strtotime($a['date'])); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/layout_footer.php'; ?>