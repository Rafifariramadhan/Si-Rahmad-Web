-- ============================================================
-- Seed Data Realistis: SiRahmat (MMTC Radio 107.7 FM)
-- Akun Demo:
--   Mahasiswa : raka@mmtc.ac.id / mahasiswa123
--   Mahasiswa : dimas@mmtc.ac.id / mahasiswa123
--   Mahasiswa : sarah@mmtc.ac.id / mahasiswa123
--   Admin     : nadya@mmtc.ac.id / admin123
-- ============================================================

USE `sirahmat`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `audit_logs`;
TRUNCATE TABLE `notifications`;
TRUNCATE TABLE `chat_messages`;
TRUNCATE TABLE `loans`;
TRUNCATE TABLE `equipment`;
TRUNCATE TABLE `broadcast_schedules`;
TRUNCATE TABLE `radio_profile`;
TRUNCATE TABLE `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users
INSERT INTO `users` (`id`, `nama`, `username`, `email`, `password_hash`, `role`, `nim`, `divisi_prodi`, `no_hp`, `avatar`, `is_active`) VALUES
(1, 'Raka Adhitya', 'raka', 'raka@mmtc.ac.id', '$2y$10$MdrRu5UXcSKqFqljeQrCc.yrjTQ3//bcLws9XJkYOJkV.LCAo8zqS', 'mahasiswa', '22/MMTC/04812', 'Manajemen Produksi Siaran', '081228110481', 'assets/img/avatar-raka.jpg', 1),
(2, 'Dimas Kurniawan', 'dimas', 'dimas@mmtc.ac.id', '$2y$10$MdrRu5UXcSKqFqljeQrCc.yrjTQ3//bcLws9XJkYOJkV.LCAo8zqS', 'mahasiswa', '22/MMTC/04910', 'Teknik Produksi Penyiaran', '081228110491', 'assets/img/avatar-dimas.jpg', 1),
(3, 'Sarah Bella', 'sarah', 'sarah@mmtc.ac.id', '$2y$10$MdrRu5UXcSKqFqljeQrCc.yrjTQ3//bcLws9XJkYOJkV.LCAo8zqS', 'mahasiswa', '21/MMTC/04620', 'Podcaster Club STMM', '081228110462', 'assets/img/avatar-sarah.jpg', 1),
(4, 'Nadya (Staf Teknik)', 'nadya', 'nadya@mmtc.ac.id', '$2y$10$0WbBRF/swzkKmr8i98EUz.Y65t5H/hEJW7wwx.qIoXhwm8SFQPG3C', 'admin', 'STAF-TEK-01', 'Divisi Teknik & Program MMTC Radio', '081126401077', 'assets/img/avatar-sarah.jpg', 1);

-- 2. Profil Stasiun Radio (radio.mmtc.ac.id)
INSERT INTO `radio_profile` (`id`, `station_name`, `frequency`, `tagline`, `website_url`, `studio_location`, `vault_hours`, `max_loan_days`, `about_text`, `loan_rules`) VALUES
(1, 'MMTC RADIO', '107.7 FM', 'Suara Kreatif Kampus STMM Yogyakarta', 'https://radio.mmtc.ac.id', 'Gedung Divisi Teknik Siaran MMTC Lt. 1 (Samping Studio 2 FM), Jl. Magelang Km. 6 Yogyakarta', 'Senin–Sabtu, 08:00 - 21:00 WIB (Tutup 21:00+)', 3,
'MMTC Radio 107.7 FM adalah stasiun radio komunitas edukasi resmi di bawah Sekolah Tinggi Multi Media (STMM) MMTC Yogyakarta. Dikelola oleh Divisi Teknik & Program bersama mahasiswa lintas program studi sebagai laboratorium penyiaran, produksi audio, podcast, serta liputan informasi kampus.',
'1. Peminjaman mahasiswa maksimal 3 hari kerja per pengajuan.\n2. Wajib mencantumkan keperluan & nama dosen pengampu/mata kuliah (dapat melampirkan surat pengantar).\n3. Pengambilan dan pengembalian wajib verifikasi fisik di Meja Divisi Teknik Lt. 1 dengan menunjukkan Tiket Barcode.\n4. Peralatan kategori Unit Studio (seperti Rodecaster Pro II) diprioritaskan untuk penggunaan di lingkungan studio/lab.\n5. Keterlambatan pengembalian tercatat di Log Audit Divisi Teknik.');

-- 3. Jadwal Siaran (Menggunakan hari dinamis hari ini + seluruh hari Senin–Sabtu)
INSERT INTO `broadcast_schedules` (`program_title`, `host_name`, `genre`, `day_of_week`, `start_time`, `end_time`, `studio_room`, `status`, `is_priority_event`, `thumbnail`, `description`) VALUES
('Morning Vibes STMM', 'Dimas Wicaksono & Sarah Bella', 'Pop & Talk', ELT(DAYOFWEEK(CURDATE()), 'Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), '08:00:00', '10:30:00', 'Studio Utama 107.7 FM', 'on_air', 0, 'assets/img/prog-morning-vibes.jpg', 'Program sapaan pagi mahasiswa STMM dengan berita kampus terkini, request lagu pop & obrolan ringan lintas prodi.'),
('Campus Beat Chart', 'Rian Pratama', 'Top 20 Hits', ELT(DAYOFWEEK(CURDATE()), 'Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), '11:00:00', '13:00:00', 'Studio 2 FM', 'terjadwal', 0, 'assets/img/prog-campus-beat.jpg', 'Tangga lagu pilihan mahasiswa MMTC Radio dilengkapi ulasan rilisan musik terbaru dan trivia musisi.'),
('Ruang Diskusi MMTC', 'Divisi Redaksi', 'Isu Kampus', ELT(DAYOFWEEK(CURDATE()), 'Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), '14:00:00', '16:00:00', 'Studio Utama 107.7 FM', 'terjadwal', 0, 'assets/img/prog-ruang-diskusi.jpg', 'Talkshow interaktif membahas karya tugas akhir, industri penyiaran digital, dan agenda akademik STMM.'),
('Senja Indie Jogja', 'Aditia Putra', 'Acoustic & Chill', ELT(DAYOFWEEK(CURDATE()), 'Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), '16:30:00', '18:30:00', 'Studio 2 FM', 'terjadwal', 0, 'assets/img/prog-senja-indie.jpg', 'Kurasi musik indie lokal Yogyakarta dan sesi live acoustic bareng musisi mahasiswa.'),
('Siaran Khusus Wisuda STMM', 'Tim Produksi Utama', 'Special Event On-Air', ELT(DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 1 DAY)), 'Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), '13:30:00', '16:30:00', 'Studio Utama 107.7 FM', 'terjadwal', 1, 'assets/img/prog-ruang-diskusi.jpg', 'Liputan langsung dan siaran khusus prosesi wisuda STMM Yogyakarta. Peralatan field recorder & studio diprioritaskan.'),
('Soundcheck Senin Pagi', 'Nadia Putri', 'Indie & Talk', 'Senin', '09:00:00', '11:00:00', 'Studio Utama 107.7 FM', 'terjadwal', 0, 'assets/img/prog-morning-vibes.jpg', 'Pembuka pekan dengan informasi UKM, jadwal praktik studio, dan playlist semangat.'),
('Tech & Broadcast Lab', 'Anselmus Bagas', 'Podcast & Tech', 'Selasa', '13:00:00', '15:00:00', 'Studio 2 FM', 'terjadwal', 0, 'assets/img/prog-ruang-diskusi.jpg', 'Kupas tuntas teknologi audio modern, teknik mikropodcast, dan manajemen produksi radio.'),
('Jumat Akustik MMTC', 'Rafif & Herka', 'Live Session', 'Jumat', '15:00:00', '17:00:00', 'Studio Utama 107.7 FM', 'terjadwal', 0, 'assets/img/prog-senja-indie.jpg', 'Sesi jamming akustik langsung dari studio bersama band dan solois mahasiswa STMM.'),
('Sabtu Malam Nostalgia', 'Hazza Mahir', 'Classic Hits', 'Sabtu', '19:00:00', '21:00:00', 'Studio 2 FM', 'terjadwal', 0, 'assets/img/prog-campus-beat.jpg', 'Memutar lagu-lagu era 90-an dan 2000-an menemani akhir pekan pendengar setia 107.7 FM.');

-- 4. Inventaris Alat (Equipment Vault)
INSERT INTO `equipment` (`id`, `code`, `name`, `category`, `badge_label`, `short_desc`, `spec_1_label`, `spec_1_value`, `spec_1_sub`, `spec_2_label`, `spec_2_value`, `spec_2_sub`, `spec_3_label`, `spec_3_value`, `spec_3_sub`, `kit_items`, `locker_location`, `total_units`, `maintenance_units`, `is_studio_only`, `image`) VALUES
(1, 'EQ-MIC-01', 'Rode Wireless GO II Dual', 'Mikrofon', 'WIRELESS MIC', 'Dual transmitter, 200m range, internal rec', 'Transmisi', '2.4GHz', '200m Range', 'Daya Tahan', '7 Jam', 'USB-C Fast', 'Rekaman', 'Dual-Ch', 'Onboard 40h', '2x Transmitter (TX)\n1x Receiver (RX)\n2x Furry Windshield\n1x Kabel SC5 3.5mm TRS\n1x Hardcase Pouch Zipper Kedap Udara', 'Loker #01 (Teknik)', 4, 0, 0, 'assets/img/eq-rode-wireless.jpg'),
(2, 'EQ-REC-01', 'Zoom H6 Handy Recorder', 'Audio Recorder', 'RECORDER', '6-track simultaneous, interchangeable capsule', 'Kanal Input', '6-Track', '4x XLR/TRS', 'Resolusi', '24-Bit', '96 kHz WAV', 'Kapsul', 'XYH-6', 'Stereo Mic', '1x Unit Zoom H6\n1x Kapsul XY Stereo\n1x SD Card 32GB Class 10\n4x Baterai AA Rechargeable\n1x Hardcase Pelindung', 'Loker #02 (Teknik)', 2, 0, 0, 'assets/img/eq-zoom-h6.jpg'),
(3, 'EQ-MIC-02', 'Shure SM7B Broadcast Mic', 'Mikrofon', 'DYNAMIC MIC', 'Cardioid studio classic, pop filter included', 'Pola Polar', 'Cardioid', 'Dynamic Vocal', 'Impedansi', '150 Ohm', 'XLR Balanced', 'Respon', '50Hz-20kHz', 'Bass Roll-off', '1x Shure SM7B Mic\n1x Close-Talk Windscreen\n1x Kabel XLR 3m Neutrik\n1x Desk Boom Stand Heavy Duty', 'Loker #04 (Teknik)', 3, 0, 0, 'assets/img/eq-shure-sm7b.jpg'),
(4, 'EQ-MIX-01', 'Rodecaster Pro II Console', 'Mixer & Interface', 'MIXER', '4 combo inputs, SMART pads, dual USB-C', 'Preamp', 'Revolution', '76dB Gain', 'Input Mic', '4 Combo', 'Neutrik XLR', 'Output', 'Dual USB-C', 'Bluetooth 5.0', '1x Unit Rodecaster Pro II\n1x Adaptor Power USB-C PD 30W\n2x Kabel USB-C to USB-C\n1x MicroSD 64GB Terpasang', 'Meja Kontrol Studio 2', 1, 0, 1, 'assets/img/eq-rodecaster.jpg'),
(5, 'EQ-HDP-01', 'Sony MDR-7506 Monitor', 'Headphone', 'HEADPHONE', 'Closed-back studio standard, 40mm driver', 'Driver', '40mm', 'Neodymium', 'Impedansi', '63 Ohm', 'Coiled Cable', 'Konektor', '3.5mm+6.3', 'Gold Plated', '1x Headphone Sony MDR-7506\n1x Adapter Jack 6.3mm Stereo\n1x Soft Carrying Pouch', 'Loker #05 (Teknik)', 6, 1, 0, 'assets/img/eq-sony-mdr.jpg'),
(6, 'EQ-MIC-03', 'Sennheiser EW 100 G4', 'Mikrofon', 'WIRELESS SET', 'UHF wireless lavalier bodypack set profesional', 'Frekuensi', 'UHF Band', '100m Range', 'Daya', '2x AA', '8 Jam Aktif', 'Kanal', '1680 Freq', 'Auto Scan', '1x Receiver EM 100 G4\n1x Bodypack Transmitter SK 100\n1x Clip-on Lavalier ME 2-II\n1x Kabel Output XLR/TRS', 'Loker #03 (Teknik)', 2, 0, 0, 'assets/img/eq-sennheiser.jpg'),
(7, 'EQ-REC-02', 'Zoom H5 Portable Recorder', 'Audio Recorder', 'RECORDER', '4-track portable recorder, alternatif ringkas H6', 'Kanal Input', '4-Track', '2x XLR/TRS', 'Resolusi', '24-Bit', '96 kHz WAV', 'Daya', '15 Jam', '2x AA / USB', '1x Unit Zoom H5\n1x Kapsul XYH-5 Shockmount\n1x SD Card 32GB\n1x Foam Windscreen', 'Loker #02 (Teknik)', 3, 1, 0, 'assets/img/eq-zoom-h6.jpg'),
(8, 'EQ-ACC-01', 'Paket Boom Arm & XLR Pro Kit', 'Kabel & Stand', 'AKSESORI', '2x Desk Boom Arm, Pop Filter & 4x Kabel XLR 5m', 'Panjang', '5 Meter', 'XLR Male-Fem', 'Mount', 'C-Clamp', 'Max 55mm', 'Bobot Max', '1.8 Kg', 'Spring Heavy', '2x Desk Boom Arm Heavy\n2x Pop Filter Dual Layer\n4x Kabel XLR Canare 5m\n1x Tas Peralatan Kanvas', 'Rak Bawah Vault', 5, 1, 0, 'assets/img/eq-shure-sm7b.jpg');

-- 5. Peminjaman Alat (Tanggal relatif terhadap CURDATE() agar selalu relevan & hidup)
INSERT INTO `loans` (`ticket_code`, `user_id`, `equipment_id`, `quantity`, `start_datetime`, `end_datetime`, `purpose`, `notes`, `status`, `rejection_reason`, `alternative_note`, `approved_by`, `approved_at`, `checked_out_at`, `returned_at`, `return_condition`, `source`) VALUES
-- Tiket 1 (Raka - Sedang Dipinjam hari ini, batas kembali 3 jam dari sekarang agar countdown & reminder H-2 aktif)
('MMTC-2026-0812', 1, 1, 1, DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_ADD(NOW(), INTERVAL 3 HOUR), 'Produksi Siaran On-Air MMTC', 'Produksi Feature Dokumenter Radio - Lab B (Bpk. Danang)', 'dipinjam', NULL, NULL, 4, DATE_SUB(NOW(), INTERVAL 3 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL, NULL, 'form'),

-- Tiket 2 (Raka - Pending untuk besok)
('MMTC-2026-0819', 1, 2, 1, CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 09:00:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 13:00:00'), 'Liputan Berita Kampus Terbuka', 'Siaran Outdoor Kampus - Liputan Mahasiswa Baru', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'rahmat_ai'),

-- Tiket 3 (Raka - Ditolak kemarin dengan alasan transparan FR-06)
('MMTC-2026-0798', 1, 3, 1, CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 17:00:00'), 'Tugas Praktik Mata Kuliah', 'Praktik Teknik Vokal Studio', 'ditolak', 'Alat diprioritaskan untuk Siaran Khusus On-Air Wisuda STMM di Studio Utama. Silakan gunakan Zoom H5 / mic cadangan atau ajukan kembali setelah 16:00 WIB.', 'Rekomendasi alternatif: Zoom H5 Portable Recorder atau Shure SM7B setelah pukul 16:00 WIB', 4, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL, NULL, NULL, 'form'),

-- Tiket 4 (Raka - Riwayat Selesai / Dikembalikan)
('MMTC-2026-0755', 1, 5, 1, CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 10:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 16:00:00'), 'Tugas Praktik Mata Kuliah', 'Editing Audio Dokumenter MK Tata Suara', 'dikembalikan', NULL, NULL, 4, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), 'Lengkap & berfungsi normal', 'form'),

-- Tiket 5 (Dimas - Pending yang bentrok dengan Siaran Khusus Wisuda besok & kuota Zoom H6!)
('MMTC-2026-0820', 2, 2, 2, CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 14:00:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 18:00:00'), 'Produksi Siaran On-Air MMTC', 'Praktik Siaran On-Air Sore - Mata Kuliah Produksi Radio', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'form'),

-- Tiket 6 (Sarah - Disetujui, siap checkout fisik meja teknik)
('MMTC-2026-0815', 3, 3, 1, CONCAT(CURDATE(), ' 13:00:00'), CONCAT(CURDATE(), ' 18:00:00'), 'Kegiatan Acara Resmi UKM', 'Podcaster Club Episode #12 - Studio 2', 'disetujui', NULL, NULL, 4, DATE_SUB(NOW(), INTERVAL 1 HOUR), NULL, NULL, NULL, 'form'),

-- Tiket 7 (Sarah - Sedang Dipinjam Sennheiser EW 100 G4 sebanyak 2 unit sehingga stok 0/2 Dipinjam!)
('MMTC-2026-0811', 3, 6, 2, DATE_SUB(NOW(), INTERVAL 4 HOUR), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 14:00:00'), 'Liputan Berita Kampus Terbuka', 'Liputan Festival Seni STMM (2 Set Lengkap)', 'dipinjam', NULL, NULL, 4, DATE_SUB(NOW(), INTERVAL 5 HOUR), DATE_SUB(NOW(), INTERVAL 4 HOUR), NULL, NULL, 'form');

-- 6. Chat Awal Rahmat AI untuk Raka
INSERT INTO `chat_messages` (`user_id`, `sender`, `message_text`, `booking_payload`, `created_at`) VALUES
(1, 'rahmat', 'Halo Raka! 👋 Saya Rahmat, asisten studio MMTC Radio 107.7 FM. Ada yang bisa saya bantu? Mau cek jadwal siaran ON-AIR, cek stok alat di Vault, atau langsung ajukan peminjaman alat praktik?', NULL, DATE_SUB(NOW(), INTERVAL 20 MINUTE));

-- 7. Notifikasi untuk Raka & Admin
INSERT INTO `notifications` (`user_id`, `loan_id`, `title`, `message`, `type`, `is_read`) VALUES
(1, 1, 'Pengingat Pengembalian Alat', 'Tiket #MMTC-2026-0812 (Rode Wireless GO II Dual) akan jatuh tempo dalam beberapa jam ke depan. Harap kembalikan tepat waktu di Vault Lab Radio STMM.', 'reminder', 0),
(1, 3, 'Pengajuan #MMTC-2026-0798 Ditolak', 'Alat diprioritaskan untuk Siaran Khusus On-Air Wisuda STMM di Studio Utama. Anda dapat mengajukan ulang jadwal setelah 16:00 WIB.', 'rejected', 0),
(4, 5, 'Antrean Baru & Potensi Bentrok', 'Pengajuan #MMTC-2026-0820 oleh Dimas Kurniawan (Zoom H6) beririsan dengan jadwal Siaran Khusus Wisuda STMM besok.', 'conflict', 0);

-- 8. Audit Logs Awal
INSERT INTO `audit_logs` (`actor_user_id`, `action`, `entity_type`, `entity_id`, `details`) VALUES
(4, 'APPROVE_LOAN', 'loan', 1, 'Menyetujui tiket #MMTC-2026-0812 (Rode Wireless GO II Dual, 1 unit) untuk Raka Adhitya.'),
(4, 'CHECKOUT_LOAN', 'loan', 1, 'Serah terima fisik unit di Loker #01 kepada Raka Adhitya.'),
(4, 'REJECT_LOAN', 'loan', 3, 'Menolak tiket #MMTC-2026-0798 (Shure SM7B) karena prioritas Siaran Khusus Wisuda STMM.'),
(4, 'APPROVE_LOAN', 'loan', 6, 'Menyetujui tiket #MMTC-2026-0815 (Shure SM7B, 1 unit) untuk Sarah Bella, siap serah terima.'),
(4, 'CHECKOUT_LOAN', 'loan', 7, 'Serah terima 2 unit Sennheiser EW 100 G4 (#MMTC-2026-0811) kepada Sarah Bella.');

