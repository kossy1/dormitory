<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}
include '../config/db.php';

$student_id = $_SESSION['student_id'];
$success = $error = '';

// Get current room
$current = $conn->query("
    SELECT a.room_id, r.room_number, r.block 
    FROM allocations a JOIN rooms r ON a.room_id = r.id 
    WHERE a.student_id = $student_id AND a.status = 'active'
    LIMIT 1
")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason']);
    $requested_room_id = !empty($_POST['requested_room_id']) ? (int)$_POST['requested_room_id'] : null;

    if (empty($reason)) {
        $error = "Please provide a reason.";
    } else if (!$current) {
        $error = "You don't have any allocated room.";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO room_change_requests 
            (student_id, current_room_id, requested_room_id, reason, status) 
            VALUES (?, ?, ?, ?, 'pending')
        ");
        $stmt->bind_param("iiis", $student_id, $current['room_id'], $requested_room_id, $reason);
        if ($stmt->execute()) {
            $success = "Room change request submitted successfully. Admin will review it.";
        } else {
            $error = "Failed to submit request.";
        }
    }
}

// Available rooms for selection
$available = $conn->query("SELECT id, room_number, block FROM rooms WHERE status = 'available' ORDER BY room_number")->fetch_all(MYSQLI_ASSOC);
?>

<?php include 'header.php'; ?>

<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <!-- Navbar + Sidebar -->
    <!-- Sidebar -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="sidebar">
      <?php include 'sidebar.php'; ?>   <!-- We'll create this next if you want -->
    </div>
  </aside>

  <div class="content-wrapper">
    <div class="content-header"><h1>Request Room Change</h1></div>

    <section class="content">
      <div class="container-fluid">
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <?php if ($current): ?>
        <div class="card card-info">
          <div class="card-header"><h3>Current Room</h3></div>
          <div class="card-body">
            <h4><?= htmlspecialchars($current['room_number']) ?> <?= $current['block'] ? '('.$current['block'].')' : '' ?></h4>
          </div>
        </div>

        <div class="card card-primary">
          <div class="card-header"><h3>Submit Room Change Request</h3></div>
          <div class="card-body">
            <form method="POST">
              <div class="form-group">
                <label>Reason for Change</label>
                <textarea name="reason" class="form-control" rows="5" required placeholder="e.g. Roommate issues, Health reasons, Closer to lecture hall..."></textarea>
              </div>

              <div class="form-group">
                <label>Preferred Room (optional)</label>
                <select name="requested_room_id" class="form-control">
                  <option value="">Any available room</option>
                  <?php foreach ($available as $r): ?>
                    <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['room_number']) ?> (<?= htmlspecialchars($r['block'] ?? 'N/A') ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>

              <button type="submit" class="btn btn-primary">Submit Request</button>
            </form>
          </div>
        </div>
        <?php else: ?>
        <div class="alert alert-warning">You must have an allocated room before requesting a change.</div>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
</body>
</html>