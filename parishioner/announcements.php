<?php
// Parishioner Announcements Page
include '../includes/layout.php';
$ann = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC");
?>
<div class="sec-head"><h1>Parish Announcements</h1></div>
<div class="card">
  <ul>
    <?php while($a = $ann->fetch_assoc()): ?>
      <li><strong><?=htmlspecialchars($a['title'])?></strong> <span style="color:#888">(<?=date('M j, Y', strtotime($a['created_at']))?>)</span><br><?=htmlspecialchars($a['content'])?></li>
    <?php endwhile; ?>
  </ul>
</div>
<?php include '../includes/layout_footer.php'; ?>
