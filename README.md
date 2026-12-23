# SiRahmat — Portal MMTC Radio 107.7 FM & AI Agent "Rahmat"

Sistem web operasional siaran, katalog inventaris peralatan audio (*Equipment Vault*), peminjaman alat, dan asisten studio AI Agent **"Rahmat"** untuk **MMTC Radio — Divisi Teknik & Program (STMM Yogyakarta)** berbasis **PHP 8 + PDO MySQL + TailwindCSS (lokal)** di XAMPP.

---

## Cara Instalasi di XAMPP (Langkah 1-2-3)

1. **Siapkan Folder Proyek & Layanan XAMPP**
   - Pastikan folder proyek berada di `htdocs/sirahmat` (misal: `/Applications/XAMPP/xamppfiles/htdocs/sirahmat` atau `C:\xampp\htdocs\sirahmat`).
   - Jalankan **Apache** dan **MySQL/MariaDB** melalui XAMPP Control Panel / Manager.
   - Pastikan folder `uploads/` memiliki izin tulis agar unggahan surat pengantar dan foto alat berfungsi.

2. **Impor Skema Database & Data Awal**
   - Melalui terminal atau phpMyAdmin (`http://localhost/phpmyadmin/`), impor secara berurutan:
     1. `database/schema.sql` (membuat database `sirahmat` dan 8 tabel `utf8mb4_unicode_ci`)
     2. `database/seed.sql` (mengisi data demo jadwal, inventaris, peminjaman, serta akun demo)
   - Contoh via CLI XAMPP (macOS):
     ```bash
     /Applications/XAMPP/xamppfiles/bin/mysql -u root < database/schema.sql
     /Applications/XAMPP/xamppfiles/bin/mysql -u root < database/seed.sql
     ```
   - Sesuaikan kredensial database bila perlu di `config/.env.php` (default XAMPP: host `127.0.0.1`, user `root`, password kosong, database `sirahmat`).

3. **Buka Aplikasi di Browser**
   - Akses: **`http://localhost/sirahmat/`**
   - Anda akan diarahkan ke halaman masuk (`login.php`).

---

## Akun Demo Per Role

| Role | Nama | Email / Username | Kata Sandi |
|---|---|---|---|
| **Mahasiswa (End-User)** | Raka Adhitya | `raka@mmtc.ac.id` / `raka` | `mahasiswa123` |
| **Mahasiswa (End-User)** | Dimas Kurniawan | `dimas@mmtc.ac.id` / `dimas` | `mahasiswa123` |
| **Mahasiswa (End-User)** | Sarah Bella | `sarah@mmtc.ac.id` / `sarah` | `mahasiswa123` |
| **Admin (Staf Divisi Teknik)** | Nadya (Staf Teknik) | `nadya@mmtc.ac.id` / `nadya` | `admin123` |

---

## Daftar Fitur Utama

- **FR-01 Autentikasi & RBAC**: Login/Logout dengan `password_hash`/`password_verify`, registrasi mahasiswa, regenerasi session ID, token CSRF di setiap form/API, dan proteksi role di backend.
- **FR-02 Portal Jadwal Siaran (`index.php`)**: Tampilan *Live ON-AIR* carousel dengan equalizer, filter jadwal per hari (Senin–Sabtu), detail program, serta tab Profil Stasiun (`radio.mmtc.ac.id`).
- **FR-03 Equipment Vault (`modules/equipment/index.php`)**: Katalog inventaris alat audio dengan pencarian, filter kategori, toggle *Siap Pinjam*, pengurutan stok, progress bar kuota real-time, dan pagination.
- **FR-04 AI Agent "Rahmat" (`modules/rahmat/index.php`)**: Asisten percakapan grounded database MySQL (anti-halusinasi) untuk tanya jawab jadwal/stok/aturan serta *slot-filling* booking 5 parameter dengan *Booking Summary Card* konfirmasi 1-klik.
- **FR-05 Formulir Peminjaman Langsung (`modules/equipment/detail.php`)**: Detail spesifikasi, matriks ketersediaan slot per tanggal & jam, validasi durasi maksimal 3 hari kerja & jam operasional Vault (08:00–21:00), serta upload surat pengantar.
- **FR-06 & FR-08 Pelacakan & Notifikasi (`modules/loans/index.php`)**: Siklus hidup 4 tahap (`Diajukan` → `Disetujui` → `Dipinjam` → `Kembali`), countdown timer batas kembali, pengingat otomatis H-2 jam & status terlambat, tiket barcode + cetak surat pengantar PDF, ubah jadwal/batal tiket pending, dan transparansi alasan penolakan.
- **FR-07 Panel Admin Dispatch & CRUD (`modules/admin/*`)**: Antrean persetujuan dengan detektor *double-booking* & bentrok siaran prioritas, rekomendasi alat alternatif Rahmat Agent, modal penolakan beralasan, verifikasi serah terima & pengembalian, CRUD Jadwal On-Air, CRUD Inventaris Vault, Log Audit, dan ekspor CSV Master.

