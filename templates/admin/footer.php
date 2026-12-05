<?php $ftName = $brandName ?? Database::setting('school_name',''); $ftText = Database::setting('footer_text',$ftName); ?>
<div aria-hidden="true" class="h-6 shrink-0"></div>
<footer class="max-w-full w-full border-t border-slate-200 bg-white/80 backdrop-blur px-4 md:px-6 py-3.5 mt-auto flex flex-col md:flex-row items-center gap-1.5 text-xs text-slate-500">
<span>&copy; <?= date('Y') ?> <?= Helper::e($ftText) ?>.</span>
<span class="md:ml-auto flex items-center gap-2"><a href="<?= Helper::url() ?>" target="_blank" rel="noopener noreferrer" class="text-emerald-700 font-bold hover:underline"><i class="fa fa-globe mr-1"></i>Lihat Situs</a><span class="text-slate-300">|</span><a href="<?= Helper::url('admin') ?>" class="hover:text-slate-700">Dashboard Admin</a></span>
</footer>
</main>
</div>
<script>
(function(){
  function closeAll(except){document.querySelectorAll('.cselect.open').forEach(x=>{if(x!==except)x.classList.remove('open')})}
  function build(sel){
    if(sel.dataset.cselect)return; sel.dataset.cselect='1';
    const wrap=document.createElement('div'); wrap.className='cselect';
    sel.insertAdjacentElement('afterend',wrap); wrap.appendChild(sel);
    sel.style.display='none';
    const btn=document.createElement('button'); btn.type='button'; btn.className='cselect-btn';
    const list=document.createElement('div'); list.className='cselect-list'; list.hidden=true;
    const paint=()=>{const o=sel.selectedOptions[0]; btn.innerHTML='<span>'+(o?o.textContent:'—')+'</span><i class="fa fa-chevron-down text-xs text-slate-400"></i>'; [...list.children].forEach(b=>b.setAttribute('aria-selected',b.dataset.v===sel.value?'true':'false'))};
    [...sel.options].forEach(o=>{
      const b=document.createElement('button'); b.type='button'; b.className='cselect-opt'; b.dataset.v=o.value; b.textContent=o.textContent;
      b.addEventListener('click',()=>{sel.value=o.value; sel.dispatchEvent(new Event('change',{bubbles:true})); paint(); wrap.classList.remove('open'); list.hidden=true});
      list.appendChild(b);
    });
    btn.addEventListener('click',e=>{e.stopPropagation(); const was=wrap.classList.contains('open'); closeAll();
      if(!was){
        wrap.classList.add('open'); list.hidden=false;
        const r=btn.getBoundingClientRect(),h=list.offsetHeight||200;
        const openUp=r.bottom+h>window.innerHeight-16&&r.top-h>16;
        list.style.top=openUp?'auto':''; list.style.bottom=openUp?'calc(100% + 6px)':'';
      }else{wrap.classList.remove('open'); list.hidden=true}});
    document.addEventListener('click',e=>{if(!wrap.contains(e.target)){wrap.classList.remove('open'); list.hidden=true}});
    document.addEventListener('keydown',e=>{if(e.key==='Escape'){wrap.classList.remove('open'); list.hidden=true}});
    wrap.appendChild(btn); wrap.appendChild(list); paint();
    sel._cpaint=paint;
    sel._csync=paint;
    window.__refreshSelects=window.__refreshSelects||{};
    if(sel.id)window.__refreshSelects[sel.id]=paint;
    sel.addEventListener('change',paint);
    new MutationObserver(paint).observe(sel,{attributes:true,childList:true,subtree:true});
  }
  function init(){document.querySelectorAll('select:not(.swal2-select)').forEach(sel=>{ if(sel.closest('.swal2-container'))return; build(sel) })}
  init(); new MutationObserver(init).observe(document.body,{childList:true,subtree:true});
})();
document.querySelectorAll('[data-confirm]')?.forEach(f=>{f.addEventListener('submit',e=>{e.preventDefault();const t=f.dataset.confirmTitle||'Apakah Anda yakin?',x=f.dataset.confirmText||'Data yang dihapus tidak dapat dikembalikan.',ic=f.dataset.confirmIcon||'warning',btn=f.dataset.confirmBtn||'Ya, Hapus',clr=f.dataset.confirmColor||'#dc2626';Swal.fire({title:t,text:x,icon:ic,showCancelButton:true,confirmButtonText:btn,cancelButtonText:'Batal',confirmButtonColor:clr}).then(r=>{if(r.isConfirmed)f.submit()})})});
document.querySelectorAll('[data-confirm-logout]')?.forEach(f=>{f.addEventListener('submit',e=>{e.preventDefault();Swal.fire({title:'Logout?',text:'Keluar dari dashboard?',icon:'question',showCancelButton:true,confirmButtonText:'Ya, Logout',cancelButtonText:'Batal'}).then(r=>{if(r.isConfirmed)f.submit()})})});
document.querySelectorAll('form[data-loading]')?.forEach(f=>{f.addEventListener('submit',()=>{const b=f.querySelector('[type=submit]');if(b){b.disabled=true;b.dataset.t=b.innerHTML;b.innerHTML='Menyimpan...'}})});
(function(){const el=document.querySelector('[data-clock-admin]');if(!el)return;const pad=n=>String(n).padStart(2,'0');const tick=()=>{const n=new Date();el.textContent=n.toLocaleDateString('id-ID',{weekday:'long',day:'2-digit',month:'short',year:'numeric'})+' • '+pad(n.getHours())+':'+pad(n.getMinutes())+':'+pad(n.getSeconds())};tick();setInterval(tick,1000)})();
const _ok=<?= json_encode((string)(Session::flash('ok') ?? ''), JSON_UNESCAPED_UNICODE) ?>,_warn=<?= json_encode((string)(Session::flash('warn') ?? ''), JSON_UNESCAPED_UNICODE) ?>,_er=<?= json_encode((string)(Session::flash('err') ?? ''), JSON_UNESCAPED_UNICODE) ?>;
const _toast=(icon,title,color)=>Swal.mixin({toast:true,position:'top-end',showConfirmButton:false,timer:2600,timerProgressBar:true,didOpen:t=>{t.style.borderLeft='5px solid '+color;t.addEventListener('mouseenter',Swal.stopTimer);t.addEventListener('mouseleave',Swal.resumeTimer)}}).fire({icon,title});
if(_ok)_toast('success',_ok,'#10b981');
if(_warn)_toast('warning',_warn,'#f59e0b');
if(_er)Swal.fire({title:'Gagal',text:_er,icon:'error',confirmButtonColor:'#dc2626'});
</script>
<?php if (Auth::check()): ?>
<script>
(function(){
  const IDLE_MS=<?= Auth::IDLE_SECONDS * 1000 ?>;
  const WARN_MS=60000; // peringatan 1 menit sebelum logout
  const logoutUrl=<?= json_encode(Helper::url('admin/idle-logout')) ?>;
  const pingUrl=<?= json_encode(Helper::url('admin/ping')) ?>;
  let lastActive=Date.now(), warned=false;
  const events=['mousemove','mousedown','keydown','click','scroll','touchstart'];
  const reset=()=>{ lastActive=Date.now(); warned=false; };
  events.forEach(e=>document.addEventListener(e,reset,{passive:true}));
  const goLogout=()=>{ window.location.href=logoutUrl; };
  setInterval(async()=>{
    const idle=Date.now()-lastActive;
    if(idle>=IDLE_MS){ goLogout(); return; }
    if(idle>=IDLE_MS-WARN_MS && !warned){
      warned=true;
      const r=await Swal.fire({title:'Sesi hampir habis',text:'Anda tidak aktif hampir 2 jam. Klik "Tetap masuk" untuk melanjutkan, atau Anda akan otomatis logout.',icon:'warning',showCancelButton:true,confirmButtonText:'Tetap masuk',cancelButtonText:'Logout',timer:WARN_MS,timerProgressBar:true,allowOutsideClick:false,allowEscapeKey:false});
      warned=false;
      if(r.isConfirmed){
        try{ await fetch(pingUrl,{credentials:'same-origin',cache:'no-store'}); }catch(_){}
        lastActive=Date.now();
      } else if(Date.now()-lastActive>=WARN_MS){
        goLogout();
      }
    }
  },10000);
})();
</script>
<?php endif; ?>
</body></html>
