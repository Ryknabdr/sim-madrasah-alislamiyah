# Software Requirements Specification (SRS Master) — SIM Madrasah Terintegrasi

## Metadata Dokumen

| Atribut | Nilai Resmi |
| :--- | :--- |
| **Standar Acuan** | IEEE Std 830 / ISO/IEC/IEEE 29148 (Disesuaikan Konteks Skripsi & Mitra) |
| **Nama Sistem** | Sistem Informasi Manajemen Madrasah Terintegrasi — **MA Al-Islamiyah Danawarih** |
| **NPSN / Alamat** | `20364512` — Jl. Ki Gede Sebayu, RT.04/RW.04, Dukuhkandang, Danawarih, Balapulang, Kab. Tegal `52464` (`W4GJ+PJ2`) |
| **Versi Dokumen** | `1.0.0` |
| **Status** | `Ready for Development` |
| **Tanggal** | `2026-12-04` |

---

## 1. Pendahuluan

### 1.1 Tujuan Dokumen
Dokumen *Software Requirements Specification (SRS)* ini menetapkan secara formal, rinci, dan terukur seluruh **Kebutuhan Fungsional (`FR`)**, **Kebutuhan Antarmuka Eksternal**, **Kebutuhan Non-Fungsional (`NFR`)**, serta **Matriks Keterlacakan (*Traceability Matrix*)** untuk pengembangan **SIM Madrasah Terintegrasi (MA Al-Islamiyah Danawarih)** sebelum fase pengkodean.

### 1.2 Ruang Lingkup Perangkat Lunak
Sistem merupakan aplikasi web terpadu berbasis **Single-School Modular Monolith** (Laravel 11/12 + Inertia.js v3 + Vue 3 TypeScript + Tailwind CSS v4 + MySQL 8.0+/MariaDB) yang terdiri atas **Shared Core** dan **4 Modul Bisnis** (`academic-management`, `attendance-geofencing`, `finance-management`, `public-website`), berjalan secara **100% deterministik (Non-AI)**.

### 1.3 Definisi, Akronim, dan Singkatan

| Istilah | Definisi |
| :--- | :--- |
| **GTK** | Guru dan Tenaga Kependidikan (`28` personel di MA Al-Islamiyah Danawarih). |
| **Rombel** | Rombongan Belajar / kelas (`8` rombel: `X-A`, `X-B`, `XI-IPA`, `XI-IPS`, `XI-Agama`, `XII-IPA`, `XII-IPS`, `XII-Agama`). |
| **RBAC** | *Role-Based Access Control* menggunakan `spatie/laravel-permission` untuk 6 role internal. |
| **Geofencing Haversine** | Validasi koordinat GPS perangkat terhadap titik pusat madrasah menggunakan rumus jarak lingkaran besar Haversine di server (`R = 6.371.000 m`). |
| **`qr_piket` & `manual_piket`** | Metode pencatatan kehadiran untuk siswa non-HP via scan Kartu QR oleh Guru Piket (`qr_piket`) dan pencatatan `Izin*`/`Sakit*` berdasarkan surat fisik orang tua (`manual_piket`). |
| **`AcademicReadContract`** | Antarmuka layanan baca-saja (*Read-Only Contract*) yang mengekspos data akademik ke modul lain tanpa akses tulis langsung. |

### 1.4 Dokumen Referensi
Seluruh spesifikasi dalam SRS ini selaras dengan:
- [`01-PRD-Master.md`](./01-PRD-Master.md) dan [`docs/01-vision/vision.md`](../01-vision/vision.md)
- [`docs/02-domain/business-rules.md`](../02-domain/business-rules.md) (`RULE-001` s/d `RULE-008`)
- [`docs/03-architecture/`](../03-architecture/) dan [`docs/04-technology/`](../04-technology/)
- Spesifikasi 4 modul bisnis di [`docs/06-modules/`](../06-modules/)

---

## 2. Deskripsi Umum (*Overall Description*)

### 2.1 Perspektif Sistem & Batasan Arsitektur
```text
[Browser Desktop / Mobile 390px + Geolocation & Camera]
                        │ HTTPS + Inertia/Vue 3 TS
                        ▼
[Laravel 11/12 Application Layer: Core + 4 Modul Terisolasi]
   ├── app/Core/ (AuthRbac, Settings, Media, Audit)
   └── app/Modules/{Academic,Attendance,Finance,PublicWebsite}
                        │ Eloquent + DB::transaction()
                        ▼
[MySQL 8.0+ / MariaDB 10.6+ Single Schema (16 Tabel + Spatie)]
```

### 2.2 Klasifikasi Pengguna
1. **Pengguna Internal Terautentikasi (`6 Role`):** `admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student`.
2. **Pengguna Eksternal Non-Login (`1 Role`):** `public_visitor`.

### 2.3 Batasan Desain & Lingkungan Operasi
- **Backend:** PHP `>= 8.2` (diverifikasi di `PHP 8.4.4`), Laravel `11/12`, timezone wajib `Asia/Jakarta`.
- **Frontend:** Vue 3 (`<script setup lang="ts">`), TypeScript strict, Tailwind CSS v4, `@inertiajs/vue3@^3.0`, Laravel Wayfinder.
- **Database Produksi/Dev:** MySQL `8.0+` / MariaDB `10.6+` (`bigint unsigned` untuk nominal uang, `decimal(10, 7)` untuk koordinat).
- **Database Pengujian Otomatis:** SQLite `:memory:` pada `phpunit.xml` (migration dilarang menggunakan sintaks SQL eksklusif MySQL yang gagal di SQLite).
- **Protokol Akses Perangkat:** Akses kamera (`html5-qrcode`) dan sensor GPS (`navigator.geolocation`) wajib berjalan di atas **HTTPS** saat pengujian dari HP maupun produksi.

---

## 3. Kebutuhan Fungsional (`Functional Requirements`)

### 3.1 Kelompok Shared Core (`FR-CORE`)

| ID FR | Nama Kebutuhan | Aktor | Spesifikasi Input, Logika Deterministik & Output Wajib |
| :--- | :--- | :--- | :--- |
| **`FR-CORE-01`** | Autentikasi & Blokir Status Akun | `admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student` | **Input:** `identifier` (`email` atau `username` yang tersinkron `NIP`/`NISN`) dan `password`.<br>**Logika:** Terapkan *rate limiting*; verifikasi hash password (`bcrypt`/`argon2id`); wajib tolak login jika `users.is_active === false` (termasuk siswa `graduated`/`mutated`/`inactive` dan GTK `inactive`).<br>**Output:** Redirect `/dashboard` dengan Shared Props (`auth.user`, `auth.role`, `auth.permissions`, `flash`, `school`, `activePeriod`). |
| **`FR-CORE-02`** | Penegakan RBAC `HTTP 403` | Semua Role Internal | Setiap rute terproteksi middleware `auth`, `active_user`, dan `role`/`permission` serta Policy Laravel. Permintaan lintas wewenang wajib membalas status **`HTTP 403 Forbidden`** (merender halaman `Auth/Forbidden.vue`). |
| **`FR-CORE-03`** | Pengajuan & Penyelesaian Lupa Sandi | Semua Role Internal, `admin` | Pengguna mengirim `identifier` + `note` opsional ke `password_reset_requests` (`status = pending`). `admin` meninjau daftar permintaan dan menyetel password sementara baru pada Manajemen Akun (status menjadi `resolved` + mencatat `AuditLog`). |
| **`FR-CORE-04`** | Pembaruan Profil & Kata Sandi Pribadi | Semua Role Internal | Pada `/profile`, pengguna dapat mengubah `name`/`phone` dan mengganti `password` (minimal 8 karakter, konfirmasi sandi baru, wajib cocok `current_password`) dengan flash `success`. |
| **`FR-CORE-05`** | Manajemen Akun & RBAC oleh Admin | `admin` | `admin` dapat membuat, mengubah role (1 dari 6 role), mereset kata sandi sementara, dan mengaktifkan/menonaktifkan akun user via `<ConfirmDialog>`. Aksi sensitif wajib dibungkus `DB::transaction()` dan dicatat di `audit_logs`. |
| **`FR-CORE-06`** | Konfigurasi Madrasah & Geofencing | `admin` | Pada `/admin/settings`, `admin` mengelola nilai di `school_settings`: identitas sekolah, `school_latitude` (default `-7.073237`), `school_longitude` (default `109.131516`), `geofence_radius_meters` (`100`), `max_gps_accuracy_meters` (`50`), `check_in_time` (`07:00`), `check_out_time` (`14:00`), serta `gate_qr_token` (`GATE-MA-DANAWARIH`). Setiap simpan wajib menulis `AuditLog`. |

### 3.2 Kelompok Modul Akademik (`FR-ACD`)

| ID FR | Nama Kebutuhan | Aktor | Spesifikasi Input, Logika Deterministik & Output Wajib |
| :--- | :--- | :--- | :--- |
| **`FR-ACD-01`** | Manajemen Tahun Ajaran Aktif Tunggal (`RULE-001`) | `tu` | Sistem menolak duplikasi `(name, semester)` (`422`). Saat mengaktifkan satu periode, `ActivateAcademicYearAction` menonaktifkan seluruh periode lain dan mengaktifkan periode terpilih dalam satu `DB::transaction()`. |
| **`FR-ACD-02`** | CRUD Mata Pelajaran & Rombongan Belajar | `tu` | Sistem memvalidasi keunikan `subjects.code` dan `rombels.name`, mengaitkan `wali_staff_id` ke GTK aktif, dan melindungi integritas historis menggunakan `SoftDeletes` + `restrictOnDelete()`. |
| **`FR-ACD-03`** | CRUD Data GTK (`28`) & Siswa (`284`) | `tu` | Saat menambah siswa, sistem otomatis menghasilkan `qr_token` unik (`QR-26-XXX`) dan menyinkronkan `users.username = NISN` (atau `NIP` untuk GTK). Mengubah status siswa ke `graduated`/`mutated`/`inactive` (atau GTK ke `inactive`) otomatis menyetel `users.is_active = false`. |
| **`FR-ACD-04`** | Import Massal Excel/CSV + Pratinjau Duplikat | `tu` | Menyediakan unduhan template `.xlsx` sesuai header baku (`nisn, nama_lengkap, jk, rombel, nama_wali, mode_presensi, status` dan `nip, nama_lengkap, jabatan, mapel_utama, peran_akun, tampil_publik`). Langkah pratinjau memisahkan baris `Valid Baru` vs `Duplikat NISN/NIP` sebelum eksekusi transaksi insert baris valid saja. |
| **`FR-ACD-05`** | Generate/Reset Token & Cetak Kartu QR PDF | `tu` | Mendukung reset `qr_token` per siswa maupun massal (langsung membatalkan token lama), serta menghasilkan berkas PDF A4 (`Kartu_QR_{NISN}.pdf` satuan dan `Daftar_QR_Siswa_{Rombel}.pdf` massal) memakai `chillerlan/php-qrcode` + `barryvdh/laravel-dompdf`. |
| **`FR-ACD-06`** | Penyusunan Jadwal Anti-Bentrok (`RULE-002`) | `tu` | Validasi oleh `ScheduleConflictCheckerService` wajib menolak (`HTTP 422`) bila `(academic_year_id, day_of_week, lesson_slot)` bentrok pada **`teacher_id`** sama maupun **`rombel_id`** sama (kecuali saat edit baris jadwal itu sendiri), diperkuat indeks unik database. |
| **`FR-ACD-07`** | Lihat Jadwal Mengajar & Jadwal Kelas | `teacher`, `student` | `teacher` hanya dapat melihat jadwal di mana `teacher_id` miliknya; `student` hanya dapat melihat jadwal milik `rombel_id`-nya dalam tampilan Daftar Harian & Matriks Mingguan. |
| **`FR-ACD-08`** | Ekspos Kontrak Baca-Saja (`AcademicReadContract`) | Modul Lain (System) | Menyediakan 9 method baca-saja yang mengembalikan Summary DTO terketik tanpa memberi akses mutasi tabel `academic-management`. |

### 3.3 Kelompok Modul Presensi & Geofencing (`FR-ATT`)

| ID FR | Nama Kebutuhan | Aktor | Spesifikasi Input, Logika Deterministik & Output Wajib |
| :--- | :--- | :--- | :--- |
| **`FR-ATT-01`** | Presensi Harian GPS Haversine (`RULE-003`) | `teacher`, `student` | Menerima `type` (`check_in`/`check_out`), `latitude`, `longitude`, `accuracy_meters`. Server menghitung jarak Haversine terhadap `school_settings`. Menolak **`HTTP 422`** bila: (a) jarak `> geofence_radius_meters` (`100 m`), (b) akurasi `> max_gps_accuracy_meters` (`50 m`), atau (c) `check_out` dilakukan sebelum `check_out_time` (`14:00`). Bila hari & tipe tersebut sudah tercatat (`Izin*`/`Sakit*`/absen via GPS atau QR), tidak ditolak sebagai error melainkan mengembalikan alert info bahwa presensi sudah tercatat tanpa duplikasi DB. |
| **`FR-ATT-02`** | Pencatatan Terlambat Otomatis | System (`ATT`) | Pada `check_in` valid yang waktunya melewati `check_in_time` (`07:00` WIB), sistem menyimpan `status = late` (`Terlambat`) beserta selisih menit pada `late_minutes`; jika `<= 07:00` menyimpan `status = present`. |
| **`FR-ATT-03`** | Tab Scan QR Mandiri (Anti-Titip Absen) | `teacher`, `student` | Memindai QR melalui kamera `html5-qrcode`. Untuk `student`, token wajib cocok dengan `qr_token` miliknya sendiri atau `gate_qr_token` (menolak **`HTTP 422`** jika memindai kartu QR milik siswa lain). Untuk `teacher`, token wajib cocok dengan `gate_qr_token` atau format `GTK-{nip}`. |
| **`FR-ATT-04`** | Layanan Scan QR Piket (Bebas Lintas Siswa `RULE-004`/`RULE-005`) | `teacher` | Guru Piket memindai `qr_token` siswa aktif mana pun melalui `/teacher/piket/scan`. Sistem memanggil `AcademicReadContract::findStudentByQrToken()`, menentukan `check_in` atau `check_out`, dan menyimpan `method = qr_piket` dengan `recorded_by = guru_piket.id`; bila sudah tercatat, menampilkan alert info sudah absen tanpa insert ganda. |
| **`FR-ATT-05`** | Anti-Duplikasi Lintas Mode & Alert Sudah Presensi (`RULE-005`) | System (`ATT`) | Siswa bebas absen via GPS mandiri maupun Scan QR Piket. Indeks unik **`UNIQUE (user_id, attendance_date, type)`** serta pengecekan awal di Action memastikan satu pengguna tidak pernah tercatat ganda di DB dan langsung menampilkan alert informatif *"Sudah tercatat presensi hari ini..."* alih-alih error keras. |
| **`FR-ATT-06`** | Input Manual `Izin*`/`Sakit*` Surat Fisik (`RULE-004`) | `teacher` | Guru Piket memilih siswa, tanggal, status (`excused` / `sick`), dan keterangan surat fisik orang tua. Action menyimpan/memperbarui baris pada `daily_attendances` (`method = manual_piket`) dan mencatat `AuditLog` dalam `DB::transaction()`. Tanggal tersebut menampilkan alert info status izin/sakit pada halaman presensi siswa dan mencegah overwrite dari check-in/out mandiri. |
| **`FR-ATT-07`** | Presensi Per Mata Pelajaran & Verifikasi Pengampu | `teacher` | Memuat roster siswa kelas via `AcademicReadContract::getActiveStudents($rombelId)`. Controller/Action wajib memverifikasi `schedule.teacher_id` milik guru yang login (tolak `HTTP 403` bila jadwal guru lain). Mendukung bulk upsert (`Set Semua Hadir`), status per siswa, catatan per siswa, dan `session_topic_note` opsional. |
| **`FR-ATT-08`** | Riwayat Pribadi, Rekap Terpisah, Koreksi TU & Ekspor (`RULE-006`) | `teacher`, `student`, `tu`, `headmaster` | `teacher`/`student` hanya melihat riwayat pribadinya. Halaman Rekap memisahkan **Tab Siswa (`284`)** (filter rombel) vs **Tab Guru (`28`)** dalam mode **Harian** & **Bulanan**. `tu` dapat melakukan koreksi status wajib ber-`AuditLog` dalam `DB::transaction()`; `headmaster` dapat melihat & ekspor PDF/Excel tetapi ditolak **`HTTP 403`** saat mencoba `PATCH` koreksi. |

### 3.4 Kelompok Modul Keuangan (`FR-FIN`)

| ID FR | Nama Kebutuhan | Aktor | Spesifikasi Input, Logika Deterministik & Output Wajib |
| :--- | :--- | :--- | :--- |
| **`FR-FIN-01`** | CRUD Jenis & Nominal Tagihan | `treasurer` | Mengelola master jenis biaya (`name`, `amount` integer `bigint unsigned > 0`, `cycle`: `monthly`/`per_semester`/`one_time`, `target_rombel_id` nullable). |
| **`FR-FIN-02`** | Generate Tagihan Massal Anti-Duplikasi (`RULE-007`) | `treasurer` | Mengambil daftar siswa aktif via `AcademicReadContract::getActiveStudents($rombelId)`, menyimpan `student_bills` dengan snapshot nama siswa/rombel/tagihan dalam `DB::transaction()`, dan melewati pasangan `(student_id, fee_type_id, period_label)` yang sudah ada. |
| **`FR-FIN-03`** | Pencatatan Pembayaran Tunai (`Cicil` / `Lunas`) | `treasurer` | Validasi ketat `HTTP 422`: status `paid` (`Lunas`) mewajibkan nominal input tepat sama dengan `remaining` (`total_amount - paid_amount`); status `partial` (`Cicil`) mewajibkan nominal `> 0` dan `< remaining`. Menyimpan `BillPayment` baru dengan `receipt_number` unik (`KW-YYYY-NNNN`) dalam `DB::transaction()`. |
| **`FR-FIN-04`** | Koreksi Status Pembayaran & Reset Atomik (`RULE-007`) | `treasurer` | Koreksi `Lunas -> Cicil` mensyaratkan nominal baru `> 0` dan `< total_amount`, menandai `bill_payments` lama `is_voided = true`, membuat entri koreksi baru, dan menulis `AuditLog` beserta alasan. Reset ke `Belum Lunas` menyetel `paid_amount = 0`, mem-void seluruh pembayaran aktif, dan menulis `AuditLog`. |
| **`FR-FIN-05`** | Cetak Kuitansi Pembayaran Resmi PDF | `treasurer`, `student` | Menghasilkan PDF A4 berkop madrasah (`Kuitansi_{ReceiptNumber}.pdf`) bila `paid_amount > 0` atau pembayaran non-void tersedia. |
| **`FR-FIN-06`** | Ekspor Tunggakan & Laporan Read-Only Kepala Sekolah | `treasurer`, `headmaster` | `treasurer` mengekspor Rekap Tunggakan ke PDF (`dompdf`) & Excel (`.xlsx`). `headmaster` melihat KPI pelunasan & tabel rekap `8` rombel beserta detail siswa tiap rombel secara **Read-Only** + ekspor PDF (`POST`/`PUT` ditolak `HTTP 403`). |
| **`FR-FIN-07`** | Portal Tagihan Siswa & Scoping Kepemilikan | `student` | Menampilkan total tunggakan aktif pribadi, rincian tagihan, riwayat cicilan, dan unduh kuitansi PDF milik siswa itu sendiri. `StudentBillPolicy` wajib menolak **`HTTP 403`** bila mengakses ID tagihan atau kuitansi siswa lain. |

### 3.5 Kelompok Modul Website Publik (`FR-PUB`)

| ID FR | Nama Kebutuhan | Aktor | Spesifikasi Input, Logika Deterministik & Output Wajib |
| :--- | :--- | :--- | :--- |
| **`PUB-FR-01`** | CMS Artikel Berita & Upload Sampul Lokal | `tu` | `tu` mengelola artikel pada `public_posts` (`announcement`/`achievement`/`activity`; `draft`/`published`), upload foto sampul (`jpg`, `jpeg`, `png`, `webp` maks `2 MB`) lewat `LocalMediaStorageService` atau pilih preset tema (`emerald`, `gold`, `blue`), dan toggle status terbit. |
| **`PUB-FR-02`** | CMS Profil, Visi Misi & Kontak Publik (Whitelist) | `tu` | `UpdatePublicProfileSettingsAction` hanya mengizinkan pembaruan 4 key `school_settings` (`visi`, `misi`, `email`, `phone`) dan dilarang keras mengubah koordinat/radius geofencing maupun jam kerja milik `admin`. |
| **`PUB-FR-03`** | Halaman Publik Non-Login & Proteksi Artikel Draft | `public_visitor` | Route `/`, `/profil`, `/direktori-gtk`, `/berita`, `/berita/{slug}`, `/peta` merender `200 OK` tanpa login menggunakan `PublicLayout.vue`. Akses URL `/berita/{slug}` berstatus `draft` wajib mengembalikan **`HTTP 404 Not Found`**. |
| **`PUB-FR-04`** | Direktori GTK Tersinkron *Read-Only* | `public_visitor` | Mengambil daftar GTK aktif (`show_on_public = true`) via `AcademicReadContract::getPublicGtkDirectory()` tanpa mengekspos NIP privat atau data siswa/keuangan. |
| **`PUB-FR-05`** | Peta Lokasi Interaktif Leaflet OSM | `public_visitor` | Menampilkan peta Leaflet + tile OpenStreetMap pada koordinat `settings` (`-7.073237, 109.131516`) dengan marker `divIcon` dan alamat resmi madrasah. |

---

## 4. Kebutuhan Antarmuka Eksternal

1. **Antarmuka Pengguna (`UI`):**
   - Antarmuka internal memakai `AppLayout.vue` (Sidebar `260px` desktop, drawer hamburger `<= 900px` / `390px` mobile), Topbar (`62px` desktop / `54px` mobile), Breadcrumb, Role Badge, dan Watcher `AppToast` terpusat.
   - Antarmuka publik memakai `PublicLayout.vue` terpisah tanpa menu navigasi internal, dilengkapi tombol **`Portal Login`**.
   - Seluruh interaksi destruktif wajib memakai `<ConfirmDialog>` (larangan mutlak `window.confirm()`, `window.alert()`, `window.prompt()`), dan aksi baris tabel menggunakan `<ActionMenu>` kebab `⋮` (`<Teleport to="body">`).
2. **Antarmuka Sensor & Perangkat Keras:**
   - **Geolocation Browser (`navigator.geolocation`):** Mengirim `enableHighAccuracy: true` untuk memperoleh `latitude`, `longitude`, dan `accuracy` dalam meter.
   - **Kamera Perangkat (`html5-qrcode`):** Memindai QR Code Kartu Siswa (`QR-26-XXX`) atau QR Gerbang Madrasah (`GATE-MA-DANAWARIH`).
3. **Antarmuka Pustaka & Format Dokumen:**
   - **PDF (`barryvdh/laravel-dompdf`):** Kertas `A4` dengan kop standar `MA AL-ISLAMIYAH DANAWARIH` + [logo-madrasah.png](../../public/images/logo-madrasah.png).
   - **Excel/CSV (`maatwebsite/excel` v4):** Impor/Ekspor `.xlsx` & `.csv` kompatibel PHP `8.4`.
   - **Peta (`leaflet` + OpenStreetMap):** Rendering peta geofencing & lokasi sekolah tanpa API key berbayar.

---

## 5. Kebutuhan Non-Fungsional (`NFR`)

| ID NFR | Kategori | Parameter Terukur & Mekanisme Pemenuhan |
| :--- | :--- | :--- |
| **`NFR-01`** | **Kinerja (*Performance*)** | Pemindaian & pencatatan QR Piket `< 2 detik`; daftar tabel skala `284` siswa/`28` GTK memakai server/client pagination `5/10/25` dengan eager loading bebas N+1 berat. |
| **`NFR-02`** | **Keamanan Autentikasi** | Password di-hash (`bcrypt`/`argon2id`), login dilindungi rate limiting, CSRF aktif di seluruh form Inertia, dan akun nonaktif otomatis gagal autentikasi. |
| **`NFR-03`** | **Keamanan Otorisasi & Scoping** | Penegakan dual-layer (route middleware + Laravel Policy) menghasilkan `HTTP 403` pada seluruh pelanggaran akses peran maupun pengintipan ID siswa/jadwal guru lain. |
| **`NFR-04`** | **Integritas & Atomisitas Data** | Seluruh nominal rupiah bertipe `bigint unsigned`; seluruh mutasi majemuk (`ActivateAcademicYear`, `ImportAcademicSpreadsheet`, `RecordManualPiketLeave`, `GenerateStudentBills`, `RecordOrCorrectPayment`) berjalan dalam `DB::transaction()`; constraint `UNIQUE` menjaga konsistensi level RDBMS. |
| **`NFR-05`** | **Keterlacakan (*Auditability*)** | Perubahan profil/geofencing, manajemen user/reset sandi, input manual surat fisik piket, koreksi status presensi TU, serta koreksi/reset tagihan Bendahara tercatat di `audit_logs` lengkap dengan `user_id`, `old_values`, `new_values`, `reason`, dan `created_at`. |
| **`NFR-06`** | **Ketahanan Offline & Asset Safety** | Font `Plus Jakarta Sans` dibundle lokal via `@fontsource/plus-jakarta-sans`; logo tersedia di `public/images/logo-madrasah.png` dengan SVG fallback; marker Leaflet memakai `divIcon` aman build Vite + tampil teks koordinat saat tile OSM lambat. |
| **`NFR-07`** | **Portabilitas Database & Testing** | Migration kompatibel penuh di `MySQL 8.0+` (dev/UAT) maupun `SQLite :memory:` (`php artisan test`). |
| **`NFR-08`** | **Kepatuhan Kode (*Quality Gate*)** | `100%` kode PHP lolos `./vendor/bin/pint --test`, kode Vue/TS lolos `npx vue-tsc --noEmit` & `npm run lint`, produksi terkompilasi bersih via `npm run build`, dan `0` pelanggaran guardrail Design System. |

---

## 6. Matriks Keterlacakan (*Requirements Traceability Matrix — RTM*)

| Use Case Diagram | Fitur PRD | Kebutuhan SRS (`FR`) | Aturan Makro (`RULE`) | Task Backlog (`TSK`) | Kelompok Test Case (`TC`) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`UC_01` — Auth, Core & RBAC** | `CORE-01`..`CORE-06` | `FR-CORE-01`..`06` | `RULE-008` | `CORE-TSK-01`..`06`, `PUB-TSK-04` | `TC-CORE-01`..`10` |
| **`UC_02` — Manajemen Akademik** | `ACD-01`..`ACD-07` | `FR-ACD-01`..`08` | `RULE-001`, `RULE-002`, `RULE-008` | `ACD-TSK-01`..`07` | `TC-ACD-01`..`12` |
| **`UC_03` — Presensi & Geofencing** | `ATT-01`..`ATT-07` | `FR-ATT-01`..`08` | `RULE-003`..`RULE-006`, `RULE-008` | `ATT-TSK-01`..`06` | `TC-ATT-01`..`14` |
| **`UC_04` — Manajemen Keuangan** | `FIN-01`..`FIN-07` | `FR-FIN-01`..`07` | `RULE-007`, `RULE-008` | `FIN-TSK-01`..`05` | `TC-FIN-01`..`11` |
| **`UC_05` — Website Publik Ringkas** | `PUB-01`..`PUB-06` | `PUB-FR-01`..`05` | `RULE-008` | `PUB-TSK-01`..`03` | `TC-PUB-01`..`09` |
