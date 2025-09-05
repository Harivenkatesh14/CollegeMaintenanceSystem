<?php
require '../libraries/PHPMailer/src/PHPMailer.php';
require '../libraries/PHPMailer/src/SMTP.php';
require '../libraries/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
session_start();

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['user_id'])) {
    header("Location: login.php");
    exit;
}

include '../db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $department = $_POST['department'];
    $block = $_POST['block'];
    $work_type = $_POST['work_type'];
    $location = $_POST['location'];
    $description = $_POST['description'];
    $status = 'Pending';
    $assigned_date = date("Y-m-d");
    $user_id = $_SESSION['user']['user_id'];

    $file_upload = '';
    $file_path = '';
    if (isset($_FILES['file_upload']) && $_FILES['file_upload']['error'] == 0) {
        $file_name = $_FILES['file_upload']['name'];
        $file_tmp = $_FILES['file_upload']['tmp_name'];
        $file_upload = time() . '_' . basename($file_name);
        $target_directory = "../uploads/";
        $target_path = $target_directory . $file_upload;

        if (!is_dir($target_directory)) {
            mkdir($target_directory, 0777, true);
        }

        if (move_uploaded_file($file_tmp, $target_path)) {
            $file_path = $target_path;
        }
    }

    $sql = "INSERT INTO maintenance_requests (user_id, department, block, work_type, location, description, status, assigned_date, file_upload) 
            VALUES ('$user_id', '$department', '$block', '$work_type', '$location', '$description', '$status', '$assigned_date', '$file_upload')";

    if ($conn->query($sql) === TRUE) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'harivenkat1433@gmail.com';
            $mail->Password = 'xenljyyqhjblonsv';
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('harivenkat1433@gmail.com', 'College Maintenance');
            $mail->addAddress('h06133716@gmail.com');
            $mail->addAddress('principal@example.com');

            $mail->isHTML(true);
            $mail->Subject = 'New Maintenance Request Submitted';
            $mail->Body = "
                <h3>New Request Details</h3>
                <p><strong>Department:</strong> $department</p>
                <p><strong>Block:</strong> $block</p>
                <p><strong>Work Type:</strong> $work_type</p>
                <p><strong>Location:</strong> $location</p>
                <p><strong>Description:</strong> $description</p>
                <p><strong>Date:</strong> $assigned_date</p>
            ";

            if (!empty($file_path) && file_exists($file_path)) {
                $mail->addAttachment($file_path);
            }

            $mail->send();
        } catch (Exception $e) {
            error_log("Email could not be sent. Mailer Error: {$mail->ErrorInfo}");
        }

        echo "<script>alert('New request created successfully!'); window.location.href = 'user.php';</script>";
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Maintenance Request</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #e6f7ff;
            margin: 0;
        }
        .progress-bar-container {
            position: fixed;
            top: 0;
            bottom: 1;
            left: 0;
            height: 5px;
            background-color:rgb(66, 44, 206);
            transition: width 0.3s;
            z-index: 9999;
        }
        .container {
            max-width: 800px;
            margin: 60px auto;
            padding: 40px;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            color: #003366;
            margin-bottom: 30px;
        }
        label {
            font-weight: bold;
            color: #003366;
        }
        input[type="text"], input[type="file"], textarea, select {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 16px;
            width: 100%;
            background-color: #f4f7fc;
        }
        textarea {
            height: 120px;
            resize: none;
        }
        .btn-submit {
            padding: 12px 30px;
            background: linear-gradient(to right, #28a745, #218838);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 18px;
            font-weight: bold;
            transition: background 0.3s ease;
            width: 100%;
        }
        .btn-submit:hover {
            background: linear-gradient(to right, #218838, #28a745);
        }
        #file-preview {
            max-width: 100%;
            margin-top: 10px;
        }
    </style>
</head>
<body>
<div class="progress-bar-container" id="progress-bar" style="width: 0%;"></div>


<div class="container">
    <h2>Create Maintenance Request</h2>
    <form action="" method="POST" enctype="multipart/form-data" id="requestForm">
        <label for="department">Department:</label>
        <select name="department" required>
            <option value="department">Select Department</option>
            <option value="CSE">CSE</option>
            <option value="IT">IT</option>
            <option value="ECE">ECE</option>
            <option value="EEE">EEE</option>
            <option value="AI&DS">AI & DS</option>
            <option value="Civil">Civil</option>
            <option value="Mechanical">Mechanical</option>
            <option value="MBA">MBA</option>
            
        </select>

        <label for="block">Block:</label>
        <select name="block" required>
            <option value="block">Select Block</option>
            <option value="CSE&IT">CSE&IT</option>
            <option value="ECE&EEE">ECE&EEE</option>
            <option value="CIVIL">CIVIL</option>
            <option value="MECHANICAL">MECHANICAL</option>
            <option value="AI&DS">AI & DS</option>
            <option value="ADMIN">ADMIN</option>
            
            
        </select>

        <label for="work_type">Work Type:</label>
        <select name="work_type" required>
            <option value="">Select a work type</option>
            <option value="Electrical Issue">Electrical Issue</option>
            <option value="Plumbing Issue">Plumbing Issue</option>
            <option value="Carpentry Work">Carpentry Work</option>
            <option value="Cleaning Services">Cleaning Services</option>
            <option value="Furniture Repair">Furniture Repair</option>
            <option value="Painting & Maintenance">Painting & Maintenance</option>
            <option value="AC Repair">AC Repair</option>
            <option value="Computer Hardware Issue">Computer Hardware Issue</option>
            <option value="Internet/Network Issue">Internet/Network Issue</option>
            <option value="Other">Other</option>
        </select>

        <label for="location">Location:(EX:Lab,Seminar Hall,Lecture Hall)</label>
        <input type="text" name="location" required>

        <label for="description">Description:</label>
        <textarea name="description" required></textarea>

        <label for="file_upload">Upload File:</label>
        <input type="file" name="file_upload" id="file_upload">
        <img id="file-preview" src="#" alt="Preview" style="display: none;" />

        <button type="submit" class="btn-submit">+ Submit Request</button>

        <!-- Preview Modal -->
<div id="previewModal" class="modal fade" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Preview Your Request</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="previewContent">
        <!-- Content filled by JavaScript -->
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Edit</button>
        <button type="button" class="btn btn-success" id="confirmSubmit">Confirm & Submit</button>
      </div>
    </div>
  </div>
</div>


    </form>
</div>

<script>
    const progressBar = document.getElementById('progress-bar');
    const label = document.getElementById('progress-bar-label');

    // Only the 5 important fields (excluding file)
    const fieldsToTrack = [
        'department',
        'block',
        'work_type',
        'location',
        'description'
    ];

    function updateProgress() {
        let filled = 0;
        fieldsToTrack.forEach(name => {
            const field = document.querySelector(`[name="${name}"]`);
            if (field && field.value.trim() !== '' && field.value !== name) {
                filled++;
            }
        });

        const percent = Math.round((filled / fieldsToTrack.length) * 100);
        progressBar.style.width = percent + '%';
        label.textContent = `${percent}% Complete`;

        // Color logic
        if (percent < 30) {
            progressBar.style.backgroundColor = 'red';
        } else if (percent < 70) {
            progressBar.style.backgroundColor = 'orange';
        } else {
            progressBar.style.backgroundColor = 'green';
        }
    }

    // Attach listener to each tracked field
    fieldsToTrack.forEach(name => {
        const field = document.querySelector(`[name="${name}"]`);
        if (field) {
            field.addEventListener('input', updateProgress);
            field.addEventListener('change', updateProgress);
        }
    });

    // File preview logic
    const fileUpload = document.getElementById('file_upload');
    const preview = document.getElementById('file-preview');
    fileUpload.addEventListener('change', function(){
        const file = this.files[0];
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = e => {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        } else {
            preview.style.display = 'none';
        }
   

    // Trigger progress once on load
    updateProgress();
 });



// Show preview before submission
document.querySelector('.btn-submit').addEventListener('click', function(e) {
    e.preventDefault();
    const form = document.getElementById('requestForm');
    const formData = new FormData(form);
    let previewHtml = `
        <p><strong>Department:</strong> ${formData.get('department')}</p>
        <p><strong>Block:</strong> ${formData.get('block')}</p>
        <p><strong>Work Type:</strong> ${formData.get('work_type')}</p>
        <p><strong>Location:</strong> ${formData.get('location')}</p>
        <p><strong>Description:</strong> ${formData.get('description')}</p>
    `;
    document.getElementById('previewContent').innerHTML = previewHtml;
    const previewModal = new bootstrap.Modal(document.getElementById('previewModal'));
    previewModal.show();
});

// Final confirmation: submit form
document.getElementById('confirmSubmit').addEventListener('click', function () {
    document.getElementById('requestForm').submit();
});

</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>