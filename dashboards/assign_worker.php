<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../db.php';
require '../libraries/PHPMailer/src/PHPMailer.php';
require '../libraries/PHPMailer/src/SMTP.php';
require '../libraries/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message_status = "";
$showReassignmentNote = false;

// POST: Assigning worker
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = $_POST['request_id'];
    $worker = $_POST['worker'];
    $deadline = $_POST['deadline'];
    $contact = $_POST['worker_contact'];
    $email = $_POST['worker_email'];

    // Check if a worker is already assigned
    $checkStmt = $conn->prepare("SELECT assigned_worker FROM maintenance_requests WHERE request_id = ?");
    $checkStmt->bind_param("i", $request_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    $row = $checkResult->fetch_assoc();
    $existingWorker = $row['assigned_worker'];

    if (is_null($existingWorker) || trim($existingWorker) === '') {
        // New assignment
        $stmt = $conn->prepare("UPDATE maintenance_requests 
                                SET assigned_worker = ?, 
                                    worker_name = ?, 
                                    worker_contact = ?, 
                                    assigned_date = NOW(), 
                                    deadline = ?, 
                                    status = 'Pending' 
                                WHERE request_id = ?");
        $stmt->bind_param("ssssi", $worker, $worker, $contact, $deadline, $request_id);
        $stmt->execute();

        $message_status = "✅ Worker assigned successfully.";
    } else {
        // Reassignment
        $stmt = $conn->prepare("UPDATE maintenance_requests 
                                SET assigned_worker = ?, 
                                    worker_name = ?, 
                                    worker_contact = ?, 
                                    assigned_date = NOW(), 
                                    deadline = ?, 
                                    status = 'Reassigned', 
                                    admin_approval = NULL, 
                                    admin_reply = NULL,
                                    worker_update = NULL,
                                    worker_not_completion_reply = NULL
                                WHERE request_id = ?");
        $stmt->bind_param("ssssi", $worker, $worker, $contact, $deadline, $request_id);
        $stmt->execute();

        $message_status = "🔁 Worker reassigned and status reset to Reassigned.";
    }

    // Fetch file for mail
    $file_path = '';
    $fetchFile = $conn->prepare("SELECT file_upload FROM maintenance_requests WHERE request_id = ?");
    $fetchFile->bind_param("i", $request_id);
    $fetchFile->execute();
    $fileResult = $fetchFile->get_result();
    if ($fileResult && $fileResult->num_rows > 0) {
        $row = $fileResult->fetch_assoc();
        if (!empty($row['file_upload'])) {
            $file_path = '../uploads/' . $row['file_upload'];
        }
    }

    // Send email
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'harivenkat1433@gmail.com';
        $mail->Password = 'xenljyyqhjblonsv';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('harivenkat1433@gmail.com', 'College Maintenance');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Maintenance Task Assigned';
        $mail->Body = "
            <h3>Maintenance Task</h3>
            <p><strong>Request ID:</strong> $request_id</p>
            <p><strong>Deadline:</strong> $deadline</p>
            <p>You have been assigned a maintenance task. Kindly complete it on time.</p>
        ";

        if (!empty($file_path) && file_exists($file_path)) {
            $mail->addAttachment($file_path);
        }

        $mail->send();
        $message_status .= " 📧 Email sent!";
    } catch (Exception $e) {
        $message_status .= " ⚠️ Email failed: {$mail->ErrorInfo}";
    }
}

// Validate and fetch request ID
if (!isset($_GET['request_id']) && !isset($_POST['request_id'])) {
    echo "Invalid request.";
    exit;
}
$request_id = $_GET['request_id'] ?? $_POST['request_id'];

// Only show reassignment UI note if loading via GET and a worker is already assigned
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $uiCheckStmt = $conn->prepare("SELECT assigned_worker FROM maintenance_requests WHERE request_id = ?");
    $uiCheckStmt->bind_param("i", $request_id);
    $uiCheckStmt->execute();
    $uiResult = $uiCheckStmt->get_result();
    $assignedAlready = $uiResult->fetch_assoc()['assigned_worker'];
    $showReassignmentNote = !(is_null($assignedAlready) || trim($assignedAlready) === '');
}

// Load workers
$workerList = [];
$workerQuery = $conn->query("SELECT name, contact, email FROM workers");
while ($row = $workerQuery->fetch_assoc()) {
    $workerList[] = $row;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Assign Worker</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background-color: #eef1f5;
            margin: 0; padding: 0;
        }
        .navbar {
            background-color: #003366;
            color: white;
            padding: 15px 30px;
            display: flex; justify-content: space-between; align-items: center;
        }
        .navbar .logo { display: flex; align-items: center; }
        .navbar img { height: 45px; margin-right: 10px; }
        .navbar .right { font-size: 15px; }
        .logout-btn {
            color: white;
            background-color: #d9534f;
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 4px;
            margin-left: 10px;
        }

        .container {
            margin-top: 50px;
            display: flex;
            justify-content: center;
        }

        form {
            background-color: white;
            padding: 40px 30px;
            border-radius: 12px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #003366;
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-top: 15px;
            font-size: 15px;
            font-weight: 600;
            color: #333;
        }

        input[type="text"],
        input[type="date"],
        select {
            width: 100%;
            padding: 10px 12px;
            margin-top: 5px;
            font-size: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #f9f9f9;
        }

        input[type="submit"] {
            margin-top: 25px;
            width: 100%;
            padding: 12px;
            background-color: #28a745;
            color: white;
            font-size: 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        input[type="submit"]:hover {
            background-color: #218838;
        }

        .message-box {
            margin: 20px auto;
            width: 450px;
            padding: 12px;
            font-weight: bold;
            text-align: center;
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 6px;
        }

        .error-box {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .reassign-note {
            margin-top: -10px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #c0392b;
            font-weight: bold;
            text-align: center;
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
        <?= htmlspecialchars($_SESSION['user']['name']) ?> (Admin)
        <a class="logout-btn" href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">
    <form method="post" action="assign_worker.php">
        <h2>Assign Worker – Request ID: <?= htmlspecialchars($request_id) ?></h2>

        <?php if (!empty($message_status)): ?>
            <div class="message-box <?= strpos($message_status, 'failed') !== false ? 'error-box' : '' ?>">
                <?= $message_status ?>
            </div>
        <?php endif; ?>

        <?php if ($showReassignmentNote): ?>
            <div class="reassign-note">🔁 This is a reassignment. Previous worker can be replaced or exisitng worker can be reassigned to improve the work .</div>
        <?php endif; ?>

        <input type="hidden" name="request_id" value="<?= htmlspecialchars($request_id) ?>">

        <label for="worker">Worker Name:</label>
        <select name="worker" id="worker" required onchange="updateDetails()">
            <option value="">-- Select Worker --</option>
            <?php foreach ($workerList as $worker): ?>
                <option value="<?= htmlspecialchars($worker['name']) ?>"
                        data-contact="<?= htmlspecialchars($worker['contact']) ?>"
                        data-email="<?= htmlspecialchars($worker['email']) ?>">
                    <?= htmlspecialchars($worker['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="worker_contact">Worker Contact:</label>
        <input type="text" name="worker_contact" id="worker_contact" required readonly>

        <label for="worker_email">Worker Email:</label>
        <input type="text" name="worker_email" id="worker_email" required readonly>

        <label for="deadline">Set Deadline:</label>
        <input type="date" name="deadline" id="deadline" required>

        <input type="submit" value="Assign Worker">
    </form>
</div>

<script>
function updateDetails() {
    const select = document.getElementById('worker');
    const selected = select.options[select.selectedIndex];
    document.getElementById('worker_contact').value = selected.getAttribute('data-contact') || '';
    document.getElementById('worker_email').value = selected.getAttribute('data-email') || '';
}
</script>

</body>
</html>
