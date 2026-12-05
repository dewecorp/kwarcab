<?php
declare(strict_types=1);
if (Database::setting('pusdiklat_show', '1') === '0') {
    http_response_code(404);
    require ROOT . '/templates/error/404.php';
    exit;
}

$pg = [];
try {
    $stPg = $db->prepare("SELECT * FROM pages WHERE slug='pusdiklat' AND status='published' AND deleted_at IS NULL LIMIT 1");
    $stPg->execute();
    $pg = $stPg->fetch() ?: [];
} catch (Throwable) {
}

$rows = [];
try {
    $rows = $db->query("SELECT * FROM pusdiklat_structures ORDER BY sort_order,id")->fetchAll();
} catch (Throwable) {
}
$pdRank = function (array $r): int {
    $p = strtolower(trim((string)($r['position'] ?? '')));
    if ($p === '') return 9;
    if (preg_match('/\b(wakil|wapala|wakil kepala|wakil ketua)\b/', $p)) return 1;
    if (preg_match('/\b(kepala|ketua)\b/', $p)) return 0;
    if (str_contains($p, 'sekretaris')) return 2;
    if (str_contains($p, 'bagian') || str_contains($p, 'kurikulum') || str_contains($p, 'fasilitasi')) return 3;
    if (str_contains($p, 'urusan') || str_contains($p, 'tata usaha') || str_contains($p, 'keuangan') || str_contains($p, 'bendahara') || str_contains($p, 'rumah tangga') || str_contains($p, 'perpustakaan')) return 4;
    return 9;
};
usort($rows, function (array $a, array $b) use ($pdRank): int {
    $oa = (int)($a['sort_order'] ?? 0);
    $ob = (int)($b['sort_order'] ?? 0);
    if ($oa !== $ob) return $oa <=> $ob;
    $ra = $pdRank($a);
    $rb = $pdRank($b);
    if ($ra !== $rb) return $ra <=> $rb;
    return (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0);
});
$leader = null;
$members = [];
foreach ($rows as $r) {
    $posLower = strtolower(trim((string)($r['position'] ?? '')));
    if ($leader === null && preg_match('/\b(kepala|ketua)\b/', $posLower) && !preg_match('/\b(wakil|wapala)\b/', $posLower)) {
        $leader = $r;
    } else {
        $members[] = $r;
    }
}

$setTitle = trim(Database::setting('pusdiklat_title', ''));
$title = $setTitle !== '' ? $setTitle : (trim((string)($pg['title'] ?? '')) !== '' ? (string)$pg['title'] : 'Pengurus Pusdiklat');
$desc = trim(Database::setting('pusdiklat_desc', ''));
if ($desc === '') $desc = trim((string)($pg['seo_description'] ?? ''));
$metaTitle = trim((string)($pg['seo_title'] ?? '')) !== '' ? (string)$pg['seo_title'] : $title . ' - ' . Database::setting('school_name', 'Kwarcab Jepara');
$metaDesc = $desc !== '' ? $desc : Database::setting('meta_description', 'Website resmi ' . Database::setting('school_name', 'Kwarcab Jepara') . '.');
$pgContent = Helper::contentHtml((string)($pg['content'] ?? ''));
$total = count($rows);
require ROOT . '/templates/frontend/header.php';

$cols = Database::setting('pusdiklat_cols', '4');
$grid = $cols === '2' ? 'sm:grid-cols-2' : ($cols === '3' ? 'sm:grid-cols-2 lg:grid-cols-3' : 'sm:grid-cols-2 lg:grid-cols-4');
?>
<div class="w-full px-4 md:px-8 py-10">
<?php
$heroBadge = '<i class="fa fa-users text-white"></i>Pusdiklat';
$heroTitle = $title;
$heroDesc = $desc !== '' ? nl2br(Helper::e($desc)) : '';
$heroCrumb = '<a href="' . Helper::url() . '" class="hover:text-white">Beranda</a> / ' . Helper::e($title);
$heroTheme = 'theme';
$heroStats = [
    ['icon' => 'fa-users', 'label' => $total . ' pengurus', 'solid' => true],
    ['icon' => 'fa-graduation-cap', 'label' => 'Pendidikan & Pelatihan', 'solid' => false],
];
require ROOT . '/templates/frontend/page-hero.php';
?>
<?php if (trim(strip_tags($pgContent)) !== ''): ?>
<article class="page-modern mt-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 rounded-3xl p-6 md:p-10 shadow-sm reveal">
  <div class="page-modern-body max-w-none text-slate-700 dark:text-slate-200 leading-relaxed text-[15px] md:text-base"><?= $pgContent ?></div>
</article>
<?php endif; ?>
<?php if ($total): ?>
<div class="mt-4 flex flex-wrap items-center justify-between gap-3">
  <span class="text-sm font-bold text-slate-600 dark:text-slate-300"><i class="fa fa-users text-violet-600 mr-1.5"></i><?= $total ?> pengurus pusdiklat</span>
  <div class="relative w-full sm:w-72"><i class="fa fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i><input id="qPd" placeholder="Cari nama / jabatan..." class="w-full border dark:border-slate-700 rounded-xl pl-10 pr-3 py-2.5 text-sm bg-white dark:bg-slate-800 shadow-sm focus:ring-2 focus:ring-violet-500 focus:outline-none"></div>
</div>
<div id="pdGrid" class="mt-4">
<?php if ($leader): $nm = trim((string)($leader['name'] ?? '')); $initials = $nm !== '' ? implode('', array_map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice(preg_split('/\s+/', $nm), 0, 2))) : '?'; $photo = !empty($leader['photo']) ? Helper::upload($leader['photo']) : ''; ?>
  <article class="pdrow group relative rounded-3xl overflow-hidden border bg-white dark:bg-slate-800 dark:border-slate-700 card-hover reveal flex flex-col max-w-xl mx-auto w-fit shadow-lg mb-10" data-t="<?= Helper::e(strtolower($nm . ' ' . (string)($leader['position'] ?? ''))) ?>">
    <div class="bg-gradient-to-r from-violet-600 via-indigo-600 to-sky-500 p-6 md:p-8 flex flex-col items-center gap-5 text-center min-h-[300px] md:min-h-[340px] justify-center">
      <?php if ($photo): ?><img src="<?= Helper::e($photo) ?>" alt="<?= Helper::e($nm ?: '') ?>" class="w-36 h-36 md:w-44 md:h-44 rounded-3xl object-cover shrink-0 shadow-xl ring-4 ring-white/30 bg-white"><?php else: ?><span class="w-36 h-36 md:w-44 md:h-44 rounded-3xl bg-white text-violet-700 grid place-items-center font-extrabold text-5xl md:text-6xl shrink-0 shadow-xl ring-4 ring-white/30"><?= Helper::e($initials) ?></span><?php endif; ?>
      <div class="min-w-0 flex-1"><h2 class="font-extrabold text-white text-xl md:text-2xl leading-tight break-words"><?= Helper::e($nm ?: '-') ?></h2><span class="inline-flex items-start gap-1.5 max-w-full text-sm font-extrabold tracking-wide px-4 py-1.5 rounded-full bg-white text-violet-700 shadow mt-3 ring-2 ring-white/60 break-words"><i class="fa fa-id-badge shrink-0 mt-0.5"></i><?= Helper::e((string)($leader['position'] ?? '-')) ?></span></div>
    </div>
  </article>
<?php endif; ?>
<?php if ($members): ?>
<div class="grid <?= $grid ?> gap-4">
<?php foreach ($members as $r): $nm = trim((string)($r['name'] ?? '')); $initials = $nm !== '' ? implode('', array_map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice(preg_split('/\s+/', $nm), 0, 2))) : '?'; $photo = !empty($r['photo']) ? Helper::upload($r['photo']) : ''; ?>
  <article class="pdrow group relative rounded-3xl overflow-hidden border bg-white dark:bg-slate-800 dark:border-slate-700 card-hover reveal flex flex-col" data-t="<?= Helper::e(strtolower($nm . ' ' . (string)($r['position'] ?? ''))) ?>">
    <div class="bg-gradient-to-r from-violet-600 via-indigo-600 to-sky-500 p-5 md:p-6 flex items-center gap-4 min-h-[120px]">
      <?php if ($photo): ?><img src="<?= Helper::e($photo) ?>" alt="<?= Helper::e($nm ?: '') ?>" class="w-24 h-24 md:w-28 md:h-28 rounded-2xl object-cover shrink-0 shadow bg-white"><?php else: ?><span class="w-24 h-24 md:w-28 md:h-28 rounded-2xl bg-white text-violet-700 grid place-items-center font-extrabold text-3xl md:text-4xl shrink-0 shadow"><?= Helper::e($initials) ?></span><?php endif; ?>
      <div class="min-w-0 flex-1"><h2 class="font-extrabold text-white leading-tight break-words"><?= Helper::e($nm ?: '-') ?></h2><span class="inline-flex items-start gap-1.5 max-w-full text-xs font-extrabold tracking-wide px-3 py-1 rounded-full bg-white text-violet-700 shadow mt-2 ring-2 ring-white/60 break-words"><i class="fa fa-id-badge shrink-0 mt-0.5"></i><?= Helper::e((string)($r['position'] ?? '-')) ?></span></div>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<p id="pdEmpty" class="hidden text-center text-sm text-slate-500 py-8">Tidak cocok. Ubah kata kunci.</p>
<?php else: ?>
<div class="mt-4 rounded-3xl border border-dashed border-slate-300 dark:border-slate-600 p-12 text-center text-slate-500 dark:text-slate-400">
  <span class="w-14 h-14 rounded-2xl bg-violet-100 dark:bg-violet-900 grid place-items-center mx-auto text-2xl"><i class="fa fa-users"></i></span>
  <p class="font-bold mt-3 text-slate-800 dark:text-slate-200">Belum ada pengurus pusdiklat</p>
  <p class="text-xs mt-1">Admin dapat menambah melalui menu <strong>Pengurus Pusdiklat</strong>.</p>
</div>
<?php endif; ?>
</div>
<script>
(function(){var q=document.getElementById('qPd'),rows=[...document.querySelectorAll('#pdGrid .pdrow')],em=document.getElementById('pdEmpty');if(!q)return;q.addEventListener('input',()=>{var s=(q.value||'').toLowerCase(),n=0;rows.forEach(r=>{var ok=!s||r.dataset.t.includes(s);r.style.display=ok?'':'none';if(ok)n++});if(em)em.classList.toggle('hidden',n>0)})})();
</script>
<?php require ROOT . '/templates/frontend/footer.php'; ?>
