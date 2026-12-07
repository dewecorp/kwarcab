<?php /* Modal pemilih foto dari pustaka Media. Pakai: openMediaPicker(function(filename,url){...}) */ ?>
<div id="mediaPickerShared" class="hidden fixed inset-0 z-[70] overflow-y-auto">
  <div class="fixed inset-0 bg-slate-900/70" data-mp-close></div>
  <div class="relative min-h-full flex items-start justify-center p-3 sm:p-6">
    <div class="relative w-full max-w-3xl bg-white rounded-2xl shadow-2xl my-4">
      <div class="flex items-center gap-2 px-5 py-3 border-b">
        <h2 class="font-extrabold"><i class="fa fa-photo-film text-emerald-600 mr-1"></i>Pilih Foto dari Media</h2>
        <button type="button" data-mp-close class="ml-auto w-8 h-8 rounded-lg border grid place-items-center hover:bg-slate-100"><i class="fa fa-xmark"></i></button>
      </div>
      <div class="p-4">
        <div class="flex gap-2 mb-2">
          <input id="mpSearch" placeholder="Cari gambar..." class="border rounded-lg p-2 text-sm w-full">
          <a href="<?= Helper::url('admin/media') ?>" target="_blank" rel="noopener noreferrer" class="text-xs border rounded-lg px-3 py-2 whitespace-nowrap">Kelola</a>
        </div>
        <div id="mpGrid" class="grid grid-cols-3 sm:grid-cols-4 gap-2 max-h-[55vh] overflow-y-auto border rounded-xl p-2 bg-slate-50"></div>
      </div>
      <div class="flex items-center gap-2 px-5 py-3 border-t bg-slate-50">
        <span id="mpInfo" class="text-xs text-slate-500 flex-1 truncate">Belum ada foto dipilih.</span>
        <button type="button" data-mp-close class="border rounded-xl px-4 py-2 text-sm">Batal</button>
        <button type="button" id="mpPick" disabled class="bg-emerald-600 disabled:opacity-40 text-white text-sm font-bold px-4 py-2 rounded-xl"><i class="fa fa-check mr-1"></i>Gunakan Foto</button>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  const box=document.getElementById('mediaPickerShared'),grid=document.getElementById('mpGrid'),search=document.getElementById('mpSearch'),info=document.getElementById('mpInfo'),pick=document.getElementById('mpPick');
  if(!box||!grid)return;
  let cb=null,sel=null,timer=null;
  function paint(){
    if(sel){ info.innerHTML='<b>'+sel.filename+'</b> dipilih.'; pick.disabled=false; }
    else { info.textContent='Belum ada foto dipilih.'; pick.disabled=true; }
    grid.querySelectorAll('[data-fn]').forEach(b=>{
      const on=sel&&b.dataset.fn===sel.filename;
      b.classList.toggle('ring-2',on); b.classList.toggle('ring-emerald-500',on); b.classList.toggle('border-emerald-500',on);
      const c=b.querySelector('.mpcheck'); if(c)c.classList.toggle('hidden',!on);
    });
  }
  function load(q){
    sel=null; paint();
    grid.innerHTML='<p class="text-sm text-slate-500 col-span-full text-center py-6">Memuat...</p>';
    fetch('<?= Helper::url('admin/media') ?>?ajax=1&act=list&type=image&qq='+encodeURIComponent(q||''),{headers:{'X-Requested-With':'fetch'}})
      .then(r=>r.json()).then(j=>{
        if(!j.ok){grid.innerHTML='<p class="text-sm text-red-600 col-span-full text-center">Gagal memuat.</p>';return;}
        if(!j.items||!j.items.length){grid.innerHTML='<p class="text-sm text-slate-500 col-span-full text-center py-6">Tidak ada gambar. Unggah dulu via menu Media.</p>';return;}
        grid.innerHTML='';
        j.items.forEach(m=>{
          const b=document.createElement('button');
          b.type='button'; b.dataset.fn=m.filename; b.dataset.url=m.url;
          b.className='relative border rounded-xl overflow-hidden hover:border-emerald-500 transition text-left';
          b.innerHTML='<span class="mpcheck hidden absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-emerald-600 text-white grid place-items-center text-xs"><i class="fa fa-check"></i></span><img src="'+m.url+'" loading="lazy" class="h-24 w-full object-cover"><span class="block text-[10px] p-1 truncate">'+m.filename+'</span>';
          b.addEventListener('click',()=>{ sel=(sel&&sel.filename===m.filename)?null:{filename:m.filename,url:m.url}; paint(); });
          grid.appendChild(b);
        });
        paint();
      }).catch(()=>{grid.innerHTML='<p class="text-sm text-red-600 col-span-full text-center">Gagal memuat.</p>';});
  }
  function close(){ box.classList.add('hidden'); document.body.style.overflow=''; }
  window.openMediaPicker=function(fn){
    if(typeof fn!=='function')return;
    cb=fn; box.classList.remove('hidden'); document.body.style.overflow='hidden'; search.value=''; load('');
  };
  box.querySelectorAll('[data-mp-close]').forEach(b=>b.addEventListener('click',close));
  pick.addEventListener('click',()=>{ if(sel&&cb)cb(sel.filename,sel.url); close(); });
  search.addEventListener('input',()=>{ clearTimeout(timer); timer=setTimeout(()=>load(search.value),350); });
  document.addEventListener('keydown',e=>{ if(e.key==='Escape'&&!box.classList.contains('hidden'))close(); });
})();
</script>
