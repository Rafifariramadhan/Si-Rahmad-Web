<?php
/**
 * Kumpulan fungsi utilitas & logika bisnis inti SiRahmat.
 */
require_once __DIR__ . '/../config/database.php';

/**
 * Escape string aman untuk output HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Membuat URL relatif terhadap BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}

/**
 * Menyimpan pesan flash untuk ditampilkan setelah redirect.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'text' => $message,
    ];
}

/**
 * Mengambil dan menghapus pesan flash dari sesi.
 */
function consumeFlashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Mengembalikan nama hari Bahasa Indonesia dari string tanggal (default hari ini).
 */
function hariIndonesia(?string $date = null): string
{
    $map = [
        'Sun' => 'Minggu',
        'Mon' => 'Senin',
        'Tue' => 'Selasa',
        'Wed' => 'Rabu',
        'Thu' => 'Kamis',
        'Fri' => 'Jumat',
        'Sat' => 'Sabtu',
    ];
    $ts = $date ? strtotime($date) : time();
    $dayEn = date('D', $ts);
    return $map[$dayEn] ?? 'Senin';
}

/**
 * Format tanggal dan waktu Bahasa Indonesia singkat (mis: 02 Des 2026, 13:00 WIB).
 */
function formatTanggalIndo(string $datetime, bool $withTime = true, bool $withYear = false): string
{
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($datetime);
    if (!$ts) {
        return $datetime;
    }
    $day = date('d', $ts);
    $mon = $months[(int) date('n', $ts)] ?? date('M', $ts);
    $year = $withYear ? ' ' . date('Y', $ts) : '';
    if (!$withTime) {
        return "{$day} {$mon}{$year}";
    }
    return "{$day} {$mon}{$year} " . date('H:i', $ts) . ' WIB';
}

/**
 * Menghitung selisih waktu relatif singkat (mis: "15 mnt lalu").
 */
function timeAgoIndo(string $datetime): string
{
    $ts = strtotime($datetime);
    if (!$ts) {
        return '';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Baru saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' mnt lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' jam lalu';
    }
    return floor($diff / 86400) . ' hari lalu';
}

/**
 * Sinkronisasi otomatis status keterlambatan dan pengingat H-2 jam.
 */
function syncLoanLifecycleAlerts(PDO $pdo): void
{
    $now = date('Y-m-d H:i:s');
    $plus2h = date('Y-m-d H:i:s', strtotime('+2 hours'));

    // 1. Tandai peminjaman 'dipinjam' yang melewati end_datetime menjadi 'terlambat'
    $overdueStmt = $pdo->prepare("
        SELECT l.id, l.user_id, l.ticket_code, e.name AS equipment_name
        FROM loans l
        JOIN equipment e ON e.id = l.equipment_id
        WHERE l.status = 'dipinjam' AND l.end_datetime < ?
    ");
    $overdueStmt->execute([$now]);
    $overdueRows = $overdueStmt->fetchAll();

    if (!empty($overdueRows)) {
        $upd = $pdo->prepare("UPDATE loans SET status = 'terlambat' WHERE id = ?");
        $checkNotif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE loan_id = ? AND type = 'reminder' AND title LIKE 'Terlambat%'");
        foreach ($overdueRows as $row) {
            $upd->execute([(int) $row['id']]);
            $checkNotif->execute([(int) $row['id']]);
            if ((int) $checkNotif->fetchColumn() === 0) {
                addNotification(
                    $pdo,
                    (int) $row['user_id'],
                    (int) $row['id'],
                    'Terlambat Pengembalian Alat',
                    "Tiket #{$row['ticket_code']} ({$row['equipment_name']}) telah melewati batas waktu pengembalian. Segera kembalikan ke Divisi Teknik Lt. 1.",
                    'reminder'
                );
            }
        }
    }

    // 2. Pengingat H-2 jam sebelum batas kembali
    $soonStmt = $pdo->prepare("
        SELECT l.id, l.user_id, l.ticket_code, l.end_datetime, e.name AS equipment_name
        FROM loans l
        JOIN equipment e ON e.id = l.equipment_id
        WHERE l.status = 'dipinjam'
          AND l.end_datetime BETWEEN ? AND ?
    ");
    $soonStmt->execute([$now, $plus2h]);
    $soonRows = $soonStmt->fetchAll();
    if (!empty($soonRows)) {
        $checkNotif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE loan_id = ? AND type = 'reminder' AND title LIKE 'Pengingat H-2%'");
        foreach ($soonRows as $row) {
            $checkNotif->execute([(int) $row['id']]);
            if ((int) $checkNotif->fetchColumn() === 0) {
                $jam = date('H:i', strtotime($row['end_datetime']));
                addNotification(
                    $pdo,
                    (int) $row['user_id'],
                    (int) $row['id'],
                    'Pengingat H-2 Jam Pengembalian',
                    "Tiket #{$row['ticket_code']} ({$row['equipment_name']}) harus dikembalikan pukul {$jam} WIB hari ini.",
                    'reminder'
                );
            }
        }
    }
}

/**
 * Menghitung jumlah unit alat yang sedang siap dipinjam saat ini (real-time).
 */
function getCurrentAvailableUnits(PDO $pdo, array $equipment): int
{
    $now = date('Y-m-d H:i:s');
    $plus4h = date('Y-m-d H:i:s', strtotime('+4 hours'));
    $usable = max(0, (int) $equipment['total_units'] - (int) $equipment['maintenance_units']);
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(quantity), 0)
        FROM loans
        WHERE equipment_id = ?
          AND status IN ('dipinjam', 'terlambat', 'disetujui')
          AND start_datetime <= ?
          AND end_datetime >= ?
    ");
    $stmt->execute([(int) $equipment['id'], $plus4h, $now]);
    $used = (int) $stmt->fetchColumn();
    return max(0, $usable - $used);
}

/**
 * Menghitung sisa unit alat yang tersedia pada rentang waktu tertentu.
 */
function getAvailableUnitsForRange(PDO $pdo, int $equipmentId, string $startDt, string $endDt, ?int $excludeLoanId = null): int
{
    $eqStmt = $pdo->prepare('SELECT total_units, maintenance_units FROM equipment WHERE id = ? LIMIT 1');
    $eqStmt->execute([$equipmentId]);
    $eq = $eqStmt->fetch();
    if (!$eq) {
        return 0;
    }
    $usable = max(0, (int) $eq['total_units'] - (int) $eq['maintenance_units']);

    $sql = "
        SELECT COALESCE(SUM(quantity), 0)
        FROM loans
        WHERE equipment_id = ?
          AND status IN ('disetujui', 'dipinjam', 'terlambat')
          AND start_datetime < ?
          AND end_datetime > ?
    ";
    $params = [$equipmentId, $endDt, $startDt];
    if ($excludeLoanId !== null) {
        $sql .= ' AND id != ?';
        $params[] = $excludeLoanId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reserved = (int) $stmt->fetchColumn();

    return max(0, $usable - $reserved);
}

/**
 * Mendeteksi bentrok stok & bentrok jadwal siaran prioritas tinggi untuk pengajuan pinjam.
 */
function detectLoanConflict(PDO $pdo, array $loan): array
{
    $equipmentId = (int) $loan['equipment_id'];
    $qty = (int) $loan['quantity'];
    $startDt = $loan['start_datetime'];
    $endDt = $loan['end_datetime'];
    $loanId = isset($loan['id']) ? (int) $loan['id'] : null;

    $available = getAvailableUnitsForRange($pdo, $equipmentId, $startDt, $endDt, $loanId);

    // Cek irisan dengan siaran prioritas tinggi pada hari yang sama
    $dayName = hariIndonesia($startDt);
    $startTime = date('H:i:s', strtotime($startDt));
    $endTime = date('H:i:s', strtotime($endDt));

    $schedStmt = $pdo->prepare("
        SELECT program_title, studio_room, start_time, end_time
        FROM broadcast_schedules
        WHERE is_priority_event = 1
          AND day_of_week = ?
          AND start_time < ?
          AND end_time > ?
        LIMIT 1
    ");
    $schedStmt->execute([$dayName, $endTime, $startTime]);
    $priorityShow = $schedStmt->fetch();

    $reasons = [];
    $hasStockConflict = $available < $qty;
    $hasScheduleConflict = (bool) $priorityShow;

    if ($hasStockConflict) {
        $reasons[] = "Kuota unit di Vault tersisa {$available} unit (dibutuhkan {$qty} unit pada slot waktu tersebut).";
    }
    if ($hasScheduleConflict) {
        $showTime = substr($priorityShow['start_time'], 0, 5) . ' - ' . substr($priorityShow['end_time'], 0, 5);
        $reasons[] = "Slot waktu beririsan dengan siaran prioritas \"{$priorityShow['program_title']}\" di {$priorityShow['studio_room']} ({$showTime} WIB).";
    }

    // Cari alat alternatif di kategori yang sama yang masih tersedia pada slot waktu tersebut
    $suggestion = '';
    if ($hasStockConflict || $hasScheduleConflict) {
        $catStmt = $pdo->prepare('SELECT category FROM equipment WHERE id = ?');
        $catStmt->execute([$equipmentId]);
        $cat = $catStmt->fetchColumn();

        if ($cat) {
            $altStmt = $pdo->prepare('SELECT id, name, total_units, maintenance_units FROM equipment WHERE category = ? AND id != ?');
            $altStmt->execute([$cat, $equipmentId]);
            foreach ($altStmt->fetchAll() as $alt) {
                $altAvail = getAvailableUnitsForRange($pdo, (int) $alt['id'], $startDt, $endDt);
                if ($altAvail >= $qty) {
                    $suggestion = "Alihkan peminjam ke {$alt['name']} ({$altAvail} unit tersedia)";
                    break;
                }
            }
        }
        if ($suggestion === '' && $priorityShow) {
            $afterEnd = substr($priorityShow['end_time'], 0, 5);
            $suggestion = "Geser jadwal peminjaman setelah pukul {$afterEnd} WIB agar tidak beririsan dengan siaran utama.";
        } elseif ($suggestion === '') {
            $suggestion = 'Kurangi jumlah unit atau jadwalkan ulang ke slot waktu berikutnya.';
        }
    }

    return [
        'has_conflict' => ($hasStockConflict || $hasScheduleConflict),
        'stock_conflict' => $hasStockConflict,
        'schedule_conflict' => $hasScheduleConflict,
        'available_for_slot' => $available,
        'reason' => implode(' ', $reasons),
        'suggestion' => $suggestion,
    ];
}

/**
 * Validasi input pengajuan peminjaman di sisi server sesuai aturan bisnis KB.
 */
function validateLoanInput(PDO $pdo, array $input, ?int $excludeLoanId = null): array
{
    $errors = [];
    $equipmentId = (int) ($input['equipment_id'] ?? 0);
    $quantity = (int) ($input['quantity'] ?? 0);
    $startDtRaw = trim((string) ($input['start_datetime'] ?? ''));
    $endDtRaw = trim((string) ($input['end_datetime'] ?? ''));
    $purpose = trim((string) ($input['purpose'] ?? ''));
    $notes = trim((string) ($input['notes'] ?? ''));

    $eqStmt = $pdo->prepare('SELECT * FROM equipment WHERE id = ? LIMIT 1');
    $eqStmt->execute([$equipmentId]);
    $equipment = $eqStmt->fetch();
    if (!$equipment) {
        $errors[] = 'Peralatan tidak ditemukan di inventaris Vault.';
        return ['valid' => false, 'errors' => $errors];
    }

    if ($quantity < 1) {
        $errors[] = 'Jumlah unit minimal adalah 1 unit.';
    }

    $startTs = strtotime($startDtRaw);
    $endTs = strtotime($endDtRaw);
    if (!$startTs || !$endTs) {
        $errors[] = 'Format tanggal dan jam peminjaman tidak valid.';
        return ['valid' => false, 'errors' => $errors];
    }

    if ($endTs <= $startTs) {
        $errors[] = 'Waktu kembali harus lebih akhir dari waktu mulai peminjaman.';
    }

    // Aturan bisnis KB: maksimal 3 hari kerja (72 jam)
    $diffHours = ($endTs - $startTs) / 3600;
    if ($diffHours > (MAX_LOAN_DAYS * 24)) {
        $errors[] = 'Maksimal durasi peminjaman mahasiswa adalah ' . MAX_LOAN_DAYS . ' hari kerja (72 jam).';
    }

    // Jam operasional Vault: 08:00 - 21:00 WIB
    $startHour = (int) date('G', $startTs);
    $endHour = (int) date('G', $endTs);
    $endMin = (int) date('i', $endTs);
    if ($startHour < VAULT_OPEN_HOUR || $endHour > VAULT_CLOSE_HOUR || ($endHour === VAULT_CLOSE_HOUR && $endMin > 0)) {
        $errors[] = 'Jam pengambilan dan pengembalian harus berada dalam jam operasional Vault (08:00 - 21:00 WIB).';
    }

    if ($purpose === '') {
        $errors[] = 'Keperluan peminjaman wajib dipilih atau diisi.';
    }

    if (mb_strlen($notes) < 3) {
        $errors[] = 'Catatan atau keterangan mata kuliah / dosen pengampu wajib diisi (minimal 3 karakter).';
    }

    $startFormatted = date('Y-m-d H:i:s', $startTs);
    $endFormatted = date('Y-m-d H:i:s', $endTs);
    $avail = getAvailableUnitsForRange($pdo, $equipmentId, $startFormatted, $endFormatted, $excludeLoanId);

    if ($quantity > $avail) {
        $errors[] = "Stok {$equipment['name']} pada rentang waktu tersebut hanya tersedia {$avail} unit (Anda meminta {$quantity} unit).";
    }

    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'equipment' => $equipment,
        'start_datetime' => $startFormatted,
        'end_datetime' => $endFormatted,
        'available' => $avail,
    ];
}

/**
 * Menghasilkan kode tiket unik format MMTC-YYYY-XXXX.
 */
function generateTicketCode(PDO $pdo): string
{
    $year = date('Y');
    for ($i = 0; $i < 10; $i++) {
        $rand = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        $code = "MMTC-{$year}-{$rand}";
        $chk = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE ticket_code = ?');
        $chk->execute([$code]);
        if ((int) $chk->fetchColumn() === 0) {
            return $code;
        }
    }
    return 'MMTC-' . $year . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
}

/**
 * Menambahkan notifikasi baru ke pengguna.
 */
function addNotification(PDO $pdo, int $userId, ?int $loanId, string $title, string $message, string $type = 'info'): void
{
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, loan_id, title, message, type) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $loanId, $title, $message, $type]);
}

/**
 * Mencatat aktivitas penting ke audit_logs.
 */
function addAuditLog(PDO $pdo, ?int $actorId, string $action, string $entityType, ?int $entityId, string $details): void
{
    $stmt = $pdo->prepare('INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$actorId, $action, $entityType, $entityId, $details]);
}

/**
 * Validasi dan penyimpanan file upload aman (PDF, JPG, PNG max 2MB).
 */
function handleFileUpload(array $file, string $targetDir, array $allowedExts = ['pdf', 'jpg', 'jpeg', 'png']): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal mengunggah berkas (kode error ' . (int) $file['error'] . ').'];
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Ukuran berkas melebihi batas maksimal 2 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'Tipe berkas tidak didukung. Gunakan: ' . strtoupper(implode(', ', $allowedExts)) . '.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];
    $validMimes = $allowedMimes[$ext] ?? [];
    if (!in_array($mime, $validMimes, true)) {
        return ['ok' => false, 'error' => 'Isi berkas tidak sesuai dengan ekstensi yang dipilih.'];
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }

    $safeName = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = rtrim($targetDir, '/') . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Tidak dapat menyimpan berkas ke folder tujuan.'];
    }

    // Kembalikan path relatif dari ROOT_PATH
    $relPath = ltrim(str_replace(ROOT_PATH, '', $dest), '/');
    return ['ok' => true, 'path' => $relPath];
}

