<?php
require 'db.php';

header('Content-Type: application/json');

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(["error" => "Invalid request method"], 405);
}

if (empty($_GET['fileName'])) {
    jsonResponse(["error" => "Missing fileName parameter"], 400);
}

$fileName = sanitizeFilename($_GET['fileName']);

try {
    $stmt = $pdo->prepare("SELECT uploaded_chunk_indexes FROM uploads WHERE file_name = ?");
    $stmt->execute([$fileName]);
    $file = $stmt->fetch();

    if ($file && $file['uploaded_chunk_indexes']) {
        $indexes = array_map('intval', explode(",", $file['uploaded_chunk_indexes']));
        jsonResponse(["uploaded" => $indexes]);
    } else {
        jsonResponse(["uploaded" => []]);
    }

} catch (Exception $e) {
    jsonResponse(["error" => "Database error: " . $e->getMessage()], 500);
}
?>