<?php
// update_path.php
require_once 'backend/config.php';
$newPath = 'c:/xampp/htdocs/month_file_generated/downloads';
$stmt = $pdo->prepare("UPDATE settings SET value = ? WHERE `key` = 'default_download_path'");
if ($stmt->execute([$newPath])) {
    echo "Success: Download path updated to $newPath\n";
} else {
    echo "Error updating path.\n";
}
?>
