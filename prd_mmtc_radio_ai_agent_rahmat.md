# Product Requirements Document (PRD): Aplikasi Mobile & AI Agent "Rahmat" — MMTC Radio

## Atribut Produk
- **Nama Produk**: Portal Mobile MMTC Radio & AI Agent Rahmat
- **Mitra / Objek Kasus**: MMTC RADIO — Divisi Teknik & Program
- **Tim Pengembang**: Kelompok 4 — Mata Kuliah Mobile Computing
- **Platform**: Aplikasi Mobile (Android / iOS)
- **Sumber Data Utama**: Website Profil (`radio.mmtc.ac.id`) & Google Sheets (Jadwal Siaran, Inventaris, Peminjaman)
- **Target Deliverable**: Prototipe Fungsional (DoD)

---

## 1. Problem Statement
Operasional informasi dan peminjaman aset di Divisi Teknik & Program MMTC Radio saat ini tidak memiliki kanal terpusat:
- **Seluruh Mahasiswa MMTC**: Tidak mengetahui program siaran aktif/jadwal harian dan tidak memiliki akses informasi ketersediaan stok audio/siaran serta formulir peminjaman resmi.
- **Staf Internal UKM**: Terbebani pertanyaan berulang mengenai jadwal siaran dan stok alat. Ketiadaan sistem terintegrasi memicu risiko double booking, kekeliruan data di Google Sheets, dan keterlambatan pengembalian tanpa sistem pengingat otomatis.

---

## 2. Target User & Persona
1. **Raka (Mahasiswa MMTC - End-User)**: Ingin mengecek jadwal siaran dan meminjam mic/recorder untuk tugas praktik; menyukai chat dan interaksi mobile instan.
2. **Nadya (Staf Divisi Teknik & Program - Admin)**: Memerlukan panel approval peminjaman mobile yang langsung tersinkronisasi dua arah dengan Google Sheets, bebas double booking, serta pemantauan pengembalian inventaris.

---

## 3. Fitur Utama & Functional Requirements (MVP)
- **FR-01: Autentikasi Berbasis Peran** (Role switcher: Mahasiswa vs Admin Staf).
- **FR-02: Portal Jadwal Siaran & Profil** (Jadwal terkelompok per hari, status On-Air / Terjadwal, profil radio.mmtc.ac.id).
- **FR-03: Katalog & Status Ketersediaan Alat** (Filter kategori, real-time stok tersedia vs total, status kondisi).
- **FR-04: AI Agent "Rahmat" (Conversational Booking & Q&A)** (Slot filling: Nama alat, jumlah unit, tanggal/jam mulai & kembali, keperluan; Booking summary card dengan tombol konfirmasi, no tiket instant).
- **FR-05: Form Peminjaman Alat (Non-Chat)** (Formulir validasi lengkap).
- **FR-06: Tracking Status Peminjaman** (Siklus: Pending → Disetujui/Ditolak → Sedang Dipinjam → Dikembalikan/Terlambat).
- **FR-07: Dashboard Admin & Sinkronisasi Google Sheets** (Approval/reject dengan alasan, serah terima alat, live sheet sync).
- **FR-08: Notifikasi Pengingat** (Status update & pengingat tenggat pengembalian).
