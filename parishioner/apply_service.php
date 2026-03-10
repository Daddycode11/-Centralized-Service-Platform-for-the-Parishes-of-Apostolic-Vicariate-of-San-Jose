<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/qr.php';
checkRole('parishioner');
$user = currentUser();

if(isset($_POST['submit'])){
    $parish_id = $_POST['parish_id'];
    $service_id = $_POST['service_id'];
    $schedule = $_POST['schedule'];
    $status = 'pending';
    $payment_status = 'pending';
    $qr_code = generateQR($user['id'] . time());
    
    $stmt = $conn->prepare("INSERT INTO applications (user_id, parish_id, service_id, schedule, status, payment_status, qr_code) VALUES (?,?,?,?,?,?,?)");
    $stmt->bind_param("iiissss",$user['id'],$parish_id,$service_id,$schedule,$status,$payment_status,$qr_code);
    if($stmt->execute()){
        echo "Application submitted successfully. QR Code: $qr_code";
    }else{
        echo "Failed to submit application.";
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Apply Service</title></head>
<body>
<h2>Apply for Service</h2>
<form method="POST">
    <input type="number" name="parish_id" placeholder="Parish ID" required><br>
    <input type="number" name="service_id" placeholder="Service ID" required><br>
    <input type="datetime-local" name="schedule" required><br>
    <button type="submit" name="submit">Submit Application</button>
</form>
<p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>
