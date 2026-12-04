# Module Map & Capability Boundaries

## Metadata

- **Document Title**: Module Map & Capability Boundaries
- **Document ID**: `domain-module-map`
- **Archetype**: `Domain`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `System Architecture, All 4 Business Modules & Shared Core`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Memetakan seluruh kebutuhan operasional **MA Al-Islamiyah Danawarih** ke dalam **4 Modul Bisnis Terisolasi + Shared Core** selaras dengan **5 Use Case Diagram Standar UML** agar tidak terjadi tumpang tindih tabel maupun pelanggaran batas tanggung jawab antarmodul.

---

## 2. Peta 4 Modul Bisnis & Shared Core

| Unit Arsitektur | Nama | Folder Backend (`app/`) | Tanggung Jawab Utama & Use Case Terkait |
| :--- | :--- | :--- | :--- |
| **Shared Core** | Fondasi Bersama (`auth-rbac`, `settings`, `media`) | `app/Core/` | Login & Validasi RBAC 6 peran (`HTTP 403`), Profil & Ganti Kata Sandi Pribadi, Reset Sandi terverifikasi, Manajemen Akun (`admin`), Pengaturan Profil Madrasah + Koordinat GPS + Radius (`100 m`) + Jam Kerja (`07:00–14:00`), penyimpanan file media lokal, dan `AuditLog`. |
| **Modul 1** | `academic-management` | `app/Modules/Academic/` | **Source of Truth Data Induk**: Siswa (`284`), GTK (`28`), Rombel (`8`), Mapel, Tahun Ajaran Aktif (`Ganjil`/`Genap`), Import Massal Excel/CSV, Generate & Cetak Kartu QR Siswa (PDF), Penyusunan Jadwal Anti-Bentrok (`HTTP 422`), Lihat Jadwal Guru & Siswa, serta ekspos `AcademicReadContract`. |
| **Modul 2** | `attendance-geofencing` | `app/Modules/Attendance/` | Presensi Harian Masuk/Pulang Guru & Siswa via GPS Haversine (`<= 100 m`, akurasi `<= 50 m`) atau Scan Kartu QR alternatif, kunci unik anti-duplikasi `(user_id, attendance_date, type)`, Scan QR Piket Non-HP, Input Manual Izin*/Sakit* Surat Fisik, Presensi Per Mapel, Riwayat Pribadi, serta **Rekap Terpisah Siswa & Guru** (Harian/Bulanan, Koreksi TU, Read-Only Kepsek, Ekspor PDF/Excel). |
| **Modul 3** | `finance-management` | `app/Modules/Finance/` | Keuangan Simpel Tunai Loket TU (Non-Payment Gateway): Kelola Jenis & Nominal Tagihan, Generate Tagihan Massal (lewat `AcademicReadContract`, anti-duplikasi periode), Catat Pembayaran & Status (`Belum Lunas`, `Cicil`, `Lunas`), Koreksi Status + Audit Log dalam `DB::transaction()`, Cetak Kuitansi & Rekap Tunggakan PDF/Excel, Laporan Read-Only Kepsek, serta Portal Tagihan Siswa. |
| **Modul 4** | `public-website` | `app/Modules/PublicWebsite/` | Website Publik Ringkas (`PublicLayout`): CMS Tata Usaha (Kelola Berita Berkategori + Foto Sampul, Kelola Profil/Visi Misi/Kontak) dan Akses Publik Non-Login (Beranda, Profil, Direktori GTK sinkron *Read-Only*, Berita & Detail, Peta OSM). |

---

## 3. High-Level Dependency Map (Hulu ke Hilir — Read-Only Contracts)

```text
                    ┌───────────────────────────────────┐
                    │         Shared Core (Core)        │
                    │  auth-rbac │ settings │ media/log │
                    └─────────────────┬─────────────────┘
                                      │ Auth, Config GPS/Radius, Audit
                                      ▼
                    ┌───────────────────────────────────┐
                    │     1. academic-management        │
                    │  (Siswa, GTK, Rombel, Mapel, TA,  │
                    │   Kartu QR, Jadwal Anti-Bentrok)  │
                    └───────┬─────────┬─────────┬───────┘
                            │         │         │
         AcademicReadContract (Read-Only Contracts — dilarang tulis langsung!)
            ┌───────────────┘         │         └───────────────┐
            ▼                         ▼                         ▼
┌───────────────────────┐ ┌───────────────────────┐ ┌───────────────────────┐
│2. attendance-geofencing│ │ 3. finance-management │ │   4. public-website   │
│ - GPS Haversine & QR  │ │ - Jenis & Tagihan     │ │ - Profil & Peta OSM   │
│ - Piket QR & Surat*   │ │ - Bayar Loket TU      │ │ - Berita & Sampul     │
│ - Mapel & Riwayat     │ │ - Kuitansi & Tunggakan│ │ - Direktori GTK       │
│ - Rekap Siswa vs Guru │ │ - Portal Siswa        │ │   (Sinkron Read-Only) │
└───────────────────────┘ └───────────────────────┘ └───────────────────────┘
```

---

## 4. Aturan Ketegasan Batas Modul

1. **Academic as Single Source of Truth**: Data siswa, rombel, guru, dan jadwal **hanya boleh dibuat/diubah di `academic-management`**.
2. **Dilarang Query Tulis Lintas Modul**:
   - `finance-management` memanggil kontrak baca `AcademicReadContract` untuk mengambil daftar siswa aktif dan rombel saat membuat tagihan massal—tidak membuat tabel siswa duplikat.
   - `attendance-geofencing` memanggil `AcademicReadContract` untuk memvalidasi token QR siswa, daftar rombel siswa, dan daftar jadwal mengajar guru.
   - `public-website` memanggil `AcademicReadContract` untuk menampilkan **Direktori GTK** secara *Read-Only*.
3. **Ekspor & Laporan Terlokalisasi**: Ekspor presensi (PDF/Excel) dikelola di dalam `attendance-geofencing`, sedangkan ekspor kuitansi & rekap tunggakan (PDF/Excel) dikelola di dalam `finance-management`.
