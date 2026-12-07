# Product Requirements Document (PRD Master) — SIM Madrasah Terintegrasi

## Metadata Dokumen

| Atribut | Nilai Resmi |
| :--- | :--- |
| **Nama Produk** | Sistem Informasi Manajemen Madrasah Terintegrasi (SIM Madrasah) |
| **Instansi Mitra** | **MA Al-Islamiyah Danawarih** (NPSN: `20364512`) |
| **Alamat Resmi** | Jl. Ki Gede Sebayu, RT.04/RW.04, Dukuhkandang, Danawarih, Kec. Balapulang, Kabupaten Tegal, Jawa Tengah 52464 (`W4GJ+PJ2`) |
| **Koordinat Pusat** | Latitude `-7.073237`, Longitude `109.131516` |
| **Versi Dokumen** | `1.0.0` |
| **Status** | `Ready for Development` |
| **Tanggal** | `2026-12-04` |
| **Dokumen Acuan** | Proposal Skripsi v5, 5 Use Case Diagram UML, `UI_Mockup_SIM_Madrasah`, dan [`docs/README.md`](../README.md) |

---

## 1. Ringkasan Eksekutif & Latar Belakang Masalah

### 1.1 Gambaran Produk
**SIM Madrasah Terintegrasi** adalah aplikasi web internal dan portal publik terpadu yang dirancang khusus untuk kebutuhan operasional **MA Al-Islamiyah Danawarih** dengan pendekatan **Single-School Modular Monolith** (ringan, deterministik/Non-AI, satu database relasional, tanpa kerumitan multi-tenant SaaS). Sistem mengintegrasikan **Shared Core** dan **4 Modul Bisnis Utama**:

1. **Shared Core (`app/Core/`)**: Autentikasi terpadu, RBAC 6 peran internal, manajemen akun & permintaan reset sandi, profil madrasah & konfigurasi geofencing, penyimpanan media lokal, dan jejak audit (*audit trail*).
2. **Modul 1 — `academic-management`**: *Single Source of Truth* data induk madrasah (`284` siswa, `28` GTK, `8` rombel), mapel, tahun ajaran aktif, impor massal Excel/CSV, cetak Kartu QR PDF, jadwal pelajaran anti-bentrok, dan jadwal pribadi guru/siswa.
3. **Modul 2 — `attendance-geofencing`**: Presensi harian GPS Haversine (`<= 100 m`, akurasi `<= 50 m`), scan QR mandiri/piket Non-HP, pencatatan manual `Izin*`/`Sakit*` surat fisik, presensi per mata pelajaran, riwayat pribadi, serta rekap terpisah siswa vs guru (ekspor PDF/Excel).
4. **Modul 3 — `finance-management`**: Administrasi tagihan & pembayaran tunai loket TU (non-payment gateway), generate tagihan massal via kontrak akademik, pencatatan status (`Belum Lunas`, `Cicil`, `Lunas`), koreksi status wajib ber-Audit Log, kuitansi PDF, laporan Read-Only Kepala Sekolah, dan Portal Tagihan Siswa.
5. **Modul 4 — `public-website`**: Portal website publik non-login (Beranda, Profil & Visi Misi, Direktori GTK sinkron *Read-Only*, Berita Berkategori, Peta Lokasi OSM) beserta CMS Tata Usaha.

### 1.2 Persoalan Mitra yang Diselesaikan
1. **Data Induk & Penjadwalan Tersebar:** Pengelolaan `284` siswa di `8` rombel dan `28` GTK rentan duplikasi data dan bentrok jam mengajar guru atau kelas.
2. **Validasi Kehadiran & Siswa Pondok Non-HP:** Absensi memerlukan pengamanan lokasi sekolah (anti-titip absen), namun siswa pondok pesantren yang tidak membawa smartphone tetap harus dapat absen cepat via Kartu QR Piket dan surat izin/sakit fisik orang tua.
3. **Transparansi Keuangan Tunai:** Pembayaran SPP/PTS/PAS tetap dilakukan tunai di loket TU tanpa payment gateway, tetapi bukti kuitansi, cicilan, jejak koreksi status, laporan tunggakan pimpinan, dan info tagihan siswa harus tercatat rapi dan atomik.
4. **Keterbukaan Informasi Publik:** Masyarakat dan wali murid membutuhkan profil madrasah, berita kegiatan, lokasi peta, serta direktori GTK yang otomatis sinkron dengan data akademik.

### 1.3 Skala Operasional & KPI Keberhasilan

| Indikator Keberhasilan | Target Terukur |
| :--- | :--- |
| **Skala Data Riil** | Menangani penuh `284` siswa aktif, `8` rombel (`X-A`, `X-B`, `XI-IPA`, `XI-IPS`, `XI-Agama`, `XII-IPA`, `XII-IPS`, `XII-Agama`), dan `28` GTK (`1` Kepsek, `2` TU, `1` Bendahara, `24` Guru) dengan pagination `5/10/25`. |
| **Keamanan Geofencing** | `100%` percobaan check-in GPS di luar radius `100 m` atau akurasi `> 50 m` ditolak server (`HTTP 422`). |
| **Anti-Duplikasi Presensi** | `0` kasus absen masuk/pulang ganda per pengguna per tanggal (dikunci constraint database & validasi Action). |
| **Kinerja Scan QR Piket** | Pemindaian Kartu QR Siswa via kamera piket memproses pencatatan `< 2 detik` per siswa. |
| **Anti-Bentrok Jadwal** | `100%` jadwal bertabrakan guru atau rombel pada hari & slot jam sama ditolak server (`HTTP 422`). |
| **Integritas Keuangan & RBAC** | `100%` koreksi status keuangan tercatat di `audit_logs` dalam `DB::transaction()`; `100%` akses lintas peran diblokir `HTTP 403 Forbidden`. |

---

## 2. Pengguna Sasaran & Persona (`7 Aktor Sistem`)

Mengacu pada [`roles-and-actors.md`](../02-domain/roles-and-actors.md), sistem melayani **7 aktor** dengan dua konsep generalisasi UML (`Pengguna Terautentikasi` dan `Pelaku Presensi`):

| Peran (`spatie role`) | Jumlah di Mitra | Kebutuhan & Sasaran Utama | Konteks Tampilan |
| :--- | :---: | :--- | :--- |
| **Admin (`admin`)** | 1 | Mengelola akun seluruh pengguna, penugasan 6 role, proses permintaan reset sandi, profil madrasah, titik koordinat pusat, radius geofencing (`100 m`), batas akurasi (`50 m`), `gate_qr_token`, dan jam masuk/pulang. | Desktop Web |
| **Tata Usaha (`tu`)** | 2 | Mengelola seluruh data induk (`Siswa`, `GTK`, `Rombel`, `Mapel`, `Tahun Ajaran`), import massal Excel/CSV, cetak Kartu QR PDF, menyusun jadwal anti-bentrok, meninjau & mengoreksi rekap presensi terpisah, serta mengelola CMS berita/profil Website Publik. | Desktop Web |
| **Kepala Sekolah (`headmaster`)** | 1 | Memantau KPI harian madrasah, meninjau rekap presensi terpisah (Siswa vs Guru) + ekspor laporan, serta mengawasi rekap keuangan/tunggakan per `8` rombel secara **Read-Only**. | Desktop Web |
| **Bendahara (`treasurer`)** | 1 | Mengatur tarif jenis tagihan (`SPP`, `PTS`, `PAS`, `Seragam`), generate tagihan massal dari kontrak akademik, mencatat pembayaran tunai di loket TU (`Belum Lunas`/`Cicil`/`Lunas`), mengoreksi status ber-Audit Log, mencetak kuitansi PDF, dan mengekspor tunggakan. | Desktop Web |
| **Guru (`teacher`)** | 24 | Absen harian GPS/QR & lihat riwayat pribadi (*Pelaku Presensi*), memindai Kartu QR Piket siswa non-HP, mencatat manual `Izin*`/`Sakit*` surat fisik orang tua, mengisi presensi siswa per mata pelajaran, dan melihat jadwal mengajar. | Mobile-Responsif (`390px`) & Desktop |
| **Siswa / Wali (`student`)** | 284 | Absen harian GPS/QR & lihat riwayat pribadi (*Pelaku Presensi*), melihat jadwal pelajaran rombelnya, dan memantau rincian tagihan/riwayat cicilan/kuitansi PDF di Portal Tagihan Siswa. | Mobile-Responsif (`390px`) & Desktop |
| **Pengunjung Publik (`public_visitor`)** | Umum `[Non-Login]` | Membaca informasi madrasah (Beranda, Profil & Visi Misi, Direktori GTK *Read-Only*, Berita terbit, dan Peta Lokasi OSM) serta menuju Portal Login internal. | Desktop & Mobile Publik |

---

## 3. Ruang Lingkup Produk (*Scope* & *Anti-Vision*)

### 3.1 Cakupan Modul Resmi (`In-Scope`)
Seluruh kapabilitas dipetakan tepat pada **5 Use Case Diagram (`UC_01` s/d `UC_05`)**:
- **Shared Core (`auth-rbac`, `settings`, `media`, `audit_logs`)**
- **Modul 1: `academic-management`** (`UC_02`)
- **Modul 2: `attendance-geofencing`** (`UC_03`)
- **Modul 3: `finance-management`** (`UC_04`)
- **Modul 4: `public-website`** (`UC_05`)

### 3.2 Batasan di Luar Cakupan (`Out-of-Scope / Anti-Vision`)
1. **Tanpa Multi-Tenant / SaaS:** Dibangun eksklusif untuk 1 madrasah (**MA Al-Islamiyah Danawarih**), tanpa kolom `tenant_id` atau manajemen langganan antar sekolah.
2. **Tanpa AI / LLM / Computer Vision:** Seluruh validasi menggunakan perhitungan deterministik (rumus Haversine, constraint database, validasi aturan bisnis). Kamera hanya memindai string QR token deterministik melalui `html5-qrcode`.
3. **Tanpa Payment Gateway Online:** Tidak ada QRIS/Virtual Account; pencatatan pembayaran tunai dilakukan langsung di loket TU oleh Bendahara.
4. **Tanpa Form Izin Online Siswa:** Siswa pondok/madrasah tidak mengajukan izin sakit lewat aplikasi; izin/sakit dilaporkan melalui surat fisik orang tua ke Guru Piket/TU (ditandai simbol `*` di UI).
5. **Tanpa Modul di Luar Proposal v5:** Tidak menyertakan SPMB/PPDB online, E-Rapor nilai, CBT/LMS ujian, poin pelanggaran/BK, maupun jurnal mengajar terpisah.

---

## 4. Daftar Fitur & Kebutuhan Produk per Unit

### 4.1 Shared Core (`CORE`)

| ID Fitur | Nama Fitur | Aktor | Deskripsi & Ketentuan Utama |
| :--- | :--- | :--- | :--- |
| `CORE-01` | Login Terpadu & Proteksi `HTTP 403` | `Pengguna Terautentikasi` | Login memakai `email` atau `username` (tersinkron `NIP`/`NISN`), rate limit percobaan login, blokir akun nonaktif (`is_active = false`), redirect ke dashboard sesuai role, dan tampilkan halaman `Auth/Forbidden.vue` (`403`) saat akses lintas peran. |
| `CORE-02` | Permintaan Reset Sandi Tanpa SMTP | `Pengguna Terautentikasi`, `admin` | Pengguna mengirim permintaan bantuan lupa kata sandi via modal (`password_reset_requests`), lalu `admin` meninjau dan mengatur kata sandi sementara via Manajemen Akun (tercatat `AuditLog`). |
| `CORE-03` | Profil & Ubah Kata Sandi Pribadi | `Pengguna Terautentikasi` | Memperbarui nama/kontak pribadi dan mengganti kata sandi sendiri minimal 8 karakter dengan validasi sandi lama. |
| `CORE-04` | Manajemen Akun & Penugasan 6 Role | `admin` | CRUD akun pengguna, assign role (`admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student`), toggle status aktif/nonaktif via `ConfirmDialog`, filter per role, & pencatatan `AuditLog`. |
| `CORE-05` | Pengaturan Madrasah & Geofencing OSM | `admin` | Kelola identitas madrasah, peta interaktif Leaflet + OSM dengan lingkaran radius dinamis (`100 m`), batas akurasi (`50 m`), jam masuk (`07:00`), jam pulang (`14:00`), dan `gate_qr_token` (`GATE-MA-DANAWARIH`). |
| `CORE-06` | Dashboard KPI Terpadu 6 Peran | 6 Role Internal | Menampilkan KPI agregat real-time dan tombol pintasan kerja spesifik untuk masing-masing dari 6 peran internal. |

### 4.2 Modul 1 — `academic-management` (`ACD`)

| ID Fitur | Nama Fitur | Aktor | Deskripsi & Ketentuan Utama |
| :--- | :--- | :--- | :--- |
| `ACD-01` | Kelola Data Induk Siswa (`284`) | `tu` | CRUD Siswa (`NISN`, `Nama`, `L/P`, `Rombel`, `Nama Wali`, `Mode Presensi`: `mobile_gps`/`qr_piket`, `Status`: `Aktif`/`Lulus`/`Mutasi`/`Nonaktif`), auto `qr_token` unik, sync `users.username = NISN`, Detail Modal + QR SVG. |
| `ACD-02` | Kelola Data Induk GTK (`28`) | `tu` | CRUD GTK (`NIP`, `Nama & Gelar`, `Jabatan`, `Bidang/Mapel Utama`, `Status`, toggle `Tampil di Web Publik`), sync `users.username = NIP`, Detail GTK lengkap dengan daftar jadwal mengajarnya. |
| `ACD-03` | Import Massal Excel/CSV | `tu` | Unduh template `.xlsx` resmi sesuai kolom baku (`workflows.md`), unggah `.xlsx`/`.xls`/`.csv`, tampilkan tabel pratinjau baris (`Valid Baru` vs `Duplikat NISN/NIP Dilewati`), eksekusi simpan dalam `DB::transaction()`. |
| `ACD-04` | Kelola Rombel (`8`), Mapel, & Tahun Ajaran | `tu` | CRUD Rombel (`X-A`..`XII-Agama` + Wali Kelas), Mapel (`Umum`/`Agama`/`Peminatan`), serta kelola & aktivasi tepat satu Tahun Ajaran + Semester aktif (`RULE-001`). |
| `ACD-05` | Generate/Reset Token & Cetak Kartu QR PDF | `tu` | Filter rombel, reset token QR per siswa atau massal, unduh Kartu QR satuan atau daftar massal grid A4 PDF (`chillerlan/php-qrcode` + `dompdf`) dengan kop resmi dan logo `MA Al-Islamiyah Danawarih`. |
| `ACD-06` | Penyusunan Jadwal Anti-Bentrok | `tu` | CRUD jadwal pelajaran (`Hari Senin–Sabtu`, `Slot Jam`, `Rombel`, `Mapel`, `Guru`) dengan tampilan Daftar dan Matriks Mingguan, wajib menolak bentrok guru atau rombel (`HTTP 422`). |
| `ACD-07` | Lihat Jadwal Pribadi | `teacher`, `student` | Guru melihat jadwal mengajarnya; Siswa melihat jadwal pelajaran rombelnya (mode Per Hari dan Matriks Mingguan). |

### 4.3 Modul 2 — `attendance-geofencing` (`ATT`)

| ID Fitur | Nama Fitur | Aktor | Deskripsi & Ketentuan Utama |
| :--- | :--- | :--- | :--- |
| `ATT-01` | Presensi Harian GPS Haversine | `teacher`, `student` | Tab GPS menampilkan peta radius sekolah + akurasi sinyal; validasi server-side jarak `<= 100 m`, akurasi `<= 50 m`, dan aturan `check_out >= check_out_time` (`HTTP 422` jika melanggar). |
| `ATT-02` | Tab Scan Kartu QR Mandiri | `teacher`, `student` | Menampilkan *Kartu QR Saya* untuk ditunjukkan di Piket plus pemindai `html5-qrcode`. Mode mandiri memblokir scan kartu siswa lain (`HTTP 422`) untuk mencegah titip absen. |
| `ATT-03` | Layanan Scan QR Piket (Non-HP / Cadangan) | `teacher` | Guru Piket memindai Kartu QR Siswa (`qr_token`) milik siswa aktif mana pun (`qr_piket`), langsung mencatat masuk/pulang dan menampilkan alert informatif bila sudah tercatat hari itu tanpa baris ganda. |
| `ATT-04` | Input Manual `Izin*`/`Sakit*` Surat Fisik | `teacher` | Guru Piket mencatat `Izin*`/`Sakit*` berdasarkan surat fisik orang tua (`manual_piket` + `AuditLog`), serta menampilkan alert status pada halaman presensi siswa agar tidak tertimpa check-in mandiri pada tanggal yang sama. |
| `ATT-05` | Input Presensi Per Mata Pelajaran | `teacher` | Guru memilih sesi jadwal miliknya, tersedia tombol **`Set Semua Hadir`**, status per siswa (`Hadir`, `Izin*`, `Sakit*`, `Alpha`), catatan per siswa, dan catatan materi sesi opsional. |
| `ATT-06` | Riwayat Kehadiran Pribadi | `teacher`, `student` | Ringkasan KPI kehadiran bulan berjalan dan tabel log harian milik pengguna sendiri terfilter bulan & status. |
| `ATT-07` | Rekap Terpisah Siswa vs Guru, Koreksi TU & Ekspor | `tu`, `headmaster` (RO) | Tab **Rekap Siswa (284)** terpisah dari **Tab Rekap Guru (28)** pada mode **Harian** & **Bulanan**, Kebab `⋮` Detail + Koreksi Status khusus `tu` (ber-Audit Log), Read-Only `headmaster`, & ekspor PDF/Excel (`.xlsx`). |

### 4.4 Modul 3 — `finance-management` (`FIN`)

| ID Fitur | Nama Fitur | Aktor | Deskripsi & Ketentuan Utama |
| :--- | :--- | :--- | :--- |
| `FIN-01` | Kelola Jenis & Nominal Tagihan | `treasurer` | CRUD tarif biaya (`SPP Bulanan`, `Iuran PTS`, `Iuran PAS`, `Seragam`), siklus tagihan (`Bulanan`, `Per Semester`, `Sekali Bayar`), dan target rombel/semua rombel. |
| `FIN-02` | Generate Tagihan Massal | `treasurer` | Membaca daftar siswa aktif melalui `AcademicReadContract::getActiveStudents()`, mencegah tagihan ganda untuk `(student_id, fee_type_id, period_label)` dalam `DB::transaction()`. |
| `FIN-03` | Catat Pembayaran Tunai Loket TU | `treasurer` | Pilihan status (`Belum Lunas`, `Cicil`, `Lunas`) tersinkron dengan pratinjau saldo dan validasi nominal ketat (`HTTP 422`), menerbitkan nomor kuitansi unik `KW-YYYY-NNNN`. |
| `FIN-04` | Koreksi Status Pembayaran + Audit Log | `treasurer` | Koreksi `Lunas -> Cicil` atau reset ke `Belum Lunas` secara atomik (`DB::transaction()`), menandai pembayaran lama `is_voided = true`, dan menulis `audit_logs` beserta alasan. |
| `FIN-05` | Riwayat Cicilan & Cetak Kuitansi PDF | `treasurer`, `student` | Modal riwayat cicilan & jejak audit per tagihan, serta unduhan **Kuitansi Pembayaran Resmi PDF** (A4 dengan kop madrasah). |
| `FIN-06` | Ekspor Tunggakan & Laporan Read-Only Kepsek | `treasurer`, `headmaster` (RO) | Ekspor Rekap Tunggakan ke PDF & `.xlsx` (`treasurer`), serta pengawasan pelunasan per `8` rombel & modal Detail Rombel Read-Only (`headmaster` + cetak PDF). |
| `FIN-07` | Portal Tagihan Siswa | `student` | Menampilkan total tunggakan aktif, kartu rincian setiap tagihan, riwayat cicilan, dan unduh kuitansi pribadi (diblokir `403` jika mengakses milik siswa lain). |

### 4.5 Modul 4 — `public-website` (`PUB`)

| ID Fitur | Nama Fitur | Aktor | Deskripsi & Ketentuan Utama |
| :--- | :--- | :--- | :--- |
| `PUB-01` | CMS Berita Berkategori & Status Publikasi | `tu` | CRUD artikel (`Pengumuman`, `Prestasi`, `Kegiatan`; `Terbit` vs `Draft`), Kebab aksi (Detail/Edit/Toggle Publikasi/Hapus via `ConfirmDialog`), & pencarian. |
| `PUB-02` | Unggah Foto Sampul Lokal & Tema Preset | `tu` | Unggah gambar sampul (`jpg`, `jpeg`, `png`, `webp` maks `2 MB`) ke Local Storage atau pilih tema sampul preset (`emerald`, `gold`, `blue`) + caption. |
| `PUB-03` | CMS Profil, Visi Misi & Kontak Publik | `tu` | Memperbarui whitelist 4 pengaturan (`visi`, `misi`, `email`, `phone`) pada `settings` tanpa akses mengubah konfigurasi geofencing milik `admin`. |
| `PUB-04` | Beranda & Profil Madrasah `[Non-Login]` | `public_visitor` | Menampilkan identitas, logo resmi, statistik (`284` Siswa, `8` Rombel, `28` GTK), 3 berita terbaru `Terbit`, profil, visi misi, dan NPSN/alamat. |
| `PUB-05` | Direktori GTK Publik (`Read-Only`) | `public_visitor` | Menampilkan GTK aktif (`show_on_public = true`) langsung dari `AcademicReadContract`, dengan filter kategori (`Semua`, `Guru`, `Kepala`, `Tata Usaha`, `Bendahara`). |
| `PUB-06` | Daftar Berita, Detail Artikel & Peta OSM | `public_visitor` | Daftar berita terbit terfilter kategori, halaman detail artikel (artikel `draft` mengembalikan `404`), dan Peta Interaktif Leaflet OSM titik `-7.073237, 109.131516`. |

---

## 5. Ketentuan Teknis & Pengalaman Pengguna (UX)

1. **Konsistensi UI dengan `UI_Mockup_SIM_Madrasah`:** Menggunakan token warna Emerald (`#059669`) + Slate, font offline `@fontsource/plus-jakarta-sans`, serta komponen tunggal `@/components/design-system/*` (Kebab `ActionMenu` `⋮` dengan `<Teleport>`, `DetailList`, `ConfirmDialog` tanpa `window.confirm()`, `DataTable`, `AppPagination` opsi `5/10/25`, `StatusBadge`, `EmptyState` dengan `Reset Filter`, dan `AppToast`).
2. **Desain Responsif Mobile-First (`390px`):** Halaman Guru & Siswa harus nyaman digunakan lewat browser HP (hamburger drawer mobile, tombol presensi besar, tanpa horizontal overflow).
3. **Wajib HTTPS saat Pengujian Perangkat Nyata:** Browser modern mewajibkan HTTPS untuk `Geolocation API` dan kamera `html5-qrcode`.

---

## 6. Rencana Rilis Bertahap (`6 Fase` / `31 Task`)

1. **Fase 0 (`CORE-TSK-01` s/d `CORE-TSK-06`):** Skeleton Modular Monolith, Auth + Spatie RBAC 6 role + `403`, Shared Infrastructure (`school_settings`, `audit_logs`, `media`), Design System Lite, Profil & Admin User RBAC, serta Setting Geofencing OSM.
2. **Fase 1 (`ACD-TSK-01` s/d `ACD-TSK-07`):** Data Induk Akademik, Import Excel/CSV, Kartu QR PDF, Jadwal Anti-Bentrok, dan `AcademicReadContract`.
3. **Fase 2 (`ATT-TSK-01` s/d `ATT-TSK-06`):** Presensi GPS Haversine & QR, Riwayat Pribadi, Layanan Piket Non-HP & Surat Fisik*, Presensi Per Mapel, dan Rekap Terpisah + Ekspor.
4. **Fase 3 (`FIN-TSK-01` s/d `FIN-TSK-05`):** Tarif Biaya & Generate Massal, Pembayaran & Koreksi Audit Log + Kuitansi PDF, Rekap & Laporan Kepsek, serta Portal Tagihan Siswa.
5. **Fase 4 (`PUB-TSK-01` s/d `PUB-TSK-04`):** CMS Berita/Profil TU, Portal Publik Non-Login + Direktori GTK & Peta OSM, dan Dashboard KPI 6 Peran.
6. **Fase 5 (`REL-TSK-01` s/d `REL-TSK-03`):** Seeder Idempoten Skala Riil (`284` Siswa / `28` GTK / `8` Rombel), Audit Regresi & Quality Gate, serta Verifikasi Kesiapan HTTPS & UAT Mitra.
