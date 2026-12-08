<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/PropertyRepository.php';

use App\PropertyRepository;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

try {
    $category = isset($_GET['category']) ? trim((string) $_GET['category']) : null;
    $featured = isset($_GET['featured']) && $_GET['featured'] === '1';
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    if ($id > 0) {
        $item = PropertyRepository::find($id);
        if (!$item || $item['status'] !== 'active') {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Property not found']);
            exit;
        }
        echo json_encode(['ok' => true, 'property' => $item], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $items = PropertyRepository::all($category, 'active', $featured);
    echo json_encode([
        'ok' => true,
        'count' => count($items),
        'properties' => $items,
    ], JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
