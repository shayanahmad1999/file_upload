<?php
require 'db.php';

header('Content-Type: application/json');

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(["error" => "Invalid request method"], 405);
}

// Get pagination parameters
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;  // Results per page
$offset = ($page - 1) * $limit;

// Get search parameter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Validate search input
if (strlen($search) > 255) {
    jsonResponse(["error" => "Search query too long"], 400);
}

try {
    $stmt = null;

    if ($search) {
        // Prepare search with LIKE pattern - use named parameters only
        $searchPattern = "%{$search}%";
        $stmt = $pdo->prepare("
            SELECT id, file_name, file_size, status, created_at, updated_at
            FROM uploads 
            WHERE file_name ILIKE :searchPattern AND status = 'completed'
            ORDER BY created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':searchPattern', $searchPattern, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        // Get all completed uploads - use named parameters only
        $stmt = $pdo->prepare("
            SELECT id, file_name, file_size, status, created_at, updated_at
            FROM uploads 
            WHERE status = 'completed'
            ORDER BY created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
    }

    $data = $stmt->fetchAll();

    // Ensure data is an array
    if (!is_array($data)) {
        $data = [];
    }

    // Format file sizes
    foreach ($data as &$file) {
        if (isset($file['file_size'])) {
            $file['file_size_formatted'] = formatBytes($file['file_size']);
        }
    }
    unset($file); // Break reference

    // Always return array, even if empty
    jsonResponse($data);

} catch (Exception $e) {
    jsonResponse(["error" => "Database error: " . $e->getMessage()], 500);
}

// Helper function to format bytes
function formatBytes($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));

    return round($bytes, 2) . ' ' . $units[$pow];
}
?>