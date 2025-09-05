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
    <title>User Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f7f9;
            font-family: 'Segoe UI', sans-serif;
        }
        .navbar {
            background-color: #003366;
        }
        .navbar-brand {
            color: white;
            font-weight: bold;
        }
        .navbar-brand img {
            height: 35px;
            margin-right: 10px;
        }
        .nav-right {
            color: white;
            margin-left: auto;
        }
        .welcome-msg {
            padding: 15px;
            font-size: 18px;
            text-align: center;
        }
        .card-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
            padding: 20px;
        }
        .user-card {
            width: 90%;
            background-color: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            border-left: 8px solid #0d6efd;
        }
        .user-card h5 {
            color: #333;
        }
        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
        }
        .btn-edit {
            background-color: #198754;
        }
        .btn-delete {
            background-color: #dc3545;
        }
        .add-user-btn {
            background-color: #007bff;
            color: white;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            margin-left: 20px;
        }
    </style>
</head>
<body>

<!-- Navbar -->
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
    <a class="add-user-btn" href="admin_add_user.php">+ Add New User</a>
</div>

<div class="card-container">
<?php
$sql = "SELECT user_id, name, email, department, contact FROM users ORDER BY user_id DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($user = $result->fetch_assoc()) {
        ?>
        <div class="user-card" id="user-<?php echo $user['user_id']; ?>">
            <h5><strong><?php echo htmlspecialchars($user['name']); ?></strong></h5>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><strong>Department:</strong> <?php echo htmlspecialchars($user['department']); ?></p>
            <p><strong>Contact:</strong> <?php echo htmlspecialchars($user['contact']); ?></p>
            <div class="mt-2">
                <button class="btn btn-edit" onclick="openEditModal(<?php echo $user['user_id']; ?>, '<?php echo htmlspecialchars($user['name']); ?>', '<?php echo htmlspecialchars($user['email']); ?>', '<?php echo htmlspecialchars($user['department']); ?>', '<?php echo htmlspecialchars($user['contact']); ?>')">Edit</button>
                <button class="btn btn-delete" onclick="openDeleteModal(<?php echo $user['user_id']; ?>)">Delete</button>
            </div>
        </div>
        <?php
    }
} else {
    echo "<h5>No users found.</h5>";
}
?>
</div>

<!-- Edit Modal -->
<div class="modal" id="editModal" style="display:none;">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <span class="close" onclick="document.getElementById('editModal').style.display='none'" style="float:right; cursor:pointer;">&times;</span>
            <h5>Edit User</h5>
            <input type="hidden" id="editUserId">
            <input type="text" id="editName" placeholder="Name" class="form-control my-2" required>
            <input type="email" id="editEmail" placeholder="Email" class="form-control my-2" required>
            <input type="text" id="editDepartment" placeholder="Department" class="form-control my-2" required>
            <input type="text" id="editContact" placeholder="Contact" class="form-control my-2" required>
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
            <input type="hidden" id="deleteUserId">
            <p>Are you sure you want to delete this user?</p>
            <button class="btn btn-danger" onclick="confirmDelete()">Yes, Delete</button>
        </div>
    </div>
</div>

<script>
function openEditModal(id, name, email, department, contact) {
    document.getElementById('editUserId').value = id;
    document.getElementById('editName').value = name;
    document.getElementById('editEmail').value = email;
    document.getElementById('editDepartment').value = department;
    document.getElementById('editContact').value = contact;
    document.getElementById('editModal').style.display = 'block';
}

function submitEdit() {
    const user_id = document.getElementById('editUserId').value;
    const name = document.getElementById('editName').value;
    const email = document.getElementById('editEmail').value;
    const department = document.getElementById('editDepartment').value;
    const contact = document.getElementById('editContact').value;

    const xhr = new XMLHttpRequest();
    xhr.open("POST", "update_user.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.onload = function () {
        if (this.responseText.trim() === "success") {
            location.reload();
        } else {
            alert("Failed to update user.");
        }
    };
    xhr.send(`user_id=${user_id}&name=${name}&email=${email}&department=${department}&contact=${contact}`);
}

function openDeleteModal(userId) {
    document.getElementById('deleteUserId').value = userId;
    document.getElementById('deleteModal').style.display = 'block';
}

function confirmDelete() {
    const user_id = document.getElementById('deleteUserId').value;

    const xhr = new XMLHttpRequest();
    xhr.open("POST", "delete_user.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.onload = function () {
        if (this.responseText.trim() === "success") {
            document.getElementById('user-' + user_id).remove();
            document.getElementById('deleteModal').style.display = 'none';
        } else {
            alert("Failed to delete user.");
        }
    };
    xhr.send(`user_id=${user_id}`);
}
</script>

</body>
</html>
