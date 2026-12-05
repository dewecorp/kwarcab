<?php
declare(strict_types=1);
// Bootstrap mandiri: /install bisa diakses langsung (bypass index.php) karena .htaccess skip direktori exist
if (!defined('ROOT')) {
    require dirname(__DIR__) . '/config/database.php';
    require dirname(__DIR__) . '/config/constants.php';
    foreach (['Database','Session','Security','Validator','Helper','Auth','Router'] as $__c) require_once dirname(__DIR__) . "/core/{$__c}.php";
    $APP = require dirname(__DIR__) . '/config/app.php';
    Session::start();
    Security::sendHeaders();
}
// Installer 6 langkah: config -> test -> tables -> admin -> site -> finish
$step = (int)($_GET['s'] ?? 1);
$step = max(1, min(6, $step));
$lock = ROOT . '/install/lock.php';
$installed = is_file(ROOT . '/.env');
$owner = !empty($_SESSION['install_owner']);
if (is_file($lock) || ($installed && !$owner)) { http_response_code(403); echo 'Installer terkunci. Hapus install/lock.php (dan .env) lewat file manager server jika benar-benar ingin instal ulang.'; exit; }
$err = ''; $msg = '';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$csrfOk = Security::verifyCsrf($_POST['csrf'] ?? null);

if ($isPost && in_array($step, [2, 3, 4], true) && !$csrfOk) {
    $err = 'Sesi kedaluwarsa. Muat ulang halaman installer.';
}

if ($err === '' && $isPost && $step === 2) {
    $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string)($_POST['host'] ?? '127.0.0.1')) ?: '127.0.0.1';
    $name = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)($_POST['name'] ?? 'kwarcab')) ?: 'kwarcab';
    $user = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)($_POST['user'] ?? 'root')) ?: 'root';
    $pass = str_replace(["\r", "\n", "\0"], '', (string)($_POST['pass'] ?? ''));
    $url = str_replace(["\r", "\n", "\0"], '', trim((string)($_POST['url'] ?? BASE_URL)));
    $app = str_replace(["\r", "\n", "\0"], ' ', trim((string)($_POST['app'] ?? 'Kwarcab')));
    if (!preg_match('~^https?://~i', $url)) {
        $err = 'APP_URL harus diawali http:// atau https://.';
    } else {
        $env = "DB_HOST=" . $host . "\nDB_NAME=" . $name . "\nDB_USER=" . $user . "\nDB_PASS=" . $pass . "\nAPP_URL=" . $url . "\nAPP_NAME=\"" . $app . "\"\nAPP_ENV=production\n";
        $_SESSION['install_owner'] = true;
        if (@file_put_contents(ROOT . '/.env', $env) === false) {
            $err = 'Gagal menulis .env. Periksa izin tulis folder aplikasi.';
        } else {
            foreach (explode("\n", $env) as $l) { if (!str_contains($l, '=')) continue; [$k,$v] = explode('=', $l, 2); $_ENV[trim($k)] = trim($v, " \t\"'"); }
            try { Database::conn(); header('Location: ' . BASE_URL . '/install?s=3'); exit; }
            catch (Throwable $e) { $err = 'Koneksi gagal: ' . $e->getMessage(); }
        }
    }
}
if ($err === '' && $isPost && $step === 3) {
    try {
        $db = Database::conn();
        $db->exec(file_get_contents(ROOT . '/database/schema.sql'));
        $db->exec(file_get_contents(ROOT . '/database/seed.sql'));
        $_SESSION['install_schema_done'] = true;
        header('Location: ' . BASE_URL . '/install?s=4'); exit;
    } catch (Throwable $e) { $err = 'Import gagal: ' . $e->getMessage(); }
}
if ($err === '' && $isPost && $step === 4) {
    if (empty($_SESSION['install_schema_done'])) {
        $err = 'Selesaikan langkah pembuatan tabel terlebih dahulu.';
    } else {
        try {
            $db = Database::conn();
            $uname = trim((string)($_POST['username'] ?? 'admin'));
            $name = trim((string)($_POST['name'] ?? 'Administrator'));
            $email = trim((string)($_POST['email'] ?? 'admin@sekolah.sch.id'));
            $pass = (string)($_POST['password'] ?? '');
            if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $uname)) $err = 'Username 3-50 karakter (huruf, angka, titik, garis).';
            elseif (mb_strlen($name) < 2 || mb_strlen($name) > 150) $err = 'Nama admin tidak valid.';
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Email admin tidak valid.';
            elseif (mb_strlen($pass) < 10) $err = 'Password minimal 10 karakter.';
            elseif (preg_match('/^(admin123|password|12345678|qwerty123)$/i', $pass)) $err = 'Password terlalu lemah. Gunakan password lain.';
            else {
                $h = password_hash($pass, PASSWORD_DEFAULT);
                $db->prepare("DELETE FROM users WHERE username='admin'")->execute();
                $db->prepare("INSERT INTO users(role_id,name,username,email,password,is_active) VALUES(1,?,?,?, ?,1)")
                    ->execute([$name, $uname, $email, $h]);
                if (!empty($_POST['site']) && is_array($_POST['site'])) {
                    foreach ($_POST['site'] as $k => $v) {
                        if (!preg_match('/^[a-z0-9_]{1,80}$/', (string)$k) || !is_scalar($v)) continue;
                        $db->prepare("INSERT INTO settings(`key`,`value`) VALUES(?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)")->execute([$k, mb_substr((string)$v, 0, 5000)]);
                    }
                }
                file_put_contents($lock, "<?php // installed " . date('c'));
                $_SESSION['install_schema_done'] = false;
                header('Location: ' . BASE_URL . '/install?s=6'); exit;
            }
        } catch (Throwable $e) { $err = $e->getMessage(); }
    }
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script><script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<title>Installer - Langkah <?= $step ?></title></head>
<body class="bg-slate-100 min-h-screen grid place-items-center p-4">
<div class="bg-white rounded-2xl shadow p-8 w-full max-w-lg">
<h1 class="text-xl font-bold mb-1">Installer SchoolCMS</h1><p class="text-sm text-slate-500 mb-4">Langkah <?= $step ?> dari 6</p>
<?php if ($err): ?><script>Swal.fire('Terjadi Kesalahan',<?= json_encode($err, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,'error')</script><p class="text-red-600 text-sm mb-2"><?= Helper::e($err) ?></p><?php endif; ?>
<?php if ($step === 1): ?><a href="<?= BASE_URL ?>/install?s=2" class="bg-emerald-600 text-white px-4 py-2 rounded-lg">Mulai</a>
<?php elseif ($step === 2): ?><form method="post" class="grid gap-2"><?= Security::csrfField() ?><input name="host" value="127.0.0.1" class="border rounded p-2" placeholder="DB_HOST"><input name="name" value="kwarcab" class="border rounded p-2" placeholder="DB_NAME"><input name="user" value="root" class="border rounded p-2" placeholder="DB_USER"><input name="pass" class="border rounded p-2" placeholder="DB_PASS"><input name="url" value="<?= Helper::e(BASE_URL) ?>" class="border rounded p-2"><input name="app" value="Kwarcab" class="border rounded p-2"><button class="bg-emerald-600 text-white rounded p-2">Test & Simpan</button></form>
<?php elseif ($step === 3): ?><p class="text-sm mb-3">Konfigurasi database tersimpan. Klik tombol untuk membuat tabel dan data awal.</p><form method="post"><?= Security::csrfField() ?><button class="bg-emerald-600 text-white rounded p-2 px-4">Buat Tabel Sekarang</button></form>
<?php elseif ($step === 4): ?><form method="post" class="grid gap-2"><?= Security::csrfField() ?><input name="name" value="Administrator" class="border rounded p-2" placeholder="Nama admin"><input name="username" value="admin" class="border rounded p-2" placeholder="Username"><input name="email" value="admin@sekolah.sch.id" class="border rounded p-2" placeholder="Email"><input name="password" type="password" required minlength="10" class="border rounded p-2" placeholder="Password minimal 10 karakter"><input name="site[school_name]" value="Kwarcab" class="border rounded p-2" placeholder="Nama sekolah"><button class="bg-emerald-600 text-white rounded p-2">Buat Admin & Selesai</button></form>
<?php else: ?><p class="text-sm">Tabel terbuat. Lanjut buat admin.</p><a href="<?= BASE_URL ?>/install?s=4" class="bg-emerald-600 text-white px-4 py-2 rounded-lg">Lanjut</a><?php endif; ?>
<?php if ($step === 6): ?><script>Swal.fire('Berhasil!','Instalasi selesai.','success')</script><p>Installer terkunci otomatis. <a class="text-emerald-600" href="<?= BASE_URL ?>/">Beranda</a> | <a class="text-emerald-600" href="<?= BASE_URL ?>/admin/login">Login Admin</a></p><?php endif; ?>
</div></body></html>
