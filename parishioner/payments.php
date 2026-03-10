<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
checkRole('parishioner');
$user = currentUser();

if(isset($_POST['pay'])){
    $app_id = $_POST['application_id'];
    $amount = $_POST['amount'];
    $method = $_POST['method']; // gcash or cash
    $status = 'pending';
    $stmt = $conn->prepare("INSERT INTO payments (application_id, amount, method, status) VALUES (?,?,?,?)");
    $stmt->bind_param("dsss", $app_id, $amount, $method, $status);
    $stmt->execute();
    echo "Payment placeholder recorded. Status: Pending confirmation.";
}
?>

<!DOCTYPE html>
<html>
<head><title>Payment</title></head>
<body>
<h2>Payment</h2>
<form method="POST">
    <input type="number" name="application_id" placeholder="Application ID" required><br>
    <input type="number" name="amount" placeholder="Amount" required step="0.01"><br>
    <select name="method">
        <option value="gcash">GCash</option>
        <option value="cash">Cash</option>
    </select><br>
    <button type="submit" name="pay">Pay</button>
</form>
<p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>
