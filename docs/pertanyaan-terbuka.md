# Pertanyaan Terbuka, Konflik Desain vs KB & Asumsi Sistem

Dokumen ini mencatat seluruh perbedaan/konflik antara dokumen Knowledge Base (KB) dan hasil ekspor desain Google Stitch, beserta asumsi rasional yang diambil agar sistem berjalan konsisten, aman, dan sesuai aturan bisnis.

---

## 1. Perbedaan Tema Visual (Dark UI vs Light UI)
- **Temuan**:
  - `design_brief_mmtc_radio_ai_agent_rahmat.md` menetapkan tema *Dark-First Cinematic Broadcast UI* (`#000000` canvas, `#0A0A0A` nav, aksen crimson `#E11D48`).
  - `mmtc_broadcast_pulse/DESIGN.md` dan `admin_dispatch_approval_deck_scr_06/code.html` menggunakan palet terang (`#f8f9ff` surface, kartu `#ffffff`, header gelap `#233144`).
  - Pada `screen.png` SCR-06, modal `#rejectModal` tampak terbuka secara default sehingga menutupi konten utama, sedangkan pada `screen.png` SCR-05 kelas `bg-surface-container-high/70` (`#dde9ff` dengan alpha 70%) di atas latar `#000000` menghasilkan kartu abu-terang yang menurunkan keterbacaan teks putih.
- **Asumsi & Keputusan**:
  - Untuk seluruh layar portal publik/mahasiswa (**SCR-01 s.d. SCR-05**), gunakan tema **Dark-First Cinematic Broadcast UI** sesuai `design_brief` dan `code.html` SCR-01 s.d. SCR-04; pada SCR-05 kartu disesuaikan ke permukaan gelap (`#111827` / `#161e2e` dengan border hairline) agar kontras WCAG AA tetap terpenuhi sambil mempertahankan 100% tata letak, stepper, countdown, dan komponen SCR-05.
  - Untuk **SCR-06 (Admin Dispatch & Approval Deck)**, pertahankan palet terang-kontras-tinggi persis seperti `admin_dispatch_approval_deck_scr_06/code.html` (termasuk header `#233144` dan kartu putih `#ffffff`), dengan memastikan `#rejectModal` dalam kondisi `hidden` saat halaman dimuat dan baru muncul ketika tombol Tolak diklik.

## 2. Platform Target (Aplikasi Mobile vs Web XAMPP)
- **Temuan**: PRD dan Formulir Persiapan menyebut "Aplikasi Mobile (Android/iOS)", sementara deliverable proyek ini adalah sistem web berbasis XAMPP (Apache + PHP + MySQL).
- **Asumsi & Keputusan**: Sistem dibangun sebagai **Aplikasi Web Responsif Mobile-First** di `http://localhost/sirahmat/`. Pada viewport mobile (`390px–430px`), tampilan mempertahankan *app shell* 1 kolom dengan *fixed bottom navigation* 4 tab persis seperti desain Stitch; pada viewport tablet/desktop (`>= 768px / 1024px`), layout beradaptasi secara elegan menggunakan *centered container* atau grid multi-kolom (dan navigasi desktop yang nyaman) tanpa merusak fidelitas desain Stitch.

## 3. Role Switcher vs Autentikasi & Otorisasi Nyata
- **Temuan**: PRD FR-01 dan SCR-01 menampilkan tombol "Role Switcher (Mahasiswa vs Admin)" di header untuk keperluan prototipe, sedangkan persyaratan keamanan backend mewajibkan autentikasi berbasis `password_hash`/`password_verify`, session aman, dan pemeriksaan hak akses di setiap endpoint.
- **Asumsi & Keputusan**:
  - Tidak boleh ada bypass role tanpa autentikasi. Pengguna wajib login melalui `login.php` (atau mendaftar sebagai Mahasiswa melalui `register.php`).
  - Pill role di pojok kanan atas header menampilkan role aktif akun yang sedang login (`● MAHASISWA` atau `● STAF TEKNIK`) dan dapat diklik untuk membuka menu akun (Info NIM/Divisi, link ganti panel bagi Admin, dan tombol **Keluar / Ganti Akun**).
  - Admin (Staf Teknik) diperbolehkan melihat portal Siaran & Vault mahasiswa (SCR-01 & SCR-02), namun Mahasiswa yang mencoba membuka modul Admin (`modules/admin/*`) ditolak dengan status HTTP `403` dan pesan akses ditolak.

## 4. Integrasi Google Sheets & Sumber Data `radio.mmtc.ac.id`
- **Temuan**: KB menyebut sumber data berasal dari Google Sheets (Inventaris & Peminjaman) dan `radio.mmtc.ac.id` (Profil & Jadwal). Lingkungan XAMPP lokal harus dapat berjalan stabil secara offline/mandiri.
- **Asumsi & Keputusan**:
  - Database MySQL (`sirahmat`) menjadi *Single Source of Truth* real-time untuk seluruh data jadwal siaran, profil stasiun, inventaris alat, transaksi peminjaman, chat, dan notifikasi.
  - Fitur "Sinkron Google Sheets" diimplementasikan melalui halaman **Log & Audit / Sinkronisasi Master** pada panel Admin yang menyediakan statistik sinkronisasi real-time, **Ekspor CSV Master Inventaris & Peminjaman** (`MMTC_Radio_Inventory_Master.csv`), serta **Impor/Sync CSV** jika staf ingin menyinkronkan spreadsheet secara manual.

## 5. Mekanisme AI Agent "Rahmat" Tanpa Ketergantungan API Eksternal Berbayar
- **Temuan**: SCR-03 mewajibkan AI Agent "Rahmat" mampu mengekstrak 5 slot peminjaman (Alat, Qty, Tanggal & Jam Mulai, Tanggal & Jam Selesai, Keperluan), mengecek stok & bentrok real-time, menjawab pertanyaan jadwal/profil/aturan (anti-halusinasi), dan memunculkan *Booking Summary Card*.
- **Asumsi & Keputusan**:
  - Dibangun **Rahmat Grounded Studio Engine** di PHP (`modules/rahmat/engine.php`) yang mem-parsing intent & entitas Bahasa Indonesia (nama alat/sinonim, angka unit, kata waktu relatif seperti *besok*, *hari ini*, *lusa*, *pagi/siang/sore*, rentang jam `HH:MM - HH:MM`, hari siaran *Senin–Sabtu*, pertanyaan aturan/profil), lalu melakukan kueri langsung ke MySQL.
  - Dengan pendekatan deterministik berbasis database ini, Rahmat dijamin **100% bebas halusinasi**, bekerja instan secara lokal di XAMPP tanpa risiko kegagalan API key eksternal, dan tetap menghasilkan *Booking Summary Card* interaktif yang langsung membuat tiket di tabel `loans`.

## 6. Ketergantungan Aset CDN & Gambar Eksternal Stitch
- **Temuan**: `code.html` Stitch menggunakan URL gambar `lh3.googleusercontent.com/...`, Tailwind Play CDN, Google Fonts, dan Material Symbols Outlined.
- **Asumsi & Keputusan**:
  - Seluruh gambar alat, poster program, logo MMTC Radio, dan avatar akan diunduh ke `assets/img/` (atau dibuatkan aset SVG/PNG lokal apabila URL eksternal gagal diakses saat runtime) sehingga sistem tetap tampil penuh tanpa gambar pecah (*zero 404*) di lingkungan lokal.
  - Kita akan mengkompilasi/menyediakan stylesheet CSS lokal lengkap di `assets/css/` (termasuk fallback/lokal untuk ikon dan utilitas styling) agar halaman tetap tampil rapi bahkan tanpa koneksi internet eksternal.

## 7. Pengaturan Tanggal Demo vs Tanggal Real-Time
- **Temuan**: Desain Stitch memakai tanggal contoh `24 Okt 2024`, sedangkan pengujian dilakukan pada waktu sistem aktual (Desember 2026).
- **Asumsi & Keputusan**: Seluruh data seed jadwal slot, peminjaman aktif, countdown timer, dan riwayat di `database/seed.sql` akan menggunakan tanggal relatif terhadap `CURDATE()` / `NOW()` (hari ini, besok, kemarin) agar demo *Countdown Timer*, *Slot Ketersediaan Hari Ini*, *Lineup Hari Ini*, dan *Pengingat H-2 Jam* selalu tampak hidup dan akurat kapan pun sistem dijalankan!

