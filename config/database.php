<?php
/**
 * Koneksi PDO MySQL terpusat menggunakan loadEnvConfig() (config/.env.php atau env vars).
 */
require_once __DIR__ . '/app.php';

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $env = loadEnvConfig();
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $env['DB_HOST'],
        $env['DB_PORT'],
        $env['DB_NAME'],
        $env['DB_CHARSET']
    );

    try {
        $pdo = new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Sinkronkan timezone sesi MySQL ke WIB (+07:00)
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        http_response_code(500);
        exit('Koneksi ke basis data gagal. Pastikan layanan MySQL aktif dan database "sirahmat" sudah diimpor serta konfigurasi environment sudah benar.');
    }

    return $pdo;
}
