# Rencana Arsitektur & Implementasi Sistem — SiRahmat

## 1. Daftar Fitur (Scope Lengkap)
1. **Autentikasi & Manajemen Sesi (`FR-01`)**:
   - Login berbasis email/username & password (`password_verify`), registrasi akun Mahasiswa baru, regenerasi session ID saat login, proteksi CSRF di semua form POST, dan Logout aman.
2. **Broadcast Hub & Schedule Portal (`FR-02` / SCR-01)**:
   - Hero carousel program siaran *LIVE ON-AIR* & unggulan berikutnya dengan equalizer animasi.
   - Filter jadwal per hari (`Hari Ini`, `Senin`–`Sabtu`) dan tab/modal `Profil Radio` (`radio.mmtc.ac.id`).
   - Horizontal rail *Peralatan Siap Pinjam* dengan indikator progres stok.
   - Modal detail program siaran (host, deskripsi, studio, waktu).
3. **Equipment Vault — Katalog Inventaris (`FR-03` / SCR-02)**:
   - Pencarian real-time/submit berdasarkan nama/kode/deskripsi alat.
   - Filter kategori (`Mikrofon`, `Audio Recorder`, `Mixer & Interface`, `Headphone`, `Kabel & Stand`), filter toggle `Siap Pinjam`, pengurutan (`Stok Terbanyak`, `Stok Kritis`, `Nama A-Z`), dan **pagination**.
   - Telemetri jumlah unit siap & maintenance dari database.
4. **Equipment Detail & Direct Booking Form (`FR-05` / SCR-04)**:
   - Header visual full-bleed, 3 kartu spesifikasi teknis, daftar kelengkapan paket loker.
   - Mini kalender 6 hari ke depan & matriks 4 blok slot waktu harian hasil perhitungan real-time overlap booking & jadwal siaran.
   - Formulir pengajuan peminjaman resmi: validasi jumlah unit (`1..stok tersedia pada slot`), durasi maksimal 3 hari kerja, jam operasional Vault (`08:00–21:00`), keperluan, catatan dosen/MK, dan upload opsional surat pengantar (`pdf/jpg/png`, max 2MB).
5. **AI Agent "Rahmat" Studio Chat (`FR-04` / SCR-03)**:
   - Percakapan persisten tersimpan di database (`chat_messages`).
   - Quick prompts, panduan format pinjam modal, input chat + dukungan suara (opsional Web Speech API).
   - Engine grounded database: Q&A jadwal siaran, cek stok alat, cek aturan/profil radio, serta **Slot-Filling Booking** (alat, unit, tanggal & jam mulai/selesai, keperluan) yang menghasilkan *Booking Summary Card* interaktif untuk konfirmasi 1-klik.
6. **Loan Tracking & Activity Hub (`FR-06`, `FR-08` / SCR-05)**:
   - Tab `Pengajuan Aktif`, `Riwayat` (dengan pencarian & pagination), dan `Ditolak`.
   - 4-Stage Stepper Lifecycle (`Diajukan` → `Disetujui` → `Dipinjam` → `Kembali`), live countdown timer batas pengembalian, notifikasi in-app (termasuk deteksi H-2 jam sebelum tenggat dan status terlambat otomatis).
   - Modal Tiket Barcode unik per peminjaman + halaman/cetak bukti pengajuan.
   - Aksi mahasiswa pada tiket `Pending`: Ubah Jadwal atau Batalkan Pengajuan.
   - Tampilan transparan alasan penolakan dari admin + shortcut ajukan ulang ke Rahmat AI.
7. **Admin Dispatch, Approval & Master Management (`FR-07` / SCR-06)**:
   - **Dispatch Deck**: KPI real-time (Antrean Pending, Aktif Dipinjam, Bentrok Terdeteksi), toggle Auto-Check Bentrok, tab filter (`Perlu Tindakan`, `Siap Checkout Fisik`, `Sedang Dipinjam / Pengembalian`, `Semua Log`), pencarian & pagination.
   - **Anti-Double Booking Guard**: Menghitung sisa stok real-time pada rentang waktu pengajuan & deteksi overlap siaran prioritas; mengunci tombol Setujui bila bentrok dan menampilkan rekomendasi Rahmat Agent.
   - **Modal Tolak & Beri Alasan**: Pilihan alasan preset, catatan khusus, dan opsi rekomendasikan alat alternatif.
   - **Verifikasi Serah Terima (Checkout) & Pengembalian (Check-in)**: Validasi kode tiket/barcode sebelum menyerahkan kunci loker & unit, serta pencatatan kondisi alat saat kembali.
   - **CRUD Jadwal Siaran**: Tambah, edit, hapus, dan set status `on_air`/`terjadwal`/`selesai`.
   - **CRUD Inventaris Alat**: Tambah, edit, hapus alat, kelola stok total, maintenance, unit khusus studio, lokasi loker, upload foto alat.
   - **Log & Audit + Ekspor CSV**: Riwayat aksi admin/sistem dan unduh CSV master inventaris & peminjaman.

---

## 2. Skema Database (ERD Teks — Database `sirahmat`, `utf8mb4_unicode_ci`)

```text
[users] 1 ────< [loans] >──── 1 [equipment]
   │               │
   │               ├──< [notifications]
   │               └──< [audit_logs]
   ├──< [chat_messages]
   └──< [audit_logs]

[radio_profile] (konfigurasi tunggal stasiun)
[broadcast_schedules] (jadwal siaran mingguan & status on-air)
```

### Rincian Tabel
1. **`users`**
   - `id` INT PK AI
   - `nama` VARCHAR(120) NOT NULL
   - `username` VARCHAR(60) UNIQUE NOT NULL
   - `email` VARCHAR(120) UNIQUE NOT NULL
   - `password_hash` VARCHAR(255) NOT NULL
   - `role` ENUM('mahasiswa','admin') NOT NULL DEFAULT 'mahasiswa'
   - `nim` VARCHAR(40) NULL
   - `divisi_prodi` VARCHAR(100) NULL
   - `no_hp` VARCHAR(30) NULL
   - `avatar` VARCHAR(255) NULL
   - `is_active` TINYINT(1) NOT NULL DEFAULT 1
   - `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP

2. **`radio_profile`**
   - `id` INT PK AI
   - `station_name` VARCHAR(100) NOT NULL
   - `frequency` VARCHAR(30) NOT NULL
   - `tagline` VARCHAR(160) NOT NULL
   - `website_url` VARCHAR(120) NOT NULL
   - `studio_location` VARCHAR(200) NOT NULL
   - `vault_hours` VARCHAR(100) NOT NULL
   - `max_loan_days` INT NOT NULL DEFAULT 3
   - `about_text` TEXT NOT NULL
   - `loan_rules` TEXT NOT NULL
   - `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

3. **`broadcast_schedules`**
   - `id` INT PK AI
   - `program_title` VARCHAR(140) NOT NULL
   - `host_name` VARCHAR(120) NOT NULL
   - `genre` VARCHAR(80) NOT NULL
   - `day_of_week` ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL
   - `start_time` TIME NOT NULL
   - `end_time` TIME NOT NULL
   - `studio_room` VARCHAR(80) NOT NULL DEFAULT 'Studio Utama 107.7 FM'
   - `status` ENUM('on_air','terjadwal','selesai') NOT NULL DEFAULT 'terjadwal'
   - `is_priority_event` TINYINT(1) NOT NULL DEFAULT 0
   - `thumbnail` VARCHAR(255) NULL
   - `description` TEXT NULL
   - `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
   - INDEX (`day_of_week`, `status`)

4. **`equipment`**
   - `id` INT PK AI
   - `code` VARCHAR(30) UNIQUE NOT NULL
   - `name` VARCHAR(140) NOT NULL
   - `category` ENUM('Mikrofon','Audio Recorder','Mixer & Interface','Headphone','Kabel & Stand') NOT NULL
   - `badge_label` VARCHAR(40) NOT NULL
   - `short_desc` VARCHAR(200) NOT NULL
   - `spec_1_label` VARCHAR(50) NULL, `spec_1_value` VARCHAR(60) NULL, `spec_1_sub` VARCHAR(60) NULL
   - `spec_2_label` VARCHAR(50) NULL, `spec_2_value` VARCHAR(60) NULL, `spec_2_sub` VARCHAR(60) NULL
   - `spec_3_label` VARCHAR(50) NULL, `spec_3_value` VARCHAR(60) NULL, `spec_3_sub` VARCHAR(60) NULL
   - `kit_items` TEXT NULL (JSON/baris kelengkapan paket)
   - `locker_location` VARCHAR(80) NOT NULL
   - `total_units` INT NOT NULL DEFAULT 1
   - `maintenance_units` INT NOT NULL DEFAULT 0
   - `is_studio_only` TINYINT(1) NOT NULL DEFAULT 0
   - `image` VARCHAR(255) NULL
   - `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
   - INDEX (`category`)

5. **`loans`**
   - `id` INT PK AI
   - `ticket_code` VARCHAR(32) UNIQUE NOT NULL (mis. `MMTC-2026-0812`)
   - `user_id` INT NOT NULL FK → `users(id)` ON DELETE CASCADE
   - `equipment_id` INT NOT NULL FK → `equipment(id)` ON DELETE RESTRICT
   - `quantity` INT NOT NULL DEFAULT 1
   - `start_datetime` DATETIME NOT NULL
   - `end_datetime` DATETIME NOT NULL
   - `purpose` VARCHAR(120) NOT NULL
   - `notes` TEXT NULL
   - `attachment_path` VARCHAR(255) NULL
   - `status` ENUM('pending','disetujui','dipinjam','dikembalikan','terlambat','ditolak','dibatalkan') NOT NULL DEFAULT 'pending'
   - `rejection_reason` TEXT NULL
   - `alternative_note` TEXT NULL
   - `approved_by` INT NULL FK → `users(id)` ON DELETE SET NULL
   - `approved_at` DATETIME NULL
   - `checked_out_at` DATETIME NULL
   - `returned_at` DATETIME NULL
   - `return_condition` VARCHAR(120) NULL
   - `source` ENUM('form','rahmat_ai') NOT NULL DEFAULT 'form'
   - `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
   - INDEX (`status`, `start_datetime`, `end_datetime`), INDEX (`user_id`), INDEX (`equipment_id`)

6. **`chat_messages`**
   - `id` INT PK AI
   - `user_id` INT NOT NULL FK → `users(id)` ON DELETE CASCADE
   - `sender` ENUM('user','rahmat') NOT NULL
   - `message_text` TEXT NOT NULL
   - `booking_payload` TEXT NULL (JSON 5 slot booking + status konfirmasi)
   - `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
   - INDEX (`user_id`, `created_at`)

7. **`notifications`**
   - `id` INT PK AI
   - `user_id` INT NOT NULL FK → `users(id)` ON DELETE CASCADE
   - `loan_id` INT NULL FK → `loans(id)` ON DELETE CASCADE
   - `title` VARCHAR(120) NOT NULL
   - `message` TEXT NOT NULL
   - `type` ENUM('info','approved','rejected','reminder','conflict') NOT NULL DEFAULT 'info'
   - `is_read` TINYINT(1) NOT NULL DEFAULT 0
   - `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
   - INDEX (`user_id`, `is_read`)

8. **`audit_logs`**
   - `id` INT PK AI
   - `actor_user_id` INT NULL FK → `users(id)` ON DELETE SET NULL
   - `action` VARCHAR(80) NOT NULL
   - `entity_type` VARCHAR(40) NOT NULL
   - `entity_id` INT NULL
   - `details` TEXT NOT NULL
   - `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
   - INDEX (`entity_type`, `created_at`)

---

## 3. Struktur Folder Proyek
```text
sirahmat/
├── assets/
│   ├── css/app.css                # Custom styles, broadcast glow, scrollbar, fallback icons/theme
│   ├── js/app.js                  # Interaksi umum (modal, toast, countdown, slot picker, chat AJAX)
│   └── img/                       # Aset lokal gambar alat, host/program, avatar, logo MMTC Radio
├── config/
│   ├── app.php                    # Konfigurasi aplikasi, base URL, batas upload, pengaturan timezone
│   └── database.php               # Koneksi PDO MySQL (menggunakan env/config terpisah)
├── database/
│   ├── schema.sql                 # DDL lengkap CREATE DATABASE + tabel + index + FK
│   └── seed.sql                   # Data contoh realistis & akun demo Mahasiswa & Admin
├── docs/
│   ├── ringkasan-kb.md
│   ├── inventaris-halaman.md
│   ├── pertanyaan-terbuka.md
│   ├── rencana.md
│   └── laporan-pengujian.md       # Diisi setelah Fase 3
├── includes/
│   ├── auth.php                   # Session aman, helper login/logout, CSRF, guard role
│   ├── helpers.php                # Sanitasi output, format tanggal ID, hitungan stok & bentrok
│   ├── header.php                 # Top bar reusable (mode Dark Student & mode Admin)
│   ├── sidebar.php                # Navigasi responsif (Desktop Rail / Drawer + Mobile Bottom Nav)
│   └── footer.php                 # Penutup layout, toast container, script global
├── modules/
│   ├── equipment/
│   │   ├── index.php              # SCR-02 Equipment Vault (search, filter, sort, pagination)
│   │   ├── detail.php             # SCR-04 Detail Alat + Slot Matrix + Direct Booking Form
│   │   └── check_availability.php # Endpoint JSON cek ketersediaan slot real-time
│   ├── rahmat/
│   │   ├── index.php              # SCR-03 AI Agent "Rahmat" Studio Chat
│   │   ├── engine.php             # Grounded NLU & Slot-Filling Engine
│   │   └── api.php                # Endpoint POST pesan chat, reset, & konfirmasi tiket
│   ├── loans/
│   │   ├── index.php              # SCR-05 Loan Tracking & Activity Hub
│   │   ├── action.php             # POST ubah jadwal, batalkan pengajuan, tandai notif dibaca
│   │   └── print_pass.php         # Bukti pengajuan / Surat Pengantar siap cetak PDF
│   └── admin/
│       ├── dispatch.php           # SCR-06 Admin Dispatch & Approval Deck
│       ├── action.php             # POST approve, reject, tawar alternatif, checkout, return
│       ├── schedules.php          # CRUD Jadwal Siaran + Toggle ON-AIR
│       ├── equipment.php          # CRUD Inventaris Alat
│       └── audit.php              # Log Audit & Ekspor CSV Master
├── uploads/
│   ├── attachments/               # Upload surat pengantar mahasiswa
│   └── equipment/                 # Upload foto alat admin
├── index.php                      # SCR-01 Broadcast Hub & Schedule Portal
├── login.php                      # Halaman Masuk (Mahasiswa & Staf Admin)
├── register.php                   # Halaman Daftar Akun Mahasiswa
├── logout.php                     # Proses Logout aman (POST/CSRF atau destroy session)
└── README.md                      # Panduan instalasi XAMPP, akun demo, daftar fitur
```

---

## 4. Routing & Matriks Hak Akses per Role

| Route | Deskripsi | Guest (Belum Login) | Mahasiswa | Admin (Staf Teknik) |
|---|---|---|---|---|
| `/login.php` | Form masuk + info akun demo | ✅ Akses | ↪ Redirect ke home | ↪ Redirect ke dispatch |
| `/register.php` | Pendaftaran akun mahasiswa | ✅ Akses | ↪ Redirect ke home | ↪ Redirect ke dispatch |
| `/logout.php` | Keluar sesi | ↪ Login | ✅ Akses | ✅ Akses |
| `/index.php` | SCR-01 Broadcast Hub & Jadwal | ↪ Login | ✅ Akses | ✅ Akses |
| `/modules/equipment/index.php` | SCR-02 Equipment Vault | ↪ Login | ✅ Akses | ✅ Akses |
| `/modules/equipment/detail.php` | SCR-04 Detail & Ajukan Pinjam | ↪ Login | ✅ Akses (Ajukan) | ✅ Akses (Lihat) |
| `/modules/rahmat/index.php` | SCR-03 Chat AI Rahmat | ↪ Login | ✅ Akses | ✅ Akses |
| `/modules/loans/index.php` | SCR-05 Pelacakan Peminjaman | ↪ Login | ✅ Akses (Milik sendiri) | ↪ Arahkan ke Dispatch |
| `/modules/loans/action.php` | Ubah/Batal Pengajuan Pending | ❌ 403/Redirect | ✅ Akses (Hanya milik sendiri) | ❌ 403 |
| `/modules/admin/dispatch.php` | SCR-06 Admin Dispatch Deck | ↪ Login | ❌ **403 Ditolak** | ✅ Akses penuh |
| `/modules/admin/action.php` | Approve/Reject/Checkout/Return | ❌ 403 | ❌ **403 Ditolak** | ✅ Akses penuh |
| `/modules/admin/schedules.php` | CRUD Jadwal Siaran | ↪ Login | ❌ **403 Ditolak** | ✅ Akses penuh |
| `/modules/admin/equipment.php` | CRUD Inventaris Alat | ↪ Login | ❌ **403 Ditolak** | ✅ Akses penuh |
| `/modules/admin/audit.php` | Log Audit & Ekspor CSV | ↪ Login | ❌ **403 Ditolak** | ✅ Akses penuh |

