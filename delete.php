<?php
require 'db.php';

header('Content-Type: application/json');

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    jsonResponse(["error" => "Invalid request method"], 405);
}

// Get file name from query parameter
if (empty($_GET['fileName'])) {
    jsonResponse(["error" => "Missing fileName parameter"], 400);
}

$fileName = sanitizeFilename($_GET['fileName']);

try {
    // Start transaction
    $pdo->beginTransaction();

    // Delete from database
    $stmt = $pdo->prepare("DELETE FROM uploads WHERE file_name = ?");
    $stmt->execute([$fileName]);

    if ($stmt->rowCount() === 0) {
        $pdo->rollBack();
        jsonResponse(["error" => "File not found"], 404);
    }

    // Delete physical file if it exists
    $filePath = __DIR__ . "/uploads/" . $fileName;
    if (file_exists($filePath)) {
        if (!unlink($filePath)) {
            error_log("Failed to delete file: $filePath");
            // Don't fail the request if file deletion fails, just log it
        }
    }

    // Delete chunks directory if it exists
    $chunksDir = __DIR__ . "/uploads/chunks/";
    $chunkFiles = glob($chunksDir . $fileName . "_chunk_*");
    foreach ($chunkFiles as $chunkFile) {
        if (file_exists($chunkFile)) {
            unlink($chunkFile);
        }
    }

    $pdo->commit();
    jsonResponse(["status" => "deleted", "message" => "File deleted successfully"]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(["error" => "Database error: " . $e->getMessage()], 500);
}
?>