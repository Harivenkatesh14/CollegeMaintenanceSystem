<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
include '../db.php';

// Updated query to fetch request + user info
$sql = "SELECT r.*, u.name AS user_name 
        FROM maintenance_requests r
        JOIN users u ON r.user_id = u.user_id
        WHERE r.assigned_worker IS NULL 
        ORDER BY r.created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>New Work Requests</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f7f9;
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
        }

        .navbar {
            background-color: #003366;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 20px;
            color: white;
        }

        .navbar .logo {
            display: flex;
            align-items: center;
        }

        .navbar .logo img {
            height: 40px;
            margin-right: 10px;
        }

        .navbar .logo span {
            font-size: 18px;
            font-weight: bold;
        }

        .navbar .right {
            font-size: 16px;
        }

        .navbar .right .logout-btn {
            color: #fff;
            text-decoration: underline;
            margin-left: 10px;
        }

        .welcome-msg {
            padding: 15px;
            font-size: 18px;
            text-align: center;
        }

        .card-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
            padding: 20px;
        }

        .request-card {
            width: 90%;
            background-color: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            border-left: 8px solid #007bff;
        }

        .request-card h5 {
            color: #333;
        }

        .assign-btn {
            background-color: #28a745;
            color: white;
            padding: 10px 16px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
        }

        .assign-btn:hover {
            background-color: #218838;
        }

        .request-image {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            margin-top: 10px;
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

<div class="welcome-msg">
    Welcome Admin: <?php echo $_SESSION['user']['name']; ?>
</div>

<div class="card-container">
    <?php
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "<div class='request-card'>";
            echo "<h5><strong>Department:</strong> {$row['department']}</h5>";
            echo "<p><strong>Block:</strong> {$row['block']}</p>";
            echo "<p><strong>Type:</strong> {$row['work_type']}</p>";
            echo "<p><strong>Location:</strong> {$row['location']}</p>";
            echo "<p><strong>Description:</strong> {$row['description']}</p>";
            echo "<p><strong>Requested By:</strong> " . htmlspecialchars($row['user_name']) . "</p>";
            echo "<p><strong>Date:</strong> " . date('d-m-Y', strtotime($row['created_at'])) . "</p>";

            if (!empty($row['file_upload'])) {
                $filePath = '../uploads/' . basename($row['file_upload']);
                echo "<img src='$filePath' alt='Uploaded Image' class='request-image'>";
            }

            echo "<div class='mt-3'>";
            echo "<a href='assign_worker.php?request_id={$row['request_id']}' class='assign-btn'>Assign Worker</a>";
            echo "</div>";
            echo "</div>";
        }
    } else {
        echo "<h4>No new requests available.</h4>";
    }
    ?>
</div>

</body>
</html>
