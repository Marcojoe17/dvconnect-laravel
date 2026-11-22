(() => {
 'use strict';
 document.querySelectorAll('[data-group-application]').forEach(form => {
  const type=form.querySelector('[name=rental_type]');
  const count=form.querySelector('[name=occupant_count]');
  const cards=[...form.querySelectorAll('[data-person-card]')];
  const summary=form.querySelector('[data-occupant-summary]');
  const update=(source)=>{
   let value=Number(count.value)||1;
   if(source==='type' && type.value==='individual') value=1;
   if(source==='type' && type.value==='group') value=Math.max(2,value);
   value=Math.max(1,Math.min(cards.length,value));
   count.value=String(value);type.value=value===1?'individual':'group';
   cards.forEach((card,index)=>{card.hidden=index>=value;card.disabled=index>=value;});
   summary.textContent=`${value} ${value===1?'person card':'person cards'} · ${value===1?'Individual application':'One group reservation and downpayment'}`;
  };
  type.addEventListener('change',()=>update('type'));
  count.addEventListener('change',()=>update('count'));update('initial');
 });
})();
