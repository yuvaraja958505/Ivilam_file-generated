<?php
require_once 'config.php';

function checkTableSchema($tableName)
{
    global $pdo;
    echo "\nSchema for table: $tableName\n";
    $stmt = $pdo->query("DESCRIBE $tableName");
    while ($row = $stmt->fetch()) {
        echo "Field: " . $row['Field'] . " | Type: " . $row['Type'] . "\n";
    }
}

checkTableSchema('imported_data');
checkTableSchema('imported_files');
?>