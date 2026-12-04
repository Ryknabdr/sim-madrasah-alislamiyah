# Implementation Specification: Manajemen Akademik Dasar (`academic-management`)

## Metadata

- **Document Title**: Implementation Spec — Manajemen Akademik Dasar
- **Document ID**: `mod-academic-impl`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `academic-management`
- **Last Updated**: `2026-12-04`

---

## 1. Database Schema Design

### `academic_years`
- `id` (PK), `name` (`varchar(20)` mis. `2026/2027`), `semester` (`varchar(16)`: `ganjil`/`genap`), `is_active` (`boolean default false`), `timestamps`
- Unique: `(name, semester)`

### `subjects`
- `id` (PK), `code` (`varchar(20)` unique), `name` (`varchar(120)`), `group` (`varchar(20)`: `umum`/`agama`/`peminatan`), `softDeletes`, `timestamps`

### `staff_members`
- `id` (PK), `user_id` (`nullable FK users.id`), `nip` (`varchar(30)` unique), `name` (`varchar(150)`), `role_title` (`varchar(80)`), `main_subject` (`varchar(120)` nullable), `status` (`varchar(20) default 'active'`), `show_on_public` (`boolean default true`), `softDeletes`, `timestamps`

### `rombels`
- `id` (PK), `name` (`varchar(40)` unique, mis. `X-A`), `level` (`varchar(10)`: `X`/`XI`/`XII`), `wali_staff_id` (`nullable FK staff_members.id`), `softDeletes`, `timestamps`

### `students`
- `id` (PK), `user_id` (`nullable FK users.id`), `nisn` (`varchar(20)` unique), `name` (`varchar(150)`), `gender` (`char(1)`: `L`/`P`), `rombel_id` (`FK rombels.id restrictOnDelete`), `parent_name` (`varchar(150)`), `attendance_mode` (`varchar(20) default 'mobile_gps'`), `qr_token` (`varchar(32)` unique), `status` (`varchar(20) default 'active'`), `softDeletes`, `timestamps`
- Index: `(rombel_id, status)`

### `schedules`
- `id` (PK), `academic_year_id` (`FK academic_years.id restrictOnDelete`), `day_of_week` (`varchar(16)`), `lesson_slot` (`varchar(32)`), `rombel_id` (`FK rombels.id restrictOnDelete`), `subject_id` (`FK subjects.id restrictOnDelete`), `teacher_id` (`FK staff_members.id restrictOnDelete`), `timestamps`
- Unique Indexes:
  - `(academic_year_id, day_of_week, lesson_slot, teacher_id)`
  - `(academic_year_id, day_of_week, lesson_slot, rombel_id)`

---

## 2. Read-Only Cross-Module Contract (`AcademicReadContract`)

Ditempatkan pada `app/Modules/Academic/Contracts/AcademicReadContract.php` dan diimplementasikan oleh `AcademicReadService`:

```php
interface AcademicReadContract
{
    public function getActiveAcademicYear(): ?AcademicYearSummary;
    /** @return Collection<int, StudentSummary> */
    public function getActiveStudents(?int $rombelId = null): Collection;
    public function findStudentByQrToken(string $qrToken): ?StudentSummary;
    public function findStudentByUserId(int $userId): ?StudentSummary;
    public function findStaffByUserId(int $userId): ?StaffSummary;
    /** @return Collection<int, RombelSummary> */
    public function getAllRombelsWithCounts(): Collection;
    /** @return Collection<int, ScheduleSummary> */
    public function getSchedulesForTeacher(int $staffMemberId, int $academicYearId): Collection;
    /** @return Collection<int, ScheduleSummary> */
    public function getSchedulesForRombel(int $rombelId, int $academicYearId): Collection;
    /** @return Collection<int, PublicGtkSummary> */
    public function getPublicGtkDirectory(): Collection;
}
```

### Kontrak Properti Minimal Read-Only DTO (`ACD-TSK-07`)
- `AcademicYearSummary`: `int $id`, `string $name`, `string $semester`, `bool $isActive`
- `StudentSummary`: `int $id`, `int $userId`, `string $nisn`, `string $name`, `string $gender`, `int $rombelId`, `string $rombelName`, `string $attendanceMode`, `string $qrToken`, `string $status`
- `StaffSummary`: `int $id`, `?int $userId`, `string $nip`, `string $name`, `string $roleTitle`, `?string $mainSubject`, `string $status`, `bool $showOnPublic`
- `RombelSummary`: `int $id`, `string $name`, `string $level`, `?string $waliName`, `int $activeStudentCount`
- `ScheduleSummary`: `int $id`, `int $academicYearId`, `string $dayOfWeek`, `string $lessonSlot`, `int $rombelId`, `string $rombelName`, `int $subjectId`, `string $subjectName`, `int $teacherId`, `string $teacherName`
- `PublicGtkSummary`: `string $name`, `string $roleTitle`, `?string $mainSubject`, `string $initials` *(tanpa NIP sensitif maupun data pribadi akun)*

---

## 3. Core Actions & Domain Services

- `ActivateAcademicYearAction`: menonaktifkan tahun aktif lain dan mengaktifkan periode terpilih dalam `DB::transaction()`.
- `UpsertStudentAction` & `UpsertStaffAction`: generate `qr_token` otomatis saat buat siswa baru + sinkron akun `users` (`username` diset ke `NISN` / `NIP`, dan `users.is_active` diset `false` bila status `Graduated`/`Mutated`/`Inactive`).
- `PreviewSpreadsheetImportService` & `ImportAcademicSpreadsheetAction`: validasi kolom template `.xlsx`/`.csv`, pisahkan baris valid vs duplikat, simpan dalam transaksi.
- `ScheduleConflictCheckerService`: mengecek bentrok guru maupun rombel dan melempar `ValidationException` (`HTTP 422`) beserta pesan detail kelas/mapel yang bertabrakan.
- `RegenerateStudentQrAction` & `QrPdfGeneratorService`: reset token (`chillerlan/php-qrcode`) & render Kartu QR PDF A4 (`barryvdh/laravel-dompdf`).

---

## 4. Routes & Halaman Vue (`resources/js/pages/Academic/`)

| Route | Controller | Halaman Vue |
| :--- | :--- | :--- |
| `GET /tu/academic/master-data` | `MasterDataController@index` | `Academic/MasterData.vue` (5 tab: Siswa, GTK, Rombel, Mapel, Tahun Ajaran + Modal Import + Kebab Menu + Detail) |
| `POST/PUT/DELETE /tu/students/...`, `/tu/gtk/...`, `/tu/rombels/...`, `/tu/subjects/...`, `/tu/academic-years/{id}/activate` | `StudentController`, `StaffController`, `RombelController`, `SubjectController`, `AcademicYearController` | Mutasi dari `Academic/MasterData.vue` |
| `POST /tu/import/preview` & `/tu/import/execute` | `AcademicImportController` | Modal Import pada `Academic/MasterData.vue` |
| `GET/POST/PUT/DELETE /tu/schedules/...` | `ScheduleController` | `Academic/Schedules.vue` (Tabel + Matriks Mingguan + Modal Cek Bentrok) |
| `GET /tu/qr-cards`, `POST /tu/qr-cards/regenerate`, `GET /tu/qr-cards/pdf` | `QrCardController` | `Academic/QrCards.vue` (Grid Kartu QR + Print Satuan/Massal A4 PDF) |
| `GET /teacher/schedule` & `GET /student/schedule` | `MyScheduleController` | `Academic/MySchedule.vue` (Per Hari & Matriks Mingguan) |
