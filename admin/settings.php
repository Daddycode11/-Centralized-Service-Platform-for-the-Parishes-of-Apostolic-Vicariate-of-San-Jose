<?php
$user = ['name' => 'Administrator', 'email' => 'admin@vicariate.ph'];
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['_action'] ?? '';
    if ($act === 'save_profile') {
        /* Real DB:
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        if ($password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $conn->query("UPDATE users SET name='$name',email='$email',password='$hash' WHERE id={$user['id']}");
        } else {
            $conn->query("UPDATE users SET name='$name',email='$email' WHERE id={$user['id']}");
        }
        */
        $flash = 'success:Profile updated successfully.';
    }
    if ($act === 'save_system') {
        /* Real: save to settings table or .env */
        $flash = 'success:System settings saved.';
    }
}

$page_id    = 'settings';
$page_title = 'Settings';
$page_sub   = 'Configuration';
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
    <div class="sec-tag">Configuration</div>
    <h1 class="sec-title">Settings</h1>
    <p class="sec-sub">System configuration and administrator account settings.</p>
  </div>
</div>

<div class="grid-2">
  <!-- Admin Profile -->
  <div class="card">
    <div class="card-head"><h3>Administrator Profile</h3></div>
    <div class="card-body">
      <form method="POST" action="settings.php">
        <input type="hidden" name="_action" value="save_profile">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>">
        </div>
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">
        </div>
        <div class="form-group">
          <label>New Password</label>
          <input type="password" name="password" placeholder="Leave blank to keep current">
        </div>
        <div class="form-group">
          <label>Confirm Password</label>
          <input type="password" name="password_confirm" placeholder="Confirm new password">
        </div>
        <button type="submit" class="btn-sm btn-navy" style="padding:10px 28px">Save Profile</button>
      </form>
    </div>
  </div>

  <!-- System Settings -->
  <div class="card">
    <div class="card-head"><h3>System Settings</h3></div>
    <div class="card-body">
      <form method="POST" action="settings.php">
        <input type="hidden" name="_action" value="save_system">
        <div class="form-group">
          <label>Platform Name</label>
          <input type="text" name="platform_name" value="Apostolic Vicariate of San Jose">
        </div>
        <div class="form-group">
          <label>Admin Email</label>
          <input type="email" name="admin_email" value="admin@vicariate.ph">
        </div>
        <div class="form-group">
          <label>SMS Gateway API Key</label>
          <input type="text" name="sms_api_key" placeholder="Semaphore / Vonage API key">
        </div>
        <div class="form-group">
          <label>GCash Merchant ID</label>
          <input type="text" name="gcash_merchant" placeholder="GCash merchant identifier">
        </div>
        <div class="form-group">
          <label>Max File Upload Size</label>
          <select name="max_upload">
            <option>5 MB</option>
            <option selected>10 MB</option>
            <option>20 MB</option>
          </select>
        </div>
        <div class="form-group">
          <label>Accepted File Types</label>
          <input type="text" name="file_types" value="pdf, jpg, jpeg, png" placeholder="pdf, jpg, png…">
        </div>
        <button type="submit" class="btn-sm btn-navy" style="padding:10px 28px">Save Settings</button>
      </form>
    </div>
  </div>
</div>

<!-- Security Settings -->
<div class="card">
  <div class="card-head"><h3>Security</h3></div>
  <div class="card-body">
    <div class="grid-2">
      <div>
        <div style="font-size:.82rem;font-weight:500;margin-bottom:14px">Active Security Features</div>
        <?php
        $features = [
          ['✓','Role-based access control (RBAC)','green'],
          ['✓','JWT authentication','green'],
          ['✓','Encrypted passwords (bcrypt)','green'],
          ['✓','Secure file upload validation','green'],
          ['✓','Activity logging','green'],
          ['○','Two-factor authentication','amber'],
          ['○','Data encryption for financial records','amber'],
        ];
        foreach($features as [$icon,$label,$color]):
        ?>
        <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--ink-10)">
          <span style="color:var(--<?php echo $color; ?>);font-size:.9rem"><?php echo $icon; ?></span>
          <span style="font-size:.8rem;color:var(--ink)"><?php echo $label; ?></span>
          <?php if($color==='amber'): ?>
          <span class="pill pill-amber" style="margin-left:auto;font-size:.62rem">Pending</span>
          <?php else: ?>
          <span class="pill pill-green" style="margin-left:auto;font-size:.62rem">Active</span>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <div>
        <div style="font-size:.82rem;font-weight:500;margin-bottom:14px">Session & Access</div>
        <div style="background:#F8F6F2;border-radius:10px;padding:16px;margin-bottom:10px">
          <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:.07em;color:var(--ink-60);margin-bottom:4px">Session Timeout</div>
          <select style="font-size:.82rem;border:1.5px solid var(--ink-10);border-radius:8px;padding:7px 12px;background:var(--white);outline:none;width:100%">
            <option>30 minutes</option>
            <option selected>1 hour</option>
            <option>2 hours</option>
            <option>8 hours</option>
          </select>
        </div>
        <div style="background:#F8F6F2;border-radius:10px;padding:16px">
          <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:.07em;color:var(--ink-60);margin-bottom:4px">Login Attempt Limit</div>
          <select style="font-size:.82rem;border:1.5px solid var(--ink-10);border-radius:8px;padding:7px 12px;background:var(--white);outline:none;width:100%">
            <option>3 attempts</option>
            <option selected>5 attempts</option>
            <option>10 attempts</option>
          </select>
        </div>
        <button class="btn-sm btn-navy" style="width:100%;padding:10px;margin-top:12px">Save Security Settings</button>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/layout_footer.php'; ?>