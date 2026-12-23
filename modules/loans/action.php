<?php
/**
 * Handler aksi Mahasiswa pada peminjaman milik sendiri:
 * - reschedule (ubah jadwal tiket pending)
 * - cancel (batalkan tiket pending)
 * - read_notifications (tandai notifikasi terbaca)
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireRole('mahasiswa');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

requireValidCsrf();
$pdo = getDB();
$action = trim((string) ($_POST['action'] ?? ''));

if ($action === 'read_notifications') {
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([(int) $currentUser['id']]);
    setFlash('success', 'Semua notifikasi ditandai telah dibaca.');
    header('Location: ' . url('modules/loans/index.php'));
    exit;
}

$loanId = (int) ($_POST['loan_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM loans WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$loanId, (int) $currentUser['id']]);
$loan = $stmt->fetch();

if (!$loan) {
    http_response_code(403);
    setFlash('error', 'Tiket peminjaman tidak ditemukan atau bukan milik Anda.');
    header('Location: ' . url('modules/loans/index.php'));
    exit;
}

if ($action === 'cancel') {
    if ($loan['status'] !== 'pending') {
        setFlash('error', 'Hanya pengajuan berstatus Menunggu Persetujuan yang dapat dibatalkan.');
        header('Location: ' . url('modules/loans/index.php'));
        exit;
    }

    $pdo->prepare("UPDATE loans SET status = 'dibatalkan' WHERE id = ?")->execute([$loanId]);
    addAuditLog($pdo, (int) $currentUser['id'], 'CANCEL_LOAN', 'loan', $loanId, "Mahasiswa membatalkan tiket #{$loan['ticket_code']}.");
    setFlash('success', "Pengajuan tiket #{$loan['ticket_code']} berhasil dibatalkan.");
    header('Location: ' . url('modules/loans/index.php'));
    exit;
}

if ($action === 'reschedule') {
    if ($loan['status'] !== 'pending') {
        setFlash('error', 'Hanya pengajuan berstatus Menunggu Persetujuan yang dapat diubah jadwalnya.');
        header('Location: ' . url('modules/loans/index.php'));
        exit;
    }

    $startDate = trim((string) ($_POST['start_date'] ?? ''));
    $startTime = trim((string) ($_POST['start_time'] ?? ''));
    $endDate = trim((string) ($_POST['end_date'] ?? ''));
    $endTime = trim((string) ($_POST['end_time'] ?? ''));
    $notes = trim((string) ($_POST['notes'] ?? $loan['notes']));

    $validation = validateLoanInput($pdo, [
        'equipment_id' => (int) $loan['equipment_id'],
        'quantity' => (int) $loan['quantity'],
        'start_datetime' => "{$startDate} {$startTime}:00",
        'end_datetime' => "{$endDate} {$endTime}:00",
        'purpose' => $loan['purpose'],
        'notes' => $notes,
    ], $loanId);

    if (!$validation['valid']) {
        setFlash('error', implode(' ', $validation['errors']));
        header('Location: ' . url('modules/loans/index.php'));
        exit;
    }

    $pdo->prepare('UPDATE loans SET start_datetime = ?, end_datetime = ?, notes = ? WHERE id = ?')->execute([
        $validation['start_datetime'],
        $validation['end_datetime'],
        $notes,
        $loanId,
    ]);
    addAuditLog($pdo, (int) $currentUser['id'], 'RESCHEDULE_LOAN', 'loan', $loanId, "Mahasiswa mengubah jadwal tiket #{$loan['ticket_code']}.");
    setFlash('success', "Jadwal pengajuan tiket #{$loan['ticket_code']} berhasil diperbarui.");
    header('Location: ' . url('modules/loans/index.php'));
    exit;
}

setFlash('error', 'Aksi tidak valid.');
header('Location: ' . url('modules/loans/index.php'));
exit;

