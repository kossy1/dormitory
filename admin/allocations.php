<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include '../config/db.php';

$success = $error = '';
$semester_filter = $_GET['semester'] ?? '';

// Handle de-allocation (optional but useful)
if (isset($_GET['deallocate']) && is_numeric($_GET['deallocate'])) {
    $alloc_id = (int)$_GET['deallocate'];
    
    // Get room_id before deleting allocation
    $alloc = $conn->query("SELECT room_id FROM allocations WHERE id = $alloc_id")->fetch_assoc();
    
    if ($alloc) {
        // Free up the room
        $conn->query("UPDATE rooms SET status = 'available' WHERE id = {$alloc['room_id']}");
        
        // Delete or mark as expired
        $conn->query("DELETE FROM allocations WHERE id = $alloc_id");
        
        $success = "Allocation removed and room freed successfully.";
    }
}

// Fetch allocations with student and room details
$query = "
    SELECT a.id, a.semester, a.allocation_date, a.status,
           s.id as student_id, s.full_name, s.matric_no, s.gender,
           r.room_number, r.block, r.price
    FROM allocations a
    JOIN students s ON a.student_id = s.id
    JOIN rooms r ON a.room_id = r.id
";

if ($semester_filter) {
    $query .= " WHERE a.semester = '" . $conn->real_escape_string($semester_filter) . "'";
}

$query .= " ORDER BY a.allocation_date DESC";

$allocations = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
?>

<?php include 'header.php'; ?>
<body class="hold-transition sidebar-mini">
<div class="wrapper">

  <!-- Navbar + Sidebar (copy from admin/index.php) -->
   <aside class="main-sidebar sidebar-dark-primary elevation-4">
   
    <div class="sidebar">
      <?php include 'sidebar.php'; ?>
    </div>
  </aside>


  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Room Allocations</h1>
          </div>
          <div class="col-sm-6 text-right">
            <a href="allocate-room.php" class="btn btn-primary">
              <i class="fa fa-plus"></i> Manual Allocation
            </a>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <?php if ($success): ?>
          <div class="alert alert-success alert-dismissible"><?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
          <div class="alert alert-danger alert-dismissible"><?= $error ?></div>
        <?php endif; ?>

        <!-- Filter -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">All Room Allocations</h3>
            <div class="card-tools">
              <form method="GET" class="form-inline">
                <select name="semester" class="form-control mr-2" onchange="this.form.submit()">
                  <option value="">All Semesters</option>
                  <option value="1" <?= $semester_filter=='1'?'selected':'' ?>>First Semester</option>
                  <option value="2" <?= $semester_filter=='2'?'selected':'' ?>>Second Semester</option>
                </select>
              </form>
            </div>
          </div>

          <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap">
              <thead>
                <tr>
                  <th>Allocation Date</th>
                  <th>Student Name</th>
                  <th>Matric No</th>
                  <th>Gender</th>
                  <th>Room Number</th>
                  <th>Block</th>
                  <th>Semester</th>
                  <th>Price (₦)</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($allocations)): ?>
                <tr>
                  <td colspan="9" class="text-center py-4">No allocations found.</td>
                </tr>
                <?php else: ?>
                  <?php foreach ($allocations as $a): ?>
                  <tr>
                    <td><?= date('d M Y', strtotime($a['allocation_date'])) ?></td>
                    <td><?= htmlspecialchars($a['full_name']) ?></td>
                    <td><strong><?= htmlspecialchars($a['matric_no']) ?></strong></td>
                    <td><?= $a['gender'] ?></td>
                    <td><?= htmlspecialchars($a['room_number']) ?></td>
                    <td><?= htmlspecialchars($a['block'] ?? '-') ?></td>
                    <td>
                      <span class="badge badge-info">Semester <?= $a['semester'] ?></span>
                    </td>
                    <td>₦<?= number_format($a['price'], 2) ?></td>
                    <td>
                      <a href="?deallocate=<?= $a['id'] ?>" 
                         class="btn btn-sm btn-danger"
                         onclick="return confirm('Are you sure you want to deallocate this room?')">
                        Deallocate
                      </a>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>
  </div>

<?php include 'footer.php'; ?>