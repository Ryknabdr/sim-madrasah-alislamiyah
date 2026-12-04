# Database Standards & Conventions

## Metadata

- **Document Title**: Database Standards & Conventions
- **Document ID**: `tech-database-standards`
- **Archetype**: `Standard`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Database Migrations, Eloquent Models, Seeders`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menetapkan standar skema basis data **Single Relational Schema** (MySQL 8.0+ / MariaDB 10.6+) agar seluruh tabel milik **Shared Core** dan **4 Modul Bisnis** terintegrasi bersih, konsisten, dan aman terhadap duplikasi serta race condition.

---

## 2. Konvensi Penamaan & Tipe Data

1. **Nama Tabel**: `snake_case` jamak berbahasa Inggris (`users`, `school_settings`, `audit_logs`, `academic_years`, `rombels`, `subjects`, `staff_members`, `students`, `schedules`, `daily_attendances`, `lesson_attendances`, `fee_types`, `student_bills`, `bill_payments`, `public_posts`).
2. **Primary Key**: `id` (`bigIncrements` / `bigint unsigned`). Untuk token QR siswa yang dipindai kamera, tambahkan kolom unik `qr_token` (`varchar(32) unique`, contoh format `QR-26-001` atau token acak terverifikasi).
3. **Foreign Key**: Format `{singular_table}_id` menggunakan `constrained()->restrictOnDelete()` pada data referensi historis agar penghapusan master tidak merusak histori presensi maupun kuitansi keuangan.
4. **Enum & Status**: Simpan status pada database sebagai `string` (`varchar(32)`) bernilai **`snake_case`**, lalu cast ke **PHP Backed Enum (`PascalCase` cases, `snake_case` values)**:
   - Contoh Status Siswa: `active`, `graduated`, `mutated`, `inactive`
   - Contoh Status GTK: `active`, `on_leave`, `mutated`, `inactive`
   - Contoh Mode Presensi Siswa: `mobile_gps`, `qr_piket`
   - Contoh Tipe & Metode Presensi Harian: `type` (`check_in`, `check_out`), `method` (`mobile_gps`, `qr_piket`, `manual_piket`), `status` (`present`, `late`, `excused`, `sick`, `absent`)
   - Contoh Status Tagihan: `unpaid` (`Belum Lunas`), `partial` (`Cicil`), `paid` (`Lunas`)
   - Contoh Status Berita Publik: `published` (`Terbit`), `draft` (`Draft`)
5. **Nominal Uang**: Disimpan sebagai **`bigint unsigned` (Rupiah bulat)** — dilarang memakai `float`/`double` untuk mencegah galat pembulatan aritmatika.
6. **Koordinat GPS & Jarak**:
   - `latitude` / `longitude`: `decimal(10, 7)`
   - `distance_meters` / `accuracy_meters` / `radius_meters`: `integer unsigned`
7. **Zona Waktu (*Timezone*)**: Seluruh aplikasi menggunakan **`Asia/Jakarta` (WIB)**.

---

## 3. Aturan Integritas & Indeks Wajib

1. **Anti-Duplikasi Presensi Harian (`RULE-005`)**:
   - Tabel `daily_attendances` **wajib** memiliki indeks komposit unik:
     **`UNIQUE (user_id, attendance_date, type)`** *(di mana `type` bernilai `check_in` atau `check_out`)*.
   - Menjamin satu pengguna pada tanggal dan jenis yang sama mustahil mencatat presensi ganda meski tombol ditekan berulang atau terjadi tabrakan GPS vs Scan QR Piket.
2. **Anti-Bentrok Jadwal Pelajaran (`RULE-002`)**:
   - Validasi service + indeks pendukung pada `schedules`: `(academic_year_id, day_of_week, lesson_slot, teacher_id)` dan `(academic_year_id, day_of_week, lesson_slot, rombel_id)` mencegah guru atau rombel ganda pada hari dan jam sama.
3. **Anti-Duplikasi Presensi Mapel & Tagihan Keuangan**:
   - `lesson_attendances`: `UNIQUE (schedule_id, attendance_date, student_id)`.
   - `student_bills`: `UNIQUE (student_id, fee_type_id, period_label)`.
4. **Soft Deletes**: Diterapkan pada master entitas penting (`students`, `staff_members`, `rombels`, `subjects`, `fee_types`, `public_posts`) demi menjaga referensi laporan lama.
5. **Transaction Wrapping (`ACID`)**:
   - Generate tagihan massal, pencatatan pembayaran (`Cicil`/`Lunas`), koreksi status pembayaran + reset kuitansi + tulis `audit_logs`, dan aktivasi `AcademicYear` **wajib** dijalankan di dalam `DB::transaction()`.
6. **Strict Module Write Boundary**: Tidak boleh membuat Foreign Key write atau mutasi Eloquent lintas modul yang melanggar aturan isolasi modul (gunakan ID referensi + kontrak baca `AcademicReadContract`).

---

## 4. Global ERD Overview (16 Tabel Core & 4 Modul Bisnis)

Selain tabel bawaan `spatie/laravel-permission` (`roles`, `permissions`, `model_has_roles`, `role_has_permissions`), sistem terdiri atas **16 tabel utama** dengan batasan modul yang tegas:

```mermaid
erDiagram
    users ||--o{ password_reset_requests : "submits"
    users ||--o{ audit_logs : "records"
    users ||--o{ school_settings : "updates"
    users ||--o| staff_members : "links GTK"
    users ||--o| students : "links student"
    users ||--o{ public_posts : "authors"

    academic_years ||--o{ schedules : "active period"
    rombels ||--o{ students : "enrolls"
    staff_members ||--o{ rombels : "wali kelas"
    rombels ||--o{ schedules : "class slot"
    subjects ||--o{ schedules : "subject slot"
    staff_members ||--o{ schedules : "teaches"

    users ||--o{ daily_attendances : "unique user date type"
    schedules ||--o{ lesson_attendances : "session"
    students ||--o{ lesson_attendances : "session status"

    fee_types ||--o{ student_bills : "tarif"
    students ||--o{ student_bills : "billed via contract"
    student_bills ||--o{ bill_payments : "installment receipt"
```

| Domain / Layer | Daftar Tabel Resmi |
| :--- | :--- |
| **Shared Core (`app/Core/`)** | `users`, `password_reset_requests`, `school_settings`, `audit_logs` *(+ tabel Spatie RBAC)* |
| **1. `academic-management`** | `academic_years`, `subjects`, `staff_members`, `rombels`, `students`, `schedules` |
| **2. `attendance-geofencing`** | `daily_attendances`, `lesson_attendances` |
| **3. `finance-management`** | `fee_types`, `student_bills`, `bill_payments` |
| **4. `public-website`** | `public_posts` |

---

## 5. Lingkungan Pengujian Pest (`SQLite :memory:`) vs MySQL Dev/UAT

- **Pengujian Otomatis (`php artisan test`)**: Menggunakan `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:` pada `phpunit.xml` agar seluruh Pest Feature Tests berjalan cepat, deterministik, dan tidak mengganggu data MySQL lokal (`sim_madrasah`).
- **Aturan Portabilitas Migration**: Karena test suite berjalan di SQLite sementara development/produksi memakai MySQL 8.0+/MariaDB 10.6+, seluruh file `database/migrations/*.php` dan Query Builder **wajib memakai API Schema/Eloquent standar Laravel** dan **dilarang menulis sintaks raw SQL khusus MySQL** (misal `ALTER TABLE ... MODIFY ENUM` atau fungsi tanggal spesifik MySQL di dalam migration/query inti tanpa jalur kompatibel).
