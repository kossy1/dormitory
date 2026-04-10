<?php
// index.php - Public landing page
session_start(); // optional - can check if already logged in and redirect
include 'config/db.php'; // optional if you want to show stats later
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Welcome to University Dormitory Management System</title>
  <link rel="stylesheet" href="assets/bootstrap/css/bootstrap.css">
  <link rel="stylesheet" href="assets/bootstrap/css/bootstrap.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    .carousel-item img {
      height: 85vh;
      object-fit: cover;
      filter: brightness(0.75);
    }
    .carousel-caption {
      background: rgba(0, 0, 0, 0.5);
      border-radius: 10px;
      padding: 1.5rem;
    }
    .hero-overlay {
      position: absolute;
      top: 0; left: 0; right: 0; bottom: 0;
      background: linear-gradient(to bottom, rgba(0,0,0,0.3), rgba(0,123,255,0.4));
    }
    .navbar {
      background: rgba(0, 40, 85, 0.85) !important;
      backdrop-filter: blur(5px);
    }
    footer {
      background: #0d1b2a;
      color: white;
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="#">
      <img src="assets/images/logo.png" alt="School Logo" width="45" class="me-2">
      <span>Dormitory MS</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="student/register.php">Register</a></li>
        <li class="nav-item"><a class="nav-link" href="student/login.php">Student Login</a></li>
        <li class="nav-item"><a class="nav-link" href="admin/login.php">Admin Login</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- Hero Carousel / Image Slider -->
<div id="dormCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000">
  <div class="carousel-inner">
    
    <div class="carousel-item active">
      <img src="assets/images/dorm1.jpg" class="d-block w-100" alt="Modern Hostel Room">
      <div class="carousel-caption d-none d-md-block">
        <h1 class="display-4 fw-bold">Comfortable & Secure Living</h1>
        <p class="lead">Well-furnished rooms, 24/7 security, high-speed WiFi</p>
        <a href="student/register.php" class="btn btn-primary btn-lg mt-3 px-5">Apply Now</a>
      </div>
    </div>

    <div class="carousel-item">
      <img src="assets/images/dorm2.jpg" class="d-block w-100" alt="Student Common Area">
      <div class="carousel-caption d-none d-md-block">
        <h1 class="display-4 fw-bold">Modern Facilities</h1>
        <p class="lead">Study lounges, laundry, kitchenettes, and recreation areas</p>
        <a href="student/register.php" class="btn btn-primary btn-lg mt-3 px-5">Get Started</a>
      </div>
    </div>

    <div class="carousel-item">
      <img src="assets/images/dorm3.jpg" class="d-block w-100" alt="Hostel Exterior">
      <div class="carousel-caption d-none d-md-block">
        <h1 class="display-4 fw-bold">Home Away From Home</h1>
        <p class="lead">Safe, affordable accommodation for university students</p>
        <a href="student/login.php" class="btn btn-outline-light btn-lg mt-3 px-5 me-3">Login</a>
        <a href="student/register.php" class="btn btn-primary btn-lg mt-3 px-5">Register</a>
      </div>
    </div>

    <!-- You can add more slides here -->

  </div>

  <!-- Controls -->
  <button class="carousel-control-prev" type="button" data-bs-target="#dormCarousel" data-bs-slide="prev">
    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
    <span class="visually-hidden">Previous</span>
  </button>
  <button class="carousel-control-next" type="button" data-bs-target="#dormCarousel" data-bs-slide="next">
    <span class="carousel-control-next-icon" aria-hidden="true"></span>
    <span class="visually-hidden">Next</span>
  </button>

  <!-- Indicators -->
  <div class="carousel-indicators">
    <button type="button" data-bs-target="#dormCarousel" data-bs-slide-to="0" class="active"></button>
    <button type="button" data-bs-target="#dormCarousel" data-bs-slide-to="1"></button>
    <button type="button" data-bs-target="#dormCarousel" data-bs-slide-to="2"></button>
  </div>
</div>

<!-- Optional Quick Info Section -->
<section class="py-5 bg-light">
  <div class="container">
    <div class="row text-center">
      <div class="col-md-4 mb-4">
        <i class="bi bi-building-fill fs-1 text-primary"></i>
        <h4 class="mt-3">Multiple Hostels</h4>
        <p>Boys, Girls & Mixed options available</p>
      </div>
      <div class="col-md-4 mb-4">
        <i class="bi bi-shield-lock-fill fs-1 text-primary"></i>
        <h4 class="mt-3">24/7 Security</h4>
        <p>CCTV, biometric access & wardens on duty</p>
      </div>
      <div class="col-md-4 mb-4">
        <i class="bi bi-currency-naira fs-1 text-primary"></i>
        <h4 class="mt-3">Easy Online Payment</h4>
        <p>Secure Paystack integration</p>
      </div>
    </div>
  </div>
</section>

<!-- Footer -->
<footer class="py-4 text-center">
  <div class="container">
    <p class="mb-1">&copy; <?= date('Y') ?> University Dormitory Management System</p>
    <p class="mb-0 text-muted">Designed with care for student comfort • Powered by Bootstrap 5</p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>