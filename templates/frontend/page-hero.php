<?php
// Partial hero modern reusable. Variabel: $heroBadge, $heroTitle, $heroDesc, $heroCrumb, $heroTheme, $heroStats ([icon,label,value]), $heroActions (html)
$heroBadge = $heroBadge ?? '';
$heroTitle = $heroTitle ?? ($metaTitle ?? 'Halaman');
$heroDesc = $heroDesc ?? '';
$heroCrumb = $heroCrumb ?? '';
$heroTheme = $heroTheme ?? 'theme';
$heroStats = $heroStats ?? [];
$heroActions = $heroActions ?? '';
$heroAlign = $heroAlign ?? Database::setting('hero_align','center'); // left, center, right
$themes = [
  'emerald'=>'from-emerald-700 via-emerald-600 to-teal-500',
  'violet'=>'from-violet-700 via-indigo-600 to-sky-500',
  'sky'=>'from-slate-950 via-sky-900 to-indigo-900',
  'amber'=>'from-amber-600 via-orange-500 to-rose-500',
  'teal'=>'from-teal-700 via-emerald-600 to-lime-500',
  'theme'=>'from-emerald-700 via-emerald-600 to-teal-500',
];
$g = $themes[$heroTheme] ?? $themes['theme'];
$useTheme = ($heroTheme === 'theme' || !isset($themes[$heroTheme]));
$heroStyle = $useTheme ? ' style="background:linear-gradient(135deg,var(--school-primary),color-mix(in srgb,var(--school-primary),#0f172a 18%),color-mix(in srgb,var(--school-primary),var(--school-accent) 35%))"' : '';
$heroLogoPramuka = Database::setting('logo_pramuka','');
$heroLogoPramukaUrl = $heroLogoPramuka ? (str_starts_with($heroLogoPramuka,'http') ? $heroLogoPramuka : Helper::upload($heroLogoPramuka)) : '';
$alignClass = match($heroAlign) {
  'left' => 'text-left',
  'right' => 'text-right',
  default => 'text-center'
};
$justifyClass = match($heroAlign) {
  'left' => 'justify-start',
  'right' => 'justify-end',
  default => 'justify-center'
};
?>
<div class="w-full max-w-7xl mx-auto px-4"><div class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br <?= $g ?> text-white px-5 py-4 md:px-9 md:py-6 shadow-xl reveal"<?= $heroStyle ?>>
<?php if($heroLogoPramukaUrl): ?><span class="absolute inset-[-60%] pointer-events-none opacity-[0.07]" style="background-image:url('<?= Helper::e($heroLogoPramukaUrl) ?>');background-repeat:repeat;background-size:72px 72px;transform:rotate(-18deg);"></span><?php endif; ?>
<span class="absolute -right-16 -top-20 w-64 h-64 rounded-full border-[28px] border-white/10"></span>
<span class="absolute -left-20 -bottom-24 w-72 h-72 rounded-full border-[36px] border-white/10"></span>
<div class="relative max-w-3xl mx-auto <?= $alignClass ?>">
<?php if($heroCrumb): ?><nav class="text-[11px] md:text-xs text-white/70 mb-1.5 <?= $alignClass ?>"><?= $heroCrumb ?></nav><?php endif; ?>
<?php /* badge hero disembunyikan sesuai permintaan */ ?>
<h1 class="text-xl sm:text-2xl md:text-[2rem] font-extrabold leading-tight mt-2 <?= $alignClass ?>"><?= Helper::e($heroTitle) ?></h1>
<?php /* sub judul hero disembunyikan sesuai permintaan */ ?>
<?php $_hs=array_values(array_filter($heroStats,fn($st)=>($st['icon']??'')!=='fa-calendar-day')); if($_hs||$heroActions): ?><div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs md:text-sm <?= $justifyClass ?> <?= $alignClass ?>"><?= $heroActions ?><?php foreach($_hs as $st): ?><span class="inline-flex items-center gap-1.5 <?= ($st['solid']??false)?'bg-white text-slate-900':'border border-white/40' ?> px-2.5 py-1 rounded-lg font-bold"><i class="fa <?= Helper::e($st['icon']??'fa-circle') ?>"<?php if($st['solid']??false): ?> style="color:var(--school-primary)"<?php endif; ?>></i><?= Helper::e($st['label']??'') ?></span><?php endforeach; ?></div><?php endif; ?>
</div>
</div>
</div>
<!-- POLA HERO AMAN: require page-hero.php langsung setelah header, di luar .px-4. Jangan bungkus manual. -->
