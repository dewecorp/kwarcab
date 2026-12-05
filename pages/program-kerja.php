<?php
declare(strict_types=1);
$st = $db->prepare("SELECT * FROM pages WHERE slug='program-kerja' AND status='published' AND deleted_at IS NULL LIMIT 1");
$st->execute();
$pg = $st->fetch() ?: [];
$metaTitle = ($pg['seo_title'] ?? '') !== '' ? $pg['seo_title'] : (($pg['title'] ?? '') !== '' ? $pg['title'] : 'Program Kerja');
require ROOT . '/templates/frontend/header.php';

$rows = [];
try {
    $rows = $db->query("SELECT p.*, b.name bidang_name FROM proker p LEFT JOIN bidang b ON b.id=p.bidang_id ORDER BY COALESCE(b.name,'ZZZZ'), p.program_date IS NULL, p.program_date DESC, p.id DESC")->fetchAll();
} catch (Throwable) {
}
$groups = [];
foreach ($rows as $r) {
    $k = $r['bidang_name'] ?: 'Tanpa Bidang';
    $groups[$k][] = $r;
}
$total = count($rows);
$bidangCount = count($groups);
$pgContent = Helper::contentHtml((string)($pg['content'] ?? ''));
?>
<div class="w-full px-4 md:px-8 py-10">
<?php
$heroBadge = '<i class="fa fa-clipboard-list text-white"></i>Program Kerja';
$heroTitle = ($pg['title'] ?? '') !== '' ? $pg['title'] : 'Program Kerja';
$heroDesc = ($pg['seo_description'] ?? '') !== '' ? nl2br(Helper::e($pg['seo_description'])) : '';
$heroCrumb = '<a href="' . Helper::url() . '" class="hover:text-white">Beranda</a> / ' . Helper::e($heroTitle);
$heroTheme = 'theme';
$heroStats = [
    ['icon' => 'fa-clipboard-list', 'label' => $total . ' program', 'solid' => true],
    ['icon' => 'fa-layer-group', 'label' => $bidangCount . ' bidang', 'solid' => false],
    ['icon' => 'fa-calendar-days', 'label' => 'Tahun ' . date('Y'), 'solid' => false],
];
require ROOT . '/templates/frontend/page-hero.php';
?>
<?php if (trim(strip_tags($pgContent)) !== ''): ?>
<article class="page-modern mt-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 rounded-3xl p-6 md:p-10 shadow-sm reveal">
  <div class="page-modern-body max-w-none text-slate-700 dark:text-slate-200 leading-relaxed text-[15px] md:text-base"><?= $pgContent ?></div>
</article>
<?php endif; ?>
<div class="grid gap-4 mt-6">
<?php if (!$rows): ?>
  <div class="bg-white dark:bg-slate-800 border border-dashed border-slate-300 dark:border-slate-600 rounded-3xl p-10 text-center text-slate-500 dark:text-slate-400 reveal">
    <i class="fa fa-clipboard-list text-4xl block mb-3"></i>
    <p class="font-bold text-slate-700 dark:text-slate-200">Belum ada program kerja</p>
    <p class="text-sm mt-1">Program kerja yang ditambahkan admin akan tampil di halaman ini.</p>
  </div>
<?php else: ?>
<?php foreach ($groups as $gname => $grows): ?>
  <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-3xl overflow-hidden shadow-sm reveal">
    <div class="flex items-center gap-3 px-4 md:px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-b border-slate-200 dark:border-slate-700">
      <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white grid place-items-center shrink-0 shadow-sm"><i class="fa fa-folder-open"></i></span>
      <div class="min-w-0">
        <h2 class="font-extrabold text-slate-900 dark:text-white text-base md:text-lg leading-tight"><?= Helper::e($gname) ?></h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"><?= count($grows) ?> program</p>
      </div>
    </div>
    <div class="divide-y divide-slate-100 dark:divide-slate-700">
    <?php $no = 1; foreach ($grows as $pr):
        $bdg = $pr['budget'];
        $bdgTxt = ($bdg !== null && $bdg !== '') ? 'Rp ' . number_format((float)$bdg, 0, ',', '.') : '';
        $label = trim((string)($pr['time_label'] ?? ''));
        $dtTxt = $label !== '' ? $label : (!empty($pr['program_date']) ? Helper::tgl($pr['program_date']) : 'Waktu belum ditentukan');
    ?>
      <div class="px-4 md:px-6 py-4 flex flex-col sm:flex-row sm:items-center gap-3">
        <span class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 grid place-items-center text-xs font-bold shrink-0"><?= $no++ ?></span>
        <div class="min-w-0 flex-1">
          <p class="font-semibold text-slate-900 dark:text-slate-100 leading-snug"><?= Helper::e($pr['name']) ?></p>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1"><i class="fa fa-calendar-day mr-1.5 text-emerald-500"></i><?= Helper::e($dtTxt) ?></p>
        </div>
        <?php if ($bdgTxt !== ''): ?>
        <span class="shrink-0 self-start sm:self-center text-xs font-bold px-3 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 border border-emerald-100 dark:border-emerald-800"><i class="fa fa-coins mr-1"></i><?= Helper::e($bdgTxt) ?></span>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>
<?php endif; ?>
</div>
</div>
<?php require ROOT . '/templates/frontend/footer.php'; ?>
