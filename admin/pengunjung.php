<?php declare(strict_types=1); Auth::requireRole(['administrator','editor']); $title='Data Pengunjung';
$today=date('Y-m-d'); $yesterday=date('Y-m-d',strtotime('-1 day')); $monthStart=date('Y-m-01'); $days=(int)($_GET['days']??30); if(!in_array($days,[7,14,30,90],true)) $days=30;
// Migrasi kolom status untuk database lama.
try { $db->query("SELECT status FROM visitors LIMIT 1"); } catch (Throwable) { try { $db->exec("ALTER TABLE visitors ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'manusia' AFTER os"); } catch (Throwable) {} }
// Koreksi status lama yang salah klasifikasi (mis. probe /575/feed yang tercatat manusia).
try {
  $sevRank=['manusia'=>0,'mencurigakan'=>1,'bot'=>2];
  $oldRows=$db->query("SELECT id,user_agent,page,status FROM visitors WHERE created_at > NOW() - INTERVAL 24 HOUR AND status <> 'bot' ORDER BY id DESC LIMIT 400")->fetchAll();
  $updStatus=$db->prepare("UPDATE visitors SET status=? WHERE id=?");
  foreach($oldRows as $ov){
    $live=Security::classifyVisitor($ov['user_agent']??'', $ov['page']??'');
    if(($sevRank[$live['status']]??0) > ($sevRank[$ov['status']]??0)) $updStatus->execute([$live['status'],$ov['id']]);
  }
} catch(Throwable){}
$since=date('Y-m-d',strtotime("-".($days-1)." days"));
$hasDaily=false; try{ $db->query("SELECT 1 FROM visitor_daily LIMIT 1"); $hasDaily=true; }catch(Throwable){}
$tot=(int)$db->query("SELECT COUNT(*) FROM visitors WHERE status<>'bot'")->fetchColumn();
$st=$db->prepare("SELECT COUNT(*) FROM visitors WHERE visit_date=? AND status<>'bot'"); $st->execute([$today]); $todayC=(int)$st->fetchColumn();
$st=$db->prepare("SELECT COUNT(DISTINCT ip) FROM visitors WHERE visit_date=? AND status<>'bot'"); $st->execute([$today]); $uniqToday=(int)$st->fetchColumn();
$st=$db->prepare("SELECT COUNT(*) FROM visitors WHERE visit_date=? AND status<>'bot'"); $st->execute([$yesterday]); $yestC=(int)$st->fetchColumn();
$st=$db->prepare("SELECT COUNT(*) FROM visitors WHERE visit_date>=? AND status<>'bot'"); $st->execute([$monthStart]); $monthC=(int)$st->fetchColumn();
$uniqTot=(int)$db->query("SELECT COUNT(DISTINCT ip) FROM visitors WHERE status<>'bot'")->fetchColumn();
if($hasDaily){
  $tot += (int)$db->query("SELECT COALESCE(SUM(pageviews),0) FROM visitor_daily")->fetchColumn();
  $st=$db->prepare("SELECT COALESCE(SUM(pageviews),0) FROM visitor_daily WHERE visit_date=?"); $st->execute([$yesterday]); $yestC += (int)$st->fetchColumn();
  $st=$db->prepare("SELECT COALESCE(SUM(pageviews),0) FROM visitor_daily WHERE visit_date>=?"); $st->execute([$monthStart]); $monthC += (int)$st->fetchColumn();
  $uniqTot += (int)$db->query("SELECT COALESCE(SUM(uniques),0) FROM visitor_daily")->fetchColumn();
}
$online=(int)$db->query("SELECT COUNT(DISTINCT ip) FROM visitors WHERE created_at >= (NOW() - INTERVAL 5 MINUTE)")->fetchColumn();
$bot24=(int)$db->query("SELECT COUNT(*) FROM visitors WHERE status='bot' AND created_at > NOW() - INTERVAL 24 HOUR")->fetchColumn();
$sus24=(int)$db->query("SELECT COUNT(*) FROM visitors WHERE status='mencurigakan' AND created_at > NOW() - INTERVAL 24 HOUR")->fetchColumn();

$map=[];
$st=$db->prepare("SELECT visit_date d, COUNT(*) c, COUNT(DISTINCT ip) u FROM visitors WHERE visit_date>=? AND status<>'bot' GROUP BY visit_date ORDER BY visit_date"); $st->execute([$since]); foreach($st->fetchAll() as $r){ $map[$r['d']]=['c'=>(int)$r['c'],'u'=>(int)$r['u']]; }
if($hasDaily){ $st=$db->prepare("SELECT visit_date d, pageviews c, uniques u FROM visitor_daily WHERE visit_date>=?"); $st->execute([$since]); foreach($st->fetchAll() as $r){ $d=$r['d']; if(!isset($map[$d])) $map[$d]=['c'=>(int)$r['c'],'u'=>(int)$r['u']]; else { $map[$d]['c']=max($map[$d]['c'],(int)$r['c']); $map[$d]['u']=max($map[$d]['u'],(int)$r['u']); } } }
$labels=[]; $vals=[]; $uvals=[];
for($i=$days-1;$i>=0;$i--){ $d=date('Y-m-d',strtotime("-$i days")); $labels[]=date('d/m',strtotime($d)); $vals[]=(int)($map[$d]['c']??0); $uvals[]=(int)($map[$d]['u']??0); }

$basePath=rtrim(parse_url(BASE_URL, PHP_URL_PATH) ?: '','/');
$wartaLike=$basePath.'/warta/%'; $wartaIdx=$basePath.'/warta'; $wartaIndeks=$basePath.'/warta/indeks';
$st=$db->prepare("SELECT page, COUNT(*) c FROM visitors WHERE visit_date>=? AND status<>'bot' AND page NOT LIKE ? AND page<>? AND page<>? GROUP BY page ORDER BY c DESC LIMIT 60"); $st->execute([$since,$wartaLike,$wartaIdx,$wartaIndeks]); $rawTopPages=$st->fetchAll();
// Hanya tampilkan halaman yang benar-benar ada (bukan probe/scanner 404 seperti /panel atau /575/feed).
$validStatic=['/','/visi-misi','/warta','/indeks-warta','/warta/indeks','/galeri','/media-unduh','/prestasi','/struktur-organisasi','/pusdiklat','/pengurus-pusdiklat','/pengelola-website','/agenda','/program-kerja','/kontak','/kirim-warta','/kirim-berita'];
$validWarta=[]; try{ foreach($db->query("SELECT slug FROM posts WHERE status='published' AND deleted_at IS NULL") as $r) $validWarta[(string)$r['slug']]=1; }catch(Throwable){}
$validPages=[]; try{ foreach($db->query("SELECT slug FROM pages WHERE status='published' AND deleted_at IS NULL") as $r) $validPages[(string)$r['slug']]=1; }catch(Throwable){}
$topPages=[];
foreach($rawTopPages as $r){
  $rel=(string)($r['page']??'/');
  if($basePath!=='' && str_starts_with($rel,$basePath)){ $rel=substr($rel,strlen($basePath)); if($rel==='') $rel='/'; }
  $rel='/'.trim((string)(parse_url($rel,PHP_URL_PATH)?:'/'),'/');
  $ok=in_array($rel,$validStatic,true);
  if(!$ok && preg_match('#^/warta/([^/]+)$#',$rel,$m)) $ok=isset($validWarta[$m[1]]);
  if(!$ok){ $slug=trim($rel,'/'); if($slug!=='' && !str_contains($slug,'/') && isset($validPages[$slug])) $ok=true; }
  if($ok){ $topPages[]=$r; if(count($topPages)>=10) break; }
}
$st=$db->prepare("SELECT v.page, COUNT(*) c, p.title FROM visitors v LEFT JOIN posts p ON p.slug COLLATE utf8mb4_unicode_ci = SUBSTRING_INDEX(SUBSTRING_INDEX(v.page,'?',1),'/',-1) COLLATE utf8mb4_unicode_ci WHERE v.visit_date>=? AND v.status<>'bot' AND v.page LIKE ? AND v.page<>? AND v.page<>? GROUP BY v.page, p.title ORDER BY c DESC LIMIT 10"); $st->execute([$since,$wartaLike,$wartaIdx,$wartaIndeks]); $topWarta=$st->fetchAll();
$st=$db->prepare("SELECT browser, COUNT(*) c FROM visitors WHERE visit_date>=? AND status<>'bot' GROUP BY browser ORDER BY c DESC LIMIT 8"); $st->execute([$since]); $browsers=$st->fetchAll();
$st=$db->prepare("SELECT device, COUNT(*) c FROM visitors WHERE visit_date>=? AND status<>'bot' GROUP BY device ORDER BY c DESC LIMIT 8"); $st->execute([$since]); $devices=$st->fetchAll();
$st=$db->prepare("SELECT os, COUNT(*) c FROM visitors WHERE visit_date>=? AND status<>'bot' GROUP BY os ORDER BY c DESC LIMIT 8"); $st->execute([$since]); $oses=$st->fetchAll();
$recent=$db->query("SELECT visit_date, ip, page, referrer, browser, os, device, user_agent, status, created_at FROM visitors ORDER BY id DESC LIMIT 25")->fetchAll();
$onlineList=$db->query("SELECT ip, page, MAX(user_agent) ua, browser, os, device, status, MAX(created_at) last_seen, COUNT(*) hits FROM visitors WHERE created_at >= (NOW() - INTERVAL 5 MINUTE) GROUP BY ip, page, browser, os, device, status ORDER BY last_seen DESC LIMIT 30")->fetchAll();
$statusMeta=['manusia'=>['Manusia','bg-emerald-100 text-emerald-700','fa-user'],'bot'=>['Bot','bg-slate-200 text-slate-700','fa-robot'],'mencurigakan'=>['Mencurigakan','bg-red-100 text-red-700','fa-triangle-exclamation']];

require ROOT.'/templates/admin/header.php'; ?>
<div class="flex flex-wrap items-center gap-2 mb-4">
  <h1 class="text-xl font-extrabold"><i class="fa fa-chart-line text-emerald-600 mr-1"></i>Data Pengunjung</h1>
  <span class="text-[11px] bg-emerald-100 text-emerald-700 px-2.5 py-0.5 rounded-full font-bold"><span class="inline-block w-2 h-2 rounded-full bg-emerald-500 mr-1 animate-pulse"></span><?= $online ?> online</span>
  <span class="text-[11px] text-slate-400">Detail mentah disimpan 24 jam, rekap harian tetap tersimpan.</span>
  <div class="ml-auto flex gap-1"><?php foreach([7,14,30,90] as $d): ?><a href="<?= Helper::url('admin/pengunjung?days='.$d) ?>" class="px-3 py-1.5 rounded-lg text-xs font-bold border <?= $days===$d?'bg-emerald-600 text-white border-emerald-600':'bg-white text-slate-600 hover:bg-slate-50' ?>"><?= $d ?> hari</a><?php endforeach; ?></div>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
<?php $cards=[
  ['Hari Ini',$todayC,'fa-calendar-day','from-emerald-500 to-teal-600'],
  ['Kemarin',$yestC,'fa-clock-rotate-left','from-sky-500 to-indigo-600'],
  ['Bulan Ini',$monthC,'fa-calendar-days','from-violet-500 to-purple-600'],
  ['Total Kunjungan',$tot,'fa-chart-column','from-amber-500 to-orange-600'],
  ['Unik Hari Ini',$uniqToday,'fa-user-clock','from-rose-500 to-pink-600'],
  ['Total Unik',$uniqTot,'fa-users','from-slate-600 to-slate-800'],
  ['Bot 24 Jam',$bot24,'fa-robot','from-slate-500 to-slate-700'],
  ['Mencurigakan 24 Jam',$sus24,'fa-triangle-exclamation','from-red-500 to-rose-600'],
]; foreach($cards as $c): ?>
<div class="rounded-2xl p-4 text-white bg-gradient-to-br <?= $c[3] ?> shadow-sm">
  <div class="flex items-center justify-between"><i class="fa <?= $c[2] ?> text-white/70"></i></div>
  <p class="text-2xl font-extrabold mt-2"><?= number_format($c[1],0,',','.') ?></p>
  <p class="text-xs text-white/85 font-semibold mt-0.5"><?= $c[0] ?></p>
</div>
<?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl border p-4 mb-4">
  <div class="flex items-center justify-between mb-3"><h2 class="font-extrabold text-sm"><i class="fa fa-chart-area text-emerald-600 mr-1"></i>Kunjungan <?= $days ?> Hari Terakhir</h2><span class="text-xs text-slate-400">Pageview & pengunjung unik</span></div>
  <div class="h-72"><canvas id="visChart"></canvas></div>
</div>

<div class="grid lg:grid-cols-2 gap-4 mb-4">
  <div class="bg-white rounded-2xl border overflow-hidden">
    <div class="px-4 py-3 font-bold border-b text-sm"><i class="fa fa-fire text-orange-500 mr-1"></i>Halaman Terpopuler</div>
    <div class="divide-y"><?php if(!$topPages): ?><p class="p-4 text-sm text-slate-500">Belum ada data.</p><?php endif; foreach($topPages as $i=>$p): $pct=$tot>0?round($p['c']/max(1,array_sum(array_column($topPages,'c')))*100):0; ?>
      <div class="px-4 py-2.5 flex items-center gap-3 text-sm"><span class="w-6 h-6 rounded-full bg-slate-100 text-slate-600 grid place-items-center text-xs font-bold shrink-0"><?= $i+1 ?></span><span class="min-w-0 flex-1 truncate font-medium"><?= Helper::e($p['page']?:'/') ?></span><span class="text-xs font-bold text-slate-500 shrink-0"><?= number_format((int)$p['c'],0,',','.') ?></span></div>
    <?php endforeach; ?></div>
  </div>
  <div class="bg-white rounded-2xl border overflow-hidden">
    <div class="px-4 py-3 font-bold border-b text-sm"><i class="fa fa-globe text-sky-500 mr-1"></i>Browser</div>
    <div class="p-4 flex items-center justify-center min-h-[260px]">
      <?php if(!$browsers): ?><p class="text-sm text-slate-500">Belum ada data.</p>
      <?php else: ?><div class="w-full max-w-[340px] mx-auto"><canvas id="browserChart"></canvas></div><?php endif; ?>
    </div>
  </div>
  <div class="bg-white rounded-2xl border overflow-hidden">
    <div class="px-4 py-3 font-bold border-b text-sm"><i class="fa fa-newspaper text-emerald-600 mr-1"></i>Warta Terpopuler</div>
    <div class="divide-y"><?php if(!$topWarta): ?><p class="p-4 text-sm text-slate-500">Belum ada data warta.</p><?php endif; foreach($topWarta as $i=>$w): $wTitle=$w['title']?:basename($w['page']); ?>
      <div class="px-4 py-2.5 flex items-center gap-3 text-sm"><span class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 grid place-items-center text-xs font-bold shrink-0"><?= $i+1 ?></span><span class="min-w-0 flex-1"><span class="block truncate font-medium"><?= Helper::e($wTitle) ?></span><span class="block text-[11px] text-slate-400 truncate"><?= Helper::e($w['page']) ?></span></span><span class="text-xs font-bold text-slate-500 shrink-0"><?= number_format((int)$w['c'],0,',','.') ?></span></div>
    <?php endforeach; ?></div>
  </div>
  <div class="bg-white rounded-2xl border overflow-hidden">
    <div class="px-4 py-3 font-bold border-b text-sm"><i class="fa fa-mobile-screen text-violet-500 mr-1"></i>Perangkat &amp; OS</div>
    <div class="p-4 grid sm:grid-cols-2 gap-4 items-start">
      <div class="min-w-0">
        <p class="text-xs font-bold text-slate-400 uppercase mb-2 text-center">Perangkat</p>
        <?php if(!$devices): ?><p class="text-sm text-slate-500 text-center py-8">Belum ada data.</p>
        <?php else: ?><div class="w-full max-w-[220px] mx-auto"><canvas id="deviceChart"></canvas></div><?php endif; ?>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-bold text-slate-400 uppercase mb-2 text-center">OS</p>
        <?php if(!$oses): ?><p class="text-sm text-slate-500 text-center py-8">Belum ada data.</p>
        <?php else: ?><div class="w-full max-w-[220px] mx-auto"><canvas id="osChart"></canvas></div><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="bg-white rounded-2xl border overflow-hidden mb-4">
  <div class="px-4 py-3 font-bold border-b text-sm flex items-center gap-2"><i class="fa fa-signal text-emerald-500"></i>Pengunjung Online <span class="text-[11px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-bold"><span class="inline-block w-2 h-2 rounded-full bg-emerald-500 mr-1 animate-pulse"></span><?= (int)$online ?> aktif</span><span class="text-xs font-normal text-slate-400">(5 menit terakhir)</span></div>
  <div class="max-h-[420px] overflow-y-auto overflow-x-hidden"><table class="w-full text-sm table-fixed">
    <thead><tr class="text-left text-slate-500 text-xs uppercase bg-slate-50"><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50 w-[36px] text-center whitespace-nowrap">No</th><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50 w-[84px] whitespace-nowrap" title="Terakhir Aktif">Aktif</th><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50 hidden sm:table-cell w-[112px] whitespace-nowrap">IP</th><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50 w-[100px] whitespace-nowrap">Status</th><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50">Halaman</th><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50 w-[72px] text-center whitespace-nowrap">Rincian</th></tr></thead>
    <tbody>
    <?php if(!$onlineList): ?><tr><td colspan="6" class="p-8 text-center text-slate-500">Tidak ada pengunjung online saat ini.</td></tr><?php endif; ?>
    <?php foreach($onlineList as $i=>$o): $oi=Security::classifyVisitor($o['ua']??'', $o['page']??''); $os_=$o['status']??'manusia'; $osr=($sevRank[$os_]??0)>($sevRank[$oi['status']]??0)?$os_:$oi['status']; $om=$statusMeta[$osr]??$statusMeta['manusia']; $oLabel=$osr===$oi['status']?$oi['label']:$om[0]; $oReasons=$oi['reasons']; if(!$oReasons){ if($osr==='mencurigakan') $oReasons[]='Ditandai mencurigakan oleh sistem.'; elseif($osr==='bot') $oReasons[]='Terdeteksi sebagai bot.'; } ?>
    <tr class="border-t hover:bg-slate-50">
      <td class="px-2 py-3 text-xs text-center font-bold text-slate-400"><?= $i+1 ?></td>
      <td class="px-2 py-3 text-xs whitespace-nowrap"><?= Helper::e(date('H:i:s',strtotime($o['last_seen']))) ?></td>
      <td class="px-2 py-3 text-xs font-mono break-all hidden sm:table-cell"><?= Helper::e($o['ip']??'-') ?></td>
      <td class="px-2 py-3"><span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full <?= $om[1] ?>"><?= Helper::e($oLabel) ?></span></td>
      <td class="px-2 py-3 text-xs break-all" title="<?= Helper::e($o['page']??'') ?>"><?= Helper::e($o['page']?:'/') ?></td>
      <td class="px-2 py-3 text-center"><button type="button" class="btnRowMore w-7 h-7 grid place-items-center rounded-lg border bg-white text-slate-700 hover:bg-slate-50 font-bold leading-none" data-more="online-<?= $i ?>" aria-expanded="false" title="Buka rincian">+</button></td>
    </tr>
    <tr id="online-<?= $i ?>" class="hidden border-t bg-slate-50">
      <td colspan="6" class="p-3">
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2 text-xs">
          <div><span class="font-bold text-slate-500">IP:</span> <span class="font-mono break-all"><?= Helper::e($o['ip']??'-') ?></span></div>
          <div><span class="font-bold text-slate-500">Perangkat:</span> <?= Helper::e($o['device']?:'-') ?></div>
          <div><span class="font-bold text-slate-500">Browser:</span> <?= Helper::e($o['browser']?:'-') ?></div>
          <div><span class="font-bold text-slate-500">OS:</span> <?= Helper::e($o['os']?:'-') ?></div>
          <div><span class="font-bold text-slate-500">Hits:</span> <?= (int)$o['hits'] ?></div>
          <div class="sm:col-span-2 lg:col-span-3"><span class="font-bold text-slate-500">Halaman:</span> <span class="break-all"><?= Helper::e($o['page']?:'/') ?></span></div>
          <div class="sm:col-span-2 lg:col-span-3"><span class="font-bold text-slate-500">User-Agent:</span> <span class="break-all text-slate-600"><?= Helper::e($o['ua']?:'-') ?></span></div>
          <div class="sm:col-span-2 lg:col-span-3"><span class="font-bold text-slate-500">Indikasi:</span> <?= $oReasons ? Helper::e(implode('; ', $oReasons)) : '<span class="text-emerald-700">Tidak ada indikasi mencurigakan.</span>' ?></div>
        </div>
      </td>
    </tr><?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<div class="bg-white rounded-2xl border overflow-hidden">
  <div class="px-4 py-3 font-bold border-b text-sm flex items-center gap-2"><i class="fa fa-list text-slate-500"></i>Pengunjung Terbaru <span class="text-xs font-normal text-slate-400">(25 terakhir)</span></div>
  <div class="max-h-[520px] overflow-y-auto overflow-x-hidden"><table class="w-full text-sm table-fixed">
    <thead><tr class="text-left text-slate-500 text-xs uppercase bg-slate-50"><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50 w-[36px] text-center whitespace-nowrap">No</th><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50 w-[84px] whitespace-nowrap">Waktu</th><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50 hidden sm:table-cell w-[112px] whitespace-nowrap">IP</th><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50 w-[100px] whitespace-nowrap">Status</th><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50">Halaman</th><th class="px-2 py-3 sticky top-0 z-10 bg-slate-50 w-[72px] text-center whitespace-nowrap">Rincian</th></tr></thead>
    <tbody>
    <?php if(!$recent): ?><tr><td colspan="6" class="p-8 text-center text-slate-500">Belum ada data pengunjung.</td></tr><?php endif; ?>
    <?php foreach($recent as $i=>$r): $ri=Security::classifyVisitor($r['user_agent']??'', $r['page']??''); $rStored=$r['status']??'manusia'; $rs=($sevRank[$rStored]??0)>($sevRank[$ri['status']]??0)?$rStored:$ri['status']; $rm=$statusMeta[$rs]??$statusMeta['manusia']; $rLabel=$rs===$ri['status']?$ri['label']:$rm[0]; $rReasons=$ri['reasons']; if(!$rReasons){ if($rs==='mencurigakan') $rReasons[]='Ditandai mencurigakan oleh sistem.'; elseif($rs==='bot') $rReasons[]='Terdeteksi sebagai bot.'; } $rowBg=$rs==='mencurigakan'?'bg-red-50':($rs==='bot'?'bg-slate-50':'bg-white'); ?>
    <tr class="border-t <?= $rowBg ?> hover:bg-slate-100">
      <td class="px-2 py-3 text-xs text-center font-bold text-slate-400"><?= $i+1 ?></td>
      <td class="px-2 py-3 text-xs whitespace-nowrap"><?= Helper::e(date('d/m H:i',strtotime($r['created_at']))) ?></td>
      <td class="px-2 py-3 text-xs font-mono break-all hidden sm:table-cell"><?= Helper::e($r['ip']??'-') ?></td>
      <td class="px-2 py-3"><span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full <?= $rm[1] ?>"><?= Helper::e($rLabel) ?></span></td>
      <td class="px-2 py-3 text-xs break-all" title="<?= Helper::e($r['page']??'') ?>"><?= Helper::e($r['page']?:'/') ?></td>
      <td class="px-2 py-3 text-center"><button type="button" class="btnRowMore w-7 h-7 grid place-items-center rounded-lg border bg-white text-slate-700 hover:bg-slate-50 font-bold leading-none" data-more="recent-<?= $i ?>" aria-expanded="false" title="Buka rincian">+</button></td>
    </tr>
    <tr id="recent-<?= $i ?>" class="hidden border-t bg-slate-50">
      <td colspan="6" class="p-3">
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2 text-xs">
          <div><span class="font-bold text-slate-500">Waktu:</span> <?= Helper::e(date('d-m-Y H:i:s',strtotime($r['created_at']))) ?></div>
          <div><span class="font-bold text-slate-500">IP:</span> <span class="font-mono break-all"><?= Helper::e($r['ip']??'-') ?></span></div>
          <div><span class="font-bold text-slate-500">Perangkat:</span> <?= Helper::e($r['device']?:'-') ?></div>
          <div><span class="font-bold text-slate-500">Browser:</span> <?= Helper::e($r['browser']?:'-') ?></div>
          <div><span class="font-bold text-slate-500">OS:</span> <?= Helper::e($r['os']?:'-') ?></div>
          <div><span class="font-bold text-slate-500">Status:</span> <?= Helper::e($rLabel) ?></div>
          <div class="sm:col-span-2 lg:col-span-3"><span class="font-bold text-slate-500">Halaman:</span> <span class="break-all"><?= Helper::e($r['page']?:'/') ?></span></div>
          <div class="sm:col-span-2 lg:col-span-3"><span class="font-bold text-slate-500">Referrer:</span> <span class="break-all text-slate-600"><?= Helper::e($r['referrer']?:'-') ?></span></div>
          <div class="sm:col-span-2 lg:col-span-3"><span class="font-bold text-slate-500">User-Agent:</span> <span class="break-all text-slate-600"><?= Helper::e($r['user_agent']?:'-') ?></span></div>
          <div class="sm:col-span-2 lg:col-span-3"><span class="font-bold text-slate-500">Indikasi:</span> <?= $rReasons ? Helper::e(implode('; ', $rReasons)) : '<span class="text-emerald-700">Tidak ada indikasi mencurigakan.</span>' ?></div>
        </div>
      </td>
    </tr><?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(()=>{
  const ctx=document.getElementById('visChart');
  if(ctx) new Chart(ctx,{type:'line',data:{labels:<?= json_encode($labels) ?>,datasets:[
    {label:'Pageview',data:<?= json_encode($vals) ?>,borderColor:'#059669',backgroundColor:'rgba(5,150,105,.12)',fill:true,tension:.35,borderWidth:2,pointRadius:2},
    {label:'Pengunjung Unik',data:<?= json_encode($uvals) ?>,borderColor:'#6366f1',backgroundColor:'rgba(99,102,241,.08)',fill:true,tension:.35,borderWidth:2,pointRadius:2}
  ]},options:{responsive:true,maintainAspectRatio:false,interaction:{mode:'index',intersect:false},plugins:{legend:{position:'bottom'}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});

  const palette=['#10b981','#6366f1','#f59e0b','#06b6d4','#f43f5e','#8b5cf6','#84cc16','#fb7185','#14b8a6','#f97316'];
  function pie(id, labels, values){
    const el=document.getElementById(id); if(!el||!values.length) return;
    const total=values.reduce((a,b)=>a+b,0)||1;
    new Chart(el,{type:'doughnut',data:{labels,datasets:[{data:values,backgroundColor:labels.map((_,i)=>palette[i%palette.length]),borderColor:'#ffffff',borderWidth:3,borderRadius:6,spacing:2,hoverOffset:8}]},options:{responsive:true,maintainAspectRatio:true,cutout:'64%',plugins:{legend:{position:'bottom',labels:{usePointStyle:true,pointStyle:'circle',boxWidth:8,boxHeight:8,padding:12,font:{size:11,weight:'600'},color:'#475569'}},tooltip:{backgroundColor:'#0f172a',padding:10,cornerRadius:8,callbacks:{label:(c)=>{const v=c.parsed||0; const p=Math.round(v/total*100); return ' '+c.label+': '+v.toLocaleString('id-ID')+' ('+p+'%)';}}}}}});
  }
  pie('browserChart', <?= json_encode(array_map(fn($r)=>(string)($r['browser']?:'Lainnya'), $browsers), JSON_UNESCAPED_UNICODE) ?>, <?= json_encode(array_map(fn($r)=>(int)$r['c'], $browsers)) ?>);
  pie('deviceChart', <?= json_encode(array_map(fn($r)=>(string)($r['device']?:'Lainnya'), $devices), JSON_UNESCAPED_UNICODE) ?>, <?= json_encode(array_map(fn($r)=>(int)$r['c'], $devices)) ?>);
  pie('osChart', <?= json_encode(array_map(fn($r)=>(string)($r['os']?:'Lainnya'), $oses), JSON_UNESCAPED_UNICODE) ?>, <?= json_encode(array_map(fn($r)=>(int)$r['c'], $oses)) ?>);
})();
</script>
<script>
(()=>{
  document.querySelectorAll('.btnRowMore').forEach(btn=>{
    btn.addEventListener('click',()=>{
      const row=document.getElementById(btn.dataset.more||'');
      if(!row) return;
      row.classList.toggle('hidden');
      const open=!row.classList.contains('hidden');
      btn.textContent=open?'−':'+';
      btn.setAttribute('aria-expanded', open?'true':'false');
      btn.title=open?'Tutup rincian':'Buka rincian';
    });
  });
})();
</script>
<?php require ROOT.'/templates/admin/footer.php'; ?>
