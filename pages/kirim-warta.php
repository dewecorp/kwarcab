<?php
$metaTitle = 'Kirim Warta - ' . Database::setting('school_name','Kwarcab Jepara');
try{$db->exec("CREATE TABLE IF NOT EXISTS warta_submissions (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,email VARCHAR(190) NOT NULL,phone VARCHAR(40) DEFAULT NULL,title VARCHAR(255) NOT NULL,tags VARCHAR(255) DEFAULT NULL,category_id INT UNSIGNED DEFAULT NULL,content MEDIUMTEXT NOT NULL,photo1 VARCHAR(255) DEFAULT NULL,photo2 VARCHAR(255) DEFAULT NULL,status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',is_read TINYINT(1) NOT NULL DEFAULT 0,admin_note VARCHAR(500) DEFAULT NULL,post_id INT UNSIGNED DEFAULT NULL,ip VARCHAR(45) DEFAULT NULL,user_agent VARCHAR(255) DEFAULT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,reviewed_at DATETIME DEFAULT NULL,reviewed_by INT UNSIGNED DEFAULT NULL,KEY idx_status_read(status,is_read),KEY idx_created(created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");}catch(Throwable){}
$ok=''; $err='';
$cats=[]; try{ $cats=$db->query("SELECT id,name FROM categories ORDER BY name")->fetchAll(); }catch(Throwable){}
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['kirim_warta']??'')==='1'){
  if(!Security::verifyCsrf($_POST['csrf']??null)){ $err='Sesi kedaluwarsa. Muat ulang halaman.'; }
  else{
    $nm=trim((string)($_POST['name']??''));
    $em=trim((string)($_POST['email']??''));
    $ttl=trim((string)($_POST['title']??''));
    $tags=trim((string)($_POST['tags']??''));
    $catId=(int)($_POST['category_id']??0);
    $content=trim((string)($_POST['content']??''));
    $hp=trim((string)($_POST['website_hp']??''));
    $ip=(string)($_SERVER['REMOTE_ADDR']??'127.0.0.1');
    [$okRate,$rateMsg]=Security::formRateAllowed($db,'warta_submissions',$ip);
    if($hp!==''){ $err='Pengiriman ditolak.'; }
    elseif(!$okRate){ $err=$rateMsg; }
    elseif(mb_strlen($nm)<2 || mb_strlen($nm)>150){ $err='Nama lengkap wajib diisi (2-150 karakter).'; }
    elseif(!filter_var($em,FILTER_VALIDATE_EMAIL) || mb_strlen($em)>190){ $err='Email tidak valid.'; }
    elseif(mb_strlen($ttl)<5 || mb_strlen($ttl)>255){ $err='Judul tulisan minimal 5 karakter.'; }
    elseif($catId<=0){ $err='Pilih kategori.'; }
    elseif(mb_strlen($content)>150000){ $err='Isi tulisan terlalu panjang (maksimal 150.000 karakter).'; }
    elseif(mb_strlen(trim(strip_tags($content)))<30){ $err='Isi tulisan terlalu singkat (minimal 30 karakter).'; }
    else{
      $photo1=null; $photo2=null; $uploadErr='';
      foreach(['photo1'=>'Foto 1','photo2'=>'Foto 2'] as $fk=>$fl){
        if(!empty($_FILES[$fk]['name']??'')){
          $e=Security::validImage($_FILES[$fk],$APP);
          if($e){ $uploadErr=$fl.': '.$e; break; }
          $n=Security::safeName($_FILES[$fk]['name']);
          if(!move_uploaded_file($_FILES[$fk]['tmp_name'],ROOT.'/assets/uploads/'.$n)){ $uploadErr=$fl.' gagal diunggah.'; break; }
          if($fk==='photo1') $photo1=$n; else $photo2=$n;
        }
      }
      if($uploadErr){ $err=$uploadErr; }
      else{
        // konten dari rich editor (HTML) disanitasi allowlist; plain text di-escape.
        $hasHtml = preg_match('/<(p|br|div|h[1-6]|ul|ol|li|table|strong|em|a|img)\b/i', $content);
        $safeContent = $hasHtml ? Security::sanitizeUserHtml($content) : '<p>'.nl2br(Helper::e($content)).'</p>';
        if(trim(strip_tags($safeContent))===''){ $err='Isi tulisan tidak valid setelah pembersihan HTML.'; }
        else {
        try{
          $db->prepare("INSERT INTO warta_submissions(name,email,title,tags,category_id,content,photo1,photo2,ip,user_agent) VALUES(?,?,?,?,?,?,?,?,?,?)")
            ->execute([mb_substr($nm,0,150),$em,mb_substr($ttl,0,255),mb_substr($tags,0,255),$catId,$safeContent,$photo1,$photo2,$ip,mb_substr($_SERVER['HTTP_USER_AGENT']??'',0,255)]);
          $ok='Tulisan berhasil dikirim. Tulisan Kakak akan diperiksa terlebih dahulu oleh PUSDATIN Kwarcab Jepara sebelum dipublikasikan. Salam Pramuka!';
          $_POST=[];
        }catch(Throwable $e){
          foreach([$photo1,$photo2] as $orphan){ if($orphan && is_file(ROOT.'/assets/uploads/'.$orphan)) @unlink(ROOT.'/assets/uploads/'.$orphan); }
          $err='Gagal mengirim tulisan. Coba lagi.';
        }
        }
      }
    }
  }
}
require ROOT.'/templates/frontend/header.php';
$waSide = require ROOT.'/config/warta-sidebar-default.php';
$waSideTitle = trim(Database::setting('warta_side_title', $waSide['title'])); if($waSideTitle==='') $waSideTitle=$waSide['title'];
$waSideRules = trim(Database::setting('warta_side_rules', $waSide['rules'])); if($waSideRules==='') $waSideRules=$waSide['rules'];
$waSideNoteTitle = trim(Database::setting('warta_side_note_title', $waSide['note_title'])); if($waSideNoteTitle==='') $waSideNoteTitle=$waSide['note_title'];
$waSideNote = trim(Database::setting('warta_side_note', $waSide['note'])); if($waSideNote==='') $waSideNote=$waSide['note'];
$waIntroAlign = Database::setting('warta_intro_align', 'justify'); if(!in_array($waIntroAlign, ['left','center','right','justify'], true)) $waIntroAlign='justify';
$heroBadge='<i class="fa fa-paper-plane text-white"></i>Kirim Warta';
$heroTitle='Kirim Warta';
$heroDesc='Kirim tulisan/warta terkait aktivitas Pramuka di wilayah Kwarcab Jepara.';
$heroCrumb='<a href="'.Helper::url().'" class="hover:text-white">Beranda</a> / Kirim Warta';
$heroTheme='theme';
?>
<div class="w-full px-4 md:px-8 py-10">
<?php require ROOT.'/templates/frontend/page-hero.php'; ?>
<div class="mt-4 grid lg:grid-cols-3 gap-4 items-start">
  <div class="lg:col-span-2 bg-white dark:bg-slate-800 border dark:border-slate-700 rounded-2xl p-6 md:p-8">
    <div class="prose max-w-none text-slate-700 dark:text-slate-200" style="text-align:<?= Helper::e($waIntroAlign) ?>">
      <?php $wartaIntroDefault = require ROOT.'/config/warta-intro-default.php'; $wartaIntro = trim(Database::setting('warta_intro', $wartaIntroDefault)); ?>
      <?= $wartaIntro !== '' ? $wartaIntro : $wartaIntroDefault ?>
    </div>

    <?php if($ok): ?><script>document.addEventListener('DOMContentLoaded',()=>{ if(window.Swal)Swal.fire({title:'Berhasil!',text:<?= json_encode($ok,JSON_UNESCAPED_UNICODE) ?>,icon:'success',confirmButtonColor:'#059669'}); });</script><?php endif; ?>
    <?php if($err): ?><script>document.addEventListener('DOMContentLoaded',()=>{ if(window.Swal)Swal.fire({title:'Gagal',text:<?= json_encode($err,JSON_UNESCAPED_UNICODE) ?>,icon:'error',confirmButtonColor:'#dc2626'}); });</script><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="mt-6 grid gap-4">
      <?= Security::csrfField() ?>
      <input type="hidden" name="kirim_warta" value="1">
      <input type="text" name="website_hp" value="" class="hidden" tabindex="-1" autocomplete="off">
      <div class="grid sm:grid-cols-2 gap-4">
        <label class="grid gap-1 text-sm font-semibold">Nama Lengkap <span class="text-red-500">*</span><input name="name" required maxlength="150" value="<?= Helper::e($_POST['name']??'') ?>" class="border border-slate-200 dark:border-slate-700 rounded-xl p-2.5 font-normal bg-white dark:bg-slate-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" placeholder="Nama lengkap Kakak"></label>
        <label class="grid gap-1 text-sm font-semibold">Email <span class="text-red-500">*</span><input name="email" required type="email" maxlength="190" value="<?= Helper::e($_POST['email']??'') ?>" class="border border-slate-200 dark:border-slate-700 rounded-xl p-2.5 font-normal bg-white dark:bg-slate-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" placeholder="nama@email.com"></label>
      </div>
      <label class="grid gap-1 text-sm font-semibold">Judul Tulisan <span class="text-red-500">*</span><input name="title" required maxlength="255" value="<?= Helper::e($_POST['title']??'') ?>" class="border border-slate-200 dark:border-slate-700 rounded-xl p-2.5 font-normal bg-white dark:bg-slate-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" placeholder="Judul warta/tulisan"></label>
      <div class="grid sm:grid-cols-2 gap-4">
        <label class="grid gap-1 text-sm font-semibold">Tags<input name="tags" maxlength="255" value="<?= Helper::e($_POST['tags']??'') ?>" class="border border-slate-200 dark:border-slate-700 rounded-xl p-2.5 font-normal bg-white dark:bg-slate-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" placeholder="Contoh: pramuka, kegiatan, jepara"></label>
        <label class="grid gap-1 text-sm font-semibold">Kategori <span class="text-red-500">*</span>
          <select name="category_id" required class="border border-slate-200 dark:border-slate-700 rounded-xl p-2.5 font-normal bg-white dark:bg-slate-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200">
            <option value="">-- Pilih Kategori --</option>
            <?php foreach($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ((int)($_POST['category_id']??0)===(int)$c['id'])?'selected':'' ?>><?= Helper::e($c['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
      <label class="grid gap-1 text-sm font-semibold">Isi Tulisan <span class="text-red-500">*</span><textarea id="contentEditor" name="content" rows="14" class="border border-slate-200 dark:border-slate-700 rounded-xl p-2.5 font-normal bg-white dark:bg-slate-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 resize-y" placeholder="Tulis narasi warta dengan jelas dan informatif (5W+1H)..."><?= htmlspecialchars((string)($_POST['content']??''),ENT_QUOTES,'UTF-8') ?></textarea></label>
      <div class="grid sm:grid-cols-2 gap-4">
        <label class="grid gap-1 text-sm font-semibold">Unggah Foto 1<input type="file" name="photo1" accept="image/*" class="border border-slate-200 dark:border-slate-700 rounded-xl p-2.5 font-normal bg-white dark:bg-slate-900 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:text-white file:font-semibold"></label>
        <label class="grid gap-1 text-sm font-semibold">Unggah Foto 2<input type="file" name="photo2" accept="image/*" class="border border-slate-200 dark:border-slate-700 rounded-xl p-2.5 font-normal bg-white dark:bg-slate-900 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:text-white file:font-semibold"></label>
      </div>
      <p class="text-xs text-slate-500"><i class="fa fa-info-circle mr-1"></i>Foto opsional. Format gambar, ukuran mengikuti batas unggah sistem.</p>
      <button class="bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl py-3 font-bold transition hover:-translate-y-0.5 hover:shadow-xl"><i class="fa fa-paper-plane mr-1"></i>Kirim Tulisan</button>
    </form>
  </div>
  <aside class="grid gap-4 warta-side">
    <div class="bg-white dark:bg-slate-800 border dark:border-slate-700 rounded-2xl p-5">
      <h3 class="font-extrabold text-sm mb-2"><i class="fa fa-shield-halved text-emerald-600 mr-1"></i><?= Helper::e($waSideTitle) ?></h3>
      <div class="text-sm text-slate-600 dark:text-slate-300"><?= $waSideRules ?></div>
    </div>
    <div class="bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-2xl p-5 text-sm text-emerald-900 dark:text-emerald-100">
      <p class="font-bold mb-1"><?= Helper::e($waSideNoteTitle) ?></p>
      <div><?= $waSideNote ?></div>
    </div>
  </aside>
</div>
</div>
<style>.warta-side ul{display:grid;gap:.5rem;margin:0;padding:0;list-style:none}.warta-side ul li{display:flex;align-items:flex-start;gap:.35rem}.warta-side p{margin:0 0 .5rem}.warta-side p:last-child{margin-bottom:0}
.prose ul{list-style:disc;padding-left:1.6rem;margin:.5rem 0}.prose ol{list-style:decimal;padding-left:1.6rem;margin:.5rem 0}.prose ul ul{list-style:circle}.prose ol ol{list-style:lower-alpha}.prose ol ol ol{list-style:lower-roman}.prose li{margin:.25rem 0;padding-left:.15rem}.prose li::marker{color:var(--school-primary,#059669);font-weight:700}.prose p{margin:.6rem 0}.prose p:first-child{margin-top:0}.prose p:last-child{margin-bottom:0}</style>
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
  if(!window.tinymce) return;
  tinymce.init({
    selector:'#contentEditor',
    base_url:'https://cdn.jsdelivr.net/npm/tinymce@7.6.1',
    suffix:'.min',
    license_key:'gpl',
    height:420,
    menubar:false,
    plugins:'lists link table autoresize code fullscreen wordcount',
    toolbar:'undo redo | blocks | bold italic underline | bullist numlist | alignleft aligncenter alignright alignjustify | link table | removeformat code fullscreen',
    branding:false,
    promotion:false,
    convert_urls:false,
    relative_urls:false,
    autoresize_min_height:280,
    content_style:'body{font-family:"Plus Jakarta Sans",sans-serif;font-size:14px;line-height:1.7;padding:12px 16px} ul,ol{padding-left:1.6rem}',
    setup:function(ed){
      ed.on('change keyup', function(){ ed.save(); });
    }
  });
  var form=document.querySelector('form[enctype="multipart/form-data"]');
  if(form){ form.addEventListener('submit', function(e){
    if(window.tinymce){ tinymce.triggerSave(); }
    var ta=document.getElementById('contentEditor');
    var txt=(ta?ta.value:'').replace(/<[^>]*>/g,'').replace(/&nbsp;/g,' ').trim();
    if(txt.length<30){ e.preventDefault(); if(window.Swal)Swal.fire({title:'Gagal',text:'Isi tulisan terlalu singkat (minimal 30 karakter).',icon:'error',confirmButtonColor:'#dc2626'}); }
  }); }
});
</script>
<?php require ROOT.'/templates/frontend/footer.php'; ?>
