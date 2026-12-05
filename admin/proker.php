<?php declare(strict_types=1); Auth::requireRole(['administrator','editor']); $title='Program Kerja';
try{$db->exec("ALTER TABLE proker ADD COLUMN time_label VARCHAR(120) NULL AFTER program_date");}catch(Throwable){}
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!Security::verifyCsrf($_POST['csrf']??null)){ Session::flash('err','CSRF tidak valid.'); header('Location: '.Helper::url('admin/proker')); exit; }
  $act=$_POST['act']??'save';
  if($act==='bulk_delete'){ $ids=array_filter(array_map('intval',(array)($_POST['ids']??[]))); if(!$ids){ Session::flash('err','Pilih minimal 1 data.'); } else { $ph=implode(',',array_fill(0,count($ids),'?')); $st=$db->prepare("SELECT name FROM proker WHERE id IN ($ph)"); $st->execute(array_values($ids)); $names=$st->fetchAll(PDO::FETCH_COLUMN); $db->prepare("DELETE FROM proker WHERE id IN ($ph)")->execute(array_values($ids)); Auth::log($db,'delete','proker','Hapus program kerja: '.implode(', ',array_slice($names,0,3)).(count($names)>3?' (+'.(count($names)-3).' lain)':'')); Session::flash('ok',count($ids).' data dihapus.'); } }
  elseif($act==='delete'){ $eid=(int)$_POST['id']; $en=$db->prepare("SELECT name FROM proker WHERE id=?"); $en->execute([$eid]); $ename=$en->fetchColumn()?:'proker#'.$eid; $db->prepare("DELETE FROM proker WHERE id=?")->execute([$eid]); Auth::log($db,'delete','proker',"Hapus program kerja $ename"); Session::flash('ok','Dihapus.'); }
  else{
    $nm=trim($_POST['name']??''); $dt=trim($_POST['program_date']??''); $timeLabel=trim($_POST['time_label']??''); $budgetRaw=str_replace(['.',' ',',','Rp'],'',(string)($_POST['budget']??'')); $bidangId=(int)($_POST['bidang_id']??0);
    if($nm===''){ Session::flash('err','Nama program wajib.'); }
    else{
      $dtVal=($dt!=='')?$dt:null; $timeVal=($timeLabel!=='')?mb_substr($timeLabel,0,120):null; $budgetVal=($budgetRaw!=='')?(float)$budgetRaw:null; $bidVal=$bidangId>0?$bidangId:null;
      if(!empty($_POST['id'])){ $db->prepare("UPDATE proker SET bidang_id=?,name=?,program_date=?,time_label=?,budget=? WHERE id=?")->execute([$bidVal,$nm,$dtVal,$timeVal,$budgetVal,(int)$_POST['id']]); Auth::log($db,'update','proker',"Ubah program kerja $nm"); }
      else { $db->prepare("INSERT INTO proker(bidang_id,name,program_date,time_label,budget) VALUES(?,?,?,?,?)")->execute([$bidVal,$nm,$dtVal,$timeVal,$budgetVal]); Auth::log($db,'create','proker',"Tambah program kerja $nm"); }
      Session::flash('ok','Disimpan.');
    }
  }
  header('Location: '.Helper::url('admin/proker')); exit;
}
$bidangs=$db->query("SELECT * FROM bidang ORDER BY name,id")->fetchAll();
$rows=$db->query("SELECT p.*, b.name bidang_name FROM proker p LEFT JOIN bidang b ON b.id=p.bidang_id ORDER BY COALESCE(b.name,'ZZZZ'), p.program_date DESC, p.id DESC")->fetchAll();
$groups=[]; foreach($rows as $r){ $k=$r['bidang_name']?:'Tanpa Bidang'; $groups[$k][]=$r; }
require ROOT.'/templates/admin/header.php'; ?>
<div class="flex flex-wrap items-center gap-2 mb-4">
<h1 class="text-xl font-extrabold"><i class="fa fa-clipboard-list text-emerald-600 mr-1"></i>Program Kerja</h1>
<span class="text-[11px] bg-slate-800 text-white px-2.5 py-0.5 rounded-full font-bold"><?= count($rows) ?> program</span>
<button id="btnAdd" class="ml-auto bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold px-4 py-2 rounded-xl shadow"><i class="fa fa-plus mr-1"></i>Tambah Program</button>
</div>
<form method="post" id="bulkForm"><?= Security::csrfField() ?><input type="hidden" name="act" value="bulk_delete"></form>
<div class="bg-white rounded-2xl border overflow-hidden">
<div class="flex items-center gap-2 px-3 py-2 bg-slate-50 border-b text-sm"><span id="selCount" class="text-slate-500">0 dipilih</span><button type="button" id="btnBulk" class="ml-auto bg-red-600 hover:bg-red-500 text-white text-xs font-bold px-3 py-1.5 rounded-lg"><i class="fa fa-trash mr-1"></i>Hapus Terpilih</button></div>
<div class="overflow-x-auto"><table class="w-full text-sm min-w-[720px]">
<tr class="text-left text-slate-500 text-xs uppercase bg-slate-50"><th class="p-3 w-8"><input type="checkbox" id="checkAll"></th><th class="p-3 w-12">No</th><th class="p-3">Bidang</th><th class="p-3">Nama Program</th><th class="p-3">Waktu</th><th class="p-3">Anggaran</th><th class="p-3 text-right">Aksi</th></tr>
<?php if(!$rows): ?><tr><td colspan="7" class="p-10 text-center text-slate-500"><i class="fa fa-clipboard-list text-3xl block mb-2"></i>Belum ada program kerja. Klik Tambah Program.</td></tr><?php endif; ?>
<?php $no=1; foreach($groups as $gname=>$grows): ?>
<tr class="border-t bg-emerald-50/60"><td colspan="7" class="px-3 py-2 font-extrabold text-emerald-800 text-xs uppercase tracking-wide"><i class="fa fa-folder-open mr-1.5"></i><?= Helper::e($gname) ?> <span class="font-normal text-emerald-600">(<?= count($grows) ?>)</span></td></tr>
<?php foreach($grows as $r): $bdg=$r['budget']; $bdgTxt=($bdg!==null&&$bdg!=='')?'Rp '.number_format((float)$bdg,0,',','.'):''; $timeLabelText=trim((string)($r['time_label']??'')); $dtTxt=$timeLabelText!==''?$timeLabelText:(!empty($r['program_date'])?date('d-m-Y',strtotime($r['program_date'])):''); ?>
<tr class="border-t hover:bg-slate-50">
<td class="p-3"><input type="checkbox" form="bulkForm" name="ids[]" value="<?= $r['id'] ?>" class="rowcheck"></td>
<td class="p-3 text-slate-500"><?= $no++ ?></td>
<td class="p-3 text-xs"><span class="inline-flex px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold"><?= Helper::e($r['bidang_name']?:'-') ?></span></td>
<td class="p-3 font-semibold"><?= Helper::e($r['name']) ?></td>
<td class="p-3 text-xs whitespace-nowrap"><?= Helper::e($dtTxt) ?></td>
<td class="p-3 text-xs whitespace-nowrap"><?= Helper::e($bdgTxt) ?></td>
<td class="p-3"><span class="flex gap-1 justify-end">
<button class="btn-edit w-8 h-8 border rounded-lg grid place-items-center bg-white hover:text-emerald-600" title="Edit" data-row='<?= htmlspecialchars(json_encode(['id'=>$r['id'],'bidang_id'=>$r['bidang_id']??'','name'=>$r['name'],'program_date'=>$r['program_date']??'','time_label'=>$r['time_label']??'','budget'=>$bdg!==null?(float)$bdg:''],JSON_UNESCAPED_UNICODE),ENT_QUOTES) ?>'><i class="fa fa-pen text-xs"></i></button>
<form method="post" data-confirm><?= Security::csrfField() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="w-8 h-8 border rounded-lg grid place-items-center bg-white text-red-600" title="Hapus"><i class="fa fa-trash text-xs"></i></button></form>
</span></td></tr><?php endforeach; endforeach; ?></table></div></div>

<div id="pkModal" class="hidden fixed inset-0 z-50 overflow-y-auto">
<div class="fixed inset-0 bg-slate-900/60" data-close></div>
<div class="relative min-h-full flex items-start justify-center p-3 sm:p-6">
<div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl my-4">
<div class="flex items-center gap-2 px-4 py-3 border-b bg-white"><h2 class="font-extrabold text-sm" id="modalTitle"><i class="fa fa-plus text-emerald-600 mr-1"></i>Tambah Program</h2><button data-close class="ml-auto w-8 h-8 rounded-lg border grid place-items-center hover:bg-slate-100"><i class="fa fa-xmark"></i></button></div>
<form method="post" data-loading class="p-4 grid gap-2.5 text-sm bg-white"><?= Security::csrfField() ?>
<input type="hidden" name="id" id="f_id" value="0">
<label class="grid gap-1 font-semibold">Bidang<select name="bidang_id" id="f_bidang" class="border rounded-lg p-2 font-normal"><option value="">- Pilih Bidang -</option><?php foreach($bidangs as $b): ?><option value="<?= $b['id'] ?>"><?= Helper::e($b['name']) ?></option><?php endforeach; ?></select></label>
<label class="grid gap-1 font-semibold">Nama Program<input name="name" id="f_name" required placeholder="Nama program kerja" class="border rounded-lg p-2 font-normal"></label>
<div class="grid gap-1">
<label for="f_date" class="font-semibold">Waktu</label>
<input type="date" name="program_date" id="f_date" class="border rounded-lg p-2 font-normal">
<input type="text" name="time_label" id="f_time_label" maxlength="120" aria-label="Keterangan waktu manual" placeholder="Atau tulis manual: Awal 2026, Belum ditentukan" class="border rounded-lg p-2 font-normal">
<span class="text-[11px] font-normal text-slate-400">Isi keterangan manual bila tanggal belum pasti. Keterangan ini tampil di publik.</span>
</div>
<label class="grid gap-1 font-semibold">Anggaran <span class="font-normal text-slate-400">(tidak wajib)</span><input type="text" inputmode="numeric" name="budget" id="f_budget" placeholder="0" class="border rounded-lg p-2 font-normal"></label>
<div class="flex justify-center"><button class="bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl px-8 py-2 font-bold w-full sm:w-auto sm:min-w-[200px]"><i class="fa fa-floppy-disk mr-1"></i>Simpan</button><button type="button" data-close class="ml-2 border rounded-xl px-5">Batal</button></div>
</form></div></div></div>
<script>
(function(){const ca=document.getElementById('checkAll'),sc=document.getElementById('selCount'),bb=document.getElementById('btnBulk'),bf=document.getElementById('bulkForm');if(!ca||!bb||!bf)return;const up=()=>{sc.textContent=document.querySelectorAll('.rowcheck:checked').length+' dipilih'};ca.addEventListener('change',()=>{document.querySelectorAll('.rowcheck').forEach(c=>c.checked=ca.checked);up()});document.addEventListener('change',e=>{if(e.target.classList&&e.target.classList.contains('rowcheck'))up()});bb.addEventListener('click',()=>{const n=document.querySelectorAll('.rowcheck:checked').length;if(!n){Swal.fire('Pilih dulu','Centang minimal 1 data.','warning');return}Swal.fire({title:'Hapus '+n+' data?',text:'Tidak dapat dikembalikan.',icon:'warning',showCancelButton:true,confirmButtonText:'Ya Hapus',cancelButtonText:'Batal',confirmButtonColor:'#dc2626'}).then(r=>{if(r.isConfirmed)bf.submit()})});})();
const modal=document.getElementById('pkModal');
const fBudget=document.getElementById('f_budget');
function fmtRp(v){ v=String(v??'').replace(/[^\d]/g,''); if(!v) return ''; return v.replace(/\B(?=(\d{3})+(?!\d))/g,'.'); }
fBudget?.addEventListener('input',e=>{ const p=e.target.selectionStart, old=e.target.value.length; e.target.value=fmtRp(e.target.value); const d=e.target.value.length-old; try{e.target.setSelectionRange(p+d,p+d)}catch(_){} });
function openModal(d){ document.getElementById('modalTitle').innerHTML=(d?'<i class="fa fa-pen text-emerald-600 mr-1"></i>Edit Program':'<i class="fa fa-plus text-emerald-600 mr-1"></i>Tambah Program'); document.getElementById('f_id').value=d?.id||0; const bidangSel=document.getElementById('f_bidang'); bidangSel.value=d?.bidang_id||''; bidangSel.dispatchEvent(new Event('change',{bubbles:true})); document.getElementById('f_name').value=d?.name||''; document.getElementById('f_date').value=d?.program_date||''; document.getElementById('f_time_label').value=d?.time_label||''; document.getElementById('f_budget').value=(d?.budget===null||d?.budget===undefined||d?.budget==='')?'':fmtRp(String(Math.trunc(Number(d.budget)))); modal.classList.remove('hidden');document.body.style.overflow='hidden'; }
function closeModal(){modal.classList.add('hidden');document.body.style.overflow=''}
document.getElementById('btnAdd').addEventListener('click',()=>openModal(null));
document.querySelectorAll('.btn-edit').forEach(b=>b.addEventListener('click',()=>openModal(JSON.parse(b.dataset.row))));
modal.querySelectorAll('[data-close]').forEach(b=>b.addEventListener('click',closeModal));
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModal()});
</script>
<?php require ROOT.'/templates/admin/footer.php'; ?>
