/* Uzima UI interactions: progressive enhancement only. The system works fully without this file. */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const store = { get(k){ try { return localStorage.getItem(k); } catch(e){ return null; } }, set(k,v){ try { localStorage.setItem(k,v); } catch(e){} } };
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Theme (applied immediately to avoid a flash)
  const root = document.documentElement;
  const saved = store.get('uzimaTheme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  root.setAttribute('data-theme', saved);

  document.addEventListener('DOMContentLoaded', () => {
    // Theme toggle button
    const tu = $('.top-user');
    if (tu) {
      const b = document.createElement('button');
      b.type = 'button'; b.className = 'theme-toggle'; b.setAttribute('aria-label', 'Toggle dark mode');
      const paint = () => { b.textContent = root.getAttribute('data-theme') === 'dark' ? '\u2600\uFE0F' : '\uD83C\uDF19'; };
      b.addEventListener('click', () => { const n = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark'; root.setAttribute('data-theme', n); store.set('uzimaTheme', n); paint(); });
      paint(); tu.prepend(b);
    }

    // Toasts: success and warning flashes float in and fade; errors stay put (and shake the form)
    const stack = document.createElement('div'); stack.className = 'toast-stack'; document.body.appendChild(stack);
    const toast = (msg, type) => {
      const t = document.createElement('div'); t.className = 'toast ' + type;
      const icon = { success: '\u2705', error: '\u26D4', warning: '\u26A0\uFE0F' }[type] || '\u2139\uFE0F';
      t.innerHTML = '<span></span><span class="msg"></span><button type="button" aria-label="Dismiss">\u00D7</button>';
      t.children[0].textContent = icon; t.children[1].textContent = msg; stack.appendChild(t);
      const close = () => { t.classList.add('out'); setTimeout(() => t.remove(), 300); };
      t.querySelector('button').addEventListener('click', close); setTimeout(close, 5500);
    };
    $$('.alert.success, .alert.warning').forEach(a => { toast(a.textContent.trim(), a.classList.contains('success') ? 'success' : 'warning'); a.remove(); });
    const err = $('.alert.error'); if (err) { const f = $('.login-card'); if (f) f.classList.add('shake'); }

    // Count-up for stat numbers
    const countUp = el => {
      const m = el.textContent.trim().match(/^(.*?)(\d[\d,]*(?:\.\d+)?)(.*)$/); if (!m || reduce) return;
      const dec = (m[2].split('.')[1] || '').length, end = parseFloat(m[2].replace(/,/g, '')), t0 = performance.now(), dur = 1100;
      const fmt = v => v.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec });
      const tick = now => { const p = Math.min(1, (now - t0) / dur), e = 1 - Math.pow(1 - p, 3); el.textContent = m[1] + fmt(end * e) + m[3]; if (p < 1) requestAnimationFrame(tick); };
      requestAnimationFrame(tick);
    };
    $$('.stat strong').forEach(countUp);

    // Status badges
    const map = { paid:'ok', active:'ok', completed:'ok', success:'ok', partial:'warn', pending:'warn', unpaid:'bad', inactive:'bad', billed:'info', admin:'info', management:'info', 'branch staff':'info', 'branch_staff':'info' };
    $$('table td').forEach(td => {
      if (td.children.length || td.querySelector('form')) return;
      const k = td.textContent.trim().toLowerCase();
      if (map[k]) { const s = document.createElement('span'); s.className = 'badge ' + map[k]; s.textContent = td.textContent.trim(); td.textContent = ''; td.appendChild(s); }
    });

    // Searchable, sortable tables
    const num = s => { const v = parseFloat(s.replace(/[^0-9.\-]/g, '')); return isNaN(v) ? null : v; };
    $$('.table-wrap > table').forEach(table => {
      const body = table.tBodies[0]; if (!body) return;
      const rows = () => [...body.rows].filter(r => !r.classList.contains('empty-row') && r.cells.length > 1);
      if (rows().length < 1) return;
      const wrap = table.parentElement;
      if (rows().length >= 5) {
        const tools = document.createElement('div'); tools.className = 'table-tools';
        tools.innerHTML = '<input type="search" placeholder="Filter this table\u2026 (press / to focus)" aria-label="Filter table"><span class="table-count"></span>';
        wrap.parentElement.insertBefore(tools, wrap);
        const input = tools.firstChild, count = tools.lastChild;
        const empty = document.createElement('tr'); empty.className = 'empty-row'; empty.hidden = true;
        empty.innerHTML = '<td colspan="' + table.tHead.rows[0].cells.length + '">Nothing matches your filter.</td>'; body.appendChild(empty);
        const run = () => { const q = input.value.trim().toLowerCase(); let n = 0; rows().forEach(r => { const show = !q || r.textContent.toLowerCase().includes(q); r.hidden = !show; if (show) n++; }); empty.hidden = n !== 0; count.textContent = n + ' of ' + rows().length + ' rows'; };
        input.addEventListener('input', run); run();
        if (!window.__uzimaSlash) { window.__uzimaSlash = true; document.addEventListener('keydown', e => { if (e.key === '/' && !/INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName)) { const i = $('.table-tools input'); if (i) { e.preventDefault(); i.focus(); } } }); }
      }
      $$('th', table).forEach((th, i) => {
        th.classList.add('sortable');
        th.addEventListener('click', () => {
          const dir = th.classList.contains('asc') ? -1 : 1;
          $$('th', table).forEach(x => x.classList.remove('asc', 'desc')); th.classList.add(dir === 1 ? 'asc' : 'desc');
          const list = rows().sort((a, b) => { const x = a.cells[i].textContent.trim(), y = b.cells[i].textContent.trim(), nx = num(x), ny = num(y); return (nx !== null && ny !== null ? nx - ny : x.localeCompare(y, undefined, { numeric: true })) * dir; });
          list.forEach(r => body.insertBefore(r, body.querySelector('.empty-row')));
        });
      });
    });

    // Reports: turn "Revenue by service" into animated bars
    $$('table').forEach(t => {
      const h = [...t.tHead ? t.tHead.rows[0].cells : []].map(c => c.textContent.trim());
      if (h.length === 2 && h[1] === 'Revenue billed' && t.tBodies[0].rows.length) {
        const data = [...t.tBodies[0].rows].filter(r => r.cells.length === 2).map(r => [r.cells[0].textContent.trim(), r.cells[1].textContent.trim(), num(r.cells[1].textContent) || 0]);
        const max = Math.max(...data.map(d => d[2]), 1);
        const box = document.createElement('div'); box.className = 'bar-list'; box.style.marginBottom = '18px';
        data.forEach(d => { const r = document.createElement('div'); r.className = 'bar-row'; r.innerHTML = '<span></span><div class="bar-track"><div class="bar-fill"></div></div><strong></strong>'; r.children[0].textContent = d[0]; r.children[2].textContent = d[1]; box.appendChild(r); requestAnimationFrame(() => setTimeout(() => r.querySelector('.bar-fill').style.width = Math.max(2, d[2] / max * 100) + '%', 80)); });
        t.parentElement.parentElement.insertBefore(box, t.parentElement);
      }
    });
    $$('.bar-fill[data-w]').forEach(b => setTimeout(() => b.style.width = b.dataset.w + '%', 120));
    $$('.ring[data-p]').forEach(r => { const p = +r.dataset.p; if (reduce) { r.style.setProperty('--p', p); return; } const t0 = performance.now(); const f = n => { const k = Math.min(1, (n - t0) / 1200); r.style.setProperty('--p', p * (1 - Math.pow(1 - k, 3))); if (k < 1) requestAnimationFrame(f); }; requestAnimationFrame(f); });

    // Dashboard greeting + live clock
    const g = $('[data-greet]'); if (g) { const h = new Date().getHours(); g.textContent = h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening'; }
    const clock = $('[data-clock]'); if (clock) { const tick = () => clock.textContent = new Date().toLocaleString('en-KE', { weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }); tick(); setInterval(tick, 20000); }

    // Password show/hide
    $$('input[type=password]').forEach(i => {
      const w = document.createElement('span'); w.className = 'pw-wrap'; i.parentNode.insertBefore(w, i); w.appendChild(i);
      const b = document.createElement('button'); b.type = 'button'; b.className = 'pw-eye'; b.setAttribute('aria-label', 'Show or hide password'); b.textContent = '\uD83D\uDC41\uFE0F';
      b.addEventListener('click', () => { const s = i.type === 'password'; i.type = s ? 'text' : 'password'; b.textContent = s ? '\uD83D\uDE48' : '\uD83D\uDC41\uFE0F'; }); w.appendChild(b);
    });

    // Confirm before destructive actions
    const ask = (title, text) => new Promise(res => {
      const back = document.createElement('div'); back.className = 'modal-back';
      back.innerHTML = '<div class="modal" role="dialog" aria-modal="true"><h3></h3><p></p><div class="actions"><button type="button" class="btn secondary small" data-n>Cancel</button><button type="button" class="btn danger small" data-y>Yes, continue</button></div></div>';
      back.querySelector('h3').textContent = title; back.querySelector('p').textContent = text; document.body.appendChild(back);
      const done = v => { back.remove(); res(v); };
      back.querySelector('[data-y]').onclick = () => done(true); back.querySelector('[data-n]').onclick = () => done(false);
      back.addEventListener('click', e => { if (e.target === back) done(false); }); document.addEventListener('keydown', function k(e) { if (e.key === 'Escape') { document.removeEventListener('keydown', k); if (back.isConnected) done(false); } });
      back.querySelector('[data-n]').focus();
    });
    $$('form').forEach(f => f.addEventListener('submit', async e => {
      const s = e.submitter; if (!s || !s.classList.contains('danger') || s.dataset.ok) return;
      if (f.onsubmit) return; e.preventDefault();
      if (await ask('Are you sure?', 'This action cannot be undone.')) { s.dataset.ok = '1'; f.requestSubmit(s); }
    }));

    // Button ripple + loading state on valid submit
    document.addEventListener('click', e => {
      const b = e.target.closest('.btn'); if (!b || reduce) return;
      const r = b.getBoundingClientRect(), d = Math.max(r.width, r.height), s = document.createElement('span');
      s.className = 'ripple'; s.style.cssText = `width:${d}px;height:${d}px;left:${e.clientX - r.left - d / 2}px;top:${e.clientY - r.top - d / 2}px`; b.appendChild(s); setTimeout(() => s.remove(), 600);
    });
    $$('form').forEach(f => f.addEventListener('submit', e => { if (e.defaultPrevented) return; const s = e.submitter || $('button.btn:not([type=button])', f); if (s && f.method.toLowerCase() === 'post') setTimeout(() => s.classList.add('loading'), 0); }));

    // Back to top
    const up = document.createElement('button'); up.className = 'to-top'; up.type = 'button'; up.setAttribute('aria-label', 'Back to top'); up.textContent = '\u2191';
    up.addEventListener('click', () => scrollTo({ top: 0, behavior: 'smooth' })); document.body.appendChild(up);
    addEventListener('scroll', () => up.classList.toggle('show', scrollY > 420), { passive: true });
  });
})();
