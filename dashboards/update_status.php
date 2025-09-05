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

$request_id = $_REQUEST['request_id'] ?? null;
$status = $_REQUEST['status'] ?? null;
$reason = $_REQUEST['reason'] ?? null;

if (!$request_id || !$status) {
    die("Missing parameters.");
}

$allowed_statuses = ['Completed', 'Not Completed'];
if (!in_array($status, $allowed_statuses)) {
    die("Invalid status.");
}

// Fetch request details for email
$stmt = $conn->prepare("SELECT * FROM maintenance_requests WHERE request_id = ?");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();
$request = $result->fetch_assoc();

if (!$request) {
    die("Request not found.");
}

// Update status in DB
if ($status === 'Not Completed' && $reason !== null) {
    $updateStmt = $conn->prepare("UPDATE maintenance_requests SET status = ?, reason = ? WHERE request_id = ?");
    $updateStmt->bind_param("ssi", $status, $reason, $request_id);
} else {
    $updateStmt = $conn->prepare("UPDATE maintenance_requests SET status = ? WHERE request_id = ?");
    $updateStmt->bind_param("si", $status, $request_id);
}

if ($updateStmt->execute()) {
    // Send email notification
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'harivenkat1433@gmail.com'; // your Gmail
        $mail->Password = 'xenljyyqhjblonsv'; // App password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('harivenkat1433@gmail.com', 'College Maintenance');
        $mail->addAddress('usersacoe@gmail.com'); // Principal's email

        $mail->isHTML(true);
        $mail->Subject = "Maintenance Request ID {$request_id} - $status";

        $body = "<h3>Maintenance Work Status Update</h3>";
        $body .= "<p><strong>Request ID:</strong> {$request['request_id']}</p>";
        $body .= "<p><strong>Department:</strong> {$request['department']}</p>";
        $body .= "<p><strong>Block:</strong> {$request['block']}</p>";
        $body .= "<p><strong>Work Type:</strong> {$request['work_type']}</p>";
        $body .= "<p><strong>Status:</strong> $status</p>";

        if ($status === 'Not Completed') {
            $body .= "<p><strong>Reason:</strong> " . htmlspecialchars($reason) . "</p>";
        }

        $mail->Body = $body;
        $mail->send();
        // echo "Email sent successfully";
    } catch (Exception $e) {
        error_log("Email could not be sent. Mailer Error: {$mail->ErrorInfo}");
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo "Success";
    } else {
        header("Location: admin.php");
        exit;
    }
} else {
    echo "Error updating status: " . $conn->error;
}
?>
