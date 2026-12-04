# Workflows: Manajemen Keuangan Simpel (`finance-management`)

## Metadata

- **Document Title**: Workflows — Manajemen Keuangan Simpel
- **Document ID**: `mod-finance-workflows`
- **Archetype**: `Workflow`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `finance-management`
- **Last Updated**: `2026-12-04`

---

## 1. Alur Generate Tagihan Massal (`treasurer`)

```text
Bendahara buka menu "Jenis & Generate Tagihan"
   ├──► Kelola jenis biaya (SPP, PTS, PAS, Seragam) bila belum ada
   └──► Pilih: Jenis Tagihan, Target Rombel ("Semua" atau spesifik), Periode ("Desember 2026"), Jatuh Tempo
           │
           ▼
   GenerateStudentBillsAction::execute()
     ├── Panggil AcademicReadContract::getActiveStudents($rombelId)
     ├── Dalam DB::transaction(): cek apakah (student_id, fee_type_id, period_label) sudah ada
     └── Insert hanya siswa yang belum punya tagihan periode tersebut -> Redirect ke Daftar Tagihan + Flash
```

---

## 2. Alur Catat Pembayaran & Koreksi Status di Loket TU (`treasurer`)

```text
Siswa/Wali membayar tunai di loket TU -> Bendahara cari tagihan siswa
   │
   ▼
Klik Menu Aksi (⋮) -> "Catat Bayar / Ubah Status" -> Modal Catat Pembayaran terbuka
   ├── Pilih Pill Status: [Belum Lunas] | [Cicil] | [Lunas]
   ├── Nominal otomatis disesuaikan (Lunas = sisa tagihan, Belum Lunas = 0, Cicil = isi manual)
   ├── Pratinjau saldo & validasi langsung muncul di bawah input
   └── Klik "Simpan Status & Pembayaran (ACID)"
          │
          ▼
   RecordOrCorrectPaymentAction (DB::transaction):
     ├── Validasi aturan nominal (422 bila tidak sesuai aturan status)
     ├── Update student_bills (paid_amount & status)
     ├── Buat nomor kuitansi KW-YYYY-NNNN di bill_payments (atau void jika reset/koreksi)
     └── Catat jejak ke audit_logs -> Redirect + Flash Toast sukses
```

---

## 3. Alur Pemantauan Pimpinan & Portal Siswa

- **Kepala Sekolah (`headmaster`)**: Membuka *Laporan Keuangan & Tunggakan*, melihat KPI total terkumpul/tunggakan, tabel rekap pelunasan 8 rombel, modal *Detail Rombel (Read-Only)*, serta mengunduh **Laporan PDF** tanpa menu edit/catat bayar.
- **Siswa / Wali (`student`)**: Membuka menu *Tagihan & Tunggakan SPP*, melihat total tunggakan aktif di kartu atas, kartu status per tagihan (`Belum Lunas` / `Cicil` / `Lunas`), membuka modal **Riwayat Cicilan**, dan mencetak/melihat **Kuitansi PDF** jika `paid_amount > 0`.
