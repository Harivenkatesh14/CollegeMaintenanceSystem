<?php
include '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['user_id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $department = trim($_POST['department']);
    $contact = trim($_POST['contact']);

    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, department=?, contact=? WHERE user_id=?");
    $stmt->bind_param("ssssi", $name, $email, $department, $contact, $id);
    if ($stmt->execute()) {
        echo "success";
    } else {
        echo "error";
    }
}
?>
