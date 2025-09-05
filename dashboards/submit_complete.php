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
    
    // Validate file upload
    if (!isset($_FILES['repair_image']) || $_FILES['repair_image']['error'] !== 0) {
        die("File upload failed.");
    }

    $targetDir = "../uploads/";
    $filename = basename($_FILES['repair_image']['name']);
    $targetFile = $targetDir . $filename;

    // Move uploaded file
    if (!move_uploaded_file($_FILES['repair_image']['tmp_name'], $targetFile)) {
        die("Failed to move uploaded file.");
    }

    // Update database
    $stmt = $conn->prepare("UPDATE maintenance_requests SET status='Completed', repaired_image=? WHERE request_id=?");
    $stmt->bind_param("si", $filename, $request_id);
    $stmt->execute();

    // Fetch request details
    $result = $conn->query("SELECT * FROM maintenance_requests WHERE request_id=$request_id");
    $request = $result->fetch_assoc();

    // Send email with PHPMailer
    $mail = new PHPMailer;
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com'; // your SMTP
    $mail->SMTPAuth = true;
    $mail->Username = 'harivenkat1433@gmail.com'; // sender email
    $mail->Password = 'xenljyyqhjblonsv';        // app password
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('harivenkat1433@gmail.com', 'College Maintenance');
    $mail->addAddress('usersacoe@gmail.com', 'User'); // to whom the mail goes

    $mail->isHTML(true);
    $mail->Subject = "Request #$request_id Marked as Completed";

    $body = "
        <h3>Maintenance Request Completed</h3>
        <p><strong>Request ID:</strong> {$request['request_id']}</p>
        <p><strong>Department:</strong> {$request['department']}</p>
        <p><strong>Block:</strong> {$request['block']}</p>
        <p><strong>Work Type:</strong> {$request['work_type']}</p>
        <p><strong>Assigned Date:</strong> {$request['assigned_date']}</p>
        <p><strong>Status:</strong> Completed</p>
        <p><strong>Completed By:</strong> {$request['assigned_worker']}</p>
    ";
    $mail->Body = $body;

    $mail->addAttachment($targetFile);

    if (!$mail->send()) {
        echo "Mail Error: " . $mail->ErrorInfo;
    } else {
        echo "success";
    }
}
?>
