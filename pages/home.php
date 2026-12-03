<?php
$profile = $db->query("SELECT * FROM school_profile LIMIT 1")->fetch() ?: [];
$postsAll = $db->query("SELECT p.*, c.name cat FROM posts p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status='published' AND p.deleted_at IS NULL ORDER BY published_at DESC")->fetchAll();
$agendas = $db->query("SELECT * FROM agenda WHERE status='published' AND (event_date>=CURDATE() OR (end_date IS NOT NULL AND end_date>=CURDATE())) ORDER BY event_date ASC")->fetchAll();
if(!$agendas) $agendas = $db->query("SELECT * FROM agenda WHERE status='published' ORDER BY event_date DESC")->fetchAll();
$ann = $db->query("SELECT * FROM announcements WHERE status='published' ORDER BY published_at DESC")->fetchAll();
$galImgs = [];
try { foreach($db->query("SELECT gi.*, g.title gtitle FROM gallery_images gi JOIN galleries g ON g.id=gi.gallery_id WHERE g.status='published' ORDER BY gi.id DESC") as $r) $galImgs[]=$r; } catch (Throwable) {}
$prestasi = $db->query("SELECT * FROM achievements WHERE is_active=1 ORDER BY id DESC")->fetchAll();
$secs = [];
try { foreach($db->query("SELECT * FROM homepage_sections WHERE page='home' AND is_active=1 ORDER BY sort_order,id") as $r) $secs[]=$r; } catch (Throwable) {}
// Slide per-section (hero/carousel). Fallback: tabel sliders lama bila masih ada.
$secSlides = [];
try {
  $ids = array_column($secs, 'id');
  if ($ids) {
    $in = implode(',', array_map('intval', $ids));
    foreach ($db->query("SELECT * FROM section_slides WHERE section_id IN ($in) AND is_active=1 ORDER BY section_id,sort_order,id") as $sl) $secSlides[$sl['section_id']][] = $sl;
  }
  $legacy = [];
  try { $legacy = $db->query("SELECT * FROM sliders WHERE is_active=1 ORDER BY sort_order")->fetchAll(); } catch (Throwable) {}
} catch (Throwable) { $legacy = []; }
if (!$secs) $secs = [['id'=>0,'section_key'=>'hero','type'=>'hero','title'=>'Selamat Datang','subtitle'=>Database::setting('tagline',''),'style'=>'default','bg'=>'dark','padding'=>'xl','align'=>'left','items_limit'=>5,'image'=>'','content'=>'','btn_text'=>'Jelajahi Kwarcab','btn_url'=>Helper::url('profil'),'btn2_text'=>'Lihat Warta','btn2_url'=>Helper::url('warta')]];
$metaTitle = Database::setting('homepage_title','Kwarcab Jepara');
require ROOT.'/templates/frontend/header.php';

$padMap = ['sm'=>'py-6','md'=>'py-10','lg'=>'py-14','xl'=>'py-20'];
$bgMap = ['white'=>'bg-white dark:bg-slate-800','slate'=>'bg-slate-100 dark:bg-slate-900','emerald-soft'=>'bg-emerald-50 dark:bg-emerald-950','emerald'=>'bg-emerald-700 text-white','dark'=>'bg-slate-900 text-white','gradient-emerald'=>'bg-gradient-to-r from-emerald-600 to-teal-600 text-white','gradient-indigo'=>'bg-gradient-to-r from-indigo-600 to-violet-600 text-white','gradient-sunset'=>'bg-gradient-to-r from-orange-500 to-rose-500 text-white','gradient-ocean'=>'bg-gradient-to-r from-sky-600 to-indigo-600 text-white','transparent'=>''];
$boxMap = ['default'=>'','card'=>'rounded-2xl border shadow-sm p-6 md:p-8 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100','minimal'=>'border-t-4 border-emerald-500 pt-8','gradient'=>'rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white p-8 shadow-lg','sunset'=>'rounded-2xl bg-gradient-to-r from-orange-500 to-rose-500 text-white p-8 shadow-lg','ocean'=>'rounded-2xl bg-gradient-to-r from-sky-600 to-indigo-600 text-white p-8 shadow-lg','dark'=>'rounded-2xl bg-slate-900 text-white p-8 shadow-lg','glass'=>'rounded-2xl bg-white/80 dark:bg-slate-800/80 backdrop-blur border p-8 shadow text-slate-900 dark:text-slate-100','bordered'=>'rounded-2xl border-2 border-emerald-300 p-8','outline'=>'rounded-2xl border-2 border-dashed border-slate-300 p-8','glow'=>'rounded-2xl p-8 bg-white dark:bg-slate-800 border border-emerald-200 shadow-[0_0_40px_rgba(16,185,129,.35)] text-slate-900 dark:text-slate-100','band'=>'border-y-4 border-emerald-600 py-8','soft'=>'rounded-2xl bg-slate-50 dark:bg-slate-800 p-8 text-slate-900 dark:text-slate-100','emerald-soft'=>'rounded-2xl bg-emerald-50 dark:bg-emerald-950 border border-emerald-100 p-8 text-slate-900 dark:text-slate-100','shadow'=>'rounded-2xl shadow-xl p-8 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100'];
$al = fn($a) => $a==='center' ? 'text-center mx-auto' : ($a==='right' ? 'text-right ml-auto' : 'text-left');
$btn = function($t,$u,$ghost=false,$target='_self') {
  if(!$t)return '';
  [$href,$auto]=Helper::menuUrl($u?:'#');
  $tgt=$target==='_blank'||$auto==='_blank'?' target="_blank" rel="noopener noreferrer"':'';
  return '<a href="'.Helper::e($href).'"'.$tgt.' class="'.($ghost?'border border-current px-5 py-2.5 rounded-xl hover:bg-white/10':'bg-emerald-600 text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-emerald-500').' inline-block mt-2 mr-2">'.Helper::e($t).'</a>';
};
$ctaBtnCls=function(string $style,bool $ghost=false,string $hover='auto'):string{
  $hv=in_array($hover,['auto','darken','lift','glow','zoom'],true)?$hover:'auto';
  $fx=$hv==='lift'?' cta-hv-lift':($hv==='glow'?' cta-hv-glow':($hv==='zoom'?' cta-hv-zoom':($hv==='darken'?' cta-hv-darken':'')));
  if($ghost)return 'border border-white/50 text-white px-5 py-2.5 rounded-xl hover:bg-white/15 inline-block mt-2 mr-2 font-semibold cta-btn'.$fx;
  return match($style){
    'emerald'=>'bg-emerald-600 text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-emerald-500 inline-block mt-2 mr-2 shadow cta-btn'.$fx,
    'dark'=>'bg-slate-900 text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-slate-700 inline-block mt-2 mr-2 shadow cta-btn'.$fx,
    'outline'=>'border-2 border-white text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-white hover:text-slate-900 inline-block mt-2 mr-2 cta-btn'.$fx,
    'glass'=>'bg-white/15 text-white border border-white/30 backdrop-blur px-5 py-2.5 rounded-xl font-semibold hover:bg-white/25 inline-block mt-2 mr-2 cta-btn'.$fx,
    default=>'bg-white text-slate-900 px-5 py-2.5 rounded-xl font-bold hover:bg-slate-100 inline-block mt-2 mr-2 shadow cta-btn'.$fx,
  };
};
$ctaBtns=function(array $s)use($ctaBtnCls):string{
  $style='white'; $align='center'; $hover='auto';
  try{ $bj=json_decode((string)($s['buttons_json']??''),true); if(is_array($bj)){ if(!empty($bj['cta_btn']))$style=$bj['cta_btn']; if(!empty($bj['cta_btn_hover']))$hover=$bj['cta_btn_hover']; if(!empty($bj['cta_align']))$align=$bj['cta_align']; } }catch(Throwable){}
  if(!in_array($style,['white','emerald','dark','outline','glass'],true))$style='white';
  $list=[];
  if(!empty($s['buttons_json'])){ $jb=json_decode($s['buttons_json'],true); if(is_array($jb))foreach($jb as $b){ if(is_array($b)&&(!empty($b['text'])||!empty($b['url'])))$list[]=$b; } }
  if(!$list){
    if(!empty($s['btn_text'])||!empty($s['btn_url']))$list[]=['text'=>$s['btn_text'],'url'=>$s['btn_url'],'target'=>$s['btn_target']??'_self'];
    if(!empty($s['btn2_text'])||!empty($s['btn2_url']))$list[]=['text'=>$s['btn2_text'],'url'=>$s['btn2_url'],'target'=>$s['btn2_target']??'_self'];
  }
  if(!$list)$list[]=['text'=>'Hubungi Kami','url'=>Helper::url('kontak'),'target'=>'_self'];
  $h='';
  foreach($list as $i=>$b){
    [$href,$auto]=Helper::menuUrl($b['url']??'#');
    $tgt=(($b['target']??'_self')==='_blank'||$auto==='_blank')?' target="_blank" rel="noopener noreferrer"':'';
    $h.='<a href="'.Helper::e($href).'"'.$tgt.' class="'.$ctaBtnCls($style,$i>0,$hover).'">'.Helper::e($b['text']??'').'</a>';
  }
  $wrap=$align==='left'?'mt-7 flex flex-wrap gap-3':'mt-7 flex flex-wrap justify-center gap-3';
  return '<div class="'.$wrap.'">'.$h.'</div>';
};
$head = fn($s) => (($s['title']??'')||($s['subtitle']??'')) ? '<div class="section-heading mb-6 '.$al($s['align']??'left').' max-w-2xl '.(($s['align']??'')==='center'?'mx-auto':'').'">'.($s['title']?'<h2 class="text-2xl md:text-3xl font-extrabold">'.Helper::e($s['title']).'</h2>':'').($s['subtitle']?'<p class="mt-2 opacity-80">'.Helper::e($s['subtitle']).'</p>':'').'</div>' : '';
$secBtns = function($s) use ($btn) {
  $list = [];
  if (!empty($s['buttons_json'])) { $jb = json_decode($s['buttons_json'], true); if (is_array($jb)) foreach ($jb as $b) { if (!empty($b['text']) || !empty($b['url'])) $list[] = $b; } }
  if (!$list) {
    if (!empty($s['btn_text']) || !empty($s['btn_url'])) $list[] = ['text' => $s['btn_text'], 'url' => $s['btn_url'], 'target' => $s['btn_target'] ?? '_self'];
    if (!empty($s['btn2_text']) || !empty($s['btn2_url'])) $list[] = ['text' => $s['btn2_text'], 'url' => $s['btn2_url'], 'target' => $s['btn2_target'] ?? '_self'];
  }
  $h = '';
  foreach ($list as $i => $b) $h .= $btn($b['text'] ?? '', $b['url'] ?? '', $i > 0, $b['target'] ?? '_self');
  return $h;
};

// Formatter judul modern dengan aksen warna hero
$heroTitleStyler = function(string $rawTitle): string {
  $rawTitle = trim($rawTitle);
  if ($rawTitle === '') $rawTitle = 'Membentuk Generasi Cerdas, Berkarakter, dan Berprestasi';
  if (str_contains($rawTitle, '<')) {
    return strip_tags($rawTitle, '<span><b><strong><em><i><mark><br><small>');
  }
  $words = preg_split('/(\s+)/u', $rawTitle, -1, PREG_SPLIT_DELIM_CAPTURE);
  $highlighted = false;
  $out = '';
  foreach ($words as $w) {
    $clean = trim($w, " ,.\t\n\r\0\x0B");
    if (!$highlighted && $clean !== '' && (preg_match('/^(cerdas|unggul|berkarakter|prestasi|berprestasi|kreatif|inovatif|mandiri|terdepan)$/i', $clean) || (count($words) >= 5 && str_contains($w, ',')))) {
      $out .= '<span class="hero-highlight font-black" style="color:var(--school-primary)!important">' . Helper::e($w) . '</span>';
      $highlighted = true;
    } else {
      $out .= Helper::e($w);
    }
  }
  return $out;
};

// Renderer tombol hero berikon modern (tombol 1: solid navy, tombol 2: putih border kuning)
$heroBtnsRenderer = function($s) {
  $list = [];
  if (is_array($s) && isset($s['buttons_json'])) {
    if (!empty($s['buttons_json'])) {
      $jb = json_decode((string)$s['buttons_json'], true);
      if (is_array($jb)) {
        foreach ($jb as $b) {
          if (!empty($b['text']) || !empty($b['url'])) $list[] = $b;
        }
      }
    }
    if (!$list) {
      if (!empty($s['btn_text']) || !empty($s['btn_url'])) $list[] = ['text' => $s['btn_text'], 'url' => $s['btn_url'], 'target' => $s['btn_target'] ?? '_self'];
      if (!empty($s['btn2_text']) || !empty($s['btn2_url'])) $list[] = ['text' => $s['btn2_text'], 'url' => $s['btn2_url'], 'target' => $s['btn2_target'] ?? '_self'];
    }
  } elseif (is_array($s)) {
    $list = $s;
  }
  if (!$list) {
    $list = [
      ['text' => 'Tentang Kami', 'url' => Helper::url('profil'), 'target' => '_self'],
      ['text' => 'PPDB ' . date('Y') . '/' . (date('Y')+1), 'url' => Helper::url('ppdb'), 'target' => '_self']
    ];
  }
  
  $getIcon = function(string $txt, int $idx): string {
    $lt = mb_strtolower($txt);
    if (str_contains($lt, 'tentang') || str_contains($lt, 'profil') || str_contains($lt, 'kami')) {
      return $idx === 0 ? '<i class="fa fa-school text-white/90 mr-2 text-sm"></i>' : '<i class="fa fa-school mr-2 text-sm" style="color:var(--school-accent,#f59e0b)"></i>';
    }
    if (str_contains($lt, 'ppdb') || str_contains($lt, 'daftar') || str_contains($lt, 'registrasi') || str_contains($lt, 'syarat') || str_contains($lt, 'biaya') || str_contains($lt, 'masuk')) {
      return $idx === 0 ? '<i class="fa-regular fa-file-lines text-white/90 mr-2 text-sm"></i>' : '<i class="fa-regular fa-file-lines mr-2 text-sm" style="color:var(--school-accent,#f59e0b)"></i>';
    }
    if (str_contains($lt, 'warta') || str_contains($lt, 'kegiatan') || str_contains($lt, 'artikel')) {
      return $idx === 0 ? '<i class="fa fa-newspaper text-white/90 mr-2 text-sm"></i>' : '<i class="fa fa-newspaper mr-2 text-sm" style="color:var(--school-accent,#f59e0b)"></i>';
    }
    if (str_contains($lt, 'kontak') || str_contains($lt, 'hubungi') || str_contains($lt, 'wa')) {
      return $idx === 0 ? '<i class="fa fa-phone text-white/90 mr-2 text-sm"></i>' : '<i class="fa fa-phone mr-2 text-sm" style="color:var(--school-accent,#f59e0b)"></i>';
    }
    return $idx === 0 ? '<i class="fa fa-compass text-white/90 mr-2 text-sm"></i>' : '<i class="fa-regular fa-star mr-2 text-sm" style="color:var(--school-accent,#f59e0b)"></i>';
  };

  $h = '';
  foreach ($list as $i => $b) {
    $txt = trim((string)($b['text'] ?? ''));
    if ($txt === '') continue;
    [$href, $auto] = Helper::menuUrl($b['url'] ?? '#');
    $tgt = (($b['target'] ?? '_self') === '_blank' || $auto === '_blank') ? ' target="_blank" rel="noopener noreferrer"' : '';
    $icon = $getIcon($txt, $i);

    if ($i === 0) {
      $cls = 'hero-btn-primary inline-flex items-center px-6 py-3.5 font-bold text-white shadow-lg transition transform hover:-translate-y-0.5 text-sm md:text-base';
      $styleAttr = 'style="background-color:var(--school-primary,#059669);border-radius:var(--school-radius,1rem);box-shadow:0 10px 25px -5px color-mix(in srgb,var(--school-primary,#059669),transparent 60%);"';
    } else {
      $cls = 'hero-btn-secondary inline-flex items-center px-6 py-3.5 font-bold bg-white/95 text-slate-800 border-2 dark:bg-slate-900/90 dark:text-white dark:hover:bg-slate-800 shadow-md transition transform hover:-translate-y-0.5 text-sm md:text-base';
      $styleAttr = 'style="border-color:var(--school-accent,#f59e0b);border-radius:var(--school-radius,1rem);"';
    }
    $h .= '<a href="' . Helper::e($href) . '"' . $tgt . ' class="' . $cls . '" ' . $styleAttr . '>' . $icon . '<span>' . Helper::e($txt) . '</span></a>';
  }
  return $h;
};

foreach ($secs as $s):
$type=$s['type']??'custom'; $lim=max(1,(int)($s['items_limit']??3)); $pad=$padMap[$s['padding']??'lg']??'py-14';
$fx=$s['effect']??'fade-up'; $fxCls=$fx==='none'?'fx-none':'fx fx-'.$fx;

if ($type==='hero'):
  $t = $s['title'] ?: 'Membentuk Generasi Cerdas, Berkarakter, dan Berprestasi';
  $st = $s['subtitle'] ?? 'Kami berkomitmen memberikan pendidikan berkualitas yang memadukan ilmu pengetahuan, nilai-nilai karakter, dan teknologi untuk masa depan yang lebih baik.';
  $heroImg = Helper::cover($s['image'] ?? '', 'hero-' . ($s['section_key'] ?? $t), 1600, 900);
  $hPos = in_array($s['align'] ?? 'left', ['left', 'right', 'center'], true) ? $s['align'] : 'left';
  $imgFx = $s['img_fx'] ?? 'none';
  $imgFxCls = in_array($imgFx, ['kenburns','kenburns-rev','zoom-slow','pan-left','pan-right','fade-zoom','float'], true) ? 'imgfx imgfx-'.$imgFx : 'fx-zoomimg';
?>
<section class="mobile-center-section relative overflow-hidden bg-slate-100 dark:bg-slate-950 text-slate-800 dark:text-white <?= $fxCls ?> fx-hero min-h-[78vh] md:min-h-[90vh] flex items-center">
  <img src="<?= Helper::e($heroImg) ?>" alt="<?= Helper::e(strip_tags($t)) ?>" fetchpriority="high" class="<?= $imgFxCls ?> absolute inset-0 w-full h-full object-cover <?= $hPos==='right'?'object-left':'object-right' ?>" loading="eager">
  
  <?php if ($hPos === 'right'): ?>
    <div class="absolute inset-0 bg-gradient-to-t md:bg-gradient-to-l from-white via-white/95 md:via-white/90 to-white/60 md:to-transparent dark:from-slate-950 dark:via-slate-950/95 md:dark:via-slate-950/90 dark:to-slate-950/60 md:dark:to-transparent"></div>
    <div class="absolute inset-0 bg-white/20 dark:bg-slate-950/30 backdrop-blur-[1px]"></div>
  <?php elseif ($hPos === 'center'): ?>
    <div class="absolute inset-0 bg-white/85 dark:bg-slate-950/85 backdrop-blur-[2px]"></div>
  <?php else: ?>
    <div class="absolute inset-0 bg-gradient-to-t md:bg-gradient-to-r from-white via-white/95 md:via-white/90 to-white/60 md:to-transparent dark:from-slate-950 dark:via-slate-950/95 md:dark:via-slate-950/90 dark:to-slate-950/60 md:dark:to-transparent"></div>
    <div class="absolute inset-0 bg-white/20 dark:bg-slate-950/30 backdrop-blur-[1px]"></div>
  <?php endif; ?>

  <div class="relative max-w-7xl mx-auto px-4 py-20 md:py-28 w-full">
    <div class="<?= $hPos === 'right' ? 'ml-auto mr-0 md:max-w-2xl lg:max-w-3xl text-left' : ($hPos === 'center' ? 'mx-auto max-w-3xl text-center' : 'mr-auto ml-0 md:max-w-2xl lg:max-w-3xl text-left') ?>">
      <h1 data-fx-item style="--fx-d:.05s" class="hero-title text-3xl sm:text-4xl md:text-5xl lg:text-[3.25rem] font-black text-slate-900 dark:text-white leading-[1.15] tracking-tight">
        <?= $heroTitleStyler($t) ?>
      </h1>
      <?php if (!empty($st)): ?>
        <p data-fx-item style="--fx-d:.2s" class="hero-subtitle mt-5 text-base sm:text-lg md:text-xl text-slate-700 dark:text-slate-300 leading-relaxed font-medium">
          <?= Helper::e($st) ?>
        </p>
      <?php endif; ?>
      <div data-fx-item style="--fx-d:.35s" class="mt-8 flex flex-wrap items-center gap-3 <?= $hPos === 'center' ? 'justify-center' : 'justify-start' ?>">
        <?= $heroBtnsRenderer($s) ?>
      </div>
    </div>
  </div>
</section>
<?php continue; endif;

if ($type==='carousel'):
  $myItems = $secSlides[$s['id'] ?? 0] ?? [];
  if (!$myItems && !empty($legacy)) { $myItems = array_map(fn($l) => ['heading' => $l['heading'] ?? '', 'subheading' => $l['subheading'] ?? '', 'image' => $l['image'] ?? '', 'cta_text' => $l['cta_text'] ?? '', 'cta_url' => $l['cta_url'] ?? '', 'cta2_text' => $l['cta2_text'] ?? '', 'cta2_url' => $l['cta2_url'] ?? ''], $legacy); }
  if (!$myItems) $myItems = [['heading' => $s['title'] ?: 'Membentuk Generasi Cerdas, Berkarakter, dan Berprestasi', 'subheading' => $s['subtitle'] ?? 'Kami berkomitmen memberikan pendidikan berkualitas yang memadukan ilmu pengetahuan, nilai-nilai karakter, dan teknologi untuk masa depan yang lebih baik.', 'image' => $s['image'] ?? '', 'cta_text' => $s['btn_text'] ?? 'Tentang Kami', 'cta_url' => $s['btn_url'] ?? Helper::url('profil'), 'cta2_text' => $s['btn2_text'] ?? 'PPDB 2026/2027', 'cta2_url' => $s['btn2_url'] ?? Helper::url('ppdb')]];
  $items = array_slice($myItems, 0, $lim);
  $hPos = in_array($s['align'] ?? 'left', ['left', 'right', 'center'], true) ? $s['align'] : 'left';
?>
<section class="mobile-center-section relative overflow-hidden bg-slate-100 dark:bg-slate-950 text-slate-800 dark:text-white <?= $fxCls ?> min-h-[78vh] md:min-h-[90vh] grid -mt-px" data-carousel>
<?php foreach($items as $i=>$sl): 
  $slImg = Helper::cover($sl['image'] ?? '', 'slide-' . ($sl['heading'] ?? $i), 1600, 900);
  $slBtns = [];
  if (!empty($sl['cta_text']) || !empty($sl['cta_url'])) $slBtns[] = ['text' => $sl['cta_text'] ?? 'Tentang Kami', 'url' => $sl['cta_url'] ?? '#', 'target' => '_self'];
  if (!empty($sl['cta2_text']) || !empty($sl['cta2_url'])) $slBtns[] = ['text' => $sl['cta2_text'] ?? '', 'url' => $sl['cta2_url'] ?? '#', 'target' => '_self'];
  if (!$slBtns && ($i === 0)) {
    $slBtns = [['text' => 'Tentang Kami', 'url' => Helper::url('profil'), 'target' => '_self'], ['text' => 'PPDB ' . date('Y') . '/' . (date('Y')+1), 'url' => Helper::url('ppdb'), 'target' => '_self']];
  }
?>
<div data-slide class="col-start-1 row-start-1 flex items-center transition-opacity duration-700 ease-out <?= $i ? 'opacity-0 pointer-events-none' : 'opacity-100' ?>">
  <img src="<?= Helper::e($slImg) ?>" alt="<?= Helper::e(strip_tags($sl['heading'] ?? '')) ?>" class="absolute inset-0 w-full h-full object-cover <?= $hPos==='right'?'object-left':'object-right' ?>" loading="<?= $i===0?'eager':'lazy' ?>">
  
  <?php if ($hPos === 'right'): ?>
    <div class="absolute inset-0 bg-gradient-to-t md:bg-gradient-to-l from-white via-white/95 md:via-white/90 to-white/60 md:to-transparent dark:from-slate-950 dark:via-slate-950/95 md:dark:via-slate-950/90 dark:to-slate-950/60 md:dark:to-transparent"></div>
    <div class="absolute inset-0 bg-white/20 dark:bg-slate-950/30 backdrop-blur-[1px]"></div>
  <?php elseif ($hPos === 'center'): ?>
    <div class="absolute inset-0 bg-white/85 dark:bg-slate-950/85 backdrop-blur-[2px]"></div>
  <?php else: ?>
    <div class="absolute inset-0 bg-gradient-to-t md:bg-gradient-to-r from-white via-white/95 md:via-white/90 to-white/60 md:to-transparent dark:from-slate-950 dark:via-slate-950/95 md:dark:via-slate-950/90 dark:to-slate-950/60 md:dark:to-transparent"></div>
    <div class="absolute inset-0 bg-white/20 dark:bg-slate-950/30 backdrop-blur-[1px]"></div>
  <?php endif; ?>

  <div class="relative max-w-7xl mx-auto px-4 py-20 md:py-28 w-full">
    <div class="<?= $hPos === 'right' ? 'ml-auto mr-0 md:max-w-2xl lg:max-w-3xl text-left' : ($hPos === 'center' ? 'mx-auto max-w-3xl text-center' : 'mr-auto ml-0 md:max-w-2xl lg:max-w-3xl text-left') ?>">
      <h2 class="hero-title text-3xl sm:text-4xl md:text-5xl lg:text-[3.25rem] font-black text-slate-900 dark:text-white leading-[1.15] tracking-tight">
        <?= $heroTitleStyler($sl['heading'] ?? '') ?>
      </h2>
      <?php if (!empty($sl['subheading'])): ?>
        <p class="hero-subtitle mt-5 text-base sm:text-lg md:text-xl text-slate-700 dark:text-slate-300 leading-relaxed font-medium">
          <?= Helper::e($sl['subheading']) ?>
        </p>
      <?php endif; ?>
      <?php if ($slBtns): ?>
        <div class="mt-8 flex flex-wrap items-center gap-3 <?= $hPos === 'center' ? 'justify-center' : 'justify-start' ?>">
          <?= $heroBtnsRenderer(['buttons_json' => json_encode($slBtns)]) ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>
<button data-prev aria-label="Sebelumnya" class="absolute left-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/80 hover:bg-white text-slate-800 shadow-md grid place-items-center transition z-10"><i class="fa fa-chevron-left"></i></button>
<button data-next aria-label="Berikutnya" class="absolute right-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/80 hover:bg-white text-slate-800 shadow-md grid place-items-center transition z-10"><i class="fa fa-chevron-right"></i></button>
<div class="absolute bottom-5 left-1/2 -translate-x-1/2 flex gap-2 z-10"><?php foreach($items as $i=>$x): ?><button data-dot aria-label="Slide <?= $i+1 ?>" class="w-3 h-3 rounded-full transition-all <?= $i?'bg-slate-400/50':'bg-emerald-600 w-8' ?>"></button><?php endforeach; ?></div>
</section>
<?php continue; endif;

$bg=$bgMap[$s['bg']??'white']??''; $box=$boxMap[$s['style']??'default']??''; $isCardBox=(($s['style']??'default')==='card');
$fx=$s['effect']??'fade-up'; $fxCls=$fx==='none'?'fx-none':'fx fx-'.$fx;
?>
<section class="mobile-center-section <?= $isCardBox?'':$pad.' '.$bg ?>"><div class="max-w-7xl mx-auto px-4"><div class="<?= $box ?> <?= $fxCls ?>">
<?= $type==='cta' ? '' : $head($s) ?>
<?php if($type==='sambutan'): $wFx=$s['img_fx']??'none'; $wCls=in_array($wFx,['kenburns','kenburns-rev','zoom-slow','pan-left','pan-right','fade-zoom','float'],true)?'imgfx imgfx-'.$wFx:''; $wHov=$s['img_hover']??'none'; $wHovCls=in_array($wHov,['zoom','zoom-rotate','bright','dark','gray','blur','slide-up'],true)?'imghov imghov-'.$wHov:''; $wPos=in_array($s['grid']??'left',['left','right','top'],true)?$s['grid']:'left'; $rawPhoto=trim((string)($s['img_size']??'rounded')); if($rawPhoto===''||$rawPhoto==='full')$rawPhoto='rounded'; $wPhoto=in_array($rawPhoto,['kotak','rounded','bulat','lingkaran','kartu','bingkai'],true)?$rawPhoto:'rounded'; $wText='default'; try{ $bjW=json_decode((string)($s['buttons_json']??''),true); if(is_array($bjW)&&!empty($bjW['wtext']))$wText=$bjW['wtext']; }catch(Throwable){} if(!in_array($wText,['default','card','quote','center'],true))$wText='default'; $wWrap=$wPos==='top'?'grid gap-4 md:gap-5 items-start max-w-2xl mx-auto text-center justify-items-center':($wPos==='right'?'grid md:grid-cols-[1fr_300px] gap-5 md:gap-6 items-center':'grid md:grid-cols-[300px_1fr] gap-5 md:gap-6 items-center'); $wTopBox='w-40 h-40 md:w-52 md:h-52'; $wTopImg='w-full h-full object-cover'; $wPhotoBox=$wPhoto==='lingkaran'?'rounded-full aspect-square w-56 h-56 md:w-64 md:h-64 mx-auto shrink-0 ring-4 ring-emerald-500 ring-offset-4 ring-offset-white dark:ring-offset-slate-800':($wPhoto==='kotak'?'rounded-none aspect-[4/5] w-full max-w-[300px] mx-auto':($wPhoto==='kartu'?'rounded-[2.5rem] w-full max-w-[300px] mx-auto overflow-visible bg-transparent border-0 p-0 shadow-none':($wPhoto==='bingkai'?'rounded-[2.5rem] ring-4 ring-emerald-500 ring-offset-4 ring-offset-white dark:ring-offset-slate-800 aspect-[4/5] w-full max-w-[300px] mx-auto':($wPhoto==='rounded'?'rounded-[2.5rem] aspect-[4/5] w-full max-w-[300px] mx-auto':'rounded-full aspect-[4/5] w-full max-w-[300px] mx-auto shrink-0')))); $wImgCls=$wPhoto==='lingkaran'?'rounded-full w-full h-full aspect-square object-cover':($wPhoto==='kotak'?'w-full aspect-[4/5] object-cover':($wPhoto==='kartu'?'rounded-[2rem] w-full aspect-[4/3] object-cover':($wPhoto==='rounded'?'rounded-[2.5rem] shadow w-full aspect-[4/5] object-cover':'rounded-full shadow w-full aspect-[4/5] object-cover'))); $wCopy=$wText==='card'?'rounded-2xl border bg-slate-50 dark:bg-slate-800/60 p-5 md:p-6 text-left':($wText==='quote'?'border-l-4 border-emerald-500 pl-5 text-left italic':''); $wCopyAl=$wPos==='top'||$wText==='center'?'text-center mx-auto max-w-2xl':''; $wMsgAl=$wPos==='top'||$wText==='center'?'text-center':'text-justify'; $wRad=$wPhoto==='lingkaran'||$wPhoto==='bulat'?'border-radius:9999px!important;':($wPhoto==='kotak'?'border-radius:0!important;':'border-radius:2.5rem!important;'); ?>
<div class="welcome-content <?= $wWrap ?>">
<?php if($wPos==='top'): $wTopPhotoBox=$wPhoto==='kotak'?'rounded-none':($wPhoto==='kartu'||$wPhoto==='bingkai'||$wPhoto==='rounded'?'rounded-[1.5rem]':'rounded-full'); $wTopExtra=$wPhoto==='kartu'?'':($wPhoto==='bingkai'?' ring-4 ring-emerald-500 ring-offset-4 ring-offset-white dark:ring-offset-slate-800':' shadow-lg'); ?>
<div class="welcome-photo flex justify-center overflow-hidden <?= $wTopPhotoBox.$wTopExtra ?> <?= $wHovCls ?> <?= $wTopBox ?>" style="<?= $wRad ?>"><?php $pp=!empty($profile['principal_photo'])?Helper::upload($profile['principal_photo']):Helper::dummy('pimpinan',600,700); ?><img src="<?= Helper::e($pp) ?>" alt="Foto Pimpinan" class="<?= $wCls ?> <?= $wTopImg ?> imghov-welcome" style="<?= $wRad ?>" loading="lazy"></div>
<div class="welcome-copy <?= $wCopy ?> <?= $wCopyAl ?>"><p class="font-bold text-sm uppercase text-emerald-600">Sambutan</p><h3 class="text-xl md:text-2xl font-bold"><?= Helper::e($profile['principal_name']??'-') ?></h3><p class="text-sm opacity-70"><?= Helper::e($profile['principal_title']??'Ketua Kwarcab') ?></p><div class="welcome-message mt-2 opacity-90 <?= $wMsgAl ?> text-sm leading-relaxed"><?= $profile['principal_greeting']??'Selamat datang.' ?></div></div>
<?php elseif($wPos==='right'): ?>
<div class="welcome-copy <?= $wCopy ?> <?= $wCopyAl ?>"><p class="font-bold text-sm uppercase text-emerald-600">Sambutan</p><h3 class="text-2xl font-bold"><?= Helper::e($profile['principal_name']??'-') ?></h3><p class="text-sm opacity-70"><?= Helper::e($profile['principal_title']??'Ketua Kwarcab') ?></p><div class="welcome-message mt-2 opacity-90 <?= $wMsgAl ?> text-sm leading-relaxed"><?= $profile['principal_greeting']??'Selamat datang.' ?></div></div>
<div class="welcome-photo flex justify-center overflow-hidden <?= $wPhotoBox ?> <?= $wHovCls ?> order-first md:order-last" style="<?= $wRad ?>"><?php $pp=!empty($profile['principal_photo'])?Helper::upload($profile['principal_photo']):Helper::dummy('pimpinan',600,700); ?><img src="<?= Helper::e($pp) ?>" alt="Foto Pimpinan" class="<?= $wCls ?> <?= $wImgCls ?> imghov-welcome" style="<?= $wRad ?>" loading="lazy"></div>
<?php else: ?>
<div class="welcome-photo flex justify-center overflow-hidden <?= $wPhotoBox ?> <?= $wHovCls ?>" style="<?= $wRad ?>"><?php $pp=!empty($profile['principal_photo'])?Helper::upload($profile['principal_photo']):Helper::dummy('pimpinan',600,700); ?><img src="<?= Helper::e($pp) ?>" alt="Foto Pimpinan" class="<?= $wCls ?> <?= $wImgCls ?> imghov-welcome" style="<?= $wRad ?>" loading="lazy"></div>
<div class="welcome-copy <?= $wCopy ?> <?= $wCopyAl ?>"><p class="font-bold text-sm uppercase text-emerald-600">Sambutan</p><h3 class="text-2xl font-bold"><?= Helper::e($profile['principal_name']??'-') ?></h3><p class="text-sm opacity-70"><?= Helper::e($profile['principal_title']??'Ketua Kwarcab') ?></p><div class="welcome-message mt-2 opacity-90 <?= $wMsgAl ?> text-sm leading-relaxed"><?= $profile['principal_greeting']??'Selamat datang.' ?></div></div>
<?php endif; ?>
</div>
<?php elseif($type==='statistik'): try{ $stats=$db->query("SELECT * FROM statistics WHERE is_active=1 ORDER BY sort_order,id")->fetchAll(); foreach($stats as &$stt){ $lv=Helper::liveStat((string)($stt['name']??'')); if($lv!==null) $stt['value']=$lv; } unset($stt); }catch(Throwable){ $stats=[]; } $stGrid=$s['grid']??'cards-4'; $stCols=$stGrid==='cards-2'?'grid-cols-2':($stGrid==='cards-3'?'grid-cols-2 sm:grid-cols-3':($stGrid==='cards-5'?'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5':($stGrid==='cards-6'?'grid-cols-2 sm:grid-cols-3 lg:grid-cols-6':'grid-cols-2 sm:grid-cols-4'))); ?>
<?php if(!$stats): ?><p class="opacity-70 text-sm">Belum ada data. Tambah via Kwarcab &gt; Data Pramuka.</p><?php else: ?>
<div class="grid <?= $stCols ?> gap-3">
<?php $gradMap=['from-emerald-500 to-teal-600'=>'#10b981,#0d9488','from-sky-500 to-indigo-600'=>'#0ea5e9,#4f46e5','from-amber-500 to-orange-600'=>'#f59e0b,#ea580c','from-violet-500 to-fuchsia-600'=>'#8b5cf6,#c026d3','from-rose-500 to-pink-600'=>'#f43f5e,#db2777','from-yellow-400 to-amber-500'=>'#facc15,#f59e0b','from-amber-800 to-yellow-900'=>'#92400e,#713f12','from-slate-600 to-slate-800'=>'#475569,#1e293b']; foreach($stats as $stt): $gk=(string)($stt['gradient']??'from-emerald-500 to-teal-600'); $gc=$gradMap[$gk]??$gradMap['from-emerald-500 to-teal-600']; $ic=Helper::e($stt['icon']??'fa-chart-simple'); $suf=Helper::e($stt['suffix']??''); ?>
<div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br <?= Helper::e($gk) ?> text-white px-4 py-5 min-h-[112px] flex items-center card-hover shadow-sm" style="background:linear-gradient(to bottom right,<?= $gc ?>)">
  <span class="absolute -right-4 -top-4 w-16 h-16 rounded-full bg-white/10 group-hover:scale-110 transition-transform duration-500"></span>
  <div class="relative flex items-center gap-3 w-full">
    <span class="w-11 h-11 shrink-0 rounded-xl bg-white/20 grid place-items-center text-base ring-1 ring-white/20"><i class="fa <?= $ic ?>"></i></span>
    <div class="min-w-0">
      <p class="text-2xl font-extrabold leading-none tracking-tight"><span data-count="<?= (int)$stt['value'] ?>" data-suffix="<?= $suf ?>">0</span></p>
      <p class="text-sm font-bold text-white/95 mt-1.5 leading-snug"><?= Helper::e($stt['name']) ?></p>
    </div>
  </div>
</div><?php endforeach; ?>
</div><?php endif; ?>
<?php elseif($type==='warta'): $grid=$s['grid']??'cards-3'; $gcols=preg_match('/^cards-(\d+)$/',$grid,$gm)?(int)$gm[1]:0; $effLim=($gcols>0?max($lim,$gcols):$lim); $rows=array_slice($postsAll,0,$effLim); ?>
<?php if(!$rows): ?><p class="opacity-70 text-sm">Belum ada warta</p>
<?php elseif($grid==='featured'): $f=array_shift($rows); $fc=Helper::cover($f['featured_image']??'', 'warta-'.$f['slug'], 1000, 600); ?>
<div class="grid md:grid-cols-2 gap-4">
<a href="<?= Helper::url('warta/'.$f['slug']) ?>" class="relative rounded-3xl overflow-hidden min-h-[320px] flex items-end card-hover group">
<img src="<?= Helper::e($fc) ?>" alt="<?= Helper::e($f['title']) ?>" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy">
<span class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/30 to-transparent"></span>
<span class="relative p-5 block"><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500 text-white"><?= Helper::e($f['cat']??'Warta') ?></span>
<span class="block font-extrabold text-white text-xl mt-2"><?= Helper::e($f['title']) ?></span>
<span class="block text-xs text-slate-300 mt-1"><?= Helper::tgl($f['published_at']??$f['created_at']) ?> • <?= Helper::e(Helper::excerpt($f['excerpt']?:$f['content'],90)) ?></span></span></a>
<div class="grid gap-3"><?php foreach($rows as $p): $cv=Helper::cover($p['featured_image']??'', 'warta-'.$p['slug'], 400, 260); ?>
<a href="<?= Helper::url('warta/'.$p['slug']) ?>" class="flex gap-3 rounded-2xl border overflow-hidden bg-white dark:bg-slate-800 card-hover p-2.5">
<img src="<?= Helper::e($cv) ?>" alt="<?= Helper::e($p['title']) ?>" class="w-28 h-20 rounded-xl object-cover shrink-0" loading="lazy">
<span class="min-w-0"><span class="block font-bold text-sm line-clamp-2"><?= Helper::e($p['title']) ?></span><span class="block text-[11px] opacity-60 mt-1"><?= Helper::e($f['cat']??$p['cat']??'Warta') ?> • <?= Helper::tgl($p['published_at']??$p['created_at']) ?></span></span></a>
<?php endforeach; ?></div></div>
<?php elseif($grid==='magazine'): $lead=array_shift($rows); $leadImg=Helper::cover($lead['featured_image']??'', 'warta-'.$lead['slug'], 1000, 700); ?>
<div class="grid lg:grid-cols-5 gap-4"><a href="<?= Helper::url('warta/'.$lead['slug']) ?>" class="lg:col-span-3 lg:row-span-2 relative min-h-[360px] rounded-3xl overflow-hidden group card-hover"><img src="<?= Helper::e($leadImg) ?>" alt="<?= Helper::e($lead['title']) ?>" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-700"><span class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/25 to-transparent"></span><span class="absolute bottom-0 p-6 text-white"><span class="text-[10px] font-bold bg-emerald-600 px-2 py-1 rounded-full"><?= Helper::e($lead['cat']??'Warta') ?></span><strong class="block text-2xl md:text-3xl mt-3 leading-tight"><?= Helper::e($lead['title']) ?></strong><small class="block mt-2 text-slate-300"><?= Helper::tgl($lead['published_at']??$lead['created_at']) ?></small></span></a><div class="lg:col-span-2 grid gap-4"><?php foreach($rows as $p): $cv=Helper::cover($p['featured_image']??'', 'warta-'.$p['slug'],500,300); ?><a href="<?= Helper::url('warta/'.$p['slug']) ?>" class="flex gap-3 rounded-2xl border bg-white dark:bg-slate-800 p-2.5 card-hover"><img src="<?= Helper::e($cv) ?>" alt="<?= Helper::e($p['title']) ?>" class="w-28 h-24 rounded-xl object-cover"><span class="min-w-0"><small class="text-emerald-600 font-bold"><?= Helper::e($p['cat']??'Warta') ?></small><b class="block line-clamp-2 mt-1"><?= Helper::e($p['title']) ?></b><small class="text-slate-400"><?= Helper::tgl($p['published_at']??$p['created_at']) ?></small></span></a><?php endforeach; ?></div></div>
<?php elseif($grid==='masonry'): ?>
<div class="columns-1 sm:columns-2 lg:columns-3 gap-4"><?php foreach($rows as $i=>$p): $cv=Helper::cover($p['featured_image']??'', 'warta-'.$p['slug'],700,600); ?><article class="break-inside-avoid mb-4 rounded-2xl border overflow-hidden bg-white dark:bg-slate-800 card-hover"><img src="<?= Helper::e($cv) ?>" alt="<?= Helper::e($p['title']) ?>" class="w-full object-cover <?= $i%3===0?'h-64':($i%3===1?'h-44':'h-52') ?>"><div class="p-4"><small class="text-emerald-600 font-bold"><?= Helper::e($p['cat']??'Warta') ?></small><h3 class="font-bold mt-1"><?= Helper::e($p['title']) ?></h3><p class="text-xs text-slate-500 mt-2"><?= Helper::e(Helper::excerpt($p['excerpt']?:$p['content'],90)) ?></p></div></article><?php endforeach; ?></div>
<?php elseif($grid==='horizontal'): ?>
<div class="grid md:grid-cols-2 gap-4"><?php foreach($rows as $p): $cv=Helper::cover($p['featured_image']??'', 'warta-'.$p['slug'],500,400); ?><a href="<?= Helper::url('warta/'.$p['slug']) ?>" class="grid grid-cols-[120px_1fr] sm:grid-cols-[180px_1fr] rounded-2xl border overflow-hidden bg-white dark:bg-slate-800 card-hover"><img src="<?= Helper::e($cv) ?>" alt="<?= Helper::e($p['title']) ?>" class="w-full h-full min-h-36 object-cover"><span class="p-4"><small class="text-emerald-600 font-bold"><?= Helper::e($p['cat']??'Warta') ?></small><b class="block mt-1 line-clamp-2"><?= Helper::e($p['title']) ?></b><small class="block text-slate-400 mt-2"><?= Helper::tgl($p['published_at']??$p['created_at']) ?></small></span></a><?php endforeach; ?></div>
<?php elseif($grid==='timeline'): ?>
<div class="relative ml-3 md:ml-6 border-l-2 border-emerald-200 space-y-5"><?php foreach($rows as $p): ?><article class="relative pl-7"><span class="absolute -left-[9px] top-2 w-4 h-4 rounded-full bg-emerald-600 ring-4 ring-white dark:ring-slate-900"></span><div class="rounded-2xl border bg-white dark:bg-slate-800 p-4 card-hover"><small class="text-emerald-600 font-bold"><?= Helper::tgl($p['published_at']??$p['created_at']) ?> &bull; <?= Helper::e($p['cat']??'Warta') ?></small><h3 class="font-bold text-lg mt-1"><?= Helper::e($p['title']) ?></h3><p class="text-sm text-slate-500 mt-1"><?= Helper::e(Helper::excerpt($p['excerpt']?:$p['content'],120)) ?></p><a href="<?= Helper::url('warta/'.$p['slug']) ?>" class="inline-block text-emerald-600 text-sm font-bold mt-2">Baca selengkapnya &rarr;</a></div></article><?php endforeach; ?></div>
<?php elseif($grid==='list'): ?>
<div class="grid gap-2.5"><?php foreach($rows as $p): $cv=Helper::cover($p['featured_image']??'', 'warta-'.$p['slug'], 400, 260); ?>
<a href="<?= Helper::url('warta/'.$p['slug']) ?>" class="flex gap-3.5 items-center rounded-2xl border bg-white dark:bg-slate-800 p-3 card-hover">
<img src="<?= Helper::e($cv) ?>" alt="<?= Helper::e($p['title']) ?>" class="w-24 h-24 md:w-28 md:h-24 rounded-xl object-cover shrink-0" loading="lazy">
<span class="min-w-0 flex-1"><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-200"><?= Helper::e($p['cat']??'Warta') ?></span>
<span class="block font-bold mt-1 line-clamp-2"><?= Helper::e($p['title']) ?></span>
<span class="block text-xs opacity-60 mt-0.5"><?= Helper::tgl($p['published_at']??$p['created_at']) ?> • <?= Helper::e(Helper::excerpt($p['excerpt']?:$p['content'],80)) ?></span></span>
<span class="text-emerald-600 font-bold text-sm shrink-0 hidden sm:block">→</span></a>
<?php endforeach; ?></div>
<?php elseif($grid==='overlay'): ?>
<div class="grid sm:grid-cols-2 <?= count($rows)>3?'lg:grid-cols-4':'md:grid-cols-3' ?> gap-4"><?php foreach($rows as $p): $cv=Helper::cover($p['featured_image']??'', 'warta-'.$p['slug'], 800, 600); ?>
<a href="<?= Helper::url('warta/'.$p['slug']) ?>" class="relative rounded-3xl overflow-hidden h-64 card-hover group">
<img src="<?= Helper::e($cv) ?>" alt="<?= Helper::e($p['title']) ?>" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy">
<span class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/20 to-transparent"></span>
<span class="absolute bottom-0 p-4 block"><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white/20 text-white backdrop-blur"><?= Helper::e($p['cat']??'Warta') ?></span>
<span class="block font-bold text-white mt-1.5 line-clamp-2"><?= Helper::e($p['title']) ?></span>
<span class="block text-[11px] text-slate-300 mt-1"><?= Helper::tgl($p['published_at']??$p['created_at']) ?></span></span></a>
<?php endforeach; ?></div>
<?php elseif($grid==='minimal'): ?>
<div class="divide-y divide-slate-200 dark:divide-slate-700 border-y"><?php foreach($rows as $p): ?>
<a href="<?= Helper::url('warta/'.$p['slug']) ?>" class="flex items-baseline gap-3 py-3.5 group">
<span class="text-xs font-mono text-slate-400 shrink-0"><?= Helper::tgl($p['published_at']??$p['created_at']) ?></span>
<span class="font-bold flex-1 group-hover:text-emerald-600 transition-colors"><?= Helper::e($p['title']) ?></span>
<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-700 shrink-0"><?= Helper::e($p['cat']??'Warta') ?></span>
<span class="text-emerald-600 font-bold group-hover:translate-x-1 transition-transform">→</span></a>
<?php endforeach; ?></div>
<?php elseif(in_array($grid,['cards-2','cards-3','cards-4','cards-5','cards-6'],true)): $cc=$grid==='cards-2'?'md:grid-cols-2':($grid==='cards-4'?'sm:grid-cols-2 lg:grid-cols-4':($grid==='cards-5'?'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5':($grid==='cards-6'?'grid-cols-2 sm:grid-cols-3 lg:grid-cols-6':'md:grid-cols-3'))); $hh=in_array($grid,['cards-4','cards-5','cards-6'],true)?'h-36':'h-44'; ?>
<div class="grid <?= $cc ?> gap-4"><?php foreach($rows as $p): $cv=Helper::cover($p['featured_image']??'', 'warta-'.$p['slug'], 800, 500); ?>
<article class="rounded-2xl border overflow-hidden card-hover bg-white dark:bg-slate-800"><img src="<?= Helper::e($cv) ?>" alt="<?= Helper::e($p['title']) ?>" class="<?= $hh ?> w-full object-cover" loading="lazy">
<div class="p-4"><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-200"><?= Helper::e($p['cat']??'Warta') ?></span>
<h3 class="font-bold mt-2 line-clamp-2"><?= Helper::e($p['title']) ?></h3><p class="text-xs opacity-60 mt-1"><?= Helper::tgl($p['published_at']??$p['created_at']) ?></p><a href="<?= Helper::url('warta/'.$p['slug']) ?>" class="text-emerald-600 text-sm font-semibold mt-2 inline-block">Baca →</a></div></article>
<?php endforeach; ?></div>
<?php else: ?>
<div class="grid md:grid-cols-3 gap-4"><?php foreach($rows as $p): $cv=Helper::cover($p['featured_image']??'', 'warta-'.$p['slug'], 800, 500); ?>
<article class="rounded-2xl border overflow-hidden card-hover bg-white dark:bg-slate-800"><img src="<?= Helper::e($cv) ?>" alt="<?= Helper::e($p['title']) ?>" class="h-44 w-full object-cover" loading="lazy">
<div class="p-4"><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-200"><?= Helper::e($p['cat']??'Warta') ?></span>
<h3 class="font-bold mt-2 line-clamp-2"><?= Helper::e($p['title']) ?></h3><p class="text-xs opacity-60 mt-1"><?= Helper::tgl($p['published_at']??$p['created_at']) ?></p><a href="<?= Helper::url('warta/'.$p['slug']) ?>" class="text-emerald-600 text-sm font-semibold mt-2 inline-block">Baca →</a></div></article>
<?php endforeach; ?></div>
<?php endif; ?>
<?php elseif($type==='agenda'): $rows=array_slice($agendas,0,$lim); $blnA=[1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des']; $today=date('Y-m-d'); ?>
<div class="flex flex-wrap items-center justify-between gap-2 mb-3"><div class="flex items-center gap-2"><?php if(empty($s['title'])): ?><h3 class="font-extrabold text-lg text-slate-900 dark:text-slate-100"><i class="fa fa-calendar-days text-violet-500 mr-1.5"></i>Agenda Terdekat</h3><?php endif; ?><span class="text-xs bg-violet-100 dark:bg-violet-900 text-violet-800 dark:text-violet-200 px-2.5 py-0.5 rounded-full font-bold"><?= count($rows) ?> agenda</span></div><a href="<?= Helper::url('agenda') ?>" class="text-xs text-emerald-600 dark:text-emerald-400 font-bold hover:underline">Semua Agenda →</a></div>
<?php if(!$rows): ?><div class="relative pl-6 md:pl-8"><div class="absolute left-[11px] md:left-[15px] top-2 bottom-2 w-px bg-slate-200 dark:bg-slate-700"></div><div class="relative"><span class="absolute -left-6 md:-left-8 top-5 w-[22px] h-[22px] md:w-[30px] md:h-[30px] rounded-full bg-slate-300 dark:bg-slate-600 border-4 border-white dark:border-slate-950"></span><div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-2xl px-4 py-4 text-slate-800 dark:text-slate-100"><div class="flex gap-3 items-start"><span class="w-14 shrink-0 text-center bg-slate-50 dark:bg-slate-700 border dark:border-slate-600 rounded-xl py-2"><span class="block text-sm font-extrabold text-violet-600 uppercase leading-tight"><?= $blnA[(int)date('n')] ?></span><span class="block text-[11px] font-bold text-slate-500 mt-0.5"><?= date('Y') ?></span></span><span class="min-w-0 flex-1"><b class="text-base block text-slate-900 dark:text-slate-100">Belum ada agenda</b><span class="text-sm text-slate-500 block mt-1">Agenda akan tampil di sini setelah ditambahkan admin.</span></span></div></div></div></div><?php else: ?><div class="relative pl-6 md:pl-8"><div class="absolute left-[11px] md:left-[15px] top-2 bottom-2 w-px bg-gradient-to-b from-violet-300 via-slate-200 to-slate-200 dark:from-violet-700 dark:via-slate-700 dark:to-slate-700"></div><div class="grid gap-4"><?php foreach($rows as $a): $edEnd=(($a['end_date']??'')!=='')?$a['end_date']:$a['event_date']; $dd=(int)floor((strtotime($a['event_date'])-strtotime($today))/86400); $ddEnd=(int)floor((strtotime($edEnd)-strtotime($today))/86400); $when=$ddEnd<0?'Selesai':(($dd<=0&&$ddEnd>=0)?'Berlangsung':($dd===1?'Besok':($dd<=0?'Hari ini':"H-$dd"))); $dot=!($ddEnd<0)?(($dd<=0&&$ddEnd>=0)?'bg-emerald-500 ring-4 ring-emerald-100 dark:ring-emerald-900':'bg-violet-500 ring-4 ring-violet-100 dark:ring-violet-900'):'bg-slate-400'; ?>
<article class="relative">
<span class="absolute -left-6 md:-left-8 top-5 w-[22px] h-[22px] md:w-[30px] md:h-[30px] rounded-full <?= $dot ?> border-4 border-white dark:border-slate-950 shadow-sm"></span>
<div class="flex gap-3 items-start border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-2xl px-4 py-4 card-hover text-slate-800 dark:text-slate-100 <?= $ddEnd<0?'opacity-75':'' ?>">
<span class="w-14 shrink-0 text-center bg-slate-50 dark:bg-slate-700 border dark:border-slate-600 rounded-xl py-2"><span class="block text-2xl font-extrabold text-violet-600 leading-none"><?= date('d',strtotime($a['event_date'])) ?></span><span class="block text-[10px] font-bold text-slate-500 uppercase mt-1"><?= $blnA[(int)date('n',strtotime($a['event_date']))] ?></span></span>
<span class="min-w-0 flex-1"><b class="text-base md:text-lg block truncate text-slate-900 dark:text-slate-100"><?= Helper::e($a['title']) ?></b>
<span class="text-xs md:text-sm text-slate-500 block mt-1"><i class="fa fa-calendar-day mr-1 text-violet-500"></i><?= Helper::tgl($a['event_date']) ?><?= ($edEnd!==$a['event_date'])?' – '.Helper::tgl($edEnd):'' ?> • <i class="fa fa-location-dot mr-1 text-violet-500"></i><?= Helper::e($a['location']?:'Lokasi TBD') ?><?php if(!empty($a['start_time'])): ?> • <i class="fa fa-clock mr-1 text-violet-500"></i><?= Helper::e($a['start_time']) ?><?php endif; ?></span>
<?php if(!empty($a['description'])): ?><span class="text-sm text-slate-500 block truncate mt-1"><?= Helper::e($a['description']) ?></span><?php endif; ?></span>
<span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full shrink-0 <?= $ddEnd<0?'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300':(($dd<=0&&$ddEnd>=0)?'bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-200':($dd===0?'bg-red-500 text-white animate-pulse':'bg-violet-100 dark:bg-violet-900 text-violet-700 dark:text-violet-200')) ?>"><?= $when ?></span>
</div>
</article>
<?php endforeach; ?></div></div><?php endif; ?>
<?php elseif($type==='pengumuman'): $rows=array_slice($ann,0,$lim); ?>
<div class="flex flex-wrap items-center justify-between gap-2 mb-3"><div class="flex items-center gap-2"><?php if(empty($s['title'])): ?><h3 class="font-extrabold text-lg text-slate-900 dark:text-slate-100"><i class="fa fa-bullhorn text-emerald-500 mr-1.5"></i>Pengumuman Terbaru</h3><?php endif; ?><span class="text-xs bg-emerald-100 dark:bg-emerald-900 text-emerald-800 dark:text-emerald-200 px-2.5 py-0.5 rounded-full font-bold"><?= count($rows) ?> info</span></div><a href="<?= Helper::url('pengumuman') ?>" class="text-xs text-emerald-600 dark:text-emerald-400 font-bold hover:underline">Semua Pengumuman →</a></div>
<?php if(!$rows): ?><p class="opacity-70 text-sm">Belum ada pengumuman</p><?php else: ?><div class="grid gap-2.5"><?php foreach($rows as $i=>$a): $hasFile=!empty($a['attachment']); $adt=$a['published_at']??$a['created_at']; $ahref=$hasFile?((str_starts_with($a['attachment'],'http')?$a['attachment']:Helper::url(ltrim($a['attachment'],'/')))) :''; ?>
<button type="button" data-ann="<?= Helper::e(base64_encode(json_encode(['title'=>$a['title'],'date'=>Helper::ago($adt).' | '.Helper::tgl($adt),'content'=>$a['content']??'','file'=>$ahref,'isNew'=>$i===0],JSON_UNESCAPED_UNICODE))) ?>" class="announcement-card group text-left w-full flex min-w-0 overflow-hidden gap-2 sm:gap-2.5 items-start border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-2xl px-3 sm:px-3.5 py-3 card-hover hover:border-emerald-300">
<span class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl grid place-items-center shrink-0 text-white <?= $i===0?'bg-gradient-to-b from-amber-400 to-orange-500':'bg-gradient-to-b from-emerald-500 to-teal-600' ?>"><i class="fa <?= $i===0?'fa-star':'fa-bullhorn' ?> text-sm"></i></span>
<span class="min-w-0 max-w-full flex-1 overflow-hidden">
<span class="font-extrabold text-sm text-slate-900 dark:text-white leading-snug block"><?= Helper::e(trim($a['title'])?:'(Tanpa judul)') ?></span>
<span class="flex flex-wrap items-center gap-1.5 mt-1"><?php if($i===0): ?><span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">TERBARU</span><?php endif; ?><?php if($hasFile): ?><span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-100 text-sky-700"><i class="fa fa-paperclip mr-0.5"></i>Lampiran</span><?php endif; ?></span>
<span class="text-[11px] text-slate-400 block mt-1"><i class="fa fa-clock mr-1"></i><?= Helper::e(Helper::ago($adt)) ?> • <?= Helper::e(Helper::tgl($adt)) ?></span>
<span class="text-xs font-semibold text-slate-700 dark:text-slate-200 block mt-1.5 line-clamp-2 break-words [overflow-wrap:anywhere]"><?= Helper::e(Helper::excerpt(strip_tags($a['content']??''),110)) ?></span>
<span class="mt-2 inline-flex items-center gap-1.5 text-xs font-extrabold text-white bg-gradient-to-r from-emerald-500 to-teal-600 px-3 py-1.5 rounded-xl shadow group-hover:gap-2.5 transition-all"><i class="fa fa-hand-pointer"></i>Klik untuk info lengkap</span></span>
<span class="self-center shrink-0 w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 grid place-items-center group-hover:bg-emerald-600 group-hover:text-white transition"><i class="fa fa-chevron-right text-xs"></i></span></button>
<?php endforeach; ?></div><?php endif; ?>
<?php elseif($type==='galeri'): $galAnim=$s['img_fx']??'none'; $galBubble=($s['img_hover']??'none')==='bubble'; $galSizeRaw=$s['img_size']??'normal'; $galSpeed=strtok($galSizeRaw,'|')?:'normal'; if(!in_array($galSpeed,['slow','normal','fast'],true))$galSpeed='normal'; $galPhoto=explode('|',$galSizeRaw)[1]??'md'; if(!in_array($galPhoto,['sm','md','lg'],true))$galPhoto='md'; $galH=$galPhoto==='sm'?'h-32':($galPhoto==='lg'?'h-56':'h-40'); $galW=$galPhoto==='lg'?'w-80':($galPhoto==='sm'?'w-52':'w-64'); $galDur=$galSpeed==='fast'?'14s':($galSpeed==='slow'?'42s':'26s'); $galNeed=in_array($galAnim,['marquee','marquee-alt'],true)?max(4,$lim):$lim; $rows=array_slice($galImgs,0,$galNeed); $galGrid=$s['grid']??'cards-4'; $galCols=$galGrid==='cards-2'?'grid-cols-2':($galGrid==='cards-3'?'grid-cols-2 md:grid-cols-3':($galGrid==='cards-5'?'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5':($galGrid==='cards-6'?'grid-cols-2 sm:grid-cols-3 lg:grid-cols-6':'grid-cols-2 md:grid-cols-4'))); ?>
<?php if(in_array($galAnim,['marquee','marquee-alt'],true)&&count($rows)>=2): $galDup=array_merge($rows,$rows); ?>
<style>@keyframes galSld{from{transform:translateX(0)}to{transform:translateX(-50%)}}#galWrap<?= (int)$s['id'] ?>{overflow-x:clip;overflow-y:visible;padding:2rem 2rem 3.2rem;margin:-1rem -1rem -1.6rem;mask-image:linear-gradient(to right,transparent,#000 10%,#000 90%,transparent)}#galTrk<?= (int)$s['id'] ?>{display:flex;gap:1.25rem;width:max-content;padding:1rem 1rem 1.4rem;animation:galSld <?= $galDur ?> linear infinite<?= $galAnim==='marquee-alt'?' reverse':'' ?>}#galTrk<?= (int)$s['id'] ?>:hover{animation-play-state:paused}#galWrap<?= (int)$s['id'] ?> img{transition:transform .4s ease,box-shadow .4s ease,filter .4s ease}#galWrap<?= (int)$s['id'] ?> img.gal-glow{position:relative;transform:scale(1.12);box-shadow:0 10px 20px rgba(16,185,129,.28),0 18px 30px -12px rgba(15,23,42,.25),0 0 0 3px rgba(255,255,255,.95),0 0 28px rgba(16,185,129,.45);filter:saturate(1.12) brightness(1.05);z-index:5}</style>
<div id="galWrap<?= (int)$s['id'] ?>" data-galwrap data-glow="<?= $galBubble?'1':'0' ?>" data-dur="<?= (int)filter_var($galDur,FILTER_SANITIZE_NUMBER_INT) ?>" data-dir="<?= $galAnim==='marquee-alt'?'rev':'fwd' ?>"><div id="galTrk<?= (int)$s['id'] ?>" data-galtrack><?php foreach($galDup as $gi=>$g): ?><img src="<?= Helper::url($g['filepath']) ?>" alt="<?= Helper::e($g['caption']??$g['gtitle']) ?>" data-lightbox loading="lazy" class="<?= $galH ?> <?= $galW ?> shrink-0 object-cover rounded-xl border cursor-zoom-in"><?php endforeach; ?></div></div>
<?php elseif(!$rows): ?><div class="border border-dashed rounded-2xl p-10 text-center text-slate-500"><i class="fa fa-images text-3xl block mb-2"></i>Belum ada foto galeri.</div><?php else: ?><div class="grid <?= $galCols ?> gap-3"><?php foreach($rows as $gi=>$g): $isB=$galBubble&&$gi===0; ?><img src="<?= Helper::url($g['filepath']) ?>" alt="<?= Helper::e($g['caption']??$g['gtitle']) ?>" data-lightbox loading="lazy" class="<?= $galH ?> w-full object-cover rounded-xl border cursor-zoom-in card-hover <?= $isB?'gal-bubble':'' ?>"><?php endforeach; ?></div><?php endif; ?>
<?php elseif($type==='struktur'): $stSrc='kwarcab'; try{ $bjSt=json_decode((string)($s['buttons_json']??''),true); if(is_array($bjSt)&&!empty($bjSt['struktur_src'])) $stSrc=$bjSt['struktur_src']; }catch(Throwable){} $stTable=$stSrc==='pusdiklat'?'pusdiklat_structures':'structures'; $stGrid=$s['grid']??'cards-4'; $stLim=preg_match('/^cards-(\d+)$/',$stGrid,$mm)?(int)$mm[1]:max(1,(int)$lim); $stRows=[]; try{ $stRows=$db->query("SELECT * FROM {$stTable} ORDER BY sort_order,id LIMIT {$stLim}")->fetchAll(); }catch(Throwable){} $stCols=$stGrid==='cards-2'?'sm:grid-cols-2':($stGrid==='cards-3'?'sm:grid-cols-2 md:grid-cols-3':($stGrid==='cards-5'?'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5':($stGrid==='cards-6'?'grid-cols-2 sm:grid-cols-3 lg:grid-cols-6':'sm:grid-cols-2 md:grid-cols-4'))); $stLabel=$stSrc==='pusdiklat'?'Struktur Pusdiklat':'Struktur Kwarcab'; ?>
<?php if(!$stRows): ?><div class="grid <?= $stCols ?> gap-4"><?php for($i=0;$i<4;$i++): ?><div class="text-center border rounded-2xl p-6 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 min-h-[240px] flex flex-col items-center justify-center"><span class="w-32 h-32 mx-auto rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white grid place-items-center font-extrabold text-4xl"><i class="fa fa-user"></i></span><p class="font-bold mt-2 text-slate-900 dark:text-slate-100">Nama</p><p class="text-xs text-emerald-700">Jabatan</p></div><?php endfor; ?></div><?php else: ?><div class="grid <?= $stCols ?> gap-4"><?php $avCols=['from-emerald-500 to-teal-600','from-sky-500 to-indigo-600','from-violet-500 to-purple-600','from-amber-500 to-orange-600','from-rose-500 to-pink-600','from-cyan-500 to-sky-600']; foreach($stRows as $i=>$r): $nm=trim((string)($r['name']??'')); $initials=$nm!==''?implode('',array_map(fn($w)=>mb_strtoupper(mb_substr($w,0,1)),array_slice(preg_split('/\s+/', $nm),0,2))):'?'; $avBg=$avCols[$i%count($avCols)]; ?><div class="text-center border rounded-2xl p-6 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 card-hover min-h-[240px] flex flex-col items-center justify-center"><div class="w-32 h-32 mx-auto rounded-2xl grid place-items-center overflow-hidden bg-gradient-to-br <?= $avBg ?> text-white font-extrabold text-4xl shadow-md"><?= Helper::e($initials) ?></div><p class="font-bold mt-2 text-slate-900 dark:text-slate-100"><?= Helper::e($nm?:'-') ?></p><p class="text-xs text-emerald-700"><?= Helper::e($r['position']??'-') ?></p></div><?php endforeach; ?></div><?php endif; ?>
<?php if($stSrc==='kwarcab'): ?><div class="mt-4"><a href="<?= Helper::url('struktur-organisasi') ?>" class="inline-flex items-center gap-2 text-sm font-bold text-emerald-700 hover:underline">Lihat semua <?= Helper::e(strtolower($stLabel)) ?> <i class="fa fa-arrow-right text-xs"></i></a></div><?php endif; ?>
<?php elseif($type==='proker'): $pkYear=date('Y'); $pkRows=[]; try{ $stPk=$db->prepare("SELECT p.*, b.name bidang_name FROM proker p LEFT JOIN bidang b ON b.id=p.bidang_id WHERE YEAR(p.program_date)=? OR p.program_date IS NULL ORDER BY COALESCE(b.name,'ZZZZ'), p.program_date DESC, p.id DESC"); $stPk->execute([$pkYear]); $pkRows=$stPk->fetchAll(); }catch(Throwable){} $pkGroups=[]; foreach($pkRows as $pr){ $k=$pr['bidang_name']?:'Tanpa Bidang'; $pkGroups[$k][]=$pr; } ?>
<div class="flex flex-wrap items-center gap-2 mb-4"><span class="inline-flex items-center gap-2 text-sm md:text-base font-extrabold px-4 py-2 rounded-full bg-emerald-600 text-white shadow-sm"><i class="fa fa-calendar"></i>Tahun <?= $pkYear ?></span><span class="text-sm text-slate-500 font-semibold"><?= count($pkRows) ?> program</span></div>
<?php if(!$pkRows): ?><div class="border border-dashed rounded-2xl p-10 text-center text-slate-500"><i class="fa fa-clipboard-list text-3xl block mb-2"></i>Belum ada program kerja tahun <?= $pkYear ?>.</div>
<?php else: ?><div class="grid gap-3"><?php $gi=0; foreach($pkGroups as $gname=>$grows): $gid='pk'.(int)$s['id'].'_'.$gi++; $open=$gi===1; $pkNo=1; ?>
<div class="border dark:border-slate-700 rounded-2xl overflow-hidden bg-white dark:bg-slate-800">
<button type="button" class="pk-acc w-full flex items-center gap-3 px-4 md:px-5 py-4 text-left hover:bg-slate-50 dark:hover:bg-slate-700/40 transition" data-target="<?= $gid ?>" aria-expanded="<?= $open?'true':'false' ?>">
<span class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white grid place-items-center shrink-0"><i class="fa fa-folder-open"></i></span>
<span class="min-w-0 flex-1"><span class="block font-extrabold text-slate-900 dark:text-slate-100"><?= Helper::e($gname) ?></span><span class="block text-xs text-slate-500"><?= count($grows) ?> program</span></span>
<i class="fa fa-chevron-down text-slate-400 transition-transform duration-300 <?= $open?'rotate-180':'' ?>"></i>
</button>
<div id="<?= $gid ?>" class="<?= $open?'':'hidden' ?> border-t dark:border-slate-700">
<div class="divide-y dark:divide-slate-700"><?php foreach($grows as $pr): $bdg=$pr['budget']; $bdgTxt=($bdg!==null&&$bdg!=='')?'Rp '.number_format((float)$bdg,0,',','.'):''; $dtTxt=!empty($pr['program_date'])?Helper::tgl($pr['program_date']):'-'; ?>
<div class="px-4 md:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
<span class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 grid place-items-center text-xs font-bold shrink-0"><?= $pkNo++ ?></span>
<div class="min-w-0 flex-1"><p class="font-semibold text-slate-900 dark:text-slate-100"><?= Helper::e($pr['name']) ?></p><p class="text-xs text-slate-500 mt-0.5"><i class="fa fa-calendar-day mr-1 text-emerald-500"></i><?= Helper::e($dtTxt) ?></p></div>
<?php if($bdgTxt!==''): ?><span class="shrink-0 text-xs font-bold px-3 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 border border-emerald-100 dark:border-emerald-800"><i class="fa fa-coins mr-1"></i><?= Helper::e($bdgTxt) ?></span><?php endif; ?>
</div><?php endforeach; ?></div>
</div>
</div><?php endforeach; ?></div><?php endif; ?>
<?php elseif($type==='prestasi'): $rows=array_slice($prestasi,0,$lim); $presGrid=$s['grid']??'cards-3'; $presCols=$presGrid==='cards-2'?'md:grid-cols-2':($presGrid==='cards-4'?'sm:grid-cols-2 lg:grid-cols-4':($presGrid==='cards-5'?'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5':($presGrid==='cards-6'?'grid-cols-2 sm:grid-cols-3 lg:grid-cols-6':'md:grid-cols-3')));
$bjP = json_decode((string)($s['buttons_json'] ?? ''), true);
$pColor = (is_array($bjP) && !empty($bjP['card_color'])) ? $bjP['card_color'] : Database::setting('prestasi_card_color', 'amber');
$pCustom = (is_array($bjP) && !empty($bjP['card_color_custom'])) ? $bjP['card_color_custom'] : Database::setting('prestasi_card_custom', '');
$pSt = Helper::prestasiCardStyle($pColor, $pCustom);
?>
<div class="flex flex-wrap items-center justify-between gap-2 mb-4"><div class="flex items-center gap-2"><?php if(empty($s['title'])): ?><h3 class="font-extrabold text-lg text-slate-900 dark:text-slate-100"><i class="fa fa-trophy mr-1.5" style="<?= $pSt['title_icon_style'] ?>"></i>Prestasi</h3><?php endif; ?><span class="text-xs px-2.5 py-1 rounded-full font-bold <?= $pSt['count_pill_cls'] ?>" style="<?= $pSt['count_pill_style'] ?>"><?= count($rows) ?> prestasi</span></div><a href="<?= Helper::url('prestasi') ?>" class="text-xs text-emerald-600 dark:text-emerald-400 font-bold hover:underline">Semua Prestasi →</a></div>
<?php if(!$rows): ?><div class="text-center border border-dashed rounded-2xl p-8"><span class="w-12 h-12 rounded-2xl bg-amber-100 dark:bg-amber-900 grid place-items-center mx-auto text-xl">🏆</span><p class="font-bold mt-2 text-sm text-slate-900 dark:text-slate-100">Belum ada prestasi</p><p class="text-xs opacity-60">Prestasi tampil di sini setelah ditambah admin.</p></div><?php else: ?><div class="grid <?= $presCols ?> gap-4"><?php foreach($rows as $r): ?>
<article class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 card-hover flex flex-col text-slate-800 dark:text-slate-100">
<div class="<?= $pSt['header_cls'] ?> p-4 flex items-center gap-3" style="<?= $pSt['header_style'] ?>">
<span class="w-11 h-11 rounded-xl bg-white/25 grid place-items-center text-white text-xl shrink-0"><i class="fa fa-trophy"></i></span>
<span class="flex gap-1.5 flex-wrap"><span class="text-[10px] font-bold px-2 py-0.5 rounded-full <?= $pSt['badge_cls'] ?>"><?= Helper::e($r['level']??'Kwarcab') ?></span><span class="text-[10px] font-bold px-2 py-0.5 rounded-full <?= $pSt['year_cls'] ?>"><?= Helper::e($r['year']??date('Y')) ?></span></span>
</div>
<div class="p-4 flex-1 flex flex-col"><h3 class="font-bold leading-snug text-slate-900 dark:text-slate-100"><?= Helper::e($r['title']) ?></h3>
<?php if(!empty($r['description'])): ?><p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 line-clamp-3"><?= Helper::e(Helper::excerpt($r['description'],120)) ?></p><?php endif; ?>
<p class="text-[11px] text-slate-400 mt-auto pt-2"><i class="fa fa-medal mr-1 <?= $pSt['medal_icon_cls'] ?>" style="<?= $pSt['medal_icon_style'] ?>"></i>Prestasi <?= Helper::e($r['level']??'') ?></p></div></article>
<?php endforeach; ?></div><?php endif; ?>
<?php elseif($type==='cta'): $ctaBg=''; $ctaStyle='gradient'; $ctaAlign='center'; try{ $bjT=json_decode((string)($s['buttons_json']??''),true); if(is_array($bjT)){ if(!empty($bjT['cta_bg']))$ctaBg=$bjT['cta_bg']; if(!empty($bjT['cta_style']))$ctaStyle=$bjT['cta_style']; if(!empty($bjT['cta_align']))$ctaAlign=$bjT['cta_align']; } }catch(Throwable){} if(!in_array($ctaStyle,['gradient','dark','light','image','glass'],true))$ctaStyle='gradient'; if(!in_array($ctaAlign,['left','center'],true))$ctaAlign='center'; $hasCtaBg=$ctaBg!==''&&is_file(ROOT.'/assets/uploads/'.basename($ctaBg)); $ctaBox=$ctaStyle==='dark'?'bg-slate-900 text-white':($ctaStyle==='light'?'bg-white text-slate-900 border':($ctaStyle==='glass'?'bg-white/70 dark:bg-slate-800/70 backdrop-blur border text-slate-900 dark:text-white':'bg-gradient-to-br from-emerald-700 via-emerald-600 to-teal-500 text-white')); if($hasCtaBg)$ctaBox='bg-slate-900 text-white'; $ctaInner=$ctaAlign==='left'?'relative max-w-3xl text-left':'relative max-w-3xl mx-auto text-center'; ?>
<div class="cta-panel relative overflow-hidden rounded-[2rem] <?= $ctaBox ?> p-7 md:p-12 shadow-xl"><?php if($hasCtaBg): ?><img src="<?= Helper::e(Helper::upload($ctaBg)) ?>" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy"><span class="absolute inset-0 bg-slate-950/60"></span><span class="absolute inset-0 bg-gradient-to-br from-emerald-950/70 via-transparent to-slate-950/40"></span><?php else: ?><span class="absolute -right-16 -top-20 w-64 h-64 rounded-full border-[28px] border-white/10"></span><span class="absolute -left-20 -bottom-24 w-72 h-72 rounded-full border-[36px] border-white/10"></span><?php endif; ?><div class="<?= $ctaInner ?>"><span class="inline-flex items-center gap-2 rounded-full bg-white/15 border border-white/20 px-3 py-1 text-[11px] font-bold uppercase tracking-[.16em]"><i class="fa fa-sparkles text-white"></i><?= Helper::e($s['subtitle']??'Bersama membangun masa depan') ?></span><h3 class="text-3xl md:text-5xl font-extrabold leading-tight mt-4"><?= Helper::e($s['title']??'Mari Bergabung Bersama Kami') ?></h3><p class="opacity-80 text-sm md:text-base max-w-2xl <?= $ctaAlign==='left'?'':'mx-auto' ?> mt-4 leading-relaxed"><?= Helper::e($s['content']??'Temukan lingkungan belajar yang aman, inspiratif, dan berorientasi pada masa depan.') ?></p><?= $ctaBtns($s) ?></div></div>
<?php elseif($type==='countdown'): $target=trim((string)($s['content']??'')); $cdBj=json_decode((string)($s['buttons_json']??''),true); $cdMsg=is_array($cdBj)&&!empty($cdBj['cd_msg'])?$cdBj['cd_msg']:'Acara telah dimulai!'; $cdHide=is_array($cdBj)&&!empty($cdBj['cd_hide'])?'1':'0'; $cdInfo=is_array($cdBj)&&!empty($cdBj['cd_info'])?$cdBj['cd_info']:($s['subtitle']??'Countdown'); $cdStyle=in_array($s['image']??'', ['glass','dark','light','pill'],true)?$s['image']:'glass'; $cdBg=is_array($cdBj)&&!empty($cdBj['cd_bg'])?$cdBj['cd_bg']:''; ?>
<div class="cd-wrap cd-<?= $cdStyle ?> relative overflow-hidden rounded-[2rem] p-7 md:p-12 shadow-xl"><?php if($cdBg!==''): ?><img src="<?= Helper::e(Helper::upload($cdBg)) ?>" alt="" class="absolute inset-0 w-full h-full object-cover"><span class="absolute inset-0 bg-slate-950/55"></span><span class="absolute inset-0 bg-gradient-to-br from-violet-900/70 via-indigo-900/30 to-slate-900/40"></span><?php endif; ?><span class="cd-orb cd-orb-a"></span><span class="cd-orb cd-orb-b"></span><span class="cd-grid"></span><div class="relative max-w-3xl mx-auto text-center"><span class="cd-badge"><i class="fa fa-clock"></i><?= Helper::e($cdInfo) ?></span><h3 class="text-3xl md:text-5xl font-extrabold leading-tight mt-4"><?= Helper::e($s['title']??'Countdown') ?></h3><div id="cd-<?= (int)$s['id'] ?>" class="cd-timer mt-7" data-target="<?= Helper::e($target) ?>" data-msg="<?= Helper::e($cdMsg) ?>" data-hide="<?= $cdHide ?>"></div><div class="cd-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span></span><b>0%</b></div><div class="mt-7 flex flex-wrap justify-center gap-3"><?= $secBtns($s) ?></div></div></div>
<?php elseif($type==='image'): $sSize=$s['img_size']??'full'; $sDims=['thumb'=>[320,200],'sm'=>[640,360],'md'=>[960,540],'lg'=>[1280,720],'full'=>[1600,900],'lead'=>[728,90],'wide'=>[1200,300],'banner'=>[1400,400],'ads'=>[720,90],'sq'=>[800,800],'port'=>[800,1200],'story'=>[1080,1920]]; $sW=$sDims[$sSize][0]??1600; $sH=$sDims[$sSize][1]??900; if($sSize==='custom'){$sW=max(80,min(2400,(int)($s['img_cw']??1200)));$sH=max(0,min(2000,(int)($s['img_ch']??0)));} if($sSize==='orig')$sH=0; $simg=$sSize==='orig'?Helper::upload($s['image']??''):Helper::cover($s['image']??'','image-'.($s['id']??0),$sW,$sH); $sImgFx=$s['img_fx']??'none'; $sImgCls=in_array($sImgFx,['kenburns','kenburns-rev','zoom-slow','pan-left','pan-right','fade-zoom','float'],true)?'imgfx imgfx-'.$sImgFx:''; $sHov=$s['img_hover']??'none'; $sHovCls=$sHov!=='none'?'imghov imghov-'.$sHov:''; $sWrapMax=in_array($sSize,['sq','port','story'],true)?'max-w-md mx-auto':($sSize==='thumb'?'max-w-xs mx-auto':($sSize==='sm'?'max-w-2xl mx-auto':($sSize==='md'?'max-w-4xl mx-auto':''))); ?>
<div class="relative rounded-[2rem] overflow-hidden card-hover <?= $sWrapMax ?> <?= $sHovCls ?>"><?php if($sSize!=='orig'&&$sH>0): ?><img src="<?= Helper::e($simg) ?>" alt="<?= Helper::e($s['title']??'') ?>" class="<?= $sImgCls ?> w-full object-cover" style="height:<?= $sH ?>px" loading="lazy"><?php else: ?><img src="<?= Helper::e($simg) ?>" alt="<?= Helper::e($s['title']??'') ?>" class="<?= $sImgCls ?> w-full h-auto object-cover" loading="lazy"><?php endif; ?><?php if(($s['title']??'')||($s['subtitle']??'')): ?><div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/90 via-slate-900/30 to-transparent p-6 md:p-10 text-white"><h3 class="text-2xl md:text-4xl font-extrabold"><?= Helper::e($s['title']) ?></h3><?php if($s['subtitle']): ?><p class="mt-2 text-white/80 max-w-2xl"><?= Helper::e($s['subtitle']) ?></p><?php endif; ?><div class="mt-4"><?= $secBtns($s) ?></div></div><?php endif; ?></div>
<?php elseif($type==='video'): $vids=array_values(array_filter(array_map(function($x){ $u=trim((string)($x['image']??$x['subheading']??'')); $vert=preg_match('~(?:youtube\.com/shorts/|/shorts)~i',$u)?1:0; if(preg_match('~(?:youtube\.com/(?:watch\?v=|shorts/)|youtu\.be/)([\w-]{6,})~',$u,$mm))$u='https://www.youtube.com/embed/'.$mm[1]; return ['title'=>$x['heading']??'','url'=>$u,'vert'=>$vert]; }, $secSlides[$s['id']??0]??[]),fn($x)=>$x['url']!=='')); if(!$vids&&trim((string)($s['content']??''))!==''){ $one=trim((string)$s['content']); $ov=preg_match('~(?:youtube\.com/shorts/|/shorts)~i',$one)?1:0; if(preg_match('~(?:youtube\.com/(?:watch\?v=|shorts/)|youtu\.be/)([\w-]{6,})~',$one,$mm))$one='https://www.youtube.com/embed/'.$mm[1]; $vids=[['title'=>$s['title']??'','url'=>$one,'vert'=>$ov]]; } ?>
<?php if(!$vids): ?><p class="opacity-70 text-sm">Belum ada video. Tambah via tab Video.</p><?php else: $first=array_shift($vids); $allVids=array_merge([$first],$vids); ?>
<div class="grid lg:grid-cols-3 gap-4 items-start">
<div class="lg:col-span-2 relative rounded-[2rem] overflow-hidden bg-black w-full"><div id="vid-wrap-<?= (int)$s['id'] ?>" class="<?= !empty($first['vert'])?'aspect-[9/16] max-h-[520px] mx-auto':'aspect-video w-full max-h-[420px]' ?>"><iframe id="vid-main-<?= (int)$s['id'] ?>" src="<?= Helper::e($first['url'].(str_contains($first['url'],'?')?'&':'?').'rel=0') ?>" class="w-full h-full" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy" title="<?= Helper::e($first['title']?:($s['title']??'Video')) ?>"></iframe></div><div class="p-5 md:p-6 text-white"><div class="min-w-0"><h3 id="vid-title-<?= (int)$s['id'] ?>" class="text-xl md:text-2xl font-extrabold"><?= Helper::e($first['title']?:($s['title']??'Video')) ?></h3><?php if($s['subtitle']): ?><p class="mt-1 text-sm text-white/70"><?= Helper::e($s['subtitle']) ?></p><?php endif; ?></div></div></div>
<div class="rounded-2xl border dark:border-slate-700 bg-white dark:bg-slate-800 overflow-hidden"><div class="p-3.5 border-b dark:border-slate-700 flex items-center gap-2"><b class="text-sm"><i class="fa fa-list-ul mr-1 text-emerald-600"></i>Daftar Video</b><span class="ml-auto text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-200"><?= count($allVids) ?> video</span></div><div class="max-h-[380px] overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700"><?php foreach($allVids as $vi=>$vv): ?><button type="button" data-vid-play="<?= Helper::e($vv['url']) ?>" data-vid-vert="<?= !empty($vv['vert'])?1:0 ?>" data-vid-title="<?= Helper::e($vv['title']?:('Video '.($vi+1))) ?>" data-vid-target="vid-main-<?= (int)$s['id'] ?>" data-vid-label="vid-title-<?= (int)$s['id'] ?>" class="w-full flex items-center gap-3 p-3 text-left hover:bg-slate-50 dark:hover:bg-slate-700/40 transition <?= $vi===0?'bg-emerald-50/60 dark:bg-emerald-950/30':'' ?>"><span class="w-9 h-9 rounded-lg <?= $vi===0?'bg-emerald-600 text-white':'bg-slate-950 text-white' ?> grid place-items-center shrink-0 text-[10px] font-extrabold"><?= $vi+1 ?></span><span class="min-w-0 flex-1"><b class="block text-sm truncate"><?= Helper::e($vv['title']?:('Video '.($vi+1))) ?></b><span class="block text-[11px] text-slate-400 truncate"><?= Helper::e(preg_replace('~^https?://(www\.)?~','',$vv['url'])) ?></span></span><i class="fa fa-play text-[10px] text-slate-300 shrink-0"></i></button><?php endforeach; ?></div></div>
</div>
<?php endif; ?>
<?php elseif($type==='audio'): ?>
<div class="rounded-2xl border bg-white dark:bg-slate-800 p-6 md:p-8 card-hover"><div class="flex items-center gap-4"><span class="w-14 h-14 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white grid place-items-center text-2xl shrink-0"><i class="fa fa-music"></i></span><div class="min-w-0"><h3 class="text-xl font-extrabold truncate"><?= Helper::e($s['title']??'Audio') ?></h3><?php if($s['subtitle']): ?><p class="text-sm opacity-60 truncate"><?= Helper::e($s['subtitle']) ?></p><?php endif; ?></div></div><audio controls preload="none" class="w-full mt-4" src="<?= Helper::e(trim((string)($s['content']??''))) ?>"></audio></div>
<?php elseif($type==='html'): ?>
<div class="prose max-w-none"><?= $s['content'] ?></div>
<?php else: ?>
<?php if(!empty($s['image'])): ?><img src="<?= Helper::upload($s['image']) ?>" alt="<?= Helper::e($s['title']??'') ?>" class="rounded-2xl mb-4 w-full max-h-96 object-cover" loading="lazy"><?php endif; ?>
<?php if(!empty($s['content'])): ?><div class="prose max-w-none"><?= $s['content'] ?></div><?php endif; ?>
<?php $cb=$secBtns($s); if($cb): ?><div class="mt-3"><?= $cb ?></div><?php endif; ?>
<?php endif; ?>
</div></div></section>
<?php endforeach; ?>
<script>
document.querySelectorAll('[data-vid-play]').forEach(btn=>{
  btn.addEventListener('click',()=>{
    const target=btn.dataset.vidTarget,label=btn.dataset.vidLabel,url=btn.dataset.vidPlay||'',vert=btn.dataset.vidVert==='1';
    const iframe=document.getElementById(target), wrap=iframe?.parentElement, lab=document.getElementById(label);
    if(iframe){ iframe.src=url+(url.includes('?')?'&':'?')+'rel=0&autoplay=1'; }
    if(wrap){ wrap.className=vert?'aspect-[9/16] max-h-[520px] mx-auto':'aspect-video w-full max-h-[420px]'; }
    if(lab) lab.textContent=btn.dataset.vidTitle||'';
    btn.closest('div[class*="divide-y"]')?.querySelectorAll('[data-vid-play]').forEach(b=>{ b.classList.remove('bg-emerald-50/60','dark:bg-emerald-950/30'); const n=b.querySelector('span'); if(n){ n.classList.remove('bg-emerald-600','text-white'); n.classList.add('bg-slate-950','text-white'); } });
    btn.classList.add('bg-emerald-50/60','dark:bg-emerald-950/30');
    const n=btn.querySelector('span'); if(n){ n.classList.remove('bg-slate-950'); n.classList.add('bg-emerald-600','text-white'); }
  });
});
document.querySelectorAll('.pk-acc').forEach(btn=>{
  btn.addEventListener('click',()=>{
    const body=document.getElementById(btn.dataset.target);
    const open=btn.getAttribute('aria-expanded')==='true';
    btn.setAttribute('aria-expanded', open?'false':'true');
    btn.querySelector('.fa-chevron-down')?.classList.toggle('rotate-180', !open);
    body?.classList.toggle('hidden', open);
  });
});
</script>
<?php require ROOT.'/templates/frontend/footer.php'; ?>

