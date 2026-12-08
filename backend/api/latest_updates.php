<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../app/LatestUpdateRepository.php';

use App\LatestUpdateRepository;

try {
    $updates = LatestUpdateRepository::all(true);
    echo json_encode([
        'ok' => true,
        'count' => count($updates),
        'updates' => $updates,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Failed to load latest updates.',
    ]);
}
