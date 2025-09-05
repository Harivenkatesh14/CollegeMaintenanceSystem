<?php
session_start();

// Ensure the user is logged in
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['user_id'])) {
    header("Location: login.php");
    exit;
}

include '../db.php';

$user_id = $_SESSION['user']['user_id'];
$user_name = $_SESSION['user']['name'];


// Count statistics
$count_all = $conn->query("SELECT COUNT(*) as total FROM maintenance_requests WHERE user_id = $user_id")->fetch_assoc()['total'];
$count_pending = $conn->query("SELECT COUNT(*) as total FROM maintenance_requests WHERE user_id = $user_id AND status='Pending'")->fetch_assoc()['total'];
$count_completed = $conn->query("SELECT COUNT(*) as total FROM maintenance_requests WHERE user_id = $user_id AND status='Completed'")->fetch_assoc()['total'];
$count_not_completed = $conn->query("SELECT COUNT(*) as total FROM maintenance_requests WHERE user_id = $user_id AND status='Not Completed'")->fetch_assoc()['total'];

$result = $conn->query("SELECT * FROM maintenance_requests WHERE user_id = $user_id ORDER BY request_id DESC");


$sql = "SELECT * FROM maintenance_requests WHERE user_id = $user_id ORDER BY created_at DESC";
$result = $conn->query($sql);
if (!$result) {
    die("Error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="user_style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg sticky-top shadow-sm py-2" style="background: linear-gradient(135deg, #1d3557, #457b9d); width:100%; margin:0; padding:0; border:none;">
    <div class="container-fluid px-4 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <img src="assets/college_logo.png" alt="Logo" width="40" height="40" class="me-2"> <!-- optional logo -->
            <span class="navbar-brand mb-0 h5 text-white fs-5 fw-semibold">Dr.Sivanthi Aditanar College Of Engineering</span>
            <span class="text-white small fw-light ms-2">| Maintenance System</span>
        </div>

        <div class="d-flex align-items-center gap-3">
            <span class="text-white me-3">
                <i class="fa fa-user-circle me-1"></i> <?php echo htmlspecialchars($user_name); ?>
            </span>
            <a class="btn btn-outline-light btn-sm" href="../logout.php">
                <i class="fa fa-sign-out-alt me-1"></i> Logout
            </a>
        </div>
    </div>
</nav>


<div class="offcanvas offcanvas-start" tabindex="-1" id="offcanvasMenu">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title">Menu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <ul class="nav flex-column">
            <li class="nav-item"><a class="nav-link" href="#">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="create_request.php">Create Request</a></li>
            <li class="nav-item"><a class="nav-link" href="../logout.php">Logout</a></li>
        </ul>
    </div>
</div>

<div class="container mt-4">
    <div class="bg-light rounded p-3 shadow-sm mb-4 text-center">
        <h4 class="mb-1 fw-bold text-primary">
            <i class="bi bi-tools"></i> Maintenance Request Dashboard
        </h4>
        <small class="text-muted">Welcome, <?php echo htmlspecialchars($user_name); ?> – View your recent requests</small>
    </div>

    <!-- Summary Cards -->
    <div class="row text-center mb-4">
        <div class="col-sm-6 col-md-3 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6>Total Requests</h6>
                    <h4 class="fw-bold text-primary"><?php echo $count_all; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6>Pending</h6>
                    <h4 class="fw-bold text-warning"><?php echo $count_pending; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6>Completed</h6>
                    <h4 class="fw-bold text-success"><?php echo $count_completed; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6>Not Completed</h6>
                    <h4 class="fw-bold text-danger"><?php echo $count_not_completed; ?></h4>
                </div>
            </div>
        </div>
    </div>


    <?php if ($result->num_rows > 0): ?>
        <div class="row">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card shadow-sm">
                        <?php if (!empty($row['file_upload'])): ?>
                            <img src="../uploads/<?php echo $row['file_upload']; ?>" class="card-img-top img-thumbnail" alt="Image">
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title">Request #<?php echo $row['request_id']; ?></h5>
                            <p class="card-text">
                                <strong>Dept:</strong> <?php echo $row['department']; ?><br>
                                <strong>Block:</strong> <?php echo $row['block']; ?><br>
                                <strong>Work:</strong> <?php echo $row['work_type']; ?><br>
                                <strong>Date:</strong> <?php echo date('F j, Y', strtotime($row['assigned_date'])); ?><br>
                                <strong>Status:</strong>
                                <?php
                                $status = $row['status'];
                                $badge = ($status === 'Completed') ? 'success' : (($status === 'Not Completed') ? 'danger' : 'warning');
                                $icon = ($status === 'Completed') ? 'fa-check-circle' : (($status === 'Not Completed') ? 'fa-times-circle' : 'fa-hourglass-half');
                                ?>
                                <span class="badge bg-<?php echo $badge; ?>"><i class="fa <?php echo $icon; ?>"></i> <?php echo $status; ?></span>
                            </p>
                        </div>
                        <!-- Action Buttons -->
            <div class="card-footer bg-white border-top d-flex flex-wrap justify-content-start gap-2">
                <a href="request_pdf.php?id=<?php echo $row['request_id']; ?>" class="btn btn-sm btn-outline-primary">
                    <i class="fa fa-file-download me-1"></i> Download Request
                </a>

                <?php if ($row['status'] === 'Completed'): ?>
                    <a href="completion_report.php?id=<?php echo $row['request_id']; ?>" class="btn btn-sm btn-outline-success">
                        <i class="fa fa-file-alt me-1"></i> Completion Report
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endwhile; ?>

                    
        
        <div class="alert alert-info text-center">No maintenance requests found. <a href="create_request.php" class="alert-link">Create one now</a>.</div>
    <?php endif; ?>
</div>

<a href="create_request.php"
   class="btn shadow-lg position-fixed bottom-0 end-0 m-4 d-flex justify-content-center align-items-center"
   style="height: 52px; padding: 0 28px; font-size: 16px; font-weight: bold; color: white; border-radius: 12px;
          background: linear-gradient(135deg, #16a085, #2980b9); box-shadow: 0 10px 20px rgba(0,0,0,0.3);
          transition: all 0.3s ease; animation: pulse 2s infinite;">
   <span style="margin-right: 8px; font-size: 20px;"></span>+ New Request
</a>

<!-- Inline keyframes style (you can insert at the bottom of your page) -->
<style>
@keyframes pulse {
  0%   { transform: scale(1); }
  50%  { transform: scale(1.05); }
  100% { transform: scale(1); }
}
</style>




<footer class="text-center text-muted mt-5 mb-3">
    &copy; <?php echo date('Y'); ?> Maintenance Portal. All rights reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
