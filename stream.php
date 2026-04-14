<?php
require 'db.php';

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit;
}

if (empty($_GET['file'])) {
    http_response_code(400);
    exit;
}

$fileName = sanitizeFilename($_GET['file']);
$downloadMode = isset($_GET['download']) && $_GET['download'] === '1';

$path = "uploads/" . $fileName;

// Security: Prevent directory traversal
if (strpos(realpath($path), realpath("uploads/")) !== 0) {
    http_response_code(403);
    exit;
}

if (!file_exists($path)) {
    http_response_code(404);
    exit;
}

$fileSize = filesize($path);
if ($fileSize === false || $fileSize === 0) {
    http_response_code(404);
    exit;
}

try {
    // Log access
    $stmt = $pdo->prepare("UPDATE uploads SET accessed_at = NOW() WHERE file_name = ?");
    $stmt->execute([$fileName]);
} catch (Exception $e) {
    // Log error but continue serving the file
    error_log("Database update error: " . $e->getMessage());
}

$start = 0;
$end = $fileSize - 1;

// Handle range requests (for streaming/seeking)
if (isset($_SERVER['HTTP_RANGE'])) {
    if (preg_match('/bytes=(\d+)-(\d*)/', $_SERVER['HTTP_RANGE'], $matches)) {
        $start = intval($matches[1]);
        if (!empty($matches[2])) {
            $end = intval($matches[2]);
        }

        if ($start > $end || $start >= $fileSize) {
            http_response_code(416);
            header("Content-Range: bytes */$fileSize");
            exit;
        }

        http_response_code(206);
        header("Content-Range: bytes $start-$end/$fileSize");
    }
}

$length = $end - $start + 1;

// Set headers
header("Content-Type: audio/mpeg");
header("Accept-Ranges: bytes");
header("Content-Length: $length");

if (http_response_code() === 206) {
    header("HTTP/1.1 206 Partial Content");
}

if ($downloadMode) {
    header('Content-Disposition: attachment; filename="' . basename($fileName) . '"');
} else {
    header('Content-Disposition: inline; filename="' . basename($fileName) . '"');
}

// Prevent caching for dynamic content
header("Cache-Control: no-cache, must-revalidate");
header("Expires: 0");

// Stream the file
$fp = fopen($path, 'rb');
if (!$fp) {
    http_response_code(500);
    exit;
}

fseek($fp, $start);
$bytesRead = 0;

while (!feof($fp) && ftell($fp) <= $end) {
    $chunkSize = 8192; // 8KB chunks
    $remainingBytes = $end - ftell($fp) + 1;
    
    if ($remainingBytes < $chunkSize) {
        $chunkSize = $remainingBytes;
    }

    $chunk = fread($fp, $chunkSize);
    if (strlen($chunk) === 0) break;

    echo $chunk;
    $bytesRead += strlen($chunk);

    // Flush output to prevent timeout
    flush();

    // Allow user to interrupt the download
    if (connection_aborted()) {
        fclose($fp);
        exit;
    }
}

fclose($fp);
?>