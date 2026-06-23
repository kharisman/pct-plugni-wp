# PalComTech — Tema WordPress (Elementor hybrid)

Tema custom Institut Teknologi dan Bisnis PalComTech. Reproduksi desain
"Nusantara Academic Nexus" memakai Tailwind di HTML widget Elementor + widget
native Elementor untuk bagian yang sering diedit. Termasuk: CPT **Prodi**
(hierarki + detail), section **Berita** dari Posts, dan **form pendaftaran**
yang tersimpan ke database WordPress.

## Kebutuhan
- WordPress 6.0+, PHP 8.0+
- **Elementor** (wajib; isi halaman dibangun dengan Elementor)
- Elementor Pro / pro-elements (opsional, untuk Theme Builder lanjutan)

## Instalasi
1. Zip folder `palcomtech` ini (atau download zip rilis), lalu di wp-admin:
   **Appearance → Themes → Add New → Upload Theme** → Activate.
2. Pasang & aktifkan **Elementor**.
3. **Settings → PalComTech → Jalankan Setup** (membuat halaman Beranda, Programs,
   Campus Life, Admission, menu utama, pengaturan default, dan seed Prodi).
4. **Settings → Permalinks → Save** (refresh rewrite untuk `/prodi`, `/admission`).

## Yang dibuat otomatis (Setup)
- Halaman **Beranda** (front page), **Programs**, **Campus Life**, **Admission**.
- **Menu Utama** → lokasi `primary`.
- CPT **Prodi** + seed contoh (Informatika, Bisnis Digital, Sistem Informasi,
  Kursus dan Pelatihan + 5 kursus AI).
- Tabel `{prefix}_landing_registrations` (data pendaftar).

## Pengaturan (Settings → PalComTech)
Logo, teks/link tombol CTA, judul + kategori + jumlah berita.

## Shortcode
- `[pct_berita]` — grid berita dari Posts.
- `[pct_daftar_form]` — form pendaftaran (simpan ke DB WP).
- `[pct_admission]` — halaman admission (layout + form).
- `[pct_prodi_detail]` — detail prodi (dipakai single-prodi).

## Konten / cara edit
- **Prodi**: menu **Prodi** (judul, excerpt, featured image, + meta box Detail Prodi).
- **Berita**: menu **Posts** (featured image → kartu berita).
- **Layout**: Elementor (Pages → Beranda/Programs/dst → Edit with Elementor).
- **Pendaftar masuk**: wp-admin → **PalComTech → Pendaftaran**.

## Struktur
```
functions.php            Setup, CPT prodi, settings, shortcode, form handler
header.php / footer.php  Header (menu WP + dropdown responsif) & footer
page.php / index.php     Template halaman & fallback
single-prodi.php         Detail prodi (default)
assets/                  shared.css + tw-config.js (token Tailwind)
elementor-templates/     JSON template (home/programs/campus-life/header/footer/...)
parts/admission.html     Layout admission (placeholder {{FORM}})
tools/                   Skrip build template dari desain sumber (opsional)
```

## Lisensi
Internal PalComTech.
