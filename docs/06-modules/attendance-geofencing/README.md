# Modul 2: Manajemen Presensi & Geofencing (`attendance-geofencing`)

## Metadata

- **Document Title**: Module Overview — Manajemen Presensi & Geofencing
- **Document ID**: `mod-attendance-readme`
- **Archetype**: `Module Index`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `attendance-geofencing` (`app/Modules/Attendance/`)
- **Last Updated**: `2026-12-04`

---

## 1. Ringkasan Tanggung Jawab Modul

Modul **`attendance-geofencing`** (Modul Inti #1) mengelola seluruh pencatatan kehadiran guru dan siswa di **MA Al-Islamiyah Danawarih**:

1. **Presensi Harian (`Pelaku Presensi`: `teacher` & `student`)**:
   - Mode **GPS Haversine** (`mobile_gps`) dengan validasi server-side radius maksimal `100 m` dan akurasi sinyal `<= 50 m` (`HTTP 422` bila di luar radius).
   - Alternatif **Scan Kartu QR** (`qr_piket` / QR cadangan).
   - Dikunci indeks komposit unik `(user_id, attendance_date, type)` untuk mencegah absen ganda pada tanggal dan jenis (`Masuk`/`Pulang`) yang sama.
2. **Layanan Piket Guru (`teacher`)**:
   - **Scan QR Piket (Non-HP)**: memindai Kartu QR Siswa (`< 2 detik`) bagi siswa pondok/madrasah yang tidak membawa HP.
   - **Input Manual Izin* / Sakit* Surat Fisik**: mencatat ketidakhadiran berdasarkan surat fisik orang tua *(tidak ada form pengajuan izin online dari HP siswa)*.
3. **Presensi Per Mata Pelajaran (`teacher`)**: mencatat kehadiran siswa per sesi jadwal (`Hadir`, `Izin*`, `Sakit*`, `Alpha`) plus catatan materi opsional.
4. **Riwayat Kehadiran Pribadi**: pantau log kehadiran & status bulanan pribadi (`teacher` & `student`).
5. **Rekap Presensi Terpisah (`tu` & `headmaster`)**: memisahkan tegas **Tab Rekap Siswa (`284`)** dan **Tab Rekap Guru (`28`)** dalam mode **Harian** & **Bulanan**, dilengkapi koreksi status administratif oleh `tu` (ber-Audit Log), pantauan **Read-Only** untuk `headmaster`, dan **Ekspor PDF / Excel (`.xlsx`)**.

---

## 2. Urutan Baca Paket Modul

1. [`README.md`](./README.md) *(dokumen ini)*
2. [`prd.md`](./prd.md)
3. [`domain-model.md`](./domain-model.md)
4. [`workflows.md`](./workflows.md)
5. [`authorization-matrix.md`](./authorization-matrix.md)
6. [`implementation-spec.md`](./implementation-spec.md)
