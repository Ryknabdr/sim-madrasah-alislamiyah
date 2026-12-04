# Authorization Matrix: Website Publik Ringkas (`public-website`)

## Metadata

- **Document Title**: Authorization Matrix — Website Publik Ringkas
- **Document ID**: `mod-public-auth`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `public-website`
- **Last Updated**: `2026-12-04`

---

## 1. Permission Matrix

| Resource / Aksi | `public_visitor` | `admin` | `tu` | `headmaster` | `treasurer` | `teacher` | `student` |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Akses Beranda, Profil, Direktori GTK, Peta** | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **Baca Berita Berstatus `Terbit` & Detail** | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **Akses Halaman Detail Artikel `Draft`** | ❌ *(404)* | ❌ *(404)* | ✅ *(pratinjau)* | ❌ *(404)* | ❌ *(404)* | ❌ *(404)* | ❌ *(404)* |
| **CMS: Tambah / Edit / Toggle / Hapus Berita** | ❌ *(302/403)* | ❌ *(403)* | ✅ | ❌ *(403)* | ❌ *(403)* | ❌ *(403)* | ❌ *(403)* |
| **CMS: Ubah Visi, Misi & Kontak Publik** | ❌ *(302/403)* | ❌ *(403)* | ✅ | ❌ *(403)* | ❌ *(403)* | ❌ *(403)* | ❌ *(403)* |
