<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include '../config/db.php';

$success = $error = '';

// Update complaint status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $admin_notes = trim($_POST['admin_notes'] ?? '');

    $stmt = $conn->prepare("UPDATE complaints SET status = ?, admin_notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $admin_notes, $id);
    if ($stmt->execute()) {
        $success = "Complaint #$id updated successfully.";
    } else {
        $error = "Failed to update complaint.";
    }
}

// Fetch all complaints
$complaints = $conn->query("
    SELECT c.*, s.full_name, s.matric_no 
    FROM complaints c 
    JOIN students s ON c.student_id = s.id 
    ORDER BY c.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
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
        <h1>Manage Complaints</h1>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <div class="card">
          <div class="card-header">
            <h3 class="card-title">All Student Complaints</h3>
          </div>
          <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Student</th>
                  <th>Matric No</th>
                  <th>Subject</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($complaints as $c): ?>
                <tr>
                  <td><?= date('d M Y H:i', strtotime($c['created_at'])) ?></td>
                  <td><?= htmlspecialchars($c['full_name']) ?></td>
                  <td><?= htmlspecialchars($c['matric_no']) ?></td>
                  <td><?= htmlspecialchars($c['subject']) ?></td>
                  <td>
                    <span class="badge bg-<?= $c['status']==='pending' ? 'warning' : 'success' ?>">
                      <?= ucfirst($c['status']) ?>
                    </span>
                  </td>
                  <td>
                    <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modal<?= $c['id'] ?>">
                      Update
                    </button>
                  </td>
                </tr>

                <!-- Update Modal -->
                <div class="modal fade" id="modal<?= $c['id'] ?>">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h4>Update Complaint #<?= $c['id'] ?></h4>
                      </div>
                      <form method="POST">
                        <div class="modal-body">
                          <input type="hidden" name="id" value="<?= $c['id'] ?>">
                          <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                              <option value="pending" <?= $c['status']=='pending'?'selected':'' ?>>Pending</option>
                              <option value="resolved" <?= $c['status']=='resolved'?'selected':'' ?>>Resolved</option>
                            </select>
                          </div>
                          <div class="form-group">
                            <label>Admin Notes / Resolution</label>
                            <textarea name="admin_notes" class="form-control" rows="4"><?= htmlspecialchars($c['admin_notes'] ?? '') ?></textarea>
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                          <button type="submit" name="update" class="btn btn-primary">Save Changes</button>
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