<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../app/Database.php';

use App\Database;

try {
    $raw = file_get_contents('php://input');
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $name = trim((string) ($data['name'] ?? ''));
    $phone = trim((string) ($data['phone'] ?? ''));
    $email = trim((string) ($data['email'] ?? ''));
    $purpose = trim((string) ($data['purpose'] ?? ''));
    $message = trim((string) ($data['message'] ?? ''));

    if ($name === '' || $phone === '' || $email === '' || $purpose === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please fill all required fields (*).']);
        exit;
    }

    $pdo = Database::connection();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `contact_messages` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(150) NOT NULL,
            `phone` VARCHAR(40) NOT NULL,
            `email` VARCHAR(190) NOT NULL,
            `purpose` VARCHAR(80) NOT NULL,
            `message` TEXT NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $stmt = $pdo->prepare("
        INSERT INTO `contact_messages` (`name`, `phone`, `email`, `purpose`, `message`)
        VALUES (:name, :phone, :email, :purpose, :message)
    ");
    $stmt->execute([
        ':name' => $name,
        ':phone' => $phone,
        ':email' => $email,
        ':purpose' => $purpose,
        ':message' => $message,
    ]);

    echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not send message right now.']);
}
