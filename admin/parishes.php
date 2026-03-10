<?php
require_once '../includes/db.php';
// require_once '../includes/auth.php';
// checkRole('admin');
$user = ['name' => 'Administrator', 'email' => 'admin@vicariate.ph'];


$action = $_GET['action'] ?? 'list';
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$flash  = '';

/* ── HANDLE POST ACTIONS ──────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $act = $_POST['_action'] ?? '';

  if ($act === 'add_parish') {
    $name     = trim($_POST['name']);
    $location = trim($_POST['location']);
    $address  = trim($_POST['address']);
    $contact  = trim($_POST['contact']);
    $email    = trim($_POST['email']);
    $priest   = trim($_POST['priest_name']);
    $stmt = $conn->prepare("INSERT INTO parishes (name,location,address,contact,email,priest_name,status) VALUES (?,?,?,?,?,?,'active')");
    $stmt->bind_param('ssssss', $name,$location,$address,$contact,$email,$priest);
    $stmt->execute();
    $flash = 'success:Parish added successfully.';
    $action = 'list';
  }

  if ($act === 'edit_parish') {
    $id = (int)$_POST['id'];
    $name     = trim($_POST['name']);
    $location = trim($_POST['location']);
    $address  = trim($_POST['address']);
    $contact  = trim($_POST['contact']);
    $email    = trim($_POST['email']);
    $priest   = trim($_POST['priest_name']);
    $stmt = $conn->prepare("UPDATE parishes SET name=?,location=?,address=?,contact=?,email=?,priest_name=? WHERE id=?");
    $stmt->bind_param('ssssssi', $name,$location,$address,$contact,$email,$priest,$id);
    $stmt->execute();
    $flash = 'success:Parish updated successfully.';
    $action = 'list';
  }

  if ($act === 'toggle_parish') {
    $id = (int)$_POST['id'];
    $cur = $conn->query("SELECT status FROM parishes WHERE id=$id")->fetch_assoc()['status'];
    $new = ($cur === 'active') ? 'inactive' : 'active';
    $conn->query("UPDATE parishes SET status='$new' WHERE id=$id");
    $flash = 'success:Parish status updated.';
  }

  if ($act === 'delete_parish') {
    $id = (int)$_POST['id'];
    $conn->query("DELETE FROM parishes WHERE id=$id");
    $flash = 'success:Parish deleted.';
  }
}

/* ── FETCH DATA ───────────────────────────── */

// Fetch parishes from DB
$parishes = [];
$res = $conn->query("SELECT * FROM parishes ORDER BY name");
while($row = $res->fetch_assoc()) $parishes[] = $row;

// Fetch single parish for edit
$edit_parish = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $eid = (int)$_GET['id'];
    foreach ($parishes as $p) { if ($p['id'] === $eid) { $edit_parish = $p; break; } }
    /* Real DB: $edit_parish = $conn->query("SELECT * FROM parishes WHERE id=$eid")->fetch_assoc(); */
}

$page_id    = 'parishes';
$page_title = 'Parish Management';
$page_sub   = 'Parishes';
include 'includes/layout.php';
?>

<?php if($flash): [$ftype,$fmsg] = explode(':',$flash,2); ?>
<div class="notice notice-<?php echo $ftype === 'success' ? 'green' : 'amber'; ?> flash-msg" style="margin-bottom:20px;transition:opacity .5s">
  <span><?php echo $ftype === 'success' ? '✓' : '⚠'; ?></span>
  <span><?php echo htmlspecialchars($fmsg); ?></span>
</div>
<?php endif; ?>

<?php if($action === 'add' || ($action === 'edit' && $edit_parish)): ?>
<!-- ═══ ADD / EDIT FORM ════════════════════════ -->
<div class="sec-head">
  <div class="sec-head-left">
    <div class="sec-tag">Parish Management</div>
    <h1 class="sec-title"><?php echo $action === 'add' ? 'Add New Parish' : 'Edit Parish'; ?></h1>
    <p class="sec-sub"><?php echo $action === 'add' ? 'Register a new parish under the Apostolic Vicariate of San Jose.' : 'Update parish information and settings.'; ?></p>
  </div>
  <a href="parishes.php" class="btn-sm btn-outline">← Back to Parishes</a>
</div>

<div class="card" style="max-width:700px">
  <div class="card-head">
    <h3><?php echo $action === 'add' ? 'Parish Details' : 'Edit Parish Details'; ?></h3>
  </div>
  <div class="card-body">
    <form method="POST" action="parishes.php">
      <input type="hidden" name="_action" value="<?php echo $action === 'add' ? 'add_parish' : 'edit_parish'; ?>">
      <?php if($edit_parish): ?><input type="hidden" name="id" value="<?php echo $edit_parish['id']; ?>"><?php endif; ?>

      <div class="form-grid">
        <div class="form-group form-full">
          <label>Parish Name *</label>
          <input type="text" name="name" required placeholder="e.g. San Jose Cathedral"
            value="<?php echo htmlspecialchars($edit_parish['name'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label>Municipality / Location *</label>
          <input type="text" name="location" required placeholder="e.g. San Jose, Occidental Mindoro"
            value="<?php echo htmlspecialchars($edit_parish['location'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label>Full Address</label>
          <input type="text" name="address" placeholder="Street, Barangay, Town"
            value="<?php echo htmlspecialchars($edit_parish['address'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label>Parish Priest Name</label>
          <input type="text" name="priest_name" placeholder="Fr. Juan dela Cruz"
            value="<?php echo htmlspecialchars($edit_parish['priest_name'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label>Contact Number</label>
          <input type="text" name="contact" placeholder="09XXXXXXXXX"
            value="<?php echo htmlspecialchars($edit_parish['contact'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" name="email" placeholder="parish@vicariate.ph"
            value="<?php echo htmlspecialchars($edit_parish['email'] ?? ''); ?>">
        </div>
        <?php if($action === 'edit'): ?>
        <div class="form-group">
          <label>Status</label>
          <select name="status">
            <option value="active" <?php echo ($edit_parish['status']??'active')==='active'?'selected':''; ?>>Active</option>
            <option value="inactive" <?php echo ($edit_parish['status']??'')==='inactive'?'selected':''; ?>>Inactive</option>
          </select>
        </div>
        <?php endif; ?>
      </div>

      <div style="display:flex;gap:10px;margin-top:8px">
        <button type="submit" class="btn-sm btn-navy" style="padding:10px 28px">
          <?php echo $action === 'add' ? '+ Save Parish' : 'Update Parish'; ?>
        </button>
        <a href="parishes.php" class="btn-sm btn-outline" style="padding:10px 20px">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php else: ?>
<!-- ═══ PARISH LIST ════════════════════════════ -->
<div class="sec-head">
  <div class="sec-head-left">
    <div class="sec-tag">Parish Management</div>
    <h1 class="sec-title">Parishes</h1>
    <p class="sec-sub">Manage all <?php echo count($parishes); ?> parishes within the Apostolic Vicariate of San Jose.</p>
  </div>
  <a href="parishes.php?action=add" class="btn-sm btn-navy">+ Add Parish</a>
</div>

<!-- Stats row -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px">
  <?php
  $active_count = count(array_filter($parishes, fn($p) => $p['status']==='active'));
  $total_users_sum = array_sum(array_column($parishes,'total_users'));
  $total_apps_sum  = array_sum(array_column($parishes,'total_apps'));
  ?>
  <div class="stat-card stat-navy">
    <div class="stat-icon">⛪</div>
    <div class="stat-label">Total Parishes</div>
    <div class="stat-value"><?php echo count($parishes); ?></div>
  </div>
  <div class="stat-card stat-green">
    <div class="stat-icon">✓</div>
    <div class="stat-label">Active</div>
    <div class="stat-value"><?php echo $active_count; ?></div>
  </div>
  <div class="stat-card stat-blue">
    <div class="stat-icon">👤</div>
    <div class="stat-label">Total Users</div>
    <div class="stat-value"><?php echo $total_users_sum; ?></div>
  </div>
  <div class="stat-card stat-amber">
    <div class="stat-icon">📋</div>
    <div class="stat-label">Total Apps</div>
    <div class="stat-value"><?php echo $total_apps_sum; ?></div>
  </div>
</div>

<!-- Parish Cards Grid -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px">
  <?php foreach($parishes as $p): $active = $p['status']==='active'; ?>
  <div style="background:var(--white);border-radius:var(--r);border:1px solid var(--ink-10);padding:22px;box-shadow:var(--sh);transition:var(--ease)" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='var(--sh-md)'" onmouseout="this.style.transform='none';this.style.boxShadow='var(--sh)'">
    
    <!-- Top row -->
    <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:14px">
      <div style="display:flex;align-items:center;gap:12px">
        <div style="width:46px;height:46px;border-radius:12px;background:linear-gradient(135deg,var(--navy),var(--navy-mid));display:grid;place-items:center;font-family:var(--fh);font-size:1.2rem;color:var(--gold-lt);flex-shrink:0">
          <?php echo strtoupper(substr($p['name'],0,1)); ?>
        </div>
        <div>
          <div style="font-family:var(--fh);font-size:1rem;font-weight:600;color:var(--ink)"><?php echo htmlspecialchars($p['name']); ?></div>
          <div style="font-size:.73rem;color:var(--ink-60);margin-top:2px">📍 <?php echo htmlspecialchars($p['location']); ?></div>
        </div>
      </div>
      <span class="pill <?php echo $active ? 'pill-green' : 'pill-wine'; ?>"><?php echo $active ? 'Active' : 'Inactive'; ?></span>
    </div>

    <!-- Info rows -->
    <div style="display:flex;flex-direction:column;gap:5px;margin-bottom:14px;padding:12px;background:#F8F6F2;border-radius:8px">
      <?php if(isset($p['priest_name']) && $p['priest_name']): ?>
      <div style="font-size:.75rem;color:var(--ink-60)">⛅ <?php echo htmlspecialchars($p['priest_name']); ?></div>
      <?php endif; ?>
      <?php $contactVal = $p['contact'] ?? ($p['contact_number'] ?? ''); if($contactVal): ?>
      <div style="font-size:.75rem;color:var(--ink-60)">📞 <?php echo htmlspecialchars($contactVal); ?></div>
      <?php endif; ?>
      <?php if($p['email']): ?>
      <div style="font-size:.75rem;color:var(--ink-60)">✉ <?php echo htmlspecialchars($p['email']); ?></div>
      <?php endif; ?>
    </div>

    <!-- Stats mini -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:14px">
      <div style="background:#F0EDE8;border-radius:8px;padding:8px 12px">
        <div style="font-family:var(--fh);font-size:1.3rem;font-weight:600;color:var(--navy)"><?php echo isset($p['total_users']) ? $p['total_users'] : 0; ?></div>
        <div style="font-size:.64rem;text-transform:uppercase;letter-spacing:.07em;color:var(--ink-60)">Users</div>
      </div>
      <div style="background:#F0EDE8;border-radius:8px;padding:8px 12px">
        <div style="font-family:var(--fh);font-size:1.3rem;font-weight:600;color:var(--navy)"><?php echo isset($p['total_apps']) ? $p['total_apps'] : 0; ?></div>
        <div style="font-size:.64rem;text-transform:uppercase;letter-spacing:.07em;color:var(--ink-60)">Applications</div>
      </div>
    </div>

    <!-- Action buttons -->
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <a href="parishes.php?action=edit&id=<?php echo $p['id']; ?>" class="act-btn act-navy">✎ Edit</a>
      <a href="users.php?parish_id=<?php echo $p['id']; ?>" class="act-btn act-gold">Assign Staff</a>
      <form method="POST" style="display:inline" onsubmit="return confirm('Toggle status for this parish?')">
        <input type="hidden" name="_action" value="toggle_parish">
        <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
        <button type="submit" class="act-btn <?php echo $active ? 'act-wine' : 'act-green'; ?>">
          <?php echo $active ? 'Deactivate' : 'Activate'; ?>
        </button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php endif; ?>

<?php include 'includes/layout_footer.php'; ?>