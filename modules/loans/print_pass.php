<?php
/**
 * Halaman Cetak Bukti Pengajuan & Surat Pengantar Peminjaman (Siap Print/Save PDF).
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireLogin();
$pdo = getDB();

$loanId = (int) ($_GET['id'] ?? 0);
if ($loanId > 0) {
    $stmt = $pdo->prepare("
        SELECT l.*, e.name AS equipment_name, e.code AS equipment_code, e.locker_location,
               u.nama AS borrower_name, u.nim AS borrower_nim, u.divisi_prodi
        FROM loans l
        JOIN equipment e ON e.id = l.equipment_id
        JOIN users u ON u.id = l.user_id
        WHERE l.id = ? LIMIT 1
    ");
    $stmt->execute([$loanId]);
    $loan = $stmt->fetch();
    if (!$loan || ($currentUser['role'] !== 'admin' && (int) $loan['user_id'] !== (int) $currentUser['id'])) {
        http_response_code(403);
        exit('Anda tidak memiliki akses untuk mencetak tiket ini.');
    }
} else {
    // Ambil tiket aktif terbaru milik user
    $stmt = $pdo->prepare("
        SELECT l.*, e.name AS equipment_name, e.code AS equipment_code, e.locker_location,
               u.nama AS borrower_name, u.nim AS borrower_nim, u.divisi_prodi
        FROM loans l
        JOIN equipment e ON e.id = l.equipment_id
        JOIN users u ON u.id = l.user_id
        WHERE l.user_id = ?
        ORDER BY l.id DESC LIMIT 1
    ");
    $stmt->execute([(int) $currentUser['id']]);
    $loan = $stmt->fetch();
}

if (!$loan) {
    setFlash('warning', 'Belum ada tiket peminjaman untuk dicetak.');
    header('Location: ' . url('modules/loans/index.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Peminjaman #<?= e($loan['ticket_code']) ?> — MMTC Radio</title>
    <style>
        body { font-family: Arial, sans-serif; color: #111827; margin: 24px; background: #fff; }
        .sheet { max-width: 720px; margin: 0 auto; border: 1px solid #cbd5e1; padding: 28px; border-radius: 10px; }
        .head { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0f172a; padding-bottom: 14px; margin-bottom: 18px; }
        .title { font-size: 18px; font-weight: 800; margin: 0; }
        .sub { font-size: 12px; color: #475569; margin: 2px 0 0; }
        .ticket { font-family: monospace; font-size: 16px; font-weight: 700; padding: 6px 12px; background: #f1f5f9; border-radius: 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 13px; }
        td { padding: 8px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        td.lbl { width: 35%; color: #475569; font-weight: 600; }
        .sign-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-top: 40px; text-align: center; font-size: 12px; }
        .sign-box { border-top: 1px solid #334155; padding-top: 6px; margin-top: 56px; }
        .actions { text-align: center; margin-bottom: 16px; }
        .btn { padding: 8px 16px; background: #e11d48; color: #fff; border: 0; border-radius: 6px; cursor: pointer; font-weight: 700; text-decoration: none; font-size: 13px; }
        .btn-sec { background: #334155; margin-left: 8px; }
        @media print { .actions { display: none; } .sheet { border: 0; padding: 0; } }
    </style>
</head>
<body>
    <div class="actions">
        <button class="btn" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
        <a class="btn btn-sec" href="<?= e(url('modules/loans/index.php')) ?>">Kembali ke Pelacakan</a>
    </div>
    <div class="sheet">
        <div class="head">
            <div>
                <p class="title">MMTC RADIO 107.7 FM — DIVISI TEKNIK &amp; PROGRAM</p>
                <p class="sub">Sekolah Tinggi Multi Media "MMTC" Yogyakarta • Bukti Resmi Peminjaman Alat Vault</p>
            </div>
            <div class="ticket">#<?= e($loan['ticket_code']) ?></div>
        </div>
        <table>
            <tr><td class="lbl">Nama Peminjam</td><td><?= e($loan['borrower_name']) ?> (NIM: <?= e($loan['borrower_nim'] ?: '-') ?>)</td></tr>
            <tr><td class="lbl">Program Studi / Divisi</td><td><?= e($loan['divisi_prodi'] ?: '-') ?></td></tr>
            <tr><td class="lbl">Perangkat Dipinjam</td><td><strong><?= e($loan['equipment_name']) ?></strong> (<?= e($loan['equipment_code']) ?>) — <strong><?= (int) $loan['quantity'] ?> Unit</strong></td></tr>
            <tr><td class="lbl">Lokasi Loker Vault</td><td><?= e($loan['locker_location']) ?></td></tr>
            <tr><td class="lbl">Waktu Mulai Ambil</td><td><?= e(formatTanggalIndo($loan['start_datetime'], true, true)) ?></td></tr>
            <tr><td class="lbl">Batas Pengembalian</td><td><?= e(formatTanggalIndo($loan['end_datetime'], true, true)) ?></td></tr>
            <tr><td class="lbl">Keperluan</td><td><?= e($loan['purpose']) ?></td></tr>
            <tr><td class="lbl">Catatan / Dosen Pengampu</td><td><?= e($loan['notes'] ?: '-') ?></td></tr>
            <tr><td class="lbl">Status Saat Ini</td><td><strong><?= strtoupper(e($loan['status'])) ?></strong></td></tr>
        </table>
        <div class="sign-grid">
            <div>
                <div>Peminjam / Mahasiswa,</div>
                <div class="sign-box"><?= e($loan['borrower_name']) ?></div>
            </div>
            <div>
                <div>Staf Divisi Teknik MMTC Radio,</div>
                <div class="sign-box">Petugas Jaga Vault Lt. 1</div>
            </div>
        </div>
    </div>
</body>
</html>

