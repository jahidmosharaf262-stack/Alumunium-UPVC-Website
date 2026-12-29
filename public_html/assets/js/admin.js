'use strict';
{
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const texts = JSON.parse($('#texts')?.textContent || '{}'), T = (s, v = {}) => Object.entries(v).reduce((r, [k, x]) => r.replace(`{${k}}`, x), texts[s] || s);
  const token = document.body.dataset.token;
  const call = async (url, body) => {
    let r;
    try { r = await fetch(url, body ? { method: 'POST', body, headers: { 'X-CSRF-Token': token, Accept: 'application/json' } } : { headers: { Accept: 'application/json' } }); } catch { return { error: T('No connection to the server. Please try again.') }; }
    try { return await r.json(); } catch { return { error: T('The server could not finish this. Please try a smaller file.') }; }
  };
  const el = (tag, props = {}, ...kids) => { const n = Object.assign(document.createElement(tag), props); n.append(...kids); return n; };

  // The menu keeps its place, and the present page is always in sight
  const side = $('.side'), here = $('.side [aria-current]');
  if (side && here && matchMedia('(min-width: 901px)').matches) { const y = here.offsetTop - side.clientHeight / 2; if (here.offsetTop + here.offsetHeight > side.clientHeight) side.scrollTop = y; }

  // The menu of a phone slides in. A tap beside it or Escape closes it.
  const shade = $('.shade'), openers = $$('[data-menu]');
  if (side && shade) {
    let from;
    const menu = (on) => {
      side.classList.toggle('open', on); document.body.classList.toggle('menu-open', on); shade.hidden = !on; openers.forEach((b) => b.setAttribute('aria-expanded', on));
      if (on) (here || $('a', side)).focus(); else from?.focus({ preventScroll: true });
    };
    openers.forEach((b) => b.addEventListener('click', () => { const on = !side.classList.contains('open'); if (on) from = b; menu(on); }));
    shade.addEventListener('click', () => menu(false));
    addEventListener('keydown', (e) => { if (e.key === 'Escape' && side.classList.contains('open')) menu(false); });
  }
  const tab = $('.tabs [aria-current]'); if (tab) tab.parentNode.scrollLeft += tab.getBoundingClientRect().left + tab.offsetWidth / 2 - innerWidth / 2;

  // Movement, only for people who have not switched it off on their device
  const lively = matchMedia('(prefers-reduced-motion: no-preference)').matches;
  setTimeout(() => document.documentElement.classList.add('still'), 1200); // a row that is moved must not play its entrance again
  if (lively) $$('.stats b').forEach((b) => {
    const n = +b.textContent, t0 = performance.now(); if (!(n > 1)) return;
    const step = (t) => { const p = Math.min(1, Math.max(0, (t - t0) / 700)); b.textContent = Math.round(n * (1 - (1 - p) ** 3)); if (p < 1) requestAnimationFrame(step); };
    requestAnimationFrame(step);
  });
  const slide = (rows, change) => {
    const old = new Map(rows.map((r) => [r, r.getBoundingClientRect()])); change(); if (!lively) return;
    old.forEach((o, r) => { const now = r.getBoundingClientRect(), x = o.left - now.left, y = o.top - now.top; if (r.isConnected && (x || y)) r.animate([{ transform: `translate(${x}px, ${y}px)` }, { transform: 'none' }], { duration: 260, easing: 'cubic-bezier(.2, .8, .2, 1)' }); });
  };

  // Show what is typed in a password box
  $$('input[type=password]').forEach((f) => {
    const b = el('button', { type: 'button', className: 'peek', textContent: T('Show') }); b.setAttribute('aria-label', T('Show password')); b.setAttribute('aria-pressed', 'false');
    const box = el('span', { className: 'pw' }); f.before(box); box.append(f, b);
    b.onclick = () => { const on = f.type === 'password'; f.type = on ? 'text' : 'password'; b.textContent = on ? T('Hide') : T('Show'); b.setAttribute('aria-pressed', on); };
    f.form?.addEventListener('submit', () => { f.type = 'password'; });
  });

  // Unsaved changes
  let dirty = false;
  $$('form[data-dirty]').forEach((f) => { f.addEventListener('input', () => { dirty = true; }); f.addEventListener('submit', (e) => { if (e.submitter?.formTarget) return; dirty = false; e.submitter?.classList.add('busy'); }); });
  addEventListener('pageshow', () => $$('.busy').forEach((b) => b.classList.remove('busy')));
  addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });

  // "Are you sure?"
  const ask = $('.ask');
  $$('form[data-confirm]').forEach((f) => f.addEventListener('submit', (e) => {
    if (f.dataset.ok) return;
    e.preventDefault();
    $('p', ask).textContent = f.dataset.confirm; $('[data-yes]', ask).textContent = f.dataset.yesText || T('Yes, delete');
    $('[data-yes]', ask).onclick = () => { f.dataset.ok = '1'; ask.close(); f.requestSubmit(); };
    $('[data-no]', ask).onclick = () => ask.close();
    ask.showModal(); $('[data-no]', ask).focus();
  }));

  // Order of lists
  const move = (b) => {
    const li = b.closest('li'), up = b.hasAttribute('data-up') || b.hasAttribute('data-left');
    const o = up ? li.previousElementSibling : li.nextElementSibling; if (!o) return false;
    slide([li, o], () => (up ? o.before(li) : o.after(li))); b.focus({ preventScroll: true }); return true;
  };
  let wait;
  $$('[data-sort]').forEach((ul) => ul.addEventListener('click', (e) => {
    const b = e.target.closest('[data-up],[data-down]'); if (!b || !move(b)) return;
    clearTimeout(wait);
    wait = setTimeout(async () => { const d = new FormData(); $$('li[data-id]', ul).forEach((l) => d.append('ids[]', l.dataset.id)); const r = await call(ul.dataset.sort, d); if (r.error) alert(r.error); }, 350);
  }));

  // Repeating boxes and picture lists
  document.addEventListener('click', (e) => {
    const b = e.target.closest('.rep [data-up], .rep [data-down], .thumbs [data-left], .thumbs [data-right], .rep [data-rm], .thumbs [data-rm], [data-add]'); if (!b) return;
    if (b.hasAttribute('data-add')) {
      const box = b.closest('fieldset'), ul = $('.rep', box);
      ul.insertAdjacentHTML('beforeend', $('template', box).innerHTML.replaceAll('__i__', 'n' + Date.now()));
      if (lively) ul.lastElementChild.animate([{ opacity: 0, transform: 'translateY(14px)' }, { opacity: 1, transform: 'none' }], { duration: 260, easing: 'ease-out' });
      $('input, textarea, select', ul.lastElementChild)?.focus();
    } else if (b.hasAttribute('data-rm')) { const li = b.closest('li'); slide([...li.parentNode.children].filter((x) => x !== li), () => li.remove()); } else move(b);
    dirty = true;
  });

  // Uploading, one picture after another
  const upload = async (url, files, status, extra) => {
    const done = [], bad = [], max = +document.body.dataset.max;
    for (const [i, f] of [...files].entries()) {
      if (f.size > max) { bad.push(T('"{name}" is too large. The limit is {n} MB.', { name: f.name, n: Math.floor(max / 1048576) })); continue; }
      status.textContent = T('Uploading {a} of {b}…', { a: i + 1, b: files.length });
      const d = new FormData(); d.append('file', f); for (const k in extra) d.append(k, extra[k]);
      const r = await call(url, d); r.error ? bad.push(r.error) : done.push(r);
    }
    status.textContent = [done.length ? T('{n} uploaded.', { n: done.length }) : '', ...bad].filter(Boolean).join('\n');
    return { done, bad };
  };
  $$('[data-upload]').forEach((box) => {
    const go = async (files) => { if (!files.length) return; const { bad } = await upload(box.dataset.upload, files, $('.up-status', box), { category: $('select', box)?.value ?? '' }); if (!bad.length) location.reload(); };
    $('input[type=file]', box).addEventListener('change', (e) => go(e.target.files));
    box.addEventListener('dragover', (e) => { e.preventDefault(); box.classList.add('over'); });
    box.addEventListener('dragleave', () => box.classList.remove('over'));
    box.addEventListener('drop', (e) => { e.preventDefault(); box.classList.remove('over'); go(e.dataTransfer.files); });
  });

  // Picture chooser
  const pick = $('.picker');
  if (pick) {
    const tiles = $('.tiles', pick), more = $('[data-more]', pick), ok = $('[data-done]', pick), q = $('#pick-q');
    let use, many, chosen, page;
    const tile = (m) => {
      const b = el('button', { type: 'button' }, el('img', { src: m.thumb, alt: '' }), el('span', { textContent: m.name }));
      b.onclick = () => { if (!many) { use([m]); pick.close(); return; } const on = !chosen.has(m.id); on ? chosen.set(m.id, m) : chosen.delete(m.id); b.setAttribute('aria-pressed', on); };
      return b;
    };
    const load = async (n) => { page = n; const r = await call(`/admin/media/list?page=${n}&q=${encodeURIComponent(q.value)}`); if (n === 1) tiles.replaceChildren(); $('.up-status', pick).textContent = r.error || (n === 1 && !r.items.length ? T('No pictures yet. Upload one.') : ''); if (r.error) return; tiles.append(...r.items.map(tile)); more.hidden = r.page >= r.pages; };
    const open = (m, fn) => { many = m; use = fn; chosen = new Map(); q.value = ''; ok.hidden = !m; pick.showModal(); load(1); };
    more.onclick = () => load(page + 1); $('[data-no]', pick).onclick = () => pick.close(); ok.onclick = () => { use([...chosen.values()]); pick.close(); };
    let t; q.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => load(1), 300); });
    $('input[type=file]', pick).addEventListener('change', async (e) => { const { done, bad } = await upload('/admin/media/upload', e.target.files, $('.up-status', pick), {}); e.target.value = ''; if (done.length && !bad.length) { use(done); pick.close(); } else if (done.length) tiles.prepend(...done.map(tile)); });
    $$('[data-image]').forEach((box) => {
      const input = $('input', box), ph = $('.ph', box), clear = $('[data-clear]', box);
      $('[data-choose]', box).onclick = () => open(false, ([m]) => { input.value = m.id; ph.replaceChildren(el('img', { src: m.thumb, alt: m.name })); clear.hidden = false; dirty = true; });
      clear.onclick = () => { input.value = ''; ph.textContent = T('No picture'); clear.hidden = true; dirty = true; };
    });
    $$('[data-images]').forEach((box) => {
      const btn = (attr, label, text) => { const b = el('button', { type: 'button', textContent: text }); b.setAttribute(attr, ''); b.setAttribute('aria-label', label); return b; };
      $('[data-choose-many]', box).onclick = () => open(true, (list) => { for (const m of list) $('ul', box).append(el('li', {}, el('input', { type: 'hidden', name: box.dataset.images + '[]', value: m.id }), el('img', { src: m.thumb, alt: m.name }), el('span', { className: 'tb' }, btn('data-left', T('Move left'), '‹'), btn('data-rm', T('Remove'), '×'), btn('data-right', T('Move right'), '›')))); dirty = true; });
    });
  }

  // Simple text editor. The server cleans the result again.
  $$('[data-editor]').forEach((ta) => {
    const text = el('div', { className: 'edt-t', contentEditable: 'true', innerHTML: ta.value || '<p><br></p>', dir: ta.dir, lang: ta.lang });
    text.setAttribute('role', 'textbox'); text.setAttribute('aria-multiline', 'true'); text.setAttribute('aria-label', ta.closest('.fld').querySelector('label').textContent);
    const bar = el('div', { className: 'edt-b' }), linkBox = el('div', { className: 'edt-l', hidden: true });
    const sync = () => { ta.value = text.innerHTML; dirty = true; };
    const cmd = (c, v) => { text.focus(); document.execCommand(c, false, v); sync(); };
    let range;
    const input = el('input', { placeholder: '/contact-us or https://...' }); input.setAttribute('aria-label', T('Link address'));
    const put = el('button', { type: 'button', className: 'b', textContent: T('Add link'), onclick: () => { linkBox.hidden = true; text.focus(); const s = getSelection(); s.removeAllRanges(); if (range) s.addRange(range); if (input.value.trim()) cmd('createLink', input.value.trim()); } });
    linkBox.append(input, put); input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); put.click(); } });
    for (const [label, title, fn] of [[T('Text'), T('Normal text'), () => cmd('formatBlock', 'p')], ['H2', T('Big heading'), () => cmd('formatBlock', 'h2')], ['H3', T('Small heading'), () => cmd('formatBlock', 'h3')], ['B', T('Bold'), () => cmd('bold')], ['I', T('Italic'), () => cmd('italic')], [T('• List'), T('List with dots'), () => cmd('insertUnorderedList')], [T('1. List'), T('List with numbers'), () => cmd('insertOrderedList')], [T('Link'), T('Add a link to the selected words'), () => { const s = getSelection(); range = s.rangeCount ? s.getRangeAt(0).cloneRange() : null; linkBox.hidden = !linkBox.hidden; input.value = ''; input.focus(); }], [T('No link'), T('Remove the link'), () => cmd('unlink')], [T('Undo'), T('Undo'), () => cmd('undo')]]) {
      const b = el('button', { type: 'button', textContent: label, title }); b.setAttribute('aria-label', title); b.addEventListener('mousedown', (e) => e.preventDefault()); b.onclick = fn; bar.append(b);
    }
    document.execCommand('defaultParagraphSeparator', false, 'p');
    text.addEventListener('input', sync); text.addEventListener('click', (e) => { if (e.target.closest('a')) e.preventDefault(); });
    ta.hidden = true; ta.after(el('div', { className: 'edt' }, bar, linkBox, text));
  });

  // Letter counters
  $$('[data-count]').forEach((f) => { const s = el('small'); f.after(s); const show = () => { s.textContent = f.value.length > f.dataset.count ? T('{n} letters, best under {max}', { n: f.value.length, max: f.dataset.count }) : T('{n} letters', { n: f.value.length }); }; f.addEventListener('input', show); show(); });

  // Colours: live preview and contrast warning
  const cf = $('[data-colours]');
  if (cf) {
    const ok = (h) => /^#[0-9a-f]{6}$/i.test(h);
    const lum = (h) => [0.2126, 0.7152, 0.0722].reduce((s, w, i) => { const c = parseInt(h.substr(1 + i * 2, 2), 16) / 255; return s + w * (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4); }, 0);
    const con = (a, b) => { const [x, y] = [lum(a), lum(b)].sort((m, n) => n - m); return (x + 0.05) / (y + 0.05); };
    const on = (b) => (con('#FFFFFF', b) >= 4.5 ? '#FFFFFF' : con('#0B1620', b) >= con('#FFFFFF', b) ? '#0B1620' : '#FFFFFF');
    const box = Object.fromEntries($$('[data-c]', cf).map((i) => [i.dataset.c, i]));
    const show = () => {
      const c = Object.fromEntries(Object.entries(box).map(([k, i]) => [k, i.value.trim()])); if (!Object.values(c).every(ok)) return;
      const st = (s, p) => $$(s, cf).forEach((n) => Object.assign(n.style, p));
      st('.pv', { background: c.bg, color: c.text, borderColor: c.border }); st('.pv-h', { background: c.primary, color: on(c.primary) }); st('.pv h3', { color: c.primary }); st('.pv u', { color: c.secondary }); st('.pv-m', { color: c.muted }); st('.pv-a', { background: c.accent, color: on(c.accent) }); st('.pv-w', { background: c.whatsapp, color: on(c.whatsapp) }); st('.pv-s', { background: c['bg-soft'] });
      const say = (k, bad, text) => { box[k].closest('.fld').querySelector('.warn').textContent = bad ? text : ''; };
      const low = (a) => Math.min(con(a, c.bg), con(a, c['bg-soft'])) < 4.5;
      say('primary', low(c.primary), T('Headings will be hard to read on the page background.')); say('text', low(c.text), T('Text will be hard to read. Choose a darker colour.')); say('muted', low(c.muted), T('Small text will be hard to read. Choose a darker colour.'));
      say('secondary', Math.min(con(c.secondary, c.bg), con(c.secondary, c['bg-soft'])) < 3, T('Icons will be hard to see. Links are made darker automatically.'));
    };
    $$('.col', cf).forEach((r) => { const [p, t] = $$('input', r); p.addEventListener('input', () => { t.value = p.value.toUpperCase(); show(); }); t.addEventListener('input', () => { if (ok(t.value)) p.value = t.value; show(); }); });
    show();
  }

  // Quotation: the same sums as app/models/Quote.php
  const qf = $('[data-quote]');
  if (qf) {
    const list = JSON.parse(qf.dataset.quote), units = JSON.parse(qf.dataset.units), sizes = JSON.parse(qf.dataset.sizes), names = $('#q-list'), lang = $('#q-lang');
    const num = (s) => {
      s = s.replace(/[٠-٩]/g, (d) => d.charCodeAt(0) - 1632).replace(/٫/g, '.').replace(/٬/g, ',').replace(/\s/g, '');
      if (/^\d{1,3}(,\d{3})+(\.\d+)?$/.test(s)) s = s.replaceAll(',', '');
      s = s.replaceAll(',', '.'); return /^(\d{1,9}(\.\d*)?|\.\d+)$/.test(s) ? +s : 0;
    };
    const sizeNames = { mm: T('(mm)'), cm: T('(cm)'), m: T('(m)'), in: T('(in)'), ft: T('(ft)') };
    const round = (n, d) => { const f = 10 ** d; return Math.round(+(n * f).toPrecision(15)) / f; }, money = (n) => n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const box = (li, k) => $(`[data-f=${k}]`, li), out = (k, v) => { $(`[data-t=${k}]`, qf).textContent = v; };
    const fillNames = () => { names.replaceChildren(...[...new Set(list.map((r) => r[lang.value]))].map((v) => el('option', { value: v }))); $$('[data-f=name], .q-note textarea, #q-terms', qf).forEach((i) => { i.dir = 'auto'; }); };
    const show = () => {
      const size = $('#q-size').value; let sub = 0;
      $$('.ql', qf).forEach((li, n) => {
        const [dims, one, short] = units[box(li, 'unit').value], f = sizes[size] / one, v = (k) => num(box(li, k).value);
        box(li, 'w').closest('.fld').hidden = dims < 1; box(li, 'h').closest('.fld').hidden = dims < 2;
        $$('[data-size]', li).forEach((i) => { i.textContent = sizeNames[size]; });
        const m = round((dims > 0 ? v('w') * f : 1) * (dims > 1 ? v('h') * f : 1) * v('qty'), 3), a = round(m * round(v('rate'), 2), 2); sub = round(sub + a, 2);
        $('.ql-n', li).textContent = n + 1; $('.ql-a', li).textContent = money(a); $('.ql-m', li).textContent = m && dims ? `= ${m} ${short}` : '';
      });
      const type = $('#q-dt').value, d = round(num($('#q-discount').value), 2), off = type === 'amount' ? Math.min(sub, d) : type === 'percent' ? round(sub * Math.min(100, d) / 100, 2) : 0, tax = round((sub - off) * round(num($('#q-tax_percent').value), 2) / 100, 2);
      $('#q-discount').closest('.fld').hidden = type === 'none';
      out('sub', money(sub)); out('off', (off ? '- ' : '') + money(off)); out('tax', money(tax)); out('total', `${$('#q-currency').value} ${money(round(sub - off + tax, 2))}`.trim());
    };
    qf.addEventListener('input', (e) => {
      if (e.target.dataset.f === 'name') { // a name from the list brings its unit and its rate
        const r = list.find((x) => x.en === e.target.value || x.ar === e.target.value), li = e.target.closest('li');
        if (r?.unit) { box(li, 'unit').value = r.unit; if (r.rate !== '') box(li, 'rate').value = r.rate; }
      }
      show();
    });
    lang.addEventListener('change', () => { const from = lang.value === 'ar' ? 'en' : 'ar'; $$('[data-f=name]', qf).forEach((i) => { const r = list.find((x) => x[from] === i.value); if (r) i.value = r[lang.value]; }); fillNames(); });
    qf.addEventListener('click', (e) => { if (e.target.closest('[data-add], [data-rm]')) setTimeout(() => { fillNames(); show(); }); });
    fillNames(); show();
  }

  // Sending the PDF. A phone can hand the file itself to WhatsApp.
  const sh = $('[data-share]');
  if (sh && navigator.canShare) (async () => {
    try {
      const f = new File([await (await fetch(sh.dataset.share)).blob()], sh.dataset.name, { type: 'application/pdf' });
      if (!navigator.canShare({ files: [f] })) return;
      sh.hidden = false; sh.onclick = () => navigator.share({ files: [f] }).catch(() => {});
    } catch { /* the download button is always there */ }
  })();
  $$('[data-copy]').forEach((b) => { b.onclick = async () => { const i = $(b.dataset.copy); i.select(); try { await navigator.clipboard.writeText(i.value); } catch { document.execCommand('copy'); } b.textContent = T('Copied'); }; });

  // The map of visitors. The browser knows the names of all countries in both languages.
  const live = $('#live');
  if (live) {
    const names = new Intl.DisplayNames([document.documentElement.lang], { type: 'region' });
    const name = (box) => $$('[data-country]', box).forEach((n) => { try { n.textContent = names.of(n.dataset.country); } catch { /* the code stays */ } });
    const stats = $('.vs'), more = $('.vs-more'); name(live); name(stats);
    more.addEventListener('toggle', async () => { if (!more.open) return; const r = await call(more.dataset.url), box = $('div', more); if (r.list) { box.innerHTML = r.list; name(box); } else box.textContent = r.error; });
    if (live.dataset.url) {
      let last = '', lastStats = '', failed = 0;
      const timer = setInterval(async () => {
        if (document.hidden) return;
        const r = await call(live.dataset.url);
        if (!r.html) { if (++failed > 2) clearInterval(timer); return; }
        failed = 0; if (r.html !== last && !live.contains(document.activeElement)) { live.innerHTML = last = r.html; name(live); }
        if (r.stats !== lastStats) { stats.innerHTML = lastStats = r.stats; name(stats); }
      }, 20000);
    }
  }
}
