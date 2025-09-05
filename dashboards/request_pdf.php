<?php
require_once('C:\xampp\htdocs\cms\libraries\tcpdf\tcpdf.php'); // Adjust the path if needed
require_once('../db.php');

if (!isset($_GET['id'])) {
    die("No request ID provided.");
}

$request_id = intval($_GET['id']);
$query = "SELECT r.*, u.name AS user_name FROM maintenance_requests r JOIN users u ON r.user_id = u.user_id WHERE request_id = $request_id";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    die("Request not found.");
}

$row = $result->fetch_assoc();

// Create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Metadata
$pdf->SetCreator('CMS System');
$pdf->SetAuthor('Admin');
$pdf->SetTitle('Maintenance Request');
$pdf->SetSubject('Maintenance Request PDF');
$pdf->SetKeywords('PDF, maintenance, request');

// Margins
$pdf->SetMargins(20, 20, 20);
$pdf->SetAutoPageBreak(TRUE, 20);

// Add a page
$pdf->AddPage();

// === 1. College Logo and Name ===
$logoPath = '../assets/college_logo.png'; // adjust path if different
if (file_exists($logoPath)) {
    $pdf->Image($logoPath, 15, 10, 20, '', '', '', 'T', false, 300);
}
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 15, 'Dr. Sivanthi Aditanar College of Engineering', 0, 1, 'C');
$pdf->Ln(5);

// === 2. Maintenance Request Details Heading ===
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, 'Maintenance Request Details', 0, 1, 'C');
$pdf->Ln(5);

// === 3. Table with Required Fields Only ===
$pdf->SetFont('helvetica', '', 11);
$html = '
<style>
    th { background-color: #f2f2f2; font-weight: bold; }
    td { padding: 6px; }
</style>
<table cellpadding="6" cellspacing="0" border="1">
    <tr><td><strong>Requested By</strong></td><td>' . htmlspecialchars($row['user_name']) . '</td></tr>
    <tr><td><strong>Department</strong></td><td>' . htmlspecialchars($row['department']) . '</td></tr>
    <tr><td><strong>Block</strong></td><td>' . htmlspecialchars($row['block']) . '</td></tr>
    <tr><td><strong>Work Type</strong></td><td>' . htmlspecialchars($row['work_type']) . '</td></tr>
    <tr><td><strong>Location</strong></td><td>' . htmlspecialchars($row['location']) . '</td></tr>
    <tr><td><strong>Description</strong></td><td>' . nl2br(htmlspecialchars($row['description'])) . '</td></tr>
    <tr><td><strong>Requested Date</strong></td><td>' . htmlspecialchars($row['assigned_date']) . '</td></tr>
</table>
';

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Ln(8);

// === 4. Uploaded Image (if exists) ===
if (!empty($row['file_upload']) && file_exists('../uploads/' . basename($row['file_upload']))) {
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 10, 'Attached Image:', 0, 1);
    $pdf->Image('../uploads/' . basename($row['file_upload']), '', '', 90, 60, '', '', 'T', false, 300, '', false, false, 1, false, false, false);
}

// Output PDF
$pdf->Output("Request_{$row['request_id']}.pdf", 'D');
?>
