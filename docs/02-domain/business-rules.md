# Core Business Rules Specification

## Metadata

- **Document Title**: Core Business Rules Specification
- **Document ID**: `domain-business-rules`
- **Archetype**: `Domain`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Seluruh Modul Bisnis & Implementasi Backend`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menetapkan aturan bisnis makro (*Global Invariants*) yang wajib ditegakkan secara deterministik di seluruh sistem **MA Al-Islamiyah Danawarih**.

---

## 2. Aturan Bisnis Makro (`RULE-001` s/d `RULE-008`)

### `RULE-001` — Single Active Academic Period
Pada satu waktu hanya boleh terdapat **tepat satu** `AcademicYear` (beserta semester `Ganjil` atau `Genap`) yang berstatus `active`. Pengaktifan periode baru otomatis menonaktifkan periode sebelumnya dalam transaksi atomik.

### `RULE-002` — Validasi Jadwal Anti-Bentrok (`HTTP 422`)
Pada penyusunan jadwal pelajaran di `academic-management`, sistem **wajib menolak** (`HTTP 422 Unprocessable Entity`) penyimpanan atau perubahan slot jadwal apabila pada kombinasi `academic_year_id`, `day_of_week`, dan `lesson_slot` yang sama:
1. **Guru pengampu** sudah terjadwal di rombel lain; ATAU
2. **Rombongan belajar** sudah terisi oleh mata pelajaran/guru lain.

### `RULE-003` — Strict Server-Side Geofencing (`<= 100 m` & Akurasi `<= 50 m`)
Presensi harian melalui HP pribadi (`mobile_gps`) **wajib** menghitung jarak Haversine dan memvalidasi sinyal GPS di **server**:
- Jika jarak ke titik koordinat pusat madrasah `> geofence_radius_meters` (default `100 m`) ATAU `accuracy_meters > max_gps_accuracy_meters` (default `50 m`), sistem **wajib menolak** (`HTTP 422`) dengan pesan jarak aktual vs batas radius.
- Tidak mengandalkan perhitungan validasi sisi klien semata.

### `RULE-004` — Inklusivitas Siswa Non-HP & Surat Fisik* (`No Online Leave Form`)
Sistem mengakomodasi kondisi madrasah/pesantren yang melarang atau membatasi HP siswa:
1. Siswa tanpa HP presensi melalui **Kartu QR Siswa** yang dipindai Guru Piket (`qr_piket`).
2. Status **Izin*** atau **Sakit*** dicatat secara manual oleh Guru Piket / Tata Usaha berdasarkan **surat fisik** dari orang tua/wali (`manual_piket`). Siswa tidak mengajukan izin/sakit secara mandiri lewat form online.

### `RULE-005` — Anti-Duplikasi Presensi Harian & Alert Informatif Sudah Absen (Lintas Mode Bebas)
Setiap pelaku presensi (`teacher` maupun `student`) hanya diperbolehkan memiliki maksimal **1 catatan masuk (`check_in`)** dan **1 catatan pulang (`check_out`)** pada tanggal yang sama melalui indeks komposit unik `(user_id, attendance_date, type)`:
1. **Bebas Lintas Mode**: Siswa bebas melakukan presensi mandiri melalui HP (`mobile_gps` / QR mandiri) **atau** diabsenkan oleh Guru Piket melalui Scan Kartu QR (`qr_piket`) — kolom `students.attendance_mode` hanya berfungsi sebagai label/preferensi default dan **tidak memblokir** penggunaan metode lainnya.
2. **Idempoten dengan Alert Sudah Presensi (Bukan Ditolak Error)**: Apabila pelaku presensi sudah tercatat pada tanggal dan sesi yang sama (baik via GPS, Scan QR Piket, maupun `Izin*`/`Sakit*` surat fisik `manual_piket`), halaman presensi langsung menampilkan **alert informasi sudah absen** (jam & metode pencatatan), dan percobaan kirim/scan ulang pada hari dan sesi yang sama tetap ditangani secara ramah tanpa menambah baris ganda di database dan tanpa memunculkan penolakan error keras (`422` hanya dipakai untuk pelanggaran validasi seperti di luar radius `> 100 m`, akurasi `> 50 m`, di luar jam pulang, atau scan kartu milik siswa lain).

### `RULE-006` — Pemisahan Tegas Rekap Siswa vs Rekap Guru & Mode Read-Only Pimpinan
Rekap presensi wajib dipisah antara **Rekap Siswa (`284`)** dan **Rekap Guru (`28`)** pada mode **Harian** dan **Bulanan**. **Tata Usaha** berwenang melakukan koreksi status administratif (wajib ber-Audit Log) dan ekspor PDF/Excel, sedangkan **Kepala Sekolah** murni bersifat **Read-Only**.

### `RULE-007` — Integritas Keuangan Manual Tunai & ACID (`DB::transaction`)
Pembayaran SPP/iuran dilakukan **tunai di loket TU** (tanpa payment gateway):
1. Generate tagihan massal wajib mencegah duplikasi tagihan untuk `(student_id, fee_type_id, period_label)` pada periode yang sama.
2. Status `Lunas` (`paid`) mensyaratkan nominal pelunasan tepat sama dengan `sisa_tagihan` (`total - paid`); status `Cicil` (`partial`) mensyaratkan nominal `> 0` dan `< sisa_tagihan` (atau `< total` saat koreksi `Lunas -> Cicil`); reset ke `Belum Lunas` (`unpaid`) mereset nominal terbayar ke `0` dan membatalkan kuitansi aktif.
3. Seluruh mutasi pencatatan pembayaran dan koreksi status wajib dibungkus **`DB::transaction()`** dan menulis jejak ke **`audit_logs`**.

### `RULE-008` — Contract-Based Access, Deterministic Non-AI & Configurable Policies
- Modul dilarang melakukan query tulis langsung ke tabel modul lain (wajib lewat *Module Contract* atau Action pemilik data).
- Seluruh nilai konfigurasi (koordinat GPS sekolah, radius `100 m`, akurasi `50 m`, jam masuk `07:00`, pulang `14:00`) berasal dari database `settings`, bukan konstanta hardcoded.
- Seluruh logika sistem bekerja deterministik tanpa integrasi AI/LLM eksternal.

---

## 3. Verification & Compliance

Setiap aturan `RULE-001` s/d `RULE-008` wajib diuji dengan **Pest Feature Tests**, khususnya:
1. Penolakan jadwal bentrok guru/rombel (`HTTP 422`).
2. Penolakan presensi GPS di luar radius `100 m` / akurasi buruk (`HTTP 422`) & penolakan absen ganda.
3. Penolakan akses lintas peran (`HTTP 403`), termasuk larangan Kepala Sekolah atau Siswa melakukan mutasi data.
4. Validasi nominal `Cicil`/`Lunas` dan pencatatan `audit_logs` di dalam `DB::transaction()`.
