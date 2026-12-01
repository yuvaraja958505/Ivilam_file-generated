<?php
require_once 'config.php';
$stmt = $pdo->prepare("SELECT id, label, url FROM imported_files WHERE row_id = ? AND label LIKE '%AFTERNOON%'");
$stmt->execute([54]);
$row = $stmt->fetch();
if ($row) {
    echo "ID: " . $row['id'] . "\nLabel: " . $row['label'] . "\nURL: " . $row['url'] . "\n";
} else {
    echo "File not found for Row 54";
}
?>
