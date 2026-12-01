<?php
/**
 * backend/download_file.php
 * Robust file downloader to prevent PDF corruption.
 */

require_once 'config.php';

// 1. Clear any existing output buffers to prevent corruption from warnings or white spaces
// This is critical for PDF generation and downloads.
while (ob_get_level()) {
    ob_end_clean();
}

$file_id = isset($_GET['file_id']) ? intval($_GET['file_id']) : 0;
$row_id = isset($_GET['row_id']) ? intval($_GET['row_id']) : 0; // For ZIP downloads

$filePath = '';
$fileName = '';
$contentType = 'application/octet-stream';

if ($file_id > 0) {
    // Handle single file download (e.g. PDF)
    $stmt = $pdo->prepare("SELECT f.*, d.name as person_name FROM imported_files f JOIN imported_data d ON f.row_id = d.id WHERE f.id = ?");
    $stmt->execute([$file_id]);
    $file = $stmt->fetch();

    if ($file) {
        $basePath = get_setting('default_download_path', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'downloads');
        $sanitizedFolder = sanitize_folder_name($file['person_name']);
        $sanitizedLabel = sanitize_folder_name($file['label']);
        
        // The file is expected to be a PDF based on the user's workflow
        $fileName = $sanitizedLabel . '.pdf';
        $filePath = $basePath . DIRECTORY_SEPARATOR . $sanitizedFolder . DIRECTORY_SEPARATOR . $fileName;
        $contentType = 'application/pdf';
    }
} elseif ($row_id > 0) {
    // Handle ZIP download
    $stmt = $pdo->prepare("SELECT * FROM imported_data WHERE id = ?");
    $stmt->execute([$row_id]);
    $row = $stmt->fetch();

    if ($row && !empty($row['zip_path'])) {
        $filePath = $row['zip_path'];
        $fileName = basename($filePath);
        $contentType = 'application/zip';
    }
}

// 2. Validate file existence and stream to browser
if (!empty($filePath) && file_exists($filePath)) {
    // Ensure no output was accidentally started after ob_end_clean
    if (ob_get_level()) ob_end_clean();

    // Set correct headers
    header('Content-Type: ' . $contentType);
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    
    // Read the file content
    readfile($filePath);
    
    // 3. Exit immediately to prevent any trailing whitespace or code from executing
    exit;
} else {
    // If error occurs, we can return JSON or a message, but since this is a download script
    // we want to be careful not to output anything if possible, or clear buffer before error message.
    header('Content-Type: text/plain');
    echo "Error: File not found. " . $filePath;
    exit;
}
