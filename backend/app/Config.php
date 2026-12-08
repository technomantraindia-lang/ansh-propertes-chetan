<?php

declare(strict_types=1);

namespace App;

class Config
{
    public const ROOT_DIR = __DIR__ . '/../..';
    public const UPLOAD_DIR = __DIR__ . '/../uploads/properties';
    public const UPLOAD_URL_PREFIX = 'backend/uploads/properties/';

    // MySQL Database Configuration
    public const DB_HOST = '127.0.0.1';
    public const DB_PORT = 3306;
    public const DB_NAME = 'anshproperties';
    public const DB_USER = 'root';
    public const DB_PASS = '';
    public const DB_CHARSET = 'utf8mb4';

    public const CATEGORIES = [
        'Residential',
        'Commercial',
        'Weekend Villa',
        'Plots',
        'GIFT City',
    ];

    public const LISTING_TYPES = [
        'For Sale',
        'For Rent',
        'New Launch',
        'Ready to Move',
        'Pre-Leased',
    ];

    public const PROPERTY_TYPES = [
        'Apartment',
        'Room',
        'Bungalow / Villa',
        'Penthouse',
        'Shops / Offices',
        'Showroom',
        'Weekend Villa',
        'Plot / Land',
        'Commercial Space',
    ];

    public const DEFAULT_ADMIN_EMAIL = 'admin@anshproperties.com';
    public const DEFAULT_ADMIN_PASSWORD = 'Admin@123';
    public const DEFAULT_ADMIN_NAME = 'Ansh Admin';
}
