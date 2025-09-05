<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../db.php';

// Fetch all workers
$result = $conn->query("SELECT * FROM workers");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Workers Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f9; font-family: 'Segoe UI', sans-serif; }
        .navbar { background-color: #003366; }
        .navbar-brand { color: white; font-weight: bold; }
        .navbar-brand img { height: 35px; margin-right: 10px; }
        .nav-right { color: white; margin-left: auto; }
        .welcome-msg { padding: 15px; font-size: 18px; text-align: center; }
        .card-container { display: flex; flex-wrap: wrap; gap: 20px; padding: 20px; justify-content: center; }
        .worker-card { width: 300px; background-color: white; padding: 20px; border-radius: 12px;
                       box-shadow: 0 4px 8px rgba(0,0,0,0.1); border-left: 6px solid #0d6efd; }
        .worker-card h5 { margin: 0; font-weight: 600; }
        .worker-card p { margin: 5px 0; }
        .btn { border-radius: 5px; padding: 6px 12px; color: white; border: none; }
        .btn-edit { background-color: #198754; }
        .btn-delete { background-color: #dc3545; }
        .btn-add { background-color: #007bff; padding: 10px 18px; text-decoration: none; color: white;
                   border-radius: 6px; display: inline-block; margin-bottom: 10px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container-fluid px-4">
        <a class="navbar-brand d-flex align-items-center" href="#">
            <img src="assets/college_logo.png" alt="Logo" onerror="this.style.display='none'">
            Dr. Sivanthi Aditanar College of Engineering
        </a>
        <span class="nav-right">
            <?php echo $_SESSION['user']['name']; ?> (Admin) |
            <a href="../logout.php" style="color: white; text-decoration: underline;">Logout</a>
        </span>
    </div>
</nav>

<div class="welcome-msg">
    <a href="add_worker.php" class="btn-add">+ Add Worker</a>
</div>

<div class="card-container">
<?php while ($row = $result->fetch_assoc()) : ?>
    <div class="worker-card"
         data-name="<?= htmlspecialchars($row['name']) ?>"
         data-contact="<?= htmlspecialchars($row['contact']) ?>"
         data-place="<?= htmlspecialchars($row['place']) ?>"
         data-email="<?= htmlspecialchars($row['email']) ?>">
        <h5><?= htmlspecialchars($row['name']) ?></h5>
        <p><strong>Contact:</strong> <?= htmlspecialchars($row['contact']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($row['email']) ?></p>
        <p><strong>Place:</strong> <?= htmlspecialchars($row['place']) ?></p>
        <div class="mt-2">
            <button class="btn btn-edit" onclick="openEditModal(this)">Edit</button>
            <button class="btn btn-delete" onclick="openDeleteModal(this)">Delete</button>
        </div>
    </div>
<?php endwhile; ?>
</div>

<!-- Edit Modal -->
<div class="modal" id="editModal" style="display:none;">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <span class="close" onclick="document.getElementById('editModal').style.display='none'" style="float:right; cursor:pointer;">&times;</span>
            <h5>Edit Worker</h5>
            <input type="hidden" id="originalName">
            <input type="hidden" id="originalContact">
            <input type="hidden" id="originalPlace">
            <input type="text" id="editName" placeholder="Name" class="form-control my-2" required>
            <input type="text" id="editContact" placeholder="Contact" class="form-control my-2" required>
            <input type="email" id="editEmail" placeholder="Email" class="form-control my-2" required>
            <input type="text" id="editPlace" placeholder="Place" class="form-control my-2" required>
            <button class="btn btn-primary mt-2" onclick="submitEdit()">Save</button>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal" id="deleteModal" style="display:none;">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <span class="close" onclick="document.getElementById('deleteModal').style.display='none'" style="float:right; cursor:pointer;">&times;</span>
            <h5>Confirm Deletion</h5>
            <input type="hidden" id="deleteName">
            <input type="hidden" id="deleteContact">
            <input type="hidden" id="deletePlace">
            <p>Are you sure you want to delete this worker?</p>
            <button class="btn btn-danger" onclick="confirmDelete()">Yes, Delete</button>
        </div>
    </div>
</div>

<script>
function openEditModal(btn) {
    const card = btn.closest('.worker-card');
    const name = card.dataset.name;
    const contact = card.dataset.contact;
    const place = card.dataset.place;
    const email = card.dataset.email;

    document.getElementById('editName').value = name;
    document.getElementById('editContact').value = contact;
    document.getElementById('editPlace').value = place;
    document.getElementById('editEmail').value = email;

    document.getElementById('originalName').value = name;
    document.getElementById('originalContact').value = contact;
    document.getElementById('originalPlace').value = place;

    document.getElementById('editModal').style.display = 'block';
}

function submitEdit() {
    const name = document.getElementById('editName').value;
    const contact = document.getElementById('editContact').value;
    const place = document.getElementById('editPlace').value;
    const email = document.getElementById('editEmail').value;

    const originalName = document.getElementById('originalName').value;
    const originalContact = document.getElementById('originalContact').value;
    const originalPlace = document.getElementById('originalPlace').value;

    const xhr = new XMLHttpRequest();
    xhr.open("POST", "update_worker.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.onload = function () {
        if (xhr.status === 200 && xhr.responseText.trim() === "success") {
            location.reload();
        } else {
            alert("Update failed: " + xhr.responseText);
        }
    };
    xhr.send(
        `original_name=${encodeURIComponent(originalName)}&original_contact=${encodeURIComponent(originalContact)}&original_place=${encodeURIComponent(originalPlace)}&name=${encodeURIComponent(name)}&contact=${encodeURIComponent(contact)}&place=${encodeURIComponent(place)}&email=${encodeURIComponent(email)}`
    );
}

function openDeleteModal(btn) {
    const card = btn.closest('.worker-card');
    document.getElementById('deleteName').value = card.dataset.name;
    document.getElementById('deleteContact').value = card.dataset.contact;
    document.getElementById('deletePlace').value = card.dataset.place;

    document.getElementById('deleteModal').style.display = 'block';
}

function confirmDelete() {
    const name = document.getElementById('deleteName').value;
    const contact = document.getElementById('deleteContact').value;
    const place = document.getElementById('deletePlace').value;

    const xhr = new XMLHttpRequest();
    xhr.open("POST", "delete_worker.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.onload = function () {
        if (xhr.status === 200 && xhr.responseText.trim() === "success") {
            location.reload();
        } else {
            alert("Delete failed: " + xhr.responseText);
        }
    };
    xhr.send(
        `name=${encodeURIComponent(name)}&contact=${encodeURIComponent(contact)}&place=${encodeURIComponent(place)}`
    );
}
</script>

</body>
</html>
