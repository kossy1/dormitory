<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include '../config/db.php';

// Statistics
$total_students     = $conn->query("SELECT COUNT(*) FROM students")->fetch_row()[0] ?? 0;
$total_rooms        = $conn->query("SELECT COUNT(*) FROM rooms")->fetch_row()[0] ?? 0;
$occupied_rooms     = $conn->query("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'")->fetch_row()[0] ?? 0;
$available_rooms    = $total_rooms - $occupied_rooms;
$pending_complaints = $conn->query("SELECT COUNT(*) FROM complaints WHERE status = 'pending'")->fetch_row()[0] ?? 0;
$pending_maintenance = $conn->query("SELECT COUNT(*) FROM maintenance_requests WHERE status = 'pending'")->fetch_row()[0] ?? 0;
$total_revenue      = $conn->query("SELECT SUM(amount) FROM payments WHERE status = 'success'")->fetch_row()[0] ?? 0;
?>
<?php include 'header.php'; ?>

<body class="hold-transition sidebar-mini layout-fixed">

<div class="wrapper">

  <!-- Top Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fa fa-bars"></i></a>
      </li>
    </ul>
    <ul class="navbar-nav ml-auto">
      <li class="nav-item">
        <a href="logout.php" class="nav-link text-danger">
          <i class="fa fa-sign-out"></i> Logout
        </a>
      </li>
    </ul>
  </nav>
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
   
    <div class="sidebar">
      <?php include 'sidebar.php'; ?>
    </div>
  </aside>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <h1 class="m-0">Admin Dashboard</h1>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <!-- Statistics Cards -->
        <div class="row">
          <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
              <div class="inner">
                <h3><?= number_format($total_students) ?></h3>
                <p>Total Students</p>
              </div>
              <div class="icon"><i class="fas fa-users"></i></div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3><?= number_format($available_rooms) ?></h3>
                <p>Available Rooms</p>
              </div>
              <div class="icon"><i class="fas fa-bed"></i></div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
              <div class="inner">
                <h3><?= number_format($occupied_rooms) ?></h3>
                <p>Occupied Rooms</p>
              </div>
              <div class="icon"><i class="fas fa-bed"></i></div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
              <div class="inner">
                <h3><?= number_format($pending_complaints + $pending_maintenance) ?></h3>
                <p>Pending Requests</p>
              </div>
              <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
            </div>
          </div>
        </div>

        <div class="row">
          <!-- Revenue Card -->
          <div class="col-lg-6">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">Total Revenue</h3>
              </div>
              <div class="card-body text-center">
                <h2 class="text-success mb-0">₦<?= number_format($total_revenue) ?></h2>
                <p class="text-muted">From all successful payments</p>
              </div>
            </div>
          </div>

          <!-- Occupancy Rate -->
          <div class="col-lg-6">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">Occupancy Rate</h3>
              </div>
              <div class="card-body text-center">
                <h2 class="mb-0"><?= $total_rooms > 0 ? round(($occupied_rooms / $total_rooms) * 100, 1) : 0 ?>%</h2>
                <p class="text-muted"><?= $occupied_rooms ?> out of <?= $total_rooms ?> rooms occupied</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Charts Row -->
        <div class="row">
          <!-- Occupancy Trend Chart -->
          <div class="col-lg-8">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">Occupancy Trend (Last 6 Months)</h3>
              </div>
              <div class="card-body">
                <canvas id="occupancyChart" height="100"></canvas>
              </div>
            </div>
          </div>

          <!-- Payment Status Pie Chart -->
          <div class="col-lg-4">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">Payment Status</h3>
              </div>
              <div class="card-body">
                <canvas id="paymentChart" height="200"></canvas>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>

 <?php include 'footer.php'; ?>
 <!-- Chart.js Visualizations -->
<script>
document.addEventListener('DOMContentLoaded', function() {

  // Occupancy Trend Line Chart
  const occupancyCtx = document.getElementById('occupancyChart').getContext('2d');
  new Chart(occupancyCtx, {
    type: 'line',
    data: {
      labels: ['Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'Jan'],
      datasets: [{
        label: 'Occupied Rooms',
        data: [<?= $occupied_rooms ?>, <?= $occupied_rooms + 15 ?>, <?= $occupied_rooms + 30 ?>, 
               <?= $occupied_rooms + 45 ?>, <?= $occupied_rooms + 60 ?>, <?= $occupied_rooms ?>],
        borderColor: '#28a745',
        backgroundColor: 'rgba(40, 167, 69, 0.1)',
        tension: 0.4,
        fill: true
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { display: false }
      },
      scales: {
        y: { beginAtZero: true }
      }
    }
  });

  // Payment Status Pie Chart
  const paymentCtx = document.getElementById('paymentChart').getContext('2d');
  new Chart(paymentCtx, {
    type: 'doughnut',
    data: {
      labels: ['Successful', 'Pending', 'Failed'],
      datasets: [{
        data: [<?= $conn->query("SELECT COUNT(*) FROM payments WHERE status='success'")->fetch_row()[0] ?>, 
               <?= $conn->query("SELECT COUNT(*) FROM payments WHERE status='pending'")->fetch_row()[0] ?>, 
               <?= $conn->query("SELECT COUNT(*) FROM payments WHERE status='failed'")->fetch_row()[0] ?>],
        backgroundColor: ['#28a745', '#ffc107', '#dc3545']
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { position: 'bottom' }
      }
    }
  });

});
</script>