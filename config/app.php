<?php
/**
 * Konfigurasi aplikasi SiRahmat (MMTC Radio 107.7 FM & AI Agent Rahmat).
 * Prioritas pembacaan konfigurasi:
 *   1. File lokal `config/.env.php` (hanya lokal / VPS / cPanel — di-ignore Git)
 *   2. Environment variables (`getenv()`, `$_ENV`, `$_SERVER`) — Vercel / Railway / Docker
 *   3. URL koneksi tunggal `DATABASE_URL` / `MYSQL_URL` (opsional)
 *
 * Keamanan production:
 *   Saat berjalan di environment production/Vercel, sistem TIDAK akan diam-diam
 *   fallback ke `127.0.0.1` / `localhost` atau user `root`.
 */
function isProductionRuntime(): bool
{
    $read = static function (string $key): string {
        $v = getenv($key);
        if ($v !== false && $v !== '') {
            return (string) $v;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string) $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string) $_SERVER[$key];
        }
        return '';
    };

    if ($read('APP_ENV') === 'production') {
        return true;
    }
    if ($read('VERCEL') === '1' || $read('VERCEL_ENV') !== '') {
        return true;
    }
    if ($read('RAILWAY_ENVIRONMENT') !== '') {
        return true;
    }
    return false;
}

function isLocalhostDbHost(string $host): bool
{
    $normalized = strtolower(trim($host));
    return in_array($normalized, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true);
}

function loadEnvConfig(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $localFile = __DIR__ . '/.env.php';
    $isProd = isProductionRuntime();
    // Di production/Vercel, prioritaskan environment variables hosting (jangan pernah override dari .env.php lokal)
    $fileCfg = (!$isProd && is_file($localFile)) ? require $localFile : [];

    $envOrDefault = static function (array $keys, mixed $default, bool $allowEmpty = false) use ($fileCfg) {
        foreach ($keys as $key) {
            if (array_key_exists($key, $fileCfg) && $fileCfg[$key] !== null) {
                return $fileCfg[$key];
            }
            $sources = [
                getenv($key),
                $_ENV[$key] ?? false,
                $_SERVER[$key] ?? false,
            ];
            foreach ($sources as $val) {
                if ($val !== false && ($allowEmpty || $val !== '')) {
                    return $val;
                }
            }
        }
        return $default;
    };

    // Dukungan connection string tunggal (PostgreSQL Neon / MySQL cloud)
    $urlParsed = [];
    $rawDbUrl = (string) $envOrDefault(['DATABASE_URL', 'POSTGRES_URL', 'POSTGRES_URL_NON_POOLING', 'MYSQL_URL'], '');
    if ($rawDbUrl !== '') {
        $parts = parse_url($rawDbUrl);
        if (is_array($parts)) {
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            if (in_array($scheme, ['postgres', 'postgresql', 'pgsql'], true)) {
                $urlParsed['driver'] = 'pgsql';
            } elseif (in_array($scheme, ['mysql', 'mariadb'], true)) {
                $urlParsed['driver'] = 'mysql';
            }
            $urlParsed['host'] = $parts['host'] ?? '';
            $urlParsed['port'] = isset($parts['port']) ? (string) $parts['port'] : '';
            $urlParsed['user'] = isset($parts['user']) ? rawurldecode($parts['user']) : '';
            $urlParsed['pass'] = isset($parts['pass']) ? rawurldecode($parts['pass']) : '';
            $urlParsed['name'] = isset($parts['path']) ? ltrim($parts['path'], '/') : '';
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $queryParams);
                $sslMode = strtolower((string) ($queryParams['ssl-mode'] ?? $queryParams['sslmode'] ?? ''));
                if (in_array($sslMode, ['require', 'required', 'verify-ca', 'verify_ca', 'verify-full', 'verify_identity', 'true', '1'], true)) {
                    $urlParsed['ssl'] = true;
                    $urlParsed['sslmode'] = in_array($sslMode, ['verify-full', 'verify-ca', 'require'], true) ? $sslMode : 'require';
                } elseif ($sslMode === 'disable') {
                    $urlParsed['ssl'] = false;
                    $urlParsed['sslmode'] = 'disable';
                }
            }
        }
    }

    // Deteksi driver: DB_DRIVER eksplisit -> scheme DATABASE_URL -> PGHOST -> mysql (XAMPP default)
    $explicitDriver = strtolower((string) $envOrDefault(['DB_DRIVER', 'DB_CONNECTION'], ''));
    $hasPgHost = (string) $envOrDefault(['PGHOST'], '') !== '';
    if (in_array($explicitDriver, ['pgsql', 'postgres', 'postgresql'], true)) {
        $driver = 'pgsql';
    } elseif ($explicitDriver === 'mysql') {
        $driver = 'mysql';
    } elseif (!empty($urlParsed['driver'])) {
        $driver = $urlParsed['driver'];
    } elseif ($hasPgHost) {
        $driver = 'pgsql';
    } else {
        $driver = 'mysql';
    }

    // Tidak ada fallback ke 127.0.0.1/root saat production runtime
    $defaultHost = !empty($urlParsed['host']) ? $urlParsed['host'] : ($isProd ? '' : '127.0.0.1');
    $defaultPort = !empty($urlParsed['port']) ? $urlParsed['port'] : ($driver === 'pgsql' ? '5432' : '3306');
    $defaultName = !empty($urlParsed['name']) ? $urlParsed['name'] : ($isProd ? '' : 'sirahmat');
    $defaultUser = !empty($urlParsed['user']) ? $urlParsed['user'] : ($isProd ? '' : 'root');
    $defaultPass = $urlParsed['pass'] ?? '';
    $defaultBase = $isProd ? '' : '/sirahmat';

    $sslCa = (string) $envOrDefault(['DB_SSL_CA', 'MYSQL_ATTR_SSL_CA'], '');
    $sslFlagRaw = strtolower((string) $envOrDefault(['DB_SSL', 'DB_SSL_ENABLED'], ($urlParsed['ssl'] ?? ($driver === 'pgsql' && $isProd)) ? 'true' : 'false'));
    $sslEnabled = in_array($sslFlagRaw, ['1', 'true', 'yes', 'required', 'require'], true) || $sslCa !== '';
    $sslModeDefault = $urlParsed['sslmode'] ?? ($sslEnabled ? 'require' : 'prefer');
    $sslMode = strtolower((string) $envOrDefault(['DB_SSLMODE'], $sslModeDefault));

    $sslVerifyRaw = strtolower((string) $envOrDefault(['DB_SSL_VERIFY'], 'true'));
    $sslVerify = !in_array($sslVerifyRaw, ['0', 'false', 'no'], true);

    $config = [
        'APP_ENV'          => (string) $envOrDefault(['APP_ENV'], $isProd ? 'production' : 'local'),
        'IS_PROD'          => $isProd,
        'DB_DRIVER'        => $driver,
        'DB_HOST'          => (string) $envOrDefault(['DB_HOST', 'PGHOST', 'MYSQLHOST'], $defaultHost),
        'DB_PORT'          => (string) $envOrDefault(['DB_PORT', 'PGPORT', 'MYSQLPORT'], $defaultPort),
        'DB_NAME'          => (string) $envOrDefault(['DB_NAME', 'PGDATABASE', 'MYSQLDATABASE'], $defaultName),
        'DB_USER'          => (string) $envOrDefault(['DB_USER', 'PGUSER', 'MYSQLUSER'], $defaultUser),
        'DB_PASS'          => (string) $envOrDefault(['DB_PASS', 'PGPASSWORD', 'MYSQLPASSWORD'], $defaultPass, true),
        'DB_CHARSET'       => (string) $envOrDefault(['DB_CHARSET'], $driver === 'pgsql' ? 'utf8' : 'utf8mb4'),
        'DB_SSL'           => $sslEnabled,
        'DB_SSLMODE'       => $sslMode,
        'DB_SSL_CA'        => $sslCa,
        'DB_SSL_VERIFY'    => $sslVerify,
        'DB_TIMEOUT'       => max(2, (int) $envOrDefault(['DB_TIMEOUT'], 5)),
        'APP_BASE_URL'     => (string) $envOrDefault(['APP_BASE_URL'], $defaultBase, true),
        'APP_TIMEZONE'     => (string) $envOrDefault(['APP_TIMEZONE'], 'Asia/Jakarta'),
        'MAX_UPLOAD_BYTES' => (int) $envOrDefault(['MAX_UPLOAD_BYTES'], 2 * 1024 * 1024),
    ];

    return $config;
}

/**
 * Mengembalikan daftar nama environment variable database yang belum diisi.
 * Tidak pernah mengembalikan nilai kredensial.
 */
function getMissingDbEnvVars(array $env): array
{
    $missing = [];
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER'] as $key) {
        if (trim((string) ($env[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    return $missing;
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
