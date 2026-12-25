<?php
Helper::pruneOldAgenda($db);
$monthStart = date('Y-m-01');
$agStmt = $db->prepare("SELECT * FROM agenda WHERE status='published' AND event_date >= ? ORDER BY event_date ASC LIMIT 100");
$agStmt->execute([$monthStart]);
$all = $agStmt->fetchAll();
$today = date('Y-m-d');
$endOf = fn($x) => ($x['end_date']??'')!=='' ? $x['end_date'] : ($x['event_date']??'');
$up = array_values(array_filter($all, fn($x) => $endOf($x) >= $today));
$monthFull = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
$monthShort = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
$byMonth = [];
foreach ($all as $x) { $k = substr($x['event_date'], 0, 7); $byMonth[$k][] = $x; }
ksort($byMonth);
$next = $up[0] ?? null;
$monthCount = 0; foreach ($all as $x) if (substr($x['event_date'], 0, 7) === date('Y-m')) $monthCount++;
$agTitle=Database::setting('agenda_title','Agenda Kegiatan'); $agDesc=Database::setting('agenda_desc','Semua kegiatan terkurasi rapi. Jangan lewatkan momen penting.');
$metaTitle = $agTitle.' - '.Database::setting('school_name', 'Kwarcab Jepara');
require ROOT . '/templates/frontend/header.php'; ?>
<div class="w-full px-4 md:px-8 py-10">
<?php
$heroBadge='<i class="fa fa-calendar-days"></i>Jadwal Kegiatan';
$heroTitle=$agTitle;
$heroDesc=$agDesc;
$heroCrumb='<a href="'.Helper::url().'" class="hover:text-white">Beranda</a> / Agenda';
$heroTheme='theme';
$heroStats=[
  ['icon'=>'fa-hourglass-half','label'=>count($up).' mendatang','solid'=>false],
  ['icon'=>'fa-calendar-check','label'=>$monthCount.' bulan ini','solid'=>false],
  ['icon'=>'fa-list','label'=>count($all).' total','solid'=>true],
];
require ROOT.'/templates/frontend/page-hero.php';
?>
<?php if ($next): $nxd = $next['event_date']; $ndd = (int)floor((strtotime($nxd) - strtotime($today)) / 86400); ?>
<div class="max-w-7xl mx-auto mt-4 reveal">
<div class="bg-white dark:bg-slate-800 border dark:border-slate-700 rounded-3xl p-5 shadow-sm">
<p class="text-[11px] font-bold uppercase tracking-widest text-violet-600 dark:text-violet-400 mb-3"><span class="inline-block w-2 h-2 rounded-full bg-emerald-500 animate-pulse mr-1.5"></span>Agenda Mendatang</p>
<div class="flex flex-col sm:flex-row sm:items-center gap-4">
<div class="flex gap-3 items-center min-w-0 flex-1">
<div class="text-center bg-gradient-to-b from-violet-600 to-indigo-600 text-white rounded-2xl px-4 py-3 min-w-[74px] shadow"><p class="text-2xl font-extrabold leading-none"><?= date('d', strtotime($nxd)) ?></p><p class="text-[11px] font-bold uppercase mt-1 leading-tight"><?= $monthShort[(int)date('n', strtotime($nxd))] ?><br><?= date('Y', strtotime($nxd)) ?></p></div>
<div class="min-w-0 flex-1"><p class="font-extrabold leading-snug"><?= Helper::e($next['title']) ?></p><p class="text-xs text-slate-500 mt-1"><i class="fa fa-location-dot mr-1.5 text-violet-500"></i><?= Helper::e($next['location'] ?: 'Lokasi TBD') ?><?php if (!empty($next['start_time'])): ?> • <i class="fa fa-clock mr-1 text-violet-500"></i><?= Helper::e($next['start_time']) ?><?php endif; ?></p><span class="inline-block mt-2 text-[11px] font-bold bg-violet-100 dark:bg-violet-900 text-violet-700 dark:text-violet-200 rounded-full px-2.5 py-0.5"><?= $ndd <= 0 ? 'Hari ini' : ($ndd === 1 ? 'Besok' : "H-$ndd") ?></span></div>
</div>
<div class="sm:ml-auto flex items-center gap-3">
<span class="text-[11px] text-slate-400 uppercase tracking-widest font-bold">Hitung mundur</span>
<div class="flex gap-2" data-countdown="<?= Helper::e($nxd . ' ' . ($next['start_time'] ?: '00:00')) ?>">
<div class="text-center"><p class="text-xl font-extrabold bg-slate-100 dark:bg-slate-700 rounded-lg px-2 py-1" data-cd="d">0</p><p class="text-[10px] text-slate-400 mt-0.5">Hari</p></div>
<div class="text-center"><p class="text-xl font-extrabold bg-slate-100 dark:bg-slate-700 rounded-lg px-2 py-1" data-cd="h">0</p><p class="text-[10px] text-slate-400 mt-0.5">Jam</p></div>
<div class="text-center"><p class="text-xl font-extrabold bg-slate-100 dark:bg-slate-700 rounded-lg px-2 py-1" data-cd="m">0</p><p class="text-[10px] text-slate-400 mt-0.5">Mnt</p></div>
<div class="text-center"><p class="text-xl font-extrabold bg-slate-100 dark:bg-slate-700 rounded-lg px-2 py-1" data-cd="s">0</p><p class="text-[10px] text-slate-400 mt-0.5">Dtk</p></div>
</div></div>
</div>
</div>
</div>
<?php endif; ?>
<div class="max-w-7xl mx-auto mt-4">
<div class="sticky top-[68px] z-30 px-1 py-3 bg-slate-50/85 dark:bg-slate-950/85 backdrop-blur-lg rounded-2xl">
<div class="flex flex-col md:flex-row gap-2">
<div class="relative flex-1"><i class="fa fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i><input id="q" placeholder="Cari agenda, lokasi..." class="w-full border dark:border-slate-700 rounded-2xl pl-10 pr-3 py-2.5 text-sm bg-white dark:bg-slate-800 shadow-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none"></div>
<div class="flex gap-1.5 text-sm font-bold">
<button data-f="all" class="fbtn px-4 py-2.5 rounded-2xl bg-slate-900 dark:bg-white dark:text-slate-900 text-white shadow">Semua</button>
<button data-f="up" class="fbtn px-4 py-2.5 rounded-2xl border dark:border-slate-700 bg-white dark:bg-slate-800">Mendatang</button>
<button data-f="past" class="fbtn px-4 py-2.5 rounded-2xl border dark:border-slate-700 bg-white dark:bg-slate-800">Selesai</button>
</div></div></div>
<?php if (!$all): ?>
<div class="bg-white dark:bg-slate-800 border dark:border-slate-700 rounded-3xl p-14 text-center reveal"><span class="w-16 h-16 rounded-3xl bg-violet-100 dark:bg-violet-900 grid place-items-center mx-auto text-3xl">📅</span><p class="font-extrabold text-lg mt-4">Belum ada agenda bulan ini</p><p class="text-sm text-slate-500">Agenda bulan berjalan dan mendatang akan tampil di sini.</p></div>
<?php else: foreach ($byMonth as $mk => $list): $ts = strtotime($mk . '-01'); ?>
<div class="mgroup mt-8" data-month="<?= Helper::e($mk) ?>">
<div class="flex items-center gap-3 mb-4 reveal"><span class="text-sm font-extrabold bg-violet-600 text-white px-3.5 py-1.5 rounded-full shadow"><?= $monthFull[(int)date('n', $ts)] ?> <?= date('Y', $ts) ?></span><span class="text-xs text-slate-400 font-bold"><?= count($list) ?> kegiatan</span><span class="flex-1 h-px bg-slate-200 dark:bg-slate-700"></span></div>
<div class="relative pl-6 md:pl-8">
<div class="absolute left-[11px] md:left-[15px] top-2 bottom-2 w-px bg-gradient-to-b from-violet-300 via-slate-200 to-slate-200 dark:from-violet-700 dark:via-slate-700 dark:to-slate-700"></div>
<div class="grid gap-4">
<?php foreach ($list as $x): $ed = $x['event_date']; $edEnd = ($x['end_date']??'')!==''?$x['end_date']:$ed; $isUp = $edEnd >= $today; $dd = (int)floor((strtotime($ed) - strtotime($today)) / 86400); $ddEnd = (int)floor((strtotime($edEnd) - strtotime($today)) / 86400); $when = !$isUp ? 'Selesai' : ($dd <= 0 && $ddEnd >= 0 ? 'Berlangsung' : ($dd === 1 ? 'Besok' : "H-$dd")); $dot = !$isUp ? 'bg-slate-400' : (($dd<=0&&$ddEnd>=0) ? 'bg-emerald-500 ring-4 ring-emerald-100 dark:ring-emerald-900' : 'bg-violet-500 ring-4 ring-violet-100 dark:ring-violet-900'); ?>
<article data-kind="<?= $isUp ? 'up' : 'past' ?>" data-t="<?= Helper::e(strtolower($x['title'] . ' ' . ($x['location'] ?? ''))) ?>" class="aitem relative reveal">
<span class="absolute -left-6 md:-left-8 top-6 w-[22px] h-[22px] md:w-[30px] md:h-[30px] rounded-full <?= $dot ?> border-4 border-white dark:border-slate-950 shadow-sm"></span>
<div class="group bg-white dark:bg-slate-800 border dark:border-slate-700 rounded-3xl p-4 sm:p-5 hover:shadow-xl hover:-translate-y-0.5 hover:border-violet-300 dark:hover:border-violet-700 transition-all <?= $isUp ? '' : 'opacity-75' ?>">
<div class="flex flex-col sm:flex-row sm:items-start gap-4">
<div class="text-center rounded-2xl px-3.5 py-3 h-fit min-w-[74px] shrink-0 <?= $isUp ? 'bg-gradient-to-b from-violet-600 to-indigo-600 text-white shadow-lg shadow-violet-500/20' : 'bg-slate-100 dark:bg-slate-700 text-slate-400' ?>"><p class="text-3xl font-extrabold leading-none"><?= date('d', strtotime($ed)) ?></p><p class="text-[11px] font-bold uppercase mt-1 tracking-wide"><?= $monthShort[(int)date('n', strtotime($ed))] ?></p></div>
<div class="min-w-0 flex-1">
<div class="flex flex-wrap items-center gap-2"><h2 class="font-extrabold text-base md:text-lg group-hover:text-violet-600 dark:group-hover:text-violet-400 transition-colors"><?= Helper::e($x['title']) ?></h2><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full <?= !$isUp ? 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300' : (($dd<=0&&$ddEnd>=0) ? 'bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-200' : ($dd === 0 ? 'bg-red-500 text-white animate-pulse' : 'bg-violet-100 dark:bg-violet-900 text-violet-700 dark:text-violet-200')) ?>"><?= $when ?></span></div>
<p class="text-xs md:text-sm text-slate-500 mt-2 flex flex-wrap gap-x-4 gap-y-1"><span><i class="fa fa-calendar-day mr-1.5 text-violet-500"></i><?= Helper::tgl($ed) ?><?php if($edEnd!==$ed): ?> – <?= Helper::tgl($edEnd) ?><?php endif; ?></span><?php if (!empty($x['start_time'])): ?><span><i class="fa fa-clock mr-1.5 text-violet-500"></i><?= Helper::e($x['start_time']) ?><?php if (!empty($x['end_time'])): ?>–<?= Helper::e($x['end_time']) ?><?php endif; ?></span><?php endif; ?><?php if (!empty($x['location'])): ?><span><i class="fa fa-location-dot mr-1.5 text-violet-500"></i><?= Helper::e($x['location']) ?></span><?php endif; ?></p>
<?php if (!empty($x['description'])): ?><p class="text-sm text-slate-600 dark:text-slate-300 mt-2 leading-relaxed"><?= nl2br(Helper::e($x['description'])) ?></p><?php endif; ?>
</div>
</div>
</div>
</article>
<?php endforeach; ?>
</div>
</div>
</div>
<?php endforeach; ?>
<p id="empty" class="hidden text-center py-12"><span class="w-14 h-14 rounded-2xl bg-slate-100 dark:bg-slate-800 grid place-items-center mx-auto text-2xl">🔍</span><span class="block font-bold mt-3">Tidak cocok.</span><span class="text-sm text-slate-500">Ubah kata kunci / filter.</span></p>
<?php endif; ?></div></div>
<script>
(function(){
  var q=document.getElementById('q'),items=[...document.querySelectorAll('.aitem')],empty=document.getElementById('empty'),mode='all';
  function run(){
    var s=(q.value||'').toLowerCase(),n=0,shownMonths={};
    items.forEach(function(el){
      var ok=(mode==='all'||el.dataset.kind===mode)&&(!s||el.dataset.t.includes(s));
      el.style.display=ok?'':'none';if(ok){n++;var g=el.closest('.mgroup');if(g)shownMonths[g.dataset.month]=1}
    });
    document.querySelectorAll('.mgroup').forEach(function(g){g.style.display=shownMonths[g.dataset.month]?'':'none'});
    if(empty)empty.classList.toggle('hidden',n>0);
  }
  q?.addEventListener('input',run);
  document.querySelectorAll('.fbtn').forEach(function(b){b.addEventListener('click',function(){
    mode=b.dataset.f;
    document.querySelectorAll('.fbtn').forEach(function(x){x.className='fbtn px-4 py-2.5 rounded-2xl border dark:border-slate-700 bg-white dark:bg-slate-800'});
    b.className='fbtn px-4 py-2.5 rounded-2xl bg-slate-900 dark:bg-white dark:text-slate-900 text-white shadow';run();
  })});
  document.querySelectorAll('[data-countdown]').forEach(function(box){
    var t=new Date(box.dataset.countdown.replace(' ','T')+'+07:00').getTime();
    var elD=box.querySelector('[data-cd="d"]'),elH=box.querySelector('[data-cd="h"]'),elM=box.querySelector('[data-cd="m"]'),elS=box.querySelector('[data-cd="s"]');
    function tick(){
      var d=t-Date.now();if(d<0)d=0;
      elD.textContent=Math.floor(d/864e5);
      elH.textContent=Math.floor(d/36e5)%24;
      elM.textContent=Math.floor(d/6e4)%60;
      elS.textContent=Math.floor(d/1e3)%60;
    }
    tick();
    var iv=setInterval(function(){ tick(); if(t-Date.now()<=0) clearInterval(iv); },1000);
  });
})();
</script>
<?php require ROOT . '/templates/frontend/footer.php'; ?>


