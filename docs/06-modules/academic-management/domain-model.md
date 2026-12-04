# Domain Model: Manajemen Akademik Dasar (`academic-management`)

## Metadata

- **Document Title**: Domain Model — Manajemen Akademik Dasar
- **Document ID**: `mod-academic-domain`
- **Archetype**: `Domain`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `academic-management`
- **Last Updated**: `2026-12-04`

---

## 1. Entitas & Hubungan Utama

```text
AcademicYear (1 Active) ──< Schedule >── Rombel (8) ──< Student (284)
                               │            │ (wali_staff_id)
                               ├── Subject  └── StaffMember / GTK (28)
                               └── teacher_id ───────────┘
```

1. **`AcademicYear`**: `name` (`2026/2027`), `semester` (`ganjil|genap`), `is_active`.
2. **`Rombel`**: `name` (`X-A`, `XI-IPA`, dst.), `level` (`X|XI|XII`), `wali_staff_id` (FK `staff_members`).
3. **`Subject`**: `code` unik (`ARB-01`), `name`, `group` (`umum|agama|peminatan`).
4. **`StaffMember` (GTK)**: `user_id` (nullable FK `users`), `nip` unik, `name`, `role_title` (`Kepala Madrasah|Guru Mapel|Tata Usaha|Bendahara`), `main_subject`, `status`, `show_on_public`.
5. **`Student`**: `user_id` (nullable FK `users`), `nisn` unik, `name`, `gender` (`L|P`), `rombel_id` (FK `rombels`), `parent_name`, `attendance_mode` (`mobile_gps|qr_piket`), `qr_token` unik (`QR-26-XXX`), `status`.
6. **`Schedule`**: `academic_year_id`, `day_of_week` (`senin..sabtu`), `lesson_slot` (`07:30 - 09:00`, `09:15 - 10:45`, `11:00 - 12:30`, `13:00 - 14:00`), `rombel_id`, `subject_id`, `teacher_id` (FK `staff_members`).

---

## 2. PHP Backed Enums

```php
enum AcademicStatus: string
{
    case Active = 'active';
    case Graduated = 'graduated';
    case Mutated = 'mutated';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Graduated => 'Lulus',
            self::Mutated => 'Mutasi',
            self::Inactive => 'Nonaktif',
        };
    }
}

enum StaffStatus: string
{
    case Active = 'active';
    case OnLeave = 'on_leave';
    case Mutated = 'mutated';
    case Inactive = 'inactive';
}

enum AttendanceMode: string
{
    case MobileGps = 'mobile_gps';
    case QrPiket = 'qr_piket';
}

enum SubjectGroup: string
{
    case Umum = 'umum';
    case Agama = 'agama';
    case Peminatan = 'peminatan';
}

enum SemesterType: string
{
    case Ganjil = 'ganjil';
    case Genap = 'genap';
}
```

---

## 3. Invarian Domain Modul

1. **Tepat Satu Periode Aktif (`RULE-001`)**: `ActivateAcademicYearAction` menonaktifkan periode lain sebelum mengaktifkan satu baris di dalam `DB::transaction()`.
2. **Bebas Bentrok Jadwal (`RULE-002`)**: Tidak boleh ada dua `Schedule` pada `(academic_year_id, day_of_week, lesson_slot)` yang sama dengan `teacher_id` sama atau `rombel_id` sama (kecuali saat memperbarui record jadwal dirinya sendiri).
3. **Token QR Unik**: Setiap `Student` selalu memiliki `qr_token` unik yang tidak boleh kosong; reset token langsung mengganti token lama sehingga kartu lama otomatis tidak berlaku.
4. **Pembaruan Status Nonaktif Menyinkron Akses Login**: Jika status siswa menjadi `Graduated`/`Mutated`/`Inactive` atau GTK menjadi `Inactive`, akun `user` terkait tidak diizinkan login.
