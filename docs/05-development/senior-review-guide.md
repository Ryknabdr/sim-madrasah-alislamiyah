# Senior Developer Code Review & 4-Stage Quality Workflow Guide

## Metadata

- **Document Title**: Senior Developer Code Review & 4-Stage Quality Workflow Guide
- **Document ID**: `dev-senior-review-guide`
- **Archetype**: `Guideline`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Developer, Senior Code Reviewer, AI Coding Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose & Alur Resmi 4-Tahap per Task

Dokumen ini menetapkan alur kualitas **4 Tahap** untuk setiap Task ID dari [`task-backlog.md`](./task-backlog.md), memadukan kesiapan teknis sebelum ngoding dengan audit adversarial Senior Engineer sebelum kode di-merge ke `dev`:

```text
[Tahap 1: Readiness Review] ──► [Tahap 2: Implementation] ──► [Tahap 3: Self-Validation & Browser]
   (Read-Only — untuk Size M/L)      (Coding + Pint/Format)        (Verify Gates — No Rule Manipulation)
                                                                                 │
                                                                                 ▼
[Merge ke dev] ◄── APPROVED ◄── [Tahap 4: Senior Review & Handoff (Fresh Context, Read-Only)]
                                      │
                                      └──► CHANGES REQUESTED ──► Perbaiki ──► Re-Verify & Re-Review
```

> **Kapan Tahap 1 (Readiness) Dipakai?**
> - **Disarankan / Wajib untuk Task `Size: M` dan `Size: L`** (`CORE-TSK-02`, `CORE-TSK-04..06`, `ACD-TSK-02..06`, `ATT-TSK-02..06`, `FIN-TSK-02..05`, `PUB-TSK-02..04`, `REL-TSK-01..02`) agar strategi query, batas modul, dan kontrak tipe TS benar sejak awal.
> - **Opsional untuk Task `Size: S`** agar eksekusi skema dasar tetap gesit.
> - **Tahap 4 (Senior Review & Handoff)** **WAJIB** untuk seluruh task fitur sebelum mencentang `[x]` dan merge ke `dev`.

---

## 2. Perbedaan Verify (Tahap 3) vs Senior Review (Tahap 4)

| Aspek | Tahap 3 — Self-Validation (`verification-and-testing-guide.md`) | Tahap 4 — Senior Review & Handoff (`.agents/skills/senior-code-reviewer/SKILL.md`) |
| :--- | :--- | :--- |
| **Fokus Utama** | Memastikan seluruh Deliverables ada, gate terminal hijau, dan browser merender normal. | Audit kritis *adversarial* untuk **mencari bug, celah RBAC/IDOR, N+1, & test lemah**. |
| **Konteks** | Di sesi implementasi yang sama. | **Wajib konteks segar** (*subagent reviewer* terpisah atau tab chat baru) berbasis `git diff dev...HEAD`. |
| **Hak Ubah Kode** | Memperbaiki bug/lint hingga seluruh gate hijau *(dilarang melonggarkan rule)*. | **Read-Only mutlak saat audit** — mengeluarkan laporan temuan + **Evidence Tier** + **Verdict**. |

---

## 3. Kebijakan Anti-Curang & Evidence Tiers

Seluruh eksekusi **Tahap 3 & Tahap 4** wajib mematuhi 3 aturan tata kelola berikut:

1. **No Linter / Test Rule Manipulation**: Dilarang mengubah `pint.json`, `eslint.config.js`, `tsconfig.json`, `phpunit.xml`, memakai `@ts-ignore`/`eslint-disable`, atau melewatkan/melonggarkan assertion Pest demi membuat gate tampak hijau.
2. **No Review Overclaiming & Mandatory Evidence Disclaimer**: Reviewer hanya boleh melaporkan file, baris kode, hasil test, dan perilaku browser yang **benar-benar diamati langsung** pada sesi review tersebut. Jika ada cek yang tidak bisa dijalankan (misal Browser Agent nonaktif), wajib dicatat jujur di *Disclaimer*.
3. **Deklarasi Evidence Tier**:
   - **`Tier 1` (Static / Partial)**: Baru lolos cek statis (`pint`, `vue-tsc`, `lint`) atau sebagian test; **belum boleh merge**.
   - **`Tier 2` (Automated Gate Complete)**: Lolos penuh `php artisan test` (SQLite `:memory:`), `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, audit PowerShell Design System (`0` temuan), serta `git diff dev...HEAD` bersih.
   - **`Tier 3` (Full End-to-End)**: Seluruh syarat `Tier 2` **ditambah** inspeksi Browser Agent langsung (`1440px` desktop & `390px` mobile) dengan `0` console error dan `0` failed requests.
4. **No Auto-Merge / Auto-Push**: Reviewer dan eksekutor dilarang otomatis merge ke `dev`/`main` atau push ke remote sebelum ada persetujuan pengguna.

---

## 4. Ringkasan 6 Pilar Audit Senior Reviewer (SIM Madrasah)

1. **Spec, Scope & Module Boundary**: Kecocokan tabel/kolom/unique index/Enum (`PascalCase`/`snake_case`) terhadap 6 dokumen modul (`docs/06-modules/`), kepatuhan `RULE-001`..`RULE-008`, konfigurasi dari `SchoolSetting` (bukan hardcode), dan nol query tulis/join liar lintas modul tanpa **`AcademicReadContract`**.
2. **Adversarial Security, RBAC & IDOR Hunt**: Proteksi middleware `['auth', 'active_user']`, Policy per resource, isolasi kepemilikan (`student` hanya akses tagihan/kuitansi/riwayat miliknya, `teacher` hanya jadwal mengajarnya, `headmaster` read-only `403` untuk mutasi), penolakan akun nonaktif/`Lulus`/`Mutasi`, serta boundary input (`100 m` / `50 m`, QR siswa lain `422`, nominal cicil/lunas, upload non-gambar `422`).
3. **Data Integrity, Concurrency & Performance**: Atomisitas `DB::transaction()` + `AuditLogger::record()` pada aksi sensitif, perlindungan double-submit + unique index, pencegahan **N+1 query** pada skala riil (`284` siswa, `28` GTK, `8` rombel), dan portabilitas SQLite `:memory:` vs MySQL 8.
4. **Backend Code Quality**: *Thin Controller*, logic bisnis di `Actions/`/`Services/`, pesan `FormRequest` Bahasa Indonesia, `ValidationException` (`422`), flash message wajib (`success`/`error`/`warning`/`info`) di setiap redirect mutasi, tidak ada duplikasi kode.
5. **Frontend Vue 3, TypeScript & Design System**: Zero `window.confirm`/`alert`/`prompt`, zero raw `<button class=...>`, zero inline TS `interface`/`type` di `pages/*.vue`, wajib `@/components/design-system/*` (`ActionMenu` kebab `⋮`, `DetailList`, `ConfirmDialog`, `DataTable`, `StatusBadge`, `EmptyState`, dll.), Wayfinder typed routes (`@/actions/...`, `@/routes/...`), Leaflet `L.divIcon`, serta responsif `1440px` & `390px`.
6. **Test Strength (Test-of-Tests)**: Feature Test wajib membuktikan *Happy Path* (`200/302` + `assertDatabaseHas` + flash session), penolakan `422` tanpa mengubah DB, penolakan `403` lintas role & IDOR, dan baris `audit_logs` — bukan test dangkal atau terlalu bergantung mock.

---

## 5. Template Prompt Siap Pakai (Format `Context / Task / Constraints`)

### Template Tahap 1 — Readiness Review *(Sebelum Mulai Ngoding Task Size M/L)*
```text
Context
[{TASK_ID}] {NAMA_TASK}
Target Branch: {NAMA_BRANCH}
Target Docs: AGENTS.md, docs/04-technology/code-patterns.md, docs/04-technology/design-system.md, dan docs/06-modules/{NAMA_MODUL}/ (atau docs/03-architecture/ untuk Core)

Task
Lakukan Readiness Review (pre-implementation evaluation) sebelum menulis kode [{TASK_ID}]:
1. Identifikasi file eksisting yang akan disentuh/dibuat sesuai Deliverables di docs/05-development/task-backlog.md.
2. Evaluasi skema DB, unique index, Backed Enum, dan batas modul (AcademicReadContract — nol write/join lintas modul).
3. Evaluasi strategi kueri agar bebas N+1 pada skala 284 siswa / 28 GTK / 8 rombel dan portabel di SQLite :memory: maupun MySQL 8.
4. Evaluasi kontrak TypeScript terpusat di resources/js/types/modules/*.ts dan pemetaan komponen @/components/design-system/*.
5. Rancang daftar skenario Pest Feature Test wajib (Happy Path 200/302 + DB + flash, penolakan 422, RBAC/IDOR 403, serta audit_logs bila aksi sensitif).

Constraints
- JANGAN mengubah atau membuat berkas kode apa pun pada tahap ini (Read-Only evaluation).
- Sajikan risiko teknis dan rencana eksekusi ringkas sebelum lanjut ke Tahap 2.
```

### Template Tahap 4A — Senior Review & Handoff via Subagent *(Di Chat yang Sama — Direkomendasikan)*
```text
Context
[{TASK_ID}] {NAMA_TASK}
Target Branch: {NAMA_BRANCH}

Task
Jalankan Senior Code Review & Handoff (Tahap 4) melalui subagent reviewer ber-konteks terpisah mengacu .agents/skills/senior-code-reviewer/SKILL.md dan docs/05-development/senior-review-guide.md:
1. Periksa `git status` dan `git diff dev...HEAD` terhadap spesifikasi modul, code-patterns.md, database-standards.md, dan design-system.md.
2. Audit 6 pilar (Spec/Module Boundary, RBAC/IDOR & Edge Cases, ACID + AuditLog & N+1, Backend Quality, Frontend Design System & Wayfinder, serta Test Strength).
3. Jalankan audit PowerShell Design System, `php artisan test`, `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, dan cek browser 1440px/390px jika task mengubah UI.
4. Keluarkan Senior Code Review & Handoff Report lengkap (Evidence Tier, BLOCKER, MAJOR, MINOR, Architect Checklist, Evidence Disclaimer, dan Verdict APPROVED / CHANGES REQUESTED).

Constraints
- Read-Only mutlak saat review: JANGAN mengubah kode produksi, konfigurasi linter, atau assertion test selama proses audit.
- Patuhi No Review Overclaiming Policy: laporkan hanya hasil cek yang benar-benar dijalankan.
- Jangan centang [x] task-backlog.md, merge, atau push sebelum Verdict APPROVED dan disetujui pengguna.
```

### Template Tahap 4B — Senior Review via Tab Chat Baru *(100% Independen)*
```text
Baca .agents/skills/senior-code-reviewer/SKILL.md, AGENTS.md, dan docs/05-development/senior-review-guide.md.

Context
[{TASK_ID}] {NAMA_TASK}
Target Branch: {NAMA_BRANCH}

Task
Bertindaklah sebagai Senior Software Engineer & QA Adversarial Reviewer untuk melakukan audit menyeluruh (Tahap 4) terhadap seluruh perubahan di branch ini dibandingkan `dev`:
1. Periksa `git status` dan `git diff dev...HEAD` baris demi baris terhadap spesifikasi modul di `docs/06-modules/{nama-modul}/` (atau `docs/03-architecture/` untuk Core), `code-patterns.md`, `database-standards.md`, dan `design-system.md`.
2. Cari potensi bug logika, pelanggaran AcademicReadContract, celah RBAC/IDOR (HTTP 403), missing DB::transaction()/AuditLogger, potensi N+1 query, serta kelemahan assertion pada test Pest.
3. Jalankan audit PowerShell Design System, `php artisan test`, `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, dan stress-test browser 1440px/390px bila task mengubah UI.
4. Keluarkan Senior Code Review & Handoff Report sesuai format wajib di SKILL.md (Evidence Tier, BLOCKER, MAJOR, MINOR, Architect Checklist, Evidence Disclaimer, dan Verdict APPROVED / CHANGES REQUESTED).

Constraints
- Read-Only mutlak saat review: JANGAN ubah file apa pun pada tahap audit ini.
- Patuhi No Review Overclaiming & No Linter/Test Rule Manipulation Policy.
- Jangan merge atau push sebelum Verdict APPROVED dan mendapat persetujuan pengguna.
```

### Template Perbaikan & Targeted Re-Review *(Jika Verdict = `CHANGES REQUESTED`)*
```text
Perbaiki seluruh temuan BLOCKER dan MAJOR dari Senior Code Review & Handoff Report di atas secara bersih sesuai code-patterns.md dan design-system.md tanpa melonggarkan aturan linter maupun assertion test. Setelah selesai, jalankan ulang Quality Gate lengkap (`php artisan test`, `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, + cek browser bila UI berubah) lalu jalankan targeted Re-Review pada bagian yang berubah hingga Verdict menjadi APPROVED.
```

---

## 6. Interpretasi Verdict & Handoff

| Verdict | Kondisi | Tindakan Wajib |
| :--- | :--- | :--- |
| **`APPROVED`** | `0 BLOCKER`, `0 MAJOR`, dan minimal `Tier 2` (atau `Tier 3` bila task ber-UI). | Baru boleh centang `[x]` pada [`task-backlog.md`](./task-backlog.md), isi `Engineering Evidence Register`, commit dengan judul baku, dan merge ke `dev` setelah dikonfirmasi pengguna. |
| **`CHANGES REQUESTED`** | Terdapat minimal `1 BLOCKER` / `1 MAJOR`, atau gate belum lengkap (`Tier 1`). | **Dilarang merge ke `dev`**. Jalankan template perbaikan & targeted Re-Review hingga status berubah menjadi `APPROVED`. |
