<?php
/**
 * Template konfigurasi environment untuk SiRahmat.
 * Salin file ini menjadi `config/.env.php` untuk pengembangan lokal XAMPP
 * atau atur environment variable di platform hosting (Railway / VPS / Docker).
 */
return [
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'sirahmat',
    'DB_USER' => 'root',
    'DB_PASS' => '',
    'DB_CHARSET' => 'utf8mb4',
    // Gunakan '/sirahmat' untuk XAMPP subfolder, atau '' jika di-deploy di root domain.
    'APP_BASE_URL' => '/sirahmat',
    'APP_TIMEZONE' => 'Asia/Jakarta',
    'MAX_UPLOAD_BYTES' => 2 * 1024 * 1024, // 2 MB
];
