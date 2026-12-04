# Prompt Library & Standard Workflow Guide

## Metadata

- **Document Title**: Prompt Library & Standard Workflow Guide
- **Document ID**: `dev-prompt-guide`
- **Archetype**: `Guideline`
- **Version**: `2.1.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Developer & AI Coding Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menyediakan template prompt standar selaras alur **4 Tahap** (**Readiness Review → Implementation → Self-Validation & Browser → Senior Review & Handoff**). Untuk **prompt siap copas per Task ID tanpa perlu mengisi placeholder manual**, buka **[`task-prompts-playbook.md`](./task-prompts-playbook.md)**, dan untuk template **Readiness** serta **Senior Review** lihat **[`senior-review-guide.md`](./senior-review-guide.md)**.

---

## 2. Aturan Emas Sebelum Mengirim Prompt Coding

1. **Buka folder root proyek (yang berisi `AGENTS.md` & `docs/`)** sebagai workspace aktif.
2. **Kerjakan 1 Task ID per sesi** mengacu pada [`task-backlog.md`](./task-backlog.md).
3. **Wajib rujuk 6 berkas modul** ketika menyentuh `academic-management`, `attendance-geofencing`, `finance-management`, atau `public-website`.

---

## 3. Template Prompt Siap Pakai

### Template 1 — Eksekusi Task Baru (Backend + Frontend + Feature Test)

```text
Baca AGENTS.md, docs/04-technology/code-patterns.md, docs/04-technology/design-system.md, dan seluruh 6 berkas pada docs/06-modules/{NAMA_MODUL}/.

Sekarang kerjakan {TASK_ID} ({NAMA_TASK}) dari docs/05-development/task-backlog.md:
1. Patuhi Out-of-Scope Guardrail modul tersebut — jangan ubah file modul lain yang tidak terkait.
2. Buat seluruh file di daftar Deliverables (Migration, Enum, Action/Service, Controller/FormRequest, Policy, TypeScript types, Vue page, Pest Feature Test).
3. Ikuti skema tabel, nama kolom, unique constraint, dan Enum pada implementation-spec.md, domain-model.md, dan database-standards.md.
4. Terapkan otorisasi RBAC 6 peran & scoping data sesuai authorization-matrix.md (blokir HTTP 403).
5. Gunakan komponen resmi dari @/components/design-system/* (ActionMenu kebab ⋮, DetailList, ConfirmDialog, DataTable, StatusBadge).
6. Penuhi seluruh syarat Validation Gate task tersebut: jalankan php artisan test, ./vendor/bin/pint --test, dan npx vue-tsc --noEmit, lalu centang task terkait & catat hasilnya di Engineering Evidence Register jika semua lolos.
```

> **Contoh Pemakaian Nyata (`ATT-TSK-02` — Presensi GPS & QR)**:
> *"Baca `AGENTS.md`, `docs/04-technology/code-patterns.md`, `docs/04-technology/design-system.md`, dan seluruh 6 berkas pada `docs/06-modules/attendance-geofencing/`. Sekarang kerjakan **ATT-TSK-02 (Presensi Harian GPS Haversine & Alternatif Scan QR)** dari `docs/05-development/task-backlog.md`..."*

---

### Template 2 — Audit & Senior Code Review Setelah Selesai 1 Task (`Tahap 4`)

> Gunakan prompt lengkap **Tahap 1 (Readiness)** dan **Tahap 4 (Senior Review & Handoff)** berformat `Context / Task / Constraints` pada **[`senior-review-guide.md`](./senior-review-guide.md)**, serta checklist 4 gerbang pada [`verification-and-testing-guide.md`](./verification-and-testing-guide.md).

```text
Jalankan Senior Review untuk {TASK_ID} pada branch ini menggunakan skill .agents/skills/senior-code-reviewer/SKILL.md dan docs/05-development/senior-review-guide.md melalui subagent reviewer ber-konteks terpisah (Read-Only audit — jangan ubah kode sebelum laporan review keluar).
```

---

### Template 3 — Jika Mitra atau Dosen Meminta Perubahan Fitur

```text
Ada penyesuaian kebutuhan dari mitra/dosen pada modul {NAMA_MODUL}:
"{JELASKAN_PERUBAHAN_FITUR}"

Langkah wajib:
1. Periksa dampak terhadap docs/02-domain/business-rules.md, docs/03-architecture/integration-flows.md, dan paket docs/06-modules/{NAMA_MODUL}/.
2. Perbarui berkas docs/ terkait terlebih dahulu sebelum mengubah kode program.
3. Ringkaskan perubahan skema tabel, permission, dan tampilan Vue sebelum menerapkan kodenya.
```

---

### Template 4 — Pembuatan Seeder Skala Riil (`REL-TSK-01`)

```text
Berdasarkan docs/06-modules/*/domain-model.md dan implementation-spec.md, buat seeder idempoten realistis untuk MA Al-Islamiyah Danawarih (6 role akun internal, 8 rombel, 28 GTK, 284 siswa dengan campuran mode mobile_gps dan qr_piket, jadwal bebas bentrok, data presensi siswa/guru, contoh tagihan Belum Lunas/Cicil/Lunas, serta artikel berita publik).
```
