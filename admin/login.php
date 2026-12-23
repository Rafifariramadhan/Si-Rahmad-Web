<?php
/**
 * Halaman Login Terpisah khusus Staf Divisi Teknik (Admin).
 * Tidak ada kredensial hardcoded dan tidak dapat digunakan oleh akun Mahasiswa.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('X-Robots-Tag: noindex, nofollow, noarchive');

$existing = currentUser();
if ($existing && $existing['role'] === 'admin') {
    header('Location: ' . url('admin/dispatch.php'));
    exit;
}

$errors = [];
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $errors[] = 'Email/username dan kata sandi staf wajib diisi.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE (email = ? OR username = ?) AND is_active = 1 LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Kredensial staf tidak sesuai.';
        } elseif ($user['role'] !== 'admin') {
            addAuditLog($pdo, (int) $user['id'], 'ADMIN_LOGIN_DENIED', 'user', (int) $user['id'], 'Akun non-admin mencoba masuk melalui portal /admin/login.php.');
            $errors[] = 'Akses ditolak. Akun ini tidak memiliki izin pengelola Divisi Teknik.';
        } else {
            loginUser($user);
            addAuditLog($pdo, (int) $user['id'], 'ADMIN_LOGIN', 'user', (int) $user['id'], "Staf admin {$user['nama']} masuk melalui portal /admin/.");
            setFlash('success', 'Selamat bertugas, ' . $user['nama'] . '.');
            header('Location: ' . url('admin/dispatch.php'));
            exit;
        }
    }
}

$flashes = consumeFlashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Login Staf Teknik — Admin Portal SiRahmat</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/logo-mmtc.svg')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('assets/img/logo-mmtc.svg')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/google-fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/material-symbols.css')) ?>">
    <script src="<?= e(url('assets/js/tailwindcss.js')) ?>"></script>
    <script src="<?= e(url('assets/js/tailwind-config.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="bg-slate-950 text-white min-h-screen flex flex-col justify-center items-center p-4">
    <div class="w-full max-w-md flex flex-col gap-4">
        <div class="flex items-center justify-center gap-3">
            <img src="<?= e(url('assets/img/logo-mmtc.svg')) ?>" alt="MMTC Radio" class="w-11 h-11 rounded-xl">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="font-headline-md text-xl font-extrabold tracking-tight text-white">DISPATCH DECK</h1>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 text-[10px] font-bold uppercase tracking-wider">Admin Only</span>
                </div>
                <p class="text-xs text-slate-400">MMTC Radio 107.7 FM • Divisi Teknik &amp; Program</p>
            </div>
        </div>

        <?php foreach ($flashes as $fl): ?>
            <div class="p-3 rounded-xl border border-amber-500/30 bg-amber-950/60 text-amber-200 text-xs flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">info</span>
                <span><?= e($fl['text']) ?></span>
            </div>
        <?php endforeach; ?>

        <?php if (!empty($errors)): ?>
            <div class="p-3.5 rounded-xl border border-rose-500/40 bg-rose-950/70 text-rose-200 text-xs flex items-start gap-2.5">
                <span class="material-symbols-outlined text-[18px] text-rose-400 shrink-0">gpp_bad</span>
                <div class="flex flex-col gap-1">
                    <?php foreach ($errors as $err): ?><span><?= e($err) ?></span><?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 shadow-2xl">
            <h2 class="font-headline-md text-lg font-bold text-white">Masuk Panel Pengelola</h2>
            <p class="text-xs text-slate-400 mt-1">Area terbatas khusus staf Divisi Teknik MMTC Radio.</p>

            <form method="post" action="<?= e(url('admin/login.php')) ?>" class="mt-5 flex flex-col gap-4" novalidate>
                <?= csrfField() ?>
                <div class="flex flex-col gap-1.5">
                    <label for="identifier" class="text-xs font-semibold text-slate-300 uppercase tracking-wider">Email atau Username Staf</label>
                    <input id="identifier" name="identifier" type="text" required autocomplete="username"
                           value="<?= e($identifier) ?>" placeholder="Masukkan email/username staf"
                           class="w-full h-11 px-3.5 rounded-xl bg-slate-950 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-primary-container focus:ring-1 focus:ring-primary-container">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="password" class="text-xs font-semibold text-slate-300 uppercase tracking-wider">Kata Sandi</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           placeholder="Masukkan kata sandi"
                           class="w-full h-11 px-3.5 rounded-xl bg-slate-950 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-primary-container focus:ring-1 focus:ring-primary-container">
                </div>

                <button type="submit" class="w-full h-12 rounded-xl bg-primary-container hover:bg-primary text-white font-bold text-sm flex items-center justify-center gap-2 transition-colors">
                    <span>Masuk Dispatch Deck</span>
                    <span class="material-symbols-outlined text-[18px]">admin_panel_settings</span>
                </button>
            </form>
        </div>

        <a href="<?= e(url('index.php')) ?>" class="text-center text-xs text-slate-400 hover:text-white transition-colors">
            ← Kembali ke Portal Publik
        </a>
    </div>
</body>
</html>
