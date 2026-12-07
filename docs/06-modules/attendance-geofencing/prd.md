# PRD: Manajemen Presensi & Geofencing (`attendance-geofencing`)

## Metadata

- **Document Title**: PRD — Manajemen Presensi & Geofencing
- **Document ID**: `mod-attendance-prd`
- **Archetype**: `PRD`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `attendance-geofencing`
- **Last Updated**: `2026-12-04`

---

## 1. Tujuan Bisnis & Pemetaan Use Case (`UC_03`)

Menghilangkan potensi titip absen melalui geofencing Haversine di server sekaligus memastikan siswa tanpa HP tetap dapat presensi cepat via Kartu QR Piket dan menyediakan rekap terpisah antara Siswa dan Guru.

---

## 2. Daftar Fitur & Kebutuhan Fungsional

| ID | Fitur | Aktor | Deskripsi & Aturan Wajib |
| :--- | :--- | :--- | :--- |
| `ATT-01` | **Presensi Harian GPS Haversine (`«include»`)** | `teacher`, `student` | Klik Masuk / Pulang → kirim GPS (`lat`, `lng`, `accuracy`) → wajib lolos `distance <= 100 m` & `accuracy <= 50 m` di server (`HTTP 422` jika gagal). |
| `ATT-02` | **Alternatif Scan Kartu QR (`«extend»`)** | `teacher`, `student` | Tab Scan Kartu QR via kamera (`html5-qrcode`) / loket bila perangkat tidak mendukung GPS atau dalam kondisi tertentu. |
| `ATT-03` | **Scan QR Piket (Non-HP / Cadangan)** | `teacher` | Guru Piket memindai Kartu QR Siswa (`qr_token`) milik siswa mana pun untuk langsung mencatat masuk/pulang (`qr_piket`), dan menampilkan alert informatif bila siswa sudah tercatat hari itu. |
| `ATT-04` | **Input Manual Izin*/Sakit* Surat Fisik (`«extend»`)** | `teacher` | Guru Piket memilih siswa, tanggal, status (`Sakit*` atau `Izin*`), dan keterangan surat fisik orang tua tanpa form online siswa. |
| `ATT-05` | **Input Presensi Per Mata Pelajaran** | `teacher` | Memilih sesi jadwal mengajar → set status siswa per kelas (`Hadir`, `Izin*`, `Sakit*`, `Alpha` + tombol *Set Semua Hadir*) + catatan per siswa + catatan materi sesi opsional. |
| `ATT-06` | **Riwayat Kehadiran Pribadi** | `teacher`, `student` | Melihat ringkasan KPI bulan berjalan (`Hadir`, `Izin*`, `Sakit*`, `Alpha`) dan tabel log harian terfilter bulan & status. |
| `ATT-07` | **Rekap Presensi Terpisah Siswa & Guru (`«extend»` Koreksi & Ekspor)** | `tu`, `headmaster` (RO) | Tab **Rekap Siswa** (filter Rombel, Harian/Bulanan, Cari NISN/Nama) & Tab **Rekap Guru** (filter Harian/Bulanan, Cari NIP/Nama). Kebab Menu: *Detail Log Presensi*, plus *Koreksi Status* khusus `tu` (tercatat `AuditLog`). Tombol ekspor **PDF (`dompdf`)** & **Excel (`.xlsx`)**. |

---

## 3. Acceptance Criteria

1. Submit presensi GPS dari koordinat di luar radius `100 m` atau akurasi `> 50 m` ditolak server (`HTTP 422`) dan tidak tersimpan ke `daily_attendances`.
2. Siswa bebas memilih presensi mandiri via GPS/QR atau diabsenkan Guru Piket via Scan QR; apabila sesi sudah tercatat sebelumnya (termasuk status `Izin*`/`Sakit*` di tanggal sama), UI menampilkan **alert informatif sudah absen** (jam & metode) dan database terjaga tanpa baris ganda berkat indeks unik `(user_id, attendance_date, type)` tanpa memicu error gagal `422`/`500`.
3. Halaman Rekap menampilkan Tab Siswa dan Tab Guru secara terpisah dengan mode Harian dan Bulanan.
4. `headmaster` dapat membuka Rekap dan mengekspor PDF/Excel, tetapi tidak memiliki menu *Koreksi Status* dan endpoint `PATCH` koreksi menolak `headmaster` dengan `HTTP 403`.
