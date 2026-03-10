<?php
require_once '../includes/auth.php';

$message = "";
if (isset($_POST['login'])) {
    $email    = $_POST['email'];
    $password = $_POST['password'];
    if (loginUser($email, $password)) {
        $role = $_SESSION['user']['role'];
        if ($role === 'parishioner')                        header("Location: ../parishioner/dashboard.php");
        elseif ($role === 'secretary' || $role === 'bookkeeper') header("Location: ../staff/dashboard.php");
        elseif ($role === 'admin')                          header("Location: ../admin/dashboard.php");
        exit;
    } else {
        $message = "Invalid email or password. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In — Apostolic Vicariate of San Jose</title>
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
.hdr-right {
  margin-left: auto; display: flex; align-items: center; gap: 6px;
}
.hdr-right a {
  font-size: .78rem; font-weight: 500; letter-spacing: .04em;
  padding: 6px 14px; border-radius: 30px;
  color: rgba(255,255,255,.55);
  transition: var(--ease);
}
.hdr-right a:hover { color: var(--white); background: rgba(255,255,255,.07); }
.hdr-right .hdr-btn {
  background: var(--gold); color: var(--ink);
  padding: 7px 18px; border-radius: 30px;
  font-weight: 500;
}
.hdr-right .hdr-btn:hover { background: var(--gold-lt); }

/* ═══════════════════════════════════════════
   MAIN LAYOUT
═══════════════════════════════════════════ */
.page {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 1fr 1fr;
  padding-top: 64px; /* header height */
}

/* ═══════════════════════════════════════════
   LEFT — WELCOME PANEL
═══════════════════════════════════════════ */
.panel-left {
  position: relative;
  display: flex; align-items: center; justify-content: center;
  padding: clamp(32px,5vw,64px) clamp(24px,4vw,56px);
  overflow: hidden;
  min-height: calc(100vh - 64px);
}
/* Background photo */
.panel-left::before {
  content: '';
  position: absolute; inset: 0;
  background: url('../assets/img/left-image.png') center center / cover no-repeat;
  z-index: 0;
}
/* Overlay */
.panel-left::after {
  content: '';
  position: absolute; inset: 0;
  background: linear-gradient(135deg,
    rgba(27,42,74,.88) 0%,
    rgba(13,24,40,.75) 60%,
    rgba(107,39,55,.55) 100%);
  z-index: 1;
}
/* Gold grid */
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
  font-family: var(--fh);
  font-size: 3rem;
  color: var(--gold);
  text-align: center;
  margin-bottom: 20px;
  opacity: .8;
}
.welcome-card h2 {
  font-family: var(--fh);
  font-size: clamp(1.6rem, 2.8vw, 2.2rem);
  font-weight: 400;
  color: var(--white);
  line-height: 1.25;
  text-align: center;
  margin-bottom: 8px;
}
.welcome-parish {
  font-family: var(--fh);
  font-size: clamp(.85rem, 1.5vw, 1rem);
  font-style: italic;
  color: var(--gold-lt);
  text-align: center;
  letter-spacing: .04em;
  margin-bottom: 28px;
}
.welcome-divider {
  width: 60px; height: 1px;
  background: linear-gradient(to right, transparent, var(--gold), transparent);
  margin: 0 auto 28px;
}
.welcome-quote {
  font-family: var(--fh);
  font-size: 1.05rem;
  font-style: italic;
  color: rgba(255,255,255,.75);
  text-align: center;
  line-height: 1.7;
  margin-bottom: 28px;
  padding: 0 8px;
}
.welcome-quote cite {
  display: block; font-style: normal;
  font-size: .78rem; letter-spacing: .08em; text-transform: uppercase;
  color: var(--gold); margin-top: 8px;
}
.welcome-body {
  font-size: .87rem; font-weight: 300;
  color: rgba(255,255,255,.62);
  text-align: center; line-height: 1.8;
  margin-bottom: 24px;
}
.welcome-list {
  list-style: none;
  display: flex; flex-direction: column; gap: 8px;
  margin-bottom: 28px;
}
.welcome-list li {
  display: flex; align-items: flex-start; gap: 10px;
  font-size: .84rem; font-weight: 300;
  color: rgba(255,255,255,.65);
  line-height: 1.6;
}
.welcome-list li::before {
  content: '✦';
  font-size: .55rem; color: var(--gold);
  flex-shrink: 0; margin-top: 5px;
}
.welcome-footer {
  background: rgba(201,168,76,.09);
  border: 1px solid rgba(201,168,76,.2);
  border-radius: 12px;
  padding: 18px 22px;
  font-family: var(--fh);
  font-size: .95rem;
  font-style: italic;
  color: rgba(255,255,255,.7);
  text-align: center;
  line-height: 1.65;
}
.welcome-footer strong { color: var(--gold-lt); font-style: normal; }

/* ═══════════════════════════════════════════
   RIGHT — LOGIN PANEL
═══════════════════════════════════════════ */
.panel-right {
  position: relative;
  display: flex; align-items: center; justify-content: center;
  padding: clamp(32px,5vw,64px) clamp(24px,4vw,56px);
  overflow: hidden;
  min-height: calc(100vh - 64px);
}
/* Background photo */
.panel-right::before {
  content: '';
  position: absolute; inset: 0;
  background: url('../assets/img/right-image.png') center center / cover no-repeat;
  z-index: 0;
}
/* Overlay — cream/light for form readability */
.panel-right::after {
  content: '';
  position: absolute; inset: 0;
  background: linear-gradient(160deg,
    rgba(13,24,40,.78) 0%,
    rgba(13,24,40,.65) 50%,
    rgba(13,24,40,.82) 100%);
  z-index: 1;
}

/* Login Card */
.login-card {
  position: relative; z-index: 2;
  width: 100%; max-width: 400px;
  background: var(--glass);
  backdrop-filter: blur(24px);
  -webkit-backdrop-filter: blur(24px);
  border: 1px solid rgba(255,255,255,.55);
  border-radius: 20px;
  padding: clamp(28px,4vw,44px) clamp(24px,4vw,40px);
  box-shadow:
    0 24px 64px rgba(0,0,0,.35),
    0 0 0 1px rgba(201,168,76,.1) inset;
  animation: fadeUp .6s .1s ease both;
}

/* Card logo */
.card-logo {
  display: flex; justify-content: center; margin-bottom: 18px;
}
.card-logo img {
  width: 72px; height: 72px; border-radius: 50%;
  object-fit: cover;
  border: 2px solid var(--gold);
  box-shadow: 0 4px 16px rgba(201,168,76,.3);
}
.card-logo-fb {
  width: 72px; height: 72px; border-radius: 50%;
  background: var(--navy);
  border: 2px solid var(--gold);
  display: none; place-items: center;
  font-family: var(--fh); font-size: 1.4rem; font-weight: 600; color: var(--gold);
}
.card-logo img.err { display: none; }
.card-logo img.err ~ .card-logo-fb { display: grid; }

.card-title {
  font-family: var(--fh);
  font-size: 1.7rem; font-weight: 600;
  color: var(--ink);
  text-align: center; letter-spacing: .04em;
  margin-bottom: 4px;
}
.card-subtitle {
  font-size: .76rem; font-weight: 300; letter-spacing: .1em;
  text-transform: uppercase; color: var(--ink-40);
  text-align: center; margin-bottom: 28px;
}

/* Error alert */
.alert {
  background: rgba(107,39,55,.1);
  border: 1px solid rgba(107,39,55,.25);
  border-left: 3px solid var(--wine);
  border-radius: 10px;
  padding: 11px 16px;
  font-size: .83rem; color: var(--wine);
  margin-bottom: 20px;
  display: flex; align-items: center; gap: 8px;
}
.alert::before { content: '⚠'; font-size: .8rem; flex-shrink: 0; }

/* Form fields */
.field { margin-bottom: 16px; }
.field label {
  display: block;
  font-size: .77rem; font-weight: 500; letter-spacing: .06em;
  text-transform: uppercase; color: var(--ink-70);
  margin-bottom: 7px;
}
.field input {
  width: 100%;
  padding: 11px 18px;
  border: 1.5px solid var(--ink-10);
  border-radius: 50px;
  background: rgba(255,255,255,.9);
  font-family: var(--fb); font-size: .88rem; color: var(--ink);
  outline: none;
  transition: border-color var(--ease), box-shadow var(--ease);
}
.field input::placeholder { color: rgba(26,21,16,.3); }
.field input:focus {
  border-color: var(--gold);
  box-shadow: 0 0 0 3px rgba(201,168,76,.18);
  background: var(--white);
}

/* Forgot password */
.forgot {
  display: block; text-align: right;
  font-size: .76rem; color: var(--ink-40);
  margin: -8px 0 18px;
  transition: color var(--ease);
}
.forgot:hover { color: var(--gold); }

/* Submit button */
.btn-submit {
  display: block; width: 100%;
  padding: 13px;
  background: var(--navy);
  color: var(--white);
  border: none; border-radius: 50px;
  font-family: var(--fb); font-size: .86rem; font-weight: 500;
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

/* Divider */
.card-or {
  display: flex; align-items: center; gap: 12px;
  margin: 18px 0; color: var(--ink-40); font-size: .76rem;
}
.card-or::before, .card-or::after {
  content: ''; flex: 1; height: 1px; background: var(--ink-10);
}

/* Register link */
.card-register {
  display: block; text-align: center;
  font-size: .83rem; font-weight: 400;
  color: var(--ink-70);
}
.card-register a {
  color: var(--navy); font-weight: 500; border-bottom: 1px solid transparent;
  transition: border-color var(--ease), color var(--ease);
}
.card-register a:hover { color: var(--gold); border-color: var(--gold); }

/* Card footer */
.card-footer {
  margin-top: 22px; padding-top: 18px;
  border-top: 1px solid var(--ink-10);
  text-align: center;
  font-size: .73rem; color: var(--ink-40); line-height: 1.6;
}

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
  .panel-left { display: none; } /* hide welcome panel on mobile */
  .panel-right {
    min-height: calc(100vh - 64px);
    padding: 40px clamp(16px,5vw,40px);
  }
  .login-card { max-width: 440px; }
}
@media (max-width: 480px) {
  header { padding: 0 16px; }
  .hdr-label strong { font-size: .82rem; }
  .hdr-label small { display: none; }
  .hdr-right a:not(.hdr-btn) { display: none; }
  .login-card { border-radius: 16px; }
}
</style>
</head>
<body>

<!-- ═══════════════════════════════ HEADER -->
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
    <a href="register.php" class="hdr-btn">Register</a>
  </div>
</header>

<!-- ═══════════════════════════════ MAIN -->
<div class="page">

  <!-- LEFT — Welcome Panel -->
  <div class="panel-left">
    <div class="pl-grid"></div>
    <div class="welcome-card">
      <div class="welcome-cross">✝</div>
      <h2>Welcome to the Online Portal</h2>
      <p class="welcome-parish">St. Joseph the Worker Cathedral Parish</p>
      <div class="welcome-divider"></div>
      <p class="welcome-quote">
        "Whatever you do, work at it with all your heart,<br>as working for the Lord."
        <cite>— Colossians 3:23</cite>
      </p>
      <p class="welcome-body">
        This portal is a sacred extension of our parish — a place where faith meets service, and every parishioner is invited to walk more closely with Christ and His Church.
      </p>
      <ul class="welcome-list">
        <li>Apply for sacraments and parish services</li>
        <li>Reserve for Masses, events, and spiritual services</li>
        <li>Submit Mass intentions and pastoral inquiries</li>
        <li>View schedules for Masses, confessions, and activities</li>
        <li>Stay updated with parish announcements</li>
      </ul>
      <div class="welcome-footer">
        Whether you're renewing your commitment, seeking guidance, or simply staying connected — we welcome you with open arms and prayerful hearts.<br><br>
        <strong>Welcome home to your parish.</strong>
      </div>
    </div>
  </div>

  <!-- RIGHT — Login Panel -->
  <div class="panel-right">
    <div class="login-card">

      <div class="card-logo">
        <img src="../assets/img/parish-logo.png" alt="Parish Logo" onerror="this.classList.add('err')">
        <div class="card-logo-fb">AV</div>
      </div>

      <h1 class="card-title">Sign In</h1>
      <p class="card-subtitle">Access your parish account</p>

      <?php if ($message): ?>
        <div class="alert"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>

      <form method="POST" action="login.php" novalidate>
        <div class="field">
          <label for="email">Email Address</label>
          <input
            type="email" id="email" name="email"
            placeholder="you@example.com"
            autocomplete="email" required>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input
            type="password" id="password" name="password"
            placeholder="••••••••"
            autocomplete="current-password" required>
        </div>
        <a href="forgot_password.php" class="forgot">Forgot password?</a>
        <button type="submit" name="login" class="btn-submit">Sign In to Your Account</button>
      </form>

      <div class="card-or">or</div>
      <p class="card-register">
        Don't have an account? <a href="signup.php">Create one here</a>
      </p>

      <div class="card-footer">
        By signing in you agree to our terms of service.<br>
        &copy; <?php echo date('Y'); ?> Apostolic Vicariate of San Jose.
      </div>

    </div>
  </div>

</div>

<script>
  // Mark logo images as error for fallback
  document.querySelectorAll('img[onerror]').forEach(img => {
    if (!img.complete || img.naturalWidth === 0) img.classList.add('err');
  });
</script>

</body>
</html>