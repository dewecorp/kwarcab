<?php declare(strict_types=1); Auth::requireRole(['administrator']);
header('Content-Type: application/json');
$out = function(array $d){ echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; };
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $out(['ok'=>false,'msg'=>'Metode tidak valid.']);
if (!Security::verifyCsrf($_POST['csrf'] ?? null)) $out(['ok'=>false,'msg'=>'CSRF tidak valid.']);
$action = $_POST['sub'] ?? 'status';
$canFn = function(string $fn): bool { $d=array_map('trim',explode(',',(string)ini_get('disable_functions'))); return function_exists($fn) && !in_array($fn,$d,true); };
$hasProc = $canFn('proc_open') && $canFn('proc_terminate') && $canFn('proc_get_status') && $canFn('proc_close');
$repo = 'dewecorp/kwarcab';
$branchDefault = 'master';
$gitCfg = @file_get_contents(ROOT.'/.git/config');
if (is_string($gitCfg) && preg_match('/\[remote "origin"\][^\[]*?url\s*=\s*(.+)/mi', $gitCfg, $m)) {
  $u = trim($m[1]);
  if (preg_match('~github\.com[:/]+([^/]+)/([^/.]+?)(?:\.git)?$~i', $u, $rm)) $repo = $rm[1].'/'.$rm[2];
}
$gitHead = function(): string {
  $h = @file_get_contents(ROOT.'/.git/HEAD');
  if (is_string($h)) {
    $h = trim($h);
    if (str_starts_with($h, 'ref: ')) {
      $ref = trim(substr($h,5));
      $c = @file_get_contents(ROOT.'/.git/'.$ref); if (is_string($c) && preg_match('/^[0-9a-f]{40}$/', trim($c))) return trim($c);
      $p = @file_get_contents(ROOT.'/.git/packed-refs');
      if (is_string($p) && preg_match('/^([0-9a-f]{40}) '.preg_quote($ref,'/').'\s*$/m', $p, $pm)) return $pm[1];
    } elseif (preg_match('/^[0-9a-f]{40}$/', $h)) return $h;
  }
  $dv = @file_get_contents(ROOT.'/storage/deploy-version.txt');
  if (is_string($dv) && preg_match('/^[0-9a-f]{40}$/', trim($dv))) return trim($dv);
  return '';
};
$gitBranch = function() use ($branchDefault): string {
  $h = @file_get_contents(ROOT.'/.git/HEAD'); if (!is_string($h)) return $branchDefault;
  $h=trim($h); return str_starts_with($h,'ref: refs/heads/') ? substr($h,16) : $branchDefault;
};
$httpGet = function(string $url, bool $json=false) use ($canFn) {
  $hdr = "User-Agent: Kwarcab-Updater\r\nAccept: application/vnd.github+json\r\n";
  $body = false; $code = 0;
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_TIMEOUT=>30,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_HTTPHEADER=>['User-Agent: Kwarcab-Updater','Accept: application/vnd.github+json'],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
    $body = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  }
  if ($body === false || $body === null) {
    $ctx = stream_context_create(['http'=>['method'=>'GET','header'=>$hdr,'timeout'=>30,'ignore_errors'=>true],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
    $body = @file_get_contents($url, false, $ctx);
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $hm)) $code=(int)$hm[1];
  }
  if ($body === false) return ['ok'=>false,'code'=>$code,'body'=>'','json'=>null];
  $ok = $code>=200 && $code<300;
  $jd = $json ? json_decode((string)$body, true) : null;
  if ($json) $ok = $ok && is_array($jd);
  return ['ok'=>$ok,'code'=>$code,'body'=>(string)$body,'json'=>$jd];
};
$run = function(string $cmd, int $timeout = 60) use ($hasProc): array {
  if (!$hasProc) return ['code'=>127,'out'=>'','err'=>'proc_open tidak tersedia'];
  $des = [1=>['pipe','w'],2=>['pipe','w']];
  $p = @proc_open($cmd, $des, $pipes, ROOT);
  if (!is_resource($p)) return ['code'=>1,'out'=>'','err'=>'gagal jalan'];
  stream_set_blocking($pipes[1], false); stream_set_blocking($pipes[2], false);
  $o=''; $e=''; $t=time();
  while (true) {
    $s=proc_get_status($p);
    $o.=stream_get_contents($pipes[1]); $e.=stream_get_contents($pipes[2]);
    if (!$s['running']) { $code=(int)$s['exitcode']; break; }
    if (time()-$t>$timeout) { proc_terminate($p); $code=124; break; }
    usleep(200000);
  }
  fclose($pipes[1]); fclose($pipes[2]); proc_close($p);
  return ['code'=>$code??1,'out'=>trim($o),'err'=>trim($e)];
};
$git = 'git -C '.escapeshellarg(ROOT).' -c safe.directory='.escapeshellarg(ROOT);

if ($action==='status') {
  $lock = is_file(ROOT.'/storage/update.lock');
  if ($hasProc) {
    $b=$run($git.' rev-parse --abbrev-ref HEAD 2>&1',10); $branch=trim($b['out']);
    $c=$run($git.' rev-parse --short HEAD 2>&1',10);
    $r=$run($git.' status --porcelain=v1 --untracked-files=no 2>&1',15);
    $out(['ok'=>true,'lock'=>$lock,'branch'=>$branch!==''?$branch:'-','commit'=>trim($c['out'])!==''?trim($c['out']):'-','dirty'=>trim($r['out'])!=='','dirtyList'=>trim($r['out'])]);
  }
  $branch = $gitBranch();
  $commit = $gitHead();
  $out(['ok'=>true,'lock'=>$lock,'branch'=>$branch!==''?$branch:'-','commit'=>$commit!==''?substr($commit,0,7):'-','dirty'=>false,'dirtyList'=>'']);
}

if ($action==='check') {
  $branch = $gitBranch();
  $local = $gitHead();
  $remote = '';
  if ($hasProc) {
    $f=$run($git.' fetch origin --prune 2>&1',60);
    if ($f['code']===0) {
      $b=$run($git.' rev-parse --abbrev-ref HEAD 2>&1',10); $br=trim(preg_replace('/[^A-Za-z0-9_.\/-]/','',explode("\n",$b['out'])[0]??$branch)) ?: $branch;
      $branch = $br;
      $l=$run($git.' rev-parse HEAD 2>&1',10); $rm=$run($git.' rev-parse origin/'.escapeshellarg($branch).' 2>&1',10);
      $local=trim(explode("\n",$l['out'])[0]??$local); $remote=trim(explode("\n",$rm['out'])[0]??'');
    }
  }
  if ($remote === '') {
    $api = $httpGet('https://api.github.com/repos/'.$repo.'/commits/'.rawurlencode($branch), true);
    if (!$api['ok']) $out(['ok'=>false,'msg'=>'Gagal cek versi terbaru. Cek koneksi hosting ke GitHub.','detail'=>mb_substr((string)$api['body'],0,300)]);
    $remote = (string)($api['json']['sha'] ?? '');
  }
  if ($local===''||$remote==='') $out(['ok'=>false,'msg'=>'Tidak bisa baca versi.']);
  if ($local===$remote) $out(['ok'=>true,'uptodate'=>true,'msg'=>'Sudah versi terbaru.','local'=>$local,'remote'=>$remote]);
  $behind = 0;
  if ($hasProc) { $n=$run($git.' rev-list --count HEAD..origin/'.escapeshellarg($branch).' 2>&1',15); $behind=max(0,(int)trim($n['out'])); }
  $out(['ok'=>true,'uptodate'=>false,'behind'=>$behind,'local'=>$local,'remote'=>$remote]);
}

if ($action==='apply') {
  $lockF=ROOT.'/storage/update.lock';
  if (!is_dir(ROOT.'/storage')) @mkdir(ROOT.'/storage',0755,true);
  $lf=@fopen($lockF,'c+');
  if (!$lf || !flock($lf,LOCK_EX|LOCK_NB)) { if($lf){@fclose($lf);} $out(['ok'=>false,'msg'=>'Update sedang berjalan. Tunggu selesai.']); }
  $done=function(array $d) use (&$lf,$lockF,$out){ @flock($lf,LOCK_UN); @fclose($lf); @unlink($lockF); $out($d); };
  try {
    $branch = $gitBranch();
    $bk='pre-update-'.date('Ymd-His');
    $bdir=ROOT.'/database/backups';
    if (is_dir($bdir) && isset($db)) {
      $tables=[]; try { $tables=$db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable) {}
      if ($tables) {
        $sql="-- backup otomatis sebelum update $bk\n";
        foreach ($tables as $tb) {
          if (!preg_match('/^[A-Za-z0-9_]+$/',(string)$tb)) continue;
          $cr=$db->query("SHOW CREATE TABLE `$tb`")->fetch(); $sql.="DROP TABLE IF EXISTS `$tb`;\n".($cr['Create Table']??'').";\n";
          $cnt=(int)$db->query("SELECT COUNT(*) FROM `$tb`")->fetchColumn();
          if ($cnt>0 && $cnt<=20000) { foreach ($db->query("SELECT * FROM `$tb`") as $row) { $vs=array_map(fn($v)=>$v===null?'NULL':$db->quote((string)$v),$row); $sql.="INSERT INTO `$tb` VALUES(".implode(',',$vs).");\n"; } }
        }
        @file_put_contents($bdir.'/'.$bk.'.sql',$sql);
      }
    }

    if ($hasProc) {
      $b=$run($git.' rev-parse --abbrev-ref HEAD 2>&1',10); $branch=trim(preg_replace('/[^A-Za-z0-9_.\/-]/','',explode("\n",$b['out'])[0]??$branch)) ?: $branch;
      if (!in_array($branch,['main','master'],true)) $done(['ok'=>false,'msg'=>'Cabang tidak didukung ('.$branch.').']);
      $r=$run($git.' status --porcelain=v1 --untracked-files=no 2>&1',15);
      if (trim($r['out'])!=='') $done(['ok'=>false,'msg'=>'Ada perubahan lokal belum tersimpan. Batalkan dulu via akses server.','detail'=>mb_substr($r['out'],0,400)]);
      $f=$run($git.' fetch origin --prune 2>&1',90);
      if ($f['code']!==0) $done(['ok'=>false,'msg'=>'Gagal ambil data terbaru.','detail'=>mb_substr($f['out'].' '.$f['err'],0,400)]);
      $diff=$run($git.' diff --name-only HEAD..origin/'.escapeshellarg($branch).' 2>&1',20);
      $files=array_values(array_filter(array_map('trim',explode("\n",$diff['out']??''))));
      $guard=['.env','.env.','config/database.php','config/constants.php','assets/uploads/','database/backups/','database/backups','storage/','storage'];
      foreach ($files as $fl) { foreach ($guard as $g) { if ($fl===$g||str_starts_with($fl,rtrim($g,'/').'/')) $done(['ok'=>false,'msg'=>'Update menyentuh file sensitif ('.$g.'). Batal demi keamanan, data hosting aman.']); } }
      $m=$run($git.' merge --ff-only origin/'.escapeshellarg($branch).' 2>&1',120);
      if ($m['code']!==0) $done(['ok'=>false,'msg'=>'Gagal terapkan update (bukan fast-forward).','detail'=>mb_substr($m['out'].' '.$m['err'],0,500)]);
      $nc=$run($git.' rev-parse --short HEAD 2>&1',10);
      if (isset($db)) { try { Auth::log($db,'update','sistem','Update sistem ke '.trim($nc['out']).($bk?', backup '.$bk:'')); } catch(Throwable){} }
      $done(['ok'=>true,'msg'=>'Update berhasil ke '.trim($nc['out']).'.','backup'=>$bk]);
    }

    $api = $httpGet('https://api.github.com/repos/'.$repo.'/commits/'.rawurlencode($branch), true);
    if (!$api['ok']) $done(['ok'=>false,'msg'=>'Gagal ambil info versi dari GitHub.','detail'=>mb_substr((string)$api['body'],0,300)]);
    $remote = (string)($api['json']['sha'] ?? '');
    $local = $gitHead();
    if ($remote!=='' && $local!=='' && $remote===$local) $done(['ok'=>true,'msg'=>'Sudah versi terbaru.','backup'=>$bk]);
    $zipUrl = 'https://codeload.github.com/'.$repo.'/zip/refs/heads/'.rawurlencode($branch);
    $tmpZip = ROOT.'/storage/update-'.bin2hex(random_bytes(4)).'.zip';
    $tmpDir = ROOT.'/storage/update-'.bin2hex(random_bytes(4));
    $dlOk = false;
    if (function_exists('curl_init')) {
      $fp = @fopen($tmpZip,'wb');
      if ($fp) {
        $ch=curl_init($zipUrl);
        curl_setopt_array($ch,[CURLOPT_FILE=>$fp,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_TIMEOUT=>120,CURLOPT_CONNECTTIMEOUT=>15,CURLOPT_HTTPHEADER=>['User-Agent: Kwarcab-Updater'],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $dlOk = curl_exec($ch)!==false && (int)curl_getinfo($ch,CURLINFO_HTTP_CODE)>=200 && (int)curl_getinfo($ch,CURLINFO_HTTP_CODE)<300;
        curl_close($ch); fclose($fp);
      }
    }
    if (!$dlOk) {
      $ctx = stream_context_create(['http'=>['method'=>'GET','header'=>"User-Agent: Kwarcab-Updater\r\n",'timeout'=>120,'ignore_errors'=>true],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
      $bin = @file_get_contents($zipUrl, false, $ctx);
      $code=0; if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $hm)) $code=(int)$hm[1];
      $dlOk = is_string($bin) && $bin!=='' && $code>=200 && $code<300 && @file_put_contents($tmpZip,$bin)!==false;
    }
    if (!$dlOk || !is_file($tmpZip)) { @unlink($tmpZip); $done(['ok'=>false,'msg'=>'Gagal download update dari GitHub.']); }
    if (!class_exists('ZipArchive')) { @unlink($tmpZip); $done(['ok'=>false,'msg'=>'ZipArchive tidak tersedia di hosting.']); }
    $zip = new ZipArchive();
    if ($zip->open($tmpZip)!==true) { @unlink($tmpZip); $done(['ok'=>false,'msg'=>'Gagal membuka paket update.']); }
    @mkdir($tmpDir,0755,true);
    $zip->extractTo($tmpDir); $zip->close(); @unlink($tmpZip);
    $top = glob($tmpDir.'/*', GLOB_ONLYDIR); $src = $top[0] ?? '';
    if ($src==='' || !is_dir($src)) { $done(['ok'=>false,'msg'=>'Paket update tidak valid.']); }
    $guard=['.env','.env.','config/database.php','config/constants.php','assets/uploads','database/backups','storage'];
    $isGuard = function(string $rel) use ($guard): bool {
      $rel = ltrim(str_replace('\\','/',$rel),'/');
      foreach ($guard as $g) { $g=rtrim(str_replace('\\','/',$g),'/'); if ($rel===$g || str_starts_with($rel,$g.'/')) return true; }
      return false;
    };
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $f) {
      $rel = substr($f->getPathname(), strlen($src)+1);
      $rel = str_replace('\\','/',$rel);
      if ($isGuard($rel)) continue;
      $dst = ROOT.'/'.$rel;
      if ($f->isDir()) { if (!is_dir($dst)) @mkdir($dst,0755,true); continue; }
      $dir = dirname($dst); if (!is_dir($dir)) @mkdir($dir,0755,true);
      @copy($f->getPathname(), $dst);
    }
    $rit = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmpDir, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($rit as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
    @rmdir($tmpDir);
    if ($remote!=='') @file_put_contents(ROOT.'/storage/deploy-version.txt', $remote);
    if (isset($db)) { try { Auth::log($db,'update','sistem','Update sistem ke '.substr($remote,0,7).($bk?', backup '.$bk:'')); } catch(Throwable){} }
    $done(['ok'=>true,'msg'=>'Update berhasil ke '.substr($remote,0,7).'.','backup'=>$bk]);
  } catch (Throwable $ex) { $done(['ok'=>false,'msg'=>'Update gagal (server).','detail'=>mb_substr($ex->getMessage(),0,300)]); }
}
$out(['ok'=>false,'msg'=>'Aksi tidak dikenal.']);