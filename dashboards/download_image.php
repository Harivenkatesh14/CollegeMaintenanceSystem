<?php
// Check if the image parameter is set
if (isset($_GET['image']) && !empty($_GET['image'])) {
    // Get the file name
    $image = $_GET['image'];
    // Define the path to the file
    $filePath = 'uploads/' . $image;

    // Check if the file exists
    if (file_exists($filePath)) {
        // Set headers to force download
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
        header('Content-Length: ' . filesize($filePath));

        // Clear the output buffer
        ob_clean();
        flush();

        // Read and output the file
        readfile($filePath);
        exit;
    } else {
        // If file doesn't exist, show an error
        echo "File not found!";
    }
} else {
    echo "No file specified!";
}
?>
