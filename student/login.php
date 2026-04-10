<?php session_start(); include '../config/db.php'; 
include '../config/db.php';

$error = '';
session_regenerate_id(true); // security
$_SESSION['last_activity'] = time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matric_no = trim($_POST['matric_no'] ?? '');
    $password  = $_POST['password'] ?? '';

    echo "<pre>DEBUG - Form received:\n";
    echo "Matric: " . htmlspecialchars($matric_no) . "\n";
    echo "Password entered (not hashed): [hidden]\n";
    echo "</pre>";

    if (empty($matric_no) || empty($password)) {
        $error = "Matric number and password are required.";
    } else {
        $stmt = $conn->prepare("SELECT id, full_name, password FROM students WHERE matric_no = ?");
        $stmt->bind_param("s", $matric_no);
        $stmt->execute();
        $result = $stmt->get_result();

        echo "<pre>DEBUG - Query executed. Rows found: " . $result->num_rows . "</pre>";

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            echo "<pre>DEBUG - User found:\n";
            echo "ID: " . $user['id'] . "\n";
            echo "Name: " . htmlspecialchars($user['full_name']) . "\n";
            echo "</pre>";

            if (password_verify($password, $user['password'])) {
                // SUCCESS - set session
                $_SESSION['student_id']   = $user['id'];
                $_SESSION['full_name']    = $user['full_name'];
                $_SESSION['matric_no']    = $matric_no;

                echo "<pre>DEBUG - Login SUCCESS! Session set:\n";
                print_r($_SESSION);
                echo "</pre>";

                // IMPORTANT: redirect AFTER session is set
                header("Location: dashboard.php");
                exit;   // ← must have this
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "No account found with that matric number.";
        }
    }
}

if (isset($_SESSION['student_id'])) {
    echo "<div style='background:lightgreen; padding:15px;'>Already logged in as " . htmlspecialchars($_SESSION['full_name']) . " → <a href='dashboard.php'>Go to dashboard</a></div>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - Dormitory MS</title>
    <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.css">
     <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <style>
        .login-page { background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('../assets/images/dorm1.jpg') no-repeat center center; background-size: cover; }
    </style>
</head>
<body class="hold-transition login-page">
<div class="login-box" style="width: 900px;">
    <div class="row">
        <!-- Left: Login Form -->
        <div class="col-md-6">
            <div class="card card-outline card-primary">
                <div class="card-header text-center">
                    <h2>Student Login</h2>
                </div>
                <div class="card-body">
                    <form action="login.php" method="POST">
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" name="matric_no" placeholder="Matric Number" required>
                        </div>
                        <div class="input-group mb-3">
                            <input type="password" class="form-control" name="password" placeholder="Password" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Login</button>
                         <a href="../index.php" class="btn btn-outline-dark btn-lg mt-3 px-5 me-3">Back To Homepage</a>
                    </form>
                </div>
            </div>
        </div>
        <!-- Right: School Logo -->
        <div class="col-md-6 d-flex align-items-center justify-content-center bg-white">
            <img src="../assets/images/logo.png" alt="School Logo" class="img-fluid" style="max-height: 300px;">
        </div>
    </div>
</div>
</body>
</html>