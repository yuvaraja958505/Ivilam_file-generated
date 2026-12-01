<?php
require_once 'config.php';
require_once 'utils/DriveHelper.php';
require_once 'services/FileService.php';

$url = "https://drive.google.com/file/d/1LpNNIUgAprUnFuNeLOAvM5gUFPyL/view?usp=sharing";
$downloadUrl = DriveHelper::getDownloadUrl($url);
echo "Original URL: $url\n";
echo "Processed Download URL: $downloadUrl\n";

// Path for temporary cookies
$cookieFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'debug_cookies.txt';
$savePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'debug_afternoon.pdf';

$ch = curl_init($downloadUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
curl_setopt($ch, CURLOPT_TIMEOUT, 60);

$response = curl_exec($ch);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

// Handle confirm token
if (strpos($response, 'confirm=') !== false) {
    echo "Confirm token detected, retrying...\n";
    preg_match('/confirm=([a-zA-Z0-9_]+)/', $response, $matches);
    if (isset($matches[1])) {
        $confirmToken = $matches[1];
        $confirmUrl = $downloadUrl . (strpos($downloadUrl, '?') === false ? '?' : '&') . 'confirm=' . $confirmToken;
        curl_setopt($ch, CURLOPT_URL, $confirmUrl);
        $response = curl_exec($ch);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    }
}

if (curl_errno($ch)) {
    echo "Curl Error: " . curl_error($ch) . "\n";
} else {
    echo "Content-Type: $contentType\n";
    echo "Size: " . strlen($response) . " bytes\n";
    echo "First 10 bytes (hex): " . bin2hex(substr($response, 0, 10)) . "\n";
    echo "First 10 characters: " . substr($response, 0, 10) . "\n";
    
    if (substr($response, 0, 4) === "%PDF") {
        echo "SUCCESS: Valid PDF header detected!\n";
    } else {
        echo "FAILURE: Does not look like a PDF.\n";
    }
    
    file_put_contents($savePath, $response);
}

curl_close($ch);
@unlink($cookieFile);
?>
