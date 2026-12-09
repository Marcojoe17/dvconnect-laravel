(() => {
 'use strict';
 document.querySelectorAll('[data-unit-editor]').forEach(form=>{
  const type=form.querySelector('[data-unit-type]');
  const update=()=>form.querySelectorAll('[data-residential-field]').forEach(field=>{
   const commercial=type.value==='commercial';field.hidden=commercial;
   field.querySelectorAll('input,select').forEach(input=>{input.disabled=commercial;input.required=!commercial&&input.dataset.residentialRequired==='true';});
  });type.addEventListener('change',update);update();
 });
 document.querySelectorAll('[data-free-expense]').forEach(form=>{
  const type=form.querySelector('[data-free-expense-type]'),amount=form.querySelector('[data-free-expense-amount]');
  const fields=form.querySelector('[data-free-expense-utilities]');
  const cents=value=>{const m=/^(\d+)(?:\.(\d{1,2}))?$/.exec(value);return m?Number(m[1])*100+Number((m[2]||'').padEnd(2,'0')):0;};
  const update=()=>{
   const combined=['water & electricity','water and electricity','utilities'].includes(type.value.trim().toLowerCase());
   fields.hidden=!combined;fields.querySelectorAll('input').forEach(i=>{i.disabled=!combined;i.required=combined;});
   amount.readOnly=combined;amount.required=!combined;
   if(combined)amount.value=((cents(form.querySelector('[data-free-expense-water]').value)+cents(form.querySelector('[data-free-expense-electricity]').value))/100).toFixed(2);
  };form.addEventListener('input',update);type.addEventListener('change',update);update();
 });
 // Payment links open the matching receipt inside View Bill, not a second payment page.
 if(window.location.hash.startsWith('#payment-')){
  const panel=document.getElementById(window.location.hash.slice(1));if(panel?.tagName==='DETAILS')panel.open=true;
 }
})();

// Blend the real property photos automatically; keep the outgoing zoom during its fade.
(() => {
 document.querySelectorAll('[data-hero-gallery]').forEach(gallery=>{
  const photos=[...gallery.querySelectorAll('[data-hero-photo]')],hero=gallery.closest('.hero'),motion=window.matchMedia('(prefers-reduced-motion: reduce)');
  if(!photos.length)return;
  let index=0,timer=null,cleanup=null,inView=true,hovered=false,focused=false,generation=0;
  const stopped=()=>motion.matches||document.hidden||!inView||hovered||focused;
  const schedule=()=>{clearTimeout(timer);if(!stopped()&&photos.length>1)timer=setTimeout(next,7000);};
  const sync=()=>{generation++;gallery.classList.toggle('is-paused',stopped());if(motion.matches)photos.forEach(p=>p.classList.remove('is-zooming'));else photos[index].classList.add('is-zooming');schedule();};
  const next=async()=>{
   if(stopped())return;const current=generation,incoming=photos[(index+1)%photos.length],outgoing=photos[index];
   try{if(!incoming.complete||!incoming.naturalWidth)await incoming.decode();}catch{schedule();return;}
   if(current!==generation||stopped())return;
   clearTimeout(cleanup);incoming.classList.remove('is-zooming');void incoming.offsetWidth;incoming.classList.add('is-zooming','is-active');incoming.setAttribute('aria-hidden','false');
   outgoing.classList.remove('is-active');outgoing.setAttribute('aria-hidden','true');index=(index+1)%photos.length;
   cleanup=setTimeout(()=>outgoing.classList.remove('is-zooming'),1900);schedule();
  };
  document.addEventListener('visibilitychange',sync);motion.addEventListener?.('change',sync);
  if(hero){hero.addEventListener('focusin',()=>{focused=true;sync();});hero.addEventListener('focusout',e=>{if(!hero.contains(e.relatedTarget)){focused=false;sync();}});
   if(window.matchMedia('(hover: hover)').matches){hero.addEventListener('mouseenter',()=>{hovered=true;sync();});hero.addEventListener('mouseleave',()=>{hovered=false;sync();});}}
  if('IntersectionObserver'in window){new IntersectionObserver(entries=>{inView=entries[0].isIntersecting;sync();},{threshold:.05}).observe(hero||gallery);}
  window.addEventListener('pagehide',()=>{generation++;clearTimeout(timer);clearTimeout(cleanup);});window.addEventListener('pageshow',sync);sync();
 });
})();
