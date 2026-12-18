const money = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
function recalc(){
  let total=0;
  document.querySelectorAll('#items .cart-row').forEach(row=>{
    const select=row.querySelector('.menu-select'), qty=row.querySelector('.qty');
    const opt=select?.selectedOptions[0], price=Number(opt?.dataset.price||0), stock=Number(opt?.dataset.stock||0);
    if(qty && stock) qty.max=stock;
    const sub=price*Math.max(0,Number(qty?.value||0)); total+=sub;
    row.querySelector('.subtotal').textContent=money(sub);
  });
  const target=document.getElementById('grand-total'); if(target) target.textContent=money(total);
}
document.addEventListener('change',e=>{if(e.target.matches('.menu-select,.qty')) recalc();});
document.addEventListener('input',e=>{if(e.target.matches('.qty')) recalc();});
document.addEventListener('click',e=>{
  if(e.target.id==='add-item'){
    const tpl=document.getElementById('item-template'); if(tpl) document.getElementById('items').append(tpl.content.cloneNode(true)); recalc();
  }
  if(e.target.classList.contains('remove-item')){
    const rows=document.querySelectorAll('#items .cart-row');
    if(rows.length>1)e.target.closest('.cart-row').remove(); recalc();
  }
});
document.getElementById('cart-form')?.addEventListener('submit',e=>{
  const rows=[...document.querySelectorAll('#items .cart-row')];
  if(!rows.length){e.preventDefault();alert('Tambahkan minimal satu item.');return;}
  for(const row of rows){const opt=row.querySelector('select').selectedOptions[0],qty=Number(row.querySelector('.qty').value),stock=Number(opt?.dataset.stock||0);
    if(!opt?.value||qty<1||qty>stock){e.preventDefault();alert('Periksa pilihan menu dan jumlah. Jumlah tidak boleh melebihi stok.');return;}
  }
});
recalc();


// Navigasi responsif pada layar kecil
document.addEventListener('DOMContentLoaded',()=>{
  const toggle=document.getElementById('nav-toggle');
  const nav=document.getElementById('main-nav');
  if(!toggle||!nav)return;
  toggle.addEventListener('click',()=>{
    const opened=nav.classList.toggle('open');
    toggle.setAttribute('aria-expanded',opened?'true':'false');
    toggle.setAttribute('aria-label',opened?'Tutup menu navigasi':'Buka menu navigasi');
  });
  nav.querySelectorAll('a').forEach(link=>link.addEventListener('click',()=>{
    nav.classList.remove('open');
    toggle.setAttribute('aria-expanded','false');
  }));
});
