# Roles & Actors Specification

## Metadata

- **Document Title**: Roles & Actors Specification
- **Document ID**: `domain-roles-actors`
- **Archetype**: `Domain`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Authorization (RBAC), UI Navigation, Per-Module Auth Matrix`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Mendefinisikan **7 aktor sistem** (6 peran internal terautentikasi + 1 peran publik non-login) beserta hubungan generalisasi UML sesuai **5 Use Case Diagram** dan **UI Mockup SIM Madrasah**.

> [!IMPORTANT]
> Sistem menggunakan model peran tegas **1 Akun = 1 Role Utama (`spatie/laravel-permission`)** dari daftar 6 peran internal baku di bawah ini agar navigasi menu, batas otorisasi (`HTTP 403`), dan aturan domain tetap sederhana dan jelas.

---

## 2. Generalisasi Aktor Standar UML

1. **`Pengguna Terautentikasi` (Abstract Actor)**: Diwarisi oleh seluruh **6 peran internal** (`admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student`) untuk kemampuan bersama:
   - **Login & Validasi RBAC** (`POST /login`, redirect dashboard per role, penolakan akses lintas peran dengan `HTTP 403 Forbidden`, serta permintaan bantuan reset sandi terverifikasi Admin/TU).
   - **Kelola Profil & Kata Sandi Pribadi** (`/profile`: ubah nama/kontak darurat & ganti kata sandi minimal 8 karakter).
2. **`Pelaku Presensi` (Abstract Actor)**: Diwarisi oleh **`teacher`** dan **`student`** pada modul `attendance-geofencing` untuk:
   - **Presensi Harian Masuk / Pulang** (`mobile_gps` Haversine `<= 100 m` atau alternatif `Scan Kartu QR`).
   - **Lihat Riwayat Kehadiran Pribadi** (filter bulan & status).

---

## 3. Daftar Aktor Internal (6 Role Terautentikasi)

| Kode Role | Label UI / Nama Peran | Modul & Tanggung Jawab Utama |
| :--- | :--- | :--- |
| `admin` | **Admin (`admin`)** | **Shared Core**: Mengelola seluruh akun pengguna & penugasan 6 role RBAC (`Tambah/Edit/Reset Sandi/Aktif-Nonaktif`), serta mengatur Profil Madrasah (`NPSN`, alamat), koordinat GPS pusat, radius geofencing (`100 m`), batas akurasi GPS (`50 m`), dan jam operasional (`07:00–14:00`). |
| `tu` | **Tata Usaha (`tu`)** | **`academic-management`**: Mengelola Data Induk Siswa (`284`), GTK (`28`), Rombel (`8`), Mapel, Tahun Ajaran Aktif, Import Massal Excel/CSV, Penyusunan Jadwal Anti-Bentrok, Generate & Cetak Kartu QR Siswa (PDF).<br>**`attendance-geofencing`**: Meninjau **Rekap Presensi Terpisah (Siswa & Guru)** mode Harian/Bulanan, mengoreksi status izin/sakit susulan (ber-Audit Log), dan Ekspor PDF/Excel.<br>**`public-website`**: Mengelola berita berkategori beserta foto sampul dan profil/visi misi/kontak publik. |
| `headmaster` | **Kepala Sekolah (`headmaster`)** | **Pemantauan Pimpinan (`Read-Only`)**: Melihat Dashboard KPI pimpinan, meninjau **Rekap Presensi Terpisah (Siswa & Guru)** + ekspor PDF/Excel, serta meninjau **Laporan Keuangan & Rekap Tunggakan per 8 Rombel** + cetak PDF. Tidak memiliki tombol tambah/ubah/hapus data operasional. |
| `treasurer` | **Bendahara (`treasurer`)** | **`finance-management`**: Mengelola Jenis & Nominal Tagihan, melakukan Generate Tagihan Massal lewat kontrak Akademik, mencatat pembayaran tunai manual di loket TU (`Belum Lunas`, `Cicil`, `Lunas`), melakukan Koreksi Status wajib ber-Audit Log, melihat Riwayat Cicilan, mencetak Kuitansi PDF per transaksi, dan mengekspor Rekap Tunggakan PDF/Excel. |
| `teacher` | **Guru (`teacher`)** | **`academic-management`**: Melihat Jadwal Mengajar Saya (Per Hari & Matriks Mingguan).<br>**`attendance-geofencing`**: Mewarisi `Pelaku Presensi` (Absen Masuk/Pulang GPS/QR & Riwayat Pribadi), menjalankan **Scan Kartu QR Piket (Non-HP)** untuk siswa tanpa HP, **Input Manual Izin*/Sakit*** dari surat fisik orang tua, serta mengisi **Presensi Per Mata Pelajaran**. |
| `student` | **Siswa / Wali (`student`)** | **`academic-management`**: Melihat Jadwal Pelajaran Rombelnya (Per Hari & Matriks Mingguan).<br>**`attendance-geofencing`**: Mewarisi `Pelaku Presensi` (Absen Masuk/Pulang GPS Haversine atau Kartu QR & Riwayat Pribadi).<br>**`finance-management`**: Mengakses **Portal Tagihan & Tunggakan Siswa** (read-only) untuk memantau total tunggakan, status tagihan, riwayat cicilan, dan melihat Kuitansi PDF bersama wali murid. |

---

## 4. Daftar Aktor Eksternal (1 Role Non-Login)

| Kode Role | Label UI / Nama Peran | Tanggung Jawab & Hak Akses |
| :--- | :--- | :--- |
| `public_visitor` | **Pengunjung Publik `[Non-Login]`** | Masyarakat umum, calon wali murid, atau tamu yang mengakses **`public-website`** tanpa autentikasi: Beranda, Profil & Visi Misi, Direktori GTK (tersinkron *Read-Only*), Berita & Detail Artikel yang berstatus `Terbit`, serta Peta Lokasi Interaktif (OSM) dan kontak layanan TU. |

---

## 5. Aturan Penugasan & Keamanan Peran

1. **Penegakan Dual-Layer**:
   - Backend memvalidasi role melalui middleware `role:...` dan Laravel `Policy` — akses lintas peran otomatis mengembalikan **`HTTP 403 Forbidden`** (dengan halaman/komponen pesan penolakan RBAC yang informatif).
   - Frontend (`AppLayout.vue`) menyaring item sidebar berdasarkan peran & izin aktif dari shared props Inertia.
2. **Scoped Data**:
   - `student` hanya dapat melihat jadwal rombelnya sendiri, riwayat presensi pribadinya, dan tagihan miliknya sendiri (dicegah mengakses tagihan siswa lain).
   - `teacher` hanya dapat mengisi Presensi Mapel pada jadwal yang terkait dengannya (atau mode piket untuk Scan QR & Input Manual Surat Fisik*).
   - `headmaster` murni **Read-Only** pada seluruh rekap presensi dan laporan keuangan.
3. **Status Akun Nonaktif**: Akun `user`, `student`, atau `gtk` yang berstatus `Nonaktif` / `Lulus` / `Mutasi` tidak diperbolehkan login ke dashboard internal.
