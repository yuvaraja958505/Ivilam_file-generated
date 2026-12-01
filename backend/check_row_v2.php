<?php
require_once 'config.php';
if (!isset($pdo)) { die("PDO not initialized"); }
$id = 54;
$stmt = $pdo->prepare("SELECT name, zip_path FROM imported_data WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if ($row) {
    echo "ID: $id\nName: " . $row['name'] . "\nZip: " . $row['zip_path'] . "\n";
    $base = get_setting('default_download_path', 'downloads');
    echo "Base Path Setting: $base\n";
    $folder = $base . DIRECTORY_SEPARATOR . preg_replace('/[<>:"\/\\|?*]/', '', $row['name']);
    echo "Calculated Folder: $folder\n";
    if (is_dir($folder)) {
        echo "Folder EXISTS\n";
        foreach (scandir($folder) as $f) {
            if ($f != '.' && $f != '..') {
                $p = $folder . DIRECTORY_SEPARATOR . $f;
                echo " - $f (" . filesize($p) . " bytes)\n";
            }
        }
    } else {
        echo "Folder MISSING\n";
    }
} else {
    echo "Row $id not found\n";
}
?>
