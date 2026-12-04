# Authorization Matrix: Manajemen Akademik Dasar (`academic-management`)

## Metadata

- **Document Title**: Authorization Matrix — Manajemen Akademik Dasar
- **Document ID**: `mod-academic-auth`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `academic-management`
- **Last Updated**: `2026-12-04`

---

## 1. Permission Matrix

| Resource / Aksi | `admin` | `tu` | `headmaster` | `treasurer` | `teacher` | `student` |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **Kelola Data Siswa (CRUD & Detail)** | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Kelola Data GTK (CRUD & Detail)** | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Kelola Rombel, Mapel, Tahun Ajaran** | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Import Massal Excel/CSV Siswa & GTK** | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Generate / Reset Token & Cetak QR PDF** | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Susun / Edit / Hapus Jadwal Pelajaran** | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Lihat Jadwal Mengajar Saya** | ❌ | ❌ | ❌ | ❌ | ✅ *(miliknya)* | ❌ |
| **Lihat Jadwal Pelajaran Rombel Saya** | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ *(rombelnya)* |
| **Baca via `AcademicReadContract` (Backend)** | *System* | *Owner* | *Via Rekap* | *Via Tagihan* | *Via Presensi* | *Scope Pribadi* |

> [!NOTE]
> Jika role selain yang ditandai ✅ mencoba mengakses endpoint `/tu/academic/master-data`, `/tu/jadwal`, atau `/tu/qr-cards`, sistem wajib memblokir dengan **`HTTP 403 Forbidden`**.
