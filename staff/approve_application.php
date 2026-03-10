<?php
require_once '../../includes/auth.php';
require_once '../../includes/db.php';
checkRole('secretary');

if(isset($_GET['id'])){
    $id = $_GET['id'];
    $stmt = $conn->prepare("UPDATE applications SET status='approved' WHERE id=?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
}
header("Location: dashboard.php");
exit;
?>
