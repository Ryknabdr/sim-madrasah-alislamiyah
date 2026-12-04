# Git Workflow & Branching Guide — SIM Madrasah

## Metadata

- **Document Title**: Git Workflow & Branching Guide
- **Document ID**: `dev-git-workflow-guide`
- **Archetype**: `Guideline`
- **Version**: `1.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Developer & AI Coding Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose & Prinsip Utama

Dokumen ini menjadi panduan praktis langkah demi langkah penggunaan **Git & Branching** selama pengembangan **MA Al-Islamiyah Danawarih** (mengadaptasi alur [`git-workflow-standard.md`] DesaOS ke skala 1 developer / tim kecil agar riwayat kerja rapi, aman untuk demo, dan mudah di-*rollback*).

### Tiga Aturan Emas
1. **`1 Task ID = 1 Branch`:** Setiap task pada [`task-backlog.md`](./task-backlog.md) dikerjakan di branch terpisah dari `dev` (bukan langsung di `main` atau `dev`).
2. **`main` Selalu Stabil:** Branch `main` hanya menerima merge dari `dev` ketika 1 fase sudah teruji penuh dan siap didemokan ke dosen/mitra.
3. **No `--no-verify`:** Dilarang melewati pengecekan linter/quality gate (`pint`, `vue-tsc`, `php artisan test`) saat melakukan commit.

---

## 2. Inisialisasi Awal Repo (`CORE-TSK-01` Saja)

Dijalankan **sekali saja** saat memulai proyek Laravel + docs di `D:\SEM 7\PROJECT MITRA`:

```powershell
# 0. Commit pengaman dokumentasi, skills & logo resmi SEBELUM menyalin kerangka Laravel:
git init -b main
git add AGENTS.md docs .agents public
git commit -m "docs(core): initialize ssot documentation, agent skills, and school logo"

# 1. Setelah instalasi kerangka Laravel (CORE-TSK-01) & lulus Quality Gate:
git add .
git commit -m "chore(core): [CORE-TSK-01] initialize laravel inertia vue modular monolith skeleton"

# 2. Buat branch integrasi pengembangan 'dev'
git checkout -b dev

# 3. Hubungkan ke remote GitHub resmi & push main + dev
git remote add origin https://github.com/Ryknabdr/sim-madrasah-alislamiyah.git
git push -u origin main
git push -u origin dev
```

---

## 3. Siklus Git Wajib per Task (`CORE-TSK-02` s/d `REL-TSK-03`)

```text
[dev up-to-date] ──► [Buat Branch feature/...] ──► [Coding + 4 Gerbang Verifikasi]
                                                               │
                                                               ▼
[Cleanup git branch -d] ◄── [Merge / PR Squash ke dev] ◄── [Commit Conventional]
```

### Langkah 1 — Mulai dari `dev` Terbaru
```powershell
git checkout dev
# Jika pakai remote GitHub:
git pull origin dev
```

### Langkah 2 — Buat Branch Baru untuk 1 Task ID
Gunakan format `<type>/<task-id>-<short-kebab>` sesuai [`conventions.md`](./conventions.md#L33-L41):
```powershell
# Contoh Task Fitur:
git checkout -b feature/acd-tsk-06-schedule-conflict

# Contoh Perbaikan Bug:
git checkout -b fix/fin-tsk-03-paid-validation

# Contoh Update Docs:
git checkout -b docs/attendance-physical-letter
```

### Langkah 3 — Kerjakan & Jalankan 4 Gerbang Verifikasi
Ikuti [`verification-and-testing-guide.md`](./verification-and-testing-guide.md):
1. Cek spec & boundaries modul (`domain-model.md`, `authorization-matrix.md`, `implementation-spec.md`).
2. Jalankan perintah audit Design System PowerShell (`0` temuan).
3. Jalankan `php artisan test`, `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`.
4. Cek visual Desktop & Mobile (`390px`) di browser.

### Langkah 4 — Self-Review & Commit Lokal
Pastikan tidak ada file sementara, file `.env`, atau file modul lain yang ikut berubah:
```powershell
git status
git diff
git add .
git commit -m "feat(academic): [ACD-TSK-06] implement schedule anti-conflict check and weekly matrix"
```
*(Boleh membuat lebih dari 1 commit di dalam branch fitur yang sama selama masih 1 scope Task ID, misalnya `feat(...)` lalu `test(...)`.)*

### Langkah 5 — Gabung ke `dev` & Hapus Branch Kerja

Pilih salah satu alur di bawah sesuai cara kerjamu:

- **Opsi 1 — Kerja Lokal (Tanpa Pull Request GitHub):**
  ```powershell
  git checkout dev
  git merge --no-ff feature/acd-tsk-06-schedule-conflict
  git branch -d feature/acd-tsk-06-schedule-conflict
  ```
  *(Jika pakai remote, lanjutkan `git push origin dev`.)*

- **Opsi 2 — Pakai Pull Request GitHub (Mirip DesaOS):**
  ```powershell
  git push -u origin feature/acd-tsk-06-schedule-conflict
  ```
  Lalu buka PR ke branch `dev` → cek status lulus → klik **Squash and Merge** → bersihkan branch lokal:
  ```powershell
  git checkout dev
  git fetch --prune origin
  git pull origin dev
  git branch -D feature/acd-tsk-06-schedule-conflict
  ```

---

## 4. Rilis ke Branch `main` (Tiap Selesai 1 Fase / Siap Demo)

Ketika seluruh task dalam satu fase (misal seluruh `Fase 1 Akademik` atau `Fase 2 Presensi`) selesai dan full regression test lulus:

```powershell
git checkout main
git merge --no-ff dev -m "chore(release): merge phase 1 academic-management into main"
git push origin main
git checkout dev
```

---

## 5. Cheatsheet Penanganan Situasi Darurat

| Situasi di Lapangan | Cara Memperbaiki dengan Aman |
| :--- | :--- |
| **Telanjur edit file saat masih berada di branch `dev` (belum di-commit)** | Langsung buat branch baru saat itu juga: `git checkout -b feature/{task-id}-{fitur}` — seluruh perubahan belum ter-commit otomatis ikut terbawa ke branch baru! |
| **Salah ketik judul commit terakhir (belum di-push)** | Perbaiki judul commit terakhir: `git commit --amend -m "feat(scope): [TSK-ID] judul baru"` |
| **Lupa memasukkan 1 file ke commit terakhir (belum di-push)** | Jalankan satu per satu: `git add nama_file` lalu `git commit --amend --no-edit` (berjalan baik di **CMD** maupun PowerShell). |
| **Error Pint / `vue-tsc` / Pest saat mau commit** | Jangan pakai `--no-verify`. Perbaiki kodenya dulu, jalankan ulang test, lalu commit normal. |
| **Ada perubahan kebutuhan dari dosen di tengah task** | Update file `docs/` terkait dulu dan commit dengan `docs(<scope>): ...` (atau pada commit awal branch task tersebut) sebelum ubah kode. |

---

## 6. Panduan Menggunakan CMD & GitHub Desktop

Seluruh perintah baris per baris pada dokumen ini (seperti `git checkout dev`, `git checkout -b ...`, `git add .`, `git commit -m "..."`) kompatibel langsung dengan **Command Prompt (`CMD`)**, PowerShell, maupun Git Bash.

### A. Catatan Khusus saat Memakai CMD (`cmd.exe`)
- **Jangan memakai titik koma (`;`)** untuk menggabungkan perintah di CMD karena CMD tidak mengenali `;` sebagai pemisah perintah; jalankan **satu perintah per baris** (atau pisahkan dengan `&&`).
- Di CMD, pastikan tetap menggunakan **tanda kutip ganda (`"..."`)** untuk pesan commit (`git commit -m "feat(academic): [ACD-TSK-02] ..."`), bukan tanda kutip tunggal (`'...'`).

### B. Alur Padanan di GitHub Desktop (Klik UI Tanpa Terminal)

1. **Tambahkan Repo ke GitHub Desktop**:
   - Buka GitHub Desktop → **`File → Add Local Repository...`** → pilih folder `D:\SEM 7\PROJECT MITRA` (atau **`File → Clone Repository...`** jika sudah di-push ke GitHub).
2. **Mulai Task Baru (`1 Task ID = 1 Branch`)**:
   - Pastikan dropdown **`Current Branch`** di bar atas berada di **`dev`**, lalu klik **`Fetch origin` / `Pull origin`** bila memakai remote.
   - Klik **`Current Branch` → `New Branch`** → isi nama branch (misal `feature/acd-tsk-06-schedule-conflict`), pastikan *"Create branch based on"* menunjuk ke **`dev`** → klik **`Create Branch`**.
   - *(Jika telanjur mengedit file di `dev` sebelum bikin branch, GitHub Desktop akan menanyakan opsi **"Bring my changes to feature/..."** — pilih opsi tersebut agar perubahan ikut terbawa rapi!)*
3. **Self-Review & Commit**:
   - Cek daftar file yang berubah di panel kiri (**Changes**) beserta diff-nya di sebelah kanan. Pastikan tidak ada file di luar modul yang tidak semestinya berubah.
   - Pada kolom **`Summary (required)`** di pojok kiri bawah, ketik judul commit sesuai standar:  
     `feat(academic): [ACD-TSK-06] implement schedule anti-conflict check and weekly matrix`
   - Klik **`Commit to feature/...`** *(tetap pastikan `php artisan test`, `pint`, dan `vue-tsc` sudah dijalankan di terminal sebelum menekan Commit)*.
4. **Push & Gabung ke `dev`**:
   - Klik **`Publish branch`** (atau **`Push origin`**) di bar atas untuk mengunggah ke GitHub.
   - **Jika pakai Pull Request (seperti DesaOS):** Klik **`Preview Pull Request` / `Create Pull Request`**, pilih base branch **`dev`** → setelah aman klik **`Squash and Merge`** di GitHub → balik ke GitHub Desktop, ganti **`Current Branch`** ke **`dev`**, klik **`Pull origin`**, lalu hapus branch lama (**`Branch → Delete...`**).
   - **Jika merge langsung lokal tanpa PR:** Pindahkan **`Current Branch`** ke **`dev`** → buka menu **`Branch → Merge into current branch...`** → pilih branch `feature/...` → klik **`Create a merge commit`** (atau **`Squash and merge`**) → klik **`Branch → Delete...`** pada branch fitur tadi.
5. **Rilis Demo ke `main` (Akhir Fase):**
   - Ubah **`Current Branch`** ke **`main`** → klik **`Branch → Merge into current branch...`** → pilih **`dev`** → **`Push origin`** → kembalikan **`Current Branch`** ke **`dev`** sebelum mulai fase berikutnya.
