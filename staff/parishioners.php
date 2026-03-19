<?php
/**
 * Staff Parishioners — List, Search, View, Edit
 * Features: paginated list, search, view profile modal, edit status, application history
 */

$page_id    = 'parishioners';
$page_title = 'Parishioners';
$page_sub   = 'Member Management';
include 'includes/layout.php';

// ── AJAX HANDLERS ─────────────────────────────
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');

    // Get parishioner detail
    if ($_GET['ajax'] === 'get' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("SELECT u.*, p.name AS parish_name FROM users u LEFT JOIN parishes p ON u.parish_id = p.id WHERE u.id=? AND u.role='parishioner'");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $p = $stmt->get_result()->fetch_assoc();
        if (!$p) { echo json_encode(['success'=>false,'message'=>'Not found.']); exit; }

        // Application history
        $stmt2 = $conn->prepare("SELECT a.id, a.service_id, a.schedule, a.status, a.payment_status, a.created_at, s.name AS service_name
                                 FROM applications a LEFT JOIN services s ON a.service_id = s.id
                                 WHERE a.user_id = ? ORDER BY a.created_at DESC LIMIT 10");
        $stmt2->bind_param('i', $id);
        $stmt2->execute();
        $p['applications'] = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

        // Remove password from response
        unset($p['password']);

        echo json_encode(['success'=>true,'data'=>$p]);
        exit;
    }

    // Update parishioner status
    if ($_GET['ajax'] === 'update_status' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $status = in_array($_POST['status'] ?? '', ['active','suspended']) ? $_POST['status'] : 'active';
        $stmt = $conn->prepare("UPDATE users SET status=? WHERE id=? AND role='parishioner'");
        $stmt->bind_param('si', $status, $id);
        $ok = $stmt->execute();
        echo json_encode(['success'=>$ok, 'message'=>$ok ? "Status updated to $status." : 'Failed.']);
        exit;
    }

    // Update parishioner info
    if ($_GET['ajax'] === 'update' && isset($_POST['id'])) {
        $id    = (int)$_POST['id'];
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $parish_id = (int)($_POST['parish_id'] ?? 0);

        if (!$name || !$email) {
            echo json_encode(['success'=>false,'message'=>'Name and email are required.']);
            exit;
        }

        // Check email uniqueness
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
        $stmt->bind_param('si', $email, $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            echo json_encode(['success'=>false,'message'=>'Email already in use by another user.']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, parish_id=? WHERE id=? AND role='parishioner'");
        $stmt->bind_param('sssii', $name, $email, $phone, $parish_id, $id);
        $ok = $stmt->execute();
        echo json_encode(['success'=>$ok, 'message'=>$ok ? 'Parishioner updated.' : 'Failed.']);
        exit;
    }

    echo json_encode(['success'=>false,'message'=>'Unknown action.']);
    exit;
}

// ── FILTERS ───────────────────────────────────
$search        = trim($_GET['q'] ?? '');
$status_filter = $_GET['status'] ?? '';
$parish_filter = (int)($_GET['parish'] ?? 0);
$page_num      = max(1, (int)($_GET['page'] ?? 1));
$per_page      = 15;

$where = ["u.role = 'parishioner'"];
$params = [];
$types  = '';

if ($status_filter && in_array($status_filter, ['active','suspended'])) {
    $where[] = "u.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}
if ($parish_filter) {
    $where[] = "u.parish_id = ?";
    $params[] = $parish_filter;
    $types .= 'i';
}
if ($search) {
    $where[] = "(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= 'sss';
}

$where_sql = 'WHERE ' . implode(' AND ', $where);

// Count
$csql = "SELECT COUNT(*) as t FROM users u $where_sql";
$stmt = $conn->prepare($csql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_assoc()['t'];
$total_pages = max(1, ceil($total / $per_page));
$page_num = min($page_num, $total_pages);
$offset = ($page_num - 1) * $per_page;

// Fetch
$sql = "SELECT u.id, u.name, u.email, u.phone, u.status, u.parish_id, u.created_at, p.name AS parish_name,
               (SELECT COUNT(*) FROM applications WHERE user_id = u.id) AS app_count
        FROM users u
        LEFT JOIN parishes p ON u.parish_id = p.id
        $where_sql
        ORDER BY u.created_at DESC
        LIMIT ? OFFSET ?";
$btypes = $types . 'ii';
$bparams = array_merge($params, [$per_page, $offset]);
$stmt = $conn->prepare($sql);
if ($bparams) $stmt->bind_param($btypes, ...$bparams);
$stmt->execute();
$parishioners = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Total counts
$cnt_all       = $conn->query("SELECT COUNT(*) as t FROM users WHERE role='parishioner'")->fetch_assoc()['t'];
$cnt_active    = $conn->query("SELECT COUNT(*) as t FROM users WHERE role='parishioner' AND status='active'")->fetch_assoc()['t'];
$cnt_suspended = $conn->query("SELECT COUNT(*) as t FROM users WHERE role='parishioner' AND status='suspended'")->fetch_assoc()['t'];

// Parishes for filter
$parishes = $conn->query("SELECT id, name FROM parishes WHERE status='active' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>

<div class="toast" id="toast"></div>
<div class="loading-overlay" id="loadingOverlay"><div class="spinner"></div></div>

<!-- View/Edit Modal -->
<div class="modal-wrap" id="viewModal" style="align-items:flex-start;padding:40px 20px;overflow-y:auto">
  <div class="modal" style="max-width:700px;width:100%">
    <div id="viewContent" style="min-height:200px;display:flex;align-items:center;justify-content:center">
      <div class="spinner" style="border-top-color:var(--navy)"></div>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal-wrap" id="editModal">
  <div class="modal" style="max-width:520px">
    <h2>Edit Parishioner</h2>
    <p>Update parishioner information.</p>
    <input type="hidden" id="editId">
    <div class="form-grid">
      <div class="form-group form-full">
        <label>Full Name *</label>
        <input type="text" id="editName" placeholder="Full name">
      </div>
      <div class="form-group">
        <label>Email *</label>
        <input type="email" id="editEmail" placeholder="Email address">
      </div>
      <div class="form-group">
        <label>Phone</label>
        <input type="text" id="editPhone" placeholder="Phone number">
      </div>
      <div class="form-group">
        <label>Parish</label>
        <select id="editParish">
          <option value="0">— None —</option>
          <?php foreach ($parishes as $pr): ?>
          <option value="<?php echo $pr['id']; ?>"><?php echo htmlspecialchars($pr['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Status</label>
        <select id="editStatus">
          <option value="active">Active</option>
          <option value="suspended">Suspended</option>
        </select>
      </div>
    </div>
    <div class="modal-actions">
      <button onclick="closeModal('editModal')" class="btn-sm btn-outline">Cancel</button>
      <button onclick="saveParishioner()" class="btn-sm btn-navy">Save Changes</button>
    </div>
  </div>
</div>

<!-- PAGE HEADER -->
<div class="sec-head">
  <div class="sec-head-left">
    <div class="sec-tag">Member Management</div>
    <h1 class="sec-title">Parishioners</h1>
    <p class="sec-sub">View and manage registered parishioner accounts.</p>
  </div>
</div>

<!-- STATUS CARDS -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
  <a href="parishioners.php" style="text-decoration:none">
    <div class="stat-card stat-navy" style="padding:16px 20px<?php echo !$status_filter?';box-shadow:0 0 0 3px var(--gold)':''; ?>">
      <div class="stat-icon">&#128100;</div>
      <div class="stat-label">Total</div>
      <div class="stat-value" style="font-size:1.6rem"><?php echo $cnt_all; ?></div>
    </div>
  </a>
  <a href="parishioners.php?status=active" style="text-decoration:none">
    <div class="stat-card stat-green" style="padding:16px 20px<?php echo $status_filter==='active'?';box-shadow:0 0 0 3px var(--gold)':''; ?>">
      <div class="stat-icon">&#10003;</div>
      <div class="stat-label">Active</div>
      <div class="stat-value" style="font-size:1.6rem"><?php echo $cnt_active; ?></div>
    </div>
  </a>
  <a href="parishioners.php?status=suspended" style="text-decoration:none">
    <div class="stat-card stat-wine" style="padding:16px 20px<?php echo $status_filter==='suspended'?';box-shadow:0 0 0 3px var(--gold)':''; ?>">
      <div class="stat-icon">&#128683;</div>
      <div class="stat-label">Suspended</div>
      <div class="stat-value" style="font-size:1.6rem"><?php echo $cnt_suspended; ?></div>
    </div>
  </a>
</div>

<!-- SEARCH + FILTERS -->
<div class="card" style="margin-bottom:18px">
  <div class="card-body" style="padding:14px 22px">
    <form method="GET" action="parishioners.php" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <div style="display:flex;align-items:center;gap:8px;background:#F8F6F2;border:1.5px solid var(--ink-10);border-radius:8px;padding:7px 14px;flex:1;min-width:180px">
        <span style="color:var(--ink-30)">&#128269;</span>
        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search name, email, phone..."
          style="border:none;outline:none;background:none;font-family:var(--fb);font-size:.82rem;color:var(--ink);width:100%">
      </div>
      <select name="status" onchange="this.form.submit()" style="font-size:.8rem;padding:7px 12px;border:1.5px solid var(--ink-10);border-radius:8px;background:#FAFAF8;outline:none;cursor:pointer">
        <option value="">All Status</option>
        <option value="active" <?php echo $status_filter==='active'?'selected':''; ?>>Active</option>
        <option value="suspended" <?php echo $status_filter==='suspended'?'selected':''; ?>>Suspended</option>
      </select>
      <select name="parish" onchange="this.form.submit()" style="font-size:.8rem;padding:7px 12px;border:1.5px solid var(--ink-10);border-radius:8px;background:#FAFAF8;outline:none;cursor:pointer">
        <option value="">All Parishes</option>
        <?php foreach ($parishes as $pr): ?>
        <option value="<?php echo $pr['id']; ?>" <?php echo $parish_filter===$pr['id']?'selected':''; ?>><?php echo htmlspecialchars($pr['name']); ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($status_filter || $parish_filter || $search): ?>
      <a href="parishioners.php" style="font-size:.75rem;color:var(--wine);padding:5px 12px;border:1px solid var(--wine-dim);border-radius:20px;white-space:nowrap">&#10005; Clear</a>
      <?php endif; ?>
      <span style="font-size:.75rem;color:var(--ink-30);margin-left:auto"><?php echo $total; ?> results</span>
    </form>
  </div>
</div>

<!-- PARISHIONERS TABLE -->
<div class="card">
  <div class="card-head">
    <h3>Parishioners</h3>
    <span class="card-tag"><?php echo $total; ?> total</span>
  </div>
  <div class="card-body" style="padding:0">
    <div class="tbl-wrap">
      <table>
        <thead>
          <tr><th>Name</th><th>Email</th><th>Phone</th><th>Parish</th><th>Applications</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if (empty($parishioners)): ?>
          <tr><td colspan="8" style="text-align:center;padding:50px;color:var(--ink-30);font-style:italic">No parishioners found.</td></tr>
          <?php endif; ?>
          <?php foreach ($parishioners as $p):
            $spill = $p['status']==='active' ? 'pill-green' : 'pill-wine';
          ?>
          <tr id="par-row-<?php echo $p['id']; ?>">
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <div style="width:32px;height:32px;border-radius:50%;background:var(--navy);display:grid;place-items:center;font-family:var(--fh);font-size:.8rem;color:var(--gold-lt);flex-shrink:0"><?php echo strtoupper(substr($p['name'],0,1)); ?></div>
                <span style="font-weight:500"><?php echo htmlspecialchars($p['name']); ?></span>
              </div>
            </td>
            <td style="font-size:.78rem;color:var(--ink-60)"><?php echo htmlspecialchars($p['email']); ?></td>
            <td style="font-size:.78rem;color:var(--ink-60)"><?php echo htmlspecialchars($p['phone'] ?: '—'); ?></td>
            <td style="font-size:.78rem;color:var(--ink-60)"><?php echo htmlspecialchars($p['parish_name'] ?? '—'); ?></td>
            <td style="text-align:center;font-weight:600;color:var(--navy)"><?php echo $p['app_count']; ?></td>
            <td><span class="pill <?php echo $spill; ?>" id="pstatus-<?php echo $p['id']; ?>"><?php echo ucfirst($p['status']); ?></span></td>
            <td style="font-size:.73rem;color:var(--ink-30)"><?php echo date('M j, Y', strtotime($p['created_at'])); ?></td>
            <td>
              <div style="display:flex;gap:4px">
                <button onclick="viewParishioner(<?php echo $p['id']; ?>)" class="act-btn act-navy" title="View">&#128065;</button>
                <button onclick="openEdit(<?php echo $p['id']; ?>)" class="act-btn act-gold" title="Edit">&#9998;</button>
                <?php if ($p['status'] === 'active'): ?>
                <button onclick="toggleStatus(<?php echo $p['id']; ?>,'suspended')" class="act-btn act-wine" title="Suspend">&#128683;</button>
                <?php else: ?>
                <button onclick="toggleStatus(<?php echo $p['id']; ?>,'active')" class="act-btn act-green" title="Activate">&#10003;</button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($total_pages > 1): ?>
  <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 22px;border-top:1px solid var(--ink-10);flex-wrap:wrap;gap:10px">
    <span style="font-size:.78rem;color:var(--ink-30)">Page <?php echo $page_num; ?> of <?php echo $total_pages; ?></span>
    <div style="display:flex;gap:4px">
      <?php
      $base_q = http_build_query(array_filter(['status'=>$status_filter,'parish'=>$parish_filter,'q'=>$search]));
      if ($page_num > 1): ?>
      <a href="?<?php echo $base_q; ?>&page=<?php echo $page_num-1; ?>" class="act-btn act-navy">&larr; Prev</a>
      <?php endif;
      for ($pp = max(1,$page_num-2); $pp <= min($total_pages,$page_num+2); $pp++):
        $as = $pp===$page_num ? 'background:var(--navy);color:var(--white);' : '';
      ?>
      <a href="?<?php echo $base_q; ?>&page=<?php echo $pp; ?>" class="act-btn" style="<?php echo $as; ?>min-width:32px;justify-content:center;border:1px solid var(--ink-10)"><?php echo $pp; ?></a>
      <?php endfor;
      if ($page_num < $total_pages): ?>
      <a href="?<?php echo $base_q; ?>&page=<?php echo $page_num+1; ?>" class="act-btn act-navy">Next &rarr;</a>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function viewParishioner(id) {
    document.getElementById('viewContent').innerHTML = '<div style="display:flex;align-items:center;justify-content:center;padding:60px"><div class="spinner" style="border-top-color:var(--navy)"></div></div>';
    openModal('viewModal');
    fetch('parishioners.php?ajax=get&id=' + id)
        .then(r => r.json()).then(data => {
            if (!data.success) { document.getElementById('viewContent').innerHTML = '<p style="color:var(--wine);padding:20px">' + data.message + '</p>'; return; }
            const p = data.data;
            const sc = p.status === 'active' ? 'green' : 'wine';
            const apps = (p.applications || []).map(a => {
                const asc = {approved:'green',rejected:'wine',pending:'amber'}[a.status]||'amber';
                const psc = a.payment_status==='paid'?'green':(a.payment_status==='refunded'?'wine':'amber');
                return `<tr>
                    <td style="font-size:.72rem;color:var(--ink-30)">#${a.id}</td>
                    <td>${a.service_name || 'Service #'+a.service_id}</td>
                    <td style="font-size:.75rem;color:var(--ink-60)">${a.schedule ? new Date(a.schedule).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'}) : '—'}</td>
                    <td><span class="pill pill-${asc}">${a.status.charAt(0).toUpperCase()+a.status.slice(1)}</span></td>
                    <td><span class="pill pill-${psc}">${a.payment_status.charAt(0).toUpperCase()+a.payment_status.slice(1)}</span></td>
                </tr>`;
            }).join('') || '<tr><td colspan="5" style="text-align:center;padding:20px;color:var(--ink-30);font-style:italic">No applications yet.</td></tr>';

            document.getElementById('viewContent').innerHTML = `
              <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px">
                <div style="width:56px;height:56px;border-radius:50%;background:var(--navy);display:grid;place-items:center;font-family:var(--fh);font-size:1.4rem;color:var(--gold-lt);flex-shrink:0">${p.name.charAt(0).toUpperCase()}</div>
                <div style="flex:1">
                  <h2 style="font-family:var(--fh);font-size:1.3rem;margin-bottom:2px">${p.name}</h2>
                  <p style="font-size:.8rem;color:var(--ink-60);margin:0">${p.email} &middot; ${p.parish_name || 'No parish'}</p>
                </div>
                <span class="pill pill-${sc}" style="font-size:.78rem;padding:5px 14px">${p.status.charAt(0).toUpperCase()+p.status.slice(1)}</span>
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:20px">
                ${[['Phone',p.phone||'—'],['Parish',p.parish_name||'—'],['Joined',new Date(p.created_at).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'})]].map(([l,v])=>`
                  <div style="background:#F8F6F2;border-radius:8px;padding:10px 12px">
                    <div style="font-size:.65rem;text-transform:uppercase;letter-spacing:.07em;color:var(--ink-60);margin-bottom:3px">${l}</div>
                    <div style="font-size:.83rem;font-weight:500">${v}</div>
                  </div>`).join('')}
              </div>
              <div style="margin-bottom:14px">
                <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:.07em;color:var(--ink-60);margin-bottom:10px;font-weight:500">Application History (${p.applications.length})</div>
                <div class="tbl-wrap"><table>
                  <thead><tr><th>#</th><th>Service</th><th>Schedule</th><th>Status</th><th>Payment</th></tr></thead>
                  <tbody>${apps}</tbody>
                </table></div>
              </div>
              <div style="display:flex;gap:8px;justify-content:flex-end;padding-top:14px;border-top:1px solid var(--ink-10)">
                <button onclick="closeModal('viewModal');openEdit(${p.id})" class="btn-sm btn-gold">&#9998; Edit</button>
                <button onclick="closeModal('viewModal')" class="btn-sm btn-outline">Close</button>
              </div>`;
        });
}

function openEdit(id) {
    setLoading(true);
    fetch('parishioners.php?ajax=get&id=' + id)
        .then(r => r.json()).then(data => {
            setLoading(false);
            if (!data.success) { showToast(data.message, 'error'); return; }
            const p = data.data;
            document.getElementById('editId').value = p.id;
            document.getElementById('editName').value = p.name;
            document.getElementById('editEmail').value = p.email;
            document.getElementById('editPhone').value = p.phone || '';
            document.getElementById('editParish').value = p.parish_id || 0;
            document.getElementById('editStatus').value = p.status;
            openModal('editModal');
        }).catch(() => { setLoading(false); showToast('Network error.', 'error'); });
}

function saveParishioner() {
    const id = document.getElementById('editId').value;
    const name = document.getElementById('editName').value.trim();
    const email = document.getElementById('editEmail').value.trim();
    if (!name || !email) { showToast('Name and email are required.', 'error'); return; }

    closeModal('editModal');
    setLoading(true);
    const fd = new FormData();
    fd.append('id', id);
    fd.append('name', name);
    fd.append('email', email);
    fd.append('phone', document.getElementById('editPhone').value.trim());
    fd.append('parish_id', document.getElementById('editParish').value);

    // Also update status
    const status = document.getElementById('editStatus').value;

    fetch('parishioners.php?ajax=update', { method:'POST', body:fd })
        .then(r => r.json()).then(data => {
            if (data.success) {
                // Also update status if changed
                const fd2 = new FormData();
                fd2.append('id', id);
                fd2.append('status', status);
                return fetch('parishioners.php?ajax=update_status', { method:'POST', body:fd2 }).then(r=>r.json()).then(() => data);
            }
            return data;
        }).then(data => {
            setLoading(false);
            showToast(data.success ? '\u2713 ' + data.message : data.message, data.success ? 'success' : 'error');
            if (data.success) setTimeout(() => location.reload(), 800);
        }).catch(() => { setLoading(false); showToast('Network error.', 'error'); });
}

function toggleStatus(id, newStatus) {
    const label = newStatus === 'suspended' ? 'suspend' : 'activate';
    if (!confirm('Are you sure you want to ' + label + ' this parishioner?')) return;
    setLoading(true);
    const fd = new FormData();
    fd.append('id', id);
    fd.append('status', newStatus);
    fetch('parishioners.php?ajax=update_status', { method:'POST', body:fd })
        .then(r => r.json()).then(data => {
            setLoading(false);
            showToast(data.success ? '\u2713 ' + data.message : data.message, data.success ? 'success' : 'error');
            if (data.success) {
                const badge = document.getElementById('pstatus-' + id);
                if (badge) {
                    badge.className = 'pill ' + (newStatus==='active'?'pill-green':'pill-wine');
                    badge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                }
                setTimeout(() => location.reload(), 1000);
            }
        }).catch(() => { setLoading(false); showToast('Network error.', 'error'); });
}
</script>

<?php include 'includes/layout_footer.php'; ?>
