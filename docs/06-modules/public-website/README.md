# Modul 4: Website Publik Ringkas (`public-website`)

## Metadata

- **Document Title**: Module Overview — Website Publik Ringkas
- **Document ID**: `mod-public-readme`
- **Archetype**: `Module Index`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `public-website` (`app/Modules/PublicWebsite/`)
- **Last Updated**: `2026-12-04`

---

## 1. Ringkasan Tanggung Jawab Modul

Modul **`public-website`** menghadirkan situs informasi resmi **MA Al-Islamiyah Danawarih** yang dapat diakses langsung oleh masyarakat tanpa login (`PublicLayout.vue`), sekaligus menyediakan CMS ringkas bagi **Tata Usaha (`tu`)**:

1. **Halaman Publik Non-Login (`pengunjung publik`)**: Beranda, Profil & Visi Misi, **Direktori GTK** (sinkron *Read-Only* dari `academic-management`), Berita & Info Berkategori + Detail Artikel, dan **Peta Lokasi Interaktif (Leaflet.js + OpenStreetMap)**.
2. **CMS Tata Usaha (`tu`)**: Kelola Berita/Pengumuman (`Pengumuman`, `Prestasi`, `Kegiatan`), status publikasi (`Terbit`/`Draft`), **Unggah & Pilih Foto Sampul Berita** (upload file lokal atau tema preset), serta pembaruan **Profil, Visi Misi & Kontak Madrasah**.

---

## 2. Urutan Baca Paket Modul

1. [`README.md`](./README.md) *(dokumen ini)*
2. [`prd.md`](./prd.md)
3. [`domain-model.md`](./domain-model.md)
4. [`workflows.md`](./workflows.md)
5. [`authorization-matrix.md`](./authorization-matrix.md)
6. [`implementation-spec.md`](./implementation-spec.md)
