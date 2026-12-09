/* Unit-wide preview; every amount and recipient is independently checked on save. */
(() => {
 'use strict';
 document.querySelectorAll('[data-unit-bill]').forEach(form=>{
  const q=s=>form.querySelector(s),unit=q('[data-bill-unit]'),period=q('[data-bill-period]'),rent=q('[data-bill-rent]'),from=q('[data-utility-from]'),to=q('[data-utility-to]');
  const issue=q('[data-bill-issue]'),notice=q('[data-bill-context]'),error=q('[data-bill-calculation-error]'),advance=q('[data-bill-advance]');
  const link=q('[data-bill-existing]'),advanceLink=q('[data-bill-advance-link]'),retry=q('[data-bill-retry]');
  if(!window.fetch||!window.BigInt||!window.AbortController)return;
  let state=null,controller=null,version=0,loading=false;
  const money=c=>new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format(Number(c)/100);
  const scaled=(v,p)=>{if(!new RegExp(`^\\d+(?:\\.\\d{1,${p}})?$`).test(String(v)))return null;const [w,f='']=String(v).split('.');return BigInt(w)*(10n**BigInt(p))+BigInt(f.padEnd(p,'0'));};
  const input=(k,f)=>q(`[data-meter="${k}-${f}"]`);
  const meter=k=>{const prev=scaled(input(k,'previous').value,3),now=scaled(input(k,'present').value,3),rate=scaled(input(k,'rate').value,4);if([prev,now,rate].includes(null))throw Error(`Complete the ${k} readings and rate.`);if(now<prev)throw Error(`The present ${k} reading cannot be below the previous reading.`);if(now>9999999999n||prev>9999999999n||rate>99999999n)throw Error('Reading or rate is too large.');const used=now-prev;if(used>0n&&rate===0n)throw Error(`Enter a positive ${k} rate.`);const cents=(used*rate+50000n)/100000n;if(cents>9999999999n)throw Error('Calculated utility amount is too large.');return {cents,used};};
  const split=(water,electricity)=>{const ids=state.roster_ids.map(Number).sort((a,b)=>a-b),n=BigInt(ids.length);const out={};ids.forEach((id,i)=>{const j=BigInt(i);out[id]={water:water/n+(j<water%n?1n:0n),electricity:electricity/n+((j+n-water%n)%n<electricity%n?1n:0n)};});return out;};
  const weighted=(amount)=>{const entries=Object.entries(state.utility_days).map(([id,days])=>[Number(id),BigInt(days)]).sort((a,b)=>a[0]-b[0]),total=entries.reduce((s,x)=>s+x[1],0n),out={};
   if(!total){if(amount)throw Error('No tenant occupied the unit within the utility coverage.');for(const[id]of entries)out[id]=0n;return out;}
   let allocated=0n;const remainders=[];for(const[id,days]of entries){out[id]=amount*days/total;allocated+=out[id];remainders.push([id,amount*days%total]);}
   remainders.sort((a,b)=>a[1]===b[1]?a[0]-b[0]:(a[1]>b[1]?-1:1));for(let i=0;i<Number(amount-allocated);i++)out[remainders[i][0]]++;return out;
  };
  const calculate=()=>{
   issue.disabled=true;error.textContent='';form.querySelectorAll('[data-summary], [data-meter-total], [data-meter-share], [data-meter-consumption]').forEach(x=>x.textContent='—');q('[data-bill-rental-balance]').textContent='—';advance.value='0.00';
   if(!state||loading)return;
   try{
    if(!state.recipient_count)throw Error('All billable tenants already have bills for this month. View the issued bills instead.');
    const totalRent=scaled(rent.value,2);if(totalRent===null||totalRent>9999999999n)throw Error('Enter the unit monthly rent with up to two decimal places.');
    const w=meter('water'),e=meter('electricity');if(totalRent+w.cents+e.cents>9999999999n||totalRent+w.cents+e.cents===0n)throw Error('Enter valid rent and utility charges within the supported total.');
    const rentParts=split(totalRent,0n);
    if(state.rental_basis==='occupied_days_v1')for(const[id,part]of Object.entries(state.rental_shares)){
     if(state.snapshot)rentParts[id].water=BigInt(part.rental_cents);
     else{const days=BigInt(part.occupied_days),monthDays=BigInt(part.month_days);rentParts[id].water=(rentParts[id].water*days+monthDays/2n)/monthDays;}
    }
    let utilityParts={};
    if(state.snapshot){for(const[id,p]of Object.entries(state.snapshot.shares))utilityParts[id]={water:BigInt(p.water_cents),electricity:BigInt(p.electricity_cents)};}
    else{const waterParts=weighted(w.cents),electricityParts=weighted(e.cents);for(const id of state.roster_ids)utilityParts[id]={water:waterParts[id],electricity:electricityParts[id]};}
    let gross=0n,credit=0n,water=0n,electricity=0n,finals=0;
    for(const member of state.recipients){const part=rentParts[member.tenancy_id].water;const available=BigInt(member.available_cents);const used=member.final_month?(part<available?part:available):0n;gross+=part;credit+=used;water+=utilityParts[member.tenancy_id].water;electricity+=utilityParts[member.tenancy_id].electricity;if(member.final_month)finals++;}
    const net=gross-credit;advance.value=(Number(credit)/100).toFixed(2);q('[data-bill-rental-balance]').textContent=money(net);
    q('[data-bill-available]').textContent=`${finals} eligible final-month ${finals===1?'tenant':'tenants'}`;
    for(const [key,value]of Object.entries({rent:net,electricity,water,total:net+electricity+water}))q(`[data-summary="${key}"]`).textContent=money(value);
    for(const [key,value,portion]of [['water',w,water],['electricity',e,electricity]]){q(`[data-meter-total="${key}"]`).textContent=money(value.cents);q(`[data-meter-share="${key}"]`).textContent=money(portion);q(`[data-meter-consumption="${key}"]`).textContent=new Intl.NumberFormat('en-PH',{maximumFractionDigits:3}).format(Number(value.used)/1000);}
    issue.disabled=false;
   }catch(err){error.textContent=err.message;}
  };
  const load=async(preserve=false,keepCoverage=false)=>{
   const current=++version;controller?.abort();const own=new AbortController();controller=own;state=null;loading=true;issue.disabled=true;retry.hidden=true;link.hidden=true;advanceLink.hidden=true;rent.readOnly=false;
   form.querySelectorAll('[data-meter]').forEach(x=>x.readOnly=false);
   if(!unit.value||!period.value){loading=false;notice.textContent='Choose a unit and billing month to load the billing roster.';calculate();return;}
   notice.textContent='Loading unit billing details…';notice.dataset.error='false';const timer=window.setTimeout(()=>own.abort(),20000);
   try{
    const url=new URL(form.dataset.contextUrl,location.href);url.searchParams.set('room_id',unit.value);url.searchParams.set('period',period.value);if(keepCoverage){if(from.value)url.searchParams.set('utility_from',from.value);if(to.value)url.searchParams.set('utility_to',to.value);}
    const response=await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:own.signal});const data=await response.json().catch(()=>({}));
    if(!response.ok)throw Error(Object.values(data.errors||{}).flat()[0]||'Unit billing details could not load. Sign in as the owner and retry.');if(current!==version)return;
    if(!Array.isArray(data.recipients)||!Array.isArray(data.roster_ids)||!data.tenant_count)throw Error('Billing roster was incomplete. Reload the page.');state=data;from.value=data.utility_from;to.value=data.utility_to;from.readOnly=to.readOnly=!!data.snapshot;const last=new Date(Number(period.value.slice(0,4)),Number(period.value.slice(5,7)),0).getDate();from.min=to.min=period.value+'-01';from.max=to.max=period.value+'-'+String(last).padStart(2,'0');q('[data-rental-days]').textContent=data.rental_basis==='occupied_days_v1'?'Each tenant’s normal monthly rent share is prorated by occupied days in the billing month. Unoccupied days are not charged.':'The rent amounts in this historical billing snapshot are preserved.';q('[data-utility-days]').textContent=data.allocation_basis==='legacy_equal'?'Historical utility sharing is preserved.':('Saved sharing weights: '+Object.values(data.utility_days).join(', ')+' occupied day(s), in assignment order.');
    if(!preserve)rent.value=data.monthly_rent;rent.readOnly=!!data.rent_locked;
    link.href=data.issued_bills_url;link.hidden=data.already_issued_count===0;advanceLink.href=data.advance_url;advanceLink.hidden=false;
    for(const key of ['water','electricity'])for(const field of ['previous','present','rate']){
     const el=input(key,field);if(data.snapshot){el.value=data.snapshot[key][field];el.readOnly=true;}
     else if(!preserve)el.value=field==='previous'?(data.previous_readings?.[key]?.present??'0'):(field==='rate'?(data.previous_readings?.[key]?.rate??''):'');
    }
    notice.textContent=`${data.recipient_count} new tenant bill(s) will be issued for this unit. ${data.already_issued_count} already issued bill(s) will be kept unchanged.${data.snapshot?' Saved unit readings and rates are reused.':''}`;
    q('[data-bill-sharing]').textContent=`Utilities use occupied days within ${data.utility_from} to ${data.utility_to}, across ${data.tenant_count} tenant assignment(s). Historical saved shares are preserved. The summary covers only the ${data.recipient_count} new bill(s), and every recipient is notified.`;
   }catch(err){if(current!==version)return;notice.dataset.error='true';notice.textContent=err.name==='AbortError'?'Loading timed out. Your entries are still here; retry.':err.message;retry.hidden=false;}
   finally{window.clearTimeout(timer);if(current===version){loading=false;calculate();}}
  };
  unit.addEventListener('change',()=>load(false));period.addEventListener('change',()=>load(false));retry.addEventListener('click',()=>load(true,true));from.addEventListener('change',()=>load(true,true));to.addEventListener('change',()=>load(true,true));form.addEventListener('input',ev=>{if(ev.target!==unit&&ev.target!==period&&ev.target!==from&&ev.target!==to)calculate();});load(form.dataset.restored==='true');
 });
})();
