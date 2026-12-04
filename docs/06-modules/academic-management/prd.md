# PRD: Manajemen Akademik Dasar (`academic-management`)

## Metadata

- **Document Title**: PRD — Manajemen Akademik Dasar
- **Document ID**: `mod-academic-prd`
- **Archetype**: `PRD`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `academic-management`
- **Last Updated**: `2026-12-04`

---

## 1. Tujuan Bisnis & Pemetaan Use Case (`UC_02`)

Menyatukan data induk madrasah dan jadwal pelajaran dalam satu modul terkendali milik **Tata Usaha (`tu`)** agar tidak ada duplikasi penginputan di presensi, keuangan, maupun website publik.

---

## 2. Daftar Fitur & Kebutuhan Fungsional

| ID | Fitur | Aktor | Deskripsi & Aturan Wajib |
| :--- | :--- | :--- | :--- |
| `ACD-01` | **Kelola Data Induk Siswa (`284`)** | `tu` | CRUD Siswa (`NISN`, `Nama`, `L/P`, `Rombel`, `Nama Wali`, `Mode Presensi`: `mobile_gps` / `qr_piket`, `Status`: `Aktif`, `Lulus`, `Mutasi`, `Nonaktif`), cari & filter status, lihat Detail Siswa & QR, generate otomatis `qr_token` unik. |
| `ACD-02` | **Kelola Data Induk GTK (`28`)** | `tu` | CRUD GTK (`NIP/NUPTK`, `Nama & Gelar`, `Jabatan`, `Bidang/Mapel Utama`, `Status`: `Aktif`, `Cuti`, `Mutasi`, `Nonaktif`, toggle `Tampil di Web Publik`), cari & filter status, Detail GTK lengkap dengan jadwal mengajarnya. |
| `ACD-03` | **Import Massal Excel/CSV (`«extend»`)** | `tu` | Unduh template `.xlsx`, unggah berkas `.xlsx/.xls/.csv` untuk Siswa atau GTK, tampilkan pratinjau validasi baris (`Valid Baru` vs `Duplikat NISN/NIP Dilewati`), lalu simpan baris valid dalam `DB::transaction()`. |
| `ACD-04` | **Kelola Rombel (`8`), Mapel & Tahun Ajaran** | `tu` | CRUD Rombel (`X-A`..`XII-Agama`, tingkat, wali kelas, hitung jumlah siswa aktif), CRUD Mapel (`Kode` unik, `Nama`, `Kelompok`: `Umum`/`Agama`/`Peminatan`), serta kelola & aktivasi tepat satu Tahun Ajaran + Semester aktif (`RULE-001`). |
| `ACD-05` | **Kelola & Cetak Kartu QR Siswa (`«extend»`)** | `tu` | Filter per Rombel, Reset Token QR per siswa atau Generate Ulang Semua Token, Pratinjau & Cetak **Kartu QR Satuan PDF**, dan Cetak **Daftar Kartu QR Massal PDF (A4 Grid)** via `chillerlan/php-qrcode` + `dompdf`. |
| `ACD-06` | **Penyusunan Jadwal Anti-Bentrok (`«include»`)** | `tu` | CRUD Jadwal Pelajaran (`Hari Senin–Sabtu`, `Slot Jam`, `Rombel`, `Mapel`, `Guru`), mendukung **Tampilan Daftar/Tabel** dan **Matriks Mingguan**. Wajib memanggil **Validasi Bentrok Guru & Rombel (`HTTP 422`)** sebelum menyimpan. |
| `ACD-07` | **Lihat Jadwal Pribadi** | `teacher`, `student` | `teacher` melihat *Jadwal Mengajar Saya*; `student` melihat *Jadwal Pelajaran Rombelnya*, masing-masing dengan tab **Per Hari** dan **Matriks Mingguan**. |

---

## 3. Acceptance Criteria

1. Mengaktifkan satu Tahun Ajaran baru otomatis menonaktifkan Tahun Ajaran aktif sebelumnya (`RULE-001`).
2. Upload file import berisi NISN/NIP duplikat tidak menyebabkan error 500; baris duplikat ditandai/dilewati dan hanya baris valid baru yang tersimpan.
3. Penambahan/perubahan jadwal dengan kombinasi `(Hari, Jam)` yang sudah dipakai **guru yang sama** atau **rombel yang sama** wajib ditolak **`HTTP 422`** dengan pesan alasan bentrok yang spesifik.
4. Akses `student` atau `teacher` ke route `/tu/academic/master-data`, `/tu/jadwal`, atau `/tu/qr-cards` ditolak **`HTTP 403`**.
5. Perubahan data GTK di modul ini otomatis tercermin pada Direktori GTK di `public-website`.
