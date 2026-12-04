# PRD: Website Publik Ringkas (`public-website`)

## Metadata

- **Document Title**: PRD — Website Publik Ringkas
- **Document ID**: `mod-public-prd`
- **Archetype**: `PRD`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `public-website`
- **Last Updated**: `2026-12-04`

---

## 1. Tujuan Bisnis & Pemetaan Use Case (`UC_05`)

Menyediakan etalase digital resmi madrasah yang ringkas, ringan, dan selalu mutakhir karena daftar guru/GTK otomatis membaca dari modul Akademik tanpa input ulang.

---

## 2. Daftar Fitur & Kebutuhan Fungsional

| ID | Fitur | Aktor | Deskripsi & Aturan Wajib |
| :--- | :--- | :--- | :--- |
| `PUB-01` | **Kelola Berita & Pengumuman Berkategori** | `tu` | CRUD artikel (`Judul`, `Kategori`: `Pengumuman`/`Prestasi`/`Kegiatan`, `Status`: `Terbit`/`Draft`, `Ringkasan`, `Isi Lengkap`), kebab aksi (*Detail & Pratinjau*, *Edit*, *Terbitkan/Tarik ke Draft*, *Hapus* via ConfirmDialog), pencarian judul/kategori. |
| `PUB-02` | **Unggah & Pilih Foto Sampul (`«extend»`)** | `tu` | Unggah gambar sampul ke `Local File Storage` (`jpg`/`png`/`webp`, pratinjau langsung) atau memilih tema sampul preset (`emerald`, `gold`, `blue`) beserta keterangan foto sampul. |
| `PUB-03` | **Kelola Profil, Visi Misi & Kontak Publik** | `tu` | Memperbarui teks `Visi`, `Misi`, `Email Resmi`, dan `Telepon Layanan` yang tampil pada halaman publik. |
| `PUB-04` | **Beranda & Halaman Profil Madrasah `[Non-Login]`** | `public_visitor` | Menampilkan identitas madrasah, ringkasan statistik (`284 Siswa`, `8 Rombel`, `28 GTK`), 3 artikel terbaru berstatus `Terbit`, profil visi-misi, dan NPSN/alamat/kontak. |
| `PUB-05` | **Direktori GTK (`«include»` Sinkronisasi Read-Only)** | `public_visitor` | Menampilkan daftar guru/staf aktif (`show_on_public = true`) langsung dari `AcademicReadContract`, dengan filter tab (`Semua`, `Guru`, `Kepala`, `Tata Usaha`, `Bendahara`). |
| `PUB-06` | **Daftar Berita, Detail Artikel & Peta OSM `[Non-Login]`** | `public_visitor` | Filter berita berstatus `Terbit` per kategori, baca detail artikel lengkap, dan lihat **Peta Lokasi Interaktif (Leaflet.js + OpenStreetMap)** menggunakan koordinat dari `settings`. |

---

## 3. Acceptance Criteria

1. Seluruh halaman publik (`/`, `/profil`, `/direktori-gtk`, `/berita`, `/berita/{slug}`, `/peta`) dapat dibuka tanpa autentikasi dan tidak memuat data sensitif siswa/keuangan.
2. Artikel berstatus `Draft` (`draft`) **tidak pernah muncul** di halaman publik maupun detail artikel (mengembalikan `404` bila diakses publik).
3. Ketika TU menambah atau menonaktifkan GTK di `academic-management`, perubahan langsung tercermin di `/direktori-gtk`.
4. Rute CMS `/tu/public-website/...` menolak role selain `tu` dengan **`HTTP 403 Forbidden`**.
