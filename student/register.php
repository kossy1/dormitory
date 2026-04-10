<?php
session_start();
include '../config/db.php';

// Fetch faculties
$faculties = $conn->query("SELECT id, name FROM faculties ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matric_no     = trim($_POST['matric_no'] ?? '');
    $full_name     = trim($_POST['full_name'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $phone         = trim($_POST['phone'] ?? '');
    $gender        = $_POST['gender'] ?? '';
    $faculty_id    = (int)($_POST['faculty_id'] ?? 0);
    $department_id = (int)($_POST['department_id'] ?? 0);
    $level         = $_POST['level'] ?? '';
    $semester      = $_POST['semester'] ?? '';
    $password      = $_POST['password'] ?? '';
    $confirm_pass  = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($matric_no)) $errors[] = "Matric number is required.";
    if (empty($full_name)) $errors[] = "Full name is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if (empty($gender)) $errors[] = "Gender is required.";
    if ($faculty_id <= 0) $errors[] = "Please select a faculty.";
    if ($department_id <= 0) $errors[] = "Please select a department.";
    if (!in_array($level, ['100','200','300','400','500'])) $errors[] = "Invalid level.";
    if (!in_array($semester, ['1','2'])) $errors[] = "Invalid semester.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm_pass) $errors[] = "Passwords do not match.";

    // Check if matric or email already exists
    $check = $conn->prepare("SELECT id FROM students WHERE matric_no = ? OR email = ?");
    $check->bind_param("ss", $matric_no, $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $errors[] = "Matric number or email already registered.";
    }

    // Photo upload
    $photo_path = null;
    if (!empty($_FILES['photo']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed) || $_FILES['photo']['size'] > 2*1024*1024) {
            $errors[] = "Photo must be JPG/PNG and ≤ 2MB.";
        } else {
            $photo_path = 'uploads/' . $matric_no . '_' . time() . '.' . $ext;
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], '../' . $photo_path)) {
                $errors[] = "Failed to upload photo.";
            }
        }
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            INSERT INTO students 
            (matric_no, full_name, email, phone, gender, faculty_id, department_id, level, semester, photo, password, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        $stmt->bind_param("sssssiissss", $matric_no, $full_name, $email, $phone, $gender, $faculty_id, $department_id, $level, $semester, $photo_path, $hashed);

        if ($stmt->execute()) {
            $student_id = $conn->insert_id;
            $success = "Registration successful! Please login and make payment to get your room allocated automatically.";
            
            // IMPORTANT: Do NOT call allocateRoom() here
            // Allocation will happen only after successful payment in paystack-callback.php

            // Optional: Auto login after registration
            $_SESSION['student_id'] = $student_id;
            $_SESSION['full_name']  = $full_name;
            $_SESSION['matric_no']  = $matric_no;

            header("Location: dashboard.php");
            exit;
        } else {
            $errors[] = "Database error: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Registration</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <style>
    body { background: linear-gradient(rgba(0,123,255,0.1), rgba(0,123,255,0.05)); }
    .register-box { max-width: 950px; margin: 50px auto; }
  </style>
</head>
<body class="hold-transition register-page bg-light">
<div class="register-box">
  <div class="card card-outline card-primary">
    <div class="card-header text-center">
      <h2><b>Student Registration</b></h2>
    </div>
    <div class="card-body">

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
              <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label>Matric Number <span class="text-danger">*</span></label>
              <input type="text" name="matric_no" class="form-control" required placeholder="e.g. CSC/2023/1234">
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label>Full Name <span class="text-danger">*</span></label>
              <input type="text" name="full_name" class="form-control" required>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label>Email <span class="text-danger">*</span></label>
              <input type="email" name="email" class="form-control" required>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label>Phone Number</label>
              <input type="tel" name="phone" class="form-control">
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label>Gender <span class="text-danger">*</span></label>
              <select name="gender" class="form-select" required>
                <option value="">-- Select --</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label>Passport Photo (optional)</label>
              <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png">
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label>Faculty <span class="text-danger">*</span></label>
              <select name="faculty_id" id="faculty" class="form-select" required>
                <option value="">-- Select Faculty --</option>
                <?php foreach ($faculties as $f): ?>
                  <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label>Department <span class="text-danger">*</span></label>
              <select name="department_id" id="department" class="form-select" required>
                <option value="">-- Select Department --</option>
              </select>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label>Level <span class="text-danger">*</span></label>
              <select name="level" class="form-select" required>
                <option value="">-- Select --</option>
                <option value="100">ND1</option>
                <option value="200">ND2</option>
                <option value="300">HND1</option>
                <option value="400">HND2</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label>Current Semester <span class="text-danger">*</span></label>
              <select name="semester" class="form-select" required>
                <option value="1">FIRST YEAR</option>
                <option value="2">SECOND YEAR</option>
              </select>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label>Password <span class="text-danger">*</span></label>
              <input type="password" name="password" class="form-control" required minlength="6">
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label>Confirm Password <span class="text-danger">*</span></label>
              <input type="password" name="confirm_password" class="form-control" required>
            </div>
          </div>
        </div>

        <div class="d-grid mt-4">
          <button type="submit" class="btn btn-primary btn-lg">Register</button>
        </div>

        <p class="mt-3 text-center">
          Already have an account? <a href="login.php">Login here</a>
        </p>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Photo preview
document.querySelector('input[name="photo"]').addEventListener('change', function(e) {
  const file = e.target.files[0];
  if (file) {
    const reader = new FileReader();
    reader.onload = function(ev) {
      const preview = document.createElement('img');
      preview.src = ev.target.result;
      preview.style.maxWidth = '180px';
      preview.style.marginTop = '10px';
      preview.style.borderRadius = '8px';
      e.target.parentNode.appendChild(preview);
    };
    reader.readAsDataURL(file);
  }
});

// Cascading Faculty → Department
const facultySelect = document.getElementById('faculty');
const deptSelect = document.getElementById('department');

facultySelect.addEventListener('change', function() {
  const fid = this.value;
  deptSelect.innerHTML = '<option value="">Loading...</option>';

  if (!fid) {
    deptSelect.innerHTML = '<option value="">-- Select Department --</option>';
    return;
  }

  fetch(`get_departments.php?faculty_id=${fid}`)
    .then(res => res.json())
    .then(data => {
      deptSelect.innerHTML = '<option value="">-- Select Department --</option>';
      data.forEach(d => {
        const opt = document.createElement('option');
        opt.value = d.id;
        opt.textContent = d.name;
        deptSelect.appendChild(opt);
      });
    })
    .catch(() => {
      deptSelect.innerHTML = '<option value="">Error loading departments</option>';
    });
});
</script>
</body>
</html>