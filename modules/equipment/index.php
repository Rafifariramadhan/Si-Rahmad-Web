<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireLogin();
$pdo = getDB();

$search = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['cat'] ?? 'all'));
$sort = trim((string) ($_GET['sort'] ?? 'stock_desc'));
$readyOnly = isset($_GET['ready']) ? ($_GET['ready'] === '1') : false;
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;

$categories = ['all' => 'Semua Kategori', 'Mikrofon' => 'Mikrofon', 'Audio Recorder' => 'Audio Recorder', 'Mixer & Interface' => 'Mixer & Interface', 'Headphone' => 'Headphone', 'Kabel & Stand' => 'Kabel & Stand'];
if (!array_key_exists($category, $categories)) {
    $category = 'all';
}

// Ambil semua equipment lalu hitung stok tersedia real-time untuk filtering & sorting akurat
$sql = 'SELECT * FROM equipment WHERE 1=1';
$params = [];
if ($category !== 'all') {
    $sql .= ' AND category = ?';
    $params[] = $category;
}
if ($search !== '') {
    $sql .= ' AND (LOWER(name) LIKE LOWER(?) OR LOWER(short_desc) LIKE LOWER(?) OR LOWER(code) LIKE LOWER(?) OR LOWER(category) LIKE LOWER(?))';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allItems = $stmt->fetchAll();

// Hitung telemetri global seluruh vault
$allVaultStats = $pdo->query('SELECT * FROM equipment')->fetchAll();
$totalReadyUnitsGlobal = 0;
$totalMaintGlobal = 0;
foreach ($allVaultStats as $vs) {
    $totalReadyUnitsGlobal += getCurrentAvailableUnits($pdo, $vs);
    $totalMaintGlobal += (int) $vs['maintenance_units'];
}

foreach ($allItems as &$item) {
    $item['available_units'] = getCurrentAvailableUnits($pdo, $item);
}
unset($item);

if ($readyOnly) {
    $allItems = array_values(array_filter($allItems, fn($i) => $i['available_units'] > 0));
}

usort($allItems, function ($a, $b) use ($sort) {
    return match ($sort) {
        'stock_asc' => $a['available_units'] <=> $b['available_units'],
        'name_asc'  => strcmp($a['name'], $b['name']),
        default     => $b['available_units'] <=> $a['available_units'],
    };
});

$totalFiltered = count($allItems);
$totalPages = max(1, (int) ceil($totalFiltered / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$items = array_slice($allItems, $offset, $perPage);

$pageTitle = 'Equipment Vault — Katalog Alat MMTC Radio';
$activeNav = 'vault';
$layoutMode = 'student';
include __DIR__ . '/../../includes/header.php';

function buildVaultUrl(array $overrides = []): string
{
    $params = [
        'q' => $_GET['q'] ?? '',
        'cat' => $_GET['cat'] ?? 'all',
        'sort' => $_GET['sort'] ?? 'stock_desc',
        'ready' => isset($_GET['ready']) ? $_GET['ready'] : '0',
        'page' => $_GET['page'] ?? 1,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    return url('modules/equipment/index.php?' . http_build_query($params));
}
?>

<div class="flex flex-col w-full text-inverse-on-surface">
    <!-- Sticky Sub-Header with Telemetry Counter -->
    <section class="px-margin pt-3 pb-2 flex flex-col gap-2 bg-[#000000]">
        <div class="flex items-center justify-between gap-2">
            <div class="flex flex-col min-w-0">
                <div class="flex items-center gap-1.5">
                    <h1 class="font-headline-md text-headline-md text-white tracking-tight font-bold">Equipment Vault</h1>
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.8)]"></span>
                </div>
                <p class="font-body-sm text-body-sm text-secondary-fixed-dim">Divisi Teknik &amp; Logistik Siaran MMTC</p>
            </div>
            <!-- Live Status Capsule Pill -->
            <div class="flex items-center gap-2 px-2.5 py-1.5 rounded-full bg-inverse-surface/60 border border-white/[0.08] backdrop-blur-md shadow-sm shrink-0">
                <span class="flex items-center gap-1 font-label-numeric text-[11px] text-emerald-400 tnum">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <?= $totalReadyUnitsGlobal ?> Siap
                </span>
                <span class="text-secondary/60 text-[10px]">•</span>
                <span class="flex items-center gap-1 font-label-numeric text-[11px] text-amber-400/90 tnum">
                    <?= $totalMaintGlobal ?> Maint
                </span>
            </div>
        </div>

        <!-- Search Input Bar -->
        <form method="get" action="<?= e(url('modules/equipment/index.php')) ?>" class="relative flex items-center w-full mt-1">
            <input type="hidden" name="cat" value="<?= e($category) ?>">
            <input type="hidden" name="sort" value="<?= e($sort) ?>">
            <input type="hidden" name="ready" value="<?= $readyOnly ? '1' : '0' ?>">
            <span class="material-symbols-outlined absolute left-3.5 text-secondary-fixed-dim text-[20px] pointer-events-none">search</span>
            <input class="w-full h-11 pl-10 pr-20 rounded-xl bg-inverse-surface/70 border border-white/[0.08] text-white placeholder-secondary-fixed-dim font-body-md text-body-md focus:outline-none focus:bg-inverse-surface focus:shadow-[0_0_0_1px_rgba(225,29,72,0.8),0_0_12px_rgba(225,29,72,0.3)] transition-all"
                   id="vault-search-input" name="q" value="<?= e($search) ?>"
                   placeholder="Cari mikrofon, recorder, mixer, kabel..." type="search"/>
            <?php if ($search !== ''): ?>
                <a href="<?= e(buildVaultUrl(['q' => '', 'page' => 1])) ?>" aria-label="Bersihkan pencarian"
                   class="absolute right-12 w-7 h-7 flex items-center justify-center text-secondary-fixed-dim hover:text-white">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </a>
            <?php endif; ?>
            <button type="submit" class="absolute right-2 px-2.5 py-1 rounded-lg bg-primary-container/90 hover:bg-primary-container text-white text-[11px] font-bold">
                Cari
            </button>
        </form>
    </section>

    <!-- Horizontal Filter Chips Rail -->
    <section class="w-full overflow-x-auto no-scrollbar py-2.5 px-margin flex items-center gap-2">
        <?php foreach ($categories as $catKey => $catLabel):
            $isActive = ($category === $catKey);
            $cls = $isActive
                ? 'bg-white text-on-surface font-bold shadow-md'
                : 'bg-inverse-surface/80 border border-white/[0.06] text-secondary-fixed-dim hover:text-white';
        ?>
            <a href="<?= e(buildVaultUrl(['cat' => $catKey, 'page' => 1])) ?>"
               class="shrink-0 px-3.5 py-1.5 rounded-full font-label-md text-label-md transition-all active:scale-95 <?= $cls ?>">
                <?= e($catLabel) ?>
            </a>
        <?php endforeach; ?>
    </section>

    <!-- Filter & Sorting Utility Capsules -->
    <section class="px-margin pt-1 pb-3 flex items-center justify-between gap-2 flex-wrap">
        <form method="get" action="<?= e(url('modules/equipment/index.php')) ?>" class="inline-flex items-center gap-2">
            <input type="hidden" name="q" value="<?= e($search) ?>">
            <input type="hidden" name="cat" value="<?= e($category) ?>">
            <input type="hidden" name="ready" value="<?= $readyOnly ? '1' : '0' ?>">
            <div class="relative inline-flex items-center">
                <span class="material-symbols-outlined text-[16px] text-secondary-fixed-dim absolute left-2.5 pointer-events-none">swap_vert</span>
                <select name="sort" onchange="this.form.submit()"
                        class="h-8 pl-8 pr-7 rounded-lg bg-inverse-surface/60 border border-white/[0.08] text-secondary-fixed-dim text-body-sm font-body-sm appearance-none focus:outline-none focus:text-white cursor-pointer">
                    <option class="bg-[#141414]" value="stock_desc" <?= $sort === 'stock_desc' ? 'selected' : '' ?>>Stok Terbanyak</option>
                    <option class="bg-[#141414]" value="stock_asc" <?= $sort === 'stock_asc' ? 'selected' : '' ?>>Stok Kritis</option>
                    <option class="bg-[#141414]" value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Nama A - Z</option>
                </select>
                <span class="material-symbols-outlined text-[14px] text-secondary-fixed-dim absolute right-2 pointer-events-none">arrow_drop_down</span>
            </div>
        </form>

        <!-- Ready-only Quick Toggle Pill -->
        <a href="<?= e(buildVaultUrl(['ready' => $readyOnly ? '0' : '1', 'page' => 1])) ?>"
           class="h-8 px-3 rounded-lg bg-inverse-surface/50 border border-white/[0.08] flex items-center gap-2 cursor-pointer select-none hover:bg-inverse-surface/80 transition-colors">
            <span class="font-body-sm text-body-sm text-secondary-fixed-dim">Siap Pinjam</span>
            <span class="w-7 h-4 rounded-full <?= $readyOnly ? 'bg-primary-container' : 'bg-secondary/50' ?> relative transition-colors">
                <span class="absolute top-0.5 w-3 h-3 rounded-full bg-white transition-transform <?= $readyOnly ? 'left-3.5' : 'left-0.5' ?> shadow-xs"></span>
            </span>
        </a>
    </section>

    <!-- Equipment List / Grid Canvas -->
    <div class="px-margin flex flex-col gap-3.5 pb-6">
        <?php if (empty($items)): ?>
            <div class="rounded-2xl bg-[#0e1118] border border-white/[0.08] p-8 text-center flex flex-col items-center gap-3">
                <span class="material-symbols-outlined text-[40px] text-slate-600">inventory_2</span>
                <div>
                    <h2 class="font-title-sm text-white font-bold">Alat Tidak Ditemukan</h2>
                    <p class="text-xs text-secondary-fixed-dim mt-1">Tidak ada peralatan yang cocok dengan filter atau kata kunci pencarian Anda.</p>
                </div>
                <a href="<?= e(url('modules/equipment/index.php')) ?>" class="px-4 py-2 rounded-full bg-white/10 hover:bg-white/15 text-xs font-semibold text-white">
                    Reset Semua Filter
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <?php foreach ($items as $idx => $eq):
                    $avail = (int) $eq['available_units'];
                    $total = max(1, (int) $eq['total_units']);
                    $pct = min(100, max(0, (int) round(($avail / $total) * 100)));
                    $isOut = ($avail === 0);
                    $isCritical = ($avail === 1 && !$eq['is_studio_only']);
                    $isStudio = ((int) $eq['is_studio_only'] === 1 && $avail > 0);

                    if ($isOut) {
                        $cardCls = 'bg-inverse-surface/20 opacity-80 border-white/[0.05]';
                        $statusBadge = '<span class="shrink-0 px-2 py-0.5 rounded-full bg-rose-950/60 text-rose-400 font-label-md text-[10px] tracking-wide uppercase flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Dipinjam</span>';
                        $barCls = 'bg-secondary/40';
                        $btnCls = 'bg-inverse-surface text-secondary-fixed-dim hover:text-white';
                        $btnIcon = 'event_upcoming';
                        $btnText = 'Reservasi';
                    } elseif ($isCritical) {
                        $cardCls = 'bg-inverse-surface/40 border-primary-container/25';
                        $statusBadge = '<span class="shrink-0 px-2 py-0.5 rounded-full bg-primary-container/20 text-rose-300 font-label-md text-[10px] tracking-wide uppercase flex items-center gap-1 shadow-[0_0_8px_rgba(225,29,72,0.4)]"><span class="w-1.5 h-1.5 rounded-full bg-primary-container animate-ping"></span>Sisa 1</span>';
                        $barCls = 'bg-primary-container shadow-[0_0_8px_rgba(225,29,72,0.9)]';
                        $btnCls = 'bg-primary-container text-white hover:bg-primary shadow-[0_0_12px_rgba(225,29,72,0.4)]';
                        $btnIcon = 'arrow_forward';
                        $btnText = 'Pinjam Cepat';
                    } elseif ($isStudio) {
                        $cardCls = 'bg-inverse-surface/40 border-cyan-500/20';
                        $statusBadge = '<span class="shrink-0 px-2 py-0.5 rounded-full bg-cyan-500/15 text-cyan-300 font-label-md text-[10px] tracking-wide uppercase flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-cyan-400"></span>Unit Studio</span>';
                        $barCls = 'bg-cyan-400';
                        $btnCls = 'bg-white text-on-surface hover:bg-slate-200';
                        $btnIcon = 'arrow_forward';
                        $btnText = 'Pinjam Cepat';
                    } else {
                        $cardCls = 'bg-inverse-surface/40 border-white/[0.08]';
                        $statusBadge = '<span class="shrink-0 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 font-label-md text-[10px] tracking-wide uppercase flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>Tersedia</span>';
                        $barCls = 'bg-emerald-500';
                        $btnCls = 'bg-white text-on-surface hover:bg-slate-200';
                        $btnIcon = 'arrow_forward';
                        $btnText = 'Pinjam Cepat';
                    }
                ?>
                <article class="relative flex flex-col w-full rounded-xl border overflow-hidden shadow-[0_4px_16px_rgba(0,0,0,0.4)] <?= $cardCls ?>">
                    <div class="p-3.5 flex gap-3.5">
                        <a href="<?= e(url('modules/equipment/detail.php?id=' . (int) $eq['id'])) ?>"
                           class="relative w-24 h-24 rounded-lg bg-[#050505] overflow-hidden shrink-0 flex items-center justify-center <?= $isOut ? 'grayscale contrast-125' : '' ?>">
                            <img class="w-full h-full object-cover" alt="<?= e($eq['name']) ?>" src="<?= e(url($eq['image'] ?: 'assets/img/eq-rode-wireless.jpg')) ?>"/>
                            <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded font-label-md text-[9px] tracking-wider uppercase bg-black/80 text-white backdrop-blur-sm">
                                <?= e($eq['badge_label']) ?>
                            </span>
                        </a>
                        <div class="flex flex-col flex-1 min-w-0 justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-1.5">
                                    <a href="<?= e(url('modules/equipment/detail.php?id=' . (int) $eq['id'])) ?>" class="font-title-sm text-title-sm font-bold text-white truncate hover:underline">
                                        <?= e($eq['name']) ?>
                                    </a>
                                    <?= $statusBadge ?>
                                </div>
                                <p class="font-body-sm text-body-sm text-secondary-fixed-dim mt-0.5 line-clamp-1">
                                    <?= e($isOut ? 'Semua unit sedang dipakai — cek slot berikutnya' : $eq['short_desc']) ?>
                                </p>
                            </div>
                            <div class="flex items-center justify-between pt-2 gap-2">
                                <span class="font-label-numeric text-label-numeric tnum <?= $isCritical ? 'text-rose-200' : 'text-white/90' ?>">
                                    <?= $avail ?> <span class="text-secondary-fixed-dim font-normal">/ <?= $total ?> Unit Siap</span>
                                </span>
                                <a href="<?= e(url('modules/equipment/detail.php?id=' . (int) $eq['id'])) ?>"
                                   class="h-8 px-3 rounded-lg font-label-md text-label-md transition-all active:scale-95 flex items-center gap-1 shadow-sm shrink-0 <?= $btnCls ?>">
                                    <?php if ($isOut): ?>
                                        <span class="material-symbols-outlined text-[14px]"><?= $btnIcon ?></span>
                                        <span><?= $btnText ?></span>
                                    <?php else: ?>
                                        <span><?= $btnText ?></span>
                                        <span class="material-symbols-outlined text-[14px]"><?= $btnIcon ?></span>
                                    <?php endif; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="w-full h-[3px] bg-white/5 relative">
                        <div class="h-full transition-all duration-500 <?= $barCls ?>" style="width: <?= $pct ?>%;"></div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <!-- Delighting Quick Notice / Rule Card -->
            <aside class="relative p-3 rounded-xl bg-gradient-to-r from-inverse-surface/80 via-inverse-surface/50 to-inverse-surface/80 border border-white/[0.08] flex items-start gap-2.5 shadow-sm">
                <span class="material-symbols-outlined text-amber-400 text-[20px] shrink-0 mt-0.5">electric_bolt</span>
                <div class="flex flex-col gap-1 min-w-0">
                    <p class="font-body-sm text-body-sm text-white/90 leading-tight">
                        Peminjaman mahasiswa maksimal <strong class="text-white font-semibold">3 hari kerja</strong> &amp; wajib melampirkan izin mata kuliah.
                    </p>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-label-md text-[11px] text-secondary-fixed-dim">Butuh konsultasi kecocokan alat siaran?</span>
                        <a class="font-label-md text-[11px] text-cyan-300 hover:text-cyan-200 underline font-semibold flex items-center gap-0.5" href="<?= e(url('modules/rahmat/index.php')) ?>">
                            Tanya Rahmat AI
                            <span class="material-symbols-outlined text-[12px]">open_in_new</span>
                        </a>
                    </div>
                </div>
            </aside>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="flex items-center justify-between pt-2">
                <span class="text-xs text-secondary-fixed-dim">Halaman <?= $page ?> dari <?= $totalPages ?> (<?= $totalFiltered ?> alat)</span>
                <div class="flex items-center gap-1.5">
                    <?php if ($page > 1): ?>
                        <a href="<?= e(buildVaultUrl(['page' => $page - 1])) ?>" class="px-3 py-1.5 rounded-lg bg-inverse-surface/70 hover:bg-inverse-surface text-xs text-white font-semibold">Sebelumnya</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e(buildVaultUrl(['page' => $page + 1])) ?>" class="px-3 py-1.5 rounded-lg bg-primary-container hover:bg-primary text-xs text-white font-semibold">Berikutnya</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

