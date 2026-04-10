<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include '../config/db.php';

$room_id = (int)($_GET['id'] ?? 0);
$success = $error = $errors = [];

if ($room_id <= 0) {
    header("Location: rooms.php");
    exit;
}

// Fetch current room data
$room = $conn->query("SELECT * FROM rooms WHERE id = $room_id")->fetch_assoc();
if (!$room) {
    header("Location: rooms.php");
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_number = trim($_POST['room_number'] ?? '');
    $block       = trim($_POST['block'] ?? '');
    $capacity    = (int)($_POST['capacity'] ?? 0);
    $gender      = $_POST['gender'] ?? '';
    $price       = (float)($_POST['price'] ?? 0);
    $status      = $_POST['status'] ?? '';

    // Validation
    if (empty($room_number)) {
        $errors['room_number'] = "Room number is required.";
    }
    if ($capacity < 1) {
        $errors['capacity'] = "Capacity must be at least 1.";
    }
    if (!in_array($gender, ['Male', 'Female', 'Mixed'])) {
        $errors['gender'] = "Please select a valid gender option.";
    }
    if ($price <= 0) {
        $errors['price'] = "Price must be greater than 0.";
    }
    if (!in_array($status, ['available', 'occupied', 'maintenance'])) {
        $errors['status'] = "Invalid status selected.";
    }

    // Check if room number already exists (excluding current room)
    if (empty($errors['room_number'])) {
        $check = $conn->prepare("SELECT id FROM rooms WHERE room_number = ? AND id != ?");
        $check->bind_param("si", $room_number, $room_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors['room_number'] = "This room number already exists.";
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("
            UPDATE rooms 
            SET room_number = ?, block = ?, capacity = ?, gender = ?, price = ?, status = ? 
            WHERE id = ?
        ");
        $stmt->bind_param("ssisdsi", $room_number, $block, $capacity, $gender, $price, $status, $room_id);

        if ($stmt->execute()) {
            $success = "Room updated successfully!";
            // Refresh data
            $room = $conn->query("SELECT * FROM rooms WHERE id = $room_id")->fetch_assoc();
        } else {
            $error = "Failed to update room: " . $conn->error;
        }
    }
}
?>

<?php include 'header.php'; ?>
<body class="hold-transition sidebar-mini">
     <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="sidebar">
      <?php include 'sidebar.php'; ?>
    </div>
  </aside>
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <h1>Edit Room #<?= htmlspecialchars($room['room_number']) ?></h1>
      </div>
    </div>
    <section class="content">
      <div class="container-fluid">
        <div class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">Update Room Information</h3>
          </div>
          <div class="card-body">

            <?php if ($success): ?>
              <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
              <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Room Number <span class="text-danger">*</span></label>
                    <input type="text" name="room_number" class="form-control <?= isset($errors['room_number']) ? 'is-invalid' : '' ?>" 
                           value="<?= htmlspecialchars($room['room_number']) ?>" required>
                    <?php if (isset($errors['room_number'])): ?>
                      <div class="invalid-feedback"><?= $errors['room_number'] ?></div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label>Block / Wing</label>
                    <input type="text" name="block" class="form-control" 
                           value="<?= htmlspecialchars($room['block'] ?? '') ?>">
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label>Capacity <span class="text-danger">*</span></label>
                    <input type="number" name="capacity" class="form-control <?= isset($errors['capacity']) ? 'is-invalid' : '' ?>" 
                           value="<?= $room['capacity'] ?>" min="1" required>
                    <?php if (isset($errors['capacity'])): ?>
                      <div class="invalid-feedback"><?= $errors['capacity'] ?></div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Gender <span class="text-danger">*</span></label>
                    <select name="gender" class="form-control <?= isset($errors['gender']) ? 'is-invalid' : '' ?>" required>
                      <option value="Male"   <?= $room['gender']=='Male'?'selected':'' ?>>Male Only</option>
                      <option value="Female" <?= $room['gender']=='Female'?'selected':'' ?>>Female Only</option>
                      <option value="Mixed"  <?= $room['gender']=='Mixed'?'selected':'' ?>>Mixed</option>
                    </select>
                    <?php if (isset($errors['gender'])): ?>
                      <div class="invalid-feedback"><?= $errors['gender'] ?></div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label>Price (₦) <span class="text-danger">*</span></label>
                    <input type="number" name="price" class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>" 
                           step="0.01" value="<?= $room['price'] ?>" required>
                    <?php if (isset($errors['price'])): ?>
                      <div class="invalid-feedback"><?= $errors['price'] ?></div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label>Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-control <?= isset($errors['status']) ? 'is-invalid' : '' ?>" required>
                      <option value="available"  <?= $room['status']=='available'?'selected':'' ?>>Available</option>
                      <option value="occupied"   <?= $room['status']=='occupied'?'selected':'' ?>>Occupied</option>
                      <option value="maintenance"<?= $room['status']=='maintenance'?'selected':'' ?>>Maintenance</option>
                    </select>
                    <?php if (isset($errors['status'])): ?>
                      <div class="invalid-feedback"><?= $errors['status'] ?></div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-lg">Update Room</button>
                <a href="rooms.php" class="btn btn-secondary btn-lg">Cancel</a>
              </div>
            </form>
          </div>
        </div>
      </div>
    </section>
  </div>

<?php include 'footer.php'; ?>