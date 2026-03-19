<?php
$page_id = 'apply'; $page_title = 'Apply for Service'; $page_sub = 'Application';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/../includes/qr.php';
require_once __DIR__ . '/../includes/notifications.php';

/* ─── AJAX ENDPOINTS ─── */
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');

    /* Services for a parish */
    if ($_GET['ajax'] === 'services' && isset($_GET['parish_id'])) {
        $pid = (int)$_GET['parish_id'];
        $stmt = $conn->prepare("SELECT id, name, description, fee, max_daily_limit FROM services WHERE parish_id=? AND status='active' ORDER BY name");
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['ok' => true, 'services' => $rows]);
        exit;
    }

    /* Fields + requirements for a service */
    if ($_GET['ajax'] === 'fields' && isset($_GET['service_id'])) {
        $sid = (int)$_GET['service_id'];
        $f = $conn->prepare("SELECT id, field_name, field_label, field_type, field_options, is_required, sort_order FROM service_fields WHERE service_id=? ORDER BY sort_order, id");
        $f->bind_param('i', $sid);
        $f->execute();
        $fields = $f->get_result()->fetch_all(MYSQLI_ASSOC);

        $r = $conn->prepare("SELECT id, document_name, description, is_required FROM service_requirements WHERE service_id=? ORDER BY id");
        $r->bind_param('i', $sid);
        $r->execute();
        $reqs = $r->get_result()->fetch_all(MYSQLI_ASSOC);

        echo json_encode(['ok' => true, 'fields' => $fields, 'requirements' => $reqs]);
        exit;
    }

    /* Check schedule conflicts */
    if ($_GET['ajax'] === 'check_schedule' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $pid = (int)($_POST['parish_id'] ?? 0);
        $sid = (int)($_POST['service_id'] ?? 0);
        $date = $_POST['date'] ?? '';
        if (!$pid || !$sid || !$date) {
            echo json_encode(['ok' => false, 'msg' => 'Missing data']);
            exit;
        }
        // Get max limit
        $lm = $conn->prepare("SELECT max_daily_limit FROM services WHERE id=?");
        $lm->bind_param('i', $sid);
        $lm->execute();
        $limit = (int)($lm->get_result()->fetch_assoc()['max_daily_limit'] ?? 0);

        $sc = $conn->prepare("SELECT COUNT(*) as c FROM applications WHERE parish_id=? AND service_id=? AND DATE(schedule)=? AND status IN ('pending','approved')");
        $sc->bind_param('iis', $pid, $sid, $date);
        $sc->execute();
        $count = (int)($sc->get_result()->fetch_assoc()['c'] ?? 0);

        $full = ($limit > 0 && $count >= $limit);
        echo json_encode(['ok' => true, 'count' => $count, 'limit' => $limit, 'full' => $full]);
        exit;
    }

    /* Submit application */
    if ($_GET['ajax'] === 'submit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $parish_id  = (int)($_POST['parish_id'] ?? 0);
        $service_id = (int)($_POST['service_id'] ?? 0);
        $schedule   = $_POST['schedule'] ?? '';
        $form_data  = $_POST['form_data'] ?? '{}';

        if (!$parish_id || !$service_id || !$schedule) {
            echo json_encode(['ok' => false, 'msg' => 'Missing required fields']);
            exit;
        }

        /* Handle file uploads */
        $uploaded = [];
        if (!empty($_FILES)) {
            $upload_dir = __DIR__ . '/../uploads/requirements/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
            $max_size = 5 * 1024 * 1024; // 5MB

            foreach ($_FILES as $key => $file) {
                if ($file['error'] === UPLOAD_ERR_NO_FILE) continue;
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    echo json_encode(['ok' => false, 'msg' => 'Upload error for ' . htmlspecialchars($key)]);
                    exit;
                }
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) {
                    echo json_encode(['ok' => false, 'msg' => 'Invalid file type: ' . $ext . '. Allowed: pdf, jpg, jpeg, png']);
                    exit;
                }
                if ($file['size'] > $max_size) {
                    echo json_encode(['ok' => false, 'msg' => 'File too large: ' . htmlspecialchars($file['name']) . ' (max 5MB)']);
                    exit;
                }
                $safe_name = $user['id'] . '_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $safe_name)) {
                    $uploaded[$key] = $safe_name;
                } else {
                    echo json_encode(['ok' => false, 'msg' => 'Failed to save file: ' . htmlspecialchars($file['name'])]);
                    exit;
                }
            }
        }

        $uploaded_json = json_encode($uploaded);
        $qr_code = generateQR($user['id'] . $service_id . time());
        $status = 'pending';
        $pay_status = 'pending';

        $ins = $conn->prepare("INSERT INTO applications (user_id, parish_id, service_id, schedule, status, uploaded_files, payment_status, qr_code, form_data) VALUES (?,?,?,?,?,?,?,?,?)");
        $ins->bind_param('iiissssss', $user['id'], $parish_id, $service_id, $schedule, $status, $uploaded_json, $pay_status, $qr_code, $form_data);

        if ($ins->execute()) {
            $app_id = $conn->insert_id;

            // Get service name for notifications
            $sn = $conn->prepare("SELECT name, fee FROM services WHERE id=?");
            $sn->bind_param('i', $service_id);
            $sn->execute();
            $svc = $sn->get_result()->fetch_assoc();
            $service_name = $svc['name'] ?? 'Unknown Service';
            $service_fee  = (float)($svc['fee'] ?? 0);

            notify($user['id'], 'Application Submitted', 'Your application for ' . $service_name . ' has been submitted.', 'application', 'dashboard.php');
            notifyParishStaff($parish_id, 'New Application', $user['name'] . ' submitted an application for ' . $service_name, 'application', 'applications.php');

            echo json_encode([
                'ok'           => true,
                'app_id'       => $app_id,
                'qr_code'      => $qr_code,
                'qr_url'       => getQRImageURL($qr_code, 200),
                'service_name' => $service_name,
                'service_fee'  => $service_fee
            ]);
        } else {
            echo json_encode(['ok' => false, 'msg' => 'Database error: ' . $conn->error]);
        }
        exit;
    }

    /* Submit payment */
    if ($_GET['ajax'] === 'payment' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $app_id    = (int)($_POST['application_id'] ?? 0);
        $amount    = (float)($_POST['amount'] ?? 0);
        $method    = $_POST['payment_method'] ?? '';
        $reference = $_POST['reference_number'] ?? '';

        if (!$app_id || !$amount || !$method) {
            echo json_encode(['ok' => false, 'msg' => 'Missing payment details']);
            exit;
        }

        $pay_status = ($method === 'cash') ? 'pending' : 'pending';
        $paid_at    = ($method === 'gcash') ? date('Y-m-d H:i:s') : null;

        $p = $conn->prepare("INSERT INTO payments (application_id, amount, payment_method, reference_number, status, paid_at) VALUES (?,?,?,?,?,?)");
        $p->bind_param('idssss', $app_id, $amount, $method, $reference, $pay_status, $paid_at);

        if ($p->execute()) {
            echo json_encode(['ok' => true]);
        } else {
            echo json_encode(['ok' => false, 'msg' => 'Payment record failed']);
        }
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Unknown endpoint']);
    exit;
}

/* ─── Fetch active parishes for Step 1 ─── */
$parishes = $conn->query("SELECT id, name FROM parishes WHERE status='active' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>

<!-- Step Indicator -->
<div class="card" style="margin-bottom:24px">
  <div class="card-body" style="padding:16px 22px">
    <div id="stepBar" style="display:flex;align-items:center;gap:4px;flex-wrap:wrap">
      <?php
      $steps = ['Parish','Service','Schedule','Form','Documents','Review','Payment'];
      foreach ($steps as $i => $label): $n = $i + 1; ?>
        <div class="step-dot" data-step="<?= $n ?>" style="display:flex;align-items:center;gap:4px;<?= $n < count($steps) ? 'flex:1;' : '' ?>">
          <span class="step-num" id="stepDot<?= $n ?>" style="width:28px;height:28px;border-radius:50%;display:inline-grid;place-items:center;font-size:.72rem;font-weight:600;border:2px solid var(--ink-10);color:var(--ink-30);background:var(--white);flex-shrink:0;transition:var(--ease)"><?= $n ?></span>
          <span class="step-label" style="font-size:.7rem;color:var(--ink-30);white-space:nowrap;transition:var(--ease)"><?= $label ?></span>
          <?php if ($n < count($steps)): ?>
            <span style="flex:1;height:2px;background:var(--ink-10);border-radius:1px;margin:0 4px"></span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- ═══ STEP 1: Select Parish ═══ -->
<div class="wizard-step" id="step1">
  <div class="card">
    <div class="card-head">
      <h3>Step 1 — Select Parish</h3>
      <span class="card-tag">Step 1 of 7</span>
    </div>
    <div class="card-body">
      <p style="font-size:.83rem;color:var(--ink-60);margin-bottom:16px">Choose the parish where you would like to apply for a service.</p>
      <div class="form-group">
        <label for="selParish">Parish</label>
        <select id="selParish">
          <option value="">— Select a parish —</option>
          <?php foreach ($parishes as $p): ?>
            <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex;justify-content:flex-end;margin-top:16px">
        <button class="btn-sm btn-navy" onclick="goStep(2)" id="btnStep1">Next &rarr;</button>
      </div>
    </div>
  </div>
</div>

<!-- ═══ STEP 2: Select Service ═══ -->
<div class="wizard-step" id="step2" style="display:none">
  <div class="card">
    <div class="card-head">
      <h3>Step 2 — Select Service</h3>
      <span class="card-tag">Step 2 of 7</span>
    </div>
    <div class="card-body">
      <p style="font-size:.83rem;color:var(--ink-60);margin-bottom:16px">Choose a service from the available options.</p>
      <div id="servicesList" class="empty-state"><div class="empty-icon">&#8987;</div><p>Loading services...</p></div>
      <div style="display:flex;justify-content:space-between;margin-top:16px">
        <button class="btn-sm btn-outline" onclick="goStep(1)">&larr; Back</button>
        <button class="btn-sm btn-navy" onclick="goStep(3)" id="btnStep2" disabled>Next &rarr;</button>
      </div>
    </div>
  </div>
</div>

<!-- ═══ STEP 3: Schedule ═══ -->
<div class="wizard-step" id="step3" style="display:none">
  <div class="card">
    <div class="card-head">
      <h3>Step 3 — Select Schedule</h3>
      <span class="card-tag">Step 3 of 7</span>
    </div>
    <div class="card-body">
      <p style="font-size:.83rem;color:var(--ink-60);margin-bottom:16px">Pick your preferred date and time for this service.</p>
      <div class="form-group">
        <label for="selSchedule">Date &amp; Time</label>
        <input type="datetime-local" id="selSchedule">
      </div>
      <div id="scheduleWarning" style="display:none"></div>
      <div style="display:flex;justify-content:space-between;margin-top:16px">
        <button class="btn-sm btn-outline" onclick="goStep(2)">&larr; Back</button>
        <button class="btn-sm btn-navy" onclick="goStep(4)" id="btnStep3">Next &rarr;</button>
      </div>
    </div>
  </div>
</div>

<!-- ═══ STEP 4: Dynamic Form ═══ -->
<div class="wizard-step" id="step4" style="display:none">
  <div class="card">
    <div class="card-head">
      <h3>Step 4 — Fill Application Form</h3>
      <span class="card-tag">Step 4 of 7</span>
    </div>
    <div class="card-body">
      <p style="font-size:.83rem;color:var(--ink-60);margin-bottom:16px">Complete the required information for this service.</p>
      <div id="dynamicForm" class="form-grid"></div>
      <div id="noFields" class="notice notice-green" style="display:none">No additional form fields required for this service.</div>
      <div style="display:flex;justify-content:space-between;margin-top:16px">
        <button class="btn-sm btn-outline" onclick="goStep(3)">&larr; Back</button>
        <button class="btn-sm btn-navy" onclick="goStep(5)" id="btnStep4">Next &rarr;</button>
      </div>
    </div>
  </div>
</div>

<!-- ═══ STEP 5: Upload Requirements ═══ -->
<div class="wizard-step" id="step5" style="display:none">
  <div class="card">
    <div class="card-head">
      <h3>Step 5 — Upload Requirements</h3>
      <span class="card-tag">Step 5 of 7</span>
    </div>
    <div class="card-body">
      <p style="font-size:.83rem;color:var(--ink-60);margin-bottom:16px">Upload the required documents. Accepted formats: PDF, JPG, JPEG, PNG (max 5MB each).</p>
      <div id="requirementsList"></div>
      <div id="noReqs" class="notice notice-green" style="display:none">No document uploads required for this service.</div>
      <div style="display:flex;justify-content:space-between;margin-top:16px">
        <button class="btn-sm btn-outline" onclick="goStep(4)">&larr; Back</button>
        <button class="btn-sm btn-navy" onclick="goStep(6)" id="btnStep5">Next &rarr;</button>
      </div>
    </div>
  </div>
</div>

<!-- ═══ STEP 6: Review & Submit ═══ -->
<div class="wizard-step" id="step6" style="display:none">
  <div class="card">
    <div class="card-head">
      <h3>Step 6 — Review &amp; Submit</h3>
      <span class="card-tag">Step 6 of 7</span>
    </div>
    <div class="card-body">
      <p style="font-size:.83rem;color:var(--ink-60);margin-bottom:16px">Please review your application details before submitting.</p>
      <div id="reviewSummary"></div>
      <div style="display:flex;justify-content:space-between;margin-top:20px">
        <button class="btn-sm btn-outline" onclick="goStep(5)">&larr; Back</button>
        <button class="btn-sm btn-green" onclick="submitApplication()" id="btnSubmit">&#10003; Submit Application</button>
      </div>
    </div>
  </div>
</div>

<!-- ═══ STEP 7: Payment / Success ═══ -->
<div class="wizard-step" id="step7" style="display:none">
  <div class="card">
    <div class="card-head">
      <h3>Step 7 — Confirmation</h3>
      <span class="card-tag">Step 7 of 7</span>
    </div>
    <div class="card-body" id="step7Body">
      <!-- Filled by JS after submission -->
    </div>
  </div>
</div>

<style>
.svc-card{background:var(--white);border:2px solid var(--ink-10);border-radius:var(--r);padding:18px 20px;cursor:pointer;transition:var(--ease)}
.svc-card:hover{border-color:var(--gold);box-shadow:0 4px 16px var(--gold-dim)}
.svc-card.selected{border-color:var(--gold);background:var(--gold-dim)}
.svc-card h4{font-family:var(--fh);font-size:1rem;font-weight:600;margin-bottom:4px}
.svc-card p{font-size:.8rem;color:var(--ink-60);margin-bottom:8px}
.svc-card .svc-meta{display:flex;gap:12px;font-size:.74rem}
.svc-card .svc-meta span{display:inline-flex;align-items:center;gap:4px}
.review-row{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--ink-10);font-size:.84rem}
.review-row:last-child{border-bottom:none}
.review-label{color:var(--ink-60);font-weight:500;font-size:.74rem;letter-spacing:.05em;text-transform:uppercase}
.review-value{color:var(--ink);text-align:right;max-width:60%}
.file-input-wrap{margin-bottom:14px;padding:14px 16px;border:1.5px dashed var(--ink-10);border-radius:10px;background:#FAFAF8;transition:var(--ease)}
.file-input-wrap:hover{border-color:var(--gold)}
.file-input-wrap label{display:block;font-size:.74rem;font-weight:500;letter-spacing:.06em;text-transform:uppercase;color:var(--ink-60);margin-bottom:6px}
.file-input-wrap small{display:block;font-size:.72rem;color:var(--ink-30);margin-bottom:8px}
.file-input-wrap input[type=file]{font-size:.8rem}
.payment-option{display:flex;align-items:center;gap:12px;padding:14px 18px;border:2px solid var(--ink-10);border-radius:10px;cursor:pointer;transition:var(--ease);margin-bottom:10px}
.payment-option:hover{border-color:var(--gold)}
.payment-option.selected{border-color:var(--gold);background:var(--gold-dim)}
.payment-option input[type=radio]{accent-color:var(--gold)}
.qr-box{text-align:center;padding:20px;margin:16px 0}
.qr-box img{margin:0 auto 12px;border-radius:8px;box-shadow:var(--sh)}
</style>

<script>
(function(){
  /* ─── State ─── */
  var S = {
    step: 1,
    parish_id: 0, parish_name: '',
    service_id: 0, service_name: '', service_fee: 0, service_limit: 0,
    schedule: '',
    fields: [], requirements: [],
    app_id: 0, qr_code: '', qr_url: ''
  };

  /* ─── Step navigation ─── */
  window.goStep = function(n) {
    /* Validation before advancing */
    if (n > S.step || n > 1) {
      if (S.step === 1 && n > 1) {
        if (!document.getElementById('selParish').value) { showToast('Please select a parish', 'error'); return; }
        S.parish_id = parseInt(document.getElementById('selParish').value);
        S.parish_name = document.getElementById('selParish').selectedOptions[0].text;
        if (n === 2) loadServices();
      }
      if (S.step === 2 && n > 2) {
        if (!S.service_id) { showToast('Please select a service', 'error'); return; }
      }
      if (S.step === 3 && n > 3) {
        var sv = document.getElementById('selSchedule').value;
        if (!sv) { showToast('Please select a date and time', 'error'); return; }
        S.schedule = sv;
      }
      if (S.step === 4 && n > 4) {
        if (!validateDynamicForm()) return;
      }
      if (S.step === 5 && n > 5) {
        if (!validateRequirements()) return;
      }
    }

    /* Going back to step 2, reload services if parish changed */
    if (n === 2 && S.step > 2) {
      var newP = parseInt(document.getElementById('selParish').value);
      if (newP !== S.parish_id) { S.parish_id = newP; S.parish_name = document.getElementById('selParish').selectedOptions[0].text; loadServices(); }
    }

    if (n === 4) loadFields();
    if (n === 6) buildReview();

    S.step = n;
    for (var i = 1; i <= 7; i++) {
      document.getElementById('step' + i).style.display = (i === n) ? '' : 'none';
    }
    updateStepBar(n);
    window.scrollTo({top: 0, behavior: 'smooth'});
  };

  function updateStepBar(current) {
    for (var i = 1; i <= 7; i++) {
      var dot = document.getElementById('stepDot' + i);
      if (!dot) continue;
      if (i < current) {
        dot.style.background = 'var(--green)'; dot.style.color = 'var(--white)'; dot.style.borderColor = 'var(--green)';
        dot.innerHTML = '&#10003;';
      } else if (i === current) {
        dot.style.background = 'var(--navy)'; dot.style.color = 'var(--white)'; dot.style.borderColor = 'var(--navy)';
        dot.textContent = i;
      } else {
        dot.style.background = 'var(--white)'; dot.style.color = 'var(--ink-30)'; dot.style.borderColor = 'var(--ink-10)';
        dot.textContent = i;
      }
    }
  }

  /* ─── Load services (Step 2) ─── */
  function loadServices() {
    var box = document.getElementById('servicesList');
    box.innerHTML = '<div class="empty-state"><div class="empty-icon">&#8987;</div><p>Loading services...</p></div>';
    S.service_id = 0;
    document.getElementById('btnStep2').disabled = true;

    fetch('apply_service.php?ajax=services&parish_id=' + S.parish_id)
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (!d.ok || !d.services.length) {
          box.innerHTML = '<div class="empty-state"><div class="empty-icon">&#128466;</div><p>No active services found for this parish.</p></div>';
          return;
        }
        var html = '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px">';
        d.services.forEach(function(s){
          html += '<div class="svc-card" data-id="'+s.id+'" data-name="'+esc(s.name)+'" data-fee="'+s.fee+'" data-limit="'+s.max_daily_limit+'" onclick="pickService(this)">';
          html += '<h4>' + esc(s.name) + '</h4>';
          html += '<p>' + esc(s.description || 'No description') + '</p>';
          html += '<div class="svc-meta">';
          html += '<span><span class="pill pill-gold">&#8369; ' + parseFloat(s.fee).toFixed(2) + '</span></span>';
          if (parseInt(s.max_daily_limit) > 0) html += '<span><span class="pill pill-navy">Max ' + s.max_daily_limit + '/day</span></span>';
          html += '</div></div>';
        });
        html += '</div>';
        box.innerHTML = html;
      })
      .catch(function(){ box.innerHTML = '<div class="notice notice-wine">Failed to load services. Please try again.</div>'; });
  }

  window.pickService = function(el) {
    document.querySelectorAll('.svc-card').forEach(function(c){ c.classList.remove('selected'); });
    el.classList.add('selected');
    S.service_id   = parseInt(el.dataset.id);
    S.service_name  = el.dataset.name;
    S.service_fee   = parseFloat(el.dataset.fee);
    S.service_limit = parseInt(el.dataset.limit);
    document.getElementById('btnStep2').disabled = false;
  };

  /* ─── Schedule conflict check (Step 3) ─── */
  document.getElementById('selSchedule').addEventListener('change', function(){
    var val = this.value;
    if (!val) return;
    var dateOnly = val.split('T')[0];
    var warn = document.getElementById('scheduleWarning');
    warn.style.display = 'none';

    var fd = new FormData();
    fd.append('parish_id', S.parish_id);
    fd.append('service_id', S.service_id);
    fd.append('date', dateOnly);

    fetch('apply_service.php?ajax=check_schedule', {method:'POST', body:fd})
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (d.ok && d.full) {
          warn.innerHTML = '<div class="notice notice-amber">&#9888; This date has reached maximum bookings (' + d.count + '/' + d.limit + '). Please choose another date.</div>';
          warn.style.display = '';
        } else if (d.ok && d.limit > 0) {
          warn.innerHTML = '<div class="notice notice-green">&#10003; ' + d.count + ' of ' + d.limit + ' slots booked for this date.</div>';
          warn.style.display = '';
        }
      });
  });

  // Set min datetime to now
  (function(){
    var now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById('selSchedule').min = now.toISOString().slice(0,16);
  })();

  /* ─── Load fields + requirements (Step 4/5) ─── */
  function loadFields() {
    var formBox = document.getElementById('dynamicForm');
    var reqBox  = document.getElementById('requirementsList');
    formBox.innerHTML = '';
    reqBox.innerHTML = '';

    fetch('apply_service.php?ajax=fields&service_id=' + S.service_id)
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (!d.ok) return;
        S.fields = d.fields || [];
        S.requirements = d.requirements || [];

        /* Build dynamic form fields (exclude type=file, those go to step 5) */
        var formFields = S.fields.filter(function(f){ return f.field_type !== 'file'; });
        if (formFields.length === 0) {
          document.getElementById('noFields').style.display = '';
          formBox.style.display = 'none';
        } else {
          document.getElementById('noFields').style.display = 'none';
          formBox.style.display = '';
          formFields.forEach(function(f){
            var req = parseInt(f.is_required) ? ' *' : '';
            var reqAttr = parseInt(f.is_required) ? ' required' : '';
            var html = '<div class="form-group"><label for="field_'+f.id+'">' + esc(f.field_label) + req + '</label>';

            switch(f.field_type) {
              case 'text':
                html += '<input type="text" id="field_'+f.id+'" name="field_'+f.id+'" data-label="'+esc(f.field_label)+'"'+reqAttr+'>';
                break;
              case 'number':
                html += '<input type="number" id="field_'+f.id+'" name="field_'+f.id+'" data-label="'+esc(f.field_label)+'"'+reqAttr+'>';
                break;
              case 'date':
                html += '<input type="date" id="field_'+f.id+'" name="field_'+f.id+'" data-label="'+esc(f.field_label)+'"'+reqAttr+'>';
                break;
              case 'email':
                html += '<input type="email" id="field_'+f.id+'" name="field_'+f.id+'" data-label="'+esc(f.field_label)+'"'+reqAttr+'>';
                break;
              case 'phone':
                html += '<input type="tel" id="field_'+f.id+'" name="field_'+f.id+'" data-label="'+esc(f.field_label)+'"'+reqAttr+'>';
                break;
              case 'select':
                html += '<select id="field_'+f.id+'" name="field_'+f.id+'" data-label="'+esc(f.field_label)+'"'+reqAttr+'><option value="">— Select —</option>';
                (f.field_options || '').split(',').forEach(function(o){
                  o = o.trim();
                  if (o) html += '<option value="'+esc(o)+'">'+esc(o)+'</option>';
                });
                html += '</select>';
                break;
              case 'textarea':
                html += '<textarea id="field_'+f.id+'" name="field_'+f.id+'" data-label="'+esc(f.field_label)+'" rows="3"'+reqAttr+'></textarea>';
                break;
              default:
                html += '<input type="text" id="field_'+f.id+'" name="field_'+f.id+'" data-label="'+esc(f.field_label)+'"'+reqAttr+'>';
            }
            html += '</div>';
            formBox.insertAdjacentHTML('beforeend', html);
          });
        }

        /* Build requirement uploads (Step 5) */
        if (S.requirements.length === 0) {
          document.getElementById('noReqs').style.display = '';
          reqBox.style.display = 'none';
        } else {
          document.getElementById('noReqs').style.display = 'none';
          reqBox.style.display = '';
          S.requirements.forEach(function(r){
            var req = parseInt(r.is_required) ? ' *' : '';
            var reqAttr = parseInt(r.is_required) ? ' required' : '';
            var html = '<div class="file-input-wrap">';
            html += '<label for="req_'+r.id+'">'+esc(r.document_name)+req+'</label>';
            if (r.description) html += '<small>'+esc(r.description)+'</small>';
            html += '<input type="file" id="req_'+r.id+'" name="req_'+r.id+'" accept=".pdf,.jpg,.jpeg,.png"'+reqAttr+'>';
            html += '</div>';
            reqBox.insertAdjacentHTML('beforeend', html);
          });
        }
      });
  }

  /* ─── Validate dynamic form ─── */
  function validateDynamicForm() {
    var valid = true;
    var formFields = S.fields.filter(function(f){ return f.field_type !== 'file'; });
    formFields.forEach(function(f){
      if (parseInt(f.is_required)) {
        var el = document.getElementById('field_' + f.id);
        if (el && !el.value.trim()) {
          el.style.borderColor = 'var(--wine)';
          valid = false;
        } else if (el) {
          el.style.borderColor = '';
        }
      }
    });
    if (!valid) showToast('Please fill in all required fields', 'error');
    return valid;
  }

  /* ─── Validate requirements ─── */
  function validateRequirements() {
    var valid = true;
    S.requirements.forEach(function(r){
      if (parseInt(r.is_required)) {
        var el = document.getElementById('req_' + r.id);
        if (el && el.files.length === 0) {
          el.closest('.file-input-wrap').style.borderColor = 'var(--wine)';
          valid = false;
        } else if (el) {
          el.closest('.file-input-wrap').style.borderColor = '';
        }
      }
    });
    if (!valid) showToast('Please upload all required documents', 'error');
    return valid;
  }

  /* ─── Build review (Step 6) ─── */
  function buildReview() {
    var html = '';
    html += '<div class="review-row"><span class="review-label">Parish</span><span class="review-value">' + esc(S.parish_name) + '</span></div>';
    html += '<div class="review-row"><span class="review-label">Service</span><span class="review-value">' + esc(S.service_name) + '</span></div>';
    html += '<div class="review-row"><span class="review-label">Fee</span><span class="review-value">&#8369; ' + S.service_fee.toFixed(2) + '</span></div>';

    var sched = document.getElementById('selSchedule').value;
    if (sched) {
      var dt = new Date(sched);
      html += '<div class="review-row"><span class="review-label">Schedule</span><span class="review-value">' + dt.toLocaleString('en-PH', {dateStyle:'long', timeStyle:'short'}) + '</span></div>';
    }

    /* Form fields */
    var formFields = S.fields.filter(function(f){ return f.field_type !== 'file'; });
    formFields.forEach(function(f){
      var el = document.getElementById('field_' + f.id);
      if (el && el.value) {
        html += '<div class="review-row"><span class="review-label">' + esc(f.field_label) + '</span><span class="review-value">' + esc(el.value) + '</span></div>';
      }
    });

    /* Uploaded files */
    S.requirements.forEach(function(r){
      var el = document.getElementById('req_' + r.id);
      if (el && el.files.length > 0) {
        html += '<div class="review-row"><span class="review-label">' + esc(r.document_name) + '</span><span class="review-value"><span class="pill pill-green">' + esc(el.files[0].name) + '</span></span></div>';
      }
    });

    document.getElementById('reviewSummary').innerHTML = html;
  }

  /* ─── Submit application ─── */
  window.submitApplication = function() {
    var btn = document.getElementById('btnSubmit');
    btn.disabled = true;
    btn.textContent = 'Submitting...';
    setLoading(true);

    /* Gather form data */
    var formDataObj = {};
    var formFields = S.fields.filter(function(f){ return f.field_type !== 'file'; });
    formFields.forEach(function(f){
      var el = document.getElementById('field_' + f.id);
      if (el) formDataObj[f.field_name || ('field_' + f.id)] = el.value;
    });

    var fd = new FormData();
    fd.append('parish_id', S.parish_id);
    fd.append('service_id', S.service_id);
    fd.append('schedule', S.schedule);
    fd.append('form_data', JSON.stringify(formDataObj));

    /* Attach files */
    S.requirements.forEach(function(r){
      var el = document.getElementById('req_' + r.id);
      if (el && el.files.length > 0) {
        fd.append('req_' + r.id, el.files[0]);
      }
    });

    fetch('apply_service.php?ajax=submit', {method:'POST', body:fd})
      .then(function(r){ return r.json(); })
      .then(function(d){
        setLoading(false);
        if (!d.ok) {
          showToast(d.msg || 'Submission failed', 'error');
          btn.disabled = false;
          btn.innerHTML = '&#10003; Submit Application';
          return;
        }
        S.app_id  = d.app_id;
        S.qr_code = d.qr_code;
        S.qr_url  = d.qr_url;
        S.service_fee = d.service_fee || S.service_fee;

        buildStep7(d);
        goStep(7);
        showToast('Application submitted successfully!', 'success');
      })
      .catch(function(){
        setLoading(false);
        showToast('Network error. Please try again.', 'error');
        btn.disabled = false;
        btn.innerHTML = '&#10003; Submit Application';
      });
  };

  /* ─── Build Step 7 (confirmation + payment) ─── */
  function buildStep7(data) {
    var html = '';

    /* Success message + QR */
    html += '<div class="notice notice-green" style="margin-bottom:20px">&#10003; <strong>Application submitted successfully!</strong> Your reference code is <strong>' + esc(data.qr_code) + '</strong>.</div>';
    html += '<div class="qr-box">';
    html += '<img src="' + esc(data.qr_url) + '" alt="QR Code" width="200" height="200">';
    html += '<p style="font-size:.8rem;color:var(--ink-60)">Present this QR code at the parish office</p>';
    html += '</div>';

    /* Payment section */
    if (S.service_fee > 0) {
      html += '<div style="border-top:1px solid var(--ink-10);padding-top:20px;margin-top:12px">';
      html += '<h4 style="font-family:var(--fh);font-size:1.05rem;margin-bottom:4px">Payment Required</h4>';
      html += '<p style="font-size:.83rem;color:var(--ink-60);margin-bottom:16px">Service fee: <strong>&#8369; ' + S.service_fee.toFixed(2) + '</strong></p>';

      html += '<div class="payment-option" onclick="pickPay(this,\'gcash\')" data-method="gcash">';
      html += '<input type="radio" name="pay_method" value="gcash"> <div><strong style="font-size:.85rem">GCash</strong><br><span style="font-size:.76rem;color:var(--ink-60)">Pay via GCash transfer</span></div></div>';

      html += '<div class="payment-option" onclick="pickPay(this,\'cash\')" data-method="cash">';
      html += '<input type="radio" name="pay_method" value="cash"> <div><strong style="font-size:.85rem">Cash</strong><br><span style="font-size:.76rem;color:var(--ink-60)">Pay at the parish office</span></div></div>';

      html += '<div id="payGcash" style="display:none;margin-top:12px">';
      html += '<div class="form-group"><label for="gcashRef">GCash Reference Number</label><input type="text" id="gcashRef" placeholder="e.g. 1234567890"></div>';
      html += '</div>';

      html += '<div id="payCash" style="display:none;margin-top:12px">';
      html += '<div class="notice notice-amber">Please proceed to the parish office to complete your payment. Bring your QR code or reference number.</div>';
      html += '</div>';

      html += '<div style="display:flex;gap:10px;margin-top:16px">';
      html += '<button class="btn-sm btn-gold" id="btnPay" onclick="submitPayment()" disabled>Submit Payment</button>';
      html += '<a href="dashboard.php" class="btn-sm btn-outline">Go to Dashboard</a>';
      html += '</div>';
      html += '</div>';
    } else {
      html += '<div style="display:flex;justify-content:center;margin-top:16px">';
      html += '<a href="dashboard.php" class="btn-sm btn-navy">Go to Dashboard</a>';
      html += '</div>';
    }

    document.getElementById('step7Body').innerHTML = html;
  }

  /* ─── Payment method selection ─── */
  window.pickPay = function(el, method) {
    document.querySelectorAll('.payment-option').forEach(function(o){ o.classList.remove('selected'); o.querySelector('input[type=radio]').checked = false; });
    el.classList.add('selected');
    el.querySelector('input[type=radio]').checked = true;

    document.getElementById('payGcash').style.display = (method === 'gcash') ? '' : 'none';
    document.getElementById('payCash').style.display = (method === 'cash') ? '' : 'none';
    document.getElementById('btnPay').disabled = false;
  };

  /* ─── Submit payment ─── */
  window.submitPayment = function() {
    var method = '';
    var radios = document.querySelectorAll('input[name=pay_method]');
    radios.forEach(function(r){ if (r.checked) method = r.value; });

    if (!method) { showToast('Please select a payment method', 'error'); return; }

    var reference = '';
    if (method === 'gcash') {
      reference = document.getElementById('gcashRef').value.trim();
      if (!reference) { showToast('Please enter GCash reference number', 'error'); return; }
    }

    var btn = document.getElementById('btnPay');
    btn.disabled = true;
    btn.textContent = 'Processing...';
    setLoading(true);

    var fd = new FormData();
    fd.append('application_id', S.app_id);
    fd.append('amount', S.service_fee);
    fd.append('payment_method', method);
    fd.append('reference_number', reference);

    fetch('apply_service.php?ajax=payment', {method:'POST', body:fd})
      .then(function(r){ return r.json(); })
      .then(function(d){
        setLoading(false);
        if (d.ok) {
          showToast('Payment recorded successfully!', 'success');
          btn.textContent = 'Payment Submitted';
          if (method === 'cash') {
            document.getElementById('payCash').innerHTML = '<div class="notice notice-green">&#10003; Payment record created. Please pay at the parish office.</div>';
          } else {
            document.getElementById('payGcash').innerHTML = '<div class="notice notice-green">&#10003; GCash payment recorded. Reference: ' + esc(reference) + '</div>';
          }
        } else {
          showToast(d.msg || 'Payment failed', 'error');
          btn.disabled = false;
          btn.textContent = 'Submit Payment';
        }
      })
      .catch(function(){
        setLoading(false);
        showToast('Network error', 'error');
        btn.disabled = false;
        btn.textContent = 'Submit Payment';
      });
  };

  /* ─── Helpers ─── */
  function esc(s) {
    if (!s) return '';
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(s));
    return d.innerHTML;
  }

  /* Init step bar */
  updateStepBar(1);
})();
</script>

<?php require_once __DIR__ . '/includes/layout_footer.php'; ?>
