<?php
session_start();
require '../db.php';

require '../libraries/PHPMailer/src/PHPMailer.php';
require '../libraries/PHPMailer/src/SMTP.php';
require '../libraries/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = intval($_POST['request_id']);
    $reason = trim($_POST['reason']);

    if (empty($reason)) {
        die("Reason cannot be empty.");
    }

    // Update the database
    $stmt = $conn->prepare("UPDATE maintenance_requests SET status='Not Completed', reason=? WHERE request_id=?");
    $stmt->bind_param("si", $reason, $request_id);
    $stmt->execute();

    // Fetch request details
    $result = $conn->query("SELECT * FROM maintenance_requests WHERE request_id=$request_id");
    $request = $result->fetch_assoc();

    // Send email with PHPMailer
    $mail = new PHPMailer;
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'harivenkat1433@gmail.com'; // sender email
    $mail->Password = 'xenljyyqhjblonsv';         // app password
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('harivenkat1433@gmail.com', 'Maintenance System');
    $mail->addAddress('usersacoe@gmail.com', 'User');

    $mail->isHTML(true);
    $mail->Subject = "Request #$request_id Marked as Not Completed";

    $body = "
        <h3>Maintenance Request Not Completed</h3>
        <p><strong>Request ID:</strong> {$request['request_id']}</p>
        <p><strong>Department:</strong> {$request['department']}</p>
        <p><strong>Block:</strong> {$request['block']}</p>
        <p><strong>Work Type:</strong> {$request['work_type']}</p>
        <p><strong>Assigned Date:</strong> {$request['assigned_date']}</p>
        <p><strong>Status:</strong> Not Completed</p>
        <p><strong>Reason:</strong> {$reason}</p>
    ";
    $mail->Body = $body;

    if (!$mail->send()) {
        echo "Mail Error: " . $mail->ErrorInfo;
    } else {
        echo "success";
    }
}
?>
