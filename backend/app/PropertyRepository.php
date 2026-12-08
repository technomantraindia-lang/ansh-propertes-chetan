<?php

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/Database.php';

class PropertyRepository
{
    public static function all(?string $category = null, ?string $status = null, bool $onlyFeatured = false): array
    {
        $pdo = Database::connection();
        $where = [];
        $params = [];

        if ($category !== null && $category !== '' && $category !== 'All') {
            $where[] = 'LOWER(category) = LOWER(:category)';
            $params[':category'] = $category;
        }
        if ($status !== null && $status !== '') {
            $where[] = 'status = :status';
            $params[':status'] = $status;
        }
        if ($onlyFeatured) {
            $where[] = 'is_featured = 1';
        }

        $sql = 'SELECT * FROM properties';
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM properties WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            INSERT INTO properties (
                title, category, listing_type, property_type, price,
                configuration, bathrooms, area, parking, possession, location,
                description, image_path, is_featured, status
            ) VALUES (
                :title, :category, :listing_type, :property_type, :price,
                :configuration, :bathrooms, :area, :parking, :possession, :location,
                :description, :image_path, :is_featured, :status
            )
        ");
        $stmt->execute([
            ':title' => trim($data['title']),
            ':category' => trim($data['category']),
            ':listing_type' => trim($data['listing_type'] ?? 'For Sale'),
            ':property_type' => trim($data['property_type'] ?? 'Apartment'),
            ':price' => trim($data['price']),
            ':configuration' => trim($data['configuration'] ?? ''),
            ':bathrooms' => trim($data['bathrooms'] ?? ''),
            ':area' => trim($data['area'] ?? ''),
            ':parking' => trim($data['parking'] ?? ''),
            ':possession' => trim($data['possession'] ?? ''),
            ':location' => trim($data['location'] ?? ''),
            ':description' => trim($data['description'] ?? ''),
            ':image_path' => trim($data['image_path'] ?? ''),
            ':is_featured' => !empty($data['is_featured']) ? 1 : 0,
            ':status' => ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active',
        ]);
        $id = (int) $pdo->lastInsertId();
        self::syncStaticCache();
        return $id;
    }

    public static function update(int $id, array $data): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            UPDATE properties SET
                title = :title,
                category = :category,
                listing_type = :listing_type,
                property_type = :property_type,
                price = :price,
                configuration = :configuration,
                bathrooms = :bathrooms,
                area = :area,
                parking = :parking,
                possession = :possession,
                location = :location,
                description = :description,
                image_path = :image_path,
                is_featured = :is_featured,
                status = :status,
                updated_at = NOW()
            WHERE id = :id
        ");
        $ok = $stmt->execute([
            ':id' => $id,
            ':title' => trim($data['title']),
            ':category' => trim($data['category']),
            ':listing_type' => trim($data['listing_type'] ?? 'For Sale'),
            ':property_type' => trim($data['property_type'] ?? 'Apartment'),
            ':price' => trim($data['price']),
            ':configuration' => trim($data['configuration'] ?? ''),
            ':bathrooms' => trim($data['bathrooms'] ?? ''),
            ':area' => trim($data['area'] ?? ''),
            ':parking' => trim($data['parking'] ?? ''),
            ':possession' => trim($data['possession'] ?? ''),
            ':location' => trim($data['location'] ?? ''),
            ':description' => trim($data['description'] ?? ''),
            ':image_path' => trim($data['image_path'] ?? ''),
            ':is_featured' => !empty($data['is_featured']) ? 1 : 0,
            ':status' => ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active',
        ]);
        if ($ok) {
            self::syncStaticCache();
        }
        return $ok;
    }

    public static function delete(int $id): bool
    {
        $existing = self::find($id);
        if (!$existing) {
            return false;
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM properties WHERE id = :id');
        $ok = $stmt->execute([':id' => $id]);

        if ($ok && !empty($existing['image_path']) && str_starts_with($existing['image_path'], Config::UPLOAD_URL_PREFIX)) {
            $filePath = Config::ROOT_DIR . '/' . $existing['image_path'];
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }
        if ($ok) {
            self::syncStaticCache();
        }
        return $ok;
    }

    public static function syncStaticCache(): void
    {
        $items = self::all(null, 'active', false);
        $dataDir = Config::ROOT_DIR . '/assets/data';
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0775, true);
        }
        $json = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json !== false) {
            @file_put_contents($dataDir . '/properties.json', $json);
            @file_put_contents($dataDir . '/properties.js', 'window.__ANSH_PROPERTIES__ = ' . $json . ";\n");
        }
    }

    public static function handleImageUpload(?array $file): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => ''];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Image upload failed (error code ' . $file['error'] . ').'];
        }
        if ($file['size'] > 8 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'Image must be smaller than 8 MB.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        if (!isset($allowed[$mime])) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, WebP, or GIF images are allowed.'];
        }

        if (!is_dir(Config::UPLOAD_DIR)) {
            mkdir(Config::UPLOAD_DIR, 0775, true);
        }

        $ext = $allowed[$mime];
        $filename = 'prop_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = Config::UPLOAD_DIR . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['ok' => false, 'error' => 'Could not save uploaded image.'];
        }

        return ['ok' => true, 'path' => Config::UPLOAD_URL_PREFIX . $filename];
    }
}
