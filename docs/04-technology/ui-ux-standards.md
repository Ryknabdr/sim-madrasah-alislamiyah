# UI / UX Standards & Layout Guidelines

## Metadata

- **Document Title**: UI / UX Standards & Layout Guidelines
- **Document ID**: `tech-ui-ux-standards`
- **Archetype**: `Standard`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Official Owner**: `Tim Proyek Mitra MA Al-Islamiyah Danawarih`
- **Applies To**: `Frontend Vue, Website Publik, Dashboard Internal`
- **Last Updated**: `2026-12-04`

---

## 1. Purpose

Menetapkan standar pengalaman antarmuka (UI/UX) bagi **SIM Madrasah Terintegrasi (MA Al-Islamiyah Danawarih)** mengacu langsung pada prototipe yang sudah divalidasi pada `UI_Mockup_SIM_Madrasah`.

---

## 2. Tiga Konteks Penggunaan Utama

| Konteks | Pengguna | Prioritas Tata Letak & UX |
| :--- | :--- | :--- |
| **1. Operational Desktop View** | `admin`, `tu`, `headmaster`, `treasurer` | Sidebar persisten (`AppLayout`) + Topbar breadcrumb & chip peran + KPI grid (`3–4` kolom), Tab Bar untuk sub-domain (`Siswa/GTK/Rombel/Mapel/TA`, `Rekap Siswa/Guru`), Filter bar + Search + Pagination (`5/10/25` per halaman), serta tombol Ekspor PDF/Excel yang jelas. |
| **2. Mobile-First Responsive View** | `teacher`, `student` | Hamburger mobile drawer pada layar sempit (`<= 900px` / viewport `390px`), kartu ringkas vertikal, kontrol presensi GPS/QR cepat (`<= 2–3` tap), tampilan peta geofencing visual + badge status valid (`Dalam Radius` vs `HTTP 422 Di Luar Radius`), serta tampilan jadwal Per Hari maupun Matriks Mingguan. |
| **3. Public Website (`Non-Login`)** | `public_visitor` | `PublicLayout` terpisah tanpa kebocoran navigasi internal: Top navbar (`Beranda`, `Profil & Visi Misi`, `Direktori GTK`, `Berita & Info`, `Peta Lokasi`) + tombol `Portal Login`, hero identitas madrasah, kartu berita dengan foto sampul, direktori GTK filterable, dan peta interaktif OSM. |

---

## 3. Aturan Interaksi & Keterbacaan Wajib (Selaras UI Mockup)

1. **Pola Tabel Rapi dengan Kebab Action Menu (`⋮`) & Detail Modal**:
   - Tabel operasional **tidak menjejali kolom `Aksi` dengan banyak tombol berjejer**. Seluruh baris tabel menggunakan **tombol kebab tiga titik (`⋮`)** yang membuka popover melayang (*portal to body*, anti terpotong overflow tabel), dengan aksi pertama selalu **`Detail ...`** (membuka modal Key-Value terstruktur), diikuti aksi Edit/Ubah/Cetak, dan dipisahkan garis sebelum aksi destruktif (`danger`) seperti Hapus/Nonaktifkan.
2. **Pemisahan Jelas Rekap Siswa & Rekap Guru + Harian/Bulanan**:
   - Halaman Rekap Presensi memakai dua tab utama (**`Tab Rekap Presensi Siswa (284)`** vs **`Tab Rekap Presensi Guru (28)`**) plus toggle periode (**`Rekap Harian`** vs **`Rekap Bulanan`**) agar filter rombel tidak tercampur dengan daftar guru.
3. **Pratinjau & Validasi Real-Time di Form Sensitif**:
   - **Import Massal Excel/CSV**: tampilkan pratinjau baris valid vs duplikat sebelum eksekusi.
   - **Susun Jadwal**: tampilkan kotak peringatan inline (`HTTP 422`) di dalam modal jika terdeteksi bentrok guru/rombel.
   - **Catat Pembayaran Bendahara**: tampilkan tombol cepat pill status (`Belum Lunas`, `Cicil`, `Lunas`) tersinkron dengan input nominal + pratinjau dampak saldo & peringatan jika sedang melakukan koreksi status (`Lunas → Cicil` / `Belum Lunas`).
4. **Penanda Surat Fisik (`*`) & Mode Non-HP**:
   - Status `Izin*` dan `Sakit*` konsisten diberi keterangan bahwa pencatatan berasal dari surat fisik orang tua oleh piket/TU (bukan pengajuan online siswa).
5. **Umpan Balik & Empty State**:
   - Setiap tabel yang hasil pencariannya nihil wajib menampilkan **`EmptyState`** disertai tombol **`Reset Filter`**.
   - Setiap mutasi data wajib memunculkan **Toast Notification** otomatis dari root layout; dilarang keras memakai `window.confirm()`/`window.alert()`/`window.prompt()`.
