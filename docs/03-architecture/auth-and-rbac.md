# Authentication & RBAC Architecture

## Metadata

- **Document Title**: Authentication & RBAC Architecture
- **Document ID**: `arch-auth-rbac`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Authentication, Role Management, Policy Enforcement (Shared Core)`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menetapkan arsitektur autentikasi, manajemen akun terpusat (`Shared Core: auth-rbac`), dan kontrol akses berbasis 6 peran internal (`spatie/laravel-permission`) plus akses publik non-login untuk **MA Al-Islamiyah Danawarih**.

---

## 2. Strategi Akun & Autentikasi

Seluruh pengguna internal menggunakan tabel `users` tunggal yang dipautkan ke profil `staff_members` (untuk GTK/Admin/TU/Kepsek/Bendahara/Guru) atau `students` (untuk Siswa):

| Kategori Pengguna | Pengenal Login (*Identifier*) | Sumber Pembuatan Akun | Status Akses |
| :--- | :--- | :--- | :--- |
| **Admin / TU / Kepsek / Bendahara / Guru** | `email`, `username`, atau `NIP` | Didaftarkan `admin` pada menu Manajemen Akun RBAC atau dipautkan dari GTK | Aktif selama status user & GTK `active` |
| **Siswa / Wali Murid** | `email`, `username`, atau `NISN` | Dibuat/diaktifkan via input siswa atau Import Excel/CSV di `academic-management` | Aktif selama status user & siswa `active` (ditolak login jika `graduated`/`mutated`/`inactive`) |
| **Pengunjung Publik** | *(Tidak butuh login)* | Akses bebas `public-website` (`GET /`, `/profil`, `/direktori-gtk`, `/berita`, `/peta`) | Hanya baca konten `Terbit` & data publik |

### Strategi Identifier Login (`email / username / NIP / NISN`) Tanpa Melanggar Batas Modul
- **Konvensi Sinkronisasi `users.username`**: Saat akun GTK dibuat/diimpor (`ACD-TSK-03`, `ACD-TSK-04`, `REL-TSK-01`), kolom `users.username` otomatis diisi dengan **`NIP`** (bila belum diisi username kustom); saat akun Siswa dibuat/diimpor, `users.username` diisi dengan **`NISN`**.
- **Dampaknya pada `CORE-TSK-02`**: `LoginController` pada Shared Core **cukup mencocokkan input identifier terhadap `users.email` ATAU `users.username`** serta memeriksa `users.is_active === true`. Dengan cara ini, fitur login aman dikerjakan pada Fase 0 sebelum tabel `staff_members` & `students` dibuat (`ACD-TSK-01`), tanpa pernah melanggar batas modul.
- **Sinkronisasi Status Nonaktif**: Bila status `Student` diubah menjadi `graduated`/`mutated`/`inactive` atau `StaffMember` menjadi `inactive` di modul Akademik, `UpsertStudentAction`/`UpsertStaffAction` otomatis mengubah `users.is_active = false` pada akun terkait dalam `DB::transaction()`.

### Keamanan Autentikasi & Bantuan Lupa Sandi
- Hashing password standar Laravel (`bcrypt` / `argon2id`) dan proteksi *rate limiting* pada route `POST /login`.
- **Kebijakan Reset Sandi Madrasah**: Tidak mengandalkan SMTP/email otomatis berbayar. Pengguna dapat mengirim permintaan bantuan lupa kata sandi via modal (`password_reset_requests` atau catatan ke Admin/TU), lalu **Admin** melakukan reset kata sandi sementara via Manajemen Akun RBAC (tercatat ke `audit_logs`).
- Pengguna wajib dapat memperbarui informasi kontak dan mengganti kata sandi sendiri melalui halaman `/profile`.

---

## 3. Model RBAC (6 Role Baku + `spatie/laravel-permission`)

1. **Daftar Role Resmi**:
   - `admin`
   - `tu`
   - `headmaster`
   - `treasurer`
   - `teacher`
   - `student`
2. **Konvensi Permission Granular (`{module}.{resource}.{action}`)**:
   - `core.users.manage`, `core.settings.manage`, `core.profile.update`
   - `academic.master.manage`, `academic.schedule.manage`, `academic.schedule.view`, `academic.qr.manage`
   - `attendance.daily.submit`, `attendance.piket.scan`, `attendance.piket.manual_leave`, `attendance.lesson.submit`, `attendance.history.view`, `attendance.recap.view`, `attendance.recap.correct`, `attendance.recap.export`
   - `finance.fee_type.manage`, `finance.bill.generate`, `finance.payment.record`, `finance.payment.correct`, `finance.report.view`, `finance.report.export`, `finance.portal.view`
   - `public.cms.manage`
3. **Penegakan Dual-Layer & Halaman `HTTP 403 Forbidden`**:
   - **Backend (`Source of Truth`)**: Setiap route group dilindungi middleware `auth`, `active_user`, dan `role` / `permission`. Percobaan akses lintas peran (misal `student` mengakses `/treasurer/...` atau `headmaster` mencoba `POST` koreksi) wajib mengembalikan **`HTTP 403 Forbidden`** (dirender rapi via halaman `Auth/Forbidden.vue`).
   - **Frontend (`UI Presentation`)**: Inertia shared props mengirim `auth.user`, `auth.role`, dan `auth.permissions` agar sidebar & tombol aksi yang tidak berhak tidak ditampilkan.

---

## 4. Scoped Authorization Rules

| Role | Batasan Lingkup Data Wajib di Backend |
| :--- | :--- |
| `admin` | Hanya mengelola akun/RBAC dan konfigurasi madrasah + geofencing. Tidak bertugas memanipulasi pembayaran SPP atau nilai presensi harian siswa. |
| `tu` | Penuh pada `academic-management`, Rekap & Koreksi Presensi (`attendance-geofencing`), dan CMS `public-website`. Tidak mencatat transaksi pembayaran SPP. |
| `headmaster` | Murni **Read-Only** pada Rekap Presensi (Siswa & Guru terpisah) dan Laporan Keuangan/Tunggakan per Rombel + ekspor laporan. |
| `treasurer` | Penuh pada `finance-management`. Tidak mengedit jadwal, data induk siswa, maupun presensi. |
| `teacher` | Presensi harian pribadi, Scan QR Piket & Input Surat Fisik*, Presensi Mapel untuk kelas terjadwal, Riwayat pribadi, serta Jadwal Mengajar pribadi. |
| `student` | Hanya melihat Jadwal Pelajaran **rombelnya sendiri**, Presensi & Riwayat **miliknya sendiri**, dan Tagihan SPP **miliknya sendiri** (Policy `StudentScopePolicy` memblokir akses ke `student_id` lain dengan `403`). |

---

## 5. Skema Tabel Shared Core (`CORE-TSK-02` & `CORE-TSK-03`)

Tabel fondasi yang dikelola oleh `app/Core/` (di luar tabel bawaan `spatie/laravel-permission`: `roles`, `permissions`, `model_has_roles`, `role_has_permissions`):

### `users`
- `id` (PK)
- `name` (`varchar(150)`)
- `username` (`varchar(60)` unique nullable)
- `email` (`varchar(150)` unique)
- `phone` (`varchar(30) nullable` — nomor kontak darurat / profil)
- `password` (`varchar(255)`)
- `is_active` (`boolean default true`)
- `remember_token` (`varchar(100) nullable`), `timestamps`

### `password_reset_requests`
- `id` (PK)
- `identifier` (`varchar(150)` — email, username, atau NISN yang diinput pengguna)
- `note` (`varchar(255) nullable`)
- `user_id` (`nullable FK users.id nullOnDelete`)
- `status` (`varchar(20) default 'pending'`: `'pending'` | `'resolved'`)
- `resolved_by` (`nullable FK users.id nullOnDelete`)
- `resolved_at` (`timestamp nullable`)
- `timestamps`

### `school_settings`
- `id` (PK)
- `key` (`varchar(80)` unique — mis. `school_name`, `npsn`, `address`, `email`, `phone`, `visi`, `misi`, `school_latitude`, `school_longitude`, `geofence_radius_meters`, `max_gps_accuracy_meters`, `check_in_time`, `check_out_time`)
- `value` (`text nullable`)
- `group` (`varchar(32)`: `'profile'` | `'geofencing'` | `'attendance'`)
- `updated_by` (`nullable FK users.id nullOnDelete`)
- `timestamps`

### `audit_logs`
- `id` (PK)
- `user_id` (`nullable FK users.id nullOnDelete`)
- `module` (`varchar(40)`: `'core'` | `'academic'` | `'attendance'` | `'finance'` | `'public'`)
- `action` (`varchar(80)` — mis. `update_geofencing`, `correct_attendance`, `correct_bill_status`, `reset_password`)
- `target_type` (`varchar(80)`)
- `target_id` (`unsignedBigInteger nullable`)
- `old_values` (`json nullable`), `new_values` (`json nullable`)
- `reason` (`varchar(255) nullable`), `ip_address` (`varchar(45) nullable`)
- `created_at` (`timestamp`)
- **Indexes**: `INDEX (module, action, created_at)` dan `INDEX (target_type, target_id)`
