<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'principal') {
    header("Location: ../login.php");
    exit;
}
include '../db.php';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Principal Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f4f9;
            font-family: Arial, sans-serif;
        }
        .navbar {
            background-color: #6C63FF;
            padding: 10px 20px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .navbar .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .navbar img {
            height: 40px;
        }
        .navbar .right {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        .card {
            margin: 20px auto;
            padding: 20px;
            max-width: 1000px;
            box-shadow: 0 0 12px rgba(0,0,0,0.1);
        }
        .img-preview {
            max-width: 120px;
            border-radius: 8px;
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="logo">
        <img src="assets/college_logo.png" alt="Logo" onerror="this.style.display='none'">
        <span>Dr. Sivanthi Aditanar College of Engineering</span>
    </div>
    <div class="right">
        <span><?php echo $_SESSION['user']['name']; ?> (Principal)</span>
        <a class="btn btn-light btn-sm" href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">
    <h2 class="text-center my-4">Welcome Principal</h2>

<?php
$sql = "SELECT * FROM maintenance_requests ORDER BY created_at DESC";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $status = strtolower(trim($row['status']));
        $showReport = ($status === 'completed');
        $showReason = ($status === 'not completed');

        // Deadline alert check logic
        if (!empty($row['assigned_worker']) && !empty($row['deadline']) && $status === 'pending') {
            $today = date('Y-m-d');
            if ($row['deadline'] == $today) {
                // Send alert mail
                require '../libraries/PHPMailer/src/PHPMailer.php';
                require '../libraries/PHPMailer/src/SMTP.php';
                require '../libraries/PHPMailer/src/Exception.php';

                $mail = new PHPMailer\PHPMailer\PHPMailer();
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'your_email@gmail.com'; // change to your email
                $mail->Password = 'your_app_password';
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('your_email@gmail.com', 'Maintenance Alert');
                $mail->addAddress('principal_email@example.com'); // principal email here
                $mail->Subject = "ALERT: Deadline reached for Request ID: {$row['request_id']}";
                $mail->Body = "The maintenance request #{$row['request_id']} has reached its deadline ({$row['deadline']}) and is still not completed.";

                @$mail->send(); // use @ to suppress repeated send errors
            }
        }
?>

    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Request ID: <?php echo $row['request_id']; ?></h5>
            <p><strong>Department:</strong> <?php echo $row['department']; ?></p>
            <p><strong>Block:</strong> <?php echo $row['block']; ?></p>
            <p><strong>Work Type:</strong> <?php echo $row['work_type']; ?></p>
            <p><strong>Description:</strong> <?php echo $row['description']; ?></p>
            <?php if (!empty($row['assigned_worker'])): ?>
                <p><strong>Assigned Worker:</strong> <?php echo $row['assigned_worker']; ?></p>
                <p><strong>Contact:</strong> <?php echo $row['worker_contact']; ?></p>
                <p><strong>Deadline:</strong> <?php echo $row['deadline']; ?></p>
            <?php endif; ?>
            <p><strong>Status:</strong> <span class="badge bg-<?php echo $status === 'completed' ? 'success' : ($status === 'not completed' ? 'danger' : 'secondary'); ?>"><?php echo ucfirst($status); ?></span></p>
            <?php if (!empty($row['file_upload'])): ?>
                <p><strong>Request Image:</strong><br><img class="img-preview" src="../uploads/<?php echo $row['file_upload']; ?>" alt="Request Image"></p>
            <?php endif; ?>
            <?php if ($showReason): ?>
                <p class="text-danger"><strong>Reason for Incompletion:</strong> <?php echo $row['reason']; ?></p>
            <?php endif; ?>
            <?php if ($showReport): ?>
                <a href="download_single_pdf.php?request_id=<?php echo $row['request_id']; ?>" target="_blank" class="btn btn-primary mt-2">Download Completion Report</a>
            <?php endif; ?>
        </div>
    </div>

<?php
    }
} else {
    echo "<p class='text-center text-danger'>No Requests Found.</p>";
}
?>
</div>

</body>
</html>
