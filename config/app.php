<?php
/**
 * Konfigurasi aplikasi SiRahmat (MMTC Radio 107.7 FM & AI Agent Rahmat).
 * Mendukung file `config/.env.php` (XAMPP lokal) dan environment variable (Railway/VPS/Docker).
 */
function loadEnvConfig(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $localFile = __DIR__ . '/.env.php';
    $fileCfg = is_file($localFile) ? require $localFile : [];

    $envOrDefault = function (array $keys, mixed $default, bool $allowEmpty = false) use ($fileCfg) {
        foreach ($keys as $key) {
            if (array_key_exists($key, $fileCfg) && $fileCfg[$key] !== null) {
                return $fileCfg[$key];
            }
            $val = getenv($key);
            if ($val !== false && ($allowEmpty || $val !== '')) {
                return $val;
            }
        }
        return $default;
    };

    $config = [
        'DB_HOST'          => (string) $envOrDefault(['DB_HOST', 'MYSQLHOST'], '127.0.0.1'),
        'DB_PORT'          => (string) $envOrDefault(['DB_PORT', 'MYSQLPORT'], '3306'),
        'DB_NAME'          => (string) $envOrDefault(['DB_NAME', 'MYSQLDATABASE'], 'sirahmat'),
        'DB_USER'          => (string) $envOrDefault(['DB_USER', 'MYSQLUSER'], 'root'),
        'DB_PASS'          => (string) $envOrDefault(['DB_PASS', 'MYSQLPASSWORD'], '', true),
        'DB_CHARSET'       => (string) $envOrDefault(['DB_CHARSET'], 'utf8mb4'),
        'APP_BASE_URL'     => (string) $envOrDefault(['APP_BASE_URL'], '/sirahmat', true),
        'APP_TIMEZONE'     => (string) $envOrDefault(['APP_TIMEZONE'], 'Asia/Jakarta'),
        'MAX_UPLOAD_BYTES' => (int) $envOrDefault(['MAX_UPLOAD_BYTES'], 2 * 1024 * 1024),
    ];

    return $config;
}

$envConfig = loadEnvConfig();

date_default_timezone_set($envConfig['APP_TIMEZONE']);

define('APP_NAME', 'SiRahmat — MMTC Radio 107.7 FM');
define('BASE_URL', rtrim($envConfig['APP_BASE_URL'], '/'));
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_ATTACH_DIR', ROOT_PATH . '/uploads/attachments');
define('UPLOAD_EQUIP_DIR', ROOT_PATH . '/uploads/equipment');
define('MAX_UPLOAD_BYTES', (int) $envConfig['MAX_UPLOAD_BYTES']);
define('MAX_LOAN_DAYS', 3); // Aturan bisnis KB: maksimal 3 hari kerja
define('VAULT_OPEN_HOUR', 8);
define('VAULT_CLOSE_HOUR', 21);
