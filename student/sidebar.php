<!-- student/sidebar.php - Responsive Mobile Sidebar -->
<div class="user-panel mt-3 pb-3 mb-3 d-flex">
  <div class="image">
    <?php 
    $photo = $student['photo'] ?? '';
    if ($photo && file_exists('../'.$photo)): ?>
      <img src="../<?= htmlspecialchars($photo) ?>" class="img-circle elevation-2" alt="Profile" style="width:38px; height:38px; object-fit:cover;">
    <?php endif; ?>
  </div>
  <div class="info">
    <a href="profile.php" class="d-block"><?= htmlspecialchars($student['full_name'] ?? 'Student') ?></a>
    <small class="text-muted"><?= htmlspecialchars($student['matric_no'] ?? '') ?></small>
  </div>
</div>

<nav class="mt-2">
  <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">

    <li class="nav-item">
      <a href="dashboard.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
        <i class="nav-icon fas fa-tachometer-alt"></i>
        <p>Dashboard</p>
      </a>
    </li>

    <li class="nav-item">
      <a href="my-room.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'my-room.php' ? 'active' : '' ?>">
        <i class="nav-icon fas fa-bed"></i>
        <p>My Room</p>
      </a>
    </li>

    <li class="nav-item">
      <a href="profile.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : '' ?>">
        <i class="nav-icon fas fa-user"></i>
        <p>My Profile</p>
      </a>
    </li>

    <!-- Requests Group -->
    <li class="nav-item has-treeview">
      <a href="#" class="nav-link">
        <i class="nav-icon fas fa-clipboard-list"></i>
        <p>
          Requests
          <i class="right fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview">
        <li class="nav-item">
          <a href="complaints.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'complaints.php' ? 'active' : '' ?>">
            <i class="far fa-circle nav-icon"></i>
            <p>Complaints</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="maintenance.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'maintenance.php' ? 'active' : '' ?>">
            <i class="far fa-circle nav-icon"></i>
            <p>Maintenance</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="refund.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'refund.php' ? 'active' : '' ?>">
            <i class="far fa-circle nav-icon"></i>
            <p>Refund</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="room-change.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'room-change.php' ? 'active' : '' ?>">
            <i class="far fa-circle nav-icon"></i>
            <p>Room Change</p>
          </a>
        </li>
      </ul>
    </li>

    <li class="nav-item mt-4">
      <a href="logout.php" class="nav-link text-danger">
        <i class="nav-icon fas fa-sign-out-alt"></i>
        <p>Logout</p>
      </a>
    </li>
  </ul>
</nav>