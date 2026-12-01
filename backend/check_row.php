<?php
require_once 'config.php';
$stmt = $pdo->prepare("SELECT name, zip_path FROM imported_data WHERE id = ?");
$stmt->execute([54]);
$row = $stmt->fetch();
echo "Name: " . $row['name'] . "\nZip Path: " . $row['zip_path'] . "\n";
?>
