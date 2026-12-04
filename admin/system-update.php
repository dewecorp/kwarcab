<?php
declare(strict_types=1);

const UPDATE_VER = '2026-12-04-upd4';

Auth::requireRole(['administrator']);

@ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json');

$jflags = JSON_UNESCAPED_UNICODE;
if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) $jflags |= JSON_INVALID_UTF8_SUBSTITUTE;

$out = function (array $d) use ($jflags): void {
    while (ob_get_level() > 0) { @ob_end_clean(); }
    if (!headers_sent()) {
        http_response_code(200);
        header('Content-Type: application/json');
    }
    echo json_encode($d, $jflags);
    exit;
};

set_exception_handler(function (Throwable $e) use ($out): void {
    $out([
        'ok' => false,
        'msg' => 'Server: ' . $e->getMessage(),
        'detail' => basename($e->getFile()) . ':' . $e->getLine(),
        'ver' => UPDATE_VER,
    ]);
});

register_shutdown_function(function (): void {
    $e = error_get_last();
    if (!$e || !in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) return;
    while (ob_get_level() > 0) { @ob_end_clean(); }
    if (!headers_sent()) {
        http_response_code(200);
        header('Content-Type: application/json');
    }
    echo json_encode([
        'ok' => false,
        'msg' => 'Fatal: ' . $e['message'],
        'detail' => basename($e['file']) . ':' . $e['line'],
        'ver' => UPDATE_VER,
    ], JSON_UNESCAPED_UNICODE);
});

$cut = function ($s, int $n): string {
    $s = (string) $s;
    return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n);
};

$disabled = array_map('trim', explode(',', (string) @ini_get('disable_functions')));
$canFn = function (string $fn) use ($disabled): bool {
    return function_exists($fn) && !in_array($fn, $disabled, true);
};

$hasProc = $canFn('proc_open') && $canFn('proc_terminate') && $canFn('proc_get_status') && $canFn('proc_close');

$repo = 'dewecorp/kwarcab';
$branchDefault = 'master';
$allowedBranches = ['main', 'master'];

$gitCfg = @file_get_contents(ROOT . '/.git/config');
if (is_string($gitCfg) && preg_match('/\[remote "origin"\][^\[]*?url\s*=\s*(.+)/mi', $gitCfg, $m)) {
    $u = trim($m[1]);
    if (preg_match('~github\.com[:/]+([^/]+)/([^/.]+?)(?:\.git)?$~i', $u, $rm)) {
        $repo = $rm[1] . '/' . $rm[2];
    }
}
// Repo hanya boleh format owner/name agar tidak bisa diarahkan ke host/repo lain.
if (!preg_match('~^[A-Za-z0-9_.-]{1,80}/[A-Za-z0-9_.-]{1,80}$~', $repo)) {
    $repo = 'dewecorp/kwarcab';
}

$gitHead = function (): string {
    $h = @file_get_contents(ROOT . '/.git/HEAD');
    if (is_string($h)) {
        $h = trim($h);
        if (str_starts_with($h, 'ref: ')) {
            $ref = trim(substr($h, 5));
            $c = @file_get_contents(ROOT . '/.git/' . $ref);
            if (is_string($c) && preg_match('/^[0-9a-f]{40}$/', trim($c))) return trim($c);
            $p = @file_get_contents(ROOT . '/.git/packed-refs');
            if (is_string($p) && preg_match('/^([0-9a-f]{40}) ' . preg_quote($ref, '/') . '\s*$/m', $p, $pm)) return $pm[1];
        } elseif (preg_match('/^[0-9a-f]{40}$/', $h)) {
            return $h;
        }
    }
    $dv = @file_get_contents(ROOT . '/storage/deploy-version.txt');
    if (is_string($dv) && preg_match('/^[0-9a-f]{40}$/', trim($dv))) return trim($dv);
    return '';
};

$gitBranch = function () use ($branchDefault): string {
    $h = @file_get_contents(ROOT . '/.git/HEAD');
    if (!is_string($h)) return $branchDefault;
    $h = trim($h);
    $b = str_starts_with($h, 'ref: refs/heads/') ? substr($h, 16) : $branchDefault;
    return (preg_match('~^[A-Za-z0-9._/-]{1,80}$~', $b) && !str_contains($b, '..')) ? $b : $branchDefault;
};

$branchSafe = function (string $b) use ($allowedBranches): string {
    $b = trim($b);
    return in_array($b, $allowedBranches, true) ? $b : '';
};

$httpGet = function (string $url, bool $json = false) {
    $hdr = "User-Agent: Kwarcab-Updater\r\nAccept: application/vnd.github+json\r\n";
    $body = false;
    $code = 0;
    if (function_exists('curl_init') && function_exists('curl_exec')) {
        try {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_HTTPHEADER => ['User-Agent: Kwarcab-Updater', 'Accept: application/vnd.github+json'],
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } catch (Throwable $e) {
            $body = false;
        }
    }
    if ($body === false || $body === null) {
        try {
            $ctx = stream_context_create([
                'http' => ['method' => 'GET', 'header' => $hdr, 'timeout' => 30, 'ignore_errors' => true],
                'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
            ]);
            $body = @file_get_contents($url, false, $ctx);
            if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $hm)) {
                $code = (int) $hm[1];
            }
        } catch (Throwable $e) {
            $body = false;
        }
    }
    if ($body === false) return ['ok' => false, 'code' => $code, 'body' => '', 'json' => null];
    $ok = $code >= 200 && $code < 300;
    $jd = $json ? json_decode((string) $body, true) : null;
    if ($json) $ok = $ok && is_array($jd);
    return ['ok' => $ok, 'code' => $code, 'body' => (string) $body, 'json' => $jd];
};

$run = function (string $cmd, int $timeout = 60) use ($hasProc): array {
    if (!$hasProc) return ['code' => 127, 'out' => '', 'err' => 'proc_open tidak tersedia'];
    try {
        $des = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $p = @proc_open($cmd, $des, $pipes, ROOT);
        if (!is_resource($p)) return ['code' => 1, 'out' => '', 'err' => 'gagal jalan'];
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $o = '';
        $e = '';
        $t = time();
        while (true) {
            $s = proc_get_status($p);
            $o .= stream_get_contents($pipes[1]);
            $e .= stream_get_contents($pipes[2]);
            if (!$s['running']) { $code = (int) $s['exitcode']; break; }
            if (time() - $t > $timeout) { proc_terminate($p); $code = 124; break; }
            usleep(200000);
        }
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($p);
        return ['code' => $code ?? 1, 'out' => trim($o), 'err' => trim($e)];
    } catch (Throwable $e) {
        return ['code' => 127, 'out' => '', 'err' => $e->getMessage()];
    }
};

$remoteHead = function (string $branch) use ($repo, $httpGet, $cut): array {
    if (!in_array($branch, ['main', 'master'], true)) {
        return ['ok' => false, 'detail' => 'Cabang tidak didukung.'];
    }
    $api = $httpGet('https://api.github.com/repos/' . $repo . '/commits/' . rawurlencode($branch), true);
    if ($api['ok']) {
        $sha = (string) ($api['json']['sha'] ?? '');
        if ($sha !== '') return ['ok' => true, 'sha' => $sha, 'via' => 'api'];
    }
    // Cadangan: protokol git publik (tidak kena rate-limit API GitHub).
    $refs = $httpGet('https://github.com/' . $repo . '.git/info/refs?service=git-upload-pack', false);
    if (($refs['ok'] || $refs['code'] === 200) && preg_match('/([0-9a-f]{40})\s+refs\/heads\/' . preg_quote($branch, '/') . '/', $refs['body'], $m)) {
        return ['ok' => true, 'sha' => $m[1], 'via' => 'git'];
    }
    return ['ok' => false, 'detail' => $cut(($api['body'] ?? '') . ' ' . ($refs['body'] ?? ''), 300)];
};

$git = '';
$hasGit = false;
if ($hasProc && is_dir(ROOT . '/.git') && function_exists('escapeshellarg')) {
    $git = 'git -C ' . escapeshellarg(ROOT) . ' -c safe.directory=' . escapeshellarg(ROOT);
    $gv = $run($git . ' --version 2>&1', 5);
    $hasGit = $gv['code'] === 0;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $out([
        'ok' => false,
        'msg' => 'Metode tidak valid. Buka lewat tombol Update Sistem.',
        'ver' => UPDATE_VER,
        'php' => PHP_VERSION,
        'proc_open' => $hasProc,
        'git' => $hasGit,
        'zip' => class_exists('ZipArchive'),
        'curl' => function_exists('curl_init'),
        'repo' => $repo,
        'branch' => $gitBranch(),
        'head' => substr($gitHead(), 0, 7),
    ]);
}

if (!Security::verifyCsrf($_POST['csrf'] ?? null)) {
    $out(['ok' => false, 'msg' => 'CSRF tidak valid. Muat ulang halaman admin lalu coba lagi.', 'ver' => UPDATE_VER]);
}

$action = (string) ($_POST['sub'] ?? 'status');

if ($action === 'status') {
    $lock = is_file(ROOT . '/storage/update.lock');
    $branch = '-';
    $commit = '-';
    $dirty = false;
    $dirtyList = '';

    if ($hasGit) {
        $b = $run($git . ' rev-parse --abbrev-ref HEAD 2>&1', 10);
        $branch = trim($b['out']) !== '' ? trim($b['out']) : '-';
        $c = $run($git . ' rev-parse --short HEAD 2>&1', 10);
        $commit = trim($c['out']) !== '' ? trim($c['out']) : '-';
        $r = $run($git . ' status --porcelain=v1 --untracked-files=no 2>&1', 15);
        $dirtyList = trim($r['out']);
        $dirty = $dirtyList !== '';
    } else {
        $branch = $gitBranch();
        $h = $gitHead();
        $commit = $h !== '' ? substr($h, 0, 7) : '-';
    }

    $out([
        'ok' => true,
        'lock' => $lock,
        'branch' => $branch,
        'commit' => $commit,
        'dirty' => $dirty,
        'dirtyList' => $dirtyList,
        'mode' => $hasGit ? 'git' : 'zip',
        'ver' => UPDATE_VER,
    ]);
}

if ($action === 'check') {
    $branch = $branchSafe($gitBranch());
    if ($branch === '') {
        $out(['ok' => false, 'msg' => 'Cabang Git tidak didukung. Gunakan main atau master.', 'ver' => UPDATE_VER]);
    }
    $local = $gitHead();
    $remote = '';
    $behind = 0;

    if ($hasGit) {
        $f = $run($git . ' fetch origin --prune 2>&1', 90);
        if ($f['code'] === 0) {
            $b = $run($git . ' rev-parse --abbrev-ref HEAD 2>&1', 10);
            $br = trim(preg_replace('/[^A-Za-z0-9_.\/-]/', '', explode("\n", $b['out'])[0] ?? $branch)) ?: $branch;
            $branch = $branchSafe($br);
            if ($branch === '') {
                $out(['ok' => false, 'msg' => 'Cabang Git tidak didukung. Gunakan main atau master.', 'ver' => UPDATE_VER]);
            }
            $l = $run($git . ' rev-parse HEAD 2>&1', 10);
            $local = trim(explode("\n", $l['out'])[0] ?? $local);
            $rm = $run($git . ' rev-parse origin/' . escapeshellarg($branch) . ' 2>&1', 10);
            $remote = trim(explode("\n", $rm['out'])[0] ?? '');
            if ($remote !== '' && $local !== '') {
                $n = $run($git . ' rev-list --count HEAD..origin/' . escapeshellarg($branch) . ' 2>&1', 15);
                $behind = max(0, (int) trim($n['out']));
            }
        }
    }

    if ($remote === '') {
        $rh = $remoteHead($branch);
        if (!$rh['ok']) {
            $out([
                'ok' => false,
                'msg' => 'Gagal cek versi terbaru dari GitHub.',
                'detail' => $rh['detail'],
                'ver' => UPDATE_VER,
            ]);
        }
        $remote = $rh['sha'];
    }

    if ($remote === '') {
        $out(['ok' => false, 'msg' => 'Tidak bisa baca versi terbaru.', 'ver' => UPDATE_VER]);
    }

    if ($local === '') {
        $local = trim((string) @file_get_contents(ROOT . '/storage/deploy-version.txt'));
    }

    $same = ($local !== '' && $local === $remote);
    if ($same) $behind = 0;

    $changes = 0;
    if (!$same && $remote !== '') {
        if (!$hasGit) {
            // Mode zip: hitung commit & file yang berubah lewat GitHub Compare API.
            $cmp = $httpGet('https://api.github.com/repos/' . $repo . '/compare/' . rawurlencode($local !== '' ? $local : $remote) . '...' . rawurlencode($remote), true);
            if ($cmp['ok'] && is_array($cmp['json'])) {
                $behind = max(1, (int) ($cmp['json']['total_commits'] ?? 0));
                $changes = is_array($cmp['json']['files'] ?? null) ? count($cmp['json']['files']) : 0;
            } else {
                $behind = 1;
            }
        }
        if ($behind < 1) $behind = 1;
    }

    $out([
        'ok' => true,
        'uptodate' => $same,
        'behind' => $behind,
        'changes' => $changes,
        'local' => $local,
        'remote' => $remote,
        'mode' => $hasGit ? 'git' : 'zip',
        'ver' => UPDATE_VER,
    ]);
}

if ($action === 'apply') {
    // Konfirmasi ulang password admin sebelum menimpa file sistem.
    $pw = (string) ($_POST['password'] ?? '');
    $adminHash = null;
    try {
        $su = $db->prepare("SELECT password FROM users WHERE id=? AND is_active=1 AND deleted_at IS NULL LIMIT 1");
        $su->execute([(int) ($_SESSION['user']['id'] ?? 0)]);
        $adminHash = $su->fetchColumn();
    } catch (Throwable $e) {
        $adminHash = null;
    }
    if (!is_string($adminHash) || $pw === '' || !password_verify($pw, $adminHash)) {
        usleep(300000);
        $out(['ok' => false, 'msg' => 'Konfirmasi password admin salah. Update dibatalkan.', 'ver' => UPDATE_VER]);
    }

    $branch = $branchSafe($gitBranch());
    if ($branch === '') {
        $out(['ok' => false, 'msg' => 'Cabang Git tidak didukung. Gunakan main atau master.', 'ver' => UPDATE_VER]);
    }

    $lockF = ROOT . '/storage/update.lock';
    if (!is_dir(ROOT . '/storage')) @mkdir(ROOT . '/storage', 0755, true);

    foreach (glob(ROOT . '/storage/update-*') ?: [] as $stale) {
        if (is_file($stale) && @filemtime($stale) < time() - 3600) @unlink($stale);
    }

    $lf = @fopen($lockF, 'c+');
    if ($lf && function_exists('flock') && !flock($lf, LOCK_EX | LOCK_NB)) {
        @fclose($lf);
        $out(['ok' => false, 'msg' => 'Update sedang berjalan. Tunggu selesai.', 'ver' => UPDATE_VER]);
    }

    $done = function (array $d) use (&$lf, $lockF, $out): void {
        if ($lf) {
            if (function_exists('flock')) @flock($lf, LOCK_UN);
            @fclose($lf);
        }
        @unlink($lockF);
        $out($d);
    };

    try {
        $bdir = ROOT . '/database/backups';
        $bk = '';

        $backupDb = function () use ($db, $bdir): string {
            if (!isset($db) || !is_dir($bdir)) return '';
            $name = 'pre-update-' . date('Ymd-His');
            $path = $bdir . '/' . $name . '.sql';

            $existing = glob($bdir . '/pre-update-*.sql') ?: [];
            if ($existing) {
                usort($existing, fn($a, $b) => @filemtime($b) <=> @filemtime($a));
                foreach (array_slice($existing, 4) as $old) @unlink($old);
            }

            $fh = @fopen($path, 'wb');
            if (!$fh) return '';
            @fwrite($fh, "-- backup otomatis sebelum update $name\n");
            try {
                $tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                foreach ($tables as $tb) {
                    if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $tb)) continue;
                    $cr = $db->query("SHOW CREATE TABLE `$tb`")->fetch();
                    @fwrite($fh, "DROP TABLE IF EXISTS `$tb`;\n" . ($cr['Create Table'] ?? '') . ";\n");
                    $cnt = (int) $db->query("SELECT COUNT(*) FROM `$tb`")->fetchColumn();
                    if ($cnt > 0 && $cnt <= 20000) {
                        foreach ($db->query("SELECT * FROM `$tb`") as $row) {
                            $vs = array_map(fn($v) => $v === null ? 'NULL' : $db->quote((string) $v), $row);
                            @fwrite($fh, "INSERT INTO `$tb` VALUES(" . implode(',', $vs) . ");\n");
                        }
                    }
                }
            } catch (Throwable $e) {
            }
            @fclose($fh);
            return $name;
        };

        if ($hasGit) {
            $b = $run($git . ' rev-parse --abbrev-ref HEAD 2>&1', 10);
            $branch = trim(preg_replace('/[^A-Za-z0-9_.\/-]/', '', explode("\n", $b['out'])[0] ?? $branch)) ?: $branch;
            $branch = $branchSafe($branch);
            if ($branch === '') {
                $done(['ok' => false, 'msg' => 'Cabang tidak didukung. Gunakan main atau master.', 'ver' => UPDATE_VER]);
            }
            $r = $run($git . ' status --porcelain=v1 --untracked-files=no 2>&1', 15);
            if (trim($r['out']) !== '') {
                $done([
                    'ok' => false,
                    'msg' => 'Ada perubahan lokal belum tersimpan. Batalkan dulu via akses server.',
                    'detail' => $cut($r['out'], 400),
                    'ver' => UPDATE_VER,
                ]);
            }
            $f = $run($git . ' fetch origin --prune 2>&1', 90);
            if ($f['code'] !== 0) {
                $done([
                    'ok' => false,
                    'msg' => 'Gagal ambil data terbaru.',
                    'detail' => $cut($f['out'] . ' ' . $f['err'], 400),
                    'ver' => UPDATE_VER,
                ]);
            }
            $diff = $run($git . ' diff --name-only HEAD..origin/' . escapeshellarg($branch) . ' 2>&1', 20);
            $files = array_values(array_filter(array_map('trim', explode("\n", $diff['out'] ?? ''))));
            $guard = ['.git', '.env', '.env.', 'config/database.php', 'config/constants.php', 'assets/uploads/', 'database/backups/', 'database/backups', 'storage/', 'storage'];
            foreach ($files as $fl) {
                foreach ($guard as $g) {
                    if ($fl === $g || str_starts_with($fl, rtrim($g, '/') . '/')) {
                        $done(['ok' => false, 'msg' => 'Update menyentuh file sensitif (' . $g . '). Dibatalkan demi keamanan; data hosting tetap aman.', 'ver' => UPDATE_VER]);
                    }
                }
            }
            if (!$files) {
                $done(['ok' => true, 'msg' => 'Sistem sudah versi terbaru.', 'backup' => '', 'ver' => UPDATE_VER]);
            }
            $bk = $backupDb();
            $m = $run($git . ' merge --ff-only origin/' . escapeshellarg($branch) . ' 2>&1', 120);
            if ($m['code'] !== 0) {
                $done([
                    'ok' => false,
                    'msg' => 'Gagal terapkan update (bukan fast-forward).',
                    'detail' => $cut($m['out'] . ' ' . $m['err'], 500),
                    'ver' => UPDATE_VER,
                ]);
            }
            $nc = $run($git . ' rev-parse --short HEAD 2>&1', 10);
            if (isset($db)) { try { Auth::log($db, 'update', 'sistem', 'Update sistem ke ' . trim($nc['out']) . ($bk ? ', backup ' . $bk : '')); } catch (Throwable $e) {} }
            $done(['ok' => true, 'msg' => 'Update berhasil ke ' . trim($nc['out']) . '.', 'backup' => $bk, 'ver' => UPDATE_VER]);
        }

        // Mode zip: hosting tanpa git/proc_open (shared hosting).
        $rh = $remoteHead($branch);
        if (!$rh['ok']) {
            $done([
                'ok' => false,
                'msg' => 'Gagal ambil info versi dari GitHub.',
                'detail' => $rh['detail'],
                'ver' => UPDATE_VER,
            ]);
        }
        $remote = $rh['sha'];

        $localNow = $gitHead();
        if ($localNow === '' || $localNow !== $remote) {
            $bk = $backupDb();
        }

        // Mode zip selalu menimpa file (sekaligus memperbaiki file yang rusak/tertinggal),
        // karena hosting tanpa proc_open/git tidak bisa memakai merge fast-forward.
        $zipUrl = 'https://codeload.github.com/' . $repo . '/zip/refs/heads/' . rawurlencode($branch);
        $tmpZip = ROOT . '/storage/update-' . bin2hex(random_bytes(4)) . '.zip';
        $tmpDir = ROOT . '/storage/update-' . bin2hex(random_bytes(4));
        $maxZip = 100 * 1024 * 1024;
        $dlOk = false;

        if (function_exists('curl_init') && function_exists('curl_exec')) {
            $fp = @fopen($tmpZip, 'wb');
            if ($fp) {
                try {
                    $ch = curl_init($zipUrl);
                    $opts = [
                        CURLOPT_FILE => $fp,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_TIMEOUT => 120,
                        CURLOPT_CONNECTTIMEOUT => 15,
                        CURLOPT_HTTPHEADER => ['User-Agent: Kwarcab-Updater'],
                        CURLOPT_SSL_VERIFYPEER => true,
                        CURLOPT_SSL_VERIFYHOST => 2,
                    ];
                    if (defined('CURLOPT_MAXFILESIZE')) $opts[CURLOPT_MAXFILESIZE] = $maxZip;
                    curl_setopt_array($ch, $opts);
                    $dlOk = curl_exec($ch) !== false
                        && (int) curl_getinfo($ch, CURLINFO_HTTP_CODE) >= 200
                        && (int) curl_getinfo($ch, CURLINFO_HTTP_CODE) < 300;
                    curl_close($ch);
                } catch (Throwable $e) {
                    $dlOk = false;
                }
                fclose($fp);
            }
        }

        if (!$dlOk) {
            try {
                $ctx = stream_context_create([
                    'http' => ['method' => 'GET', 'header' => "User-Agent: Kwarcab-Updater\r\n", 'timeout' => 120, 'ignore_errors' => true],
                    'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
                ]);
                $bin = @file_get_contents($zipUrl, false, $ctx);
                $code = 0;
                if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $hm)) $code = (int) $hm[1];
                $dlOk = is_string($bin) && $bin !== '' && strlen($bin) <= $maxZip && $code >= 200 && $code < 300 && @file_put_contents($tmpZip, $bin) !== false;
            } catch (Throwable $e) {
                $dlOk = false;
            }
        }

        if (!$dlOk || !is_file($tmpZip) || @filesize($tmpZip) < 100 || @filesize($tmpZip) > $maxZip) {
            @unlink($tmpZip);
            $done(['ok' => false, 'msg' => 'Gagal download update dari GitHub atau ukuran paket tidak wajar.', 'ver' => UPDATE_VER]);
        }
        if (!class_exists('ZipArchive')) {
            @unlink($tmpZip);
            $done(['ok' => false, 'msg' => 'ZipArchive tidak tersedia di hosting. Aktifkan ekstensi zip.', 'ver' => UPDATE_VER]);
        }

        // Ekstrak manual dengan validasi anti path traversal, anti symlink, dan batas ukuran.
        $zip = new ZipArchive();
        if ($zip->open($tmpZip) !== true) {
            @unlink($tmpZip);
            $done(['ok' => false, 'msg' => 'Gagal membuka paket update.', 'ver' => UPDATE_VER]);
        }
        $zipError = '';
        if ($zip->numFiles < 1 || $zip->numFiles > 20000) {
            $zipError = 'Jumlah file dalam paket tidak wajar.';
        }
        if ($zipError === '') @mkdir($tmpDir, 0755, true);
        if ($zipError === '' && !is_dir($tmpDir)) {
            $zipError = 'Gagal membuat folder sementara update.';
        }
        if ($zipError === '') {
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i);
                if (!is_array($st) || !isset($st['name'])) { $zipError = 'Struktur paket tidak valid.'; break; }
                $entry = str_replace('\\', '/', (string) $st['name']);
                if ($entry === '' || str_contains($entry, "\0")) { $zipError = 'Nama file tidak valid.'; break; }
                while (str_starts_with($entry, './')) $entry = substr($entry, 2);
                $entry = ltrim($entry, '/');
                if ($entry === '') continue;

                $isDir = str_ends_with($entry, '/');
                if ($isDir) $entry = rtrim($entry, '/');
                $parts = explode('/', $entry);
                foreach ($parts as $seg) {
                    if ($seg === '' || $seg === '.' || $seg === '..') { $zipError = 'Path file tidak aman.'; break 2; }
                }

                $mode = ((int) ($st['external_attributes'] ?? 0)) >> 16;
                $type = $mode & 0170000;
                if ($type === 0120000) { $zipError = 'Paket berisi symlink.'; break; }

                $dst = $tmpDir . '/' . $entry;
                if ($isDir || $type === 0040000) {
                    if (!is_dir($dst) && !@mkdir($dst, 0755, true)) { $zipError = 'Gagal membuat folder dari paket.'; break; }
                    continue;
                }

                $size = (int) ($st['size'] ?? 0);
                if ($size < 0 || $size > 50 * 1024 * 1024) { $zipError = 'File dalam paket terlalu besar.'; break; }
                $total += $size;
                if ($total > 200 * 1024 * 1024) { $zipError = 'Ukuran total paket terlalu besar.'; break; }

                $dir = dirname($dst);
                if (!is_dir($dir) && !@mkdir($dir, 0755, true)) { $zipError = 'Gagal membuat folder dari paket.'; break; }
                $in = $zip->getStream((string) $st['name']);
                if (!$in) { $zipError = 'Gagal membaca file dari paket.'; break; }
                $outF = @fopen($dst, 'wb');
                if (!$outF) { fclose($in); $zipError = 'Gagal menulis file sementara.'; break; }
                $copiedBytes = stream_copy_to_stream($in, $outF);
                fclose($in);
                fclose($outF);
                if ($copiedBytes === false) { $zipError = 'Gagal mengekstrak file paket.'; break; }
            }
        }
        $zip->close();
        @unlink($tmpZip);

        if ($zipError !== '') {
            if (is_dir($tmpDir)) {
                $rit = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmpDir, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
                foreach ($rit as $f) $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
                @rmdir($tmpDir);
            }
            $done(['ok' => false, 'msg' => 'Paket update ditolak: ' . $zipError, 'ver' => UPDATE_VER]);
        }

        $top = glob($tmpDir . '/*', GLOB_ONLYDIR);
        $src = $top[0] ?? '';
        if ($src === '' || !is_dir($src) || count($top) !== 1) {
            $done(['ok' => false, 'msg' => 'Paket update tidak valid.', 'ver' => UPDATE_VER]);
        }

        $guard = ['.git', '.env', '.env.', 'config/database.php', 'config/constants.php', 'assets/uploads', 'database/backups', 'storage'];
        $isGuard = function (string $rel) use ($guard): bool {
            $rel = ltrim(str_replace('\\', '/', $rel), '/');
            foreach ($guard as $g) {
                $g = rtrim(str_replace('\\', '/', $g), '/');
                if ($rel === $g || str_starts_with($rel, $g . '/')) return true;
            }
            return false;
        };

        $fail = 0;
        $copied = 0;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($it as $f) {
            if ($f->isLink()) { $fail++; continue; }
            $rel = substr($f->getPathname(), strlen($src) + 1);
            $rel = str_replace('\\', '/', $rel);
            if ($rel === '' || str_contains($rel, '..')) { $fail++; continue; }
            if ($isGuard($rel)) continue;
            $dst = ROOT . '/' . $rel;
            if ($f->isDir()) {
                if (!is_dir($dst) && !@mkdir($dst, 0755, true)) $fail++;
                continue;
            }
            $dir = dirname($dst);
            if (!is_dir($dir) && !@mkdir($dir, 0755, true)) $fail++;
            if (!@copy($f->getPathname(), $dst)) $fail++; else $copied++;
        }

        $rit = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmpDir, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($rit as $f) {
            $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($tmpDir);

        if ($fail > 0 && $copied === 0) {
            $done(['ok' => false, 'msg' => 'Update gagal: tidak ada file yang bisa ditulis (' . $fail . ' gagal). Periksa izin tulis folder hosting.', 'ver' => UPDATE_VER]);
        }

        $verWritten = $remote !== '' && @file_put_contents(ROOT . '/storage/deploy-version.txt', $remote) !== false;
        if (function_exists('opcache_reset')) @opcache_reset();
        if (isset($db)) { try { Auth::log($db, 'update', 'sistem', 'Update sistem ke ' . substr($remote, 0, 7) . ($bk ? ', backup ' . $bk : '')); } catch (Throwable $e) {} }

        $msg = 'Update berhasil ke ' . substr($remote, 0, 7) . ' (' . $copied . ' file diperbarui).';
        if (!$verWritten) $msg .= ' Peringatan: penanda versi lokal gagal ditulis, cek izin folder storage.';
        if ($fail > 0) $msg .= ' ' . $fail . ' file gagal ditulis.';
        $done(['ok' => true, 'msg' => $msg, 'files' => $copied, 'backup' => $bk, 'ver' => UPDATE_VER]);
    } catch (Throwable $ex) {
        $done([
            'ok' => false,
            'msg' => 'Update gagal (server).',
            'detail' => $cut($ex->getMessage(), 300),
            'ver' => UPDATE_VER,
        ]);
    }
}

$out(['ok' => false, 'msg' => 'Aksi tidak dikenal.', 'ver' => UPDATE_VER]);
