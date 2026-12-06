<?php
declare(strict_types=1);
$title = 'Dashboard';
$c = [];
foreach (['warta'=>"SELECT COUNT(*) FROM posts WHERE deleted_at IS NULL",'pages'=>"SELECT COUNT(*) FROM pages WHERE deleted_at IS NULL",'structure'=>"SELECT COUNT(*) FROM structures",'galleries'=>"SELECT COUNT(*) FROM galleries"] as $k=>$q) {
  try { $c[$k] = (int)$db->query($q)->fetchColumn(); } catch (Throwable) { $c[$k] = 0; }
}
// Widget dashboard: hanya aktivitas 24 jam terakhir (riwayat penuh di admin/activity)
try { $recent = $db->query("SELECT a.*, u.name uname FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id WHERE a.created_at > NOW() - INTERVAL 24 HOUR ORDER BY a.created_at DESC LIMIT 50")->fetchAll(); } catch (Throwable) { $recent = []; }
try { $total24 = (int)$db->query("SELECT COUNT(*) FROM activity_logs WHERE created_at > NOW() - INTERVAL 24 HOUR")->fetchColumn(); } catch (Throwable) { $total24 = count($recent); }
try { $drafts = []; } catch (Throwable) { $drafts = []; }
try { $nDraft = 0; } catch (Throwable) { $nDraft = 0; }
try { $upcoming = $db->query("SELECT id,title,event_date,end_date,start_time,end_time,location,description FROM agenda WHERE COALESCE(end_date,event_date)>=CURDATE() ORDER BY event_date LIMIT 5")->fetchAll(); } catch (Throwable) { $upcoming = []; }
try { $nAgenda = (int)$db->query("SELECT COUNT(*) FROM agenda WHERE event_date>=CURDATE()")->fetchColumn(); } catch (Throwable) { $nAgenda = count($upcoming); }
// Grafik warta 6 bulan terakhir
$labels = []; $dataPub = []; $dataDraft = [];
$blnId = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
for ($i = 5; $i >= 0; $i--) { $ts = strtotime("-$i month"); $m = date('Y-m', $ts); $labels[] = $blnId[(int)date('n', $ts)] . date(' y', $ts); }
try {
  $rows = $db->query("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, status, COUNT(*) n FROM posts WHERE deleted_at IS NULL AND created_at >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 5 MONTH),'%Y-%m-01') GROUP BY ym, status")->fetchAll();
  $map = [];
  foreach ($rows as $r) $map[$r['ym']][$r['status']] = (int)$r['n'];
  for ($i = 5; $i >= 0; $i--) { $m = date('Y-m', strtotime("-$i month")); $dataPub[] = $map[$m]['published'] ?? 0; $dataDraft[] = $map[$m]['draft'] ?? 0; }
} catch (Throwable) { $dataPub = array_fill(0,6,0); $dataDraft = array_fill(0,6,0); }
$modIcon = ['warta'=>'fa-newspaper','pages'=>'fa-file-lines','categories'=>'fa-tags','media'=>'fa-photo-film','gallery'=>'fa-images','agenda'=>'fa-calendar-days','structure'=>'fa-sitemap','menus'=>'fa-list-ul','megamenu'=>'fa-layer-group','sliders'=>'fa-clone','widgets'=>'fa-puzzle-piece','footer'=>'fa-shoe-prints','sections'=>'fa-table-columns','settings'=>'fa-gear','users'=>'fa-users','logs'=>'fa-database','db'=>'fa-database','auth'=>'fa-key','extras'=>'fa-trophy'];
$modLabel = ['warta'=>'Warta','pages'=>'Halaman','categories'=>'Kategori','media'=>'Media','gallery'=>'Galeri','agenda'=>'Agenda','structure'=>'Pengurus Kwarcab','menus'=>'Menu','megamenu'=>'Mega Menu','sliders'=>'Slider','widgets'=>'Widget Sidebar','footer'=>'Footer','sections'=>'Section','settings'=>'Pengaturan','users'=>'User','logs'=>'Log','db'=>'Database','auth'=>'Autentikasi','extras'=>'Ekskul & Prestasi'];
$actLabel = ['create'=>'Menambah','update'=>'Mengubah','save'=>'Menyimpan','delete'=>'Menghapus','login'=>'Masuk','logout'=>'Keluar','backup'=>'Backup'];
$actColor = ['create'=>'bg-emerald-500','update'=>'bg-sky-500','save'=>'bg-sky-500','delete'=>'bg-red-500','login'=>'bg-emerald-500','logout'=>'bg-slate-400','backup'=>'bg-violet-500'];
$actBadge = ['create'=>'bg-emerald-100 text-emerald-700','update'=>'bg-sky-100 text-sky-700','save'=>'bg-sky-100 text-sky-700','delete'=>'bg-red-100 text-red-700','login'=>'bg-emerald-100 text-emerald-700','logout'=>'bg-slate-200 text-slate-600','backup'=>'bg-violet-100 text-violet-700'];
$totalAct = count($recent);
$uniqUser = $recent ? count(array_unique(array_map(fn($x)=>$x['uname']??'Sistem',$recent))) : 0;
$nAdd = 0; $nEdit = 0; $nDel = 0; $nLogin = 0;
foreach ($recent as $x) { $a = $x['action'] ?? ''; if ($a==='create') $nAdd++; elseif ($a==='update'||$a==='save') $nEdit++; elseif ($a==='delete') $nDel++; elseif ($a==='login') $nLogin++; }
try{ $onlineNow=(int)$db->query("SELECT COUNT(DISTINCT ip) FROM visitors WHERE created_at >= (NOW() - INTERVAL 5 MINUTE)")->fetchColumn(); $onlineList=$db->query("SELECT ip,page,browser,os,device,MAX(created_at) last_seen,COUNT(*) hits FROM visitors WHERE created_at >= (NOW() - INTERVAL 5 MINUTE) GROUP BY ip,page,browser,os,device ORDER BY last_seen DESC LIMIT 15")->fetchAll(); }catch(Throwable){ $onlineNow=0; $onlineList=[]; }
require ROOT.'/templates/admin/header.php';
?>
<h1 class="text-xl font-extrabold mb-4">Dashboard</h1>
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
<?php foreach ([
  ['Warta',$c['warta'],'fa-newspaper','from-emerald-500 to-teal-600','admin/warta'],
  ['Halaman',$c['pages'],'fa-file-lines','from-sky-500 to-indigo-600','admin/pages'],
  ['Pengurus Kwarcab',$c['structure'],'fa-sitemap','from-amber-500 to-orange-600','admin/structure'],
  ['Galeri',$c['galleries'],'fa-images','from-violet-500 to-purple-600','admin/gallery'],
  ['Online Sekarang',$onlineNow,'fa-signal','from-lime-500 to-green-600','admin/pengunjung'],
] as $s): ?>
<a href="<?= Helper::url($s[4]) ?>" class="bg-gradient-to-br <?= $s[3] ?> text-white rounded-2xl p-4 shadow hover:scale-[1.02] hover:shadow-lg transition">
<span class="w-9 h-9 rounded-xl bg-white/20 grid place-items-center"><i class="fa <?= $s[2] ?>"></i></span>
<p class="text-2xl font-extrabold mt-2"><?= $s[1] ?></p><p class="text-xs text-white/85"><?= $s[0] ?></p></a>
<?php endforeach; ?>
</div>
<!-- Grafik Warta -->
  <div class="bg-white rounded-2xl border p-4 flex flex-col mt-3">
    <div class="flex items-center justify-between mb-2">
      <h2 class="font-bold text-sm"><i class="fa fa-chart-column text-emerald-600 mr-1"></i>Grafik Warta (6 bulan)</h2>
      <span class="text-[11px] text-slate-500">Published vs Draft</span>
    </div>
    <div class="h-64 sm:h-72"><canvas id="newsChart"></canvas></div>
  </div>

<!-- Baris 2: Agenda berdampingan dengan Aktivitas -->
<div class="grid lg:grid-cols-2 gap-3 mt-3">
  <div class="bg-white rounded-2xl border p-4 flex flex-col">
    <div class="flex flex-wrap items-center gap-2 mb-2">
      <h2 class="font-bold text-sm"><i class="fa fa-calendar-days text-violet-500 mr-1"></i>Agenda Terdekat</h2>
      <span class="text-[11px] bg-violet-100 text-violet-700 px-2 py-0.5 rounded-full font-bold"><?= $nAgenda ?> agenda</span>
      <a href="<?= Helper::url('admin/agenda') ?>" class="ml-auto text-[11px] text-emerald-600 font-bold">Kelola →</a>
    </div>
    <div class="flex-1 overflow-y-auto h-[380px] pr-1" style="scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent;">
      <?php if(!$upcoming): ?>
        <div class="py-10 text-center"><span class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-400 grid place-items-center mx-auto"><i class="fa fa-calendar-xmark"></i></span><p class="text-sm text-slate-500 mt-2 font-semibold">Belum ada agenda mendatang</p></div>
      <?php else: foreach($upcoming as $a): $edEnd=(($a['end_date']??'')!=='')?$a['end_date']:$a['event_date']; $dd=(int)floor((strtotime($a['event_date'])-strtotime(date('Y-m-d')))/86400); $ddEnd=(int)floor((strtotime($edEnd)-strtotime(date('Y-m-d')))/86400); $when=$ddEnd<0?'Selesai':(($dd<=0&&$ddEnd>=0)?'Berlangsung':($dd===1?'Besok':($dd<=0?'Hari ini':"H-$dd"))); ?>
        <div class="flex gap-2.5 items-start border border-slate-100 bg-slate-50 rounded-xl px-3 py-2.5 mb-2">
          <span class="w-12 shrink-0 text-center bg-white border rounded-lg py-1"><b class="block text-base leading-none text-violet-600"><?= date('d',strtotime($a['event_date'])) ?></b><span class="text-[10px] text-slate-500 uppercase leading-tight"><?= $blnId[(int)date('n',strtotime($a['event_date']))] ?><br><?= date('Y',strtotime($a['event_date'])) ?></span></span>
          <span class="min-w-0 flex-1">
            <b class="text-sm block truncate"><?= Helper::e($a['title']) ?></b>
            <span class="text-[11px] text-slate-500 block mt-0.5"><i class="fa fa-calendar-day mr-1"></i><?= date('d-m-Y',strtotime($a['event_date'])) ?><?= ($edEnd!==$a['event_date'])?' s/d '.date('d-m-Y',strtotime($edEnd)):'' ?> • <i class="fa fa-location-dot mr-1"></i><?= Helper::e($a['location']?:'Lokasi TBD') ?><?php if(!empty($a['start_time'])): ?> • <i class="fa fa-clock mr-1"></i><?= Helper::e(substr($a['start_time'],0,5)) ?><?= !empty($a['end_time'])?'–'.Helper::e(substr($a['end_time'],0,5)):'' ?><?php endif; ?></span>
            <?php if(!empty($a['description'])): ?><span class="text-xs text-slate-500 block truncate mt-0.5"><?= Helper::e($a['description']) ?></span><?php endif; ?>
          </span>
          <span class="text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0 <?= $dd===0?'bg-red-100 text-red-700':'bg-violet-100 text-violet-700' ?>"><?= $when ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <div class="bg-white rounded-2xl border p-4 flex flex-col">
    <div class="flex flex-wrap items-center gap-2 mb-3">
      <h2 class="font-bold text-sm"><i class="fa fa-clock-rotate-left text-sky-600 mr-1"></i>Aktivitas Terbaru</h2>
      <span class="text-[11px] bg-slate-800 text-white px-2.5 py-0.5 rounded-full font-bold"><?= $total24 ?> / 24 jam</span>
      <?php if($recent): ?>
        <span class="text-[11px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-bold">+<?= $nAdd ?></span>
        <span class="text-[11px] bg-sky-100 text-sky-700 px-2 py-0.5 rounded-full font-bold">✎<?= $nEdit ?></span>
        <span class="text-[11px] bg-red-100 text-red-700 px-2 py-0.5 rounded-full font-bold">🗑<?= $nDel ?></span>
        <span class="text-[11px] bg-violet-100 text-violet-700 px-2 py-0.5 rounded-full font-bold"><?= $uniqUser ?> user</span>
      <?php endif; ?>
      <span class="ml-auto text-[11px] text-slate-400"><i class="fa fa-trash-can mr-1"></i>24 jam</span>
    </div>
    <div class="flex-1 min-h-0">
      <?php if(!$recent): ?>
        <div class="py-10 text-center"><span class="w-12 h-12 rounded-2xl bg-slate-100 grid place-items-center mx-auto text-slate-400"><i class="fa fa-mug-saucer text-xl"></i></span><p class="text-sm text-slate-500 mt-2 font-semibold">Belum ada aktivitas 24 jam terakhir</p><p class="text-xs text-slate-400">Setiap aksi admin tercatat di sini.</p></div>
      <?php else: ?>
        <div class="relative pl-10 h-[380px] overflow-y-auto pr-2 py-1 scroll-smooth" style="scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent;">
          <div class="absolute left-[15px] top-2 bottom-2 w-0.5 bg-gradient-to-b from-emerald-400 via-sky-400 to-violet-400 rounded-full"></div>
          <?php $no=0; foreach($recent as $r): $no++; $dot = $actColor[$r['action']] ?? 'bg-slate-400'; $ic = $modIcon[$r['module']] ?? 'fa-circle-dot'; $ml = $modLabel[$r['module']] ?? $r['module']; $al = $actLabel[$r['action']] ?? $r['action']; $bg = $actBadge[$r['action']] ?? 'bg-slate-200 text-slate-600'; ?>
            <div class="relative pb-4 last:pb-0">
              <span class="absolute -left-10 top-0 w-8 h-8 rounded-full <?= $dot ?> text-white grid place-items-center ring-4 ring-white shadow"><i class="fa <?= $ic ?> text-xs"></i></span>
              <div class="bg-slate-50 hover:bg-emerald-50/60 border border-slate-100 rounded-xl px-3 py-2 transition">
                <p class="text-sm leading-snug"><span class="text-[11px] font-mono text-slate-400 mr-1">#<?= $no ?></span><b><?= Helper::e($r['uname']??'Sistem') ?></b> <span class="text-[11px] font-bold px-1.5 py-0.5 rounded-full <?= $bg ?>"><?= Helper::e($al) ?></span> <span class="text-slate-600"><?= Helper::e($r['description']?:$ml) ?></span></p>
                <p class="text-[11px] text-slate-400 mt-1 flex flex-wrap gap-x-2"><span><i class="fa fa-clock mr-1"></i><?= Helper::e(Helper::ago($r['created_at'])) ?></span><span><i class="fa fa-folder-open mr-1"></i><?= Helper::e($ml) ?></span><?php if(!empty($r['ip'])): ?><span class="font-mono"><i class="fa fa-network-wired mr-1"></i><?= Helper::e($r['ip']) ?></span><?php endif; ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<div class="bg-white rounded-2xl border overflow-hidden mt-3">
  <div class="px-4 py-3 font-bold border-b text-sm flex items-center gap-2"><i class="fa fa-signal text-emerald-500"></i>Pengunjung Online <span class="text-[11px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-bold"><span class="inline-block w-2 h-2 rounded-full bg-emerald-500 mr-1 animate-pulse"></span><?= (int)$onlineNow ?> aktif</span><span class="text-xs font-normal text-slate-400">(5 menit terakhir)</span><a href="<?= Helper::url('admin/pengunjung') ?>" class="ml-auto text-[11px] text-emerald-600 font-bold">Detail <i class="fa fa-arrow-right ml-0.5 text-[10px]"></i></a></div>
  <div class="max-h-[60vh] overflow-y-auto overflow-x-auto"><table class="w-full text-sm min-w-[760px]">
    <thead class="sticky top-0 z-10 bg-slate-50 shadow-[0_1px_0_0_rgb(226,232,240)]"><tr class="text-left text-slate-500 text-xs uppercase"><th class="p-3">Terakhir Aktif</th><th class="p-3">IP</th><th class="p-3">Halaman</th><th class="p-3">Perangkat</th><th class="p-3">Browser</th><th class="p-3">OS</th><th class="p-3">Hits</th></tr></thead>
    <tbody>
    <?php if(empty($onlineList)): ?><tr><td colspan="7" class="p-8 text-center text-slate-500">Tidak ada pengunjung online saat ini.</td></tr><?php endif; ?>
    <?php foreach(($onlineList??[]) as $o): ?>
    <tr class="border-t hover:bg-slate-50">
      <td class="p-3 text-xs whitespace-nowrap"><?= Helper::e(date('H:i:s',strtotime($o['last_seen']))) ?></td>
      <td class="p-3 text-xs font-mono"><?= Helper::e($o['ip']??'-') ?></td>
      <td class="p-3 text-xs max-w-[260px] truncate" title="<?= Helper::e($o['page']??'') ?>"><?= Helper::e($o['page']?:'/') ?></td>
      <td class="p-3 text-xs"><?= Helper::e($o['device']?:'-') ?></td>
      <td class="p-3 text-xs"><?= Helper::e($o['browser']?:'-') ?></td>
      <td class="p-3 text-xs"><?= Helper::e($o['os']?:'-') ?></td>
      <td class="p-3 text-xs font-bold"><?= (int)$o['hits'] ?></td>
    </tr><?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(()=>{const el=document.getElementById('newsChart'); if(!el) return; new Chart(el,{type:'bar',
data:{labels:<?= json_encode($labels) ?>,datasets:[
{label:'Published',data:<?= json_encode($dataPub) ?>,backgroundColor:'#10b981',borderRadius:6},
{label:'Draft',data:<?= json_encode($dataDraft) ?>,backgroundColor:'#f59e0b',borderRadius:6}]},
options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}},scales:{y:{beginAtZero:true,ticks:{stepSize:1}}}}});})();
</script>
<?php require ROOT.'/templates/admin/footer.php'; ?>




