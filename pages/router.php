<?php
declare(strict_types=1);
$uri = Router::uri();
$db = $DB;
try {
if ($uri === '/' ) { require ROOT.'/pages/home.php'; exit; }
if ($uri === '/sejarah') { header('Location: '.Helper::url('profil'), true, 301); exit; }
if ($uri === '/visi-misi') { require ROOT.'/pages/vision.php'; exit; }
if ($uri === '/warta') { require ROOT.'/pages/warta.php'; exit; }
if ($uri === '/indeks-warta' || $uri === '/warta/indeks') { require ROOT.'/pages/warta-index.php'; exit; }
if (str_starts_with($uri, '/warta/')) { $slug = basename($uri); require ROOT.'/pages/warta-detail.php'; exit; }
if ($uri === '/galeri') { require ROOT.'/pages/gallery.php'; exit; }
if ($uri === '/media-unduh') { require ROOT.'/pages/downloads.php'; exit; }
if ($uri === '/media-unduh/track') { require ROOT.'/pages/download-track.php'; exit; }
if ($uri === '/media-unduh/preview') { require ROOT.'/pages/download-preview.php'; exit; }

if ($uri === '/prestasi') { require ROOT.'/pages/prestasi.php'; exit; }
if ($uri === '/struktur-organisasi') { require ROOT.'/pages/struktur.php'; exit; }
if ($uri === '/pusdiklat' || $uri === '/pengurus-pusdiklat') { require ROOT.'/pages/pusdiklat.php'; exit; }
if ($uri === '/pengelola-website') { require ROOT.'/pages/web-managers.php'; exit; }
if ($uri === '/agenda') { require ROOT.'/pages/agenda.php'; exit; }
if ($uri === '/program-kerja') { require ROOT.'/pages/program-kerja.php'; exit; }
if ($uri === '/kontak') { require ROOT.'/pages/contact.php'; exit; }
if ($uri === '/kirim-warta' || $uri === '/kirim-berita') { require ROOT.'/pages/kirim-warta.php'; exit; }
if ($uri === '/sitemap.xml') { require ROOT.'/pages/sitemap.php'; exit; }
if ($uri === '/robots.txt') { require ROOT.'/robots.php'; exit; }
// dynamic page by slug
$slug = trim($uri, '/');
$st = $db->prepare("SELECT * FROM pages WHERE slug=? AND status='published' AND deleted_at IS NULL LIMIT 1");
$st->execute([$slug]);
$pg = $st->fetch();
if ($pg) { require ROOT.'/pages/dynamic.php'; exit; }
http_response_code(404); require ROOT.'/templates/error/404.php'; exit;
} catch (Throwable $e) { http_response_code(500); require ROOT.'/templates/error/500.php'; exit; }

