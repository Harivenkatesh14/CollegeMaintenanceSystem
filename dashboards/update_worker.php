<?php
include '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $original_name = $_POST['original_name'];
    $original_contact = $_POST['original_contact'];
    $original_place = $_POST['original_place'];

    $new_name = $_POST['name'];
    $new_contact = $_POST['contact'];
    $new_place = $_POST['place'];
    $new_email = $_POST['email']; // ✅ Get updated email

    // Update query includes email
    $stmt = $conn->prepare("UPDATE workers SET name=?, contact=?, place=?, email=? WHERE name=? AND contact=? AND place=?");
    $stmt->bind_param("sssssss", $new_name, $new_contact, $new_place, $new_email, $original_name, $original_contact, $original_place);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo "success";
    } else {
        echo "error";
    }
}
?>
