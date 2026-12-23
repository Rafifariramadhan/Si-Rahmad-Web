<?php
/**
 * Endpoint JSON cek ketersediaan slot waktu alat untuk SCR-04.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireLogin();
header('Content-Type: application/json; charset=utf-8');

$pdo = getDB();
$equipmentId = (int) ($_GET['equipment_id'] ?? 0);
$date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
$qty = max(1, (int) ($_GET['qty'] ?? 1));

if ($equipmentId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Parameter alat atau tanggal tidak valid.']);
    exit;
}

$eqStmt = $pdo->prepare('SELECT * FROM equipment WHERE id = ? LIMIT 1');
$eqStmt->execute([$equipmentId]);
$eq = $eqStmt->fetch();
if (!$eq) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Alat tidak ditemukan.']);
    exit;
}

$slots = [
    ['start' => '08:00', 'end' => '12:00', 'label' => '08:00 - 12:00'],
    ['start' => '13:00', 'end' => '17:00', 'label' => '13:00 - 17:00'],
    ['start' => '17:00', 'end' => '21:00', 'label' => '17:00 - 21:00'],
];

$dayName = hariIndonesia($date);
$prioStmt = $pdo->prepare('SELECT program_title, start_time, end_time FROM broadcast_schedules WHERE is_priority_event = 1 AND day_of_week = ?');
$prioStmt->execute([$dayName]);
$prioShows = $prioStmt->fetchAll();

$resultSlots = [];
$availableSlotCount = 0;

foreach ($slots as $sl) {
    $startDt = "{$date} {$sl['start']}:00";
    $endDt = "{$date} {$sl['end']}:00";
    $avail = getAvailableUnitsForRange($pdo, $equipmentId, $startDt, $endDt);

    $prioConflict = null;
    foreach ($prioShows as $ps) {
        if ($ps['start_time'] < "{$sl['end']}:00" && $ps['end_time'] > "{$sl['start']}:00") {
            $prioConflict = $ps['program_title'];
            break;
        }
    }

    if ($avail >= $qty && !$prioConflict) {
        $availableSlotCount++;
    }

    $resultSlots[] = [
        'start' => $sl['start'],
        'end' => $sl['end'],
        'label' => $sl['label'],
        'available_units' => $avail,
        'enough' => ($avail >= $qty),
        'priority_conflict' => $prioConflict,
    ];
}

echo json_encode([
    'ok' => true,
    'date' => $date,
    'day_name' => $dayName,
    'available_slots' => $availableSlotCount,
    'slots' => $resultSlots,
]);

