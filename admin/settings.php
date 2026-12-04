<?php declare(strict_types=1); $title='Identitas';
if($_SERVER['REQUEST_METHOD']==='POST'){ if(!Security::verifyCsrf($_POST['csrf']??null)){ Session::flash('err','CSRF tidak valid.'); header('Location: '.Helper::url('admin/settings')); exit; }
foreach(($_POST['s']??[]) as $k=>$v){ $k=preg_replace('/[^a-z_]/','',$k); if(in_array($k,['meta_title','meta_description','meta_keywords','og_image','canonical_url'],true)) continue; $db->prepare("INSERT INTO settings(`key`,`value`) VALUES(?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)")->execute([$k,(string)$v]); }
$p=$db->query("SELECT * FROM school_profile LIMIT 1")->fetch();
$upErr='';
$saveUpload = function(string $field) use ($APP, &$upErr) {
  if (empty($_FILES[$field]['name'] ?? '')) return null;
  $e = Security::validImage($_FILES[$field], $APP);
  if ($e) { $upErr = $e; return false; }
  $n = Security::safeName($_FILES[$field]['name']);
  move_uploaded_file($_FILES[$field]['tmp_name'], ROOT.'/assets/uploads/'.$n);
  return $n;
};
$logo = $saveUpload('logo'); $pp = $saveUpload('principal_photo'); $logoPramuka = $saveUpload('logo_pramuka'); $logoWosm = $saveUpload('logo_wosm');
if ($upErr !== '') { Session::flash('err', $upErr); header('Location: '.Helper::url('admin/settings')); exit; }
if (is_string($logo)) { $db->prepare("INSERT INTO settings(`key`,`value`) VALUES('logo',?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)")->execute([$logo]); }
if (is_string($logoPramuka)) { $db->prepare("INSERT INTO settings(`key`,`value`) VALUES('logo_pramuka',?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)")->execute([$logoPramuka]); }
if (is_string($logoWosm)) { $db->prepare("INSERT INTO settings(`key`,`value`) VALUES('logo_wosm',?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)")->execute([$logoWosm]); }
if($p){ $db->prepare("UPDATE school_profile SET principal_name=?,principal_title=?,principal_greeting=?,principal_photo=COALESCE(?,principal_photo) WHERE id=?")->execute([$_POST['principal_name']??'',$_POST['principal_title']??'',$_POST['principal_greeting']??'',$pp,$p['id']]); }
Auth::log($db,'update','settings','Ubah identitas'); Session::flash('ok','Identitas disimpan.');
header('Location: '.Helper::url('admin/settings')); exit; }
$sets=[]; foreach($db->query("SELECT * FROM settings") as $r) $sets[$r['key']]=$r['value'];
$prof=$db->query("SELECT * FROM school_profile LIMIT 1")->fetch()?:[];
$wartaIntroDefault = require ROOT.'/config/warta-intro-default.php';
$wartaSide = require ROOT.'/config/warta-sidebar-default.php';
require ROOT.'/templates/admin/header.php'; ?>
<h1 class="text-xl font-extrabold mb-4"><i class="fa fa-building text-emerald-600 mr-1"></i>Identitas</h1>
<form method="post" enctype="multipart/form-data" data-loading id="identityForm" class="grid lg:grid-cols-2 gap-3 text-sm items-start"><?= Security::csrfField() ?>
<div class="grid gap-3">
<div class="bg-white rounded-2xl border p-4 grid gap-2"><h2 class="font-bold"><i class="fa fa-building text-emerald-600 mr-1"></i>Identitas</h2>
<?php foreach(['school_name'=>'Nama','tagline'=>'Tagline','address'=>'Alamat','phone'=>'Telepon','whatsapp'=>'WhatsApp','email'=>'Email','footer_text'=>'Footer Text','homepage_title'=>'Homepage Title'] as $k=>$l): ?>
<label class="grid gap-1"><?= $l ?><input name="s[<?= $k ?>]" value="<?= Helper::e($sets[$k]??'') ?>" class="border rounded-lg p-2"></label><?php endforeach; ?>
<p class="text-xs text-slate-500">Perataan, tinggi, dan ukuran judul hero diatur di <a href="<?= Helper::url('admin/appearance') ?>" class="font-bold text-emerald-700 hover:underline">Pengaturan Tampilan &rsaquo; Hero Laman</a>.</p>
<label class="grid gap-1">Logo<?php if(!empty($sets['logo'])): ?><img id="logoPreview" src="<?= Helper::upload($sets['logo']) ?>" alt="Logo" class="h-20 w-20 object-contain rounded-xl border bg-slate-50 p-1.5 shadow-sm"><?php else: ?><img id="logoPreview" class="hidden h-20 w-20 object-contain rounded-xl border bg-slate-50 p-1.5 shadow-sm" alt="Preview"><?php endif; ?><input type="file" name="logo" id="logoInput" accept="image/*" class="border rounded-lg p-2"></label>
<label class="grid gap-1">Logo Pramuka<?php if(!empty($sets['logo_pramuka'])): ?><img id="logoPramukaPreview" src="<?= Helper::upload($sets['logo_pramuka']) ?>" alt="Logo Pramuka" class="h-20 w-20 object-contain rounded-xl border bg-slate-50 p-1.5 shadow-sm"><?php else: ?><img id="logoPramukaPreview" class="hidden h-20 w-20 object-contain rounded-xl border bg-slate-50 p-1.5 shadow-sm" alt="Preview"><?php endif; ?><input type="file" name="logo_pramuka" id="logoPramukaInput" accept="image/*" class="border rounded-lg p-2"></label>
<label class="grid gap-1">Logo WOSM<?php if(!empty($sets['logo_wosm'])): ?><img id="logoWosmPreview" src="<?= Helper::upload($sets['logo_wosm']) ?>" alt="Logo WOSM" class="h-20 w-20 object-contain rounded-xl border bg-slate-50 p-1.5 shadow-sm"><?php else: ?><img id="logoWosmPreview" class="hidden h-20 w-20 object-contain rounded-xl border bg-slate-50 p-1.5 shadow-sm" alt="Preview"><?php endif; ?><input type="file" name="logo_wosm" id="logoWosmInput" accept="image/*" class="border rounded-lg p-2"></label></div>
</div>
<div class="grid gap-3">
<div class="bg-white rounded-2xl border p-4 grid gap-2"><h2 class="font-bold">Profil</h2>
<label class="grid gap-1">Nama<input name="principal_name" value="<?= Helper::e($prof['principal_name']??'') ?>" class="border rounded-lg p-2"></label>
<label class="grid gap-1">Jabatan<input name="principal_title" value="<?= Helper::e($prof['principal_title']??'') ?>" class="border rounded-lg p-2"></label>
<label class="grid gap-1">Sambutan<textarea name="principal_greeting" id="principalGreeting" rows="6"><?= Helper::e($prof['principal_greeting']??'') ?></textarea><span id="editorWarn" class="hidden text-xs font-normal text-red-600">Editor gagal dimuat (CDN diblokir). Textarea biasa tetap bisa disimpan.</span></label>
<label class="grid gap-1">Foto<?php if(!empty($prof['principal_photo'])): ?><img id="ppPreview" src="<?= Helper::upload($prof['principal_photo']) ?>" alt="Foto" class="h-32 w-28 object-cover rounded-xl border shadow-sm"><?php else: ?><img id="ppPreview" class="hidden h-32 w-28 object-cover rounded-xl border shadow-sm" alt="Preview"><?php endif; ?><input type="file" name="principal_photo" id="ppInput" accept="image/*" class="border rounded-lg p-2"></label></div>
</div>
<div class="lg:col-span-2 bg-white rounded-2xl border p-4 grid gap-2"><h2 class="font-bold"><i class="fa fa-paper-plane text-emerald-600 mr-1"></i>Narasi Halaman Kirim Warta</h2>
<p class="text-xs text-slate-500">Teks pengantar yang tampil di atas formulir halaman <b>Kirim Warta</b>. Boleh memakai format tebal, daftar, dan tautan.</p>
<label class="grid gap-1">Perataan teks narasi<select name="s[warta_intro_align]" class="border rounded-lg p-2"><?php $waAlign=$sets['warta_intro_align']??'justify'; if(!in_array($waAlign,['left','center','right','justify'],true))$waAlign='justify'; foreach(['left'=>'Kiri','center'=>'Tengah','right'=>'Kanan','justify'=>'Rata kanan-kiri (justify)'] as $ak=>$al): ?><option value="<?= $ak ?>" <?= $waAlign===$ak?'selected':'' ?>><?= $al ?></option><?php endforeach; ?></select><span class="text-xs font-normal text-slate-400">Perataan paragraf dari editor tetap menimpa pilihan ini.</span></label>
<label class="grid gap-1">Narasi<textarea name="s[warta_intro]" id="wartaIntro" rows="10"><?= Helper::e(($sets['warta_intro'] ?? '') !== '' ? $sets['warta_intro'] : $wartaIntroDefault) ?></textarea><span id="wartaIntroWarn" class="hidden text-xs font-normal text-red-600">Editor gagal dimuat (CDN diblokir). Textarea biasa tetap bisa disimpan.</span></label></div>
<div class="lg:col-span-2 bg-white rounded-2xl border p-4 grid gap-3"><h2 class="font-bold"><i class="fa fa-shield-halved text-emerald-600 mr-1"></i>Sidebar Halaman Kirim Warta</h2>
<p class="text-xs text-slate-500">Teks kotak <b>Ketentuan</b> dan kotak catatan di samping formulir Kirim Warta.</p>
<div class="grid md:grid-cols-2 gap-4">
<div class="grid gap-2">
<label class="grid gap-1">Judul kotak ketentuan<input name="s[warta_side_title]" value="<?= Helper::e(($sets['warta_side_title'] ?? '') !== '' ? $sets['warta_side_title'] : $wartaSide['title']) ?>" class="border rounded-lg p-2"></label>
<label class="grid gap-1">Isi ketentuan<textarea name="s[warta_side_rules]" id="wartaSideRules" rows="6"><?= Helper::e(($sets['warta_side_rules'] ?? '') !== '' ? $sets['warta_side_rules'] : $wartaSide['rules']) ?></textarea><span id="wartaSideRulesWarn" class="hidden text-xs font-normal text-red-600">Editor gagal dimuat (CDN diblokir). Textarea biasa tetap bisa disimpan.</span></label>
</div>
<div class="grid gap-2">
<label class="grid gap-1">Judul kotak catatan<input name="s[warta_side_note_title]" value="<?= Helper::e(($sets['warta_side_note_title'] ?? '') !== '' ? $sets['warta_side_note_title'] : $wartaSide['note_title']) ?>" class="border rounded-lg p-2"></label>
<label class="grid gap-1">Isi catatan<textarea name="s[warta_side_note]" id="wartaSideNote" rows="6"><?= Helper::e(($sets['warta_side_note'] ?? '') !== '' ? $sets['warta_side_note'] : $wartaSide['note']) ?></textarea><span id="wartaSideNoteWarn" class="hidden text-xs font-normal text-red-600">Editor gagal dimuat (CDN diblokir). Textarea biasa tetap bisa disimpan.</span></label>
</div>
</div></div>
<div class="lg:col-span-2 flex justify-center"><button class="bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl px-10 py-2.5 font-bold w-full sm:w-auto sm:min-w-[220px]"><i class="fa fa-floppy-disk mr-1"></i>Simpan Identitas</button></div></form>
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js"></script>
<script>
let greetEditor=null,wartaIntroEditor=null,wartaSideRulesEditor=null,wartaSideNoteEditor=null;
(function(){
  const el=document.getElementById('principalGreeting'),warn=document.getElementById('editorWarn');
  if(!el)return;
  if(!window.tinymce||!window.RichEditorCreate){ warn&&warn.classList.remove('hidden'); return; }
  window.RichEditorCreate(el,{height:460}).then(e=>{greetEditor=e}).catch(()=>warn&&warn.classList.remove('hidden'));
})();
(function(){
  const el=document.getElementById('wartaIntro'),warn=document.getElementById('wartaIntroWarn');
  if(!el)return;
  if(!window.tinymce||!window.RichEditorCreate){ warn&&warn.classList.remove('hidden'); return; }
  window.RichEditorCreate(el,{height:360}).then(e=>{wartaIntroEditor=e}).catch(()=>warn&&warn.classList.remove('hidden'));
})();
(function(){
  const el=document.getElementById('wartaSideRules'),warn=document.getElementById('wartaSideRulesWarn');
  if(!el)return;
  if(!window.tinymce||!window.RichEditorCreate){ warn&&warn.classList.remove('hidden'); return; }
  window.RichEditorCreate(el,{height:260}).then(e=>{wartaSideRulesEditor=e}).catch(()=>warn&&warn.classList.remove('hidden'));
})();
(function(){
  const el=document.getElementById('wartaSideNote'),warn=document.getElementById('wartaSideNoteWarn');
  if(!el)return;
  if(!window.tinymce||!window.RichEditorCreate){ warn&&warn.classList.remove('hidden'); return; }
  window.RichEditorCreate(el,{height:260}).then(e=>{wartaSideNoteEditor=e}).catch(()=>warn&&warn.classList.remove('hidden'));
})();
document.getElementById('identityForm').addEventListener('submit',()=>{
  if(greetEditor){ try{document.getElementById('principalGreeting').value=greetEditor.getData()}catch(_){} }
  if(wartaIntroEditor){ try{document.getElementById('wartaIntro').value=wartaIntroEditor.getData()}catch(_){} }
  if(wartaSideRulesEditor){ try{document.getElementById('wartaSideRules').value=wartaSideRulesEditor.getData()}catch(_){} }
  if(wartaSideNoteEditor){ try{document.getElementById('wartaSideNote').value=wartaSideNoteEditor.getData()}catch(_){} }
});
document.getElementById('ppInput')?.addEventListener('change',e=>{
  const f=e.target.files?.[0],img=document.getElementById('ppPreview');
  if(!f||!img)return;
  img.src=URL.createObjectURL(f);img.classList.remove('hidden');
});
document.getElementById('logoInput')?.addEventListener('change',e=>{
  const f=e.target.files?.[0],img=document.getElementById('logoPreview');
  if(!f||!img)return;
  img.src=URL.createObjectURL(f);img.classList.remove('hidden');
});
document.getElementById('logoPramukaInput')?.addEventListener('change',e=>{
  const f=e.target.files?.[0],img=document.getElementById('logoPramukaPreview');
  if(!f||!img)return;
  img.src=URL.createObjectURL(f);img.classList.remove('hidden');
});
document.getElementById('logoWosmInput')?.addEventListener('change',e=>{
  const f=e.target.files?.[0],img=document.getElementById('logoWosmPreview');
  if(!f||!img)return;
  img.src=URL.createObjectURL(f);img.classList.remove('hidden');
});
</script>
<?php require ROOT.'/templates/admin/footer.php'; ?>




