<?php
// Dropdown Menu Akun di Header (shared antara student & admin)
$isAdminLayout = ($layoutMode ?? 'student') === 'admin';
$menuClasses = $isAdminLayout
    ? 'bg-white border border-slate-200 text-slate-800 shadow-xl'
    : 'bg-[#141722] border border-white/10 text-white shadow-2xl';
$subTextClass = $isAdminLayout ? 'text-slate-500' : 'text-secondary-fixed-dim';
$itemHoverClass = $isAdminLayout ? 'hover:bg-slate-100 text-slate-700' : 'hover:bg-white/5 text-slate-200';
?>
<div id="accountDropdownMenu" class="hidden absolute right-0 top-12 w-64 rounded-2xl p-3 z-50 <?= $menuClasses ?>">
    <div class="pb-2.5 mb-2 border-b <?= $isAdminLayout ? 'border-slate-100' : 'border-white/10' ?>">
        <div class="font-bold text-sm truncate"><?= e($currentUser['nama']) ?></div>
        <div class="text-xs <?= $subTextClass ?> truncate"><?= e($currentUser['nim'] ?: $currentUser['email']) ?></div>
        <div class="text-[11px] <?= $subTextClass ?> truncate mt-0.5"><?= e($currentUser['divisi_prodi']) ?></div>
    </div>
    <div class="flex flex-col gap-1">
        <?php if ($currentUser['role'] === 'admin'): ?>
            <a href="<?= e(url('admin/')) ?>" class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-semibold <?= $itemHoverClass ?>">
                <span class="material-symbols-outlined text-[18px] text-primary-container">tune</span>
                <span>Dispatch &amp; Approval Deck</span>
            </a>
            <a href="<?= e(url('admin/#akun')) ?>" class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-semibold <?= $itemHoverClass ?>">
                <span class="material-symbols-outlined text-[18px] text-emerald-500">manage_accounts</span>
                <span>Kelola Akun</span>
            </a>
            <a href="<?= e(url('index.php')) ?>" class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-semibold <?= $itemHoverClass ?>">
                <span class="material-symbols-outlined text-[18px] text-cyan-400">podcasts</span>
                <span>Portal Siaran &amp; Vault</span>
            </a>
        <?php else: ?>
            <a href="<?= e(url('modules/loans/index.php')) ?>" class="flex items-center justify-between px-2.5 py-2 rounded-xl text-xs font-semibold <?= $itemHoverClass ?>">
                <span class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[18px] text-primary-container">notifications</span>
                    <span>Pelacakan &amp; Notifikasi</span>
                </span>
                <?php if (($unreadNotifCount ?? 0) > 0): ?>
                    <span class="px-1.5 py-0.5 rounded-full bg-primary-container text-white text-[10px] font-bold"><?= $unreadNotifCount ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>
        <form action="<?= e(url($currentUser['role'] === 'admin' ? 'admin/logout.php' : 'logout.php')) ?>" method="post" class="m-0">
            <?= csrfField() ?>
            <button type="submit" class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-semibold text-rose-400 hover:bg-rose-500/10 transition-colors">
                <span class="material-symbols-outlined text-[18px]">logout</span>
                <span>Keluar / Ganti Akun</span>
            </button>
        </form>
    </div>
</div>

