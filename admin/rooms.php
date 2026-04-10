<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include '../config/db.php';

$success = $error = '';

// Add new room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_room'])) {
    $room_number = trim($_POST['room_number']);
    $block       = trim($_POST['block'] ?? '');
    $capacity    = (int)$_POST['capacity'];
    $gender      = $_POST['gender'];
    $price       = (float)$_POST['price'];

    $stmt = $conn->prepare("
        INSERT INTO rooms (room_number, block, capacity, gender, price, status) 
        VALUES (?, ?, ?, ?, ?, 'available')
    ");
    $stmt->bind_param("ssisd", $room_number, $block, $capacity, $gender, $price);

    if ($stmt->execute()) {
        $success = "New room added successfully!";
    } else {
        $error = "Failed to add room: " . $conn->error;
    }
}

// Delete room (via POST for security)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_room'])) {
    $room_id = (int)$_POST['room_id'];

    // Check if room is occupied
    $check = $conn->query("SELECT status FROM rooms WHERE id = $room_id")->fetch_assoc();

    if ($check && $check['status'] === 'occupied') {
        $error = "Cannot delete an occupied room. Please deallocate first.";
    } else {
        if ($conn->query("DELETE FROM rooms WHERE id = $room_id")) {
            $success = "Room deleted successfully.";
        } else {
            $error = "Failed to delete room.";
        }
    }
}

$rooms = $conn->query("SELECT * FROM rooms ORDER BY room_number ASC")->fetch_all(MYSQLI_ASSOC);
?>

<?php include 'header.php'; ?>
<body class="hold-transition sidebar-mini layout-fixed">

<a href="index.php" class="brand-link">
      <span class="brand-text font-weight-light">Dormitory MS</span>
    </a>

     <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="sidebar">
      <?php include 'sidebar.php'; ?>
    </div>
  </aside>
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <h1>Manage Rooms</h1>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <!-- Add New Room Form -->
        <div class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">Add New Room</h3>
          </div>
          <div class="card-body">
            <form method="POST">
              <div class="row">
                <div class="col-md-3">
                  <div class="form-group">
                    <label>Room Number <span class="text-danger">*</span></label>
                    <input type="text" name="room_number" class="form-control" required placeholder="A101">
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label>Block / Wing</label>
                    <input type="text" name="block" class="form-control" placeholder="Block A">
                  </div>
                </div>
                <div class="col-md-2">
                  <div class="form-group">
                    <label>Capacity <span class="text-danger">*</span></label>
                    <input type="number" name="capacity" class="form-control" value="2" min="1" required>
                  </div>
                </div>
                <div class="col-md-2">
                  <div class="form-group">
                    <label>Gender <span class="text-danger">*</span></label>
                    <select name="gender" class="form-control" required>
                      <option value="Male">Male Only</option>
                      <option value="Female">Female Only</option>
                      <option value="Mixed">Mixed</option>
                    </select>
                  </div>
                </div>
                <div class="col-md-2">
                  <div class="form-group">
                    <label>Price (₦) <span class="text-danger">*</span></label>
                    <input type="number" name="price" class="form-control" step="0.01" required>
                  </div>
                </div>
              </div>
              <button type="submit" name="add_room" class="btn btn-primary">Add Room</button>
            </form>
          </div>
        </div>

        <!-- Rooms Table -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">All Rooms (<?= count($rooms) ?>)</h3>
          </div>
          <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap">
              <thead>
                <tr>
                  <th>Room Number</th>
                  <th>Block</th>
                  <th>Capacity</th>
                  <th>Gender</th>
                  <th>Price (₦)</th>
                  <th>Status</th>
                  <th width="150">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rooms as $room): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($room['room_number']) ?></strong></td>
                  <td><?= htmlspecialchars($room['block'] ?? '-') ?></td>
                  <td><?= $room['capacity'] ?></td>
                  <td><?= $room['gender'] ?></td>
                  <td>₦<?= number_format($room['price'], 2) ?></td>
                  <td>
                    <span class="badge bg-<?= $room['status'] === 'available' ? 'success' : ($room['status'] === 'occupied' ? 'warning' : 'danger') ?>">
                      <?= ucfirst($room['status']) ?>
                    </span>
                  </td>
                  <td>
                    <a href="edit_room.php?id=<?= $room['id'] ?>" class="btn btn-xs btn-info">Edit</a>
                    <button type="button" class="btn btn-xs btn-danger" 
                            data-toggle="modal" 
                            data-target="#deleteModal<?= $room['id'] ?>">
                      Delete
                    </button>
                  </td>
                </tr>

                <!-- Delete Confirmation Modal -->
                <div class="modal fade" id="deleteModal<?= $room['id'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h4 class="modal-title text-danger">Confirm Delete</h4>
                        <button type="button" class="close" data-dismiss="modal">×</button>
                      </div>
                      <div class="modal-body">
                        <p>Are you sure you want to delete <strong>Room <?= htmlspecialchars($room['room_number']) ?></strong>?</p>
                        <p class="text-danger"><strong>This action cannot be undone.</strong></p>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <form method="POST" style="display:inline;">
                          <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                          <button type="submit" name="delete_room" class="btn btn-danger">Yes, Delete Room</button>
                        </form>
                      </div>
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

<?php include 'footer.php'; ?>