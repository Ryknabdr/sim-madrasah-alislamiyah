# System Architecture Overview — Single-School Modular Monolith

## Metadata

- **Document Title**: System Architecture Overview
- **Document ID**: `arch-system-overview`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Backend, Frontend, DevOps, AI Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose & Architectural Style

**Sistem Informasi Manajemen Madrasah Terintegrasi (MA Al-Islamiyah Danawarih)** dirancang menggunakan arsitektur **Single-School Modular Monolith** dengan **3 Lapisan Utama** dalam satu repositori dan satu unit deployment (*Laravel 11/12 + Inertia.js + Vue 3 + TypeScript + Tailwind CSS v4 + MySQL/MariaDB*).

Pilihan arsitektur ini menjaga efisiensi operasional satu madrasah (ringan, hemat server, mudah di-backup/deploy) sekaligus mempertahankan isolasi kode yang tegas di dalam **4 Modul Bisnis + Shared Core**.

```text
┌────────────────────────────────────────────────────────────────────────────┐
│ 1. CLIENT LAYER (Antarmuka SPA & Sensor Peramban)                          │
│    - Internal App (Desktop & Responsif Mobile): Vue 3 + TS + Inertia + TW4 │
│    - Website Publik [Non-Login]: PublicLayout (Profil, GTK, Berita, Peta)  │
│    - Sensor Klien: Geolocation API | html5-qrcode | Leaflet.js + OSM       │
└─────────────────────────────────────┬──────────────────────────────────────┘
                                      │ HTTPS + CSRF + Inertia Requests
┌─────────────────────────────────────▼──────────────────────────────────────┐
│ 2. APPLICATION LAYER (Backend PHP >= 8.2 / Laravel 11–12)                  │
│    - Security Pipeline: Auth Middleware + spatie/laravel-permission (403)  │
│    - Shared Core (app/Core/): auth-rbac | settings | media | audit_logs    │
│    - 4 Modul Terisolasi (app/Modules/) + Read-Only Module Contracts:       │
│       [Academic]     [Attendance]     [Finance]     [PublicWebsite]        │
│    - Pustaka: chillerlan/php-qrcode | dompdf | maatwebsite/excel           │
└─────────────────────────────────────┬──────────────────────────────────────┘
                                      │ Eloquent + ACID DB::transaction
┌─────────────────────────────────────▼──────────────────────────────────────┐
│ 3. DATA & STORAGE LAYER (Single Schema & Local File Storage)               │
│    - MySQL 8.0+ / MariaDB 10.6+ (FK & Unique Index Anti-Absen Ganda)       │
│    - Local File Storage (Kartu QR, Foto Sampul Berita, Ekspor PDF/Excel)   │
└────────────────────────────────────────────────────────────────────────────┘
```

---

## 2. Prinsip Desain 3 Lapisan & 4 Modul

1. **Client Layer (`resources/js/`)**:
   - **Tanpa REST API Terpisah**: `Inertia.js` menjembatani controller Laravel ke komponen Vue 3 bertipe ketat (`TypeScript`) melalui shared props dan helper route terketik (*Wayfinder / Ziggy*).
   - **Multi-Konteks**: Mode **Desktop** (`admin`, `tu`, `headmaster`, `treasurer`), **Mobile-Responsif** (`teacher`, `student`), dan **Public Non-Login** (`public_visitor`).
2. **Application Layer (`app/Core/` & `app/Modules/`)**:
   - **Thin Controller, Rich Action/Service**: Controller hanya mengotorisasi (`Policy`), memvalidasi (`FormRequest`), memanggil `Action`/`Service`, lalu mengirim respons Inertia / unduhan PDF-Excel / redirect dengan flash message.
   - **Strict Module Boundary**: Modul dilarang mengakses langsung tabel write modul lain. Seluruh kebutuhan data induk (`siswa`, `GTK`, `rombel`, `jadwal`) dibaca melalui interface **`AcademicReadContract`**.
3. **Data & Storage Layer**:
   - **Single Institution Schema**: Seluruh tabel dalam satu database MySQL/MariaDB tanpa kolom `tenant_id`, namun terikat ke `academic_year_id` bila menyimpan riwayat tahunan.
   - **Data Integrity Guard**: Indeks komposit unik `(user_id, attendance_date, type)` mencegah presensi ganda dan `DB::transaction()` menjaga atomisitas transaksi keuangan beserta `audit_logs`.

---

## 3. Struktur Direktori Target Repositori

```text
app/
├── Core/
│   ├── AuthRbac/                    # Login, PasswordResetRequest, Profile, UserManagement, RBAC Seeder
│   ├── Settings/                    # SchoolSetting model/service (profil, lat/lng, radius 100m, jam kerja)
│   ├── Media/                       # Local storage handler (news cover, export cleanup)
│   └── Audit/                       # AuditLog model & AuditLogger::record()
└── Modules/
    ├── Academic/                    # academic-management (Source of Truth + AcademicReadContract)
    ├── Attendance/                  # attendance-geofencing (GPS Haversine, QR Piket, Surat*, Mapel, Rekap)
    ├── Finance/                     # finance-management (FeeType, StudentBill, BillPayment, Kuitansi, Portal)
    └── PublicWebsite/               # public-website (PublicPost, Profil CMS, Direktori GTK Read-Only, OSM)

resources/js/
├── components/design-system/        # primitives/, composites/, layouts/ (AppLayout & PublicLayout)
├── types/modules/                   # shared.ts, academic.ts, attendance.ts, finance.ts, public.ts
└── pages/
    ├── Auth/                        # Login.vue, Forbidden.vue (403)
    ├── Core/                        # Profile.vue, UsersRbac.vue, SettingsGeofence.vue
    ├── Dashboard/                   # Dashboard per role (Admin, TU, Kepsek, Bendahara, Guru, Siswa)
    ├── Academic/                    # MasterData.vue, Schedules.vue, QrCards.vue, MySchedule.vue
    ├── Attendance/                  # DailyCheckIn.vue, PiketQr.vue, LessonAttendance.vue, MyHistory.vue, Recap.vue
    ├── Finance/                     # FeeTypes.vue, BillsPayments.vue, HeadmasterReport.vue, StudentPortal.vue
    └── Public/                      # TuCms.vue, Home.vue, Profile.vue, GtkDirectory.vue, News.vue, NewsDetail.vue, Map.vue

routes/
├── web.php                          # Auth, Core Routes & require 4 file route modul
├── academic.php                     # Routes academic-management (/tu/academic/*, /teacher/schedule, /student/schedule)
├── attendance.php                   # Routes attendance-geofencing (/attendance/*, /teacher/piket/*, /recap/attendance/*)
├── finance.php                      # Routes finance-management (/treasurer/*, /headmaster/finance-report/*, /student/bills)
└── public.php                       # Routes public-website non-login (/, /profil, /direktori-gtk, /berita, /peta) + CMS TU

database/
├── migrations/                      # 16 tabel Core & 4 Modul + Spatie RBAC tables
└── seeders/                         # RolePermissionSeeder & Seeder skala riil (284 siswa, 28 GTK, 8 rombel)
```
