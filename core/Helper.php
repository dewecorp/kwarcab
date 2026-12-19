<?php
declare(strict_types=1);
final class Helper {
    public static function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
    public static function setting(string $k, string $d = ''): string { return Database::setting($k, $d); }
    public static function liveStat(string $name): ?int {
        try {
            $db = Database::conn();
            $n = mb_strtolower(trim($name));
            if (str_contains($n,'prestasi')) return (int)$db->query("SELECT COUNT(*) FROM achievements")->fetchColumn();
        } catch (Throwable) {}
        return null;
    }
    public static function url(string $p = ''): string { $p=ltrim($p,'/'); return $p==='' ? rtrim(BASE_URL,'/') : rtrim(BASE_URL,'/').'/'.$p; }
    // URL menu: dukung absolut (https://web lain), relatif (/profil), # dan mailto/tel
    public static function menuUrl(string $u): array {
        $u = trim($u);
        if ($u === '' || $u === '#') return ['#', '_self'];
        $low = strtolower($u);
        if (str_starts_with($low, 'http://') || str_starts_with($low, 'https://')) return [$u, '_blank'];
        if (str_starts_with($low, 'mailto:') || str_starts_with($low, 'tel:') || str_starts_with($u, '#')) return [$u, '_self'];
        return [self::url(ltrim($u, '/')), '_self'];
    }
    public static function asset(string $p): string {
        $rel = 'assets/' . ltrim($p, '/');
        $v = '';
        $full = ROOT . '/' . $rel;
        if (is_file($full)) $v = '?v=' . filemtime($full);
        return self::url($rel) . $v;
    }
    public static function upload(string $p): string { return self::url('assets/uploads/' . ltrim($p, '/')); }
    // Normalisasi URL di konten lama: absolut ke domain/hosting lama -> domain aktif.
    // Fokus file upload; link biasa ke localhost juga diperbaiki.
    public static function contentHtml(?string $html): string {
        $html = (string) $html;
        if ($html === '') return '';
        $base = rtrim(BASE_URL, '/');
        $html = preg_replace_callback('~((?:https?:)?//)[^"\'<>\s]+?(/assets/uploads/)~i', function ($m) use ($base) {
            return $base . $m[2];
        }, $html) ?? $html;
        $html = str_replace(['http://localhost/kwarcab', 'https://localhost/kwarcab'], $base, $html);
        return $html;
    }
    // Gambar dummy profesional (Unsplash). Stabil via images.unsplash.com photo ID.
    // Kunci agar tak random: seed = id/slug -> foto konsisten per konten.
    public static function dummy(string $seed = '', int $w = 1200, int $h = 700): string {
        $pool = [
            'photo-1523050854058-8df90110c9f1', // kampus wisuda
            'photo-1509062522246-3755977927d7', // kelas belajar
            'photo-1427504494785-3a9ca7044f45', // anak
            'photo-1577896851231-70ef18881754', // pramuka
            'photo-1580582932707-520aed937b7b', // ruang kelas kosong
            'photo-1524178232363-1fb2b075b655', // kuliah
            'photo-1503676260728-1c00da094a0b', // edukasi buku
            'photo-1541339907198-e08756dedf3f', // gedung kampus
            'photo-1571260899304-425eee4c7efc', // wisuda topi
            'photo-1594608661623-aa0bd3a69d98', // lab komputer
        ];
        $i = abs(crc32((string)$seed)) % count($pool);
        return 'https://images.unsplash.com/' . $pool[$i] . '?auto=format&fit=crop&w=' . $w . '&h=' . $h . '&q=70';
    }
    // URL gambar konten: upload asli bila ada, dummy bila kosong
    public static function cover(?string $file, string $seed = '', int $w = 1200, int $h = 700): string {
        $file = trim((string)$file);
        if ($file !== '' && !str_starts_with($file, 'http')) {
            if (is_file(ROOT . '/assets/uploads/' . ltrim($file, '/'))) return self::upload($file);
        } elseif ($file !== '') return self::contentHtml($file);
        return self::dummy($seed ?: 'kwarcab', $w, $h);
    }
    // Gambar pratinjau tautan (og:image): JPEG 1200x630, <300KB agar tampil di WhatsApp.
    // File upload besar dipotong + dikompres ke cache assets/uploads/og/.
    public static function ogImage(?string $file, string $seed = '', int $w = 1200, int $h = 630): string {
        $file = trim((string)$file);
        if ($file === '' || str_starts_with($file, 'http')) {
            return $file !== '' ? self::contentHtml($file) : self::dummy($seed ?: 'kwarcab', $w, $h);
        }
        $rel = ltrim($file, '/');
        $src = ROOT . '/assets/uploads/' . $rel;
        if (!is_file($src)) return self::dummy($seed ?: 'kwarcab', $w, $h);
        $ext = strtolower(pathinfo($src, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) || !function_exists('imagecreatetruecolor')) return self::upload($file);
        $dir = ROOT . '/assets/uploads/og';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        if (!is_dir($dir)) return self::upload($file);
        $name = 'og-' . substr(md5($rel . '|' . filemtime($src) . '|' . $w . 'x' . $h), 0, 24) . '.jpg';
        $out = $dir . '/' . $name;
        if (is_file($out) && filemtime($out) >= filemtime($src)) return self::url('assets/uploads/og/' . $name);
        $img = match ($ext) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($src),
            'png' => @imagecreatefrompng($src),
            'gif' => @imagecreatefromgif($src),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false,
            default => false,
        };
        if (!$img) return self::upload($file);
        $sw = imagesx($img); $sh = imagesy($img);
        if ($sw < 1 || $sh < 1) { imagedestroy($img); return self::upload($file); }
        $target = $w / $h; $srcRatio = $sw / $sh;
        if ($srcRatio > $target) { $cropH = $sh; $cropW = (int)round($sh * $target); }
        else { $cropW = $sw; $cropH = (int)round($sw / $target); }
        $cropX = (int)(($sw - $cropW) / 2); $cropY = (int)(($sh - $cropH) / 2);
        $dst = imagecreatetruecolor($w, $h);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $img, 0, 0, $cropX, $cropY, $w, $h, $cropW, $cropH);
        imagedestroy($img);
        $data = '';
        for ($q = 82; $q >= 40; $q -= 6) {
            ob_start();
            @imagejpeg($dst, null, $q);
            $data = (string)ob_get_clean();
            if (strlen($data) <= 300 * 1024) break;
        }
        imagedestroy($dst);
        if ($data === '' || strlen($data) > 300 * 1024) return self::upload($file);
        if (@file_put_contents($out, $data) === false) return self::upload($file);
        return self::url('assets/uploads/og/' . $name);
    }
    public static function excerpt(string $html, int $len = 140): string {
        $t = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
        return mb_strlen($t) > $len ? mb_substr($t, 0, $len) . '...' : $t;
    }
    public static function tgl(string $d): string {
        $b = ['January'=>'Januari','February'=>'Februari','March'=>'Maret','April'=>'April','May'=>'Mei','June'=>'Juni','July'=>'Juli','August'=>'Agustus','September'=>'September','October'=>'Oktober','November'=>'November','December'=>'Desember'];
        return strtr(date('d F Y', strtotime($d)), $b);
    }
    public static function pageDate(string $table = '', string $dateCol = 'updated_at'): string {
        if ($table !== '') {
            try {
                $pdo = Database::conn();
                $cols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
                $col = in_array($dateCol, $cols, true) ? $dateCol : (in_array('updated_at', $cols, true) ? 'updated_at' : (in_array('created_at', $cols, true) ? 'created_at' : ''));
                if ($col !== '') {
                    $v = $pdo->query("SELECT `$col` FROM `$table` ORDER BY `$col` DESC LIMIT 1")->fetchColumn();
                    if ($v) return self::tgl((string)$v);
                }
            } catch (Throwable) {}
        }
        try {
            $v = Database::conn()->query("SELECT `updated_at` FROM settings ORDER BY `updated_at` DESC LIMIT 1")->fetchColumn();
            if ($v) return self::tgl((string)$v);
        } catch (Throwable) {}
        return self::tgl(date('Y-m-d'));
    }
    // Time ago Asia/Jakarta: baru saja, X mnt/jam/hr lalu
    public static function ago(?string $dt): string {
        if (!$dt) return '-';
        try { $t = new DateTime($dt, new DateTimeZone('Asia/Jakarta')); } catch (Throwable) { return $dt; }
        $now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
        $s = $now->getTimestamp() - $t->getTimestamp();
        if ($s < 0) $s = 0;
        if ($s < 60) return 'baru saja';
        if ($s < 3600) return floor($s / 60) . ' mnt lalu';
        if ($s < 86400) return floor($s / 3600) . ' jam lalu';
        if ($s < 86400 * 7) return floor($s / 86400) . ' hr lalu';
        return self::tgl($dt);
    }
    // Icon-only action buttons (konsisten semua modul)
    public static function iconBtns(array $btns): string {
        $h = '<span class="inline-flex items-center gap-1">';
        foreach ($btns as $b) {
            $t = $b['tip'] ?? '';
            if (($b['kind'] ?? '') === 'link') $h .= '<a href="' . $b['href'] . '" title="' . self::e($t) . '" aria-label="' . self::e($t) . '" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border bg-white text-slate-600 hover:text-emerald-600 hover:border-emerald-300 transition"><i class="fa ' . $b['icon'] . ' text-xs"></i></a>';
            else $h .= '<form method="post"' . (!empty($b['confirm']) ? ' data-confirm' : '') . ' class="inline"><input type="hidden" name="csrf" value="' . Security::csrfToken() . '">' . ($b['extra'] ?? '') . '<button title="' . self::e($t) . '" aria-label="' . self::e($t) . '" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border bg-white ' . ($b['cls'] ?? 'text-slate-600 hover:text-emerald-600 hover:border-emerald-300') . ' transition"><i class="fa ' . $b['icon'] . ' text-xs"></i></button></form>';
        }
        return $h . '</span>';
    }
    // Ikon edit/hapus standar
    public static function editBtn(int $id): array { return ['kind'=>'link','href'=>'?edit='.$id,'icon'=>'fa-pen','tip'=>'Edit']; }
    public static function delBtn(int $id, string $act='delete'): array { return ['icon'=>'fa-trash','tip'=>'Hapus','confirm'=>true,'cls'=>'text-red-600 hover:text-red-700 hover:border-red-300','extra'=>'<input type="hidden" name="act" value="'.$act.'"><input type="hidden" name="id" value="'.$id.'">']; }
    public static function humanDuration(int $s): string {
        if ($s < 60) return $s . ' detik';
        if ($s < 3600) {
            $m = (int) round($s / 60);
            return $m . ' menit';
        }
        if ($s < 86400) {
            $h = (int) floor($s / 3600);
            $m = (int) floor(($s % 3600) / 60);
            return $h . ' jam' . ($m > 0 ? ' ' . $m . ' menit' : '');
        }
        $d = (int) floor($s / 86400);
        return $d . ' hari';
    }
    public static function pruneOldAgenda(PDO $db): int {
        try {
            $st = $db->prepare("DELETE FROM agenda WHERE COALESCE(end_date, event_date) < ?");
            $st->execute([date('Y-m-01')]);
            return (int)$st->rowCount();
        } catch (Throwable) {
            return 0;
        }
    }
    /** Nilai > 0 pertama yang muncul lebih dari sekali; 0 bila tidak ada duplikat. */
    public static function firstDuplicatePositive(array $values): int {
        $seen = [];
        foreach ($values as $v) {
            $v = (int)$v;
            if ($v <= 0) continue;
            if (isset($seen[$v])) return $v;
            $seen[$v] = 1;
        }
        return 0;
    }
    /** Cek apakah file sudah tercatat di pustaka Media (jangan hapus filenya). */
    public static function mediaFileExists(string $filename): bool {
        if ($filename === '') return false;
        try {
            $st = Database::conn()->prepare("SELECT 1 FROM media WHERE filename=? LIMIT 1");
            $st->execute([$filename]);
            return (bool)$st->fetchColumn();
        } catch (Throwable) {
            return false;
        }
    }
    /**
     * Urutkan pengurus/staff.
     * - sort_order > 0 dipakai apa adanya (angka kecil lebih dulu).
     * - sort_order 0 / kosong diurutkan otomatis menurut jabatan:
     *   Ketua/Kepala, Wakil, Sekretaris, Bagian/Kurikulum, Urusan/Keuangan, lainnya.
     */
    public static function orderOfficials(array $rows): array {
        $rank = static function (array $r): int {
            $p = strtolower(trim((string)($r['position'] ?? '')));
            if ($p === '') return 9;
            if (preg_match('/\b(wakil|wapala)\b/', $p)) return 1;
            if (preg_match('/\b(kepala|ketua)\b/', $p)) return 0;
            if (str_contains($p, 'sekretaris')) return 2;
            if (str_contains($p, 'bagian') || str_contains($p, 'kurikulum') || str_contains($p, 'fasilitasi')) return 3;
            if (str_contains($p, 'urusan') || str_contains($p, 'tata usaha') || str_contains($p, 'keuangan') || str_contains($p, 'bendahara') || str_contains($p, 'rumah tangga') || str_contains($p, 'perpustakaan')) return 4;
            return 9;
        };
        usort($rows, static function (array $a, array $b) use ($rank): int {
            $oa = (int)($a['sort_order'] ?? 0);
            $ob = (int)($b['sort_order'] ?? 0);
            $ea = $oa > 0; $eb = $ob > 0;
            if ($ea !== $eb) return $ea ? -1 : 1;      // urutan manual lebih dulu
            if ($ea && $oa !== $ob) return $oa <=> $ob;
            $ra = $rank($a); $rb = $rank($b);
            if ($ra !== $rb) return $ra <=> $rb;
            return (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0);
        });
        return $rows;
    }
    public static function paginate(int $total, int $per, int $page, string $base): string {
        $pages = max(1, (int)ceil($total / $per));
        if ($pages < 2) return '';
        $sep = str_contains($base, '?') ? '&' : '?';
        $h = '<nav class="flex gap-1 justify-center mt-6">';
        for ($i = 1; $i <= $pages; $i++) {
            $a = $i === $page ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-emerald-50 dark:bg-slate-800 dark:text-slate-100 dark:border-slate-700 dark:hover:bg-slate-700';
            $h .= '<a href="' . $base . $sep . 'page=' . $i . '" class="px-3 py-1.5 rounded-lg border text-sm ' . $a . '">' . $i . '</a>';
        }
        return $h . '</nav>';
    }
    public static function prestasiCardStyle(string $color = 'amber', string $custom = ''): array {
        switch ($color) {
            case 'theme':
                return [
                    'header_cls' => 'text-white shadow-sm',
                    'header_style' => 'background: linear-gradient(135deg, var(--school-primary, #059669), var(--school-accent, #f59e0b));',
                    'badge_cls' => 'bg-white/20 text-white',
                    'year_cls' => 'bg-black/25 text-white',
                    'medal_icon_cls' => '',
                    'medal_icon_style' => 'color: var(--school-accent, #f59e0b);',
                    'count_pill_cls' => 'border',
                    'count_pill_style' => 'background: color-mix(in srgb, var(--school-primary, #059669) 15%, transparent); color: var(--school-primary, #059669); border-color: color-mix(in srgb, var(--school-primary, #059669) 30%, transparent);',
                    'title_icon_style' => 'color: var(--school-accent, #f59e0b);'
                ];
            case 'emerald':
                return [
                    'header_cls' => 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-sm',
                    'header_style' => '',
                    'badge_cls' => 'bg-white/25 text-white',
                    'year_cls' => 'bg-slate-900/30 text-white',
                    'medal_icon_cls' => 'text-emerald-500',
                    'medal_icon_style' => '',
                    'count_pill_cls' => 'bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-200',
                    'count_pill_style' => '',
                    'title_icon_style' => 'color: #10b981;'
                ];
            case 'ocean':
                return [
                    'header_cls' => 'bg-gradient-to-r from-sky-500 to-blue-600 text-white shadow-sm',
                    'header_style' => '',
                    'badge_cls' => 'bg-white/25 text-white',
                    'year_cls' => 'bg-slate-900/30 text-white',
                    'medal_icon_cls' => 'text-sky-500',
                    'medal_icon_style' => '',
                    'count_pill_cls' => 'bg-sky-100 dark:bg-sky-900 text-sky-700 dark:text-sky-200',
                    'count_pill_style' => '',
                    'title_icon_style' => 'color: #0284c7;'
                ];
            case 'royal':
                return [
                    'header_cls' => 'bg-gradient-to-r from-indigo-500 to-violet-600 text-white shadow-sm',
                    'header_style' => '',
                    'badge_cls' => 'bg-white/25 text-white',
                    'year_cls' => 'bg-slate-900/30 text-white',
                    'medal_icon_cls' => 'text-indigo-500',
                    'medal_icon_style' => '',
                    'count_pill_cls' => 'bg-indigo-100 dark:bg-indigo-900 text-indigo-700 dark:text-indigo-200',
                    'count_pill_style' => '',
                    'title_icon_style' => 'color: #6366f1;'
                ];
            case 'violet':
                return [
                    'header_cls' => 'bg-gradient-to-r from-purple-500 to-fuchsia-600 text-white shadow-sm',
                    'header_style' => '',
                    'badge_cls' => 'bg-white/25 text-white',
                    'year_cls' => 'bg-slate-900/30 text-white',
                    'medal_icon_cls' => 'text-purple-500',
                    'medal_icon_style' => '',
                    'count_pill_cls' => 'bg-purple-100 dark:bg-purple-900 text-purple-700 dark:text-purple-200',
                    'count_pill_style' => '',
                    'title_icon_style' => 'color: #a855f7;'
                ];
            case 'rose':
                return [
                    'header_cls' => 'bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-sm',
                    'header_style' => '',
                    'badge_cls' => 'bg-white/25 text-white',
                    'year_cls' => 'bg-slate-900/30 text-white',
                    'medal_icon_cls' => 'text-rose-500',
                    'medal_icon_style' => '',
                    'count_pill_cls' => 'bg-rose-100 dark:bg-rose-900 text-rose-700 dark:text-rose-200',
                    'count_pill_style' => '',
                    'title_icon_style' => 'color: #f43f5e;'
                ];
            case 'cyan':
                return [
                    'header_cls' => 'bg-gradient-to-r from-cyan-500 to-teal-500 text-white shadow-sm',
                    'header_style' => '',
                    'badge_cls' => 'bg-white/25 text-white',
                    'year_cls' => 'bg-slate-900/30 text-white',
                    'medal_icon_cls' => 'text-cyan-600',
                    'medal_icon_style' => '',
                    'count_pill_cls' => 'bg-cyan-100 dark:bg-cyan-900 text-cyan-700 dark:text-cyan-200',
                    'count_pill_style' => '',
                    'title_icon_style' => 'color: #06b6d4;'
                ];
            case 'midnight':
                return [
                    'header_cls' => 'bg-gradient-to-r from-slate-800 to-slate-950 text-white shadow-sm',
                    'header_style' => '',
                    'badge_cls' => 'bg-white/20 text-white',
                    'year_cls' => 'bg-white/10 text-slate-300',
                    'medal_icon_cls' => 'text-amber-400',
                    'medal_icon_style' => '',
                    'count_pill_cls' => 'bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300',
                    'count_pill_style' => '',
                    'title_icon_style' => 'color: #e2e8f0;'
                ];
            case 'custom':
                if (preg_match('/^#[0-9a-fA-F]{3,6}$/', $custom)) {
                    return [
                        'header_cls' => 'text-white shadow-sm',
                        'header_style' => "background: linear-gradient(135deg, {$custom}, color-mix(in srgb, {$custom} 70%, #000));",
                        'badge_cls' => 'bg-white/25 text-white',
                        'year_cls' => 'bg-black/30 text-white',
                        'medal_icon_cls' => '',
                        'medal_icon_style' => "color: {$custom};",
                        'count_pill_cls' => 'border',
                        'count_pill_style' => "background: color-mix(in srgb, {$custom} 15%, transparent); color: {$custom}; border-color: color-mix(in srgb, {$custom} 30%, transparent);",
                        'title_icon_style' => "color: {$custom};"
                    ];
                }
            case 'amber':
            default:
                return [
                    'header_cls' => 'bg-gradient-to-r from-amber-400 to-orange-500 text-white shadow-sm',
                    'header_style' => '',
                    'badge_cls' => 'bg-white/25 text-white',
                    'year_cls' => 'bg-slate-900/30 text-white',
                    'medal_icon_cls' => 'text-amber-500',
                    'medal_icon_style' => '',
                    'count_pill_cls' => 'bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-200',
                    'count_pill_style' => '',
                    'title_icon_style' => 'color: #f59e0b;'
                ];
        }
    }
}
