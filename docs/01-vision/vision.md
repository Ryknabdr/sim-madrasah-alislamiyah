# System Vision & Scope Specification — MA Al-Islamiyah Danawarih

## Metadata

- **Document Title**: System Vision & Scope Specification
- **Document ID**: `gov-vision-main`
- **Archetype**: `Governance`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Seluruh Stakeholder, Tim Pengembang, AI Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Executive Summary & Purpose

### North Star

Membangun **Sistem Informasi Manajemen Madrasah Terintegrasi** untuk **MA Al-Islamiyah Danawarih** (NPSN `20364512`, alamat **Jl. Ki Gede Sebayu, RT.04/RW.04, Dukuhkandang, Danawarih, Kec. Balapulang, Kabupaten Tegal, Jawa Tengah 52464** • Plus Code `W4GJ+PJ2`) dalam arsitektur **Single-School Modular Monolith** yang memadukan **4 modul domain terisolasi** (`academic-management`, `attendance-geofencing`, `finance-management`, `public-website`) dan **Shared Core** (`auth-rbac`, `settings`, `media`) secara deterministik (Non-AI), ringan dijalankan pada infrastruktur satu madrasah, serta selaras dengan kondisi operasional di lapangan.

### Background & Problem Statement (Konteks Mitra Riil)

Dengan skala layanan **284 siswa aktif**, **28 GTK**, dan **8 rombongan belajar (`X-A`, `X-B`, `XI-IPA`, `XI-IPS`, `XI-Agama`, `XII-IPA`, `XII-IPS`, `XII-Agama`)**, madrasah menghadapi empat persoalan operasional utama:

1. **Data Induk & Jadwal Belum Terpadu**: Pengelolaan data siswa, GTK, rombel, mapel, dan jadwal masih terpisah serta rawan terjadi bentrok jadwal guru maupun kelas.
2. **Presensi Harian Rentan Manipulasi Lokasi & Harus Inklusif Bagi Siswa Non-HP**: Presensi lewat HP memerlukan validasi lokasi fisik sekolah (geofencing), namun di lingkungan madrasah/pesantren tidak seluruh siswa membawa smartphone sehingga sistem wajib menyediakan **Kartu QR Siswa (`qr_piket`)** serta pencatatan izin/sakit dari **surat fisik orang tua (`manual_piket`)**, disertai pemisahan tegas antara rekap presensi siswa dan guru.
3. **Transparansi Keuangan SPP Manual Belum Terdigitalisasi Secara Simpel**: Pembayaran tetap dilakukan tunai di loket Tata Usaha oleh Bendahara tanpa *payment gateway*, namun catatan status (`Belum Lunas`, `Cicil`, `Lunas`), jejak audit koreksi, cetak kuitansi PDF, laporan tunggakan Kepala Sekolah, serta pemantauan tagihan oleh siswa/wali murid perlu terintegrasi langsung dengan data induk akademik.
4. **Website Publik Belum Tersinkron Dengan Data Internal**: Masyarakat dan wali murid membutuhkan informasi profil, peta lokasi (OSM), berita berkategori, serta direktori GTK yang selalu mutakhir mengikuti perubahan data akademik tanpa input ulang.

---

## 2. Core Principles & Evaluative Priority

### Core Values

1. **Single-School Practicality**: Ringan, cepat, dan langsung sesuai kebutuhan operasional satu madrasah tanpa over-engineering.
2. **Single Source of Truth**: Modul `academic-management` menjadi sumber data induk tunggal bagi siswa, GTK, rombel, mapel, dan jadwal.
3. **Deterministic Non-AI Reliability**: Seluruh keputusan sistem (jarak Haversine `<= 100 m`, cek bentrok jadwal, pencegahan absen ganda, transaksi pembayaran & audit log) bersifat **100% pasti** berbasis rumus matematis, validasi aturan, dan transaksi ACID (`DB::transaction`) tanpa model AI/LLM eksternal.
4. **Module Boundary Discipline**: Komunikasi lintas modul hanya melalui **Read-Only Contracts** atau Action resmi pemilik data—antarmodul dilarang menulis langsung ke tabel modul lain.
5. **Non-HP & Low-Friction Inclusivity**: Siswa tanpa HP difasilitasi penuh oleh Kartu QR (`qr_piket`) dan surat fisik orang tua (`manual_piket`); tidak ada kewajiban form izin online dari HP siswa.

### Decision Priority

```text
Keamanan & Akurasi Data (RBAC + ACID + Haversine) ──► Kemudahan Operasional Sekolah ──► Isolasi 4 Modul ──► Kecepatan Implementasi
```

---

## 3. Scope Boundaries

### Included Scope (Target Rilis MVP — 4 Modul + Shared Core)

1. **Shared Core (`auth-rbac`, `settings`, `media`)**:
   - Login terpadu dan manajemen akun **6 peran internal** (`admin`, `tu`, `headmaster`, `treasurer`, `teacher`, `student`) via `spatie/laravel-permission` (blokir `HTTP 403`), kelola profil & kata sandi pribadi, serta reset sandi terverifikasi Admin/TU.
   - Pengaturan profil madrasah, titik koordinat GPS pusat, radius geofencing (default `100 m`), batas akurasi GPS (`<= 50 m`), jam masuk (`07:00`) dan pulang (`14:00`), serta audit log.
2. **Modul 1 — `academic-management`**:
   - CRUD Data Induk (`Siswa`, `GTK`, `Rombel`, `Mapel`, `Tahun Ajaran`) + status akademik (`Aktif`, `Lulus`, `Mutasi`, `Nonaktif`, `Cuti`), Import Massal Excel/CSV (`.xlsx`/`.csv`) dengan pratinjau validasi & lewati duplikat, Generate/Reset Token & Cetak Kartu QR Siswa (Satuan/Massal PDF A4), Penyusunan Jadwal Anti-Bentrok (`HTTP 422`) dengan tampilan Tabel + Matriks Mingguan Senin–Sabtu, serta Lihat Jadwal Guru & Siswa.
3. **Modul 2 — `attendance-geofencing`**:
   - Presensi Harian Masuk/Pulang (`teacher` & `student` mewarisi `Pelaku Presensi`) melalui **GPS Haversine (`<= 100 m`, akurasi `<= 50 m`)** atau **Scan Kartu QR** alternatif, dikunci indeks unik komposit anti-duplikasi.
   - Layanan Piket Guru: Scan Kartu QR Siswa Non-HP (`< 2 detik`) dan Input Manual Izin*/Sakit* dari surat fisik orang tua.
   - Input Presensi Per Mata Pelajaran (Hadir, Izin*, Sakit*, Alpha + Set Semua Hadir + catatan sesi opsional).
   - Riwayat Kehadiran Pribadi dengan filter bulan & status.
   - Rekap Presensi Terpisah (**Tab Siswa** & **Tab Guru**, mode **Harian** & **Bulanan**), koreksi status oleh **Tata Usaha**, monitoring **Read-Only Kepala Sekolah**, dan Ekspor PDF/Excel.
4. **Modul 3 — `finance-management`**:
   - Kelola Jenis Tagihan (SPP Bulanan, Iuran PTS, Iuran PAS, Seragam/Sekali Bayar) & Generate Tagihan Massal via `AcademicReadContract` (anti-duplikasi periode).
   - Pencatatan Pembayaran Tunai Loket TU oleh **Bendahara** (`Belum Lunas`, `Cicil`, `Lunas`) dengan aturan validasi nominal ketat, Koreksi Status wajib ber-Audit Log dalam `DB::transaction()`, Riwayat Cicilan & Audit, dan Cetak Kuitansi PDF.
   - Ekspor Rekap Tunggakan (PDF & Excel), Laporan Keuangan per Rombel **Read-Only** untuk **Kepala Sekolah**, dan **Portal Tagihan Siswa** (untuk Siswa & Wali Murid).
5. **Modul 4 — `public-website`**:
   - CMS **Tata Usaha**: Kelola Berita & Informasi Berkategori (`Pengumuman`, `Prestasi`, `Kegiatan`, status `Terbit`/`Draft`) dengan unggah foto sampul lokal atau tema preset, serta Kelola Profil, Visi Misi & Kontak.
   - Halaman Publik **Non-Login** untuk `Pengunjung Publik`: Beranda, Profil & Visi Misi, Direktori GTK (sinkron otomatis *Read-Only* dari `academic-management`), Berita & Detail Artikel, serta Peta Lokasi Interaktif (Leaflet.js + OpenStreetMap).

### Anti-Vision & Excluded Scope (Di Luar Cakupan Proyek)

- **Bukan Multi-Tenant SaaS**: Khusus untuk satu madrasah (`MA Al-Islamiyah Danawarih`), tanpa `tenant_id` maupun modul langganan sekolah lain.
- **Tidak Mencakup Modul Non-Scope Proposal v5**: Tidak menyertakan modul SPMB terpisah, E-Rapor nilai akademik, CBT/LMS, Poin Pelanggaran/SP/BK, ataupun Jurnal Mengajar terpisah.
- **Tidak Menggunakan Payment Gateway Online**: Pembayaran SPP/iuran murni dicatat manual oleh Bendahara setelah pembayaran tunai diterima di loket TU.
- **Tidak Menggunakan Form Pengajuan Izin Online oleh Siswa**: Izin/sakit siswa dilaporkan dengan surat fisik orang tua ke guru piket / TU.
- **Tidak Menggunakan AI / LLM Eksternal**: Sistem 100% deterministik (Non-AI).

---

## 4. Definition of Done (Visi)

Dokumen visi dianggap sah menjadi acuan pengembangan apabila seluruh modul pada `docs/06-modules/` hanya mencakup 4 modul resmi + Shared Core di atas, menegakkan batasan 7 aktor final, dan mematuhi seluruh kontrak integrasi tanpa fitur *out-of-scope*.
