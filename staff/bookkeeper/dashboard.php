<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/qr.php';
checkRole('secretary'); // Staff access
$user = currentUser();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Staff Dashboard</title>
</head>
<body>
<h2>Welcome Staff: <?php echo $user['name']; ?></h2>
<p><a href="../public/logout.php">Logout</a></p>

<h3>Pending Applications</h3>
<?php
$sql = "SELECT a.id, a.user_id, a.service_id, a.schedule, a.status, u.name as parishioner_name 
        FROM applications a 
        JOIN users u ON a.user_id = u.id
        WHERE a.status='pending'";
$result = $conn->query($sql);

if($result->num_rows > 0){
    echo "<table border='1'>
            <tr><th>ID</th><th>Parishioner</th><th>Service ID</th><th>Schedule</th><th>Status</th><th>Action</th></tr>";
    while($row = $result->fetch_assoc()){
        echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['parishioner_name']}</td>
                <td>{$row['service_id']}</td>
                <td>{$row['schedule']}</td>
                <td>{$row['status']}</td>
                <td>
                    <a href='approve_application.php?id={$row['id']}'>Approve</a> | 
                    <a href='reject_application.php?id={$row['id']}'>Reject</a>
                </td>
              </tr>";
    }
    echo "</table>";
}else{
    echo "<p>No pending applications.</p>";
}
?>

<h3>Calendar (Schedule Overview)</h3>
<?php
// Basic calendar placeholder: list all scheduled applications
$sql = "SELECT a.id, a.schedule, u.name as parishioner_name FROM applications a 
        JOIN users u ON a.user_id = u.id ORDER BY a.schedule ASC";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()){
    echo "Application ID: {$row['id']} - {$row['parishioner_name']} - Schedule: {$row['schedule']}<br>";
}
?>
</body>
</html>
