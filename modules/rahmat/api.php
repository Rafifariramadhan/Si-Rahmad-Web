<?php
/**
 * Endpoint API JSON untuk Chat AI Agent Rahmat & Konfirmasi Booking (FR-04).
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/engine.php';

$currentUser = requireLogin();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

requireValidCsrf(true);
$pdo = getDB();
$action = trim((string) ($_POST['action'] ?? 'send'));

if ($action === 'send') {
    $message = trim((string) ($_POST['message'] ?? ''));
    if ($message === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Pesan tidak boleh kosong.']);
        exit;
    }

    // Simpan pesan pengguna
    $insUser = $pdo->prepare("INSERT INTO chat_messages (user_id, sender, message_text) VALUES (?, 'user', ?)");
    $insUser->execute([(int) $currentUser['id'], $message]);

    // Proses dengan engine grounded DB
    $reply = rahmatProcessMessage($pdo, $currentUser, $message);
    $payloadJson = $reply['payload'] ? json_encode($reply['payload'], JSON_UNESCAPED_UNICODE) : null;

    $insBot = $pdo->prepare("INSERT INTO chat_messages (user_id, sender, message_text, booking_payload) VALUES (?, 'rahmat', ?, ?)");
    $insBot->execute([(int) $currentUser['id'], $reply['text'], $payloadJson]);
    $botMsgId = (int) $pdo->lastInsertId();

    echo json_encode([
        'ok' => true,
        'user_message' => [
            'text' => $message,
            'time' => date('H:i') . ' WIB',
        ],
        'rahmat_message' => [
            'id' => $botMsgId,
            'text' => $reply['text'],
            'time' => date('H:i') . ' WIB',
            'payload' => $reply['payload'],
        ],
    ]);
    exit;
}

if ($action === 'confirm') {
    if ($currentUser['role'] !== 'mahasiswa') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Pengajuan tiket peminjaman hanya berlaku untuk akun Mahasiswa.']);
        exit;
    }

    $msgId = (int) ($_POST['message_id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM chat_messages WHERE id = ? AND user_id = ? AND sender = 'rahmat' LIMIT 1");
    $stmt->execute([$msgId, (int) $currentUser['id']]);
    $chatRow = $stmt->fetch();

    if (!$chatRow || empty($chatRow['booking_payload'])) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Kartu pengajuan tidak ditemukan.']);
        exit;
    }

    $payload = json_decode($chatRow['booking_payload'], true);
    if (!$payload || ($payload['status'] ?? '') === 'confirmed') {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'Tiket pada kartu ini sudah pernah diajukan.']);
        exit;
    }

    $validation = validateLoanInput($pdo, [
        'equipment_id' => $payload['equipment_id'],
        'quantity' => $payload['quantity'],
        'start_datetime' => $payload['start_datetime'],
        'end_datetime' => $payload['end_datetime'],
        'purpose' => $payload['purpose'],
        'notes' => $payload['notes'],
    ]);

    if (!$validation['valid']) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => implode(' ', $validation['errors'])]);
        exit;
    }

    $ticketCode = generateTicketCode($pdo);
    $insLoan = $pdo->prepare("
        INSERT INTO loans (ticket_code, user_id, equipment_id, quantity, start_datetime, end_datetime, purpose, notes, status, source)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'rahmat_ai')
    ");
    $insLoan->execute([
        $ticketCode,
        (int) $currentUser['id'],
        (int) $payload['equipment_id'],
        (int) $payload['quantity'],
        $validation['start_datetime'],
        $validation['end_datetime'],
        $payload['purpose'],
        $payload['notes'],
    ]);
    $loanId = (int) $pdo->lastInsertId();

    $payload['status'] = 'confirmed';
    $payload['ticket_code'] = $ticketCode;
    $pdo->prepare('UPDATE chat_messages SET booking_payload = ? WHERE id = ?')->execute([
        json_encode($payload, JSON_UNESCAPED_UNICODE),
        $msgId,
    ]);

    addNotification($pdo, (int) $currentUser['id'], $loanId, "Tiket #{$ticketCode} Diajukan via Rahmat AI", "Pengajuan {$payload['quantity']}x {$payload['equipment_name']} menunggu approval Staf Teknik.", 'info');
    $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1")->fetchAll();
    foreach ($admins as $adm) {
        addNotification($pdo, (int) $adm['id'], $loanId, "Pengajuan Baru #{$ticketCode}", "{$currentUser['nama']} mengajukan {$payload['quantity']}x {$payload['equipment_name']} melalui Rahmat AI.", 'info');
    }
    addAuditLog($pdo, (int) $currentUser['id'], 'CREATE_LOAN_RAHMAT', 'loan', $loanId, "Tiket #{$ticketCode} dibuat melalui Rahmat AI.");

    echo json_encode([
        'ok' => true,
        'ticket_code' => $ticketCode,
        'message' => "Tiket #{$ticketCode} berhasil diajukan dengan status Menunggu Persetujuan.",
    ]);
    exit;
}

if ($action === 'clear') {
    $pdo->prepare('DELETE FROM chat_messages WHERE user_id = ?')->execute([(int) $currentUser['id']]);
    $pdo->prepare("INSERT INTO chat_messages (user_id, sender, message_text) VALUES (?, 'rahmat', ?)")->execute([
        (int) $currentUser['id'],
        "Halo {$currentUser['nama']}! 👋 Percakapan telah dimulai ulang. Ada jadwal siaran atau peminjaman alat yang ingin Anda cek?",
    ]);
    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'message' => 'Aksi tidak dikenal.']);

