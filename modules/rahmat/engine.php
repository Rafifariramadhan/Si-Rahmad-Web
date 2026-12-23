<?php
/**
 * Rahmat Grounded Studio Engine (FR-04).
 * Seluruh jawaban jadwal, stok, aturan, dan validasi booking diambil real-time dari MySQL.
 */
require_once __DIR__ . '/../../includes/helpers.php';

/**
 * Mencocokkan nama alat dari teks bebas pengguna ke baris tabel equipment.
 */
function rahmatFindEquipment(PDO $pdo, string $text): ?array
{
    $lower = mb_strtolower($text);
    $all = $pdo->query('SELECT * FROM equipment ORDER BY id ASC')->fetchAll();

    // Peta sinonim & kata kunci spesifik
    $synonyms = [
        'rode wireless' => 'Rode Wireless GO II Dual',
        'wireless go'   => 'Rode Wireless GO II Dual',
        'mic wireless'  => 'Rode Wireless GO II Dual',
        'zoom h6'       => 'Zoom H6 Handy Recorder',
        'h6'            => 'Zoom H6 Handy Recorder',
        'zoom h5'       => 'Zoom H5 Portable Recorder',
        'h5'            => 'Zoom H5 Portable Recorder',
        'sm7b'          => 'Shure SM7B Broadcast Mic',
        'shure'         => 'Shure SM7B Broadcast Mic',
        'rodecaster'    => 'Rodecaster Pro II Console',
        'mixer'         => 'Rodecaster Pro II Console',
        'console'       => 'Rodecaster Pro II Console',
        'sony'          => 'Sony MDR-7506 Monitor',
        'mdr'           => 'Sony MDR-7506 Monitor',
        'headphone'     => 'Sony MDR-7506 Monitor',
        'sennheiser'    => 'Sennheiser EW 100 G4',
        'ew 100'        => 'Sennheiser EW 100 G4',
        'lavalier'      => 'Sennheiser EW 100 G4',
        'boom arm'      => 'Paket Boom Arm & XLR Pro Kit',
        'xlr'           => 'Paket Boom Arm & XLR Pro Kit',
        'kabel'         => 'Paket Boom Arm & XLR Pro Kit',
    ];

    foreach ($synonyms as $kw => $targetName) {
        if (str_contains($lower, $kw)) {
            foreach ($all as $eq) {
                if ($eq['name'] === $targetName) {
                    return $eq;
                }
            }
        }
    }

    // Fallback: cocokkan potongan kata nama alat atau kategori
    foreach ($all as $eq) {
        $eqLower = mb_strtolower($eq['name']);
        if (str_contains($lower, $eqLower)) {
            return $eq;
        }
    }
    if (str_contains($lower, 'recorder')) {
        foreach ($all as $eq) {
            if ($eq['category'] === 'Audio Recorder') {
                return $eq;
            }
        }
    }
    if (str_contains($lower, 'mic')) {
        foreach ($all as $eq) {
            if ($eq['category'] === 'Mikrofon') {
                return $eq;
            }
        }
    }

    return null;
}

/**
 * Mengekstrak 5 slot peminjaman dari pesan Bahasa Indonesia.
 */
function rahmatExtractBookingSlots(PDO $pdo, string $text, ?array $prevDraft = null): array
{
    $lower = mb_strtolower($text);

    // 1. Alat
    $equipment = rahmatFindEquipment($pdo, $text);
    if (!$equipment && $prevDraft && !empty($prevDraft['equipment_id'])) {
        $st = $pdo->prepare('SELECT * FROM equipment WHERE id = ? LIMIT 1');
        $st->execute([(int) $prevDraft['equipment_id']]);
        $equipment = $st->fetch() ?: null;
    }

    // 2. Jumlah Unit
    $qty = $prevDraft['quantity'] ?? 1;
    if (preg_match('/\b(\d+)\s*(unit|buah|pcs|set|mic|alat)?\b/i', $text, $mQty)) {
        // Hindari menangkap angka jam seperti "13:00" atau "14.00"
        $fullPos = strpos($text, $mQty[0]);
        $after = substr($text, $fullPos + strlen($mQty[0]), 2);
        if (!str_starts_with($after, ':') && !str_starts_with($after, '.') && (int) $mQty[1] >= 1 && (int) $mQty[1] <= 10) {
            // Pastikan bukan angka tanggal / jam "jam 14"
            $before = substr($text, max(0, $fullPos - 6), 6);
            if (!preg_match('/(jam|pukul|tgl|tanggal)\s*$/i', $before)) {
                $qty = (int) $mQty[1];
            }
        }
    }
    if (preg_match('/pinjam\s+(\d+)\b/i', $text, $mPinjam)) {
        $qty = max(1, min(10, (int) $mPinjam[1]));
    }

    // 3. Tanggal
    $targetDate = $prevDraft['date'] ?? date('Y-m-d', strtotime('+1 day'));
    if (str_contains($lower, 'hari ini') || str_contains($lower, 'sekarang')) {
        $targetDate = date('Y-m-d');
    } elseif (str_contains($lower, 'lusa')) {
        $targetDate = date('Y-m-d', strtotime('+2 day'));
    } elseif (str_contains($lower, 'besok')) {
        $targetDate = date('Y-m-d', strtotime('+1 day'));
    } elseif (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $text, $mDate)) {
        $targetDate = $mDate[1];
    }

    // 4. Rentang Jam
    $startTime = $prevDraft['start_time'] ?? '13:00';
    $endTime = $prevDraft['end_time'] ?? '17:00';

    if (preg_match('/(\d{1,2})[:.](\d{2})\s*(?:-|s\.?d\.?|sampai|hingga)\s*(\d{1,2})[:.](\d{2})/i', $text, $mRange)) {
        $startTime = sprintf('%02d:%02d', min(20, max(8, (int) $mRange[1])), (int) $mRange[2]);
        $endTime = sprintf('%02d:%02d', min(21, max(9, (int) $mRange[3])), (int) $mRange[4]);
    } elseif (preg_match('/jam\s*(\d{1,2})\s*(?:-|sampai|hingga)\s*(\d{1,2})/i', $text, $mJam)) {
        $startTime = sprintf('%02d:00', min(20, max(8, (int) $mJam[1])));
        $endTime = sprintf('%02d:00', min(21, max(9, (int) $mJam[2])));
    } elseif (str_contains($lower, 'pagi')) {
        $startTime = '08:00';
        $endTime = '12:00';
    } elseif (str_contains($lower, 'siang')) {
        $startTime = '13:00';
        $endTime = '16:00';
    } elseif (str_contains($lower, 'sore')) {
        $startTime = '14:00';
        $endTime = '17:00';
    } elseif (str_contains($lower, 'malam')) {
        $startTime = '17:00';
        $endTime = '20:30';
    }

    if (strtotime("{$targetDate} {$endTime}:00") <= strtotime("{$targetDate} {$startTime}:00")) {
        $endTime = date('H:i', min(strtotime("{$targetDate} 21:00:00"), strtotime("{$targetDate} {$startTime}:00 +3 hours")));
    }

    // 5. Keperluan
    $purpose = $prevDraft['purpose'] ?? 'Tugas Praktik Mata Kuliah';
    $notes = $prevDraft['notes'] ?? 'Pengajuan via Rahmat AI Studio Assistant';
    if (str_contains($lower, 'siaran') || str_contains($lower, 'on air') || str_contains($lower, 'on-air')) {
        $purpose = 'Produksi Siaran On-Air MMTC';
    } elseif (str_contains($lower, 'liputan') || str_contains($lower, 'berita') || str_contains($lower, 'outdoor')) {
        $purpose = 'Liputan Berita Kampus Terbuka';
    } elseif (str_contains($lower, 'ukm') || str_contains($lower, 'acara') || str_contains($lower, 'event')) {
        $purpose = 'Kegiatan Acara Resmi UKM';
    }

    if (preg_match('/(?:buat|untuk|keperluan)\s+([^,.]+)/i', $text, $mNote)) {
        $notes = ucfirst(trim($mNote[1]));
    } elseif (str_contains($lower, 'podcast')) {
        $notes = 'Rekaman Podcast Tugas Produksi Siaran';
    }

    return [
        'equipment' => $equipment,
        'quantity' => $qty,
        'date' => $targetDate,
        'start_time' => $startTime,
        'end_time' => $endTime,
        'purpose' => $purpose,
        'notes' => $notes,
    ];
}

/**
 * Memproses pesan pengguna dan mengembalikan balasan Rahmat + optional booking_payload.
 */
function rahmatProcessMessage(PDO $pdo, array $user, string $userMessage): array
{
    $lower = mb_strtolower(trim($userMessage));

    // Ambil draft booking terakhir milik user (untuk mendukung "ubah jam jadi 14:00 - 18:00")
    $prevStmt = $pdo->prepare("
        SELECT booking_payload FROM chat_messages
        WHERE user_id = ? AND sender = 'rahmat' AND booking_payload IS NOT NULL
        ORDER BY id DESC LIMIT 1
    ");
    $prevStmt->execute([(int) $user['id']]);
    $prevRaw = $prevStmt->fetchColumn();
    $prevDraft = $prevRaw ? json_decode($prevRaw, true) : null;
    if ($prevDraft && ($prevDraft['status'] ?? '') !== 'draft') {
        $prevDraft = null;
    }

    // 1. Intent Aturan / Profil Radio
    if (preg_match('/(aturan|syarat|peraturan|maksimal|jam buka|lokasi|profil|radio\.mmtc)/i', $lower) && !str_contains($lower, 'pinjam 2')) {
        $prof = $pdo->query('SELECT * FROM radio_profile LIMIT 1')->fetch();
        $msg = "Berikut informasi resmi dari profil {$prof['station_name']} ({$prof['frequency']}):\n\n"
             . "📍 Lokasi Vault: {$prof['studio_location']}\n"
             . "🕒 Jam Operasional: {$prof['vault_hours']}\n"
             . "📋 Aturan Utama:\n{$prof['loan_rules']}";
        return ['text' => $msg, 'payload' => null];
    }

    // 2. Intent Jadwal Siaran
    if (preg_match('/(jadwal|siaran|on air|on-air|lineup|acara|program)/i', $lower) && !preg_match('/(pinjam|sewa|booking|ajukan)/i', $lower)) {
        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $targetDay = hariIndonesia();
        $dayLabel = 'hari ini (' . $targetDay . ')';
        if (str_contains($lower, 'besok')) {
            $targetDay = hariIndonesia(date('Y-m-d', strtotime('+1 day')));
            $dayLabel = 'besok (' . $targetDay . ')';
        } else {
            foreach ($days as $d) {
                if (str_contains($lower, mb_strtolower($d))) {
                    $targetDay = $d;
                    $dayLabel = 'hari ' . $d;
                    break;
                }
            }
        }

        $st = $pdo->prepare("SELECT program_title, host_name, start_time, end_time, studio_room, status FROM broadcast_schedules WHERE day_of_week = ? ORDER BY start_time ASC");
        $st->execute([$targetDay]);
        $rows = $st->fetchAll();

        if (empty($rows)) {
            return [
                'text' => "Berdasarkan basis data jadwal MMTC Radio 107.7 FM, belum ada program siaran terjadwal untuk {$dayLabel}. Silakan cek hari Senin s.d. Sabtu di tab Siaran.",
                'payload' => null,
            ];
        }

        $lines = ["Berikut jadwal siaran resmi MMTC Radio 107.7 FM untuk {$dayLabel}:"];
        foreach ($rows as $r) {
            $tag = $r['status'] === 'on_air' ? '🔴 LIVE ON AIR' : '🕒 Terjadwal';
            $jam = substr($r['start_time'], 0, 5) . ' - ' . substr($r['end_time'], 0, 5) . ' WIB';
            $lines[] = "• {$jam} | {$r['program_title']} ({$r['host_name']}) — {$r['studio_room']} [{$tag}]";
        }
        return ['text' => implode("\n", $lines), 'payload' => null];
    }

    // 3. Intent Cek Kuota / Stok (tanpa aksi pinjam)
    if (preg_match('/(cek\s*kuota|cek\s*stok|stok|tersedia|ada berapa|katalog|daftar alat)/i', $lower) && !preg_match('/(pinjam|sewa|booking|ajukan)/i', $lower)) {
        $eq = rahmatFindEquipment($pdo, $userMessage);
        if ($eq) {
            $avail = getCurrentAvailableUnits($pdo, $eq);
            return [
                'text' => "Berdasarkan data real-time Equipment Vault:\n• {$eq['name']} ({$eq['code']})\n• Stok siap saat ini: {$avail} dari {$eq['total_units']} unit (Maintenance: {$eq['maintenance_units']} unit)\n• Lokasi: {$eq['locker_location']}\n\nJika ingin langsung meminjam, ketik misal: \"Pinjam 1 {$eq['name']} besok 13:00-17:00 buat praktik\".",
                'payload' => null,
            ];
        }

        $all = $pdo->query('SELECT * FROM equipment ORDER BY id ASC')->fetchAll();
        $lines = ['Berikut ringkasan stok real-time Equipment Vault MMTC Radio:'];
        foreach ($all as $item) {
            $avail = getCurrentAvailableUnits($pdo, $item);
            $lines[] = "• {$item['name']}: {$avail}/{$item['total_units']} unit siap";
        }
        return ['text' => implode("\n", $lines), 'payload' => null];
    }

    // 4. Intent Booking / Ubah Parameter Jadwal
    $isBookingIntent = preg_match('/(pinjam|sewa|booking|ajukan|butuh|pakai|ganti jam|ubah jam|ubah jadwal)/i', $lower) || ($prevDraft !== null && preg_match('/\d{1,2}[:.]\d{2}/', $lower));
    if ($isBookingIntent) {
        $slots = rahmatExtractBookingSlots($pdo, $userMessage, $prevDraft);
        if (!$slots['equipment']) {
            $all = $pdo->query('SELECT name FROM equipment ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
            return [
                'text' => "Siap {$user['nama']}! Alat apa yang ingin Anda pinjam? Sebutkan nama alat, jumlah unit, tanggal/jam, dan keperluannya.\n\nAlat tersedia di Vault: " . implode(', ', $all) . ".\nContoh: \"Pinjam 2 Mic Wireless besok jam 13:00-17:00 buat podcast\"",
                'payload' => null,
            ];
        }

        $eq = $slots['equipment'];
        $startDt = "{$slots['date']} {$slots['start_time']}:00";
        $endDt = "{$slots['date']} {$slots['end_time']}:00";

        $conflict = detectLoanConflict($pdo, [
            'equipment_id' => $eq['id'],
            'quantity' => $slots['quantity'],
            'start_datetime' => $startDt,
            'end_datetime' => $endDt,
        ]);

        $availForSlot = $conflict['available_for_slot'];

        if ($availForSlot < $slots['quantity']) {
            $msg = "Maaf {$user['nama']}, untuk {$eq['name']} pada " . formatTanggalIndo($startDt, false) . " ({$slots['start_time']}-{$slots['end_time']} WIB), stok tersisa {$availForSlot} unit (Anda membutuhkan {$slots['quantity']} unit).";
            if ($conflict['suggestion']) {
                $msg .= "\n💡 Saran Rahmat: {$conflict['suggestion']}.";
            }
            return ['text' => $msg, 'payload' => null];
        }

        $hours = max(1, (int) round((strtotime($endDt) - strtotime($startDt)) / 3600));
        $payload = [
            'status' => 'draft',
            'equipment_id' => (int) $eq['id'],
            'equipment_name' => $eq['name'],
            'equipment_badge' => $eq['badge_label'],
            'quantity' => $slots['quantity'],
            'available_for_slot' => $availForSlot,
            'date' => $slots['date'],
            'date_label' => hariIndonesia($slots['date']) . ', ' . formatTanggalIndo($slots['date'], false),
            'start_time' => $slots['start_time'],
            'end_time' => $slots['end_time'],
            'start_datetime' => $startDt,
            'end_datetime' => $endDt,
            'duration_hours' => $hours,
            'purpose' => $slots['purpose'],
            'notes' => $slots['notes'],
            'conflict_warning' => $conflict['schedule_conflict'] ? $conflict['reason'] : null,
            'ticket_code' => null,
        ];

        $replyText = "Siap {$user['nama']}! Saya telah mengecek ketersediaan di Inventaris Vault MMTC Radio secara real-time. "
                   . "Stok {$eq['name']} tersedia {$availForSlot} unit untuk jadwal tersebut.";
        if ($conflict['schedule_conflict']) {
            $replyText .= " Catatan: {$conflict['reason']}";
        }

        return ['text' => $replyText, 'payload' => $payload];
    }

    // 5. Fallback ramah & grounded
    return [
        'text' => "Halo {$user['nama']}! Saya Rahmat, asisten studio MMTC Radio 107.7 FM. Saya hanya menjawab berdasarkan data resmi database studio.\n\nCoba ketik salah satu:\n• \"Jadwal Siaran Hari Ini\"\n• \"Cek Kuota Zoom H6\"\n• \"Pinjam 2 Mic Wireless besok jam 13:00-17:00 buat podcast\"\n• \"Aturan Peminjaman Mahasiswa\"",
        'payload' => null,
    ];
}

