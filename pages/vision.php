<?php
if((Database::setting('vm_show','1')==='0')){ http_response_code(404); require ROOT.'/templates/error/404.php'; exit; }
$title=Database::setting('vm_title','Visi, Misi & Strategi');
$vision=Security::cleanWordHtml(Database::setting('vision_content','')); $mission=Security::cleanWordHtml(Database::setting('mission_content','')); $goals=Security::cleanWordHtml(Database::setting('goals_content',''));
$metaTitle=$title.' - '.Database::setting('school_name','Kwarcab Jepara'); require ROOT.'/templates/frontend/header.php';
$vmCount=function(string $html):int{ $n=substr_count(strtolower($html),'<li'); if($n>0) return $n; $plain=trim(strip_tags(str_replace(['<br>','<br/>','<br />','</p>'], "\n", $html))); if($plain==='') return 0; return count(array_filter(array_map('trim',preg_split('/\R/',$plain)))); };
$mCount=$vmCount($mission); $gCount=$vmCount($goals);
?>
<div class="w-full px-4 md:px-8 py-10">
<?php
$heroBadge='<i class="fa fa-bullseye text-white"></i>Visi Misi Strategi';
$heroTitle=$title;
$heroDesc='';
$heroCrumb='<a href="'.Helper::url().'" class="hover:text-white">Beranda</a> / Visi Misi';
$heroTheme='theme';
$heroStats=[['icon'=>'fa-calendar-day','label'=>Helper::pageDate('settings'),'solid'=>true],['icon'=>'fa-eye','label'=>'Visi','solid'=>false],['icon'=>'fa-list-check','label'=>$mCount.' misi','solid'=>false],['icon'=>'fa-chess-knight','label'=>$gCount.' strategi','solid'=>false]];
require ROOT.'/templates/frontend/page-hero.php'; ?>
<style>
.vm-content{font-size:.925rem;line-height:1.75;color:#475569;overflow-wrap:anywhere;word-break:break-word}
.dark .vm-content{color:#cbd5e1}
.vm-content *{max-width:100%!important;box-sizing:border-box}
.vm-content p,.vm-content div,.vm-content span,.vm-content li{font-family:inherit!important;font-size:inherit!important;line-height:inherit!important;color:inherit!important;background:transparent!important;margin-left:0!important;margin-right:0!important}
.vm-content p{margin:.5rem 0}
.vm-content ul,.vm-content ol{margin:.6rem 0;padding-left:1.6rem;list-style-position:outside}
.vm-content ul{list-style-type:disc}
.vm-content ol{list-style-type:decimal}
.vm-content li{margin:.4rem 0;padding-left:.2rem;display:list-item}
.vm-content li>p{margin:0}
.vm-content [align="left"],.vm-content .text-left{text-align:left}
.vm-content [align="center"],.vm-content .text-center{text-align:center}
.vm-content [align="right"],.vm-content .text-right{text-align:right}
.vm-content h1,.vm-content h2,.vm-content h3,.vm-content h4{font-size:1rem!important;font-weight:700!important;margin:.75rem 0 .35rem;color:#0f172a!important}
.dark .vm-content h1,.dark .vm-content h2,.dark .vm-content h3,.dark .vm-content h4{color:#f1f5f9!important}
.vm-content img{height:auto!important;border-radius:.75rem}
.vm-content table{width:100%!important;border-collapse:collapse;display:block;overflow-x:auto}
.vm-content td,.vm-content th{border:1px solid #e2e8f0;padding:.4rem .5rem}
</style>
<div class="mt-4 rounded-[2rem] bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-600 text-white p-7 md:p-12 reveal relative overflow-hidden text-center" style="background:linear-gradient(135deg,var(--school-primary),color-mix(in srgb,var(--school-primary),#0f172a 18%),color-mix(in srgb,var(--school-primary),var(--school-accent) 35%))">
<span class="absolute -right-12 -top-14 w-64 h-64 rounded-full border-[28px] border-white/10"></span><span class="absolute -left-16 -bottom-16 w-56 h-56 rounded-full border-[28px] border-white/10"></span>
<span class="absolute inset-0 pointer-events-none opacity-15" style="background-image:linear-gradient(rgba(255,255,255,.14) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.14) 1px,transparent 1px);background-size:36px 36px;mask-image:radial-gradient(ellipse at center,black 40%,transparent 75%)"></span>
<div class="relative max-w-4xl mx-auto">
<span class="inline-flex items-center gap-2 rounded-full bg-white/15 border border-white/20 px-3 py-1 text-[11px] font-bold uppercase tracking-[.16em]"><i class="fa fa-quote-left text-white"></i>Visi</span>
<blockquote class="text-2xl md:text-4xl font-extrabold leading-tight mt-5 text-white mx-auto"><?= $vision!==''?strip_tags($vision,'<br><strong><em><b><i>'):'Visi belum diisi - kelola via admin &gt; Visi, Misi &amp; Strategi.' ?></blockquote>
</div>
</div>
<div class="grid md:grid-cols-2 gap-4 mt-4 items-stretch">
<article class="bg-white dark:bg-slate-800 border dark:border-slate-700 rounded-[1.7rem] p-6 md:p-7 reveal overflow-hidden flex flex-col">
<h2 class="font-extrabold flex items-center gap-2"><span class="w-9 h-9 rounded-xl bg-sky-600 text-white grid place-items-center shadow"><i class="fa fa-list-check text-sm"></i></span>Misi <span class="ml-auto text-[11px] font-bold px-2.5 py-1 rounded-full bg-sky-100 dark:bg-sky-900 text-sky-700 dark:text-sky-200"><?= $mCount ?> poin</span></h2>
<div class="vm-content mt-4 flex-1"><?= $mission!==''?$mission:'<p class="text-slate-400">Belum diisi.</p>' ?></div>
</article>
<article class="bg-white dark:bg-slate-800 border dark:border-slate-700 rounded-[1.7rem] p-6 md:p-7 reveal overflow-hidden flex flex-col">
<h2 class="font-extrabold flex items-center gap-2"><span class="w-9 h-9 rounded-xl bg-amber-500 text-white grid place-items-center shadow"><i class="fa fa-chess-knight text-sm"></i></span>Strategi <span class="ml-auto text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-200"><?= $gCount ?> poin</span></h2>
<div class="vm-content mt-4 flex-1"><?= $goals!==''?$goals:'<p class="text-slate-400">Belum diisi.</p>' ?></div>
</article>
</div>
</div>
<?php require ROOT.'/templates/frontend/footer.php'; ?>

