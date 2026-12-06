<?php
declare(strict_types=1);
Auth::requireRole(['administrator','editor']);
$title='Media Unduh';
$q=trim($_GET['q']??'');
$ftype=trim($_GET['type']??''); if($ftype!=='' && !in_array($ftype,['file','link'],true))$ftype='';
try { $db->exec("CREATE TABLE IF NOT EXISTS downloads (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(255) NOT NULL,doc_type ENUM('file','link') NOT NULL DEFAULT 'file',filename VARCHAR(255) DEFAULT NULL,file_url VARCHAR(500) DEFAULT NULL,mime VARCHAR(100) DEFAULT NULL,extension VARCHAR(20) DEFAULT NULL,size_bytes INT UNSIGNED DEFAULT 0,download_count INT UNSIGNED DEFAULT 0,view_count INT UNSIGNED DEFAULT 0,is_active TINYINT(1) NOT NULL DEFAULT 1,uploaded_by INT UNSIGNED DEFAULT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX idx_active (is_active),INDEX idx_type (doc_type)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); } catch (Throwable) {}
try { $db->exec("ALTER TABLE downloads ADD COLUMN view_count INT UNSIGNED DEFAULT 0 AFTER download_count"); } catch (Throwable) {}
$act=$_POST['act']??'';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!Security::verifyCsrf($_POST['csrf']??null)){ Session::flash('err','CSRF tidak valid.'); header('Location: '.Helper::url('admin/downloads')); exit; }
  if($act==='delete'){
    $s=$db->prepare("SELECT * FROM downloads WHERE id=?"); $s->execute([(int)$_POST['id']]); $m=$s->fetch();
    if($m){ if($m['doc_type']==='file' && !empty($m['filename'])){ @unlink(ROOT.'/assets/uploads/'.$m['filename']); try { $db->prepare("DELETE FROM media WHERE filename=?")->execute([$m['filename']]); } catch (Throwable) {} } $db->prepare("DELETE FROM downloads WHERE id=?")->execute([$m['id']]); Auth::log($db,'delete','downloads','Hapus '.$m['title']); Session::flash('ok','Dokumen dihapus.'); }
    header('Location: '.Helper::url('admin/downloads')); exit;
  }
  if($act==='toggle'){
    $db->prepare("UPDATE downloads SET is_active=1-is_active WHERE id=?")->execute([(int)$_POST['id']]);
    Session::flash('ok','Status diubah.'); header('Location: '.Helper::url('admin/downloads')); exit;
  }
  if($act==='bulk_delete'){
    $ids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['ids']??[])))));
    if($ids){
      $in=implode(',',array_fill(0,count($ids),'?'));
      $st=$db->prepare("SELECT * FROM downloads WHERE id IN ($in)"); $st->execute($ids); $found=$st->fetchAll();
      foreach($found as $m){ if($m['doc_type']==='file' && !empty($m['filename'])){ @unlink(ROOT.'/assets/uploads/'.$m['filename']); try { $db->prepare("DELETE FROM media WHERE filename=?")->execute([$m['filename']]); } catch (Throwable) {} } $db->prepare("DELETE FROM downloads WHERE id=?")->execute([$m['id']]); }
      Auth::log($db,'delete','downloads','Hapus massal '.count($found).' dokumen'); Session::flash('ok',count($found).' dokumen dihapus.');
    }
    header('Location: '.Helper::url('admin/downloads')); exit;
  }
  if($act==='save'){
    $id=(int)($_POST['id']??0);
    $type=in_array($_POST['doc_type']??'file',['file','link'],true)?$_POST['doc_type']:'file';
    $title=trim($_POST['title']??''); if($title===''){ Session::flash('err','Nama dokumen wajib diisi.'); header('Location: '.Helper::url('admin/downloads'.($id?'?edit='.$id:''))); exit; }
    $filename=''; $fileUrl=''; $mime=''; $ext=''; $size=0;
    if($type==='link'){
      $fileUrl=trim($_POST['file_url']??''); if($fileUrl===''){ Session::flash('err','Tautan dokumen wajib diisi.'); header('Location: '.Helper::url('admin/downloads'.($id?'?edit='.$id:''))); exit; }
      $ext=strtolower(pathinfo(parse_url($fileUrl,PHP_URL_PATH)?:'',PATHINFO_EXTENSION));
      $mime='application/octet-stream';
    } else {
      if(!empty($_FILES['file']['name']??'')){
        $f=$_FILES['file']; $ext=strtolower(pathinfo((string)$f['name'],PATHINFO_EXTENSION));
        if(!in_array($ext,['pdf','doc','docx','xls','xlsx','ppt','pptx','zip','rar'],true)){ Session::flash('err','Format file tidak diizinkan.'); header('Location: '.Helper::url('admin/downloads'.($id?'?edit='.$id:''))); exit; }
        if(($f['size']??0)>20*1024*1024){ Session::flash('err','File maksimal 20MB.'); header('Location: '.Helper::url('admin/downloads'.($id?'?edit='.$id:''))); exit; }
        if(($f['error']??4)!==0){ Session::flash('err','Upload gagal.'); header('Location: '.Helper::url('admin/downloads'.($id?'?edit='.$id:''))); exit; }
        $orig=pathinfo((string)$f['name'],PATHINFO_FILENAME);
        $base=preg_replace('/[^\p{L}\p{N}\s._-]+/u','',$orig);
        $base=trim(preg_replace('/\s+/',' ',$base));
        if($base==='')$base='dokumen';
        $base=mb_substr($base,0,80);
        $rand=bin2hex(random_bytes(4));
        $n=$base.'-'.$rand.'.'.$ext;
        while(file_exists(ROOT.'/assets/uploads/'.$n)){$rand=bin2hex(random_bytes(6));$n=$base.'-'.$rand.'.'.$ext;}
        move_uploaded_file($f['tmp_name'],ROOT.'/assets/uploads/'.$n);
        $fi=new finfo(FILEINFO_MIME_TYPE); $mime=$fi->file(ROOT.'/assets/uploads/'.$n) ?: 'application/octet-stream';
        $filename=$n; $size=filesize(ROOT.'/assets/uploads/'.$n);
      } elseif($id){
        $old=$db->prepare("SELECT filename,file_url,extension,mime,size_bytes FROM downloads WHERE id=?")->execute([$id]); $old=$old->fetch();
        if($old){ $filename=$old['filename']; $fileUrl=$old['file_url']; $ext=$old['extension']; $mime=$old['mime']; $size=(int)$old['size_bytes']; }
      } else { Session::flash('err','File wajib diupload.'); header('Location: '.Helper::url('admin/downloads')); exit; }
    }
    if($id){
      $prev=null; try { $ps=$db->prepare("SELECT filename,doc_type FROM downloads WHERE id=?"); $ps->execute([$id]); $prev=$ps->fetch(); } catch (Throwable) {}
      $newUpload=$type==='file' && !empty($_FILES['file']['name']??'');
      if($type==='file' && $filename!=='' && $fileUrl!=='') $fileUrl='';
      if($type==='link' && $filename!==''){ @unlink(ROOT.'/assets/uploads/'.$filename); try { $db->prepare("DELETE FROM media WHERE filename=?")->execute([$filename]); } catch (Throwable) {} $filename=''; }
      if($newUpload && $prev && !empty($prev['filename']) && $prev['filename']!==$filename){ @unlink(ROOT.'/assets/uploads/'.$prev['filename']); try { $db->prepare("DELETE FROM media WHERE filename=?")->execute([$prev['filename']]); } catch (Throwable) {} }
      $db->prepare("UPDATE downloads SET title=?,doc_type=?,filename=?,file_url=?,mime=?,extension=?,size_bytes=? WHERE id=?")->execute([$title,$type,$filename?:null,$fileUrl?:null,$mime,$ext,$size,$id]);
      if($type==='file' && $newUpload && $filename!==''){
        try { $db->prepare("INSERT INTO media(filename,filepath,mime,extension,size_bytes,alt,uploaded_by) VALUES(?,?,?,?,?,?,?)")->execute([$filename,'assets/uploads/'.$filename,$mime,$ext,$size,$title,$_SESSION['user']['id']??null]); } catch (Throwable) {}
      } elseif($type==='file' && $filename!==''){
        try { $db->prepare("UPDATE media SET alt=? WHERE filename=?")->execute([$title,$filename]); } catch (Throwable) {}
      }
      Auth::log($db,'update','downloads','Ubah '.$title); Session::flash('ok','Dokumen diubah.');
    } else {
      $db->prepare("INSERT INTO downloads(title,doc_type,filename,file_url,mime,extension,size_bytes,uploaded_by) VALUES(?,?,?,?,?,?,?,?)")->execute([$title,$type,$filename?:null,$fileUrl?:null,$mime,$ext,$size,$_SESSION['user']['id']??null]);
      if($type==='file' && $filename!==''){
        try { $db->prepare("INSERT INTO media(filename,filepath,mime,extension,size_bytes,alt,uploaded_by) VALUES(?,?,?,?,?,?,?)")->execute([$filename,'assets/uploads/'.$filename,$mime,$ext,$size,$title,$_SESSION['user']['id']??null]); } catch (Throwable) {}
      }
      Auth::log($db,'create','downloads','Tambah '.$title); Session::flash('ok','Dokumen ditambah.');
    }
    header('Location: '.Helper::url('admin/downloads')); exit;
  }
  if($act==='import'){
    $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH']??'')==='xmlhttprequest' || str_contains($_SERVER['HTTP_ACCEPT']??'','application/json');
    $impRes = function(bool $ok,string $msg) use ($isAjax){ if($isAjax){ header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>$ok,'msg'=>$msg],JSON_UNESCAPED_UNICODE); exit; } Session::flash($ok?'ok':'err',$msg); header('Location: '.Helper::url('admin/downloads')); exit; };
    $f=$_FILES['import_file']??null;
    if(!$f || ($f['error']??4)!==0){ $impRes(false,'File impor wajib dipilih.'); }
    $ext=strtolower(pathinfo((string)$f['name'],PATHINFO_EXTENSION));
    if(!in_array($ext,['xlsx','csv','docx'],true)){ $impRes(false,'Format impor harus .xlsx, .csv, atau .docx.'); }
    if(($f['size']??0)>10*1024*1024){ $impRes(false,'File impor maksimal 10MB.'); }
    $rowsImp=[];
    try {
      if($ext==='csv'){
        $fh=fopen($f['tmp_name'],'r');
        if($fh){ $head=fgetcsv($fh); $delim=','; /* detect */ if($head && count($head)<2){ rewind($fh); $head=fgetcsv($fh,0,';'); $delim=';'; }
          $map=['title'=>0,'url'=>1];
          if($head){ foreach($head as $i=>$h){ $h=strtolower(trim((string)$h)); if(in_array($h,['nama','judul','title','nama dokumen','dokumen'],true)) $map['title']=$i; if(in_array($h,['url','tautan','link','file_url','link url'],true)) $map['url']=$i; } }
          $parse=function($fh,$delim,$map){ $out=[]; while(($r=fgetcsv($fh,0,$delim))!==false){ $t=trim((string)($r[$map['title']]??'')); $u=trim((string)($r[$map['url']]??'')); if($t===''&&$u==='') continue; if($u==='') continue; if($t==='') $t=basename(parse_url($u,PHP_URL_PATH)?:$u); $out[]=['title'=>$t,'url'=>$u]; } return $out; };
          $rowsImp=$parse($fh,$delim,$map); fclose($fh);
        }
      } elseif($ext==='xlsx'){
        if(!class_exists('ZipArchive')) throw new RuntimeException('ZipArchive tidak tersedia.');
        $zip=new ZipArchive(); if($zip->open($f['tmp_name'])!==true) throw new RuntimeException('XLSX tidak bisa dibuka.');
        $ss=[]; $ssXml=$zip->getFromName('xl/sharedStrings.xml');
        if($ssXml){ $sx=simplexml_load_string($ssXml); if($sx){ foreach($sx->si as $si){ if(isset($si->t)) $ss[]=(string)$si->t; else { $txt=''; foreach($si->r as $run){ $txt.=(string)$run->t; } $ss[]=$txt; } } } }
        $sheet=$zip->getFromName('xl/worksheets/sheet1.xml'); if(!$sheet) $sheet=$zip->getFromName('xl/worksheets/sheet.xml');
        if(!$sheet){ for($i=0;$i<$zip->numFiles;$i++){ $n=$zip->getNameIndex($i); if(preg_match('#xl/worksheets/sheet\d+\.xml#',$n)){ $sheet=$zip->getFromName($n); break; } } }
        if(!$sheet) throw new RuntimeException('Sheet XLSX tidak ditemukan.');
        $sx=simplexml_load_string($sheet); $rowsXml=[]; if($sx){ $sx->registerXPathNamespace('a','http://schemas.openxmlformats.org/spreadsheetml/2006/main'); $rows=$sx->sheetData->row; foreach($rows as $row){ $cells=[]; foreach($row->c as $c){ $ref=(string)$c['r']; $col=preg_replace('/\d+/','',$ref); $colIdx=0; for($k=0;$k<strlen($col);$k++){ $colIdx=$colIdx*26+(ord($col[$k])-64); } $colIdx--; $t=(string)$c['t']; $v=(string)$c->v; if($t==='s') $v=$ss[(int)$v]??''; elseif($t==='inlineStr') $v=(string)$c->is->t; $cells[$colIdx]=$v; } if($cells){ ksort($cells); $rowsXml[]=$cells; } } }
        $zip->close();
        $map=['title'=>0,'url'=>1];
        if($rowsXml){ $head=array_map(fn($x)=>strtolower(trim((string)$x)), $rowsXml[0]??[]); $hasHead=false; foreach($head as $i=>$h){ if(in_array($h,['nama','judul','title','nama dokumen','dokumen','url','tautan','link','file_url'],true)){ $hasHead=true; if(in_array($h,['nama','judul','title','nama dokumen','dokumen'],true)) $map['title']=$i; if(in_array($h,['url','tautan','link','file_url'],true)) $map['url']=$i; } } $dataRows=$hasHead?array_slice($rowsXml,1):$rowsXml; foreach($dataRows as $r){ $t=trim((string)($r[$map['title']]??'')); $u=trim((string)($r[$map['url']]??'')); if($t===''&&$u==='') continue; if($u==='') continue; if($t==='') $t=basename(parse_url($u,PHP_URL_PATH)?:$u); $rowsImp[]=['title'=>$t,'url'=>$u]; } }
      } elseif($ext==='docx'){
        if(!class_exists('ZipArchive')) throw new RuntimeException('ZipArchive tidak tersedia.');
        $zip=new ZipArchive(); if($zip->open($f['tmp_name'])!==true) throw new RuntimeException('DOCX tidak bisa dibuka.');
        $xml=$zip->getFromName('word/document.xml'); $zip->close();
        if(!$xml) throw new RuntimeException('document.xml tidak ditemukan.');
        $sx=simplexml_load_string($xml); if(!$sx) throw new RuntimeException('DOCX tidak bisa diparse.');
        $ns=$sx->getNamespaces(true); $w=$ns['w']??'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
        $sx->registerXPathNamespace('w',$w);
        $tbls=$sx->xpath('//w:tbl');
        $parsed=false;
        foreach($tbls as $tbl){
          $trs=$tbl->xpath('.//w:tr'); $trows=[];
          foreach($trs as $tr){ $tcs=$tr->xpath('.//w:tc'); $cells=[]; foreach($tcs as $tc){ $texts=$tc->xpath('.//w:t'); $txt=''; foreach($texts as $tx){ $txt.=(string)$tx; } $cells[]=trim($txt); } if($cells) $trows[]=$cells; }
          if(!$trows) continue;
          $map=['title'=>0,'url'=>1]; $hasHead=false;
          $head=array_map(fn($x)=>strtolower(trim((string)$x)),$trows[0]);
          foreach($head as $i=>$h){ if(in_array($h,['nama','judul','title','nama dokumen','dokumen','url','tautan','link','file_url'],true)){ $hasHead=true; if(in_array($h,['nama','judul','title','nama dokumen','dokumen'],true)) $map['title']=$i; if(in_array($h,['url','tautan','link','file_url'],true)) $map['url']=$i; } }
          $dataRows=$hasHead?array_slice($trows,1):$trows;
          foreach($dataRows as $r){ $t=trim((string)($r[$map['title']]??'')); $u=trim((string)($r[$map['url']]??'')); if($t===''&&$u==='') continue; if($u==='' && preg_match('#https?://\S+#',$t,$m)){ $u=$m[0]; $t=trim(str_replace($u,'',$t)); } if($u==='') continue; if($t==='') $t=basename(parse_url($u,PHP_URL_PATH)?:$u); $rowsImp[]=['title'=>$t,'url'=>$u]; $parsed=true; }
        }
        if(!$parsed){
          $ps=$sx->xpath('//w:p'); foreach($ps as $p){ $texts=$p->xpath('.//w:t'); $txt=''; foreach($texts as $tx){ $txt.=(string)$tx; } $txt=trim($txt); if($txt==='') continue; if(preg_match('#(.*?)(https?://\S+)#',$txt,$m)){ $t=trim($m[1]," \t\n\r\0\x0B:-|"); $u=trim($m[2]); if($t==='') $t=basename(parse_url($u,PHP_URL_PATH)?:$u); $rowsImp[]=['title'=>$t,'url'=>$u]; } }
        }
      }
    } catch(Throwable $e){ $impRes(false,'Gagal impor: '.$e->getMessage()); }
    $ok=0; $skip=0;
    $upd=0;
    foreach($rowsImp as $r){
      $t=trim((string)($r['title']??'')); $u=trim((string)($r['url']??''));
      if($t===''||$u===''){ $skip++; continue; }
      if(!preg_match('#^https?://#i',$u)){ $skip++; continue; }
      $extU=strtolower(pathinfo(parse_url($u,PHP_URL_PATH)?:'',PATHINFO_EXTENSION));
      try {
        $ck=$db->prepare("SELECT id FROM downloads WHERE doc_type='link' AND file_url=? LIMIT 1"); $ck->execute([$u]);
        $ex=$ck->fetch();
        if($ex){ $db->prepare("UPDATE downloads SET title=?,extension=?,mime='application/octet-stream' WHERE id=?")->execute([$t,$extU,(int)$ex['id']]); $upd++; continue; }
        $db->prepare("INSERT INTO downloads(title,doc_type,filename,file_url,mime,extension,size_bytes,uploaded_by) VALUES(?,?,?,?,?,?,?,?)")->execute([$t,'link',null,$u,'application/octet-stream',$extU,0,$_SESSION['user']['id']??null]); $ok++;
      }
      catch(Throwable){ $skip++; }
    }
    $info=[]; if($upd) $info[]="$upd diperbarui"; if($skip) $info[]="$skip dilewati";
    if($ok>0 || $upd>0) $impRes(true,"Impor berhasil: $ok ditambah".($upd?", $upd diperbarui":"").($skip?", $skip dilewati":"").".");
    else $impRes(false,'Tidak ada data valid yang diimpor. Pastikan kolom Nama/Judul dan URL/Tautan valid.');
  }
}
$w=[]; $pr=[];
if($q){ $w[]="title LIKE ?"; $pr[]="%$q%"; }
if($ftype){ $w[]="doc_type=?"; $pr[]=$ftype; }
$where=$w?('WHERE '.implode(' AND ',$w)):'';
$perOpts=[10,25,50,100];
$perPage=(int)($_GET['per']??25); if(!in_array($perPage,$perOpts,true))$perPage=25;
$pageNo=max(1,(int)($_GET['page']??1));
$cntSt=$db->prepare("SELECT COUNT(*) FROM downloads $where"); $cntSt->execute($pr); $total=(int)$cntSt->fetchColumn();
$pages=max(1,(int)ceil($total/$perPage)); if($pageNo>$pages)$pageNo=$pages; $offset=($pageNo-1)*$perPage;
$st=$db->prepare("SELECT * FROM downloads $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset"); $st->execute($pr); $rows=$st->fetchAll();
$dlQs=[]; if($q!=='')$dlQs['q']=$q; if($ftype!=='')$dlQs['type']=$ftype; $dlQs['per']=$perPage;
$dlPageUrl=fn(int $p):string=>Helper::url('admin/downloads').'?'.http_build_query(array_merge($dlQs,['page'=>$p]));
function fmtSize(int $b):string{ if($b<1024)return $b.' B'; if($b<1024*1024)return round($b/1024,1).' KB'; return round($b/(1024*1024),1).' MB'; }
require ROOT.'/templates/admin/header.php'; ?>
<h1 class="text-xl font-extrabold mb-4"><i class="fa fa-file-arrow-down text-emerald-600 mr-1"></i>Media Unduh</h1>
<section class="bg-white rounded-2xl border p-4 grid gap-3">
<div class="flex flex-wrap items-center gap-2">
<form method="get" id="filterForm" class="flex gap-2 flex-1"><input name="q" id="filterQ" value="<?= Helper::e($q) ?>" placeholder="Cari dokumen..." class="border rounded-lg p-2 text-sm flex-1"><select name="type" id="filterType" class="border rounded-lg p-2 text-sm"><option value="">Semua</option><option value="file" <?= $ftype==='file'?'selected':'' ?>>File</option><option value="link" <?= $ftype==='link'?'selected':'' ?>>Tautan</option></select><select name="per" id="perPage" class="border rounded-lg p-2 text-sm" title="Tampilkan per halaman"><?php foreach($perOpts as $opt): ?><option value="<?= $opt ?>" <?= $perPage===$opt?'selected':'' ?>><?= $opt ?> / hal</option><?php endforeach; ?></select><a href="<?= Helper::url('admin/downloads') ?>" class="px-3 py-2 border rounded-lg text-sm">Reset</a></form>
<button type="button" id="btnImportDoc" class="bg-sky-600 hover:bg-sky-500 text-white px-4 py-2 rounded-xl text-sm font-bold"><i class="fa fa-file-import mr-1"></i>Impor</button>
<button type="button" id="btnAddDoc" class="bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2 rounded-xl text-sm font-bold"><i class="fa fa-plus mr-1"></i>Tambah Dokumen</button>
</div>
<form method="post" id="bulkForm" class="hidden"><?= Security::csrfField() ?><input type="hidden" name="act" value="bulk_delete"></form>
<div class="flex flex-wrap items-center gap-2 text-sm">
<span class="text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700"><i class="fa fa-file-lines mr-1"></i><?= number_format($total,0,',','.') ?> dokumen</span>
<span class="text-xs text-slate-400">Menampilkan <?= $total?($offset+1):0 ?>–<?= $offset+count($rows) ?> dari <?= number_format($total,0,',','.') ?></span>
<span id="selCount" class="text-xs text-slate-400">0 dipilih</span>
<button type="button" id="btnBulk" class="ml-auto text-xs font-bold text-red-600 border border-red-200 rounded-lg px-3 py-1.5 hover:bg-red-50"><i class="fa fa-trash mr-1"></i>Hapus Terpilih</button>
</div>
<div class="overflow-x-auto">
<table class="w-full text-sm text-left">
<thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-3 w-10"><input type="checkbox" id="checkAll"></th><th class="p-3">No</th><th class="p-3">Nama Dokumen</th><th class="p-3">Ukuran</th><th class="p-3">Tanggal</th><th class="p-3">Aksi</th></tr></thead>
<tbody class="divide-y"><?php if(!$rows): ?><tr><td colspan="6" class="p-6 text-center text-slate-500">Belum ada dokumen.</td></tr><?php else: $no=$offset; foreach($rows as $r): $no++; ?>
<tr class="hover:bg-slate-50">
<td class="p-3"><input type="checkbox" form="bulkForm" name="ids[]" value="<?= (int)$r['id'] ?>" class="rowcheck"></td>
<td class="p-3"><?= $no ?></td>
<?php $dlIcon=($r['doc_type']==='link')?'fa-link text-sky-600':(match($r['extension']??''){'pdf'=>'fa-file-pdf text-red-600','doc'=>'fa-file-word text-blue-600','docx'=>'fa-file-word text-blue-600','xls'=>'fa-file-excel text-green-600','xlsx'=>'fa-file-excel text-green-600','ppt'=>'fa-file-powerpoint text-orange-600','pptx'=>'fa-file-powerpoint text-orange-600','zip'=>'fa-file-zipper text-amber-600','rar'=>'fa-file-zipper text-amber-600',default=>'fa-file text-slate-500'}); ?>
<td class="p-3"><div class="flex items-center gap-2"><i class="fa <?= $dlIcon ?> text-lg"></i><div><p class="font-bold"><?= Helper::e($r['title']) ?></p><p class="text-xs text-slate-400"><?= Helper::e($r['extension']?:($r['doc_type']==='link'?'URL':'file')) ?> • <?= (int)($r['view_count']??0) ?> dilihat • <?= (int)$r['download_count'] ?> unduhan</p></div></div></td>
<td class="p-3 whitespace-nowrap"><?= $r['doc_type']==='file'?fmtSize((int)$r['size_bytes']):'-' ?></td>
<td class="p-3 whitespace-nowrap"><?= Helper::tgl($r['created_at']) ?></td>
<td class="p-3"><div class="flex items-center gap-1">
<?php
$targetUrl = $r['doc_type']==='file' ? Helper::upload($r['filename']) : Helper::e($r['file_url']);
$ext = strtolower($r['extension'] ?? '');
$isPdf = ($r['doc_type']==='file' && $ext==='pdf');
$previewUrl = $isPdf ? Helper::url('media-unduh/preview?file=' . urlencode($r['filename']) . '&name=' . urlencode($r['title'])) : $targetUrl;
?>
<a href="<?= $previewUrl ?>" target="_blank" rel="noopener noreferrer" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border bg-white text-slate-600 hover:text-emerald-600" title="Lihat / Unduh"><i class="fa fa-eye text-xs"></i></a>
<button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border bg-white text-slate-600 hover:text-emerald-600 btnEditDoc" title="Edit" data-item="<?= Helper::e(json_encode(['id'=>$r['id'],'title'=>$r['title'],'doc_type'=>$r['doc_type'],'file_url'=>$r['file_url'],'filename'=>$r['filename']],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)) ?>"><i class="fa fa-pen text-xs"></i></button>
<form method="post" class="inline"><?= Security::csrfField() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="w-8 h-8 inline-flex items-center justify-center rounded-lg border bg-white <?= $r['is_active']?'text-emerald-600':'text-slate-400' ?>" title="On/Off"><i class="fa <?= $r['is_active']?'fa-eye':'fa-eye-slash' ?> text-xs"></i></button></form>
<form method="post" class="inline" data-confirm><?= Security::csrfField() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="w-8 h-8 inline-flex items-center justify-center rounded-lg border bg-white text-red-600" title="Hapus"><i class="fa fa-trash text-xs"></i></button></form>
</div></td>
</tr>
<?php endforeach; endif; ?></tbody>
</table>
</div>
<?php if($pages>1): $winStart=max(1,$pageNo-2); $winEnd=min($pages,$pageNo+2); $pgBtn='inline-flex items-center justify-center min-w-9 h-9 px-3 rounded-lg border text-sm'; ?>
<nav class="flex flex-wrap items-center justify-center gap-1" aria-label="Pagination">
<?php if($pageNo>1): ?><a href="<?= Helper::e($dlPageUrl($pageNo-1)) ?>" class="<?= $pgBtn ?> bg-white text-slate-700 border-slate-200 hover:bg-emerald-50 dark:bg-slate-800 dark:text-slate-100 dark:border-slate-700" title="Sebelumnya"><i class="fa fa-chevron-left text-xs"></i></a><?php endif; ?>
<?php if($winStart>1): ?><a href="<?= Helper::e($dlPageUrl(1)) ?>" class="<?= $pgBtn ?> bg-white text-slate-700 border-slate-200 hover:bg-emerald-50 dark:bg-slate-800 dark:text-slate-100 dark:border-slate-700">1</a><?= $winStart>2?'<span class="px-1 text-slate-400">…</span>':'' ?><?php endif; ?>
<?php for($p=$winStart;$p<=$winEnd;$p++): ?><?= $p===$pageNo?'<span class="'.$pgBtn.' bg-emerald-600 text-white border-emerald-600 font-bold">'.$p.'</span>':'<a href="'.Helper::e($dlPageUrl($p)).'" class="'.$pgBtn.' bg-white text-slate-700 border-slate-200 hover:bg-emerald-50 dark:bg-slate-800 dark:text-slate-100 dark:border-slate-700">'.$p.'</a>' ?><?php endfor; ?>
<?php if($winEnd<$pages): ?><?= $winEnd<$pages-1?'<span class="px-1 text-slate-400">…</span>':'' ?><a href="<?= Helper::e($dlPageUrl($pages)) ?>" class="<?= $pgBtn ?> bg-white text-slate-700 border-slate-200 hover:bg-emerald-50 dark:bg-slate-800 dark:text-slate-100 dark:border-slate-700"><?= $pages ?></a><?php endif; ?>
<?php if($pageNo<$pages): ?><a href="<?= Helper::e($dlPageUrl($pageNo+1)) ?>" class="<?= $pgBtn ?> bg-white text-slate-700 border-slate-200 hover:bg-emerald-50 dark:bg-slate-800 dark:text-slate-100 dark:border-slate-700" title="Berikutnya"><i class="fa fa-chevron-right text-xs"></i></a><?php endif; ?>
</nav>
<?php endif; ?>
<div class="flex items-center gap-2 text-sm"><span class="text-xs text-slate-400"><i class="fa fa-circle-info mr-1"></i>Halaman publik: <code class="bg-slate-100 px-1 rounded">/media-unduh</code></span></div>
</section>
<form method="post" enctype="multipart/form-data" id="docModalForm" class="hidden"><?= Security::csrfField() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" id="modalDocId" value="0"></form>
<script>
const DOC_ICON={file:'fa-file-pdf text-red-600',link:'fa-link text-sky-600'};
function docModalHtml(item){
  item=item||{id:0,title:'',doc_type:'file',file_url:'',filename:''};
  const isFile=item.doc_type==='file';
  return `<div class="grid gap-3 text-left text-sm" id="docModalBody">
    <input type="hidden" id="swalDocId" value="${item.id}">
    <input type="hidden" id="swalDocType" value="${item.doc_type||'file'}">
    <label class="grid gap-1 font-semibold">Nama dokumen<input id="swalTitle" value="${item.title.replace(/"/g,'&quot;')}" placeholder="Buku Panduan Pramuka 2026" class="border rounded-lg p-2 font-normal"></label>
    <div class="grid gap-1">
      <span class="font-semibold">Jenis dokumen</span>
      <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl">
        <button type="button" data-dt="file" class="doc-type-btn flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-sm font-bold transition ${isFile?'bg-white text-emerald-700 shadow':'text-slate-500 hover:text-slate-700'}"><i class="fa fa-file-arrow-up"></i>Upload File</button>
        <button type="button" data-dt="link" class="doc-type-btn flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-sm font-bold transition ${!isFile?'bg-white text-emerald-700 shadow':'text-slate-500 hover:text-slate-700'}"><i class="fa fa-link"></i>Tautan</button>
      </div>
    </div>
    <div id="swalFileBox" class="grid gap-1" style="${!isFile?'display:none':''}">
      <label class="grid gap-1 font-semibold">File <span class="font-normal text-slate-400">(PDF/DOC/XLS/PPT/ZIP/RAR, max 20MB)</span><input type="file" id="swalFile" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar" class="border rounded-lg p-2 font-normal bg-white"></label>
      ${item.filename?'<p class="text-xs text-slate-500">File saat ini: <a href="<?= Helper::url('assets/uploads') ?>'+item.filename+'" target="_blank" class="text-emerald-700 font-bold hover:underline">'+item.filename+'</a></p>':''}
    </div>
    <div id="swalLinkBox" class="grid gap-1" style="${isFile?'display:none':''}">
      <label class="grid gap-1 font-semibold">URL tautan<input type="url" id="swalFileUrl" value="${(item.file_url||'').replace(/"/g,'&quot;')}" placeholder="https://drive.google.com/..." class="border rounded-lg p-2 font-normal"></label>
    </div>
  </div>`;
}
function bindDocType(){
  document.querySelectorAll('#docModalBody .doc-type-btn').forEach(b=>b.addEventListener('click',()=>{
    const v=b.dataset.dt; document.getElementById('swalDocType').value=v;
    document.querySelectorAll('#docModalBody .doc-type-btn').forEach(x=>{
      const active=x.dataset.dt===v;
      x.className='doc-type-btn flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-sm font-bold transition '+(active?'bg-white text-emerald-700 shadow':'text-slate-500 hover:text-slate-700');
    });
    document.getElementById('swalFileBox').style.display=v==='file'?'':'none';
    document.getElementById('swalLinkBox').style.display=v==='link'?'':'none';
  }));
}
function saveDoc(){
  const id=parseInt(document.getElementById('swalDocId').value||'0',10);
  const title=document.getElementById('swalTitle').value.trim();
  const docType=document.getElementById('swalDocType').value;
  const fileUrl=document.getElementById('swalFileUrl').value.trim();
  const fileInput=document.getElementById('swalFile');
  if(!title){Swal.showValidationMessage('Nama dokumen wajib diisi');return false;}
  if(docType==='link'&&!fileUrl){Swal.showValidationMessage('Tautan wajib diisi');return false;}
  if(docType==='file'&&!id&&!fileInput.files.length){Swal.showValidationMessage('File wajib diupload');return false;}
  const fd=new FormData(document.getElementById('docModalForm'));
  fd.set('id',id); fd.set('title',title); fd.set('doc_type',docType); fd.set('file_url',fileUrl);
  if(fileInput&&fileInput.files.length)fd.append('file',fileInput.files[0]);
  fetch('<?= Helper::url('admin/downloads') ?>',{method:'POST',body:fd}).then(r=>{if(r.ok)location.reload();else Swal.fire('Gagal','Simpan gagal.','error');}).catch(()=>Swal.fire('Gagal','Koneksi gagal.','error'));
  return false;
}
(function(){
  const f=document.getElementById('filterForm');if(!f)return;
  let t=null;
  f.querySelector('#filterQ')?.addEventListener('input',()=>{clearTimeout(t);t=setTimeout(()=>f.submit(),500)});
  f.querySelector('#filterType')?.addEventListener('change',()=>f.submit());
  f.querySelector('#perPage')?.addEventListener('change',()=>f.submit());
})();
document.getElementById('btnImportDoc')?.addEventListener('click',()=>{
  const tpl = 'data:text/csv;charset=utf-8,'+encodeURIComponent('Nama Dokumen,URL Tautan\nPanduan Pramuka,https://drive.google.com/file/d/FILE_ID/preview\nSK Kwarcab,https://contoh.com/dokumen.pdf');
  Swal.fire({
    title:'Impor Dokumen',
    width:640,
    html:`<div class="text-left text-sm grid gap-3">
      <div class="rounded-xl border bg-slate-50 p-3">
        <p class="font-bold mb-1"><i class="fa fa-circle-info text-sky-600 mr-1"></i>Format file</p>
        <p class="text-slate-600 text-xs mb-2">Gunakan <b>.xlsx</b>, <b>.csv</b>, atau <b>.docx</b> (tabel). Kolom: <b>Nama Dokumen</b> dan <b>URL Tautan</b>.</p>
        <div class="overflow-x-auto"><table class="w-full text-xs border bg-white rounded"><thead><tr class="bg-slate-100"><th class="border p-2 text-left">Nama Dokumen</th><th class="border p-2 text-left">URL Tautan</th></tr></thead><tbody><tr><td class="border p-2">Panduan Pramuka</td><td class="border p-2">https://drive.google.com/.../preview</td></tr><tr><td class="border p-2">SK Kwarcab</td><td class="border p-2">https://contoh.com/file.pdf</td></tr></tbody></table></div>
        <a href="${tpl}" download="template-impor-dokumen.csv" class="inline-flex items-center gap-1 mt-2 text-xs font-bold text-emerald-700 hover:underline"><i class="fa fa-download"></i>Unduh template CSV</a>
      </div>
      <label class="grid gap-1 font-semibold">Pilih file impor
        <input type="file" id="swalImportFile" accept=".xlsx,.csv,.docx" class="border rounded-lg p-2 font-normal bg-white">
      </label>
      <div id="impProgressWrap" class="hidden"><div class="flex justify-between text-xs text-slate-500 mb-1"><span id="impProgressText">Mengunggah...</span><span id="impProgressPct">0%</span></div><div class="h-2.5 bg-slate-200 rounded-full overflow-hidden"><div id="impProgressBar" class="h-full bg-emerald-500 transition-all duration-200" style="width:0%"></div></div></div>
    </div>`,
    showCancelButton:true,
    confirmButtonText:'<i class="fa fa-file-import mr-1"></i>Impor',
    cancelButtonText:'Batal',
    confirmButtonColor:'#0284c7',
    showLoaderOnConfirm:false,
    preConfirm:()=>{
      const f=document.getElementById('swalImportFile').files[0];
      if(!f){ Swal.showValidationMessage('Pilih file .xlsx, .csv, atau .docx'); return false; }
      const wrap=document.getElementById('impProgressWrap'), bar=document.getElementById('impProgressBar'), pct=document.getElementById('impProgressPct'), txt=document.getElementById('impProgressText');
      wrap.classList.remove('hidden'); txt.textContent='Mengunggah file...'; bar.style.width='15%'; bar.classList.add('animate-pulse'); pct.textContent='15%';
      Swal.getConfirmButton().disabled=true; Swal.getCancelButton().disabled=true;
      return new Promise((resolve)=>{
        const fd=new FormData(); fd.append('act','import'); fd.append('csrf','<?= Security::csrfToken() ?>'); fd.append('import_file',f);
        const xhr=new XMLHttpRequest(); xhr.open('POST','<?= Helper::url('admin/downloads') ?>',true);
        xhr.setRequestHeader('X-Requested-With','XMLHttpRequest'); xhr.setRequestHeader('Accept','application/json');
        xhr.upload.onprogress=(e)=>{ if(e.lengthComputable){ const p=Math.round(e.loaded/e.total*100); bar.style.width=p+'%'; pct.textContent=p+'%'; if(p>=100){ txt.textContent='Memproses data...'; pct.textContent='100%'; } } };
        xhr.onload=()=>{ let res={ok:false,msg:'Respons tidak valid.'}; try{ res=JSON.parse(xhr.responseText); }catch(_){ }
          bar.style.width='100%'; pct.textContent='100%'; txt.textContent='Memproses data...'; bar.classList.add('animate-pulse');
          setTimeout(()=>resolve(res),500);
        };
        xhr.onerror=()=>resolve({ok:false,msg:'Koneksi gagal.'});
        xhr.send(fd);
      });
    }
  }).then(r=>{ if(!r.isConfirmed) return; const res=r.value||{}; Swal.fire({icon:res.ok?'success':'error',title:res.ok?'Berhasil':'Gagal',text:res.msg||'',confirmButtonColor:res.ok?'#059669':'#dc2626'}).then(()=>{ if(res.ok) location.reload(); }); });
});
document.getElementById('btnAddDoc')?.addEventListener('click',()=>{
  Swal.fire({title:'Tambah Dokumen',html:docModalHtml(),showCancelButton:true,confirmButtonText:'Tambah',cancelButtonText:'Batal',confirmButtonColor:'#059669',didOpen:bindDocType,preConfirm:saveDoc});
});
document.querySelectorAll('.btnEditDoc').forEach(b=>b.addEventListener('click',()=>{
  const item=JSON.parse(b.dataset.item);
  Swal.fire({title:'Edit Dokumen',html:docModalHtml(item),showCancelButton:true,confirmButtonText:'Simpan',cancelButtonText:'Batal',confirmButtonColor:'#059669',didOpen:bindDocType,preConfirm:saveDoc});
}));
(function(){
  const all=document.getElementById('checkAll'),rows=[...document.querySelectorAll('.rowcheck')],cnt=document.getElementById('selCount'),btn=document.getElementById('btnBulk'),form=document.getElementById('bulkForm');
  if(!rows.length)return;
  const upd=()=>{const n=rows.filter(r=>r.checked).length;cnt.textContent=n+' dipilih';if(all)all.checked=rows.length>0&&n===rows.length};
  all?.addEventListener('change',()=>{rows.forEach(r=>r.checked=all.checked);upd()});
  rows.forEach(r=>r.addEventListener('change',upd));upd();
  btn?.addEventListener('click',()=>{const n=rows.filter(r=>r.checked).length;if(!n){Swal.fire('Pilih dulu','Centang minimal 1 dokumen.','warning');return} Swal.fire({title:'Hapus '+n+' dokumen?',text:'Data tidak dapat dikembalikan.',icon:'warning',showCancelButton:true,confirmButtonText:'Ya, Hapus',cancelButtonText:'Batal'}).then(r=>{if(r.isConfirmed)form.submit()})});
})();
</script>
<?php require ROOT.'/templates/admin/footer.php'; ?>
