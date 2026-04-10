<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include '../config/db.php';

$student_id = (int)($_GET['id'] ?? 0);
$success = $error = $errors = [];

if ($student_id <= 0) {
    header("Location: students.php");
    exit;
}

$student = $conn->query("SELECT * FROM students WHERE id = $student_id")->fetch_assoc();
if (!$student) {
    header("Location: students.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $status    = $_POST['status'] ?? 'active';

    // Validation
    if (empty($full_name)) {
        $errors['full_name'] = "Full name is required.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Valid email address is required.";
    }
    if (!in_array($status, ['active', 'suspended'])) {
        $errors['status'] = "Invalid status.";
    }

    // Check if email already exists for another student
    if (empty($errors['email'])) {
        $check = $conn->prepare("SELECT id FROM students WHERE email = ? AND id != ?");
        $check->bind_param("si", $email, $student_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors['email'] = "This email is already used by another student.";
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("
            UPDATE students 
            SET full_name = ?, email = ?, phone = ?, status = ? 
            WHERE id = ?
        ");
        $stmt->bind_param("ssssi", $full_name, $email, $phone, $status, $student_id);

        if ($stmt->execute()) {
            $success = "Student information updated successfully!";
            $student = $conn->query("SELECT * FROM students WHERE id = $student_id")->fetch_assoc();
        } else {
            $error = "Failed to update student: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Student - Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
</head>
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
        <h1>Edit Student: <?= htmlspecialchars($student['matric_no']) ?></h1>
      </div>
    </div>
    <section class="content">
      <div class="container-fluid">
        <div class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">Update Student Details</h3>
          </div>
          <div class="card-body">
            <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
            <form method="POST">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Matric Number</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($student['matric_no']) ?>" disabled>
                  </div>
                  <div class="form-group">
                    <label>Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" 
                           value="<?= htmlspecialchars($student['full_name']) ?>" required>
                    <?php if (isset($errors['full_name'])): ?>
                      <div class="invalid-feedback"><?= $errors['full_name'] ?></div>
                    <?php endif; ?>
                  </div>
                  <div class="form-group">
                    <label>Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                           value="<?= htmlspecialchars($student['email']) ?>" required>
                    <?php if (isset($errors['email'])): ?>
                      <div class="invalid-feedback"><?= $errors['email'] ?></div>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($student['phone'] ?? '') ?>">
                  </div>
                  <div class="form-group">
                    <label>Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-control <?= isset($errors['status']) ? 'is-invalid' : '' ?>" required>
                      <option value="active" <?= $student['status']=='active'?'selected':'' ?>>Active</option>
                      <option value="suspended" <?= $student['status']=='suspended'?'selected':'' ?>>Suspended</option>
                    </select>
                    <?php if (isset($errors['status'])): ?>
                      <div class="invalid-feedback"><?= $errors['status'] ?></div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-lg">Update Student</button>
                <a href="students.php" class="btn btn-secondary btn-lg">Cancel</a>
              </div>
            </form>
          </div>
        </div>
      </div>
    </section>
  </div>
<?php include 'footer.php'; ?>