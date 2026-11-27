(() => {
 'use strict';
 const cents = value => {
  const match = /^(\d+)(?:\.(\d{0,2}))?$/.exec(String(value));
  return match ? Number(match[1])*100 + Number((match[2]||'').padEnd(2,'0')) : 0;
 };
 const money = amount => new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format(amount/100);
 document.querySelectorAll('[data-utility-form]').forEach(form=>{
  const update=()=>{const total=cents(form.querySelector('[data-utility-water]').value)+cents(form.querySelector('[data-utility-electricity]').value);const count=Number(form.querySelector('[data-utility-unit]').selectedOptions[0]?.dataset.count||0);form.querySelector('[data-utility-preview]').textContent=count?`${money(total)} total ÷ ${count} active tenants = about ${money(Math.floor(total/count))} each. Final centavo shares are calculated on save.`:`${money(total)} total. Choose a unit with active tenants.`;};
  form.addEventListener('input',update);form.addEventListener('change',update);update();
 });
 document.querySelectorAll('[data-cash-record]').forEach(form=>{
  const select=form.querySelector('[data-cash-bill]'),amount=form.querySelector('[data-cash-amount]');
  const update=()=>{const balance=select.selectedOptions[0]?.dataset.balance;if(balance){amount.value=balance;amount.max=balance;}};
  select.addEventListener('change',update);if(!amount.value)update();
 });
 document.querySelectorAll('[data-expense-form]').forEach(form=>{
  const type=form.querySelector('[data-expense-type]'),amount=form.querySelector('[data-expense-amount]'),fields=form.querySelector('[data-expense-utilities]');
  const update=()=>{const combined=type.value==='utilities';fields.hidden=!combined;fields.querySelectorAll('input').forEach(i=>{i.disabled=!combined;i.required=combined;});amount.readOnly=combined;amount.required=!combined;if(combined){const total=cents(form.querySelector('[data-utility-water]').value)+cents(form.querySelector('[data-utility-electricity]').value);amount.value=(total/100).toFixed(2);form.querySelector('[data-expense-total]').textContent=`Combined utilities expense: ${money(total)}`;}};
  form.addEventListener('input',update);form.addEventListener('change',update);update();
 });
})();
