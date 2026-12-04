# Workflows: Manajemen Akademik Dasar (`academic-management`)

## Metadata

- **Document Title**: Workflows — Manajemen Akademik Dasar
- **Document ID**: `mod-academic-workflows`
- **Archetype**: `Workflow`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `academic-management`
- **Last Updated**: `2026-12-04`

---

## 1. Alur Import Massal Siswa / GTK (Excel / CSV)

```text
TU Klik "Import Excel / CSV" di tab Siswa atau GTK
   ├──► (Opsional) Klik "Unduh Template" -> dapat file .xlsx standar kolom
   └──► Unggah berkas .xlsx/.csv
           │
           ▼
   PreviewImportAction (Parse & cek duplikasi NISN/NIP terhadap DB)
           │  Tampilkan tabel pratinjau: [Valid Baru] vs [Duplikat (Dilewati)]
           ▼
   TU Klik "Impor N Baris Valid"
           │
           ▼
   ExecuteImportAction (DB::transaction): insert baris valid, skip duplikat,
   generate qr_token unik untuk siswa baru -> Flash success + refresh tabel
```

### Header Kolom Baku Template Import (`ACD-TSK-04`)
Agar file template unduhan dan parser import selaras 100%, gunakan nama kolom *snake_case* berikut pada baris header (`row 1`):
- **`Template_Import_Siswa.xlsx` / `.csv`**: `nisn`, `nama_lengkap`, `jk` (`L`|`P`), `rombel` (`X-A`..`XII-Agama`), `nama_wali`, `mode_presensi` (`mobile_gps`|`qr_piket`), `status` *(opsional, default `active`)*.
- **`Template_Import_GTK.xlsx` / `.csv`**: `nip`, `nama_lengkap`, `jabatan`, `mapel_utama`, `peran_akun` (`teacher`|`tu`|`headmaster`|`treasurer`|`admin`), `tampil_publik` (`1`|`0`, default `1`).

---

## 2. Alur Penyusunan Jadwal Anti-Bentrok

```text
TU Buka Menu Penyusunan Jadwal -> Mode Tabel atau Matriks Mingguan
   │  (Di Matriks Mingguan, TU bisa klik slot kosong langsung pre-fill Hari & Jam)
   ▼
Isi Form: Hari, Slot Jam, Rombel, Mata Pelajaran, Guru Pengajar -> Simpan
   │
   ▼
ScheduleConflictCheckerService::check(...)
   ├── Bentrok Guru di (Hari, Jam)? ──► Tolak HTTP 422 ("Guru X sudah terjadwal di Rombel Y")
   ├── Bentrok Rombel di (Hari, Jam)? ► Tolak HTTP 422 ("Rombel X sudah terisi Mapel Y")
   └── Bebas Bentrok ─────────────────► Simpan ke schedules -> Badge "Bebas Bentrok" + Toast
```

---

## 3. Alur Generate & Cetak Kartu QR Siswa

1. TU membuka menu **Generate & Cetak QR**, memfilter `Semua Rombel` atau rombel tertentu (`X-A`..`XII-Agama`).
2. Setiap siswa tampil sebagai kartu ringkas berisi QR SVG, Nama, NISN, `qr_token`, dan badge (`Non-HP (Piket)` jika `qr_piket` atau `Cadangan QR` jika `mobile_gps`).
3. **Reset Token Satuan / Massal**: Menghasilkan `qr_token` baru (misal kartu fisik hilang/rusak).
4. **Cetak Kartu Satuan / Daftar Massal A4 PDF**: Membuka pratinjau/unduhan PDF berukuran A4 via `barryvdh/laravel-dompdf` + SVG/PNG QR dari `chillerlan/php-qrcode`.

---

## 4. Alur Lihat Jadwal (`teacher` & `student`)

- **Guru (`teacher`)**: Membuka *Jadwal Mengajar Saya*, dapat mengganti tampilan **Per Hari** (`Senin`–`Sabtu`) atau **Matriks Mingguan**. Data difilter otomatis berdasarkan `staff_id` guru yang sedang login.
- **Siswa (`student`)**: Membuka *Jadwal Pelajaran*, otomatis memfilter jadwal berdasarkan `rombel_id` siswa yang login dalam format **Per Hari** atau **Matriks Mingguan**.
