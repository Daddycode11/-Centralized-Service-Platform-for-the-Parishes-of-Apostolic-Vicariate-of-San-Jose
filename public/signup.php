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
<title>Sign Up — Apostolic Vicariate of San Jose</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400;1,500&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
body { font-family: 'DM Sans', sans-serif; background: #f4f6fa; }
.modal-overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(27,42,74,.45); z-index: 9999; display: flex; align-items: center; justify-content: center; }
.modal-card { background: #fff; border-radius: 18px; padding: 32px 28px; box-shadow: 0 8px 32px rgba(27,42,74,.18); text-align: center; min-width: 320px; max-width: 90vw; }
.modal-icon { font-size: 2.5rem; margin-bottom: 12px; color: #2A5C3F; }
.modal-card.error .modal-icon { color: #6B2737; }
.modal-message { font-size: 1.1rem; margin-bottom: 18px; }
.modal-close { background: #1B2A4A; color: #fff; border: none; border-radius: 30px; padding: 10px 32px; font-size: 1rem; font-weight: 500; cursor: pointer; transition: background .2s; margin-top: 8px; }
.modal-close:hover { background: #C9A84C; color: #1A1510; }
.form-container { max-width: 400px; margin: 60px auto; background: #fff; border-radius: 16px; box-shadow: 0 4px 24px rgba(27,42,74,.08); padding: 32px 28px; }
.form-title { font-size: 1.5rem; font-weight: 600; margin-bottom: 18px; color: #1B2A4A; text-align: center; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-size: .92rem; font-weight: 500; margin-bottom: 6px; color: #1B2A4A; }
.form-group input { width: 100%; padding: 10px 16px; border: 1.5px solid #e0e4ea; border-radius: 8px; font-size: 1rem; background: #f9fafc; }
.form-group input:focus { border-color: #C9A84C; outline: none; background: #fff; }
.btn-submit { width: 100%; padding: 12px; background: #1B2A4A; color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 500; cursor: pointer; transition: background .2s; }
.btn-submit:hover { background: #C9A84C; color: #1A1510; }
</style>
</head>
<body>
<div class="form-container">
  <div class="form-title">Create Account</div>
  <form method="POST" action="signup.php" novalidate>
    <div class="form-group">
      <label for="name">Full Name</label>
      <input type="text" id="name" name="name" placeholder="e.g. Juan dela Cruz" autocomplete="name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
    </div>
    <div class="form-group">
      <label for="email">Email Address</label>
      <input type="email" id="email" name="email" placeholder="you@example.com" autocomplete="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
    </div>
    <div class="form-group">
      <label for="phone">Mobile Number</label>
      <input type="tel" id="phone" name="phone" placeholder="+63 9XX XXX XXXX" autocomplete="tel" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="new-password" required>
    </div>
    <div class="form-group">
      <label for="confirm_password">Confirm Password</label>
      <input type="password" id="confirm_password" name="confirm_password" placeholder="••••••••" autocomplete="new-password" required>
    </div>
    <button type="submit" name="register" class="btn-submit">Create My Account</button>
  </form>
</div>
<script>
function showModal(type, message) {
  const modal = document.createElement('div');
  modal.className = 'modal-overlay';
  modal.innerHTML = `
    <div class="modal-card ${type}">
      <div class="modal-icon">${type === 'success' ? '✓' : '⚠'}</div>
      <div class="modal-message">${message}</div>
      <button class="modal-close" onclick="this.closest('.modal-overlay').remove()">OK</button>
    </div>
  `;
  document.body.appendChild(modal);
}
window.onload = function() {
  var msg = <?php echo json_encode($message); ?>;
  var success = <?php echo json_encode($success); ?>;
  if (msg && msg !== 'success') {
    showModal('error', msg);
  } else if (success) {
    showModal('success', 'Account created successfully! You can now sign in.');
  }
};
</script>
</body>
</html>
