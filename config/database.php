<?php
/**
 * Koneksi PDO MySQL terpusat menggunakan Environment Variables (`loadEnvConfig()`).
 * Mendukung:
 *   - XAMPP lokal (`config/.env.php`)
 *   - Cloud MySQL / MariaDB remote dengan TLS/SSL (TiDB Cloud, Aiven, Railway, PlanetScale)
 *   - Validasi menolak `localhost` / `127.0.0.1` saat berjalan di environment Vercel/production serverless
 */
require_once __DIR__ . '/app.php';

/**
 * Membuat instance PDO MySQL tanpa langsung menghentikan proses (dipakai juga oleh health.php).
 *
 * @throws RuntimeException ketika konfigurasi tidak valid/kosong
 * @throws PDOException ketika koneksi jaringan/autentikasi DB gagal
 */
function createPDOConnection(): PDO
{
    $env = loadEnvConfig();

    $missing = getMissingDbEnvVars($env);
    if (!empty($missing)) {
        throw new RuntimeException('ENV_MISSING:' . implode(',', $missing));
    }

    // Tolak localhost/127.0.0.1 khusus pada runtime serverless/container Vercel
    $isVercel = getenv('VERCEL') === '1'
        || (getenv('VERCEL_ENV') !== false && getenv('VERCEL_ENV') !== '')
        || getenv('VERCEL_CONTAINER') === '1';
    if ($isVercel && isLocalhostDbHost($env['DB_HOST'])) {
        throw new RuntimeException('INVALID_LOCALHOST_HOST');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $env['DB_HOST'],
        $env['DB_PORT'],
        $env['DB_NAME'],
        $env['DB_CHARSET']
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => (int) ($env['DB_TIMEOUT'] ?? 5),
    ];

    // Aktifkan TLS/SSL untuk database cloud (TiDB Cloud, Aiven, dsb.)
    if (!empty($env['DB_SSL']) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $caPath = (string) ($env['DB_SSL_CA'] ?? '');
        if ($caPath === '' && is_readable('/etc/ssl/certs/ca-certificates.crt')) {
            $caPath = '/etc/ssl/certs/ca-certificates.crt';
        }
        if ($caPath !== '' && is_readable($caPath)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
        }
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = (bool) ($env['DB_SSL_VERIFY'] ?? true);
        }
    }

    $pdo = new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], $options);
    // Sinkronkan timezone sesi MySQL ke WIB (+07:00)
    $pdo->exec("SET time_zone = '+07:00'");

    return $pdo;
}

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        $pdo = createPDOConnection();
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        http_response_code(503);
        exit('Koneksi ke basis data gagal. Periksa host, port, kredensial, SSL, serta pastikan skema SQL sudah diimpor.');
    } catch (RuntimeException $e) {
        error_log('Database config error: ' . $e->getMessage());
        http_response_code(503);
        if (str_starts_with($e->getMessage(), 'ENV_MISSING:')) {
            $keys = substr($e->getMessage(), strlen('ENV_MISSING:'));
            exit('Konfigurasi basis data belum lengkap. Atur environment variable: ' . htmlspecialchars($keys, ENT_QUOTES, 'UTF-8') . ' (atau DATABASE_URL).');
        }
        exit('Host basis data production tidak valid. Jangan gunakan localhost atau 127.0.0.1 di server cloud/Vercel — gunakan host database MySQL remote.');
    }

    return $pdo;
}
