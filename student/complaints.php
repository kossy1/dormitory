<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}
include '../config/db.php';

$student_id = $_SESSION['student_id'];
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($subject) || empty($message)) {
        $error = "Subject and message are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO complaints (student_id, subject, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $student_id, $subject, $message);
        if ($stmt->execute()) {
            $success = "Your complaint has been submitted successfully. We will review it soon.";
        } else {
            $error = "Error submitting complaint: " . $conn->error;
        }
    }
}

// Optional: Show previous complaints
$complaints = $conn->query("SELECT * FROM complaints WHERE student_id = $student_id ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>

<?php include 'header.php'; ?>

<body class="hold-transition sidebar-mini">
<div class="wrapper">

  <!-- Navbar & Sidebar (copy from dashboard.php or create include) -->
    <!-- Sidebar -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="sidebar">
      <?php include 'sidebar.php'; ?>   <!-- We'll create this next if you want -->
    </div>
  </aside>
  <!-- For brevity, assuming you have header/sidebar include or copy here -->

  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <h1>Submit a Complaint</h1>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">New Complaint</h3>
          </div>
          <form method="POST">
            <div class="card-body">
              <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
              <?php endif; ?>
              <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
              <?php endif; ?>

              <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" class="form-control" required placeholder="e.g. Noisy roommate, Poor WiFi...">
              </div>
              <div class="form-group">
                <label>Details / Message</label>
                <textarea name="message" class="form-control" rows="6" required placeholder="Describe your issue in detail..."></textarea>
              </div>
            </div>
            <div class="card-footer">
              <button type="submit" class="btn btn-primary">Submit Complaint</button>
            </div>
          </form>
        </div>

        <?php if (!empty($complaints)): ?>
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">Your Previous Complaints</h3>
          </div>
          <div class="card-body table-responsive p-0">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Subject</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($complaints as $c): ?>
                <tr>
                  <td><?= date('d M Y H:i', strtotime($c['created_at'])) ?></td>
                  <td><?= htmlspecialchars($c['subject']) ?></td>
                  <td>
                    <span class="badge bg-<?= $c['status'] === 'pending' ? 'warning' : 'success' ?>">
                      <?= ucfirst($c['status']) ?>
                    </span>
                  </td>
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

  <!-- Footer -->
  <footer class="main-footer">
    <strong>Dormitory Management System</strong>
  </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
<?php if ($success): ?>
Swal.fire({ icon: 'success', title: 'Success', text: '<?= addslashes($success) ?>', timer: 4000 });
<?php endif; ?>
<?php if ($error): ?>
Swal.fire({ icon: 'error', title: 'Error', text: '<?= addslashes($error) ?>' });
<?php endif; ?>
</script>
</body>
</html>