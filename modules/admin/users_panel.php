<?php
/**
 * Panel inline Kelola Akun yang langsung tampil di /admin/#akun.
 */
if (!defined('ADMIN_ROUTER_ENTRY')) {
    http_response_code(403);
    exit('Akses langsung ditolak. Gunakan portal /admin/.');
}
$accErrors = $accountData['errors'] ?? [];
$accForm = $accountData['form'] ?? [];
$accUsers = $accountData['users'] ?? [];
$accSearch = $accountData['search'] ?? '';
$accRoleFilter = $accountData['roleFilter'] ?? 'all';
$accAdminCount = (int) ($accountData['adminCount'] ?? 0);
$accMemberCount = (int) ($accountData['memberCount'] ?? 0);
$accActionUrl = url('admin/');
?>
<section id="akun" class="px-margin pt-8 pb-6 flex flex-col gap-4 scroll-mt-20">
    <div class="flex items-center justify-between flex-wrap gap-2 pt-4 border-t border-slate-200">
        <div>
            <div class="flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[20px] text-primary-container">manage_accounts</span>
                <h2 class="font-headline-md text-headline-md font-bold text-on-surface">Menu Akun — Kelola Admin &amp; Pengunjung</h2>
            </div>
            <p class="text-xs text-secondary mt-0.5">Tambah akun baru, reset password, atau nonaktifkan akun langsung dari <strong>/admin/</strong>.</p>
        </div>
        <div class="flex items-center gap-2 text-xs">
            <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold"><?= $accAdminCount ?> Admin Aktif</span>
            <span class="px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-bold"><?= $accMemberCount ?> Publik Aktif</span>
        </div>
    </div>

    <?php if (!empty($accErrors)): ?>
        <div class="p-3.5 rounded-xl border border-rose-300 bg-rose-50 text-rose-800 text-xs flex flex-col gap-1" role="alert">
            <?php foreach ($accErrors as $err): ?>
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
        <form method="post" action="<?= e($accActionUrl) ?>" class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <?= csrfField() ?>
            <input type="hidden" name="account_action" value="create">
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Nama Lengkap *</label>
                <input type="text" name="nama" required value="<?= e($accForm['nama'] ?? '') ?>" placeholder="Mis. Admin Baru"
                       class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Username *</label>
                <input type="text" name="username" required value="<?= e($accForm['username'] ?? '') ?>" placeholder="Mis. staf_teknik"
                       class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Email *</label>
                <input type="email" name="email" required value="<?= e($accForm['email'] ?? '') ?>" placeholder="Mis. staf@mmtc.ac.id"
                       class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Peran / Role *</label>
                <select name="role" class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs bg-white">
                    <option value="admin" <?= ($accForm['role'] ?? 'admin') === 'admin' ? 'selected' : '' ?>>Admin (Staf Divisi Teknik — /admin/)</option>
                    <option value="mahasiswa" <?= ($accForm['role'] ?? 'admin') === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa / Pengunjung Publik (/login.php)</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Kode Staf / NIM</label>
                <input type="text" name="nim" value="<?= e($accForm['nim'] ?? '') ?>" placeholder="STAF-TEK-02"
                       class="w-full h-10 px-3 rounded-lg border border-slate-300 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Divisi / Prodi</label>
                <input type="text" name="divisi_prodi" value="<?= e($accForm['divisi_prodi'] ?? 'Divisi Teknik & Program MMTC Radio') ?>"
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

    <!-- Filter & Pencarian Akun -->
    <form method="get" action="<?= e($accActionUrl) ?>#akun" class="flex flex-wrap gap-2">
        <input type="search" name="uq" value="<?= e($accSearch) ?>" placeholder="Cari nama, username, email, atau NIM..."
               class="flex-1 min-w-[200px] h-10 px-3 rounded-xl bg-white border border-slate-200 text-xs">
        <select name="urole" class="h-10 px-3 rounded-xl bg-white border border-slate-200 text-xs">
            <option value="all" <?= $accRoleFilter === 'all' ? 'selected' : '' ?>>Semua Role</option>
            <option value="admin" <?= $accRoleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="mahasiswa" <?= $accRoleFilter === 'mahasiswa' ? 'selected' : '' ?>>Publik / Mahasiswa</option>
        </select>
        <button type="submit" class="h-10 px-4 rounded-xl bg-inverse-surface text-white text-xs font-bold">Filter</button>
    </form>

    <!-- Daftar Akun -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="divide-y divide-slate-100">
            <?php if (empty($accUsers)): ?>
                <div class="p-6 text-center text-xs text-secondary">Tidak ada akun yang cocok.</div>
            <?php else: ?>
                <?php foreach ($accUsers as $u): ?>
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
                        <form method="post" action="<?= e($accActionUrl) ?>" class="flex items-center gap-1.5">
                            <?= csrfField() ?>
                            <input type="hidden" name="account_action" value="reset_password">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="password" name="new_password" minlength="8" required placeholder="Password baru" autocomplete="new-password"
                                   class="h-8 w-32 px-2 rounded-lg border border-slate-300 text-[11px]">
                            <button type="submit" class="h-8 px-2.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold">Reset</button>
                        </form>
                        <?php if ((int) $u['id'] !== (int) $currentUser['id']): ?>
                            <form method="post" action="<?= e($accActionUrl) ?>">
                                <?= csrfField() ?>
                                <input type="hidden" name="account_action" value="toggle_active">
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
</section>
