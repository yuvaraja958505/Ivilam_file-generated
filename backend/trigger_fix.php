<?php
require_once 'config.php';
require_once 'services/FileService.php';

$rowId = 54; // BHUVANESHWARI row from logs
echo "Manually re-triggering download for Row $rowId..." . PHP_EOL;
$fileService = new FileService($pdo);
$result = $fileService->downloadRowFiles($rowId);

if (isset($result['temp_dir'])) {
    echo "Cleaning up temporary directory: " . $result['temp_dir'] . PHP_EOL;
    $fileService->deleteDirectory($result['temp_dir']);
}

print_r($result);

?>
