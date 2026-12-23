<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if ($existing = currentUser()) {
    header('Location: ' . ($existing['role'] === 'admin' ? url('admin/dispatch.php') : url('index.php')));
    exit;
}

$errors = [];
$form = ['nama' => '', 'username' => '', 'email' => '', 'nim' => '', 'divisi_prodi' => '', 'no_hp' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    foreach ($form as $k => $_) {
        $form[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($form['nama']) < 3) {
        $errors[] = 'Nama lengkap minimal 3 karakter.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $form['username'])) {
        $errors[] = 'Username harus 3–30 karakter (huruf, angka, atau garis bawah).';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if ($form['nim'] === '') {
        $errors[] = 'NIM mahasiswa wajib diisi (mis. 22/MMTC/04899).';
    }
    if (mb_strlen($password) < 6) {
        $errors[] = 'Kata sandi minimal 6 karakter.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Konfirmasi kata sandi tidak cocok.';
    }

    if (empty($errors)) {
        $pdo = getDB();
        $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? OR username = ?');
        $chk->execute([$form['email'], $form['username']]);
        if ((int) $chk->fetchColumn() > 0) {
            $errors[] = 'Email atau username sudah terdaftar. Gunakan yang lain.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO users (nama, username, email, password_hash, role, nim, divisi_prodi, no_hp, avatar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([
                $form['nama'],
                strtolower($form['username']),
                strtolower($form['email']),
                $hash,
                'mahasiswa',
                $form['nim'],
                $form['divisi_prodi'] !== '' ? $form['divisi_prodi'] : 'Mahasiswa STMM',
                $form['no_hp'],
                'assets/img/avatar-raka.jpg',
            ]);
            $newId = (int) $pdo->lastInsertId();
            // Tambahkan pesan sapaan awal dari Rahmat AI
            $pdo->prepare('INSERT INTO chat_messages (user_id, sender, message_text) VALUES (?, ?, ?)')->execute([
                $newId,
                'rahmat',
                "Halo {$form['nama']}! 👋 Selamat bergabung di Portal MMTC Radio 107.7 FM. Saya Rahmat, asisten studio yang siap membantu cek jadwal siaran dan peminjaman alat praktik.",
            ]);
            addAuditLog($pdo, $newId, 'REGISTER', 'user', $newId, "Registrasi akun mahasiswa baru: {$form['nama']} ({$form['nim']}).");

            setFlash('success', 'Pendaftaran berhasil! Silakan masuk menggunakan akun baru Anda.');
            header('Location: ' . url('login.php'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html class="dark" lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Mahasiswa — SiRahmat</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/logo-mmtc.svg')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('assets/img/logo-mmtc.svg')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/google-fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/material-symbols.css')) ?>">
    <script src="<?= e(url('assets/js/tailwindcss.js')) ?>"></script>
    <script src="<?= e(url('assets/js/tailwind-config.js')) ?>"></script>
</head>
<body class="bg-[#000000] text-inverse-on-surface min-h-screen flex flex-col justify-center items-center p-4">
    <div class="w-full max-w-md flex flex-col gap-4">
        <div class="flex items-center justify-between">
            <a href="<?= e(url('login.php')) ?>" class="inline-flex items-center gap-1.5 text-xs text-secondary-fixed-dim hover:text-white">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                <span>Kembali ke Login</span>
            </a>
            <span class="text-xs font-bold text-primary-container uppercase tracking-wider">107.7 FM STMM</span>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="p-3.5 rounded-xl border border-rose-500/40 bg-rose-950/70 text-rose-200 text-xs flex flex-col gap-1">
                <?php foreach ($errors as $err): ?>
                    <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[16px] text-rose-400">error</span><span><?= e($err) ?></span></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="rounded-2xl bg-[#0e1118] border border-white/10 p-6 shadow-2xl">
            <h1 class="font-headline-md text-headline-md text-white font-bold">Daftar Akun Mahasiswa</h1>
            <p class="text-xs text-secondary-fixed-dim mt-1">Untuk mengakses katalog Equipment Vault dan peminjaman alat praktik.</p>

            <form method="post" action="<?= e(url('register.php')) ?>" class="mt-4 flex flex-col gap-3" novalidate>
                <?= csrfField() ?>
                <div>
                    <label class="text-xs font-semibold text-slate-300">Nama Lengkap *</label>
                    <input name="nama" type="text" required value="<?= e($form['nama']) ?>" placeholder="Mis. Budi Santoso"
                           class="mt-1 w-full h-10 px-3 rounded-xl bg-[#161b26] border border-white/10 text-white text-sm focus:outline-none focus:border-primary-container">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="text-xs font-semibold text-slate-300">Username *</label>
                        <input name="username" type="text" required value="<?= e($form['username']) ?>" placeholder="budisantoso"
                               class="mt-1 w-full h-10 px-3 rounded-xl bg-[#161b26] border border-white/10 text-white text-sm focus:outline-none focus:border-primary-container">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-300">NIM *</label>
                        <input name="nim" type="text" required value="<?= e($form['nim']) ?>" placeholder="23/MMTC/05101"
                               class="mt-1 w-full h-10 px-3 rounded-xl bg-[#161b26] border border-white/10 text-white text-sm focus:outline-none focus:border-primary-container">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-300">Email Kampus / Pribadi *</label>
                    <input name="email" type="email" required value="<?= e($form['email']) ?>" placeholder="budi@mmtc.ac.id"
                           class="mt-1 w-full h-10 px-3 rounded-xl bg-[#161b26] border border-white/10 text-white text-sm focus:outline-none focus:border-primary-container">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="text-xs font-semibold text-slate-300">Program Studi</label>
                        <input name="divisi_prodi" type="text" value="<?= e($form['divisi_prodi']) ?>" placeholder="Manajemen Produksi Siaran"
                               class="mt-1 w-full h-10 px-3 rounded-xl bg-[#161b26] border border-white/10 text-white text-sm focus:outline-none focus:border-primary-container">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-300">No. WhatsApp</label>
                        <input name="no_hp" type="text" value="<?= e($form['no_hp']) ?>" placeholder="0812..."
                               class="mt-1 w-full h-10 px-3 rounded-xl bg-[#161b26] border border-white/10 text-white text-sm focus:outline-none focus:border-primary-container">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="text-xs font-semibold text-slate-300">Kata Sandi *</label>
                        <input name="password" type="password" required placeholder="Min. 6 karakter"
                               class="mt-1 w-full h-10 px-3 rounded-xl bg-[#161b26] border border-white/10 text-white text-sm focus:outline-none focus:border-primary-container">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-300">Ulangi Sandi *</label>
                        <input name="password_confirm" type="password" required placeholder="Ulangi kata sandi"
                               class="mt-1 w-full h-10 px-3 rounded-xl bg-[#161b26] border border-white/10 text-white text-sm focus:outline-none focus:border-primary-container">
                    </div>
                </div>
                <button type="submit" class="w-full h-11 mt-2 rounded-xl bg-primary-container hover:bg-primary text-white font-bold text-sm transition-all">
                    Daftar &amp; Buat Akun
                </button>
            </form>
        </div>
    </div>
</body>
</html>

