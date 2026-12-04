# Technology Stack Specification

## Metadata

- **Document Title**: Technology Stack Specification
- **Document ID**: `tech-stack`
- **Archetype**: `Standard`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Backend, Frontend, Infrastructure, Testing`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menetapkan daftar teknologi dan pustaka resmi untuk **SIM Madrasah Terintegrasi (MA Al-Islamiyah Danawarih)** pada 3 lapisan arsitektur (*Client, Application, Data & Storage*) dengan pendekatan **Non-AI deterministik**.

---

## 2. Core Application Stack (3 Lapisan)

| Lapisan | Teknologi Resmi | Peran Teknis |
| :--- | :--- | :--- |
| **Client Layer (Frontend SPA)** | **Vue 3** (`<script setup lang="ts">`) + **TypeScript** + **Inertia.js** | Halaman internal desktop & responsif mobile terpadu tanpa membangun REST API terpisah. |
| **Styling & Typography** | **Tailwind CSS v4** + **Plus Jakarta Sans** (`@fontsource/plus-jakarta-sans` offline) + **Lucide Icons** + Komponen Design System | Konsistensi visual Emerald/Slate selaras `UI_Mockup_SIM_Madrasah` (Modal, Kebab `ActionMenu`, `ConfirmDialog`, `DataTable`, Toast internal `AppToast`). |
| **Routing Type-Safety** | **Laravel Wayfinder** *(atau Ziggy)* | Memanggil route controller Laravel dari Vue tanpa hardcoded string URL manual. |
| **Application Layer (Backend)** | **PHP `>= 8.2`**, **Laravel 11 / Laravel 12** | Struktur Modular Monolith (`app/Core` + 4 modul di `app/Modules`), rumus Haversine server-side, cek bentrok jadwal, dan kontrak baca-saja. |
| **Data & Storage Layer** | **MySQL 8.0+ / MariaDB 10.6+** + **Local File Storage** | *Single relational schema* dengan transaksi ACID (`DB::transaction()`), indeks komposit unik, serta penyimpanan lokal untuk QR, gambar sampul berita, dan file ekspor. |

---

## 3. Specialized Libraries (Pustaka Khusus Domain)

| Kebutuhan Fitur | Paket / API Resmi | Digunakan pada Modul |
| :--- | :--- | :--- |
| **RBAC 6 Peran Internal** | `spatie/laravel-permission` | Shared Core (`auth-rbac`) — penegakan `HTTP 403 Forbidden` pada `admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student`. |
| **Geolocation & Peta Interaktif** | **Browser Geolocation API** (`navigator.geolocation`) + **Leaflet.js** + **OpenStreetMap (OSM)** | `settings` (konfigurasi titik & lingkaran radius `100 m`), `attendance-geofencing` (koordinat GPS & akurasi sinyal), dan `public-website` (peta lokasi madrasah gratis tanpa API key). |
| **Generate & Scan QR Code** | Backend: `chillerlan/php-qrcode`<br>Frontend: `html5-qrcode` | `academic-management` (token QR siswa & cetak Kartu QR) dan `attendance-geofencing` (Scan Kartu QR mandiri / Loket Piket `< 2 detik`). |
| **Ekspor PDF Resmi** | `barryvdh/laravel-dompdf` | `academic-management` (Kartu QR Satuan/Massal A4), `attendance-geofencing` (Rekap Presensi Siswa/Guru Harian & Bulanan), `finance-management` (Kuitansi Pembayaran & Rekap Tunggakan). |
| **Import & Ekspor Excel/CSV** | `maatwebsite/excel` *(v4.x untuk Laravel 12+ / PHP 8.4)* | `academic-management` (Import massal Siswa & GTK dengan pratinjau + skip duplikat), `attendance-geofencing` (Ekspor Rekap `.xlsx`), `finance-management` (Ekspor Rekap Tunggakan `.xlsx`). |
| **Testing & Quality Gate** | **Pest PHP**, Laravel Pint, ESLint, Prettier, `vue-tsc` | Verifikasi otomatis Haversine `<= 100 m`, anti-bentrok `422`, `403` RBAC, transaksi ACID keuangan, dan kebersihan tipe TypeScript. |

---

## 4. Batasan Non-AI & Kebutuhan HTTPS

- **Tanpa AI / LLM**: Tidak ada pemanggilan OpenAI/Gemini/LLM eksternal maupun model *Computer Vision* (kamera hanya digunakan `html5-qrcode` untuk membaca string `qr_token` secara deterministik).
- **Wajib HTTPS / SSL di Produksi**: Browser memblokir `navigator.geolocation` dan kamera `getUserMedia` pada protokol HTTP biasa (hanya diizinkan di `localhost` saat dev atau HTTPS di server produksi).
