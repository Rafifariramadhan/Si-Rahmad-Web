<?php
if (!defined('ADMIN_ROUTER_ENTRY')) {
    http_response_code(403);
    exit('Akses langsung ditolak. Gunakan portal /admin/.');
}
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireRole('admin');
$pdo = getDB();

// Handler Ekspor CSV Master (Pengganti/Jembatan Sinkronisasi Google Sheets)
$export = trim((string) ($_GET['export'] ?? ''));
if ($export === 'equipment') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="MMTC_Radio_Inventory_Master_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode', 'Nama Alat', 'Kategori', 'Total Unit', 'Maintenance', 'Siap Saat Ini', 'Lokasi Loker', 'Unit Studio']);
    foreach ($pdo->query('SELECT * FROM equipment ORDER BY id ASC')->fetchAll() as $eq) {
        $avail = getCurrentAvailableUnits($pdo, $eq);
        fputcsv($out, [$eq['code'], $eq['name'], $eq['category'], $eq['total_units'], $eq['maintenance_units'], $avail, $eq['locker_location'], $eq['is_studio_only'] ? 'Ya' : 'Tidak']);
    }
    fclose($out);
    exit;
}

if ($export === 'loans') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="MMTC_Radio_Loans_Master_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode Tiket', 'Peminjam', 'NIM', 'Perangkat', 'Unit', 'Mulai', 'Selesai', 'Keperluan', 'Status', 'Sumber', 'Alasan Penolakan']);
    $q = $pdo->query("
        SELECT l.*, u.nama, u.nim, e.name AS equip_name
        FROM loans l
        JOIN users u ON u.id = l.user_id
        JOIN equipment e ON e.id = l.equipment_id
        ORDER BY l.id DESC
    ");
    foreach ($q->fetchAll() as $row) {
        fputcsv($out, [$row['ticket_code'], $row['nama'], $row['nim'], $row['equip_name'], $row['quantity'], $row['start_datetime'], $row['end_datetime'], $row['purpose'], $row['status'], $row['source'], $row['rejection_reason']]);
    }
    fclose($out);
    exit;
}

$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$sql = "
    SELECT a.*, u.nama AS actor_name, u.role AS actor_role
    FROM audit_logs a
    LEFT JOIN users u ON u.id = a.actor_user_id
    WHERE 1=1
";
$params = [];
if ($search !== '') {
    $sql .= ' AND (LOWER(a.action) LIKE LOWER(?) OR LOWER(a.details) LIKE LOWER(?) OR LOWER(COALESCE(u.nama, \'\')) LIKE LOWER(?))';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY a.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allLogs = $stmt->fetchAll();

$totalRows = count($allLogs);
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$logs = array_slice($allLogs, ($page - 1) * $perPage, $perPage);

$pageTitle = 'Log & Audit Sistem — Admin MMTC Radio';
$adminHeaderTitle = 'Log & Audit';
$activeNav = 'audit';
$layoutMode = 'admin';
include __DIR__ . '/../../includes/header.php';
?>

<div class="flex flex-col w-full text-on-surface px-margin pt-4 pb-8 gap-4">
    <div class="flex items-center justify-between flex-wrap gap-2">
        <div>
            <h2 class="font-headline-md text-headline-md font-bold text-on-surface">Log Audit &amp; Ekspor Master Sheet</h2>
            <p class="text-xs text-secondary">Rekam jejak seluruh aktivitas approval, serah terima, dan sinkronisasi spreadsheet.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= e(url('admin/audit.php?export=equipment')) ?>" class="h-9 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center gap-1">
                <span class="material-symbols-outlined text-[16px]">download</span>
                <span>CSV Inventaris</span>
            </a>
            <a href="<?= e(url('admin/audit.php?export=loans')) ?>" class="h-9 px-3 rounded-lg bg-inverse-surface hover:bg-primary text-white text-xs font-bold flex items-center gap-1">
                <span class="material-symbols-outlined text-[16px]">table_view</span>
                <span>CSV Peminjaman</span>
            </a>
        </div>
    </div>

    <form method="get" class="flex gap-2">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari aksi, aktor, atau detail log..."
               class="flex-1 h-10 px-3 rounded-xl bg-white border border-slate-200 text-xs">
        <button type="submit" class="h-10 px-4 rounded-xl bg-inverse-surface text-white text-xs font-bold">Cari</button>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="divide-y divide-slate-100">
            <?php if (empty($logs)): ?>
                <div class="p-6 text-center text-xs text-secondary">Belum ada catatan log audit.</div>
            <?php else: ?>
                <?php foreach ($logs as $lg): ?>
                <div class="p-3.5 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-mono text-[10px] font-bold"><?= e($lg['action']) ?></span>
                            <span class="text-xs font-bold text-on-surface"><?= e($lg['actor_name'] ?: 'Sistem') ?></span>
                        </div>
                        <p class="text-xs text-secondary mt-1"><?= e($lg['details']) ?></p>
                    </div>
                    <span class="text-[11px] text-secondary shrink-0 tnum"><?= e(formatTanggalIndo($lg['created_at'])) ?></span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="flex items-center justify-between">
        <span class="text-xs text-secondary">Halaman <?= $page ?> dari <?= $totalPages ?> (<?= $totalRows ?> entri)</span>
        <div class="flex gap-1.5">
            <?php if ($page > 1): ?>
                <a href="<?= e(url('admin/audit.php?q=' . urlencode($search) . '&page=' . ($page - 1))) ?>" class="px-3 py-1.5 rounded-lg bg-surface-container text-xs font-bold">Prev</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a href="<?= e(url('admin/audit.php?q=' . urlencode($search) . '&page=' . ($page + 1))) ?>" class="px-3 py-1.5 rounded-lg bg-primary-container text-xs font-bold text-white">Next</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

