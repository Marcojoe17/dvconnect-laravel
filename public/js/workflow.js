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
    const connection = chat.querySelector('[data-chat-connection]');
    const form = chat.querySelector('[data-chat-form]');
    const feedback = chat.querySelector('[data-chat-send-status]');
    if (!list || !form || !connection || !feedback || !window.fetch || !window.AbortController) return;
    const input = form.querySelector('[name=body]');
    const button = form.querySelector('[type=submit]');
    const owner = chat.dataset.chatOwner === 'true';
    const contact = chat.dataset.chatContact || (owner ? 'Tenant or guest' : 'Owner');
    const timeFormat = new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    const formatTime = date => Number.isNaN(date.getTime()) ? '' : timeFormat.format(date);
    list.querySelectorAll('time[datetime]').forEach(time => {
      const date = new Date(time.getAttribute('datetime'));
      if (!Number.isNaN(date.getTime())) { time.textContent = formatTime(date); time.title = date.toLocaleString(); }
    });
    const sendLabel = button.textContent.trim() || 'Send Message';
    const newMessages = chat.querySelector('[data-chat-new-messages]');
    const counter = chat.querySelector('[data-chat-count]');
    const keyboardHint = chat.querySelector('[data-chat-keyboard-hint]');
    const desktopKeyboard = window.matchMedia('(pointer: fine)');
    const resizeComposer = () => {
      input.style.height = 'auto';
      input.style.height = `${Math.min(156, Math.max(46, input.scrollHeight))}px`;
      if (counter) counter.textContent = `${input.value.length.toLocaleString()} / 5,000`;
    };
    if (keyboardHint) keyboardHint.textContent = desktopKeyboard.matches
      ? 'Enter to send · Shift+Enter for a new line' : 'Tap Send Message to send your reply.';
    input.addEventListener('input', resizeComposer);
    input.addEventListener('keydown', event => {
      if (desktopKeyboard.matches && event.key === 'Enter' && !event.shiftKey && !event.isComposing && event.keyCode !== 229) {
        event.preventDefault();
        if (!sending && form.requestSubmit) form.requestSubmit(button);
      }
    });
    resizeComposer();
    newMessages?.addEventListener('click', () => { list.scrollTop = list.scrollHeight; newMessages.hidden = true; });
    list.addEventListener('scroll', () => {
      if (newMessages && list.scrollHeight - list.scrollTop - list.clientHeight < 100) newMessages.hidden = true;
    });
    // Only feed responses advance the cursor. A POST can finish before an older
    // owner reply arrives in a concurrent feed request.
    let cursor = Math.max(0, ...[...list.querySelectorAll('[data-message-id]')].map(m => Number(m.dataset.messageId)));
    let refreshing = false, sending = false, timer = null, active = true;
    list.scrollTop = list.scrollHeight;
    const validMessage = m => Number.isSafeInteger(m?.id) && m.id > 0 && typeof m.body === 'string' && typeof m.from_owner === 'boolean';
    const append = message => {
      if (!validMessage(message) || list.querySelector(`[data-message-id="${message.id}"]`)) return;
      list.querySelector('[data-chat-empty]')?.remove();
      const bubble = document.createElement('article');
      bubble.className = `chat-bubble ${message.from_owner === owner ? 'chat-mine' : 'chat-theirs'}`;
      bubble.dataset.messageId = String(message.id);
      const body = document.createElement('p'); body.textContent = message.body;
      const time = document.createElement('small');
      const date = new Date(message.created_at);
      time.textContent = `${message.from_owner === owner ? 'You' : contact}${Number.isNaN(date.getTime()) ? '' : ` · ${formatTime(date)}`}`;
      bubble.append(body, time);
      const next = [...list.querySelectorAll('[data-message-id]')].find(m => Number(m.dataset.messageId) > message.id);
      list.insertBefore(bubble, next || null);
      const bubbles = [...list.querySelectorAll('[data-message-id]')];
      bubbles.slice(0, Math.max(0, bubbles.length - 100)).forEach(m => m.remove());
    };
    const request = async (url, options = {}) => {
      // Same-origin URLs also work behind HTTPS proxies and inside mobile browsers.
      const target = new URL(url, window.location.href);
      if (target.host !== window.location.host) throw new Error('Chat address does not match this website. Reload this page.');
      target.protocol = window.location.protocol;
      const controller = new AbortController();
      const timeout = window.setTimeout(() => controller.abort(), 30000);
      try {
        return await fetch(target.toString(), { credentials: 'same-origin', cache: 'no-store', ...options, signal: controller.signal });
      } finally { window.clearTimeout(timeout); }
    };
    const problem = async response => {
      if (response.status === 419) return 'Your session expired. Copy your message, reload this page, then try again.';
      if ([401, 403, 404].includes(response.status)) return owner
        ? 'This conversation is unavailable or your login expired. Copy your message and sign in again.'
        : 'This conversation is unavailable in this browser session. Copy your message, then return to Message Owner in the original browser or start a new conversation.';
      if (response.status === 429) return 'Too many requests. Please wait a minute before trying again.';
      if (response.status === 422) {
        const data = await response.json().catch(() => ({}));
        return data.errors?.body?.[0] || 'Enter a message of up to 5,000 characters.';
      }
      return 'The server could not complete the request. Your draft is still here. Check the conversation before trying again.';
    };
    const refresh = async () => {
      if (!active || document.hidden || refreshing) return;
      if (window.navigator.onLine === false) { connection.textContent = 'You are offline. Reconnect to receive messages.'; return; }
      refreshing = true;
      try {
        const feed = new URL(chat.dataset.chatFeed, window.location.href);
        feed.searchParams.set('after', String(cursor));
        const response = await request(feed.toString(), { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error(await problem(response));
        const messages = await response.json();
        if (!Array.isArray(messages) || !messages.every(validMessage)) throw new Error('Messages could not refresh. Reload this page.');
        const nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 100;
        messages.forEach(message => { append(message); cursor = Math.max(cursor, message.id); });
        if (nearBottom) { list.scrollTop = list.scrollHeight; if (newMessages) newMessages.hidden = true; }
        else if (messages.length && newMessages) newMessages.hidden = false;
        connection.textContent = '';
      } catch (error) {
        connection.textContent = error.name === 'AbortError' || error instanceof TypeError
          ? 'Messages could not refresh. Check your connection; this chat will retry automatically.' : error.message;
      } finally { refreshing = false; }
    };
    // Capture before the general form animation, which is meant for navigation
    // submissions. This form owns its busy state and always releases it on failure.
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (sending) return;
      if (!input.value.trim()) { feedback.textContent = 'Please type a message first.'; input.focus(); return; }
      if (window.navigator.onLine === false) { feedback.textContent = 'You are offline. Your message has not been sent. Reconnect and press Send.'; return; }
      sending = true;
      const draft = input.value;
      const body = new FormData(form);
      button.disabled = true; button.textContent = 'Sending…'; form.setAttribute('aria-busy', 'true');
      // Keep the draft unchanged while pending; never discard edits made during a request.
      feedback.textContent = 'Sending your message…'; feedback.dataset.state = 'sending';
      try {
        const response = await request(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body });
        if (!response.ok) throw new Error(await problem(response));
        const message = await response.json();
        if (!validMessage(message)) throw new Error('The server response was unexpected. Your draft is still here. Check the conversation before trying again.');
        append(message); list.scrollTop = list.scrollHeight;
        if (input.value === draft) { input.value = ''; resizeComposer(); }
        feedback.textContent = 'Message sent. Replies will appear in this conversation.';
        feedback.dataset.state = 'sent';
        refresh();
      } catch (error) {
        feedback.textContent = error.name === 'AbortError' || error instanceof TypeError
          ? 'The connection was interrupted. Your draft is still here. Check for your message in the conversation before pressing Send again.' : error.message;
        feedback.dataset.state = 'error';
      } finally {
        sending = false; button.disabled = false; button.textContent = sendLabel; form.removeAttribute('aria-busy');
      }
    }, true);
    const start = () => {
      active = true;
      if (timer === null) timer = window.setInterval(refresh, 5000);
      refresh();
    };
    window.addEventListener('pagehide', () => { active = false; window.clearInterval(timer); timer = null; });
    window.addEventListener('pageshow', start);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) start(); });
    window.addEventListener('online', start);
    window.addEventListener('offline', () => { connection.textContent = 'You are offline. Reconnect to receive messages.'; });
    start();
  });
})();
