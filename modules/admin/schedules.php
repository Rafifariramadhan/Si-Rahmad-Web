<?php
if (!defined('ADMIN_ROUTER_ENTRY')) {
    http_response_code(403);
    exit('Akses langsung ditolak. Gunakan portal /admin/.');
}
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireRole('admin');
$pdo = getDB();

$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$statuses = ['on_air', 'terjadwal', 'selesai'];
$errors = [];

// Handle POST CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = trim((string) ($_POST['action'] ?? ''));

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['program_title'] ?? ''));
        $host = trim((string) ($_POST['host_name'] ?? ''));
        $genre = trim((string) ($_POST['genre'] ?? ''));
        $day = trim((string) ($_POST['day_of_week'] ?? 'Senin'));
        $startTime = trim((string) ($_POST['start_time'] ?? '08:00'));
        $endTime = trim((string) ($_POST['end_time'] ?? '10:00'));
        $studio = trim((string) ($_POST['studio_room'] ?? 'Studio Utama 107.7 FM'));
        $status = trim((string) ($_POST['status'] ?? 'terjadwal'));
        $isPriority = isset($_POST['is_priority_event']) ? 1 : 0;
        $desc = trim((string) ($_POST['description'] ?? ''));
        $thumb = trim((string) ($_POST['thumbnail'] ?? 'assets/img/prog-morning-vibes.jpg'));

        if ($title === '' || $host === '' || $genre === '') {
            $errors[] = 'Judul program, nama penyiar, dan genre wajib diisi.';
        }
        if (!in_array($day, $days, true)) {
            $errors[] = 'Hari siaran tidak valid.';
        }
        if (!in_array($status, $statuses, true)) {
            $errors[] = 'Status siaran tidak valid.';
        }
        if (strtotime($endTime) <= strtotime($startTime)) {
            $errors[] = 'Jam selesai siaran harus lebih akhir dari jam mulai.';
        }

        if (empty($errors)) {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE broadcast_schedules SET program_title=?, host_name=?, genre=?, day_of_week=?, start_time=?, end_time=?, studio_room=?, status=?, is_priority_event=?, thumbnail=?, description=? WHERE id=?');
                $stmt->execute([$title, $host, $genre, $day, $startTime, $endTime, $studio, $status, $isPriority, $thumb, $desc, $id]);
                addAuditLog($pdo, (int) $currentUser['id'], 'UPDATE_SCHEDULE', 'schedule', $id, "Memperbarui jadwal siaran: {$title} ({$day}).");
                setFlash('success', "Jadwal siaran \"{$title}\" berhasil diperbarui.");
            } else {
                $stmt = $pdo->prepare('INSERT INTO broadcast_schedules (program_title, host_name, genre, day_of_week, start_time, end_time, studio_room, status, is_priority_event, thumbnail, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$title, $host, $genre, $day, $startTime, $endTime, $studio, $status, $isPriority, $thumb, $desc]);
                $newId = (int) $pdo->lastInsertId();
                addAuditLog($pdo, (int) $currentUser['id'], 'CREATE_SCHEDULE', 'schedule', $newId, "Menambahkan jadwal siaran: {$title} ({$day}).");
                setFlash('success', "Jadwal siaran baru \"{$title}\" berhasil ditambahkan.");
            }
            header('Location: ' . url('admin/schedules.php'));
            exit;
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM broadcast_schedules WHERE id = ?')->execute([$id]);
        addAuditLog($pdo, (int) $currentUser['id'], 'DELETE_SCHEDULE', 'schedule', $id, "Menghapus jadwal siaran ID #{$id}.");
        setFlash('success', 'Jadwal siaran berhasil dihapus.');
        header('Location: ' . url('admin/schedules.php'));
        exit;
    } elseif ($action === 'toggle_onair') {
        $id = (int) ($_POST['id'] ?? 0);
        $targetStatus = trim((string) ($_POST['target_status'] ?? 'on_air'));
        if (in_array($targetStatus, $statuses, true)) {
            $pdo->prepare('UPDATE broadcast_schedules SET status = ? WHERE id = ?')->execute([$targetStatus, $id]);
            addAuditLog($pdo, (int) $currentUser['id'], 'STATUS_SCHEDULE', 'schedule', $id, "Mengubah status jadwal #{$id} menjadi {$targetStatus}.");
            setFlash('success', 'Status siaran berhasil diperbarui.');
        }
        header('Location: ' . url('admin/schedules.php'));
        exit;
    }
}

$filterDay = trim((string) ($_GET['day'] ?? 'all'));
$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;

$sql = 'SELECT * FROM broadcast_schedules WHERE 1=1';
$params = [];
if ($filterDay !== 'all' && in_array($filterDay, $days, true)) {
    $sql .= ' AND day_of_week = ?';
    $params[] = $filterDay;
}
if ($search !== '') {
    $sql .= ' AND (LOWER(program_title) LIKE LOWER(?) OR LOWER(host_name) LIKE LOWER(?) OR LOWER(genre) LIKE LOWER(?))';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
$sql .= " ORDER BY CASE day_of_week WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 ELSE 8 END, start_time ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allRows = $stmt->fetchAll();

$totalRows = count($allRows);
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$rows = array_slice($allRows, ($page - 1) * $perPage, $perPage);

$pageTitle = 'Kelola Jadwal On-Air — Admin MMTC Radio';
$adminHeaderTitle = 'Jadwal On-Air';
$activeNav = 'schedules';
$layoutMode = 'admin';
include __DIR__ . '/../../includes/header.php';
?>

<div class="flex flex-col w-full text-on-surface px-margin pt-4 pb-8 gap-4">
    <div class="flex items-center justify-between flex-wrap gap-2">
        <div>
            <h2 class="font-headline-md text-headline-md font-bold text-on-surface">Manajemen Jadwal Siaran</h2>
            <p class="text-xs text-secondary">Kelola status Live ON-AIR, acara reguler, dan agenda prioritas studio.</p>
        </div>
        <button type="button" onclick="openScheduleForm()" class="h-10 px-4 rounded-xl bg-primary-container hover:bg-primary text-white text-xs font-bold flex items-center gap-1.5 shadow-sm">
            <span class="material-symbols-outlined text-[18px]">add</span>
            <span>Tambah Jadwal</span>
        </button>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-xs">
            <?php foreach ($errors as $err): ?><div>• <?= e($err) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Search & Filter Hari -->
    <form method="get" class="flex flex-col sm:flex-row gap-2">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama program, penyiar, atau genre..."
               class="flex-1 h-10 px-3 rounded-xl bg-white border border-slate-200 text-xs">
        <select name="day" onchange="this.form.submit()" class="h-10 px-3 rounded-xl bg-white border border-slate-200 text-xs font-semibold">
            <option value="all" <?= $filterDay === 'all' ? 'selected' : '' ?>>Semua Hari</option>
            <?php foreach ($days as $d): ?>
                <option value="<?= e($d) ?>" <?= $filterDay === $d ? 'selected' : '' ?>><?= e($d) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="h-10 px-4 rounded-xl bg-inverse-surface text-white text-xs font-bold">Filter</button>
    </form>

    <!-- Daftar Jadwal -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <?php foreach ($rows as $r):
            $isLive = ($r['status'] === 'on_air');
        ?>
        <div class="bg-white rounded-xl border <?= $isLive ? 'border-primary-container/50 shadow-md' : 'border-slate-200' ?> p-4 flex flex-col justify-between gap-3">
            <div class="flex items-start gap-3">
                <img src="<?= e(url($r['thumbnail'] ?: 'assets/img/prog-morning-vibes.jpg')) ?>" alt="" class="w-14 h-14 rounded-lg object-cover shrink-0">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-title-sm text-sm font-bold text-on-surface truncate"><?= e($r['program_title']) ?></h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0 <?= $isLive ? 'bg-primary-container text-white' : ($r['status'] === 'selesai' ? 'bg-slate-200 text-slate-600' : 'bg-amber-100 text-amber-800') ?>">
                            <?= e($r['status'] === 'on_air' ? 'ON AIR' : strtoupper($r['status'])) ?>
                        </span>
                    </div>
                    <p class="text-xs text-secondary truncate"><?= e($r['host_name']) ?> • <?= e($r['genre']) ?></p>
                    <div class="text-[11px] font-semibold text-on-surface mt-1 tnum">
                        <?= e($r['day_of_week']) ?>, <?= e(substr($r['start_time'], 0, 5)) ?> - <?= e(substr($r['end_time'], 0, 5)) ?> WIB • <?= e($r['studio_room']) ?>
                    </div>
                    <?php if ((int) $r['is_priority_event'] === 1): ?>
                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-amber-500/15 text-amber-800 text-[10px] font-bold">Prioritas Bentrok Vault</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                <form method="post" class="inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="toggle_onair">
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <input type="hidden" name="target_status" value="<?= $isLive ? 'terjadwal' : 'on_air' ?>">
                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold <?= $isLive ? 'bg-slate-200 text-slate-800' : 'bg-primary-container/15 text-primary' ?>">
                        <?= $isLive ? 'Matikan ON-AIR' : 'Set LIVE ON-AIR' ?>
                    </button>
                </form>

                <div class="flex items-center gap-1.5">
                    <button type="button" onclick='openScheduleForm(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-on-surface">
                        Ubah
                    </button>
                    <form method="post" onsubmit="return confirm('Hapus jadwal siaran ini?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-xs font-semibold text-rose-700">
                            Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="flex items-center justify-between pt-1">
        <span class="text-xs text-secondary">Halaman <?= $page ?> dari <?= $totalPages ?></span>
        <div class="flex gap-1.5">
            <?php if ($page > 1): ?>
                <a href="<?= e(url('admin/schedules.php?day=' . urlencode($filterDay) . '&q=' . urlencode($search) . '&page=' . ($page - 1))) ?>" class="px-3 py-1.5 rounded-lg bg-surface-container text-xs font-bold">Prev</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a href="<?= e(url('admin/schedules.php?day=' . urlencode($filterDay) . '&q=' . urlencode($search) . '&page=' . ($page + 1))) ?>" class="px-3 py-1.5 rounded-lg bg-primary-container text-xs font-bold text-white">Next</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Form Jadwal Siaran -->
<div id="scheduleFormModal" class="fixed inset-0 z-50 hidden opacity-0 pointer-events-none items-center justify-center p-4 bg-inverse-surface/80 backdrop-blur-sm">
    <form method="post" class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-2xl flex flex-col gap-3 max-h-[90vh] overflow-y-auto text-on-surface">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="schFormId" value="0">
        <div class="flex items-center justify-between">
            <h3 id="schFormHeading" class="text-base font-bold">Tambah Jadwal Siaran</h3>
            <button type="button" onclick="SiRahmat.closeModal('scheduleFormModal')" class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">close</span></button>
        </div>
        <div>
            <label class="text-xs font-bold text-secondary">Judul Program *</label>
            <input type="text" name="program_title" id="schTitle" required class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-xs">
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="text-xs font-bold text-secondary">Penyiar / Host *</label>
                <input type="text" name="host_name" id="schHost" required class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-xs">
            </div>
            <div>
                <label class="text-xs font-bold text-secondary">Genre / Format *</label>
                <input type="text" name="genre" id="schGenre" required class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-xs">
            </div>
        </div>
        <div class="grid grid-cols-3 gap-2">
            <div>
                <label class="text-xs font-bold text-secondary">Hari</label>
                <select name="day_of_week" id="schDay" class="mt-1 w-full h-10 px-2 rounded-lg bg-slate-50 border border-slate-300 text-xs">
                    <?php foreach ($days as $d): ?><option value="<?= e($d) ?>"><?= e($d) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="text-xs font-bold text-secondary">Jam Mulai</label>
                <input type="time" name="start_time" id="schStart" value="08:00" required class="mt-1 w-full h-10 px-2 rounded-lg bg-slate-50 border border-slate-300 text-xs">
            </div>
            <div>
                <label class="text-xs font-bold text-secondary">Jam Selesai</label>
                <input type="time" name="end_time" id="schEnd" value="10:00" required class="mt-1 w-full h-10 px-2 rounded-lg bg-slate-50 border border-slate-300 text-xs">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="text-xs font-bold text-secondary">Studio</label>
                <input type="text" name="studio_room" id="schStudio" value="Studio Utama 107.7 FM" class="mt-1 w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-300 text-xs">
            </div>
            <div>
                <label class="text-xs font-bold text-secondary">Status</label>
                <select name="status" id="schStatus" class="mt-1 w-full h-10 px-2 rounded-lg bg-slate-50 border border-slate-300 text-xs">
                    <option value="terjadwal">Terjadwal</option>
                    <option value="on_air">LIVE ON-AIR</option>
                    <option value="selesai">Selesai</option>
                </select>
            </div>
        </div>
        <div>
            <label class="text-xs font-bold text-secondary">Thumbnail Poster</label>
            <select name="thumbnail" id="schThumb" class="mt-1 w-full h-10 px-2 rounded-lg bg-slate-50 border border-slate-300 text-xs">
                <option value="assets/img/prog-morning-vibes.jpg">Studio Morning Vibes</option>
                <option value="assets/img/prog-campus-beat.jpg">Turntable Campus Beat</option>
                <option value="assets/img/prog-ruang-diskusi.jpg">Talkshow Ruang Diskusi</option>
                <option value="assets/img/prog-senja-indie.jpg">Akustik Senja Indie</option>
            </select>
        </div>
        <div>
            <label class="text-xs font-bold text-secondary">Deskripsi Program</label>
            <textarea name="description" id="schDesc" rows="2" class="mt-1 w-full p-2.5 rounded-lg bg-slate-50 border border-slate-300 text-xs"></textarea>
        </div>
        <label class="flex items-center gap-2 text-xs font-semibold">
            <input type="checkbox" name="is_priority_event" id="schPrio" class="accent-primary">
            <span>Tandai sebagai Siaran Prioritas (picu deteksi bentrok di Dispatch)</span>
        </label>
        <button type="submit" class="w-full h-11 rounded-xl bg-primary-container hover:bg-primary text-white text-xs font-bold">Simpan Jadwal Siaran</button>
    </form>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
function openScheduleForm(row) {
    if (row) {
        document.getElementById('schFormHeading').textContent = 'Edit Jadwal Siaran';
        document.getElementById('schFormId').value = row.id;
        document.getElementById('schTitle').value = row.program_title;
        document.getElementById('schHost').value = row.host_name;
        document.getElementById('schGenre').value = row.genre;
        document.getElementById('schDay').value = row.day_of_week;
        document.getElementById('schStart').value = String(row.start_time).slice(0, 5);
        document.getElementById('schEnd').value = String(row.end_time).slice(0, 5);
        document.getElementById('schStudio').value = row.studio_room;
        document.getElementById('schStatus').value = row.status;
        document.getElementById('schThumb').value = row.thumbnail || 'assets/img/prog-morning-vibes.jpg';
        document.getElementById('schDesc').value = row.description || '';
        document.getElementById('schPrio').checked = Number(row.is_priority_event) === 1;
    } else {
        document.getElementById('schFormHeading').textContent = 'Tambah Jadwal Siaran';
        document.getElementById('schFormId').value = 0;
        document.getElementById('schTitle').value = '';
        document.getElementById('schHost').value = '';
        document.getElementById('schGenre').value = '';
        document.getElementById('schDay').value = 'Senin';
        document.getElementById('schStart').value = '09:00';
        document.getElementById('schEnd').value = '11:00';
        document.getElementById('schStudio').value = 'Studio Utama 107.7 FM';
        document.getElementById('schStatus').value = 'terjadwal';
        document.getElementById('schDesc').value = '';
        document.getElementById('schPrio').checked = false;
    }
    SiRahmat.openModal('scheduleFormModal');
}
</script>
HTML;
include __DIR__ . '/../../includes/footer.php';
?>

