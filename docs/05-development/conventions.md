# Development Conventions & Definition of Done

## Metadata

- **Document Title**: Development Conventions & Definition of Done
- **Document ID**: `dev-conventions`
- **Archetype**: `Standard`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Tim Pengembang & AI Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menetapkan standar kerja selama fase pengkodean agar implementasi 4 modul bisnis tetap sinkron dengan spesifikasi, lolos Quality Gate otomatis, dan konsisten dengan `UI_Mockup_SIM_Madrasah`.

---

## 2. Aturan Alur Kerja Pengembangan (*Spec-First Workflow*)

1. **Docs Before Code**: Sebelum mengimplementasi task pada salah satu dari 4 modul (`academic-management`, `attendance-geofencing`, `finance-management`, `public-website`), baca seluruh paket 6 file modul tersebut.
2. **Update Docs on Change**: Jika ada kebutuhan baru saat pengembangan (misal tambah kolom tagihan atau aturan jam masuk), perbarui dokumen `docs/` terkait terlebih dahulu sebelum/bersamaan dengan perubahan kode.
3. **Contract-First Integration**: Jika modul Presensi/Keuangan/Web Publik membutuhkan data baru dari Akademik, tambahkan method baca pada `AcademicReadContract`, jangan mengakses Model/tabel milik Akademik secara serampangan dari controller modul lain.
4. **Realistic Seeders**: Sediakan database seeder realistis (`MA Al-Islamiyah Danawarih`, `284` siswa / `28` GTK / `8` rombel) agar demo & pengujian langsung menyerupai kondisi riil madrasah.

---

## 3. Standar Git, Commit Message & Quality Checks

### A. Branching Strategy (Panduan Langkah Demi Langkah lihat [`git-workflow-guide.md`](./git-workflow-guide.md))
- `main`: Branch rilis stabil / siap demo ke mitra dan dosen penguji.
- `dev`: Branch integrasi pengembangan utama.
- Cabang kerja per task mengikuti format `<type>/<task-id>-<short-kebab-case>`:
  - `feature/` — Fitur baru per task (contoh: `feature/acd-tsk-06-schedule-conflict`, `feature/att-tsk-02-gps-checkin`)
  - `fix/` — Perbaikan bug logika/UI (contoh: `fix/fin-tsk-03-installment-validation`)
  - `refactor/` — Perbaikan struktur kode tanpa ubah perilaku bisnis
  - `docs/` — Pembaruan dokumentasi di `docs/`
  - `chore/` — Setup konfigurasi, tooling, atau dependency

### B. Standar Format & Judul Commit (*Conventional Commits*)
Setiap commit wajib memakai format **Conventional Commits** yang langsung menyertakan **Task ID** agar riwayat Git mudah dilacak 1-to-1 ke `task-backlog.md`:

```text
<type>(<scope>): [<TASK_ID>] <ringkasan singkat imperatif>
```

1. **Daftar `<type>` Resmi**:
   - `feat`: Implementasi fitur baru atau task backlog (backend + frontend).
   - `fix`: Perbaikan bug, error validasi, atau temuan review.
   - `refactor`: Perapian struktur kode tanpa mengubah aturan bisnis.
   - `test`: Penambahan/perbaikan Pest unit & feature tests saja.
   - `docs`: Pembaruan file markdown di `AGENTS.md` / `docs/`.
   - `chore`: Setup project, dependensi Composer/NPM, config Pint/ESLint/Prettier.
2. **Daftar `<scope>` Resmi**:
   - `core`, `academic`, `attendance`, `finance`, `public`, `ui`, `release`.
3. **Aturan Penulisan Judul Commit**:
   - Gunakan kalimat imperatif singkat (maksimal ~72 karakter), huruf kecil setelah `: [<TASK_ID>]`, dan tanpa tanda titik di akhir.
   - Jika perubahan masih mencakup banyak file dalam 1 task, buat commit atomik yang logis atau satukan saat *Squash Merge* ke `dev`.
   - **Larangan Mutlak**: Dilarang menggunakan `git commit --no-verify` untuk melewati pre-commit check/linter.

**Contoh Judul Commit Baku**:
```text
chore(core): [CORE-TSK-01] initialize laravel inertia vue modular monolith skeleton
feat(core): [CORE-TSK-02] implement login, spatie 6-role rbac, and 403 page
feat(academic): [ACD-TSK-06] implement schedule anti-conflict check and weekly matrix
feat(attendance): [ATT-TSK-02] add haversine gps geofencing and qr daily check-in
feat(finance): [FIN-TSK-03] record cash payments with status correction audit log and pdf receipt
fix(finance): [FIN-TSK-03] reject paid status when amount differs from remaining balance
feat(public): [PUB-TSK-03] build non-login public portal with readonly gtk directory
docs(attendance): update manual leave note for physical parent letters
```

### C. Quality Gates Sebelum Selesai Task (panduan rinci lihat [`verification-and-testing-guide.md`](./verification-and-testing-guide.md))
- Backend: `php artisan test` lulus tanpa error; kode PHP lolos `./vendor/bin/pint --test`.
- Frontend: `npx vue-tsc --noEmit` lulus tanpa error TypeScript; `npm run lint` lolos; `npm run build` sukses.

---

## 4. Definition of Done (DoD) per Task/Modul

Suatu fitur dinyatakan **Selesai (`Done`)** apabila memenuhi seluruh checklist berikut:

- [ ] Seluruh *Acceptance Criteria* pada `prd.md` modul terpenuhi.
- [ ] Seluruh endpoint terproteksi RBAC (`HTTP 403` untuk role tidak berhak, diuji di Feature Test).
- [ ] Aksi sensitif mencatat `audit_logs` dalam `DB::transaction()` dan seluruh redirect mutasi mengirim flash message standar (`success`/`error`/`warning`/`info`).
- [ ] Antarmuka memakai komponen `@/components/design-system/*` (termasuk Kebab `⋮` + Detail Modal + `ConfirmDialog`, tanpa `window.confirm`/`alert`) serta responsif di desktop maupun layar mobile `390px`.
- [ ] Tersedia Pest Feature Test untuk jalur sukses maupun penolakan (`422` bentrok jadwal, `422` GPS luar radius, anti-absen ganda, validasi nominal cicil/lunas).
