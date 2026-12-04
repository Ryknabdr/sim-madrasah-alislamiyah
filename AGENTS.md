# AGENTS — MA Al-Islamiyah Danawarih Project Context Orchestrator

Dokumen ini menjadi panduan wajib bagi seluruh pengembang dan AI Assistant yang bekerja di repositori proyek **Sistem Informasi Manajemen Madrasah Terintegrasi (MA Al-Islamiyah Danawarih)**.

---

## 1. Documentation First (Source of Truth)

Sebelum menulis atau mengubah kode fitur apa pun, AI Assistant dan pengembang **WAJIB** membaca dokumentasi resmi di folder `docs/`:

1. Mulai dari [`docs/README.md`](./docs/README.md) untuk memahami peta dokumentasi dan urutan baca deterministik.
2. Muat lapisan fondasi sesuai kebutuhan tugas:
   - Visi & Batasan Scope: [`docs/01-vision/vision.md`](./docs/01-vision/vision.md)
   - Domain, Istilah, Aktor, & Aturan Bisnis: `docs/02-domain/`
   - Arsitektur, RBAC, Geofencing/QR, & Alur Integrasi: `docs/03-architecture/`
   - Standar Teknologi, DB, UI/UX, Design System, & Pola Kode: `docs/04-technology/`
   - Roadmap, Backlog, Prompt Guide, & Konvensi Kerja: `docs/05-development/`
3. Saat mengerjakan salah satu dari **4 modul bisnis final**, wajib membaca paket lengkap 6 berkas pada `docs/06-modules/{nama-modul}/` secara berurutan:
   `README.md` → `prd.md` → `domain-model.md` → `workflows.md` → `authorization-matrix.md` → `implementation-spec.md`.

Empat modul bisnis resmi:
- `academic-management`
- `attendance-geofencing`
- `finance-management`
- `public-website`

Ditopang **Shared Core (`app/Core/`)**: `auth-rbac`, `settings`, `media`, dan `audit_logs`.

---

## 2. Project Invariants (Aturan Mutlak)

1. **Single-School Modular Monolith**: Aplikasi dibangun khusus untuk **MA Al-Islamiyah Danawarih** (skala awal `284` siswa, `28` GTK, `8` rombel) dalam satu repositori dan satu unit deployment (*single relational schema*), tanpa kompleksitas *multi-tenant SaaS* atau *microservices*.
2. **Respect Module Boundaries (Read-Only Contracts)**: Modul dilarang melakukan query tulis langsung (`create/update/delete`) atau query lintas tabel sembarangan ke tabel milik modul lain; gunakan Service/Contract baca-saja atau Action resmi modul pemilik data.
3. **Deterministic Non-AI System**: Seluruh logika bisnis inti berjalan **deterministik tanpa model AI atau API LLM eksternal** (jarak GPS pakai rumus Haversine di server, anti-bentrok & anti-absen ganda pakai validasi + indeks unik DB, transaksi keuangan pakai ACID `DB::transaction()`).
4. **Strict Geofencing & Non-HP Inclusivity**:
   - Presensi harian HP pribadi (`mobile_gps`) wajib divalidasi di server terhadap titik koordinat sekolah, batas radius (default `100 m`), dan batas akurasi sinyal (default `<= 50 m`) — *hard reject* `HTTP 422` jika di luar radius/akurasi buruk.
   - Siswa yang tidak membawa HP tetap terfasilitasi melalui **Scan Kartu QR oleh Guru Piket (`qr_piket`)** serta pencatatan **Izin/Sakit manual berdasarkan surat fisik orang tua (`manual_piket`)**. Tidak ada form pengajuan izin online oleh siswa.
   - Rekap presensi **Siswa** dan **Guru** wajib dipisah dengan dukungan mode **Harian** dan **Bulanan** serta ekspor **PDF/Excel**.
5. **Simple Cash-Based Finance (Non-Payment Gateway)**: Pembayaran SPP/iuran tetap dilakukan **tunai di loket TU**. Modul `finance-management` mengelola tarif, generate tagihan massal via kontrak akademik, pencatatan status (`Belum Lunas`, `Cicil`, `Lunas`), koreksi status wajib ber-Audit Log dalam `DB::transaction()`, cetak Kuitansi PDF, laporan Read-Only Kepala Sekolah, dan Portal Tagihan Siswa.
6. **Configurable School Policies**: Koordinat GPS, radius geofencing (`100 m`), batas akurasi GPS (`50 m`), jam masuk (`07:00`) dan pulang (`14:00`), serta tahun ajaran/semester aktif tidak boleh di-hardcode mati di kode; wajib berasal dari `settings` / master database.
7. **Tech Stack Consistency**: Laravel 11/12 (PHP `>= 8.2`) + Inertia.js + Vue 3 (`<script setup lang="ts">`) + TypeScript + Tailwind CSS v4 + MySQL 8.0+ / MariaDB 10.6+ sesuai `docs/04-technology/`.

---

## 3. AI Coding Guardrails (Larangan Teknis Demi Keseragaman)

Seluruh kode yang dihasilkan wajib mematuhi [`docs/04-technology/code-patterns.md`](./docs/04-technology/code-patterns.md):

- **No Business Logic in Controllers**: Logika mutasi, Haversine, cek bentrok jadwal, dan transaksi keuangan diletakkan di `Actions/` atau `Services/`, bukan di `Controller`.
- **No Silent Mutations**: Setiap endpoint mutasi yang redirect wajib mengirim flash message standar (`success`, `error`, `warning`, atau `info`).
- **No Native Browser Dialogs**: Dilarang menggunakan `window.confirm()`, `window.alert()`, atau `window.prompt()` di frontend Vue; wajib gunakan komponen `ConfirmDialog`.
- **Design System Single Entry**: Halaman bisnis (`resources/js/pages/**`) dilarang membuat tombol warna manual atau primitif mentah dialog; wajib memanggil `AppButton`, `AppModal`, `ConfirmDialog`, `ActionMenu` (kebab titik tiga `⋮`), `DetailList`, `StatusBadge`, `DataTable`, `AppPagination`, `AppToast`, `EmptyState`, dll. dari `@/components/design-system/*` sesuai [`design-system.md`](./docs/04-technology/design-system.md).
- **No Inline Domain Types in Pages**: Tipe data domain wajib didefinisikan di `resources/js/types/modules/{module}.ts` dan diimpor via `@/types`, bukan ditulis inline berulang di file `.vue`.
- **Strict Enum Standardization**: Status pada database disimpan sebagai `string` `snake_case`, dipetakan ke PHP Backed Enum (`PascalCase` cases, `snake_case` values).
- **Mandatory Audit & Authorization**: Setiap rute internal wajib menegakkan izin 6 role (`admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student`) lewat middleware/Policy (`HTTP 403 Forbidden`), dan aksi sensitif (koreksi status presensi TU, koreksi status bayar/reset tagihan Bendahara, perubahan setting geofencing, perubahan role RBAC) wajib mencatat `AuditLog`.

---

## 4. Workflow Aturan Perubahan

- Ikuti urutan pengerjaan pada [`docs/05-development/task-backlog.md`](./docs/05-development/task-backlog.md), prompt eksekusi siap copas pada [`docs/05-development/task-prompts-playbook.md`](./docs/05-development/task-prompts-playbook.md), serta alur branching/commit pada [`docs/05-development/git-workflow-guide.md`](./docs/05-development/git-workflow-guide.md).
- Panduan setup proyek tanpa menimpa dokumen, paket resmi, akun demo, dan pengujian HTTPS GPS/QR tersedia pada [`docs/05-development/local-setup-and-https-guide.md`](./docs/05-development/local-setup-and-https-guide.md).
- Setiap selesai mengerjakan 1 Task ID, jalankan pemeriksaan 4 gerbang pada [`docs/05-development/verification-and-testing-guide.md`](./docs/05-development/verification-and-testing-guide.md) serta **Senior Developer Review** pada [`docs/05-development/senior-review-guide.md`](./docs/05-development/senior-review-guide.md) (`.agents/skills/senior-code-reviewer/SKILL.md`) hingga berstatus `APPROVED` sebelum mencentang backlog dan merge ke `dev`.
- Saat mengerjakan kode Laravel, Inertia Vue 3, Tailwind CSS v4, Wayfinder, atau Pest Test, rujuk pula skill teknis pada `.agents/skills/`.
- Jika terdapat kebutuhan baru dari mitra atau dosen yang mengubah aturan bisnis/skema data, **perbarui dokumentasi di `docs/` terlebih dahulu** sebelum mengubah kode (lihat [`docs/05-development/prompt-guide.md`](./docs/05-development/prompt-guide.md)).
- Fitur dinyatakan selesai hanya jika memenuhi kriteria pada [`docs/05-development/conventions.md`](./docs/05-development/conventions.md).
