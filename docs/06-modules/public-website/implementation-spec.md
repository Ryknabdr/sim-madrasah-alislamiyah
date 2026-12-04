# Implementation Specification: Website Publik Ringkas (`public-website`)

## Metadata

- **Document Title**: Implementation Spec — Website Publik Ringkas
- **Document ID**: `mod-public-impl`
- **Archetype**: `Specification`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `public-website`
- **Last Updated**: `2026-12-04`

---

## 1. Database Schema Design

### `public_posts`
- `id` (PK)
- `title` (`varchar(200)`)
- `slug` (`varchar(220)` unique)
- `category` (`varchar(24)`: `'announcement'` | `'achievement'` | `'activity'`)
- `status` (`varchar(20) default 'published'`: `'draft'` | `'published'`)
- `summary` (`varchar(400) nullable`)
- `body` (`longtext`)
- `cover_preset` (`varchar(24) default 'emerald'`: `'emerald'` | `'gold'` | `'blue'`)
- `cover_image_path` (`varchar(255) nullable`)
- `cover_caption` (`varchar(150) nullable`)
- `author_id` (`FK users.id restrictOnDelete`)
- `published_at` (`timestamp nullable`)
- `softDeletes`, `timestamps`
- **Index**: `INDEX (status, category, published_at)`

---

## 2. Core Actions & Cross-Module Queries

- `UpsertPublicPostAction`: validasi gambar lokal via `Core\Media\LocalMediaStorageService`, buat `slug` unik otomatis, set `published_at` bila status `published`, simpan.
- `TogglePublicPostStatusAction`: ubah cepat `published` ↔ `draft` dengan flash toast.
- `UpdatePublicProfileSettingsAction`: simpan **hanya whitelist 4 key (`visi`, `misi`, `email`, `phone`)** ke `Core\Settings\SchoolSettingService` — dilarang keras memodifikasi key `school_latitude`, `school_longitude`, `geofence_radius_meters`, `max_gps_accuracy_meters`, `gate_qr_token`, maupun jam kerja milik `admin`.
- `PublicSiteQueryService`: mengambil `AcademicReadContract::getPublicGtkDirectory()`, statistik ringkas (`284` siswa / `8` rombel / `28` GTK dinamis), koordinat `settings`, dan berita berstatus `published`.

---

## 3. Routes & Halaman Vue (`resources/js/pages/Public/`)

| Route | Akses | Controller | Halaman Vue |
| :--- | :--- | :--- | :--- |
| `GET /` | Publik (`Non-Login`) | `PublicHomeController` | `Public/Home.vue` |
| `GET /profil` | Publik (`Non-Login`) | `PublicProfileController` | `Public/Profile.vue` |
| `GET /direktori-gtk` | Publik (`Non-Login`) | `PublicGtkController` | `Public/GtkDirectory.vue` |
| `GET /berita` & `GET /berita/{slug}` | Publik (`Non-Login`) | `PublicNewsController` | `Public/News.vue` & `Public/NewsDetail.vue` |
| `GET /peta` | Publik (`Non-Login`) | `PublicMapController` | `Public/Map.vue` *(Leaflet.js + OSM)* |
| `GET /tu/public-website` | `tu` | `TuPublicCmsController@index` | `Public/TuCms.vue` (Tab Berita + Tab Profil/Visi/Misi/Kontak) |
| `POST/PUT/PATCH/DELETE /tu/public-website/posts/...` | `tu` | `TuPublicPostController` | Mutasi Berita & Upload Cover |
| `PUT /tu/public-website/profile` | `tu` | `TuPublicProfileController` | Mutasi Profil & Kontak Publik |
