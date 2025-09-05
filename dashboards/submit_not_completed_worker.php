<?php
require '../libraries/PHPMailer/src/PHPMailer.php';
require '../libraries/PHPMailer/src/SMTP.php';
require '../libraries/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: ../login.php");
    exit;
}

include '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = $_POST['request_id'];
    $reason = trim($_POST['reason']);
    $option = $_POST['nc_option'] ?? '';
    $worker_name = $_SESSION['user']['name'];

    if (empty($reason) || empty($option)) {
        echo "<script>alert('Please enter reason and select an option.'); window.location.href = 'worker_dashboard.php';</script>";
        exit;
    }

    $status_msg = "Not Completed - Reason: " . $reason;
    $stmt = $conn->prepare("UPDATE maintenance_requests SET worker_update = ?, worker_not_completion_reply = ? WHERE request_id = ?");
    $stmt->bind_param("ssi", $status_msg, $option, $request_id);
    $stmt->execute();

    // Send email to admin
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'harivenkat1433@gmail.com'; // Replace with correct sender
        $mail->Password = 'xenljyyqhjblonsv';         // App password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('harivenkat1433@gmail.com', 'College Maintenance');
        $mail->addAddress('h06133716@gmail.com');
        $mail->addAddress('principal@example.com');

        $mail->isHTML(true);
        $mail->Subject = 'Work Not Completed - Request ID: ' . $request_id;
        $mail->Body = "
            <h4>Request ID: " . htmlspecialchars($request_id) . "</h4>
            <p><strong>Worker:</strong> " . htmlspecialchars($worker_name) . "</p>
            <p><strong>Status:</strong> Not Completed</p>
            <p><strong>Reason:</strong> " . nl2br(htmlspecialchars($reason)) . "</p>
            <p><strong>Worker's Option:</strong> " . ($option === 'need_time' ? 'Need more time' : 'Work can’t be done') . "</p>
        ";

        $mail->send();
    } catch (Exception $e) {
        error_log("Email error: " . $mail->ErrorInfo);
    }

    echo "<script>alert('Marked as not completed. Email sent to admin.'); window.location.href = 'worker_dashboard.php';</script>";
}
?>
