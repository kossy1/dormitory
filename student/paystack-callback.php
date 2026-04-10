<?php
// student/paystack-callback.php
session_start();

include '../config/db.php';
include '../config/paystack.php';
include_once '../config/functions.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['student_id'];
$reference = $_GET['reference'] ?? '';

if (empty($reference)) {
    die("Error: No payment reference found.");
}

// Verify payment
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.paystack.co/transaction/verify/" . rawurlencode($reference),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        "accept: application/json",
        "authorization: Bearer " . PAYSTACK_SECRET_KEY
    ]
]);

$response = curl_exec($curl);
curl_close($curl);

$data = json_decode($response, true);

if (!$data || $data['status'] !== true || $data['data']['status'] !== 'success') {
    echo "<h2 class='text-danger'>Payment Verification Failed</h2>";
    echo "<a href='my-room.php'>Back to My Room</a>";
    exit;
}

// === PAYMENT SUCCESSFUL ===
// Save payment record
$amount = $data['data']['amount'] / 100;
$stmt = $conn->prepare("INSERT INTO payments (student_id, reference, amount, status, payment_for) 
                        VALUES (?, ?, ?, 'success', 'room_fee')");
$stmt->bind_param("isd", $student_id, $reference, $amount);
$stmt->execute();

// === AUTOMATIC ROOM ALLOCATION ONLY AFTER PAYMENT ===
$msg = "Payment successful!";

if (!hasActiveAllocation($student_id, $conn)) {
    $allocated = allocateRoom($student_id, $conn);
    if ($allocated) {
        $msg = "Payment successful! Room has been automatically allocated.";
    } else {
        $msg = "Payment successful! No room available at the moment. We will allocate soon.";
    }
} else {
    $msg = "Payment successful! You already have an active room.";
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Payment Success</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
</head>
<body class="hold-transition">
<div class="container mt-5">
  <div class="card card-success">
    <div class="card-body text-center py-5">
      <h2>✅ Payment Confirmed</h2>
      <p><?= htmlspecialchars($msg) ?></p>
      <a href="my-room.php" class="btn btn-primary btn-lg">View My Room</a>
      <a href="dashboard.php" class="btn btn-secondary">Go to Dashboard</a>
    </div>
  </div>
</div>
</body>
</html>