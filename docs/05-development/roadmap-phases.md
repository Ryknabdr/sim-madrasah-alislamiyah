# Development Roadmap & Implementation Phases

## Metadata

- **Document Title**: Development Roadmap & Implementation Phases
- **Document ID**: `dev-roadmap-phases`
- **Archetype**: `Guideline`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Project Management, Backend, Frontend, QA`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menetapkan urutan pengerjaan bertahap dari fondasi hingga rilis uji coba mitra mengacu pada ketergantungan **Shared Core → `academic-management` → `attendance-geofencing`, `finance-management`, `public-website`**.

---

## 2. Enam Fase Pengembangan (Fase 0 – Fase 5)

### Fase 0 — Project Setup, Shared Core & Design System (`app/Core/`)
- Inisialisasi Laravel 11/12 + Inertia.js + Vue 3 (TypeScript) + Tailwind CSS v4 + Wayfinder/Ziggy + Pest PHP + Pint + `vue-tsc`.
- Setup Auth + `spatie/laravel-permission` (**6 Role**: `admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student`) + Halaman `Auth/Forbidden.vue` (`HTTP 403`) + Bantuan Reset Sandi + `/profile`.
- Setup `school_settings` (Profil Madrasah, Koordinat GPS, Radius `100 m`, Akurasi `<= 50 m`, Jam `07:00–14:00`), `audit_logs`, `LocalMediaStorageService`, serta seluruh komponen `@/components/design-system/*` (termasuk `ActionMenu` kebab `⋮`, `DetailList`, `ConfirmDialog`, `DataTable`, `TabBar`, `KpiCard`, `EmptyState`, `AppLayout`, `PublicLayout`).

### Fase 1 — Modul `academic-management` (`Source of Truth`)
- Migration & CRUD Data Induk: `academic_years` (1 periode aktif — `RULE-001`), `subjects`, `staff_members` (`28` GTK), `rombels` (`8` rombel), `students` (`284` siswa + `qr_token` unik).
- Import Massal Excel/CSV (`.xlsx`/`.csv`) untuk Siswa & GTK beserta pratinjau validasi & lewati duplikat.
- Penyusunan Jadwal Pelajaran (Tabel & Matriks Mingguan Senin–Sabtu) + `ScheduleConflictCheckerService` (`HTTP 422`).
- Manajemen & Cetak Kartu QR Siswa PDF (Satuan & Daftar Massal A4) + Lihat Jadwal untuk Guru & Siswa.
- Ekspos **`AcademicReadContract`** (read-only interface untuk modul lain).

### Fase 2 — Modul `attendance-geofencing` (Modul Inti #1)
- Presensi Harian Masuk/Pulang (`teacher` & `student`): tab **GPS Haversine** (wajib server-side `<= 100 m` & akurasi `<= 50 m` — `HTTP 422`) dan tab **Scan Kartu QR**, terkunci indeks komposit unik `(user_id, attendance_date, type)`.
- Layanan Piket (`teacher`): **Scan QR Piket Non-HP** (`html5-qrcode`) + **Input Manual Izin*/Sakit* Surat Fisik** (`manual_piket` + `AuditLog`).
- Input Presensi Per Mata Pelajaran + tombol *Set Semua Hadir* + catatan opsional.
- Riwayat Kehadiran Pribadi + **Rekap Presensi Terpisah (`Tab Siswa` vs `Tab Guru`, `Harian` vs `Bulanan`)** dengan Koreksi TU (Audit Log), mode **Read-Only** Kepala Sekolah, dan Ekspor PDF/Excel.

### Fase 3 — Modul `finance-management` (Modul Inti #2)
- Kelola Jenis & Nominal Tagihan (`SPP`, `PTS`, `PAS`, `Seragam`).
- Generate Tagihan Massal melalui `AcademicReadContract` dengan pencegahan duplikasi & `DB::transaction()`.
- Catat Pembayaran Tunai Loket TU & Status (`Belum Lunas`, `Cicil`, `Lunas`) + validasi nominal + **Koreksi Status wajib ber-`AuditLog`** dalam `DB::transaction()`.
- Cetak **Kuitansi Bukti Bayar PDF**, Ekspor Rekap Tunggakan PDF/Excel, **Laporan Keuangan 8 Rombel Read-Only (`headmaster`)**, dan **Portal Tagihan Siswa (`student`)**.

### Fase 4 — Modul `public-website` & Dashboard Peran
- CMS Tata Usaha (`tu`): Kelola Berita/Info Berkategori + unggah foto sampul lokal/tema preset, Kelola Profil/Visi Misi/Kontak Publik.
- Portal Publik `[Non-Login]`: Beranda, Profil & Visi Misi, **Direktori GTK** (sinkron *Read-Only* via `AcademicReadContract`), Berita & Detail Artikel (`published` only), Peta Interaktif **Leaflet.js + OpenStreetMap**.
- Penyempurnaan **Dashboard KPI 6 Peran** dengan data agregat riil.

### Fase 5 — Pengujian Komprehensif, Seeder Skala Riil & Persiapan Demo/Produksi
- Seeder lengkap skala riil **MA Al-Islamiyah Danawarih** (`284` siswa, `28` GTK, `8` rombel, jadwal, log presensi, tagihan, berita).
- Lengkapnya **Pest Feature Tests** (`RULE-001`..`RULE-008` + RBAC `403`), type-check (`vue-tsc`), lint (`pint`, `eslint`, `prettier`), build produksi (`npm run build`), dan verifikasi HTTPS untuk GPS & Kamera QR.
