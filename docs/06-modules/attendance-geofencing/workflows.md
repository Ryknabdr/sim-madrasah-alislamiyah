# Workflows: Manajemen Presensi & Geofencing (`attendance-geofencing`)

## Metadata

- **Document Title**: Workflows — Manajemen Presensi & Geofencing
- **Document ID**: `mod-attendance-workflows`
- **Archetype**: `Workflow`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `attendance-geofencing`
- **Last Updated**: `2026-12-04`

---

## 1. Alur Presensi Harian GPS (`mobile_gps`) & Tab QR Mandiri — Guru & Siswa

```text
Pelaku Presensi buka menu "Presensi Masuk / Pulang"
   ├── Cek data hari ini: jika check_in / check_out sudah tercatat (GPS / QR Piket / Izin* / Sakit*)
   │     └── Tampilkan AppAlert informatif di halaman ("Sudah tercatat presensi ... pada pukul {HH:mm} WIB via {metode}") & kunci tombol sesi terkait
   ├── Tab 1: GPS Haversine -> Browser kirim latitude, longitude, accuracy_meters -> SubmitDailyGpsAttendanceAction::execute()
   │     ├── Jika (user_id, today, type) sudah ada / berstatus Izin* atau Sakit* -> Jangan tolak error 422; pertahankan record pertama & redirect dengan Flash Info ("Anda sudah tercatat presensi hari ini ...")
   │     ├── Hitung Haversine terhadap settings.school_latitude & school_longitude
   │     ├── distance > radius_meters (100 m) atau accuracy > max_accuracy (50 m)? -> HTTP 422
   │     └── Valid -> Simpan ke daily_attendances (status present/late, distance_meters, accuracy_meters)
   │                -> Redirect dengan Flash Success ("Presensi Masuk dicatat • Jarak {X} m")
   └── Tab 2: Scan Kartu QR -> Tampilkan "Kartu QR Saya" (untuk ditunjukkan di Piket) + pemindai html5-qrcode
         └── Submit ScanQrAttendanceAction (mandiri):
               ├── Role student: wajib cocok dengan qr_token milik user login sendiri ATAU gate_qr_token madrasah (kartu siswa lain tetap ditolak 422)
               ├── Jika sudah tercatat pada hari & sesi yang sama -> Kembalikan Flash Info informatif tanpa insert ganda
               └── Role teacher: wajib cocok dengan gate_qr_token madrasah (atau GTK-{nip})
```

---

## 2. Alur Layanan Piket (`teacher`): Scan QR Non-HP & Input Manual Surat*

### A. Scan Kartu QR Siswa (`qr_piket`)
1. Guru Piket membuka **Scan QR Piket & Surat*** → Tab `1. Scan Kartu QR Siswa (Non-HP)`.
2. Kamera `html5-qrcode` membaca `qr_token` dari kartu siswa (`< 2 detik`).
3. `ScanQrAttendanceAction` (mode piket):
   - Panggil `AcademicReadContract::findStudentByQrToken($qrToken)` (berlaku untuk seluruh siswa aktif baik bertanda `qr_piket` maupun `mobile_gps`).
   - Tentukan tipe (`check_in` jika belum masuk, atau `check_out` jika sudah jam pulang dan belum pulang).
   - Cek catatan harian; jika sudah tercatat (via GPS sendiri, scan QR sebelumnya, atau `Izin*`/`Sakit*`), jangan tolak sebagai error — pertahankan record pertama tanpa insert ganda dan tampilkan alert/toast informatif (`"Sudah presensi: {nama} sudah tercatat hari ini pukul {jam} via {metode}"`).
   - Jika valid dan belum tercatat, simpan `method = qr_piket`, `recorded_by = guru_piket.id`.

### B. Input Manual Izin* / Sakit* Surat Fisik (`manual_piket`)
1. Guru Piket membuka Tab `2. Input Manual Izin / Sakit (Surat Fisik*)`.
2. Memilih Siswa, Tanggal, Status (`Sakit*` atau `Izin*`), dan keterangan surat fisik orang tua.
3. `RecordManualLeaveAction` menjalankan `DB::transaction()` menyimpan/memperbarui baris harian pada tanggal tersebut dengan `method = manual_piket` serta mencatat `AuditLog`.

---

## 3. Alur Input Presensi Per Mata Pelajaran (`teacher`)

1. Guru membuka **Input Presensi Per Mapel**, memilih sesi jadwal miliknya (`Hari + Slot + Mapel + Rombel`), atau klik langsung dari Dashboard Guru.
2. Daftar siswa rombel dimuat via `AcademicReadContract::getActiveStudents($rombelId)`.
3. Guru dapat klik **`Set Semua Hadir`** lalu menyesuaikan siswa yang `Izin*`, `Sakit*`, atau `Alpha`, menambahkan catatan per siswa & catatan materi opsional, lalu klik **Simpan**.

---

## 4. Alur Rekap Presensi Terpisah, Koreksi TU & Ekspor (`tu`, `headmaster`)

1. `tu` atau `headmaster` membuka **Rekap Presensi (Siswa & Guru)**.
2. Memilih **Tab Siswa (284)** atau **Tab Guru (28)**, serta mode **Rekap Harian** (tanggal) atau **Rekap Bulanan** (bulan), plus pencarian & filter Rombel (khusus tab Siswa).
3. Klik ikon kebab **`⋮`** pada baris untuk melihat **Detail Log Presensi** atau *(khusus `tu`)* **Koreksi Status Izin/Sakit** -> membuka modal koreksi -> simpan dengan `AuditLog`.
4. Klik **Ekspor Excel (.xlsx)** atau **Cetak Rekap PDF** sesuai tab dan periode aktif (`Harian` / `Bulanan`).
