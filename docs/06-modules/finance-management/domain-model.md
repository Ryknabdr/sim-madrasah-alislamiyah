# Domain Model: Manajemen Keuangan Simpel (`finance-management`)

## Metadata

- **Document Title**: Domain Model — Manajemen Keuangan Simpel
- **Document ID**: `mod-finance-domain`
- **Archetype**: `Domain`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `finance-management`
- **Last Updated**: `2026-12-04`

---

## 1. Entitas & Hubungan Utama

```text
FeeType (1) ──< StudentBill (N) ──< BillPayment (N)
                    │
                    └── student_id (ref via AcademicReadContract)
```

1. **`FeeType` (`fee_types`)**: `name`, `amount` (`bigint unsigned`), `cycle` (`monthly|per_semester|one_time`), `target_rombel_id` (nullable = semua rombel), `target_label`.
2. **`StudentBill` (`student_bills`)**: `academic_year_id`, `student_id`, `student_name_snapshot`, `rombel_name_snapshot`, `fee_type_id`, `fee_name_snapshot`, `period_label`, `total_amount` (`bigint unsigned`), `paid_amount` (`bigint unsigned`), `due_date`, `status` (`unpaid|partial|paid`).
3. **`BillPayment` (`bill_payments`)**: `student_bill_id`, `receipt_number` (unik mis. `KW-2026-0861`), `paid_at`, `amount` (`bigint unsigned`), `recorded_by` (FK `users`), `note`, `is_voided` (`boolean default false`).

---

## 2. PHP Backed Enums

```php
enum BillingCycle: string
{
    case Monthly = 'monthly';
    case PerSemester = 'per_semester';
    case OneTime = 'one_time';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Bulanan',
            self::PerSemester => 'Per Semester',
            self::OneTime => 'Sekali Bayar',
        };
    }
}

enum BillStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Lunas',
            self::Partial => 'Cicil',
            self::Paid => 'Lunas',
        };
    }
}
```

---

## 3. Aturan Transisi State & Invarian Keuangan (`RULE-007`)

1. **Non-Negatif & Anti-Overpayment**: `0 <= paid_amount <= total_amount`. Sisa tagihan = `total_amount - paid_amount`.
2. **Transisi Status & Validasi Nominal**:
   - **Target = `Paid` (`Lunas`)**: Jika `remaining > 0`, `amount` wajib `=== remaining`. Hasil: `paid_amount = total_amount`, terbit 1 `BillPayment` baru, `status = Paid`.
   - **Target = `Partial` (`Cicil`)**:
     - Mode tambah cicilan (`remaining > 0`): `amount` wajib `> 0` dan `< remaining`. `paid_amount += amount`, terbit `BillPayment` baru, `status = Partial`.
     - Mode koreksi dari `Paid` (`remaining === 0`): input `new_paid_amount` wajib `> 0` dan `< total_amount`. Pembayaran lama ditandai `is_voided = true`, terbit entri koreksi sebesar `new_paid_amount`, `paid_amount = new_paid_amount`, `status = Partial`, + `AuditLog`.
   - **Target = `Unpaid` (`Belum Lunas`)**: `paid_amount` direset ke `0`, seluruh `BillPayment` lama ditandai `is_voided = true`, `status = Unpaid`, + wajib `AuditLog`.
3. **Atomisitas Wajib**: Seluruh update `StudentBill`, insert/void `BillPayment`, dan insert `AuditLog` dijalankan di dalam `DB::transaction()`.
