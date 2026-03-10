<?php
session_start();
require_once 'db.php';

// Register Parishioner
function registerUser($name, $email, $phone, $password) {
    global $conn;
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'parishioner')");
    $stmt->bind_param("ssss", $name, $email, $phone, $passwordHash);
    return $stmt->execute();
}

// Login
function loginUser($email, $password) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user'] = $user;
            return true;
        }
    }
    return false;
}

// Logout
function logoutUser() {
    session_destroy();
}

// Role-based access
function checkRole($role) {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== $role) {
        header('Location: ../public/login.php');
        exit;
    }
}

// Get current user
function currentUser() {
    return $_SESSION['user'] ?? null;
}
?>
