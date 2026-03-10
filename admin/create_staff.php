<?php
require_once '../includes/auth.php';
checkRole('admin'); // Only admin can create staff/admin
$message = '';

if(isset($_POST['create'])){
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    if(createStaff($name, $email, $phone, $password, $role)){
        $message = "Account created successfully for $role!";
    } else {
        $message = "Failed to create account. Email may already exist or invalid role.";
    }
}
?>

<!DOCTYPE html>
<html>
<head><title>Create Staff/Admin Account</title></head>
<body>
<h2>Create Staff/Admin Account</h2>
<?php if($message) echo "<p>$message</p>"; ?>
<form method="POST">
    <input type="text" name="name" placeholder="Full Name" required><br>
    <input type="email" name="email" placeholder="Email" required><br>
    <input type="text" name="phone" placeholder="Phone" required><br>
    <input type="password" name="password" placeholder="Password" required><br>
    <select name="role" required>
        <option value="">Select Role</option>
        <option value="secretary">Secretary</option>
        <option value="bookkeeper">Bookkeeper</option>
        <option value="admin">Admin</option>
    </select><br>
    <button type="submit" name="create">Create Account</button>
</form>
<p><a href="dashboard.php">Back to Admin Dashboard</a></p>
</body>
</html>