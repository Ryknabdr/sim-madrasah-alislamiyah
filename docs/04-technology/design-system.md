# Design System Specification — SIM Madrasah UI Kit

## Metadata

- **Document Title**: Design System Specification
- **Document ID**: `tech-design-system`
- **Archetype**: `Specification`
- **Version**: `3.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Frontend Vue, UI Components, AI Assistant`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menetapkan token desain, dimensi layout responsif, kontrak TypeScript **Props / Emits / Slots**, aturan fallback aset/Leaflet, dan pemetaan badge status baku pada `resources/js/components/design-system/` agar implementasi Vue 3 konsisten 100% dengan prototipe **`UI_Mockup_SIM_Madrasah`** *(lokasi referensi visual: `D:\SEM 7\baruuts\UI_Mockup_SIM_Madrasah\`)*.

---

## 2. Semantic Design Tokens (`resources/css/app.css`)

Didefinisikan via CSS custom properties & Tailwind CSS v4 `@theme` dengan font utama **`Plus Jakarta Sans`** via paket lokal **`@fontsource/plus-jakarta-sans`** (`Inter` fallback) agar tipografi tetap tampil 100% meskipun diuji secara *offline*:

| Token Semantik | Nilai Hex Acuan Mockup | Penggunaan Visual |
| :--- | :--- | :--- |
| `--emerald-600` / `700` / `900` | `#059669` / `#047857` / `#064e3b` | Brand utama madrasah, tombol `primary`, hero gradient, nav aktif, status `Hadir` / `Lunas` / `Aktif` |
| `--emerald-50` / `100` / `200` | `#ecfdf5` / `#d1fae5` / `#a7f3d0` | Latar badge emerald, sorotan menu aktif, avatar GTK, border kartu switch siswa |
| `--amber-50` / `600` / `700` | `#fffbeb` / `#d97706` / `#b45309` | Status `Cicil`, `Izin*`, `Sakit*`, mode `qr_piket`, peringatan ringan |
| `--rose-50` / `600` / `700` | `#fef2f2` / `#dc2626` / `#b91c1c` | Tombol `danger`, status `Belum Lunas`, `Alpha`, `Nonaktif`, penolakan `422`/`403` |
| `--blue-50` / `600` / `700` | `#eff6ff` / `#2563eb` / `#1d4ed8` | Info alert, role `admin`/`teacher`, kategori berita `Pengumuman`/`Kegiatan` |
| `--slate-0` / `50` .. `900` | `#ffffff`, `#f8fafc` .. `#0f172a` | Kanvas latar (`#f8fafc`), kartu putih, border (`#e2e8f0`), teks utama |

---

## 3. Layout Shell & Responsive Geometry (Acuan Mockup `styles.css`)

| Elemen Layout | Spesifikasi Desktop (`> 900px`) | Spesifikasi Mobile (`<= 900px` / `390px`) |
| :--- | :--- | :--- |
| **Sidebar (`AppLayout`)** | Lebar tetap `260px`, `bg-white`, `border-r slate-200`, brand emblem hijau (`36x36px`, `radius 10px`), grup menu & tombol Logout di bawah. | Disembunyikan dari alur utama; diganti tombol hamburger `☰ Menu` pada Topbar yang membuka **Mobile Drawer**. |
| **Topbar** | Tinggi `62px`, `bg-white`, `border-b slate-200`, padding `0 24px`, kiri `Breadcrumb`, kanan `Role Badge` + tombol pill Profil. | Tinggi `54px`, padding `0 12px`, breadcrumb elipsis rapi. |
| **Content Area & Grid** | Padding `22px 24px 36px`, gap `18px`. Grid baku: `.grid-4` (4 col), `.grid-3` (3 col), `.grid-2` (2 col), `.split-7-5` (`7fr / 5fr`). | Padding `14px`, gap `14px`. Seluruh grid (`grid-4`, `grid-3`, `grid-2`, `split-7-5`) otomatis kolaps menjadi **1 kolom (`1fr`)**. |
| **Matriks Jadwal Mingguan** | `.weekly-grid`: 6 kolom (`Senin`–`Sabtu`), kartu slot memiliki `border-left: 3px solid var(--emerald-600)`; slot kosong memakai border putus-putus (`dashed`). | Kolaps ke grid 2 kolom (`repeat(2, minmax(0, 1fr))`) agar tetap mudah dibaca di layar HP. |
| **Cover Berita & Print Sheet** | `.cover-thumb` tinggi `112px`, `.cover-hero` tinggi `195px`. Pratinjau PDF (`.pdf-sheet`) memakai latar putih + kop border hitam `2px solid #000`. | Menyesuaikan lebar penuh card tanpa horizontal overflow. |

---

## 4. Arsitektur Komponen & Kontrak Props / Emits / Slots

```text
resources/js/components/design-system/
├── index.ts
├── primitives/   # AppButton, AppInput, AppCheckbox, AppTextarea, AppSelect, AppLabel, AppInputError, AppBadge, AppCard, AppModal, AppAlert, AppPagination, AppToast
├── composites/   # ActionMenu, ConfirmDialog, DataTable, DetailList, EmptyState, FormField, KpiCard, PageHeader, StatusBadge, TabBar
└── layouts/      # AppLayout, BrandEmblem, PublicLayout
```

### Kontrak TypeScript Komponen Utama (Wajib Dipatuhi pada `CORE-TSK-04` s/d `PUB-TSK-04`)

1. **`AppButton.vue`**:
   - Props: `variant?: 'primary' | 'secondary' | 'outline' | 'danger' | 'link'` (default `'primary'`), `size?: 'sm' | 'md'` (default `'md'`), `type?: 'button' | 'submit' | 'reset'` (default `'button'`), `block?: boolean`, `loading?: boolean`, `disabled?: boolean`, `href?: string`.
   - Aturan: Maksimal **1 tombol `primary`** sebagai aksi utama pada header halaman/modal; tombol `href` merender `<Link>` Inertia dengan tampilan identik.

2. **`AppCard.vue`, `AppCheckbox.vue`, `AppInput.vue`, & `BrandEmblem.vue`**:
   - `AppCard`: Props `title?`, `subtitle?`, `padded?: boolean` (default `true`), `spacious?: boolean` (default `false`; pakai `spacious` untuk kartu fokus standalone seperti Login/403 tanpa menimpa radius `rounded-xl` atau `shadow-xs`), `muted?: boolean`.
   - `AppCheckbox`: Props `modelValue?: boolean`, `id?`, `name?`, `label?`, `disabled?`, `required?`; Emits `(e: 'update:modelValue', value: boolean): void`.
   - `AppInput`: Props `modelValue?`, `type?`, `placeholder?`, `hasError?`, `showPasswordToggle?: boolean` (default `false`, menampilkan toggle `Eye`/`EyeOff` saat `type === 'password'` dengan dukungan `disabled` & `aria-pressed`), `disabled?`, `readonly?`, `required?`, `autocomplete?`, `min?`/`max?`/`step?`; memancarkan `update:modelValue` & expose `focus()`.
   - `BrandEmblem`: Props `size?: 'sm' | 'md' | 'lg'` (default `'sm'` untuk `AppLayout`/`PublicLayout`, `'md'` untuk `403 Forbidden`, `'lg'` untuk kartu `Login`).

3. **`AppModal.vue`**:
   - Props: `open: boolean`, `title: string`, `wide?: boolean` (default `false`).
   - Emits: `(e: 'close'): void` (menutup saat klik tombol `×`, klik backdrop, atau tekan `Escape`).
   - Slots: `#default` (body modal), `#footer` (aksi tombol batal/simpan).

4. **`ConfirmDialog.vue`** *(Pengganti mutlak `window.confirm()`)*:
   - Props: `open: boolean`, `title: string`, `message: string`, `confirmLabel?: string` (default `'Ya, Lanjutkan'`), `cancelLabel?: string` (default `'Batal'`), `tone?: 'danger' | 'primary'` (default `'danger'`), `loading?: boolean`.
   - Emits: `(e: 'confirm'): void`, `(e: 'cancel'): void`.

5. **`ActionMenu.vue`** *(Tombol Kebab Tiga Titik `⋮` pada setiap baris tabel)*:
   - Props: `items: ActionMenuItem[]` — tipe `ActionMenuItem`:
     ```ts
     export interface ActionMenuItem {
       label: string;
       icon?: string;
       tone?: 'default' | 'primary' | 'danger';
       divider?: boolean; // garis pemisah sebelum item destruktif
       visible?: boolean; // default true; item false tidak dirender
       onClick: () => void;
     }
     ```
   - Perilaku Wajib: Menu melayang dirender via `<Teleport to="body">` agar tidak terpotong `overflow-x: auto` tabel, otomatis menghitung posisi atas/bawah viewport, dan menutup saat klik luar, scroll, atau tekan `Escape`.

6. **`DetailList.vue`** *(Konten baku seluruh modal "Detail ...")*:
   - Props: `rows: Array<{ label: string; value?: string | number | null }>`.
   - Slots: `#value="{ row }"` *(opsional, misal merender `<StatusBadge>` atau kode monospace)*.

7. **`DataTable.vue` + `AppPagination.vue` + `EmptyState.vue`**:
   - `DataTable`: Props `loading?: boolean`, `isEmpty?: boolean`, `colspan: number`; Slots: `#filters` (bar pencarian/filter kiri & badge jumlah kanan), `#head`, `#body`, `#empty`, `#footer`.
   - `AppPagination`: Props `total: number`, `from: number`, `to: number`, `currentPage: number`, `lastPage: number`, `perPage: number`, `perPageOptions?: number[]` (default `[5, 10, 25]`), `scaleHint?: string` (mis. `'Skala riil: 284 siswa'`). Emits: `page-change(page: number)`, `per-page-change(size: number)`.
   - `EmptyState`: Props `title?: string`, `subtitle?: string`, `resetLabel?: string` (default `'Reset Filter'`), `showReset?: boolean`. Emits: `reset()`.

8. **`TabBar.vue` & `KpiCard.vue` & `PageHeader.vue`**:
   - `TabBar`: Props `tabs: Array<{ key: string; label: string }>`, `modelValue: string`. Emits: `update:modelValue(key: string)`.
   - `KpiCard`: Props `label: string`, `value: string | number`, `sub?: string`, `subTone?: 'emerald' | 'warn' | 'danger' | 'muted'`.
   - `PageHeader`: Props `title: string`, `subtitle?: string`. Slots: `#actions`.

---

## 5. Kontrak Pemetaan `StatusBadge.vue` (Enum Backend → Tone & Label UI)

`StatusBadge.vue` menerima prop `status: string` (plus opsional `domain?: 'academic' | 'attendance' | 'method' | 'finance' | 'publish' | 'news'`) dan memetakan seluruh enum backend secara seragam:

| Kategori / Enum | Nilai Database (`snake_case`) | Label UI | Tone `AppBadge` |
| :--- | :--- | :--- | :--- |
| **`AcademicStatus` / `StaffStatus`** | `active` | `Aktif` | `emerald` |
| | `graduated` | `Lulus` | `blue` |
| | `mutated` / `on_leave` | `Mutasi` / `Cuti` | `amber` |
| | `inactive` | `Nonaktif` | `rose` |
| **`AttendanceStatus`** | `present` | `Hadir` | `emerald` |
| | `late` | `Terlambat` | `amber` |
| | `excused` / `sick` | `Izin*` / `Sakit*` | `amber` |
| | `absent` | `Alpha` | `rose` |
| **`CaptureMethod` / Mode** | `mobile_gps` | `mobile_gps` | `emerald` |
| | `qr_piket` | `qr_piket` | `blue` *(di kartu QR: `amber` Non-HP)* |
| | `manual_piket` | `manual_piket` | `amber` |
| **`BillStatus`** | `paid` | `Lunas` | `emerald` |
| | `partial` | `Cicil` | `amber` |
| | `unpaid` | `Belum Lunas` | `rose` |
| **`PublishStatus`** | `published` | `Terbit` | `emerald` |
| | `draft` | `Draft` | `slate` |
| **`NewsCategory`** | `achievement` / `activity` / `announcement` | `Prestasi` / `Kegiatan` / `Pengumuman` | `emerald` / `amber` / `blue` |

---

## 6. Guardrails Wajib (Anti-Pelanggaran UI)

1. **No Ad-Hoc Button Styling**: Halaman bisnis (`resources/js/pages/**`) dilarang menulis class warna tombol manual (`bg-emerald-600`, `bg-red-600`) pada `<button>` mentah; wajib gunakan `<AppButton>`.
2. **No Raw Dialog Primitives in Pages**: Halaman bisnis dilarang mengimpor primitif Reka UI `AlertDialog*` langsung; wajib gunakan `<ConfirmDialog>` untuk konfirmasi dan `<AppModal>` untuk form/detail dialog.
3. **No Native Browser Dialogs**: Dilarang keras memakai `window.confirm()`, `window.alert()`, atau `window.prompt()` di seluruh kode `resources/js/**`.
4. **No Inline Actions Explosion**: Tabel daftar data tidak menjejali kolom Aksi dengan 3–4 tombol berjejer; gunakan `<ActionMenu>` kebab `⋮` dengan item pertama `Detail ...` membuka `<AppModal>` + `<DetailList>`.
5. **Toast Terpusat (`AppToast`)**: Notifikasi Toast dibangun sebagai komponen internal `AppToast.vue` pada `primitives/` dan dirender tunggal di `AppLayout.vue` / `PublicLayout.vue` dari watcher `usePage().props.flash` (`success | error | warning | info`). Halaman bisnis dilarang memanggil toast secara ad-hoc di luar flash/event layout.
6. **Leaflet Marker Vite Build & Offline Fallback**: Setiap komponen peta Leaflet (`SettingsGeofence.vue`, `DailyCheckIn.vue`, `Public/Map.vue`) **wajib memakai marker `L.divIcon` atau import aset eksplisit** (bukan path PNG default Leaflet yang rawan `404` saat `npm run build`), serta menampilkan label teks koordinat/jarak tetap terbaca jika tile OpenStreetMap sedang lambat atau *offline*.
7. **Logo Madrasah & Aset Gambar Aman**: Logo resmi **MA Al-Islamiyah Danawarih** tersedia di `public/images/logo-madrasah.png` (PNG transparan `166x166`) untuk header sidebar, halaman login, website publik, serta kop surat PDF A4, disertai **emblem SVG in-house** sebagai fallback otomatis bila file gambar tidak ditemukan.
8. **Automated ESLint Enforcement**: `eslint.config.js` memblokir `alert`/`confirm`/`prompt` di seluruh `resources/js/**` serta memblokir tag HTML kontrol mentah (`<button>`, `<input>`, `<select>`, `<textarea>`, `<table>`, `<label>`) dan impor langsung `reka-ui` pada `resources/js/pages/**` maupun komponen fitur di luar `design-system/`.
