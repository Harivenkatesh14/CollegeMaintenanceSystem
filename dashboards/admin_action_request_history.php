<?php
session_start();

// ✅ Security check: Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $request_id = intval($_POST['request_id'] ?? 0);

    if (!$request_id) {
        die("Invalid request ID.");
    }

    // ✅ 1. Approve Completed Work
    if ($action === 'approve_completion') {
    $stmt = $conn->prepare("UPDATE maintenance_requests 
        SET admin_approval = 'Approved', 
            status = 'Completed',
            worker_update = 'Completed and approved'
        WHERE request_id = ?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $stmt->close();

    header("Location: completion_report.php?id=$request_id");
    exit;
}


    // ✅ 2. Reject Completed Work
    elseif ($action === 'reject_completion') {
        $admin_reply = trim($_POST['admin_reply'] ?? '');
        if (empty($admin_reply)) {
            die("Reason for rejection is required.");
        }

        $stmt = $conn->prepare("UPDATE maintenance_requests 
                                SET admin_approval = 'Not Approved', admin_reply = ? 
                                WHERE request_id = ?");
        $stmt->bind_param("si", $admin_reply, $request_id);
        $stmt->execute();
        $stmt->close();

        header("Location: request_history.php");
        exit;
    }

    // ✅ 3. Grant More Time (with New Deadline)
    elseif ($action === 'grant_time') {
        $new_deadline = $_POST['new_deadline'] ?? '';
        if (!$new_deadline) {
            die("New deadline must be selected.");
        }

        $stmt = $conn->prepare("UPDATE maintenance_requests 
                                SET extended_deadline = ?, admin_reply = 'Time extension approved', worker_update=?,worker_not_completion_reply=?,status = 'Pending' 
                                WHERE request_id = ?");
        $stmt->bind_param("sssi", $new_deadline,$null,$null,$request_id);
        $stmt->execute();
        $stmt->close();

        header("Location: request_history.php");
        exit;
    }

    // ✅ 4. Mark Request as Abandoned
    elseif ($action === 'abandon') {
    $null = null;
    $stmt = $conn->prepare("UPDATE maintenance_requests 
                            SET admin_approval = 'Approved', 
                                admin_reply=?,
                                worker_update = ?, 
                                worker_not_completion_reply = ?, 
                                status = 'Abandoned' 
                            WHERE request_id = ?");
    $stmt->bind_param("sssi", $null,$null, $null, $request_id);
    $stmt->execute();
    $stmt->close();

    header("Location: request_history.php");
    exit;
}


    // ❌ Unknown action fallback
    else {
        die("Unknown action.");
    }
} else {
    die("Invalid request method.");
}
?>
