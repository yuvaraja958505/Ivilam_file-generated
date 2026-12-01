<?php
$p = 'D:/New folder (3)/BHUVANESHWARI/AFTERNOON.pdf';
if(file_exists($p)){
    $s = filesize($p);
    $c = file_get_contents($p, false, null, 0, 10);
    echo "Size: $s\nHeader: " . bin2hex($c) . "\nText: " . substr($c, 0, 10);
} else {
    echo "File not found at $p";
}
?>
