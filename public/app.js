const menu=document.querySelector('.hamburger');
document.querySelectorAll('.search-item').forEach(field=>{
    const select=field.querySelector('select');
    field.addEventListener('click',event=>{
        if(event.target===select||!select.showPicker)return;
        event.preventDefault();
        select.focus();
        select.showPicker();
    });
});
menu.addEventListener('click',()=>{
    const open=document.querySelector('#navigation').classList.toggle('open');
    menu.setAttribute('aria-expanded',String(open));
});
document.querySelector('[data-close]')?.addEventListener('click',e=>e.currentTarget.parentElement.remove());
document.addEventListener('click', e=>{
    if(!e.target.closest('.user-menu')) document.querySelector('.user-menu')?.removeAttribute('open');
    if(!e.target.closest('.topbar')){
        document.querySelector('#navigation').classList.remove('open');
        menu.setAttribute('aria-expanded','false');
    }
});
let timer;
function toast(text){
    const el=document.querySelector('#toast');
    el.textContent=text;
    el.hidden=false;
    clearTimeout(timer);
    timer=setTimeout(()=>el.hidden=true,2600);
}
document.querySelectorAll('form[data-favorite]').forEach(form=>{
    form.addEventListener('submit',async e=>{
        e.preventDefault();
        const btn=form.querySelector('button');
        btn.disabled=true;
        try{
            const res=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'}});
            if(res.status===401||res.status===419){location.href='/masuk';return;}
            if(!res.ok) throw new Error();
            const {saved}=await res.json();
            btn.setAttribute('aria-pressed',String(saved));
            if(!saved && location.pathname==='/favorit'){location.reload();return;}
            toast(saved?'Kos ditambahkan ke favorit.':'Kos dihapus dari favorit.');
        }catch{toast('Gagal menyimpan. Coba lagi.');}
        finally{btn.disabled=false;}
    });
});
const booking=document.querySelector('[data-booking]');
function bill(){
    const selected=booking.querySelector('[name=room_id]:checked');
    if(!selected)return;
    const base=Number(selected.dataset.price)*Number(booking.elements.months.value);
    const net=base-Math.round(base*Number(booking.dataset.discount)/100);
    booking.querySelector('[data-total]').textContent='Rp'+net.toLocaleString('id-ID');
}
if(booking){booking.addEventListener('change',bill);bill();}
document.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('click',e=>{
    if(!confirm(el.dataset.confirm))e.preventDefault();
}));
document.querySelectorAll('.chips input').forEach(el=>el.addEventListener('change',()=>el.form.requestSubmit()));
document.querySelector('.secondary select[name=distance]')?.addEventListener('change',e=>e.target.form.requestSubmit());
