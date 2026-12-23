# Ringkasan Knowledge Base — SiRahmat (Portal MMTC Radio & AI Agent Rahmat)

Dokumen ini merangkum seluruh aturan bisnis, entitas data, alur proses, istilah, validasi, dan hak akses berdasarkan sumber knowledge base resmi proyek:
- `Formulir_Persiapan_Pembuatan_AI_Agent (1).docx.pdf` (Identitas Kelompok 4 & Mitra MMTC Radio)
- `prd_mmtc_radio_ai_agent_rahmat.md` (PRD FR-01 s.d. FR-08)
- `design_brief_mmtc_radio_ai_agent_rahmat.md` (Design Brief, User Flows, State & Aturan Operasional)
- `mmtc_broadcast_pulse/DESIGN.md` (Design System Tokens & Guidelines)

---

## 1. Gambaran Umum & Tujuan Sistem
- **Nama Sistem**: SiRahmat — Portal Informasi Siaran, Inventaris Alat & AI Agent "Rahmat" MMTC Radio (107.7 FM STMM Yogyakarta).
- **Mitra / Unit**: MMTC Radio — Divisi Teknik & Program (Divisi Teknik & Logistik Siaran).
- **Masalah Utama yang Diselesaikan**:
  1. Belum tersedianya portal jadwal siaran aktif/harian dan informasi profil stasiun (`radio.mmtc.ac.id`) yang terpusat bagi mahasiswa.
  2. Belum adanya katalog ketersediaan stok alat studio/lapangan secara real-time beserta formulir peminjaman resmi.
  3. Beban pertanyaan berulang kepada staf internal UKM mengenai jadwal siaran dan stok alat, serta risiko *double booking*, kekeliruan data pencatatan manual, dan keterlambatan pengembalian alat tanpa pengingat.

---

## 2. Pengguna & Hak Akses (Role)
1. **Mahasiswa (End-User / Peminjam)** — contoh persona: *Raka Adhitya* (`22/MMTC/04812`).
   - Melihat halaman beranda jadwal siaran (Live ON-AIR, filter per hari Senin–Sabtu, profil radio).
   - Melihat katalog peralatan (*Equipment Vault*), melakukan pencarian, filter kategori, pengurutan stok, dan melihat detail spesifikasi serta matriks ketersediaan slot waktu.
   - Mengajukan peminjaman alat melalui **AI Agent Rahmat** (percakapan) maupun **Formulir Pengajuan Langsung**.
   - Memantau siklus hidup peminjaman miliknya (*Pending*, *Disetujui*, *Sedang Dipinjam*, *Dikembalikan*, *Terlambat*, *Ditolak*), melihat alasan penolakan, tiket barcode serah terima, dan notifikasi pengingat pengembalian.
   - Mengubah jadwal atau membatalkan pengajuan miliknya yang masih berstatus *Pending* (*Menunggu Persetujuan*).
   - Mengajukan ulang (*rebook*) jika pengajuan ditolak.
2. **Admin / Staf Divisi Teknik & Program (Petugas Pengelola)** — contoh persona: *Nadya* (Staf Teknik).
   - Memiliki seluruh akses melihat jadwal siaran & inventaris, ditambah panel **Dispatch & Approval Deck**.
   - Melakukan verifikasi pengajuan peminjaman: **Setujui** (dengan pencegahan *double booking* otomatis), **Tolak** (wajib disertai alasan resmi + opsi rekomendasi alternatif), atau **Tawar Alternatif**.
   - Melakukan proses **Checkout / Serah Terima Fisik** (dari status *Disetujui* → *Sedang Dipinjam*, verifikasi kode tiket/barcode & lokasi loker).
   - Melakukan proses **Pengembalian Alat** (dari status *Sedang Dipinjam* / *Terlambat* → *Dikembalikan*, mencatat kondisi alat saat kembali dan memulihkan stok).
   - Mengelola CRUD master **Jadwal Siaran** (tambah, ubah, hapus, set status Live ON-AIR / Terjadwal / Selesai).
   - Mengelola CRUD master **Inventaris Alat** (tambah, ubah, hapus, atur stok total, kondisi, unit khusus studio, lokasi loker).
   - Melihat **Log & Audit** transaksi serta ekspor/sinkronisasi data master (pengganti/jembatan Google Sheets).

---

## 3. Entitas Data Utama
1. **Pengguna (`users`)**: ID, nama lengkap, email/username, password hash, role (`mahasiswa` / `admin`), NIM/NIP, program studi/divisi, kontak/no HP, foto/avatar, status aktif.
2. **Profil Stasiun Radio (`radio_profile`)**: Nama stasiun, frekuensi (`107.7 FM`), institusi (`STMM MMTC Yogyakarta`), lokasi lab/studio, jam operasional vault, deskripsi profil (`radio.mmtc.ac.id`), aturan peminjaman.
3. **Jadwal Siaran (`broadcast_schedules`)**: ID, judul program, penyiar/host, kategori/genre, hari siaran (`Senin`–`Sabtu`), jam mulai, jam selesai, frekuensi/studio (`Studio Utama` / `Studio 2 FM`), status (`on_air`, `terjadwal`, `selesai`), apakah prioritas tinggi/khusus (mis. *Siaran Khusus Wisuda*), poster/gambar, deskripsi.
4. **Peralatan / Inventaris (`equipment`)**: ID, kode SKU/aset, nama alat, kategori (`Mikrofon`, `Audio Recorder`, `Mixer & Interface`, `Headphone`, `Kabel & Stand`), deskripsi singkat, spesifikasi teknis (3 atribut ringkas + daftar kelengkapan paket), total unit, stok tersedia, stok maintenance, status (`tersedia`, `unit_studio`, `maintenance`), lokasi loker, gambar.
5. **Peminjaman (`loans`)**: ID, kode tiket (`#MMTC-YYYY-XXXX`), ID peminjam (`user_id`), ID alat (`equipment_id`), jumlah unit, tanggal & jam mulai, tanggal & jam selesai, keperluan (`Tugas Praktik Mata Kuliah`, `Produksi Siaran On-Air MMTC`, `Liputan Berita Kampus Terbuka`, `Kegiatan Acara Resmi UKM`), catatan/dosen pengampu, file surat pengantar (opsional upload), status (`pending`, `disetujui`, `dipinjam`, `dikembalikan`, `terlambat`, `ditolak`, `dibatalkan`), alasan penolakan, catatan alternatif dari admin, waktu persetujuan, waktu serah terima, waktu kembali aktual, ID admin pemroses.
6. **Pesan Chat AI Agent Rahmat (`chat_messages`)**: ID, ID pengguna, pengirim (`user` / `rahmat`), isi pesan teks, payload JSON kartu booking terstruktur (jika ada slot terisi), status kartu (`draft`, `confirmed`, `expired`), timestamp.
7. **Notifikasi (`notifications`)**: ID, ID pengguna, ID peminjaman terkait, judul, pesan, tipe (`info`, `approved`, `rejected`, `reminder`, `conflict`), status baca (`is_read`), timestamp.
8. **Log Audit & Sinkronisasi (`audit_logs`)**: ID, ID aktor, aksi, target entitas & ID, detail perubahan, timestamp.

---

## 4. Aturan Bisnis & Validasi
1. **Durasi Peminjaman Maksimal**:
   - Peminjaman mahasiswa maksimal **3 hari kerja** (atau maksimal 72 jam dalam satu pengajuan), dan untuk shift harian studio mengikuti jam operasional Vault (08:00–21:00 WIB; di atas 21:00 Vault tutup).
2. **Validasi Kuota & Pencegahan Double-Booking (Anti-Bentrok)**:
   - Jumlah unit yang dipinjam harus `>= 1` dan `<= stok tersedia` pada rentang waktu yang dipilih.
   - Perhitungan ketersediaan real-time harus menghitung overlap waktu terhadap peminjaman lain yang berstatus `disetujui` atau `dipinjam` (serta memberi peringatan jika ada `pending` lain atau jadwal siaran prioritas tinggi yang menggunakan studio/alat pada jam yang bertabrakan).
   - Pada panel Admin, jika terjadi *race condition* atau bentrok kuota (sisa unit pada slot waktu tersebut `< jumlah diminta`), tombol **Setujui Peminjaman** wajib terkunci/ditolak secara server-side dengan pesan bentrok yang jelas.
3. **Siklus Status Peminjaman**:
   - `pending` (*Menunggu Persetujuan*) → dapat diubah jadwal/dibatalkan oleh mahasiswa; dapat disetujui atau ditolak oleh admin.
   - `disetujui` (*Siap Serah Terima*) → menunggu mahasiswa mengambil alat di meja Divisi Teknik dengan menunjukkan Tiket/Barcode.
   - `dipinjam` (*Sedang Dipinjam*) → alat sedang dibawa/digunakan; countdown batas waktu pengembalian aktif; memicu pengingat H-2 jam sebelum batas kembali.
   - `terlambat` (*Terlambat*) → otomatis terdeteksi jika waktu sekarang melewati `jam_selesai` dan alat belum dikembalikan.
   - `dikembalikan` (*Selesai*) → alat sudah diterima kembali oleh staf teknik dalam kondisi baik; stok/slot waktu kembali bebas.
   - `ditolak` (*Ditolak Staf*) → **wajib** menyertakan alasan resmi penolakan (FR-06) agar transparan bagi mahasiswa, serta opsional menyertakan rekomendasi alat alternatif.
   - `dibatalkan` (*Dibatalkan Mahasiswa*) → pembatalan pengajuan sebelum disetujui.
4. **Aturan Surat Pengantar / Izin Mata Kuliah**:
   - Mahasiswa wajib mencantumkan keterangan keperluan & nama dosen pengampu/mata kuliah (serta dapat mengunggah surat pengantar/KRS berformat PDF/JPG/PNG maksimal 2 MB).
5. **AI Agent "Rahmat" (FR-04 Grounding & Anti-Halusinasi)**:
   - Ekstraksi 5 slot wajib untuk pengajuan pinjam: (1) Nama Alat, (2) Jumlah Unit, (3) Tanggal & Jam Mulai, (4) Tanggal & Jam Selesai, (5) Keperluan.
   - Semua jawaban jadwal, profil radio, aturan, dan stok harus bersumber langsung dari database MySQL (*grounded*), tidak boleh mengarang jadwal/stok yang tidak ada.
   - Pengajuan via chat **tidak langsung masuk** sebelum mahasiswa menekan tombol konfirmasi eksplisit pada *Booking Summary Card*.

---

## 5. Istilah & Kamus Domain
- **Tally Light / ON-AIR**: Indikator merah crimson yang menandakan siaran sedang berlangsung aktif atau status mendesak/kritis.
- **Equipment Vault**: Ruang/sistem penyimpanan & katalog inventaris peralatan teknik MMTC Radio.
- **Dispatch Deck**: Panel kendali staf Divisi Teknik untuk menyetujui, menolak, memverifikasi serah terima, dan memantau pengembalian alat.
- **Slot Waktu**: Rentang jam operasional peminjaman alat (mis. `08:00 - 12:00`, `13:00 - 17:00`, `17:00 - 21:00`).
- **STMM / MMTC**: Sekolah Tinggi Multi Media "MMTC" Yogyakarta, kampus mitra pengelola stasiun radio 107.7 FM.

