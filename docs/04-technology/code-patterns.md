# Canonical Code Patterns, Contracts & Guardrails

## Metadata

- **Document Title**: Canonical Code Patterns, Contracts & Guardrails
- **Document ID**: `tech-code-patterns`
- **Archetype**: `Standard`
- **Version**: `3.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Backend Laravel, Frontend Vue/TypeScript, AI Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menetapkan pola penulisan kode baku, kontrak Inertia Shared Props, tipe TypeScript sentral, binding ServiceProvider, dan standar ekspor PDF/Excel di seluruh **Shared Core** (`app/Core/`) dan **4 Modul Bisnis** (`app/Modules/`).

---

## 2. Backend Patterns (Laravel 11/12)

### A. Organisasi Direktori per Modul (`app/Modules/{ModuleName}/`)
```text
app/Modules/{ModuleName}/
├── Actions/          # Mutasi & transaksi (1 Action = 1 Tanggung Jawab, mis. RecordOrCorrectPaymentAction)
├── Contracts/        # Interface kontrak baca-saja untuk modul lain (AcademicReadContract)
├── Services/         # Logika kalkulasi / query kompleks (GeofenceDistanceCalculator, ScheduleConflictChecker)
├── Exporters/        # Generator PDF (dompdf) & Excel (maatwebsite/excel) modul terkait
├── Enums/            # PHP 8.2+ Backed Enum (PascalCase cases, snake_case values)
├── Http/
│   ├── Controllers/  # Tipis: authorize -> validate -> Action/Service -> Inertia/Download/Redirect
│   └── Requests/     # FormRequest validation rules + pesan Bahasa Indonesia jelas
├── Models/           # Eloquent models, relationships, casts, local scopes
├── Policies/         # Laravel Authorization Policy berbasis permission & scoping
└── {Module}ServiceProvider.php
```

### B. Standar PHP Backed Enum
- Nama Case menggunakan **`PascalCase`**, nilai string database menggunakan **`snake_case`**.
- Sediakan method `label(): string` murni untuk teks label UI (tanpa kelas CSS Tailwind di dalam Enum; pemetaan warna berada di `StatusBadge.vue`).

```php
enum BillStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Lunas',
            self::Partial => 'Cicil',
            self::Paid => 'Lunas',
        };
    }
}
```

### C. Thin Controller, Validation (`422`), Policy (`403`) & Flash Contract
- Controller tidak boleh menyimpan logic Haversine, cek bentrok jadwal, atau mutasi saldo tagihan langsung.
- Kesalahan aturan bisnis (luar radius GPS, akurasi buruk, jadwal bentrok, nominal cicil/lunas tidak valid) dilempar menggunakan `ValidationException::withMessages([...])` atau `FormRequest` sehingga otomatis menghasilkan respons **`HTTP 422`**.
- Setiap redirect setelah aksi mutasi (`POST`, `PUT`, `PATCH`, `DELETE`) **WAJIB** menyertakan flash message standar menggunakan key **`success`**, **`error`**, **`warning`**, atau **`info`** (dilarang *silent redirect*).

### D. Cross-Module Boundary & Audit Trail
- Modul dilarang melakukan `Model::create()`/`update()`/`delete()` terhadap Model milik modul lain, maupun *raw join* liar lintas batas modul; gunakan **`AcademicReadContract`** yang di-bind di `AcademicServiceProvider` dan didaftarkan di `bootstrap/providers.php`.
- Aksi sensitif berikut **WAJIB** dibungkus `DB::transaction()` bersama `AuditLogger::record()`:
  1. Ubah profil madrasah atau setting geofencing (`admin`).
  2. Tambah/ubah role user, toggle aktif/nonaktif, atau reset kata sandi (`admin`).
  3. Input manual surat fisik piket (`teacher`) dan koreksi status presensi TU (`tu`).
  4. Pencatatan pembayaran dan koreksi status tagihan (`treasurer`).

### E. Routing & Middleware Modular
- File `routes/web.php` mengatur rute Auth & Core, lalu melakukan `require` terhadap `routes/academic.php`, `routes/attendance.php`, `routes/finance.php`, dan `routes/public.php`.
- Seluruh route internal dibungkus middleware `['auth', 'active_user']` plus middleware peran spesifik (`role:tu`, `role:treasurer`, `role:headmaster|tu`, dll.).
- Route publik (`public.php`) untuk `/`, `/profil`, `/direktori-gtk`, `/berita`, `/berita/{slug}`, dan `/peta` berada **di luar** middleware `auth`.

### F. Standar Ekspor PDF (`dompdf`) & Excel (`maatwebsite/excel`)
- Seluruh cetakan PDF resmi (Kartu QR Satuan/Massal A4, Rekap Presensi Siswa/Guru, Kuitansi Pembayaran, Rekap Tunggakan) memakai layout kop standar **`MA AL-ISLAMIYAH DANAWARIH`** berukuran kertas `A4` (`setPaper('a4', 'portrait'|'landscape')`).
- Penamaan file unduhan konsisten:
  - `Kartu_QR_{NISN}.pdf` / `Daftar_QR_Siswa_{Rombel}.pdf`
  - `Rekap_Presensi_{Siswa|Guru}_{Periode}.pdf` & `.xlsx`
  - `Kuitansi_{ReceiptNumber}.pdf` / `Rekap_Tunggakan_{TahunAjaran}.pdf` & `.xlsx`

---

## 3. Frontend Patterns (Inertia + Vue 3 + TypeScript)

### A. Canonical Inertia Shared Props (`HandleInertiaRequests.php`)
Seluruh halaman Vue membaca context aplikasi terpadu melalui tipe `SharedPageProps` di `resources/js/types/modules/shared.ts`:

```ts
export type InternalRole = 'admin' | 'tu' | 'headmaster' | 'treasurer' | 'teacher' | 'student';

export interface AuthUser {
  id: number;
  name: string;
  username: string | null;
  email: string;
  phone: string | null;
  role: InternalRole;
  initials: string;
}

export interface SharedPageProps {
  auth: {
    user: AuthUser | null;
    role: InternalRole | null;
    permissions: string[];
  };
  flash: {
    success?: string;
    error?: string;
    warning?: string;
    info?: string;
  };
  school: {
    name: string;
    npsn: string;
    checkInTime: string;
    checkOutTime: string;
  };
  activePeriod: {
    id: number;
    name: string;
    semester: 'ganjil' | 'genap';
  } | null;
}
```

### B. Central TypeScript Types (`resources/js/types/modules/*.ts`)
- **Dilarang** mendeklarasikan `interface` atau `type` entitas domain secara inline di dalam file `.vue`.
- Definisikan tipe terpusat di:
  - `shared.ts` (`SharedPageProps`, `UserAccountItem`, `SchoolSettingsForm`, `AuditLogEntry`)
  - `academic.ts` (`AcademicYearItem`, `SubjectItem`, `StaffMemberItem`, `RombelItem`, `StudentItem`, `ScheduleSlotItem`, `ImportPreviewRow`)
  - `attendance.ts` (`DailyAttendanceRow`, `TeacherRecapRow`, `LessonRosterStudent`, `AttendanceStats`)
  - `finance.ts` (`FeeTypeItem`, `StudentBillRow`, `BillPaymentRow`, `RombelFinanceRecapRow`)
  - `public.ts` (`PublicPostItem`, `PublicGtkItem`, `PublicSchoolProfile`)
- Ekspor ulang seluruh file melalui barrel `resources/js/types/index.ts`.

### C. Design System, Forms & Route Wayfinder
- Gunakan komponen hanya dari `@/components/design-system/*` (`AppButton`, `AppModal`, `AppPagination`, `AppToast`, `ActionMenu`, `DetailList`, `DataTable`, `ConfirmDialog`, `StatusBadge`, `TabBar`, `KpiCard`, `EmptyState`, `AppLayout`, `PublicLayout`).
- Dilarang keras memakai `window.confirm()`, `window.alert()`, atau `window.prompt()` — gunakan **`ConfirmDialog`**.
- Pengiriman form wajib memakai `useForm(...)` dari `@inertiajs/vue3` dan helper route terketik (Wayfinder `@/actions/...` / `@/routes/...`), bukan string URL manual.
- Toast notification dipicu terpusat di Root Layout (`AppLayout.vue`) berdasarkan watcher pada `usePage().props.flash`.
