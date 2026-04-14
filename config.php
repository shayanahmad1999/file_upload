<?php
/**
 * Application Configuration
 * 
 * This file contains all configurable constants and settings
 * for the MediaFlow application.
 */

// ============================================================
// UPLOAD SETTINGS
// ============================================================

// Maximum allowed file size (100 MB)
define('MAX_FILE_SIZE', 100 * 1024 * 1024);

// Chunk size for uploads (5 MB)
define('CHUNK_SIZE', 5 * 1024 * 1024);

// Maximum file size per chunk (5 MB)
define('MAX_CHUNK_SIZE', 5 * 1024 * 1024);

// ============================================================
// ALLOWED FILE TYPES
// ============================================================

define('ALLOWED_MIME_TYPES', [
    // Audio formats
    'audio/mpeg',      // MP3
    'audio/mp3',       // MP3 (alternative)
    'audio/wav',       // WAV
    'audio/x-wav',     // WAV (alternative - used by some browsers)
    'audio/flac',      // FLAC
    'audio/ogg',       // OGG
    'audio/mp4',       // M4A
    'audio/aac',       // AAC
    // Video formats
    'video/mp4',       // MP4
    'video/avi',       // AVI
    'video/quicktime', // MOV (alternative)
    'video/mov',       // MOV
    'video/wmv',       // WMV
    'video/x-msvideo', // AVI (alternative)
    'video/flv',       // FLV
    'video/webm',      // WebM
    'video/x-matroska',// MKV (alternative)
    'video/mkv',       // MKV
]);

define('ALLOWED_EXTENSIONS', [
    // Audio extensions
    'mp3',
    'wav',
    'flac',
    'ogg',
    'm4a',
    'aac',
    // Video extensions
    'mp4',
    'avi',
    'mov',
    'wmv',
    'flv',
    'webm',
    'mkv',
]);

// ============================================================
// DIRECTORY SETTINGS
// ============================================================

define('UPLOADS_DIR', __DIR__ . '/uploads/');
define('CHUNKS_DIR', __DIR__ . '/uploads/chunks/');

// Create directories if they don't exist
if (!is_dir(UPLOADS_DIR)) {
    @mkdir(UPLOADS_DIR, 0755, true);
}
if (!is_dir(CHUNKS_DIR)) {
    @mkdir(CHUNKS_DIR, 0755, true);
}

// ============================================================
// PERFORMANCE SETTINGS
// ============================================================

// Maximum parallel chunk uploads
define('MAX_PARALLEL_UPLOADS', 5);

// Pagination limit
define('PAGINATION_LIMIT', 10);

// ============================================================
// SECURITY SETTINGS
// ============================================================

// Enable HTTPS enforcement (set to true in production)
define('FORCE_HTTPS', false);

// Session timeout in seconds (1 hour)
define('SESSION_TIMEOUT', 3600);

// Enable request logging
define('ENABLE_LOGGING', true);

define('LOG_DIR', __DIR__ . '/logs/');

// ============================================================
// DATABASE SETTINGS
// ============================================================

// Note: These should be loaded from environment variables in production
// See .env.example for the proper way to configure this

define('DB_CONFIG', [
    'host'   => getenv('DB_HOST') ?: 'localhost',
    'port'   => getenv('DB_PORT') ?: '5432',
    'dbname' => getenv('DB_NAME') ?: 'file_upload',
    'user'   => getenv('DB_USER') ?: 'postgres',
    'pass'   => getenv('DB_PASS') ?: '1013',
]);

// ============================================================
// ERROR HANDLING
// ============================================================

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', '0'); // Don't display errors to users
ini_set('log_errors', '1');

if (ENABLE_LOGGING && !is_dir(LOG_DIR)) {
    @mkdir(LOG_DIR, 0755, true);
}

// ============================================================
// TIMING SETTINGS
// ============================================================

// Maximum upload execution time (30 minutes)
set_time_limit(1800);

// Maximum input time (30 minutes)
ini_set('max_input_time', 1800);

// ============================================================
// FILE UPLOAD SETTINGS
// ============================================================

// Maximum POST size (100 MB)
ini_set('post_max_size', '100M');

// Maximum upload file size (100 MB)
ini_set('upload_max_filesize', '100M');

// Temporary upload directory
if (!ini_get('upload_tmp_dir')) {
    ini_set('upload_tmp_dir', sys_get_temp_dir());
}

// ============================================================
// HELPER FUNCTIONS
// ============================================================

/**
 * Get application config value
 * 
 * @param string $key Config key
 * @param mixed $default Default value if key not found
 * @return mixed Config value
 */
function config($key, $default = null) {
    $config = [
        'max_file_size' => MAX_FILE_SIZE,
        'chunk_size' => CHUNK_SIZE,
        'uploads_dir' => UPLOADS_DIR,
        'chunks_dir' => CHUNKS_DIR,
        'max_parallel' => MAX_PARALLEL_UPLOADS,
        'pagination_limit' => PAGINATION_LIMIT,
    ];

    return isset($config[$key]) ? $config[$key] : $default;
}

/**
 * Convert bytes to human readable format
 * 
 * @param int $bytes Number of bytes
 * @return string Formatted size
 */
function formatBytes($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));

    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * Get safe filename
 * 
 * @param string $filename Original filename
 * @return string Safe filename
 */
function getSafeFilename($filename) {
    // Remove path information
    $filename = basename($filename);
    
    // Replace unsafe characters
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    
    // Remove multiple consecutive underscores
    $filename = preg_replace('/_+/', '_', $filename);
    
    // Remove leading/trailing underscores
    $filename = trim($filename, '_');
    
    return $filename;
}

/**
 * Log message to file
 * 
 * @param string $message Message to log
 * @param string $level Log level (info, warning, error)
 * @return void
 */
function logMessage($message, $level = 'info') {
    if (!ENABLE_LOGGING) {
        return;
    }

    $timestamp = date('Y-m-d H:i:s');
    $logLevel = strtoupper($level);
    $logMessage = "[$timestamp] [$logLevel] $message\n";
    
    $logFile = LOG_DIR . date('Y-m-d') . '.log';
    
    @file_put_contents($logFile, $logMessage, FILE_APPEND);
}
?>
