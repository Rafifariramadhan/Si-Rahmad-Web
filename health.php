<?php
/**
 * Endpoint pemeriksaan kesiapan (health check) PHP & koneksi database.
 * Tidak pernah menampilkan kredensial, hostname, username, atau detail error PDO.
 */
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$env = loadEnvConfig();
$runtime = (getenv('VERCEL') === '1' || (getenv('VERCEL_ENV') !== false && getenv('VERCEL_ENV') !== '') || getenv('VERCEL_CONTAINER') === '1')
    ? 'vercel-container'
    : (($env['IS_PROD'] ?? false) ? 'production' : 'local');

$response = [
    'status' => 'ok',
    'service' => 'sirahmat',
    'runtime' => $runtime,
    'php_version' => PHP_VERSION,
    'db_driver' => $env['DB_DRIVER'] ?? 'mysql',
    'db' => 'unknown',
    'timestamp' => date(DATE_ATOM),
];

try {
    $pdo = createPDOConnection(true);
    $pdo->query('SELECT 1')->fetchColumn();
    $response['db'] = 'connected';
    if (($env['DB_DRIVER'] ?? 'mysql') === 'pgsql') {
        $tbl = $pdo->query("SELECT to_regclass('public.users')")->fetchColumn();
        $response['tables_ready'] = ($tbl !== null && $tbl !== false);
    }
    http_response_code(200);
} catch (PDOException $e) {
    error_log('Health check DB error: ' . $e->getMessage());
    $response['status'] = 'degraded';
    $response['db'] = 'connection_failed';
    http_response_code(503);
} catch (RuntimeException $e) {
    $response['status'] = 'degraded';
    if (str_starts_with($e->getMessage(), 'ENV_MISSING:')) {
        $response['db'] = 'not_configured';
        $response['missing_env'] = explode(',', substr($e->getMessage(), strlen('ENV_MISSING:')));
    } elseif ($e->getMessage() === 'INVALID_LOCALHOST_HOST') {
        $response['db'] = 'invalid_host';
        $response['message'] = 'Host database tidak boleh localhost/127.0.0.1 di production/Vercel.';
    } else {
        $response['db'] = 'config_error';
    }
    http_response_code(503);
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
