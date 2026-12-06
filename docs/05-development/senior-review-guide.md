# Senior Developer Code Review & 4-Stage Quality Workflow Guide

## Metadata

- **Document Title**: Senior Developer Code Review & 4-Stage Quality Workflow Guide
- **Document ID**: `dev-senior-review-guide`
- **Archetype**: `Guideline`
- **Version**: `3.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Developer, Senior Code Reviewer, AI Coding Assistant`
- **Last Updated**: `2026-12-06`

---

## 1. Purpose & Alur Resmi 4-Tahap per Task

Dokumen ini menetapkan alur kualitas **4 Tahap** untuk setiap Task ID dari [`task-backlog.md`](./task-backlog.md), memadukan kesiapan teknis sebelum ngoding dengan audit adversarial **Senior Engineer berstandar temuan `[FIND-...]`** sebelum kode di-merge ke `dev`:

```text
[Tahap 1: Readiness Review] ──► [Tahap 2: Implementation] ──► [Tahap 3: Self-Validation & Browser]
   (Read-Only — untuk Size M/L)      (Coding + Pint/Format)        (Verify All Hard Gates + Chrome)
                                                                                 │
                                                                                 ▼
[Merge ke dev] ◄── APPROVED ◄── [Tahap 4: Senior Review & Handoff (Fresh Context, Read-Only)]
                                      │
                                      └──► CHANGES REQUESTED ([FIND-*]) ──► Perbaiki ──► Re-Verify
```

> **Kapan Tahap 1 (Readiness) Dipakai?**
> - **Disarankan / Wajib untuk Task `Size: M` dan `Size: L`** (`CORE-TSK-02`, `CORE-TSK-04..06`, `ACD-TSK-02..06`, `ATT-TSK-02..06`, `FIN-TSK-02..05`, `PUB-TSK-02..04`, `REL-TSK-01..02`) agar strategi query, batas modul, dan kontrak tipe TS benar sejak awal.
> - **Opsional untuk Task `Size: S`** agar eksekusi skema dasar tetap gesit.
> - **Tahap 4 (Senior Review & Handoff)** **WAJIB** untuk seluruh task fitur maupun branch refactor sebelum mencentang `[x]` dan merge ke `dev`.

---

## 2. Perbedaan Verify (Tahap 3) vs Senior Review (Tahap 4)

| Aspek | Tahap 3 — Self-Validation (`verification-and-testing-guide.md`) | Tahap 4 — Senior Review & Handoff (`.agents/skills/senior-code-reviewer/SKILL.md`) |
| :--- | :--- | :--- |
| **Fokus Utama** | Memastikan seluruh Deliverables ada, seluruh gate terminal hijau (`format:check`, `eslint`, `vue-tsc`, `pint`, `pest`, `build`), dan browser merender normal. | Audit kritis *adversarial* berbasis `git diff` untuk memburu **kegagalan gate, lockfile churn, celah RBAC/IDOR, N+1, kebocoran token/kelas Design System, serta test lemah**. |
| **Konteks** | Di sesi implementasi yang sama. | **Wajib konteks segar** (*subagent reviewer* terpisah atau tab chat baru) berbasis `git diff dev...HEAD`. |
| **Hak Ubah Kode** | Memperbaiki bug/lint hingga seluruh gate hijau *(dilarang melonggarkan rule)*. | **Read-Only mutlak saat audit** — mengeluarkan Register Temuan `[FIND-{TASK}-{NNN}]` + **Evidence Tier** + **Verdict**. |

---

## 3. Kebijakan Anti-Curang, Zero-Tolerance Gates & Evidence Tiers

Seluruh eksekusi **Tahap 3 & Tahap 4** wajib mematuhi aturan tata kelola berikut:

1. **Zero-Tolerance Gates & No Rule Manipulation**: Dilarang mengubah `pint.json`, `eslint.config.js`, `tsconfig.json`, `phpunit.xml`, memakai `@ts-ignore`/`eslint-disable`, atau melewatkan assertion Pest demi membuat gate tampak hijau. Setiap gate terminal yang gagal (termasuk `npm run format:check` sekalipun) wajib dicatat sebagai temuan **`[HIGH]`**.
2. **Diff & Lockfile Hygiene**: Reviewer memeriksa apakah `package-lock.json` atau `composer.lock` termodifikasi tanpa perubahan pada `package.json`/`composer.json`, atau terdapat berkas sisa eksperimen; pelanggaran dicatat sebagai **`[MEDIUM]`** wajib revert.
3. **No Review Overclaiming & Mandatory Browser Evidence Disclosure**: Reviewer hanya boleh melaporkan file, baris kode, hasil test, dan perilaku browser yang **benar-benar diamati langsung** pada sesi review tersebut. Skenario UI yang belum sempat diuji atau berstatus `BLOCKED` wajib dicatat terbuka sebagai **`[INFO]`** (tidak boleh diklaim lolos).
4. **Deklarasi Evidence Tier**:
   - **`Tier 1` (Static / Partial)**: Baru lolos sebagian cek statis atau unit test; **dilarang merge**.
   - **`Tier 2` (Automated Gate Complete)**: Lolos penuh `php artisan test` *(termasuk `DesignSystemComplianceTest`)*, `./vendor/bin/pint --test`, `npm run format:check`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, serta `git diff dev...HEAD` bersih dari lockfile churn/temp files.
   - **`Tier 3` (Full End-to-End)**: Seluruh syarat `Tier 2` **ditambah** inspeksi Chrome langsung (`1440px` desktop & `390px` mobile) untuk setiap flow UI baru/berubah dengan `0` console error dan `0` failed requests.
5. **No Auto-Merge / Auto-Push**: Reviewer dan eksekutor dilarang otomatis merge ke `dev`/`main` atau push ke remote sebelum Verdict **`APPROVED`** (`0` temuan `CRITICAL`/`HIGH`/`MEDIUM`) dan disetujui pengguna.

---

## 4. Ringkasan 7 Pilar Audit Senior Reviewer (`[FIND-*]`)

1. **Spec, Deliverables, Diff & Lockfile Hygiene**: Kecocokan tabel/kolom/unique index/Enum (`PascalCase`/`snake_case`) terhadap dokumen modul, keberadaan file test wajib di backlog (`[HIGH]` jika hilang), kepatuhan `RULE-001`..`RULE-008`, `AcademicReadContract`, serta kebersihan lockfile (`package-lock.json`/`composer.lock`).
2. **Adversarial Security, RBAC & IDOR Hunt**: Proteksi middleware `['auth', 'active_user']`, Policy per resource, isolasi kepemilikan (`student` vs `student` lain, `teacher` vs jadwal guru lain, `headmaster` read-only `403`), penolakan akun nonaktif/`Lulus`/`Mutasi`, serta boundary input (`100 m` / `50 m`, QR siswa lain `422`, nominal cicil/lunas, upload non-gambar `422`).
3. **Data Integrity, Concurrency & Performance**: Atomisitas `DB::transaction()` + `AuditLogger::record()` pada aksi sensitif, perlindungan double-submit + unique index, pencegahan **N+1 query** (`284` siswa, `28` GTK, `8` rombel), dan portabilitas SQLite `:memory:` vs MySQL 8.
4. **Backend Code Quality**: *Thin Controller*, logic di `Actions/`/`Services/`, pesan `FormRequest` Bahasa Indonesia, `ValidationException` (`422`), flash message wajib (`success`/`error`/`warning`/`info`), tidak ada duplikasi kode.
5. **Deep Design System, Token & Static HTML Compliance**: Zero `no-alert` (`window.confirm`/`alert`/`prompt`), zero raw HTML controls (`<button>`, `<input>`, `<select>`, `<textarea>`, `<table>`, `<label>`) dan `reka-ui` langsung di `pages/**` atau komponen fitur, zero markup manual pengganti komponen DS (seperti `<div>` empty state alih-alih `<EmptyState>`), zero kelas redundan/override pada primitif (`border`/`shadow-sm`/`rounded-2xl` pada `<AppCard>`, warna tombol manual pada `<AppButton>`), zero inline TS types di `pages/*.vue`, Wayfinder typed routes, serta responsif `1440px` & `390px`.
6. **Hard Terminal Gates**: Eksekusi langsung `npm run format:check`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, `./vendor/bin/pint --test`, dan `php artisan test`.
7. **Test Strength (Test-of-Tests)**: Feature Test wajib membuktikan *Happy Path* (`200/302` + `assertDatabaseHas` + flash), penolakan `422` tanpa mengubah DB, penolakan `403` lintas role & IDOR, baris `audit_logs`, plus terjaganya suite statis **`tests/Feature/Core/DesignSystemComplianceTest.php`** di `php artisan test`.

---

## 5. Klasifikasi Severity & Format Output Wajib (`[FIND-{TASK}-{NNN}]`)

Setiap temuan review WAJIB dilaporkan dalam 2 bagian sesuai `.agents/skills/senior-code-reviewer/SKILL.md`:

1. **Finding Register Summary** (satu blok ringkas per temuan: `[FIND-{TASK}-{NNN}] [{CRITICAL|HIGH|MEDIUM|LOW|INFO}] {file}:{line}` + ringkasan 1–2 kalimat).
2. **Actionable Finding Details** (kartu aksi untuk setiap temuan `CRITICAL`, `HIGH`, `MEDIUM`, serta `LOW`/`INFO` yang perlu ditindak):
   - **`Issue:`** Penjelasan akurat akar masalah.
   - **`Why it matters:`** Dampak nyata ke CI, keamanan, kebersihan diff, atau Design System.
   - **`Required:`** Langkah perbaikan konkret yang wajib dilakukan.
   - **`Validation:`** Perintah terminal / bukti QA spesifik untuk memverifikasi perbaikan.

| Verdict | Kondisi | Tindakan Wajib |
| :--- | :--- | :--- |
| **`APPROVED`** | `0 CRITICAL`, `0 HIGH`, `0 MEDIUM`, dan minimal `Tier 2` (atau `Tier 3` bila task ber-UI). | Baru boleh centang `[x]` pada [`task-backlog.md`](./task-backlog.md), isi `Engineering Evidence Register`, commit dengan judul baku, dan merge ke `dev` setelah dikonfirmasi pengguna. |
| **`CHANGES REQUESTED`** | Terdapat minimal `1 CRITICAL` / `HIGH` / `MEDIUM`, ada gate gagal (`format:check`/`lint`/`vue-tsc`/`pint`/`pest`/`build`), atau Evidence belum memenuhi syarat Tier. | **Dilarang merge ke `dev`**. Selesaikan seluruh kartu `FIND-*`, jalankan ulang semua gate, dan lakukan Re-Review hingga **`APPROVED`**. |

---

## 6. Template Prompt Siap Pakai (Format `Context / Task / Constraints`)

### Template Tahap 1 — Readiness Review *(Sebelum Mulai Ngoding Task Size M/L)*
```text
Context
[{TASK_ID}] {NAMA_TASK}
Target Branch: {NAMA_BRANCH}
Target Docs: AGENTS.md, docs/04-technology/code-patterns.md, docs/04-technology/design-system.md, dan docs/06-modules/{NAMA_MODUL}/ (atau docs/03-architecture/ untuk Core)

Task
Lakukan Readiness Review (pre-implementation evaluation) sebelum menulis kode [{TASK_ID}]:
1. Identifikasi file eksisting yang akan disentuh/dibuat sesuai Deliverables di docs/05-development/task-backlog.md (termasuk Feature & Static UI Guardrail Test wajib).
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
1. Periksa `git status`, `git diff --stat dev...HEAD` (lockfile/temp hygiene), dan `git diff dev...HEAD` baris demi baris terhadap spesifikasi modul, code-patterns.md, database-standards.md, dan design-system.md.
2. Audit 7 pilar (Spec/Deliverables/Lockfile, RBAC/IDOR & Edge Cases, ACID + AuditLog & N+1, Backend Quality, Deep Design System Token/Slot/Static Guardrails, Hard Quality Gates, serta Test Strength).
3. Jalankan `npm run format:check`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, `./vendor/bin/pint --test`, `php artisan test` (termasuk DesignSystemComplianceTest), dan cek browser Chrome 1440px/390px bila UI berubah.
4. Keluarkan laporan format wajib `[FIND-{TASK_ID}-NNN]` (Finding Register Summary + Issue/Why it matters/Required/Validation + Architect Checklist + Evidence Tier & Disclaimer + Verdict APPROVED / CHANGES REQUESTED).

Constraints
- Read-Only mutlak saat review: JANGAN mengubah kode produksi, lockfile, linter, atau assertion test selama proses audit.
- Patuhi No Review Overclaiming & Zero-Tolerance Gate Policy: laporkan tiap kegagalan/cakupan belum terverifikasi sebagai FIND-ID faktual.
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
1. Periksa `git status`, `git diff --stat dev...HEAD` (cek lockfile churn & file di luar cakupan), dan `git diff dev...HEAD` baris demi baris terhadap spesifikasi modul/core, `code-patterns.md`, `database-standards.md`, dan `design-system.md`.
2. Audit ketat Design System sampai level class/slot (zero raw HTML controls, zero markup duplikat `<EmptyState>`/`<AppModal>`, zero class `border`/`shadow-*`/`rounded-*` redundan di `<AppCard>`, zero `no-alert`) serta celah RBAC/IDOR, AcademicReadContract, N+1, dan kekuatan assertion test Pest.
3. Jalankan `npm run format:check`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, `./vendor/bin/pint --test`, `php artisan test`, serta stress-test browser 1440px/390px bila UI berubah.
4. Keluarkan laporan `[FIND-{TASK_ID}-NNN]` lengkap sesuai format di `.agents/skills/senior-code-reviewer/SKILL.md`.

Constraints
- Read-Only mutlak saat review: JANGAN ubah file apa pun pada tahap audit ini.
- Patuhi No Review Overclaiming & Zero-Tolerance Gate Policy.
- Jangan merge atau push sebelum Verdict APPROVED dan mendapat persetujuan pengguna.
```

### Template Perbaikan & Targeted Re-Review *(Jika Verdict = `CHANGES REQUESTED`)*
```text
Perbaiki seluruh temuan [CRITICAL], [HIGH], dan [MEDIUM] (serta [LOW] yang diminta) dari laporan FIND-* di atas sesuai Required & code-patterns.md/design-system.md tanpa melonggarkan aturan linter maupun assertion test. Setelah selesai, jalankan Validation pada setiap kartu temuan beserta gate lengkap (`npm run format:check`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, `./vendor/bin/pint --test`, `php artisan test`, + cek Chrome bila UI berubah), lalu jalankan targeted Re-Review hingga Verdict APPROVED.
```
