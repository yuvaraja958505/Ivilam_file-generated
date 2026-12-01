<?php
// diagnostic.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'backend/config.php';
require_once 'backend/services/FileService.php';

echo "Database connection: " . ($pdo ? "OK" : "FAILED") . "\n";
echo "ZipArchive support: " . (class_exists('ZipArchive') ? "OK" : "NOT FOUND") . "\n";
echo "Curl support: " . (function_exists('curl_init') ? "OK" : "NOT FOUND") . "\n";

// Check if there are any rows to test
$stmt = $pdo->query("SELECT id, name FROM imported_data LIMIT 1");
$row = $stmt->fetch();
if ($row) {
    echo "Found test row: ID=" . $row['id'] . ", Name=" . $row['name'] . "\n";
    echo "Attempting to download files for this row...\n";
    
    $fileService = new FileService($pdo);
    try {
        $result = $fileService->downloadRowFiles($row['id']);
        echo "Result: " . json_encode($result, JSON_PRETTY_PRINT) . "\n";
        
        if (isset($result['temp_dir'])) {
            echo "Cleaning up temporary directory: " . $result['temp_dir'] . "\n";
            $fileService->deleteDirectory($result['temp_dir']);
        }
    } catch (Exception $e) {
        echo "Caught Exception: " . $e->getMessage() . "\n";
    } catch (Error $e) {
        echo "Caught Error: " . $e->getMessage() . "\n";
    }
} else {
    echo "No rows found in imported_data. Please upload a file first.\n";
}

?>
