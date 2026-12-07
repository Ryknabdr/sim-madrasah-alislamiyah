# Development Task Backlog & Engineering Roadmap — MA Al-Islamiyah Danawarih

## Metadata

- **Document Title**: Development Task Backlog & Engineering Roadmap
- **Document ID**: `dev-task-backlog`
- **Archetype**: `Specification`
- **Version**: `3.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Tim Pengembang & AI Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose & Execution Rules

Dokumen ini memecah pengerjaan **SIM Madrasah Terintegrasi (MA Al-Islamiyah Danawarih)** menjadi **31 Task Atomik** (*Vertical Slice*: Database → Backend Action/Controller → Frontend Vue/TypeScript → Pest Feature Test) agar eksekusi per sesi coding terukur, bebas over-engineering, dan tetap memiliki disiplin **Deliverables, Boundary, Dependency Graph, serta Validation Gate** setara standar rekayasa DesaOS.

### Aturan Eksekusi
1. **Satu Task ID per Sesi/Prompt**: Gunakan prompt siap copas per Task ID pada **[`task-prompts-playbook.md`](./task-prompts-playbook.md)** (atau template umum di [`prompt-guide.md`](./prompt-guide.md)).
2. **Hormat Batas Modul (*Out-of-Scope Guardrail*)**: Tugas pada satu modul dilarang menyentuh atau memodifikasi tabel modul lain secara langsung.
3. **Validation Gate Wajib**: Task hanya boleh dicentang `[x]` setelah seluruh test, cek otomatis browser (`verification-and-testing-guide.md`), & Quality Gate pada task tersebut lulus dan dicatat di **Section 5 (Engineering Evidence Register)**.

---

## 2. Master Task Breakdown Table (31 Task)

| Task ID | Task Title | Fase / Modul | Size | Order | Dependencies |
| :--- | :--- | :--- | :---: | :---: | :--- |
| `CORE-TSK-01` | Inisialisasi Proyek Laravel + Inertia Vue TS & Modular Skeleton | Fase 0 (`Core`) | S | 1 | — |
| `CORE-TSK-02` | Autentikasi, Spatie RBAC 6 Role, Login & Halaman `HTTP 403` | Fase 0 (`Core`) | M | 2 | `CORE-TSK-01` |
| `CORE-TSK-03` | Shared Infrastructure (`school_settings`, `audit_logs`, `LocalMedia`) | Fase 0 (`Core`) | S | 3 | `CORE-TSK-02` |
| `CORE-TSK-04` | Design System Lite (`UI_Mockup_SIM_Madrasah` Vue Components & Layouts) | Fase 0 (`Core`) | M | 4 | `CORE-TSK-01` |
| `CORE-TSK-05` | Halaman Profil Saya & Manajemen Akun/RBAC Admin | Fase 0 (`Core`) | M | 5 | `CORE-TSK-02`, `03`, `04` |
| `CORE-TSK-06` | Halaman Profil Sekolah & Setting Geofencing GPS (`100 m` + OSM Preview) | Fase 0 (`Core`) | M | 6 | `CORE-TSK-03`, `CORE-TSK-04` |
| `ACD-TSK-01` | Skema DB, Eloquent Models & PHP Backed Enums Akademik | Fase 1 (`Academic`) | S | 7 | `CORE-TSK-02` |
| `ACD-TSK-02` | CRUD Tahun Ajaran (`RULE-001`), Mata Pelajaran & Rombel Full-Stack | Fase 1 (`Academic`) | M | 8 | `ACD-TSK-01`, `CORE-TSK-04` |
| `ACD-TSK-03` | CRUD Data GTK (`28`) & Siswa (`284`) + Auto `qr_token` Unik | Fase 1 (`Academic`) | M | 9 | `ACD-TSK-02` |
| `ACD-TSK-04` | Import Massal Excel/CSV Siswa & GTK + Pratinjau Duplikat | Fase 1 (`Academic`) | M | 10 | `ACD-TSK-03` |
| `ACD-TSK-05` | Generate/Reset Token & Cetak Kartu QR Siswa PDF (`QrCards.vue`) | Fase 1 (`Academic`) | M | 11 | `ACD-TSK-03` |
| `ACD-TSK-06` | Penyusunan Jadwal Anti-Bentrok (`422`) & Lihat Jadwal Guru/Siswa | Fase 1 (`Academic`) | L | 12 | `ACD-TSK-03` |
| `ACD-TSK-07` | Implementasi `AcademicReadContract` & Audit RBAC Modul 1 | Fase 1 (`Academic`) | S | 13 | `ACD-TSK-06` |
| `ATT-TSK-01` | Skema DB (`UNIQUE user_id, attendance_date, type`), Models & Enums Presensi | Fase 2 (`Attendance`) | S | 14 | `ACD-TSK-01` |
| `ATT-TSK-02` | Presensi Harian GPS Haversine (`<= 100 m`) & Alternatif Scan QR | Fase 2 (`Attendance`) | M | 15 | `ATT-TSK-01`, `ACD-TSK-07`, `CORE-TSK-06` |
| `ATT-TSK-03` | Halaman Riwayat Kehadiran Pribadi (`teacher` & `student`) | Fase 2 (`Attendance`) | S | 16 | `ATT-TSK-02` |
| `ATT-TSK-04` | Layanan Piket Guru: Scan QR Non-HP & Input Manual Surat Fisik* | Fase 2 (`Attendance`) | M | 17 | `ATT-TSK-02` |
| `ATT-TSK-05` | Input Presensi Siswa Per Mata Pelajaran (`LessonAttendance.vue`) | Fase 2 (`Attendance`) | M | 18 | `ATT-TSK-01`, `ACD-TSK-07` |
| `ATT-TSK-06` | Rekap Terpisah Siswa vs Guru (Harian/Bulanan), Koreksi TU & PDF/Excel | Fase 2 (`Attendance`) | L | 19 | `ATT-TSK-02`, `ATT-TSK-04` |
| `FIN-TSK-01` | Skema DB, Models & Enums Keuangan (`fee_types`, `student_bills`, `bill_payments`) | Fase 3 (`Finance`) | S | 20 | `ACD-TSK-01` |
| `FIN-TSK-02` | Kelola Jenis Tagihan & Generate Tagihan Massal via `AcademicReadContract` | Fase 3 (`Finance`) | M | 21 | `FIN-TSK-01`, `ACD-TSK-07`, `CORE-TSK-04` |
| `FIN-TSK-03` | Catat Bayar Tunai, Koreksi Status Audit Log (`DB::transaction`) & Kuitansi PDF | Fase 3 (`Finance`) | L | 22 | `FIN-TSK-02`, `CORE-TSK-03` |
| `FIN-TSK-04` | Ekspor Rekap Tunggakan (PDF/Excel) & Laporan Read-Only Kepala Sekolah | Fase 3 (`Finance`) | M | 23 | `FIN-TSK-03` |
| `FIN-TSK-05` | Portal Tagihan Siswa & Penegakan `StudentBillPolicy` | Fase 3 (`Finance`) | M | 24 | `FIN-TSK-03` |
| `PUB-TSK-01` | Skema DB `public_posts`, Model & Enums (`NewsCategory`, `PublishStatus`) | Fase 4 (`Public`) | S | 25 | `CORE-TSK-02` |
| `PUB-TSK-02` | CMS Tata Usaha: Berita, Upload Foto Sampul Lokal & Profil/Kontak Publik | Fase 4 (`Public`) | M | 26 | `PUB-TSK-01`, `CORE-TSK-03`, `04` |
| `PUB-TSK-03` | Portal Website Publik `[Non-Login]`, Direktori GTK Read-Only & Peta OSM | Fase 4 (`Public`) | M | 27 | `PUB-TSK-02`, `ACD-TSK-07` |
| `PUB-TSK-04` | Dashboard KPI Terpadu Data Riil untuk 6 Peran Internal | Fase 4 (`Dashboard`) | M | 28 | `ACD-TSK-07`, `ATT-TSK-06`, `FIN-TSK-04`, `PUB-TSK-03` |
| `REL-TSK-01` | Idempotent Seeder Skala Riil (`284` Siswa, `28` GTK, `8` Rombel) | Fase 5 (`Release`) | M | 29 | `PUB-TSK-04` |
| `REL-TSK-02` | Audit Regresi Penuh, Architectural Boundary & Quality Gate Verification | Fase 5 (`Release`) | M | 30 | `REL-TSK-01` |
| `REL-TSK-03` | Verifikasi Kesiapan HTTPS (GPS/Kamera QR) & Checklist UAT Mitra | Fase 5 (`Release`) | S | 31 | `REL-TSK-02` |

---

## 3. Technical Dependency Graph

```text
[CORE-TSK-01] ──┬──► [CORE-TSK-02] ──► [CORE-TSK-03] ──► [CORE-TSK-05] & [CORE-TSK-06]
                └──► [CORE-TSK-04] ────────────────────┘
                          │
                          ▼
[ACD-TSK-01] ──► [ACD-TSK-02] ──► [ACD-TSK-03] ──┬──► [ACD-TSK-04] (Import)
                                                 ├──► [ACD-TSK-05] (QR PDF)
                                                 └──► [ACD-TSK-06] (Jadwal) ──► [ACD-TSK-07 AcademicReadContract]
                                                                                          │
            ┌─────────────────────────────────────────┬───────────────────────────────────┘
            ▼                                         ▼                                   ▼
   MODUL 2 (Attendance)                      MODUL 3 (Finance)                  MODUL 4 (Public Website)
[ATT-TSK-01] ──► [ATT-TSK-02] (GPS/QR)    [FIN-TSK-01] ──► [FIN-TSK-02]      [PUB-TSK-01] ──► [PUB-TSK-02]
                     ├──► [ATT-TSK-03]                         │                                   │
                     ├──► [ATT-TSK-04]                         ▼                                   ▼
                     └──► [ATT-TSK-06]                    [FIN-TSK-03]                        [PUB-TSK-03]
[ATT-TSK-05] (Mapel) ◄── (ACD-TSK-07)                ┌─────────┴─────────┐                         │
                                                     ▼                   ▼                         │
                                                [FIN-TSK-04]        [FIN-TSK-05]                   │
                                                     │                                             │
                                                     └──────────────────┬──────────────────────────┘
                                                                        ▼
                                                             [PUB-TSK-04 Dashboard 6 Role]
                                                                        │
                                                                        ▼
                                                       [REL-TSK-01] ──► [REL-TSK-02] ──► [REL-TSK-03]
```

---

## 4. Rincian Task Per Fase (Prerequisites, Deliverables & Validation Gate)

### Fase 0 — Shared Core & Design System (`app/Core/` & `resources/js/components/design-system/`)

> **Out-of-Scope Guardrail**: Pada Fase 0 dilarang membuat tabel bisnis `students`, `daily_attendances`, `student_bills`, atau `public_posts`.

- [x] **`CORE-TSK-01` — Inisialisasi Proyek & Modular Skeleton** *(Size: S | Prereq: — | Guide: [`local-setup-and-https-guide.md`](./local-setup-and-https-guide.md))*
  - **Objective**: Menyiapkan host Laravel 11/12 + Inertia Vue 3 + TypeScript + Tailwind CSS v4 + Wayfinder + Pest PHP + Pint dalam struktur modular tanpa menimpa `AGENTS.md`, `docs/`, `.agents/`, maupun `public/images/logo-madrasah.png`.
  - **Deliverables**: Commit awal Git dokumen pada branch `main`, konfigurasi `config/app.php` (`timezone => 'Asia/Jakarta'`), `phpunit.xml` (`sqlite :memory:`), `pint.json`, `eslint.config.js`, paket Composer/NPM termasuk `@fontsource/plus-jakarta-sans`, folder `app/Core/`, `app/Modules/{Academic,Attendance,Finance,PublicWebsite}`, `routes/{academic,attendance,finance,public}.php` (termuat di `routes/web.php`), `resources/js/types/{index.ts,modules/}`.
  - **Validation Gate**: `php artisan about` menampilkan timezone `Asia/Jakarta`; `php artisan test`, `./vendor/bin/pint --test`, dan `npx vue-tsc --noEmit` berjalan bersih tanpa error.

- [x] **`CORE-TSK-02` — Autentikasi, Spatie RBAC 6 Role, Login & Halaman `403`** *(Size: M | Prereq: `CORE-TSK-01`)*
  - **Objective**: Mengaktifkan autentikasi aman dan penegakan 6 peran internal (`admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student`).
  - **Deliverables**: Paket `spatie/laravel-permission`, migration `users` (`username` disiapkan menampung `NIP`/`NISN`) + `password_reset_requests`, `RolePermissionSeeder` (`6` roles & granular permissions), `LoginController` (mencocokkan `users.email` atau `users.username` + rate limiting + cek `is_active`, tanpa menyentuh tabel modul Akademik), `PasswordResetRequestController`, `HandleInertiaRequests` (`auth.user`, `auth.role`, `auth.permissions`, `flash`), `pages/Auth/Login.vue`, `pages/Auth/Forbidden.vue`, `tests/Feature/Core/AuthRbacTest.php`.
  - **Validation Gate**: User login diarahkan ke dashboard; akun nonaktif gagal login; rute lintas peran membalas `HTTP 403`; semua test `AuthRbacTest` pass.

- [x] **`CORE-TSK-03` — Shared Infrastructure (`settings`, `audit_logs`, `media`)** *(Size: S | Prereq: `CORE-TSK-02`)*
  - **Objective**: Menyediakan penyimpanan konfigurasi sekolah terpusat, pencatatan jejak audit atomik, dan utilitas upload file lokal.
  - **Deliverables**: Migrations `school_settings` & `audit_logs`, Models `SchoolSetting` & `AuditLog`, `Core/Audit/AuditLogger.php`, `Core/Settings/SchoolSettingService.php`, `Core/Media/LocalMediaStorageService.php`.
  - **Validation Gate**: Unit test `AuditLogger` dan `SchoolSettingService` (set/get default koordinat, radius `100`, jam `07:00`/`14:00`) pass 100%.

- [x] **`CORE-TSK-04` — Design System Lite (`UI_Mockup_SIM_Madrasah`)** *(Size: M | Prereq: `CORE-TSK-01`)*
  - **Objective**: Menyediakan satu pintu komponen UI standar selaras `design-system.md` dan `UI_Mockup_SIM_Madrasah`.
  - **Deliverables**: Import `@fontsource/plus-jakarta-sans` & tokens di `resources/css/app.css`, `primitives/*` (`AppButton`, `AppInput`, `AppTextarea`, `AppSelect`, `AppLabel`, `AppInputError`, `AppBadge`, `AppCard`, `AppModal`, `AppAlert`, `AppPagination`, `AppToast`), `composites/*` (`ActionMenu` kebab `⋮` `<Teleport>`, `DetailList`, `ConfirmDialog`, `DataTable`, `StatusBadge`, `TabBar`, `KpiCard`, `EmptyState`), `layouts/{AppLayout.vue,PublicLayout.vue}` (lengkap mobile drawer, emblem SVG madrasah fallback, & watcher `AppToast` flash).
  - **Validation Gate**: `npx vue-tsc --noEmit` & `npm run build` 0 errors; tidak ada `window.confirm`/`alert`/`prompt`; layout responsif teruji di `1440px` & `390px`.

- [x] **`CORE-TSK-05` — Profil Pribadi & Manajemen Akun/RBAC Admin** *(Size: M | Prereq: `CORE-TSK-02`, `03`, `04`)*
  - **Objective**: Memungkinkan semua role mengubah profil/sandi sendiri dan `admin` mengelola akun + peran + reset sandi + toggle aktif/nonaktif.
  - **Deliverables**: `Core/AuthRbac/{ProfileController,AdminUserRbacController,UpsertUserRbacAction,ResetUserPasswordAction}`, FormRequests, `types/modules/shared.ts`, `pages/Core/{Profile.vue,UsersRbac.vue}`, `tests/Feature/Core/AdminUserRbacTest.php`.
  - **Validation Gate**: Admin dapat CRUD akun, reset sandi, & nonaktifkan akun (tercatat di `audit_logs`); role non-`admin` ditolak `HTTP 403`.

- [x] **`CORE-TSK-06` — Profil Madrasah & Konfigurasi Geofencing GPS (`admin`)** *(Size: M | Prereq: `CORE-TSK-03`, `CORE-TSK-04`)*
  - **Objective**: Memungkinkan `admin` mengatur identitas sekolah, jam kerja, `gate_qr_token`, koordinat titik pusat madrasah, radius (`100 m`), dan batas akurasi (`50 m`) dengan peta Leaflet OSM.
  - **Deliverables**: `Core/Settings/{AdminSettingsController,UpdateSchoolSettingsAction,UpdateSettingsRequest}`, `pages/Core/SettingsGeofence.vue` (Leaflet.js + custom `divIcon` marker aman build + lingkaran radius dinamis), `tests/Feature/Core/AdminSettingsTest.php`.
  - **Validation Gate**: Perubahan koordinat/radius memperbarui `school_settings` dan menulis `audit_logs`; non-`admin` ditolak `HTTP 403`.

---

### Fase 1 — Modul `academic-management` (`docs/06-modules/academic-management/`)

> **Out-of-Scope Guardrail**: Modul ini tidak mencatat presensi, pembayaran tagihan, atau berita publik; kontrak ke luar hanya melalui `AcademicReadContract`.

- [ ] **`ACD-TSK-01` — Skema DB, Models & PHP Backed Enums Akademik** *(Size: S | Prereq: `CORE-TSK-02`)*
  - **Objective**: Membangun fondasi persistence modul akademik (`Source of Truth`).
  - **Deliverables**: 6 migrations (`academic_years`, `subjects`, `staff_members`, `rombels`, `students`, `schedules` dengan unique constraint guru & rombel), 6 Models (`SoftDeletes` pada entitas induk), 5 Enums (`AcademicStatus`, `StaffStatus`, `AttendanceMode`, `SubjectGroup`, `SemesterType`), `AcademicServiceProvider`.
  - **Validation Gate**: `php artisan migrate:fresh` sukses; unit test enum labels & unique index migration lolos.

- [ ] **`ACD-TSK-02` — CRUD Tahun Ajaran (`RULE-001`), Mapel & Rombel Full-Stack** *(Size: M | Prereq: `ACD-TSK-01`, `CORE-TSK-04`)*
  - **Objective**: Mengaktifkan pengelolaan Tahun Ajaran aktif tunggal, Mata Pelajaran, dan Rombongan Belajar.
  - **Deliverables**: `ActivateAcademicYearAction`, `SubjectController`, `RombelController`, `AcademicYearController`, `MasterDataController`, FormRequests, `types/modules/academic.ts`, `pages/Academic/MasterData.vue` (shell 5 tab + tab Rombel, Mapel, Tahun Ajaran), `tests/Feature/Academic/MasterPeriodTest.php`.
  - **Validation Gate**: Mengaktifkan TA baru menonaktifkan TA lama dalam `DB::transaction()`; kode mapel/nama rombel duplikat ditolak `422`; non-`tu` ditolak `403`.

- [ ] **`ACD-TSK-03` — CRUD Data GTK (`28`) & Siswa (`284`) + Auto `qr_token`** *(Size: M | Prereq: `ACD-TSK-02`)*
  - **Objective**: Menyediakan manajemen Data Induk Siswa dan GTK beserta status akademik, mode presensi (`mobile_gps`/`qr_piket`), pembuatan `qr_token` unik, dan sinkronisasi `users.username` (`NIP`/`NISN`).
  - **Deliverables**: `UpsertStaffAction`, `UpsertStudentAction` (sinkron `users.username` & blokir `users.is_active = false` bila `Lulus`/`Mutasi`/`Nonaktif`), `StaffController`, `StudentController`, FormRequests, kelengkapan Tab Siswa & Tab GTK pada `MasterData.vue` (search, filter status, Kebab `⋮`, Detail Modal + QR SVG preview), `tests/Feature/Academic/StudentAndStaffTest.php`.
  - **Validation Gate**: Siswa baru otomatis mendapat `qr_token` unik & bisa login via `NISN` (`users.username`); NISN/NIP duplikat ditolak `422`; siswa `Lulus`/`Nonaktif` dicegah login.

- [ ] **`ACD-TSK-04` — Import Massal Excel/CSV Siswa & GTK (`maatwebsite/excel`)** *(Size: M | Prereq: `ACD-TSK-03`)*
  - **Objective**: Mempercepat penginputan data massal dengan unduh template resmi (`workflows.md`), pratinjau validasi, dan skip duplikasi.
  - **Deliverables**: `PreviewSpreadsheetImportService`, `ImportAcademicSpreadsheetAction` (sinkron `users.username = NISN/NIP` & `qr_token`), `AcademicImportController`, Modal Import & Pratinjau di `MasterData.vue`, generator unduh template `.xlsx` sesuai header kolom baku di `academic-management/workflows.md`, `tests/Feature/Academic/AcademicImportTest.php`.
  - **Validation Gate**: Upload `.xlsx`/`.csv` berisi campuran baris baru & NISN/NIP duplikat hanya menyimpan baris valid baru dan melaporkan jumlah duplikat yang dilewati.

- [ ] **`ACD-TSK-05` — Generate/Reset Token & Cetak Kartu QR Siswa PDF** *(Size: M | Prereq: `ACD-TSK-03`)*
  - **Objective**: Memfasilitasi pencetakan Kartu QR fisik untuk siswa non-HP (`qr_piket`) & cadangan.
  - **Deliverables**: `RegenerateStudentQrAction` (`chillerlan/php-qrcode`), `QrPdfGeneratorService` (`barryvdh/laravel-dompdf`), `QrCardController`, Blade view PDF kartu satuan & grid A4, `pages/Academic/QrCards.vue`, `tests/Feature/Academic/QrCardTest.php`.
  - **Validation Gate**: Reset token mengubah `qr_token` (satuan/massal); endpoint PDF mengembalikan `200 application/pdf`; non-`tu` ditolak `403`.

- [ ] **`ACD-TSK-06` — Penyusunan Jadwal Anti-Bentrok (`RULE-002`) & Lihat Jadwal** *(Size: L | Prereq: `ACD-TSK-03`)*
  - **Objective**: Menyusun jadwal KBM bebas bentrok bagi TU dan menyediakan tampilan jadwal untuk Guru & Siswa.
  - **Deliverables**: `ScheduleConflictCheckerService`, `UpsertScheduleAction`, `ScheduleController`, `MyScheduleController`, `pages/Academic/Schedules.vue` (Tabel + Matriks Mingguan Senin–Sabtu), `pages/Academic/MySchedule.vue` (`teacher` & `student`), `tests/Feature/Academic/ScheduleConflictTest.php`.
  - **Validation Gate**: Bentrok guru atau rombel pada `(day, slot)` sama wajib ditolak `HTTP 422`; Guru hanya melihat jadwal mengajarnya & Siswa hanya melihat jadwal rombelnya.

- [ ] **`ACD-TSK-07` — Kontrak Baca `AcademicReadContract` & Regresi Modul 1** *(Size: S | Prereq: `ACD-TSK-06`)*
  - **Objective**: Membungkus akses baca-saja modul lain terhadap data Akademik melalui interface kontrak resmi.
  - **Deliverables**: `Contracts/AcademicReadContract.php`, DTO read-only (`AcademicYearSummary`, `StudentSummary`, `StaffSummary`, `RombelSummary`, `ScheduleSummary`, `PublicGtkSummary`), `Services/AcademicReadService.php`, binding di `AcademicServiceProvider`, `tests/Unit/Academic/AcademicReadContractTest.php`.
  - **Validation Gate**: Seluruh method kontrak mengembalikan DTO akurat; seluruh test Modul 1 (`Academic`) pass 100%.

---

### Fase 2 — Modul `attendance-geofencing` (`docs/06-modules/attendance-geofencing/`)

> **Out-of-Scope Guardrail**: Modul ini membaca siswa/QR/jadwal hanya melalui `AcademicReadContract` — dilarang mengubah tabel `students` atau `schedules`, dan dilarang membuat form pengajuan izin online siswa.

- [ ] **`ATT-TSK-01` — Skema DB, Models & Backed Enums Presensi** *(Size: S | Prereq: `ACD-TSK-01`)*
  - **Objective**: Membuat struktur tabel presensi harian & mapel lengkap dengan kunci anti-duplikasi.
  - **Deliverables**: Migrations `daily_attendances` (`UNIQUE (user_id, attendance_date, type)`) dan `lesson_attendances` (`UNIQUE (schedule_id, attendance_date, student_id)`), Models `DailyAttendance` & `LessonAttendance`, Enums (`DailyAttendanceType`, `CaptureMethod`, `AttendanceStatus`), `AttendanceServiceProvider`.
  - **Validation Gate**: `php artisan migrate` lolos; insert duplikat `(user_id, date, type)` ditolak level DB.

- [ ] **`ATT-TSK-02` — Presensi Harian GPS Haversine (`RULE-003`) & Alternatif Scan QR** *(Size: M | Prereq: `ATT-TSK-01`, `ACD-TSK-07`, `CORE-TSK-06`)*
  - **Objective**: Menjalankan validasi geofencing Haversine server-side (`<= 100 m`, akurasi `<= 50 m`) serta tab Scan QR mandiri (`qr_token` milik sendiri/`gate_qr_token` — tolak scan kartu siswa lain) bagi `teacher` & `student`.
  - **Deliverables**: `GeofenceDistanceCalculator::haversineMeters()`, `SubmitDailyGpsAttendanceAction`, `ScanQrAttendanceAction`, `DailyAttendanceController`, `types/modules/attendance.ts`, `pages/Attendance/DailyCheckIn.vue` (Tab GPS + peta radius OSM `divIcon` & Tab kamera `html5-qrcode` + kartu QR saya), `tests/Feature/Attendance/DailyGpsAttendanceTest.php`.
  - **Validation Gate**: Jarak `<= 100 m` & akurasi `<= 50 m` berhasil simpan; jarak `142 m` atau akurasi buruk ditolak `HTTP 422`; scan QR kartu siswa milik orang lain di mode mandiri ditolak `422`; bila sudah tercatat di hari & sesi yang sama (lintas GPS/QR Piket/Surat Fisik*), halaman langsung menampilkan `AppAlert` informatif dan kirim ulang membalas `flash.info` tanpa duplikasi baris DB; role non-`teacher`/`student` ditolak `HTTP 403`.

- [ ] **`ATT-TSK-03` — Halaman Riwayat Kehadiran Pribadi** *(Size: S | Prereq: `ATT-TSK-02`)*
  - **Objective**: Menampilkan ringkasan & log presensi pribadi bagi `teacher` dan `student`.
  - **Deliverables**: `MyAttendanceHistoryController`, `pages/Attendance/MyHistory.vue` (KPI Hadir/Izin*/Sakit*/Alpha, filter bulan & status, pagination), `tests/Feature/Attendance/MyHistoryTest.php`.
  - **Validation Gate**: Pengguna hanya melihat log presensi miliknya sendiri; filter bulan & status berfungsi akurat.

- [ ] **`ATT-TSK-04` — Layanan Piket Guru: Scan QR Non-HP & Input Manual Surat Fisik*** *(Size: M | Prereq: `ATT-TSK-02`)*
  - **Objective**: Memfasilitasi siswa bebas memilih presensi melalui Scan QR di Piket (`qr_piket`, untuk siswa non-HP maupun yang HP-nya bermasalah) dan pencatatan `Izin*`/`Sakit*` dari surat fisik (`manual_piket`).
  - **Deliverables**: `RecordManualPiketLeaveAction` (`DB::transaction()` + `AuditLogger::record()` + cegah overwrite check-in pada tanggal sama), `PiketAttendanceController`, `pages/Attendance/PiketQr.vue` (Tab 1 Scan Kamera `html5-qrcode` + daftar scan & Tab 2 Form Surat Fisik* + daftar izin/sakit), `tests/Feature/Attendance/PiketAttendanceTest.php`.
  - **Validation Gate**: Scan `qr_token` siswa aktif mana pun valid tercatat sebagai `qr_piket`; scan ulang siswa sama pada sesi/hari yang sudah tercatat menampilkan alert info *"Sudah tercatat presensi hari ini"* tanpa insert ganda; input surat fisik menulis `audit_logs` & menampilkan alert status pada siswa; role non-`teacher` ditolak `403`.

- [ ] **`ATT-TSK-05` — Input Presensi Siswa Per Mata Pelajaran** *(Size: M | Prereq: `ATT-TSK-01`, `ACD-TSK-07`)*
  - **Objective**: Memungkinkan Guru mencatat kehadiran per sesi mata pelajaran (`Hadir`, `Izin*`, `Sakit*`, `Alpha`).
  - **Deliverables**: `SaveLessonAttendanceAction`, `LessonAttendanceController` (verifikasi sesi jadwal milik guru login), `pages/Attendance/LessonAttendance.vue` (pilih sesi, tombol `Set Semua Hadir`, filter nama siswa, catatan per siswa & catatan materi opsional), `tests/Feature/Attendance/LessonAttendanceTest.php`.
  - **Validation Gate**: Guru berhasil simpan presensi mapel kelasnya dan tidak bisa mengisi jadwal milik guru lain (`403`).

- [ ] **`ATT-TSK-06` — Rekap Presensi Terpisah (`Siswa` vs `Guru`), Koreksi TU & Ekspor PDF/Excel** *(Size: L | Prereq: `ATT-TSK-02`, `ATT-TSK-04`)*
  - **Objective**: Memisahkan rekap siswa & guru (Harian/Bulanan), memberi koreksi administratif bagi TU (ber-Audit Log), akses Read-Only bagi Kepsek, serta ekspor PDF & Excel.
  - **Deliverables**: `AttendanceRecapQueryService`, `CorrectAttendanceStatusAction` (`AuditLogger`), `AttendanceRecapPdfExporter` (`dompdf`), `AttendanceRecapExcelExporter` (`maatwebsite/excel`), `AttendanceRecapController`, `AttendanceExportController`, `pages/Attendance/Recap.vue` (Tab Siswa vs Tab Guru, Harian vs Bulanan, Kebab `⋮`, Detail Log, Modal Koreksi TU), `tests/Feature/Attendance/AttendanceRecapTest.php`.
  - **Validation Gate**: Tab Siswa & Tab Guru terpisah; `tu` bisa koreksi (tercatat di `audit_logs`); `headmaster` dapat melihat & ekspor tetapi ditolak `HTTP 403` saat `PATCH` koreksi; file PDF & `.xlsx` valid terunduh.

---

### Fase 3 — Modul `finance-management` (`docs/06-modules/finance-management/`)

> **Out-of-Scope Guardrail**: Tidak ada integrasi payment gateway/QRIS; daftar siswa diambil hanya via `AcademicReadContract`.

- [ ] **`FIN-TSK-01` — Skema DB, Models & PHP Backed Enums Keuangan** *(Size: S | Prereq: `ACD-TSK-01`)*
  - **Objective**: Menyiapkan struktur tabel tagihan & pembayaran berpresisi integer (`bigint unsigned`).
  - **Deliverables**: Migrations `fee_types`, `student_bills` (`UNIQUE (student_id, fee_type_id, period_label)`), `bill_payments` (`receipt_number` unique, `is_voided`), Models, Enums (`BillingCycle`, `BillStatus`), `FinanceServiceProvider`.
  - **Validation Gate**: `php artisan migrate` sukses; kolom nominal bertipe integer `bigint unsigned`.

- [ ] **`FIN-TSK-02` — Kelola Jenis Tagihan & Generate Tagihan Massal** *(Size: M | Prereq: `FIN-TSK-01`, `ACD-TSK-07`, `CORE-TSK-04`)*
  - **Objective**: Memungkinkan `treasurer` mengatur tarif dan menerbitkan tagihan massal untuk semua atau per rombel tanpa duplikasi.
  - **Deliverables**: `UpsertFeeTypeAction`, `GenerateStudentBillsAction` (`AcademicReadContract` + `DB::transaction()` + skip duplikasi), `FeeTypeController`, `GenerateBillsController`, `types/modules/finance.ts`, `pages/Finance/FeeTypes.vue`, `tests/Feature/Finance/GenerateBillsTest.php`.
  - **Validation Gate**: Generate ulang pada periode yang sama tidak menduplikasi tagihan; nominal `<= 0` ditolak `422`; non-`treasurer` ditolak `403`.

- [ ] **`FIN-TSK-03` — Catat Pembayaran Tunai, Koreksi Status Audit Log & Kuitansi PDF** *(Size: L | Prereq: `FIN-TSK-02`, `CORE-TSK-03`)*
  - **Objective**: Menyediakan alur lengkap pencatatan tunai loket TU (`Belum Lunas`, `Cicil`, `Lunas`), koreksi status wajib ber-Audit Log, dan cetak kuitansi PDF.
  - **Deliverables**: `ReceiptNumberGenerator`, `RecordOrCorrectPaymentAction` (`DB::transaction()`, validasi ketat nominal `Cicil`/`Lunas`, void kuitansi saat reset/koreksi + `AuditLogger`), `ReceiptPdfExporter` (`dompdf`), `StudentBillController`, `BillReceiptController`, `pages/Finance/BillsPayments.vue` (Kebab `⋮`, Detail Modal, Modal Bayar Pill Status + Pratinjau Saldo, Modal Riwayat & Audit), `tests/Feature/Finance/PaymentAndCorrectionTest.php`.
  - **Validation Gate**: Nominal `Lunas != sisa` atau `Cicil >= sisa` ditolak `422`; koreksi `Lunas -> Cicil` dan reset ke `Belum Lunas` tercatat di `audit_logs` dalam transaksi atomik; PDF kuitansi valid terunduh.

- [ ] **`FIN-TSK-04` — Ekspor Rekap Tunggakan & Laporan Read-Only Kepala Sekolah** *(Size: M | Prereq: `FIN-TSK-03`)*
  - **Objective**: Menyediakan ekspor tunggakan PDF/Excel bagi `treasurer` dan pengawasan per 8 rombel Read-Only bagi `headmaster`.
  - **Deliverables**: `FinanceReportQueryService`, `ArrearsPdfExporter` (`dompdf`), `ArrearsExcelExporter` (`maatwebsite/excel`), `FinanceExportController`, `HeadmasterFinanceController`, `pages/Finance/HeadmasterReport.vue`, `tests/Feature/Finance/HeadmasterFinanceReportTest.php`.
  - **Validation Gate**: Rekap 8 rombel & modal Detail Rombel tampil Read-Only bagi `headmaster`; percobaan mutasi oleh `headmaster` ditolak `403`; PDF & `.xlsx` tunggakan terunduh bersih.

- [ ] **`FIN-TSK-05` — Portal Tagihan Siswa & Isolasi Akses (`StudentBillPolicy`)** *(Size: M | Prereq: `FIN-TSK-03`)*
  - **Objective**: Memberikan transparansi rincian tagihan, total tunggakan, riwayat cicilan, dan lihat kuitansi PDF khusus untuk `student` pemiliknya.
  - **Deliverables**: `StudentBillPolicy`, `StudentBillPortalController`, `pages/Finance/StudentPortal.vue`, `tests/Feature/Finance/StudentFinancePortalTest.php`.
  - **Validation Gate**: Siswa melihat tagihan pribadinya dengan akurat; akses URL tagihan atau kuitansi siswa lain ditolak **`HTTP 403`**.

---

### Fase 4 — Modul `public-website` & Dashboard KPI 6 Peran

> **Out-of-Scope Guardrail**: Halaman publik `[Non-Login]` tidak boleh memuat data siswa/tagihan/presensi atau artikel berstatus `draft`; direktori GTK diambil *Read-Only* via `AcademicReadContract`.

- [ ] **`PUB-TSK-01` — Skema DB `public_posts`, Model & Backed Enums Web Publik** *(Size: S | Prereq: `CORE-TSK-02`)*
  - **Objective**: Menyiapkan penyimpanan artikel berita/pengumuman/prestasi/kegiatan.
  - **Deliverables**: Migration `public_posts`, Model `PublicPost` (`SoftDeletes` + scope `published()`), Enums (`NewsCategory`, `PublishStatus`), `PublicWebsiteServiceProvider`.
  - **Validation Gate**: `php artisan migrate` sukses; scope `published()` tidak mengikutsertakan artikel `draft`.

- [ ] **`PUB-TSK-02` — CMS Tata Usaha: Berita, Upload Sampul Lokal & Profil Publik** *(Size: M | Prereq: `PUB-TSK-01`, `CORE-TSK-03`, `CORE-TSK-04`)*
  - **Objective**: Memungkinkan `tu` mengelola artikel berita (upload foto sampul lokal / pilih tema preset, toggle Terbit/Draft) serta memperbarui Visi, Misi, Email, dan Telepon publik.
  - **Deliverables**: `UpsertPublicPostAction` (validasi MIME gambar via `LocalMediaStorageService`), `TogglePublicPostStatusAction`, `UpdatePublicProfileSettingsAction`, `TuPublicCmsController`, `TuPublicPostController`, `TuPublicProfileController`, `types/modules/public.ts`, `pages/Public/TuCms.vue`, `tests/Feature/PublicWebsite/TuPublicCmsTest.php`.
  - **Validation Gate**: Upload cover non-gambar ditolak `422`; role selain `tu` ditolak `403`; toggle `Terbit`/`Draft` & hapus via `ConfirmDialog` bekerja bersih.

- [ ] **`PUB-TSK-03` — Portal Website Publik `[Non-Login]` & Direktori GTK Sinkron** *(Size: M | Prereq: `PUB-TSK-02`, `ACD-TSK-07`)*
  - **Objective**: Menyajikan 5 halaman publik (`Beranda`, `Profil`, `Direktori GTK`, `Berita + Detail`, `Peta Lokasi OSM`) tanpa autentikasi.
  - **Deliverables**: `PublicSiteQueryService`, `PublicHomeController`, `PublicProfileController`, `PublicGtkController`, `PublicNewsController`, `PublicMapController`, `pages/Public/{Home,Profile,GtkDirectory,News,NewsDetail,Map}.vue` (`PublicLayout`, Leaflet OSM), `tests/Feature/PublicWebsite/PublicWebsiteTest.php`.
  - **Validation Gate**: Seluruh route publik mengembalikan `200` tanpa login; Direktori GTK memantulkan perubahan dari `AcademicReadContract`; URL berita `draft` mengembalikan `404`.

- [ ] **`PUB-TSK-04` — Dashboard KPI Terpadu Data Riil untuk 6 Peran** *(Size: M | Prereq: `ACD-TSK-07`, `ATT-TSK-06`, `FIN-TSK-04`, `PUB-TSK-03`)*
  - **Objective**: Mengisi halaman `/dashboard` untuk `admin`, `tu`, `headmaster`, `treasurer`, `teacher`, dan `student` dengan agregasi data real-time dari modul masing-masing.
  - **Deliverables**: `DashboardQueryService`, `DashboardController`, `pages/Dashboard/Index.vue` (merender view/kartu KPI per role selaras `views-auth-core.js` di mockup), `tests/Feature/Core/RoleDashboardTest.php`.
  - **Validation Gate**: Login sebagai tiap dari 6 role menampilkan KPI & pintasan kerjanya tanpa error query atau N+1 berat.

---

### Fase 5 — Seeder Skala Riil, Audit Regresi & Uji Mitra (`REL-TSK-01` s/d `REL-TSK-03`)

- [ ] **`REL-TSK-01` — Idempotent Seeder Skala Riil Madrasah (`284` Siswa, `28` GTK, `8` Rombel)** *(Size: M | Prereq: `PUB-TSK-04`)*
  - **Objective**: Menyediakan data demo/uji coba idempoten sesuai skala operasional nyata **MA Al-Islamiyah Danawarih**.
  - **Deliverables**: `CoreSeeder`, `AcademicRealScaleSeeder`, `AttendanceSampleSeeder`, `FinanceSampleSeeder`, `PublicPostSeeder`, `DatabaseSeeder`, plus `tests/Feature/Release/DatabaseSeederTest.php`.
  - **Validation Gate**: Menjalankan `php artisan db:seed` dua kali berturut-turut bersifat idempoten tanpa error duplikasi; menghasilkan tepat `284` siswa aktif, `28` GTK, `8` rombel, dan 6 akun login uji.

- [ ] **`REL-TSK-02` — Audit Regresi Penuh, Architectural Boundary & Quality Gate** *(Size: M | Prereq: `REL-TSK-01`)*
  - **Objective**: Memastikan nol regresi di seluruh 4 modul, nol pelanggaran guardrail `AGENTS.md`, dan kebersihan build produksi.
  - **Deliverables**: Laporan hasil eksekusi full `php artisan test`, `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, lint, `npm run build`, serta pengecekan tidak adanya `window.confirm()`, inline TS interface, maupun write lintas modul.
  - **Validation Gate**: 100% test suite PASS; 0 errors di Pint, ESLint, `vue-tsc`, dan Vite production build.

- [ ] **`REL-TSK-03` — Verifikasi Kesiapan HTTPS (GPS/QR) & Checklist UAT Mitra** *(Size: S | Prereq: `REL-TSK-02` | Guide: [`local-setup-and-https-guide.md`](./local-setup-and-https-guide.md) & [`04-Test-Cases-and-UAT-Master.md`](../07-formal-documents/04-Test-Cases-and-UAT-Master.md))*
  - **Objective**: Memastikan aplikasi siap uji coba langsung di lingkungan **MA Al-Islamiyah Danawarih**.
  - **Deliverables**: Checklist `.env` produksi (`APP_TIMEZONE=Asia/Jakarta`, HTTPS/SSL aktif untuk Geolocation & Kamera `html5-qrcode`, `php artisan storage:link`), dokumen skenario Black-Box UAT per 7 aktor.
  - **Validation Gate**: Browser HP berhasil memicu prompt GPS & kamera QR pada HTTPS serta seluruh skenario UAT 6 peran internal + web publik berjalan lancar.

---

## 5. Engineering Evidence Register (Diisi Bertahap Saat Eksekusi)

| Task ID | Branch / Commit | Pest Tests Passed | Lint / Pint / `vue-tsc` | Verdict | Catatan / Tanggal Selesai |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `CORE-TSK-01` | `main` (`4b6eeb4`) + hygiene | `2 passed (12 assertions)` | `Lint 0 / Pint pass / vue-tsc 0 / Build OK` | `PASS` | `2026-12-04` — Laravel 12.75.0, Inertia v3, TW v4, Wayfinder, Spatie v8.5.2, Asia/Jakarta, Browser OK (1440px & 390px) |
| `CORE-TSK-02` | `feature/core-tsk-02-auth-rbac-403` | `28 passed (406 assertions)` | `Lint 0 / Pint pass / vue-tsc 0 / Build OK` | `APPROVED (Tier 3)` | `2026-12-05` — Login email/username (NIP/NISN), Spatie 6 role & 23 permissions, `active_user`, `HTTP 403 -> Auth/Forbidden.vue`, modal lupa sandi 422 throttle, Browser Chrome OK (1440px & 390px), Senior Review `APPROVED` |
| `CORE-TSK-03` | `feature/core-tsk-03-shared-core-infra` | `56 passed (580 assertions)` | `Lint 0 / Pint pass / vue-tsc 0 / Build OK` | `APPROVED (Tier 2)` | `2026-12-05` — `school_settings` (14 key + cache `DB::afterCommit` + `SchoolSettingSeeder`), `audit_logs` (`AuditLogger` + ORM immutable + `AuditLogEntry` TS), `LocalMediaStorageService` + `public/storage`, MySQL `sim_madrasah` verified, Senior Review `APPROVED` |
| `CORE-TSK-04` | `feature/core-tsk-04-design-system` | `56 passed (580 assertions)` | `Lint 0 / Pint pass / vue-tsc 0 / Build OK` | `APPROVED (Tier 3)` | `2026-12-06` — Token Tailwind v4 + `@fontsource/plus-jakarta-sans`, 12 primitives + 10 composites + `AppLayout`/`PublicLayout` (mobile drawer `<=900px`, SVG logo fallback, Flash `AppToast`), `StatusBadge` 6 enum domain, integrasi `Dashboard/Index.vue` & `Welcome.vue`, Chrome `1440px` & `390px` OK, Senior Review `APPROVED` |
| `CORE-TSK-05` | `feature/core-tsk-05-profile-and-admin-rbac` | `82 passed (1009 assertions)` | `Lint 0 / Pint pass / vue-tsc 0 / Build OK` | `APPROVED (Tier 3)` | `2026-12-06` — `/profile` (`ProfileController`, `UpdateProfileAction`, `Core/Profile.vue` 6 role), `/admin/users` (`AdminUserRbacController`, `UpsertUserRbacAction`, `ResetUserPasswordAction`, `Core/UsersRbac.vue` + resolusi `password_reset_requests` + `AuditLog`), fix portal overlay `AppModal`/`ConfirmDialog` & a11y `AppPagination`, Chrome `1440px` & `390px` OK (`0` console error), Senior Review `APPROVED` |
| `CORE-TSK-06` | `feature/core-tsk-06-settings-geofence` | `119 passed (1503 assertions)` | `Lint 0 / Pint pass / vue-tsc 0 / Build OK` | `APPROVED (Tier 3)` | `2026-12-07` — `/admin/settings` (`AdminSettingsController`, `UpdateSchoolSettingsAction`, `UpdateSettingsRequest`, `Core/SettingsGeofence.vue`, `AdminSettingsTest`), Leaflet OSM + `.sim-map-pin` `divIcon` + radius dinamis + debounce ketik koordinat + `novalidate`, mutasi parsial + deterministik `lastUpdated` (`AuditLog`), fix `AppToast` Inertia v3 `preserveEqualProps` saat flash identik berulang, Chrome `1440px` & `390px` OK (`0` JS error, `403` `tu`), Forensic Audit `0 CRITICAL/HIGH/MEDIUM/LOW` |
| `ACD-TSK-01` | — | — | — | `PENDING` | — |
| `ATT-TSK-01` | — | — | — | `PENDING` | — |
| `FIN-TSK-01` | — | — | — | `PENDING` | — |
| `PUB-TSK-01` | — | — | — | `PENDING` | — |
