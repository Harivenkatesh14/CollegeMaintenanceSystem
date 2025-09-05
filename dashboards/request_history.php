<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
include '../db.php';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Request History</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            padding: 20px;
        }
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            padding: 20px;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        .btn {
            padding: 8px 14px;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            margin-right: 10px;
        }
        .btn-download { background-color: #6c757d; }
        .btn-complete { background-color: #28a745; }
        .btn-not-complete { background-color: #dc3545; }
        .btn-warning { background-color: #ffc107; color: black; }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 20px;
            width: 400px;
            border-radius: 10px;
            position: relative;
        }
        .modal-content textarea, .modal-content input[type="date"] {
            width: 100%;
            margin-top: 10px;
        }
        .close {
            position: absolute;
            right: 15px;
            top: 10px;
            font-size: 22px;
            cursor: pointer;
        }
    </style>
</head>
<body>

<h2 style="text-align:center;">Request History</h2>

<?php
$sql = "SELECT r.*, u.name AS user_name 
        FROM maintenance_requests r
        JOIN users u ON r.user_id = u.user_id
        ORDER BY r.created_at DESC";
$result = $conn->query($sql);

if ($result->num_rows > 0):
    while ($row = $result->fetch_assoc()):
?>
    <div class="card">
        <h3>Request ID: <?= $row['request_id'] ?></h3>
        <p><strong>Requested By:</strong> <?= htmlspecialchars($row['user_name']) ?></p>
        <p><strong>Department:</strong> <?= $row['department'] ?></p>
        <p><strong>Block:</strong> <?= $row['block'] ?></p>
        <p><strong>Work Type:</strong> <?= $row['work_type'] ?></p>
        <p><strong>Assigned Date:</strong> <?= $row['assigned_date'] ?></p>
        <p><strong>Deadline:</strong> 
            <?= $row['extended_deadline'] 
                ? "<span style='color:orange;'>Extended: {$row['extended_deadline']}</span>" 
                : ($row['deadline'] ?: "Not Set") ?>
        </p>
        <?php
$isReassignedPending = $row['status'] === 'Reassigned';
?>
<p><strong>Status:</strong>
    <?php if ($isReassignedPending): ?>
        <span style="color:blue;">🔄 Reassigned and Pending</span>
    <?php else: ?>
        <?= $row['status'] ?>
    <?php endif; ?>
</p>

        <p><strong>Assigned Worker:</strong> <?= $row['assigned_worker'] ?: "Not Assigned" ?></p>

        <?php if (!empty($row['file_upload'])): ?>
            <p><a href="../uploads/<?= basename($row['file_upload']) ?>" target="_blank">View Uploaded Image</a></p>
        <?php endif; ?>

        <div class="action-buttons">
            <button class="btn btn-download" onclick="window.location.href='request_pdf.php?id=<?= $row['request_id'] ?>'">Download Request PDF</button>

            <?php if (trim(strtolower($row['worker_update'])) === 'completed, waiting approval' && empty($row['admin_approval'])): ?>

                <?php if (!empty($row['repaired_image']) && file_exists("../uploads/" . $row['repaired_image'])): ?>
                    <button class="btn btn-complete" onclick="location.href='../uploads/<?= $row['repaired_image'] ?>'">Show Repaired Image</button>
                <?php endif; ?>

                <form method="POST" action="admin_action_request_history.php" style="display:inline;">
                    <input type="hidden" name="action" value="approve_completion">
                    <input type="hidden" name="request_id" value="<?= $row['request_id'] ?>">
                    <button class="btn btn-complete" type="submit">Approve</button>
                </form>

                <button class="btn btn-not-complete" onclick="openRejectModal(<?= $row['request_id'] ?>)">Not Approve</button>

            <?php elseif ($row['admin_approval'] === 'Approved' && $row['status'] === 'Completed'): ?>
                <p style="color:green;"><strong>✅ Work Approved</strong></p>
                <button class="btn btn-download" onclick="window.location.href='completion_report.php?id=<?= $row['request_id'] ?>'">Download Completion Report</button>

            <?php elseif (strpos($row['worker_update'], 'Not Completed') !== false): ?>
                <p><strong>Worker Reason:</strong> <?= htmlspecialchars($row['worker_update']) ?></p>
                <p><strong>Worker Reply:</strong> <?= $row['worker_not_completion_reply'] ?></p>

                <?php if ($row['worker_not_completion_reply'] === 'need_time'): ?>
                    <button class="btn btn-complete" onclick="openExtendModal(<?= $row['request_id'] ?>)">Approve More Time</button>

                <?php elseif ($row['worker_not_completion_reply'] === 'work cant be done'): ?>
                    <form method="POST" action="admin_action_request_history.php" style="display:inline;">
                        <input type="hidden" name="action" value="abandon">
                        <input type="hidden" name="request_id" value="<?= $row['request_id'] ?>">
                        <button type="submit" class="btn btn-not-complete">Mark Abandoned</button>
                    </form>
                <?php endif; ?>

            <?php elseif ($row['admin_approval'] === 'Not Approved'): ?>
                <p style="color:red;"><strong>❌ Not Approved</strong></p>
                <p><strong>Reason:</strong> <?= nl2br(htmlspecialchars($row['admin_reply'])) ?></p>
                <a class="btn btn-warning" href="assign_worker.php?request_id=<?= $row['request_id'] ?>">🔁 Reassign Work</a>
            <?php endif; ?>
        </div>
    </div>
<?php
    endwhile;
else:
    echo "<p style='text-align:center;'>No requests found.</p>";
endif;
?>

<!-- Rejection Modal -->
<div id="rejectModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeRejectModal()">&times;</span>
        <h3>Enter Rejection Reason</h3>
        <form method="POST" action="admin_action_request_history.php">
            <input type="hidden" name="action" value="reject_completion">
            <input type="hidden" name="request_id" id="rejectRequestId">
            <textarea name="admin_reply" placeholder="Reason..." required></textarea>
            <button class="btn btn-not-complete" type="submit" style="margin-top:10px;">Submit</button>
        </form>
    </div>
</div>

<!-- Extend Deadline Modal -->
<div id="extendModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeExtendModal()">&times;</span>
        <h3>Set Extended Deadline</h3>
        <form method="POST" action="admin_action_request_history.php">
            <input type="hidden" name="action" value="grant_time">
            <input type="hidden" name="request_id" id="extendRequestId">
            <label for="new_deadline"><strong>Select New Deadline:</strong></label>
            <input type="date" name="new_deadline" id="new_deadline" required>
            <button class="btn btn-complete" type="submit" style="margin-top:10px;">Submit</button>
        </form>
    </div>
</div>

<script>
function openRejectModal(id) {
    document.getElementById('rejectRequestId').value = id;
    document.getElementById('rejectModal').style.display = 'block';
}
function closeRejectModal() {
    document.getElementById('rejectModal').style.display = 'none';
}

function openExtendModal(id) {
    document.getElementById('extendRequestId').value = id;
    document.getElementById('extendModal').style.display = 'block';
}
function closeExtendModal() {
    document.getElementById('extendModal').style.display = 'none';
}
</script>

</body>
</html>
