<?php
declare(strict_types=1);
$title='Kiriman Warta';
try{$db->exec("CREATE TABLE IF NOT EXISTS warta_submissions (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,email VARCHAR(190) NOT NULL,phone VARCHAR(40) DEFAULT NULL,title VARCHAR(255) NOT NULL,tags VARCHAR(255) DEFAULT NULL,category_id INT UNSIGNED DEFAULT NULL,content MEDIUMTEXT NOT NULL,photo1 VARCHAR(255) DEFAULT NULL,photo2 VARCHAR(255) DEFAULT NULL,status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',is_read TINYINT(1) NOT NULL DEFAULT 0,admin_note VARCHAR(500) DEFAULT NULL,post_id INT UNSIGNED DEFAULT NULL,ip VARCHAR(45) DEFAULT NULL,user_agent VARCHAR(255) DEFAULT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,reviewed_at DATETIME DEFAULT NULL,reviewed_by INT UNSIGNED DEFAULT NULL,KEY idx_status_read(status,is_read),KEY idx_created(created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");}catch(Throwable){}
try{$db->exec("ALTER TABLE posts ADD COLUMN author_name VARCHAR(150) NULL AFTER author_id");}catch(Throwable){}
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!Security::verifyCsrf($_POST['csrf']??null)){ Session::flash('err','CSRF tidak valid.'); header('Location: '.Helper::url('admin/kirim-warta')); exit; }
  $act=$_POST['act']??''; $id=(int)($_POST['id']??0);
  $get=$db->prepare("SELECT * FROM warta_submissions WHERE id=?"); $get->execute([$id]); $row=$get->fetch();
  if($act==='read_all'){ $db->exec("UPDATE warta_submissions SET is_read=1 WHERE is_read=0"); Session::flash('ok','Semua kiriman ditandai dibaca.'); header('Location: '.Helper::url('admin/kirim-warta')); exit; }
  if(!$row && $act!=='read_all'){ Session::flash('err','Kiriman tidak ditemukan.'); header('Location: '.Helper::url('admin/kirim-warta')); exit; }
  if($act==='read'){ $db->prepare("UPDATE warta_submissions SET is_read=1 WHERE id=?")->execute([$id]); Session::flash('ok','Ditandai dibaca.'); }
  elseif($act==='unread'){ $db->prepare("UPDATE warta_submissions SET is_read=0 WHERE id=?")->execute([$id]); Session::flash('ok','Ditandai belum dibaca.'); }
  elseif($act==='reject'){ $note=trim((string)($_POST['admin_note']??'')); $db->prepare("UPDATE warta_submissions SET status='rejected',is_read=1,admin_note=?,reviewed_at=NOW(),reviewed_by=? WHERE id=?")->execute([$note?:null,$_SESSION['user']['id']??null,$id]); Auth::log($db,'update','kirim-warta','Tolak kiriman warta #'.$id); Session::flash('ok','Kiriman ditolak.'); }
  elseif($act==='delete'){
    foreach(['photo1','photo2'] as $pf){ $fn=$row[$pf]??''; if($fn && is_file(ROOT.'/assets/uploads/'.$fn)) @unlink(ROOT.'/assets/uploads/'.$fn); }
    $db->prepare("DELETE FROM warta_submissions WHERE id=?")->execute([$id]); Auth::log($db,'delete','kirim-warta','Hapus kiriman warta #'.$id); Session::flash('ok','Kiriman dihapus.');
  }
  elseif($act==='make_post'){
    if(($row['status']??'')==='approved' && !empty($row['post_id'])){ Session::flash('err','Kiriman sudah dijadikan warta.'); header('Location: '.Helper::url('admin/kirim-warta')); exit; }
    $postStatus = ($_POST['post_status']??'draft')==='published' ? 'published' : 'draft';
    $t=trim((string)$row['title']); $slug=Security::slug($t); if($slug==='') $slug='warta-'.time();
    // ensure unique slug
    $base=$slug; $n=1; while(true){ $ck=$db->prepare("SELECT id FROM posts WHERE slug=? LIMIT 1"); $ck->execute([$slug]); if(!$ck->fetch()) break; $slug=$base.'-'.$n++; }
    $content=Helper::contentHtml(Security::sanitizeUserHtml((string)$row['content']));
    $excerpt=Helper::excerpt(strip_tags($content),180);
    $img=$row['photo1']?:null;
    $catId=!empty($row['category_id'])?(int)$row['category_id']:null;
    $authorId=(int)($_SESSION['user']['id']??0)?:null;
    $authorName=trim((string)$row['name']);
    $pub=date('Y-m-d H:i:s');
    try{
      foreach(['photo1','photo2'] as $pf){
        $fn=trim((string)($row[$pf]??'')); if($fn==='') continue;
        $abs=ROOT.'/assets/uploads/'.$fn; if(!is_file($abs)) continue;
        $ck=$db->prepare("SELECT id FROM media WHERE filename=? OR filepath=? LIMIT 1"); $ck->execute([$fn,'assets/uploads/'.$fn]);
        if(!$ck->fetch()){
          $fi=new finfo(FILEINFO_MIME_TYPE); $mime=(string)($fi->file($abs)?:'image/jpeg');
          $db->prepare("INSERT INTO media(filename,filepath,mime,extension,size_bytes,alt,uploaded_by) VALUES(?,?,?,?,?,?,?)")
            ->execute([$fn,'assets/uploads/'.$fn,$mime,strtolower(pathinfo($fn,PATHINFO_EXTENSION)),(int)@filesize($abs),$t,$authorId]);
        }
      }
      $db->prepare("INSERT INTO posts(title,slug,category_id,excerpt,content,featured_image,status,author_id,author_name,published_at) VALUES(?,?,?,?,?,?,?,?,?,?)")
        ->execute([$t,$slug,$catId,$excerpt,$content,$img,$postStatus,$authorId,$authorName,$pub]);
      $postId=(int)$db->lastInsertId();
      $db->prepare("UPDATE warta_submissions SET status='approved',is_read=1,post_id=?,reviewed_at=NOW(),reviewed_by=? WHERE id=?")->execute([$postId,$_SESSION['user']['id']??null,$id]);
      Auth::log($db,'create','kirim-warta',"Jadikan warta: $t (#$postId)");
      Session::flash('ok','Kiriman berhasil dijadikan warta '.($postStatus==='published'?'(terbit)':'(draft)').'.');
    }catch(Throwable $e){ Session::flash('err','Gagal menjadikan warta: '.$e->getMessage()); }
  }
  header('Location: '.Helper::url('admin/kirim-warta')); exit;
}
$hl=(int)($_GET['hl']??0);
if($hl>0){ try{ $db->prepare("UPDATE warta_submissions SET is_read=1 WHERE id=?")->execute([$hl]); }catch(Throwable){} }
$q=trim($_GET['q']??''); $f=trim($_GET['f']??'all');
$where=[]; $p=[];
if($f==='pending') $where[]="s.status='pending'";
elseif($f==='approved') $where[]="s.status='approved'";
elseif($f==='rejected') $where[]="s.status='rejected'";
elseif($f==='unread') $where[]="s.is_read=0";
if($q!==''){ $where[]="(s.name LIKE ? OR s.email LIKE ? OR s.title LIKE ? OR s.tags LIKE ?)"; array_push($p,"%$q%","%$q%","%$q%","%$q%"); }
$sql="SELECT s.*,c.name cat_name,p.title post_title,p.slug post_slug FROM warta_submissions s LEFT JOIN categories c ON c.id=s.category_id LEFT JOIN posts p ON p.id=s.post_id".($where?' WHERE '.implode(' AND ',$where):'')." ORDER BY s.is_read ASC, s.id DESC";
$st=$db->prepare($sql); $st->execute($p); $rows=$st->fetchAll();
try{ $pending=(int)$db->query("SELECT COUNT(*) FROM warta_submissions WHERE status='pending'")->fetchColumn(); $unread=(int)$db->query("SELECT COUNT(*) FROM warta_submissions WHERE is_read=0")->fetchColumn(); }catch(Throwable){ $pending=0;$unread=0; }
$cats=$db->query("SELECT id,name FROM categories ORDER BY name")->fetchAll();
require ROOT.'/templates/admin/header.php';
?>
<div class="flex flex-wrap items-center gap-2 mb-4">
  <h1 class="text-xl font-extrabold"><i class="fa fa-paper-plane text-emerald-600 mr-1"></i>Kiriman Warta</h1>
  <span class="text-[11px] bg-slate-800 text-white px-2.5 py-0.5 rounded-full font-bold"><?= count($rows) ?> kiriman</span>
  <?php if($pending>0): ?><span class="text-[11px] bg-amber-500 text-white px-2.5 py-0.5 rounded-full font-bold"><?= $pending ?> pending</span><?php endif; ?>
  <?php if($unread>0): ?><span class="text-[11px] bg-emerald-600 text-white px-2.5 py-0.5 rounded-full font-bold"><?= $unread ?> belum dibaca</span><?php endif; ?>
  <form class="ml-2 hidden sm:flex gap-1" method="get" action="<?= Helper::url('admin/kirim-warta') ?>"><input type="hidden" name="f" value="<?= Helper::e($f) ?>"><input name="q" value="<?= Helper::e($q) ?>" placeholder="Cari nama/judul..." class="border rounded-lg px-3 py-1.5 text-sm w-56"><button class="bg-slate-800 text-white px-3 rounded-lg text-sm"><i class="fa fa-search"></i></button></form>
  <div class="ml-auto flex gap-1.5 flex-wrap">
    <?php foreach(['all'=>'Semua','pending'=>'Pending','approved'=>'Disetujui','rejected'=>'Ditolak','unread'=>'Belum dibaca'] as $k=>$lb): ?>
      <a href="?f=<?= $k ?>" class="text-xs font-bold px-3 py-2 rounded-xl border <?= $f===$k?'bg-slate-800 text-white':'bg-white' ?>"><?= $lb ?></a>
    <?php endforeach; ?>
    <form method="post" data-confirm data-confirm-title="Tandai semua dibaca?" data-confirm-text="Semua kiriman warta akan ditandai sudah dibaca." data-confirm-icon="question" data-confirm-btn="Ya, Tandai" data-confirm-color="#059669"><?= Security::csrfField() ?><input type="hidden" name="act" value="read_all"><button class="text-xs font-bold px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white"><i class="fa fa-check-double mr-1"></i>Semua dibaca</button></form>
  </div>
</div>
<div class="bg-white rounded-2xl border overflow-hidden">
<div class="overflow-x-auto"><table class="w-full text-sm min-w-[900px]">
<tr class="text-left text-slate-500 text-xs uppercase bg-slate-50"><th class="p-3 w-10">No</th><th class="p-3">Pengirim</th><th class="p-3">Judul / Kategori</th><th class="p-3">Waktu</th><th class="p-3">Status</th><th class="p-3 text-right w-52">Aksi</th></tr>
<?php if(!$rows): ?><tr><td colspan="6" class="p-10 text-center text-slate-500"><i class="fa fa-paper-plane text-3xl block mb-2"></i>Belum ada kiriman warta.</td></tr><?php endif; ?>
<?php $no=1; foreach($rows as $r): $isNew=!(int)$r['is_read']; $isHl=$hl>0&&(int)$r['id']===$hl; $st=$r['status']; $stCls=$st==='approved'?'bg-emerald-100 text-emerald-700':($st==='rejected'?'bg-red-100 text-red-700':'bg-amber-100 text-amber-700'); $stLb=$st==='approved'?'Disetujui':($st==='rejected'?'Ditolak':'Pending'); ?>
<tr id="kw-<?= (int)$r['id'] ?>" class="border-t hover:bg-slate-50 <?= $isNew?'bg-emerald-50/40':'' ?> <?= $isHl?'ring-2 ring-emerald-400':'' ?>">
  <td class="p-3 text-slate-500"><?= $no++ ?></td>
  <td class="p-3 <?= $isNew?'font-extrabold':'font-semibold' ?>"><?= Helper::e($r['name']) ?><?php if($isNew): ?><span class="ml-1.5 text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-600 text-white">Baru</span><?php endif; ?><span class="block text-[11px] font-normal text-slate-400"><?= Helper::e($r['email']) ?><?= $r['phone']?' • '.Helper::e($r['phone']):'' ?></span></td>
  <td class="p-3"><span class="<?= $isNew?'font-bold':'' ?> block"><?= Helper::e($r['title']) ?></span><span class="block text-[11px] text-slate-400"><?= Helper::e($r['cat_name']??'Tanpa kategori') ?><?= $r['tags']?' • '.Helper::e($r['tags']):'' ?></span><?php if(!empty($r['post_id'])): ?><a href="<?= Helper::url('warta/'.($r['post_slug']??'')) ?>" target="_blank" class="text-[11px] text-emerald-700 font-bold hover:underline"><i class="fa fa-external-link mr-0.5"></i>Lihat warta</a><?php endif; ?></td>
  <td class="p-3 text-xs text-slate-500 whitespace-nowrap"><?= Helper::e(Helper::tgl($r['created_at']).' '.substr((string)$r['created_at'],11,5)) ?></td>
  <td class="p-3"><span class="text-xs font-bold px-2 py-0.5 rounded-full <?= $stCls ?>"><?= $stLb ?></span></td>
  <td class="p-3"><span class="flex gap-1 justify-end flex-wrap">
    <button type="button" class="kw-view w-8 h-8 border rounded-lg grid place-items-center bg-white hover:text-emerald-600" title="Lihat" data-row='<?= htmlspecialchars(json_encode(['id'=>(int)$r['id'],'name'=>$r['name'],'email'=>$r['email'],'phone'=>$r['phone'],'title'=>$r['title'],'tags'=>$r['tags'],'cat'=>$r['cat_name'],'content'=>Security::sanitizeUserHtml((string)$r['content']),'photo1'=>$r['photo1']?Helper::upload($r['photo1']):'','photo2'=>$r['photo2']?Helper::upload($r['photo2']):'','status'=>$r['status'],'admin_note'=>$r['admin_note'],'post_id'=>$r['post_id'],'created'=>$r['created_at']],JSON_UNESCAPED_UNICODE),ENT_QUOTES,'UTF-8') ?>'><i class="fa fa-eye text-xs"></i></button>
    <?php if($st!=='approved'): ?>
    <form method="post" data-confirm data-confirm-title="Jadikan draft warta?" data-confirm-text="Kiriman ini akan dikonversi menjadi warta berstatus draft." data-confirm-icon="question" data-confirm-btn="Ya, Jadikan Draft" data-confirm-color="#0284c7" class="inline"><?= Security::csrfField() ?><input type="hidden" name="act" value="make_post"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="post_status" value="draft"><button class="w-8 h-8 border rounded-lg grid place-items-center bg-white hover:text-sky-600" title="Jadikan Draft Warta"><i class="fa fa-file-circle-plus text-xs"></i></button></form>
    <form method="post" data-confirm data-confirm-title="Terbitkan jadi warta?" data-confirm-text="Kiriman ini akan dikonversi dan langsung diterbitkan sebagai warta." data-confirm-icon="question" data-confirm-btn="Ya, Terbitkan" data-confirm-color="#059669" class="inline"><?= Security::csrfField() ?><input type="hidden" name="act" value="make_post"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="post_status" value="published"><button class="w-8 h-8 border rounded-lg grid place-items-center bg-white hover:text-emerald-600" title="Terbitkan Jadi Warta"><i class="fa fa-check text-xs"></i></button></form>
    <form method="post" data-confirm data-confirm-title="Tolak kiriman ini?" data-confirm-text="Kiriman akan ditandai ditolak dan tidak dipublikasikan." data-confirm-icon="warning" data-confirm-btn="Ya, Tolak" data-confirm-color="#d97706" class="inline"><?= Security::csrfField() ?><input type="hidden" name="act" value="reject"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="w-8 h-8 border rounded-lg grid place-items-center bg-white hover:text-amber-600" title="Tolak"><i class="fa fa-ban text-xs"></i></button></form>
    <?php endif; ?>
    <form method="post" data-confirm data-confirm-title="Hapus kiriman ini?" data-confirm-text="Kiriman dan foto terlampir akan dihapus permanen." data-confirm-icon="warning" data-confirm-btn="Ya, Hapus" data-confirm-color="#dc2626" class="inline"><?= Security::csrfField() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="w-8 h-8 border rounded-lg grid place-items-center bg-white text-red-600" title="Hapus"><i class="fa fa-trash text-xs"></i></button></form>
  </span></td>
</tr><?php endforeach; ?></table></div></div>
<script>
document.querySelectorAll('.kw-view').forEach(b=>b.addEventListener('click',()=>{
  const d=JSON.parse(b.dataset.row);
  const esc=s=>String(s??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  const imgs=[d.photo1,d.photo2].filter(Boolean).map(u=>'<a href="'+esc(u)+'" target="_blank"><img src="'+esc(u)+'" class="w-full h-40 object-cover rounded-xl border"></a>').join('');
  const status=d.status==='approved'?'<span class="bg-emerald-100 text-emerald-700 text-[11px] font-bold px-2 py-0.5 rounded-full">Disetujui</span>':d.status==='rejected'?'<span class="bg-red-100 text-red-700 text-[11px] font-bold px-2 py-0.5 rounded-full">Ditolak</span>':'<span class="bg-amber-100 text-amber-700 text-[11px] font-bold px-2 py-0.5 rounded-full">Pending</span>';
  Swal.fire({
    title:'<span class="text-base font-extrabold">Detail Kiriman Warta</span>',
    width:760,
    showConfirmButton:false, showCloseButton:true,
    html:'<div class="text-left text-sm">'
      +'<div class="grid sm:grid-cols-2 gap-2 mb-3"><div class="rounded-xl bg-slate-50 border p-3"><div class="text-[11px] text-slate-400 font-bold uppercase">Pengirim</div><div class="font-bold">'+esc(d.name)+'</div><div class="text-xs text-slate-500">'+esc(d.email)+(d.phone?' • '+esc(d.phone):'')+'</div></div>'
      +'<div class="rounded-xl bg-slate-50 border p-3"><div class="text-[11px] text-slate-400 font-bold uppercase">Info</div><div>'+status+' <span class="text-xs text-slate-400">'+esc(d.created||'')+'</span></div><div class="text-xs text-slate-500 mt-1">Kategori: '+esc(d.cat||'-')+'</div><div class="text-xs text-slate-500">Tags: '+esc(d.tags||'-')+'</div></div></div>'
      +'<div class="font-extrabold text-base mb-2">'+esc(d.title)+'</div>'
      +(imgs?'<div class="grid grid-cols-2 gap-2 mb-3">'+imgs+'</div>':'')
      +'<div class="rounded-xl border bg-white p-4 max-h-72 overflow-y-auto prose prose-sm max-w-none">'+(d.content||'')+'</div>'
      +(d.admin_note?'<div class="mt-3 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl p-3"><b>Catatan admin:</b> '+esc(d.admin_note)+'</div>':'')
      +'</div>'
  });
}));
</script>
<?php require ROOT.'/templates/admin/footer.php'; ?>
