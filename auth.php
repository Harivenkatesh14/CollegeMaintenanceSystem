<?php
session_start();
include 'db.php';

$email = $_POST['email'];
$password = $_POST['password'];

// Check users table (Department Staff)
$sql = "SELECT * FROM users WHERE email='$email' AND password='$password'";
$result = $conn->query($sql);
if ($result->num_rows === 1) {
    $_SESSION['role'] = 'user';
    $_SESSION['user'] = $result->fetch_assoc();
    header("Location: dashboards/user.php");
    exit;
}

// Check admins table (Admin/Office Staff)
$sql = "SELECT * FROM admins WHERE email='$email' AND password='$password'";
$result = $conn->query($sql);
if ($result->num_rows === 1) {
    $_SESSION['role'] = 'admin';
    $_SESSION['user'] = $result->fetch_assoc();
    header("Location: dashboards/admin.php");
    exit;
}

// Check authorities table (Principal)
$sql = "SELECT * FROM authorities WHERE email='$email' AND password='$password'";
$result = $conn->query($sql);
if ($result->num_rows === 1) {
    $_SESSION['role'] = 'principal';
    $_SESSION['user'] = $result->fetch_assoc();
    header("Location: dashboards/principal.php");
    exit;
}

// ✅ Check workers table (Maintenance Workers)
$sql = "SELECT * FROM workers WHERE email='$email' AND password='$password'";
$result = $conn->query($sql);
if ($result->num_rows === 1) {
    $_SESSION['role'] = 'worker';
    $_SESSION['user'] = $result->fetch_assoc();
    header("Location: dashboards/worker_dashboard.php"); // adjust if needed
    exit;
}

// If no match found
echo "Invalid credentials!";
?>
