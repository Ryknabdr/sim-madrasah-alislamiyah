# PRD: Manajemen Keuangan Simpel (`finance-management`)

## Metadata

- **Document Title**: PRD — Manajemen Keuangan Simpel
- **Document ID**: `mod-finance-prd`
- **Archetype**: `PRD`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `finance-management`
- **Last Updated**: `2026-12-04`

---

## 1. Tujuan Bisnis & Pemetaan Use Case (`UC_04`)

Memberikan pencatatan tagihan SPP/iuran yang tertib bagi **Bendahara (`treasurer`)**, pengawasan realisasi & tunggakan yang mudah dibaca oleh **Kepala Sekolah (`headmaster`)**, serta transparansi tagihan bagi **Siswa & Wali Murid (`student`)** tanpa kerumitan integrasi *payment gateway*.

---

## 2. Daftar Fitur & Kebutuhan Fungsional

| ID | Fitur | Aktor | Deskripsi & Aturan Wajib |
| :--- | :--- | :--- | :--- |
| `FIN-01` | **Kelola Jenis & Nominal Tagihan** | `treasurer` | CRUD jenis biaya (`Nama Tagihan`, `Nominal Rp`, `Siklus`: `Bulanan`/`Per Semester`/`Sekali Bayar`, `Sasaran`). Validasi nominal `> 0`. |
| `FIN-02` | **Generate Tagihan Massal (`«include»` Kontrak Akademik)** | `treasurer` | Pilih Tahun Ajaran Aktif, Jenis Tagihan, Target Rombel (`Semua Rombel` atau per rombel), Label Periode, & Jatuh Tempo. Ambil daftar siswa via `AcademicReadContract`, cegah duplikasi, simpan dalam `DB::transaction()`. |
| `FIN-03` | **Daftar Tagihan, Filter & Catat Bayar Manual** | `treasurer` | Filter status (`Semua`, `Belum Lunas`, `Cicil`, `Lunas`), rombel, & cari nama. Catat pembayaran via pilihan status (`Belum Lunas`/`Cicil`/`Lunas`) + pratinjau saldo otomatis + keterangan loket TU. |
| `FIN-04` | **Koreksi Status & Jejak Audit (`«extend»`)** | `treasurer` | Mendukung koreksi administratif (`Lunas → Cicil` atau reset ke `Belum Lunas`), otomatis menyesuaikan `paid_amount`, menandai kuitansi lama void jika direset, dan wajib menulis **`AuditLog`** dalam `DB::transaction()`. |
| `FIN-05` | **Riwayat Cicilan & Cetak Kuitansi PDF (`«extend»`)** | `treasurer`, `student` | Modal riwayat pembayaran berisi nomor kuitansi unik (`KW-YYYY-NNNN`), tanggal, nominal, petugas, dan jejak audit; plus unduh/cetak **Kuitansi Bukti Bayar PDF** (`dompdf`). |
| `FIN-06` | **Laporan Tunggakan & Ekspor PDF/Excel** | `treasurer`, `headmaster` (RO) | Bendahara ekspor Rekap Tunggakan ke **PDF** & **Excel (`.xlsx`)**. Kepala Sekolah melihat Dashboard & Tabel Rekap per 8 Rombel secara **Read-Only** + cetak Laporan PDF. |
| `FIN-07` | **Portal Tagihan Siswa** | `student` | Banner total tunggakan aktif, kartu rincian setiap tagihan (`Total`, `Sudah Dibayar`, `Sisa`, `Status`, `Jatuh Tempo`), lihat riwayat cicilan & kuitansi PDF (tanpa tombol ubah/bayar online). |

---

## 3. Acceptance Criteria

1. Generate ulang tagihan pada siswa, jenis biaya, dan `period_label` yang sama tidak membuat baris tagihan duplikat.
2. Percobaan simpan status `Lunas` dengan nominal tidak sama persis dengan sisa tagihan, atau `Cicil` dengan nominal `<= 0` / `>= sisa`, ditolak **`HTTP 422`**.
3. Setiap perubahan dari `Lunas` ke `Cicil` atau ke `Belum Lunas` tercatat di tabel `audit_logs` beserta petugas, nilai lama, nilai baru, dan alasan.
4. `headmaster` dan `student` ditolak **`HTTP 403`** bila mengakses endpoint mutasi keuangan, dan `student` ditolak **`HTTP 403`** bila mengakses ID tagihan atau kuitansi milik siswa lain.
