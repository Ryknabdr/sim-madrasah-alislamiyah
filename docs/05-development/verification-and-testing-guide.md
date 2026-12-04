# Verification, Code Audit & Testing Guide

## Metadata

- **Document Title**: Verification, Code Audit & Testing Guide
- **Document ID**: `dev-verification-testing-guide`
- **Archetype**: `Guideline`
- **Version**: `1.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Developer, QA Self-Review, AI Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose & Kapan Dokumen Ini Dipakai

Dokumen ini menjadi **panduan pengecekan wajib setelah menyelesaikan setiap 1 Task ID** dari [`task-backlog.md`](./task-backlog.md) — sebelum task tersebut dicentang `[x]` dan di-commit ke Git.

Tujuannya memastikan setiap fitur yang selesai:
1. **Sesuai spesifikasi** modul (`06-modules/{modul}/`) dan aturan makro (`business-rules.md`).
2. **Memakai Design System** resmi dan selaras dengan tampilan `UI_Mockup_SIM_Madrasah`.
3. **Teruji otomatis** oleh Pest PHP (`200/302`, `422`, `403`, ACID/DB assertions) serta lolos `pint`, `vue-tsc`, `lint`, dan `build`.

---

## 2. Alur Pengecekan 4 Gerbang (Setiap Selesai 1 Task)

```text
Selesai Coding 1 Task ID
   │
   ▼
[Gerbang 1] Cek Spec, DB & Batas Modul (Backend)
   │
   ▼
[Gerbang 2] Cek Design System & Guardrails (Frontend Vue/TS)
   │
   ▼
[Gerbang 3] Jalankan Test & Quality Gate Terminal (Pest, Pint, vue-tsc, Build)
   │
   ▼
[Gerbang 4] Cek Manual di Browser (Desktop & Mobile 390px vs UI Mockup)
   │
   ▼
[Gerbang 5] Senior Dev Code Review (Fresh Context — lihat senior-review-guide.md)
   │
   ▼
Verdict APPROVED? ──► Centang [x] & isi Engineering Evidence Register di task-backlog.md!
```

---

## 3. Gerbang 1 — Checklist Kesesuaian Backend, DB & Batas Modul

Periksa kode backend yang baru dibuat terhadap `domain-model.md`, `authorization-matrix.md`, dan `implementation-spec.md` modul terkait:

- [ ] **Schema & Enum Sesuai**: Nama tabel, nama kolom, foreign key, unique constraint (seperti `UNIQUE (user_id, attendance_date, type)` dan `UNIQUE (student_id, fee_type_id, period_label)`), serta PHP Backed Enum (`PascalCase` case, `snake_case` value) cocok 100% dengan dokumen modul.
- [ ] **Thin Controller**: Controller hanya memanggil Policy/Authorize → `FormRequest` → `Action`/`Service` → `Inertia::render` / `redirect()->with(...)` / file unduhan. Tidak ada rumus Haversine, query bentrok kompleks, atau mutasi saldo langsung di Controller.
- [ ] **Module Boundary Aman**: Tidak ada query tulis langsung (`create`/`update`/`delete`) ke tabel milik modul lain. Kebutuhan data siswa/GTK/rombel/jadwal di luar Akademik wajib lewat `AcademicReadContract`.
- [ ] **Transaksi ACID & Audit Log**: Aksi sensitif (ubah setting geofencing, kelola user/reset sandi, input manual surat piket, koreksi status TU, catat bayar/koreksi status Bendahara) dibungkus `DB::transaction()` dan memanggil `AuditLogger::record()`.
- [ ] **No Silent Redirect**: Setiap redirect setelah `POST`/`PUT`/`PATCH`/`DELETE` menyertakan flash message standar (`success`, `error`, `warning`, atau `info`).

---

## 4. Gerbang 2 — Checklist Design System & Frontend Guardrails

Pastikan halaman Vue di `resources/js/pages/**` benar-benar memakai komponen [`design-system.md`](../04-technology/design-system.md) dan [`code-patterns.md`](../04-technology/code-patterns.md):

- [ ] **No Native Browser Dialogs**: Nol pemanggilan `window.confirm()`, `window.alert()`, `window.prompt()`, `confirm(`, atau `alert(`. Aksi hapus/konfirmasi kritis wajib memakai `<ConfirmDialog>`.
- [ ] **Design System Single Entry**: Tombol aksi memakai `<AppButton>` (tidak ada `<button class="bg-emerald-600 ...">` manual), tabel memakai `<DataTable>` + `<AppPagination>` (`5`/`10`/`25`), aksi baris memakai `<ActionMenu>` (kebab `⋮`) + `<DetailList>` untuk modal detail, status memakai `<StatusBadge>`, dan kosong memakai `<EmptyState>` + tombol Reset Filter.
- [ ] **No Inline Domain Types**: Tidak ada `interface ` atau `type ` domain ditulis di file `.vue`; seluruh tipe berada di `resources/js/types/modules/*.ts` dan diimpor lewat `@/types`.
- [ ] **Gunakan `useForm` & Typed Routes**: Pengiriman form ke backend memakai `useForm` Inertia dan helper route Wayfinder/Ziggy, bukan hardcoded URL rawan typo.

### Perintah Audit Cepat Guardrail Frontend (PowerShell)

Jalankan perintah ini di root proyek untuk mendeteksi pelanggaran Design System secara otomatis:

```powershell
# 1. Cek larangan window.confirm / alert / prompt
Select-String -Path "resources\js\**\*.vue","resources\js\**\*.ts" -Pattern "window\.confirm|window\.alert|window\.prompt|\bconfirm\(|\balert\("

# 2. Cek indikasi button warna manual di halaman bisnis
Select-String -Path "resources\js\pages\**\*.vue" -Pattern "<button[^>]*class="

# 3. Cek indikasi inline interface/type di file Vue halaman
Select-String -Path "resources\js\pages\**\*.vue" -Pattern "^\s*(export\s+)?(interface|type)\s+"
```

*(Target hasil yang diharapkan dari ketiga perintah di atas: **kosong / 0 temuan**).*

---

## 5. Gerbang 3 — Quality Gate Otomatis (Terminal)

Jalankan berurutan setelah menyelesaikan setiap task:

```powershell
# 1. Jalankan Feature Test khusus task / modul yang baru dibuat
php artisan test --filter=NamaTestClass

# 2. Jalankan seluruh test suite (memastikan tidak ada fitur lama yang rusak/regresi)
php artisan test

# 3. Cek standar format PHP (Laravel Pint)
./vendor/bin/pint --test

# 4. Cek Type Safety TypeScript + Vue (0 errors)
npx vue-tsc --noEmit

# 5. Cek ESLint / Prettier & build aset produksi Vite
npm run lint
npm run build
```

### Eksekusi Terminal & Aturan DB Testing
1. Pastikan `phpunit.xml` menjalankan `php artisan test` di `sqlite :memory:` (terisolasi dari database dev MySQL `sim_madrasah`). Jika ada migrasi yang error di SQLite karena sintaks khusus MySQL, segera refactor migrasi ke Schema Builder standar Laravel.
2. Seluruh assertion test wajib lulus tanpa melewati/mengendurkan test.
1. **Happy Path (`200` / `302`)**: Role berhak dapat membuka halaman dan menjalankan mutasi sukses, data tersimpan di database (`assertDatabaseHas`), flash session terisi (`assertSessionHas('success')`).
2. **Audit Log Check (bila aksi sensitif)**: Verifikasi baris tercatat di tabel `audit_logs`.
3. **Validation Rejection (`422` / Validation Errors)**: Input tidak valid, jadwal bentrok, GPS di luar radius `100 m` / akurasi buruk, atau nominal cicilan/lunas salah ditolak bersih tanpa mengubah database.
4. **RBAC & Scoping Check (`403 Forbidden`)**: Minimal 1 role tidak berhak (misal `student`, `headmaster` pada endpoint mutasi, atau `student` mengakses tagihan siswa lain) wajib menerima status `403`.

---

## 6. Gerbang 4 — Cek Visual & Interaksi di Browser (Desktop `1440px` & Mobile `390px`)

### Cara Eksekusi "Cek Otomatis di Browser"
- **Bila memakai AI IDE dengan Browser Agent bawaan (mis. Antigravity):** AI menyalakan server lokal (`php artisan serve` + `npm run dev` atau `composer run dev` pada mode akses browser lokal), membuka halaman target via Browser Subagent di viewport desktop (`1440px`) dan mobile (`390px`), menguji alur klik/filter/modal/kebab menu, serta memverifikasi nol error console & server `500`.
- **Bila memakai editor / CLI tanpa Browser Agent (atau dicek langsung oleh developer):** Nyalakan server lokal lalu jalankan **4 poin pengecekan di bawah** secara langsung di Chrome/Edge. *(Proyek tidak mewajibkan install Playwright agar tetap ringan).*

### Checklist 4 Poin Wajib Browser
1. **Konsistensi Tampilan & Alur**: Buka halaman yang baru dibuat dan bandingkan dengan mockup `UI_Mockup_SIM_Madrasah` — cek apakah Tab, Filter, Search, Kebab Menu (`⋮`), Detail Modal, Leaflet marker, dan Toast Notification (`AppToast`) berfungsi natural.
2. **Responsif Mobile (`390px`)**: Buka Chrome DevTools (`F12` → Toggle Device Toolbar `390x844`), cek apakah sidebar berubah jadi tombol Menu drawer mobile, kartu/tabel tidak meluber (*horizontal overflow* di luar container), dan tombol utama presensi mudah di-tap.
3. **Uji `HTTP 403` Nyata**: Login sebagai peran lain (misal `student`), ketik langsung URL admin/bendahara/TU di address bar → pastikan tampil halaman `Auth/Forbidden.vue` (`HTTP 403`), bukan error Laravel mentah (`500`).
4. **Uji Edge Case Visual**: Cari kata kunci ngasal di kotak pencarian tabel → pastikan muncul `EmptyState` beserta tombol `Reset Filter`; klik tombol `⋮` pada baris terbawah tabel → pastikan popover menu tidak terpotong di bawah layar.

---

## 7. Prompt Siap Pakai untuk Verifikasi Task Bersama AI (`Verify-After-Task`)

Setiap kali AI selesai mengerjakan 1 task, kirim prompt audit ini sebelum kamu mencentang task di `task-backlog.md`:

```text
Lakukan verifikasi menyeluruh untuk {TASK_ID} mengacu pada docs/05-development/verification-and-testing-guide.md:
1. Periksa seluruh file di daftar Deliverables {TASK_ID} terhadap implementation-spec.md, domain-model.md, dan authorization-matrix.md modul terkait.
2. Audit kode frontend untuk memastikan kepatuhan Design System: tidak ada window.confirm()/alert(), tidak ada raw <button> warna manual, tidak ada inline TypeScript interface di pages/*.vue, dan sudah memakai ActionMenu kebab, DetailList, ConfirmDialog, DataTable, StatusBadge.
3. Jalankan perintah Quality Gate lengkap: php artisan test, ./vendor/bin/pint --test, npx vue-tsc --noEmit, npm run lint, dan npm run build.
4. Jika ada kekurangan atau error, perbaiki sampai semua lulus tanpa melewati assertion test.
5. Setelah semua Validation Gate lulus, centang [x] pada {TASK_ID}, isi Engineering Evidence Register di docs/05-development/task-backlog.md, lalu buatkan rekomendasi judul commit sesuai standar Conventional Commits di docs/05-development/conventions.md (format `<type>(<scope>): [{TASK_ID}] <summary>`).
```
