# DESIGN BRIEF: PORTAL MOBILE MMTC RADIO & AI AGENT "RAHMAT"
**Gaya Desain:** Dark-First Cinematic Broadcast UI  
**Format:** Mobile-First Native Experience (Android / iOS)  
**Dokumen Pendukung:** PRD MMTC Radio & AI Agent Rahmat (FR-01 s/d FR-08)  
**Target Platform:** Mobile (Viewport 390px - 430px base, Scalable to Tablet/Desktop)

---

## 1. DESIGN PRINCIPLES

1. **Broadcast Studio Immersion (Metafora Ruang Siaran Gelap & Tally Light)**  
   Antarmuka meniru suasana ruang kontrol siaran radio profesional: latar hitam pekat tanpa silau (*pitch-black control room*), di mana mata pengguna terfokus pada konten audio visual dan status instan. Warna merah crimson tidak diperlakukan sebagai dekorasi sembarang, melainkan sebagai **Tally Light / ON-AIR Indicator**—hanya menyala saat ada siaran aktif, ketersediaan inventaris menipis/urgent, aksi kritis, atau verifikasi real-time.

2. **Sub-second Operational Cadence (Kecepatan Operasional Mahasiswa & Admin)**  
   Mahasiswa meminjam alat dan mengecek siaran di sela-sela jam kuliah; staf admin memproses approval di sela aktivitas teknis. Setiap interaksi kunci (cek ketersediaan, filter jadwal, conversational booking, approval/reject) harus dapat dieksekusi dalam **$\le 4$ ketukan (taps)**. Hierarki informasi mendahulukan metadata krusial (status stok, jam siaran, sisa kuota) melalui kartu padat beraksen tipis tanpa navigasi berbelit.

3. **Grounded Conversational Tactility (Interaksi AI yang Bertanggung Jawab & Taktil)**  
   AI Agent "Rahmat" bukan sekadar chatbot teks monoton, melainkan asisten operasional yang menyajikan elemen antarmuka terstruktur (*structured interactive cards*). Setiap slot informasi yang berhasil diekstrak (alat, kuantitas, durasi, keperluan) langsung divisualisasikan dalam bentuk kartu ringkasan interaktif (*Booking Summary Card*) dengan konfirmasi eksplisit satu ketukan, memberikan rasa aman tanpa keraguan halusinasi data.

---

## 2. VISUAL DIRECTION

### Mood & Karakter
- **Tone:** *Cinematic, High-Fidelity, Precision, Radio Studio Atmosphere, Effortless.*
- **Visual Feel:** Premium streaming app meets hardware audio console. Hitam pekat OLED (`#000000` / `#080808`), kontras teks tajam, garis pembatas *hairline* transparan (`rgba(255, 255, 255, 0.08)`), dan semburat merah crimson presisi (`#E11D48` / `#FF1E44`).

### Elemen Referensi yang Diadopsi
1. **Top Bar Outlined Pill Chips:** Navigasi kategori dinamis berbentuk kapsul berbingkai garis tipis dengan latar gelap transparan (*frosted/glassmorphic subtle*) yang dapat digulir horizontal tanpa memakan ruang vertikal.
2. **Centered Peeking Hero Carousel:** Kartu program siaran utama atau highlight operasional di beranda dengan efek *peeking cards* di sisi kiri-kanan serta indikator paginasi kapsul merah aktif + titik abu redup.
3. **Horizontal Card Rail with Thin Red Progress/Quota Bar:** Kartu inventaris alat bersudut melengkung halus dilengkapi *hairline progress bar* merah di bagian bawah kartu untuk mengindikasikan rasio ketersediaan stok secara instan (misal: 1 unit tersisa = bar merah terang pendek).
4. **Full-Bleed Header Visual:** Tampilan detail alat atau profil program siaran dengan visual penuh hingga status bar, efek gradasi halus ke hitam pekat di bagian bawah, judul besar tebal, serta tombol aksi sekunder berbentuk lingkaran minimalis (*floating round action buttons*).
5. **Compact Media List Rows:** Daftar riwayat dan antrean admin berbasis baris kompak: thumbnail persegi di kiri, hierarki judul tebal + metadata 2 baris di tengah, serta badge status & tombol aksi cepat di kanan.
6. **Minimalist 4-Icon Outline Bottom Nav:** Navigasi bawah hitam solid dengan garis batas atas sangat tipis (*subtle hairline*), 4 ikon garis minimalis tanpa label teks berulang, di mana tab aktif ditandai ikon putih solid dengan dot indikator merah mikro di bawahnya.

### Hal yang Wajib Dihindari (Anti-Patterns)
- ❌ **Surface Putih / Abu Terang Menyilaukan:** Tidak ada card atau modal berlatar putih solid; semua kartu memakai elevasi gelap bertingkat.
- ❌ **Overuse Aksen Merah:** Menghindari tombol merah di semua tempat. Merah hanya untuk status ON-AIR, progress bar stok kritis, primary CTA booking/approval, dan peringatan keterlambatan. Aksi netral memakai putih/abu netral.
- ❌ **Borders Tebal & Kasar:** Hindari border solid $> 1\text{px}$ yang kaku; gunakan border hairline `1px solid rgba(255,255,255,0.08)`.
- ❌ **Chatbot Teks Monoton:** Hindari bubble chat panjang tanpa struktur data. AI Rahmat wajib menampilkan kartu UI compact untuk konfirmasi booking.

---

## 3. DESIGN TOKENS

### Palet Warna (Dark-First Broadcast Palette)
| Token Name | Hex / RGBA | Peruntukan Fungsional |
|---|---|---|
| `--bg-canvas` | `#000000` | Latar utama aplikasi (OLED true black) |
| `--surface-primary` | `#0A0A0A` | Surface kartu level 1, bottom nav bar, top bar |
| `--surface-elevated` | `#141414` | Surface kartu interaktif, modal sheet, drawer |
| `--surface-high` | `#1E1E1E` | Hover/active state, input background, pill chips |
| `--border-hairline` | `rgba(255, 255, 255, 0.08)` | Border pemisah kartu, pill border, divider tipis |
| `--border-focus` | `rgba(225, 29, 72, 0.50)` | Ring fokus input aktif dan kartu terpilih |
| `--text-primary` | `#FFFFFF` (100%) | Heading, nama alat, judul siaran, angka kuota |
| `--text-secondary` | `#9E9E9E` (60%) | Deskripsi program, nama host, kategori alat |
| `--text-tertiary` | `#5A5A5A` (35%) | Timestamp, placeholder input, pagination dot redup |
| `--accent-onair-red` | `#E11D48` | Brand pulse, badge "ON-AIR", progress kuota, primary CTA |
| `--accent-glow` | `rgba(225, 29, 72, 0.25)` | Ambient glow pada badge ON-AIR & status kritis |
| `--agent-cyan-pulse`| `#38BDF8` | Aksen AI Agent Rahmat (avatar glow & spark indicator) |
| `--status-available`| `#10B981` | Badge stok tersedia aman (>50% kuota) |
| `--status-warning`  | `#F59E0B` | Badge kuota terbatas / pending approval |
| `--status-danger`   | `#EF4444` | Badge stok habis / terlambat pengembalian / ditolak |

### Skala Tipografi (Plus Jakarta Sans)
- **Display 1 (Hero Title):** 24px / Line-height 30px / SemiBold (600) / Tracking -0.02em
- **Heading 1 (Screen / Section Header):** 20px / Line-height 26px / SemiBold (600) / Tracking -0.01em
- **Heading 2 (Card Title / Program Name):** 16px / Line-height 22px / Medium (500) / Tracking 0
- **Body Regular (Deskripsi & Chat Message):** 14px / Line-height 20px / Regular (400) / Tracking 0
- **Body Medium (Button Text & Input Field):** 14px / Line-height 20px / SemiBold (600) / Tracking 0
- **Caption / Meta (Jam Siaran, Host, Tag):** 12px / Line-height 16px / Regular (400) / Tracking +0.01em
- **Badge / Micro (ON-AIR, Stok Unit):** 10px / Line-height 12px / Bold (700) / Tracking +0.05em (Uppercase)

### Skala Spacing & Radius
- **Spacing:** `2px` (2xs), `4px` (xs), `8px` (sm), `12px` (md), `16px` (lg), `20px` (xl), `24px` (2xl), `32px` (3xl)
- **Corner Radius:**
  - Pill Chips / Badges: `9999px` (Full rounded)
  - Cards & Modal Sheet: `16px` (Smooth curvature modern)
  - Input Fields & Dropdown: `12px`
  - Action Buttons: `12px` / `9999px` (Primary pill)
  - Thumbnail Media: `10px`

### Elevasi & Efek Khusus Dark Mode
- **No Heavy Drop Shadows:** Bayangan gelap standar tidak terlihat di atas canvas `#000000`. Sebagai gantinya, gunakan **Layered Brightness + Hairline Stroke** (`1px solid rgba(255,255,255,0.08)`).
- **Subtle Surface Glow:** `box-shadow: 0 0 20px rgba(225, 29, 72, 0.15)` hanya diterapkan pada kartu yang sedang *Live ON-AIR* atau tombol konfirmasi peminjaman.

---

## 4. SCREEN INVENTORY

| Screen ID | Nama Layar | Role | Tujuan Utama & Fungsionalitas Kunci |
|---|---|---|---|
| **SCR-01** | **Broadcast Hub & Schedule Portal** | Student / Admin | Menampilkan siaran *Live ON-AIR* saat ini dengan visualizer gelombang suara, carousel program highlight, daftar jadwal harian per filter hari, dan role-switcher. |
| **SCR-02** | **Equipment Vault (Katalog Alat)** | Student | Katalog inventaris alat audio dengan filter pill cepat, ketersediaan stok dinamis, card rail ketersediaan tipis, dan tombol aksi "Pinjam Cepat". |
| **SCR-03** | **AI Agent "Rahmat" Studio Chat** | Student | Ruang percakapan cerdas grounded Google Sheets & Profil MMTC Radio. Slot-filling 5 parameter booking, booking summary card interaktif, dan rilis tiket peminjaman. |
| **SCR-04** | **Equipment Detail & Direct Form** | Student | Header visual full-bleed detail alat, spesifikasi, kalender cek ketersediaan, serta form pengajuan peminjaman resmi (non-chat) dengan validasi instan. |
| **SCR-05** | **Loan Tracking & Activity Hub** | Student | Pelacakan status siklus hidup peminjaman (Pending $\rightarrow$ Disetujui $\rightarrow$ Sedang Dipinjam $\rightarrow$ Dikembalikan/Terlambat), alasan penolakan, tenggat pengembalian, dan riwayat notifikasi. |
| **SCR-06** | **Admin Dispatch & Approval Deck** | Admin (Staf Teknik)| Panel antrean verifikasi staf teknik: tab antrean Menunggu Approval, Serah Terima Alat, Pencegahan Double-Booking otomatis, quick approval/reject sheet, dan live sync Google Sheets. |

---

## 5. USER FLOWS

```
[FLOW 1: CEK JADWAL & PROFIL SIARAN]
Beranda (SCR-01) ──> Ketuk Pill Hari (Senin-Minggu) ──> List Jadwal Terfilter ──> Ketuk Kartu Siaran ──> Modal Detail Profil & Host

[FLOW 2: CONVERSATIONAL BOOKING VIA AI AGENT "RAHMAT"]
Tab Rahmat (SCR-03) ──> Pengguna: "Pinjam 2 mic wireless buat podcast besok sore"
                     └──> Rahmat mengekstrak data & mengisi 5 slot (Alat, Qty, Tgl Mulai, Tgl Selesai, Keperluan)
                     └──> Rahmat cek ketersediaan stok real-time Google Sheets
                     └──> Muncul "Booking Summary Card" di bubble chat
                     └──> Mahasiswa ketuk tombol merah "Konfirmasi Ajukan"
                     └──> Status tersimpan sebagai 'Pending' di Google Sheets & Tiket terbit (loan_id).

[FLOW 3: PENGAJUAN PINJAM VIA FORMULIR PORTAL]
Katalog Alat (SCR-02) ──> Pilih Alat ──> Detail Alat (SCR-04) ──> Ketuk "Ajukan Peminjaman"
                      └──> Buka Bottom Sheet Form (NIM, Qty $\le$ Stok, Jam Mulai/Selesai, Keperluan)
                      └──> Validasi Input Lolos ──> Submit ──> Redirect ke Tracking (SCR-05).

[FLOW 4: TRACKING STATUS & NOTIFIKASI PENGEMBALIAN]
Tab Tracking (SCR-05) ──> Lihat Kartu Peminjaman Aktif (Badge "Sedang Dipinjam" + Countdown Timer Sisa Waktu)
                      └──> Klik Tiket ──> Muncul Barcode/ID Peminjaman & Lokasi Serah Terima Ruang Divisi Teknik
                      └──> Notifikasi Push/In-App mengingatkan H-2 Jam sebelum jatuh tempo.

[FLOW 5: ADMIN DISPATCH & GOOGLE SHEETS SYNC]
Dashboard Admin (SCR-06) ──> Buka Tab "Menunggu Persetujuan" ──> Muncul Kartu Pengajuan
                         ├──> Klik "Setujui" ──> Sistem validasi anti-bentrok ──> Sheets updated ──> Notif ke Mahasiswa
                         └──> Klik "Tolak" ──> Muncul Quick Input Alasan Penolakan ──> Simpan alasan ke Sheets ──> Notif ke Mahasiswa
```

---

## 6. LAYOUT PER SCREEN (ADAPTASI POLA REFERENSI)

### SCR-01: Broadcast Hub & Schedule Portal
- **Top Bar:** Monogram logo MMTC Radio (kiri), tombol toggle Role Mahasiswa/Admin (kanan), di bawahnya terdapat **Outlined Pill Filter Chips** horizontal: `[Semua] [Hari Ini] [Senin] [Selasa] [Rabu] [Kamis] [Jumat] [Sabtu] [Profil Radio]`.
- **Hero Section:** **Centered Peeking Hero Carousel** program siaran yang sedang *Live ON-AIR* atau program unggulan berikutnya. Kartu berlatar gelap pekat dengan ambient red glow, badge merah menyala `● LIVE ON AIR`, equalizer audio bar dinamis, nama acara, dan jam siaran. Dilengkapi indikator paginasi kapsul merah aktif + 2 dot redup di bawahnya.
- **Section 1 (Katalog Cepat):** Heading "Peralatan Siap Pinjam" dengan **Horizontal Card Rail**. Tiap kartu alat menampilkan foto compact, nama alat, sisa unit, dan **hairline progress bar merah** di bawah judul kartu.
- **Section 2 (Jadwal Harian):** **Compact Media List Rows**. Dropdown pil gelap untuk ganti hari siaran di kanan atas section. Baris jadwal berisi thumbnail poster program di kiri, nama acara tebal + nama penyiar/host (2 baris abu) di tengah, jam siaran & badge status siaran di kanan.
- **Bottom Bar:** 4-Icon Outline Navigation Bar.

### SCR-02: Equipment Vault (Katalog Inventaris Alat)
- **Top Bar:** Search input field bergaya dark pill (`#141414`, border hairline, search icon kiri), diikuti deretan **Outlined Pill Chips**: `[Semua Kategori] [Mikrofon] [Audio Recorder] [Mixer & Console] [Kabel & Aksesori]`.
- **Inventory Grid / Rail:** Kartu inventaris berlatar `#0E0E0E` dengan border hairline. Menampilkan gambar alat beresolusi tinggi, tag kategori kecil, nama alat bold, rasio ketersediaan (`3 dari 4 Unit Siap`), dan **hairline progress bar merah/hijau** di dasar kartu. Kartu dengan stok habis menampilkan overlay redup dan status badge merah "Habis".
- **Floating Quick Filter:** Dropdown kapsul gelap di sudut kanan atas daftar: `[Urutkan: Stok Terbanyak ▾]`.

### SCR-03: AI Agent "Rahmat" Studio Chat
- **Header:** Top bar gelap dengan status avatar Rahmat beranimasi pulse cyan-red halus (`AI Online | Grounded to MMTC Sheets`), tombol shortcut "Panduan Format Pinjam" berbentuk pil outline.
- **Chat Canvas:** Ruang percakapan berlatar `#000000`. Pesan user di bubble `#1E1E1E` (kanan), respon Rahmat di bubble transparan berbingkai hairline dengan avatar Rahmat di kiri.
- **Interactive Component - Booking Summary Card:** Kartu interaktif berbingkai merah crimson tipis di dalam chat. Berisi:
  - Header kartu: Ikon tiket + `Konfirmasi Peminjaman`
  - 4 Baris Key-Value: Nama Alat, Jumlah Unit, Rentang Waktu (Mulai - Selesai), Keperluan.
  - Sisa Stok Alat pada tanggal tersebut (Real-time Sheets check indicator).
  - Dua tombol aksi tersemat: Tombol utama merah penuh `[Ya, Ajukan Peminjaman]` dan tombol sekunder outline `[Ubah Data]`.
- **Bottom Chat Bar:** Input teks kapsul gelap dengan placeholder `Tanya jadwal siaran atau ketik "Pinjam mic..."`, tombol mic speech-to-text, dan tombol send merah crimson.

### SCR-04: Equipment Detail & Direct Form
- **Header Visual:** **Full-Bleed Header Visual** dari alat yang dipilih (misal: *Rode Wireless GO II*) dengan efek bayangan gradasi pekat ke bawah (*scrim gradient*). Di atas gambar terdapat tombol back bulat minimalis (kiri) dan tombol bagikan/favorit bulat (kanan).
- **Header Content Overlay:** Di tepi bawah gambar terdapat nama alat besar tebal, kategori pill, dan indikator status ketersediaan besar (`4 Unit Tersedia`).
- **Body Content:**
  - Baris spesifikasi teknis (Pola frekuensi, kelengkapan kabel, box).
  - Kalender ketersediaan interaktif (indikator tanggal kosong vs tanggal ter-booking).
- **Pinned Bottom CTA Sheet:** Bar hitam elevated di bawah layar berisi ringkasan kuota dan tombol kapsul merah lebar: `[Ajukan Peminjaman Sekarang]`. Mengetuk tombol ini akan membuka lembar form validasi lengkap.

### SCR-05: Loan Tracking & Activity Hub
- **Header:** Tab switch bergaya segmented control pill: `[Pengajuan Aktif (2)]` `[Riwayat Selesai]`.
- **List Konten:** **Compact Media List Rows** untuk setiap tiket peminjaman.
  - Kartu menampilkan: ID Tiket (`#MMTC-2025-081`), thumbnail alat, nama alat, tanggal peminjaman.
  - State Tracker Visual (Progress Bar 4 Tahap): `Diajukan` ── `Disetujui` ── `Dipinjam` ── `Kembali`.
  - Jika berstatus **Ditolak**: Kartu menampilkan banner merah transparan berisi alasan penolakan langsung dari admin (FR-06).
  - Jika berstatus **Sedang Dipinjam**: Tampil countdown timer merah tipis (`Batas Kembali: 4 Jam 20 Menit lagi`).

### SCR-06: Admin Dispatch & Approval Deck
- **Top Header:** Header dashboard admin dengan indikator status koneksi: `Google Sheets Connected ● Live Sync`.
- **Segmented Filter Pills:** `[Menunggu Persetujuan (3)] [Sedang Dipinjam (5)] [Selesai/Arsip]`.
- **Approval Cards (Anti-Double Booking Guard):**
  - Kartu pengajuan menampilkan nama peminjam (NIM & Kontak), nama alat yang diminta, durasi jam, dan keperluan.
  - **Live Conflict Detector Bar:** Jika stok pada tanggal tersebut aman, muncul indikator hijau `Stok Tersedia: Aman`. Jika terjadi race condition / bentrok kuota dengan pengajuan lain, tombol persetujuan otomatis terkunci dengan label merah `Bentrok: Kuota Habis`.
  - **Dua Tombol Aksi Cepat:** Tombol outline abu `[Tolak & Beri Alasan]` dan tombol merah solid `[Setujui Peminjaman]`.

---

## 7. COMPONENT LIBRARY & VARIANTS

| Komponen | Pola Referensi | Varian & State | Spesifikasi Desain |
|---|---|---|---|
| **Outlined Pill Chip** | Filter Kategori Top Bar | - Default (Unselected)<br>- Active (Selected)<br>- Disabled | Latar transparan, border `1px solid rgba(255,255,255,0.12)`, padding `6px 14px`, radius `9999px`. State aktif: Latar `#FFFFFF` teks `#000000` atau Latar merah `#E11D48` teks `#FFFFFF`. |
| **Peeking Carousel Card** | Hero Program Beranda | - Live ON-AIR<br>- Scheduled Program | Lebar 86% viewport (agar kartu kanan-kiri terlihat mengintip), tinggi 180px, radius 16px, background `#101010`, border hairline. Badge live beranimasi pulse merah. |
| **Horizontal Progress Card** | Rail Katalog Alat | - Normal (>50% stok)<br>- Limited (<25% stok)<br>- Out of Stock | Ukuran 140x190px, gambar aspek 1:1, label nama 14px bold, bar ketersediaan tipis (tinggi 2px) di bagian dasar kartu: merah crimson untuk sisa 1 unit, hijau untuk aman. |
| **Full-Bleed Detail Header** | Layar Detail Alat / Siaran | - Standard Visual<br>- Overlay Scrim Dark | Rasio 16:10, linear-gradient `to-bottom: transparent 40%, #000000 100%`, dua tombol aksi lingkaran 36x36px berlatar `rgba(0,0,0,0.5)` dengan border hairline. |
| **Compact Media List Row** | Jadwal & Antrean Peminjaman | - Default Row<br>- Pressed State<br>- Urgent / Overdue | Padding `12px 16px`, flex layout horizontal, thumbnail 54x54px radius 8px, border bottom `1px solid rgba(255,255,255,0.04)`. State overdue: Border kiri 3px merah crimson. |
| **Dark Dropdown Pill** | Filter Hari & Urutan | - Closed Pill<br>- Open Dropdown Sheet | Latar `#141414`, border hairline putih tipis, ikon chevron down abu, font 12px medium. Menampilkan daftar opsi dalam dark bottom sheet. |
| **Booking Summary Card** | Bubble Chat AI Rahmat | - Ready to Confirm<br>- Submitted (Success)<br>- Expired | Kartu tersemat dalam bubble Rahmat, background `#121212`, border `1px solid rgba(225,29,72,0.4)`, padding 14px, radius 14px, tombol full width merah tinggi 38px. |
| **Minimalist Bottom Nav** | Navigasi Utama Bawah | - 4 Tabs: Home, Vault, Rahmat, Activity | Tinggi 64px, background `#0A0A0A`, border top `1px solid rgba(255,255,255,0.06)`. Ikon outline 24px abu `#737373`, tab aktif berubah menjadi putih solid `#FFFFFF` dengan dot merah 4px di bawah ikon. |

---

## 8. STATE HANDLING

1. **Empty State:**
   - *Kasus:* Tidak ada jadwal siaran di hari yang dipilih / Belum ada riwayat peminjaman.
   - *Visual:* Ilustrasi outline minimalis studio radio (gelombang audio atau mic redup) dalam abu `#2A2A2A`, teks judul `Belum Ada Jadwal Aktif`, teks pendukung abu, dan tombol aksi pil outline `[Muat Ulang Data]` atau `[Mulai Pinjam Alat]`.
2. **Loading State (Skeleton Dark Mode):**
   - *Visual:* Menggunakan shimmer animation gradien abu pekat (`#121212` ke `#1F1F1F` ke `#121212`) berdurasi 1.5s linear looping. Skeleton meniru persis dimensi layout: blok peeking carousel, rail kartu, dan baris daftar media.
3. **Error & Conflict State:**
   - *Kasus:* API Google Sheets rate limit / Bentrok stok ganda (double-booking).
   - *Visual:* Banner gelap berbingkai merah tipis `rgba(239, 68, 68, 0.3)`, ikon seru merah, pesan informatif ramah (`Stok unit ini baru saja disetujui untuk peminjam lain pada rentang jam tersebut`), dan tombol retry `[Cek Jam Lain]`.
4. **Success State:**
   - *Kasus:* Pengajuan berhasil diajukan via Rahmat atau Form.
   - *Visual:* Modal konfirmasi gelap dengan centang beranimasi warna crimson, nomor tiket tiket `#MMTC-XXXX` tercetak tebal, dan tombol shortcut `[Buka Status Peminjaman]`.
5. **Offline State:**
   - *Visual:* Banner tipis floating di bawah top bar: `Mode Offline — Menampilkan cache jadwal & stok terakhir (Diperbarui 10:15 WIB)`. Formulir peminjaman mengunci tombol submit dengan instruksi memeriksa koneksi internet.

---

## 9. RESPONSIVE BEHAVIOUR

- **Mobile Viewport (390px - 430px) — Prioritas Utama (100%):**  
  Layout berbasis 1 kolom dengan sistem horizontal scroll untuk pill filter dan card rail inventaris. Hero carousel menggunakan lebar 86% agar memberikan petunjuk visual kartu berikutnya (*peeking affordance*). Bottom nav bar menempel permanen (*fixed bottom*).
- **Tablet Viewport (768px - 1024px):**  
  Peeking carousel membesar dengan rasio tampilan 2 kartu sejajar. Grid inventaris beralih dari horizontal rail menjadi 3 kolom grid teratur. Navigasi bawah bertransformasi menjadi *Slim Left Rail Navigation* dengan ikon dan label teks ringkas.
- **Desktop / Large Dashboard (Admin Web Portal):**  
  Dashboard admin (SCR-06) memanfaatkan lebar layar secara optimal: kolom antrean approval di sisi kiri (40% lebar), dan panel preview detail peminjaman + lembar sinkronisasi Google Sheets live di sisi kanan (60% lebar).

---

## 10. ACCESSIBILITY & CONTRAST (WCAG AA COMPLIANCE)

1. **Rasio Kontras Mode Gelap:**
   - Seluruh teks utama `#FFFFFF` di atas surface `#000000` dan `#0A0A0A` memiliki rasio kontras **21:1** (jauh melampaui standar WCAG AA 4.5:1).
   - Teks sekunder `#9E9E9E` di atas surface `#0A0A0A` menghasilkan rasio kontras **5.8:1** (lulus standar teks normal).
   - Teks di dalam tombol aksen merah `#E11D48`: Wajib menggunakan teks putih tebal `#FFFFFF` dengan rasio kontras **4.6:1** (memenuhi batas minimal WCAG AA untuk elemen UI interaktif).
2. **Indikator Non-Warna (Multi-Cue Communication):**
   - Status ketersediaan alat dan status approval tidak hanya bergantung pada warna merah/hijau, tetapi selalu dipadukan dengan **teks eksplisit** (`Tersedia`, `Terbatas`, `Habis`, `Disetujui`, `Ditolak`) dan ikon bentuk pembeda (centang, silang, jam pasir).
3. **Ukuran Touch Target (Fitts's Law):**
   - Semua elemen interaktif (pill chips, tombol lingkaran bulat, ikon tab bar) memiliki area sentuh minimal **$44 \times 44\text{px}$** meskipun visual grafisnya kompak.
4. **Navigasi Keyboard & Screen Reader:**
   - Seluruh elemen chip memiliki atribut `role="tab"` atau `role="button"` dengan `aria-selected` untuk pembaca layar.
   - Live badge siaran dilengkapi atribut `aria-live="polite"` sehingga mahasiswa tuna netra mengetahui perubahan status on-air secara real-time.

---

*Dokumen Design Brief ini siap menjadi acuan definitif bagi perancangan antarmuka visual (App Shell & Screens) prototipe mobile MMTC Radio & AI Agent Rahmat.*
