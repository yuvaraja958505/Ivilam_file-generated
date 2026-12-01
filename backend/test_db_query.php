<?php
require_once 'config.php';
$stmt = $pdo->query("SELECT f.id, f.label, d.name FROM imported_files f JOIN imported_data d ON f.row_id = d.id LIMIT 5");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['id'].' | '.$row['name'].' | '.$row['label'].PHP_EOL;
    $basePath = get_setting('default_download_path', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'downloads');
    $sanitizedFolder = preg_replace('/[<>:"\/\\|?*]/', '', $row['name']);
    $sanitizedLabel = preg_replace('/[<>:"\/\\|?*]/', '', $row['label']);
    $filePath = $basePath . DIRECTORY_SEPARATOR . $sanitizedFolder . DIRECTORY_SEPARATOR . $sanitizedLabel . '.pdf';
    echo "   Path: " . $filePath . " (" . (file_exists($filePath) ? "EXISTS" : "MISSING") . ")" . PHP_EOL;
}
