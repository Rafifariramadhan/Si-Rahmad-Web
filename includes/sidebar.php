<?php
/**
 * Komponen Navigasi Utama Bawah (Mobile-First Bottom Nav & Responsive Desktop Bar).
 */
$layoutMode = $layoutMode ?? 'student';
$activeNav = $activeNav ?? 'siaran';
?>

<?php if ($layoutMode === 'admin'): ?>
<!-- Admin 5-Tab Bottom Navigation -->
<nav class="fixed bottom-0 left-0 right-0 w-full z-50 pb-safe bg-surface-container-lowest/95 backdrop-blur-xl shadow-[0_-2px_12px_rgba(0,0,0,0.06)] border-t border-slate-200/80">
    <div class="h-16 px-gutter-compact max-w-4xl mx-auto grid grid-cols-5 items-center">
        <?php
        $adminTabs = [
            ['key' => 'dispatch',  'href' => url('admin/dispatch.php'),  'icon' => 'tune',               'label' => 'Dispatch'],
            ['key' => 'schedules', 'href' => url('admin/schedules.php'), 'icon' => 'calendar_view_week', 'label' => 'Jadwal'],
            ['key' => 'equipment', 'href' => url('admin/equipment.php'), 'icon' => 'inventory_2',        'label' => 'Vault'],
            ['key' => 'audit',     'href' => url('admin/audit.php'),     'icon' => 'fact_check',         'label' => 'Audit'],
            ['key' => 'users',     'href' => url('admin/#akun'),         'icon' => 'manage_accounts',    'label' => 'Akun'],
        ];
        foreach ($adminTabs as $tab):
            $isActive = ($activeNav === $tab['key']);
            $cls = $isActive ? 'text-primary-container font-bold' : 'text-secondary hover:text-on-surface';
        ?>
            <a href="<?= e($tab['href']) ?>" <?= $isActive ? 'aria-current="page"' : '' ?> class="relative flex flex-col items-center justify-center h-full gap-1 transition-colors <?= $cls ?>">
                <span class="material-symbols-outlined text-[22px] <?= $isActive ? 'icon-filled' : '' ?>"><?= $tab['icon'] ?></span>
                <span class="font-label-md text-label-md leading-none tracking-tight text-center"><?= e($tab['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</nav>

<?php else: ?>
<!-- Student 4-Tab Minimalist Bottom Navigation (SCR-01 s.d. SCR-05) -->
<nav class="fixed bottom-0 left-0 right-0 w-full z-50 pb-safe bg-[#0A0A0A]/95 backdrop-blur-xl shadow-[0_-4px_24px_rgba(0,0,0,0.8)] border-t border-white/[0.06]">
    <div class="h-16 px-gutter max-w-3xl mx-auto flex items-center justify-around">
        <?php
        $tabs = [
            ['key' => 'siaran', 'href' => url('index.php'),                   'icon' => 'settings_input_antenna', 'label' => 'Siaran',    'ai' => false],
            ['key' => 'vault',  'href' => url('modules/equipment/index.php'), 'icon' => 'headphones',             'label' => 'Vault',     'ai' => false],
            ['key' => 'rahmat', 'href' => url('modules/rahmat/index.php'),    'icon' => 'neurology',              'label' => 'Rahmat AI', 'ai' => true],
            ['key' => 'pinjam', 'href' => url('modules/loans/index.php'),     'icon' => 'receipt_long',           'label' => 'Pinjam',    'ai' => false],
        ];
        foreach ($tabs as $tab):
            $isActive = ($activeNav === $tab['key']);
            $linkColor = $isActive ? 'text-white' : 'text-secondary-fixed-dim hover:text-white';
            $dotOpacity = $isActive ? 'opacity-100' : 'opacity-0';
        ?>
            <a href="<?= e($tab['href']) ?>" <?= $isActive ? 'aria-current="page"' : '' ?> class="flex flex-col items-center justify-center min-w-[44px] min-h-[44px] px-3 transition-colors group <?= $linkColor ?>">
                <div class="relative flex flex-col items-center justify-center">
                    <?php if ($tab['ai']): ?>
                        <div class="relative">
                            <span class="material-symbols-outlined text-[24px] text-cyan-400 <?= $isActive ? 'icon-filled' : '' ?>">neurology</span>
                            <span class="absolute -top-0.5 -right-0.5 w-1.5 h-1.5 rounded-full bg-primary-container animate-ping"></span>
                        </div>
                    <?php else: ?>
                        <span class="material-symbols-outlined text-[24px] <?= $isActive ? 'icon-filled' : '' ?>"><?= $tab['icon'] ?></span>
                    <?php endif; ?>
                    <span class="tally-dot <?= $dotOpacity ?> w-1 h-1 rounded-full bg-primary-container mt-1 transition-opacity duration-200 shadow-[0_0_6px_rgba(225,29,72,0.9)]"></span>
                </div>
                <span class="font-label-md text-label-md tracking-tight mt-0.5 <?= $tab['ai'] ? 'text-cyan-200' : '' ?> <?= $isActive ? 'font-semibold' : '' ?>">
                    <?= e($tab['label']) ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
</nav>
<?php endif; ?>

