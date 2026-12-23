# Laporan Pengujian Sistem — SiRahmat (MMTC Radio 107.7 FM)

Tanggal Pengujian: 2 Desember 2026  
Lingkungan: macOS • XAMPP Apache/2.4.56 • PHP 8.2.4 • MariaDB 10.4.28 (`http://localhost/sirahmat/`)

---

## 1. Verifikasi Environment, Database & Lint PHP

| Pengujian | Perintah / Target | Hasil | Detail |
|---|---|---|---|
| **Apache XAMPP** | `curl -sI http://localhost/` | **LULUS** | Apache/2.4.56 + PHP/8.2.4 aktif |
| **MySQL / MariaDB** | `mysql -u root -e "SELECT VERSION();"` | **LULUS** | MariaDB 10.4.28 aktif |
| **Import `schema.sql` & `seed.sql`** | `mysql -u root < database/schema.sql` & `seed.sql` | **LULUS** | 0 error; `users` (4), `radio_profile` (1), `broadcast_schedules` (9), `equipment` (8), `loans` (7), `chat_messages` (1), `notifications` (3), `audit_logs` (5) |
| **PHP Syntax Lint** | `php -l` pada seluruh 27 file `.php` | **LULUS** | `No syntax errors detected` di 27/27 file |
| **Aset Lokal & Font** | HTTP check aset CSS, JS, gambar & font `.woff2` | **LULUS** | 18/18 aset halaman + 9/9 file font `.woff2` mengembalikan HTTP 200 (0 broken link / 404) |

---

## 2. Pengujian Fungsional End-to-End (HTTP & Database)

| Skenario Uji | Role | Hasil | Keterangan |
|---|---|---|---|
| Akses `index.php` tanpa sesi login | Guest | **LULUS** | HTTP 302 redirect ke `/sirahmat/login.php` |
| Submit login form kosong | Guest | **LULUS** | Ditolak dengan pesan validasi Bahasa Indonesia |
| Login kata sandi salah | Guest | **LULUS** | Ditolak dengan pesan "Email/username atau kata sandi tidak sesuai" |
| Login Mahasiswa (`raka@mmtc.ac.id`) | Mahasiswa | **LULUS** | Regenerasi session & redirect ke `index.php` |
| SCR-01 Beranda Siaran (`Hari Ini`, `Senin`, `Profil Radio`) | Mahasiswa | **LULUS** | HTTP 200, 0 PHP warning/notice |
| SCR-02 Equipment Vault (daftar, search `Zoom`, filter kategori) | Mahasiswa | **LULUS** | HTTP 200, stok real-time tampil |
| SCR-04 Detail Alat & Validasi Negatif (jam tutup > 21:00) | Mahasiswa | **LULUS** | Validasi server menolak jam di luar 08:00–21:00 WIB |
| SCR-04 Ajukan Peminjaman via Formulir Langsung | Mahasiswa | **LULUS** | Tersimpan di `loans` (status `pending`) & redirect ke Pelacakan |
| SCR-03 Chat AI Agent Rahmat + Booking Summary Card | Mahasiswa | **LULUS** | Ekstraksi 5 slot & kartu ringkasan terbentuk real-time |
| SCR-03 Konfirmasi Tiket 1-Klik via Rahmat AI | Mahasiswa | **LULUS** | Tiket baru (`MMTC-2026-8617` saat uji) tersimpan ke `loans` |
| SCR-05 Pelacakan (`active`, `history`, `declined`, `print_pass.php`) | Mahasiswa | **LULUS** | HTTP 200 tanpa error; riwayat, alasan tolak & surat pengantar tampil |
| SCR-05 Ubah Jadwal (`reschedule`) tiket `pending` | Mahasiswa | **LULUS** | HTTP 302 & jadwal terbarui di DB |
| Uji Negatif RBAC: Mahasiswa akses `/modules/admin/dispatch.php` | Mahasiswa | **LULUS** | Ditolak keras dengan HTTP **403 Akses Dibatasi** |
| Login Admin (`nadya@mmtc.ac.id`) | Admin | **LULUS** | Redirect ke `modules/admin/dispatch.php` |
| SCR-06 Dispatch Deck (`pending`, `ready`, `active`, `all`) | Admin | **LULUS** | HTTP 200; modal penolakan tersembunyi (`hidden`) saat load awal |
| Detektor Bentrok Anti-Double Booking (Tiket Dimas `#MMTC-2026-0820`) | Admin | **LULUS** | Deteksi bentrok kuota/siaran prioritas tampil & tombol setujui terkunci |
| Siklus Penuh Admin: Approve → Checkout → Return | Admin | **LULUS** | Status berpindah `pending` → `disetujui` → `dipinjam` → `dikembalikan` |
| Penolakan dengan alasan transparan & rekomendasi Rahmat | Admin | **LULUS** | Alasan tersimpan di DB & notifikasi terkirim |
| Admin CRUD Jadwal On-Air (Tambah & Hapus) | Admin | **LULUS** | Data tersimpan & terhapus bersih di `broadcast_schedules` |
| Admin CRUD Inventaris Vault, Log Audit & Ekspor CSV | Admin | **LULUS** | Halaman HTTP 200 & CSV Master berhasil diunduh |
| Proteksi CSRF dengan token tidak valid | Admin | **LULUS** | Ditolak keras dengan HTTP **403** |

---

## 3. Pengujian Browser Visual Interaktif (`chrome_devtools`)

| Aspek Uji | Status | Keterangan |
|---|---|---|
| Koneksi Google Chrome DevTools MCP (`browser` subagent) | **TERKENDALA ENVIRONMENT** | Gagal terhubung karena `DevToolsActivePort` tidak ditemukan (`/Users/user/Library/Application Support/Google/Chrome/DevToolsActivePort` ENOENT). Pengujian visual rendering DOM, console browser, dan pengambilan screenshot desktop/mobile belum dapat dijalankan sebelum remote debugging di `chrome://inspect/#remote-debugging` diaktifkan pada Google Chrome. |

**Catatan**: Setelah seluruh uji fungsional E2E selesai, `database/seed.sql` telah diimpor ulang agar database kembali ke kondisi demo awal yang bersih.

