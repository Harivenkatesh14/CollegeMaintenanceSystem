<?php
require_once('../libraries/tcpdf/tcpdf.php');
require '../db.php';

if (!isset($_GET['id'])) {
    die('No request ID provided.');
}

$request_id = intval($_GET['id']);

// Fetch request data
$query = "SELECT r.*, u.name AS user_name FROM maintenance_requests r 
          JOIN users u ON r.user_id = u.user_id
          WHERE request_id = $request_id";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    die('Request not found.');
}

$request = $result->fetch_assoc();

// Extend TCPDF for watermark (optional)
class MYPDF extends TCPDF {
    public function Header() {
        // Add watermark
        $this->SetFont('helvetica', 'B', 40);
        $this->SetTextColor(240, 240, 240);
        $this->StartTransform();
        $this->Rotate(45, $this->getPageWidth() / 2, $this->getPageHeight() / 2);
        $this->Text($this->getPageWidth() / 3.5, $this->getPageHeight() / 2, 'OFFICIAL');
        $this->StopTransform();
        $this->SetTextColor(0, 0, 0); // Reset text color
    }
}

$pdf = new MYPDF();
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Maintenance System');
$pdf->SetTitle("Completion Report - Request #$request_id");

// Disable default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// ---------- PAGE 1: Request Details ----------
$pdf->AddPage();

// Add College Logo
$collegeLogo = '../assets/college_logo.png';
if (file_exists($collegeLogo)) {
    $pdf->Image($collegeLogo, 15, 10, 20);
}

$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 12, 'Dr. Sivanthi Aditanar College of Engineering', 0, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, "Maintenance Request Details", 0, 1, 'C');
$pdf->Ln(5);

// Request Info
$pdf->SetFont('helvetica', '', 11);
$html = '<table cellspacing="0" cellpadding="6" border="1">
<tr><td><strong>Request ID</strong></td><td>' . $request['request_id'] . '</td></tr>
<tr><td><strong>Requested By</strong></td><td>' . htmlspecialchars($request['user_name']) . '</td></tr>
<tr><td><strong>Department</strong></td><td>' . $request['department'] . '</td></tr>
<tr><td><strong>Block</strong></td><td>' . $request['block'] . '</td></tr>
<tr><td><strong>Work Type</strong></td><td>' . $request['work_type'] . '</td></tr>
<tr><td><strong>Location</strong></td><td>' . $request['location'] . '</td></tr>
<tr><td><strong>Description</strong></td><td>' . nl2br(htmlspecialchars($request['description'])) . '</td></tr>
<tr><td><strong>Requested Date</strong></td><td>' . $request['assigned_date'] . '</td></tr>
</table>';

$pdf->writeHTML($html, true, false, true, false, '');

// Uploaded Image (Before Repair)
if (!empty($request['file_upload']) && file_exists('../uploads/' . basename($request['file_upload']))) {
    $pdf->Ln(5);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 10, 'Uploaded Image (Before Repair):', 0, 1);
    $pdf->Image('../uploads/' . basename($request['file_upload']), '', '', 100, 75);
}

// ---------- PAGE 2: Completion Report ----------
$pdf->AddPage();
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, "Maintenance Completion Report", 0, 1, 'C');
$pdf->Ln(5);

// Completion Info Table
$pdf->SetFont('helvetica', '', 11);
$html2 = '<table cellspacing="0" cellpadding="6" border="1">
<tr><td><strong>Request ID</strong></td><td>' . $request['request_id'] . '</td></tr>
<tr><td><strong>Assigned Worker</strong></td><td>' . ($request['assigned_worker'] ?: 'N/A') . '</td></tr>
<tr><td><strong>Worker Contact</strong></td><td>' . ($request['worker_contact'] ?: 'N/A') . '</td></tr>
<tr><td><strong>Deadline</strong></td><td>' . ($request['deadline'] ?: 'N/A') . '</td></tr>
<tr><td><strong>Status</strong></td><td>' . $request['status'] . '</td></tr>
<tr><td><strong>Admin Approval</strong></td><td>' . ($request['admin_approval'] ?: 'N/A') . '</td></tr>
</table>';

$pdf->writeHTML($html2, true, false, true, false, '');

// Repaired Image
$pdf->Ln(5);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 10, 'Repaired Image (After Repair):', 0, 1);

$afterPath = '../uploads/' . basename($request['repaired_image']);
if (!empty($request['repaired_image']) && file_exists($afterPath)) {
    $pdf->Image($afterPath, '', '', 100, 75);
} else {
    $pdf->SetFont('helvetica', '', 11);
    $pdf->SetTextColor(255, 0, 0);
    $pdf->Cell(0, 10, 'After image not available.', 0, 1);
    $pdf->SetTextColor(0, 0, 0);
}

// Signature Section (Bottom Right)
$pdf->SetY(-60);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 10, '______________________________', 0, 1, 'R');
$pdf->Cell(0, 6, 'Principal', 0, 1, 'R');

// Output PDF
$pdf->Output("completion_report_$request_id.pdf", 'D');
?>
