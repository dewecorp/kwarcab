# SchoolCMS - Website Sekolah Native PHP

## Kebutuhan
- Apache 2.4, PHP 8.x (ext: pdo_mysql, mbstring, fileinfo, gd), MySQL 8 / MariaDB 10.6+
- mod_rewrite aktif

## Instalasi
1. Copy folder ke `htdocs` / `www`, misal `kwarcab`.
2. Buat DB `school_cms` utf8mb4.
3. Import: `database/schema.sql` lalu `database/seed.sql`, atau pakai installer.
4. Copy `.env.example` -> `.env`, sesuaikan DB_HOST, DB_NAME, DB_USER, DB_PASS, APP_URL.
5. Buka `http://localhost/kwarcab/install` untuk installer 6 langkah.
6. Buat user admin + password kuat (minimal 10 karakter) di langkah 4. Seed default admin sengaja nonaktif.
7. `install/lock.php` dibuat otomatis setelah instalasi dan memblokir installer. Jangan hapus lock di hosting.

## Konfigurasi
- DB: `config/database.php` baca `.env` (`DB_HOST/NAME/USER/PASS`).
- App: `config/app.php` (upload max 5MB, MIME jpg/png/webp/gif, blok php/phtml/phar/exe/html/svg).
- URL bersih: `.htaccess` rewrite ke `index.php`, `core/Router.php` petakan `/`, `/berita/:slug`, `/profil`, dll. Tanpa `index.php/.php`.
- Upload: `assets/uploads/`, validasi finfo+MIME+ext+size+getimagesize; `.htaccess` di folder upload mematikan eksekusi script.

## Login & Role
- `admin/login`: CSRF, rate-limit 5/10mnt/IP (`login_attempts`), `password_hash/verify`, `session_regenerate_id`, remember-me hash sha256 + rotasi token.
- Cookie session/remember: `HttpOnly`, `SameSite=Lax`, otomatis `Secure` saat HTTPS.
- Role: `administrator` penuh, `editor` konten+tampilan, `author` hanya posts/pages/media/gallery milik sendiri. Filter di `admin/index.php` + sidebar.
- Logout POST+CSRF, SweetAlert2 konfirmasi.
- Kiriman publik (`contact`, `kirim warta`) dibatasi 3 kiriman/10 menit/IP dan HTML disanitasi allowlist.

## Struktur
- `config/`, `core/` (Database, Auth, Security, Session, Validator, Helper, Router), `admin/` (CRUD per modul), `pages/` (frontend), `templates/frontend|admin|error`, `assets/`, `database/`, `install/`, `api/`.

## Menu & Mega Menu
- Admin > Menu: buat menu, tambah item, parent untuk submenu, toggle aktif. Render `templates/frontend/navbar.php`, dropdown desktop hover, mobile `<details>` accordion.
- Admin > Mega Menu: judul, kait menu_item, 3 kolom (judul + links `Label|/url` per baris, JSON `columns_json`). Hover grid desktop, accordion mobile.

## Media & Galeri
- Media: upload image only, cari, hapus fisik+DB.
- Galeri: album + foto multi, frontend grid + lightbox SweetAlert2 (`data-lightbox`).

## Section Homepage
- Admin > Section Homepage: on/off `hero,sambutan,statistik,berita,agenda,galeri,cta`. `pages/home.php` cek `$on($k)`.

## Backup
- Admin > Backup & Restore (admin only): tombol unduh `.sql` full dump.
- Admin > Log Aktivitas (admin only): riwayat aksi admin, login, backup, dan percobaan login gagal. Retensi 30 hari.

## Deployment
- Set `APP_ENV=production`, `APP_URL` real, `DB_USER`/`DB_PASS` hosting yang kuat.
- Enforce HTTPS di vhost. Cookie otomatis `Secure` saat HTTPS.
- Jangan upload `.git`, `.env`, `*.zip`, atau `database/backups/*.sql` ke hosting. `.htaccess` sudah memblokir akses web, tapi menghapus `.git` di hosting lebih aman.
- `install/lock.php` wajib ada di hosting.
- `chmod 755 assets/uploads`, backup rutin via menu Backup.
- Update Sistem (admin) tetap tersedia: cek GitHub -> backup DB -> terapkan update. Mode zip dipakai bila `git`/`proc_open` tidak tersedia.

## Demo
- `database/seed.sql` isi settings, profil, kategori, sections, menu, berita, guru, agenda, pengumuman, slider, ekskul, prestasi. Akun admin seed nonaktif.
- Kosongkan tabel terkait untuk produksi.
