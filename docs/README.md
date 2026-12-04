# Master Documentation Index — SIM Madrasah Terintegrasi (MA Al-Islamiyah Danawarih)

## Metadata

- **Document Title**: Master Documentation Index
- **Document ID**: `guide-master-readme`
- **Archetype**: `Guideline`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Mitra Sekolah, Dosen Pembimbing, Developer, UI/UX Designer, AI Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Quick Start / TL;DR

Folder `docs/` adalah **Single Source of Truth (SSOT)** sebelum fase pengkodean dimulai untuk **Sistem Informasi Manajemen Madrasah Terintegrasi (MA Al-Islamiyah Danawarih)** yang telah diselaraskan dengan **Proposal Skripsi v5**, **5 Use Case Diagram Standar UML**, dan **UI Mockup Tervalidasi**.

Seluruh pengembangan kode program **wajib mengacu pada dokumentasi ini**. Apabila terdapat perbedaan antara kode dan dokumentasi, dokumen dengan hierarki lebih tinggi menjadi acuan perbaikan.

---

## 2. Documentation Layer Hierarchy

```text
01-vision (Mengapa sistem dibuat, target mitra 284 siswa/28 GTK/8 rombel, batasan Non-AI)
    │
    ▼
02-domain (Kamus istilah, 7 aktor final, peta 4 modul + Shared Core, aturan bisnis makro)
    │
    ▼
03-architecture (Single-School Modular Monolith 3 layer, RBAC 6+1 role, Geofencing/QR, alur integrasi)
    │
    ▼
04-technology (Tech stack, skema & standar DB, UI/UX & Design System selaras UI Mockup, pola kode)
    │
    ▼
05-development (Roadmap fase pengerjaan, konvensi & DoD, Task Backlog siap eksekusi, Prompt Guide)
    │
    ▼
06-modules (Spesifikasi lengkap 4 modul final: README, PRD, Domain, Workflow, Auth, Spec + ERD)
```

---

## 3. Deterministic Reading Order (Urutan Baca Wajib)

### Tahap A — Fondasi Visi & Domain
1. [`01-vision/vision.md`](./01-vision/vision.md) — Tujuan sistem, profil mitra MA Al-Islamiyah Danawarih, scope final 4 modul, dan prinsip Non-AI deterministik.
2. [`02-domain/glossary.md`](./02-domain/glossary.md) — Kamus istilah baku madrasah, presensi, keuangan, dan teknis.
3. [`02-domain/roles-and-actors.md`](./02-domain/roles-and-actors.md) — Pemetaan 7 aktor (`admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student`, `public_visitor`) beserta generalisasi `Pengguna Terautentikasi` & `Pelaku Presensi`.
4. [`02-domain/module-map.md`](./02-domain/module-map.md) — Pemetaan kapabilitas ke **4 Modul Bisnis + Shared Core**.
5. [`02-domain/business-rules.md`](./02-domain/business-rules.md) — Aturan bisnis makro (`RULE-001` s/d `RULE-008`).

### Tahap B — Arsitektur & Standar Teknis
6. [`03-architecture/system-overview.md`](./03-architecture/system-overview.md) — Desain *Single-School Modular Monolith* 3 Lapisan (*Client, Application, Data & Storage*) dan struktur folder Laravel + Vue.
7. [`03-architecture/auth-and-rbac.md`](./03-architecture/auth-and-rbac.md) — Autentikasi terpadu, 6 peran RBAC (`spatie/laravel-permission`), respons `HTTP 403`, dan reset sandi terverifikasi Admin/TU.
8. [`03-architecture/geofencing-and-scan-spec.md`](./03-architecture/geofencing-and-scan-spec.md) — Spesifikasi Haversine (`<= 100 m`, akurasi `<= 50 m`), QR alternatif, Scan Piket Non-HP, dan input manual surat fisik*.
9. [`03-architecture/integration-flows.md`](./03-architecture/integration-flows.md) — Kontrak aliran data baca-saja lintas 4 modul.
10. [`04-technology/tech-stack.md`](./04-technology/tech-stack.md) — Daftar teknologi dan paket resmi Backend & Frontend.
11. [`04-technology/database-standards.md`](./04-technology/database-standards.md) — Standar penamaan tabel, Foreign Key, Enum `snake_case`, indeks komposit `(user_id, attendance_date, type)`, dan `DB::transaction()`.
12. [`04-technology/ui-ux-standards.md`](./04-technology/ui-ux-standards.md) — Standar UI desktop/mobile/publik sesuai `UI_Mockup_SIM_Madrasah`.
13. [`04-technology/design-system.md`](./04-technology/design-system.md) — Token warna Emerald/Slate/Semantic, komponen tabel + kebab `⋮`, modal detail, matriks jadwal, dan `ConfirmDialog`.
14. [`04-technology/code-patterns.md`](./04-technology/code-patterns.md) — Pola kode baku Laravel Modular Monolith & Vue 3 + TypeScript + Inertia.
15. [`05-development/roadmap-phases.md`](./05-development/roadmap-phases.md) — Urutan fase pengerjaan Fase 0 hingga Fase 5.
16. [`05-development/conventions.md`](./05-development/conventions.md) — Konvensi kode, Git workflow, quality gates, dan *Definition of Done*.
17. [`05-development/local-setup-and-https-guide.md`](./05-development/local-setup-and-https-guide.md) — Panduan install Laravel di folder existing, paket Composer/NPM, akun demo, uji GPS/QR HP via HTTPS, & bukti Bab IV.
18. [`05-development/task-backlog.md`](./05-development/task-backlog.md) — Checklist task implementasi konkret per modul lengkap dengan halaman Vue & pengujian.
19. [`05-development/verification-and-testing-guide.md`](./05-development/verification-and-testing-guide.md) — Panduan verifikasi 4 gerbang, audit Design System, perintah test terminal, dan cek browser setelah selesai 1 task.
20. [`05-development/senior-review-guide.md`](./05-development/senior-review-guide.md) — Panduan **Senior Developer Code Review & Adversarial QA** (6 pilar audit, mekanisme subagent *fresh context*, & format verdict `APPROVED`/`CHANGES REQUESTED`).
21. [`05-development/git-workflow-guide.md`](./05-development/git-workflow-guide.md) — Panduan langkah demi langkah Git (`1 Task = 1 Branch`, Conventional Commits, merge ke `dev`/`main`, & recovery cheatsheet).
22. [`05-development/prompt-guide.md`](./05-development/prompt-guide.md) — Panduan & template prompt umum serta perubahan fitur.
23. [`05-development/task-prompts-playbook.md`](./05-development/task-prompts-playbook.md) — **Playbook Prompt Siap Copas untuk 31 Task** (mulai kerjakan, verifikasi + cek browser otomatis, senior review, hingga judul commit baku).

### Tahap C — Spesifikasi Per Modul Bisnis (`06-modules/`)
Setiap modul di `06-modules/{nama-modul}/` memiliki urutan baca standar:
`README.md` → `prd.md` → `domain-model.md` → `workflows.md` → `authorization-matrix.md` → `implementation-spec.md`

| Kode Modul | Nama Modul | Cakupan Utama | Status |
| :--- | :--- | :--- | :--- |
| `academic-management` | Manajemen Akademik Dasar | Data Induk Siswa (`284`), GTK (`28`), Rombel (`8`), Mapel, Tahun Ajaran, Import Excel/CSV, Kartu QR PDF, Susun Jadwal Anti-Bentrok, Lihat Jadwal | Ready |
| `attendance-geofencing` | Manajemen Presensi & Geofencing | Presensi Harian GPS Haversine (`<= 100 m`) & QR Alternatif, Scan QR Piket Non-HP, Input Manual Surat Fisik*, Presensi Mapel, Riwayat Saya, Rekap Terpisah Siswa & Guru (Harian/Bulanan + Koreksi TU + Ekspor PDF/Excel) | Ready |
| `finance-management` | Manajemen Keuangan Simpel | Jenis Tagihan, Generate Tagihan Massal (kontrak Akademik), Catat Pembayaran Manual Loket TU (`Belum Lunas`/`Cicil`/`Lunas`), Koreksi Status + Audit Log, Kuitansi & Rekap Tunggakan PDF/Excel, Laporan Read-Only Kepsek, Portal Tagihan Siswa | Ready |
| `public-website` | Website Publik Ringkas | CMS TU (Berita Berkategori + Foto Sampul, Profil/Visi Misi/Kontak), Portal Publik Non-Login (Beranda, Profil, Direktori GTK Sinkron Read-Only, Berita & Detail, Peta OSM) | Ready |

---

### Tahap D — Dokumen Formal Terpadu & QA (`07-formal-documents/`)
*(Disiapkan untuk kebutuhan dokumentasi akademik/skripsi, QA, dan serah terima mitra — diturunkan konsisten dari Tahap A–C, juga tersedia dalam versi Word `.docx` di `D:\SEM 7\Dokumen_Formal_SIM_Madrasah\`):*

1. [`07-formal-documents/01-PRD-Master.md`](./07-formal-documents/01-PRD-Master.md) — **Product Requirements Document (Master PRD)** terpadu Core & 4 modul.
2. [`07-formal-documents/02-SRS-Master.md`](./07-formal-documents/02-SRS-Master.md) — **Software Requirements Specification (SRS)** standar `FR-*` / `NFR-*` & Matriks Keterlacakan (*RTM*).
3. [`07-formal-documents/03-SDD-Master.md`](./07-formal-documents/03-SDD-Master.md) — **Software Design Document (SDD)** arsitektur, `AcademicReadContract`, 16 tabel, RBAC, & Design System.
4. [`07-formal-documents/04-Test-Cases-and-UAT-Master.md`](./07-formal-documents/04-Test-Cases-and-UAT-Master.md) — **Master Black-Box Test Cases (`56 Kasus`) & Checklist UAT Mitra**.
