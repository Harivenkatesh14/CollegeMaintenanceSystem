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
    $worker_name = $_SESSION['user']['name'];
    $upload_dir = '../uploads/';

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // ✅ Check if file was uploaded and has no error
    if (isset($_FILES['repair_image']) && $_FILES['repair_image']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['repair_image']['name'], PATHINFO_EXTENSION));

        // ✅ Check extension
        if (!in_array($ext, ['jpg', 'jpeg'])) {
            echo "<script>alert('Only JPG/JPEG files are allowed.'); window.location.href = 'worker_dashboard.php';</script>";
            exit;
        }

        $filename = time() . '_' . basename($_FILES['repair_image']['name']);
        $target_path = $upload_dir . $filename;

        // ✅ Upload file
        if (move_uploaded_file($_FILES['repair_image']['tmp_name'], $target_path)) {
            // ✅ Update DB in repaired_image column
            $update = $conn->prepare("
                UPDATE maintenance_requests 
                SET worker_update = 'Completed, waiting approval', repaired_image = ? 
                WHERE request_id = ?
            ");
            $update->bind_param("si", $filename, $request_id);
            $update->execute();

            // ✅ Send email to admin
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'harivenkat1433@gmail.com'; // your email
                $mail->Password = 'xenljyyqhjblonsv';         // app password
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('harivenkat1433@gmail.com', 'College Maintenance');
                $mail->addAddress('h06133716@gmail.com');
                $mail->addAddress('principal@example.com'); // Change this to actual principal email

                $mail->isHTML(true);
                $mail->Subject = 'Work Completed - Request ID: ' . $request_id;
                $mail->Body = "
                    <h4>Request ID: " . htmlspecialchars($request_id) . "</h4>
                    <p>Worker <strong>" . htmlspecialchars($worker_name) . "</strong> has marked the work as <strong>Completed</strong>.</p>
                    <p>Attached is the completed image for admin review.</p>
                ";

                $mail->addAttachment($target_path);
                $mail->send();
            } catch (Exception $e) {
                error_log("Email error: " . $mail->ErrorInfo);
            }

            echo "<script>alert('Marked as completed and email sent to admin.'); window.location.href = 'worker_dashboard.php';</script>";
        } else {
            echo "<script>alert('Failed to upload image to server.'); window.location.href = 'worker_dashboard.php';</script>";
        }
    } else {
        echo "<script>alert('Please upload a valid JPG/JPEG image.'); window.location.href = 'worker_dashboard.php';</script>";
    }
}
?>
