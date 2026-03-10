<?php
require_once '../includes/db.php';
// Simple notifications page placeholder
$page_id = 'notifications';
$page_title = 'Notifications';
$page_sub = 'System';
include 'includes/layout.php';
include 'includes/topbar.php';
include 'includes/sidebar.php';
?>
<main class="main page-content">
  <div class="sec-head">
    <div class="sec-head-left">
      <div class="sec-tag">System</div>
      <h1 class="sec-title">Notifications</h1>
      <p class="sec-sub">All system and user notifications will appear here.</p>
    </div>
  </div>
  <div class="card" style="max-width:600px;margin:40px auto;">
    <div class="card-head"><h3>Notifications</h3></div>
    <div class="card-body">
      <p style="color:#888;font-size:1.1rem;text-align:center;">No notifications yet.</p>
    </div>
  </div>
</main>
<?php include 'includes/layout_footer.php'; ?>
