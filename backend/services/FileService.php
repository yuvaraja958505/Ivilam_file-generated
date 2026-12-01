<?php
// backend/services/FileService.php
require_once __DIR__ . '/../utils/DriveHelper.php';

class FileService
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Download all files associated with a person/row to a temporary location.
     * Returns the path to the ZIP file.
     */
    public function downloadRowFiles($rowId)
    {
        // Fetch row info
        $stmt = $this->pdo->prepare("SELECT * FROM imported_data WHERE id = ?");
        $stmt->execute([$rowId]);
        $row = $stmt->fetch();
        if (!$row)
            return ['status' => 'error', 'message' => 'Row not found'];

        // Create a unique temporary directory
        $tempBase = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'downloader_' . uniqid();
        $sanitizedName = preg_replace('/[<>:"\/\\|?*]/', '', $row['name']);
        $folderPath = $tempBase . DIRECTORY_SEPARATOR . $sanitizedName;

        if (!is_dir($folderPath)) {
            if (!mkdir($folderPath, 0777, true)) {
                return ['status' => 'error', 'message' => "Failed to create temporary directory"];
            }
        }

        // Fetch associated files
        $stmt = $this->pdo->prepare("SELECT * FROM imported_files WHERE row_id = ?");
        $stmt->execute([$rowId]);
        $files = $stmt->fetchAll();

        $successCount = 0;
        foreach ($files as $file) {
            $result = $this->downloadSingleFile($file['id'], $file['label'], $file['url'], $folderPath);
            if ($result['status'] === 'success') {
                $successCount++;
            }
        }

        $allSuccess = ($successCount === count($files));
        $finalStatus = $allSuccess ? 'success' : 'failed';

        $this->updateRowStatus($rowId, $finalStatus);

        // Create Zip Archive in the temp base
        $zipPath = $this->createZipArchive($rowId, $row['name'], $folderPath);

        if ($zipPath && file_exists($zipPath)) {
            return [
                'status' => 'success',
                'zip_path' => $zipPath,
                'temp_dir' => $tempBase,
                'filename' => $sanitizedName . '.zip'
            ];
        }

        return [
            'status' => 'error',
            'message' => "Failed to create ZIP archive. Please ensure 'ZipArchive' extension is enabled in PHP, or check folder permissions."
        ];
    }


    /**
     * Handles individual file download logic.
     */
    private function downloadSingleFile($fileId, $label, $url, $folderPath)
    {
        $downloadUrl = DriveHelper::getDownloadUrl($url);

        $sanitizedLabel = preg_replace('/[<>:"\/\\|?*]/', '', $label);
        $savePath = '';

        // Temp cookie file
        $cookieFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cookie_' . uniqid() . '.txt';

        $ch = curl_init($downloadUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);

        // Advanced headers to prevent Google Drive from blocking the request
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: */*',
            'Accept-Language: en-US,en;q=0.9',
            'Connection: keep-alive'
        ]);
        curl_setopt($ch, CURLOPT_REFERER, 'https://drive.google.com/');
        curl_setopt($ch, CURLOPT_BINARYTRANSFER, true);

        $response = curl_exec($ch);

        // Handle Google Drive confirm token
        if (preg_match('/confirm=([a-zA-Z0-9_]+)/', $response, $matches)) {
            $confirmToken = $matches[1];
            $confirmUrl = $downloadUrl . "&confirm=" . $confirmToken;
            curl_setopt($ch, CURLOPT_URL, $confirmUrl);
            $response = curl_exec($ch);
        }

        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

        if (curl_errno($ch)) {
            $err = curl_error($ch);
            file_put_contents(__DIR__ . '/log.txt', "Curl error: $err\n", FILE_APPEND);
            curl_close($ch);
            @unlink($cookieFile);
            $this->updateFileStatus($fileId, 'failed', $err);
            return ['status' => 'failed'];
        }

        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        @unlink($cookieFile);

        // ❌ Reject HTML (invalid file)
        if (strpos($response, '<html') !== false || strpos($response, '<!DOCTYPE') !== false) {
            file_put_contents(__DIR__ . '/log.txt', "URL: $downloadUrl | HTTP: $statusCode | HTML received (blocked by Google)\n", FILE_APPEND);
            $this->updateFileStatus($fileId, 'failed', 'HTML received instead of file');
            return ['status' => 'failed'];
        }

        // ✅ Detect file type using reliable finfo and magic bytes
        $extension = '';

        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeInfo = $finfo->buffer($response);
            if (strpos($mimeInfo, 'pdf') !== false) {
                $extension = '.pdf';
            } elseif (strpos($mimeInfo, 'jpeg') !== false || strpos($mimeInfo, 'jpg') !== false) {
                $extension = '.jpg';
            } elseif (strpos($mimeInfo, 'png') !== false) {
                $extension = '.png';
            }
        }

        if (empty($extension)) {
            if (substr($response, 0, 4) === "%PDF") {
                $extension = '.pdf';
            } elseif (substr($response, 0, 2) === "\xFF\xD8") {
                $extension = '.jpg';
            } elseif (substr($response, 0, 8) === "\x89PNG\r\n\x1a\n") {
                $extension = '.png';
            } else {
                // fallback using content-type
                if (strpos($contentType, 'pdf') !== false) {
                    $extension = '.pdf';
                } elseif (strpos($contentType, 'jpeg') !== false || strpos($contentType, 'jpg') !== false) {
                    $extension = '.jpg';
                } elseif (strpos($contentType, 'png') !== false) {
                    $extension = '.png';
                } else {
                    // It's likely an image if we reached here from a photo upload but content-type is octet-stream
                    $extension = '.jpg'; 
                }
            }
        }

        // Final file name
        $fileName = $sanitizedLabel . '_' . time() . $extension;
        $savePath = $folderPath . DIRECTORY_SEPARATOR . $fileName;

        // Save file
        file_put_contents($savePath, $response);

        $this->updateFileStatus($fileId, 'success');

        return ['status' => 'success'];
    }

    /**
     * Create a ZIP archive of all files in the person's folder.
     */
    public function createZipArchive($rowId, $name, $folderPath)
    {
        $sanitizedName = preg_replace('/[<>:"\/\\|?*]/', '', $name);
        $zipName = $sanitizedName . '.zip';
        $tempBase = dirname($folderPath);
        $zipPath = $tempBase . DIRECTORY_SEPARATOR . $zipName;

        // Try standard PHP ZipArchive first
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
                $files = scandir($folderPath);
                foreach ($files as $file) {
                    if ($file == '.' || $file == '..' || $file == $zipName)
                        continue;
                    $zip->addFile($folderPath . DIRECTORY_SEPARATOR . $file, $file);
                }
                $zip->close();
                $this->clearZipPathInDB($rowId);
                return $zipPath;
            }
        }

        // Fallback for Windows if ZipArchive is missing (likely in XAMPP)
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Use PowerShell to compress the folder
            // Compress-Archive -Path "source" -DestinationPath "dest" -Force
            $cmd = "powershell -Command \"Compress-Archive -Path '" . $folderPath . "\\*' -DestinationPath '" . $zipPath . "' -Force\"";
            exec($cmd, $output, $returnCode);
            if ($returnCode === 0 && file_exists($zipPath)) {
                $this->clearZipPathInDB($rowId);
                return $zipPath;
            }
        }

        return false;
    }

    private function clearZipPathInDB($rowId)
    {
        $stmt = $this->pdo->prepare("UPDATE imported_data SET zip_path = NULL WHERE id = ?");
        $stmt->execute([$rowId]);
    }


    /**
     * Recursively delete a directory and its contents.
     */
    public function deleteDirectory($dir)
    {
        if (!file_exists($dir)) {
            return true;
        }
        if (!is_dir($dir)) {
            return unlink($dir);
        }
        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }
            if (!$this->deleteDirectory($dir . DIRECTORY_SEPARATOR . $item)) {
                return false;
            }
        }
        return rmdir($dir);
    }

    private function updateFileStatus($id, $status, $message = null)
    {
        $stmt = $this->pdo->prepare("UPDATE imported_files SET status = ?, message = ? WHERE id = ?");
        $stmt->execute([$status, $message, $id]);
    }

    private function updateRowStatus($id, $status)
    {
        $stmt = $this->pdo->prepare("UPDATE imported_data SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
    }
}

?>