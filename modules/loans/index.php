<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireLogin();
if ($currentUser['role'] === 'admin') {
    header('Location: ' . url('admin/dispatch.php'));
    exit;
}

$pdo = getDB();
syncLoanLifecycleAlerts($pdo);

$tab = $_GET['tab'] ?? 'active';
if (!in_array($tab, ['active', 'history', 'declined'], true)) {
    $tab = 'active';
}
$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 5;

// Ambil notifikasi terbaru user
$notifStmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 5');
$notifStmt->execute([(int) $currentUser['id']]);
$notifications = $notifStmt->fetchAll();

// Hitung jumlah per tab
$countStmt = $pdo->prepare("
    SELECT
        SUM(CASE WHEN status IN ('dipinjam','terlambat','disetujui','pending') THEN 1 ELSE 0 END) AS active_cnt,
        SUM(CASE WHEN status IN ('dikembalikan','dibatalkan') THEN 1 ELSE 0 END) AS history_cnt,
        SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS declined_cnt
    FROM loans WHERE user_id = ?
");
$countStmt->execute([(int) $currentUser['id']]);
$counts = $countStmt->fetch() ?: ['active_cnt' => 0, 'history_cnt' => 0, 'declined_cnt' => 0];

// Query daftar peminjaman sesuai tab
$whereStatuses = match ($tab) {
    'history'  => "l.status IN ('dikembalikan', 'dibatalkan')",
    'declined' => "l.status = 'ditolak'",
    default    => "l.status IN ('terlambat', 'dipinjam', 'disetujui', 'pending')",
};

$sql = "
    SELECT l.*, e.name AS equipment_name, e.image AS equipment_image, e.locker_location, e.badge_label
    FROM loans l
    JOIN equipment e ON e.id = l.equipment_id
    WHERE l.user_id = ? AND {$whereStatuses}
";
$params = [(int) $currentUser['id']];
if ($search !== '') {
    $sql .= ' AND (LOWER(l.ticket_code) LIKE LOWER(?) OR LOWER(e.name) LIKE LOWER(?) OR LOWER(l.purpose) LIKE LOWER(?) OR LOWER(COALESCE(l.notes, \'\')) LIKE LOWER(?))';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
$sql .= " ORDER BY CASE l.status WHEN 'terlambat' THEN 1 WHEN 'dipinjam' THEN 2 WHEN 'disetujui' THEN 3 WHEN 'pending' THEN 4 WHEN 'ditolak' THEN 5 WHEN 'dikembalikan' THEN 6 WHEN 'dibatalkan' THEN 7 ELSE 8 END, l.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allLoans = $stmt->fetchAll();

$totalRows = count($allLoans);
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$loans = ($tab === 'history') ? array_slice($allLoans, ($page - 1) * $perPage, $perPage) : $allLoans;

// Jika sedang di tab aktif, pisahkan ke group "Alat Di Tangan / Siap Diambil" vs "Dalam Antrean"
$handLoans = array_values(array_filter($loans, fn($l) => in_array($l['status'], ['dipinjam', 'terlambat', 'disetujui'], true)));
$pendingLoans = array_values(array_filter($loans, fn($l) => $l['status'] === 'pending'));

$pageTitle = 'Pelacakan & Aktivitas Peminjaman — MMTC Radio';
$activeNav = 'pinjam';
$layoutMode = 'student';
include __DIR__ . '/../../includes/header.php';
?>

<div class="flex flex-col w-full text-inverse-on-surface pb-12">
    <!-- Top Broadcast Telemetry Header -->
    <div class="px-margin pt-3 pb-4 flex flex-col gap-space-xs">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-space-xs">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-primary-container/20 text-primary-container">
                    <span class="material-symbols-outlined text-[16px]">receipt_long</span>
                </span>
                <span class="font-label-md text-label-md tracking-wider uppercase text-secondary-fixed-dim">Vault Logistics Core</span>
            </div>
            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#131a27] border border-white/10">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                <span class="font-label-md text-label-md text-emerald-300">Live Sync Vault</span>
            </div>
        </div>

        <div class="flex items-baseline justify-between mt-1">
            <div>
                <h1 class="font-headline-lg-mobile text-headline-lg-mobile font-bold tracking-tight text-white">Pelacakan &amp; Aktivitas</h1>
                <p class="font-body-sm text-body-sm text-secondary-fixed-dim mt-0.5">Pantau siklus sirkulasi unit peminjaman studio &amp; lab</p>
            </div>
        </div>

        <!-- Segmented Control Tabs (Pill style) -->
        <div class="mt-3 p-1 rounded-xl bg-[#111622] border border-white/[0.08] flex items-center justify-between gap-1 shadow-sm" role="tablist">
            <a href="<?= e(url('modules/loans/index.php?tab=active')) ?>"
               class="flex-1 py-2 px-2 rounded-lg font-label-md text-label-md tracking-tight flex items-center justify-center gap-1 transition-all <?= $tab === 'active' ? 'bg-primary-container text-white shadow-[0_0_12px_rgba(225,29,72,0.4)]' : 'text-secondary-fixed-dim hover:text-white' ?>">
                <span>Pengajuan Aktif</span>
                <span class="px-1.5 py-0.2 rounded-full <?= $tab === 'active' ? 'bg-white/20' : 'bg-white/10' ?> text-[10px] font-bold tnum"><?= (int) $counts['active_cnt'] ?></span>
            </a>
            <a href="<?= e(url('modules/loans/index.php?tab=history')) ?>"
               class="flex-1 py-2 px-2 rounded-lg font-label-md text-label-md tracking-tight flex items-center justify-center gap-1 transition-all <?= $tab === 'history' ? 'bg-primary-container text-white shadow-[0_0_12px_rgba(225,29,72,0.4)]' : 'text-secondary-fixed-dim hover:text-white' ?>">
                <span>Riwayat</span>
                <span class="px-1.5 py-0.2 rounded-full <?= $tab === 'history' ? 'bg-white/20' : 'bg-white/10' ?> text-[10px] font-bold tnum"><?= (int) $counts['history_cnt'] ?></span>
            </a>
            <a href="<?= e(url('modules/loans/index.php?tab=declined')) ?>"
               class="flex-1 py-2 px-2 rounded-lg font-label-md text-label-md tracking-tight flex items-center justify-center gap-1 transition-all <?= $tab === 'declined' ? 'bg-primary-container text-white shadow-[0_0_12px_rgba(225,29,72,0.4)]' : 'text-secondary-fixed-dim hover:text-white' ?>">
                <span>Ditolak</span>
                <span class="px-1.5 py-0.2 rounded-full <?= $tab === 'declined' ? 'bg-white/20' : 'bg-white/10' ?> text-[10px] font-bold tnum"><?= (int) $counts['declined_cnt'] ?></span>
            </a>
        </div>
    </div>

    <div class="px-margin flex flex-col gap-4">
        <!-- Notifikasi Pengingat & Update Terbaru -->
        <?php
        $unreadNotifs = array_values(array_filter($notifications, fn($n) => (int) $n['is_read'] === 0));
        if (!empty($unreadNotifs)):
        ?>
        <div class="rounded-xl bg-[#131a28] border border-amber-500/30 p-3 flex flex-col gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">notifications_active</span>
                    Pengingat &amp; Pembaruan Status (<?= count($unreadNotifs) ?>)
                </span>
                <form method="post" action="<?= e(url('modules/loans/action.php')) ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="read_notifications">
                    <button type="submit" class="text-[11px] text-cyan-300 hover:underline font-semibold">Tandai Dibaca</button>
                </form>
            </div>
            <?php foreach (array_slice($unreadNotifs, 0, 2) as $nf): ?>
                <div class="p-2 rounded-lg bg-black/30 text-xs">
                    <div class="font-bold text-white"><?= e($nf['title']) ?></div>
                    <div class="text-secondary-fixed-dim text-[11px] mt-0.5"><?= e($nf['message']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($tab === 'active'): ?>
            <?php if (empty($handLoans) && empty($pendingLoans)): ?>
                <div class="dark-card rounded-2xl p-8 text-center flex flex-col items-center gap-3">
                    <span class="material-symbols-outlined text-[40px] text-slate-600">receipt_long</span>
                    <div>
                        <h2 class="font-title-sm text-white font-bold">Belum Ada Pengajuan Aktif</h2>
                        <p class="text-xs text-secondary-fixed-dim mt-1">Ajukan peminjaman alat melalui Equipment Vault atau chat langsung dengan Rahmat AI.</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="<?= e(url('modules/equipment/index.php')) ?>" class="px-4 py-2 rounded-full bg-primary-container text-white text-xs font-bold">Buka Vault</a>
                        <a href="<?= e(url('modules/rahmat/index.php')) ?>" class="px-4 py-2 rounded-full bg-white/10 text-cyan-200 text-xs font-bold">Chat Rahmat AI</a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Section: Urgent Handover / Active Checkouts -->
            <?php if (!empty($handLoans)): ?>
            <div class="flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <span class="font-label-md text-label-md uppercase tracking-wider text-secondary-fixed-dim font-bold">Alat Di Tangan / Siap Diambil</span>
                    <span class="font-label-md text-label-md text-primary-container flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-primary-container animate-pulse"></span> Pantau Batas Waktu
                    </span>
                </div>

                <?php foreach ($handLoans as $l):
                    $isOverdue = ($l['status'] === 'terlambat');
                    $isOut = ($l['status'] === 'dipinjam' || $isOverdue);
                    $badgeText = $isOverdue ? 'TERLAMBAT' : ($l['status'] === 'dipinjam' ? 'SEDANG DIPINJAM' : 'SIAP DIAMBIL');
                    $badgeStyle = $isOverdue
                        ? 'bg-rose-500/20 text-rose-300 border border-rose-500/40'
                        : ($l['status'] === 'dipinjam'
                            ? 'bg-primary-container/20 text-rose-300 shadow-[0_0_10px_rgba(225,29,72,0.25)]'
                            : 'bg-emerald-500/15 text-emerald-300');
                    $progressWidth = $isOut ? '72%' : '50%';
                ?>
                <div class="dark-card-elevated rounded-xl p-4 shadow-xl relative overflow-hidden flex flex-col gap-3.5 <?= $isOverdue ? 'border-l-4 border-l-primary-container' : '' ?>">
                    <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-primary-container via-amber-400 to-primary-container"></div>

                    <div class="flex items-center justify-between pt-1 gap-2">
                        <div class="flex flex-col">
                            <span class="font-label-numeric text-label-numeric text-secondary-fixed-dim tracking-wide font-mono">#<?= e($l['ticket_code']) ?></span>
                            <span class="font-body-sm text-body-sm text-secondary-fixed-dim flex items-center gap-1">
                                <span class="material-symbols-outlined text-[13px] text-emerald-400">verified</span> Disetujui Divisi Teknik
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full shrink-0 <?= $badgeStyle ?>">
                            <span class="w-2 h-2 rounded-full <?= $l['status'] === 'disetujui' ? 'bg-emerald-400' : 'bg-primary-container animate-ping' ?>"></span>
                            <span class="font-label-md text-label-md font-bold uppercase tracking-wider"><?= $badgeText ?></span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 bg-white/[0.04] p-2.5 rounded-lg border border-white/[0.05]">
                        <div class="w-16 h-16 rounded-lg bg-black overflow-hidden flex-shrink-0 relative">
                            <img class="w-full h-full object-cover" alt="<?= e($l['equipment_name']) ?>" src="<?= e(url($l['equipment_image'] ?: 'assets/img/eq-rode-wireless.jpg')) ?>"/>
                            <span class="absolute bottom-1 right-1 px-1 py-0.5 rounded bg-black/80 font-label-md text-[9px] text-white font-mono"><?= (int) $l['quantity'] ?> Unit</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-title-sm text-title-sm font-bold text-white truncate"><?= e($l['equipment_name']) ?></div>
                            <div class="font-body-sm text-body-sm text-secondary-fixed-dim truncate"><?= e($l['purpose']) ?> • <?= e($l['notes']) ?></div>
                            <div class="font-label-numeric text-[11px] text-secondary-fixed-dim font-mono mt-0.5"><?= e($l['locker_location']) ?></div>
                        </div>
                    </div>

                    <!-- Return Countdown Timer Alert Box -->
                    <div class="rounded-lg <?= $isOverdue ? 'bg-rose-500/15 border border-rose-500/30' : 'bg-amber-500/10 border border-amber-500/20' ?> p-3 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-full bg-amber-500/20 flex items-center justify-center text-amber-300 shrink-0">
                                <span class="material-symbols-outlined text-[18px]">timer</span>
                            </div>
                            <div>
                                <div class="font-label-md text-label-md text-amber-200 font-bold uppercase tracking-wide">
                                    <?= $l['status'] === 'disetujui' ? 'Jadwal Ambil / Batas Kembali' : 'Batas Waktu Pengembalian' ?>
                                </div>
                                <div class="font-headline-md text-headline-md font-extrabold text-amber-100 font-mono tracking-tight tnum"
                                     data-countdown-target="<?= e(str_replace(' ', 'T', $l['end_datetime'])) ?>">
                                    Menghitung...
                                </div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-label-numeric text-label-numeric text-white font-semibold tnum"><?= e(formatTanggalIndo($l['end_datetime'])) ?></div>
                            <div class="font-body-sm text-[10px] text-amber-200/80">Vault Lab Radio STMM</div>
                        </div>
                    </div>

                    <!-- 4-Stage Stepper Lifecycle Tracker -->
                    <div class="pt-1 pb-1">
                        <div class="flex items-center justify-between text-center relative">
                            <div class="absolute top-3 left-4 right-4 h-0.5 bg-white/10 -z-0">
                                <div class="h-full bg-gradient-to-r from-emerald-500 via-emerald-400 to-primary-container" style="width: <?= $progressWidth ?>;"></div>
                            </div>
                            <div class="flex flex-col items-center gap-1 z-10 w-1/4">
                                <div class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center shadow-md"><span class="material-symbols-outlined text-[14px]">check</span></div>
                                <span class="font-label-md text-[10px] font-bold text-white">Diajukan</span>
                                <span class="font-label-numeric text-[9px] text-secondary-fixed-dim"><?= e(formatTanggalIndo($l['created_at'])) ?></span>
                            </div>
                            <div class="flex flex-col items-center gap-1 z-10 w-1/4">
                                <div class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center shadow-md"><span class="material-symbols-outlined text-[14px]">check</span></div>
                                <span class="font-label-md text-[10px] font-bold text-white">Disetujui</span>
                                <span class="font-label-numeric text-[9px] text-secondary-fixed-dim"><?= $l['approved_at'] ? e(formatTanggalIndo($l['approved_at'])) : '-' ?></span>
                            </div>
                            <div class="flex flex-col items-center gap-1 z-10 w-1/4">
                                <?php if ($isOut): ?>
                                    <div class="w-6 h-6 rounded-full bg-primary-container text-white flex items-center justify-center shadow-[0_0_12px_rgba(225,29,72,0.8)] animate-pulse"><span class="w-2 h-2 rounded-full bg-white"></span></div>
                                    <span class="font-label-md text-[10px] font-bold text-primary-container">Dipinjam</span>
                                <?php else: ?>
                                    <div class="w-6 h-6 rounded-full bg-amber-400 text-black flex items-center justify-center animate-pulse"><span class="material-symbols-outlined text-[14px]">inventory_2</span></div>
                                    <span class="font-label-md text-[10px] font-bold text-amber-300">Ambil Alat</span>
                                <?php endif; ?>
                                <span class="font-label-numeric text-[9px] text-primary-fixed-dim"><?= e(formatTanggalIndo($l['start_datetime'])) ?></span>
                            </div>
                            <div class="flex flex-col items-center gap-1 z-10 w-1/4">
                                <div class="w-6 h-6 rounded-full bg-white/10 text-secondary-fixed-dim flex items-center justify-center"><span class="material-symbols-outlined text-[14px]">hourglass_empty</span></div>
                                <span class="font-label-md text-[10px] font-bold text-secondary-fixed-dim">Kembali</span>
                                <span class="font-label-numeric text-[9px] text-secondary-fixed-dim"><?= e(date('H:i', strtotime($l['end_datetime']))) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button type="button" onclick='openBarcodeModal(<?= json_encode([
                            'code' => $l['ticket_code'],
                            'name' => $currentUser['nama'],
                            'valid' => formatTanggalIndo($l['end_datetime']),
                            'print_url' => url('modules/loans/print_pass.php?id=' . (int) $l['id']),
                        ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                class="h-11 px-3 rounded-lg bg-white text-on-surface font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 hover:bg-slate-100 active:scale-[0.98] transition-all shadow-md">
                            <span class="material-symbols-outlined text-[20px] text-on-surface">qr_code_2</span>
                            <span>Tiket Barcode</span>
                        </button>
                        <a href="<?= e(url('modules/rahmat/index.php')) ?>"
                           class="h-11 px-3 rounded-lg bg-[#192131] border border-white/10 text-cyan-200 font-label-lg text-label-lg font-semibold flex items-center justify-center gap-2 hover:bg-[#1f293d] transition-all">
                            <span class="material-symbols-outlined text-[20px] text-cyan-400">support_agent</span>
                            <span>Tanya Rahmat</span>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Section: Menunggu Persetujuan (Pending) -->
            <?php if (!empty($pendingLoans)): ?>
            <div class="flex flex-col gap-2.5 mt-2">
                <div class="flex items-center justify-between">
                    <span class="font-label-md text-label-md uppercase tracking-wider text-secondary-fixed-dim font-bold">Dalam Antrean Persetujuan</span>
                    <span class="font-label-numeric text-[11px] text-secondary-fixed-dim font-mono"><?= count($pendingLoans) ?> Tiket</span>
                </div>

                <?php foreach ($pendingLoans as $pl): ?>
                <div class="dark-card rounded-xl p-4 shadow-md flex flex-col gap-3 relative">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex flex-col">
                            <span class="font-label-numeric text-label-numeric text-secondary-fixed-dim font-mono">#<?= e($pl['ticket_code']) ?></span>
                            <span class="font-body-sm text-body-sm text-secondary-fixed-dim tnum">
                                <?= e(formatTanggalIndo($pl['start_datetime'])) ?> — <?= e(formatTanggalIndo($pl['end_datetime'])) ?>
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-300 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                            <span class="font-label-md text-label-md font-bold uppercase tracking-wider">Menunggu Persetujuan</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 bg-white/[0.04] p-2.5 rounded-lg">
                        <div class="w-14 h-14 rounded-lg bg-black overflow-hidden flex-shrink-0 relative">
                            <img class="w-full h-full object-cover" alt="<?= e($pl['equipment_name']) ?>" src="<?= e(url($pl['equipment_image'] ?: 'assets/img/eq-zoom-h6.jpg')) ?>"/>
                            <span class="absolute bottom-0.5 right-0.5 px-1 rounded bg-black/80 font-label-md text-[8px] text-white font-mono"><?= (int) $pl['quantity'] ?> Unit</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-title-sm text-title-sm font-bold text-white truncate"><?= e($pl['equipment_name']) ?></div>
                            <div class="font-body-sm text-body-sm text-secondary-fixed-dim truncate"><?= e($pl['purpose']) ?> • <?= e($pl['notes']) ?></div>
                            <div class="font-label-md text-[11px] text-emerald-400 flex items-center gap-1 mt-0.5">
                                <span class="material-symbols-outlined text-[14px]">event_available</span> Pengajuan via <?= $pl['source'] === 'rahmat_ai' ? 'Rahmat AI' : 'Formulir Vault' ?>
                            </div>
                        </div>
                    </div>

                    <!-- 4-Stage Stepper for Pending Ticket -->
                    <div class="pt-1 pb-1">
                        <div class="flex items-center justify-between text-center relative">
                            <div class="absolute top-2.5 left-4 right-4 h-0.5 bg-white/10 -z-0">
                                <div class="h-full bg-amber-400" style="width: 33%;"></div>
                            </div>
                            <div class="flex flex-col items-center gap-1 z-10 w-1/4">
                                <div class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center"><span class="material-symbols-outlined text-[12px]">check</span></div>
                                <span class="font-label-md text-[9px] font-bold text-white">Diajukan</span>
                            </div>
                            <div class="flex flex-col items-center gap-1 z-10 w-1/4">
                                <div class="w-5 h-5 rounded-full bg-amber-400 text-black flex items-center justify-center ring-4 ring-amber-400/20 animate-pulse"><span class="material-symbols-outlined text-[12px]">hourglass_top</span></div>
                                <span class="font-label-md text-[9px] font-bold text-amber-300">Verifikasi Staf</span>
                            </div>
                            <div class="flex flex-col items-center gap-1 z-10 w-1/4">
                                <div class="w-5 h-5 rounded-full bg-white/10 text-secondary-fixed-dim flex items-center justify-center"><span class="material-symbols-outlined text-[12px]">inventory_2</span></div>
                                <span class="font-label-md text-[9px] font-semibold text-secondary-fixed-dim">Pengambilan</span>
                            </div>
                            <div class="flex flex-col items-center gap-1 z-10 w-1/4">
                                <div class="w-5 h-5 rounded-full bg-white/10 text-secondary-fixed-dim flex items-center justify-center"><span class="material-symbols-outlined text-[12px]">done_all</span></div>
                                <span class="font-label-md text-[9px] font-semibold text-secondary-fixed-dim">Selesai</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button type="button" onclick='openRescheduleModal(<?= json_encode([
                            'id' => (int) $pl['id'],
                            'code' => $pl['ticket_code'],
                            'start_date' => date('Y-m-d', strtotime($pl['start_datetime'])),
                            'start_time' => date('H:i', strtotime($pl['start_datetime'])),
                            'end_date' => date('Y-m-d', strtotime($pl['end_datetime'])),
                            'end_time' => date('H:i', strtotime($pl['end_datetime'])),
                            'notes' => $pl['notes'],
                        ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                class="flex-1 py-2 px-3 rounded-lg bg-[#192131] border border-white/10 text-secondary-fixed-dim font-label-md text-label-md hover:text-white hover:bg-[#222d42] transition-colors">
                            Ubah Jadwal
                        </button>
                        <form method="post" action="<?= e(url('modules/loans/action.php')) ?>" onsubmit="return confirm('Batalkan pengajuan tiket #<?= e($pl['ticket_code']) ?>?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="loan_id" value="<?= (int) $pl['id'] ?>">
                            <button type="submit" class="py-2 px-3 rounded-lg bg-transparent text-secondary-fixed-dim hover:text-rose-300 font-label-md text-label-md transition-colors">
                                Batalkan Pengajuan
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

        <?php elseif ($tab === 'declined'): ?>
            <!-- TAB DITOLAK (FR-06 TRANSPARENCY) -->
            <?php if (empty($loans)): ?>
                <div class="dark-card rounded-2xl p-8 text-center text-xs text-secondary-fixed-dim">
                    Tidak ada pengajuan yang ditolak.
                </div>
            <?php else: ?>
                <div class="flex flex-col gap-3">
                    <span class="font-label-md text-label-md uppercase tracking-wider text-secondary-fixed-dim font-bold">Catatan Penolakan Terbuka (FR-06)</span>
                    <?php foreach ($loans as $dl): ?>
                    <div class="dark-card rounded-xl p-4 flex flex-col gap-3 relative border-l-4 border-l-rose-500">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-11 h-11 rounded-lg bg-black overflow-hidden flex-shrink-0">
                                    <img class="w-full h-full object-cover" alt="<?= e($dl['equipment_name']) ?>" src="<?= e(url($dl['equipment_image'] ?: 'assets/img/eq-shure-sm7b.jpg')) ?>"/>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-title-sm text-title-sm font-bold text-white truncate"><?= e($dl['equipment_name']) ?></div>
                                    <div class="font-label-numeric text-[11px] text-secondary-fixed-dim font-mono">#<?= e($dl['ticket_code']) ?> • <?= e(formatTanggalIndo($dl['start_datetime'])) ?></div>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-300 font-label-md text-label-md uppercase font-bold tracking-wider shrink-0">
                                Ditolak Staf
                            </span>
                        </div>
                        <div class="rounded-lg bg-rose-950/30 border border-rose-500/20 p-3 flex flex-col gap-1.5">
                            <div class="flex items-center gap-1.5 font-label-md text-label-md text-rose-300 font-semibold">
                                <span class="material-symbols-outlined text-[16px]">info</span>
                                <span>Alasan Resmi Divisi Teknik:</span>
                            </div>
                            <p class="font-body-sm text-body-sm text-slate-200 leading-relaxed">
                                “<?= e($dl['rejection_reason'] ?: 'Jadwal beririsan dengan penggunaan studio prioritas.') ?>”
                            </p>
                            <?php if (!empty($dl['alternative_note'])): ?>
                                <p class="text-[11px] text-cyan-300 mt-1">💡 <?= e($dl['alternative_note']) ?></p>
                            <?php endif; ?>
                        </div>
                        <a href="<?= e(url('modules/rahmat/index.php')) ?>"
                           class="w-full py-2.5 px-3 rounded-lg bg-cyan-950/50 border border-cyan-500/25 text-cyan-200 font-label-md text-label-md flex items-center justify-center gap-2 hover:bg-cyan-900/50 transition-colors">
                            <span class="material-symbols-outlined text-[18px] text-cyan-400">magic_button</span>
                            <span>Ajukan Ulang dengan Rekomendasi Rahmat</span>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- TAB RIWAYAT (DIKEMBALIKAN / DIBATALKAN) + SEARCH & PAGINATION -->
            <form method="get" action="<?= e(url('modules/loans/index.php')) ?>" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="history">
                <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari kode tiket atau nama alat..."
                       class="flex-1 h-10 px-3 rounded-xl bg-[#111622] border border-white/10 text-white text-xs focus:outline-none focus:border-primary-container">
                <button type="submit" class="h-10 px-4 rounded-xl bg-primary-container text-white text-xs font-bold">Cari</button>
            </form>

            <?php if (empty($loans)): ?>
                <div class="dark-card rounded-2xl p-8 text-center text-xs text-secondary-fixed-dim">
                    Belum ada riwayat peminjaman selesai.
                </div>
            <?php else: ?>
                <div class="flex flex-col gap-2.5">
                    <?php foreach ($loans as $hl): ?>
                    <div class="dark-card rounded-xl p-3.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="<?= e(url($hl['equipment_image'] ?: 'assets/img/eq-sony-mdr.jpg')) ?>" alt="" class="w-12 h-12 rounded-lg object-cover shrink-0">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-white truncate"><?= e($hl['equipment_name']) ?> (<?= (int) $hl['quantity'] ?>x)</div>
                                <div class="text-[11px] text-secondary-fixed-dim font-mono">#<?= e($hl['ticket_code']) ?> • <?= e(formatTanggalIndo($hl['start_datetime'])) ?></div>
                                <?php if (!empty($hl['return_condition'])): ?>
                                    <div class="text-[11px] text-emerald-400 mt-0.5">Kondisi kembali: <?= e($hl['return_condition']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase shrink-0 <?= $hl['status'] === 'dikembalikan' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-white/10 text-slate-300' ?>">
                            <?= e($hl['status'] === 'dikembalikan' ? 'Selesai' : 'Dibatalkan') ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                <div class="flex items-center justify-between pt-1">
                    <span class="text-xs text-secondary-fixed-dim">Halaman <?= $page ?> dari <?= $totalPages ?></span>
                    <div class="flex gap-1.5">
                        <?php if ($page > 1): ?>
                            <a href="<?= e(url('modules/loans/index.php?tab=history&q=' . urlencode($search) . '&page=' . ($page - 1))) ?>" class="px-3 py-1.5 rounded-lg bg-white/10 text-xs text-white">Prev</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= e(url('modules/loans/index.php?tab=history&q=' . urlencode($search) . '&page=' . ($page + 1))) ?>" class="px-3 py-1.5 rounded-lg bg-primary-container text-xs text-white">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Quick Service Actions & Handover Guidelines Banner -->
        <div class="dark-card rounded-xl p-4 flex flex-col gap-3 mt-1">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-full bg-primary-container/20 text-primary-container flex items-center justify-center flex-shrink-0 mt-0.5">
                    <span class="material-symbols-outlined text-[20px]">door_front</span>
                </div>
                <div class="flex-1">
                    <div class="font-label-lg text-label-lg font-bold text-white">Panduan Pengambilan &amp; Pengembalian</div>
                    <p class="font-body-sm text-body-sm text-secondary-fixed-dim mt-0.5">
                        Gedung Divisi Teknik Siaran MMTC Lt. 1 (Samping Studio 2 FM). Bawa Kartu Mahasiswa aktif &amp; pastikan cek fisik fungsi unit bersama teknisi jaga.
                    </p>
                </div>
            </div>
            <div class="flex items-center justify-between pt-1 flex-wrap gap-2">
                <a href="<?= e(url('modules/loans/print_pass.php')) ?>" class="flex items-center gap-1.5 text-secondary-fixed-dim hover:text-white font-label-md text-label-md transition-colors">
                    <span class="material-symbols-outlined text-[16px]">download</span>
                    <span>Cetak Bukti Surat Pengantar PDF</span>
                </a>
                <button type="button" onclick="SiRahmat.openModal('labMapModal')" class="flex items-center gap-1 text-cyan-300 hover:text-cyan-200 font-label-md text-label-md">
                    <span class="material-symbols-outlined text-[16px]">map</span>
                    <span>Lokasi Lab</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Barcode Serah Terima -->
<div id="barcode-modal" class="fixed inset-0 z-50 hidden opacity-0 pointer-events-none bg-black/80 backdrop-blur-sm items-end sm:items-center justify-center p-4 transition-opacity duration-200">
    <div class="w-full max-w-sm rounded-2xl bg-[#141a26] border border-white/10 p-5 flex flex-col gap-4 shadow-2xl relative">
        <button type="button" onclick="SiRahmat.closeModal('barcode-modal')" class="absolute top-4 right-4 w-8 h-8 rounded-full bg-white/10 flex items-center justify-center text-secondary-fixed-dim hover:text-white">
            <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
        <div class="text-center pt-2">
            <span class="font-label-md text-label-md uppercase tracking-wider text-secondary-fixed-dim font-bold">Fast-Pass Serah Terima Lab</span>
            <h2 class="font-headline-md text-headline-md font-bold text-white mt-0.5">Pindai di Meja Vault</h2>
            <p class="font-body-sm text-body-sm text-secondary-fixed-dim">Tunjukkan kode tiket ini kepada Teknisi Jaga MMTC</p>
        </div>
        <div class="bg-white rounded-xl p-4 flex flex-col items-center justify-center gap-2 shadow-inner">
            <svg class="w-full h-16 text-black" preserveAspectRatio="none" viewBox="0 0 200 60">
                <rect fill="currentColor" height="60" width="4" x="0" y="0"></rect><rect fill="currentColor" height="60" width="2" x="6" y="0"></rect>
                <rect fill="currentColor" height="60" width="6" x="12" y="0"></rect><rect fill="currentColor" height="60" width="2" x="22" y="0"></rect>
                <rect fill="currentColor" height="60" width="4" x="28" y="0"></rect><rect fill="currentColor" height="60" width="8" x="36" y="0"></rect>
                <rect fill="currentColor" height="60" width="2" x="48" y="0"></rect><rect fill="currentColor" height="60" width="4" x="54" y="0"></rect>
                <rect fill="currentColor" height="60" width="6" x="62" y="0"></rect><rect fill="currentColor" height="60" width="2" x="72" y="0"></rect>
                <rect fill="currentColor" height="60" width="8" x="78" y="0"></rect><rect fill="currentColor" height="60" width="4" x="90" y="0"></rect>
                <rect fill="currentColor" height="60" width="2" x="98" y="0"></rect><rect fill="currentColor" height="60" width="6" x="104" y="0"></rect>
                <rect fill="currentColor" height="60" width="4" x="114" y="0"></rect><rect fill="currentColor" height="60" width="8" x="122" y="0"></rect>
                <rect fill="currentColor" height="60" width="2" x="134" y="0"></rect><rect fill="currentColor" height="60" width="4" x="140" y="0"></rect>
                <rect fill="currentColor" height="60" width="6" x="148" y="0"></rect><rect fill="currentColor" height="60" width="2" x="158" y="0"></rect>
                <rect fill="currentColor" height="60" width="8" x="164" y="0"></rect><rect fill="currentColor" height="60" width="4" x="176" y="0"></rect>
                <rect fill="currentColor" height="60" width="4" x="184" y="0"></rect><rect fill="currentColor" height="60" width="4" x="192" y="0"></rect>
            </svg>
            <span id="bcCodeText" class="font-label-numeric text-label-numeric font-mono font-bold tracking-widest text-black"></span>
        </div>
        <div class="flex items-center justify-between text-secondary-fixed-dim font-body-sm text-body-sm px-1">
            <span>Peminjam: <strong id="bcUserText" class="text-white"></strong></span>
            <span>Batas: <strong id="bcValidText" class="text-emerald-400"></strong></span>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <a id="bcPrintLink" href="#" class="py-2.5 rounded-lg bg-primary-container text-white text-center font-label-md text-label-md font-bold">Cetak PDF</a>
            <button type="button" onclick="SiRahmat.closeModal('barcode-modal')" class="py-2.5 rounded-lg bg-white/10 font-label-md text-label-md text-white hover:bg-white/20">Tutup</button>
        </div>
    </div>
</div>

<!-- Modal Ubah Jadwal (Pending) -->
<div id="rescheduleModal" class="fixed inset-0 z-50 hidden opacity-0 pointer-events-none bg-black/80 backdrop-blur-sm items-center justify-center p-4">
    <div class="w-full max-w-md rounded-2xl bg-[#141a26] border border-white/10 p-5 flex flex-col gap-3 shadow-2xl">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-white">Ubah Jadwal <span id="reschCodeTitle" class="text-primary-container"></span></h3>
            <button type="button" onclick="SiRahmat.closeModal('rescheduleModal')" class="w-8 h-8 rounded-full bg-white/10 text-white flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
        <form method="post" action="<?= e(url('modules/loans/action.php')) ?>" class="flex flex-col gap-3">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="reschedule">
            <input type="hidden" name="loan_id" id="reschLoanId">
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="text-[11px] text-secondary-fixed-dim font-bold">Tanggal Mulai</label>
                    <input type="date" name="start_date" id="reschStartDate" required class="mt-1 w-full h-10 px-2.5 rounded-lg bg-[#0d111a] border border-white/10 text-white text-xs">
                </div>
                <div>
                    <label class="text-[11px] text-secondary-fixed-dim font-bold">Jam Mulai</label>
                    <input type="time" name="start_time" id="reschStartTime" required class="mt-1 w-full h-10 px-2.5 rounded-lg bg-[#0d111a] border border-white/10 text-white text-xs">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="text-[11px] text-secondary-fixed-dim font-bold">Tanggal Kembali</label>
                    <input type="date" name="end_date" id="reschEndDate" required class="mt-1 w-full h-10 px-2.5 rounded-lg bg-[#0d111a] border border-white/10 text-white text-xs">
                </div>
                <div>
                    <label class="text-[11px] text-secondary-fixed-dim font-bold">Jam Kembali</label>
                    <input type="time" name="end_time" id="reschEndTime" required class="mt-1 w-full h-10 px-2.5 rounded-lg bg-[#0d111a] border border-white/10 text-white text-xs">
                </div>
            </div>
            <div>
                <label class="text-[11px] text-secondary-fixed-dim font-bold">Catatan / Mata Kuliah</label>
                <input type="text" name="notes" id="reschNotes" required class="mt-1 w-full h-10 px-3 rounded-lg bg-[#0d111a] border border-white/10 text-white text-xs">
            </div>
            <button type="submit" class="w-full h-11 rounded-xl bg-primary-container hover:bg-primary text-white text-xs font-bold">Simpan Perubahan Jadwal</button>
        </form>
    </div>
</div>

<!-- Modal Lokasi Lab -->
<div id="labMapModal" class="fixed inset-0 z-50 hidden opacity-0 pointer-events-none bg-black/80 backdrop-blur-sm items-center justify-center p-4">
    <div class="w-full max-w-sm rounded-2xl bg-[#141a26] border border-white/10 p-5 flex flex-col gap-3">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-white">Lokasi Ruang Vault Divisi Teknik</h3>
            <button type="button" onclick="SiRahmat.closeModal('labMapModal')" class="w-7 h-7 rounded-full bg-white/10 text-white flex items-center justify-center">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>
        <p class="text-xs text-slate-300 leading-relaxed">
            Gedung Divisi Teknik Siaran MMTC Lantai 1 (persis di samping Studio 2 FM), Kampus STMM Yogyakarta, Jl. Magelang Km. 6, Sleman.
        </p>
        <p class="text-[11px] text-emerald-400">Jam Buka: Senin–Sabtu, 08:00 - 21:00 WIB</p>
        <button type="button" onclick="SiRahmat.closeModal('labMapModal')" class="w-full py-2 rounded-lg bg-white/10 text-white text-xs font-semibold">Tutup</button>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
function openBarcodeModal(data) {
    document.getElementById('bcCodeText').textContent = data.code + '-STMM';
    document.getElementById('bcUserText').textContent = data.name;
    document.getElementById('bcValidText').textContent = data.valid;
    document.getElementById('bcPrintLink').href = data.print_url;
    SiRahmat.openModal('barcode-modal');
}
function openRescheduleModal(data) {
    document.getElementById('reschLoanId').value = data.id;
    document.getElementById('reschCodeTitle').textContent = '#' + data.code;
    document.getElementById('reschStartDate').value = data.start_date;
    document.getElementById('reschStartTime').value = data.start_time;
    document.getElementById('reschEndDate').value = data.end_date;
    document.getElementById('reschEndTime').value = data.end_time;
    document.getElementById('reschNotes').value = data.notes || '';
    SiRahmat.openModal('rescheduleModal');
}
</script>
HTML;
include __DIR__ . '/../../includes/footer.php';
?>

