<?php
/**
 * Template konfigurasi environment untuk SiRahmat.
 * - Lokal XAMPP: salin menjadi `config/.env.php` (sudah masuk .gitignore).
 * - Production (Vercel / Railway / VPS): isi variabel berikut di dashboard
 *   Environment Variables — JANGAN gunakan `127.0.0.1` / `localhost` di Vercel!
 */
return [
    'APP_ENV' => 'local',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'sirahmat',
    'DB_USER' => 'root',
    'DB_PASS' => '',
    'DB_CHARSET' => 'utf8mb4',
    // Aktifkan TLS/SSL untuk MySQL cloud (TiDB Cloud Serverless, Aiven, dsb.)
    'DB_SSL' => 'false',
    'DB_SSL_CA' => '', // Kosongkan di Linux container untuk memakai /etc/ssl/certs/ca-certificates.crt
    'DB_SSL_VERIFY' => 'true',
    'DB_TIMEOUT' => 5,
    // Alternatif: isi env var DATABASE_URL="mysql://USER:PASS@HOST:PORT/DB_NAME?ssl-mode=REQUIRED"
    // Gunakan '/sirahmat' untuk XAMPP subfolder, atau '' jika di root domain.
    'APP_BASE_URL' => '/sirahmat',
    'APP_TIMEZONE' => 'Asia/Jakarta',
    'MAX_UPLOAD_BYTES' => 2 * 1024 * 1024, // 2 MB
];
