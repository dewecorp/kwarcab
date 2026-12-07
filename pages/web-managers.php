<?php
if((Database::setting('webmanagers_show','1')==='0')){ http_response_code(404); require ROOT.'/templates/error/404.php'; exit; }
try{ $srows=$db->query("SELECT * FROM web_managers ORDER BY CAST(COALESCE(sort_order,0) AS SIGNED),id")->fetchAll(); }catch(Throwable){ $srows=[]; }
$title=Database::setting('webmanagers_title','Pengelola Website'); $desc=Database::setting('webmanagers_desc','');
$metaTitle=$title.' - '.Database::setting('school_name','Kwarcab Jepara'); require ROOT.'/templates/frontend/header.php';
$total=count($srows);
?>
<div class="w-full px-4 md:px-8 py-10">
<?php require_once ROOT.'/templates/frontend/hero-style.php'; ?>
<div class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-emerald-700 via-emerald-600 to-teal-500 text-white <?= $heroPadClass ?> shadow-xl reveal" style="background:linear-gradient(135deg,var(--school-primary),color-mix(in srgb,var(--school-primary),#0f172a 18%),color-mix(in srgb,var(--school-primary),var(--school-accent) 35%))">
<?php $_lp=Database::setting('logo_pramuka',''); if($_lp): $_lpUrl=str_starts_with($_lp,'http')?$_lp:Helper::upload($_lp); ?><span class="absolute inset-[-60%] pointer-events-none opacity-[0.07]" style="background-image:url('<?= Helper::e($_lpUrl) ?>');background-repeat:repeat;background-size:72px 72px;transform:rotate(-18deg);"></span><?php endif; ?>
<span class="absolute -right-16 -top-20 w-64 h-64 rounded-full border-[28px] border-white/10"></span>
<span class="absolute -left-20 -bottom-24 w-72 h-72 rounded-full border-[36px] border-white/10"></span>
<?php $hal=Database::setting('hero_align','center'); $haC=$hal==='left'?'text-left':($hal==='right'?'text-right':'text-center'); $hjC=$hal==='left'?'justify-start':($hal==='right'?'justify-end':'justify-center'); $hmC=$hal==='left'?'mr-auto':($hal==='right'?'ml-auto':'mx-auto'); ?>
<div class="relative max-w-3xl <?= $hmC ?> <?= $haC ?>">
<nav class="<?= $heroCrumbClass ?> <?= $haC ?>"><a href="<?= Helper::url() ?>" class="hover:text-white">Beranda</a> / Pengelola Website</nav>
<h1 class="<?= $heroTitleClass ?> font-extrabold leading-tight <?= $heroTitleMt ?> <?= $haC ?>"><?= Helper::e($title) ?></h1>
<?php if($desc!==''): ?><p class="mt-2 text-sm text-white/85 <?= $haC ?>"><?= Helper::e($desc) ?></p><?php endif; ?>
<div class="<?= $heroStatsClass ?> <?= $hjC ?> <?= $haC ?>">
<span class="inline-flex items-center gap-1.5 border border-white/40 <?= $heroChipClass ?> font-bold"><i class="fa fa-users"></i><?= $total ?> orang</span>
</div>
</div>
</div>
<div class="mt-4 flex justify-end"><div class="relative w-full sm:w-72"><i class="fa fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i><input id="qStr" placeholder="Cari nama / jabatan..." class="w-full border dark:border-slate-700 rounded-xl pl-10 pr-3 py-2.5 text-sm bg-white dark:bg-slate-800 shadow-sm focus:ring-2 focus:ring-violet-500 focus:outline-none"></div></div>
<?php if(!$srows): ?><div class="mt-4 rounded-3xl border border-dashed p-12 text-center text-slate-500"><span class="w-14 h-14 rounded-2xl bg-violet-100 dark:bg-violet-900 grid place-items-center mx-auto text-2xl">🌐</span><p class="font-bold mt-3">Belum ada data pengelola</p><p class="text-xs">Admin dapat menambah via Kwarcab &gt; Pengelola Website.</p></div><?php else: ?>
<?php $strCols=Database::setting('webmanagers_cols','4'); $strGrid=$strCols==='2'?'sm:grid-cols-2':($strCols==='3'?'sm:grid-cols-2 lg:grid-cols-3':'sm:grid-cols-2 lg:grid-cols-4'); ?>
<div class="mt-4 grid <?= $strGrid ?> gap-4" id="strGrid">
<?php foreach($srows as $r): $initials=implode('',array_map(fn($w)=>mb_strtoupper(mb_substr($w,0,1)),array_slice(preg_split('/\s+/',trim($r['name']??'?')),0,2))); $rPhoto=!empty($r['photo'])?Helper::upload($r['photo']):''; ?>
<article class="srow group relative rounded-3xl overflow-hidden border bg-white dark:bg-slate-800 dark:border-slate-700 card-hover reveal flex flex-col" data-t="<?= Helper::e(strtolower(($r['name']??'').' '.($r['position']??''))) ?>">
<div class="bg-gradient-to-r from-violet-600 via-indigo-600 to-sky-500 p-5 md:p-6 flex items-center gap-4 min-h-[120px]">
<?php if($rPhoto): ?><img src="<?= Helper::e($rPhoto) ?>" alt="<?= Helper::e($r['name']?:'') ?>" class="w-24 h-24 md:w-28 md:h-28 rounded-2xl object-cover shrink-0 shadow bg-white"><?php else: ?><span class="w-24 h-24 md:w-28 md:h-28 rounded-2xl bg-white text-violet-700 grid place-items-center font-extrabold text-3xl md:text-4xl shrink-0 shadow"><?= Helper::e($initials) ?></span><?php endif; ?>
<div class="min-w-0 flex-1"><h2 class="font-extrabold text-white leading-tight break-words"><?= Helper::e($r['name']?:'-') ?></h2><span class="inline-flex items-center gap-1.5 max-w-full text-xs font-extrabold tracking-wide px-3 py-1 rounded-full bg-white text-violet-700 shadow mt-2 ring-2 ring-white/60 break-words"><i class="fa fa-id-badge shrink-0"></i><span class="min-w-0"><?= Helper::e($r['position']) ?></span></span></div>
</div>
</article>
<?php endforeach; ?>
</div>
<p id="strEmpty" class="hidden text-center text-sm text-slate-500 py-8">Tidak cocok. Ubah kata kunci.</p>
<?php endif; ?>
</div>
<script>
(function(){var q=document.getElementById('qStr'),rows=[...document.querySelectorAll('#strGrid .srow')],em=document.getElementById('strEmpty');q?.addEventListener('input',()=>{var s=(q.value||'').toLowerCase(),n=0;rows.forEach(r=>{var ok=!s||r.dataset.t.includes(s);r.style.display=ok?'':'none';if(ok)n++});if(em)em.classList.toggle('hidden',n>0)})})();
</script>
<?php require ROOT.'/templates/frontend/footer.php'; ?>
