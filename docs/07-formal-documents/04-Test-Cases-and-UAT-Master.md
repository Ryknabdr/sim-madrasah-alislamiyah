# Master Test Cases & User Acceptance Testing (UAT) — SIM Madrasah

## Metadata Dokumen

| Atribut | Nilai Resmi |
| :--- | :--- |
| **Dokumen** | Rencana Uji Sistem, Master Black-Box Test Cases (`56 Kasus`) & Checklist UAT Mitra |
| **Instansi Mitra** | **MA Al-Islamiyah Danawarih** (NPSN: `20364512`) |
| **Titik Uji Geofencing** | Latitude `-7.073237`, Longitude `109.131516` (`W4GJ+PJ2`, Radius `100 m`, Akurasi `<= 50 m`) |
| **Versi Dokumen** | `1.0.0` |
| **Status** | `Ready for Development` |
| **Tanggal** | `2026-12-04` |

---

## 1. Strategi & Lingkungan Pengujian

### 1.1 Tiga Tingkat Pengujian Wajib
1. **Automated Unit & Feature Tests (Pest PHP pada `SQLite :memory:`):** Menguji determinisme Haversine, bentrok jadwal `422`, RBAC `403`, scoping kepemilikan, ACID `DB::transaction()`, dan `audit_logs` setiap selesai 1 Task ID (`verification-and-testing-guide.md`).
2. **Quality Gates & Visual Browser Check:** `./vendor/bin/pint --test`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, audit PowerShell Design System (`0` temuan), serta uji UI pada Desktop (`1440px`) dan Mobile (`390px`).
3. **Black-Box UAT di Perangkat Nyata (`MySQL` + `HTTPS Tunnel`):** Uji coba skenario 7 aktor langsung di lokasi **MA Al-Islamiyah Danawarih** menggunakan HP Android/iOS melalui URL HTTPS (`cloudflared` / `ngrok` / SSL lokal).

### 1.2 Akun Uji Standar (Password Dev: `password123`)

| Role | Email / Username (`NIP`/`NISN`) | Keterangan Data Uji |
| :--- | :--- | :--- |
| `admin` | `admin@maalislamiyah.sch.id` | Abdul Muiz, S.Kom. |
| `tu` | `tu.khadijah@maalislamiyah.sch.id` | Siti Khadijah, S.Pd. |
| `headmaster` | `kepsek@maalislamiyah.sch.id` | H. Ahmad Fauzi, M.Pd.I. |
| `treasurer` | `bendahara@maalislamiyah.sch.id` | Nurul Hidayah, S.E. |
| `teacher` | `guru.ridwan@maalislamiyah.sch.id` | Ahmad Ridwan, S.Pd. (`mobile_gps`) |
| `student` (GPS) | `202610014@siswa.sch.id` / `0081245901` | M. Rizky Pratama (`X-A`, `mobile_gps`) |
| `student` (Non-HP QR) | `202610015@siswa.sch.id` / `0081245902` | Siti Aisyah Nurhaliza (`X-A`, `qr_piket`, `QR-26-002`) |

---

## 2. Daftar Black-Box Test Cases (`56 Kasus Terstruktur`)

### 2.1 Kelompok A — Autentikasi, RBAC & Shared Core (`TC-CORE-01` s/d `TC-CORE-10`)

| ID Test | Skenario & Aktor | Prasyarat & Data Masukan | Langkah Uji | Hasil Diharapkan | Tipe | Status |
| :--- | :--- | :--- | :--- | :--- | :---: | :---: |
| `TC-CORE-01` | Login dengan `email` sah (`tu`) | Akun `tu` aktif | Buka `/login`, isi email & `password123`, klik Masuk | Redirect `/dashboard`, shared prop role `tu` | Positif | `[ ]` |
| `TC-CORE-02` | Login memakai `username` (`NISN`/`NIP`) | Siswa memiliki `username = 0081245901` | Buka `/login`, isi `0081245901` & `password123`, klik Masuk | Berhasil masuk ke `/dashboard` siswa | Positif | `[ ]` |
| `TC-CORE-03` | Tolak login akun nonaktif / `Lulus` | User `is_active = false` atau siswa `Graduated` | Masukkan kredensial akun nonaktif di `/login` | Login ditolak pesan validasi; tetap guest | Negatif | `[ ]` |
| `TC-CORE-04` | Rate limit login berulang | >5 percobaan sandi salah berturut-turut | Kirim `POST /login` dengan sandi salah 6× | Terblokir sementara pesan throttle (`429`/`422`) | Negatif | `[ ]` |
| `TC-CORE-05` | Ajukan permintaan lupa kata sandi | Modal Lupa Sandi di `/login` | Isi `identifier = 0081245901` & catatan, submit | Baris tersimpan di `password_reset_requests` (`pending`), Toast muncul | Positif | `[ ]` |
| `TC-CORE-06` | Update profil & ganti sandi pribadi | User internal login | Buka `/profile`, ubah `phone` & password baru valid | Profil & password terbarui, flash `success` | Positif | `[ ]` |
| `TC-CORE-07` | Admin tambah user & reset sandi | Login `admin` | Buka `/admin/users`, reset sandi atau nonaktifkan user via `<ConfirmDialog>` | Password/status berubah & tercatat di `audit_logs` | Positif | `[ ]` |
| `TC-CORE-08` | Admin update koordinat & radius geofencing | Login `admin` | Buka `/admin/settings`, ubah radius ke `120 m`, simpan | `school_settings` berubah, Toast tampil, tercatat di `audit_logs` | Positif | `[ ]` |
| `TC-CORE-09` | Akses lintas peran ke `/admin/users` | Login sebagai `tu` / `student` | Akses langsung `GET /admin/users` & `/admin/settings` | Ditolak **`HTTP 403`** tampil `Auth/Forbidden.vue` | RBAC | `[ ]` |
| `TC-CORE-10` | Audit kepatuhan `ConfirmDialog` (tanpa native alert) | Halaman internal UI ter-render | Jalankan skrip grep & uji modal konfirmasi hapus/nonaktif | Tidak ada `window.confirm()`/`alert()`; memakai `ConfirmDialog` | Positif | `[ ]` |

### 2.2 Kelompok B — Modul `academic-management` (`TC-ACD-01` s/d `TC-ACD-12`)

| ID Test | Skenario & Aktor | Prasyarat & Data Masukan | Langkah Uji | Hasil Diharapkan | Tipe | Status |
| :--- | :--- | :--- | :--- | :--- | :---: | :---: |
| `TC-ACD-01` | Aktivasi Tahun Ajaran baru (`RULE-001`) | TA `2025/2026` aktif; ada TA `2026/2027` | `tu` aktifkan TA `2026/2027` (`Ganjil`) | TA baru `is_active = true`, TA lama otomatis `false` (atomik) | Positif | `[ ]` |
| `TC-ACD-02` | CRUD Mapel & tolak kode ganda | Login `tu`; kode `ARB-01` sudah ada | Tambah Mapel baru dengan kode `ARB-01` | Ditolak **`HTTP 422`** pesan kode sudah dipakai | Negatif | `[ ]` |
| `TC-ACD-03` | CRUD Rombel (`X-A`..`XII-Agama`) | Login `tu` | Tambah/edit Rombel beserta wali kelas GTK | Rombel tersimpan dengan wali kelas & jumlah siswa akurat | Positif | `[ ]` |
| `TC-ACD-04` | Tambah Siswa baru + auto `qr_token` & sync username | Login `tu`, pilih rombel `X-A` | Tambah siswa NISN `0099911122` | `qr_token` ter-generate unik & `users.username = 0099911122` | Positif | `[ ]` |
| `TC-ACD-05` | Ubah status siswa jadi `Lulus`/`Nonaktif` | Siswa punya akun user aktif | Ubah status siswa ke `graduated` lalu coba login | `users.is_active` otomatis `false`; siswa gagal login | Positif | `[ ]` |
| `TC-ACD-06` | Import massal Excel/CSV + skip duplikat | Berkas `.xlsx` berisi 2 baris baru + 1 NISN duplikat | Unggah berkas di Modal Import → Pratinjau → Eksekusi | Pratinjau tandai 2 Valid & 1 Duplikat; hanya 2 siswa baru tersimpan | Positif | `[ ]` |
| `TC-ACD-07` | Reset `qr_token` & cetak Kartu QR PDF | Login `tu`; siswa punya `qr_token` lama | Klik Reset Token di `/tu/qr-cards`, lalu klik Cetak PDF Satuan & Massal A4 | Token lama diganti token baru; endpoint PDF balaskan `200 application/pdf` | Positif | `[ ]` |
| `TC-ACD-08` | Tambah jadwal KBM bebas bentrok | Login `tu`, slot `Senin 07:30-09:00` kosong | Simpan slot `Senin 07:30-09:00` untuk `X-A` + Guru A | Jadwal tersimpan dan tampil di Tabel & Matriks Mingguan | Positif | `[ ]` |
| `TC-ACD-09` | Tolak jadwal bentrok guru (`RULE-002`) | Guru A sudah terjadwal `Senin 07:30` di `X-A` | Tambah jadwal Guru A di `Senin 07:30` untuk rombel `X-B` | Ditolak **`HTTP 422`** pesan bentrok guru spesifik | Negatif | `[ ]` |
| `TC-ACD-10` | Tolak jadwal bentrok rombel (`RULE-002`) | Rombel `X-A` sudah terisi `Senin 07:30` | Tambah jadwal Guru B di `Senin 07:30` untuk rombel `X-A` | Ditolak **`HTTP 422`** pesan bentrok rombel spesifik | Negatif | `[ ]` |
| `TC-ACD-11` | Lihat jadwal pribadi (`teacher` & `student`) | Login `teacher` & login `student` `X-A` | Buka `/teacher/schedule` & `/student/schedule` | Guru hanya lihat kelas diajar; Siswa hanya lihat jadwal `X-A` | Positif | `[ ]` |
| `TC-ACD-12` | Proteksi RBAC endpoint Akademik | Login `teacher`, `student`, atau `treasurer` | Akses `/tu/academic/master-data` atau `POST /tu/schedules` | Ditolak **`HTTP 403 Forbidden`** | RBAC | `[ ]` |

### 2.3 Kelompok C — Modul `attendance-geofencing` (`TC-ATT-01` s/d `TC-ATT-14`)

| ID Test | Skenario & Aktor | Prasyarat & Data Masukan | Langkah Uji | Hasil Diharapkan | Tipe | Status |
| :--- | :--- | :--- | :--- | :--- | :---: | :---: |
| `TC-ATT-01` | Check-in GPS valid di dalam radius | Pusat `-7.073237, 109.131516`, radius `100 m`; koordinat uji ~`38 m`, `accuracy = 11 m` | `student`/`teacher` klik *Catat Presensi Masuk* sebelum `07:00` | Tersimpan ke `daily_attendances` (`status = present`, `distance <= 100`) | Positif | `[ ]` |
| `TC-ATT-02` | Check-in GPS valid setelah `07:00` WIB | Jam uji `07:18` WIB; jarak `38 m`, `accuracy = 11 m` | Submit `check_in` GPS | Tersimpan dengan `status = late` & `late_minutes = 18` | Positif | `[ ]` |
| `TC-ATT-03` | Tolak GPS di luar radius `100 m` (`RULE-003`) | Koordinat uji berjarak ~`142 m` dari titik pusat | Submit `POST /attendance/daily/gps` | Ditolak **`HTTP 422`** (*berada di luar radius 100 m*); DB kosong | Negatif | `[ ]` |
| `TC-ATT-04` | Tolak akurasi GPS buruk (`> 50 m`) | Jarak `25 m`, namun `accuracy_meters = 85` | Submit `POST /attendance/daily/gps` | Ditolak **`HTTP 422`** pesan akurasi GPS buruk (`> 50 m`) | Negatif | `[ ]` |
| `TC-ATT-05` | Validasi jam pulang (`check_out_time`) | `check_out_time = 14:00`; uji jam `10:00` vs `14:05` | Submit `check_out` jam `10:00`, lalu ulang jam `14:05` | Jam `10:00` ditolak **`HTTP 422`**; jam `14:05` berhasil disimpan | Negatif/Positif | `[ ]` |
| `TC-ATT-06` | Scan QR Mandiri sah & tolak kartu siswa lain | Login siswa A (`QR-26-001`); token siswa B (`QR-26-002`); `gate_qr_token` | Submit `/attendance/daily/qr` dengan `QR-26-002`, lalu dengan `QR-26-001` | Scan kartu milik B ditolak **`HTTP 422`**; kartu sendiri / `gate_qr_token` sukses | Negatif/Positif | `[ ]` |
| `TC-ATT-07` | Anti-duplikasi & Alert Sudah Absen lintas mode (`RULE-005`) | Siswa A (`mobile_gps` atau `qr_piket`) sudah `check_in` hari ini via QR Piket | Siswa A membuka `/attendance/daily` lalu mencoba submit `check_in` via GPS pada hari sama | UI langsung menampilkan alert info sudah presensi; submit tidak membuat baris ganda dan mengembalikan `flash.info` tanpa error `422`/`500` | Positif | `[ ]` |
| `TC-ATT-08` | Guru Piket scan QR siswa (Non-HP / Cadangan `RULE-004`) | Login `teacher`; siswa `0081245902` (`QR-26-002`) belum absen | Buka `/teacher/piket`, kirim `qr_token = QR-26-002`, lalu scan ulang `QR-26-002` kedua kali | Scan pertama tersimpan `method = qr_piket`, `recorded_by = guru`; scan ulang tampilkan alert info *"sudah tercatat hari ini"* tanpa baris ganda | Positif | `[ ]` |
| `TC-ATT-09` | Guru Piket input `Izin*`/`Sakit*` surat fisik & alert status | Login `teacher`; siswa `0081245901` | Isi form surat fisik (`Sakit*`, keterangan orang tua), lalu siswa membuka & mencoba GPS check-in | Status `sick` (`manual_piket`) tersimpan + `audit_logs` tercatat; halaman siswa menampilkan alert info `Sakit*` & submit GPS tidak menimpa DB | Positif | `[ ]` |
| `TC-ATT-10` | Input Presensi Per Mapel & tombol *Set Semua Hadir* | Login `teacher`; punya jadwal di `X-A` | Pilih sesi kelasnya, klik *Set Semua Hadir*, ubah 1 siswa ke `Alpha`, simpan | Seluruh siswa kelas tersimpan di `lesson_attendances` dalam transaksi atomik | Positif | `[ ]` |
| `TC-ATT-11` | Guru dilarang isi Presensi Mapel jadwal guru lain | Login Guru A; ID jadwal milik Guru B | Kirim `POST /teacher/lesson-attendance` dengan `schedule_id` Guru B | Ditolak **`HTTP 403 Forbidden`** | RBAC | `[ ]` |
| `TC-ATT-12` | Riwayat Kehadiran Pribadi terisolasi | Login `student` A | Buka `/attendance/history`, filter bulan & status | Hanya menampilkan catatan kehadiran milik `student` A | Positif | `[ ]` |
| `TC-ATT-13` | Rekap Terpisah Siswa vs Guru & Koreksi TU | Login `tu`; tersedia data harian siswa & guru | Buka `/recap/attendance` Tab Siswa vs Tab Guru (Harian/Bulanan), lalu koreksi status | Tab terpisah & terfilter rapi; koreksi `tu` tersimpan & menulis `audit_logs` | Positif | `[ ]` |
| `TC-ATT-14` | Read-Only `headmaster` di Rekap & Ekspor PDF/Excel | Login `headmaster` | Buka `/recap/attendance`, unduh PDF & `.xlsx`, lalu coba `PATCH /recap/attendance/{id}/correct` | Tampil & ekspor PDF/Excel sukses `200`; `PATCH` koreksi ditolak **`HTTP 403`** | RBAC | `[ ]` |

### 2.4 Kelompok D — Modul `finance-management` (`TC-FIN-01` s/d `TC-FIN-11`)

| ID Test | Skenario & Aktor | Prasyarat & Data Masukan | Langkah Uji | Hasil Diharapkan | Tipe | Status |
| :--- | :--- | :--- | :--- | :--- | :---: | :---: |
| `TC-FIN-01` | Kelola Jenis Tagihan & tolak nominal `<= 0` | Login `treasurer` | Simpan tarif `amount = 0` / `-5000`, lalu simpan `150000` | Nominal `<= 0` ditolak **`HTTP 422`**; `150000` tersimpan | Negatif/Positif | `[ ]` |
| `TC-FIN-02` | Generate Tagihan Massal via Kontrak Akademik | Tarif SPP Rp `150.000`; `X-A` berisi `36` siswa aktif | Eksekusi Generate Tagihan untuk `X-A` periode `Desember 2026` | Terbit tepat `36` baris di `student_bills` berstatus `unpaid` | Positif | `[ ]` |
| `TC-FIN-03` | Anti-duplikasi saat Generate ulang periode sama | `X-A` sudah digenerate untuk `Desember 2026` | Jalankan ulang Generate untuk `Semua Rombel` periode `Desember 2026` | `36` siswa `X-A` tidak diduplikasi; hanya rombel lain yang belum ada ter-insert | Positif | `[ ]` |
| `TC-FIN-04` | Catat pembayaran `Cicil` valid & tidak valid | Tagihan Rp `150.000` (`paid = 0`) | Submit `Cicil` Rp `150.000` (atau Rp `0`), lalu submit `Cicil` Rp `100.000` | Rp `150.000`/`0` ditolak **`HTTP 422`**; Rp `100.000` sukses (`status = partial`, `KW-...` terbit) | Negatif/Positif | `[ ]` |
| `TC-FIN-05` | Pelunasan `Lunas` wajib sama dengan sisa tagihan | Tagihan `Cicil` sisa Rp `50.000` | Submit `Lunas` Rp `40.000`, lalu submit `Lunas` Rp `50.000` | Rp `40.000` ditolak **`HTTP 422`**; Rp `50.000` sukses (`status = paid`, sisa `0`) | Negatif/Positif | `[ ]` |
| `TC-FIN-06` | Koreksi `Lunas -> Cicil` + Audit Log (`RULE-007`) | Tagihan sudah `paid` (`150.000`) | Ubah status ke `Cicil` nominal Rp `75.000` disertai alasan koreksi | `paid_amount = 75000`, pembayaran lama `is_voided = true`, entri koreksi + `audit_logs` tersimpan dalam `DB::transaction()` | Positif | `[ ]` |
| `TC-FIN-07` | Reset tagihan ke `Belum Lunas` | Tagihan bernilai `paid`/`partial` | Pilih status `Belum Lunas` dengan alasan reset | `paid_amount = 0`, seluruh `bill_payments` terkait `is_voided = true`, `audit_logs` tercatat | Positif | `[ ]` |
| `TC-FIN-08` | Cetak Kuitansi Pembayaran PDF & Ekspor Tunggakan | Tagihan memiliki pembayaran aktif | Unduh `/finance/bills/{bill}/receipt-pdf`, PDF & `.xlsx` tunggakan | Kuitansi PDF (`KW-...`) & file ekspor tunggakan terunduh `200` | Positif | `[ ]` |
| `TC-FIN-09` | Laporan Keuangan 8 Rombel Read-Only `headmaster` | Login `headmaster` | Buka `/headmaster/finance-report`, lihat modal detail, unduh PDF, coba `POST /treasurer/bills/{id}/payment` | Laporan & PDF terbaca penuh; `POST` bayar ditolak **`HTTP 403`** | RBAC | `[ ]` |
| `TC-FIN-10` | Portal Tagihan Siswa melihat data sendiri | Login `student` A | Buka `/student/bills`, lihat total tunggakan, riwayat cicilan, unduh kuitansi sendiri | Data tagihan & kuitansi milik A akurat tanpa tombol edit/bayar | Positif | `[ ]` |
| `TC-FIN-11` | Siswa dilarang intip tagihan/kuitansi siswa lain | Login `student` A; `{bill}` milik `student` B | Buka `/finance/bills/{bill_B}/receipt-pdf` | Ditolak **`HTTP 403 Forbidden`** oleh `StudentBillPolicy` | RBAC | `[ ]` |

### 2.5 Kelompok E — Modul `public-website`, Dashboard & Seeder (`TC-PUB-01` s/d `TC-PUB-09`)

| ID Test | Skenario & Aktor | Prasyarat & Data Masukan | Langkah Uji | Hasil Diharapkan | Tipe | Status |
| :--- | :--- | :--- | :--- | :--- | :---: | :---: |
| `TC-PUB-01` | Akses 5 halaman Web Publik tanpa login | Pengguna belum login (`public_visitor`) | Buka `/`, `/profil`, `/direktori-gtk`, `/berita`, `/berita/{published}`, `/peta` | Semua merender `200 OK` via `PublicLayout` tanpa bocor data siswa/SPP | Positif | `[ ]` |
| `TC-PUB-02` | Artikel `draft` diblokir `404` untuk publik | Ada artikel `status = draft` slug `rahasia-draft` | Pengunjung non-login buka `/berita/rahasia-draft` | Tidak muncul di list `/berita` dan akses slug membalas **`HTTP 404`** | Negatif | `[ ]` |
| `TC-PUB-03` | Direktori GTK sinkron *Read-Only* dari Akademik | TU menambah GTK baru (`show_on_public = true`) di Akademik | Buka `/direktori-gtk` lalu uji filter kategori | GTK baru langsung muncul otomatis; GTK `show_on_public = false` tidak tampil | Positif | `[ ]` |
| `TC-PUB-04` | Peta Lokasi OSM menampilkan titik resmi | Setting koordinat `-7.073237, 109.131516` | Buka `/peta` dan `/admin/settings` | Peta Leaflet OSM & marker `divIcon` tampil tanpa error console/404 aset | Positif | `[ ]` |
| `TC-PUB-05` | CMS TU upload sampul lokal valid vs tolak MIME | Login `tu` | Unggah file `.exe`/`.pdf` sebagai sampul berita, lalu unggah `.png`/`.jpg` | File non-gambar ditolak **`HTTP 422`**; gambar valid tersimpan di local storage | Negatif/Positif | `[ ]` |
| `TC-PUB-06` | CMS TU ubah profil publik hanya whitelist 4 key | Login `tu` | Submit `PUT /tu/public-website/profile` disertai injeksi `school_latitude` palsu | Hanya `visi`/`misi`/`email`/`phone` tersimpan; `school_latitude` tidak berubah | Keamanan | `[ ]` |
| `TC-PUB-07` | Proteksi RBAC CMS Website Publik | Login `admin` / `treasurer` / `student` | Akses `/tu/public-website` atau `POST /tu/public-website/posts` | Ditolak **`HTTP 403 Forbidden`** | RBAC | `[ ]` |
| `TC-PUB-08` | Dashboard KPI 6 Peran memuat data riil | Login bergantian ke 6 akun demo | Buka `/dashboard` untuk `admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student` | Seluruh kartu KPI & tombol pintasan terbuka normal (`200 OK`, nol query error) | Positif | `[ ]` |
| `TC-PUB-09` | Idempotensi Seeder Skala Riil (`REL-TSK-01`) | Database bersih | Jalankan `php artisan migrate:fresh --seed` lalu `php artisan db:seed` kedua kalinya | Tanpa error duplikasi; tepat `284` siswa, `28` GTK, `8` rombel, `6` role | Positif | `[ ]` |

---

## 3. Checklist Uji Antarmuka Browser & UAT Lapangan Mitra

### 3.1 Checklist Uji UI & Responsivitas (`Desktop 1440px` & `Mobile 390px`)
- [ ] Sidebar `260px` pada desktop berubah menjadi tombol `☰ Menu` mobile drawer saat viewport `390px` tanpa *horizontal overflow*.
- [ ] Tombol aksi baris tabel memakai Kebab `⋮` (`ActionMenu` via `<Teleport to="body">`) dan tidak terpotong pada baris paling bawah.
- [ ] Seluruh konfirmasi hapus/nonaktifkan/toggle status memakai `<ConfirmDialog>` (nol `window.confirm()` / `alert()`).
- [ ] Pencarian nihil pada tabel menampilkan `<EmptyState>` + tombol `Reset Filter`; paginasi menyediakan opsi `5 / 10 / 25`.
- [ ] Setiap mutasi menampilkan `AppToast` otomatis dari watcher flash props.

### 3.2 Skenario UAT Lapangan di **MA Al-Islamiyah Danawarih** (`REL-TSK-03`)
1. **Persiapan HTTPS (`cloudflared` / `ngrok` / SSL):** Pastikan URL diawali `https://` saat diuji di HP Guru & Siswa.
2. **Alur End-to-End 7 Aktor:**
   - **Admin:** Verifikasi/kalibrasi titik pusat `-7.073237, 109.131516` (`W4GJ+PJ2`) di halaman madrasah dan uji absen siswa dari **ruang kelas terjauh** guna memastikan tidak ada *false-reject* akibat *indoor GPS drift*.
   - **Tata Usaha:** Uji tambah/import siswa, cetak PDF Kartu QR `X-A`, susun 1 jadwal + coba jadwal bentrok (`422`), cek Rekap Terpisah, & terbitkan 1 berita dengan foto sekolah.
   - **Guru:** Uji scan Kartu QR fisik siswa non-HP via kamera HP (`< 2 detik`), input manual `Sakit*` surat fisik, & input presensi mapel (`Set Semua Hadir`).
   - **Siswa:** Uji absen GPS dari dalam halaman sekolah (`<= 100 m`), cek jadwal kelas, & buka Portal Tagihan SPP.
   - **Bendahara:** Catat cicilan & pelunasan siswa loket TU, uji 1 koreksi `Lunas -> Cicil` + cek Audit Log, serta cetak Kuitansi PDF.
   - **Kepala Sekolah:** Tinjau Dashboard KPI, Rekap Presensi Terpisah, & Laporan Keuangan 8 Rombel (pastikan mode *Read-Only*).
   - **Pengunjung Publik:** Buka website tanpa login dari HP untuk mengecek Beranda, Direktori GTK, Berita, dan Peta Lokasi.
