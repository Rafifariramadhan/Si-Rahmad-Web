<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireLogin();
$pdo = getDB();

$equipmentId = (int) ($_GET['id'] ?? $_POST['equipment_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM equipment WHERE id = ? LIMIT 1');
$stmt->execute([$equipmentId]);
$equipment = $stmt->fetch();

if (!$equipment) {
    setFlash('error', 'Peralatan yang diminta tidak ditemukan.');
    header('Location: ' . url('modules/equipment/index.php'));
    exit;
}

$currentAvail = getCurrentAvailableUnits($pdo, $equipment);
$usableUnits = max(0, (int) $equipment['total_units'] - (int) $equipment['maintenance_units']);
$errors = [];

// Nilai default form
$defaultDate = date('Y-m-d');
$form = [
    'quantity' => 1,
    'start_date' => $defaultDate,
    'start_time' => '13:00',
    'end_date' => $defaultDate,
    'end_time' => '17:00',
    'purpose' => 'Tugas Praktik Mata Kuliah',
    'notes' => '',
];

// Proses Pengajuan Form Langsung (FR-05)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    if ($currentUser['role'] !== 'mahasiswa') {
        $errors[] = 'Pengajuan peminjaman hanya dapat dilakukan menggunakan akun Mahasiswa.';
    }

    $form['quantity'] = (int) ($_POST['quantity'] ?? 1);
    $form['start_date'] = trim((string) ($_POST['start_date'] ?? $defaultDate));
    $form['start_time'] = trim((string) ($_POST['start_time'] ?? '13:00'));
    $form['end_date'] = trim((string) ($_POST['end_date'] ?? $defaultDate));
    $form['end_time'] = trim((string) ($_POST['end_time'] ?? '17:00'));
    $form['purpose'] = trim((string) ($_POST['purpose'] ?? ''));
    $form['notes'] = trim((string) ($_POST['notes'] ?? ''));

    $startDatetime = $form['start_date'] . ' ' . $form['start_time'] . ':00';
    $endDatetime = $form['end_date'] . ' ' . $form['end_time'] . ':00';

    $validation = validateLoanInput($pdo, [
        'equipment_id' => $equipmentId,
        'quantity' => $form['quantity'],
        'start_datetime' => $startDatetime,
        'end_datetime' => $endDatetime,
        'purpose' => $form['purpose'],
        'notes' => $form['notes'],
    ]);

    if (!$validation['valid']) {
        $errors = array_merge($errors, $validation['errors']);
    }

    // Validasi opsional upload surat pengantar
    $attachmentPath = null;
    if (empty($errors) && isset($_FILES['attachment']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadRes = handleFileUpload($_FILES['attachment'], UPLOAD_ATTACH_DIR, ['pdf', 'jpg', 'jpeg', 'png']);
        if (!$uploadRes['ok']) {
            $errors[] = $uploadRes['error'];
        } else {
            $attachmentPath = $uploadRes['path'];
        }
    }

    if (empty($errors)) {
        $ticketCode = generateTicketCode($pdo);
        $ins = $pdo->prepare("
            INSERT INTO loans (ticket_code, user_id, equipment_id, quantity, start_datetime, end_datetime, purpose, notes, attachment_path, status, source)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'form')
        ");
        $ins->execute([
            $ticketCode,
            (int) $currentUser['id'],
            $equipmentId,
            $form['quantity'],
            $validation['start_datetime'],
            $validation['end_datetime'],
            $form['purpose'],
            $form['notes'],
            $attachmentPath,
        ]);
        $loanId = (int) $pdo->lastInsertId();

        addNotification(
            $pdo,
            (int) $currentUser['id'],
            $loanId,
            'Pengajuan Tiket #' . $ticketCode . ' Terkirim',
            "Pengajuan pinjam {$form['quantity']} unit {$equipment['name']} menunggu persetujuan Staf Teknik.",
            'info'
        );

        // Notifikasi ke seluruh admin aktif
        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1")->fetchAll();
        foreach ($admins as $adm) {
            addNotification(
                $pdo,
                (int) $adm['id'],
                $loanId,
                'Pengajuan Pinjam Baru #' . $ticketCode,
                "{$currentUser['nama']} mengajukan {$form['quantity']} unit {$equipment['name']}.",
                'info'
            );
        }

        addAuditLog($pdo, (int) $currentUser['id'], 'CREATE_LOAN_FORM', 'loan', $loanId, "Mengajukan tiket #{$ticketCode} ({$equipment['name']} x{$form['quantity']}).");

        setFlash('success', "Tiket peminjaman #{$ticketCode} berhasil diajukan dan masuk ke antrean Divisi Teknik!");
        header('Location: ' . url('modules/loans/index.php'));
        exit;
    }
}

// Hitung ringkasan ketersediaan 5 hari ke depan untuk mini kalender
$calendarDays = [];
for ($i = 0; $i < 5; $i++) {
    $d = date('Y-m-d', strtotime("+{$i} day"));
    $slotsOpen = 0;
    foreach ([['08:00', '12:00'], ['13:00', '17:00'], ['17:00', '21:00']] as $pair) {
        if (getAvailableUnitsForRange($pdo, $equipmentId, "{$d} {$pair[0]}:00", "{$d} {$pair[1]}:00") > 0) {
            $slotsOpen++;
        }
    }
    $calendarDays[] = [
        'date' => $d,
        'day_name' => hariIndonesia($d),
        'label' => formatTanggalIndo($d, false),
        'slots_open' => $slotsOpen,
    ];
}

$kitItems = array_filter(array_map('trim', explode("\n", (string) $equipment['kit_items'])));

$pageTitle = e($equipment['name']) . ' — Detail & Pengajuan Pinjam';
$activeNav = 'vault';
$layoutMode = 'student';
include __DIR__ . '/../../includes/header.php';
?>

<div class="flex flex-col w-full text-inverse-on-surface">
    <!-- 1. FULL-BLEED VISUAL HERO HEADER -->
    <div class="relative w-full h-72 sm:h-80 bg-[#0b0e14] overflow-hidden">
        <img class="w-full h-full object-cover object-center" alt="<?= e($equipment['name']) ?>" src="<?= e(url($equipment['image'] ?: 'assets/img/eq-rode-wireless.jpg')) ?>"/>
        <div class="absolute inset-0 bg-gradient-to-b from-[#000000]/70 via-transparent to-[#000000]"></div>

        <!-- Floating Top Bar Action Buttons -->
        <div class="absolute top-4 left-0 right-0 px-margin flex items-center justify-between z-10">
            <a href="<?= e(url('modules/equipment/index.php')) ?>"
               class="w-9 h-9 rounded-full bg-[#000000]/65 backdrop-blur-md border border-white/10 flex items-center justify-center text-white active:scale-95 transition-transform shadow-lg" aria-label="Kembali">
                <span class="material-symbols-outlined text-[20px]">arrow_back</span>
            </a>
            <div class="flex items-center gap-space-xs">
                <button type="button" onclick="SiRahmat.showToast('Alat ditandai ke daftar favorit Anda.')"
                        class="w-9 h-9 rounded-full bg-[#000000]/65 backdrop-blur-md border border-white/10 flex items-center justify-center text-white active:scale-95 transition-transform shadow-lg" aria-label="Favorit">
                    <span class="material-symbols-outlined text-[20px]">bookmark</span>
                </button>
                <button type="button" onclick="copyShareUrl()"
                        class="w-9 h-9 rounded-full bg-[#000000]/65 backdrop-blur-md border border-white/10 flex items-center justify-center text-white active:scale-95 transition-transform shadow-lg" aria-label="Bagikan">
                    <span class="material-symbols-outlined text-[20px]">share</span>
                </button>
            </div>
        </div>

        <!-- Product Meta Overlay Details -->
        <div class="absolute bottom-3 left-0 right-0 px-margin z-10 flex flex-col gap-1.5">
            <div class="flex items-center gap-space-sm flex-wrap">
                <span class="px-2.5 py-0.5 rounded-full bg-[#233144]/85 backdrop-blur-md text-secondary-fixed text-label-md font-label-md tracking-wider uppercase">
                    <?= e($equipment['category']) ?>
                </span>
                <?php if ($currentAvail > 0): ?>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-950/80 text-emerald-400 text-label-md font-label-md tracking-wider uppercase flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <?= (int) $equipment['is_studio_only'] === 1 ? 'Unit Studio' : 'Tersedia' ?>
                    </span>
                <?php else: ?>
                    <span class="px-2.5 py-0.5 rounded-full bg-rose-950/85 text-rose-300 text-label-md font-label-md tracking-wider uppercase flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                        Sedang Terpakai
                    </span>
                <?php endif; ?>
            </div>
            <div class="flex items-baseline justify-between gap-space-sm flex-wrap">
                <h1 class="text-headline-lg-mobile font-headline-lg-mobile text-white tracking-tight drop-shadow-md font-bold">
                    <?= e($equipment['name']) ?>
                </h1>
                <span class="text-label-numeric font-label-numeric text-secondary-fixed-dim whitespace-nowrap tnum">
                    <?= $currentAvail ?> dari <?= (int) $equipment['total_units'] ?> Unit Siap
                </span>
            </div>
        </div>
    </div>

    <!-- MAIN SCROLLABLE CONTENT BODY -->
    <div class="flex flex-col gap-space-lg px-margin pb-36 pt-2">
        <?php if (!empty($errors)): ?>
            <div class="p-3.5 rounded-xl bg-rose-950/75 border border-rose-500/40 text-rose-200 text-xs flex flex-col gap-1">
                <div class="font-bold text-rose-300 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px]">error</span>
                    <span>Pengajuan Tidak Dapat Diproses:</span>
                </div>
                <?php foreach ($errors as $err): ?>
                    <p>• <?= e($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- 2. QUICK SPEC MATRIX & VAULT KIT DETAILS -->
        <div class="flex flex-col gap-space-md">
            <div class="grid grid-cols-3 gap-space-sm">
                <?php for ($s = 1; $s <= 3; $s++):
                    $icons = [1 => 'wifi_tethering', 2 => 'battery_charging_full', 3 => 'graphic_eq'];
                ?>
                <div class="flex flex-col items-center justify-center text-center p-3 rounded-xl bg-inverse-surface/60 border border-white/[0.06] shadow-sm">
                    <span class="material-symbols-outlined text-primary-container text-[22px] mb-1"><?= $icons[$s] ?></span>
                    <span class="text-label-md font-label-md text-secondary-fixed-dim uppercase"><?= e($equipment["spec_{$s}_label"] ?: 'Spek ' . $s) ?></span>
                    <span class="text-title-sm font-title-sm text-white mt-0.5 font-bold"><?= e($equipment["spec_{$s}_value"] ?: '-') ?></span>
                    <span class="text-body-sm font-body-sm text-secondary-fixed-dim"><?= e($equipment["spec_{$s}_sub"] ?: '') ?></span>
                </div>
                <?php endfor; ?>
            </div>

            <!-- Included Accessories Kit List -->
            <div class="p-space-lg rounded-xl bg-inverse-surface/40 border border-white/[0.08] flex flex-col gap-space-sm shadow-sm">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <span class="text-label-lg font-label-lg text-white flex items-center gap-1.5 font-bold">
                        <span class="material-symbols-outlined text-primary-container text-[18px]">inventory_2</span>
                        Kelengkapan Paket (<?= e($equipment['code']) ?>)
                    </span>
                    <span class="text-label-md font-label-md text-secondary-fixed-dim uppercase bg-surface-container-high/20 px-2 py-0.5 rounded">
                        <?= e($equipment['locker_location']) ?>
                    </span>
                </div>
                <?php if (!empty($kitItems)): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-1">
                    <?php foreach ($kitItems as $kit): ?>
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span>
                        <span class="text-body-sm font-body-sm text-inverse-on-surface"><?= e($kit) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="mt-2 p-2.5 rounded-lg bg-tertiary-container/20 border border-amber-500/20 flex items-start gap-2">
                    <span class="material-symbols-outlined text-tertiary-fixed text-[18px] shrink-0 mt-0.5">info</span>
                    <p class="text-body-sm font-body-sm text-tertiary-fixed leading-tight">
                        Maksimal masa peminjaman <strong>3 hari kerja</strong> (jam layanan Vault 08:00–21:00 WIB). Wajib mencantumkan izin/nama dosen mata kuliah.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. INTERACTIVE SLOT AVAILABILITY MATRIX / MINI CALENDAR -->
        <div class="flex flex-col gap-space-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-title-sm font-title-sm text-white flex items-center gap-1.5 font-bold">
                    <span class="material-symbols-outlined text-primary-container text-[18px]">calendar_month</span>
                    Ketersediaan Slot Waktu
                </h2>
                <span class="text-label-md font-label-md text-emerald-400">Real-time Database Vault</span>
            </div>

            <!-- Horizontal Date Selector -->
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1" id="slotDateSelector">
                <?php foreach ($calendarDays as $idx => $cd):
                    $isSel = ($cd['date'] === $form['start_date']);
                    $btnCls = $isSel
                        ? 'bg-primary-container text-white shadow-[0_0_12px_rgba(225,29,72,0.4)]'
                        : 'bg-inverse-surface/60 text-secondary-fixed-dim hover:text-white border border-white/[0.06]';
                    $badgeCls = $cd['slots_open'] === 0
                        ? 'bg-rose-950/80 text-rose-300'
                        : ($isSel ? 'bg-white/20 text-white' : 'bg-emerald-950/60 text-emerald-400');
                ?>
                <button type="button" data-slot-date="<?= e($cd['date']) ?>" onclick="loadDaySlots('<?= e($cd['date']) ?>', this)"
                        class="flex flex-col items-center min-w-[78px] py-2.5 px-2 rounded-xl transition-all shrink-0 <?= $btnCls ?>">
                    <span class="text-label-md font-label-md uppercase opacity-80"><?= e($cd['day_name']) ?></span>
                    <span class="text-title-sm font-title-sm my-0.5 font-bold"><?= e($cd['label']) ?></span>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded <?= $badgeCls ?>">
                        <?= $cd['slots_open'] > 0 ? $cd['slots_open'] . ' Slot' : 'Penuh' ?>
                    </span>
                </button>
                <?php endforeach; ?>
            </div>

            <!-- Time Slot Density Matrix Bar -->
            <div class="p-3 rounded-xl bg-inverse-surface/40 border border-white/[0.08] flex flex-col gap-2 mt-1">
                <div class="flex items-center justify-between text-body-sm font-body-sm">
                    <span class="text-secondary-fixed" id="slotStatusHeading">Status Slot Tanggal Dipilih</span>
                    <span class="text-emerald-400 font-semibold" id="slotStatusSummary">Klik blok jam untuk isi otomatis</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-center" id="slotMatrixGrid">
                    <div class="py-2 px-1 rounded bg-white/5 text-xs text-secondary-fixed-dim">Memuat slot...</div>
                </div>
            </div>
        </div>

        <!-- 4. DIRECT BOOKING FORM SECTION (FR-05 VALIDASI INSTAN) -->
        <form id="directBookingForm" method="post" action="<?= e(url('modules/equipment/detail.php?id=' . $equipmentId)) ?>" enctype="multipart/form-data"
              class="p-space-lg rounded-2xl bg-[#101521] border border-white/10 shadow-xl flex flex-col gap-space-md">
            <?= csrfField() ?>
            <input type="hidden" name="equipment_id" value="<?= $equipmentId ?>">

            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-primary-container/20 flex items-center justify-center text-primary-container">
                        <span class="material-symbols-outlined text-[20px]">assignment_turned_in</span>
                    </div>
                    <div>
                        <h2 class="text-title-sm font-title-sm text-white font-bold">Formulir Pengajuan Instan</h2>
                        <p class="text-body-sm font-body-sm text-secondary-fixed-dim">Terverifikasi otomatis akun mahasiswa aktif</p>
                    </div>
                </div>
            </div>

            <!-- Applicant Identity Autofill Card -->
            <div class="grid grid-cols-2 gap-space-sm p-3 rounded-xl bg-white/[0.04] border border-white/[0.06]">
                <div>
                    <span class="text-label-md font-label-md text-secondary-fixed-dim uppercase block">Peminjam</span>
                    <span class="text-body-md font-body-md text-white font-semibold"><?= e($currentUser['nama']) ?></span>
                </div>
                <div>
                    <span class="text-label-md font-label-md text-secondary-fixed-dim uppercase block">NIM / ID</span>
                    <span class="text-label-numeric font-label-numeric text-secondary-fixed"><?= e($currentUser['nim'] ?: $currentUser['username']) ?></span>
                </div>
            </div>

            <!-- Unit Stepper Counter -->
            <div class="flex items-center justify-between p-3 rounded-xl bg-white/[0.04] border border-white/[0.06]">
                <div class="flex flex-col">
                    <label class="text-body-md font-body-md text-white font-semibold" for="qtyInput">Jumlah Unit</label>
                    <span class="text-body-sm font-body-sm text-secondary-fixed-dim">Maksimal <?= max(1, $usableUnits) ?> unit operasional Vault</span>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" id="btn-minus" class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center active:scale-95 transition-all">
                        <span class="material-symbols-outlined text-[18px]">remove</span>
                    </button>
                    <input type="hidden" name="quantity" id="qtyInput" value="<?= (int) $form['quantity'] ?>">
                    <span class="text-title-sm font-title-sm text-white w-6 text-center font-bold tnum" id="unit-count"><?= (int) $form['quantity'] ?></span>
                    <button type="button" id="btn-plus" class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center active:scale-95 transition-all">
                        <span class="material-symbols-outlined text-[18px]">add</span>
                    </button>
                </div>
            </div>

            <!-- Start & End Date/Time -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-xl bg-white/[0.04] border border-white/[0.06]">
                <div class="flex flex-col gap-1.5">
                    <label class="text-[11px] uppercase font-bold text-emerald-400">Mulai Ambil (Tanggal &amp; Jam)</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="date" name="start_date" id="startDateInput" value="<?= e($form['start_date']) ?>" required
                               class="h-10 px-2.5 rounded-lg bg-[#161d2b] border border-white/10 text-white text-xs focus:outline-none focus:border-primary-container">
                        <input type="time" name="start_time" id="startTimeInput" value="<?= e($form['start_time']) ?>" required
                               class="h-10 px-2.5 rounded-lg bg-[#161d2b] border border-white/10 text-white text-xs focus:outline-none focus:border-primary-container">
                    </div>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label class="text-[11px] uppercase font-bold text-amber-400">Batas Kembali (Tanggal &amp; Jam)</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="date" name="end_date" id="endDateInput" value="<?= e($form['end_date']) ?>" required
                               class="h-10 px-2.5 rounded-lg bg-[#161d2b] border border-white/10 text-white text-xs focus:outline-none focus:border-primary-container">
                        <input type="time" name="end_time" id="endTimeInput" value="<?= e($form['end_time']) ?>" required
                               class="h-10 px-2.5 rounded-lg bg-[#161d2b] border border-white/10 text-white text-xs focus:outline-none focus:border-primary-container">
                    </div>
                </div>
            </div>

            <!-- Purpose / Category Dropdown -->
            <div class="flex flex-col gap-1.5">
                <label class="text-label-lg font-label-lg text-white font-semibold" for="borrow-purpose">Keperluan Peminjaman *</label>
                <div class="relative">
                    <select name="purpose" id="borrow-purpose" required
                            class="w-full h-11 px-3 pr-10 rounded-xl bg-[#161d2b] border border-white/10 text-white text-body-md font-body-md appearance-none focus:outline-none focus:border-primary-container">
                        <?php
                        $purposes = ['Tugas Praktik Mata Kuliah', 'Produksi Siaran On-Air MMTC', 'Liputan Berita Kampus Terbuka', 'Kegiatan Acara Resmi UKM'];
                        foreach ($purposes as $p):
                        ?>
                            <option class="bg-[#141414] text-white" value="<?= e($p) ?>" <?= $form['purpose'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="material-symbols-outlined text-secondary-fixed-dim absolute right-3 top-2.5 pointer-events-none text-[22px]">expand_more</span>
                </div>
            </div>

            <!-- Brief Note Input -->
            <div class="flex flex-col gap-1.5">
                <label class="text-label-lg font-label-lg text-white font-semibold" for="borrow-note">Catatan / Mata Kuliah &amp; Dosen Pengampu *</label>
                <input name="notes" id="borrow-note" required type="text" value="<?= e($form['notes']) ?>"
                       placeholder="Contoh: MK Tata Suara II - Bpk. Danang (Lab B)"
                       class="w-full h-11 px-3 rounded-xl bg-[#161d2b] border border-white/10 text-white placeholder-secondary-fixed-dim/60 text-body-md font-body-md focus:outline-none focus:border-primary-container"/>
            </div>

            <!-- Attachment Upload -->
            <div class="flex flex-col gap-1.5">
                <label class="text-label-lg font-label-lg text-white font-semibold" for="borrow-file">Surat Pengantar / Bukti KRS (Opsional, PDF/JPG/PNG maks 2MB)</label>
                <input name="attachment" id="borrow-file" type="file" accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full text-xs text-secondary-fixed-dim file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-white/10 file:text-white hover:file:bg-white/20"/>
            </div>

            <!-- Live Validation Status Pill -->
            <div id="liveValidationBox" class="p-3 rounded-xl bg-emerald-950/40 border border-emerald-500/30 flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)] animate-pulse shrink-0"></span>
                <div class="flex flex-col">
                    <span class="text-label-md font-label-md uppercase tracking-wider text-emerald-300 font-bold" id="liveValTitle">Siap Diajukan</span>
                    <span class="text-body-sm font-body-sm text-emerald-200/90" id="liveValDesc">Ketersediaan unit dicek otomatis terhadap jadwal Vault.</span>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 5. PINNED BOTTOM ACTION CTA BAR -->
<div class="fixed bottom-16 left-0 right-0 z-40 bg-[#0A0A0A]/95 backdrop-blur-xl px-margin py-3 shadow-[0_-8px_24px_rgba(0,0,0,0.8)] border-t border-white/[0.06]">
    <div class="max-w-3xl mx-auto flex flex-col gap-2">
        <div class="flex items-center gap-space-sm">
            <div class="flex flex-col shrink-0">
                <span class="text-label-md font-label-md uppercase text-secondary-fixed-dim">Terpilih</span>
                <div class="flex items-baseline gap-1">
                    <span class="text-headline-md font-headline-md text-white leading-none font-bold tnum" id="cta-units"><?= (int) $form['quantity'] ?></span>
                    <span class="text-body-sm font-body-sm text-secondary-fixed-dim">Unit</span>
                </div>
                <span class="text-[10px] text-emerald-400 leading-tight" id="cta-stock-note"><?= $usableUnits ?> total operasional</span>
            </div>
            <?php if ($currentUser['role'] === 'mahasiswa'): ?>
                <button type="submit" form="directBookingForm"
                        class="flex-1 h-12 rounded-xl bg-primary-container hover:bg-primary text-white font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 shadow-[0_0_20px_rgba(225,29,72,0.45)] active:scale-95 transition-all">
                    <span>Ajukan Peminjaman Sekarang</span>
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
            <?php else: ?>
                <a href="<?= e(url('modules/admin/equipment.php')) ?>"
                   class="flex-1 h-12 rounded-xl bg-inverse-surface text-white font-label-lg text-label-lg font-bold flex items-center justify-center gap-2">
                    <span>Kelola Unit di Admin Vault</span>
                    <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                </a>
            <?php endif; ?>
        </div>
        <div class="flex items-center justify-center gap-1.5 text-center">
            <span class="text-body-sm font-body-sm text-secondary-fixed-dim">Ragu kecocokan alat untuk liputanmu?</span>
            <a class="text-body-sm font-body-sm text-cyan-300 font-semibold flex items-center gap-0.5 hover:underline" href="<?= e(url('modules/rahmat/index.php')) ?>">
                <span class="material-symbols-outlined text-[16px] text-cyan-400">neurology</span>
                Konsultasi Rahmat AI
            </a>
        </div>
    </div>
</div>

<?php
$availEndpoint = url('modules/equipment/check_availability.php');
$maxUnitsJs = max(1, $usableUnits);
$extraScripts = <<<HTML
<script>
(function() {
    let count = {$form['quantity']};
    const maxUnits = {$maxUnitsJs};
    const equipmentId = {$equipmentId};
    const availUrl = '{$availEndpoint}';

    const unitDisplay = document.getElementById('unit-count');
    const ctaDisplay = document.getElementById('cta-units');
    const qtyInput = document.getElementById('qtyInput');
    const btnPlus = document.getElementById('btn-plus');
    const btnMinus = document.getElementById('btn-minus');
    const startDateEl = document.getElementById('startDateInput');
    const endDateEl = document.getElementById('endDateInput');
    const startTimeEl = document.getElementById('startTimeInput');
    const endTimeEl = document.getElementById('endTimeInput');

    function syncQty() {
        unitDisplay.textContent = count;
        ctaDisplay.textContent = count;
        qtyInput.value = count;
        loadDaySlots(startDateEl.value);
    }

    if (btnPlus && btnMinus) {
        btnPlus.addEventListener('click', () => { if (count < maxUnits) { count++; syncQty(); } });
        btnMinus.addEventListener('click', () => { if (count > 1) { count--; syncQty(); } });
    }

    window.loadDaySlots = function(dateStr, clickedBtn) {
        if (clickedBtn) {
            document.querySelectorAll('[data-slot-date]').forEach((b) => {
                b.className = 'flex flex-col items-center min-w-[78px] py-2.5 px-2 rounded-xl transition-all shrink-0 bg-inverse-surface/60 text-secondary-fixed-dim hover:text-white border border-white/[0.06]';
            });
            clickedBtn.className = 'flex flex-col items-center min-w-[78px] py-2.5 px-2 rounded-xl transition-all shrink-0 bg-primary-container text-white shadow-[0_0_12px_rgba(225,29,72,0.4)]';
            startDateEl.value = dateStr;
            endDateEl.value = dateStr;
        }

        fetch(availUrl + '?equipment_id=' + equipmentId + '&date=' + encodeURIComponent(dateStr) + '&qty=' + count)
            .then(r => r.json())
            .then(data => {
                if (!data.ok) return;
                document.getElementById('slotStatusHeading').textContent = 'Status Vault (' + data.day_name + ', ' + data.date + ')';
                const grid = document.getElementById('slotMatrixGrid');
                grid.innerHTML = '';

                data.slots.forEach((s) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    const isConflict = !s.enough || s.priority_conflict;
                    btn.className = isConflict
                        ? 'py-1.5 px-1 rounded bg-rose-950/70 border border-rose-500/30 text-rose-300 text-label-md font-label-md cursor-pointer'
                        : 'py-1.5 px-1 rounded bg-emerald-950/70 hover:bg-emerald-900/80 border border-emerald-500/30 text-emerald-300 text-label-md font-label-md cursor-pointer transition-colors';
                    const sub = s.priority_conflict
                        ? 'Bentrok Siaran'
                        : (s.available_units > 0 ? s.available_units + ' Unit Siap' : 'Penuh');
                    btn.innerHTML = s.label + '<br><span class="text-[9px] font-normal">' + sub + '</span>';
                    btn.onclick = () => {
                        startDateEl.value = data.date;
                        endDateEl.value = data.date;
                        startTimeEl.value = s.start;
                        endTimeEl.value = s.end;
                        SiRahmat.showToast('Slot ' + s.label + ' WIB dipilih.');
                    };
                    grid.appendChild(btn);
                });

                const tutup = document.createElement('div');
                tutup.className = 'py-1.5 px-1 rounded bg-inverse-surface text-secondary-fixed-dim text-label-md font-label-md';
                tutup.innerHTML = '21:00+<br><span class="text-[9px] font-normal">Tutup Vault</span>';
                grid.appendChild(tutup);
            })
            .catch(() => {});
    };

    window.copyShareUrl = function() {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(window.location.href);
        }
        SiRahmat.showToast('Tautan detail alat disalin.');
    };

    loadDaySlots(startDateEl.value);
})();
</script>
HTML;
include __DIR__ . '/../../includes/footer.php';
?>

