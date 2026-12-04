<?php
// Kelas hero terpusat. Diatur di Admin > Pengaturan Tampilan > Hero Laman.
// Jangan tulis ukuran/padding hero langsung di halaman; pakai variabel di bawah.

$heroPadKey = (string) (Database::setting('hero_pad', 'compact') ?: 'compact');
if (!in_array($heroPadKey, ['compact', 'normal', 'large'], true)) $heroPadKey = 'compact';

$heroPadClass = match ($heroPadKey) {
    'normal' => 'px-5 py-6 md:px-10 md:py-9',
    'large'  => 'px-6 py-8 md:px-12 md:py-14',
    default  => 'px-5 py-4 md:px-9 md:py-6',
};

$heroGap = match ($heroPadKey) {
    'normal' => ['crumb' => 'mb-2', 'title' => 'mt-3', 'stats' => 'mt-3'],
    'large'  => ['crumb' => 'mb-3', 'title' => 'mt-4', 'stats' => 'mt-4'],
    default  => ['crumb' => 'mb-1.5', 'title' => 'mt-2', 'stats' => 'mt-2.5'],
};

$heroTitleKey = (string) (Database::setting('hero_title', 'md') ?: 'md');
if (!in_array($heroTitleKey, ['sm', 'md', 'lg'], true)) $heroTitleKey = 'md';

$heroTitleClass = match ($heroTitleKey) {
    'sm' => 'text-lg sm:text-xl md:text-2xl',
    'lg' => 'text-2xl sm:text-3xl md:text-4xl',
    default => 'text-xl sm:text-2xl md:text-[2rem]',
};

$heroTitleMt = $heroGap['title'];
$heroCrumbClass = 'text-[11px] md:text-xs text-white/70 ' . $heroGap['crumb'];
$heroStatsClass = $heroGap['stats'] . ' flex flex-wrap items-center gap-2 text-xs md:text-sm';
$heroChipClass = 'px-2.5 py-1 rounded-lg';
$heroActionClass = 'px-3 py-1.5 rounded-lg text-xs md:text-sm';
