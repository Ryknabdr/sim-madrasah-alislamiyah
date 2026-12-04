# Cross-Module Integration Flows

## Metadata

- **Document Title**: Cross-Module Integration Flows
- **Document ID**: `arch-integration-flows`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Shared Core & All 4 Business Modules`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Mendokumentasikan kontrak aliran data baca-saja (*Read-Only Module Contracts*) antar **Shared Core** dan **4 Modul Bisnis** agar tidak terjadi duplikasi tabel atau query tulis langsung lintas batas modul.

---

## 2. Empat Alur Integrasi Utama

### Alur 1 — Shared Core → Seluruh Modul (`settings` & `auth-rbac`)
1. `settings` menyediakan titik koordinat madrasah, radius (`100 m`), batas akurasi (`50 m`), dan jam operasional (`07:00–14:00`) untuk dibaca modul **`attendance-geofencing`**, serta profil/koordinat peta OSM untuk modul **`public-website`**.
2. `auth-rbac` memetakan akun login `users` ke entitas GTK atau Siswa di `academic-management` dan menegakkan izin 6 role pada setiap request modul.

### Alur 2 — Akademik → Presensi (`academic-management` → `attendance-geofencing`)
1. `attendance-geofencing` memanggil `AcademicReadContract` (Read-Only) untuk:
   - Memvalidasi `qr_token` Kartu QR siswa saat **Scan QR Piket Non-HP**.
   - Mengambil daftar siswa aktif pada rombel tertentu saat **Input Presensi Per Mata Pelajaran**.
   - Membaca daftar slot jadwal mengajar guru (`Schedule`) untuk pilihan sesi pada halaman Presensi Mapel dan dashboard Guru/Siswa.
2. `attendance-geofencing` menyimpan catatan kehadirannya di tabel sendiri (`daily_attendances`, `lesson_attendances`) tanpa memodifikasi tabel siswa/jadwal di `academic-management`.

### Alur 3 — Akademik → Keuangan (`academic-management` → `finance-management`)
```text
Bendahara Pilih Jenis Tagihan + Target Rombel + Periode
   └──► Panggil AcademicReadContract::getActiveAcademicYear() & getActiveStudents($rombelId)
            │  (Read-Only: dapat periode aktif + list 284 atau N siswa aktif)
            ▼
   GenerateStudentBillsAction (DB::transaction + cek anti-duplikasi)
            │
            ▼
   Simpan ke tabel finance: student_bills -> tampil di Bendahara, Kepsek, & Portal Siswa
```
- `finance-management` dilarang menyalin atau mengubah tabel `students` / `rombels`. Bila siswa naik kelas/berubah status di Akademik, tagihan baru berikutnya otomatis mengikuti data terbaru dari `AcademicReadContract`, sementara histori tagihan lama tetap aman.

### Alur 4 — Akademik → Website Publik (`academic-management` → `public-website`)
- Halaman **Direktori GTK** di `public-website` mengambil daftar GTK aktif (`show_on_public = true`) secara langsung melalui `AcademicReadContract::getPublicGtkDirectory()` (**Sinkronisasi Read-Only**).
- Ketika **Tata Usaha** menambah/memperbarui data guru/staf di `academic-management`, daftar GTK di website publik langsung terbarui otomatis tanpa input ulang dan tanpa duplikasi tabel GTK di modul web publik.
