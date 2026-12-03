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
    $stmt = $pdo->query('SELECT id, name, description, price, category, food_image, available_quantity FROM food_items ORDER BY id DESC');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $menu = [];
    foreach ($rows as $r) {
        $menu[] = [
            'id' => (int)$r['id'],
            'name' => $r['name'],
            'description' => $r['description'],
            'price' => (float)$r['price'],
            'category' => $r['category'],
            'image' => buildImageUrl($r['food_image'], 'uploads/food'),
            'available_quantity' => (int)$r['available_quantity']
        ];
    }

    echo json_encode(['success' => true, 'data' => $menu]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error', 'error' => $e->getMessage()]);
}
