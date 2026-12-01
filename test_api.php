<?php
// test_api.php
$_GET['action'] = 'upload';
$_FILES['file'] = [
    'name' => 'test.csv',
    'tmp_name' => 'c:/xampp/htdocs/month_file_generated/test.csv',
    'error' => 0,
    'size' => filesize('c:/xampp/htdocs/month_file_generated/test.csv')
];

// Include the API and capture output
ob_start();
include 'backend/api.php';
$output = ob_get_clean();

echo "API Output: " . $output . "\n";
?>
