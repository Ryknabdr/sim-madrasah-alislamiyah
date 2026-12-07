# Geofencing & Flexible Attendance Capture Specification

## Metadata

- **Document Title**: Geofencing & Flexible Attendance Capture Specification
- **Document ID**: `arch-geofencing-scan`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `attendance-geofencing, academic-management, settings`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menetapkan standar teknis validasi jarak lokasi **GPS Haversine (server-side)**, mode alternatif **Scan Kartu QR** (mandiri maupun **Loket Piket untuk siswa non-HP**), dan input manual **Izin*/Sakit* Surat Fisik** pada `MA Al-Islamiyah Danawarih`.

---

## 2. Konfigurasi Geofencing & Jam Operasional (`settings`)

Dikelola oleh `admin` pada menu Profil Madrasah & Geofencing (`/admin/settings`):

| Key Pengaturan | Nilai Default | Keterangan |
| :--- | :--- | :--- |
| `school_latitude` | `-7.073237` | Lintang titik pusat MA Al-Islamiyah Danawarih (`W4GJ+PJ2`, Jl. Ki Gede Sebayu, Danawarih, Balapulang, Kab. Tegal) |
| `school_longitude` | `109.131516` | Bujur titik pusat MA Al-Islamiyah Danawarih (`W4GJ+PJ2` / `6P4FW4GJ+PJ2`) |
| `geofence_radius_meters` | `100` | Radius maksimal sah (meter) dari titik tengah sekolah |
| `max_gps_accuracy_meters` | `50` | Batas akurasi sinyal GPS maksimal yang diterima |
| `check_in_time` | `07:00` | Batas waktu masuk (`Asia/Jakarta` WIB); lewat batas dihitung terlambat |
| `check_out_time` | `14:00` | Waktu mulai presensi pulang dibuka |
| `gate_qr_token` | `GATE-MA-DANAWARIH` | Token QR resmi titik gerbang madrasah untuk scan mandiri tab QR (`CORE-TSK-06`, dapat di-regenerate Admin) |

---

## 3. Perhitungan Jarak Haversine (Server-Side Enforcement)

Browser mengirimkan `latitude`, `longitude`, dan `accuracy_meters` via `navigator.geolocation`, namun **keputusan diterima/ditolak wajib dihitung ulang di server** oleh `GeofenceDistanceCalculator::haversineMeters()`:

$$d = 2R \cdot \arcsin\left(\sqrt{\sin^2\left(\frac{\Delta\phi}{2}\right) + \cos(\phi_1)\cos(\phi_2)\sin^2\left(\frac{\Delta\lambda}{2}\right)}\right), \quad R = 6.371.000\text{ m}$$

### Aturan Validasi GPS (`mobile_gps`)
1. **Koordinat/Izin GPS Tidak Ada**: Ditolak (`422`), arahkan pengguna mengaktifkan GPS browser atau gunakan metode QR/Piket.
2. **Sinyal GPS Terlalu Buruk (`accuracy_meters > max_gps_accuracy_meters`)**: Ditolak (`422`) dengan informasi akurasi sinyal saat ini vs batas (`<= 50 m`).
3. **Di Luar Radius Madrasah (`distance_meters > geofence_radius_meters`)**:
   - **Hard Reject `HTTP 422`**: *"Ditolak (HTTP 422): Jarak {X} m berada di luar radius {R} m!"*
4. **Valid (`distance_meters <= geofence_radius_meters` dan `accuracy_meters <= max_gps_accuracy_meters`)**:
   - Diterima dan disimpan beserta `distance_meters`, `accuracy_meters`, koordinat, dan timestamp server.

---

## 4. Tiga Mode Pencatatan Presensi Harian (`capture_method`)

Seluruh metode masuk ke tabel `daily_attendances` yang sama dan dikunci oleh indeks komposit unik **`(user_id, attendance_date, type)`** (`type`: `'check_in'` | `'check_out'`):

| Metode | Aktor | Alur Operasional | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| **`mobile_gps`** | `teacher`, `student` | Klik Absen Masuk/Pulang → Browser ambil GPS → Validasi Haversine + Akurasi di server → Simpan | Wajib lolos radius (`<= 100 m`) & akurasi (`<= 50 m`). |
| **`qr_piket`** | `teacher` (piket untuk semua/non-HP siswa), atau scan mandiri QR (`student` / `teacher`) | **Loket Piket (`PiketQr.vue`):** Guru Piket memindai Kartu QR Siswa mana pun (`qr_token`) via kamera (`html5-qrcode`) `< 2 dtk`, baik siswa bertanda `qr_piket` maupun `mobile_gps`.<br>**Tab QR Mandiri (`DailyCheckIn.vue`):** `student` hanya boleh memindai `qr_token` kartu **miliknya sendiri** (divalidasi cocok dengan `user_id` login — menolak scan kartu siswa lain `HTTP 422` untuk mencegah titip absen) atau `gate_qr_token` madrasah; `teacher` memindai `gate_qr_token` madrasah (atau format `GTK-{nip}`), sambil menampilkan **Kartu QR Saya** untuk ditunjukkan di Piket. | Siswa bebas absen sendiri via HP atau di-scan Guru Piket, sekaligus mencegah pemalsuan/titip scan antar siswa. |
| **`manual_piket`** | `teacher` (piket), `tu` (koreksi rekap) | Guru Piket mencatat `Izin*` atau `Sakit*` berdasarkan surat fisik orang tua; TU dapat mengoreksi status susulan | Menandai status surat fisik (`Izin*` / `Sakit*`) & mencatat `AuditLog`. Jika status hari itu `Izin*`/`Sakit*`, halaman presensi menampilkan alert status izin/sakit tanpa menerima presensi ganda. |

---

## 5. Edge Cases Wajib Ditangani

1. **Anti-Duplikasi Lintas Mode dengan Alert Sudah Presensi**: Siswa bebas memilih absen mandiri (`mobile_gps`) atau di-scan Guru Piket (`qr_piket`) terlepas dari nilai preferensi `students.attendance_mode`. Jika seorang siswa sudah tercatat pada hari & sesi yang sama (baik oleh GPS sendiri, Scan Guru Piket `qr_piket`, maupun `Izin*`/`Sakit*` `manual_piket`), UI langsung menampilkan banner **alert informatif sudah presensi** dan permintaan ganda pada sesi sama ditangani idempoten (`flash.info` / pesan status *"Sudah tercatat presensi hari ini..."*, nol duplikasi di `UNIQUE (user_id, attendance_date, type)`, bukan error `500` maupun hard-reject error `422`).
2. **Pemisahan Rekap Siswa vs Guru**: Query dan antarmuka rekap memisahkan catatan `subject_type = 'student'` (dapat difilter per `rombel`) dan `subject_type = 'teacher'` (menampilkan mapel utama & ringkasan H/T/I) pada mode **Harian** maupun **Bulanan**.
3. **Kewajiban HTTPS di Produksi**: Browser memblokir `Geolocation API` dan kamera `getUserMedia` jika tidak berjalan di atas HTTPS/SSL (kecuali `localhost` saat development).
