<?php
require_once '../libraries/tcpdf/tcpdf.php';
include '../db.php';

if (!isset($_GET['request_id'])) {
    die("No request ID provided.");
}

$request_id = intval($_GET['request_id']);
$query = "SELECT * FROM maintenance_requests WHERE request_id = $request_id";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    die("No request found with the given ID.");
}

$data = $result->fetch_assoc();
$status = strtolower(trim($data['status']));

if ($status !== 'completed' && $status !== 'not completed') {
    die("Report can only be generated for Completed or Not Completed requests.");
}

// Create PDF
$pdf = new TCPDF();
$pdf->AddPage();

// Title
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'Maintenance Request Report', 0, 1, 'C');

$pdf->Ln(10);

// Body Content
$pdf->SetFont('helvetica', '', 12);
$html = '
<table border="1" cellpadding="6">
    <tr>
        <th align="left">Request ID</th>
        <td>' . $data['request_id'] . '</td>
    </tr>
    <tr>
        <th align="left">Department</th>
        <td>' . $data['department'] . '</td>
    </tr>
    <tr>
        <th align="left">Block</th>
        <td>' . $data['block'] . '</td>
    </tr>
    <tr>
        <th align="left">Work Type</th>
        <td>' . $data['work_type'] . '</td>
    </tr>
    <tr>
        <th align="left">Description</th>
        <td>' . $data['description'] . '</td>
    </tr>
    <tr>
        <th align="left">Worker Name</th>
        <td>' . $data['worker_name'] . '</td>
    </tr>
    <tr>
        <th align="left">Worker Contact</th>
        <td>' . $data['worker_contact'] . '</td>
    </tr>
    <tr>
        <th align="left">Status</th>
        <td>' . ucfirst($data['status']) . '</td>
    </tr>
    <tr>
        <th align="left">Deadline Date</th>
        <td>' . (!empty($data['deadline']) ? $data['deadline'] : 'N/A') . '</td>
    </tr>';

if ($status === 'not completed') {
    $html .= '
    <tr>
        <th align="left">Reason for Incompletion</th>
        <td>' . (!empty($data['reason']) ? $data['reason'] : 'No reason provided') . '</td>
    </tr>';
}

$html .= '</table>';

$pdf->writeHTML($html, true, false, true, false, '');

// Output PDF
$pdf->Output('Maintenance_Report_Request_' . $request_id . '.pdf', 'D');
?>
