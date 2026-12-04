# Domain Model: Website Publik Ringkas (`public-website`)

## Metadata

- **Document Title**: Domain Model — Website Publik Ringkas
- **Document ID**: `mod-public-domain`
- **Archetype**: `Domain`
- **Version**: `2.0.0`
- **Status**: `Ready for Development`
- **Module Owner**: `public-website`
- **Last Updated**: `2026-12-04`

---

## 1. Entitas & Ketergantungan Kontrak

```text
PublicPost (public_posts)  <── dikelola ── Tata Usaha (tu)
       │
       └── cover_image_path (Local File Storage / Core Media)

Public Website Views (Non-Login)
  ├── baca PublicPost (hanya status = published)
  ├── baca SchoolProfileSettings (visi, misi, alamat, email, telepon, lat/lng)
  └── baca AcademicReadContract::getPublicGtkDirectory() & statistik ringkas
```

1. **`PublicPost` (`public_posts`)**: `title`, `slug` (unique), `category` (`announcement` | `achievement` | `activity`), `status` (`draft` | `published`), `summary`, `body`, `cover_preset` (`emerald` | `gold` | `blue`), `cover_image_path` (nullable), `cover_caption` (nullable), `author_id` (FK `users.id`), `published_at` (nullable).

---

## 2. PHP Backed Enums

```php
enum NewsCategory: string
{
    case Announcement = 'announcement';
    case Achievement = 'achievement';
    case Activity = 'activity';

    public function label(): string
    {
        return match ($this) {
            self::Announcement => 'Pengumuman',
            self::Achievement => 'Prestasi',
            self::Activity => 'Kegiatan',
        };
    }
}

enum PublishStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Terbit',
        };
    }
}
```

---

## 3. Invarian Modul

1. **Publikasi Aman (`Draft` Tersembunyi)**: Scope query publik wajib memaksa `where('status', PublishStatus::Published)` sehingga artikel draft tidak pernah bocor ke pengunjung.
2. **Direktori GTK Single Source**: Modul `public-website` tidak memiliki tabel `gtk` atau `teachers` sendiri; data GTK selalu ditarik *Read-Only* dari `AcademicReadContract`.
3. **Validasi Upload Media Lokal**: Foto sampul berita divalidasi MIME (`jpg`, `jpeg`, `png`, `webp`) dan ukuran maksimal (mis. `2 MB`) sebelum disimpan ke `storage/app/public/news-covers/`.
