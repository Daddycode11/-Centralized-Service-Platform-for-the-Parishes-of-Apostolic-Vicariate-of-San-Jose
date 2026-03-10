<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
checkRole('parishioner');
$user = currentUser();
?>
<!DOCTYPE html>
<html>
<head><title>Dashboard</title></head>
<body>
<h2>Welcome, <?php echo $user['name']; ?></h2>
<p><a href="apply_service.php">Apply for Service</a> | <a href="../public/logout.php">Logout</a></p>

<h3>Your Applications</h3>
<?php
$stmt = $conn->prepare("SELECT * FROM applications WHERE user_id=?");
$stmt->bind_param("i",$user['id']);
$stmt->execute();
$result = $stmt->get_result();
while($app = $result->fetch_assoc()){
    echo "Service ID: {$app['service_id']} - Status: {$app['status']} - QR: ". generateQR($app['id']) ."<br>";
}
?>
</body>
</html>
