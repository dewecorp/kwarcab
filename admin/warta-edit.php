<?php
declare(strict_types=1);
$title='Edit Warta';
$edit=null; if(isset($_GET['id'])){ $s=$db->prepare("SELECT * FROM posts WHERE id=? AND deleted_at IS NULL"); $s->execute([(int)$_GET['id']]); $edit=$s->fetch(); }
if($edit && (($_SESSION['user']['role'] ?? '') === 'author') && (int)($edit['author_id'] ?? 0) !== (int)$_SESSION['user']['id']) { $edit=null; }
$cats=$db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$penulisName='Redaksi';
if($edit){
  if(!empty($edit['author_name'])){ $penulisName=(string)$edit['author_name']; }
  else { try{ $arow=$db->query("SELECT name FROM users WHERE id=".(int)$edit['author_id']." LIMIT 1")->fetch(); if($arow) $penulisName=(string)$arow['name']; }catch(Throwable){ } }
}
$pubVal = $edit['published_at'] ? date('Y-m-d', strtotime($edit['published_at'])) : date('Y-m-d');
require ROOT.'/templates/admin/header.php'; ?>
<div class="bg-white rounded-2xl border p-5 md:p-6">
  <div class="flex flex-wrap items-center gap-2 mb-4">
    <h1 class="text-xl font-extrabold"><i class="fa fa-newspaper text-emerald-600 mr-1"></i>Edit Warta</h1>
    <span class="text-[11px] bg-slate-800 text-white px-2.5 py-0.5 rounded-full font-bold">Form</span>
    <a href="<?= Helper::url('admin/warta') ?>" class="ml-auto text-xs font-bold text-emerald-600"><i class="fa fa-arrow-left mr-1"></i>Kembali</a>
  </div>
  <?php if(!$edit): ?><div class="rounded-xl border border-red-200 bg-red-50 text-red-700 text-sm p-4 mb-4">Warta tidak ditemukan.</div><?php endif; ?>
  <form method="post" action="<?= Helper::url('admin/warta') ?>" enctype="multipart/form-data" data-loading class="p-5 grid gap-3 text-sm bg-white" id="postForm">
    <?= Security::csrfField() ?>
    <input type="hidden" name="act" value="save">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <input type="hidden" name="author_id" value="<?= (int)($edit['author_id'] ?? $_SESSION['user']['id'] ?? 0) ?>">
    <input type="hidden" name="old_img" id="f_old" value="<?= Helper::e($edit['featured_image'] ?? '') ?>">
    <label class="grid gap-1 font-semibold">Judul<input name="title" id="f_title" required placeholder="Judul warta" class="border rounded-lg p-2 font-normal" value="<?= Helper::e($edit['title'] ?? '') ?>"></label>
    <label class="grid gap-1 font-semibold">Slug <span class="font-normal text-slate-400 text-xs">otomatis dari judul</span><input name="slug" id="f_slug" placeholder="judul-warta" class="border rounded-lg p-2 font-normal font-mono text-xs" value="<?= Helper::e($edit['slug'] ?? '') ?>"></label>
    <label class="grid gap-1 font-semibold">Kategori<select name="category_id" id="f_cat" class="border rounded-lg p-2 font-normal"><option value="">- Tanpa kategori -</option><?php foreach($cats as $c): ?><option value="<?= $c['id'] ?>" <?= ((int)$c['id'])===(int)($edit['category_id']??0) ? 'selected':'' ?>><?= Helper::e($c['name']) ?></option><?php endforeach; ?></select></label>
    <label class="grid gap-1 font-semibold">Tanggal Publish<input type="date" name="published_at" id="f_pub" value="<?= $pubVal ?>" class="border rounded-lg p-2 font-normal"></label>
    <label class="grid gap-1 font-semibold">Excerpt <span class="font-normal text-slate-400 text-xs">ringkasan kartu warta</span><textarea name="excerpt" id="f_ex" rows="2" placeholder="Ringkasan singkat..." class="border rounded-lg p-2 font-normal"><?= Helper::e($edit['excerpt'] ?? '') ?></textarea></label>
    <label class="grid gap-1 font-semibold">Konten<textarea name="content" id="postContent" rows="10"><?= htmlspecialchars((string)($edit['content'] ?? '')) ?></textarea><span id="editorWarn" class="hidden text-xs font-normal text-red-600">Editor gagal dimuat (CDN diblokir). Textarea biasa tetap bisa disimpan.</span></label>
    <div class="border rounded-xl p-3 bg-slate-50">
      <p class="text-xs font-bold mb-1.5"><i class="fa fa-image mr-1 text-emerald-600"></i>Featured Image</p>
      <img id="f_prev" alt="" class="hidden w-full h-auto max-h-72 object-contain rounded-lg border mb-1.5 bg-slate-100">
      <div class="flex gap-1.5 mb-1.5">
        <button type="button" id="btnMedia" class="flex-1 bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold px-3 py-2 rounded-lg"><i class="fa fa-photo-film mr-1"></i>Pilih dari Media</button>
        <label class="flex-1 bg-white border text-xs font-bold px-3 py-2 rounded-lg text-center cursor-pointer hover:border-emerald-400"><i class="fa fa-upload mr-1"></i>Upload Baru<input type="file" name="img" id="f_img" accept="image/*" class="hidden"></label>
      </div>
      <p class="text-[11px] text-slate-400 mb-1.5">Utamakan pilih dari Media. Upload dipakai bila gambar belum ada.</p>
      <label class="text-xs flex gap-1.5 items-center mt-1.5" id="wrapClear" style="display:none"><input type="checkbox" name="clear_img" value="1"> Hapus gambar</label>
    </div>
    <label class="grid gap-1 font-semibold">Status<select name="status" id="f_status" class="border rounded-lg p-2 font-normal"><option value="draft" <?= ((string)($edit['status'] ?? 'draft')) === 'draft' ? 'selected':'' ?>>Draft</option><option value="published" <?= ((string)($edit['status'] ?? '')) === 'published' ? 'selected':'' ?>>Published</option></select>
    <span class="text-xs font-normal text-slate-400">Published langsung tampil di /warta/slug</span></label>
    <label class="grid gap-1 font-semibold">Penulis / Editor <span class="font-normal text-slate-400 text-xs">Editor warta (ditampilkan di akhir isi)</span><input name="penulis" id="f_penulis" value="<?= Helper::e($penulisName) ?>" placeholder="Redaksi / nama editor" class="border rounded-lg p-2 font-normal"></label>
    <div class="flex justify-center"><button class="bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl px-8 py-2 font-bold w-full sm:w-auto sm:min-w-[200px]"><i class="fa fa-floppy-disk mr-1"></i>Simpan</button></div>
  </form>
</div>
<div id="mediaPicker" class="hidden fixed inset-0 z-[60] overflow-y-auto">
  <div class="fixed inset-0 bg-slate-900/70" data-close-picker></div>
  <div class="relative min-h-full flex items-start justify-center p-3 sm:p-6">
    <div class="relative w-full max-w-3xl bg-white rounded-2xl shadow-2xl my-4">
      <div class="flex items-center gap-2 px-5 py-3.5 border-b"><h2 class="font-extrabold"><i class="fa fa-photo-film text-emerald-600 mr-1"></i>Pilih Gambar</h2><button data-close-picker class="ml-auto w-8 h-8 rounded-lg border grid place-items-center hover:bg-slate-100"><i class="fa fa-xmark"></i></button></div>
      <div class="p-4">
        <div class="grid grid-cols-2 gap-1 mb-3 bg-slate-100 rounded-lg p-1 text-xs font-bold">
          <button type="button" data-mtab="lib" class="px-2 py-1.5 rounded-md bg-white shadow">Pustaka Media</button>
          <button type="button" data-mtab="up" class="px-2 py-1.5 rounded-md text-slate-500">Unggah Baru</button>
        </div>
        <div id="paneLib">
          <div class="flex gap-2 mb-2"><input id="msearch" placeholder="Cari gambar..." class="border rounded-lg p-2 text-sm w-full"><a href="<?= Helper::url('admin/media') ?>" target="_blank" rel="noopener noreferrer" class="text-xs border rounded-lg px-3 py-2 whitespace-nowrap">Kelola →</a></div>
          <div id="mgrid" class="grid grid-cols-3 sm:grid-cols-4 gap-2 max-h-[50vh] overflow-y-auto border rounded-xl p-2 bg-slate-50"></div>
        </div>
        <div id="paneUp" class="hidden">
          <div class="border-2 border-dashed border-slate-300 rounded-xl p-6 text-center">
            <p class="text-sm font-bold">Unggah gambar baru ke Media</p>
            <p class="text-xs text-slate-400 mb-2">JPG/PNG/WebP/GIF max 5MB. Otomatis masuk pustaka.</p>
            <input type="file" id="mfile" accept="image/*" class="border rounded-lg p-2 text-sm w-full bg-white">
            <button type="button" id="mup" class="mt-2 bg-emerald-600 text-white text-sm font-bold px-4 py-2 rounded-xl">Upload</button>
          </div>
        </div>
        <div class="flex items-center gap-2 px-5 py-3 border-t bg-slate-50">
          <span id="mSelInfo" class="text-xs text-slate-500 flex-1 truncate">Belum ada gambar dipilih.</span>
          <button type="button" data-close-picker class="border rounded-xl px-4 py-2 text-sm">Batal</button>
          <button type="button" id="mInsert" disabled class="bg-emerald-600 disabled:opacity-40 text-white text-sm font-bold px-4 py-2 rounded-xl"><i class="fa fa-check mr-1"></i>Masukkan ke Warta</button>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js"></script>
<script>
const slugify=s=>(s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'');
let postEditor=null; let pendingData=<?= json_encode($edit['content'] ?? '', JSON_UNESCAPED_SLASHES) ?>;
function ensureEditor(){
  const warn=document.getElementById('editorWarn');
  if(postEditor)return;
  if(!window.tinymce||!window.RichEditorCreate){ if(warn)warn.classList.remove('hidden'); return; }
  const el=document.querySelector('#postContent');
  const done=e=>{postEditor=e;const d=pendingData||'';try{e.setData(d)}catch(_){}pendingData='';setTimeout(()=>{try{e.execCommand('mceAutoResize')}catch(_){} const t=document.getElementById('f_title'); if(t){t.focus({preventScroll:true}); try{t.setSelectionRange(t.value.length,t.value.length)}catch(_){}} window.scrollTo({top:0,behavior:'instant'});},50)};
  const fail=()=>{ const w=document.getElementById('editorWarn'); if(w)w.classList.remove('hidden') };
  try{ window.RichEditorCreate(el,{min_height:320,height:320,autoresize_min_height:320,autoresize_bottom_margin:16}).then(done).catch(fail); }catch(_){ fail(); }}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',()=>ensureEditor());}else{ensureEditor();}
document.getElementById('f_title').addEventListener('input',e=>{const s=document.getElementById('f_slug');if(!s.dataset.touched)s.value=slugify(e.target.value)});
document.getElementById('f_slug').addEventListener('input',e=>e.target.dataset.touched='1');
document.getElementById('f_title').dispatchEvent(new Event('input'));
(function(){const f=document.getElementById('f_old');const pv=document.getElementById('f_prev');if(f&&f.value){pv.src='<?= Helper::url('assets/uploads/') ?>/'+f.value;pv.classList.remove('hidden');document.getElementById('wrapClear').style.display='';}})();
document.getElementById('f_img').addEventListener('change',e=>{const f=e.target.files[0];if(!f)return;const pv=document.getElementById('f_prev');pv.src=URL.createObjectURL(f);pv.classList.remove('hidden')});
document.getElementById('postForm').addEventListener('submit',()=>{ if(postEditor){ try{document.getElementById('postContent').value=postEditor.getData()}catch(_){} } });
function saveDraft(){ if(postEditor){ try{document.getElementById('postContent').value=postEditor.getData()}catch(_){} } }
const picker=document.getElementById('mediaPicker'),mgrid=document.getElementById('mgrid'),msearch=document.getElementById('msearch'),mup=document.getElementById('mup'),mfile=document.getElementById('mfile'),mInsert=document.getElementById('mInsert'),mSelInfo=document.getElementById('mSelInfo');
const MEDIA_CSRF='<?= Security::csrfToken() ?>',UP_BASE='<?= Helper::url('assets/uploads/') ?>';
let mSel=null;
function paintSel(){
  if(mSel){mSelInfo.innerHTML='<b>'+mSel.filename+'</b> dipilih. Klik Masukkan ke Warta.';mInsert.disabled=false}
  else{mSelInfo.textContent='Belum ada gambar dipilih.';mInsert.disabled=true}
  mgrid.querySelectorAll('[data-fn]').forEach(b=>{
    const on=mSel&&b.dataset.fn===mSel.filename;
    b.classList.toggle('ring-2',on);b.classList.toggle('ring-emerald-500',on);b.classList.toggle('border-emerald-500',on);
    b.querySelector('.mcheck').classList.toggle('hidden',!on);
  });
}
function setFeatured(fn,url){
  document.getElementById('f_old').value=fn;
  document.getElementById('f_img').value='';
  const pv=document.getElementById('f_prev');
  pv.src=url;pv.classList.remove('hidden');
  document.getElementById('wrapClear').style.display='';
}
function loadMedia(q){
  mSel=null;paintSel();
  mgrid.innerHTML='<p class="text-sm text-slate-500 col-span-full text-center py-6">Memuat...</p>';
  fetch('<?= Helper::url('admin/media') ?>?ajax=1&act=list&type=image&qq='+encodeURIComponent(q||''),{headers:{'X-Requested-With':'fetch'}})
  .then(r=>r.json()).then(j=>{
    if(!j.ok){mgrid.innerHTML='<p class="text-sm text-red-600 col-span-full text-center">Gagal memuat.</p>';return}
    if(!j.items.length){mgrid.innerHTML='<p class="text-sm text-slate-500 col-span-full text-center py-6">Tidak ada gambar. Gunakan tab Unggah Baru.</p>';return}
    mgrid.innerHTML='';
    j.items.forEach(m=>{
      const b=document.createElement('button');
      b.type='button';b.dataset.fn=m.filename;b.dataset.url=m.url;
      b.className='relative border rounded-xl overflow-hidden hover:border-emerald-500 transition text-left';
      b.innerHTML='<span class="mcheck hidden absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-emerald-600 text-white grid place-items-center text-xs"><i class="fa fa-check"></i></span><img src="'+m.url+'" loading="lazy" class="h-24 w-full object-cover"><span class="block text-[10px] p-1 truncate">'+m.filename+'</span>';
      b.addEventListener('click',()=>{
        mSel=(mSel&&mSel.filename===m.filename)?null:{filename:m.filename,url:m.url};
        paintSel();
      });
      mgrid.appendChild(b);
    });
    paintSel();
  }).catch(()=>{mgrid.innerHTML='<p class="text-sm text-red-600 col-span-full text-center">Gagal memuat.</p>'});
}
function openPicker(){picker.classList.remove('hidden');mSel=null;loadMedia(msearch.value)}
function closePicker(){picker.classList.add('hidden')}
const pickerEl=document.getElementById('mediaPicker');
pickerEl.querySelectorAll('[data-close-picker]').forEach(b=>b.addEventListener('click',closePicker));
document.getElementById('btnMedia').addEventListener('click',openPicker);
document.querySelectorAll('#mediaPicker [data-mtab]').forEach(b=>{
  document.querySelectorAll('#mediaPicker [data-mtab]').forEach(x=>{x.classList.remove('bg-white','shadow');x.classList.add('text-slate-500')});
  b.classList.add('bg-white','shadow');b.classList.remove('text-slate-500');
  document.querySelector('#mediaPicker [data-mtab="lib"]').classList.toggle('hidden',b.dataset.mtab!=='lib');
  document.querySelector('#mediaPicker [data-mtab="up"]').classList.toggle('hidden',b.dataset.mtab!=='up');
});
let mT=null;msearch.addEventListener('input',()=>{clearTimeout(mT);mT=setTimeout(()=>loadMedia(msearch.value),350)});
mup.addEventListener('click',()=>{
  const f=mfile.files[0];if(!f){Swal.fire('Pilih dulu','Pilih file gambar.','warning');return}
  const fd=new FormData();fd.append('csrf',MEDIA_CSRF);fd.append('ajax','1');fd.append('f',f);
  mup.disabled=true;mup.textContent='Mengunggah...';
  fetch('<?= Helper::url('admin/media') ?>',{method:'POST',body:fd}).then(r=>r.json()).then(j=>{
    mup.disabled=false;mup.textContent='Upload';
    if(!j.ok){Swal.fire('Gagal',j.msg||'Upload gagal','error');return}
    mfile.value='';
    document.querySelector('#mediaPicker [data-mtab="lib"]').click();
    loadMedia('');
    setTimeout(()=>{mSel={filename:j.filename,url:j.url};paintSel();
      mgrid.querySelectorAll('[data-fn]').forEach(b=>{
        const on=b.dataset.fn===j.filename;
        b.classList.toggle('ring-2',on);b.classList.toggle('ring-emerald-500',on);b.classList.toggle('border-emerald-500',on);
        b.querySelector('.mcheck').classList.toggle('hidden',!on);
      });
    },600);
    Swal.fire({icon:'success',title:'Terunggah, silakan centang lalu Masukkan',timer:1600,showConfirmButton:false});
  }).catch(()=>{mup.disabled=false;mup.textContent='Upload';Swal.fire('Gagal','Upload gagal','error')});
});
mInsert.addEventListener('click',()=>{ if(!mSel) return; setFeatured(mSel.filename,mSel.url); closePicker(); });
</script>
<?php require ROOT.'/templates/admin/footer.php'; ?>
