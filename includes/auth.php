<?php
/**
 * Autentikasi, Manajemen Sesi Aman, CSRF, dan Otorisasi Berbasis Role.
 */
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL !== '' ? BASE_URL : '/',
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Mengambil data pengguna yang sedang login dari database (cache per request).
 */
function currentUser(): ?array
{
    static $cachedUser = false;
    if ($cachedUser !== false) {
        return $cachedUser;
    }

    if (empty($_SESSION['user_id'])) {
        $cachedUser = null;
        return null;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id, nama, username, email, role, nim, divisi_prodi, no_hp, avatar, is_active FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['is_active'] !== 1) {
        unset($_SESSION['user_id'], $_SESSION['user_role']);
        $cachedUser = null;
        return null;
    }

    $cachedUser = $user;
    return $cachedUser;
}

/**
 * Login user dan regenerasi session ID untuk mencegah session fixation.
 */
function loginUser(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['login_at'] = time();
}

/**
 * Menghancurkan sesi pengguna saat logout.
 */
function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Mewajibkan pengguna sudah login; jika belum, redirect ke login.php.
 */
function requireLogin(): array
{
    $user = currentUser();
    if (!$user) {
        $_SESSION['flash_messages'][] = [
            'type' => 'warning',
            'text' => 'Silakan masuk terlebih dahulu untuk mengakses Portal MMTC Radio.',
        ];
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    return $user;
}

/**
 * Memastikan pengguna memiliki role yang diizinkan, jika tidak kirim 403 Forbidden.
 * Route khusus admin yang belum login diarahkan ke /admin/login.php (terpisah dari login publik).
 */
function requireRole(string|array $allowedRoles): array
{
    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    $user = currentUser();
    if (!$user) {
        $isAdminOnly = (count($roles) === 1 && $roles[0] === 'admin');
        $_SESSION['flash_messages'][] = [
            'type' => 'warning',
            'text' => $isAdminOnly
                ? 'Silakan masuk melalui portal staf Divisi Teknik.'
                : 'Silakan masuk terlebih dahulu untuk mengakses Portal MMTC Radio.',
        ];
        header('Location: ' . BASE_URL . ($isAdminOnly ? '/admin/login.php' : '/login.php'));
        exit;
    }

    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        renderForbiddenPage($user, $roles);
        exit;
    }

    return $user;
}

/**
 * Merender halaman 403 Akses Ditolak dalam Bahasa Indonesia.
 */
function renderForbiddenPage(array $user, array $roles): void
{
    $roleLabel = $user['role'] === 'admin' ? 'Staf Teknik' : 'Mahasiswa';
    $homeUrl = $user['role'] === 'admin'
        ? BASE_URL . '/admin/dispatch.php'
        : BASE_URL . '/index.php';
    ?>
    <!DOCTYPE html>
    <html class="dark" lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>403 Akses Ditolak — SiRahmat</title>
        <link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL . '/assets/css/google-fonts.css', ENT_QUOTES, 'UTF-8') ?>">
        <link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL . '/assets/css/material-symbols.css', ENT_QUOTES, 'UTF-8') ?>">
        <script src="<?= htmlspecialchars(BASE_URL . '/assets/js/tailwindcss.js', ENT_QUOTES, 'UTF-8') ?>"></script>
    </head>
    <body class="bg-[#000000] text-white min-h-screen flex items-center justify-center p-4">
        <div class="max-w-md w-full rounded-2xl bg-[#10141e] border border-rose-500/30 p-6 text-center shadow-2xl">
            <div class="w-14 h-14 mx-auto rounded-full bg-rose-500/15 text-rose-400 flex items-center justify-center mb-4">
                <span class="material-symbols-outlined text-[32px]">gpp_bad</span>
            </div>
            <span class="text-xs font-bold uppercase tracking-widest text-rose-400">Error 403 • Akses Dibatasi</span>
            <h1 class="text-xl font-bold text-white mt-1">Halaman Khusus <?= htmlspecialchars(implode(' / ', $roles), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-sm text-slate-300 mt-2">
                Akun Anda saat ini masuk sebagai <strong><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></strong> dan tidak memiliki izin untuk mengakses halaman atau endpoint ini.
            </p>
            <div class="mt-6 flex flex-col gap-2">
                <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>" class="w-full py-3 rounded-xl bg-[#e11d48] hover:bg-[#b80035] text-white font-semibold text-sm transition-colors">
                    Kembali ke Beranda
                </a>
                <a href="<?= htmlspecialchars(BASE_URL . '/logout.php', ENT_QUOTES, 'UTF-8') ?>" class="w-full py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 text-sm transition-colors">
                    Keluar &amp; Ganti Akun
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
}

/**
 * Menghasilkan dan mengambil token CSRF sesi saat ini.
 * Disimpan di $_SESSION sekaligus cookie HttpOnly/SameSite=Lax agar tetap valid
 * pada container stateless (mis. Vercel) ketika instance berganti di antara GET dan POST.
 */
function csrfToken(): string
{
    $token = $_SESSION['csrf_token'] ?? ($_COOKIE['sirahmat_csrf'] ?? '');
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        $token = bin2hex(random_bytes(32));
    }

    $_SESSION['csrf_token'] = $token;

    if (!headers_sent() && (($_COOKIE['sirahmat_csrf'] ?? '') !== $token)) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
        setcookie('sirahmat_csrf', $token, [
            'expires' => 0,
            'path' => BASE_URL !== '' ? BASE_URL : '/',
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax',
        ]);
    }

    return $token;
}

/**
 * HTML input hidden CSRF untuk form.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Memverifikasi token CSRF pada request POST/API.
 */
function verifyCsrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!is_string($submitted) || $submitted === '') {
        return false;
    }

    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $submitted)) {
        return true;
    }

    // Fallback double-submit cookie (aman: HttpOnly + SameSite=Lax + hash_equals)
    $cookieToken = $_COOKIE['sirahmat_csrf'] ?? '';
    if (is_string($cookieToken) && preg_match('/^[a-f0-9]{64}$/', $cookieToken) && hash_equals($cookieToken, $submitted)) {
        $_SESSION['csrf_token'] = $cookieToken;
        return true;
    }

    return false;
}

// Pastikan cookie double-submit CSRF terkirim sebelum output HTML dimulai
// (penting untuk container stateless di Vercel di mana instance bisa berganti antara GET dan POST).
if (PHP_SAPI !== 'cli' && !headers_sent() && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    csrfToken();
}

/**
 * Memaksa verifikasi CSRF atau hentikan dengan HTTP 403 (HTML ter-style, bukan layar putih).
 */
function requireValidCsrf(bool $json = false): void
{
    if (!verifyCsrf()) {
        http_response_code(403);
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'message' => 'Token keamanan (CSRF) tidak valid atau kedaluwarsa. Muat ulang halaman.']);
            exit;
        }
        $retryUrl = htmlspecialchars($_SERVER['REQUEST_URI'] ?? (BASE_URL . '/login.php'), ENT_QUOTES, 'UTF-8');
        ?>
        <!DOCTYPE html>
        <html class="dark" lang="id">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Sesi Form Kedaluwarsa — SiRahmat</title>
            <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars(BASE_URL . '/assets/img/logo-mmtc.svg', ENT_QUOTES, 'UTF-8') ?>">
            <script src="<?= htmlspecialchars(BASE_URL . '/assets/js/tailwindcss.js', ENT_QUOTES, 'UTF-8') ?>"></script>
        </head>
        <body class="bg-[#000000] text-white min-h-screen flex items-center justify-center p-4">
            <div class="max-w-md w-full rounded-2xl bg-[#10141e] border border-amber-500/30 p-6 text-center shadow-2xl">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Error 403 • Validasi Form</span>
                <h1 class="text-xl font-bold text-white mt-1">Token Keamanan Kedaluwarsa</h1>
                <p class="text-sm text-slate-300 mt-2">
                    Sesi formulir Anda tidak cocok atau sudah diperbarui. Silakan muat ulang halaman lalu kirim kembali.
                </p>
                <a href="<?= $retryUrl ?>" class="mt-5 inline-flex w-full items-center justify-center py-3 rounded-xl bg-[#e11d48] hover:bg-[#b80035] text-white font-semibold text-sm transition-colors">
                    Muat Ulang Halaman
                </a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}

