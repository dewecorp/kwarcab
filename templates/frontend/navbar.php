<?php
$top_addr = Database::setting('address','Jl. Pendidikan No.123');
$top_phone = Database::setting('phone','(021) 1234567');
$top_email = Database::setting('email','info@kwarcabjepara.or.id');
$school = Database::setting('school_name','SMK Nusantara');
$tagline = Database::setting('tagline','Unggul, Berkarakter');
$logo = Database::setting('logo','');
try {
$db = Database::conn();
$mm = $db->query("SELECT * FROM menus WHERE location='primary' LIMIT 1")->fetch();
$items = [];
if ($mm) {
  $st = $db->prepare("SELECT * FROM menu_items WHERE menu_id=? AND is_active=1 ORDER BY sort_order");
  $st->execute([$mm['id']]); $items = $st->fetchAll();
}
$mega = $db->query("SELECT m.*, mi.label, mi.url FROM mega_menus m LEFT JOIN menu_items mi ON mi.id=m.menu_item_id WHERE m.is_active=1 ORDER BY m.sort_order")->fetchAll();
} catch (Throwable) { $items=[]; $mega=[]; }
function menuTree($items,$parent=null){ $o=[]; foreach($items as $i){ if(($i['parent_id']??null)==$parent) $o[]=$i; } return $o; }
function menuLink($u,$forceTarget=null){ [$href,$t]=Helper::menuUrl($u); $t=$forceTarget?:$t; return 'href="'.Helper::e($href).'"'.($t==='_blank'?' target="_blank" rel="noopener noreferrer"':''); }
function menuIsActive(array $m, string $cur): bool {
  $u = strtolower(trim((string)($m['url'] ?? '')));
  if ($u === '' || $u === '#' || str_starts_with($u, '#') || str_starts_with($u, 'http://') || str_starts_with($u, 'https://') || str_starts_with($u, 'mailto:') || str_starts_with($u, 'tel:')) return false;
  $p = '/' . trim(ltrim($u, '/'), '/');
  if ($p === '/') return $cur === '/';
  return $cur === $p || str_starts_with($cur, rtrim($p, '/') . '/');
}
function menuHasActiveChild(array $items, $parentId, string $cur): bool {
  foreach ($items as $i) {
    if (($i['parent_id'] ?? null) == $parentId) {
      if (menuIsActive($i, $cur) || menuHasActiveChild($items, $i['id'], $cur)) return true;
    }
  }
  return false;
}
function renderDesktopChildren(array $items, array $ch, string $cur, int $depth = 2): void {
  foreach ($ch as $c) {
    $gc = menuTree($items, $c['id']);
    $act = menuIsActive($c, $cur) || menuHasActiveChild($items, $c['id'], $cur);
    if ($gc) { ?>
<div class="relative group/sub">
  <a <?= menuLink($c['url'],$c['target']??null) ?> class="flex items-center justify-between gap-2 px-4 py-2 nav-link<?= $act ? ' font-semibold active' : '' ?>"><span class="inline-flex items-center"><?= navLabel($c) ?></span><i class="fa fa-chevron-right text-[10px] opacity-60"></i></a>
  <div class="absolute left-full top-0 pl-1 opacity-0 invisible group-hover/sub:opacity-100 group-hover/sub:visible transition z-10"><div class="bg-white dark:bg-slate-800 rounded-xl shadow-xl border py-2 w-52"><?php renderDesktopChildren($items, $gc, $cur, $depth+1); ?></div></div>
</div>
<?php } else { ?>
<a <?= menuLink($c['url'],$c['target']??null) ?> class="flex items-center justify-between gap-2 px-4 py-2 nav-link<?= $act ? ' font-semibold active' : '' ?>"><span><?= navLabel($c) ?></span></a>
<?php }
  }
}
function renderMobileChildren(array $items, array $ch, string $cur, int $depth = 2): void {
  foreach ($ch as $c) {
    $gc = menuTree($items, $c['id']);
    $act = menuIsActive($c, $cur) || menuHasActiveChild($items, $c['id'], $cur);
    if ($gc) { ?>
<details class="border-l border-slate-200 dark:border-slate-700 ml-1"><summary class="p-2 cursor-pointer text-sm<?= $act ? ' font-semibold' : '' ?>"><span class="inline-flex items-center"><?= navLabel($c) ?></span></summary><div class="pl-3 pb-1"><?php renderMobileChildren($items, $gc, $cur, $depth+1); ?></div></details>
<?php } else { ?>
<a <?= menuLink($c['url'],$c['target']??null) ?> class="flex items-center gap-1 p-2 nav-link<?= $act ? ' font-semibold active' : '' ?>"><?= navLabel($c) ?></a>
<?php }
  }
}
function navLabel(array $item): string { $label=Helper::e((string)($item['label']??'')); $u=(string)($item['url']??''); $lbl=mb_strtolower((string)($item['label']??'')); if(strpos($u,'kirim-warta')!==false||strpos($u,'kirim-berita')!==false||strpos($lbl,'kirim warta')!==false||strpos($lbl,'kirim berita')!==false){ return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-violet-600 text-white text-xs font-extrabold shadow-sm whitespace-nowrap">' . $label . ' <i class="fa fa-paper-plane text-[10px]"></i></span>'; } return $label; }
$cur = Router::uri();
?>
<div class="bg-emerald-700 text-white text-xs block"><div class="max-w-7xl mx-auto px-4 py-1.5 flex justify-between items-center gap-2">
<div class="flex gap-3 min-w-0 items-center flex-wrap"><span class="shrink-0"><i class="fa fa-calendar-day mr-1"></i><span data-clock-date><?= Helper::tgl(date('Y-m-d')) ?></span> • <span data-clock-time class="font-mono font-bold"><?= date('H:i:s') ?></span></span><span class="hidden sm:inline truncate"><i class="fa fa-location-dot mr-1"></i><?= Helper::e($top_addr) ?></span><span class="hidden md:inline"><i class="fa fa-phone mr-1"></i><?= Helper::e($top_phone) ?></span><span class="hidden xl:inline"><i class="fa fa-envelope mr-1"></i><?= Helper::e($top_email) ?></span></div>
<div class="flex gap-3 shrink-0"><?php foreach(['facebook'=>'fa-facebook-f','instagram'=>'fa-instagram','youtube'=>'fa-youtube','tiktok'=>'fa-tiktok'] as $sn=>$si): $su=Database::setting($sn,''); if(!$su) continue; ?><a href="<?= Helper::e($su) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= ucfirst($sn) ?>"><i class="fab <?= $si ?>"></i></a><?php endforeach; ?></div>
</div></div>
<header id="mainNav" class="sticky top-0 z-50 bg-white/90 dark:bg-slate-900/90 backdrop-blur border-b-0 transition">
<div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
<a href="<?= Helper::url() ?>" class="flex items-center gap-2.5 min-w-0 shrink"><?php if($logo): ?><img src="<?= Helper::upload($logo) ?>" alt="Logo <?= Helper::e($school) ?>" class="h-11 w-auto object-contain shrink-0"><?php else: ?><span class="w-11 h-11 rounded-xl bg-emerald-600 text-white grid place-items-center font-bold shadow-sm shrink-0"><?= Helper::e(mb_substr($school,0,1)) ?></span><?php endif; ?><span class="min-w-0"><span class="block font-extrabold leading-tight truncate"><?= Helper::e($school) ?></span><span class="block text-xs text-slate-500 truncate"><?= Helper::e($tagline) ?></span></span></a>
<nav class="hidden lg:flex items-center gap-1 text-sm font-medium shrink-0" id="deskMenu">
<?php foreach(menuTree($items) as $m): $ch=menuTree($items,$m['id']); $hasMega=false; $mAct = menuIsActive($m, $cur) || menuHasActiveChild($items, $m['id'], $cur);
if(($m['kind']??'link')==='mega'&&!empty($m['mega_id'])){ foreach($mega as $g){ if((int)$g['id']===(int)$m['mega_id']) $hasMega=$g; } }
if(!$hasMega && ($m['kind']??'link')!=='mega'){ foreach($mega as $g){ if(($g['label']??'')===$m['label']) $hasMega=$g; } }
$megaCols=[]; $isMega=false; $megaPosts=[];
if($hasMega){ $megaCols=json_decode($hasMega['columns_json']??'[]',true)?:[]; $isMega=!empty($megaCols); }
if(!$isMega && ($m['kind']??'link')==='mega'){
  $flat=[];
  foreach($ch as $c){ $gc=menuTree($items,$c['id']); if($gc){ $megaCols[]=['title'=>$c['label'],'links'=>array_map(fn($x)=>['label'=>$x['label'],'url'=>$x['url'],'target'=>$x['target']??'_self'],$gc)]; } else { $flat[]=['label'=>$c['label'],'url'=>$c['url'],'target'=>$c['target']??'_self']; } }
  if(!empty($flat)) $megaCols[]=['title'=>$m['label'],'links'=>$flat];
  $isMega=!empty($megaCols);
}
$megaStyle = in_array($m['mega_style']??'auto',['auto','category-thumb','columns','cards'],true) ? ($m['mega_style']??'auto') : 'auto';
$isWartaMega = ($m['kind']??'')==='mega' && (stripos((string)($m['url']??''),'warta')!==false || stripos((string)($m['label']??''),'warta')!==false);
$wartaCatItems=[]; $megaCardPosts=[];
$needCat = $isMega && ($megaStyle==='category-thumb' || $megaStyle==='cards' || ($megaStyle==='auto' && $isWartaMega));
if($needCat){
  $catSlugs=[]; $catMap=[];
  foreach($megaCols as $col){ foreach(($col['links']??[]) as $l){ $u=(string)($l['url']??''); if(preg_match('/[?&]kategori=([^&#]+)/',$u,$mmx)){ $sl=urldecode($mmx[1]); $catSlugs[]=$sl; $catMap[$sl]=$l; } } }
  $postsBySlug=[];
  if($catSlugs){
    $ph=implode(',',array_fill(0,count($catSlugs),'?'));
    try{ $st=$db->prepare("SELECT p.id,p.title,p.slug,p.featured_image,p.published_at,p.created_at,c.slug cat_slug FROM posts p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status='published' AND p.deleted_at IS NULL AND c.slug IN ($ph) ORDER BY COALESCE(p.published_at,p.created_at) DESC"); $st->execute($catSlugs); foreach($st->fetchAll() as $np){ $postsBySlug[$np['cat_slug']][]=$np; } }catch(Throwable){}
  }
  foreach($catSlugs as $sl){ $l=$catMap[$sl]; $wartaCatItems[]=['label'=>$l['label']??$sl,'url'=>$l['url']??'#','target'=>$l['target']??'_self','slug'=>$sl,'posts'=>array_slice($postsBySlug[$sl]??[],0,4)]; }
}
if($megaStyle==='cards'){
  $seen=[]; foreach($wartaCatItems as $wc){ foreach($wc['posts'] as $np){ $id=(int)($np['id']??0); if($id && isset($seen[$id])) continue; $seen[$id]=1; $megaCardPosts[]=$np; } }
  if(!$megaCardPosts){ try{ $megaCardPosts=$db->query("SELECT p.id,p.title,p.slug,p.featured_image,p.published_at,p.created_at FROM posts p WHERE p.status='published' AND p.deleted_at IS NULL ORDER BY COALESCE(p.published_at,p.created_at) DESC LIMIT 4")->fetchAll(); }catch(Throwable){} }
  $megaCardPosts=array_slice($megaCardPosts,0,4);
}
$megaRender='columns';
if($megaStyle==='category-thumb') $megaRender = $wartaCatItems ? 'category-thumb' : 'columns';
elseif($megaStyle==='cards') $megaRender='cards';
elseif($megaStyle==='columns') $megaRender='columns';
else $megaRender = ($isWartaMega && $wartaCatItems) ? 'category-thumb' : 'columns';
if($megaRender==='category-thumb') $megaCols = array_values(array_filter($megaCols, fn($col)=>($col['type']??'')!=='posts'));
?>
<?php if($isMega): ?>
<div class="relative group"><a <?= menuLink($m['url'],$m['target']??null) ?> class="px-3 py-2 rounded-lg relative nav-link inline-flex items-center gap-1<?= $mAct ? ' font-semibold active' : '' ?>"><?= Helper::e($m['label']) ?><i class="fa fa-chevron-down text-[10px]"></i></a>
<div class="mega-panel-wrap absolute left-1/2 -translate-x-1/2 top-full pt-2 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition">
<?php if($megaRender==='category-thumb' && $wartaCatItems): $wid='wm'.$m['id']; ?>
  <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-xl border overflow-hidden" style="width:min(calc(100vw - 3rem),860px);max-width:calc(100vw - 3rem)">
    <div class="grid" style="grid-template-columns:260px minmax(0,1fr)">
      <div class="border-r dark:border-slate-700 p-3 bg-slate-50/60 dark:bg-slate-800/60">
        <?php foreach($wartaCatItems as $i=>$wc): ?>
          <a <?= menuLink($wc['url'],$wc['target']) ?> data-wcat="<?= Helper::e($wid.'-'.$wc['slug']) ?>" class="wcat-btn flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition <?= $i===0?'bg-emerald-600 text-white':'text-slate-700 dark:text-slate-200 hover:bg-emerald-50 dark:hover:bg-slate-700' ?>">
            <span><?= Helper::e($wc['label']) ?></span><i class="fa fa-chevron-right text-[10px] opacity-70"></i>
          </a>
        <?php endforeach; ?>
      </div>
      <div class="p-4 min-h-[220px]">
        <?php foreach($wartaCatItems as $i=>$wc): $pid=$wid.'-'.$wc['slug']; ?>
          <div data-wpanel="<?= Helper::e($pid) ?>" class="wcat-panel <?= $i===0?'':'hidden' ?>">
            <div class="flex items-center justify-between mb-3"><p class="font-bold text-xs uppercase text-emerald-700"><?= Helper::e($wc['label']) ?></p><a <?= menuLink($wc['url'],$wc['target']) ?> class="text-xs font-bold text-emerald-600 hover:text-emerald-700">Lihat semua <i class="fa fa-arrow-right text-[10px]"></i></a></div>
            <?php if(!empty($wc['posts'])): ?><div class="grid sm:grid-cols-2 gap-3"><?php foreach($wc['posts'] as $np): $img=Helper::cover($np['featured_image']??'','warta-'.$np['slug'],320,180); ?><a href="<?= Helper::e(Helper::url('warta/'.$np['slug'])) ?>" class="flex gap-3 items-start group/post rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700/50 p-1 -m-1"><img src="<?= Helper::e($img) ?>" alt="<?= Helper::e($np['title']) ?>" class="w-24 h-16 object-cover rounded-lg border shrink-0" loading="lazy"><span class="min-w-0"><span class="block text-sm font-semibold leading-snug text-slate-700 dark:text-slate-200 group-hover/post:text-emerald-600 line-clamp-2"><?= Helper::e($np['title']) ?></span><span class="block text-[11px] text-slate-400 mt-1"><?= Helper::e(Helper::tgl($np['published_at']??$np['created_at'])) ?></span></span></a><?php endforeach; ?></div>
            <?php else: ?><div class="text-sm text-slate-400 py-8 text-center"><i class="fa fa-newspaper block text-2xl mb-2 opacity-40"></i>Belum ada warta di kategori ini.</div><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <script>(function(){var r=document.currentScript.previousElementSibling;if(!r)return;var btns=r.querySelectorAll('.wcat-btn'),panels=r.querySelectorAll('.wcat-panel');btns.forEach(function(b){b.addEventListener('mouseenter',function(){var id=b.getAttribute('data-wcat');btns.forEach(function(x){var on=x===b;x.classList.toggle('bg-emerald-600',on);x.classList.toggle('text-white',on);x.classList.toggle('text-slate-700',!on);x.classList.toggle('dark:text-slate-200',!on);});panels.forEach(function(p){p.classList.toggle('hidden',p.getAttribute('data-wpanel')!==id);});});});})();</script>
<?php elseif($megaRender==='cards'): ?>
  <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-xl border p-5" style="width:min(calc(100vw - 3rem),920px);max-width:calc(100vw - 3rem)">
    <div class="flex items-center justify-between mb-4"><p class="font-bold text-xs uppercase text-emerald-700"><?= Helper::e($m['label']) ?></p><a <?= menuLink($m['url'],$m['target']??null) ?> class="text-xs font-bold text-emerald-600 hover:text-emerald-700">Lihat semua <i class="fa fa-arrow-right text-[10px]"></i></a></div>
    <?php if($megaCardPosts): ?><div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4"><?php foreach($megaCardPosts as $np): $img=Helper::cover($np['featured_image']??'','warta-'.$np['slug'],480,270); ?><a href="<?= Helper::e(Helper::url('warta/'.$np['slug'])) ?>" class="group/post rounded-xl border overflow-hidden hover:shadow-md transition bg-white dark:bg-slate-800"><img src="<?= Helper::e($img) ?>" alt="<?= Helper::e($np['title']) ?>" class="w-full h-32 object-cover" loading="lazy"><span class="block p-3"><span class="block text-sm font-semibold leading-snug text-slate-700 dark:text-slate-200 group-hover/post:text-emerald-600 line-clamp-2"><?= Helper::e($np['title']) ?></span><span class="block text-[11px] text-slate-400 mt-1"><?= Helper::e(Helper::tgl($np['published_at']??$np['created_at'])) ?></span></span></a><?php endforeach; ?></div>
    <?php else: ?><div class="text-sm text-slate-400 py-8 text-center">Belum ada warta.</div><?php endif; ?>
  </div>
<?php else: ?>
  <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-xl border p-6 grid gap-6" style="grid-template-columns:repeat(<?= max(1,count($megaCols)) ?>,minmax(0,1fr));width:min(calc(100vw - 3rem),<?= min(1040, max(520, count($megaCols)*320)) ?>px);max-width:calc(100vw - 3rem)">
  <?php foreach($megaCols as $col): ?><div><?php if(($col['type']??'')==='posts'): ?><p class="font-bold text-xs uppercase text-emerald-700 mb-3"><?= Helper::e($col['title']??'Warta Terbaru') ?></p><div class="grid gap-3"><?php foreach(($col['posts']??[]) as $np): $img=Helper::cover($np['featured_image']??'','warta-'.$np['slug'],320,180); ?><a href="<?= Helper::e(Helper::url('warta/'.$np['slug'])) ?>" class="flex gap-3 items-start group/post"><img src="<?= Helper::e($img) ?>" alt="<?= Helper::e($np['title']) ?>" class="w-20 h-14 object-cover rounded-lg border shrink-0" loading="lazy"><span class="min-w-0"><span class="block text-sm font-semibold leading-snug text-slate-700 dark:text-slate-200 group-hover/post:text-emerald-600 line-clamp-2"><?= Helper::e($np['title']) ?></span><span class="block text-[11px] text-slate-400 mt-0.5"><?= Helper::e(Helper::tgl($np['published_at']??$np['created_at'])) ?></span></span></a><?php endforeach; ?><a href="<?= Helper::e(Helper::url('warta')) ?>" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 mt-1 inline-flex items-center gap-1">Lihat semua warta <i class="fa fa-arrow-right text-[10px]"></i></a></div><?php else: ?><p class="font-bold text-xs uppercase text-emerald-700 mb-2"><?= Helper::e($col['title']??'') ?></p><?php foreach($col['links']??[] as $l): $tgt=$l['target']??'_self'; ?><a <?= menuLink($l['url']??'#',$tgt) ?> class="flex items-center gap-1 py-1.5 text-sm nav-link <?= menuIsActive($l,$cur) ? 'font-semibold active' : 'text-slate-600 dark:text-slate-300 hover:text-emerald-600' ?>"><?= navLabel($l) ?></a><?php endforeach; ?><?php endif; ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>
</div></div>
<?php elseif($ch): ?><div class="relative group"><a <?= menuLink($m['url'],$m['target']??null) ?> class="px-3 py-2 rounded-lg relative nav-link<?= $mAct ? ' font-semibold active' : '' ?> inline-block"><?= Helper::e($m['label']) ?> <i class="fa fa-chevron-down text-[10px]"></i></a>
<div class="absolute top-full left-0 pt-1 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition"><div class="bg-white dark:bg-slate-800 rounded-xl shadow-xl border py-2 w-52"><?php renderDesktopChildren($items,$ch,$cur,2); ?></div></div></div>
<?php else: ?><a <?= menuLink($m['url'],$m['target']??null) ?> class="px-3 py-2 rounded-lg relative nav-link inline-flex items-center gap-1<?= $mAct ? ' font-semibold active' : '' ?>"><?= navLabel($m) ?></a><?php endif; ?><?php endforeach; ?>
</nav>
<div class="flex items-center gap-2"><button id="darkBtn" class="w-9 h-9 rounded-lg border grid place-items-center" aria-label="Tema">🌙</button><button id="mobBtn" class="lg:hidden w-9 h-9 rounded-lg border grid place-items-center"><i class="fa fa-bars"></i></button></div>
</div>
<div id="mobMenu" class="lg:hidden hidden border-t max-h-[70vh] overflow-auto"><div class="p-4 grid gap-1 text-sm">
<?php foreach(menuTree($items) as $m): $ch=menuTree($items,$m['id']); $mActM = menuIsActive($m, $cur) || menuHasActiveChild($items, $m['id'], $cur);
$hasMega=false; if(($m['kind']??'link')==='mega'&&!empty($m['mega_id'])){ foreach($mega as $g){ if((int)$g['id']===(int)$m['mega_id']) $hasMega=$g; } }
if(!$hasMega && ($m['kind']??'link')!=='mega'){ foreach($mega as $g){ if(($g['label']??'')===$m['label']) $hasMega=$g; } }
$megaCols=[]; $isMega=false;
if($hasMega){ $megaCols=json_decode($hasMega['columns_json']??'[]',true)?:[]; $isMega=!empty($megaCols); }
if(!$isMega && ($m['kind']??'link')==='mega'){ $flat=[]; foreach($ch as $c){ $gc=menuTree($items,$c['id']); if($gc){ $megaCols[]=['title'=>$c['label'],'links'=>array_map(fn($x)=>['label'=>$x['label'],'url'=>$x['url'],'target'=>$x['target']??'_self'],$gc)]; } else { $flat[]=['label'=>$c['label'],'url'=>$c['url'],'target'=>$c['target']??'_self']; } } if(!empty($flat)) $megaCols[]=['title'=>$m['label'],'links'=>$flat]; $isMega=!empty($megaCols); }
$megaStyle = in_array($m['mega_style']??'auto',['auto','category-thumb','columns','cards'],true) ? ($m['mega_style']??'auto') : 'auto';
$isWartaMega = ($m['kind']??'')==='mega' && (stripos((string)($m['url']??''),'warta')!==false || stripos((string)($m['label']??''),'warta')!==false);
$wartaCatItems=[]; $megaCardPosts=[];
$needCat = $isMega && ($megaStyle==='category-thumb' || $megaStyle==='cards' || ($megaStyle==='auto' && $isWartaMega));
if($needCat){
  $catSlugs=[]; $catMap=[];
  foreach($megaCols as $col){ foreach(($col['links']??[]) as $l){ $u=(string)($l['url']??''); if(preg_match('/[?&]kategori=([^&#]+)/',$u,$mmx)){ $sl=urldecode($mmx[1]); $catSlugs[]=$sl; $catMap[$sl]=$l; } } }
  $postsBySlug=[];
  if($catSlugs){ $ph=implode(',',array_fill(0,count($catSlugs),'?')); try{ $st=$db->prepare("SELECT p.id,p.title,p.slug,p.featured_image,p.published_at,p.created_at,c.slug cat_slug FROM posts p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status='published' AND p.deleted_at IS NULL AND c.slug IN ($ph) ORDER BY COALESCE(p.published_at,p.created_at) DESC"); $st->execute($catSlugs); foreach($st->fetchAll() as $np){ $postsBySlug[$np['cat_slug']][]=$np; } }catch(Throwable){} }
  foreach($catSlugs as $sl){ $l=$catMap[$sl]; $wartaCatItems[]=['label'=>$l['label']??$sl,'url'=>$l['url']??'#','target'=>$l['target']??'_self','slug'=>$sl,'posts'=>array_slice($postsBySlug[$sl]??[],0,4)]; }
}
if($megaStyle==='cards'){
  $seen=[]; foreach($wartaCatItems as $wc){ foreach($wc['posts'] as $np){ $id=(int)($np['id']??0); if($id && isset($seen[$id])) continue; $seen[$id]=1; $megaCardPosts[]=$np; } }
  if(!$megaCardPosts){ try{ $megaCardPosts=$db->query("SELECT p.id,p.title,p.slug,p.featured_image,p.published_at,p.created_at FROM posts p WHERE p.status='published' AND p.deleted_at IS NULL ORDER BY COALESCE(p.published_at,p.created_at) DESC LIMIT 4")->fetchAll(); }catch(Throwable){} }
  $megaCardPosts=array_slice($megaCardPosts,0,4);
}
$megaRender='columns';
if($megaStyle==='category-thumb') $megaRender = $wartaCatItems ? 'category-thumb' : 'columns';
elseif($megaStyle==='cards') $megaRender='cards';
elseif($megaStyle==='columns') $megaRender='columns';
else $megaRender = ($isWartaMega && $wartaCatItems) ? 'category-thumb' : 'columns';
if($megaRender==='category-thumb') $megaCols = array_values(array_filter($megaCols, fn($col)=>($col['type']??'')!=='posts'));
?>
<?php if($isMega): ?><details class="border rounded-lg"><summary class="p-2 cursor-pointer font-medium<?= $mActM ? ' font-semibold' : '' ?>"><span class="inline-flex items-center"><?= navLabel($m) ?></span></summary><div class="pl-3 pb-2 pr-2 grid gap-2"><a <?= menuLink($m['url'],$m['target']??null) ?> class="block p-2 text-sm font-semibold text-emerald-700">Buka <?= navLabel($m) ?></a>
<?php if($megaRender==='category-thumb' && $wartaCatItems): foreach($wartaCatItems as $wc): ?>
  <div class="border-t pt-2">
    <a <?= menuLink($wc['url'],$wc['target']) ?> class="block px-2 py-1 text-[11px] font-bold uppercase text-emerald-700"><?= Helper::e($wc['label']) ?></a>
    <?php if(!empty($wc['posts'])): foreach($wc['posts'] as $np): $img=Helper::cover($np['featured_image']??'','warta-'.$np['slug'],320,180); ?>
      <a href="<?= Helper::e(Helper::url('warta/'.$np['slug'])) ?>" class="flex gap-2.5 items-start p-2"><img src="<?= Helper::e($img) ?>" alt="<?= Helper::e($np['title']) ?>" class="w-16 h-12 object-cover rounded-md border shrink-0" loading="lazy"><span class="min-w-0"><span class="block text-sm font-semibold leading-snug line-clamp-2"><?= Helper::e($np['title']) ?></span><span class="block text-[11px] text-slate-400"><?= Helper::e(Helper::tgl($np['published_at']??$np['created_at'])) ?></span></span></a>
    <?php endforeach; else: ?><div class="px-2 py-2 text-xs text-slate-400">Belum ada warta.</div><?php endif; ?>
  </div>
<?php endforeach; elseif($megaRender==='cards'): if($megaCardPosts): foreach($megaCardPosts as $np): $img=Helper::cover($np['featured_image']??'','warta-'.$np['slug'],320,180); ?>
  <a href="<?= Helper::e(Helper::url('warta/'.$np['slug'])) ?>" class="flex gap-2.5 items-start p-2 border-t"><img src="<?= Helper::e($img) ?>" alt="<?= Helper::e($np['title']) ?>" class="w-16 h-12 object-cover rounded-md border shrink-0" loading="lazy"><span class="min-w-0"><span class="block text-sm font-semibold leading-snug line-clamp-2"><?= Helper::e($np['title']) ?></span><span class="block text-[11px] text-slate-400"><?= Helper::e(Helper::tgl($np['published_at']??$np['created_at'])) ?></span></span></a>
<?php endforeach; else: ?><div class="px-2 py-2 text-xs text-slate-400">Belum ada warta.</div><?php endif; else: foreach($megaCols as $col): ?><div><?php if(($col['type']??'')==='posts'): ?><p class="text-[11px] font-bold uppercase text-emerald-700 px-2 pt-1"><?= Helper::e($col['title']??'Warta Terbaru') ?></p><?php foreach(($col['posts']??[]) as $np): $img=Helper::cover($np['featured_image']??'','warta-'.$np['slug'],320,180); ?><a href="<?= Helper::e(Helper::url('warta/'.$np['slug'])) ?>" class="flex gap-2.5 items-start p-2"><img src="<?= Helper::e($img) ?>" alt="<?= Helper::e($np['title']) ?>" class="w-16 h-12 object-cover rounded-md border shrink-0" loading="lazy"><span class="min-w-0"><span class="block text-sm font-semibold leading-snug line-clamp-2"><?= Helper::e($np['title']) ?></span><span class="block text-[11px] text-slate-400"><?= Helper::e(Helper::tgl($np['published_at']??$np['created_at'])) ?></span></span></a><?php endforeach; ?><?php else: ?><p class="text-[11px] font-bold uppercase text-emerald-700 px-2 pt-1"><?= Helper::e($col['title']??'') ?></p><?php foreach($col['links']??[] as $l): $tgt=$l['target']??'_self'; ?><a <?= menuLink($l['url']??'#',$tgt) ?> class="flex items-center gap-1 p-2 nav-link<?= menuIsActive($l,$cur) ? ' font-semibold active' : '' ?>"><?= navLabel($l) ?></a><?php endforeach; ?><?php endif; ?></div><?php endforeach; endif; ?>
</div></details>
<?php elseif($ch): ?><details class="border rounded-lg"><summary class="p-2 cursor-pointer<?= $mActM ? ' font-semibold' : '' ?>"><span class="inline-flex items-center"><?= navLabel($m) ?></span></summary><div class="pl-4 pb-2"><?php renderMobileChildren($items,$ch,$cur,2); ?></div></details>
<?php else: ?><a <?= menuLink($m['url'],$m['target']??null) ?> class="flex items-center gap-1 p-2 nav-link<?= $mActM ? ' font-semibold active' : '' ?>"><?= navLabel($m) ?></a><?php endif; ?><?php endforeach; ?>
</div></div>
<script>
(function(){
  function clampMega(){
    document.querySelectorAll('.mega-panel-wrap').forEach(function(w){
      w.style.left='50%'; w.style.transform='translateX(-50%)';
      var r=w.getBoundingClientRect(), pad=24, vw=window.innerWidth||document.documentElement.clientWidth;
      var shift=0;
      if(r.right>vw-pad) shift=(vw-pad)-r.right;
      if(r.left+shift<pad) shift=pad-r.left;
      if(shift!==0){ w.style.transform='translateX(calc(-50% + '+shift+'px))'; }
    });
  }
  document.querySelectorAll('.mega-panel-wrap').forEach(function(w){
    var g=w.closest('.group'); if(!g) return;
    var run=function(){clampMega(); requestAnimationFrame(clampMega);};
    g.addEventListener('mouseenter',run);
    g.addEventListener('focusin',run);
  });
  window.addEventListener('resize',clampMega);
})();
</script>
</header>
