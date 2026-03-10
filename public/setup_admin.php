<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../includes/db.php';  // adjust path if needed
session_start();

// -----------------------------
// Check first_time_setup flag
// -----------------------------
$flagQuery = $conn->query("SELECT first_time_setup FROM settings LIMIT 1");
$flagRow = $flagQuery->fetch_assoc();

if ($flagRow['first_time_setup'] == 1) {
    // Setup already completed → redirect to login
    header("Location: login.php");
    exit;
}

// -----------------------------
// Handle form submission
// -----------------------------
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $confirm  = trim($_POST['confirm']);

    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
        $errors[] = "All fields are required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    // Insert admin if no errors
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (name,email,phone,password,role,status) VALUES (?, ?, ?, ?, 'admin','active')");
        $stmt->bind_param("ssss", $name, $email, $phone, $hashedPassword);

        if ($stmt->execute()) {
            // Update first_time_setup flag
            $conn->query("UPDATE settings SET first_time_setup = 1 WHERE id = 1");

            // Redirect to login after successful creation
            header("Location: login.php?setup=success");
            exit;
        } else {
            $errors[] = "Database error: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>First-Time Admin Setup</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .setup-container { background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 400px; }
        h2 { text-align: center; margin-bottom: 20px; color: #333; }
        input { width: 100%; padding: 10px; margin: 8px 0; border-radius: 5px; border: 1px solid #ccc; }
        button { width: 100%; padding: 12px; background: #4CAF50; color: #fff; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; }
        button:hover { background: #45a049; }
        .error { color: red; margin-bottom: 10px; }
    </style>
</head>
<body>
<div class="setup-container">
    <h2>First-Time Admin Setup</h2>

    <?php
    if (!empty($errors)) {
        foreach ($errors as $err) {
            echo "<div class='error'>{$err}</div>";
        }
    }
    ?>

    <form method="POST">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="text" name="phone" placeholder="Phone Number">
        <input type="password" name="password" placeholder="Password" required>
        <input type="password" name="confirm" placeholder="Confirm Password" required>
        <button type="submit">Create Admin Account</button>
    </form>
</div>
</body>
</html>