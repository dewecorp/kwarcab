<?php /* Validasi nomor urut ganda pada form Urutan (#ordForm). */ ?>
<script>
(function(){
  const f=document.getElementById('ordForm');
  if(!f)return;
  const inputs=[...document.querySelectorAll('input[form="ordForm"][name^="ord["]')];
  if(!inputs.length)return;
  function dups(){
    const seen={},d=[];
    inputs.forEach(i=>{const v=parseInt(i.value||'0',10)||0; if(v>0){ if(seen[v]&&!d.includes(v))d.push(v); seen[v]=1; }});
    return d;
  }
  function paint(){
    const d=dups();
    inputs.forEach(i=>{
      const v=parseInt(i.value||'0',10)||0, bad=v>0&&d.includes(v);
      i.classList.toggle('border-red-500',bad);
      i.classList.toggle('ring-2',bad);
      i.classList.toggle('ring-red-200',bad);
    });
    return d;
  }
  inputs.forEach(i=>i.addEventListener('input',paint));
  f.addEventListener('submit',e=>{
    const d=paint();
    if(!d.length)return;
    e.preventDefault();
    const msg='Nomor urut '+d.join(', ')+' dipakai lebih dari satu data. Gunakan angka berbeda, atau 0 untuk otomatis.';
    if(window.Swal)Swal.fire('Nomor urut ganda',msg,'warning'); else alert(msg);
  });
})();
</script>
