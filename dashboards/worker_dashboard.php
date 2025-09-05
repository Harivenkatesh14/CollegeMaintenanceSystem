<?php 
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: ../login.php");
    exit;
}
include '../db.php';

$workerName = $_SESSION['user']['name'];

$stmt = $conn->prepare("
    SELECT r.*, u.name AS user_name
    FROM maintenance_requests r
    JOIN users u ON r.user_id = u.user_id
    WHERE r.assigned_worker = ?
    ORDER BY r.created_at DESC
");
$stmt->bind_param("s", $workerName);
$stmt->execute();
$result = $stmt->get_result();

$requests = [];
$statusCounts = [
    'total' => 0, 'approved' => 0, 'waiting' => 0,
    'not_completed' => 0, 'more_time' => 0, 'abandoned' => 0, 'reassigned' => 0
];

while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
    $statusCounts['total']++;

    $wu = $row['worker_update'];
    if ($wu === 'Completed and approved') $statusCounts['approved']++;
    elseif ($wu === 'Completed, waiting approval') $statusCounts['waiting']++;
    elseif (strpos($wu, 'Not Completed') !== false) $statusCounts['not_completed']++;
    elseif ($wu === 'More Time Granted') $statusCounts['more_time']++;
    elseif ($row['status'] === 'Abandoned') $statusCounts['abandoned']++;
    elseif (empty($wu) && $row['admin_approval'] === 'Not Approved') $statusCounts['reassigned']++;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Worker Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .navbar {
        background-color: #004080;
        color: white;
        padding: 12px 30px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .navbar .logo {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .navbar .logo img {
        height: 40px;
    }
    .navbar .right {
        display: flex;
        align-items: center;
        gap: 20px;
    }
    .navbar .right .admin-name {
        font-weight: bold;
    }
    .navbar .logout-btn {
        background-color: #dc3545;
        color: white;
        padding: 6px 12px;
        text-decoration: none;
        border-radius: 6px;
        font-size: 14px;
    }
    .navbar .logout-btn:hover {
        background-color: #bb2d3b;
    }
    .card-buttons button,
    .card-buttons a {
        margin-right: 10px;
        margin-top: 8px;
    }
  </style>
</head>
<body>

<!-- Custom Navbar -->
<div class="navbar">
    <div class="logo">
        <img src="assets/college_logo.png" alt="Logo" onerror="this.style.display='none'">
        <span>Dr. Sivanthi Aditanar College of Engineering</span>
    </div>
    <div class="right">
        <span class="admin-name"><?= htmlspecialchars($workerName) ?> (Worker)</span>
        <a class="logout-btn" href="../logout.php">Logout</a>
    </div>
</div>

<div class="container mt-4">
  <div class="row text-center mb-3">
    <?php foreach ([
      'Total' => 'total',
      'Approved' => 'approved',
      'Waiting Approval' => 'waiting',
      'Not Completed' => 'not_completed',
      'More Time' => 'more_time',
      'Abandoned' => 'abandoned',
      'Reassigned' => 'reassigned'
    ] as $label => $key): ?>
      <div class="col-md-2">
        <div class="card border-primary">
          <div class="card-body">
            <h6><?= $label ?></h6>
            <h4><?= $statusCounts[$key] ?></h4>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="mb-3">
    <select id="filter" class="form-select w-auto" onchange="filterCards()">
      <option value="all">All</option>
      <option value="waiting">Waiting Approval</option>
      <option value="completed">Approved</option>
      <option value="not_completed">Not Completed</option>
      <option value="more_time">More Time</option>
      <option value="abandoned">Abandoned</option>
      <option value="reassigned">Reassigned</option>
    </select>
  </div>

  <div class="row">
    <?php foreach ($requests as $r):
      $wu = $r['worker_update'];
      $status = ($r['status'] === 'Abandoned') ? 'abandoned' : (
        ($wu === 'Completed and approved') ? 'completed' :
        (($wu === 'Completed, waiting approval') ? 'waiting' :
        ((strpos($wu, 'Not Completed') !== false) ? 'not_completed' :
        ((empty($wu) && $r['admin_approval'] === 'Not Approved') ? 'reassigned' :
        ((empty($wu)) ? 'new' : 'more_time')))));
    ?>
    <div class="col-md-6 mb-3 task-card" data-status="<?= $status ?>">
      <div class="card">
        <div class="card-body">
          <h5>Request #<?= $r['request_id'] ?></h5>
          <p>
            <strong>Dept:</strong> <?= $r['department'] ?><br>
            <strong>Work:</strong> <?= $r['work_type'] ?><br>
            <strong>Deadline:</strong> <?= $r['extended_deadline'] ? "<span class='text-warning'>Extended: {$r['extended_deadline']}</span>" : $r['deadline'] ?>
          </p>

          <div class="card-buttons">
            <?php if ($status === 'new'): ?>
              <button class="btn btn-success" onclick="complete(<?= $r['request_id'] ?>)">Completed</button>
              <button class="btn btn-danger" onclick="notComplete(<?= $r['request_id'] ?>)">Not Completed</button>
              <?php if (!empty($r['file_upload'])): ?>
                <a class="btn btn-secondary" target="_blank" href="../uploads/<?= basename($r['file_upload']) ?>">View Image</a>
              <?php endif; ?>
              <a class="btn btn-primary" href="request_pdf.php?id=<?= $r['request_id'] ?>">Download Request PDF</a>

            <?php elseif ($status === 'Reassigned'): ?>
              <span class="badge bg-primary">🔄 Reassigned and Pending</span>
              <button class="btn btn-success" onclick="complete(<?= $r['request_id'] ?>)">Completed</button>
              <button class="btn btn-danger" onclick="notComplete(<?= $r['request_id'] ?>)">Not Completed</button>
              <?php if (!empty($r['file_upload'])): ?>
                <a class="btn btn-secondary" target="_blank" href="../uploads/<?= basename($r['file_upload']) ?>">View Image</a>
              <?php endif; ?>
              <a class="btn btn-primary" href="request_pdf.php?id=<?= $r['request_id'] ?>">Download Request PDF</a>

            <?php elseif ($status === 'waiting'): ?>
              <span class="badge bg-warning">⏳ Waiting Admin Approval</span>

            <?php elseif ($status === 'completed'): ?>
              <span class="badge bg-success">✅ Completed & Approved</span><br>
              <a class="btn btn-info mt-2" href="completion_report.php?id=<?= $r['request_id'] ?>">Download Completion Report</a>

            <?php elseif ($status === 'not_completed'): ?>
              <span class="badge bg-danger">❌ Not Completed (Awaiting Admin Decision)</span>

            <?php elseif ($r['admin_reply'] === 'Time extension approved'): ?>
              <span class="badge bg-info">⏱️ Time Extension Granted</span>

            <?php elseif ($status === 'abandoned'): ?>
              <span class="badge bg-secondary">🛑 Work Abandoned</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Completed Modal -->
<div class="modal fade" id="completeModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" enctype="multipart/form-data" action="submit_complete_worker.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Upload Completion Proof</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="request_id" id="cm_rid">
        <input type="file" name="repair_image" accept=".jpg,.jpeg" class="form-control" required>
      </div>
      <div class="modal-footer">
        <button class="btn btn-success">Submit</button>
      </div>
    </form>
  </div>
</div>

<!-- Not Completed Modal -->
<div class="modal fade" id="notCompletedModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" action="submit_not_completed_worker.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Not Completed - Reason</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="request_id" id="ncm_rid">
        <textarea name="reason" class="form-control mb-2" placeholder="Explain reason here..." required></textarea>
        <div>
          <input type="radio" name="nc_option" value="need_time" required> Need more time<br>
          <input type="radio" name="nc_option" value="work cant be done"> Work can't be done
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-danger">Submit</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function complete(id){
  document.getElementById('cm_rid').value = id;
  new bootstrap.Modal(document.getElementById('completeModal')).show();
}
function notComplete(id){
  document.getElementById('ncm_rid').value = id;
  new bootstrap.Modal(document.getElementById('notCompletedModal')).show();
}
function filterCards(){
  let f = document.getElementById('filter').value;
  document.querySelectorAll('.task-card').forEach(c => {
    let st = c.getAttribute('data-status');
    c.style.display = (f === 'all' || f === st) ? 'block' : 'none';
  });
}
</script>

</body>
</html>
