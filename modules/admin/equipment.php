<?php
if (!defined('ADMIN_ROUTER_ENTRY')) {
    http_response_code(403);
    exit('Akses langsung ditolak. Gunakan portal /admin/.');
}
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireRole('admin');
$pdo = getDB();

$categories = ['Mikrofon', 'Audio Recorder', 'Mixer & Interface', 'Headphone', 'Kabel & Stand'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = trim((string) ($_POST['action'] ?? ''));

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $cat = trim((string) ($_POST['category'] ?? 'Mikrofon'));
        $badge = strtoupper(trim((string) ($_POST['badge_label'] ?? 'STUDIO')));
        $shortDesc = trim((string) ($_POST['short_desc'] ?? ''));
        $locker = trim((string) ($_POST['locker_location'] ?? 'Loker #01 (Teknik)'));
        $totalUnits = max(1, (int) ($_POST['total_units'] ?? 1));
        $maintUnits = max(0, (int) ($_POST['maintenance_units'] ?? 0));
        $isStudioOnly = isset($_POST['is_studio_only']) ? 1 : 0;
        $kitItems = trim((string) ($_POST['kit_items'] ?? ''));
        $imagePath = trim((string) ($_POST['existing_image'] ?? 'assets/img/eq-rode-wireless.jpg'));

        if ($code === '' || $name === '' || $shortDesc === '') {
            $errors[] = 'Kode alat, nama alat, dan deskripsi singkat wajib diisi.';
        }
        if (!in_array($cat, $categories, true)) {
            $errors[] = 'Kategori alat tidak valid.';
        }
        if ($maintUnits > $totalUnits) {
            $errors[] = 'Jumlah unit maintenance tidak boleh melebihi total unit.';
        }

        if (empty($errors) && isset($_FILES['image_file']) && ($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = handleFileUpload($_FILES['image_file'], UPLOAD_EQUIP_DIR, ['jpg', 'jpeg', 'png', 'webp']);
            if (!$up['ok']) {
                $errors[] = $up['error'];
            } else {
                $imagePath = $up['path'];
            }
        }

        if (empty($errors)) {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE equipment SET code=?, name=?, category=?, badge_label=?, short_desc=?, locker_location=?, total_units=?, maintenance_units=?, is_studio_only=?, kit_items=?, image=? WHERE id=?');
                $stmt->execute([$code, $name, $cat, $badge, $shortDesc, $locker, $totalUnits, $maintUnits, $isStudioOnly, $kitItems, $imagePath, $id]);
                addAuditLog($pdo, (int) $currentUser['id'], 'UPDATE_EQUIPMENT', 'equipment', $id, "Memperbarui data alat: {$name} ({$code}).");
                setFlash('success', "Data alat \"{$name}\" berhasil diperbarui.");
            } else {
                $stmt = $pdo->prepare('INSERT INTO equipment (code, name, category, badge_label, short_desc, locker_location, total_units, maintenance_units, is_studio_only, kit_items, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code, $name, $cat, $badge, $shortDesc, $locker, $totalUnits, $maintUnits, $isStudioOnly, $kitItems, $imagePath]);
                $newId = (int) $pdo->lastInsertId();
                addAuditLog($pdo, (int) $currentUser['id'], 'CREATE_EQUIPMENT', 'equipment', $newId, "Menambahkan alat baru: {$name} ({$code}).");
                setFlash('success', "Alat baru \"{$name}\" berhasil ditambahkan ke Vault.");
            }
            header('Location: ' . url('admin/equipment.php'));
            exit;
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $chk = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE equipment_id = ? AND status IN ('pending','disetujui','dipinjam','terlambat')");
        $chk->execute([$id]);
        if ((int) $chk->fetchColumn() > 0) {
            setFlash('error', 'Alat tidak dapat dihapus karena masih memiliki transaksi peminjaman aktif/pending.');
        } else {
            try {
                $pdo->prepare('DELETE FROM equipment WHERE id = ?')->execute([$id]);
                addAuditLog($pdo, (int) $currentUser['id'], 'DELETE_EQUIPMENT', 'equipment', $id, "Menghapus alat ID #{$id} dari Vault.");
                setFlash('success', 'Alat berhasil dihapus dari katalog.');
            } catch (PDOException $e) {
                setFlash('error', 'Alat memiliki riwayat transaksi historis dan tidak dapat dihapus permanen.');
            }
        }
        header('Location: ' . url('admin/equipment.php'));
        exit;
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$catFilter = trim((string) ($_GET['cat'] ?? 'all'));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;

$sql = 'SELECT * FROM equipment WHERE 1=1';
$params = [];
if ($catFilter !== 'all' && in_array($catFilter, $categories, true)) {
    $sql .= ' AND category = ?';
    $params[] = $catFilter;
}
if ($search !== '') {
    $sql .= ' AND (LOWER(name) LIKE LOWER(?) OR LOWER(code) LIKE LOWER(?) OR LOWER(short_desc) LIKE LOWER(?))';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allEquip = $stmt->fetchAll();

foreach ($allEquip as &$eq) {
    $eq['available_units'] = getCurrentAvailableUnits($pdo, $eq);
}
unset($eq);

$totalRows = count($allEquip);
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$equipList = array_slice($allEquip, ($page - 1) * $perPage, $perPage);

$pageTitle = 'Inventaris Vault — Admin MMTC Radio';
$adminHeaderTitle = 'Inventaris Vault';
$activeNav = 'equipment';
$layoutMode = 'admin';
include __DIR__ . '/../../includes/header.php';
?>

<div class="flex flex-col w-full text-on-surface px-margin pt-4 pb-8 gap-4">
    <div class="flex items-center justify-between flex-wrap gap-2">
        <div>
            <h2 class="font-headline-md text-headline-md font-bold text-on-surface">Master Inventaris Vault</h2>
            <p class="text-xs text-secondary">Kelola unit perangkat audio, jumlah stok, status maintenance, dan loker.</p>
        </div>
        <button type="button" onclick="openEquipForm()" class="h-10 px-4 rounded-xl bg-primary-container hover:bg-primary text-white text-xs font-bold flex items-center gap-1.5 shadow-sm">
            <span class="material-symbols-outlined text-[18px]">add</span>
            <span>Tambah Alat</span>
        </button>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-xs">
            <?php foreach ($errors as $err): ?><div>• <?= e($err) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="get" class="flex flex-col sm:flex-row gap-2">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari kode atau nama perangkat..."
               class="flex-1 h-10 px-3 rounded-xl bg-white border border-slate-200 text-xs">
        <select name="cat" onchange="this.form.submit()" class="h-10 px-3 rounded-xl bg-white border border-slate-200 text-xs font-semibold">
            <option value="all" <?= $catFilter === 'all' ? 'selected' : '' ?>>Semua Kategori</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= e($c) ?>" <?= $catFilter === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="h-10 px-4 rounded-xl bg-inverse-surface text-white text-xs font-bold">Filter</button>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <?php foreach ($equipList as $eq): ?>
        <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col justify-between gap-3 shadow-sm">
            <div class="flex gap-3">
                <img src="<?= e(url($eq['image'] ?: 'assets/img/eq-rode-wireless.jpg')) ?>" alt="<?= e($eq['name']) ?>" class="w-16 h-16 rounded-lg object-cover shrink-0 bg-slate-900">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-mono font-bold text-primary uppercase"><?= e($eq['code']) ?> • <?= e($eq['category']) ?></span>
                        <span class="text-[11px] font-bold tnum <?= $eq['available_units'] > 0 ? 'text-emerald-700' : 'text-rose-600' ?>">
                            <?= (int) $eq['available_units'] ?>/<?= (int) $eq['total_units'] ?> Siap
                        </span>
                    </div>
                    <h3 class="font-title-sm text-sm font-bold text-on-surface truncate"><?= e($eq['name']) ?></h3>
                    <p class="text-xs text-secondary truncate"><?= e($eq['short_desc']) ?></p>
                    <div class="text-[11px] text-secondary mt-1">
                        <?= e($eq['locker_location']) ?> • Maint: <strong><?= (int) $eq['maintenance_units'] ?></strong>
                        <?= (int) $eq['is_studio_only'] === 1 ? ' • <span class="text-indigo-600 font-bold">Unit Studio</span>' : '' ?>
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <a href="<?= e(url('modules/equipment/detail.php?id=' . (int) $eq['id'])) ?>" class="px-2.5 py-1.5 rounded-lg bg-slate-50 text-xs font-semibold text-secondary hover:text-on-surface">Pratinjau</a>
                <button type="button" onclick='openEquipForm(<?= json_encode($eq, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-on-surface">Ubah</button>
                <form method="post" onsubmit="return confirm('Hapus alat <?= e($eq['name']) ?>?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $eq['id'] ?>">
                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-xs font-semibold text-rose-700">Hapus</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="flex items-center justify-between pt-1">
        <span class="text-xs text-secondary">Halaman <?= $page ?> dari <?= $totalPages ?></span>
        <div class="flex gap-1.5">
            <?php if ($page > 1): ?>
                <a href="<?= e(url('admin/equipment.php?cat=' . urlencode($catFilter) . '&q=' . urlencode($search) . '&page=' . ($page - 1))) ?>" class="px-3 py-1.5 rounded-lg bg-surface-container text-xs font-bold">Prev</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a href="<?= e(url('admin/equipment.php?cat=' . urlencode($catFilter) . '&q=' . urlencode($search) . '&page=' . ($page + 1))) ?>" class="px-3 py-1.5 rounded-lg bg-primary-container text-xs font-bold text-white">Next</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Form Alat -->
<div id="equipFormModal" class="fixed inset-0 z-50 hidden opacity-0 pointer-events-none items-center justify-center p-4 bg-inverse-surface/80 backdrop-blur-sm">
    <form method="post" enctype="multipart/form-data" class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-2xl flex flex-col gap-3 max-h-[90vh] overflow-y-auto text-on-surface">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="eqFormId" value="0">
        <input type="hidden" name="existing_image" id="eqExistingImage" value="assets/img/eq-rode-wireless.jpg">

        <div class="flex items-center justify-between">
            <h3 id="eqFormHeading" class="text-base font-bold">Tambah Alat Baru</h3>
            <button type="button" onclick="SiRahmat.closeModal('equipFormModal')" class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">close</span></button>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="text-xs font-bold text-secondary">Kode SKU *</label>
                <input type="text" name="code" id="eqCode" required placeholder="EQ-MIC-04" class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-xs uppercase">
            </div>
            <div>
                <label class="text-xs font-bold text-secondary">Kategori *</label>
                <select name="category" id="eqCat" class="mt-1 w-full h-10 px-2 rounded-lg bg-slate-50 border border-slate-300 text-xs">
                    <?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div>
            <label class="text-xs font-bold text-secondary">Nama Perangkat *</label>
            <input type="text" name="name" id="eqName" required class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-xs">
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="text-xs font-bold text-secondary">Label Tag</label>
                <input type="text" name="badge_label" id="eqBadge" value="STUDIO" class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-xs uppercase">
            </div>
            <div>
                <label class="text-xs font-bold text-secondary">Lokasi Loker Vault</label>
                <input type="text" name="locker_location" id="eqLocker" value="Loker #01 (Teknik)" class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-xs">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="text-xs font-bold text-secondary">Total Unit *</label>
                <input type="number" name="total_units" id="eqTotal" min="1" value="1" required class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-xs">
            </div>
            <div>
                <label class="text-xs font-bold text-secondary">Unit Maintenance</label>
                <input type="number" name="maintenance_units" id="eqMaint" min="0" value="0" required class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-xs">
            </div>
        </div>
        <div>
            <label class="text-xs font-bold text-secondary">Deskripsi Singkat *</label>
            <input type="text" name="short_desc" id="eqDesc" required class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-xs">
        </div>
        <div>
            <label class="text-xs font-bold text-secondary">Kelengkapan Paket (1 item per baris)</label>
            <textarea name="kit_items" id="eqKit" rows="3" class="mt-1 w-full p-2.5 rounded-lg bg-slate-50 border border-slate-300 text-xs"></textarea>
        </div>
        <div>
            <label class="text-xs font-bold text-secondary">Foto Alat (Opsional JPG/PNG)</label>
            <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp" class="mt-1 w-full text-xs">
        </div>
        <label class="flex items-center gap-2 text-xs font-semibold">
            <input type="checkbox" name="is_studio_only" id="eqStudio" class="accent-primary">
            <span>Unit Khusus Studio (Diprioritaskan di dalam ruang siaran)</span>
        </label>
        <button type="submit" class="w-full h-11 rounded-xl bg-primary-container hover:bg-primary text-white text-xs font-bold">Simpan Data Perangkat</button>
    </form>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
function openEquipForm(row) {
    if (row) {
        document.getElementById('eqFormHeading').textContent = 'Edit Perangkat Vault';
        document.getElementById('eqFormId').value = row.id;
        document.getElementById('eqCode').value = row.code;
        document.getElementById('eqName').value = row.name;
        document.getElementById('eqCat').value = row.category;
        document.getElementById('eqBadge').value = row.badge_label;
        document.getElementById('eqLocker').value = row.locker_location;
        document.getElementById('eqTotal').value = row.total_units;
        document.getElementById('eqMaint').value = row.maintenance_units;
        document.getElementById('eqDesc').value = row.short_desc;
        document.getElementById('eqKit').value = row.kit_items || '';
        document.getElementById('eqExistingImage').value = row.image || 'assets/img/eq-rode-wireless.jpg';
        document.getElementById('eqStudio').checked = Number(row.is_studio_only) === 1;
    } else {
        document.getElementById('eqFormHeading').textContent = 'Tambah Alat Baru';
        document.getElementById('eqFormId').value = 0;
        document.getElementById('eqCode').value = '';
        document.getElementById('eqName').value = '';
        document.getElementById('eqBadge').value = 'STUDIO';
        document.getElementById('eqLocker').value = 'Loker #01 (Teknik)';
        document.getElementById('eqTotal').value = 1;
        document.getElementById('eqMaint').value = 0;
        document.getElementById('eqDesc').value = '';
        document.getElementById('eqKit').value = '';
        document.getElementById('eqExistingImage').value = 'assets/img/eq-rode-wireless.jpg';
        document.getElementById('eqStudio').checked = false;
    }
    SiRahmat.openModal('equipFormModal');
}
</script>
HTML;
include __DIR__ . '/../../includes/footer.php';
?>

