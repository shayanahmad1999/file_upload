<?php
/**
 * MediaFlow - Setup Verification Script
 * 
 * Run this script to verify that all required directories exist
 * and have proper permissions.
 * 
 * Access: http://localhost/file_upload/verify.php
 */

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>MediaFlow - Setup Verification</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0f172a;
            color: #f1f5f9;
            padding: 2rem;
            max-width: 900px;
            margin: 0 auto;
        }
        h1 {
            color: #6366f1;
            text-align: center;
        }
        .check-item {
            background: #1e293b;
            border: 1px solid #334155;
            padding: 1.5rem;
            margin: 1rem 0;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .check-label {
            font-weight: 600;
        }
        .status {
            padding: 0.5rem 1rem;
            border-radius: 4px;
            font-weight: 600;
        }
        .status.ok {
            background: #10b981;
            color: white;
        }
        .status.warning {
            background: #f59e0b;
            color: white;
        }
        .status.error {
            background: #ef4444;
            color: white;
        }
        .action-button {
            background: #6366f1;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            margin-left: 1rem;
        }
        .action-button:hover {
            background: #4f46e5;
        }
        .action-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .summary {
            background: #1e293b;
            border-left: 4px solid #6366f1;
            padding: 1.5rem;
            margin: 2rem 0;
            border-radius: 4px;
        }
        .code {
            background: #0f172a;
            border: 1px solid #334155;
            padding: 1rem;
            border-radius: 4px;
            font-family: monospace;
            overflow-x: auto;
            margin: 1rem 0;
        }
    </style>
</head>
<body>
    <h1>� MediaFlow - Setup Verification</h1>";

$baseDir = __DIR__;
$checks = [];

// Check 1: uploads directory
$uploadsDir = $baseDir . "/uploads";
$uploadsOk = is_dir($uploadsDir) && is_writable($uploadsDir);

if (!is_dir($uploadsDir)) {
    @mkdir($uploadsDir, 0755, true);
    $uploadsOk = is_dir($uploadsDir) && is_writable($uploadsDir);
}

$checks[] = [
    'name' => 'uploads/ directory',
    'path' => '/uploads',
    'exists' => is_dir($uploadsDir),
    'writable' => is_writable($uploadsDir),
];

// Check 2: uploads/chunks directory
$chunksDir = $baseDir . "/uploads/chunks";
$chunksOk = is_dir($chunksDir) && is_writable($chunksDir);

if (!is_dir($chunksDir)) {
    @mkdir($chunksDir, 0755, true);
    $chunksOk = is_dir($chunksDir) && is_writable($chunksDir);
}

$checks[] = [
    'name' => 'uploads/chunks/ directory',
    'path' => '/uploads/chunks',
    'exists' => is_dir($chunksDir),
    'writable' => is_writable($chunksDir),
];

// Check 3: Database connection
try {
    require_once __DIR__ . '/db.php';
    $checks[] = [
        'name' => 'Database connection',
        'path' => 'Database',
        'exists' => true,
        'writable' => true,
        'status' => 'Connected',
    ];
    $dbOk = true;
} catch (Exception $e) {
    $checks[] = [
        'name' => 'Database connection',
        'path' => 'Database',
        'exists' => false,
        'writable' => false,
        'error' => $e->getMessage(),
    ];
    $dbOk = false;
}

// Check 4: Required PHP functions
$functions = ['finfo_open', 'json_encode', 'stream_copy_to_stream', 'fopen', 'fread', 'fwrite'];
$allFunctionsExist = true;
$missingFunctions = [];

foreach ($functions as $func) {
    if (!function_exists($func)) {
        $allFunctionsExist = false;
        $missingFunctions[] = $func;
    }
}

$checks[] = [
    'name' => 'PHP functions',
    'path' => 'PHP',
    'exists' => $allFunctionsExist,
    'writable' => $allFunctionsExist,
    'items' => $missingFunctions,
];

// Display checks
foreach ($checks as $check) {
    $ok = $check['exists'] && $check['writable'];
    $statusClass = $ok ? 'ok' : 'error';
    $statusText = $ok ? '✓ OK' : '✗ FAILED';
    
    echo "<div class='check-item'>
        <div>
            <div class='check-label'>{$check['name']}</div>
            <div style='color: #cbd5e1; font-size: 0.9rem;'>{$check['path']}</div>";
    
    if (!empty($check['error'])) {
        echo "<div style='color: #ef4444; font-size: 0.85rem; margin-top: 0.5rem;'>Error: {$check['error']}</div>";
    }
    
    if (!empty($check['items'])) {
        echo "<div style='color: #ef4444; font-size: 0.85rem; margin-top: 0.5rem;'>Missing: " . implode(', ', $check['items']) . "</div>";
    }
    
    echo "</div>
        <span class='status $statusClass'>$statusText</span>
    </div>";
}

// Summary
$allOk = $uploadsOk && $chunksOk && $dbOk && $allFunctionsExist;
$summaryClass = $allOk ? 'ok' : 'error';
$summaryText = $allOk ? '✓ All checks passed!' : '✗ Some checks failed!';

echo "<div class='summary' style='border-left-color: " . ($allOk ? '#10b981' : '#ef4444') . "'>
    <strong style='color: " . ($allOk ? '#10b981' : '#ef4444') . "'>$summaryText</strong>";

if (!$uploadsOk || !$chunksOk) {
    echo "<p style='margin-top: 1rem;'>Try running these commands to fix permissions:</p>
    <div class='code'>
chmod -R 755 uploads/<br>
chmod -R 755 uploads/chunks/
    </div>";
}

if (!$allOk) {
    echo "<p style='margin-top: 1rem;'><strong>Next steps:</strong></p>
    <ul>
        <li>Check folder permissions (especially uploads/ and uploads/chunks/)</li>
        <li>Verify PHP extensions are installed (fileinfo, etc.)</li>
        <li>Verify database connection and credentials in db.php</li>
        <li>Run: <code>mkdir -p uploads/chunks && chmod -R 755 uploads</code></li>
    </ul>";
} else {
    echo "<p style='margin-top: 1rem;'>✓ Your MediaFlow setup is ready! You can now upload audio and video files.</p>";
}

echo "</div>";

// Auto-fix attempt
if (!$uploadsOk) {
    @mkdir($uploadsDir, 0755, true);
    @chmod($uploadsDir, 0755);
}

if (!$chunksOk) {
    @mkdir($chunksDir, 0755, true);
    @chmod($chunksDir, 0755);
}

echo "</body>
</html>";
?>
