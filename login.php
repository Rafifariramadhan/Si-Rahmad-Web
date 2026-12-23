<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

// Jika sudah login, arahkan sesuai role
if ($existing = currentUser()) {
    header('Location: ' . ($existing['role'] === 'admin' ? url('modules/admin/dispatch.php') : url('index.php')));
    exit;
}

$errors = [];
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $errors[] = 'Email/username dan kata sandi wajib diisi.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE (email = ? OR username = ?) AND is_active = 1 LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Email/username atau kata sandi tidak sesuai.';
        } else {
            loginUser($user);
            addAuditLog($pdo, (int) $user['id'], 'LOGIN', 'user', (int) $user['id'], "Pengguna {$user['nama']} ({$user['role']}) masuk ke sistem.");
            setFlash('success', 'Selamat datang kembali, ' . $user['nama'] . '!');
            header('Location: ' . ($user['role'] === 'admin' ? url('modules/admin/dispatch.php') : url('index.php')));
            exit;
        }
    }
}

$flashes = consumeFlashes();
?>
<!DOCTYPE html>
<html class="dark" lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SiRahmat MMTC Radio 107.7 FM</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/google-fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/material-symbols.css')) ?>">
    <script src="<?= e(url('assets/js/tailwindcss.js')) ?>"></script>
    <script src="<?= e(url('assets/js/tailwind-config.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="bg-[#000000] text-inverse-on-surface min-h-screen flex flex-col justify-center items-center p-4 relative overflow-x-hidden">
    <!-- Ambient Broadcast Glow -->
    <div class="fixed -top-24 -right-24 w-80 h-80 rounded-full bg-primary-container/15 blur-3xl pointer-events-none"></div>
    <div class="fixed -bottom-24 -left-24 w-72 h-72 rounded-full bg-cyan-500/10 blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10 flex flex-col gap-4">
        <!-- Brand Header -->
        <div class="flex items-center justify-center gap-3 mb-1">
            <img src="<?= e(url('assets/img/logo-mmtc.svg')) ?>" alt="MMTC Radio" class="w-12 h-12 rounded-xl shadow-lg">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="font-headline-lg-mobile text-headline-lg-mobile font-extrabold text-white tracking-tight">MMTC RADIO</h1>
                    <span class="px-2 py-0.5 rounded-full bg-primary-container/20 text-primary-container text-[10px] font-bold uppercase tracking-wider flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-primary-container animate-pulse"></span> 107.7 FM
                    </span>
                </div>
                <p class="text-xs text-secondary-fixed-dim">Portal Jadwal Siaran, Equipment Vault &amp; Rahmat AI</p>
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
                <span class="material-symbols-outlined text-[18px] text-rose-400 shrink-0">error</span>
                <div class="flex flex-col gap-1">
                    <?php foreach ($errors as $err): ?>
                        <span><?= e($err) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Login Card -->
        <div class="rounded-2xl bg-[#0e1118] border border-white/10 p-6 shadow-2xl">
            <h2 class="font-headline-md text-headline-md text-white font-bold">Masuk ke Studio Portal</h2>
            <p class="text-xs text-secondary-fixed-dim mt-1">Gunakan akun Mahasiswa STMM atau Staf Divisi Teknik.</p>

            <form method="post" action="<?= e(url('login.php')) ?>" class="mt-5 flex flex-col gap-4" novalidate>
                <?= csrfField() ?>
                <div class="flex flex-col gap-1.5">
                    <label for="identifier" class="text-xs font-semibold text-slate-200 uppercase tracking-wider">Email atau Username</label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[18px] text-secondary-fixed-dim absolute left-3.5 top-3">person</span>
                        <input id="identifier" name="identifier" type="text" required autocomplete="username"
                               value="<?= e($identifier) ?>"
                               placeholder="raka@mmtc.ac.id atau raka"
                               class="w-full h-11 pl-10 pr-4 rounded-xl bg-[#161b26] border border-white/10 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-primary-container focus:ring-1 focus:ring-primary-container">
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="password" class="text-xs font-semibold text-slate-200 uppercase tracking-wider">Kata Sandi</label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[18px] text-secondary-fixed-dim absolute left-3.5 top-3">lock</span>
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                               placeholder="Masukkan kata sandi"
                               class="w-full h-11 pl-10 pr-4 rounded-xl bg-[#161b26] border border-white/10 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-primary-container focus:ring-1 focus:ring-primary-container">
                    </div>
                </div>

                <button type="submit" class="w-full h-12 mt-1 rounded-xl bg-primary-container hover:bg-primary text-white font-bold text-sm flex items-center justify-center gap-2 shadow-[0_0_20px_rgba(225,29,72,0.35)] active:scale-[0.98] transition-all">
                    <span>Masuk Sekarang</span>
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
            </form>

            <div class="mt-4 pt-4 border-t border-white/10 text-center">
                <span class="text-xs text-secondary-fixed-dim">Belum memiliki akun mahasiswa?</span>
                <a href="<?= e(url('register.php')) ?>" class="text-xs font-bold text-cyan-300 hover:text-cyan-200 ml-1">Daftar Akun Baru</a>
            </div>
        </div>

        <!-- Demo Accounts Card -->
        <div class="rounded-2xl bg-[#0b0e14] border border-white/[0.08] p-4 flex flex-col gap-2.5">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-cyan-300 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[15px]">key</span> Akun Demo Pengujian
                </span>
                <span class="text-[10px] text-secondary-fixed-dim">Klik untuk isi cepat</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <button type="button" onclick="fillDemo('raka@mmtc.ac.id', 'mahasiswa123')" class="text-left p-2.5 rounded-xl bg-white/[0.04] hover:bg-white/[0.08] border border-white/[0.06] transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-white">Mahasiswa (Raka)</span>
                        <span class="w-2 h-2 rounded-full bg-primary-container"></span>
                    </div>
                    <div class="text-[11px] text-secondary-fixed-dim mt-0.5 font-mono">raka@mmtc.ac.id</div>
                    <div class="text-[10px] text-slate-400 font-mono">Pass: mahasiswa123</div>
                </button>
                <button type="button" onclick="fillDemo('nadya@mmtc.ac.id', 'admin123')" class="text-left p-2.5 rounded-xl bg-white/[0.04] hover:bg-white/[0.08] border border-white/[0.06] transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-white">Admin Staf (Nadya)</span>
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    </div>
                    <div class="text-[11px] text-secondary-fixed-dim mt-0.5 font-mono">nadya@mmtc.ac.id</div>
                    <div class="text-[10px] text-slate-400 font-mono">Pass: admin123</div>
                </button>
            </div>
        </div>
    </div>

    <script>
        function fillDemo(email, pass) {
            document.getElementById('identifier').value = email;
            document.getElementById('password').value = pass;
        }
    </script>
</body>
</html>

