<?php
require_once '../includes/auth.php';

$message = "";
$success = false;
if (isset($_POST['register'])) {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if ($password !== $confirm) {
        $message = "Passwords do not match. Please try again.";
    } elseif (registerUser($name, $email, $phone, $password)) {
        $success = true;
        $message = "success";
    } else {
        $message = "Registration failed. This email may already be registered.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Account — Apostolic Vicariate of San Jose</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400;1,500&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>

/* ═══════════════════════════════════════════
   TOKENS
═══════════════════════════════════════════ */
:root {
  --gold:      #C9A84C;
  --gold-lt:   #E8C97A;
  --gold-dim:  rgba(201,168,76,.12);
  --navy:      #1B2A4A;
  --navy-deep: #0D1828;
  --wine:      #6B2737;
  --green:     #2A5C3F;
  --cream:     #FAF7F2;
  --ink:       #1A1510;
  --ink-70:    rgba(26,21,16,.7);
  --ink-40:    rgba(26,21,16,.4);
  --ink-10:    rgba(26,21,16,.08);
  --white:     #FFFFFF;
  --glass:     rgba(250,247,242,.88);
  --fh:        "Cormorant Garamond", Georgia, serif;
  --fb:        "DM Sans", sans-serif;
  --ease:      .3s cubic-bezier(.4,0,.2,1);
  --r:         16px;
}

/* ═══════════════════════════════════════════
   RESET
═══════════════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { font-size: 16px; }
body {
  font-family: var(--fb);
  background: var(--navy-deep);
  color: var(--ink);
  min-height: 100vh;
  overflow-x: hidden;
}
a { text-decoration: none; color: inherit; }
img { display: block; max-width: 100%; }

/* ═══════════════════════════════════════════
   HEADER
═══════════════════════════════════════════ */
header {
  position: fixed; top: 0; left: 0; right: 0; z-index: 100;
  height: 64px;
  display: flex; align-items: center;
  padding: 0 clamp(16px,4vw,48px);
  background: rgba(13,24,40,.85);
  backdrop-filter: blur(18px);
  -webkit-backdrop-filter: blur(18px);
  border-bottom: 1px solid rgba(201,168,76,.15);
}
.hdr-logo { display: flex; align-items: center; gap: 11px; }
.hdr-logo img {
  width: 40px; height: 40px; border-radius: 50%;
  object-fit: cover;
  border: 1.5px solid var(--gold);
  box-shadow: 0 2px 10px rgba(201,168,76,.25);
}
.hdr-logo-fb {
  width: 40px; height: 40px; border-radius: 50%;
  background: var(--navy); border: 1.5px solid var(--gold);
  display: none; place-items: center;
  font-family: var(--fh); font-size: .95rem; font-weight: 600; color: var(--gold);
}
.hdr-logo img.err { display: none; }
.hdr-logo img.err ~ .hdr-logo-fb { display: grid; }
.hdr-label { display: flex; flex-direction: column; line-height: 1.15; }
.hdr-label strong {
  font-family: var(--fh); font-size: .95rem; font-weight: 600;
  color: var(--white); white-space: nowrap;
}
.hdr-label small {
  font-size: .62rem; font-weight: 300; letter-spacing: .09em;
  color: rgba(255,255,255,.45); text-transform: uppercase;
}
.hdr-right { margin-left: auto; display: flex; align-items: center; gap: 6px; }
.hdr-right a {
  font-size: .78rem; font-weight: 500; letter-spacing: .04em;
  padding: 6px 14px; border-radius: 30px;
  color: rgba(255,255,255,.55); transition: var(--ease);
}
.hdr-right a:hover { color: var(--white); background: rgba(255,255,255,.07); }
.hdr-right .hdr-btn {
  background: var(--gold); color: var(--ink);
  padding: 7px 18px; border-radius: 30px; font-weight: 500;
}
.hdr-right .hdr-btn:hover { background: var(--gold-lt); color: var(--ink); }

/* ═══════════════════════════════════════════
   PAGE LAYOUT
═══════════════════════════════════════════ */
.page {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 1fr 1fr;
  padding-top: 64px;
}

/* ═══════════════════════════════════════════
   LEFT PANEL — Welcome
═══════════════════════════════════════════ */
.panel-left {
  position: relative;
  display: flex; align-items: center; justify-content: center;
  padding: clamp(32px,5vw,64px) clamp(24px,4vw,56px);
  overflow: hidden;
  min-height: calc(100vh - 64px);
}
.panel-left::before {
  content: '';
  position: absolute; inset: 0;
  background: url('../assets/img/left-image.png') center center / cover no-repeat;
  z-index: 0;
}
.panel-left::after {
  content: '';
  position: absolute; inset: 0;
  background: linear-gradient(135deg,
    rgba(27,42,74,.88) 0%,
    rgba(13,24,40,.75) 60%,
    rgba(42,92,63,.55) 100%);
  z-index: 1;
}
.pl-grid {
  position: absolute; inset: 0; z-index: 2; pointer-events: none;
  background-image:
    linear-gradient(rgba(201,168,76,.05) 1px, transparent 1px),
    linear-gradient(90deg, rgba(201,168,76,.05) 1px, transparent 1px);
  background-size: 56px 56px;
}
.welcome-card {
  position: relative; z-index: 3;
  max-width: 480px; width: 100%;
  animation: fadeUp .7s ease both;
}
.welcome-cross {
  font-family: var(--fh); font-size: 3rem;
  color: var(--gold); text-align: center;
  margin-bottom: 20px; opacity: .8;
}
.welcome-card h2 {
  font-family: var(--fh);
  font-size: clamp(1.6rem, 2.8vw, 2.15rem);
  font-weight: 400; color: var(--white);
  line-height: 1.25; text-align: center; margin-bottom: 8px;
}
.welcome-parish {
  font-family: var(--fh); font-size: clamp(.85rem,1.5vw,1rem);
  font-style: italic; color: var(--gold-lt);
  text-align: center; letter-spacing: .04em; margin-bottom: 28px;
}
.welcome-divider {
  width: 60px; height: 1px;
  background: linear-gradient(to right, transparent, var(--gold), transparent);
  margin: 0 auto 28px;
}
.welcome-quote {
  font-family: var(--fh); font-size: 1.05rem;
  font-style: italic; color: rgba(255,255,255,.75);
  text-align: center; line-height: 1.7;
  margin-bottom: 28px; padding: 0 8px;
}
.welcome-quote cite {
  display: block; font-style: normal;
  font-size: .78rem; letter-spacing: .08em; text-transform: uppercase;
  color: var(--gold); margin-top: 8px;
}
.welcome-body {
  font-size: .87rem; font-weight: 300;
  color: rgba(255,255,255,.62);
  text-align: center; line-height: 1.8; margin-bottom: 24px;
}
.welcome-list {
  list-style: none;
  display: flex; flex-direction: column; gap: 8px; margin-bottom: 28px;
}
.welcome-list li {
  display: flex; align-items: flex-start; gap: 10px;
  font-size: .84rem; font-weight: 300;
  color: rgba(255,255,255,.65); line-height: 1.6;
}
.welcome-list li::before {
  content: '✦'; font-size: .55rem; color: var(--gold);
  flex-shrink: 0; margin-top: 5px;
}
.welcome-footer {
  background: rgba(201,168,76,.09);
  border: 1px solid rgba(201,168,76,.2);
  border-radius: 12px; padding: 18px 22px;
  font-family: var(--fh); font-size: .95rem;
  font-style: italic; color: rgba(255,255,255,.7);
  text-align: center; line-height: 1.65;
}
.welcome-footer strong { color: var(--gold-lt); font-style: normal; }

/* ═══════════════════════════════════════════
   RIGHT PANEL — Register Form
═══════════════════════════════════════════ */
.panel-right {
  position: relative;
  display: flex; align-items: center; justify-content: center;
  padding: clamp(32px,5vw,64px) clamp(24px,4vw,56px);
  overflow: hidden;
  min-height: calc(100vh - 64px);
}
.panel-right::before {
  content: '';
  position: absolute; inset: 0;
  background: url('../assets/img/right-image.png') center center / cover no-repeat;
  z-index: 0;
}
.panel-right::after {
  content: '';
  position: absolute; inset: 0;
  background: linear-gradient(160deg,
    rgba(13,24,40,.78) 0%,
    rgba(13,24,40,.65) 50%,
    rgba(13,24,40,.82) 100%);
  z-index: 1;
}

/* ═══════════════════════════════════════════
   REGISTER CARD
═══════════════════════════════════════════ */
.reg-card {
  position: relative; z-index: 2;
  width: 100%; max-width: 420px;
  background: var(--glass);
  backdrop-filter: blur(24px);
  -webkit-backdrop-filter: blur(24px);
  border: 1px solid rgba(255,255,255,.55);
  border-radius: 20px;
  padding: clamp(24px,4vw,40px) clamp(22px,4vw,38px);
  box-shadow:
    0 24px 64px rgba(0,0,0,.35),
    0 0 0 1px rgba(201,168,76,.1) inset;
  animation: fadeUp .6s .1s ease both;
}

/* Card logo */
.card-logo {
  display: flex; justify-content: center; margin-bottom: 16px;
}
.card-logo img {
  width: 66px; height: 66px; border-radius: 50%;
  object-fit: cover;
  border: 2px solid var(--gold);
  box-shadow: 0 4px 16px rgba(201,168,76,.3);
}
.card-logo-fb {
  width: 66px; height: 66px; border-radius: 50%;
  background: var(--navy); border: 2px solid var(--gold);
  display: none; place-items: center;
  font-family: var(--fh); font-size: 1.3rem; font-weight: 600; color: var(--gold);
}
.card-logo img.err { display: none; }
.card-logo img.err ~ .card-logo-fb { display: grid; }

.card-title {
  font-family: var(--fh); font-size: 1.65rem; font-weight: 600;
  color: var(--ink); text-align: center; letter-spacing: .04em; margin-bottom: 4px;
}
.card-subtitle {
  font-size: .74rem; font-weight: 300; letter-spacing: .1em;
  text-transform: uppercase; color: var(--ink-40);
  text-align: center; margin-bottom: 22px;
}

/* Alerts */
.alert {
  border-radius: 10px; padding: 11px 16px;
  font-size: .82rem; margin-bottom: 18px;
  display: flex; align-items: flex-start; gap: 8px; line-height: 1.5;
}
.alert-error {
  background: rgba(107,39,55,.1);
  border: 1px solid rgba(107,39,55,.25);
  border-left: 3px solid var(--wine);
  color: var(--wine);
}
.alert-error::before { content: '⚠'; font-size: .8rem; flex-shrink: 0; margin-top: 1px; }
.alert-success {
  background: rgba(42,92,63,.1);
  border: 1px solid rgba(42,92,63,.25);
  border-left: 3px solid var(--green);
  color: var(--green);
}
.alert-success::before { content: '✓'; font-size: .85rem; font-weight: 700; flex-shrink: 0; margin-top: 1px; }
.alert-success a { color: var(--navy); font-weight: 500; border-bottom: 1px solid currentColor; }

/* Two-column row for fields */
.field-row {
  display: grid; grid-template-columns: 1fr 1fr; gap: 12px;
}

/* Form fields */
.field { margin-bottom: 14px; }
.field label {
  display: block;
  font-size: .74rem; font-weight: 500; letter-spacing: .06em;
  text-transform: uppercase; color: var(--ink-70); margin-bottom: 6px;
}
.field input {
  width: 100%;
  padding: 10px 16px;
  border: 1.5px solid var(--ink-10);
  border-radius: 50px;
  background: rgba(255,255,255,.9);
  font-family: var(--fb); font-size: .86rem; color: var(--ink);
  outline: none;
  transition: border-color var(--ease), box-shadow var(--ease), background var(--ease);
}
.field input::placeholder { color: rgba(26,21,16,.28); }
.field input:focus {
  border-color: var(--gold);
  box-shadow: 0 0 0 3px rgba(201,168,76,.18);
  background: var(--white);
}
.field-full { grid-column: 1 / -1; }

/* Password strength hint */
.pw-hint {
  font-size: .7rem; color: var(--ink-40); margin-top: 5px; padding-left: 4px;
}

/* Submit */
.btn-submit {
  display: block; width: 100%;
  padding: 12px; margin-top: 6px;
  background: var(--navy); color: var(--white);
  border: none; border-radius: 50px;
  font-family: var(--fb); font-size: .85rem; font-weight: 500;
  letter-spacing: .08em; text-transform: uppercase;
  cursor: pointer;
  transition: background var(--ease), transform var(--ease), box-shadow var(--ease);
  box-shadow: 0 4px 18px rgba(27,42,74,.3);
}
.btn-submit:hover {
  background: var(--gold); color: var(--ink);
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(201,168,76,.4);
}
.btn-submit:active { transform: translateY(0); }

/* Terms */
.terms {
  font-size: .73rem; color: var(--ink-40);
  text-align: center; line-height: 1.6; margin-top: 12px;
}
.terms a { color: var(--navy); border-bottom: 1px solid transparent; transition: border-color var(--ease); }
.terms a:hover { border-color: var(--navy); }

/* Divider */
.card-or {
  display: flex; align-items: center; gap: 12px;
  margin: 14px 0; color: var(--ink-40); font-size: .74rem;
}
.card-or::before, .card-or::after {
  content: ''; flex: 1; height: 1px; background: var(--ink-10);
}

/* Login link */
.card-login {
  display: block; text-align: center;
  font-size: .82rem; color: var(--ink-70);
}
.card-login a {
  color: var(--navy); font-weight: 500;
  border-bottom: 1px solid transparent;
  transition: border-color var(--ease), color var(--ease);
}
.card-login a:hover { color: var(--gold); border-color: var(--gold); }

/* Card footer */
.card-footer {
  margin-top: 18px; padding-top: 16px;
  border-top: 1px solid var(--ink-10);
  text-align: center;
  font-size: .71rem; color: var(--ink-40); line-height: 1.6;
}

/* ═══════════════════════════════════════════
   SUCCESS STATE
═══════════════════════════════════════════ */
.success-state {
  text-align: center; padding: 10px 0 4px;
}
.success-icon {
  width: 64px; height: 64px; border-radius: 50%;
  background: rgba(42,92,63,.12);
  border: 2px solid var(--green);
  display: grid; place-items: center;
  font-size: 1.6rem; margin: 0 auto 18px;
  animation: pop .4s ease both;
}
@keyframes pop {
  from { transform: scale(.6); opacity: 0; }
  to   { transform: scale(1); opacity: 1; }
}
.success-state h3 {
  font-family: var(--fh); font-size: 1.5rem; font-weight: 600;
  color: var(--ink); margin-bottom: 8px;
}
.success-state p {
  font-size: .86rem; color: var(--ink-70); font-weight: 300;
  line-height: 1.7; margin-bottom: 22px;
}
.btn-login-now {
  display: inline-block;
  padding: 12px 32px;
  background: var(--navy); color: var(--white);
  border-radius: 50px; font-size: .85rem; font-weight: 500;
  letter-spacing: .07em; text-transform: uppercase;
  transition: var(--ease);
  box-shadow: 0 4px 18px rgba(27,42,74,.3);
}
.btn-login-now:hover { background: var(--gold); color: var(--ink); transform: translateY(-2px); }

/* ═══════════════════════════════════════════
   ANIMATION
═══════════════════════════════════════════ */
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(22px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ═══════════════════════════════════════════
   RESPONSIVE
═══════════════════════════════════════════ */
@media (max-width: 860px) {
  .page { grid-template-columns: 1fr; }
  .panel-left { display: none; }
  .panel-right {
    min-height: calc(100vh - 64px);
    padding: 40px clamp(16px,5vw,40px);
  }
  .reg-card { max-width: 460px; }
}
@media (max-width: 520px) {
  .field-row { grid-template-columns: 1fr; }
}
@media (max-width: 480px) {
  header { padding: 0 16px; }
  .hdr-label strong { font-size: .82rem; }
  .hdr-label small { display: none; }
  .hdr-right a:not(.hdr-btn) { display: none; }
  .reg-card { border-radius: 16px; }
}
</style>
</head>
<body>

<!-- ═══════════════════════ HEADER -->
<header>
  <div class="hdr-logo">
    <img src="../assets/img/church-logo.png" alt="Parish Logo" onerror="this.classList.add('err')">
    <div class="hdr-logo-fb">AV</div>
    <div class="hdr-label">
      <strong>Apostolic Vicariate of San Jose</strong>
      <small>Occidental Mindoro</small>
    </div>
  </div>
  <div class="hdr-right">
    <a href="../index.php">← Back to Home</a>
    <a href="login.php" class="hdr-btn">Sign In</a>
  </div>
</header>

<!-- ═══════════════════════ PAGE -->
<div class="page">

  <!-- LEFT — Welcome Panel -->
  <div class="panel-left">
    <div class="pl-grid"></div>
    <div class="welcome-card">
      <div class="welcome-cross">✝</div>
      <h2>Join Our Parish Community</h2>
      <p class="welcome-parish">St. Joseph the Worker Cathedral Parish</p>
      <div class="welcome-divider"></div>
      <p class="welcome-quote">
        "For we are God's handiwork, created in Christ Jesus<br>to do good works."
        <cite>— Ephesians 2:10</cite>
      </p>
      <p class="welcome-body">
        Creating an account takes just a moment. Once registered, you'll have full access to our parish's online services and community resources.
      </p>
      <ul class="welcome-list">
        <li>Apply for sacraments and parish services online</li>
        <li>Reserve for Masses, events, and spiritual services</li>
        <li>Submit Mass intentions and pastoral inquiries</li>
        <li>Track your application status in real time</li>
        <li>Receive QR-verified digital certificates</li>
      </ul>
      <div class="welcome-footer">
        St. Joseph the Worker, guide us in faithful service.<br><br>
        <strong>Welcome home to your parish.</strong>
      </div>
    </div>
  </div>

  <!-- RIGHT — Register Form -->
  <div class="panel-right">
    <div class="reg-card">

      <div class="card-logo">
        <img src="../assets/img/parish-logo.png" alt="Parish Logo" onerror="this.classList.add('err')">
        <div class="card-logo-fb">AV</div>
      </div>

      <?php if ($success): ?>

        <!-- ── SUCCESS STATE ── -->
        <div class="success-state">
          <div class="success-icon">✓</div>
          <h3>Account Created!</h3>
          <p>Welcome to the parish community. Your account has been registered successfully. You can now sign in to access all parish services.</p>
          <a href="login.php" class="btn-login-now">Sign In Now</a>
        </div>

      <?php else: ?>

        <h1 class="card-title">Create Account</h1>
        <p class="card-subtitle">Join the parish community</p>

        <?php if ($message): ?>
          <div class="alert alert-error"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST" action="signup.php" novalidate>
          <div class="field">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name"
              placeholder="e.g. Juan dela Cruz"
              autocomplete="name" required
              value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
          </div>

          <div class="field">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email"
              placeholder="you@example.com"
              autocomplete="email" required
              value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
          </div>

          <div class="field">
            <label for="phone">Mobile Number</label>
            <input type="tel" id="phone" name="phone"
              placeholder="+63 9XX XXX XXXX"
              autocomplete="tel" required
              value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
          </div>

          <div class="field-row">
            <div class="field">
              <label for="password">Password</label>
              <input type="password" id="password" name="password"
                placeholder="••••••••"
                autocomplete="new-password" required>
              <p class="pw-hint">Min. 8 characters</p>
            </div>
            <div class="field">
              <label for="confirm_password">Confirm</label>
              <input type="password" id="confirm_password" name="confirm_password"
                placeholder="••••••••"
                autocomplete="new-password" required>
            </div>
          </div>

          <button type="submit" name="register" class="btn-submit">Create My Account</button>
        </form>

        <p class="terms">
          By registering you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.
        </p>

        <div class="card-or">or</div>
        <p class="card-login">
          Already have an account? <a href="login.php">Sign in here</a>
        </p>

        <div class="card-footer">
          &copy; <?php echo date('Y'); ?> Apostolic Vicariate of San Jose. All rights reserved.
        </div>

      <?php endif; ?>

    </div>
  </div>

</div>

<script>
  // Logo fallback
  document.querySelectorAll('img[onerror]').forEach(img => {
    if (!img.complete || img.naturalWidth === 0) img.classList.add('err');
  });

  // Client-side password match highlight
  const pw  = document.getElementById('password');
  const pw2 = document.getElementById('confirm_password');
  if (pw && pw2) {
    pw2.addEventListener('input', () => {
      if (pw2.value && pw2.value !== pw.value) {
        pw2.style.borderColor = 'rgba(107,39,55,.5)';
        pw2.style.boxShadow   = '0 0 0 3px rgba(107,39,55,.12)';
      } else {
        pw2.style.borderColor = '';
        pw2.style.boxShadow   = '';
      }
    });
  }
</script>

<script>
function showModal(type, message, callback) {
  const modal = document.createElement('div');
  modal.className = 'modal-overlay';
  modal.innerHTML = `
    <div class="modal-card ${type}">
      <div class="modal-icon">${type === 'success' ? '✓' : '⚠'}</div>
      <div class="modal-message">${message}</div>
      <button class="modal-close" id="modal-ok-btn">OK</button>
    </div>
  `;
  document.body.appendChild(modal);
  document.getElementById('modal-ok-btn').onclick = function() {
    modal.remove();
    if (callback) callback();
  };
}
window.onload = function() {
  var msg = <?php echo json_encode($message); ?>;
  var success = <?php echo json_encode($success); ?>;
  if (msg && msg !== 'success') {
    showModal('error', msg);
  } else if (success) {
    showModal('success', 'Account created! Your account is under pending review. You will be able to log in once approved.', function() {
      window.location.href = 'login.php';
    });
  }
};
</script>

</body>
</html>