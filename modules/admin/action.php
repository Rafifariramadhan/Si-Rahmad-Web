<?php
if (!defined('ADMIN_ROUTER_ENTRY')) {
    http_response_code(403);
    exit('Akses langsung ditolak. Gunakan portal /admin/.');
}
/**
 * Endpoint aksi Admin Staf Teknik:
 * - approve, reject, offer_alternative, checkout, return, toggle_autocheck
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

requireValidCsrf();
$pdo = getDB();
$action = trim((string) ($_POST['action'] ?? ''));
$redirectTab = trim((string) ($_POST['redirect_tab'] ?? 'pending'));

if ($action === 'toggle_autocheck') {
    $current = $_SESSION['auto_check_conflict'] ?? true;
    $_SESSION['auto_check_conflict'] = !$current;
    setFlash('success', $_SESSION['auto_check_conflict'] ? 'Mode Auto-Check Bentrok diaktifkan.' : 'Mode Auto-Check Bentrok dinonaktifkan sementara.');
    header('Location: ' . url('admin/dispatch.php?tab=' . urlencode($redirectTab)));
    exit;
}

$loanId = (int) ($_POST['loan_id'] ?? 0);
$stmt = $pdo->prepare('SELECT l.*, e.name AS equipment_name FROM loans l JOIN equipment e ON e.id = l.equipment_id WHERE l.id = ? LIMIT 1');
$stmt->execute([$loanId]);
$loan = $stmt->fetch();

if (!$loan) {
    setFlash('error', 'Tiket peminjaman tidak ditemukan.');
    header('Location: ' . url('admin/dispatch.php?tab=' . urlencode($redirectTab)));
    exit;
}

if ($action === 'approve') {
    if ($loan['status'] !== 'pending') {
        setFlash('error', 'Hanya tiket berstatus Menunggu Persetujuan yang dapat disetujui.');
        header('Location: ' . url('admin/dispatch.php?tab=' . urlencode($redirectTab)));
        exit;
    }

    // Validasi anti-double booking server-side
    $conflict = detectLoanConflict($pdo, $loan);
    $autoCheck = $_SESSION['auto_check_conflict'] ?? true;
    if ($conflict['stock_conflict'] || ($autoCheck && $conflict['schedule_conflict'])) {
        setFlash('error', 'Persetujuan ditolak sistem (Anti-Double Booking): ' . $conflict['reason']);
        header('Location: ' . url('admin/dispatch.php?tab=pending'));
        exit;
    }

    $pdo->prepare("UPDATE loans SET status = 'disetujui', approved_by = ?, approved_at = NOW() WHERE id = ?")
        ->execute([(int) $currentUser['id'], $loanId]);

    addNotification(
        $pdo,
        (int) $loan['user_id'],
        $loanId,
        'Pengajuan #' . $loan['ticket_code'] . ' Disetujui!',
        "Permintaan {$loan['quantity']}x {$loan['equipment_name']} telah disetujui. Tunjukkan Tiket Barcode di Meja Divisi Teknik Lt. 1 saat pengambilan.",
        'approved'
    );
    addAuditLog($pdo, (int) $currentUser['id'], 'APPROVE_LOAN', 'loan', $loanId, "Menyetujui tiket #{$loan['ticket_code']} ({$loan['equipment_name']} x{$loan['quantity']}).");

    setFlash('success', "Tiket #{$loan['ticket_code']} disetujui! Siap untuk serah terima fisik.");
    header('Location: ' . url('admin/dispatch.php?tab=' . urlencode($redirectTab)));
    exit;
}

if ($action === 'reject') {
    if ($loan['status'] !== 'pending') {
        setFlash('error', 'Hanya tiket pending yang dapat ditolak.');
        header('Location: ' . url('admin/dispatch.php?tab=' . urlencode($redirectTab)));
        exit;
    }
    $reason = trim((string) ($_POST['rejection_reason'] ?? ''));
    if (mb_strlen($reason) < 5) {
        setFlash('error', 'Alasan penolakan resmi wajib diisi (minimal 5 karakter).');
        header('Location: ' . url('admin/dispatch.php?tab=pending'));
        exit;
    }

    $includeAlt = isset($_POST['include_rahmat_alt']);
    $altNote = null;
    if ($includeAlt) {
        $conflict = detectLoanConflict($pdo, $loan);
        $altNote = $conflict['suggestion'] ?: 'Silakan konsultasi dengan Rahmat AI untuk slot waktu/alat alternatif.';
    }

    $pdo->prepare("UPDATE loans SET status = 'ditolak', rejection_reason = ?, alternative_note = ?, approved_by = ?, approved_at = NOW() WHERE id = ?")
        ->execute([$reason, $altNote, (int) $currentUser['id'], $loanId]);

    addNotification(
        $pdo,
        (int) $loan['user_id'],
        $loanId,
        'Pengajuan #' . $loan['ticket_code'] . ' Ditolak',
        "Alasan Divisi Teknik: {$reason}" . ($altNote ? " | Saran: {$altNote}" : ''),
        'rejected'
    );
    addAuditLog($pdo, (int) $currentUser['id'], 'REJECT_LOAN', 'loan', $loanId, "Menolak tiket #{$loan['ticket_code']}. Alasan: {$reason}");

    setFlash('success', "Tiket #{$loan['ticket_code']} ditolak dengan alasan transparan dan notifikasi dikirim ke mahasiswa.");
    header('Location: ' . url('admin/dispatch.php?tab=' . urlencode($redirectTab)));
    exit;
}

if ($action === 'offer_alternative') {
    $suggestion = trim((string) ($_POST['suggestion_text'] ?? 'Silakan pilih alat alternatif melalui Rahmat AI.'));
    $pdo->prepare('UPDATE loans SET alternative_note = ? WHERE id = ?')->execute([$suggestion, $loanId]);
    addNotification(
        $pdo,
        (int) $loan['user_id'],
        $loanId,
        'Saran Alternatif untuk #' . $loan['ticket_code'],
        "Staf Teknik menyarankan: {$suggestion}. Anda dapat mengubah jadwal pada menu Pelacakan.",
        'info'
    );
    addAuditLog($pdo, (int) $currentUser['id'], 'OFFER_ALTERNATIVE', 'loan', $loanId, "Mengirim tawaran alternatif pada tiket #{$loan['ticket_code']}: {$suggestion}");
    setFlash('success', "Tawaran alternatif dikirim ke peminjam tiket #{$loan['ticket_code']}.");
    header('Location: ' . url('admin/dispatch.php?tab=pending'));
    exit;
}

if ($action === 'checkout') {
    if ($loan['status'] !== 'disetujui') {
        setFlash('error', 'Tiket belum berstatus Disetujui / Siap Serah Terima.');
        header('Location: ' . url('admin/dispatch.php?tab=ready'));
        exit;
    }

    $verifyCode = strtoupper(trim((string) ($_POST['verify_ticket_code'] ?? '')));
    $expected = strtoupper($loan['ticket_code']);
    if ($verifyCode !== '' && $verifyCode !== $expected && $verifyCode !== $expected . '-STMM') {
        setFlash('error', "Kode tiket verifikasi tidak cocok (harus {$expected}).");
        header('Location: ' . url('admin/dispatch.php?tab=ready'));
        exit;
    }

    $pdo->prepare("UPDATE loans SET status = 'dipinjam', checked_out_at = NOW() WHERE id = ?")->execute([$loanId]);
    addNotification(
        $pdo,
        (int) $loan['user_id'],
        $loanId,
        'Alat Diserahterimakan (#' . $loan['ticket_code'] . ')',
        "Unit {$loan['equipment_name']} ({$loan['quantity']}x) telah diserahkan. Harap kembalikan sebelum " . formatTanggalIndo($loan['end_datetime']) . '.',
        'info'
    );
    addAuditLog($pdo, (int) $currentUser['id'], 'CHECKOUT_LOAN', 'loan', $loanId, "Serah terima fisik tiket #{$loan['ticket_code']}.");

    setFlash('success', "Checkout fisik tiket #{$loan['ticket_code']} selesai. Status sekarang: Sedang Dipinjam.");
    header('Location: ' . url('admin/dispatch.php?tab=ready'));
    exit;
}

if ($action === 'return') {
    if (!in_array($loan['status'], ['dipinjam', 'terlambat'], true)) {
        setFlash('error', 'Hanya tiket berstatus Dipinjam atau Terlambat yang dapat dikembalikan.');
        header('Location: ' . url('admin/dispatch.php?tab=active'));
        exit;
    }

    $condition = trim((string) ($_POST['return_condition'] ?? 'Lengkap & berfungsi normal'));
    if ($condition === '') {
        $condition = 'Lengkap & berfungsi normal';
    }

    $pdo->prepare("UPDATE loans SET status = 'dikembalikan', returned_at = NOW(), return_condition = ? WHERE id = ?")
        ->execute([$condition, $loanId]);

    addNotification(
        $pdo,
        (int) $loan['user_id'],
        $loanId,
        'Pengembalian Selesai (#' . $loan['ticket_code'] . ')',
        "Terima kasih! Pengembalian {$loan['equipment_name']} telah dicatat oleh Staf Teknik ({$condition}).",
        'info'
    );
    addAuditLog($pdo, (int) $currentUser['id'], 'RETURN_LOAN', 'loan', $loanId, "Pengembalian tiket #{$loan['ticket_code']} diterima. Kondisi: {$condition}");

    setFlash('success', "Pengembalian tiket #{$loan['ticket_code']} berhasil dicatat dan stok kembali pulih.");
    header('Location: ' . url('admin/dispatch.php?tab=active'));
    exit;
}

setFlash('error', 'Aksi admin tidak valid.');
header('Location: ' . url('admin/dispatch.php'));
exit;

