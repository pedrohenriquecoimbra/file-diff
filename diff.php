<?php
// Suppress warnings and errors from output
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

// Handle GET requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'success' => false,
        'error' => 'This endpoint only accepts POST requests with file uploads'
    ]);
    exit;
}

try {
    // Check if files were uploaded
    if (!isset($_FILES['file1']) || !isset($_FILES['file2'])) {
        throw new Exception('Both files are required');
    }

    $file1 = $_FILES['file1'];
    $file2 = $_FILES['file2'];

    // Validate file uploads
    if ($file1['error'] !== UPLOAD_ERR_OK || $file2['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('File upload error');
    }

    // Create temporary directory
    $tempDir = sys_get_temp_dir() . '/file_diff_' . uniqid();
    if (!mkdir($tempDir, 0755, true)) {
        throw new Exception('Failed to create temporary directory');
    }

    // Register cleanup function
    register_shutdown_function(function() use ($tempDir) {
        if (is_dir($tempDir)) {
            // Remove all files and subdirectories recursively
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($tempDir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            
            foreach ($files as $fileinfo) {
                if ($fileinfo->isDir()) {
                    @rmdir($fileinfo->getRealPath());
                } else {
                    @unlink($fileinfo->getRealPath());
                }
            }
            @rmdir($tempDir);
        }
    });

    // Move uploaded files to temp directory
    $tempFile1 = $tempDir . '/file1';
    $tempFile2 = $tempDir . '/file2';

    if (!move_uploaded_file($file1['tmp_name'], $tempFile1)) {
        throw new Exception('Failed to save first file');
    }

    if (!move_uploaded_file($file2['tmp_name'], $tempFile2)) {
        throw new Exception('Failed to save second file');
    }

    // Initialize git repository in temp directory
    $gitInit = shell_exec('cd ' . escapeshellarg($tempDir) . ' && git init 2>&1');
    if (strpos($gitInit, 'Initialized') === false) {
        throw new Exception('Failed to initialize git repository: ' . $gitInit);
    }

    // Configure git user
    shell_exec('cd ' . escapeshellarg($tempDir) . ' && git config user.name "File Diff Tool"');
    shell_exec('cd ' . escapeshellarg($tempDir) . ' && git config user.email "diff@example.com"');

    // Add first file to git
    $addResult = shell_exec('cd ' . escapeshellarg($tempDir) . ' && git add file1 2>&1');
    $commitResult = shell_exec('cd ' . escapeshellarg($tempDir) . ' && git commit -m "Initial file" 2>&1');
    
    if (strpos($commitResult, 'nothing to commit') !== false && strpos($commitResult, 'created') === false) {
        // Try again with explicit file
        $commitResult = shell_exec('cd ' . escapeshellarg($tempDir) . ' && git commit file1 -m "Initial file" 2>&1');
    }

    // Copy second file over first file
    if (!copy($tempFile2, $tempFile1)) {
        throw new Exception('Failed to copy second file');
    }

    // Get git diff
    $diff = shell_exec('cd ' . escapeshellarg($tempDir) . ' && git diff file1 2>&1');

    // Clean up the diff output to make it more readable
    $diffLines = explode("\n", $diff);
    $cleanedDiff = [];
    $inDiff = false;

    foreach ($diffLines as $line) {
        // Skip git diff header lines except the actual diff content
        if (strpos($line, 'diff --git') === 0) {
            continue;
        }
        if (strpos($line, 'index ') === 0) {
            continue;
        }
        if (strpos($line, '--- ') === 0) {
            continue;
        }
        if (strpos($line, '+++ ') === 0) {
            continue;
        }
        
        // Include the rest (actual diff content)
        $cleanedDiff[] = $line;
    }

    $finalDiff = implode("\n", $cleanedDiff);

    // If no differences found, try a direct comparison
    if (empty(trim($finalDiff))) {
        $content1 = file_get_contents($tempFile1);
        $content2 = file_get_contents($tempFile2);
        
        if ($content1 !== $content2) {
            // Files are different but git didn't detect it (possibly binary files)
            $finalDiff = "Files are different but git diff could not generate a readable diff.\n";
            $finalDiff .= "This might be due to binary file format or encoding differences.\n\n";
            $finalDiff .= "File 1 size: " . strlen($content1) . " bytes\n";
            $finalDiff .= "File 2 size: " . strlen($content2) . " bytes";
        }
    }

    echo json_encode([
        'success' => true,
        'diff' => $finalDiff
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
