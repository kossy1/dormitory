<?php
session_start();

// Enable error display for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

include '../config/db.php';
include_once '../config/functions.php';

$student_id = $_SESSION['student_id'];

// Fetch student details
$student = $conn->query("SELECT * FROM students WHERE id = $student_id")->fetch_assoc();

// Fetch current room allocation
$allocation = $conn->query("
    SELECT a.*, r.room_number, r.block, r.price 
    FROM allocations a 
    JOIN rooms r ON a.room_id = r.id 
    WHERE a.student_id = $student_id AND a.status = 'active'
    ORDER BY a.allocation_date DESC 
    LIMIT 1
")->fetch_assoc();

// Count pending items
$pending_complaints = $conn->query("SELECT COUNT(*) FROM complaints WHERE student_id = $student_id AND status = 'pending'")->fetch_row()[0];
$pending_maintenance = $conn->query("SELECT COUNT(*) FROM maintenance_requests WHERE student_id = $student_id AND status = 'pending'")->fetch_row()[0];
$pending_refunds = $conn->query("SELECT COUNT(*) FROM refund_requests WHERE student_id = $student_id AND status = 'pending'")->fetch_row()[0];
?>

<?php include 'header.php'; ?>

<body class="hold-transition sidebar-mini">
<div class="wrapper">

 
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="sidebar">
      <?php include 'sidebar.php'; ?>   
    </div>
  </aside>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <h1 class="m-0">Student Dashboard</h1>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <!-- Welcome Card -->
        <div class="row">
          <div class="col-12">
            <div class="card welcome-card">
              <div class="card-body">
                <h2>Hello, <?= htmlspecialchars($student['full_name'] ?? 'Student') ?> 👋</h2>
                <p class="lead">Matric No: <strong><?= htmlspecialchars($student['matric_no'] ?? '') ?></strong></p>
              </div>
            </div>
          </div>
        </div>

        <div class="row">

          <!-- My Room Card -->
          <div class="col-lg-4 col-12">
            <div class="small-box bg-info">
              <div class="inner">
                <h3><?= $allocation ? htmlspecialchars($allocation['room_number']) : 'Not Allocated' ?></h3>
                <p>My Current Room</p>
              </div>
              <div class="icon">
                <i class="fas fa-bed"></i>
              </div>
              <?php if ($allocation): ?>
                <a href="my-room.php" class="small-box-footer">View Details <i class="fas fa-arrow-circle-right"></i></a>
              <?php else: ?>
                <a href="#" class="small-box-footer" onclick="alert('No room allocated yet. Please make payment.')">Get Allocated <i class="fas fa-arrow-circle-right"></i></a>
              <?php endif; ?>
            </div>
          </div>

          <!-- Quick Stats -->
          <div class="col-lg-4 col-12">
            <div class="small-box bg-warning">
              <div class="inner">
                <h3><?= $pending_complaints ?></h3>
                <p>Pending Complaints</p>
              </div>
              <div class="icon">
                <i class="fas fa-comments"></i>
              </div>
              <a href="complaints.php" class="small-box-footer">Manage <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>

          <div class="col-lg-4 col-12">
            <div class="small-box bg-danger">
              <div class="inner">
                <h3><?= $pending_maintenance + $pending_refunds ?></h3>
                <p>Pending Requests</p>
              </div>
              <div class="icon">
                <i class="fas fa-tools"></i>
              </div>
              <a href="#" class="small-box-footer">View All <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>
        </div>

        <!-- Quick Action Cards -->
        <div class="row">
          <div class="col-md-3">
            <div class="card">
              <div class="card-body text-center">
                <i class="fas fa-comments fa-3x text-primary mb-3"></i>
                <h5>Make Complaint</h5>
                <a href="complaints.php" class="btn btn-primary btn-sm">Go Now</a>
              </div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="card">
              <div class="card-body text-center">
                <i class="fas fa-wrench fa-3x text-warning mb-3"></i>
                <h5>Maintenance Request</h5>
                <a href="maintenance.php" class="btn btn-warning btn-sm">Go Now</a>
              </div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="card">
              <div class="card-body text-center">
                <i class="fas fa-money-bill-wave fa-3x text-danger mb-3"></i>
                <h5>Request Refund</h5>
                <a href="refund.php" class="btn btn-danger btn-sm">Go Now</a>
              </div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="card">
              <div class="card-body text-center">
                <i class="fas fa-exchange-alt fa-3x text-info mb-3"></i>
                <h5>Change Room</h5>
                <a href="room-change.php" class="btn btn-info btn-sm">Go Now</a>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>

  <!-- Footer -->
  <footer class="main-footer">
    <strong>Dormitory Management System</strong> &copy; <?= date('Y') ?>
  </footer>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>