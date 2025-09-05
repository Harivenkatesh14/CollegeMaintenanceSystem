<?php
include '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $contact = $_POST['contact'];
    $place = $_POST['place'];

    $stmt = $conn->prepare("DELETE FROM workers WHERE name=? AND contact=? AND place=?");
    $stmt->bind_param("sss", $name, $contact, $place);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo "success";
    } else {
        echo "error";
    }
}
?>
