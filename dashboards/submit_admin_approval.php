<?php
require '../db.php';
require '../libraries/PHPMailer/src/PHPMailer.php';
require '../libraries/PHPMailer/src/SMTP.php';
require '../libraries/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = intval($_POST['request_id']);
    $action = $_POST['action']; // approve, not_approve, more_time
    $admin_reply = isset($_POST['admin_reply']) ? trim($_POST['admin_reply']) : '';
    $new_deadline = isset($_POST['new_deadline']) ? trim($_POST['new_deadline']) : '';

    // Get worker email
    $getWorker = $conn->prepare("SELECT u.email, r.assigned_worker FROM maintenance_requests r JOIN users u ON u.name = r.assigned_worker WHERE r.request_id = ?");
    $getWorker->bind_param("i", $request_id);
    $getWorker->execute();
    $result = $getWorker->get_result();
    $worker_email = null;
    $worker_name = null;

    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $worker_email = $data['email'];
        $worker_name = $data['assigned_worker'];
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'harivenkat1433@gmail.com'; // your email
        $mail->Password = 'xenljyyqhjblonsv'; // your app password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('harivenkat1433@gmail.com', 'College Maintenance');

        if ($worker_email) {
            $mail->addAddress($worker_email);
        }

        $mail->isHTML(true);

        // Approve Action
        if ($action === 'approve') {
            $stmt = $conn->prepare("UPDATE maintenance_requests SET admin_approval = 'Approved', status = 'Completed' WHERE request_id = ?");
            $stmt->bind_param("i", $request_id);
            $stmt->execute();

            if ($worker_email) {
                $mail->Subject = "Work Approved - Request ID: $request_id";
                $mail->Body = "
                    <p>Hi $worker_name,</p>
                    <p>Your completed work for request ID <strong>$request_id</strong> has been approved by the admin.</p>
                    <p>Status is now marked as <strong>Completed</strong>.</p>
                ";
                $mail->send();
            }

        // Not Approved Action
        } elseif ($action === 'not_approve') {
            $stmt = $conn->prepare("UPDATE maintenance_requests SET admin_approval = 'Not Approved', admin_reply = ? WHERE request_id = ?");
            $stmt->bind_param("si", $admin_reply, $request_id);
            $stmt->execute();

            if ($worker_email) {
                $mail->Subject = "Work Not Approved - Request ID: $request_id";
                $mail->Body = "
                    <p>Hi $worker_name,</p>
                    <p>Your submitted work for request ID <strong>$request_id</strong> was <strong>not approved</strong>.</p>
                    <p><strong>Reason:</strong> " . nl2br(htmlspecialchars($admin_reply)) . "</p>
                ";
                $mail->send();
            }

        // More Time Approval
        } elseif ($action === 'more_time') {
            $stmt = $conn->prepare("UPDATE maintenance_requests SET worker_update = 'More Time', deadline = ? WHERE request_id = ?");
            $stmt->bind_param("si", $new_deadline, $request_id);
            $stmt->execute();

            if ($worker_email) {
                $mail->Subject = "Extension Approved - Request ID: $request_id";
                $mail->Body = "
                    <p>Hi $worker_name,</p>
                    <p>Your request for more time on request ID <strong>$request_id</strong> has been approved.</p>
                    <p>New deadline: <strong>$new_deadline</strong></p>
                ";
                $mail->send();
            }
        }

        echo "<script>alert('Action successfully processed.'); window.location.href = 'request_history.php';</script>";
        exit;

    } catch (Exception $e) {
        error_log("Email error: " . $mail->ErrorInfo);
        echo "<script>alert('Action saved, but email could not be sent.'); window.location.href = 'request_history.php';</script>";
        exit;
    }
}
?>
