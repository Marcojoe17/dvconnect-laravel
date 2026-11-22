(() => {
  'use strict';
  document.querySelectorAll('[data-payment-form]').forEach(form => {
    const update = () => {
      const gcash = form.querySelector('[name=payment_method]:checked')?.value === 'GCash';
      form.querySelector('[data-gcash-fields]').hidden = !gcash;
      form.querySelectorAll('[data-gcash-required]').forEach(input => { input.required = gcash; input.disabled = !gcash; });
    };
    form.addEventListener('change', update); update();
  });
  document.querySelectorAll('[data-chat]').forEach(chat => {
    const list = chat.querySelector('[data-chat-messages]');
    const status = chat.querySelector('[data-chat-connection]');
    const owner = chat.dataset.chatOwner === 'true';
    let lastId = Math.max(0,...[...list.querySelectorAll('[data-message-id]')].map(m=>Number(m.dataset.messageId)));
    list.scrollTop = list.scrollHeight;
    let running = false;
    const refresh = async () => {
      if (document.hidden || running) return;
      running = true;
      try {
        const feed = new URL(chat.dataset.chatFeed,window.location.href); feed.searchParams.set('after',String(lastId));
        const response = await fetch(feed.toString(),{credentials:'same-origin',headers:{Accept:'application/json'},cache:'no-store'});
        if(!response.ok) throw new Error('connection');
        const messages = await response.json();
        const nearBottom = list.scrollHeight-list.scrollTop-list.clientHeight < 100;
        messages.filter(m => m.id > lastId).forEach(m => {
          const bubble=document.createElement('article'); bubble.className=`chat-bubble ${m.from_owner===owner?'chat-mine':'chat-theirs'}`;bubble.dataset.messageId=m.id;
          const body=document.createElement('p');body.textContent=m.body;
          const time=document.createElement('small');time.textContent=`${m.from_owner?'Owner':'Guest'} · ${new Date(m.created_at).toLocaleString()}`;
          bubble.append(body,time);list.append(bubble);lastId=Math.max(lastId,m.id);
        });
        if(nearBottom) list.scrollTop=list.scrollHeight;
        status.textContent='';
      } catch { status.textContent='Messages could not refresh. Check your connection or reload this page.'; }
      finally { running=false; }
    };
    const timer=setInterval(refresh,5000);
    window.addEventListener('pagehide',()=>clearInterval(timer),{once:true});
  });
})();
