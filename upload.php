<?php
require 'db.php';

header('Content-Type: application/json');

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(["error" => "Invalid request method"], 405);
}

// Validate required fields
$missing = [];
if (!isset($_POST['fileName']) || $_POST['fileName'] === '') $missing[] = 'fileName';
if (!isset($_POST['chunkIndex']) || $_POST['chunkIndex'] === '') $missing[] = 'chunkIndex';
if (!isset($_POST['totalChunks']) || $_POST['totalChunks'] === '') $missing[] = 'totalChunks';
if (empty($_FILES['file'])) $missing[] = 'file';

if (!empty($missing)) {
    error_log("Missing fields: " . implode(', ', $missing));
    error_log("POST data: " . json_encode($_POST));
    error_log("FILES data: " . json_encode($_FILES));
    jsonResponse(["error" => "Missing required fields: " . implode(', ', $missing)], 400);
}

$fileName = sanitizeFilename($_POST['fileName']);
$chunkIndex = (int)$_POST['chunkIndex'];
$totalChunks = (int)$_POST['totalChunks'];

// Validate chunk index and total chunks
if ($chunkIndex < 0 || $chunkIndex >= $totalChunks || $totalChunks <= 0) {
    jsonResponse(["error" => "Invalid chunk index or total chunks"], 400);
}

// Check for upload errors
if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    jsonResponse(["error" => "File upload error: " . $_FILES['file']['error']], 400);
}

// Validate file size (max 5MB per chunk)
$maxChunkSize = 5 * 1024 * 1024;
if ($_FILES['file']['size'] > $maxChunkSize) {
    jsonResponse(["error" => "Chunk size exceeds limit"], 400);
}

// Validate MIME type using multiple methods
require_once 'config.php';

// First, try the client-provided MIME type (from File constructor in browser)
$mimeType = $_FILES['file']['type'] ?? '';

// If client didn't provide a type or it's empty, use finfo to detect
if (empty($mimeType) || $mimeType === 'application/octet-stream') {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detectedType = finfo_file($finfo, $_FILES['file']['tmp_name']);
    finfo_close($finfo);
    
    // Only use detected type if it's not octet-stream or if client type was empty
    if (!empty($detectedType) && $detectedType !== 'application/octet-stream') {
        $mimeType = $detectedType;
    } elseif (empty($mimeType)) {
        // For chunks, if we can't detect properly, try to infer from filename
        $pathInfo = pathinfo($fileName);
        $ext = strtolower($pathInfo['extension'] ?? '');
        
        // Map extensions to MIME types
        $extToMime = [
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'flac' => 'audio/flac',
            'ogg' => 'audio/ogg',
            'm4a' => 'audio/mp4',
            'aac' => 'audio/aac',
            'mp4' => 'video/mp4',
            'avi' => 'video/avi',
            'mov' => 'video/quicktime',
            'wmv' => 'video/wmv',
            'flv' => 'video/flv',
            'webm' => 'video/webm',
            'mkv' => 'video/x-matroska',
        ];
        
        $mimeType = $extToMime[$ext] ?? 'application/octet-stream';
    }
}

if (!in_array($mimeType, ALLOWED_MIME_TYPES)) {
    jsonResponse(["error" => "Invalid file type: $mimeType"], 400);
}

// Create uploads directory
$dir = __DIR__ . "/uploads/chunks/";
if (!is_dir($dir)) {
    if (!mkdir($dir, 0755, true)) {
        jsonResponse(["error" => "Failed to create upload directory"], 500);
    }
}

$chunkPath = $dir . $fileName . "_chunk_" . $chunkIndex;

// Check if chunk file already exists and has same size
if (file_exists($chunkPath) && filesize($chunkPath) === $_FILES['file']['size']) {
    jsonResponse(["status" => "ok", "message" => "Chunk already exists"]);
}

// Move uploaded file
if (!move_uploaded_file($_FILES['file']['tmp_name'], $chunkPath)) {
    $error = error_get_last();
    error_log("Failed to move uploaded file to $chunkPath: " . ($error ? $error['message'] : 'Unknown error'));
    jsonResponse(["error" => "Failed to save chunk: " . ($error ? $error['message'] : 'Unknown error')], 500);
}

// Verify chunk was saved
if (!file_exists($chunkPath)) {
    jsonResponse(["error" => "Chunk file not found after save"], 500);
}

try {
    // Check DB for this file
    $stmt = $pdo->prepare("SELECT * FROM uploads WHERE file_name = ?");
    $stmt->execute([$fileName]);
    $file = $stmt->fetch();

    if (!$file) {
        // Create new record
        $stmt = $pdo->prepare("
            INSERT INTO uploads (file_name, total_chunks, uploaded_chunks, uploaded_chunk_indexes, status, created_at)
            VALUES (?, ?, 1, ?, 'uploading', NOW())
        ");
        $stmt->execute([$fileName, $totalChunks, (string)$chunkIndex]);
    } else {
        // Update existing record
        $indexes = $file['uploaded_chunk_indexes']
            ? array_map('intval', explode(",", $file['uploaded_chunk_indexes']))
            : [];

        if (!in_array($chunkIndex, $indexes)) {
            $indexes[] = $chunkIndex;
            sort($indexes);

            $stmt = $pdo->prepare("
                UPDATE uploads 
                SET uploaded_chunks = ?,
                    uploaded_chunk_indexes = ?
                WHERE file_name = ?
            ");
            $stmt->execute([count($indexes), implode(",", $indexes), $fileName]);
        }
    }

    jsonResponse(["status" => "ok", "message" => "Chunk uploaded successfully"]);

} catch (Exception $e) {
    jsonResponse(["error" => "Database error: " . $e->getMessage()], 500);
}
?>