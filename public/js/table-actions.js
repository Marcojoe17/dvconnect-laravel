/* Enhance action cells without changing destinations, form controls or CSRF fields. */
(() => {
  'use strict';
  const icons = {
    edit: ['m15 4 5 5-11 11-6 1 1-6L15 4Z', 'm13 6 5 5'],
    tenants: ['M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2', 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8', 'M22 21v-2a4 4 0 0 0-3-3.87', 'M16 3.13a4 4 0 0 1 0 7.75'],
    view: ['M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z', 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6'],
    bill: ['M6 3h9l4 4v14H6V3Z', 'M14 3v5h5', 'M9 12h7m-7 4h5'],
    verify: ['m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z', 'm8 12 3 3 5-6'],
    respond: ['M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2V11.5A8.5 8.5 0 0 1 10.5 3h2a8.5 8.5 0 0 1 8.5 8.5Z', 'M7 9h10m-10 4h7'],
    download: ['M12 3v12', 'm7 10 5 5 5-5', 'M4 16v5h16v-5'],
    danger: ['M9 3H4v18h5', 'M9 12h12', 'm16 7 5 5-5 5'],
  };
  const classify = (label) => {
    if (/\b(delete|end occupancy|cancel|reject)\b/i.test(label)) return 'danger';
    if (/\bedit\b/i.test(label)) return 'edit';
    if (/\b(verify|confirm|approve)\b/i.test(label)) return 'verify';
    if (/\b(respond|reply)\b/i.test(label)) return 'respond';
    if (/\bdownload\b/i.test(label)) return 'download';
    if (/\bbill\b/i.test(label)) return 'bill';
    if (/\btenants?\b/i.test(label)) return 'tenants';
    return 'view';
  };
  const icon = (type) => {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    for (const [name, value] of Object.entries({ class:'dv-action-icon', viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':'1.7', 'stroke-linecap':'round', 'stroke-linejoin':'round', 'aria-hidden':'true', focusable:'false' })) svg.setAttribute(name, value);
    icons[type].forEach((d) => { const path = document.createElementNS(svg.namespaceURI,'path'); path.setAttribute('d',d); svg.append(path); });
    return svg;
  };
  const enhance = () => {
    document.querySelectorAll('table.tenant-table').forEach((table) => {
      const columns = [...table.querySelectorAll('thead tr:first-child th')]
        .map((cell,index) => /^(actions?|proof)$/i.test(cell.textContent.trim()) ? index : -1).filter(index => index >= 0);
      if (!columns.length) return;
      [...table.tBodies].forEach((body) => [...body.rows].forEach((row) => columns.forEach((index) => {
        const cell = row.cells[index];
        if (!cell || cell.dataset.dvActionsReady === 'true') return;
        const actions = [...cell.querySelectorAll('a[href],button')].filter(action => !action.hasAttribute('data-no-action-style') && action.textContent.trim());
        if (!actions.length) return;
        cell.dataset.dvActionsReady = 'true';
        cell.classList.add('dv-action-cell');
        const group = document.createElement('div');
        group.className = 'dv-actions';
        group.setAttribute('role','group');
        const context = row.cells[0]?.textContent.trim().slice(0,80);
        group.setAttribute('aria-label',context ? `Actions for ${context}` : 'Row actions');
        [...cell.childNodes].forEach((node) => {
          if (node.nodeType === Node.TEXT_NODE && /^[\s·|]*$/.test(node.textContent)) node.remove();
          else group.append(node);
        });
        cell.append(group);
        actions.forEach((action) => {
          if (action.dataset.dvActionReady === 'true') return;
          const original = action.textContent.trim();
          // This link opens the room details page; deletion remains on that page.
          const label = /^view\s*\/\s*delete$/i.test(original) ? 'View Details' : original;
          const type = classify(label);
          action.classList.add('btn','dv-row-action',`dv-action-${type}`);
          action.dataset.dvActionReady = 'true';
          const text = document.createElement('span');
          text.className = 'dv-action-label';
          const hasIcon = !!action.querySelector('svg');
          if (label !== original) { action.replaceChildren(); text.textContent = label; }
          else while (action.firstChild) text.append(action.firstChild);
          if (!hasIcon || label !== original) action.append(icon(type));
          action.append(text);
        });
      })));
    });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',enhance,{once:true});
  else enhance();
})();
