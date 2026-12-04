# Workflows: Website Publik Ringkas (`public-website`)

## Metadata

- **Document Title**: Workflows — Website Publik Ringkas
- **Document ID**: `mod-public-workflows`
- **Archetype**: `Workflow`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `public-website`
- **Last Updated**: `2026-12-04`

---

## 1. Alur Kelola Berita & Foto Sampul oleh Tata Usaha (`tu`)

```text
TU buka menu "Kelola Website Publik" -> Tab Berita & Informasi Berkategori
   ├── Klik "+ Tambah Berita / Info" atau Kebab (⋮) -> Edit
   ├── Isi Judul, Kategori (Pengumuman/Prestasi/Kegiatan), Status (Terbit/Draft)
   ├── Pilih Foto Sampul: Unggah file lokal (jpg/png/webp) ATAU pilih Tema Preset + Caption
   ├── Isi Ringkasan & Isi Lengkap -> Simpan
   └── (Cepat) Kebab (⋮) -> "Tarik ke Draft" / "Terbitkan Sekarang" untuk toggle status
```

---

## 2. Alur Kelola Profil, Visi Misi & Kontak Publik (`tu`)

1. TU memilih Tab `Profil, Visi Misi & Kontak`.
2. Mengubah `Visi Madrasah`, `Misi Madrasah`, `Email Resmi`, atau `Telepon Layanan` dan menyimpan ke `Shared Core Settings`.
3. Pengunjung halaman `/profil`, `/`, dan `/peta` langsung melihat pembaruan tersebut.

---

## 3. Alur Kunjungan Pengunjung Publik (`[Non-Login]`)

1. Pengunjung membuka `/` (`Beranda`): melihat identitas madrasah, ringkasan `284` siswa / `8` rombel / `28` GTK, dan 3 artikel terbaru.
2. Membuka `/direktori-gtk`: menyaring tab `Semua / Guru / Kepala / Tata Usaha / Bendahara` (tersinkron *Read-Only* dari Modul Akademik).
3. Membuka `/berita` → filter kategori → klik kartu untuk membaca detail `/berita/{slug}` lengkap dengan foto sampul dan penulis.
4. Membuka `/peta`: melihat titik pin lokasi madrasah di peta interaktif **Leaflet.js + OpenStreetMap** beserta alamat, jam layanan TU, telepon, dan email.
5. Mengklik tombol **`Portal Login`** di kanan atas header untuk masuk ke `/login` bagi pengguna internal.
