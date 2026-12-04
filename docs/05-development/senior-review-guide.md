# Senior Developer Code Review & Adversarial QA Guide

## Metadata

- **Document Title**: Senior Developer Code Review & Adversarial QA Guide
- **Document ID**: `dev-senior-review-guide`
- **Archetype**: `Guideline`
- **Version**: `1.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Developer, Senior Code Reviewer, AI Coding Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose & Posisi dalam Alur Kerja 4 Langkah

Dokumen ini menjadi panduan baku menjalankan **Gerbang Senior Developer Review** setelah selesai mengimplementasikan dan memverifikasi suatu Task ID dari [`task-backlog.md`](./task-backlog.md), **sebelum** task dicentang `[x]`, di-commit final, dan di-merge ke `dev`.

```text
[1. Kerjakan Task] ──► [2. Verify & Browser] ──► [3. Senior Dev Review (Fresh Context)]
  (feature/...)          (4 Gerbang Dasar)              │
                                                       ├──► CHANGES REQUESTED ──► Fix ──► Re-Verify & Re-Review
                                                       │
                                                       └──► APPROVED ──► [4. Centang [x], Commit & Merge ke dev]
```

---

## 2. Perbedaan Verify Dasar vs Senior Dev Review

| Aspek | Verify Dasar (`verification-and-testing-guide.md`) | Senior Dev Review (`.agents/skills/senior-code-reviewer/SKILL.md`) |
| :--- | :--- | :--- |
| **Fokus Utama** | Memastikan fitur jalan, test hijau, build bersih, dan halaman tampil normal. | Audit kritis *adversarial* untuk **mencari celah/bug** yang sering terlewat oleh pembuat kode. |
| **Sudut Pandang** | Pembuat fitur (*builder*). | Senior Software Engineer & QA Security Reviewer (*skeptical reviewer*). |
| **Konteks** | Bisa di sesi kerja yang sama. | **Wajib konteks segar** (*subagent reviewer* terpisah atau tab chat baru) berbasis `git diff dev...HEAD`. |
| **Hak Ubah Kode** | Memperbaiki error build/test saat verifikasi. | **Read-Only saat audit** — melaporkan daftar temuan (`BLOCKER` / `MAJOR` / `MINOR`) beserta `file:line` sebelum ada perubahan. |

---

## 3. Dua Cara Menjalankan Senior Review

### Cara A — Lewat Subagent di Chat yang Sama *(Paling Praktis)*
Setelah langkah **Verify & Cek Browser** selesai, kirim perintah singkat ini di chat yang sama:

```text
Jalankan Senior Review untuk {TASK_ID} pada branch ini menggunakan skill .agents/skills/senior-code-reviewer/SKILL.md dan docs/05-development/senior-review-guide.md melalui subagent reviewer ber-konteks terpisah (jangan ubah kode sebelum laporan review keluar).
```

> **Catatan Mekanisme**: Agen utama akan meluncurkan **subagent terpisah** yang hanya membaca `git diff dev...HEAD`, file yang berubah, dan spesifikasi resmi `docs/` sehingga review tetap netral dan tidak membawa bias saat implementasi.

### Cara B — Lewat Tab Chat Baru *(100% Independen)*
Buka tab chat baru di IDE pada workspace root (`D:\SEM 7\PROJECT MITRA`), lalu tempel prompt berikut:

```text
Baca .agents/skills/senior-code-reviewer/SKILL.md, AGENTS.md, dan docs/05-development/senior-review-guide.md.

Bertindaklah sebagai Senior Software Engineer & QA Adversarial Reviewer (Read-Only audit — JANGAN ubah kode terlebih dahulu) untuk mereview branch saat ini pada {TASK_ID} ({NAMA_MODUL_ATAU_CORE}):
1. Periksa `git status` dan `git diff dev...HEAD` baris demi baris terhadap spesifikasi modul di `docs/06-modules/{nama-modul}/` (atau `docs/03-architecture/` untuk Core), `code-patterns.md`, `database-standards.md`, dan `design-system.md`.
2. Cari potensi bug logika, pelanggaran batas modul (`AcademicReadContract`), celah RBAC/IDOR (`HTTP 403`), missing `DB::transaction()` / `AuditLogger`, N+1 query (`284` siswa / `28` GTK / `8` rombel), dan kelemahan assertion pada test Pest.
3. Jalankan audit PowerShell Design System, `php artisan test`, `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, `npm run lint`, dan `npm run build` (serta stress-test browser 1440px/390px bila task mengubah UI).
4. Keluarkan laporan sesuai format wajib (`BLOCKER`, `MAJOR`, `MINOR`, `Verified Solid`, dan Verdict `APPROVED` atau `CHANGES REQUESTED`) lengkap dengan referensi `file:line`.
```

---

## 4. Ringkasan 6 Pilar Audit Senior Reviewer

1. **Spec, Scope & Module Boundary**: Kecocokan tabel/kolom/unique index/Enum dengan `domain-model.md` & `implementation-spec.md`, kepatuhan `RULE-001`..`RULE-008`, kebijakan dari `SchoolSetting` (bukan hardcode), serta larangan write/join lintas modul tanpa `AcademicReadContract`.
2. **Adversarial Security & RBAC Hunt**: Kelengkapan middleware `['auth', 'active_user']`, Policy per resource, uji IDOR antar siswa/guru, penolakan akun nonaktif/`Lulus`/`Mutasi`, serta validasi boundary input (`100 m` / `50 m`, QR siswa lain, nominal cicil/lunas, upload non-gambar).
3. **Data Integrity, Concurrency & Performance**: Atomisitas `DB::transaction()`, `AuditLogger::record()` pada aksi sensitif, ketahanan double-submit, pencegahan N+1 query pada skala riil, dan portabilitas migrasi/query di SQLite `:memory:` vs MySQL 8.
4. **Backend Code Quality**: *Thin Controller*, logic di `Actions/`/`Services/`, pesan `FormRequest` Bahasa Indonesia, `ValidationException` (`422`), flash message wajib pada setiap redirect mutasi, tidak ada duplikasi kode.
5. **Frontend Vue 3, TypeScript & Design System**: Zero `window.confirm`/`alert`/`prompt`, zero raw `<button class=...>`, zero inline TS `interface`/`type` di `pages/*.vue`, wajib `@/components/design-system/*`, Wayfinder typed routes, Leaflet `L.divIcon`, serta responsif `1440px` & `390px`.
6. **Test Strength (Test-of-Tests)**: Feature Test wajib membuktikan *Happy Path* + DB assertion + flash session, penolakan `422` tanpa mengubah DB, penolakan `403` lintas role/IDOR, dan catatan `audit_logs` — bukan test dangkal atau di-skip.

---

## 5. Interpretasi Verdict & Aturan Perbaikan

| Verdict | Kondisi | Tindakan Wajib |
| :--- | :--- | :--- |
| **`APPROVED`** | `0 BLOCKER` dan `0 MAJOR` (temuan `MINOR` bersifat opsional). | Task siap dicentang `[x]` pada [`task-backlog.md`](./task-backlog.md), isi `Engineering Evidence Register`, commit, dan merge ke `dev`. |
| **`CHANGES REQUESTED`** | Terdapat minimal `1 BLOCKER` atau `1 MAJOR`. | **Dilarang merge ke `dev`**. Perbaiki seluruh temuan `BLOCKER` & `MAJOR`, jalankan ulang Quality Gate (`Verify`), lalu lakukan **Re-Review**. |

### Prompt Perbaikan & Re-Review (Jika `CHANGES REQUESTED`)
```text
Perbaiki seluruh temuan BLOCKER dan MAJOR dari laporan Senior Review di atas secara bersih sesuai code-patterns.md dan design-system.md. Setelah selesai, jalankan ulang Quality Gate (`php artisan test`, `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`) lalu lakukan targeted Re-Review pada bagian yang berubah sampai Verdict menjadi APPROVED.
```
