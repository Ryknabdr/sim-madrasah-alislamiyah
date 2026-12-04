# Authorization Matrix: Manajemen Presensi & Geofencing (`attendance-geofencing`)

## Metadata

- **Document Title**: Authorization Matrix — Manajemen Presensi & Geofencing
- **Document ID**: `mod-attendance-auth`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `attendance-geofencing`
- **Last Updated**: `2026-12-04`

---

## 1. Permission Matrix

| Resource / Aksi | `admin` | `tu` | `headmaster` | `treasurer` | `teacher` | `student` |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **Presensi Harian Masuk/Pulang (GPS & QR)** | ❌ | ❌ | ❌ | ❌ | ✅ *(pribadi)* | ✅ *(pribadi)* |
| **Lihat Riwayat Kehadiran Pribadi** | ❌ | ❌ | ❌ | ❌ | ✅ *(pribadi)* | ✅ *(pribadi)* |
| **Scan Kartu QR Piket Siswa (Non-HP)** | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ |
| **Input Manual Izin*/Sakit* Surat Fisik** | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ |
| **Input Presensi Siswa Per Mata Pelajaran** | ❌ | ❌ | ❌ | ❌ | ✅ *(jadwalnya)* | ❌ |
| **Lihat Rekap Terpisah (Siswa & Guru)** | ❌ | ✅ | ✅ *(Read-Only)* | ❌ | ❌ | ❌ |
| **Koreksi Status Kehadiran (Rekap TU)** | ❌ | ✅ *(ber-Audit Log)* | ❌ *(403)* | ❌ | ❌ | ❌ |
| **Ekspor Rekap Presensi (PDF & Excel)** | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ |

> [!IMPORTANT]
> Penetapan titik koordinat GPS dan radius geofencing (`100 m`) dikelola pada **Shared Core (`settings`)** oleh role **`admin`**, bukan di dalam modul `attendance-geofencing`.
