<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include '../config/db.php';

$search = trim($_GET['search'] ?? '');
$success = $error = '';

// Handle suspend / reactivate
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action === 'suspend') {
        $conn->query("UPDATE students SET status = 'suspended' WHERE id = $id");
        $success = "Student has been suspended.";
    } elseif ($action === 'reactivate') {
        $conn->query("UPDATE students SET status = 'active' WHERE id = $id");
        $success = "Student has been reactivated.";
    }
}

// Handle Add New Student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $matric_no   = trim($_POST['matric_no']);
    $full_name   = trim($_POST['full_name']);
    $email       = trim($_POST['email']);
    $phone       = trim($_POST['phone'] ?? '');
    $gender      = $_POST['gender'];
    $faculty_id  = (int)$_POST['faculty_id'];
    $department_id = (int)$_POST['department_id'];
    $level       = $_POST['level'];
    $semester    = $_POST['semester'];

    // Basic validation
    if (empty($matric_no) || empty($full_name) || empty($email) || empty($gender) || $faculty_id <= 0 || $department_id <= 0) {
        $error = "Please fill all required fields.";
    } else {
        // Check if matric or email already exists
        $check = $conn->prepare("SELECT id FROM students WHERE matric_no = ? OR email = ?");
        $check->bind_param("ss", $matric_no, $email);
        $check->execute();
        
        if ($check->get_result()->num_rows > 0) {
            $error = "Matric number or email already exists.";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO students 
                (matric_no, full_name, email, phone, gender, faculty_id, department_id, level, semester, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
            ");
            $stmt->bind_param("sssssiiis", $matric_no, $full_name, $email, $phone, $gender, $faculty_id, $department_id, $level, $semester);

            if ($stmt->execute()) {
                $success = "New student added successfully!";
            } else {
                $error = "Failed to add student: " . $conn->error;
            }
        }
    }
}

// Search query
$where = $search ? "WHERE s.matric_no LIKE ? OR s.full_name LIKE ? OR s.email LIKE ?" : "";
$stmt = $conn->prepare("
    SELECT s.*, f.name AS faculty_name, d.name AS department_name 
    FROM students s 
    LEFT JOIN faculties f ON s.faculty_id = f.id 
    LEFT JOIN departments d ON s.department_id = d.id 
    $where 
    ORDER BY s.matric_no ASC
");

if ($search) {
    $like = "%$search%";
    $stmt->bind_param("sss", $like, $like, $like);
}
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch faculties and departments for modal dropdown
$faculties = $conn->query("SELECT id, name FROM faculties ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>

<?php include 'header.php'; ?>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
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
            <h1 class="m-0">Manage Students</h1>
          </div>
          <div class="col-sm-6 text-right">
            <button class="btn btn-success" data-toggle="modal" data-target="#addStudentModal">
              <i class="fa fa-plus"></i> Add New Student
            </button>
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

        <!-- Search -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">All Students (<?= count($students) ?>)</h3>
            <div class="card-tools">
              <form method="GET" class="form-inline">
                <div class="input-group" style="width: 350px;">
                  <input type="text" name="search" class="form-control" 
                         placeholder="Search by matric, name or email" 
                         value="<?= htmlspecialchars($search) ?>">
                  <div class="input-group-append">
                    <button type="submit" class="btn btn-default">
                      <i class="fa fa-search"></i>
                    </button>
                  </div>
                </div>
              </form>
            </div>
          </div>

          <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap">
              <thead>
                <tr>
                  <th>Matric No</th>
                  <th>Full Name</th>
                  <th>Faculty</th>
                  <th>Department</th>
                  <th>Level</th>
                  <th>Gender</th>
                  <th>Status</th>
                  <th width="140">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($students)): ?>
                <tr><td colspan="8" class="text-center py-5">No students found.</td></tr>
                <?php else: ?>
                  <?php foreach ($students as $s): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars($s['matric_no']) ?></strong></td>
                    <td><?= htmlspecialchars($s['full_name']) ?></td>
                    <td><?= htmlspecialchars($s['faculty_name'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($s['department_name'] ?? '-') ?></td>
                    <td><?= $s['level'] ?> Level</td>
                    <td><?= $s['gender'] ?></td>
                    <td>
                      <span class="badge bg-<?= $s['status'] === 'active' ? 'success' : 'danger' ?>">
                        <?= ucfirst($s['status']) ?>
                      </span>
                    </td>
                    <td>
                      <a href="edit_student.php?id=<?= $s['id'] ?>" class="btn btn-xs btn-warning">
                        <i class="fa fa-edit"></i> Edit
                      </a>
                      <?php if ($s['status'] === 'active'): ?>
                        <a href="?action=suspend&id=<?= $s['id'] ?>" 
                           class="btn btn-xs btn-danger"
                           onclick="return confirm('Suspend this student?')">Suspend</a>
                      <?php else: ?>
                        <a href="?action=reactivate&id=<?= $s['id'] ?>" 
                           class="btn btn-xs btn-success">Reactivate</a>
                      <?php endif; ?>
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

  <!-- Add New Student Modal -->
  <div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h4 class="modal-title">Add New Student</h4>
          <button type="button" class="close" data-dismiss="modal">×</button>
        </div>
        <form method="POST">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label>Matric Number <span class="text-danger">*</span></label>
                  <input type="text" name="matric_no" class="form-control" required placeholder="e.g. CSC/2023/0456">
                </div>
                <div class="form-group">
                  <label>Full Name <span class="text-danger">*</span></label>
                  <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="form-group">
                  <label>Email <span class="text-danger">*</span></label>
                  <input type="email" name="email" class="form-control" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Phone Number</label>
                  <input type="text" name="phone" class="form-control">
                </div>
                <div class="form-group">
                  <label>Gender <span class="text-danger">*</span></label>
                  <select name="gender" class="form-control" required>
                    <option value="">-- Select --</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Faculty <span class="text-danger">*</span></label>
                  <select name="faculty_id" id="faculty" class="form-control" required>
                    <option value="">-- Select Faculty --</option>
                    <?php foreach ($faculties as $f): ?>
                      <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group">
                  <label>Department <span class="text-danger">*</span></label>
                  <select name="department_id" id="department" class="form-control" required>
                    <option value="">-- Select Department --</option>
                  </select>
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label>Level <span class="text-danger">*</span></label>
                  <select name="level" class="form-control" required>
                    <option value="">-- Select --</option>
                    <option value="100">ND1</option>
                    <option value="200">ND2</option>
                    <option value="300">HND1</option>
                    <option value="400">HND2</option>
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Semester <span class="text-danger">*</span></label>
                  <select name="semester" class="form-control" required>
                    <option value="1">FIRST YEAR</option>
                    <option value="2">SECOND YEAR</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            <button type="submit" name="add_student" class="btn btn-primary">Add Student</button>
          </div>
        </form>
      </div>
    </div>
  </div>

 <?php include 'footer.php'; ?>

<!-- Cascading Faculty → Department -->
<script>
$(document).ready(function() {
  $('#faculty').change(function() {
    const facultyId = $(this).val();
    const deptSelect = $('#department');
    
    deptSelect.html('<option value="">Loading departments...</option>');

    if (!facultyId) {
      deptSelect.html('<option value="">-- Select Department --</option>');
      return;
    }

    $.get('get_departments.php', { faculty_id: facultyId }, function(data) {
      deptSelect.html('<option value="">-- Select Department --</option>');
      $.each(data, function(i, dept) {
        deptSelect.append(`<option value="${dept.id}">${dept.name}</option>`);
      });
    }, 'json');
  });
});
</script>
</body>
</html>