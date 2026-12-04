# Domain Model: Manajemen Presensi & Geofencing (`attendance-geofencing`)

## Metadata

- **Document Title**: Domain Model — Manajemen Presensi & Geofencing
- **Document ID**: `mod-attendance-domain`
- **Archetype**: `Domain`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `attendance-geofencing`
- **Last Updated**: `2026-12-04`

---

## 1. Entitas & Batasan Data

1. **`DailyAttendance` (`daily_attendances`)**:
   - Merepresentasikan 1 event presensi harian (`check_in` atau `check_out`) per pengguna per tanggal.
   - Menyimpan: `academic_year_id`, `user_id`, `subject_type` (`student` | `teacher`), `subject_id` (`student.id` | `staff_member.id`), `attendance_date`, `type` (`check_in` | `check_out`), `method` (`mobile_gps` | `qr_piket` | `manual_piket`), `status` (`present` | `late` | `excused` | `sick` | `absent`), `captured_at`, `late_minutes`, `latitude`, `longitude`, `distance_meters`, `accuracy_meters`, `note`, `recorded_by`.
   - Indeks Unik Kunci Anti-Duplikasi: **`UNIQUE (user_id, attendance_date, type)`**.
2. **`LessonAttendance` (`lesson_attendances`)**:
   - Merepresentasikan kehadiran siswa pada sesi pertemuan mata pelajaran tertentu.
   - Menyimpan: `academic_year_id`, `schedule_id`, `attendance_date`, `student_id`, `status` (`present` | `excused` | `sick` | `absent`), `note`, `session_topic_note` *(catatan materi opsional per sesi)*, `recorded_by`.
   - Indeks Unik: **`UNIQUE (schedule_id, attendance_date, student_id)`**.

---

## 2. PHP Backed Enums

```php
enum DailyAttendanceType: string
{
    case CheckIn = 'check_in';
    case CheckOut = 'check_out';
}

enum CaptureMethod: string
{
    case MobileGps = 'mobile_gps';
    case QrPiket = 'qr_piket';
    case ManualPiket = 'manual_piket';
}

enum AttendanceStatus: string
{
    case Present = 'present';
    case Late = 'late';
    case Excused = 'excused'; // Izin* (Surat Fisik)
    case Sick = 'sick';       // Sakit* (Surat Fisik)
    case Absent = 'absent';   // Alpha

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Late => 'Terlambat',
            self::Excused => 'Izin*',
            self::Sick => 'Sakit*',
            self::Absent => 'Alpha',
        };
    }
}
```

---

## 3. Aturan Domain & Keamanan Data

1. **Validasi Jam & Keterlambatan (`Asia/Jakarta`)**:
   - `check_in` setelah jam `check_in_time` (default `07:00`) tetap tercatat, namun `status = late` dan `late_minutes` dihitung otomatis.
   - `check_out` sebelum jam `check_out_time` (default `14:00`) ditolak **`HTTP 422`** dengan pesan *"Presensi pulang baru dibuka mulai pukul {check_out_time} WIB"*. Saat demo/UAT di pagi hari, `admin` dapat menyesuaikan sementara `check_out_time` melalui `/admin/settings` (dan pengujian Pest memakai `Carbon::setTestNow()`).
2. **Blocking Izin/Sakit vs Check-In**: Bila pengguna sudah berstatus `Excused` (`Izin*`) atau `Sick` (`Sakit*`) pada tanggal berjalan, sistem menolak absensi masuk/pulang pada tanggal tersebut.
3. **Referensi Lintas Modul**: `schedule_id`, `student_id`, `staff_id`, dan `qr_token` divalidasi melalui **`AcademicReadContract`**, tanpa mengubah tabel milik `academic-management`.
4. **Audit Trail Koreksi**: Perubahan status melalui *Koreksi Status TU* atau *Input Manual Surat Fisik* Piket wajib mencatat nilai sebelum & sesudah pada `audit_logs` di dalam `DB::transaction()`.
