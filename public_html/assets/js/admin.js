'use strict';
{
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const token = document.body.dataset.token;
  const call = async (url, body) => {
    let r;
    try { r = await fetch(url, body ? { method: 'POST', body, headers: { 'X-CSRF-Token': token, Accept: 'application/json' } } : { headers: { Accept: 'application/json' } }); } catch { return { error: 'No connection to the server. Please try again.' }; }
    try { return await r.json(); } catch { return { error: 'The server could not finish this. Please try a smaller file.' }; }
  };
  const el = (tag, props = {}, ...kids) => { const n = Object.assign(document.createElement(tag), props); n.append(...kids); return n; };

  $('.burger')?.addEventListener('click', (e) => e.currentTarget.setAttribute('aria-expanded', $('.side').classList.toggle('open')));

  // Unsaved changes
  let dirty = false;
  $$('form[data-dirty]').forEach((f) => { f.addEventListener('input', () => { dirty = true; }); f.addEventListener('submit', (e) => { if (!e.submitter?.formTarget) dirty = false; }); });
  addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });

  // "Are you sure?"
  const ask = $('.ask');
  $$('form[data-confirm]').forEach((f) => f.addEventListener('submit', (e) => {
    if (f.dataset.ok) return;
    e.preventDefault();
    $('p', ask).textContent = f.dataset.confirm; $('[data-yes]', ask).textContent = f.dataset.yesText || 'Yes, delete';
    $('[data-yes]', ask).onclick = () => { f.dataset.ok = '1'; ask.close(); f.requestSubmit(); };
    $('[data-no]', ask).onclick = () => ask.close();
    ask.showModal(); $('[data-no]', ask).focus();
  }));

  // Order of lists
  const move = (b) => {
    const li = b.closest('li'), up = b.hasAttribute('data-up') || b.hasAttribute('data-left');
    const o = up ? li.previousElementSibling : li.nextElementSibling; if (!o) return false;
    up ? o.before(li) : o.after(li); b.focus(); return true;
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
      $('input, textarea, select', ul.lastElementChild)?.focus();
    } else if (b.hasAttribute('data-rm')) b.closest('li').remove(); else move(b);
    dirty = true;
  });

  // Uploading, one picture after another
  const upload = async (url, files, status, extra) => {
    const done = [], bad = [], max = +document.body.dataset.max;
    for (const [i, f] of [...files].entries()) {
      if (f.size > max) { bad.push(`"${f.name}" is too large. The limit is ${Math.floor(max / 1048576)} MB.`); continue; }
      status.textContent = `Uploading ${i + 1} of ${files.length}…`;
      const d = new FormData(); d.append('file', f); for (const k in extra) d.append(k, extra[k]);
      const r = await call(url, d); r.error ? bad.push(r.error) : done.push(r);
    }
    status.textContent = [done.length ? `${done.length} uploaded.` : '', ...bad].filter(Boolean).join('\n');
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
    const load = async (n) => { page = n; const r = await call(`/admin/media/list?page=${n}&q=${encodeURIComponent(q.value)}`); if (n === 1) tiles.replaceChildren(); $('.up-status', pick).textContent = r.error || (n === 1 && !r.items.length ? 'No pictures yet. Upload one.' : ''); if (r.error) return; tiles.append(...r.items.map(tile)); more.hidden = r.page >= r.pages; };
    const open = (m, fn) => { many = m; use = fn; chosen = new Map(); q.value = ''; ok.hidden = !m; pick.showModal(); load(1); };
    more.onclick = () => load(page + 1); $('[data-no]', pick).onclick = () => pick.close(); ok.onclick = () => { use([...chosen.values()]); pick.close(); };
    let t; q.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => load(1), 300); });
    $('input[type=file]', pick).addEventListener('change', async (e) => { const { done, bad } = await upload('/admin/media/upload', e.target.files, $('.up-status', pick), {}); e.target.value = ''; if (done.length && !bad.length) { use(done); pick.close(); } else if (done.length) tiles.prepend(...done.map(tile)); });
    $$('[data-image]').forEach((box) => {
      const input = $('input', box), ph = $('.ph', box), clear = $('[data-clear]', box);
      $('[data-choose]', box).onclick = () => open(false, ([m]) => { input.value = m.id; ph.replaceChildren(el('img', { src: m.thumb, alt: m.name })); clear.hidden = false; dirty = true; });
      clear.onclick = () => { input.value = ''; ph.textContent = 'No picture'; clear.hidden = true; dirty = true; };
    });
    $$('[data-images]').forEach((box) => {
      const btn = (attr, label, text) => { const b = el('button', { type: 'button', textContent: text }); b.setAttribute(attr, ''); b.setAttribute('aria-label', label); return b; };
      $('[data-choose-many]', box).onclick = () => open(true, (list) => { for (const m of list) $('ul', box).append(el('li', {}, el('input', { type: 'hidden', name: box.dataset.images + '[]', value: m.id }), el('img', { src: m.thumb, alt: m.name }), el('span', { className: 'tb' }, btn('data-left', 'Move left', '‹'), btn('data-rm', 'Remove', '×'), btn('data-right', 'Move right', '›')))); dirty = true; });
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
    const input = el('input', { placeholder: '/contact-us or https://...' }); input.setAttribute('aria-label', 'Link address');
    const put = el('button', { type: 'button', className: 'b', textContent: 'Add link', onclick: () => { linkBox.hidden = true; text.focus(); const s = getSelection(); s.removeAllRanges(); if (range) s.addRange(range); if (input.value.trim()) cmd('createLink', input.value.trim()); } });
    linkBox.append(input, put); input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); put.click(); } });
    for (const [label, title, fn] of [['Text', 'Normal text', () => cmd('formatBlock', 'p')], ['H2', 'Big heading', () => cmd('formatBlock', 'h2')], ['H3', 'Small heading', () => cmd('formatBlock', 'h3')], ['B', 'Bold', () => cmd('bold')], ['I', 'Italic', () => cmd('italic')], ['• List', 'List with dots', () => cmd('insertUnorderedList')], ['1. List', 'List with numbers', () => cmd('insertOrderedList')], ['Link', 'Add a link to the selected words', () => { const s = getSelection(); range = s.rangeCount ? s.getRangeAt(0).cloneRange() : null; linkBox.hidden = !linkBox.hidden; input.value = ''; input.focus(); }], ['No link', 'Remove the link', () => cmd('unlink')], ['Undo', 'Undo', () => cmd('undo')]]) {
      const b = el('button', { type: 'button', textContent: label, title }); b.setAttribute('aria-label', title); b.addEventListener('mousedown', (e) => e.preventDefault()); b.onclick = fn; bar.append(b);
    }
    document.execCommand('defaultParagraphSeparator', false, 'p');
    text.addEventListener('input', sync); text.addEventListener('click', (e) => { if (e.target.closest('a')) e.preventDefault(); });
    ta.hidden = true; ta.after(el('div', { className: 'edt' }, bar, linkBox, text));
  });

  // Letter counters
  $$('[data-count]').forEach((f) => { const s = el('small'); f.after(s); const show = () => { s.textContent = `${f.value.length} letters${f.value.length > f.dataset.count ? `, best under ${f.dataset.count}` : ''}`; }; f.addEventListener('input', show); show(); });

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
      say('primary', low(c.primary), 'Headings will be hard to read on the page background.'); say('text', low(c.text), 'Text will be hard to read. Choose a darker colour.'); say('muted', low(c.muted), 'Small text will be hard to read. Choose a darker colour.');
      say('secondary', Math.min(con(c.secondary, c.bg), con(c.secondary, c['bg-soft'])) < 3, 'Icons will be hard to see. Links are made darker automatically.');
    };
    $$('.col', cf).forEach((r) => { const [p, t] = $$('input', r); p.addEventListener('input', () => { t.value = p.value.toUpperCase(); show(); }); t.addEventListener('input', () => { if (ok(t.value)) p.value = t.value; show(); }); });
    show();
  }
}
