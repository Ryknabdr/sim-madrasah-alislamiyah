# Domain Glossary — Kamus Istilah Baku

## Metadata

- **Document Title**: Domain Glossary
- **Document ID**: `domain-glossary`
- **Archetype**: `Domain`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Seluruh Dokumentasi, Penamaan Database, Kode Backend, dan Label UI`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menetapkan definisi istilah tunggal agar pihak **MA Al-Islamiyah Danawarih**, dosen pembimbing, developer, maupun AI Assistant memakai terminologi yang seragam antara kebutuhan bisnis, tabel database, dan label UI.

---

## 2. Istilah Kelembagaan & Akademik (`academic-management`)

| Istilah | Singkatan / Kode | Definisi Resmi dalam Sistem |
| :--- | :--- | :--- |
| **Madrasah** | `School` | Institusi pendidikan tunggal pengguna sistem: **MA Al-Islamiyah Danawarih** (NPSN `20364512`). |
| **Guru & Tenaga Kependidikan** | `GTK` / `StaffMember` | Seluruh pegawai madrasah (`28` orang aktif): Kepala Madrasah, Guru Mapel, Staf Tata Usaha, dan Bendahara. |
| **Rombongan Belajar** | `Rombel` | Kelompok kelas siswa pada tahun ajaran aktif (`8` rombel: `X-A`, `X-B`, `XI-IPA`, `XI-IPS`, `XI-Agama`, `XII-IPA`, `XII-IPS`, `XII-Agama`). |
| **Mata Pelajaran** | `Mapel` / `Subject` | Unit mata pelajaran kurikulum madrasah (`Umum`, `Agama`, `Peminatan`) dengan kode unik (mis. `ARB-01`). |
| **Tahun Ajaran** | `AcademicYear` | Siklus tahun ajaran & semester (`Ganjil` / `Genap`), di mana hanya tepat satu baris yang berstatus `Aktif`. |
| **Jadwal Pelajaran** | `Schedule` | Pemetaan hari (`Senin`–`Sabtu`), slot jam pelajaran, `Rombel`, `Mapel`, dan `Guru` yang wajib bebas bentrok guru & rombel. |
| **Kartu QR Siswa** | `qr_token` | Token unik siswa (mis. `QR-26-001`) yang dicetak menjadi QR Code PDF sebagai sarana presensi bagi siswa non-HP atau cadangan. |

---

## 3. Istilah Presensi & Geofencing (`attendance-geofencing`)

| Istilah | Singkatan / Kode | Definisi Resmi dalam Sistem |
| :--- | :--- | :--- |
| **Pelaku Presensi** | `AttendanceActor` | Konsep generalisasi UML yang diwarisi oleh **Guru** (`teacher`) dan **Siswa** (`student`) untuk presensi harian serta riwayat pribadi. |
| **Geofencing Haversine** | `Geofence` | Area radius virtual berbentuk lingkaran yang dihitung secara matematis di server dari koordinat pusat madrasah (default radius `100 m`, akurasi GPS maksimal `50 m`). |
| **Presensi Harian** | `DailyAttendance` | Catatan presensi `check_in` (default `07:00`) dan `check_out` (default `14:00`) milik Guru maupun Siswa, dikunci unik per `(user_id, attendance_date, type)`. |
| **Scan QR Piket** | `qr_piket` | Mode presensi untuk siswa non-HP dengan memindai Kartu QR Siswa menggunakan kamera HP/webcam Guru Piket. |
| **Input Manual Surat*** | `manual_piket` | Pencatatan status `Izin*` atau `Sakit*` oleh Guru Piket / TU berdasarkan surat fisik tertulis dari orang tua/wali murid (ditandai `*` di UI sebagai penanda surat fisik, bukan form online). |
| **Presensi Per Mapel** | `LessonAttendance` | Daftar hadir siswa per sesi jadwal mata pelajaran (`Hadir`, `Izin*`, `Sakit*`, `Alpha`) plus catatan materi/sesi opsional dari Guru. |
| **Rekap Terpisah** | `SeparatedRecap` | Pemisahan tegas tampilan & ekspor **Tab Rekap Siswa (284)** dan **Tab Rekap Guru (28)** pada mode **Harian** maupun **Bulanan**. |

---

## 4. Istilah Keuangan & Web Publik (`finance-management`, `public-website`)

| Istilah | Singkatan / Kode | Definisi Resmi dalam Sistem |
| :--- | :--- | :--- |
| **Jenis Tagihan** | `FeeType` | Master tarif biaya pendidikan (`SPP Bulanan`, `Iuran PTS`, `Iuran PAS`, `Seragam`) beserta siklus (`Bulanan`, `Per Semester`, `Sekali Bayar`) dan sasaran rombel. |
| **Tagihan Siswa** | `StudentBill` | Tagihan individu siswa hasil generate massal dari `AcademicReadContract` dengan 3 status: `Belum Lunas` (`unpaid`), `Cicil` (`partial`), `Lunas` (`paid`). |
| **Pembayaran Loket TU** | `BillPayment` | Catatan transaksi tunai manual di loket Tata Usaha oleh Bendahara dengan nomor kuitansi unik (mis. `KW-2026-0861`) — tanpa *payment gateway*. |
| **Koreksi Status & Audit Log** | `StatusCorrection` | Perubahan administratif Bendahara (mis. koreksi `Lunas → Cicil` atau reset ke `Belum Lunas`) yang wajib tercatat dalam `audit_logs` di dalam `DB::transaction()`. |
| **Portal Tagihan Siswa** | `StudentBillPortal` | Tampilan portal bagi Siswa/Wali untuk memantau total tunggakan aktif, rincian status bayar, riwayat cicilan, dan melihat kuitansi tanpa kemampuan mengubah data. |
| **Direktori GTK Publik** | `PublicGtkDirectory` | Daftar guru & pegawai yang tampil pada Website Publik (tanpa login) dengan sinkronisasi *Read-Only* otomatis dari modul `academic-management`. |
