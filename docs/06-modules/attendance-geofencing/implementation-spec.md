# Implementation Specification: Manajemen Presensi & Geofencing (`attendance-geofencing`)

## Metadata

- **Document Title**: Implementation Spec — Manajemen Presensi & Geofencing
- **Document ID**: `mod-attendance-impl`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `attendance-geofencing`
- **Last Updated**: `2026-12-04`

---

## 1. Database Schema Design

### `daily_attendances`
- `id` (PK)
- `academic_year_id` (`unsignedBigInteger` ref `academic_years.id`)
- `user_id` (`FK users.id restrictOnDelete`)
- `subject_type` (`varchar(16)`: `'student'` | `'teacher'`)
- `subject_id` (`unsignedBigInteger`: ID pada `students` atau `staff_members`)
- `attendance_date` (`date`)
- `type` (`varchar(16)`: `'check_in'` | `'check_out'`)
- `method` (`varchar(24)`: `'mobile_gps'` | `'qr_piket'` | `'manual_piket'`)
- `status` (`varchar(20)`: `'present'` | `'late'` | `'excused'` | `'sick'` | `'absent'`)
- `captured_at` (`timestamp`)
- `late_minutes` (`unsignedSmallInteger default 0`)
- `latitude` (`decimal(10, 7) nullable`), `longitude` (`decimal(10, 7) nullable`)
- `distance_meters` (`unsignedInteger nullable`), `accuracy_meters` (`unsignedInteger nullable`)
- `recorded_by` (`nullable FK users.id`), `note` (`text nullable`)
- `timestamps`
- **Unique Index (Anti-Absen Ganda)**: **`UNIQUE (user_id, attendance_date, type)`**
- **Query Index (Rekap Terpisah)**: `INDEX (academic_year_id, subject_type, attendance_date)`

### `lesson_attendances`
- `id` (PK)
- `academic_year_id` (`unsignedBigInteger`)
- `schedule_id` (`unsignedBigInteger` ref `schedules.id`)
- `attendance_date` (`date`)
- `student_id` (`unsignedBigInteger` ref `students.id`)
- `status` (`varchar(20)`: `'present'` | `'excused'` | `'sick'` | `'absent'`)
- `note` (`varchar(255) nullable`)
- `session_topic_note` (`text nullable`)
- `recorded_by` (`FK users.id`)
- `timestamps`
- **Unique Index**: **`UNIQUE (schedule_id, attendance_date, student_id)`**

---

## 2. Core Actions, Services & Exporters

- `GeofenceDistanceCalculator::haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): int`
- `SubmitDailyGpsAttendanceAction`: cek `AcademicYear`; bila `(user_id, today, type)` sudah tercatat atau berstatus `Izin*`/`Sakit*`, kembalikan status `alreadyRecorded = true` beserta record eksisting (Controller membalas redirect `flash.info` *"Anda sudah tercatat presensi hari ini..."* tanpa menambah baris DB dan tanpa error `422`); bila belum tercatat, cek radius `<= 100 m`, akurasi `<= 50 m`, & aturan jam pulang (lempar `ValidationException` `HTTP 422` jika melanggar), hitung `late_minutes` vs `settings.check_in_time`, lalu simpan.
- `ScanQrAttendanceAction`: menangani scan Piket (`/teacher/piket/scan`, `teacher` memindai `qr_token` siswa aktif mana pun via `AcademicReadContract::findStudentByQrToken` tanpa dibatasi `attendance_mode`) serta Tab QR Mandiri (`/attendance/daily/qr`): untuk `student` hanya menerima `qr_token` miliknya sendiri (menolak `422` jika memindai kartu siswa lain) atau `school_settings.gate_qr_token`; untuk `teacher` menerima `school_settings.gate_qr_token` (atau `GTK-{nip}`). Bila sudah tercatat pada hari & sesi yang sama, kembalikan `alreadyRecorded = true` (`flash.info` / alert informatif tanpa insert ganda); jika belum tercatat, simpan `qr_piket`.
- `RecordManualPiketLeaveAction`: simpan/perbarui `Izin*`/`Sakit*` surat fisik + tulis `AuditLogger::record()` dalam `DB::transaction()`.
- `SaveLessonAttendanceAction`: validasi guru pemilik jadwal -> upsert bulk `lesson_attendances` dalam `DB::transaction()`.
- `CorrectAttendanceStatusAction`: khusus `tu`, memperbarui status + catatan + menulis `AuditLogger::record()`.
- `AttendanceRecapQueryService` + `AttendanceRecapPdfExporter` (`dompdf`) + `AttendanceRecapExcelExporter` (`maatwebsite/excel`).

---

## 3. Routes & Halaman Vue (`resources/js/pages/Attendance/`)

| Route | Controller | Halaman Vue |
| :--- | :--- | :--- |
| `GET /attendance/daily` | `DailyAttendanceController@index` | `Attendance/DailyCheckIn.vue` (Alert Info Sudah Absen + Tab GPS Haversine + Peta Radius vs Tab Scan Kartu QR) |
| `POST /attendance/daily/gps` & `/daily/qr` | `DailyAttendanceController@storeGps`, `storeQr` | Submit dari `DailyCheckIn.vue` |
| `GET /attendance/history` | `MyAttendanceHistoryController` | `Attendance/MyHistory.vue` (KPI + Filter Bulan/Status + Tabel Log) |
| `GET /teacher/piket`, `POST /teacher/piket/scan`, `POST /teacher/piket/manual` | `PiketAttendanceController` | `Attendance/PiketQr.vue` (Tab Scan QR Non-HP + Tab Input Manual Surat*) |
| `GET /teacher/lesson-attendance`, `POST /teacher/lesson-attendance` | `LessonAttendanceController` | `Attendance/LessonAttendance.vue` (Pilih Sesi + Set Semua Hadir + Catatan) |
| `GET /recap/attendance`, `PATCH /recap/attendance/{id}/correct` | `AttendanceRecapController` | `Attendance/Recap.vue` (Tab Siswa vs Tab Guru, Mode Harian vs Bulanan, Detail + Koreksi TU) |
| `GET /recap/attendance/export/pdf` & `/export/excel` | `AttendanceExportController` | Unduhan PDF & `.xlsx` terpisah Siswa/Guru |
