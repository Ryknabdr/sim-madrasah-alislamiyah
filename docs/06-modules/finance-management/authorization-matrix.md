# Authorization Matrix: Manajemen Keuangan Simpel (`finance-management`)

## Metadata

- **Document Title**: Authorization Matrix — Manajemen Keuangan Simpel
- **Document ID**: `mod-finance-auth`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `finance-management`
- **Last Updated**: `2026-12-04`

---

## 1. Permission Matrix

| Resource / Aksi | `admin` | `tu` | `headmaster` | `treasurer` | `teacher` | `student` |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **Kelola Jenis & Nominal Tagihan (CRUD)** | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ |
| **Generate Tagihan Massal** | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ |
| **Lihat Daftar Semua Tagihan Siswa** | ❌ | ❌ | ✅ *(per rombel)* | ✅ | ❌ | ❌ |
| **Catat Pembayaran & Ubah/Koreksi Status** | ❌ | ❌ | ❌ *(403)* | ✅ *(ber-Audit Log)* | ❌ | ❌ |
| **Ekspor Rekap Tunggakan (PDF & Excel)** | ❌ | ❌ | ✅ *(PDF)* | ✅ *(PDF & Excel)* | ❌ | ❌ |
| **Lihat Portal Tagihan & Riwayat Pribadi** | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ *(miliknya sendiri)* |
| **Cetak / Lihat Kuitansi PDF** | ❌ | ❌ | ❌ | ✅ *(semua)* | ❌ | ✅ *(miliknya sendiri)* |

> [!IMPORTANT]
> `StudentBillPolicy` wajib memverifikasi `$bill->student_id === $currentStudent->id` untuk role `student`. Jika `student` menebak ID tagihan/kuitansi siswa lain di URL, sistem wajib membalas **`HTTP 403 Forbidden`**.
