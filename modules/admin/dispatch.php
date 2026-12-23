<?php
if (!defined('ADMIN_ROUTER_ENTRY')) {
    http_response_code(403);
    exit('Akses langsung ditolak. Gunakan portal /admin/.');
}
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireRole('admin');
$pdo = getDB();
syncLoanLifecycleAlerts($pdo);

if (!isset($accountData)) {
    require_once __DIR__ . '/users_handler.php';
    $accountData = handleAdminAccountRequest($pdo, $currentUser);
}

$autoCheck = $_SESSION['auto_check_conflict'] ?? true;
$tab = $_GET['tab'] ?? 'pending';
if (!in_array($tab, ['pending', 'ready', 'active', 'all'], true)) {
    $tab = 'pending';
}
$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;

// KPI Statistik
$pendingRows = $pdo->query("
    SELECT l.*, e.name AS equipment_name, e.locker_location, u.nama AS borrower_name, u.nim AS borrower_nim, u.avatar AS borrower_avatar
    FROM loans l
    JOIN equipment e ON e.id = l.equipment_id
    JOIN users u ON u.id = l.user_id
    WHERE l.status = 'pending'
    ORDER BY l.id DESC
")->fetchAll();

$conflictCount = 0;
foreach ($pendingRows as &$pr) {
    $pr['conflict'] = detectLoanConflict($pdo, $pr);
    if ($pr['conflict']['has_conflict']) {
        $conflictCount++;
    }
}
unset($pr);

$readyCount = (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'disetujui'")->fetchColumn();
$activeOutCount = (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status IN ('dipinjam','terlambat')")->fetchColumn();

// Query data sesuai tab + search
$where = match ($tab) {
    'ready'  => "l.status = 'disetujui'",
    'active' => "l.status IN ('dipinjam','terlambat')",
    'all'    => '1=1',
    default  => "l.status = 'pending'",
};
$sql = "
    SELECT l.*, e.name AS equipment_name, e.locker_location, u.nama AS borrower_name, u.nim AS borrower_nim, u.avatar AS borrower_avatar
    FROM loans l
    JOIN equipment e ON e.id = l.equipment_id
    JOIN users u ON u.id = l.user_id
    WHERE {$where}
";
$params = [];
if ($search !== '') {
    $sql .= ' AND (LOWER(l.ticket_code) LIKE LOWER(?) OR LOWER(u.nama) LIKE LOWER(?) OR LOWER(COALESCE(u.nim, \'\')) LIKE LOWER(?) OR LOWER(e.name) LIKE LOWER(?))';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
$sql .= " ORDER BY CASE l.status WHEN 'pending' THEN 1 WHEN 'terlambat' THEN 2 WHEN 'dipinjam' THEN 3 WHEN 'disetujui' THEN 4 WHEN 'ditolak' THEN 5 WHEN 'dikembalikan' THEN 6 WHEN 'dibatalkan' THEN 7 ELSE 8 END, l.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allTickets = $stmt->fetchAll();

foreach ($allTickets as &$tk) {
    if ($tk['status'] === 'pending') {
        $tk['conflict'] = detectLoanConflict($pdo, $tk);
    }
}
unset($tk);

$totalTickets = count($allTickets);
$totalPages = max(1, (int) ceil($totalTickets / $perPage));
$page = min($page, $totalPages);
$tickets = array_slice($allTickets, ($page - 1) * $perPage, $perPage);

$pageTitle = 'Dispatch & Approval Deck — Admin MMTC Radio';
$adminHeaderTitle = 'Dispatch Deck';
$activeNav = 'dispatch';
$layoutMode = 'admin';
include __DIR__ . '/../../includes/header.php';
?>

<div class="flex flex-col w-full text-on-surface">
    <!-- Operational Live Bar & Sync Header -->
    <div class="bg-inverse-surface text-inverse-on-surface p-space-lg shadow-md mb-space-lg sm:mx-margin sm:mt-3 sm:rounded-2xl">
        <div class="flex flex-col gap-space-sm">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center gap-space-xs">
                    <span class="inline-block w-2.5 h-2.5 rounded-full bg-primary-container animate-pulse shadow-[0_0_8px_rgba(225,29,72,0.8)]"></span>
                    <span class="font-label-md text-label-md uppercase tracking-wider text-inverse-primary font-bold">TALLY CONTROLLER</span>
                </div>
                <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container-lowest/10 backdrop-blur-md">
                    <span class="w-2 h-2 rounded-full bg-[#10b981] animate-ping"></span>
                    <span class="font-label-md text-[10px] text-inverse-on-surface">Database Vault: Sinkron Real-time</span>
                </div>
            </div>
            <div>
                <h2 class="font-headline-lg-mobile text-headline-lg-mobile text-inverse-on-surface tracking-tight font-bold">Dispatch &amp; Approval Deck</h2>
                <p class="font-body-sm text-body-sm text-surface-container-highest/80 mt-0.5">Divisi Teknik &amp; Logistik Siaran MMTC</p>
            </div>
            <!-- Quick toggle auto-check -->
            <div class="mt-space-xs flex items-center justify-between pt-space-xs">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px] text-primary-fixed">verified_user</span>
                    <span class="font-body-sm text-body-sm text-inverse-on-surface font-semibold">Mode Auto-Check Bentrok</span>
                </div>
                <div class="flex items-center gap-2">
                    <a href="#akun" class="flex items-center gap-1 px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 text-white font-label-md text-label-md font-bold transition-all">
                        <span class="material-symbols-outlined text-[16px]">manage_accounts</span>
                        <span>Menu Akun</span>
                    </a>
                    <form method="post" action="<?= e(url('admin/action.php')) ?>">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="toggle_autocheck">
                        <input type="hidden" name="redirect_tab" value="<?= e($tab) ?>">
                        <button type="submit" class="flex items-center gap-1.5 px-3 py-1 rounded-full transition-all <?= $autoCheck ? 'bg-[#10b981]/20 text-[#10b981]' : 'bg-white/10 text-slate-300' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $autoCheck ? 'bg-[#10b981]' : 'bg-slate-400' ?>"></span>
                            <span class="font-label-md text-label-md uppercase font-bold"><?= $autoCheck ? 'AKTIF' : 'NON-AKTIF' ?></span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stat KPIs Grid -->
    <div class="px-margin mb-space-lg">
        <div class="grid grid-cols-3 gap-space-sm">
            <a href="<?= e(url('admin/dispatch.php?tab=pending')) ?>" class="p-space-md rounded-lg bg-surface-container shadow-sm flex flex-col justify-between relative overflow-hidden hover:ring-2 hover:ring-primary/30 transition-all">
                <div class="flex items-center justify-between">
                    <span class="font-label-md text-[10px] text-secondary font-bold uppercase tracking-wider">Antrean</span>
                    <span class="w-2 h-2 rounded-full bg-primary-container animate-pulse"></span>
                </div>
                <div class="mt-2">
                    <div class="font-headline-lg-mobile text-headline-lg-mobile text-on-surface font-extrabold leading-none tnum"><?= count($pendingRows) ?></div>
                    <div class="font-label-md text-[11px] text-primary font-bold mt-1">Tiket Pending</div>
                </div>
                <div class="absolute -right-2 -bottom-2 opacity-5 pointer-events-none">
                    <span class="material-symbols-outlined text-[44px]">pending_actions</span>
                </div>
            </a>

            <a href="<?= e(url('admin/dispatch.php?tab=active')) ?>" class="p-space-md rounded-lg bg-surface-container shadow-sm flex flex-col justify-between relative overflow-hidden hover:ring-2 hover:ring-emerald-500/30 transition-all">
                <div class="flex items-center justify-between">
                    <span class="font-label-md text-[10px] text-secondary font-bold uppercase tracking-wider">Aktif</span>
                    <span class="w-2 h-2 rounded-full bg-[#10b981]"></span>
                </div>
                <div class="mt-2">
                    <div class="font-headline-lg-mobile text-headline-lg-mobile text-on-surface font-extrabold leading-none tnum"><?= $activeOutCount ?></div>
                    <div class="font-label-md text-[11px] text-secondary font-bold mt-1">Di Tangan</div>
                </div>
                <div class="absolute -right-2 -bottom-2 opacity-5 pointer-events-none">
                    <span class="material-symbols-outlined text-[44px]">devices</span>
                </div>
            </a>

            <a href="<?= e(url('admin/dispatch.php?tab=pending')) ?>" class="p-space-md rounded-lg bg-surface-container shadow-sm flex flex-col justify-between relative overflow-hidden hover:ring-2 hover:ring-amber-500/30 transition-all">
                <div class="flex items-center justify-between">
                    <span class="font-label-md text-[10px] text-secondary font-bold uppercase tracking-wider">Bentrok</span>
                    <span class="w-2 h-2 rounded-full bg-[#f59e0b] <?= $conflictCount > 0 ? 'animate-bounce' : '' ?>"></span>
                </div>
                <div class="mt-2">
                    <div class="font-headline-lg-mobile text-headline-lg-mobile text-error font-extrabold leading-none tnum"><?= $conflictCount ?></div>
                    <div class="font-label-md text-[11px] text-tertiary font-bold mt-1">Terdeteksi</div>
                </div>
                <div class="absolute -right-2 -bottom-2 opacity-5 pointer-events-none">
                    <span class="material-symbols-outlined text-[44px]">warning</span>
                </div>
            </a>
        </div>
    </div>

    <!-- Search & Filter Tabs -->
    <div class="px-margin mb-3">
        <form method="get" action="<?= e(url('admin/dispatch.php')) ?>" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <div class="relative flex-1">
                <span class="material-symbols-outlined text-[18px] text-secondary absolute left-3 top-2.5">search</span>
                <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari kode tiket, nama peminjam, NIM, atau alat..."
                       class="w-full h-10 pl-9 pr-3 rounded-xl bg-white border border-slate-200 text-on-surface text-xs focus:outline-none focus:border-primary-container">
            </div>
            <button type="submit" class="h-10 px-4 rounded-xl bg-inverse-surface text-white text-xs font-bold">Cari</button>
        </form>
    </div>

    <div class="px-margin mb-space-lg overflow-x-auto no-scrollbar">
        <div class="flex items-center gap-space-xs shrink-0 py-0.5">
            <?php
            $tabs = [
                'pending' => 'Perlu Tindakan (' . count($pendingRows) . ')',
                'ready'   => 'Siap Checkout Fisik (' . $readyCount . ')',
                'active'  => 'Sedang Dipinjam (' . $activeOutCount . ')',
                'all'     => 'Semua Log',
            ];
            foreach ($tabs as $tKey => $tLabel):
                $isActive = ($tab === $tKey);
                $tCls = $isActive
                    ? 'bg-primary-container text-on-primary shadow-sm'
                    : 'bg-surface-container text-secondary hover:text-on-surface';
            ?>
                <a href="<?= e(url('admin/dispatch.php?tab=' . $tKey . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>"
                   class="px-3.5 py-1.5 rounded-full font-label-md text-label-md whitespace-nowrap transition-colors <?= $tCls ?>">
                    <?= e($tLabel) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Main Ticket Stream -->
    <div class="px-margin flex flex-col gap-space-lg mb-space-xl">
        <?php if (empty($tickets)): ?>
            <div class="bg-surface-container-lowest rounded-xl shadow-sm p-8 text-center border border-slate-200/80">
                <span class="material-symbols-outlined text-[40px] text-slate-400">inbox</span>
                <h3 class="text-sm font-bold text-on-surface mt-2">Tidak Ada Tiket pada Kategori Ini</h3>
                <p class="text-xs text-secondary mt-1">Semua antrean pada tab ini sudah tertangani.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-space-lg">
            <?php foreach ($tickets as $tk):
                $status = $tk['status'];
                $conflict = $tk['conflict'] ?? ['has_conflict' => false, 'reason' => '', 'suggestion' => '', 'available_for_slot' => 0];
                $hasConflict = ($status === 'pending' && $conflict['has_conflict']);

                $topBarColor = match ($status) {
                    'pending' => $hasConflict ? 'bg-[#f59e0b]' : 'bg-[#10b981]',
                    'disetujui' => 'bg-secondary',
                    'terlambat' => 'bg-error',
                    'dipinjam' => 'bg-primary-container',
                    'ditolak' => 'bg-rose-400',
                    default => 'bg-emerald-500',
                };
            ?>
            <div class="bg-surface-container-lowest rounded-xl shadow-md border border-slate-200/70 p-space-lg relative overflow-hidden flex flex-col justify-between">
                <div class="absolute top-0 left-0 right-0 h-1 <?= $topBarColor ?>"></div>

                <div>
                    <!-- Ticket Header Info -->
                    <div class="flex items-start justify-between gap-2 mb-space-md">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-label-numeric text-label-numeric text-on-surface font-bold">#<?= e($tk['ticket_code']) ?></span>
                                <?php if ($status === 'pending' && $hasConflict): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-error-container text-on-error-container font-label-md text-[10px] uppercase font-bold">Terdeteksi Bentrok</span>
                                <?php elseif ($status === 'pending'): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-[#10b981]/15 text-[#059669] font-label-md text-[10px] uppercase font-bold flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#10b981]"></span> Lolos Verifikasi
                                    </span>
                                <?php elseif ($status === 'disetujui'): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-fixed font-label-md text-[10px] uppercase font-bold">Siap Serah Terima</span>
                                <?php elseif ($status === 'terlambat'): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-error text-white font-label-md text-[10px] uppercase font-bold">Terlambat Kembali</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-label-md text-[10px] uppercase font-bold"><?= strtoupper(e($status)) ?></span>
                                <?php endif; ?>
                            </div>
                            <p class="font-body-sm text-[11px] text-secondary mt-0.5">
                                Diajukan <?= e(timeAgoIndo($tk['created_at'])) ?> • <?= e($tk['purpose']) ?>
                            </p>
                        </div>
                        <div class="p-1 rounded bg-surface-container <?= $hasConflict ? 'text-amber-600' : 'text-[#10b981]' ?>">
                            <span class="material-symbols-outlined text-[20px]">
                                <?= $hasConflict ? 'error_outline' : ($status === 'disetujui' ? 'desk' : 'check_circle') ?>
                            </span>
                        </div>
                    </div>

                    <!-- Borrower & Equipment Profile -->
                    <div class="p-space-md rounded-lg bg-surface-container-low mb-space-md">
                        <div class="flex items-center gap-3">
                            <img class="w-11 h-11 rounded-lg object-cover bg-surface-container-highest shrink-0"
                                 alt="<?= e($tk['borrower_name']) ?>"
                                 src="<?= e(url($tk['borrower_avatar'] ?: 'assets/img/avatar-dimas.jpg')) ?>">
                            <div class="min-w-0 flex-1">
                                <div class="font-title-sm text-title-sm text-on-surface font-bold truncate"><?= e($tk['borrower_name']) ?></div>
                                <p class="font-body-sm text-[12px] text-secondary truncate">
                                    NIM <?= e($tk['borrower_nim'] ?: '-') ?> • <?= e($tk['notes'] ?: '-') ?>
                                </p>
                            </div>
                        </div>
                        <div class="mt-space-sm pt-space-xs flex flex-col gap-1.5 border-t border-slate-200/60">
                            <div class="flex items-center justify-between text-body-sm gap-2">
                                <span class="text-secondary font-medium">Perangkat:</span>
                                <span class="font-bold text-on-surface text-right"><?= e($tk['equipment_name']) ?> (<?= (int) $tk['quantity'] ?> Unit)</span>
                            </div>
                            <div class="flex items-center justify-between text-body-sm gap-2">
                                <span class="text-secondary font-medium">Waktu Sewa:</span>
                                <span class="font-semibold text-right <?= $hasConflict ? 'text-primary' : 'text-on-surface' ?> tnum">
                                    <?= e(formatTanggalIndo($tk['start_datetime'])) ?> – <?= e(formatTanggalIndo($tk['end_datetime'])) ?>
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-body-sm gap-2">
                                <span class="text-secondary font-medium">Loker Vault:</span>
                                <span class="font-bold text-primary"><?= e($tk['locker_location']) ?></span>
                            </div>
                            <?php if (!empty($tk['attachment_path'])): ?>
                            <div class="flex items-center justify-between text-body-sm gap-2">
                                <span class="text-secondary font-medium">Lampiran:</span>
                                <a href="<?= e(url($tk['attachment_path'])) ?>" target="_blank" class="text-primary font-bold underline text-xs">Lihat Surat Pengantar</a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($status === 'pending'): ?>
                        <?php if ($hasConflict): ?>
                            <!-- AMBER CAUTION BANNER (Conflict Detector) -->
                            <div class="p-space-md rounded-lg bg-[#f59e0b]/10 border border-[#f59e0b]/30 text-on-surface mb-space-md flex flex-col gap-1">
                                <div class="flex items-center gap-1.5 text-[#b45309] font-bold text-body-sm">
                                    <span class="material-symbols-outlined text-[18px]">warning</span>
                                    <span>Deteksi Bentrok Jadwal / Kuota!</span>
                                </div>
                                <p class="font-body-sm text-[12px] text-on-surface leading-snug"><?= e($conflict['reason']) ?></p>
                            </div>
                            <!-- Smart AI Suggestion by Rahmat -->
                            <div class="p-space-md rounded-lg bg-secondary-container/30 text-on-secondary-fixed mb-space-lg flex items-start gap-2.5">
                                <div class="w-6 h-6 rounded-full bg-primary flex items-center justify-center shrink-0 mt-0.5">
                                    <span class="material-symbols-outlined text-[14px] text-on-primary">smart_toy</span>
                                </div>
                                <div class="flex-1">
                                    <span class="font-label-md text-label-md uppercase tracking-wider text-primary font-bold">Rekomendasi Rahmat Agent</span>
                                    <p class="font-body-sm text-[12px] text-on-surface mt-0.5"><?= e($conflict['suggestion']) ?></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Emerald Verification Box -->
                            <div class="p-space-md rounded-lg bg-[#10b981]/10 border border-[#10b981]/25 text-on-surface mb-space-lg flex items-start gap-2">
                                <span class="material-symbols-outlined text-[18px] text-[#059669] shrink-0 mt-0.5">verified</span>
                                <p class="font-body-sm text-[12px] text-on-surface leading-snug">
                                    Kuota Vault Siap (Tersisa <?= (int) $conflict['available_for_slot'] ?> unit pada slot ini). Tidak ada bentrok jadwal On-Air siaran.
                                </p>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($status === 'ditolak' && !empty($tk['rejection_reason'])): ?>
                        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-900 mb-3">
                            <strong>Alasan Penolakan:</strong> <?= e($tk['rejection_reason']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Action Button Group -->
                <div>
                    <?php if ($status === 'pending'): ?>
                        <?php if ($hasConflict): ?>
                            <div class="flex flex-col gap-2">
                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button" onclick='openRejectModal(<?= (int) $tk['id'] ?>, <?= json_encode($tk['ticket_code'] . ' • ' . $tk['borrower_name'] . ' (' . $tk['equipment_name'] . ')') ?>)'
                                            class="h-11 px-3 rounded-lg bg-error-container text-on-error-container font-label-lg text-label-lg font-bold flex items-center justify-center gap-1.5 hover:opacity-90 transition-all">
                                        <span class="material-symbols-outlined text-[18px]">cancel</span>
                                        <span>Tolak &amp; Beri Alasan</span>
                                    </button>
                                    <form method="post" action="<?= e(url('admin/action.php')) ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="offer_alternative">
                                        <input type="hidden" name="loan_id" value="<?= (int) $tk['id'] ?>">
                                        <input type="hidden" name="suggestion_text" value="<?= e($conflict['suggestion']) ?>">
                                        <button type="submit" class="w-full h-11 px-3 rounded-lg bg-secondary-container text-on-secondary-fixed font-label-lg text-label-lg font-bold flex items-center justify-center gap-1.5 hover:opacity-90 transition-all">
                                            <span class="material-symbols-outlined text-[18px]">swap_horiz</span>
                                            <span>Tawar Alternatif</span>
                                        </button>
                                    </form>
                                </div>
                                <?php if ($autoCheck || $conflict['stock_conflict']): ?>
                                    <button type="button" disabled class="w-full h-10 rounded-lg bg-surface-container-high text-secondary/70 font-label-md text-label-md font-bold uppercase tracking-wider flex items-center justify-center gap-1 cursor-not-allowed">
                                        <span class="material-symbols-outlined text-[16px]">lock</span>
                                        <span>Terkunci — Bentrok Kuota / Siaran</span>
                                    </button>
                                <?php else: ?>
                                    <form method="post" action="<?= e(url('admin/action.php')) ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="loan_id" value="<?= (int) $tk['id'] ?>">
                                        <input type="hidden" name="redirect_tab" value="<?= e($tab) ?>">
                                        <button type="submit" class="w-full h-10 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-label-md text-label-md font-bold uppercase tracking-wider flex items-center justify-center gap-1">
                                            <span class="material-symbols-outlined text-[16px]">verified_user</span>
                                            <span>Override &amp; Setujui (Otoritas Lab)</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" onclick='openRejectModal(<?= (int) $tk['id'] ?>, <?= json_encode($tk['ticket_code'] . ' • ' . $tk['borrower_name'] . ' (' . $tk['equipment_name'] . ')') ?>)'
                                        class="col-span-1 h-12 rounded-lg bg-surface-container text-secondary font-label-lg text-label-lg font-bold flex items-center justify-center hover:bg-surface-container-high transition-all">
                                    Tolak
                                </button>
                                <form method="post" action="<?= e(url('admin/action.php')) ?>" class="col-span-2">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="loan_id" value="<?= (int) $tk['id'] ?>">
                                    <input type="hidden" name="redirect_tab" value="<?= e($tab) ?>">
                                    <button type="submit" class="w-full h-12 rounded-lg bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg font-bold flex items-center justify-center gap-1.5 shadow-[0_0_16px_rgba(225,29,72,0.35)] transition-all active:scale-[0.98]">
                                        <span class="material-symbols-outlined text-[20px]">thumb_up</span>
                                        <span>Setujui Peminjaman ✓</span>
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>

                    <?php elseif ($status === 'disetujui'): ?>
                        <button type="button" onclick='openCheckoutModal(<?= (int) $tk['id'] ?>, <?= json_encode($tk['ticket_code']) ?>, <?= json_encode($tk['borrower_name']) ?>)'
                                class="w-full py-3 px-space-md rounded-lg bg-inverse-surface text-inverse-on-surface flex flex-col items-center justify-center gap-0.5 shadow-md hover:bg-primary transition-all">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[22px] text-primary-fixed">qr_code_scanner</span>
                                <span class="font-label-lg text-label-lg text-inverse-on-surface font-bold tracking-wide">[ Verifikasi Serah Terima Fisik ]</span>
                            </div>
                            <span class="font-body-sm text-[11px] text-surface-container-highest/70">Verifikasi kode tiket sebelum serah terima kunci lab &amp; unit</span>
                        </button>

                    <?php elseif (in_array($status, ['dipinjam', 'terlambat'], true)): ?>
                        <button type="button" onclick='openReturnModal(<?= (int) $tk['id'] ?>, <?= json_encode($tk['ticket_code']) ?>, <?= json_encode($tk['equipment_name']) ?>)'
                                class="w-full h-11 rounded-lg bg-[#10b981] hover:bg-emerald-700 text-white font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 shadow-sm transition-all">
                            <span class="material-symbols-outlined text-[20px]">assignment_return</span>
                            <span>Proses Pengembalian Alat</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
            <div class="flex items-center justify-between pt-2">
                <span class="text-xs text-secondary">Halaman <?= $page ?> dari <?= $totalPages ?> (<?= $totalTickets ?> tiket)</span>
                <div class="flex gap-1.5">
                    <?php if ($page > 1): ?>
                        <a href="<?= e(url('admin/dispatch.php?tab=' . $tab . '&q=' . urlencode($search) . '&page=' . ($page - 1))) ?>" class="px-3 py-1.5 rounded-lg bg-surface-container text-xs font-bold text-on-surface">Prev</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e(url('admin/dispatch.php?tab=' . $tab . '&q=' . urlencode($search) . '&page=' . ($page + 1))) ?>" class="px-3 py-1.5 rounded-lg bg-primary-container text-xs font-bold text-white">Next</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Audit & Quick Master Export Banner -->
    <div class="px-margin mb-space-xl">
        <div class="p-space-md rounded-lg bg-surface-container-high flex items-center justify-between gap-space-sm">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="material-symbols-outlined text-[20px] text-[#10b981] shrink-0">table_chart</span>
                <div class="min-w-0">
                    <p class="font-body-sm text-[11px] text-on-surface font-semibold truncate">MMTC_Radio_Inventory_Master.csv</p>
                    <p class="font-body-sm text-[10px] text-secondary truncate">Tersambung Real-time Database • Audit log terekam permanen</p>
                </div>
            </div>
            <a class="shrink-0 flex items-center gap-1 px-3 py-1.5 rounded bg-surface-container-lowest text-primary font-label-md text-label-md font-bold shadow-sm hover:bg-slate-50"
               href="<?= e(url('admin/audit.php?export=loans')) ?>">
                <span>Unduh CSV</span>
                <span class="material-symbols-outlined text-[14px]">download</span>
            </a>
        </div>
    </div>

    <?php include __DIR__ . '/users_panel.php'; ?>
</div>

<!-- Modal Tolak & Beri Alasan (HIDDEN BY DEFAULT!) -->
<div class="fixed inset-0 z-50 hidden opacity-0 pointer-events-none items-end sm:items-center justify-center p-0 sm:p-4 bg-inverse-surface/80 backdrop-blur-md transition-opacity duration-300" id="rejectModal" role="dialog" aria-modal="true">
    <form method="post" action="<?= e(url('admin/action.php')) ?>" class="w-full max-w-lg bg-surface-container-lowest rounded-t-2xl sm:rounded-2xl shadow-xl flex flex-col max-h-[90vh] overflow-hidden border border-outline-variant/30">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="reject">
        <input type="hidden" name="loan_id" id="rejectLoanId">
        <input type="hidden" name="redirect_tab" value="<?= e($tab) ?>">

        <div class="p-space-lg bg-inverse-surface text-inverse-on-surface flex items-start justify-between">
            <div class="flex flex-col gap-0.5 min-w-0 pr-2">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-error text-[20px]">cancel</span>
                    <h3 class="font-headline-md text-title-sm text-inverse-on-surface font-bold tracking-tight">Tolak Pengajuan &amp; Beri Alasan</h3>
                </div>
                <p id="rejectTicketMeta" class="font-body-sm text-[12px] text-surface-container-highest/80 truncate"></p>
            </div>
            <button type="button" aria-label="Tutup Modal" class="w-8 h-8 rounded-full bg-surface-container-lowest/10 hover:bg-surface-container-lowest/20 flex items-center justify-center text-inverse-on-surface shrink-0" onclick="SiRahmat.closeModal('rejectModal')">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <div class="p-space-lg overflow-y-auto flex flex-col gap-space-md text-on-surface">
            <div class="flex flex-col gap-1.5">
                <label class="font-label-md text-label-md uppercase tracking-wider text-secondary font-bold flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">rule</span><span>Opsi Alasan Cepat (Preset)</span>
                </label>
                <div class="flex flex-col gap-2">
                    <?php
                    $presets = [
                        'Pengajuan Anda bentrok dengan siaran prioritas di Studio Utama. Silakan pilih alternatif unit atau geser jadwal peminjaman.',
                        'Stok unit pada slot waktu tersebut sedang habis atau dalam jadwal pemeliharaan berkala Divisi Teknik.',
                        'Keterangan keperluan mata kuliah / surat pengantar dosen pengampu belum lengkap.',
                        'Peminjaman unit melebihi batas kuota atau durasi maksimal 3 hari kerja.',
                    ];
                    foreach ($presets as $pIdx => $pText):
                    ?>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-lg bg-surface-container-low hover:bg-surface-container border border-slate-200 cursor-pointer text-body-sm">
                        <input type="radio" name="preset_reason" <?= $pIdx === 0 ? 'checked' : '' ?> class="accent-primary" onchange="selectPresetReason(<?= $pIdx ?>)">
                        <span class="text-[12px] font-medium text-on-surface"><?= e($pText) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label class="font-label-md text-label-md uppercase tracking-wider text-secondary font-bold flex items-center justify-between" for="rejectNotesArea">
                    <span>Catatan Resmi Staf Teknik *</span>
                    <span class="text-[10px] text-primary font-semibold lowercase">disinkron ke notifikasi mahasiswa</span>
                </label>
                <textarea id="rejectNotesArea" name="rejection_reason" rows="3" required
                          class="w-full p-space-sm rounded-lg bg-surface-container text-on-surface text-[12px] font-body-sm border border-slate-300 focus:outline-none focus:ring-1 focus:ring-primary"><?= e($presets[0]) ?></textarea>
            </div>

            <div class="p-space-sm rounded-lg bg-secondary-container/20 border border-secondary-container flex items-start gap-2.5">
                <input type="checkbox" id="includeRahmatAiCheck" name="include_rahmat_alt" checked class="mt-1 accent-primary rounded">
                <label for="includeRahmatAiCheck" class="text-[12px] text-on-surface cursor-pointer select-none leading-snug">
                    <span class="font-bold text-primary">Sertakan rekomendasi alat alternatif via Rahmat AI</span> ke notifikasi mahasiswa.
                </label>
            </div>
        </div>

        <div class="p-space-md bg-surface-container-low border-t border-slate-200 flex items-center justify-end gap-2">
            <button type="button" class="h-10 px-4 rounded-lg bg-surface-container hover:bg-surface-container-high text-secondary font-label-md text-label-md font-bold" onclick="SiRahmat.closeModal('rejectModal')">Batal</button>
            <button type="submit" class="h-10 px-4 rounded-lg bg-primary text-on-primary font-label-md text-label-md font-bold flex items-center gap-1.5 shadow-md active:scale-95">
                <span class="material-symbols-outlined text-[16px]">send</span>
                <span>Kirim Penolakan &amp; Notifikasi</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Verifikasi Checkout Fisik -->
<div id="checkoutModal" class="fixed inset-0 z-50 hidden opacity-0 pointer-events-none items-center justify-center p-4 bg-inverse-surface/80 backdrop-blur-sm">
    <form method="post" action="<?= e(url('admin/action.php')) ?>" class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl flex flex-col gap-3 text-on-surface">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="checkout">
        <input type="hidden" name="loan_id" id="checkoutLoanId">
        <input type="hidden" name="redirect_tab" value="ready">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold">Serah Terima Fisik Unit</h3>
            <button type="button" onclick="SiRahmat.closeModal('checkoutModal')" class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">close</span></button>
        </div>
        <p class="text-xs text-secondary">Peminjam: <strong id="checkoutBorrowerName" class="text-on-surface"></strong></p>
        <div>
            <label class="text-xs font-bold text-secondary block">Konfirmasi Kode Tiket / Barcode *</label>
            <input type="text" name="verify_ticket_code" id="checkoutVerifyInput" required placeholder="MMTC-2026-XXXX"
                   class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-sm font-mono uppercase">
        </div>
        <button type="submit" class="w-full h-11 rounded-xl bg-inverse-surface text-white text-xs font-bold">Konfirmasi Serah Terima &amp; Mulai Pinjam</button>
    </form>
</div>

<!-- Modal Proses Pengembalian Alat -->
<div id="returnModal" class="fixed inset-0 z-50 hidden opacity-0 pointer-events-none items-center justify-center p-4 bg-inverse-surface/80 backdrop-blur-sm">
    <form method="post" action="<?= e(url('admin/action.php')) ?>" class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl flex flex-col gap-3 text-on-surface">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="return">
        <input type="hidden" name="loan_id" id="returnLoanId">
        <input type="hidden" name="redirect_tab" value="active">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold">Proses Pengembalian Alat</h3>
            <button type="button" onclick="SiRahmat.closeModal('returnModal')" class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">close</span></button>
        </div>
        <p class="text-xs text-secondary">Tiket <strong id="returnMeta" class="text-on-surface"></strong></p>
        <div>
            <label class="text-xs font-bold text-secondary block">Kondisi Fisik Saat Kembali *</label>
            <input type="text" name="return_condition" required value="Lengkap & berfungsi normal"
                   class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-sm">
        </div>
        <button type="submit" class="w-full h-11 rounded-xl bg-[#10b981] hover:bg-emerald-700 text-white text-xs font-bold">Selesaikan Pengembalian &amp; Pulihkan Stok</button>
    </form>
</div>

<?php
$presetsJson = json_encode($presets, JSON_HEX_APOS | JSON_HEX_QUOT);
$extraScripts = <<<HTML
<script>
const REJECT_PRESETS = {$presetsJson};
function openRejectModal(loanId, meta) {
    document.getElementById('rejectLoanId').value = loanId;
    document.getElementById('rejectTicketMeta').textContent = '#' + meta;
    SiRahmat.openModal('rejectModal');
}
function selectPresetReason(idx) {
    const area = document.getElementById('rejectNotesArea');
    if (area && REJECT_PRESETS[idx]) area.value = REJECT_PRESETS[idx];
}
function openCheckoutModal(loanId, code, borrower) {
    document.getElementById('checkoutLoanId').value = loanId;
    document.getElementById('checkoutBorrowerName').textContent = borrower;
    document.getElementById('checkoutVerifyInput').value = code;
    SiRahmat.openModal('checkoutModal');
}
function openReturnModal(loanId, code, equipName) {
    document.getElementById('returnLoanId').value = loanId;
    document.getElementById('returnMeta').textContent = '#' + code + ' (' + equipName + ')';
    SiRahmat.openModal('returnModal');
}
</script>
HTML;
include __DIR__ . '/../../includes/footer.php';
?>

