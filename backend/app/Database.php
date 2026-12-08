<?php

declare(strict_types=1);

namespace App;

use PDO;

require_once __DIR__ . '/Config.php';

class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $uploadDir = Config::UPLOAD_DIR;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $host = getenv('ANSH_DB_HOST') ?: Config::DB_HOST;
        $port = (int) (getenv('ANSH_DB_PORT') ?: Config::DB_PORT);
        $dbName = getenv('ANSH_DB_NAME') ?: Config::DB_NAME;
        $user = getenv('ANSH_DB_USER') ?: Config::DB_USER;
        $pass = getenv('ANSH_DB_PASS') !== false ? (string) getenv('ANSH_DB_PASS') : Config::DB_PASS;
        $charset = Config::DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $serverDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $host, $port, $charset);
        $serverPdo = new PDO($serverDsn, $user, $pass, $options);
        $safeDb = str_replace('`', '', $dbName);
        $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $serverPdo = null;

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbName, $charset);
        $pdo = new PDO($dsn, $user, $pass, $options);

        self::migrate($pdo);
        self::$pdo = $pdo;

        return self::$pdo;
    }

    private static function migrate(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `users` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(150) NOT NULL,
                `email` VARCHAR(190) NOT NULL,
                `password_hash` VARCHAR(255) NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_users_email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `properties` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(255) NOT NULL,
                `category` VARCHAR(100) NOT NULL,
                `listing_type` VARCHAR(100) NOT NULL DEFAULT 'For Sale',
                `property_type` VARCHAR(100) NOT NULL DEFAULT 'Apartment',
                `price` VARCHAR(120) NOT NULL,
                `configuration` VARCHAR(150) NOT NULL DEFAULT '',
                `bathrooms` VARCHAR(150) NOT NULL DEFAULT '',
                `area` VARCHAR(150) NOT NULL DEFAULT '',
                `parking` VARCHAR(150) NOT NULL DEFAULT '',
                `possession` VARCHAR(150) NOT NULL DEFAULT '',
                `location` VARCHAR(255) NOT NULL DEFAULT '',
                `description` TEXT NOT NULL,
                `image_path` VARCHAR(500) NOT NULL DEFAULT '',
                `is_featured` TINYINT(1) NOT NULL DEFAULT 1,
                `is_seeded` TINYINT(1) NOT NULL DEFAULT 0,
                `seed_key` VARCHAR(255) NOT NULL DEFAULT '',
                `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_properties_cat_status` (`category`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `settings` (
                `setting_key` VARCHAR(120) NOT NULL,
                `setting_value` TEXT NOT NULL,
                PRIMARY KEY (`setting_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Ensure default admin exists
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM `users` WHERE `email` = :email');
        $stmt->execute([':email' => Config::DEFAULT_ADMIN_EMAIL]);
        if ((int) $stmt->fetchColumn() === 0) {
            $insert = $pdo->prepare('INSERT INTO `users` (`name`, `email`, `password_hash`) VALUES (:name, :email, :hash)');
            $insert->execute([
                ':name' => Config::DEFAULT_ADMIN_NAME,
                ':email' => Config::DEFAULT_ADMIN_EMAIL,
                ':hash' => password_hash(Config::DEFAULT_ADMIN_PASSWORD, PASSWORD_DEFAULT),
            ]);
        }

        // Seed existing properties once if not yet seeded in MySQL
        $seedFlag = $pdo->prepare("SELECT `setting_value` FROM `settings` WHERE `setting_key` = 'seeded_existing_v2' LIMIT 1");
        $seedFlag->execute();
        if ($seedFlag->fetchColumn() !== '1') {
            $seedFile = __DIR__ . '/seed_properties.json';
            if (is_file($seedFile)) {
                $items = json_decode((string) file_get_contents($seedFile), true);
                if (is_array($items)) {
                    $pdo->exec("DELETE FROM `properties` WHERE `is_seeded` = 1;");
                    $ins = $pdo->prepare("
                        INSERT INTO `properties` (
                            `title`, `category`, `listing_type`, `property_type`, `price`,
                            `configuration`, `bathrooms`, `area`, `parking`, `possession`, `location`,
                            `description`, `image_path`, `is_featured`, `is_seeded`, `seed_key`, `status`
                        ) VALUES (
                            :title, :category, :listing_type, :property_type, :price,
                            :configuration, :bathrooms, :area, :parking, :possession, :location,
                            :description, :image_path, :is_featured, 1, :seed_key, :status
                        )
                    ");
                    foreach ($items as $item) {
                        $ins->execute([
                            ':title' => $item['title'],
                            ':category' => $item['category'],
                            ':listing_type' => $item['listing_type'],
                            ':property_type' => $item['property_type'],
                            ':price' => $item['price'],
                            ':configuration' => $item['configuration'] ?? '',
                            ':bathrooms' => $item['bathrooms'] ?? '',
                            ':area' => $item['area'] ?? '',
                            ':parking' => $item['parking'] ?? '',
                            ':possession' => $item['possession'] ?? '',
                            ':location' => $item['location'] ?? '',
                            ':description' => $item['description'] ?? '',
                            ':image_path' => $item['image_path'] ?? '',
                            ':is_featured' => !empty($item['is_featured']) ? 1 : 0,
                            ':seed_key' => strtolower(trim((string) $item['title'])),
                            ':status' => $item['status'] ?? 'active',
                        ]);
                    }
                }
            }
            $pdo->prepare("
                INSERT INTO `settings` (`setting_key`, `setting_value`)
                VALUES ('seeded_existing_v2', '1')
                ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)
            ")->execute();
        }
    }
}
