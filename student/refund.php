<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}
include '../config/db.php';
include_once '../config/functions.php';

$student_id = $_SESSION['student_id'];
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)$_POST['amount'];
    $reason = trim($_POST['reason']);

    if ($amount <= 0 || empty($reason)) {
        $error = "Amount and reason are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO refund_requests (student_id, amount, reason, status) VALUES (?, ?, ?, 'pending')");
        $stmt->bind_param("ids", $student_id, $amount, $reason);
        if ($stmt->execute()) {
            $success = "Refund request of ₦" . number_format($amount, 2) . " submitted successfully.";
        } else {
            $error = "Failed to submit request.";
        }
    }
}

$refunds = $conn->query("SELECT * FROM refund_requests WHERE student_id = $student_id ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>

<?php include 'header.php'; ?>

<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <!-- Sidebar -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="sidebar">
      <?php include 'sidebar.php'; ?>   <!-- We'll create this next if you want -->
    </div>
  </aside>

  <div class="content-wrapper">
    <div class="content-header"><h1>Request Refund</h1></div>

    <section class="content">
      <div class="container-fluid">
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <div class="card card-danger">
          <div class="card-header"><h3>Submit Refund Request</h3></div>
          <div class="card-body">
            <form method="POST">
              <div class="form-group">
                <label>Amount (₦)</label>
                <input type="number" name="amount" class="form-control" step="0.01" min="100" required>
              </div>
              <div class="form-group">
                <label>Reason for Refund</label>
                <textarea name="reason" class="form-control" rows="5" required placeholder="e.g. Early checkout, Overpayment, Room not habitable..."></textarea>
              </div>
              <button type="submit" class="btn btn-danger">Submit Refund Request</button>
            </form>
          </div>
        </div>

        <?php if (!empty($refunds)): ?>
        <div class="card">
          <div class="card-header"><h3>My Refund Requests</h3></div>
          <div class="card-body table-responsive">
            <table class="table">
              <thead>
                <tr><th>Date</th><th>Amount</th><th>Reason</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php foreach ($refunds as $r): ?>
                <tr>
                  <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                  <td>₦<?= number_format($r['amount'], 2) ?></td>
                  <td><?= htmlspecialchars($r['reason']) ?></td>
                  <td><span class="badge bg-<?= $r['status']=='pending'?'warning':'success' ?>"><?= ucfirst($r['status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
</body>
</html>