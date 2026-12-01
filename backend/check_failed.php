<?php
require_once 'config.php';
$stmt = $pdo->query("SELECT id, row_id, label, status, message FROM imported_files WHERE status = 'failed'");
while($row = $stmt->fetch()) {
    echo "ID: ".$row['id']." | Row: ".$row['row_id']." | ".$row['label']." | Status: ".$row['status']." | Msg: ".$row['message'].PHP_EOL;
}
?>
