<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function buildImageUrl($imgPath, $defaultDir) {
    if (!$imgPath) return null;
    if (strpos($imgPath, 'http://') === 0 || strpos($imgPath, 'https://') === 0) return $imgPath;
    $base = rtrim(dirname(getBaseUrl()), '/');
    if (strpos($imgPath, 'uploads/') === 0) {
        return $base . '/' . $imgPath;
    } elseif (strpos($imgPath, '/') === false) {
        return $base . '/' . trim($defaultDir, '/') . '/' . $imgPath;
    } else {
        return $base . '/' . ltrim($imgPath, '/');
    }
}

try {
    $stmt = $pdo->query('SELECT id, title, description, department, student_names, supervisor, project_file, project_image, created_at FROM educational_projects ORDER BY created_at DESC');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $projects = [];
    foreach ($rows as $r) {
        $projects[] = [
            'id' => (int)$r['id'],
            'title' => $r['title'],
            'description' => $r['description'],
            'department' => $r['department'],
            'student_names' => $r['student_names'],
            'supervisor' => $r['supervisor'],
            'file' => buildImageUrl($r['project_file'], 'uploads/projects'),
            'image' => buildImageUrl($r['project_image'], 'uploads/projects'),
            'created_at' => $r['created_at']
        ];
    }

    echo json_encode(['success' => true, 'data' => $projects]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error', 'error' => $e->getMessage()]);
}
