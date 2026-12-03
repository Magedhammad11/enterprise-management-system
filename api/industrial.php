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
    $stmt = $pdo->query('SELECT id, name, description, category, price, product_image, available_quantity, specifications FROM industrial_products ORDER BY id DESC');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $products = [];
    foreach ($rows as $r) {
        $products[] = [
            'id' => (int)$r['id'],
            'name' => $r['name'],
            'description' => $r['description'],
            'category' => $r['category'],
            'price' => isset($r['price']) ? (float)$r['price'] : null,
            'image' => buildImageUrl($r['product_image'], 'uploads/products'),
            'available_quantity' => (int)$r['available_quantity'],
            'specifications' => $r['specifications']
        ];
    }

    echo json_encode(['success' => true, 'data' => $products]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error', 'error' => $e->getMessage()]);
}
