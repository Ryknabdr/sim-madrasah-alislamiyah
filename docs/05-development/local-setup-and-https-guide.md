# Local Setup, Demo Data & HTTPS Testing Guide

## Metadata

- **Document Title**: Local Setup, Demo Data & HTTPS Testing Guide
- **Document ID**: `dev-local-setup-https`
- **Archetype**: `Guideline`
- **Version**: `1.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Developer, Environment Setup, UAT Mitra & Pengujian HP`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menjadi panduan operasional agar fase inisialisasi proyek (`CORE-TSK-01`), instalasi paket resmi, penyusunan seeder uji (`REL-TSK-01`), serta pengujian GPS & kamera QR pada perangkat HP (`ATT-TSK-02`, `ATT-TSK-04`, `REL-TSK-03`) berjalan mulus tanpa kebingungan di tengah jalan.

---

## 2. Langkah Inisialisasi Laravel ke Folder Proyek (`CORE-TSK-01`)

Karena folder `D:\SEM 7\PROJECT MITRA` saat ini sudah berisi [`AGENTS.md`](../../AGENTS.md), `docs/`, `.agents/skills/`, dan logo resmi `public/images/logo-madrasah.png` (belum menjadi repo Git), **amankan dokumentasi & aset dulu sebelum menyalin kerangka Laravel**:

### Langkah 0 — Commit Pengaman Dokumentasi & Aset Awal
Jalankan di dalam `D:\SEM 7\PROJECT MITRA`:
```powershell
git init -b main
git add AGENTS.md docs .agents public
git commit -m "docs(core): initialize ssot documentation, agent skills, and school logo"
```

### Langkah 1 — Install Kerangka Laravel ke Folder Sementara & Pindahkan Aman
> **Catatan Toolchain Windows:** Jika perintah `laravel` belum tersedia di `PATH`, gunakan **Jalur A** *(disarankan agar scaffolding Inertia Vue + TypeScript + Vite + Wayfinder + Pest langsung jadi)* atau **Jalur B** *(Laravel polos lalu dikonfigurasi di `CORE-TSK-01`)*.

```powershell
# JALUR A (Disarankan — pasang installer resmi Laravel sekali saja):
composer global require laravel/installer
cd "D:\SEM 7"
laravel new sim-madrasah-temp --vue --pest

# --- ATAU JALUR B (Tanpa installer global — scaffold Vite/TS/Inertia/Pest manual pada CORE-TSK-01) ---
# cd "D:\SEM 7"
# composer create-project laravel/laravel sim-madrasah-temp

# Lalu pindahkan ke "PROJECT MITRA" tanpa menimpa AGENTS.md, docs/, .agents/, public/images/logo-madrasah.png, dan .git/:
robocopy "D:\SEM 7\sim-madrasah-temp" "D:\SEM 7\PROJECT MITRA" /E /MOVE /XC /XN /XO
rmdir "D:\SEM 7\sim-madrasah-temp"
```

---

## 3. Daftar Paket Resmi (`composer` & `npm`)

Jalankan di dalam `D:\SEM 7\PROJECT MITRA`:

### A. Backend PHP (Laravel 11 / 12 — Terverifikasi di `PHP 8.4`)
```powershell
# Otorisasi RBAC, QR Generator, PDF & Excel (Laravel Excel v4 mendukung PHP 8.3+/8.4), Inertia, Wayfinder
composer require inertiajs/inertia-laravel spatie/laravel-permission chillerlan/php-qrcode barryvdh/laravel-dompdf maatwebsite/excel laravel/wayfinder

# Quality tools (dev) — lewati bagian pest jika sudah terpasang dari starter kit --pest
composer require --dev pestphp/pest pestphp/pest-plugin-laravel laravel/pint

# Publish config & migration Spatie RBAC, serta inisialisasi Pest bila belum ada tests/Pest.php:
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
# (Jika belum pakai --pest sebelumnya): php artisan pest:install
```

### B. Frontend Vue 3 + TypeScript + Tailwind v4
```powershell
# Paket UI, ikon, font lokal offline (@fontsource), scanner QR, dan peta OSM
# Catatan:
# - Pakai @inertiajs/vue3 (v3 agar selaras dengan skill .agents/skills/inertia-vue-development)
# - Toast memakai komponen internal AppToast.vue di Design System (tanpa library toast eksternal)
npm install @inertiajs/vue3@^3.0 vue reka-ui lucide-vue-next @fontsource/plus-jakarta-sans html5-qrcode leaflet
npm install -D typescript vue-tsc @vitejs/plugin-vue @tailwindcss/vite tailwindcss @laravel/vite-plugin-wayfinder @types/leaflet eslint prettier
```
*(Bila plugin Vite Wayfinder tidak dipakai di `vite.config.ts`, jalankan `php artisan wayfinder:generate --no-interaction` setiap menambah/mengubah route Laravel.)*

---

## 4. Konfigurasi `.env`, DB Testing (`SQLite` vs `MySQL`), Timezone & Aset Sekolah

Pastikan pengaturan dev utama pada `.env` dan `config/app.php`:

```env
APP_NAME="SIM Madrasah MA Al-Islamiyah Danawarih"
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sim_madrasah
DB_USERNAME=root
DB_PASSWORD=
```

### Lingkungan Pengujian (`phpunit.xml`) & Aset Visual
- **Pest Feature Tests (`php artisan test`)**: Pastikan `phpunit.xml` mengaktifkan `<env name="DB_CONNECTION" value="sqlite"/>` dan `<env name="DB_DATABASE" value=":memory:"/>` agar test berjalan cepat & terisolasi tanpa menghapus data MySQL dev. Karena itu, **seluruh migration dilarang memakai sintaks raw SQL khusus MySQL** yang tidak kompatibel dengan SQLite.
- **Database MySQL (`sim_madrasah`)**: Buat database kosong `sim_madrasah` di MySQL Laragon (`mysql-8.0.30-winx64`), lalu jalankan inisialisasi penyimpanan lokal & migrasi:
```powershell
php artisan storage:link
php artisan migrate
```
- **Aset Visual & Logo Madrasah**: Logo resmi **MA Al-Islamiyah Danawarih** sudah tersimpan di `public/images/logo-madrasah.png` (PNG transparan) untuk dipakai di layout, website publik, dan kop PDF; tetap sediakan **emblem SVG fallback** di komponen agar aman. Referensi visual interaktif tersedia di `D:\SEM 7\baruuts\UI_Mockup_SIM_Madrasah\`.

---

## 5. Acuan Akun Demo & Parameter Standar (`REL-TSK-01`)

Agar konsisten dengan prototipe `UI_Mockup_SIM_Madrasah`, Seeder awal (`DatabaseSeeder`) menggunakan data uji standar berikut (password dev standar: `password123`):

| Peran (`spatie role`) | Email / Pengenal Login | Nama / Contoh Peran Uji | Mode Presensi |
| :--- | :--- | :--- | :--- |
| `admin` | `admin@maalislamiyah.sch.id` | Abdul Muiz, S.Kom. | — |
| `tu` | `tu.khadijah@maalislamiyah.sch.id` | Siti Khadijah, S.Pd. | — |
| `headmaster` | `kepsek@maalislamiyah.sch.id` | H. Ahmad Fauzi, M.Pd.I. | — |
| `treasurer` | `bendahara@maalislamiyah.sch.id` | Nurul Hidayah, S.E. | — |
| `teacher` | `guru.ridwan@maalislamiyah.sch.id` | Ahmad Ridwan, S.Pd. | `mobile_gps` |
| `student` (GPS) | `202610014@siswa.sch.id` (NISN `0081245901`) | M. Rizky Pratama (`X-A`) | `mobile_gps` |
| `student` (Non-HP QR) | `202610015@siswa.sch.id` (NISN `0081245902`) | Siti Aisyah Nurhaliza (`X-A`) | `qr_piket` (`QR-26-002`) |

*(Catatan: pada `DatabaseSeeder`, kolom `users.username` untuk GTK diisi `NIP` dan untuk Siswa diisi `NISN` sesuai aturan `auth-and-rbac.md`.)*

### Parameter Default `school_settings`
- **Alamat Resmi:** `Jl. Ki Gede Sebayu, RT.04/RW.04, Dukuhkandang, Danawarih, Kec. Balapulang, Kabupaten Tegal, Jawa Tengah 52464` *(Plus Code `W4GJ+PJ2`)*
- **Koordinat Pusat:** `-7.073237`, `109.131516` *(tervalidasi dari Plus Code `W4GJ+PJ2` / `6P4FW4GJ+PJ2`; kalibrasi mikro opsional di lokasi MA Al-Islamiyah Danawarih saat UAT)*
- **Radius Geofencing (`geofence_radius_meters`):** `100` meter
- **Batas Akurasi GPS (`max_gps_accuracy_meters`):** `50` meter
- **Jam Operasional (`check_in_time` / `check_out_time`):** `07:00` / `14:00` WIB
- **Token QR Gerbang Madrasah (`gate_qr_token`):** `GATE-MA-DANAWARIH` *(dipakai pada Tab QR Mandiri `DailyCheckIn.vue`)*

### Distribusi Baku Seeder Skala Riil (`REL-TSK-01`: 284 Siswa, 28 GTK, 8 Rombel)
- **8 Rombongan Belajar (Total = 284 Siswa Aktif):**
  - Tingkat X: `X-A` (`36` siswa), `X-B` (`35` siswa)
  - Tingkat XI: `XI-IPA` (`36` siswa), `XI-IPS` (`35` siswa), `XI-Agama` (`35` siswa)
  - Tingkat XII: `XII-IPA` (`36` siswa), `XII-IPS` (`36` siswa), `XII-Agama` (`35` siswa)
- **Proporsi Mode Presensi:** Campuran `mobile_gps` (~70–85%) dan `qr_piket` (~15–30%, khususnya siswa pondok non-HP), seluruhnya otomatis memiliki `qr_token` unik.
- **28 GTK Aktif:** Mencakup `1` Kepala Madrasah, `2` Staf Tata Usaha, `1` Bendahara, dan `24` Guru Mata Pelajaran (termasuk Wali Kelas untuk 8 rombel).

---

## 6. Panduan Menguji GPS & Kamera QR di HP Asli (**Wajib HTTPS**)

> [!CAUTION]
> Browser HP modern (`Chrome Android`, `Safari iOS`, `Brave`) **memblokir `navigator.geolocation` dan kamera `html5-qrcode`** jika diakses lewat HTTP biasa melalui IP LAN seperti `http://192.168.1.10:8000`. API tersebut hanya diizinkan pada `http://localhost` (laptop) atau **`https://...`**.

### Opsi Uji di HP Asli
1. **Pakai HTTPS Tunnel Sementara Saat Dev (Paling Praktis):**
   - **Cloudflare Quick Tunnel:** `cloudflared tunnel --url http://127.0.0.1:8000` → menghasilkan URL `https://*.trycloudflare.com` instan untuk dibuka di browser HP.
   - **Ngrok:** `ngrok http 8000` → menghasilkan URL `https://*.ngrok-free.app`.
2. **Pakai SSL Lokal (Laragon / Laravel Herd):**
   - Aktifkan **Auto SSL / HTTPS** pada virtual host (misal `https://sim-madrasah.test`) jika diakses dari komputer yang sama.
3. **Kalibrasi Lapangan di Sekolah (`REL-TSK-03`):**
   - Buka halaman `/admin/settings` dari HP Admin tepat di titik tengah halaman **MA Al-Islamiyah Danawarih** untuk mengambil koordinat asli, lalu tes absen di **ruang kelas terjauh** guna memastikan tidak terjadi false-reject akibat *indoor GPS drift*.

---

## 7. Checklist Dokumentasi Bukti Skripsi (Bab IV) & UAT Mitra

Setiap selesai 1 Fase pada [`roadmap-phases.md`](./roadmap-phases.md), simpan artefak bukti ini agar penyusunan Bab IV Skripsi langsung siap:
1. Tangkap layar terminal hasil **`php artisan test`** (menunjukkan jumlah passed tests & assertions).
2. Tangkap layar halaman desktop & mobile (`390px`) untuk setiap peran utama.
3. Lakukan uji skenario UAT 7 aktor bersama pihak sekolah (Admin set geofencing → TU impor & susun jadwal + cetak QR → Guru piket scan QR & absen mapel → Siswa absen GPS & cek Portal Tagihan → Bendahara catat cicil/lunas & kuitansi → Kepsek tinjau Read-Only → Pengunjung buka Website Publik).
