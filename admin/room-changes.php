<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include '../config/db.php';

$success = $error = '';

// Handle approval / rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id = (int)$_POST['id'];
    $action = $_POST['action']; // approve or reject
    $admin_notes = trim($_POST['admin_notes'] ?? '');

    if ($action === 'approve') {
        // Get request details
        $req = $conn->query("SELECT * FROM room_change_requests WHERE id = $id")->fetch_assoc();
        if ($req && $req['requested_room_id']) {
            // Update old room to available
            $conn->query("UPDATE rooms SET status = 'available' WHERE id = {$req['current_room_id']}");
            // Update new room to occupied
            $conn->query("UPDATE rooms SET status = 'occupied' WHERE id = {$req['requested_room_id']}");
            
            // Update allocation
            $conn->query("UPDATE allocations SET room_id = {$req['requested_room_id']} 
                         WHERE student_id = {$req['student_id']} AND status = 'active'");
        }
        $new_status = 'approved';
    } else {
        $new_status = 'rejected';
    }

    $stmt = $conn->prepare("UPDATE room_change_requests SET status = ?, admin_notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $new_status, $admin_notes, $id);
    if ($stmt->execute()) {
        $success = "Room change request #$id has been " . $new_status . ".";
    } else {
        $error = "Failed to update request.";
    }
}

// Fetch all requests
$requests = $conn->query("
    SELECT rc.*, s.full_name, s.matric_no,
           curr.room_number as current_room,
           req.room_number as requested_room
    FROM room_change_requests rc
    JOIN students s ON rc.student_id = s.id
    LEFT JOIN rooms curr ON rc.current_room_id = curr.id
    LEFT JOIN rooms req ON rc.requested_room_id = req.id
    ORDER BY rc.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>

<?php include 'header.php'; ?>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <!-- Navbar + Sidebar -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="sidebar">
      <?php include 'sidebar.php'; ?>
    </div>
  </aside>
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <h1>Room Change Requests</h1>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <div class="card">
          <div class="card-header">
            <h3 class="card-title">All Room Change Requests</h3>
          </div>
          <div class="card-body table-responsive p-0">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Student</th>
                  <th>Current Room</th>
                  <th>Requested Room</th>
                  <th>Reason</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($requests as $rc): ?>
                <tr>
                  <td><?= date('d M Y H:i', strtotime($rc['created_at'])) ?></td>
                  <td><?= htmlspecialchars($rc['full_name']) ?> (<?= $rc['matric_no'] ?>)</td>
                  <td><?= htmlspecialchars($rc['current_room']) ?></td>
                  <td><?= htmlspecialchars($rc['requested_room'] ?? 'Any available') ?></td>
                  <td><?= htmlspecialchars(substr($rc['reason'], 0, 60)) ?>...</td>
                  <td>
                    <span class="badge bg-<?= $rc['status']=='pending'?'warning':($rc['status']=='approved'?'success':'danger') ?>">
                      <?= ucfirst($rc['status']) ?>
                    </span>
                  </td>
                  <td>
                    <?php if ($rc['status'] === 'pending'): ?>
                    <button class="btn btn-sm btn-success" data-toggle="modal" data-target="#changeModal<?= $rc['id'] ?>">Review</button>
                    <?php endif; ?>
                  </td>
                </tr>

                <!-- Review Modal -->
                <div class="modal fade" id="changeModal<?= $rc['id'] ?>">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <form method="POST">
                        <div class="modal-body">
                          <input type="hidden" name="id" value="<?= $rc['id'] ?>">
                          <div class="form-group">
                            <label>Action</label><br>
                            <button type="submit" name="action" value="approve" class="btn btn-success">Approve Request</button>
                            <button type="submit" name="action" value="reject" class="btn btn-danger">Reject Request</button>
                          </div>
                          <div class="form-group">
                            <label>Admin Notes</label>
                            <textarea name="admin_notes" class="form-control" rows="4" placeholder="Reason for decision..."></textarea>
                          </div>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>
  </div>
</div>

<?php include 'footer.php'; ?>