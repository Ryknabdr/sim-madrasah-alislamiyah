# Implementation Specification: Manajemen Keuangan Simpel (`finance-management`)

## Metadata

- **Document Title**: Implementation Spec — Manajemen Keuangan Simpel
- **Document ID**: `mod-finance-impl`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `finance-management`
- **Last Updated**: `2026-12-04`

---

## 1. Database Schema Design

### `fee_types`
- `id` (PK)
- `name` (`varchar(150)`)
- `amount` (`bigint unsigned`)
- `cycle` (`varchar(24)`: `'monthly'` | `'per_semester'` | `'one_time'`)
- `target_rombel_id` (`unsignedBigInteger nullable` — `null` berarti Semua Rombel)
- `target_label` (`varchar(120)`)
- `softDeletes`, `timestamps`

### `student_bills`
- `id` (PK)
- `academic_year_id` (`unsignedBigInteger`)
- `student_id` (`unsignedBigInteger` ref `students.id`)
- `student_name_snapshot` (`varchar(150)`)
- `rombel_name_snapshot` (`varchar(40)`)
- `fee_type_id` (`FK fee_types.id restrictOnDelete`)
- `fee_name_snapshot` (`varchar(150)`)
- `period_label` (`varchar(80)`)
- `total_amount` (`bigint unsigned`)
- `paid_amount` (`bigint unsigned default 0`)
- `due_date` (`date`)
- `status` (`varchar(20) default 'unpaid'`: `'unpaid'` | `'partial'` | `'paid'`)
- `timestamps`
- **Unique Index**: **`UNIQUE (student_id, fee_type_id, period_label)`**
- **Index**: `INDEX (academic_year_id, status, rombel_name_snapshot)`

### `bill_payments`
- `id` (PK)
- `student_bill_id` (`FK student_bills.id restrictOnDelete`)
- `receipt_number` (`varchar(32)` unique, mis. `KW-2026-0861`)
- `paid_at` (`timestamp`)
- `amount` (`bigint unsigned`)
- `recorded_by` (`FK users.id restrictOnDelete`)
- `note` (`varchar(255) nullable`)
- `is_voided` (`boolean default false`)
- `timestamps`

---

## 2. Core Actions, Services & Exporters

- `GenerateStudentBillsAction`: memanggil `AcademicReadContract::getActiveStudents($rombelId)`, menjalankan loop cek duplikasi + bulk insert di dalam `DB::transaction()`.
- `RecordOrCorrectPaymentAction`: menangani ketiga skenario (`Unpaid` reset, `Partial` cicilan baru / koreksi dari `Paid`, `Paid` pelunasan sisa), validasi ketat `HTTP 422`, generator nomor kuitansi `ReceiptNumberGenerator`, update `student_bills`, insert/void `bill_payments`, dan `AuditLogger::record()` dalam `DB::transaction()`.
- `FinanceReportQueryService`: agregasi KPI & ringkasan pelunasan per 8 Rombel untuk Bendahara & Kepala Sekolah.
- `ReceiptPdfExporter` (`dompdf`), `ArrearsPdfExporter` (`dompdf`), `ArrearsExcelExporter` (`maatwebsite/excel`).

---

## 3. Routes & Halaman Vue (`resources/js/pages/Finance/`)

| Route | Controller | Halaman Vue |
| :--- | :--- | :--- |
| `GET /treasurer/fee-types` | `FeeTypeController@index` | `Finance/FeeTypes.vue` (Tabel Jenis Tagihan + Modal CRUD + Form Generate Tagihan Massal) |
| `POST/PUT/DELETE /treasurer/fee-types/...` | `FeeTypeController` | Mutasi jenis tagihan |
| `POST /treasurer/bills/generate` | `GenerateBillsController` | Eksekusi Generate Tagihan Massal |
| `GET /treasurer/bills`, `POST /treasurer/bills/{bill}/payment` | `StudentBillController` | `Finance/BillsPayments.vue` (Filter + Kebab `⋮` + Detail + Modal Bayar/Koreksi + Riwayat) |
| `GET /treasurer/bills/export/pdf` & `/export/excel` | `FinanceExportController` | Ekspor Rekap Tunggakan PDF & `.xlsx` |
| `GET /finance/bills/{bill}/receipt-pdf` | `BillReceiptController` | Unduh / Cetak Kuitansi PDF (`treasurer` & pemilik `student`) |
| `GET /headmaster/finance-report`, `GET /headmaster/finance-report/pdf` | `HeadmasterFinanceController` | `Finance/HeadmasterReport.vue` (Read-Only per 8 Rombel + Detail + PDF) |
| `GET /student/bills` | `StudentBillPortalController` | `Finance/StudentPortal.vue` (Total Tunggakan + Kartu Tagihan + Riwayat & Kuitansi) |
