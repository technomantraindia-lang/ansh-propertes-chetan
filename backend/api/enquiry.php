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

    $firstName = trim((string) ($data['first_name'] ?? ''));
    $lastName = trim((string) ($data['last_name'] ?? ''));
    $email = trim((string) ($data['email'] ?? ''));
    $countryCode = trim((string) ($data['country_code'] ?? '+91'));
    $phone = trim((string) ($data['phone'] ?? ''));
    $purpose = trim((string) ($data['purpose'] ?? ''));
    $propertyType = trim((string) ($data['property_type'] ?? ''));
    $propertyName = trim((string) ($data['property_name'] ?? ''));
    $budget = trim((string) ($data['budget'] ?? ''));
    $message = trim((string) ($data['message'] ?? ''));

    if ($firstName === '' || $lastName === '' || $email === '' || $phone === '' || $purpose === '' || $propertyType === '' || $propertyName === '' || $budget === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please fill all required fields.']);
        exit;
    }

    $pdo = Database::connection();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `enquiries` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `first_name` VARCHAR(120) NOT NULL,
            `last_name` VARCHAR(120) NOT NULL,
            `email` VARCHAR(190) NOT NULL,
            `country_code` VARCHAR(16) NOT NULL DEFAULT '+91',
            `phone` VARCHAR(40) NOT NULL,
            `purpose` VARCHAR(80) NOT NULL,
            `property_type` VARCHAR(120) NOT NULL,
            `property_name` VARCHAR(255) NOT NULL,
            `budget` VARCHAR(120) NOT NULL,
            `message` TEXT NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $stmt = $pdo->prepare("
        INSERT INTO `enquiries` (
            `first_name`, `last_name`, `email`, `country_code`, `phone`,
            `purpose`, `property_type`, `property_name`, `budget`, `message`
        ) VALUES (
            :first_name, :last_name, :email, :country_code, :phone,
            :purpose, :property_type, :property_name, :budget, :message
        )
    ");
    $stmt->execute([
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':email' => $email,
        ':country_code' => $countryCode,
        ':phone' => $phone,
        ':purpose' => $purpose,
        ':property_type' => $propertyType,
        ':property_name' => $propertyName,
        ':budget' => $budget,
        ':message' => $message,
    ]);

    echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not save enquiry right now.']);
}
