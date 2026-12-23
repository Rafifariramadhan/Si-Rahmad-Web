<?php
/**
 * Komponen Header Reusable untuk Student Portal (SCR-01 s.d. SCR-05) & Admin Deck (SCR-06).
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

$currentUser = $currentUser ?? currentUser();
$layoutMode = $layoutMode ?? 'student'; // 'student' | 'admin'
$customHeader = $customHeader ?? null;  // 'rahmat' | null
$activeNav = $activeNav ?? 'siaran';
$pageTitle = $pageTitle ?? 'SiRahmat — MMTC Radio 107.7 FM';
$unreadNotifCount = 0;

if ($currentUser) {
    $pdo = getDB();
    syncLoanLifecycleAlerts($pdo);
    $nStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $nStmt->execute([(int) $currentUser['id']]);
    $unreadNotifCount = (int) $nStmt->fetchColumn();
}

$isDark = ($layoutMode !== 'admin');
$htmlClass = $isDark ? 'dark' : '';
$bodyClass = $isDark
    ? 'bg-[#000000] text-inverse-on-surface antialiased min-h-screen flex flex-col'
    : 'bg-surface font-body-md text-on-surface antialiased flex flex-col min-h-screen selection:bg-primary selection:text-on-primary';
?>
<!DOCTYPE html>
<html class="<?= $htmlClass ?>" lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/logo-mmtc.svg')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('assets/img/logo-mmtc.svg')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/google-fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/material-symbols.css')) ?>">
    <script src="<?= e(url('assets/js/tailwindcss.js')) ?>"></script>
    <script src="<?= e(url('assets/js/tailwind-config.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="<?= $bodyClass ?>">

<?php if ($customHeader === 'rahmat'): ?>
<!-- SCR-03 Custom Chat Header -->
<header class="fixed top-0 w-full z-50 pt-safe bg-[#0A0A0A]/90 backdrop-blur-xl shadow-[0_1px_12px_rgba(0,0,0,0.5)] border-b border-white/[0.06]">
    <div class="h-16 px-margin max-w-5xl mx-auto flex items-center justify-between gap-space-sm">
        <div class="flex items-center gap-space-sm min-w-0">
            <div class="relative flex-shrink-0 flex items-center justify-center">
                <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-cyan-600 via-indigo-600 to-rose-600 p-[1.5px] shadow-[0_0_12px_rgba(6,182,212,0.4)]">
                    <div class="w-full h-full rounded-full bg-[#0d1424] flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px] text-cyan-300">neurology</span>
                    </div>
                </div>
                <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-cyan-400 border-2 border-[#0A0A0A] shadow-[0_0_8px_rgba(6,182,212,0.8)] animate-pulse"></span>
            </div>
            <div class="flex flex-col justify-center min-w-0">
                <div class="flex items-center gap-1.5">
                    <span class="font-headline-md text-headline-md tracking-tight font-bold text-white leading-tight truncate">Rahmat AI</span>
                    <span class="px-1.5 py-0.5 rounded bg-cyan-500/10 border border-cyan-400/30 text-cyan-300 font-label-md text-[10px] tracking-wide uppercase font-semibold leading-none shrink-0">Studio Bot</span>
                </div>
                <div class="flex items-center gap-1.5 mt-0.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                    <span class="font-label-md text-[10px] tracking-wide text-secondary-fixed-dim leading-none truncate">AI Online · Grounded to MMTC DB</span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            <button type="button" onclick="SiRahmat.openModal('panduanPinjamModal')" class="min-h-[40px] px-2.5 py-1.5 rounded-full bg-white/5 border border-white/10 hover:border-cyan-400/40 hover:bg-cyan-500/10 flex items-center gap-1.5 transition-all text-secondary-fixed-dim hover:text-cyan-200">
                <span class="material-symbols-outlined text-[16px] text-cyan-400">auto_stories</span>
                <span class="font-label-md text-label-md font-semibold tracking-tight whitespace-nowrap hidden sm:inline">Panduan Format Pinjam</span>
                <span class="font-label-md text-label-md font-semibold tracking-tight whitespace-nowrap sm:hidden">Panduan</span>
            </button>
            <?php if ($currentUser): ?>
                <div class="relative" id="accountDropdownWrap">
                    <button type="button" onclick="SiRahmat.toggleDropdown('accountDropdownMenu')" class="relative flex items-center justify-center min-w-[40px] min-h-[40px] rounded-full hover:bg-white/5">
                        <img src="<?= e(url($currentUser['avatar'] ?: 'assets/img/avatar-raka.jpg')) ?>" alt="Profil" class="w-8 h-8 rounded-full object-cover ring-1 ring-white/15">
                        <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-emerald-500 rounded-full ring-2 ring-[#0A0A0A]"></span>
                    </button>
                    <?php include __DIR__ . '/partials_account_menu.php'; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php elseif ($layoutMode === 'admin'): ?>
<!-- SCR-06 Admin Dispatch Header -->
<header class="fixed top-0 w-full z-50 pt-safe bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.06)] border-b border-slate-200/80">
    <div class="h-16 px-margin max-w-6xl mx-auto flex items-center justify-between gap-space-sm">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <a href="<?= e(url('admin/dispatch.php')) ?>" class="shrink-0">
                <img src="<?= e(url('assets/img/logo-mmtc.svg')) ?>" alt="MMTC Radio" class="h-9 w-9 rounded-lg object-contain">
            </a>
            <div class="flex flex-col min-w-0">
                <div class="flex items-center gap-space-xs">
                    <span class="w-2 h-2 rounded-full bg-primary-container animate-pulse"></span>
                    <span class="font-label-md text-label-md text-primary font-bold uppercase tracking-wider truncate">MMTC Radio 107.7 FM STMM</span>
                </div>
                <div class="flex items-center gap-space-sm mt-0.5">
                    <h1 class="font-headline-md text-headline-md text-on-surface tracking-tight truncate"><?= e($adminHeaderTitle ?? 'Dispatch Deck') ?></h1>
                    <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-secondary-container/60 shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#10b981]"></span>
                        <span class="font-label-md text-[10px] font-bold text-on-secondary-fixed uppercase tracking-wider">STAF TEKNIK</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="<?= e(url('index.php')) ?>" class="hidden sm:inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200 text-on-surface text-xs font-semibold transition-colors">
                <span class="material-symbols-outlined text-[16px]">podcasts</span>
                <span>Portal Publik</span>
            </a>
            <a href="<?= e(url('admin/dispatch.php?tab=pending')) ?>" aria-label="Notifikasi Antrean" class="relative w-10 h-10 flex items-center justify-center rounded-lg text-secondary hover:bg-surface-container-low transition-colors">
                <span class="material-symbols-outlined text-[22px]">notifications</span>
                <?php if ($unreadNotifCount > 0): ?>
                    <span class="absolute top-1.5 right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-primary-container text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white"><?= $unreadNotifCount ?></span>
                <?php endif; ?>
            </a>
            <?php if ($currentUser): ?>
                <div class="relative" id="accountDropdownWrap">
                    <button type="button" onclick="SiRahmat.toggleDropdown('accountDropdownMenu')" class="w-9 h-9 rounded-full bg-primary flex items-center justify-center shrink-0 text-white shadow-sm hover:bg-primary-container transition-colors">
                        <span class="material-symbols-outlined text-[20px]">person</span>
                    </button>
                    <?php include __DIR__ . '/partials_account_menu.php'; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php else: ?>
<!-- Standard Dark Student Header (SCR-01, SCR-02, SCR-04, SCR-05) -->
<header class="fixed top-0 w-full z-50 pt-safe bg-[#0A0A0A]/90 backdrop-blur-xl shadow-[0_1px_12px_rgba(0,0,0,0.5)] border-b border-white/[0.06]">
    <div class="h-16 px-margin max-w-5xl mx-auto flex items-center justify-between gap-2">
        <a href="<?= e(url('index.php')) ?>" class="flex items-center gap-space-sm min-w-0">
            <img alt="MMTC Radio Monogram Logo" class="h-9 w-9 object-contain rounded-lg shrink-0" src="<?= e(url('assets/img/logo-mmtc.svg')) ?>"/>
            <div class="flex flex-col justify-center min-w-0">
                <div class="flex items-center gap-1.5">
                    <span class="font-headline-md text-headline-md tracking-tight font-bold text-white leading-tight truncate">MMTC RADIO</span>
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-primary-container animate-pulse shrink-0"></span>
                </div>
                <span class="font-label-md text-label-md uppercase tracking-wider text-secondary-fixed-dim leading-none">107.7 FM STMM</span>
            </div>
        </a>
        <div class="flex items-center gap-space-sm shrink-0">
            <?php if ($currentUser): ?>
                <?php if ($currentUser['role'] === 'admin'): ?>
                    <a href="<?= e(url('admin/dispatch.php')) ?>" class="min-h-[40px] px-3 py-1.5 rounded-full bg-primary-container/20 border border-primary-container/40 flex items-center gap-1.5 transition-all hover:bg-primary-container/30">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span class="font-label-md text-label-md text-white font-semibold tracking-wide uppercase">Panel Admin</span>
                    </a>
                <?php else: ?>
                    <span class="min-h-[36px] px-2.5 py-1.5 rounded-full bg-inverse-surface/80 border border-white/[0.08] flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-primary-container shadow-[0_0_8px_rgba(225,29,72,0.8)]"></span>
                        <span class="font-label-md text-label-md text-inverse-on-surface font-semibold tracking-wide uppercase">Mahasiswa</span>
                    </span>
                <?php endif; ?>
                <div class="relative flex items-center justify-center min-w-[44px] min-h-[44px]" id="accountDropdownWrap">
                    <button type="button" onclick="SiRahmat.toggleDropdown('accountDropdownMenu')" class="relative flex items-center justify-center w-9 h-9 rounded-full focus:outline-none">
                        <img alt="Profil" class="w-8 h-8 rounded-full object-cover ring-1 ring-white/15" src="<?= e(url($currentUser['avatar'] ?: 'assets/img/avatar-raka.jpg')) ?>"/>
                        <?php if ($unreadNotifCount > 0): ?>
                            <span class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 bg-primary-container text-white text-[9px] font-bold rounded-full flex items-center justify-center ring-2 ring-[#0A0A0A]"><?= $unreadNotifCount ?></span>
                        <?php else: ?>
                            <span class="absolute top-0 right-0 w-2 h-2 bg-emerald-500 rounded-full ring-2 ring-[#0A0A0A]"></span>
                        <?php endif; ?>
                    </button>
                    <?php include __DIR__ . '/partials_account_menu.php'; ?>
                </div>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>" class="px-4 py-2 rounded-full bg-primary-container text-white font-label-md text-label-md uppercase font-bold">Masuk</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php endif; ?>

<main class="flex-1 w-full <?= $isDark ? 'bg-[#000000]' : 'bg-surface' ?> pt-16 pb-24 min-h-screen overflow-x-hidden">
    <div class="desktop-shell-container <?= $layoutMode === 'admin' ? 'max-w-6xl mx-auto' : '' ?>">
    <?php
    $flashes = consumeFlashes();
    if (!empty($flashes)):
        foreach ($flashes as $fl):
            $flBg = match ($fl['type']) {
                'error' => $isDark ? 'bg-rose-950/80 border-rose-500/40 text-rose-200' : 'bg-rose-50 border-rose-300 text-rose-800',
                'warning' => $isDark ? 'bg-amber-950/80 border-amber-500/40 text-amber-200' : 'bg-amber-50 border-amber-300 text-amber-800',
                default => $isDark ? 'bg-emerald-950/80 border-emerald-500/40 text-emerald-200' : 'bg-emerald-50 border-emerald-300 text-emerald-800',
            };
            $flIcon = match ($fl['type']) {
                'error' => 'error',
                'warning' => 'warning',
                default => 'check_circle',
            };
    ?>
        <div class="mx-margin mt-3 p-3 rounded-xl border <?= $flBg ?> flex items-start gap-2.5 text-sm shadow-sm" role="alert">
            <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5"><?= $flIcon ?></span>
            <span class="flex-1"><?= e($fl['text']) ?></span>
        </div>
    <?php
        endforeach;
    endif;
    ?>

