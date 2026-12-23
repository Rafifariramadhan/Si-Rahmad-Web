# Inventaris Halaman Desain Google Stitch

Dokumen ini menginventarisasi seluruh 6 layar desain Stitch beserta fungsi, komponen UI, dan data dinamis yang harus ditampilkan.

---

## Ringkasan Layar

| ID Layar | Folder Desain | Nama Layar | Role Utama | Route Target di PHP |
|---|---|---|---|---|
| **SCR-01** | `broadcast_hub_schedule_portal_scr_01` | Broadcast Hub & Schedule Portal | Mahasiswa & Admin | `index.php` (Beranda / Siaran) |
| **SCR-02** | `equipment_vault_katalog_alat_scr_02` | Equipment Vault (Katalog Alat) | Mahasiswa (& Admin) | `modules/equipment/index.php` |
| **SCR-03** | `ai_agent_rahmat_studio_chat_scr_03` | AI Agent "Rahmat" Studio Chat | Mahasiswa | `modules/rahmat/index.php` |
| **SCR-04** | `equipment_detail_direct_form_scr_04` | Equipment Detail & Direct Form | Mahasiswa | `modules/equipment/detail.php?id=...` |
| **SCR-05** | `loan_tracking_activity_hub_scr_05` | Loan Tracking & Activity Hub | Mahasiswa | `modules/loans/index.php` |
| **SCR-06** | `admin_dispatch_approval_deck_scr_06` | Admin Dispatch & Approval Deck | Admin (Staf Teknik) | `modules/admin/dispatch.php` (+ sub-tab/halaman admin CRUD) |

---

## Detail Inventaris Per Layar

### 1. SCR-01: Broadcast Hub & Schedule Portal (`broadcast_hub_schedule_portal_scr_01`)
- **Fungsi**: Portal utama menampilkan siaran yang sedang *LIVE ON-AIR*, pintasan ke Rahmat AI Agent, cuplikan peralatan siap pinjam, daftar jadwal siaran harian, serta informasi profil stasiun radio.
- **Komponen UI**:
  - **Fixed Top Header**: Monogram logo MMTC Radio + nama stasiun (`MMTC RADIO / 107.7 FM STMM`) dengan pulsing red dot, badge role pengguna aktif (`MAHASISWA` / `STAF TEKNIK`), avatar profil pengguna + menu akun/logout & notifikasi.
  - **Top Outlined Filter Chips**: Scrollable horizontal pills (`Hari Ini`, `Senin`, `Selasa`, `Rabu`, `Kamis`, `Jumat`, `Sabtu`, `Profil Radio`).
  - **Hero Carousel (Live ON-AIR Card)**: Kartu gelap `#101010` dengan ambient crimson glow, badge `● LIVE ON AIR`, tag `107.7 FM`, judul acara, nama penyiar, jam siaran, animated equalizer bars, progress durasi siaran tipis, serta pagination dots (mendukung geser/switch jika ada beberapa program unggulan).
  - **Quick AI Assist Banner**: Kartu gradien gelap dengan ikon otak/AI cyan, status *Rahmat AI Agent*, subtitle ajakan, dan tombol `Chat →` menuju SCR-03.
  - **Section Peralatan Siap Pinjam (Horizontal Card Rail)**: Header + link `Lihat Vault →` ke SCR-02; kartu 176px berisi foto alat, badge kategori/sisa stok (`WIRELESS`, `SISA 1`), nama alat, rasio unit (`3 / 4 Unit Siap`), dan progress bar tipis (hijau aman / merah kritis). Klik kartu membuka SCR-04.
  - **Section Lineup Hari Ini (Media List Rows)**: Filter urut/jam dropdown pill, baris daftar acara berisi thumbnail, indikator pulse live, judul program, penyiar + genre, jam siaran, dan badge status (`ON AIR` merah menyala / `TERJADWAL` / `SELESAI`). Klik baris membuka **Modal Detail Program & Penyiar** atau **Modal Profil Radio** ketika chip `Profil Radio` diklik.
  - **Bottom Navigation Bar**: 4 tab utama (`Siaran`, `Vault`, `Rahmat AI`, `Pinjam`) dengan tally dot indikator aktif.
- **Data Dinamis**: Program siaran aktif & jadwal terfilter hari dari `broadcast_schedules`, 4–6 alat unggulan dari `equipment`, data profil dari `radio_profile`, dan info user login.

### 2. SCR-02: Equipment Vault — Katalog Alat (`equipment_vault_katalog_alat_scr_02`)
- **Fungsi**: Halaman katalog inventaris lengkap dengan pencarian teks, filter kategori, filter ketersediaan ("Siap Pinjam"), dan pengurutan stok.
- **Komponen UI**:
  - **Sticky Sub-Header**: Judul `Equipment Vault`, subjudul `Divisi Teknik & Logistik Siaran MMTC`, kapsul telemetri live (`X Siap • Y Maint`), serta search input dengan tombol clear (`×`).
  - **Horizontal Filter Chips Rail**: `Semua Kategori`, `Mikrofon`, `Audio Recorder`, `Mixer & Interface`, `Headphone`, `Kabel & Stand`.
  - **Utility Filter Bar**: Dropdown urutan (`Stok Terbanyak`, `Nama A-Z`, `Stok Kritis`) dan toggle switch `Siap Pinjam`.
  - **Inventory Cards List/Grid**: Kartu alat berisi thumbnail 96x96px dengan tag kategori, judul alat, badge status (`Tersedia` hijau, `Sisa 1` crimson, `Unit Studio` cyan, `Dipinjam` redup/grayscale), deskripsi 1 baris, rasio stok (`3 / 4 Unit Siap`), tombol `Pinjam Cepat →` (ke SCR-04) atau `Reservasi` (ke SCR-04 / SCR-03), serta hairline progress bar di dasar kartu.
  - **Quick Notice Banner**: Banner aturan peminjaman maksimal 3 hari kerja & izin mata kuliah + tautan `Tanya Rahmat AI`.
  - **Pagination**: Navigasi halaman bila jumlah alat melebihi batas per halaman.
- **Data Dinamis**: Daftar alat dari `equipment`, hitungan total unit siap & maintenance dari database, hasil pencarian/filter/sort/pagination via query server-side.

### 3. SCR-03: AI Agent "Rahmat" Studio Chat (`ai_agent_rahmat_studio_chat_scr_03`)
- **Fungsi**: Asisten studio berbasis percakapan untuk tanya jawab jadwal siaran, stok alat, aturan peminjaman, serta pemesanan alat berbasis *slot filling* dengan kartu konfirmasi interaktif.
- **Komponen UI**:
  - **Custom Chat Header**: Avatar Rahmat beranimasi pulse cyan-indigo-rose, badge `STUDIO BOT`, status `AI Online · Grounded to MMTC Sheets`, tombol `Panduan Format Pinjam` (membuka modal panduan).
  - **Grounding Sub-Bar**: Indikator `Database & Jadwal MMTC Radio • Sinkronisasi Real-time` dan badge `ANTI-HALUSINASI`.
  - **Quick Action Prompts Rail**: Chip sekali klik (`🎙️ Pinjam 2 Mic Wireless besok sore`, `📻 Jadwal Siaran Hari Ini`, `📋 Cek Kuota Zoom H6`, `💡 Aturan Peminjaman Mahasiswa`).
  - **Chat Stream Canvas**: Bubble pesan user (kanan) & pesan Rahmat (kiri).
  - **Booking Summary Card (FR-04)**: Kartu terstruktur di dalam bubble Rahmat berisi header `Pengajuan Tiket Pinjam` + badge stok real-time, kotak ringkasan alat & kebutuhan unit, grid `Jadwal Mulai` & `Jadwal Selesai`, blok `Keperluan Praktik` & identitas peminjam, tombol utama merah `Ya, Konfirmasi & Ajukan Tiket →` (melakukan POST ke endpoint backend untuk membuat tiket `loans` nyata!) dan tombol `Ubah Parameter / Jadwal`, serta catatan status `Pending`.
  - **Fixed Bottom Chat Input Bar**: Input pesan kapsul, tombol mikrofon (simulasi/Web Speech API jika didukung browser), dan tombol kirim crimson.
- **Data Dinamis**: Riwayat percakapan dari `chat_messages` per user, hasil parsing & query real-time terhadap `equipment`, `loans`, `broadcast_schedules`, dan `radio_profile`.

### 4. SCR-04: Equipment Detail & Direct Form (`equipment_detail_direct_form_scr_04`)
- **Fungsi**: Menampilkan visual detail peralatan, spesifikasi teknis, kelengkapan paket, matriks slot waktu ketersediaan per hari, serta formulir pengajuan peminjaman langsung (non-chat).
- **Komponen UI**:
  - **Full-Bleed Visual Hero Header**: Foto alat resolusi penuh dengan scrim gradient atas-bawah, floating back button, bookmark/share button, kategori pill, badge status, judul alat, dan label rasio stok (`3 dari 4 Unit Siap`).
  - **3 Key Specs Bento Grid**: 3 kartu spesifikasi teknis utama alat (mis. Transmisi, Daya Tahan, Rekaman).
  - **Kelengkapan Paket Vault Card**: Daftar item kelengkapan dalam box/paket beserta banner peringatan aturan peminjaman 3 hari kerja & wajib surat pengantar.
  - **Ketersediaan Slot Waktu (Mini Calendar & Density Matrix)**: Selector tanggal 5–7 hari ke depan (menampilkan jumlah slot tersedia vs `Penuh`) dan grid 4 blok jam studio (`08:00-12:00`, `13:00-17:00`, `17:00-21:00`, `21:00+ Tutup Vault`) yang dihitung dinamis dari database `loans` dan `broadcast_schedules`.
  - **Formulir Pengajuan Instan (FR-05)**:
    - Identitas Peminjam & NIM (autofill dari sesi login).
    - Stepper Jumlah Unit (`-` / `+`, dibatasi 1 s.d. stok tersedia pada slot terpilih).
    - Input Tanggal & Jam Mulai serta Tanggal & Jam Kembali (sinkron otomatis dengan slot yang diklik atau pilihan kustom, validasi ≤ 3 hari kerja).
    - Select Keperluan Peminjaman.
    - Input Catatan / Dosen Pengampu.
    - Upload Surat Pengantar / Izin Mata Kuliah (opsional file PDF/JPG/PNG max 2MB).
    - Status Validasi Otomatis Real-Time (cek bentrok via AJAX/server).
  - **Pinned Bottom CTA Bar**: Ringkasan unit terpilih + sisa stok dan tombol merah `Ajukan Peminjaman Sekarang →` + tautan `Konsultasi Rahmat AI`.
- **Data Dinamis**: Detail 1 alat dari `equipment`, daftar booking eksisting dari `loans` untuk menghitung slot per tanggal & jam, serta form submission dengan proteksi CSRF ke endpoint peminjaman.

### 5. SCR-05: Loan Tracking & Activity Hub (`loan_tracking_activity_hub_scr_05`)
- **Fungsi**: Pusat pelacakan siklus hidup peminjaman milik mahasiswa, notifikasi pengingat, transparansi alasan penolakan, tiket barcode serah terima, serta pembatalan/ubah jadwal pengajuan pending.
- **Komponen UI**:
  - **Telemetry Header**: Judul `Pelacakan & Aktivitas`, badge `Live Sync`, serta 3 Segmented Filter Tabs (`Pengajuan Aktif`, `Riwayat`, `Ditolak`) beserta badge jumlah.
  - **Notifikasi Banner / Drawer**: Pengingat H-2 jam atau update persetujuan/penolakan terbaru yang belum dibaca.
  - **Kartu Sedang Dipinjam / Disetujui**: Nomor tiket (`#MMTC-...`), badge status (`SEDANG DIPINJAM` / `DISETUJUI` / `TERLAMBAT`), detail alat & keperluan, kotak **Countdown Timer Batas Waktu Pengembalian** (realtime JS), **4-Stage Stepper Lifecycle Tracker** (`Diajukan` → `Disetujui` → `Dipinjam` → `Kembali`), tombol `Tiket Barcode` (membuka modal barcode unik tiket) dan `Tanya Rahmat`.
  - **Kartu Menunggu Persetujuan (`Pending`)**: Detail pengajuan, 4-Stage Stepper di tahap `Verifikasi Staf`, tombol `Ubah Jadwal` (modal edit tanggal/jam/keperluan) dan `Batalkan Pengajuan` (POST batal dengan konfirmasi).
  - **Kartu Ditolak (FR-06)**: Menampilkan box `Alasan Resmi Divisi Teknik` dari database dan tombol `Ajukan Ulang dengan Rekomendasi Rahmat`.
  - **Kartu Riwayat Selesai (`Dikembalikan` / `Dibatalkan`)**: Pencarian & pagination riwayat transaksi.
  - **Banner Panduan Pengambilan & Pengembalian**: Informasi lokasi Gedung Divisi Teknik Siaran MMTC Lt. 1 & tombol cetak/download bukti pengantar (halaman cetak HTML siap print/PDF).
  - **Modal Tiket Barcode**: Menampilkan SVG barcode + kode tiket unik untuk dipindai admin saat serah terima.
- **Data Dinamis**: Semua data `loans` milik user login dikelompokkan per status, ditambah `notifications` user.

### 6. SCR-06: Admin Dispatch & Approval Deck (`admin_dispatch_approval_deck_scr_06`)
- **Fungsi**: Dashboard khusus Staf Divisi Teknik untuk memproses antrean persetujuan peminjaman dengan detektor bentrok otomatis, memverifikasi serah terima fisik & pengembalian alat, serta mengelola jadwal siaran, inventaris alat, dan log audit.
- **Komponen UI**:
  - **Header Admin**: Identitas `MMTC RADIO 107.7 FM STMM`, judul `Dispatch Deck`, badge `STAF TEKNIK`, ikon notifikasi antrean pending, menu profil/logout.
  - **Operational Live Bar (`TALLY CONTROLLER`)**: Status sinkronisasi, toggle `Mode Auto-Check Bentrok` (AKTIF/NON-AKTIF).
  - **Quick Stat KPIs Grid (3 Kartu)**: `Antrean (Tiket Pending)`, `Aktif (Di Tangan / Dipinjam)`, `Bentrok (Terdeteksi)` — seluruh angka dihitung real-time dari database.
  - **Filter Tabs**: `Perlu Tindakan`, `Siap Checkout Fisik`, `Sedang Dipinjam / Kembali`, `Semua Log`, plus pencarian tiket/NIM/alat & pagination.
  - **Kartu Antrean Approval**:
    - Header nomor tiket (`#DISP-...`), tag prioritas/status, waktu pengajuan.
    - Profil peminjam (nama, NIM, keperluan), nama perangkat & jumlah unit, waktu sewa.
    - **Detektor Bentrok Otomatis**: Banner peringatan kuning/merah jika stok pada jam tersebut habis atau bertabrakan dengan jadwal On-Air/peminjaman lain, disertai **Kotak Rekomendasi Rahmat Agent** (alat alternatif yang tersedia atau pergeseran jam).
    - Jika bentrok terdeteksi & Auto-Check aktif: tombol `Setujui` terkunci, tersedia tombol `Tolak & Beri Alasan` serta `Tawar Alternatif`.
    - Jika aman (`Lolos Verifikasi`): kotak hijau kuota aman + tombol `Tolak` dan tombol merah `Setujui Peminjaman ✓`.
  - **Kartu Siap Serah Terima (`Disetujui`)**: Menampilkan info loker vault & tombol `Serah Terima Fisik / Verifikasi Barcode` (modal input/scan kode tiket untuk mengubah status menjadi `dipinjam`).
  - **Kartu Sedang Dipinjam / Terlambat**: Tombol `Proses Pengembalian Alat` (ubah status ke `dikembalikan` dengan catatan kondisi fisik).
  - **Modal Tolak & Beri Alasan**: Radio opsi alasan preset + textarea catatan resmi + checkbox sertakan rekomendasi alat alternatif Rahmat AI.
  - **Admin Bottom Nav / Navigation (4 Tab)**:
    1. `Dispatch` (Antrean approval, checkout, return)
    2. `Jadwal On-Air` (CRUD Jadwal Siaran & toggle Live On-Air)
    3. `Inventaris Vault` (CRUD Master Alat, stok, maintenance, loker)
    4. `Log & Audit` (Riwayat audit sistem, ekspor CSV master inventaris & peminjaman)
- **Data Dinamis**: Seluruh tabel `loans`, `equipment`, `broadcast_schedules`, `users`, dan `audit_logs`.

