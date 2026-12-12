<?php declare(strict_types=1); Auth::requireRole(['administrator']); $title='Log Aktivitas';

$q = trim((string)($_GET['q'] ?? ''));
$module = preg_replace('/[^a-z0-9_\-]/i', '', (string)($_GET['module'] ?? ''));
$action = preg_replace('/[^a-z0-9_\-]/i', '', (string)($_GET['action'] ?? ''));
$pageNo = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($pageNo - 1) * $perPage;

$where = ['a.created_at > NOW() - INTERVAL 24 HOUR'];
$args = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(a.description LIKE ? OR a.ip LIKE ? OR u.name LIKE ? OR u.username LIKE ?)';
    array_push($args, $like, $like, $like, $like);
}
if ($module !== '') { $where[] = 'a.module = ?'; $args[] = $module; }
if ($action !== '') { $where[] = 'a.action = ?'; $args[] = $action; }
$whereSql = implode(' AND ', $where);

try {
    $st = $db->prepare("SELECT COUNT(*) FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id WHERE $whereSql");
    $st->execute($args);
    $total = (int)$st->fetchColumn();
} catch (Throwable $e) { $total = 0; }

try {
    $st = $db->prepare("SELECT a.*, u.name uname, u.username uusername FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id WHERE $whereSql ORDER BY a.created_at DESC LIMIT $perPage OFFSET $offset");
    $st->execute($args);
    $rows = $st->fetchAll();
} catch (Throwable $e) { $rows = []; }

try { $todayCount = (int)$db->query("SELECT COUNT(*) FROM activity_logs WHERE created_at >= CURDATE()")->fetchColumn(); } catch (Throwable) { $todayCount = 0; }
try { $loginCount = (int)$db->query("SELECT COUNT(*) FROM activity_logs WHERE action='login' AND created_at > NOW() - INTERVAL 24 HOUR")->fetchColumn(); } catch (Throwable) { $loginCount = 0; }
try { $deleteCount = (int)$db->query("SELECT COUNT(*) FROM activity_logs WHERE action='delete' AND created_at > NOW() - INTERVAL 24 HOUR")->fetchColumn(); } catch (Throwable) { $deleteCount = 0; }
try { $failCount = (int)$db->query("SELECT COUNT(*) FROM login_attempts WHERE attempted_at > NOW() - INTERVAL 24 HOUR")->fetchColumn(); } catch (Throwable) { $failCount = 0; }
try { $modules = $db->query("SELECT DISTINCT module FROM activity_logs WHERE module<>'' ORDER BY module")->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable) { $modules = []; }
try { $actions = $db->query("SELECT DISTINCT action FROM activity_logs WHERE action<>'' ORDER BY action")->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable) { $actions = []; }
try {
    $fails = $db->query("SELECT ip, username, COUNT(*) n, MAX(attempted_at) last_at FROM login_attempts WHERE attempted_at > NOW() - INTERVAL 24 HOUR GROUP BY ip, username ORDER BY n DESC, last_at DESC LIMIT 15")->fetchAll();
} catch (Throwable) { $fails = []; }

$actLabel = ['create'=>'Tambah','update'=>'Ubah','save'=>'Simpan','delete'=>'Hapus','login'=>'Masuk','logout'=>'Keluar','backup'=>'Backup'];
$actBadge = ['create'=>'bg-emerald-100 text-emerald-700','update'=>'bg-sky-100 text-sky-700','save'=>'bg-sky-100 text-sky-700','delete'=>'bg-red-100 text-red-700','login'=>'bg-emerald-100 text-emerald-700','logout'=>'bg-slate-200 text-slate-600','backup'=>'bg-violet-100 text-violet-700'];
$qs = fn(array $over = []): string => Helper::url('admin/activity?' . http_build_query(array_filter(array_merge(['q'=>$q,'module'=>$module,'action'=>$action], $over), fn($v) => $v !== '' && $v !== null)));
$pages = max(1, (int)ceil($total / $perPage));

require ROOT.'/templates/admin/header.php'; ?>
<div class="flex flex-wrap items-center gap-2 mb-4">
  <h1 class="text-xl font-extrabold"><i class="fa fa-clock-rotate-left text-emerald-600 mr-1"></i>Log Aktivitas</h1>
  <span class="text-[11px] bg-emerald-100 text-emerald-700 px-2.5 py-0.5 rounded-full font-bold">24 jam terakhir</span>
  <span class="text-[11px] text-slate-400">Setiap aksi admin, login, dan backup tercatat di sini.</span>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
<?php foreach ([
  ['Hari Ini',$todayCount,'fa-calendar-day','from-emerald-500 to-teal-600'],
  ['Login 24 Jam',$loginCount,'fa-key','from-sky-500 to-indigo-600'],
  ['Hapus 24 Jam',$deleteCount,'fa-trash-can','from-rose-500 to-pink-600'],
  ['Login Gagal 24 Jam',$failCount,'fa-triangle-exclamation','from-amber-500 to-orange-600'],
] as $c): ?>
  <div class="rounded-2xl p-4 text-white bg-gradient-to-br <?= $c[3] ?> shadow-sm">
    <i class="fa <?= $c[2] ?> text-white/70"></i>
    <p class="text-2xl font-extrabold mt-2"><?= number_format((int)$c[1],0,',','.') ?></p>
    <p class="text-xs text-white/85 font-semibold mt-0.5"><?= $c[0] ?></p>
  </div>
<?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl border p-4 mb-4">
  <form method="get" action="<?= Helper::url('admin/activity') ?>" class="flex flex-wrap items-end gap-2">
    <label class="text-xs font-bold grid gap-1 flex-1 min-w-[180px]">Cari<input name="q" value="<?= Helper::e($q) ?>" placeholder="deskripsi, IP, atau nama user" class="border rounded-xl p-2 font-normal"></label>
    <label class="text-xs font-bold grid gap-1">Modul<select name="module" class="border rounded-xl p-2 font-normal"><option value="">Semua</option><?php foreach($modules as $m): ?><option value="<?= Helper::e($m) ?>" <?= $module===$m?'selected':'' ?>><?= Helper::e($m) ?></option><?php endforeach; ?></select></label>
    <label class="text-xs font-bold grid gap-1">Aksi<select name="action" class="border rounded-xl p-2 font-normal"><option value="">Semua</option><?php foreach($actions as $a): ?><option value="<?= Helper::e($a) ?>" <?= $action===$a?'selected':'' ?>><?= Helper::e($actLabel[$a] ?? $a) ?></option><?php endforeach; ?></select></label>
    <button class="bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold px-4 py-2 rounded-xl"><i class="fa fa-magnifying-glass mr-1"></i>Cari</button>
    <a href="<?= Helper::url('admin/activity') ?>" class="border text-sm px-4 py-2 rounded-xl">Reset</a>
  </form>
</div>

<div class="bg-white rounded-2xl border overflow-hidden">
  <div class="px-4 py-3 border-b flex flex-wrap items-center gap-2"><h2 class="font-bold text-sm"><i class="fa fa-list-ul text-slate-500 mr-1"></i>Aktivitas</h2><span class="text-xs text-slate-400"><?= number_format($total,0,',','.') ?> data</span><span class="ml-auto text-xs text-slate-400">Halaman <?= $pageNo ?> / <?= $pages ?></span></div>
  <div class="max-h-[68vh] overflow-auto"><table class="w-full text-sm min-w-[760px]">
    <thead><tr class="text-left text-slate-500 text-xs uppercase bg-slate-50"><th class="p-3 sticky top-0 z-10 bg-slate-50">No</th><th class="p-3 sticky top-0 z-10 bg-slate-50">Waktu</th><th class="p-3 sticky top-0 z-10 bg-slate-50">User</th><th class="p-3 sticky top-0 z-10 bg-slate-50">Aksi</th><th class="p-3 sticky top-0 z-10 bg-slate-50">Modul</th><th class="p-3 sticky top-0 z-10 bg-slate-50">Keterangan</th><th class="p-3 sticky top-0 z-10 bg-slate-50">IP</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="p-10 text-center text-slate-500"><i class="fa fa-mug-saucer text-3xl block mb-2"></i>Belum ada aktivitas pada filter ini.</td></tr><?php endif; ?>
    <?php foreach ($rows as $i => $r): $a=$r['action']??''; ?>
    <tr class="border-t hover:bg-slate-50 align-top">
      <td class="p-3 text-xs text-slate-400 tabular-nums"><?= $offset + $i + 1 ?></td>
      <td class="p-3 whitespace-nowrap text-xs text-slate-500"><?= Helper::e(date('d-m-Y H:i', strtotime((string)$r['created_at']))) ?><span class="block text-[11px] text-slate-400"><?= Helper::e(Helper::ago($r['created_at'])) ?></span></td>
      <td class="p-3 whitespace-nowrap"><b class="block"><?= Helper::e($r['uname'] ?: 'Sistem') ?></b><?php if(!empty($r['uusername'])): ?><span class="text-[11px] text-slate-400">@<?= Helper::e($r['uusername']) ?></span><?php endif; ?></td>
      <td class="p-3"><span class="text-[11px] font-bold px-2 py-0.5 rounded-full <?= $actBadge[$a] ?? 'bg-slate-200 text-slate-600' ?>"><?= Helper::e($actLabel[$a] ?? $a) ?></span></td>
      <td class="p-3 text-xs text-slate-500 whitespace-nowrap"><?= Helper::e($r['module']) ?></td>
      <td class="p-3 text-slate-700"><?= Helper::e($r['description'] ?: '-') ?></td>
      <td class="p-3 font-mono text-xs text-slate-500 whitespace-nowrap"><?= Helper::e($r['ip'] ?: '-') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
  <div class="px-4 py-3 border-t flex items-center justify-center gap-1 flex-wrap">
    <?php for ($i=1; $i<=$pages; $i++): if ($pages > 12 && $i > 3 && $i < $pages-2 && abs($i-$pageNo) > 1) { if ($i === 4 || $i === $pages-3) echo '<span class="px-2 text-slate-400">...</span>'; continue; } ?>
    <a href="<?= $qs(['page'=>$i]) ?>" class="px-3 py-1.5 rounded-lg text-xs font-bold border <?= $i===$pageNo?'bg-emerald-600 text-white border-emerald-600':'bg-white text-slate-600 hover:bg-slate-50' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<div class="bg-white rounded-2xl border overflow-hidden mt-4">
  <div class="px-4 py-3 border-b"><h2 class="font-bold text-sm"><i class="fa fa-triangle-exclamation text-amber-500 mr-1"></i>Percobaan Login Gagal (24 jam)</h2></div>
  <div class="overflow-x-auto"><table class="w-full text-sm min-w-[560px]">
    <tr class="text-left text-slate-500 text-xs uppercase bg-slate-50"><th class="p-3">IP</th><th class="p-3">Username</th><th class="p-3">Jumlah</th><th class="p-3">Terakhir</th></tr>
    <?php if (!$fails): ?><tr><td colspan="4" class="p-6 text-center text-slate-500">Tidak ada percobaan login gagal.</td></tr><?php endif; ?>
    <?php foreach ($fails as $f): ?>
    <tr class="border-t"><td class="p-3 font-mono text-xs"><?= Helper::e($f['ip']) ?></td><td class="p-3"><?= Helper::e($f['username']) ?></td><td class="p-3 font-bold"><?= (int)$f['n'] ?></td><td class="p-3 text-xs text-slate-500"><?= Helper::e(date('d-m-Y H:i', strtotime((string)$f['last_at']))) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?php require ROOT.'/templates/admin/footer.php'; ?>
