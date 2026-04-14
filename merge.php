<?php
require 'db.php';

header('Content-Type: application/json');

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(["error" => "Invalid request method"], 405);
}

// Get JSON data
$data = json_decode(file_get_contents("php://input"), true);

if (!$data || empty($data['fileName']) || empty($data['totalChunks'])) {
    jsonResponse(["error" => "Invalid request body"], 400);
}

$fileName = sanitizeFilename($data['fileName']);
$totalChunks = (int)$data['totalChunks'];

if ($totalChunks <= 0) {
    jsonResponse(["error" => "Invalid total chunks"], 400);
}

try {
    $chunkDir = __DIR__ . "/uploads/chunks/";
    $finalDir = __DIR__ . "/uploads/";

    // Ensure directories exist and are writable
    if (!is_dir($chunkDir)) {
        if (!@mkdir($chunkDir, 0755, true)) {
            jsonResponse(["error" => "Chunk directory does not exist and cannot be created"], 500);
        }
    }

    if (!is_dir($finalDir)) {
        if (!@mkdir($finalDir, 0755, true)) {
            jsonResponse(["error" => "Output directory does not exist and cannot be created"], 500);
        }
    }

    // Check if directories are writable
    if (!is_writable($finalDir)) {
        jsonResponse(["error" => "Output directory is not writable. Check permissions."], 500);
    }

    // Check if all chunks exist
    $missingChunks = [];
    for ($i = 0; $i < $totalChunks; $i++) {
        $chunk = $chunkDir . $fileName . "_chunk_" . $i;
        if (!file_exists($chunk)) {
            $missingChunks[] = $i;
        }
    }

    if (!empty($missingChunks)) {
        // Log for debugging
        error_log("Missing chunks for file $fileName: " . implode(", ", $missingChunks));
        error_log("Chunk directory: $chunkDir");
        error_log("Files in chunk directory: " . implode(", ", scandir($chunkDir)));
        jsonResponse(["error" => "Missing chunks: " . implode(", ", $missingChunks)], 409);
    }

    // Merge chunks
    $finalPath = $finalDir . $fileName;
    
    // Check if file already exists and delete it
    if (file_exists($finalPath)) {
        if (!@unlink($finalPath)) {
            jsonResponse(["error" => "Cannot overwrite existing file. Permissions issue?"], 500);
        }
    }

    // Open output file for writing
    $out = @fopen($finalPath, "wb");
    if (!$out) {
        jsonResponse(["error" => "Cannot open output file for writing. Check permissions."], 500);
    }

    // Merge all chunks
    for ($i = 0; $i < $totalChunks; $i++) {
        $chunk = $chunkDir . $fileName . "_chunk_" . $i;

        if (!file_exists($chunk)) {
            @fclose($out);
            @unlink($finalPath);
            jsonResponse(["error" => "Chunk $i disappeared during merge"], 500);
        }

        $in = @fopen($chunk, "rb");
        if (!$in) {
            @fclose($out);
            @unlink($finalPath);
            jsonResponse(["error" => "Cannot read chunk $i"], 500);
        }

        $copied = @stream_copy_to_stream($in, $out);
        @fclose($in);

        if ($copied === false) {
            @fclose($out);
            @unlink($finalPath);
            jsonResponse(["error" => "Failed to copy chunk $i to output file"], 500);
        }

        // Delete chunk after successful copy
        if (!@unlink($chunk)) {
            @error_log("Warning: Could not delete chunk file: $i");
        }
    }

    @fclose($out);

    // Verify merged file exists and has content
    if (!file_exists($finalPath)) {
        jsonResponse(["error" => "Merged file was not created"], 500);
    }

    $fileSize = @filesize($finalPath);
    if ($fileSize === false || $fileSize === 0) {
        @unlink($finalPath);
        jsonResponse(["error" => "Merged file is empty or inaccessible"], 500);
    }

    // Update database with completion status
    try {
        $stmt = $pdo->prepare("
            UPDATE uploads 
            SET status = 'completed', file_size = ?, updated_at = NOW()
            WHERE file_name = ?
        ");
        
        if (!$stmt->execute([$fileSize, $fileName])) {
            jsonResponse(["error" => "File merged but database update failed"], 500);
        }
    } catch (Exception $dbError) {
        jsonResponse(["error" => "Database error: " . $dbError->getMessage()], 500);
    }

    jsonResponse(["status" => "merged", "message" => "File merged successfully", "file_size" => $fileSize]);

} catch (Exception $e) {
    jsonResponse(["error" => "Error: " . $e->getMessage()], 500);
}
?>