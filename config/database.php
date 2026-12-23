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
function ensurePostgresSchema(PDO $pdo): void
{
    $exists = $pdo->query("SELECT to_regclass('public.users')")->fetchColumn();
    if ($exists !== null && $exists !== false) {
        return;
    }

    $schemaFile = dirname(__DIR__) . '/database/schema.pgsql.sql';
    $seedFile = dirname(__DIR__) . '/database/seed.pgsql.sql';
    if (!is_file($schemaFile)) {
        return;
    }

    // Advisory lock agar inisialisasi pertama aman dari race condition antar container Vercel
    $pdo->exec('SELECT pg_advisory_lock(771077)');
    try {
        $existsAfterLock = $pdo->query("SELECT to_regclass('public.users')")->fetchColumn();
        if ($existsAfterLock !== null && $existsAfterLock !== false) {
            return;
        }
        $pdo->exec((string) file_get_contents($schemaFile));
        if (is_file($seedFile)) {
            $pdo->exec((string) file_get_contents($seedFile));
        }
    } finally {
        $pdo->exec('SELECT pg_advisory_unlock(771077)');
    }
}

function createPDOConnection(bool $autoInit = true): PDO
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

    $driver = $env['DB_DRIVER'] ?? 'mysql';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => (int) ($env['DB_TIMEOUT'] ?? 5),
    ];

    if ($driver === 'pgsql') {
        $sslMode = $env['DB_SSLMODE'] ?? (!empty($env['DB_SSL']) ? 'require' : 'prefer');
        if (!in_array($sslMode, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
            $sslMode = 'require';
        }
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
            $env['DB_HOST'],
            $env['DB_PORT'],
            $env['DB_NAME'],
            $sslMode
        );
        $pdo = new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], $options);
        $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
        if ($autoInit) {
            ensurePostgresSchema($pdo);
        }
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $env['DB_HOST'],
        $env['DB_PORT'],
        $env['DB_NAME'],
        $env['DB_CHARSET']
    );

    // Aktifkan TLS/SSL untuk database cloud MySQL (TiDB Cloud, Aiven, dsb.)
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

function renderDatabaseErrorPage(string $title, string $message, ?string $missingHint = null): void
{
    http_response_code(503);
    if (PHP_SAPI === 'cli') {
        exit($message . ($missingHint ? " ({$missingHint})" : '') . PHP_EOL);
    }
    $homeUrl = htmlspecialchars((BASE_URL !== '' ? BASE_URL : '') . '/login.php', ENT_QUOTES, 'UTF-8');
    $healthUrl = htmlspecialchars((BASE_URL !== '' ? BASE_URL : '') . '/health.php', ENT_QUOTES, 'UTF-8');
    $logoUrl = htmlspecialchars((BASE_URL !== '' ? BASE_URL : '') . '/assets/img/logo-mmtc.svg', ENT_QUOTES, 'UTF-8');
    ?>
    <!DOCTYPE html>
    <html class="dark" lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> — SiRahmat</title>
        <link rel="icon" type="image/svg+xml" href="<?= $logoUrl ?>">
        <script src="<?= htmlspecialchars((BASE_URL !== '' ? BASE_URL : '') . '/assets/js/tailwindcss.js', ENT_QUOTES, 'UTF-8') ?>"></script>
    </head>
    <body class="bg-[#000000] text-white min-h-screen flex items-center justify-center p-4">
        <div class="max-w-md w-full rounded-2xl bg-[#0e1118] border border-rose-500/30 p-6 text-center shadow-2xl">
            <img src="<?= $logoUrl ?>" alt="MMTC Radio" class="w-12 h-12 rounded-xl mx-auto mb-3">
            <span class="text-xs font-bold uppercase tracking-widest text-rose-400">HTTP 503 • Layanan Basis Data</span>
            <h1 class="text-xl font-bold text-white mt-1"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-sm text-slate-300 mt-2 leading-relaxed"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($missingHint !== null && $missingHint !== ''): ?>
                <div class="mt-3 p-3 rounded-xl bg-white/[0.04] border border-white/10 text-xs font-mono text-amber-300 break-words">
                    <?= htmlspecialchars($missingHint, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <div class="mt-5 flex flex-col gap-2">
                <a href="<?= $homeUrl ?>" class="w-full py-3 rounded-xl bg-[#e11d48] hover:bg-[#b80035] text-white font-semibold text-sm transition-colors">
                    Kembali ke Halaman Login
                </a>
                <a href="<?= $healthUrl ?>" class="w-full py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 text-xs font-semibold transition-colors">
                    Cek Status Koneksi (/health.php)
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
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
        renderDatabaseErrorPage(
            'Koneksi Basis Data Gagal',
            'Server belum dapat terhubung ke database MySQL. Pastikan layanan database aktif, kredensial environment benar, SSL sesuai, dan skema tabel sudah diimpor.'
        );
    } catch (RuntimeException $e) {
        error_log('Database config error: ' . $e->getMessage());
        if (str_starts_with($e->getMessage(), 'ENV_MISSING:')) {
            $keys = substr($e->getMessage(), strlen('ENV_MISSING:'));
            renderDatabaseErrorPage(
                'Database Belum Dikonfigurasi',
                'Aplikasi berjalan normal, namun environment variable database belum diatur. Hubungkan Neon PostgreSQL di Vercel Storage (DATABASE_URL) atau isi variabel MySQL remote.',
                'Variabel wajib: ' . $keys . ' (atau DATABASE_URL)'
            );
        }
        renderDatabaseErrorPage(
            'Host Database Tidak Valid',
            'Pada environment Vercel/cloud, host database tidak boleh mengarah ke localhost atau 127.0.0.1. Gunakan host database MySQL remote.'
        );
    }

    return $pdo;
}
