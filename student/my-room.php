<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

include '../config/db.php';
include '../config/paystack.php';

$student_id = $_SESSION['student_id'];

// Check current allocation
$allocation = $conn->query("
    SELECT r.room_number, r.block, r.price 
    FROM allocations a 
    JOIN rooms r ON a.room_id = r.id 
    WHERE a.student_id = $student_id AND a.status = 'active'
    LIMIT 1
")->fetch_assoc();
?>

<?php include 'header.php'; ?>

<body class="hold-transition sidebar-mini">
<div class="wrapper">
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="sidebar">
      <?php include 'sidebar.php'; ?>
    </div>
    </aside>
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <h1>My Room & Payment</h1>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <?php if ($allocation): ?>
          <div class="card card-success">
            <div class="card-header">
              <h3>Your Allocated Room</h3>
            </div>
            <div class="card-body">
              <h2>Room <?= htmlspecialchars($allocation['room_number']) ?></h2>
              <p><strong>Block:</strong> <?= htmlspecialchars($allocation['block'] ?? 'N/A') ?></p>
              <p><strong>Fee Paid:</strong> ₦<?= number_format($allocation['price'], 2) ?></p>
            </div>
          </div>
        <?php else: ?>
          <div class="card card-primary">
            <div class="card-header">
              <h3>Pay to Get Allocated</h3>
            </div>
            <div class="card-body text-center py-5">
              <h4>No room allocated yet</h4>
              <p class="lead">Make payment to receive automatic room allocation.</p>
              
              <button onclick="payWithPaystack()" class="btn btn-success btn-lg px-5">
                <i class="fa fa-credit-card"></i> Pay Room Fee (₦50,000)
              </button>
            </div>
          </div>
        <?php endif; ?>

      </div>
    </section>
  </div>
</div>

<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
function payWithPaystack() {
    var handler = PaystackPop.setup({
        key: '<?= PAYSTACK_PUBLIC_KEY ?>',
        email: 'student@example.com',           // You can use real email from session
        amount: 5000000,                        // 50,000 Naira in kobo
        currency: "NGN",
        ref: 'DORM-' + Date.now(),
        callback: function(response) {
            window.location = "paystack-callback.php?reference=" + response.reference;
        }
    });
    handler.openIframe();
}
</script>

<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>