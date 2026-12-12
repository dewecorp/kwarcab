<?php
declare(strict_types=1);
$title='Warta'; $q=trim($_GET['q']??''); $fcat=trim($_GET['cat']??''); $fdate=trim($_GET['date']??''); $fmonth=trim($_GET['month']??''); $fyear=trim($_GET['year']??''); $page=max(1,(int)($_GET['page']??1)); $per=10; $off=($page-1)*$per;
$edit=null; if(isset($_GET['edit'])){ $s=$db->prepare("SELECT * FROM posts WHERE id=? AND deleted_at IS NULL"); $s->execute([(int)$_GET['edit']]); $edit=$s->fetch(); }
if(($_GET['ajax']??'')==='posts'){
  header('Content-Type: application/json; charset=utf-8');
  $q=trim($_GET['q']??''); $pr=[]; $w="WHERE p.status='published' AND p.deleted_at IS NULL";
  if($q!==''){ $w.=" AND p.title LIKE ?"; $pr[]="%$q%"; }
  $st=$db->prepare("SELECT p.id,p.title,p.slug,c.name cat FROM posts p LEFT JOIN categories c ON c.id=p.category_id $w ORDER BY p.published_at DESC,p.id DESC LIMIT 20"); $st->execute($pr);
  $items=[]; foreach($st->fetchAll() as $r){ $items[]=['id'=>(int)$r['id'],'title'=>$r['title'],'slug'=>$r['slug'],'cat'=>$r['cat']??'Warta','url'=>Helper::url('warta/'.$r['slug'])]; }
  echo json_encode(['ok'=>true,'items'=>$items],JSON_UNESCAPED_UNICODE); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!Security::verifyCsrf($_POST['csrf']??null)){ Session::flash('err','CSRF tidak valid.'); header('Location: '.Helper::url('admin/warta')); exit; }
  $act=$_POST['act']??'save';
  $isAuthorPost = ($_SESSION['user']['role'] ?? '') === 'author'; $uidPost = (int)$_SESSION['user']['id'];
  if ($isAuthorPost && in_array($act,['delete','toggle'],true)) { $own=$db->prepare("SELECT id FROM posts WHERE id=? AND author_id=?"); $own->execute([(int)$_POST['id'],$uidPost]); if(!$own->fetch()){ Session::flash('err','Akses ditolak.'); header('Location: '.Helper::url('admin/warta')); exit; } }
  if($act==='bulk_delete'){ $ids=array_filter(array_map('intval',(array)($_POST['ids']??[]))); if(!$ids){ Session::flash('err','Pilih minimal 1 data.'); } else { $ph=implode(',',array_fill(0,count($ids),'?')); if($isAuthorPost){ $st=$db->prepare("UPDATE posts SET deleted_at=NOW() WHERE id IN ($ph) AND author_id=?"); $st->execute(array_merge(array_values($ids),[$uidPost])); } else { $st=$db->prepare("UPDATE posts SET deleted_at=NOW() WHERE id IN ($ph)"); $st->execute(array_values($ids)); } Auth::log($db,'delete','warta','Hapus bulk warta'); Session::flash('ok',$st->rowCount().' warta dihapus.'); } }
  elseif($act==='delete'){ $db->prepare("UPDATE posts SET deleted_at=NOW() WHERE id=?")->execute([(int)$_POST['id']]); Auth::log($db,'delete','warta','Hapus warta'); Session::flash('ok','Warta dihapus.'); }
  elseif($act==='toggle'){ $db->prepare("UPDATE posts SET status=CASE WHEN status='published' THEN 'draft' ELSE 'published' END WHERE id=?")->execute([(int)$_POST['id']]); Auth::log($db,'update','warta','Ubah status warta'); Session::flash('ok','Status diubah.'); }
  else{
    $t=trim($_POST['title']??''); if($t===''){ Session::flash('err','Judul wajib.'); header('Location: '.Helper::url('admin/warta')); exit; }
    $slug=Security::slug($_POST['slug']??$t); if($slug==='')$slug='warta-'.time();
    $img=$_POST['old_img']??null;
    if(!empty($_POST['clear_img']))$img=null;
    if(!empty($_FILES['img']['name']??'')){ $e=Security::validImage($_FILES['img'],$APP); if($e){ Session::flash('err',$e); header('Location: '.Helper::url('admin/warta')); exit; } $n=Security::safeName($_FILES['img']['name']); move_uploaded_file($_FILES['img']['tmp_name'],ROOT.'/assets/uploads/'.$n); $img=$n; }
    $auId=(int)$_SESSION['user']['id'];
    // Kolom editor: siapa yang membuat berita (boleh diedit dari form warta)
    $penulisName=trim((string)($_POST['penulis']??''));
    $pub=trim($_POST['published_at']??'');
if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$pub)){
  $keepTime=null;
  if(!empty($_POST['id'])){ $oldp=$db->prepare("SELECT published_at FROM posts WHERE id=?"); $oldp->execute([(int)$_POST['id']]); $op=$oldp->fetchColumn(); if($op && strpos((string)$op,$pub)===0) $keepTime=date('H:i:s',strtotime((string)$op)); }
  $pub=$pub.' '.($keepTime?:date('H:i:s'));
} elseif($pub==='') { $pub=date('Y-m-d H:i:s'); }
$d=['title'=>$t,'slug'=>$slug,'cat'=>$_POST['category_id']?:null,'ex'=>$_POST['excerpt']??'','ct'=>Helper::contentHtml((string)($_POST['content']??'')),'img'=>$img,'st'=>$_POST['status']??'draft','pub'=>$pub,'au'=>$auId,'an'=>$penulisName];
    try{
      if(!empty($_POST['id'])){ $db->prepare("UPDATE posts SET title=?,slug=?,category_id=?,excerpt=?,content=?,featured_image=?,status=?,published_at=?,author_name=? WHERE id=?")->execute([$d['title'],$d['slug'],$d['cat'],$d['ex'],$d['ct'],$d['img'],$d['st'],$d['pub'],$d['an']!==''?$d['an']:null,(int)$_POST['id']]); Auth::log($db,'update','warta',"Ubah $t"); }
      else{ $db->prepare("INSERT INTO posts(title,slug,category_id,excerpt,content,featured_image,status,author_id,author_name,published_at) VALUES(?,?,?,?,?,?,?,?,?,?)")->execute([$d['title'],$d['slug'],$d['cat'],$d['ex'],$d['ct'],$d['img'],$d['st'],$d['au'],$d['an']!==''?$d['an']:null,$d['pub']]); Auth::log($db,'create','warta',"Tambah $t"); }
      Session::flash('ok','Warta disimpan.');
    }catch(Throwable $e){ Session::flash('err','Warta gagal disimpan.'); }
  }
  header('Location: '.Helper::url('admin/warta')); exit;
}
$cats=$db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
try{ $pyears=$db->query("SELECT DISTINCT YEAR(COALESCE(published_at,created_at)) y FROM posts WHERE deleted_at IS NULL ORDER BY y DESC")->fetchAll(PDO::FETCH_COLUMN); }catch(Throwable){ $pyears=[]; }
$isAuthor = ($_SESSION['user']['role'] ?? '') === 'author'; $uid = (int)$_SESSION['user']['id'];
if ($isAuthor && $edit && (int)($edit['author_id'] ?? 0) !== $uid) $edit = null;
$w="WHERE p.deleted_at IS NULL"; $pr=[];
if($q){$w.=" AND p.title LIKE ?";$pr[]="%$q%";}
if($fcat!==''){if($fcat==='0'){$w.=" AND p.category_id IS NULL";}else{$w.=" AND p.category_id=?";$pr[]=(int)$fcat;}}
if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fdate)){$w.=" AND DATE(COALESCE(p.published_at,p.created_at))=?";$pr[]=$fdate;}
if(preg_match('/^\d{4}-\d{2}$/',$fmonth)){$w.=" AND DATE_FORMAT(COALESCE(p.published_at,p.created_at),'%Y-%m')=?";$pr[]=$fmonth;}
if(preg_match('/^\d{4}$/',$fyear)){$w.=" AND YEAR(COALESCE(p.published_at,p.created_at))=?";$pr[]=$fyear;}
if ($isAuthor) { $w .= " AND p.author_id=$uid"; }
$st=$db->prepare("SELECT COUNT(*) FROM posts p $w"); $st->execute($pr); $total=(int)$st->fetchColumn();
$pages=max(1,(int)ceil($total/$per)); if($page>$pages){$page=$pages;$off=($page-1)*$per;}
$pagQs=array_filter(['q'=>$q,'cat'=>$fcat,'date'=>$fdate,'month'=>$fmonth,'year'=>$fyear],fn($v)=>$v!=='');
$pagBase=Helper::url('admin/warta').($pagQs?'?'.http_build_query($pagQs):'');
$st=$db->prepare("SELECT p.*,c.name cat FROM posts p LEFT JOIN categories c ON c.id=p.category_id $w ORDER BY p.id DESC LIMIT $per OFFSET $off"); $st->execute($pr); $rows=$st->fetchAll();
require ROOT.'/templates/admin/header.php'; ?>
<div class="flex flex-wrap items-center gap-2 mb-4">
  <h1 class="text-xl font-extrabold"><i class="fa fa-newspaper text-emerald-600 mr-1"></i>Warta</h1>
  <span class="text-[11px] bg-slate-800 text-white px-2.5 py-0.5 rounded-full font-bold"><?= $total ?> warta</span>
  <form class="ml-2 hidden sm:flex gap-1"><input name="q" value="<?= Helper::e($q) ?>" placeholder="Cari judul..." class="border rounded-lg px-3 py-1.5 text-sm w-52"><button type="submit" title="Cari" aria-label="Cari" class="bg-slate-800 text-white px-3 rounded-lg text-sm"><i class="fa fa-search text-xs"></i></button></form>
  <a href="<?= Helper::url('admin/warta-add') ?>" class="ml-auto bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold px-4 py-2 rounded-xl shadow inline-flex items-center gap-1"><i class="fa fa-plus mr-1"></i>Tambah Warta</a>
</div>
<form id="postFilter" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-2 mb-4 text-sm"><input name="q" id="pq" value="<?= Helper::e($q) ?>" placeholder="Cari judul..." class="border rounded-lg px-3 py-1.5"><select name="cat" id="pcat" class="border rounded-lg px-3 py-1.5"><option value="">Semua kategori</option><option value="0" <?= $fcat==='0'?'selected':'' ?>>Tanpa kategori</option><?php foreach($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (string)$fcat===(string)$c['id']?'selected':'' ?>><?= Helper::e($c['name']) ?></option><?php endforeach; ?></select><input type="date" name="date" id="pdate" value="<?= Helper::e($fdate) ?>" title="Filter tanggal" class="border rounded-lg px-3 py-1.5"><input type="month" name="month" id="pmonth" value="<?= Helper::e($fmonth) ?>" title="Filter bulan" class="border rounded-lg px-3 py-1.5"><select name="year" id="pyear" class="border rounded-lg px-3 py-1.5"><option value="">Semua tahun</option><?php foreach($pyears as $y): ?><option value="<?= $y ?>" <?= (string)$fyear===(string)$y?'selected':'' ?>><?= $y ?></option><?php endforeach; ?></select><a href="<?= Helper::url('admin/warta') ?>" class="px-3 py-1.5 border rounded-lg text-center" title="Reset">Reset</a></form>
<script>
(function(){
  const f=document.getElementById('postFilter');if(!f)return;
  let t=null;
  f.querySelector('#pq')?.addEventListener('input',()=>{clearTimeout(t);t=setTimeout(()=>f.submit(),500)});
  ['pcat','pdate','pmonth','pyear'].forEach(id=>f.querySelector('#'+id)?.addEventListener('change',()=>f.submit()));
})();
</script>
<form method="post" id="bulkForm"><?= Security::csrfField() ?><input type="hidden" name="act" value="bulk_delete"></form>
<div class="bg-white rounded-2xl border overflow-hidden">
  <div class="flex items-center gap-2 px-3 py-2 bg-slate-50 border-b text-sm"><span id="selCount" class="text-slate-500">0 dipilih</span><button type="button" id="btnBulk" class="ml-auto bg-red-600 hover:bg-red-500 text-white text-xs font-bold px-3 py-1.5 rounded-lg"><i class="fa fa-trash mr-1"></i>Hapus Terpilih</button></div>
  <div class="overflow-x-auto"><table class="w-full text-sm min-w-[640px]">
  <tr class="text-left text-slate-500 text-xs uppercase bg-slate-50"><th class="p-3 w-8"><input type="checkbox" id="checkAllPosts"></th><th class="p-3 w-10">No</th><th class="p-3">Judul</th><th class="p-3">Kategori</th><th class="p-3">Status</th><th class="p-3">Tanggal</th><th class="p-3 text-right">Aksi</th></tr>
  <?php if(!$rows): ?><tr><td colspan="7" class="p-10 text-center text-slate-500"><i class="fa fa-newspaper text-3xl block mb-2"></i>Belum ada warta. Klik Tambah Warta.</td></tr><?php endif; ?>
  <?php $no=$off+1; foreach($rows as $r): ?>
  <tr class="border-t hover:bg-slate-50">
    <td class="p-3"><input type="checkbox" form="bulkForm" name="ids[]" value="<?= $r['id'] ?>" class="rowcheck"></td><td class="p-3 text-slate-500"><?= $no++ ?></td><td class="p-3 font-semibold"><?= Helper::e($r['title']) ?><span class="block text-[11px] font-normal text-slate-400"><?= Helper::e($r['cat']??'Tanpa kategori') ?> • /warta/<?= Helper::e($r['slug']) ?></span></td>
    <td class="p-3"><span class="inline-block text-xs font-semibold px-2 py-1 rounded-full bg-sky-50 text-sky-700 whitespace-nowrap"><?= Helper::e($r['cat']??'Tanpa kategori') ?></span></td>
    <td class="p-3"><span class="text-xs font-bold px-2 py-0.5 rounded-full <?= $r['status']==='published'?'bg-emerald-100 text-emerald-700':'bg-amber-100 text-amber-700' ?>"><?= $r['status'] ?></span></td>
    <td class="p-3 text-xs text-slate-500"><?= Helper::e(Helper::tgl($r['published_at']??$r['created_at'])) ?></td>
    <td class="p-3"><span class="flex gap-1 justify-end">
    <a href="<?= Helper::url('admin/warta-edit').'?id='.$r['id'] ?>" class="w-8 h-8 border rounded-lg grid place-items-center bg-white hover:text-emerald-600" title="Edit"><i class="fa fa-pen text-xs"></i></a>
    <a href="<?= Helper::url('warta/'.$r['slug']) ?>" target="_blank" rel="noopener noreferrer" class="w-8 h-8 border rounded-lg grid place-items-center bg-white hover:text-sky-600" title="Lihat"><i class="fa fa-eye text-xs"></i></a>
    <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= Security::csrfToken() ?>"><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="w-8 h-8 border rounded-lg grid place-items-center bg-white hover:text-amber-600" title="Publish/Draft"><i class="fa fa-arrows-rotate text-xs"></i></button></form>
    <form method="post" data-confirm class="inline"><?= Security::csrfField() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="w-8 h-8 border rounded-lg grid place-items-center bg-white text-red-600" title="Hapus"><i class="fa fa-trash text-xs"></i></button></form>
    </span></td></tr><?php endforeach; ?></table></div>
</div>
<div class="mt-3 text-sm"><?= Helper::paginate($total,$per,$page,$pagBase) ?></div>

<script>
(function(){const ca=document.getElementById('checkAllPosts'),sc=document.getElementById('selCount'),bb=document.getElementById('btnBulk'),bf=document.getElementById('bulkForm');if(!ca||!bb||!bf)return;const up=()=>{sc.textContent=document.querySelectorAll('.rowcheck:checked').length+' dipilih'};ca.addEventListener('change',()=>{document.querySelectorAll('.rowcheck').forEach(c=>c.checked=ca.checked);up()});document.addEventListener('change',e=>{if(e.target.classList&&e.target.classList.contains('rowcheck'))up()});bb.addEventListener('click',()=>{const n=document.querySelectorAll('.rowcheck:checked').length;if(!n){Swal.fire('Pilih dulu','Centang minimal 1 data.','warning');return}Swal.fire({title:'Hapus '+n+' data?',text:'Tidak dapat dikembalikan.',icon:'warning',showCancelButton:true,confirmButtonText:'Ya Hapus',cancelButtonText:'Batal',confirmButtonColor:'#dc2626'}).then(r=>{if(r.isConfirmed)bf.submit()})});})();
</script>
<?php require ROOT.'/templates/admin/footer.php'; ?>
