<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

include '../config/db.php';
include_once '../config/functions.php';

$student_id = $_SESSION['student_id'];
$student = $conn->query("SELECT * FROM students WHERE id = $student_id")->fetch_assoc();

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? $student['full_name']);
    $phone = trim($_POST['phone'] ?? $student['phone']);

    // Photo upload
    $photo_path = $student['photo'];
    if (!empty($_FILES['photo']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 2097152) { // 2MB
            $photo_path = "uploads/" . $student['matric_no'] . "_" . time() . "." . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], "../" . $photo_path)) {
                // Delete old photo if exists
                if ($student['photo'] && file_exists("../" . $student['photo'])) {
                    unlink("../" . $student['photo']);
                }
            } else {
                $error = "Failed to upload photo.";
            }
        } else {
            $error = "Invalid photo. Only JPG/PNG under 2MB allowed.";
        }
    }

    // Password change
    $password_sql = "";
    if (!empty($_POST['new_password'])) {
        $current_pass = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'];
        $confirm_pass = $_POST['confirm_password'];

        if (password_verify($current_pass, $student['password'])) {
            if ($new_pass === $confirm_pass && strlen($new_pass) >= 6) {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $password_sql = ", password = '$hashed'";
            } else {
                $error = "New passwords do not match or are too short.";
            }
        } else {
            $error = "Current password is incorrect.";
        }
    }

    if (empty($error)) {
        $query = "UPDATE students SET full_name = ?, phone = ?, photo = ? $password_sql WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssi", $full_name, $phone, $photo_path, $student_id);

        if ($stmt->execute()) {
            $success = "Profile updated successfully!";
            // Refresh data
            $student = $conn->query("SELECT * FROM students WHERE id = $student_id")->fetch_assoc();
        } else {
            $error = "Update failed.";
        }
    }
}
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
      <h1>My Profile</h1>
    </div>

    <section class="content">
      <div class="container-fluid">

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <div class="card card-primary">
          <div class="card-header"><h3>Update Profile</h3></div>
          <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Matric Number</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($student['matric_no']) ?>" disabled>
                  </div>
                  <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($student['full_name']) ?>" required>
                  </div>
                  <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($student['phone'] ?? '') ?>">
                  </div>
                </div>

                <div class="col-md-6">
                  <div class="form-group">
                    <label>Current Photo</label><br>
                    <?php if ($student['photo']): ?>
                      <img src="../<?= htmlspecialchars($student['photo']) ?>" alt="Profile" style="max-width:200px; border-radius:8px;">
                    <?php endif; ?>
                  </div>
                  <div class="form-group">
                    <label>New Photo (optional)</label>
                    <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png">
                  </div>
                </div>
              </div>

              <hr>
              <h5>Change Password (optional)</h5>
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" class="form-control">
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" class="form-control" minlength="6">
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control">
                  </div>
                </div>
              </div>

              <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </section>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>