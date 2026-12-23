<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$currentUser = requireLogin();
$pdo = getDB();

$todayName = hariIndonesia();
$selectedDay = $_GET['day'] ?? 'hari_ini';
$sortOrder = ($_GET['sort'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
$allowedDays = ['hari_ini', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'profil'];
if (!in_array($selectedDay, $allowedDays, true)) {
    $selectedDay = 'hari_ini';
}

$filterDayName = ($selectedDay === 'hari_ini') ? $todayName : $selectedDay;

// Ambil profil stasiun radio
$radioProfile = $pdo->query('SELECT * FROM radio_profile LIMIT 1')->fetch() ?: [
    'station_name' => 'MMTC RADIO',
    'frequency' => '107.7 FM',
    'tagline' => 'Suara Kreatif Kampus STMM Yogyakarta',
    'website_url' => 'https://radio.mmtc.ac.id',
    'studio_location' => 'Gedung Divisi Teknik Siaran MMTC Lt. 1',
    'vault_hours' => '08:00 - 21:00 WIB',
    'about_text' => '',
    'loan_rules' => '',
];

// Ambil program highlight (utamakan on_air, lalu jadwal hari ini)
$heroStmt = $pdo->prepare("
    SELECT * FROM broadcast_schedules
    WHERE status = 'on_air' OR day_of_week = ?
    ORDER BY (status = 'on_air') DESC, start_time ASC
    LIMIT 3
");
$heroStmt->execute([$todayName]);
$heroPrograms = $heroStmt->fetchAll();
if (empty($heroPrograms)) {
    $heroPrograms = $pdo->query('SELECT * FROM broadcast_schedules ORDER BY id ASC LIMIT 3')->fetchAll();
}

// Ambil jadwal sesuai filter hari
$schedules = [];
if ($selectedDay !== 'profil') {
    $schedStmt = $pdo->prepare("
        SELECT * FROM broadcast_schedules
        WHERE day_of_week = ?
        ORDER BY (status = 'on_air') DESC, start_time {$sortOrder}
    ");
    $schedStmt->execute([$filterDayName]);
    $schedules = $schedStmt->fetchAll();
}

// Ambil peralatan unggulan untuk Horizontal Rail (maks 6 item)
$equipments = $pdo->query('SELECT * FROM equipment ORDER BY id ASC LIMIT 6')->fetchAll();
foreach ($equipments as &$eq) {
    $eq['available_units'] = getCurrentAvailableUnits($pdo, $eq);
}
unset($eq);

$pageTitle = 'Siaran & Portal — MMTC Radio 107.7 FM';
$activeNav = 'siaran';
$layoutMode = 'student';
include __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col w-full text-inverse-on-surface">
    <!-- TOP OUTLINED FILTER CHIPS -->
    <section class="w-full px-gutter pt-3 pb-2">
        <div class="flex items-center gap-space-sm overflow-x-auto no-scrollbar py-1" role="tablist">
            <?php
            $dayChips = [
                'hari_ini' => 'Hari Ini',
                'Senin' => 'Senin',
                'Selasa' => 'Selasa',
                'Rabu' => 'Rabu',
                'Kamis' => 'Kamis',
                'Jumat' => 'Jumat',
                'Sabtu' => 'Sabtu',
            ];
            foreach ($dayChips as $key => $label):
                $isActive = ($selectedDay === $key);
                $cls = $isActive
                    ? 'bg-surface-container-lowest text-on-surface font-bold shadow-sm'
                    : 'bg-inverse-surface/40 hover:bg-inverse-surface/80 text-secondary-fixed-dim hover:text-white border border-white/[0.06]';
            ?>
                <a href="<?= e(url('index.php?day=' . $key . '&sort=' . strtolower($sortOrder))) ?>"
                   role="tab" aria-selected="<?= $isActive ? 'true' : 'false' ?>"
                   class="shrink-0 h-8 px-3.5 rounded-full font-label-md text-label-md uppercase tracking-wider flex items-center transition-all active:scale-95 <?= $cls ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
            <a href="<?= e(url('index.php?day=profil')) ?>"
               role="tab" aria-selected="<?= $selectedDay === 'profil' ? 'true' : 'false' ?>"
               class="shrink-0 h-8 px-3.5 rounded-full font-label-md text-label-md uppercase tracking-wider transition-all flex items-center gap-1 <?= $selectedDay === 'profil' ? 'bg-primary-container text-white font-bold shadow-sm' : 'bg-inverse-surface/40 hover:bg-inverse-surface/80 text-secondary-fixed-dim hover:text-white border border-white/[0.06]' ?>">
                <span class="material-symbols-outlined text-[16px]">info</span>
                <span>Profil Radio</span>
            </a>
        </div>
    </section>

    <?php if ($selectedDay === 'profil'): ?>
    <!-- PROFIL RADIO VIEW (radio.mmtc.ac.id) -->
    <section class="w-full px-gutter pt-2 pb-8 flex flex-col gap-4">
        <div class="rounded-2xl bg-[#101010] border border-white/10 p-5 shadow-[0_0_24px_rgba(225,29,72,0.16)] relative overflow-hidden">
            <div class="absolute -top-12 -right-12 w-44 h-44 rounded-full bg-primary-container/15 blur-3xl pointer-events-none"></div>
            <div class="flex items-center gap-3 mb-3">
                <img src="<?= e(url('assets/img/logo-mmtc.svg')) ?>" alt="MMTC Radio" class="w-12 h-12 rounded-xl">
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="font-headline-md text-headline-md text-white font-bold"><?= e($radioProfile['station_name']) ?></h1>
                        <span class="px-2 py-0.5 rounded-full bg-primary-container/20 text-primary-container text-[10px] font-bold"><?= e($radioProfile['frequency']) ?></span>
                    </div>
                    <p class="text-xs text-secondary-fixed-dim"><?= e($radioProfile['tagline']) ?></p>
                </div>
            </div>
            <p class="text-sm text-slate-200 leading-relaxed"><?= nl2br(e($radioProfile['about_text'])) ?></p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-4">
                <div class="p-3 rounded-xl bg-white/[0.04] border border-white/[0.06]">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-cyan-300 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">location_on</span> Lokasi Studio &amp; Vault
                    </div>
                    <p class="text-xs text-slate-200 mt-1"><?= e($radioProfile['studio_location']) ?></p>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.04] border border-white/[0.06]">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-400 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">schedule</span> Jam Layanan Vault
                    </div>
                    <p class="text-xs text-slate-200 mt-1"><?= e($radioProfile['vault_hours']) ?></p>
                    <p class="text-[11px] text-secondary-fixed-dim mt-0.5">Sumber Resmi: <?= e($radioProfile['website_url']) ?></p>
                </div>
            </div>

            <div class="mt-4 p-4 rounded-xl bg-[#141923] border border-amber-500/20">
                <div class="text-xs font-bold text-amber-300 uppercase tracking-wider flex items-center gap-1.5 mb-2">
                    <span class="material-symbols-outlined text-[16px]">gavel</span> Peraturan Peminjaman Alat Teknik
                </div>
                <div class="text-xs text-slate-200 leading-relaxed space-y-1">
                    <?php foreach (explode("\n", $radioProfile['loan_rules']) as $ruleLine): ?>
                        <?php if (trim($ruleLine) !== ''): ?>
                            <p><?= e($ruleLine) ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <?php else: ?>
    <!-- CENTERED HERO CAROUSEL: LIVE ON-AIR PROGRAM -->
    <section class="w-full px-gutter pt-2 pb-4">
        <?php if (!empty($heroPrograms)): ?>
            <div class="relative" id="heroCarousel">
                <?php foreach ($heroPrograms as $idx => $hero):
                    $isLive = ($hero['status'] === 'on_air');
                    $hiddenClass = $idx === 0 ? '' : 'hidden';
                ?>
                <div data-hero-slide="<?= $idx ?>" class="<?= $hiddenClass ?> relative w-full rounded-xl bg-[#101010] border border-white/[0.08] shadow-[0_0_24px_rgba(225,29,72,0.22)] overflow-hidden cursor-pointer"
                     onclick='openScheduleModal(<?= json_encode([
                         'title' => $hero['program_title'],
                         'host' => $hero['host_name'],
                         'genre' => $hero['genre'],
                         'day' => $hero['day_of_week'],
                         'time' => substr($hero['start_time'], 0, 5) . ' - ' . substr($hero['end_time'], 0, 5) . ' WIB',
                         'studio' => $hero['studio_room'],
                         'status' => $hero['status'],
                         'desc' => $hero['description'],
                         'thumb' => url($hero['thumbnail'] ?: 'assets/img/prog-morning-vibes.jpg'),
                     ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                    <div class="absolute -top-12 -right-12 w-44 h-44 rounded-full bg-primary-container/20 blur-3xl pointer-events-none"></div>
                    <div class="absolute -bottom-10 -left-10 w-36 h-36 rounded-full bg-primary-container/10 blur-2xl pointer-events-none"></div>
                    <div class="relative p-space-lg flex flex-col justify-between min-h-[190px]">
                        <div class="flex items-center justify-between">
                            <?php if ($isLive): ?>
                                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-primary-container/15 text-primary-container" aria-live="polite">
                                    <span class="relative flex h-2 w-2">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary-container opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-2 w-2 bg-primary-container shadow-[0_0_8px_rgba(225,29,72,1)]"></span>
                                    </span>
                                    <span class="font-label-md text-label-md uppercase tracking-wider font-bold">LIVE ON AIR</span>
                                </div>
                            <?php else: ?>
                                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-white/10 text-secondary-fixed">
                                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                    <span class="font-label-md text-label-md uppercase tracking-wider font-bold">SEGERA MENGUDARA • <?= e($hero['day_of_week']) ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="flex items-center gap-1.5 px-2 py-0.5 rounded bg-inverse-surface/70 text-secondary-fixed-dim">
                                <span class="material-symbols-outlined text-[14px] text-primary-container">podcasts</span>
                                <span class="font-label-numeric text-label-numeric font-semibold text-white tracking-wider"><?= e($radioProfile['frequency']) ?></span>
                            </div>
                        </div>

                        <div class="my-3">
                            <h2 class="font-headline-md text-headline-md font-bold text-white tracking-tight">
                                <?= e($hero['program_title']) ?>
                            </h2>
                            <p class="font-body-md text-body-md text-secondary-fixed-dim mt-0.5 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[15px] text-primary-fixed-dim">mic</span>
                                <span><?= e($hero['host_name']) ?></span>
                            </p>
                        </div>

                        <div class="flex items-end justify-between pt-2">
                            <div class="flex items-center gap-2 text-inverse-on-surface">
                                <span class="material-symbols-outlined text-[16px] text-secondary-fixed-dim">schedule</span>
                                <span class="font-label-numeric text-label-numeric tracking-wide text-white tnum">
                                    <?= e(substr($hero['start_time'], 0, 5)) ?> - <?= e(substr($hero['end_time'], 0, 5)) ?> WIB
                                </span>
                            </div>
                            <div class="flex items-end gap-1 h-5 px-2 py-1 rounded bg-black/40">
                                <span class="w-1 bg-primary-container rounded-full h-3 eq-bar"></span>
                                <span class="w-1 bg-primary-container rounded-full h-4 eq-bar"></span>
                                <span class="w-1 bg-primary-container rounded-full h-2.5 eq-bar"></span>
                                <span class="w-1 bg-primary-container rounded-full h-4 eq-bar"></span>
                                <span class="w-1 bg-primary-container rounded-full h-3 eq-bar"></span>
                            </div>
                        </div>
                    </div>
                    <div class="w-full h-[2px] bg-inverse-surface/60 relative">
                        <div class="absolute left-0 top-0 h-full bg-gradient-to-r from-primary via-primary-container to-primary-fixed-dim <?= $isLive ? 'w-3/5' : 'w-1/4' ?>"></div>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Carousel Pagination Indicators -->
                <?php if (count($heroPrograms) > 1): ?>
                <div class="flex items-center justify-center gap-1.5 mt-3">
                    <?php foreach ($heroPrograms as $idx => $_): ?>
                        <button type="button" onclick="setHeroSlide(<?= $idx ?>)" data-hero-dot="<?= $idx ?>"
                                aria-label="Slide <?= $idx + 1 ?>"
                                class="<?= $idx === 0 ? 'w-5 bg-primary-container shadow-[0_0_8px_rgba(225,29,72,0.8)]' : 'w-1.5 bg-secondary' ?> h-1.5 rounded-full transition-all"></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- QUICK AI ASSIST ACTION BANNER -->
    <section class="w-full px-gutter py-1">
        <a href="<?= e(url('modules/rahmat/index.php')) ?>" class="relative overflow-hidden rounded-xl bg-gradient-to-r from-[#0C121E] via-[#0E1528] to-[#120B1C] border border-cyan-500/20 p-3 flex items-center justify-between gap-space-sm shadow-[0_2px_12px_rgba(0,0,0,0.6)] hover:border-cyan-400/40 transition-colors">
            <div class="flex items-center gap-space-sm min-w-0">
                <div class="relative shrink-0 w-9 h-9 rounded-lg bg-cyan-950/60 flex items-center justify-center text-cyan-400 shadow-[0_0_12px_rgba(6,182,212,0.35)]">
                    <span class="material-symbols-outlined text-[20px]">neurology</span>
                    <span class="absolute -bottom-0.5 -right-0.5 w-2 h-2 rounded-full bg-emerald-400"></span>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="font-label-md text-label-md text-cyan-300 uppercase tracking-wider flex items-center gap-1">
                        Rahmat AI Agent
                        <span class="w-1 h-1 rounded-full bg-cyan-400"></span>
                    </span>
                    <p class="font-body-sm text-body-sm text-secondary-fixed-dim truncate">
                        Tanya jadwal siaran atau ajukan pinjam alat lewat chat...
                    </p>
                </div>
            </div>
            <span class="shrink-0 min-h-[36px] px-3 py-1.5 rounded-lg bg-cyan-500/15 text-cyan-200 font-label-md text-label-md tracking-wide flex items-center gap-1">
                <span>Chat</span>
                <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
            </span>
        </a>
    </section>

    <!-- SECTION: PERALATAN SIAP PINJAM (HORIZONTAL RAIL) -->
    <section class="w-full pt-5 pb-3">
        <div class="px-gutter flex items-center justify-between mb-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-primary-container">inventory_2</span>
                <h3 class="font-title-sm text-title-sm font-bold text-white tracking-tight">Peralatan Siap Pinjam</h3>
            </div>
            <a class="font-label-md text-label-md text-secondary-fixed-dim hover:text-white uppercase tracking-wider flex items-center gap-1 transition-colors" href="<?= e(url('modules/equipment/index.php')) ?>">
                <span>Lihat Vault</span>
                <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
            </a>
        </div>

        <div class="flex gap-space-md overflow-x-auto no-scrollbar px-gutter pb-2 md:grid md:grid-cols-3 lg:grid-cols-4 md:overflow-visible">
            <?php foreach ($equipments as $eq):
                $usable = max(1, (int) $eq['total_units'] - (int) $eq['maintenance_units']);
                $avail = (int) $eq['available_units'];
                $pct = min(100, max(0, (int) round(($avail / max(1, (int) $eq['total_units'])) * 100)));
                $isLow = ($avail === 1);
                $isEmpty = ($avail === 0);
                $barColor = $isEmpty ? 'bg-secondary/40' : ($isLow ? 'bg-primary-container shadow-[0_0_6px_rgba(225,29,72,0.9)]' : 'bg-emerald-500');
                $badgeBg = $isEmpty ? 'bg-rose-950/90 text-rose-300' : ($isLow ? 'bg-primary-container/85 text-white' : 'bg-black/70 text-white');
                $badgeText = $isEmpty ? 'Habis' : ($isLow ? 'Sisa 1' : $eq['badge_label']);
            ?>
            <a href="<?= e(url('modules/equipment/detail.php?id=' . (int) $eq['id'])) ?>"
               class="shrink-0 w-44 md:w-auto rounded-xl bg-[#0E0E0E] border border-white/[0.08] hover:border-white/20 flex flex-col justify-between overflow-hidden shadow-[0_4px_16px_rgba(0,0,0,0.5)] transition-all active:scale-[0.98]">
                <div class="p-3 flex flex-col">
                    <div class="relative w-full h-24 rounded-lg bg-inverse-surface/40 overflow-hidden mb-2.5">
                        <img class="w-full h-full object-cover <?= $isEmpty ? 'grayscale opacity-70' : '' ?>"
                             alt="<?= e($eq['name']) ?>"
                             src="<?= e(url($eq['image'] ?: 'assets/img/eq-rode-wireless.jpg')) ?>"/>
                        <span class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded backdrop-blur-sm font-label-md text-[9px] uppercase tracking-wider <?= $badgeBg ?>">
                            <?= e($badgeText) ?>
                        </span>
                    </div>
                    <span class="font-title-sm text-title-sm font-bold text-white truncate"><?= e($eq['name']) ?></span>
                    <span class="font-label-numeric text-label-numeric tnum mt-0.5 <?= $isLow ? 'text-primary-fixed-dim' : 'text-secondary-fixed-dim' ?>">
                        <?= $avail ?> / <?= (int) $eq['total_units'] ?> Unit Siap
                    </span>
                </div>
                <div class="w-full bg-inverse-surface/40 h-1">
                    <div class="<?= $barColor ?> h-full" style="width: <?= $pct ?>%;"></div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- SECTION: JADWAL SIARAN HARIAN (MEDIA LIST) -->
    <section class="w-full px-gutter pt-3 pb-8">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-primary-container">calendar_view_day</span>
                <h3 class="font-title-sm text-title-sm font-bold text-white tracking-tight">
                    <?= $selectedDay === 'hari_ini' ? 'Lineup Hari Ini (' . e($filterDayName) . ')' : 'Jadwal Hari ' . e($filterDayName) ?>
                </h3>
            </div>
            <a href="<?= e(url('index.php?day=' . $selectedDay . '&sort=' . ($sortOrder === 'ASC' ? 'desc' : 'asc'))) ?>"
               class="h-7 px-2.5 rounded-full bg-inverse-surface/70 border border-white/10 text-secondary-fixed-dim font-label-md text-label-md uppercase tracking-wider flex items-center gap-1 hover:text-white transition-colors">
                <span>Jam (<?= $sortOrder === 'ASC' ? 'Awal' : 'Akhir' ?>)</span>
                <span class="material-symbols-outlined text-[14px]"><?= $sortOrder === 'ASC' ? 'arrow_drop_down' : 'arrow_drop_up' ?></span>
            </a>
        </div>

        <?php if (empty($schedules)): ?>
            <!-- Empty State sesuai Design Brief -->
            <div class="rounded-2xl bg-[#0E0E0E] border border-white/[0.08] p-8 text-center flex flex-col items-center gap-3">
                <div class="w-12 h-12 rounded-full bg-white/5 flex items-center justify-center text-secondary-fixed-dim">
                    <span class="material-symbols-outlined text-[28px]">radio</span>
                </div>
                <div>
                    <h4 class="font-title-sm text-white font-bold">Belum Ada Jadwal Aktif</h4>
                    <p class="text-xs text-secondary-fixed-dim mt-1">Tidak ada program siaran terjadwal pada hari <?= e($filterDayName) ?>.</p>
                </div>
                <a href="<?= e(url('index.php?day=hari_ini')) ?>" class="px-4 py-2 rounded-full border border-white/15 text-xs font-semibold text-white hover:bg-white/10">
                    Lihat Jadwal Hari Ini
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                <?php foreach ($schedules as $sch):
                    $isOnAir = ($sch['status'] === 'on_air');
                    $rowClass = $isOnAir
                        ? 'bg-gradient-to-r from-[#170B10] to-[#0E0E0E] border-primary-container/30 shadow-[0_2px_14px_rgba(225,29,72,0.18)]'
                        : 'bg-[#0E0E0E] hover:bg-[#141414] border-white/[0.06]';
                ?>
                <button type="button"
                        onclick='openScheduleModal(<?= json_encode([
                            'title' => $sch['program_title'],
                            'host' => $sch['host_name'],
                            'genre' => $sch['genre'],
                            'day' => $sch['day_of_week'],
                            'time' => substr($sch['start_time'], 0, 5) . ' - ' . substr($sch['end_time'], 0, 5) . ' WIB',
                            'studio' => $sch['studio_room'],
                            'status' => $sch['status'],
                            'desc' => $sch['description'],
                            'thumb' => url($sch['thumbnail'] ?: 'assets/img/prog-morning-vibes.jpg'),
                        ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                        class="w-full text-left p-3 rounded-xl border transition-colors flex items-center gap-3 <?= $rowClass ?>">
                    <div class="relative shrink-0 w-14 h-14 rounded-lg overflow-hidden bg-inverse-surface">
                        <img class="w-full h-full object-cover" alt="<?= e($sch['program_title']) ?>" src="<?= e(url($sch['thumbnail'] ?: 'assets/img/prog-morning-vibes.jpg')) ?>"/>
                        <?php if ($isOnAir): ?>
                            <span class="absolute bottom-1 right-1 w-2 h-2 rounded-full bg-primary-container shadow-[0_0_6px_rgba(225,29,72,1)] animate-pulse"></span>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1.5">
                            <h4 class="font-title-sm text-title-sm font-bold text-white truncate"><?= e($sch['program_title']) ?></h4>
                            <?php if ((int) $sch['is_priority_event'] === 1): ?>
                                <span class="px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-300 text-[9px] font-bold uppercase shrink-0">Prioritas</span>
                            <?php endif; ?>
                        </div>
                        <p class="font-body-sm text-body-sm text-secondary-fixed-dim truncate mt-0.5">
                            <?= e($sch['host_name']) ?> • <?= e($sch['genre']) ?>
                        </p>
                    </div>
                    <div class="flex flex-col items-end shrink-0 gap-1">
                        <?php if ($isOnAir): ?>
                            <span class="px-2 py-0.5 rounded-full bg-primary-container text-white font-label-md text-label-md uppercase font-bold tracking-wider shadow-[0_0_8px_rgba(225,29,72,0.6)]">
                                ON AIR
                            </span>
                            <span class="font-label-numeric text-label-numeric text-primary-fixed-dim tnum"><?= e(substr($sch['start_time'], 0, 5)) ?></span>
                        <?php elseif ($sch['status'] === 'selesai'): ?>
                            <span class="font-label-numeric text-label-numeric text-slate-400 tnum"><?= e(substr($sch['start_time'], 0, 5)) ?> - <?= e(substr($sch['end_time'], 0, 5)) ?></span>
                            <span class="px-2 py-0.5 rounded-full bg-white/5 text-slate-400 font-label-md text-label-md uppercase tracking-wider">Selesai</span>
                        <?php else: ?>
                            <span class="font-label-numeric text-label-numeric text-white tnum"><?= e(substr($sch['start_time'], 0, 5)) ?> - <?= e(substr($sch['end_time'], 0, 5)) ?></span>
                            <span class="px-2 py-0.5 rounded-full bg-inverse-surface/80 text-secondary-fixed-dim font-label-md text-label-md uppercase tracking-wider">Terjadwal</span>
                        <?php endif; ?>
                    </div>
                </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</div>

<!-- Modal Detail Program Siaran -->
<div id="scheduleDetailModal" class="fixed inset-0 z-50 hidden opacity-0 pointer-events-none bg-black/80 backdrop-blur-sm items-end sm:items-center justify-center p-0 sm:p-4 transition-opacity duration-200">
    <div class="w-full max-w-md rounded-t-2xl sm:rounded-2xl bg-[#11151f] border border-white/10 overflow-hidden shadow-2xl">
        <div class="relative h-44 bg-black">
            <img id="schModalThumb" src="" alt="Poster Program" class="w-full h-full object-cover opacity-80">
            <div class="absolute inset-0 bg-gradient-to-t from-[#11151f] via-transparent to-black/50"></div>
            <button type="button" onclick="SiRahmat.closeModal('scheduleDetailModal')" class="absolute top-3 right-3 w-8 h-8 rounded-full bg-black/60 text-white flex items-center justify-center hover:bg-black">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
            <div class="absolute bottom-3 left-4 right-4">
                <span id="schModalBadge" class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider mb-1"></span>
                <h3 id="schModalTitle" class="text-lg font-bold text-white leading-tight"></h3>
            </div>
        </div>
        <div class="p-4 flex flex-col gap-3">
            <div class="grid grid-cols-2 gap-2 text-xs">
                <div class="p-2.5 rounded-xl bg-white/[0.04]">
                    <span class="text-[10px] uppercase text-secondary-fixed-dim block">Penyiar / Host</span>
                    <span id="schModalHost" class="font-semibold text-white"></span>
                </div>
                <div class="p-2.5 rounded-xl bg-white/[0.04]">
                    <span class="text-[10px] uppercase text-secondary-fixed-dim block">Waktu &amp; Hari</span>
                    <span id="schModalTime" class="font-semibold text-white tnum"></span>
                </div>
                <div class="p-2.5 rounded-xl bg-white/[0.04]">
                    <span class="text-[10px] uppercase text-secondary-fixed-dim block">Studio Siaran</span>
                    <span id="schModalStudio" class="font-semibold text-white"></span>
                </div>
                <div class="p-2.5 rounded-xl bg-white/[0.04]">
                    <span class="text-[10px] uppercase text-secondary-fixed-dim block">Format / Genre</span>
                    <span id="schModalGenre" class="font-semibold text-white"></span>
                </div>
            </div>
            <p id="schModalDesc" class="text-xs text-slate-300 leading-relaxed"></p>
            <button type="button" onclick="SiRahmat.closeModal('scheduleDetailModal')" class="w-full py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-white text-xs font-bold">
                Tutup Detail
            </button>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
function setHeroSlide(idx) {
    document.querySelectorAll('[data-hero-slide]').forEach((el) => {
        el.classList.toggle('hidden', el.getAttribute('data-hero-slide') !== String(idx));
    });
    document.querySelectorAll('[data-hero-dot]').forEach((dot) => {
        const active = dot.getAttribute('data-hero-dot') === String(idx);
        dot.className = active
            ? 'w-5 h-1.5 rounded-full bg-primary-container shadow-[0_0_8px_rgba(225,29,72,0.8)] transition-all'
            : 'w-1.5 h-1.5 rounded-full bg-secondary transition-all';
    });
}
function openScheduleModal(data) {
    document.getElementById('schModalThumb').src = data.thumb;
    document.getElementById('schModalTitle').textContent = data.title;
    document.getElementById('schModalHost').textContent = data.host;
    document.getElementById('schModalTime').textContent = data.day + ', ' + data.time;
    document.getElementById('schModalStudio').textContent = data.studio;
    document.getElementById('schModalGenre').textContent = data.genre;
    document.getElementById('schModalDesc').textContent = data.desc || 'Program siaran reguler MMTC Radio 107.7 FM.';
    const badge = document.getElementById('schModalBadge');
    if (data.status === 'on_air') {
        badge.textContent = 'LIVE ON AIR';
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider mb-1 bg-primary-container text-white';
    } else {
        badge.textContent = data.status === 'selesai' ? 'SELESAI' : 'TERJADWAL';
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider mb-1 bg-white/15 text-slate-200';
    }
    SiRahmat.openModal('scheduleDetailModal');
}
</script>
HTML;
include __DIR__ . '/includes/footer.php';
?>

