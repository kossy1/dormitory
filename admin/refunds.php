<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
include '../config/db.php';

$success = $error = '';

// Update refund status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $admin_notes = trim($_POST['admin_notes'] ?? '');

    $stmt = $conn->prepare("UPDATE refund_requests SET status = ?, admin_notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $admin_notes, $id);
    
    if ($stmt->execute()) {
        $success = "Refund request #$id has been updated.";
    } else {
        $error = "Failed to update refund request.";
    }
}

// Fetch all refund requests
$refunds = $conn->query("
    SELECT r.*, s.full_name, s.matric_no 
    FROM refund_requests r 
    JOIN students s ON r.student_id = s.id 
    ORDER BY r.created_at DESC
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
        <h1>Refund Requests</h1>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <div class="card">
          <div class="card-header">
            <h3 class="card-title">All Refund Requests</h3>
          </div>
          <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Student</th>
                  <th>Matric No</th>
                  <th>Amount (₦)</th>
                  <th>Reason</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($refunds as $r): ?>
                <tr>
                  <td><?= date('d M Y H:i', strtotime($r['created_at'])) ?></td>
                  <td><?= htmlspecialchars($r['full_name']) ?></td>
                  <td><?= htmlspecialchars($r['matric_no']) ?></td>
                  <td><strong>₦<?= number_format($r['amount'], 2) ?></strong></td>
                  <td><?= htmlspecialchars(substr($r['reason'], 0, 80)) ?>...</td>
                  <td>
                    <span class="badge bg-<?= $r['status']=='pending' ? 'warning' : ($r['status']=='approved' ? 'success' : 'danger') ?>">
                      <?= ucfirst($r['status']) ?>
                    </span>
                  </td>
                  <td>
                    <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#refundModal<?= $r['id'] ?>">
                      Update
                    </button>
                  </td>
                </tr>

                <!-- Modal -->
                <div class="modal fade" id="refundModal<?= $r['id'] ?>">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h4>Update Refund #<?= $r['id'] ?></h4>
                      </div>
                      <form method="POST">
                        <div class="modal-body">
                          <input type="hidden" name="id" value="<?= $r['id'] ?>">
                          <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                              <option value="pending"  <?= $r['status']=='pending'?'selected':'' ?>>Pending</option>
                              <option value="approved" <?= $r['status']=='approved'?'selected':'' ?>>Approved</option>
                              <option value="rejected" <?= $r['status']=='rejected'?'selected':'' ?>>Rejected</option>
                            </select>
                          </div>
                          <div class="form-group">
                            <label>Admin Notes / Reason</label>
                            <textarea name="admin_notes" class="form-control" rows="4"><?= htmlspecialchars($r['admin_notes'] ?? '') ?></textarea>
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