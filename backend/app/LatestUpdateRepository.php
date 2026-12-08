<?php

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/Database.php';

class LatestUpdateRepository
{
    public static function extractYoutubeId(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
            return $url;
        }
        $patterns = [
            '/(?:youtube\.com\/watch\?(?:.*&)?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/|youtube\.com\/live\/)([a-zA-Z0-9_-]{11})/i',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $m)) {
                return $m[1];
            }
        }
        return '';
    }

    private static function ensureTable(): \PDO
    {
        $pdo = Database::connection();
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `latest_updates` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(255) NOT NULL DEFAULT '',
                `youtube_url` VARCHAR(500) NOT NULL,
                `video_id` VARCHAR(32) NOT NULL,
                `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $chk = $pdo->prepare("SELECT `setting_value` FROM `settings` WHERE `setting_key` = 'seeded_updates_v1' LIMIT 1");
        $chk->execute();
        if ($chk->fetchColumn() !== '1') {
            $count = (int) $pdo->query("SELECT COUNT(*) FROM `latest_updates`")->fetchColumn();
            if ($count === 0) {
                $ins = $pdo->prepare("INSERT INTO `latest_updates` (`title`, `youtube_url`, `video_id`, `status`) VALUES (:t, :u, :v, 'active')");
                $ins->execute([
                    ':t' => 'Ansh Properties Project Showcase',
                    ':u' => 'https://www.youtube.com/watch?v=XHOmBV4js_E',
                    ':v' => 'XHOmBV4js_E',
                ]);
            }
            $pdo->prepare("
                INSERT INTO `settings` (`setting_key`, `setting_value`)
                VALUES ('seeded_updates_v1', '1')
                ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)
            ")->execute();
        }

        return $pdo;
    }

    public static function all(bool $onlyActive = false): array
    {
        $pdo = self::ensureTable();
        $sql = 'SELECT * FROM `latest_updates`';
        if ($onlyActive) {
            $sql .= " WHERE `status` = 'active'";
        }
        $sql .= ' ORDER BY `id` DESC';
        return $pdo->query($sql)->fetchAll();
    }

    public static function create(string $title, string $youtubeUrl): array
    {
        $videoId = self::extractYoutubeId($youtubeUrl);
        if ($videoId === '') {
            return ['ok' => false, 'error' => 'Please enter a valid YouTube video URL (youtube.com/watch?v=..., youtu.be/..., or Shorts link).'];
        }
        $pdo = self::ensureTable();
        $cleanTitle = trim($title) !== '' ? trim($title) : 'Latest Update';
        $stmt = $pdo->prepare("INSERT INTO `latest_updates` (`title`, `youtube_url`, `video_id`, `status`) VALUES (:t, :u, :v, 'active')");
        $stmt->execute([
            ':t' => $cleanTitle,
            ':u' => trim($youtubeUrl),
            ':v' => $videoId,
        ]);
        $id = (int) $pdo->lastInsertId();
        self::syncStaticCache();
        return ['ok' => true, 'id' => $id];
    }

    public static function update(int $id, string $title, string $youtubeUrl): array
    {
        $videoId = self::extractYoutubeId($youtubeUrl);
        if ($videoId === '') {
            return ['ok' => false, 'error' => 'Please enter a valid YouTube video URL.'];
        }
        $pdo = self::ensureTable();
        $cleanTitle = trim($title) !== '' ? trim($title) : 'Latest Update';
        $stmt = $pdo->prepare("UPDATE `latest_updates` SET `title` = :t, `youtube_url` = :u, `video_id` = :v WHERE `id` = :id");
        $stmt->execute([
            ':id' => $id,
            ':t' => $cleanTitle,
            ':u' => trim($youtubeUrl),
            ':v' => $videoId,
        ]);
        self::syncStaticCache();
        return ['ok' => true];
    }

    public static function delete(int $id): bool
    {
        $pdo = self::ensureTable();
        $stmt = $pdo->prepare('DELETE FROM `latest_updates` WHERE `id` = :id');
        $ok = $stmt->execute([':id' => $id]);
        if ($ok) {
            self::syncStaticCache();
        }
        return $ok;
    }

    public static function syncStaticCache(): void
    {
        $items = self::all(true);
        $dataDir = Config::ROOT_DIR . '/assets/data';
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0775, true);
        }
        $json = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json !== false) {
            @file_put_contents($dataDir . '/latest_updates.json', $json);
            @file_put_contents($dataDir . '/latest_updates.js', 'window.__ANSH_LATEST_UPDATES__ = ' . $json . ";\n");
        }
    }
}
