# Software Design Document (SDD Master) — SIM Madrasah Terintegrasi

## Metadata Dokumen

| Atribut | Nilai Resmi |
| :--- | :--- |
| **Dokumen** | Software Design Document (SDD) — Arsitektur, Basis Data, Keamanan & UI |
| **Instansi Mitra** | **MA Al-Islamiyah Danawarih** (NPSN: `20364512`) |
| **Alamat & Titik** | Jl. Ki Gede Sebayu, RT.04/RW.04, Dukuhkandang, Danawarih, Kec. Balapulang, Kab. Tegal `52464` (`-7.073237, 109.131516`) |
| **Versi Dokumen** | `1.0.0` |
| **Status** | `Ready for Development` |
| **Tanggal** | `2026-12-04` |

---

## 1. Desain Arsitektur Sistem (*Single-School Modular Monolith*)

### 1.1 Pola Arsitektur 3 Lapisan
Sistem mengadopsi **Single-School Modular Monolith** untuk menjaga kesederhanaan deployment satu madrasah sekaligus isolasi kode antar domain:

1. **Client Layer (`resources/js/`):** Vue 3 (`<script setup lang="ts">`) + TypeScript + Inertia.js v3 + Tailwind CSS v4 + `@laravel/vite-plugin-wayfinder` (tanpa REST API eksternal).
2. **Application Layer (`app/Core/` & `app/Modules/`):** Laravel 11/12 dengan pola *Thin Controller → Policy/Middleware → FormRequest → Action/Service*.
3. **Data & Storage Layer:** Single schema MySQL `8.0+` / MariaDB `10.6+` (`16` tabel utama + tabel Spatie RBAC) dan Local File Storage (`storage/app/public/`).

### 1.2 Struktur Repositori Baku

```text
app/
├── Core/
│   ├── AuthRbac/          # Login, PasswordResetRequest, Profile, AdminUserRbac, RolePermissionSeeder
│   ├── Settings/          # SchoolSetting model & SchoolSettingService (profil, geofence, jam, gate_qr_token)
│   ├── Media/             # LocalMediaStorageService (validasi MIME & simpan file lokal)
│   └── Audit/             # AuditLog model & AuditLogger::record()
└── Modules/
    ├── Academic/          # Source of Truth + AcademicReadContract + ScheduleConflictCheckerService
    ├── Attendance/        # GeofenceDistanceCalculator + Daily/Piket/Lesson/Recap Actions & Exporters
    ├── Finance/           # FeeType, GenerateBills, RecordOrCorrectPayment + Kuitansi/Arrears Exporters
    └── PublicWebsite/     # PublicPost CMS TU + Query Publik Non-Login + Peta OSM

routes/
├── web.php                # Auth, Core Routes & require 4 file route modul
├── academic.php           # /tu/academic/*, /tu/schedules/*, /tu/qr-cards*, /teacher|student/schedule
├── attendance.php         # /attendance/*, /teacher/piket/*, /teacher/lesson-attendance, /recap/attendance/*
├── finance.php            # /treasurer/*, /finance/bills/*/receipt-pdf, /headmaster/finance-report*, /student/bills
└── public.php             # /, /profil, /direktori-gtk, /berita*, /peta + /tu/public-website/*
```

---

## 2. Desain Batas Modul & Kontrak Lintas Modul

### 2.1 Peta Ketergantungan Hulu-ke-Hilir
- **Modul `academic-management`** adalah pemilik tunggal (`Source of Truth`) data `academic_years`, `subjects`, `staff_members`, `rombels`, `students`, dan `schedules`.
- Modul `attendance-geofencing`, `finance-management`, dan `public-website` **dilarang menulis atau memodifikasi tabel Akademik secara langsung**. Seluruh kebutuhan baca lintas modul lewat antarmuka **`AcademicReadContract`** (di-bind ke `AcademicReadService` dalam `AcademicServiceProvider`).

### 2.2 Kontrak Interface `AcademicReadContract`

| Method | Return DTO | Konsumen Utama |
| :--- | :--- | :--- |
| `getActiveAcademicYear()` | `?AcademicYearSummary` | Attendance, Finance |
| `getActiveStudents(?int $rombelId = null)` | `Collection<StudentSummary>` | Attendance (Mapel), Finance (Generate Tagihan) |
| `findStudentByQrToken(string $qrToken)` | `?StudentSummary` | Attendance (Scan QR Piket & QR Mandiri) |
| `findStudentByUserId(int $userId)` | `?StudentSummary` | Attendance, Finance, Academic |
| `findStaffByUserId(int $userId)` | `?StaffSummary` | Attendance, Academic |
| `getAllRombelsWithCounts()` | `Collection<RombelSummary>` | Finance (Laporan 8 Rombel), Public Stats |
| `getSchedulesForTeacher(int $staffMemberId, int $academicYearId)` | `Collection<ScheduleSummary>` | Attendance (Presensi Mapel), Dashboard |
| `getSchedulesForRombel(int $rombelId, int $academicYearId)` | `Collection<ScheduleSummary>` | Academic (Jadwal Siswa), Dashboard |
| `getPublicGtkDirectory()` | `Collection<PublicGtkSummary>` | Public Website (`/direktori-gtk`) |

---

## 3. Desain Basis Data (`16` Tabel Utama + Spatie RBAC)

### 3.1 Ringkasan Tabel per Domain

| Unit | Nama Tabel | Kolom Kunci, Foreign Key & Indeks Unik Wajib |
| :--- | :--- | :--- |
| **Core** | `users` | PK `id`, `name`, `username` (`unique`, sinkron `NIP`/`NISN`), `email` (`unique`), `phone`, `password`, `is_active` (`default true`). |
| **Core** | `password_reset_requests` | PK `id`, `identifier`, `note`, FK `user_id` (`nullOnDelete`), `status` (`pending`/`resolved`), FK `resolved_by`, `resolved_at`. |
| **Core** | `school_settings` | PK `id`, `key` (`unique`), `value`, `group` (`profile`/`geofencing`/`attendance`), FK `updated_by`. |
| **Core** | `audit_logs` | PK `id`, FK `user_id`, `module`, `action`, `target_type`, `target_id`, `old_values` (`json`), `new_values` (`json`), `reason`, `ip_address`, `created_at`. Index `(module, action, created_at)` & `(target_type, target_id)`. |
| **Academic** | `academic_years` | PK `id`, `name`, `semester` (`ganjil`/`genap`), `is_active`. **`UNIQUE (name, semester)`**. |
| **Academic** | `subjects` | PK `id`, `code` (`unique`), `name`, `group` (`umum`/`agama`/`peminatan`), `SoftDeletes`. |
| **Academic** | `staff_members` | PK `id`, FK `user_id`, `nip` (`unique`), `name`, `role_title`, `main_subject`, `status`, `show_on_public`, `SoftDeletes`. |
| **Academic** | `rombels` | PK `id`, `name` (`unique`), `level` (`X`/`XI`/`XII`), FK `wali_staff_id`, `SoftDeletes`. |
| **Academic** | `students` | PK `id`, FK `user_id`, `nisn` (`unique`), `name`, `gender` (`L`/`P`), FK `rombel_id` (`restrictOnDelete`), `parent_name`, `attendance_mode`, `qr_token` (`unique`), `status`, `SoftDeletes`. |
| **Academic** | `schedules` | PK `id`, FK `academic_year_id`, `day_of_week`, `lesson_slot`, FK `rombel_id`, FK `subject_id`, FK `teacher_id`. **`UNIQUE (academic_year_id, day_of_week, lesson_slot, teacher_id)`** & **`UNIQUE (academic_year_id, day_of_week, lesson_slot, rombel_id)`**. |
| **Attendance** | `daily_attendances` | PK `id`, `academic_year_id`, FK `user_id`, `subject_type` (`student`/`teacher`), `subject_id`, `attendance_date`, `type` (`check_in`/`check_out`), `method` (`mobile_gps`/`qr_piket`/`manual_piket`), `status`, `captured_at`, `late_minutes`, `latitude`/`longitude` (`decimal(10,7)`), `distance_meters`/`accuracy_meters`, `recorded_by`, `note`. **`UNIQUE (user_id, attendance_date, type)`**. |
| **Attendance** | `lesson_attendances` | PK `id`, `academic_year_id`, `schedule_id`, `attendance_date`, `student_id`, `status`, `note`, `session_topic_note`, FK `recorded_by`. **`UNIQUE (schedule_id, attendance_date, student_id)`**. |
| **Finance** | `fee_types` | PK `id`, `name`, `amount` (`bigint unsigned`), `cycle`, `target_rombel_id`, `target_label`, `SoftDeletes`. |
| **Finance** | `student_bills` | PK `id`, `academic_year_id`, `student_id`, snapshot (`student_name_snapshot`, `rombel_name_snapshot`, `fee_name_snapshot`), FK `fee_type_id`, `period_label`, `total_amount` (`bigint unsigned`), `paid_amount` (`bigint unsigned`), `due_date`, `status`. **`UNIQUE (student_id, fee_type_id, period_label)`**. |
| **Finance** | `bill_payments` | PK `id`, FK `student_bill_id` (`restrictOnDelete`), `receipt_number` (`unique`), `paid_at`, `amount` (`bigint unsigned`), FK `recorded_by`, `note`, `is_voided` (`default false`). |
| **Public** | `public_posts` | PK `id`, `title`, `slug` (`unique`), `category`, `status`, `summary`, `body`, `cover_preset`, `cover_image_path`, `cover_caption`, FK `author_id`, `published_at`, `SoftDeletes`. Index `(status, category, published_at)`. |

### 3.2 Daftar 12 PHP Backed Enums (`PascalCase` Cases, `snake_case` Values)
- **Academic (5):** `AcademicStatus`, `StaffStatus`, `AttendanceMode`, `SubjectGroup`, `SemesterType`.
- **Attendance (3):** `DailyAttendanceType`, `CaptureMethod`, `AttendanceStatus`.
- **Finance (2):** `BillingCycle`, `BillStatus`.
- **PublicWebsite (2):** `NewsCategory`, `PublishStatus`.

---

## 4. Desain Keamanan, RBAC & Batas Hak Akses

### 4.1 Autentikasi & Middleware Pipeline
1. Seluruh rute internal memakai `['auth', 'active_user']` + middleware `role:...` atau `permission:...` Spatie.
2. Lookup login pada `CORE-TSK-02` memeriksa `users.email` **atau** `users.username` (diisi otomatis `NIP`/`NISN`), serta menolak login jika `is_active === false`.
3. Pengaksesan rute/Policy lintas kewenangan membalas `HTTP 403 Forbidden` (dirender ke `resources/js/pages/Auth/Forbidden.vue`).

### 4.2 Matriks Otorisasi Terpadu (`7 Aktor`)

| Modul / Area Fungsional | `admin` | `tu` | `headmaster` | `treasurer` | `teacher` | `student` | `public_visitor` |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| Kelola Akun RBAC & Setting Geofencing | Penuh | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Master Akademik (`284` Siswa, `28` GTK, QR PDF, Jadwal) | ❌ | Penuh | ❌ | ❌ | Jadwal Saya | Jadwal Saya | ❌ |
| Presensi Harian GPS/QR & Riwayat Pribadi | ❌ | ❌ | ❌ | ❌ | Pribadi | Pribadi | ❌ |
| Piket Scan QR Non-HP, Surat Fisik*, & Presensi Mapel | ❌ | ❌ | ❌ | ❌ | Penuh | ❌ | ❌ |
| Rekap Presensi Terpisah & Ekspor PDF/Excel | ❌ | Penuh + Koreksi | Read-Only + Ekspor | ❌ | ❌ | ❌ | ❌ |
| Kelola Tarif, Generate Tagihan, Bayar/Koreksi, Tunggakan | ❌ | ❌ | Read-Only Laporan | Penuh + Kuitansi | ❌ | Portal Pribadi + Kuitansi | ❌ |
| CMS Berita & Whitelist Profil Publik | ❌ | Penuh | ❌ | ❌ | ❌ | ❌ | ❌ |
| Website Publik Non-Login (`/`, `/profil`, `/direktori-gtk`, `/berita`, `/peta`) | Baca | Baca | Baca | Baca | Baca | Baca | Baca |

---

## 5. Desain Algoritma Inti

### 5.1 Geofencing Haversine Server-Side (`GeofenceDistanceCalculator`)
$$d = 2R \cdot \arcsin\left(\sqrt{\sin^2\left(\frac{\Delta\phi}{2}\right) + \cos(\phi_1)\cos(\phi_2)\sin^2\left(\frac{\Delta\lambda}{2}\right)}\right), \quad R = 6.371.000\text{ m}$$
- Valid bila `distance_meters <= geofence_radius_meters` (`100 m`) **dan** `accuracy_meters <= max_gps_accuracy_meters` (`50 m`), serta waktu `check_out >= check_out_time` (`14:00`). Kegagalan aturan melempar `ValidationException` (`HTTP 422`).

### 5.2 Validasi Anti-Bentrok Jadwal (`ScheduleConflictCheckerService`)
Mengecek query pada `(academic_year_id, day_of_week, lesson_slot)` dengan mengabaikan `$ignoreScheduleId` saat update:
1. Jika ada baris dengan `teacher_id` sama → lempar `422` (*Guru sudah terjadwal di rombel lain*).
2. Jika ada baris dengan `rombel_id` sama → lempar `422` (*Rombel sudah memiliki mata pelajaran lain*).

### 5.3 State Machine Keuangan (`RecordOrCorrectPaymentAction`)
Seluruh operasi dijalankan dalam `DB::transaction()` dengan `bigint unsigned`:
- **`paid` (`Lunas`):** `amount === total_amount - paid_amount` → buat `BillPayment`, set `paid_amount = total_amount`, `status = Paid`.
- **`partial` (`Cicil`):** Jika `remaining > 0`, `0 < amount < remaining` (`paid_amount += amount`, buat `BillPayment`); jika koreksi dari `Paid` (`remaining === 0`), `0 < new_paid_amount < total_amount`, void pembayaran lama (`is_voided = true`), buat catatan koreksi baru, + tulis `AuditLog`.
- **`unpaid` (`Belum Lunas`):** Set `paid_amount = 0`, void seluruh `BillPayment` aktif (`is_voided = true`), + wajib tulis `AuditLog`.

---

## 6. Desain Antarmuka, Design System & Output Dokumen

1. **Komponen Baku (`@/components/design-system/*`):**
   - `primitives/`: `AppButton`, `AppInput`, `AppTextarea`, `AppSelect`, `AppLabel`, `AppInputError`, `AppBadge`, `AppCard`, `AppModal`, `AppAlert`, `AppPagination` (`5/10/25`), `AppToast`.
   - `composites/`: `ActionMenu` (kebab `⋮` via `<Teleport to="body">`), `DetailList`, `ConfirmDialog`, `DataTable`, `EmptyState`, `FormField`, `KpiCard`, `PageHeader`, `StatusBadge`, `TabBar`.
   - `layouts/`: `AppLayout.vue` (Sidebar `260px` / drawer `<= 900px` mobile `390px`) & `PublicLayout.vue`.
2. **Aset & Peta Aman Produksi:**
   - Logo madrasah memakai [logo-madrasah.png](../../public/images/logo-madrasah.png) (`166x166` PNG transparan) + emblem SVG fallback.
   - Peta Leaflet OSM memakai marker `L.divIcon` agar bebas bug path PNG saat `npm run build`.
3. **Standar Unduhan PDF (`A4`) & Excel (`.xlsx`):**
   - `Kartu_QR_{NISN}.pdf` / `Daftar_QR_Siswa_{Rombel}.pdf`
   - `Rekap_Presensi_{Siswa|Guru}_{Periode}.pdf` & `.xlsx`
   - `Kuitansi_{ReceiptNumber}.pdf` / `Rekap_Tunggakan_{TahunAjaran}.pdf` & `.xlsx`
