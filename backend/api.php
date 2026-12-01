<?php
// backend/api.php
require_once 'config.php';
require_once 'utils/SimpleXLSX.php';
require_once 'services/FileService.php';

use Shuchkin\SimpleXLSX;

$action = isset($_GET['action']) ? $_GET['action'] : '';

// Suppress errors from being printed to output (breaks JSON)
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Invalid action'];

switch ($action) {
    case 'upload':
        if (!isset($_FILES['file'])) {
            $response['message'] = 'No file uploaded';
            break;
        }

        $file = $_FILES['file'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $rows = [];

        if ($ext === 'xlsx') {
            if ($xlsx = SimpleXLSX::parse($file['tmp_name'])) {
                $rows = $xlsx->rows();
            } else {
                $response['message'] = 'XLSX parse error: ' . SimpleXLSX::parseError();
                break;
            }
        } elseif ($ext === 'csv') {
            if (($handle = fopen($file['tmp_name'], "r")) !== FALSE) {
                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    $rows[] = array_map('trim', $data); // Trim CSV values
                }
                fclose($handle);
            }
        }

        if (count($rows) <= 1) {
            $response['message'] = 'Empty or invalid file';
            break;
        }

        // Try auto-matching headers
        $header = array_map(function ($val) {
            return strtolower(trim($val));
        }, $rows[0]);
        $nameIdx = array_search('name', $header);
        $urlIdx = array_search('url', $header);

        if ($nameIdx !== false && $urlIdx !== false) {
            // Auto-match success
            $batchId = uniqid('batch_');
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("INSERT INTO imported_data (batch_id, name, url) VALUES (?, ?, ?)");
                for ($i = 1; $i < count($rows); $i++) {
                    if (isset($rows[$i][$nameIdx], $rows[$i][$urlIdx])) {
                        $stmt->execute([$batchId, $rows[$i][$nameIdx], $rows[$i][$urlIdx]]);
                    }
                }
                $pdo->commit();
                $response = ['status' => 'success', 'message' => 'File imported successfully', 'batch_id' => $batchId];
            } catch (Exception $e) {
                $pdo->rollBack();
                $response['message'] = 'Database error: ' . $e->getMessage();
            }
        } else {
            // Require manual mapping
            // Save temporary file
            $tempId = uniqid('temp_');
            $tempPath = 'uploads/' . $tempId . '.' . $ext;
            move_uploaded_file($file['tmp_name'], $tempPath);

            $response = [
                'status' => 'require_mapping',
                'temp_id' => $tempId,
                'extension' => $ext,
                'headers' => $rows[0],
                'preview_rows' => array_slice($rows, 1, 5)
            ];
        }
        break;

    case 'save_mapping':
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);

        if (!$data || !isset($data['temp_id'], $data['name_idx'], $data['file_mappings'])) {
            $response['message'] = 'Invalid mapping data';
            break;
        }

        $tempPath = 'uploads/' . $data['temp_id'] . '.' . $data['extension'];
        if (!file_exists($tempPath)) {
            $response['message'] = 'Temporary file expired or not found';
            break;
        }

        $rows = [];
        if ($data['extension'] === 'xlsx') {
            if ($xlsx = SimpleXLSX::parse($tempPath)) {
                $rows = $xlsx->rows();
            }
        } else {
            if (($handle = fopen($tempPath, "r")) !== FALSE) {
                while (($data_row = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    $rows[] = array_map('trim', $data_row);
                }
                fclose($handle);
            }
        }

        if (count($rows) > 1) {
            $batchId = uniqid('batch_');
            $pdo->beginTransaction();
            try {
                $stmtInsertData = $pdo->prepare("INSERT INTO imported_data (batch_id, name) VALUES (?, ?)");
                $stmtInsertFile = $pdo->prepare("INSERT INTO imported_files (row_id, label, url) VALUES (?, ?, ?)");

                for ($i = 1; $i < count($rows); $i++) {
                    $name = isset($rows[$i][$data['name_idx']]) ? $rows[$i][$data['name_idx']] : '';
                    if (!empty($name)) {
                        $stmtInsertData->execute([$batchId, $name]);
                        $rowId = $pdo->lastInsertId();

                        foreach ($data['file_mappings'] as $mapping) {
                            $url = isset($rows[$i][$mapping['idx']]) ? $rows[$i][$mapping['idx']] : '';
                            if (!empty($url)) {
                                $stmtInsertFile->execute([$rowId, $mapping['label'], $url]);
                            }
                        }
                    }
                }
                $pdo->commit();
                unlink($tempPath); // Delete temp file
                $response = ['status' => 'success', 'message' => 'Mapping successful', 'batch_id' => $batchId];
            } catch (Exception $e) {
                $pdo->rollBack();
                $response['message'] = 'Database error: ' . $e->getMessage();
            }
        }
        break;

    case 'get_data':
        $stmt = $pdo->query("SELECT * FROM imported_data ORDER BY created_at DESC");
        $data = $stmt->fetchAll();
        // For each row, fetch files
        for ($i = 0; $i < count($data); $i++) {
            $stmtFiles = $pdo->prepare("SELECT label, status FROM imported_files WHERE row_id = ?");
            $stmtFiles->execute([$data[$i]['id']]);
            $data[$i]['files'] = $stmtFiles->fetchAll();
        }
        $response = ['status' => 'success', 'data' => $data];
        break;



    case 'download':
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $fileService = new FileService($pdo);
        $result = $fileService->downloadRowFiles($id);

        if ($result['status'] === 'success') {
            $zipPath = $result['zip_path'];
            $tempDir = $result['temp_dir'];
            $filename = $result['filename'];

            if (file_exists($zipPath)) {
                // Clear any previous output
                if (ob_get_level())
                    ob_end_clean();

                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Content-Transfer-Encoding: binary');
                header('Content-Length: ' . filesize($zipPath));
                header('Cache-Control: must-revalidate');
                header('Pragma: public');

                readfile($zipPath);

                // Cleanup
                $fileService->deleteDirectory($tempDir);
                exit; // Stop further execution to prevent JSON echo
            } else {
                $response['message'] = "ZIP file created but not found on server";
            }
        } else {
            $response = $result;
        }
        break;

    case 'get_logs':
        $stmt = $pdo->query("SELECT * FROM download_logs ORDER BY created_at DESC LIMIT 50");
        $logs = $stmt->fetchAll();
        $response = ['status' => 'success', 'logs' => $logs];
        break;

    case 'get_stats':
        $totalImported = $pdo->query("SELECT COUNT(*) FROM imported_data")->fetchColumn();
        $successDownloads = $pdo->query("SELECT COUNT(*) FROM download_logs WHERE status = 'success'")->fetchColumn();
        $failedDownloads = $pdo->query("SELECT COUNT(*) FROM download_logs WHERE status = 'failed'")->fetchColumn();
        $response = [
            'status' => 'success',
            'stats' => [
                'total_imported' => $totalImported,
                'success_downloads' => $successDownloads,
                'failed_downloads' => $failedDownloads
            ]
        ];
        break;
}

echo json_encode($response);