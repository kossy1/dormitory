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

// Get current room
$current_room = $conn->query("
    SELECT r.id, r.room_number, r.block 
    FROM allocations a 
    JOIN rooms r ON a.room_id = r.id 
    WHERE a.student_id = $student_id AND a.status = 'active' 
    LIMIT 1
")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $issue_type = $_POST['issue_type'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $room_id = !empty($_POST['room_id']) ? (int)$_POST['room_id'] : null;

    if (empty($issue_type) || empty($description)) {
        $error = "Issue type and description are required.";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO maintenance_requests (student_id, room_id, issue_type, description, status)
            VALUES (?, ?, ?, ?, 'pending')
        ");
        $stmt->bind_param("iiss", $student_id, $room_id, $issue_type, $description);

        if ($stmt->execute()) {
            $success = "Maintenance request submitted successfully!";
        } else {
            $error = "Failed to submit request.";
        }
    }
}

// Fetch previous requests
$requests = $conn->query("
    SELECT * FROM maintenance_requests 
    WHERE student_id = $student_id 
    ORDER BY created_at DESC
")->fetch_all(MYSQLI_ASSOC);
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
    <div class="content-header">
      <h1>Maintenance Requests</h1>
    </div>

    <section class="content">
      <div class="container-fluid">

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <div class="card card-warning">
          <div class="card-header"><h3>Report Maintenance Issue</h3></div>
          <div class="card-body">
            <form method="POST">
              <div class="form-group">
                <label>Issue Type</label>
                <select name="issue_type" class="form-control" required>
                  <option value="">-- Select Issue --</option>
                  <option value="Plumbing">Plumbing</option>
                  <option value="Electrical">Electrical</option>
                  <option value="Furniture">Furniture</option>
                  <option value="Cleaning">Cleaning</option>
                  <option value="Others">Others</option>
                </select>
              </div>

              <div class="form-group">
                <label>Room (if applicable)</label>
                <select name="room_id" class="form-control">
                  <option value="">General Issue (Not room specific)</option>
                  <?php if ($current_room): ?>
                    <option value="<?= $current_room['id'] ?>" selected>
                      <?= htmlspecialchars($current_room['room_number']) ?> (<?= htmlspecialchars($current_room['block'] ?? '') ?>)
                    </option>
                  <?php endif; ?>
                </select>
              </div>

              <div class="form-group">
                <label>Detailed Description</label>
                <textarea name="description" class="form-control" rows="6" required placeholder="Describe the problem..."></textarea>
              </div>

              <button type="submit" class="btn btn-warning btn-lg">Submit Request</button>
            </form>
          </div>
        </div>

        <?php if (!empty($requests)): ?>
        <div class="card">
          <div class="card-header"><h3>My Previous Requests</h3></div>
          <div class="card-body table-responsive">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Issue Type</th>
                  <th>Room</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($requests as $req): ?>
                <tr>
                  <td><?= date('d M Y H:i', strtotime($req['created_at'])) ?></td>
                  <td><?= htmlspecialchars($req['issue_type']) ?></td>
                  <td><?= $req['room_id'] ? 'Room Specific' : 'General' ?></td>
                  <td>
                    <span class="badge bg-<?= $req['status'] === 'pending' ? 'warning' : ($req['status'] === 'in-progress' ? 'info' : 'success') ?>">
                      <?= ucfirst($req['status']) ?>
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
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>