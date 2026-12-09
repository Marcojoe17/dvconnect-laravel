/* Optional conveniences; navigation and forms work without this script. */
(() => {
  'use strict';
  document.querySelectorAll('[data-thread-list]').forEach(list => {
    const search = list.querySelector('[data-thread-search]');
    const rows = [...list.querySelectorAll('[data-thread-entry]')];
    const empty = list.querySelector('[data-thread-no-results]');
    const count = list.querySelector('[data-thread-count]');
    if (!search || !empty || !count) return;
    search.addEventListener('input', () => {
      const query = search.value.trim().toLocaleLowerCase();
      let visible = 0;
      rows.forEach(row => {
        row.hidden = !row.textContent.toLocaleLowerCase().includes(query);
        if (!row.hidden) visible++;
      });
      empty.hidden = !query || visible > 0;
      count.textContent = query ? `${visible} matching conversations in this list.` : '';
    });
  });
  // On a phone, the conversation stays first; the user can expand other threads.
  document.querySelectorAll('.thread-switcher').forEach(details => {
    if (window.matchMedia('(max-width: 680px)').matches) details.open = false;
  });
})();
