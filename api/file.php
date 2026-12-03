<?php
// خدمة آمنة للملفات: تعطي Content-Disposition للتحميل
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../includes/config.php';

$fileParam = isset($_GET['file']) ? trim($_GET['file']) : null;
if (!$fileParam) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing file parameter']);
    exit;
}

// Reject suspicious paths
if (strpos($fileParam, '..') !== false) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid file path']);
    exit;
}

$uploadsRoot = realpath(__DIR__ . '/../uploads');

// If caller passed a path (uploads/...), resolve directly; otherwise try common upload folders
$candidates = [];
if (strpos($fileParam, '/') !== false) {
    $candidates[] = realpath(__DIR__ . '/../' . ltrim($fileParam, '/'));
} else {
    $candidates[] = realpath(__DIR__ . '/../uploads/projects/' . $fileParam);
    $candidates[] = realpath(__DIR__ . '/../uploads/food/' . $fileParam);
    $candidates[] = realpath(__DIR__ . '/../uploads/products/' . $fileParam);
    $candidates[] = realpath(__DIR__ . '/../uploads/' . $fileParam);
}

$target = null;
foreach ($candidates as $cand) {
    if (!$cand) continue;
    if (strpos($cand, $uploadsRoot) !== 0) continue; // ensure inside uploads
    if (is_file($cand) && is_readable($cand)) { $target = $cand; break; }
}

if (!$target) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'File not found']);
    exit;
}

$basename = basename($target);
// Determine mime type
if (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $target);
    finfo_close($finfo);
} else {
    $mime = mime_content_type($target);
}

// Force download
header('Content-Description: File Transfer');
header('Content-Type: ' . ($mime ?: 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . rawurldecode($basename) . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($target));

// Clear output buffer and read the file
if (ob_get_level()) ob_end_clean();
readfile($target);
exit;
