# Modul 3: Manajemen Keuangan Simpel (`finance-management`)

## Metadata

- **Document Title**: Module Overview — Manajemen Keuangan Simpel
- **Document ID**: `mod-finance-readme`
- **Archetype**: `Module Index`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `finance-management` (`app/Modules/Finance/`)
- **Last Updated**: `2026-12-04`

---

## 1. Ringkasan Tanggung Jawab Modul

Modul **`finance-management`** (Modul Inti #2) mendigitalisasi administrasi tagihan dan pembayaran pendidikan di **MA Al-Islamiyah Danawarih** secara sederhana sesuai kondisi operasional mitra (**pembayaran tunai di loket Tata Usaha oleh Bendahara tanpa *payment gateway***):

1. Mengelola **Jenis & Nominal Tagihan** (SPP Bulanan, Iuran PTS/PAS, Seragam/Sekali Bayar).
2. Melakukan **Generate Tagihan Massal** ke semua rombel atau rombel tertentu melalui kontrak baca **`AcademicReadContract`** (dicegah duplikasi periode, dibungkus `DB::transaction()`).
3. Mencatat **Pembayaran Manual & Status** (`Belum Lunas`, `Cicil`, `Lunas`) di loket TU beserta **Koreksi Status wajib ber-Audit Log**, Riwayat Cicilan, dan **Cetak Kuitansi Bukti Bayar (PDF)**.
4. Menyediakan **Ekspor Rekap Tunggakan (PDF & Excel)** dan **Laporan Keuangan Per Rombel Read-Only** untuk **Kepala Sekolah (`headmaster`)**.
5. Menyediakan **Portal Tagihan & Tunggakan Siswa (`student`)** untuk transparansi tagihan kepada siswa dan wali murid.

---

## 2. Urutan Baca Paket Modul

1. [`README.md`](./README.md) *(dokumen ini)*
2. [`prd.md`](./prd.md)
3. [`domain-model.md`](./domain-model.md)
4. [`workflows.md`](./workflows.md)
5. [`authorization-matrix.md`](./authorization-matrix.md)
6. [`implementation-spec.md`](./implementation-spec.md)
