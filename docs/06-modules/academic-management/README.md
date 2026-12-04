# Modul 1: Manajemen Akademik Dasar (`academic-management`)

## Metadata

- **Document Title**: Module Overview — Manajemen Akademik Dasar
- **Document ID**: `mod-academic-readme`
- **Archetype**: `Module Index`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `academic-management` (`app/Modules/Academic/`)
- **Last Updated**: `2026-12-04`

---

## 1. Ringkasan Tanggung Jawab Modul

Modul **`academic-management`** bertindak sebagai **Single Source of Truth** untuk seluruh data induk madrasah dan penjadwalan KBM pada **MA Al-Islamiyah Danawarih** (skala awal `284` siswa, `28` GTK, `8` rombel):

1. Mengelola Tahun Ajaran & Semester Aktif (`Ganjil` / `Genap`), Mata Pelajaran, Rombongan Belajar (`X-A` s/d `XII-Agama`), Data GTK, dan Data Siswa beserta token Kartu QR (`qr_token`).
2. Menyediakan **Import Massal Excel/CSV** (`.xlsx`/`.csv`) untuk data Siswa dan GTK dengan pratinjau validasi & lewati duplikasi.
3. Menyediakan manajemen & pencetakan **Kartu QR Siswa** (Satuan dan Daftar Massal A4 PDF) bagi siswa non-HP (`qr_piket`) maupun cadangan.
4. Menyediakan **Penyusunan Jadwal Pelajaran** (tampilan Tabel dan Matriks Mingguan Senin–Sabtu) disertai **`ScheduleConflictCheckerService`** yang menolak bentrok guru atau kelas (`HTTP 422`).
5. Menyediakan tampilan **Lihat Jadwal** untuk `teacher` dan `student`.
6. Mengekspos antarmuka baca-saja **`AcademicReadContract`** untuk dikonsumsi oleh `attendance-geofencing`, `finance-management`, dan `public-website`.

---

## 2. Urutan Baca Paket Modul

1. [`README.md`](./README.md) *(dokumen ini)*
2. [`prd.md`](./prd.md) — Kebutuhan fungsional, fitur UI, dan *Acceptance Criteria*.
3. [`domain-model.md`](./domain-model.md) — Entitas, relasi domain, Enum PHP, dan aturan bisnis modul.
4. [`workflows.md`](./workflows.md) — Alur pengguna step-by-step (CRUD, Import Excel, Jadwal Anti-Bentrok, Cetak QR).
5. [`authorization-matrix.md`](./authorization-matrix.md) — Matriks izin peran (`admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student`).
6. [`implementation-spec.md`](./implementation-spec.md) — Skema tabel DB lengkap, Actions/Services, `AcademicReadContract`, Routes, dan halaman Vue.
