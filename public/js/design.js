/* DVConnect progressive UI enhancements. Forms still use native Laravel submissions. */
(() => {
  'use strict';
  const root = document.documentElement;
  const reducedMotion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
  const status = document.querySelector('[data-action-feedback]');
  root.classList.add('dv-ui-ready');

  // A small click ripple. No effect is required for navigation or form submission.
  document.addEventListener('click', (event) => {
    const button = event.target.closest?.('.btn, .icon-button');
    if (!button || button.disabled || button.getAttribute('aria-disabled') === 'true' || reducedMotion.matches) return;
    const bounds = button.getBoundingClientRect();
    const size = Math.max(bounds.width, bounds.height, 48) * 2;
    const ripple = document.createElement('span');
    ripple.className = 'button-ripple';
    ripple.setAttribute('aria-hidden', 'true');
    ripple.style.width = ripple.style.height = `${size}px`;
    ripple.style.left = `${event.detail ? event.clientX - bounds.left : bounds.width / 2}px`;
    ripple.style.top = `${event.detail ? event.clientY - bounds.top : bounds.height / 2}px`;
    button.append(ripple);
    ripple.addEventListener('animationend', () => ripple.remove(), { once: true });
    window.setTimeout(() => ripple.remove(), 800);
  });

  // Reveal decorative surfaces once; content remains visible if JavaScript is unavailable.
  if (!reducedMotion.matches && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('motion-in');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.08 });
    document.querySelectorAll('.room-card, .stat, .how-card, .notification, .contact-strip').forEach((card, index) => {
      card.style.setProperty('--reveal-delay', `${(index % 4) * 55}ms`);
      observer.observe(card);
    });
  }

  // Password toggles are buttons, not submit controls. Existing labels and values are retained.
  const eyeIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
  const eyeHiddenIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 18 18M10.5 5.1A12 12 0 0 1 12 5c6.4 0 10 7 10 7a20 20 0 0 1-3.1 3.9M6.5 6.5C3.6 8.7 2 12 2 12s3.6 7 10 7a12 12 0 0 0 5.5-1.5"/></svg>';
  document.querySelectorAll('input[type="password"]').forEach((input, index) => {
    if (input.closest('.password-wrap')) return;
    if (!input.id) input.id = `dv-password-${index}`;
    const wrapper = document.createElement('div');
    wrapper.className = 'password-wrap';
    input.before(wrapper);
    wrapper.append(input);
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'password-toggle';
    toggle.setAttribute('aria-controls', input.id);
    toggle.setAttribute('aria-label', 'Show password');
    toggle.setAttribute('aria-pressed', 'false');
    toggle.innerHTML = eyeIcon;
    toggle.addEventListener('click', () => {
      const showing = input.type === 'password';
      input.type = showing ? 'text' : 'password';
      toggle.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
      toggle.setAttribute('aria-pressed', String(showing));
      toggle.innerHTML = showing ? eyeHiddenIcon : eyeIcon;
    });
    wrapper.append(toggle);
  });

  // Prevent duplicate requests without disabling the submitter: its name/value must be sent
  // for actions such as Approve, Reject, Confirm Payment and maintenance status changes.
  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (event.defaultPrevented) return;
      if (form.dataset.dvSubmitting === 'true') {
        event.preventDefault();
        return;
      }
      form.dataset.dvSubmitting = 'true';
      form.setAttribute('aria-busy', 'true');
      const button = event.submitter;
      if (button) {
        button.dataset.dvAriaDisabled = button.getAttribute('aria-disabled') ?? '';
        button.classList.add('is-loading');
        button.setAttribute('aria-disabled', 'true');
      }
      if (status) status.textContent = 'Submitting. Please wait.';
    });
  });
  const resetSubmissionState = () => {
    document.querySelectorAll('form[data-dv-submitting]').forEach((form) => {
      delete form.dataset.dvSubmitting;
      form.removeAttribute('aria-busy');
    });
    document.querySelectorAll('[data-dv-aria-disabled]').forEach((button) => {
      button.classList.remove('is-loading');
      if (button.dataset.dvAriaDisabled) button.setAttribute('aria-disabled', button.dataset.dvAriaDisabled);
      else button.removeAttribute('aria-disabled');
      delete button.dataset.dvAriaDisabled;
    });
    if (status) status.textContent = '';
  };
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) resetSubmissionState();
  });

  // Success notices can be dismissed. Error messages remain until the form is corrected.
  document.querySelectorAll('.alert-ok').forEach((alert) => {
    if (alert.querySelector('.alert-dismiss')) return;
    alert.dataset.dismissible = 'true';
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'alert-dismiss';
    close.setAttribute('aria-label', 'Dismiss notification');
    close.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6"/></svg>';
    close.addEventListener('click', () => {
      if (reducedMotion.matches) { alert.remove(); return; }
      alert.classList.add('is-dismissed');
      window.setTimeout(() => alert.remove(), 200);
    });
    alert.append(close);
  });

  // Links to a password panel open its native disclosure before scrolling to it.
  document.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener('click', () => {
      let id;
      try { id = decodeURIComponent(link.getAttribute('href').slice(1)); } catch { return; }
      const target = document.getElementById(id);
      if (target?.tagName === 'DETAILS') target.open = true;
    });
  });

  // Accessible off-canvas navigation on smaller screens. The regular desktop sidebar
  // and the no-JavaScript mobile navigation continue to work without this enhancement.
  const sidebar = document.querySelector('[data-sidebar]');
  const toggles = [...document.querySelectorAll('[data-nav-toggle]')];
  const backdrop = document.querySelector('[data-nav-backdrop]');
  const mobilebar = document.querySelector('[data-mobilebar]');
  const main = document.querySelector('#portal-content');
  if (sidebar && toggles.length && backdrop && window.matchMedia) {
    const mobile = window.matchMedia('(max-width: 860px)');
    let open = false;
    const setOpen = (value, restoreFocus = false) => {
      open = mobile.matches && value;
      root.classList.toggle('nav-open', open);
      backdrop.hidden = !open;
      toggles.forEach((toggle) => {
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
      });
      sidebar.inert = mobile.matches && !open;
      if (mobile.matches && !open) sidebar.setAttribute('aria-hidden', 'true');
      else sidebar.removeAttribute('aria-hidden');
      if (main) main.inert = open;
      if (mobilebar) mobilebar.inert = open;
      if (open) sidebar.querySelector('[data-nav-close], a[href]')?.focus();
      else if (restoreFocus && mobile.matches) toggles[0].focus();
    };
    toggles.forEach((toggle) => toggle.addEventListener('click', () => setOpen(!open, true)));
    document.querySelectorAll('[data-nav-close]').forEach((button) => button.addEventListener('click', () => setOpen(false, true)));
    backdrop.addEventListener('click', () => setOpen(false, true));
    sidebar.querySelectorAll('nav a, .sidebar-site-link, .brand').forEach((link) => link.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (event) => {
      if (!open) return;
      if (event.key === 'Escape') { event.preventDefault(); setOpen(false, true); }
      if (event.key === 'Tab') {
        const focusable = [...sidebar.querySelectorAll('a[href],button:not([disabled]),[tabindex="0"]')].filter((element) => !element.hidden);
        const first = focusable[0];
        const last = focusable.at(-1);
        if (!first || !last) return;
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
      }
    });
    const onViewportChange = () => setOpen(false);
    if (mobile.addEventListener) mobile.addEventListener('change', onViewportChange);
    else mobile.addListener(onViewportChange);
    window.addEventListener('pageshow', (event) => {
      if (event.persisted) setOpen(false);
    });
    setOpen(false);
  }
})();
