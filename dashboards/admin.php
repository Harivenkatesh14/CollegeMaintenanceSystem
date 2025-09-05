<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../db.php';

// Count unassigned maintenance requests
$newRequestCount = 0;
$countResult = $conn->query("SELECT COUNT(*) as count FROM maintenance_requests WHERE assigned_worker IS NULL");
if ($countResult && $row = $countResult->fetch_assoc()) {
    $newRequestCount = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background: #eef2f7;
            margin: 0;
            padding: 0;
        }

        .navbar {
            background-color: #004080;
            color: white;
            padding: 12px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .navbar .logo img {
            height: 40px;
        }

        .navbar .right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .navbar .right .admin-name {
            font-weight: bold;
        }

        .navbar .logout-btn {
            background-color: #dc3545;
            color: white;
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
        }

        .navbar .logout-btn:hover {
            background-color: #bb2d3b;
        }

        h2 {
            text-align: center;
            margin-top: 20px;
            color: #333;
        }

        .dashboard {
            max-width: 600px;
            margin: 40px auto;
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .card-wrapper {
            position: relative;
        }

        .card {
            background: white;
            padding: 30px 20px;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            text-align: center;
            position: relative;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.2);
        }

        .card h3 {
            color: #004080;
            font-size: 24px;
            margin-bottom: 10px;
            position: relative;
        }

        .card p {
            color: #666;
            font-size: 16px;
        }

        .badge {
            position: absolute;
            top: -18px;
            left: 50%;
            transform: translateX(-50%);
            background-color: red;
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 16px;
            font-weight: bold;
            z-index: 5;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
        }

        .footer {
            text-align: center;
            padding: 20px;
            color: #888;
            font-size: 14px;
            margin-top: 50px;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <div class="logo">
        <img src="assets/college_logo.png" alt="Logo" onerror="this.style.display='none'">
        <span>Dr. Sivanthi Aditanar College of Engineering</span>
    </div>
    <div class="right">
        <span class="admin-name"><?php echo $_SESSION['user']['name']; ?> (Admin)</span>
        <a class="logout-btn" href="../logout.php">Logout</a>
    </div>
</div>

<h2>Welcome to Admin Dashboard</h2>

<div class="dashboard">
    <div class="card-wrapper">
        <div class="card" onclick="location.href='new_requests.php'">
            <?php if ($newRequestCount > 0): ?>
                <div class="badge"><?php echo $newRequestCount; ?> New</div>
            <?php endif; ?>
            <h3>📥 New Requests</h3>
            <p>View and assign new maintenance requests.</p>
        </div>
    </div>

    <div class="card" onclick="location.href='request_history.php'">
        <h3>📊 Requests Management</h3>
        <p>View completed, pending, and not completed requests.</p>
    </div>

    <div class="card" onclick="location.href='manage_users.php'">
        <h3>👤 User Management</h3>
        <p>Add, edit, and delete users from the system.</p>
    </div>

    <div class="card" onclick="location.href='workers_management.php'">
        <h3>🛠️ Worker Management</h3>
        <p>Manage worker details and availability.</p>
    </div>
</div>

<div class="footer">
    &copy; <?php echo date('Y'); ?> Maintenance Dashboard. All rights reserved.
</div>

</body>
</html>
