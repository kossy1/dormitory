<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include '../config/db.php';

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $admin_notes = trim($_POST['admin_notes'] ?? '');

    $stmt = $conn->prepare("UPDATE maintenance_requests SET status = ?, admin_notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $admin_notes, $id);
    if ($stmt->execute()) {
        $success = "Maintenance request #$id updated.";
    } else {
        $error = "Update failed.";
    }
}

$requests = $conn->query("
    SELECT m.*, s.full_name, s.matric_no, r.room_number 
    FROM maintenance_requests m 
    JOIN students s ON m.student_id = s.id 
    LEFT JOIN rooms r ON m.room_id = r.id 
    ORDER BY m.created_at DESC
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
      <h1>Maintenance Requests</h1>
    </div>
    <section class="content">
      <div class="container-fluid">
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">All Maintenance Requests</h3>
          </div>
          <div class="card-body table-responsive">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Student</th>
                  <th>Room</th>
                  <th>Issue Type</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($requests as $req): ?>
                <tr>
                  <td><?= date('d M Y H:i', strtotime($req['created_at'])) ?></td>
                  <td><?= htmlspecialchars($req['full_name']) ?></td>
                  <td><?= htmlspecialchars($req['room_number'] ?? 'N/A') ?></td>
                  <td><?= htmlspecialchars($req['issue_type']) ?></td>
                  <td>
                    <span class="badge bg-<?= $req['status']==='pending'?'warning':($req['status']==='in-progress'?'info':'success') ?>">
                      <?= ucfirst($req['status']) ?>
                    </span>
                  </td>
                  <td>
                    <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#mmodal<?= $req['id'] ?>">Update</button>
                  </td>
                </tr>

                <!-- Modal -->
                <div class="modal fade" id="mmodal<?= $req['id'] ?>">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <form method="POST">
                        <div class="modal-body">
                          <input type="hidden" name="id" value="<?= $req['id'] ?>">
                          <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                              <option value="pending" <?= $req['status']=='pending'?'selected':'' ?>>Pending</option>
                              <option value="in-progress" <?= $req['status']=='in-progress'?'selected':'' ?>>In Progress</option>
                              <option value="resolved" <?= $req['status']=='resolved'?'selected':'' ?>>Resolved</option>
                            </select>
                          </div>
                          <div class="form-group">
                            <label>Admin Notes</label>
                            <textarea name="admin_notes" class="form-control" rows="4"><?= htmlspecialchars($req['admin_notes'] ?? '') ?></textarea>
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                          <button type="submit" name="update" class="btn btn-primary">Save</button>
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