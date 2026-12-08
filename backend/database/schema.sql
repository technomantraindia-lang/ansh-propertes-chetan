CREATE DATABASE IF NOT EXISTS `anshproperties`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `anshproperties`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(120) NOT NULL,
  `setting_value` TEXT NOT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
