<?php
if (!defined('ADMIN_ROUTER_ENTRY')) {
    http_response_code(403);
    exit('Akses langsung ditolak. Gunakan portal /admin/.');
}
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireRole('admin');
$pdo = getDB();

$errors = [];
$form = [
    'nama' => '',
    'username' => '',
    'email' => '',
    'role' => 'admin',
    'nim' => '',
    'divisi_prodi' => 'Divisi Teknik & Program MMTC Radio',
    'no_hp' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = trim((string) ($_POST['action'] ?? ''));

    if ($action === 'create') {
        foreach ($form as $k => $_) {
            $form[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        $form['username'] = (string) preg_replace('/\s+/', ' ', $form['username']);
        $form['email'] = strtolower($form['email']);
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        if (mb_strlen($form['nama']) < 3) {
            $errors[] = 'Nama lengkap minimal 3 karakter.';
        }
        if (!preg_match('/^[a-zA-Z0-9_ .-]{3,60}$/', $form['username'])) {
            $errors[] = 'Username harus 3–60 karakter (huruf, angka, spasi, titik, strip, atau garis bawah).';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (!in_array($form['role'], ['admin', 'mahasiswa'], true)) {
            $errors[] = 'Peran (role) tidak valid.';
        }
        if (mb_strlen($password) < 8) {
            $errors[] = 'Kata sandi minimal 8 karakter.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi kata sandi tidak cocok.';
        }

        if (empty($errors)) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?)');
            $chk->execute([$form['email'], $form['username']]);
            if ((int) $chk->fetchColumn() > 0) {
                $errors[] = 'Email atau username sudah terdaftar.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $avatar = $form['role'] === 'admin' ? 'assets/img/avatar-sarah.jpg' : 'assets/img/avatar-raka.jpg';
                $ins = $pdo->prepare('INSERT INTO users (nama, username, email, password_hash, role, nim, divisi_prodi, no_hp, avatar, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)');
                $ins->execute([
                    $form['nama'],
                    $form['username'],
                    $form['email'],
                    $hash,
                    $form['role'],
                    $form['nim'] !== '' ? $form['nim'] : ($form['role'] === 'admin' ? 'STAF-TEK' : 'MAHASISWA'),
                    $form['divisi_prodi'] !== '' ? $form['divisi_prodi'] : ($form['role'] === 'admin' ? 'Divisi Teknik & Program MMTC Radio' : 'Mahasiswa STMM'),
                    $form['no_hp'] !== '' ? $form['no_hp'] : '-',
                    $avatar,
                ]);
                $newId = (int) $pdo->lastInsertId();
                addAuditLog(
                    $pdo,
                    (int) $currentUser['id'],
                    'CREATE_USER',
                    'user',
                    $newId,
                    "Menambahkan akun {$form['role']} '{$form['username']}' ({$form['email']})."
                );
                setFlash('success', "Akun {$form['role']} '{$form['username']}' berhasil didaftarkan.");
                header('Location: ' . url('admin/users.php'));
                exit;
            }
        }
    } elseif ($action === 'toggle_active') {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        if ($targetId === (int) $currentUser['id']) {
            setFlash('error', 'Anda tidak dapat menonaktifkan akun yang sedang dipakai.');
        } elseif ($targetId > 0) {
            $st = $pdo->prepare('SELECT id, username, role, is_active FROM users WHERE id = ? LIMIT 1');
            $st->execute([$targetId]);
            $target = $st->fetch();
            if ($target) {
                $newState = ((int) $target['is_active'] === 1) ? 0 : 1;
                $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$newState, $targetId]);
                $stateLabel = $newState === 1 ? 'diaktifkan' : 'dinonaktifkan';
                addAuditLog(
                    $pdo,
                    (int) $currentUser['id'],
                    'TOGGLE_USER_STATUS',
                    'user',
                    $targetId,
                    "Akun '{$target['username']}' ({$target['role']}) {$stateLabel}."
                );
                setFlash('success', "Akun '{$target['username']}' berhasil {$stateLabel}.");
            }
        }
        header('Location: ' . url('admin/users.php'));
        exit;
    } elseif ($action === 'reset_password') {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        $newPass = (string) ($_POST['new_password'] ?? '');
        if ($targetId <= 0 || mb_strlen($newPass) < 8) {
            setFlash('error', 'Kata sandi baru minimal 8 karakter.');
        } else {
            $st = $pdo->prepare('SELECT id, username FROM users WHERE id = ? LIMIT 1');
            $st->execute([$targetId]);
            $target = $st->fetch();
            if ($target) {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $targetId]);
                addAuditLog(
                    $pdo,
                    (int) $currentUser['id'],
                    'RESET_USER_PASSWORD',
                    'user',
                    $targetId,
                    "Mereset kata sandi untuk akun '{$target['username']}'."
                );
                setFlash('success', "Kata sandi akun '{$target['username']}' berhasil diperbarui.");
            }
        }
        header('Location: ' . url('admin/users.php'));
        exit;
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$roleFilter = trim((string) ($_GET['role'] ?? 'all'));
if (!in_array($roleFilter, ['all', 'admin', 'mahasiswa'], true)) {
    $roleFilter = 'all';
}

$sql = 'SELECT id, nama, username, email, role, nim, divisi_prodi, is_active, created_at FROM users WHERE 1=1';
$params = [];
if ($roleFilter !== 'all') {
    $sql .= ' AND role = ?';
    $params[] = $roleFilter;
}
if ($search !== '') {
    $sql .= ' AND (LOWER(nama) LIKE LOWER(?) OR LOWER(username) LIKE LOWER(?) OR LOWER(email) LIKE LOWER(?) OR LOWER(COALESCE(nim, \'\')) LIKE LOWER(?))';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
$sql .= " ORDER BY CASE role WHEN 'admin' THEN 1 ELSE 2 END, id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
$memberCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa' AND is_active = 1")->fetchColumn();

$pageTitle = 'Kelola Akun Staf & Pengguna — Admin MMTC Radio';
$adminHeaderTitle = 'Kelola Akun';
$activeNav = 'users';
$layoutMode = 'admin';
include __DIR__ . '/../../includes/header.php';
?>

<div class="flex flex-col w-full text-on-surface px-margin pt-4 pb-8 gap-4">
    <div class="flex items-center justify-between flex-wrap gap-2">
        <div>
            <h2 class="font-headline-md text-headline-md font-bold text-on-surface">Manajemen Akun Admin &amp; Pengunjung</h2>
            <p class="text-xs text-secondary">Daftarkan staf admin baru atau kelola akun pengunjung langsung dari web tanpa XAMPP lokal.</p>
        </div>
        <div class="flex items-center gap-2 text-xs">
            <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold"><?= $adminCount ?> Admin Aktif</span>
            <span class="px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-bold"><?= $memberCount ?> Publik Aktif</span>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="p-3.5 rounded-xl border border-rose-300 bg-rose-50 text-rose-800 text-xs flex flex-col gap-1" role="alert">
            <?php foreach ($errors as $err): ?>
                <span>• <?= e($err) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Form Tambah Akun -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
        <h3 class="text-sm font-bold text-on-surface mb-3 flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[18px] text-primary-container">person_add</span>
            <span>Daftarkan Akun Baru</span>
        </h3>
        <form method="post" action="<?= e(url('admin/users.php')) ?>" class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create">
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Nama Lengkap *</label>
                <input type="text" name="nama" required value="<?= e($form['nama']) ?>" placeholder="Mis. Admin Kelompok 4"
                       class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Username *</label>
                <input type="text" name="username" required value="<?= e($form['username']) ?>" placeholder="Mis. kelompok 4"
                       class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Email *</label>
                <input type="email" name="email" required value="<?= e($form['email']) ?>" placeholder="Mis. kelompok4@mmtc.ac.id"
                       class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Peran / Role *</label>
                <select name="role" class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs bg-white">
                    <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin (Staf Divisi Teknik — /admin/)</option>
                    <option value="mahasiswa" <?= $form['role'] === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa / Pengunjung Publik (/login.php)</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Kode Staf / NIM</label>
                <input type="text" name="nim" value="<?= e($form['nim']) ?>" placeholder="STAF-K4-01"
                       class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Divisi / Prodi</label>
                <input type="text" name="divisi_prodi" value="<?= e($form['divisi_prodi']) ?>"
                       class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Kata Sandi * (min. 8 karakter)</label>
                <input type="password" name="password" required minlength="8" autocomplete="new-password"
                       class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Konfirmasi Kata Sandi *</label>
                <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"
                       class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs">
            </div>
            <div class="md:col-span-2 flex justify-end pt-1">
                <button type="submit" class="h-10 px-5 rounded-xl bg-primary-container hover:bg-primary text-white text-xs font-bold flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">save</span>
                    <span>Simpan &amp; Daftarkan Akun</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Filter & Pencarian -->
    <form method="get" class="flex flex-wrap gap-2">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama, username, email, atau NIM..."
               class="flex-1 min-w-[200px] h-10 px-3 rounded-xl bg-white border border-slate-200 text-xs">
        <select name="role" class="h-10 px-3 rounded-xl bg-white border border-slate-200 text-xs">
            <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>Semua Role</option>
            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="mahasiswa" <?= $roleFilter === 'mahasiswa' ? 'selected' : '' ?>>Publik / Mahasiswa</option>
        </select>
        <button type="submit" class="h-10 px-4 rounded-xl bg-inverse-surface text-white text-xs font-bold">Filter</button>
    </form>

    <!-- Daftar Akun -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="divide-y divide-slate-100">
            <?php if (empty($users)): ?>
                <div class="p-6 text-center text-xs text-secondary">Tidak ada akun yang cocok.</div>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                <div class="p-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-bold text-on-surface"><?= e($u['nama']) ?></span>
                            <span class="px-2 py-0.5 rounded font-mono text-[10px] font-bold bg-slate-100 text-slate-800"><?= e($u['username']) ?></span>
                            <?php if ($u['role'] === 'admin'): ?>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">Admin</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-bold uppercase">Publik</span>
                            <?php endif; ?>
                            <?php if ((int) $u['is_active'] !== 1): ?>
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold uppercase">Nonaktif</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-[11px] text-secondary mt-0.5"><?= e($u['email']) ?> • <?= e($u['nim'] ?: '-') ?> • <?= e($u['divisi_prodi'] ?: '-') ?></p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap shrink-0">
                        <form method="post" action="<?= e(url('admin/users.php')) ?>" class="flex items-center gap-1.5">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="password" name="new_password" minlength="8" required placeholder="Password baru" autocomplete="new-password"
                                   class="h-8 w-32 px-2 rounded-lg border border-slate-300 text-[11px]">
                            <button type="submit" class="h-8 px-2.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold">Reset</button>
                        </form>
                        <?php if ((int) $u['id'] !== (int) $currentUser['id']): ?>
                            <form method="post" action="<?= e(url('admin/users.php')) ?>">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="toggle_active">
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <button type="submit" class="h-8 px-2.5 rounded-lg text-[11px] font-bold <?= (int) $u['is_active'] === 1 ? 'bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' ?>">
                                    <?= (int) $u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="text-[10px] text-secondary font-semibold px-2">Akun Anda</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
