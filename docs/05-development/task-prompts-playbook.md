# Task Execution & Verification Playbook (Siap Copas Per Task)

## Metadata

- **Document Title**: Task Execution & Verification Playbook
- **Document ID**: `dev-task-prompts-playbook`
- **Archetype**: `Playbook`
- **Version**: `1.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Developer & AI Coding Assistant`
- **Last Updated**: `2026-12-04`

---

## Cara Pakai Playbook Ini (Alur 4 Tahap per Task)

Setiap kali mau mengerjakan 1 Task ID dari [`task-backlog.md`](./task-backlog.md), ikuti alur **4 tahap** di bawah tanpa perlu mengarang prompt dari nol:

1. **Siapkan Branch & Readiness Review *(Disarankan untuk Task Size `M` / `L`)***:
   - Mulai `CORE-TSK-02` dan seterusnya, buat branch kerja baru dari `dev` via Terminal/CMD atau GitHub Desktop.
   - *(Opsional untuk Size `S`, disarankan untuk Size `M` / `L`)*: jalankan **Template Tahap 1 — Readiness Review (`Read-Only`)** dari [`senior-review-guide.md`](./senior-review-guide.md) sebelum ngoding.
2. **Tahap 2 — Implementation**: **Copas `Prompt Kerjakan`** task terkait di bawah ini (pastikan Pint/formatter ikut dijalankan).
3. **Tahap 3 — Self-Validation & Browser Check**: **Copas `Prompt Verify & Cek Browser Otomatis`** *(AI menjalankan Pest Test SQLite `:memory:`, Pint `--test`, `vue-tsc`, `lint`, `build`, audit Design System, serta cek browser `1440px`/`390px` — tanpa memanipulasi rule linter/test)*.
4. **Tahap 4 — Senior Review & Handoff *(Wajib Sebelum Commit Final / Merge)***: **Copas prompt di bawah** *(AI meluncurkan subagent reviewer ber-konteks bersih atau jalankan Cara B di tab chat baru mengacu [`senior-review-guide.md`](./senior-review-guide.md); pastikan Evidence Tier minimal `Tier 2`/`Tier 3` dan Verdict `APPROVED` tanpa `BLOCKER`/`MAJOR`, baru centang `[x]` & isi Engineering Evidence Register di `task-backlog.md`, lalu commit dengan `Commit Baku` dan merge ke `dev`)*.
   ```text
   Jalankan Senior Review untuk {TASK_ID} pada branch ini menggunakan skill .agents/skills/senior-code-reviewer/SKILL.md dan docs/05-development/senior-review-guide.md melalui subagent reviewer ber-konteks terpisah (jangan ubah kode sebelum laporan review keluar).
   ```

---

## Fase 0 — Shared Core & Design System

### `CORE-TSK-01` — Inisialisasi Proyek & Modular Skeleton
- **Branch:** Pertama commit dokumen awal di `main`, install kerangka Laravel, lalu setelah lulus buat branch `dev` dari `main`.
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/03-architecture/system-overview.md, docs/04-technology/database-standards.md (Section 5 SQLite test), docs/05-development/local-setup-and-https-guide.md, dan docs/05-development/task-backlog.md. Kerjakan CORE-TSK-01: amankan commit awal Git dokumen & aset logo di `main` (`git add AGENTS.md docs .agents public`) bila belum, install kerangka Laravel 11/12 + Inertia Vue 3 TypeScript + Tailwind v4 + Wayfinder + Pest + Pint ke folder ini melalui folder sementara + robocopy TANPA menimpa AGENTS.md, docs/, .agents/, public/images/logo-madrasah.png, dan .git/; pasang paket composer/npm resmi (termasuk @fontsource/plus-jakarta-sans, @laravel/vite-plugin-wayfinder, dan publish Spatie config), set timezone Asia/Jakarta dan phpunit.xml (sqlite :memory:), lalu siapkan struktur app/Core/, app/Modules/{Academic,Attendance,Finance,PublicWebsite}/, routes/{academic,attendance,finance,public}.php, serta resources/js/types/{index.ts,modules/}.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi CORE-TSK-01 sesuai docs/05-development/verification-and-testing-guide.md: jalankan `php artisan about` (pastikan Asia/Jakarta), `php artisan test`, `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`. Nyalakan server lokal dan buka `http://localhost:8000` di browser (via Browser Agent jika tersedia di IDE, atau siapkan checklist URL untuk uji lokal) guna memastikan halaman welcome Inertia/Vue merender tanpa error console/network. Setelah lulus, centang [x] CORE-TSK-01 & update Engineering Evidence Register di task-backlog.md.
  ```
- **Commit Baku:** `chore(core): [CORE-TSK-01] initialize laravel inertia vue modular monolith skeleton` *(lalu buat branch `dev` dari `main`)*.

---

### `CORE-TSK-02` — Autentikasi, Spatie RBAC 6 Role, Login & Halaman `HTTP 403`
- **Branch:** `feature/core-tsk-02-auth-rbac-403` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/03-architecture/auth-and-rbac.md (termasuk strategi users.username), docs/04-technology/code-patterns.md, docs/04-technology/design-system.md, dan detail CORE-TSK-02 di task-backlog.md. Implementasikan migrations users (username untuk menampung NIP/NISN) & password_reset_requests, Spatie 6 role seeder (admin, tu, headmaster, treasurer, teacher, student), LoginController (cocokkan users.email atau users.username + rate limit + cek is_active, tanpa query ke tabel modul Akademik yang belum ada), HandleInertiaRequests SharedPageProps, Auth/Login.vue, Auth/Forbidden.vue (HTTP 403), serta AuthRbacTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi CORE-TSK-02: audit file resources/js/pages/Auth/*.vue (tanpa window.confirm/alert dan tanpa inline TS interface). Jalankan `php artisan test --filter=AuthRbacTest`, `php artisan test`, `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, dan `npm run build`. Nyalakan server lokal dan cek otomatis di browser (desktop & mobile 390px): buka `/login`, uji modal lupa kata sandi, uji login dengan 2 role berbeda, serta uji akses URL lintas peran agar muncul halaman HTTP 403 Forbidden tanpa error console. Update [x] & Evidence Register di task-backlog.md.
  ```
- **Commit Baku:** `feat(core): [CORE-TSK-02] implement login, spatie 6-role rbac, and 403 page`

---

### `CORE-TSK-03` — Shared Infrastructure (`settings`, `audit_logs`, `media`)
- **Branch:** `feature/core-tsk-03-shared-core-infra` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/03-architecture/auth-and-rbac.md (Section 5), docs/04-technology/code-patterns.md, dan CORE-TSK-03 di task-backlog.md. Buat migrations school_settings & audit_logs, Models SchoolSetting & AuditLog, Core/Audit/AuditLogger.php, Core/Settings/SchoolSettingService.php, Core/Media/LocalMediaStorageService.php, serta unit/feature tests untuk setting default & pencatatan audit log.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi CORE-TSK-03: jalankan unit test AuditLogger dan SchoolSettingService, full `php artisan test`, `./vendor/bin/pint --test`, dan `npx vue-tsc --noEmit`. Pastikan skema kolom school_settings & audit_logs cocok persis dengan docs/03-architecture/auth-and-rbac.md Section 5. Setelah lulus, centang [x] CORE-TSK-03 & isi Evidence Register di task-backlog.md.
  ```
- **Commit Baku:** `feat(core): [CORE-TSK-03] add school_settings, audit_logs, and local media storage core`

---

### `CORE-TSK-04` — Design System Lite (`UI_Mockup_SIM_Madrasah` Components)
- **Branch:** `feature/core-tsk-04-design-system` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/04-technology/design-system.md (v3.0.0), docs/04-technology/ui-ux-standards.md, dan CORE-TSK-04 di task-backlog.md. Bangun token CSS Tailwind v4 di resources/css/app.css + import @fontsource/plus-jakarta-sans, serta seluruh komponen primitives/ (`AppButton` s/d `AppPagination`, dan `AppToast`), composites/ (`ActionMenu` kebab Teleport, `DetailList`, `ConfirmDialog`, `DataTable`, `StatusBadge`, `TabBar`, `KpiCard`, `EmptyState`), dan layouts/ (`AppLayout.vue` lengkap mobile drawer, emblem SVG madrasah, & Flash AppToast listener, `PublicLayout.vue`).
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi CORE-TSK-04: pastikan props/emits/slots seluruh komponen cocok 100% dengan design-system.md v3.0.0, jalankan audit grep Design System pada resources/js/, serta `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, `php artisan test`. Cek otomatis di browser (1440px & 390px) pada halaman menggunakan AppLayout (sidebar, mobile drawer, toast) tanpa console error. Centang [x] CORE-TSK-04 & isi Evidence Register.
  ```
- **Commit Baku:** `feat(ui): [CORE-TSK-04] build design system primitives, composites, and dual layouts`

---

### `CORE-TSK-05` — Profil Pribadi & Manajemen Akun/RBAC Admin
- **Branch:** `feature/core-tsk-05-profile-and-admin-rbac` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/03-architecture/auth-and-rbac.md, docs/04-technology/design-system.md, dan CORE-TSK-05 di task-backlog.md. Bangun Core/AuthRbac/{ProfileController,AdminUserRbacController,UpsertUserRbacAction,ResetUserPasswordAction}, FormRequests, types/modules/shared.ts, pages/Core/Profile.vue, pages/Core/UsersRbac.vue (search, filter 6 role, Kebab ⋮ Detail/Edit/Reset Sandi/Toggle Aktif via ConfirmDialog), serta AdminUserRbacTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi CORE-TSK-05 sesuai verification-and-testing-guide.md: jalankan audit PowerShell Design System (0 temuan), `php artisan test --filter=AdminUserRbacTest`, full `php artisan test`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Buka otomatis di browser sebagai admin pada `/admin/users` & `/profile` (desktop & 390px): uji search, filter role, klik kebab ⋮ pada baris terakhir agar popover tidak terpotong, uji Detail Modal & ConfirmDialog nonaktifkan akun, serta uji akses role non-admin mendapat HTTP 403. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(core): [CORE-TSK-05] implement user profile and admin rbac management`

---

### `CORE-TSK-06` — Profil Madrasah & Setting Geofencing GPS (`100 m` + OSM)
- **Branch:** `feature/core-tsk-06-settings-geofence` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/03-architecture/geofencing-and-scan-spec.md, docs/04-technology/design-system.md (aturan Leaflet divIcon), dan CORE-TSK-06 di task-backlog.md. Bangun Core/Settings/{AdminSettingsController,UpdateSchoolSettingsAction,UpdateSettingsRequest} (termasuk `gate_qr_token` dan wajib AuditLog dalam DB::transaction) dan pages/Core/SettingsGeofence.vue lengkap peta Leaflet.js + OpenStreetMap (custom `divIcon` aman build Vite) lingkaran radius dinamis (`100 m`), jam 07:00-14:00, serta AdminSettingsTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi CORE-TSK-06: jalankan audit Design System, `php artisan test --filter=AdminSettingsTest`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Buka otomatis di browser sebagai admin pada `/admin/settings` (desktop & 390px): cek peta Leaflet + lingkaran radius 100 m terender tanpa tile/console error, uji simpan konfigurasi memunculkan Toast & tercatat di audit_logs, dan pastikan role non-admin ditolak 403. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(core): [CORE-TSK-06] implement school profile and geofencing settings with osm map`

---

## Fase 1 — Modul `academic-management`

### `ACD-TSK-01` — Skema DB, Models & Enums Akademik
- **Branch:** `feature/acd-tsk-01-schema-models` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/04-technology/database-standards.md, dan seluruh 6 berkas pada docs/06-modules/academic-management/. Kerjakan ACD-TSK-01: buat 6 migrations (academic_years, subjects, staff_members, rombels, students, schedules beserta unique constraints anti-bentrok), 6 Eloquent Models (SoftDeletes sesuai spek), 5 PHP Backed Enums (AcademicStatus, StaffStatus, AttendanceMode, SubjectGroup, SemesterType), serta AcademicServiceProvider.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ACD-TSK-01: jalankan `php artisan migrate:fresh`, cek skema seluruh kolom & unique index cocok dengan domain-model.md & implementation-spec.md academic-management, uji unit enum labels, jalankan `php artisan test` & `./vendor/bin/pint --test`. Centang [x] ACD-TSK-01 & isi Evidence Register.
  ```
- **Commit Baku:** `feat(academic): [ACD-TSK-01] create academic migrations, models, and backed enums`

---

### `ACD-TSK-02` — CRUD Tahun Ajaran (`RULE-001`), Mapel & Rombel
- **Branch:** `feature/acd-tsk-02-period-subject-rombel` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/academic-management/, docs/04-technology/design-system.md, dan ACD-TSK-02 di task-backlog.md. Implementasikan ActivateAcademicYearAction (`RULE-001` tepat 1 periode aktif), SubjectController, RombelController, AcademicYearController, MasterDataController, types/modules/academic.ts, shell 5 tab pages/Academic/MasterData.vue + implementasi lengkap Tab Rombel, Mapel, dan Tahun Ajaran (Kebab ⋮, DetailList, ConfirmDialog), serta MasterPeriodTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ACD-TSK-02 sesuai verification-and-testing-guide.md: jalankan audit PowerShell Design System (0 temuan), `php artisan test --filter=MasterPeriodTest`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Buka otomatis di browser sebagai role `tu` pada `/tu/academic/master-data` (desktop & 390px): uji tambah/edit/hapus Mapel & Rombel via modal & ConfirmDialog, aktifkan Tahun Ajaran baru, cek Toast muncul & tidak ada error console; uji role non-`tu` mendapat 403. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(academic): [ACD-TSK-02] implement academic year activation, subject, and rombel crud`

---

### `ACD-TSK-03` — CRUD Data GTK (`28`) & Siswa (`284`) + Auto `qr_token`
- **Branch:** `feature/acd-tsk-03-students-gtk` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/academic-management/, docs/04-technology/design-system.md, dan ACD-TSK-03 di task-backlog.md. Buat UpsertStaffAction, UpsertStudentAction (generate `qr_token` unik otomatis, sinkron `users.username = NISN/NIP`, & set `users.is_active = false` bila status Lulus/Mutasi/Nonaktif), StaffController, StudentController, lengkapi Tab Data Siswa & Tab Data GTK pada Academic/MasterData.vue (search, filter status, Kebab ⋮ Detail Siswa & QR SVG / Detail GTK + jadwal, ConfirmDialog), serta StudentAndStaffTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ACD-TSK-03: jalankan audit Design System, `php artisan test --filter=StudentAndStaffTest`, full `php artisan test`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `tu` pada `/tu/academic/master-data` Tab Siswa & GTK: uji tambah siswa, buka Modal Detail Siswa (pastikan token QR & StatusBadge tampil rapi), uji search + EmptyState + Reset Filter, dan verifikasi pagination. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(academic): [ACD-TSK-03] implement student and gtk crud with automatic qr token`

---

### `ACD-TSK-04` — Import Massal Excel/CSV Siswa & GTK (`maatwebsite/excel`)
- **Branch:** `feature/acd-tsk-04-import-excel` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/academic-management/ (termasuk header kolom baku import di workflows.md), dan ACD-TSK-04 di task-backlog.md. Buat PreviewSpreadsheetImportService, ImportAcademicSpreadsheetAction (DB::transaction + sinkron `users.username = NISN/NIP` & `qr_token`), AcademicImportController (unduh template .xlsx sesuai kolom header baku, parse .xlsx/.csv, pisahkan Valid Baru vs Duplikat NISN/NIP Dilewati), Modal Import + tabel pratinjau di Academic/MasterData.vue, serta AcademicImportTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ACD-TSK-04: jalankan audit Design System, `php artisan test --filter=AcademicImportTest`, full `php artisan test`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `tu`: buka Modal Import Excel/CSV pada Tab Siswa & Tab GTK, cek pratinjau tabel valid vs duplikat, unduh template, eksekusi impor sampel & pastikan Toast sukses tanpa error console. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(academic): [ACD-TSK-04] add excel/csv bulk import with duplicate skip preview`

---

### `ACD-TSK-05` — Generate/Reset Token & Cetak Kartu QR Siswa PDF
- **Branch:** `feature/acd-tsk-05-qr-cards-pdf` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/academic-management/, docs/04-technology/code-patterns.md (Section 2.F PDF), dan ACD-TSK-05 di task-backlog.md. Buat RegenerateStudentQrAction (`chillerlan/php-qrcode`), QrPdfGeneratorService (`barryvdh/laravel-dompdf` dengan kop MA AL-ISLAMIYAH DANAWARIH), QrCardController, view PDF kartu satuan & grid massal A4, pages/Academic/QrCards.vue, serta QrCardTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ACD-TSK-05: jalankan audit Design System, `php artisan test --filter=QrCardTest`, full `php artisan test`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `tu` pada `/tu/qr-cards` (desktop & 390px): uji filter rombel, Reset Token per kartu, Pratinjau Cetak Kartu Satuan & Daftar QR A4, serta pastikan endpoint PDF mengembalikan HTTP 200. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(academic): [ACD-TSK-05] implement student qr card regeneration and a4 pdf printing`

---

### `ACD-TSK-06` — Penyusunan Jadwal Anti-Bentrok (`RULE-002`) & Lihat Jadwal
- **Branch:** `feature/acd-tsk-06-schedule-conflict` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/academic-management/, docs/04-technology/design-system.md (.weekly-grid), dan ACD-TSK-06 di task-backlog.md. Implementasikan ScheduleConflictCheckerService (`HTTP 422` bentrok guru/rombel), UpsertScheduleAction, ScheduleController, MyScheduleController, pages/Academic/Schedules.vue (Tab Daftar + Tab Matriks Mingguan Senin-Sabtu + alert error bentrok inline di modal), pages/Academic/MySchedule.vue (`teacher` & `student`), serta ScheduleConflictTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ACD-TSK-06: jalankan audit Design System, `php artisan test --filter=ScheduleConflictTest`, full `php artisan test`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `tu` pada `/tu/schedules`: uji tambah slot bentrok guru/kelas yang sama harus ditolak 422 dengan alert merah di modal; uji switch ke Tampilan Matriks Mingguan (6 col desktop & 2 col di 390px); lalu login sebagai `teacher` & `student` cek `/teacher/schedule` & `/student/schedule`. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(academic): [ACD-TSK-06] implement schedule anti-conflict validation and weekly matrix`

---

### `ACD-TSK-07` — Implementasi `AcademicReadContract` & Regresi Modul 1
- **Branch:** `feature/acd-tsk-07-academic-read-contract` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/academic-management/implementation-spec.md (Section 2), docs/03-architecture/integration-flows.md, dan ACD-TSK-07 di task-backlog.md. Buat Contracts/AcademicReadContract.php, read-only summary DTOs, Services/AcademicReadService.php, daftarkan binding di AcademicServiceProvider & bootstrap/providers.php, serta buat AcademicReadContractTest.php + full RBAC 403 check Modul 1.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ACD-TSK-07: jalankan `php artisan test --filter=Academic` (seluruh test Modul 1 harus 100% PASS), full `php artisan test`, `./vendor/bin/pint --test`, dan `npx vue-tsc --noEmit`. Pastikan seluruh method pada AcademicReadContract mengembalikan data akurat tanpa membuka query tulis. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(academic): [ACD-TSK-07] expose readonly AcademicReadContract and verify module 1 regression`

---

## Fase 2 — Modul `attendance-geofencing`

### `ATT-TSK-01` — Skema DB, Models & Enums Presensi
- **Branch:** `feature/att-tsk-01-schema-models` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/04-technology/database-standards.md, dan seluruh 6 berkas pada docs/06-modules/attendance-geofencing/. Kerjakan ATT-TSK-01: buat migrations daily_attendances (dengan `UNIQUE (user_id, attendance_date, type)`) dan lesson_attendances (dengan `UNIQUE (schedule_id, attendance_date, student_id)`), Models DailyAttendance & LessonAttendance, Enums (DailyAttendanceType, CaptureMethod, AttendanceStatus), serta AttendanceServiceProvider.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ATT-TSK-01: jalankan `php artisan migrate:fresh`, cek unique index `(user_id, attendance_date, type)` dan `(schedule_id, attendance_date, student_id)` ada di skema DB, uji enum labels, jalankan `php artisan test` & `./vendor/bin/pint --test`. Centang [x] ATT-TSK-01 & isi Evidence Register.
  ```
- **Commit Baku:** `feat(attendance): [ATT-TSK-01] create attendance migrations, unique constraints, and enums`

---

### `ATT-TSK-02` — Presensi Harian GPS Haversine (`<= 100 m`) & Scan QR
- **Branch:** `feature/att-tsk-02-gps-qr-checkin` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/03-architecture/geofencing-and-scan-spec.md, docs/06-modules/attendance-geofencing/, docs/04-technology/design-system.md, dan ATT-TSK-02 di task-backlog.md. Implementasikan GeofenceDistanceCalculator::haversineMeters(), SubmitDailyGpsAttendanceAction (tolak HTTP 422 bila jarak > 100 m atau akurasi > 50 m atau sebelum check_out_time; namun bila sudah absen/izin pada tanggal & sesi sama kembalikan status sudah tercatat + flash.info tanpa error 422/duplikasi DB), ScanQrAttendanceAction (mandiri: `student` hanya `qr_token` miliknya/`gate_qr_token` & tolak kartu siswa lain 422; `teacher` via `gate_qr_token`/`GTK-{nip}`), DailyAttendanceController (kirim status check-in/out hari ini untuk AppAlert "Sudah Absen"), types/modules/attendance.ts, pages/Attendance/DailyCheckIn.vue (AppAlert info jika sudah absen + Tab GPS dengan peta radius OSM `divIcon` + Tab Scan Kamera html5-qrcode + Kartu QR Saya), serta DailyGpsAttendanceTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ATT-TSK-02: jalankan audit PowerShell Design System, `php artisan test --filter=DailyGpsAttendanceTest`, full `php artisan test`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `student` & `teacher` pada `/attendance/daily` (desktop & mobile 390px): pastikan layout cepat di-tap tanpa overflow, Tab GPS menampilkan peta/status radius, Tab QR siap tanpa error console, dan role lain (`tu`/`treasurer`) ditolak 403. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(attendance): [ATT-TSK-02] implement server-side haversine gps and qr daily check-in`

---

### `ATT-TSK-03` — Halaman Riwayat Kehadiran Pribadi (`teacher` & `student`)
- **Branch:** `feature/att-tsk-03-my-history` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/attendance-geofencing/, docs/04-technology/design-system.md, dan ATT-TSK-03 di task-backlog.md. Buat MyAttendanceHistoryController, pages/Attendance/MyHistory.vue (4 KpiCard Hadir/Izin*/Sakit*/Alpha, filter bulan & status, DataTable + StatusBadge + AppPagination + EmptyState), dan MyHistoryTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ATT-TSK-03: jalankan audit Design System, `php artisan test --filter=MyHistoryTest`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `student` & `teacher` pada `/attendance/history` (desktop & 390px): uji filter status & bulan, pastikan data siswa lain tidak pernah bocor, serta uji EmptyState tampil saat filter nihil. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(attendance): [ATT-TSK-03] add personal attendance history page for teachers and students`

---

### `ATT-TSK-04` — Layanan Piket Guru: Scan QR Non-HP & Input Manual Surat Fisik*
- **Branch:** `feature/att-tsk-04-piket-qr-manual` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/attendance-geofencing/, docs/03-architecture/geofencing-and-scan-spec.md, dan ATT-TSK-04 di task-backlog.md. Implementasikan RecordManualPiketLeaveAction (DB::transaction + AuditLogger + cegah overwrite check-in/izin pada tanggal sama), PiketAttendanceController (validasi Scan QR siswa aktif mana pun pakai AcademicReadContract::findStudentByQrToken + anti-duplikasi ramah dengan alert/toast info bila sudah tercatat hari itu), pages/Attendance/PiketQr.vue (2 Tab: Scan QR Piket & Form Surat Fisik*), serta PiketAttendanceTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ATT-TSK-04: jalankan audit Design System, `php artisan test --filter=PiketAttendanceTest`, full `php artisan test`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `teacher` pada `/teacher/piket` (desktop & 390px): uji pindah Tab Scan QR Non-HP & Tab Input Manual Surat*, pastikan Toast & daftar hari ini muncul, dan pastikan role `student`/`tu` mendapat 403 di route piket ini. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(attendance): [ATT-TSK-04] add duty teacher qr scanner and physical leave letter input`

---

### `ATT-TSK-05` — Input Presensi Siswa Per Mata Pelajaran
- **Branch:** `feature/att-tsk-05-lesson-attendance` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/attendance-geofencing/, docs/04-technology/design-system.md, dan ATT-TSK-05 di task-backlog.md. Buat SaveLessonAttendanceAction (validasi kepemilikan jadwal guru), LessonAttendanceController (ambil sesi jadwal & siswa rombel via AcademicReadContract), pages/Attendance/LessonAttendance.vue (pilih sesi, Set Semua Hadir, tombol cepat Hadir/Izin*/Sakit*/Alpha, catatan per siswa & catatan materi opsional), serta LessonAttendanceTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ATT-TSK-05: jalankan audit Design System, `php artisan test --filter=LessonAttendanceTest`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `teacher` pada `/teacher/lesson-attendance` (desktop & 390px): pilih sesi mengajar, klik "Set Semua Hadir", ubah satu siswa ke Alpha, simpan & pastikan Toast sukses tanpa error console. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(attendance): [ATT-TSK-05] implement per-subject lesson attendance input`

---

### `ATT-TSK-06` — Rekap Terpisah (`Siswa` vs `Guru`), Koreksi TU & PDF/Excel
- **Branch:** `feature/att-tsk-06-recap-export` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/attendance-geofencing/, docs/04-technology/code-patterns.md (Section 2.F), dan ATT-TSK-06 di task-backlog.md. Implementasikan AttendanceRecapQueryService, CorrectAttendanceStatusAction (khusus TU + AuditLogger dalam DB::transaction), AttendanceRecapPdfExporter (dompdf), AttendanceRecapExcelExporter (maatwebsite/excel), AttendanceRecapController, AttendanceExportController, pages/Attendance/Recap.vue (Tab Siswa vs Tab Guru, Mode Harian vs Bulanan, Kebab ⋮ Detail Log & Koreksi TU, headmaster Read-Only), serta AttendanceRecapTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi ATT-TSK-06: jalankan audit Design System, `php artisan test --filter=AttendanceRecapTest`, seluruh test Modul Attendance, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `tu` pada `/recap/attendance`: uji ganti Tab Siswa vs Tab Guru, toggle Harian vs Bulanan, buka Detail Log & Koreksi Status TU, cek unduh PDF/Excel; lalu login sebagai `headmaster` memastikan tidak ada tombol koreksi (Read-Only) dan `PATCH` ditolak 403. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(attendance): [ATT-TSK-06] build separated student/teacher recap, tu correction, and pdf/excel export`

---

## Fase 3 — Modul `finance-management`

### `FIN-TSK-01` — Skema DB, Models & Enums Keuangan
- **Branch:** `feature/fin-tsk-01-schema-models` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/04-technology/database-standards.md, dan seluruh 6 berkas pada docs/06-modules/finance-management/. Kerjakan FIN-TSK-01: buat migrations fee_types, student_bills (dengan `UNIQUE (student_id, fee_type_id, period_label)` dan nominal `bigint unsigned`), dan bill_payments (`receipt_number` unique, `is_voided`), Models FeeType, StudentBill, BillPayment, Enums (BillingCycle, BillStatus), serta FinanceServiceProvider.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi FIN-TSK-01: jalankan `php artisan migrate:fresh`, cek tipe kolom nominal `bigint unsigned` dan unique index `student_bills`, uji enum `BillStatus::Unpaid/Partial/Paid` & `BillingCycle`, jalankan `php artisan test` & `./vendor/bin/pint --test`. Centang [x] FIN-TSK-01 & isi Evidence Register.
  ```
- **Commit Baku:** `feat(finance): [FIN-TSK-01] create finance migrations, models, and backed enums`

---

### `FIN-TSK-02` — Kelola Jenis Tagihan & Generate Tagihan Massal
- **Branch:** `feature/fin-tsk-02-fee-types-generate` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/finance-management/, docs/04-technology/design-system.md, dan FIN-TSK-02 di task-backlog.md. Buat UpsertFeeTypeAction, GenerateStudentBillsAction (baca siswa aktif lewat AcademicReadContract, DB::transaction + skip duplikasi periode), FeeTypeController, GenerateBillsController, types/modules/finance.ts, pages/Finance/FeeTypes.vue (split 7-5: daftar tarif Kebab ⋮ + form generate massal), serta GenerateBillsTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi FIN-TSK-02: jalankan audit Design System, `php artisan test --filter=GenerateBillsTest`, full `php artisan test`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `treasurer` pada `/treasurer/fee-types` (desktop & 390px): uji CRUD jenis tagihan, generate tagihan massal lalu generate ulang untuk periode sama memastikan duplikasi terlewati aman, dan pastikan non-`treasurer` ditolak 403. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(finance): [FIN-TSK-02] implement fee types crud and bulk bill generation via contract`

---

### `FIN-TSK-03` — Catat Bayar Tunai, Koreksi Audit Log & Kuitansi PDF
- **Branch:** `feature/fin-tsk-03-payments-receipt-audit` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/finance-management/, docs/02-domain/business-rules.md (`RULE-007`), docs/04-technology/design-system.md, dan FIN-TSK-03 di task-backlog.md. Implementasikan ReceiptNumberGenerator, RecordOrCorrectPaymentAction (DB::transaction + aturan nominal ketat Belum Lunas/Cicil/Lunas + void kuitansi + AuditLogger::record), ReceiptPdfExporter (dompdf), StudentBillController, BillReceiptController, pages/Finance/BillsPayments.vue (Kebab ⋮ Detail, Modal Bayar Pill Status + pratinjau saldo real-time, Riwayat Cicilan & Audit, Kuitansi PDF), serta PaymentAndCorrectionTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi FIN-TSK-03: jalankan audit Design System, `php artisan test --filter=PaymentAndCorrectionTest`, full `php artisan test`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `treasurer` pada `/treasurer/bills` (desktop & 390px): uji filter status/rombel, catat Cicil lalu Lunas, uji koreksi Lunas -> Cicil & cek riwayat audit log muncul, cek kuitansi PDF returns 200, dan validasi nominal salah ditolak 422. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(finance): [FIN-TSK-03] add manual cash payments, status correction audit log, and pdf receipts`

---

### `FIN-TSK-04` — Ekspor Rekap Tunggakan & Laporan Read-Only Kepala Sekolah
- **Branch:** `feature/fin-tsk-04-reports-headmaster` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/finance-management/, dan FIN-TSK-04 di task-backlog.md. Buat FinanceReportQueryService, ArrearsPdfExporter (dompdf), ArrearsExcelExporter (maatwebsite/excel), FinanceExportController, HeadmasterFinanceController, pages/Finance/HeadmasterReport.vue (4 KPI + rekap 8 rombel + Kebab ⋮ Detail Rombel Read-Only + cetak PDF), serta HeadmasterFinanceReportTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi FIN-TSK-04: jalankan audit Design System, `php artisan test --filter=HeadmasterFinanceReportTest`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `headmaster` pada `/headmaster/finance-report`: pastikan tampil mode Read-Only tanpa tombol edit/catat bayar, Detail Rombel & Laporan PDF berfungsi, dan uji ekspor PDF/Excel dari sisi Bendahara berjalan mulus. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(finance): [FIN-TSK-04] add arrears pdf/excel export and readonly headmaster report`

---

### `FIN-TSK-05` — Portal Tagihan Siswa & Isolasi Data Pribadi
- **Branch:** `feature/fin-tsk-05-student-portal` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/finance-management/, dan FIN-TSK-05 di task-backlog.md. Buat StudentBillPolicy (ketat scoping `$bill->student_id === $currentStudent->id`), StudentBillPortalController, pages/Finance/StudentPortal.vue (banner total tunggakan aktif, kartu rincian tagihan, modal Riwayat Cicilan & lihat Kuitansi PDF), serta StudentFinancePortalTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi FIN-TSK-05: jalankan audit Design System, `php artisan test --filter=StudentFinancePortalTest`, seluruh test Modul Finance, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `student` pada `/student/bills` (desktop & mobile 390px): pastikan banner tunggakan, riwayat cicilan, & kuitansi PDF miliknya tampil benar, lalu uji menembak ID kuitansi siswa lain diblokir 403. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(finance): [FIN-TSK-05] implement scoped student bill portal and receipt access`

---

## Fase 4 — Modul `public-website` & Dashboard 6 Peran

### `PUB-TSK-01` — Skema DB `public_posts`, Model & Enums Web Publik
- **Branch:** `feature/pub-tsk-01-schema-models` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/04-technology/database-standards.md, dan seluruh 6 berkas pada docs/06-modules/public-website/. Kerjakan PUB-TSK-01: buat migration `public_posts`, Model `PublicPost` (`SoftDeletes` + scope `published()`), Enums (`NewsCategory`, `PublishStatus`), dan `PublicWebsiteServiceProvider`.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi PUB-TSK-01: jalankan `php artisan migrate:fresh`, uji scope `published()` menyaring artikel `draft`, jalankan `php artisan test` & `./vendor/bin/pint --test`. Centang [x] PUB-TSK-01 & isi Evidence Register.
  ```
- **Commit Baku:** `feat(public): [PUB-TSK-01] create public_posts migration, model, and enums`

---

### `PUB-TSK-02` — CMS Tata Usaha: Berita, Foto Sampul & Profil Publik
- **Branch:** `feature/pub-tsk-02-tu-cms` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/public-website/, docs/04-technology/design-system.md, dan PUB-TSK-02 di task-backlog.md. Implementasikan UpsertPublicPostAction (upload cover lokal via LocalMediaStorageService / tema preset emerald/gold/blue), TogglePublicPostStatusAction, UpdatePublicProfileSettingsAction, TuPublicCmsController, TuPublicPostController, TuPublicProfileController, types/modules/public.ts, pages/Public/TuCms.vue (Tab Berita & Tab Profil/Visi/Misi/Kontak), serta TuPublicCmsTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi PUB-TSK-02: jalankan audit Design System, `php artisan test --filter=TuPublicCmsTest`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser sebagai `tu` pada `/tu/public-website` (desktop & 390px): uji buat artikel dengan tema preset/foto sampul, toggle Terbit ↔ Draft via kebab ⋮, hapus via ConfirmDialog, serta ubah Visi Misi & pastikan non-`tu` ditolak 403. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(public): [PUB-TSK-02] implement tu public website cms with local cover upload`

---

### `PUB-TSK-03` — Portal Website Publik `[Non-Login]` & Direktori GTK Sinkron
- **Branch:** `feature/pub-tsk-03-public-portal` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/06-modules/public-website/, docs/04-technology/design-system.md (aturan Leaflet divIcon & gambar fallback), dan PUB-TSK-03 di task-backlog.md. Buat PublicSiteQueryService (sinkron Direktori GTK via AcademicReadContract), Public{Home,Profile,Gtk,News,Map}Controller, dan 6 halaman Vue di resources/js/pages/Public/{Home,Profile,GtkDirectory,News,NewsDetail,Map}.vue memakai PublicLayout.vue (Leaflet OSM custom `divIcon` aman build Vite pada Peta Lokasi, artikel draft mengembalikan 404), serta PublicWebsiteTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi PUB-TSK-03: jalankan audit Design System, `php artisan test --filter=PublicWebsiteTest`, seluruh test Modul PublicWebsite, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser TANPA LOGIN (desktop & mobile 390px): buka `/`, `/profil`, `/direktori-gtk` (uji filter kategori GTK), `/berita` + detail artikel, `/peta` (cek peta Leaflet OSM merender), dan pastikan artikel `draft` membalas 404 serta tidak ada bocoran data siswa/keuangan. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(public): [PUB-TSK-03] build non-login public portal with readonly gtk directory and osm map`

---

### `PUB-TSK-04` — Dashboard KPI Data Riil untuk 6 Peran
- **Branch:** `feature/pub-tsk-04-role-dashboards` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/03-architecture/auth-and-rbac.md, docs/04-technology/design-system.md, dan PUB-TSK-04 di task-backlog.md. Buat DashboardQueryService (agregasi data nyata untuk admin, tu, headmaster, treasurer, teacher, student tanpa melanggar batas tulis antarmodul), DashboardController, dan pages/Dashboard/Index.vue (tampilan KPI & pintasan per role), serta RoleDashboardTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi PUB-TSK-04: jalankan audit Design System, `php artisan test --filter=RoleDashboardTest`, full `php artisan test`, `pint --test`, `vue-tsc --noEmit`, `npm run build`. Cek otomatis di browser untuk masing-masing dari 6 akun login (`admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student`) pada `/dashboard` (desktop & 390px): cek seluruh KPI, grafik tren mingguan/progres SPP, dan tombol pintasan terbuka normal tanpa query error atau console error. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `feat(core): [PUB-TSK-04] wire real aggregate kpis across all 6 role dashboards`

---

## Fase 5 — Seeder Skala Riil, Audit Regresi & Uji Produksi

### `REL-TSK-01` — Idempotent Seeder Skala Riil (`284` Siswa, `28` GTK, `8` Rombel)
- **Branch:** `feature/rel-tsk-01-real-scale-seeder` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/05-development/local-setup-and-https-guide.md (Section 5 distribusi 8 rombel), dan REL-TSK-01 di task-backlog.md. Buat CoreSeeder, AcademicRealScaleSeeder (`284` siswa sesuai kuota 8 rombel, `28` GTK, mapel, jadwal bebas bentrok), AttendanceSampleSeeder, FinanceSampleSeeder, PublicPostSeeder, DatabaseSeeder (idempoten dijalankan berkali-kali tanpa error), serta DatabaseSeederTest.php.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi REL-TSK-01: jalankan `php artisan migrate:fresh --seed` lalu `php artisan db:seed` kedua kalinya (harus idempoten), jalankan `php artisan test --filter=DatabaseSeederTest`, verifikasi jumlah tepat 284 siswa aktif, 28 GTK, 8 rombel, dan 6 role login. Cek otomatis di browser login pakai seluruh 7 akun sampel di `local-setup-and-https-guide.md` memastikan semua data skala penuh ter-paginate rapi (5/10/25). Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `chore(release): [REL-TSK-01] implement idempotent seeder for 284 students, 28 gtk, and 8 rombels`

---

### `REL-TSK-02` — Audit Regresi Penuh, Boundary Check & Quality Gate
- **Branch:** `feature/rel-tsk-02-regression-audit` (dari `dev`)
- **Prompt Kerjakan:**
  ```text
  Baca AGENTS.md, docs/05-development/verification-and-testing-guide.md, dan REL-TSK-02 di task-backlog.md. Lakukan audit menyeluruh seluruh codebase (app/Core, app/Modules, resources/js): bersihkan potensi write lintas modul, inline TypeScript interface, raw button, atau kode sementara, lalu verifikasi full test suite & production build.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Jalankan Quality Gate lengkap untuk REL-TSK-02: seluruh perintah PowerShell guardrail di verification-and-testing-guide.md Section 4 (harus 0 temuan), full `php artisan test`, `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, `npm run lint`, dan `npm run build`. Lakukan smoke-test browser menyeluruh di 6 dashboard internal + website publik (1440px & 390px) tanpa 1 pun console/server error. Centang [x] & isi Evidence Register.
  ```
- **Commit Baku:** `chore(release): [REL-TSK-02] verify full regression suite, module boundaries, and production build`

---

### `REL-TSK-03` — Kesiapan HTTPS & Checklist UAT Mitra
- **Branch:** `feature/rel-tsk-03-https-uat` (dari `dev`, lalu terakhir merge `dev` → `main`)
- **Prompt Kerjakan:**
  ```text
  Baca docs/05-development/local-setup-and-https-guide.md (Section 6 & 7) dan REL-TSK-03 di task-backlog.md. Siapkan checklist `.env.example` produksi (APP_TIMEZONE=Asia/Jakarta, storage symlink, konfigurasi trusted proxies untuk HTTPS tunnel/reverse proxy), dan lengkapi dokumen checklist skenario Black-Box UAT 7 aktor untuk uji coba di MA Al-Islamiyah Danawarih.
  ```
- **Prompt Verify & Cek Browser Otomatis:**
  ```text
  Verifikasi REL-TSK-03: pastikan `.env.example` dan config trusted proxies mendukung HTTPS (agar Geolocation GPS & kamera html5-qrcode di HP tidak diblokir), jalankan `php artisan test` & `npm run build`, uji akses lewat URL HTTPS lokal/tunnel serta verifikasi seluruh skenario UAT 7 aktor siap didemokan. Centang [x] REL-TSK-03 & lengkapi Evidence Register, lalu siapkan merge `dev` ke `main`.
  ```
- **Commit Baku:** `chore(release): [REL-TSK-03] finalize https deployment readiness and uat checklist` *(lalu merge `dev` → `main`: `chore(release): release v1.0.0 ready for mitra uat`)*.
