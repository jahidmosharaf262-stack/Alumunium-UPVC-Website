'use strict';
{
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  // Arabic pages bring their texts along and run from right to left
  const rtl = document.documentElement.dir === 'rtl', texts = JSON.parse($('#texts')?.textContent || '{}');
  const t = (s, v = {}) => (texts[s] ?? s).replace(/\{(\w+)\}/g, (m, k) => v[k] ?? m);

  // Menu
  const nav = $('#nav'), burger = $('.burger'), sub = $('.sub-btn');
  const openNav = (on) => { if (on) nav.style.setProperty('--nav-top', `${Math.round($('.top').getBoundingClientRect().bottom)}px`); nav.classList.toggle('open', on); burger.setAttribute('aria-expanded', on); document.body.style.overflow = on ? 'hidden' : ''; };
  const openSub = (on) => sub?.setAttribute('aria-expanded', on);
  burger?.addEventListener('click', () => openNav(!nav.classList.contains('open')));
  sub?.addEventListener('click', () => openSub(sub.getAttribute('aria-expanded') !== 'true'));
  document.addEventListener('click', (e) => { if (sub && !e.target.closest('.has-sub') && !nav.classList.contains('open')) openSub(false); });
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (sub?.getAttribute('aria-expanded') === 'true') { openSub(false); sub.focus(); } else if (nav?.classList.contains('open')) { openNav(false); burger.focus(); }
  });
  $('.has-sub')?.addEventListener('focusout', (e) => { if (e.relatedTarget && !e.currentTarget.contains(e.relatedTarget) && !nav.classList.contains('open')) openSub(false); });
  matchMedia('(min-width: 961px)').addEventListener('change', () => { openNav(false); openSub(false); });

  // Search box in the header. Without JavaScript the icon opens the search page.
  const find = $('#find'), findB = $('.find-btn');
  if (find) {
    const openFind = (on) => { if (on) { openNav(false); openSub(false); } find.hidden = !on; findB.setAttribute('aria-expanded', on); if (on) $('input', find).focus(); };
    findB.setAttribute('role', 'button'); findB.setAttribute('aria-expanded', 'false');
    findB.addEventListener('click', (e) => { e.preventDefault(); openFind(find.hidden); });
    findB.addEventListener('keydown', (e) => { if (e.key === ' ') { e.preventDefault(); openFind(find.hidden); } });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !find.hidden) { openFind(false); findB.focus(); } });
    document.addEventListener('click', (e) => { if (!find.hidden && !e.target.closest('.find, .find-btn')) openFind(false); });
  }

  // Back to top
  const up = $('.to-top');
  if (up) {
    const state = () => { up.hidden = scrollY < 500; };
    addEventListener('scroll', state, { passive: true }); state();
    up.addEventListener('click', () => { scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); $('.logo').focus({ preventScroll: true }); });
  }

  // Hero slider: moves on by itself, waits while someone is on the text or a button, swipe on phones
  for (const box of $$('[data-slider]')) {
    const slides = $$('.slide', box);
    let at = 0, timer, x = null;
    const show = (n) => {
      at = (n + slides.length) % slides.length;
      slides.forEach((s, i) => { s.classList.toggle('on', i === at); s.inert = i !== at; });
    };
    const run = () => { clearInterval(timer); timer = setInterval(() => { if (!document.hidden && !box.matches(':focus-within') && !$('.slide.on .slide-text:hover', box)) show(at + 1); }, 5000); };
    box.addEventListener('pointerdown', (e) => { x = e.pointerType === 'touch' ? e.clientX : null; });
    box.addEventListener('pointerup', (e) => { if (x !== null && Math.abs(e.clientX - x) > 60) { show(at + ((e.clientX < x) !== rtl ? 1 : -1)); run(); } x = null; });
    run();
  }

  // Rows of cards that move sideways. With data-auto a row goes round without an end and moves on by itself.
  for (const box of $$('[data-row]')) {
    const row = $('.row', box), back = $('[data-back]', box), more = $('[data-more]', box);
    const auto = 'auto' in box.dataset, calm = matchMedia('(prefers-reduced-motion: reduce)');
    // From right to left the browser counts the way below zero. Here it is always counted from the start of the row.
    const way = rtl ? -1 : 1, at = () => row.scrollLeft * way, put = (x) => { row.scrollLeft = x * way; };
    const step = (n) => {
      const w = row.children[1] ? Math.abs(row.children[1].offsetLeft - row.children[0].offsetLeft) : row.clientWidth, x = at();
      // At an end, the card from the other end is moved over first, so there is always a next one.
      if (auto && n > 0 && x + w > row.scrollWidth - row.clientWidth + 4) { row.append(row.firstElementChild); put(x - w); }
      if (auto && n < 0 && x < w - 4) { row.prepend(row.lastElementChild); put(x + w); }
      row.scrollBy({ left: n * w * way, behavior: calm.matches ? 'auto' : 'smooth' });
    };
    const state = () => {
      const max = row.scrollWidth - row.clientWidth;
      box.classList.toggle('still', max < 4);
      if (!auto) { back.disabled = at() < 4; more.disabled = at() > max - 4; }
    };
    if (auto) {
      // Waits while a card is pointed at, touched or reached with the keyboard, and while the row is off the screen.
      let timer, seen = false, held = false;
      const wait = () => { clearTimeout(timer); timer = setTimeout(() => { if (seen && !held && !document.hidden && !calm.matches && !box.matches('.still') && !row.matches(':focus-visible, :has(:focus-visible)') && !(matchMedia('(hover: hover)').matches && row.matches(':hover'))) step(1); wait(); }, 3000); };
      new IntersectionObserver(([e]) => { seen = e.isIntersecting; wait(); }, { threshold: .4 }).observe(row);
      row.addEventListener('scroll', wait, { passive: true });
      row.addEventListener('touchstart', () => { held = true; }, { passive: true });
      for (const t of ['touchend', 'touchcancel']) row.addEventListener(t, () => { held = false; wait(); });
    }
    back.addEventListener('click', () => step(-1)); more.addEventListener('click', () => step(1));
    row.addEventListener('scroll', state, { passive: true });
    new ResizeObserver(state).observe(row);
  }

  // Forms: the server checks everything again
  const problem = (f) => {
    // Phones with an Arabic keyboard can type the digits as ٠١٢٣ or ۰۱۲۳
    const v = f.value.trim().replace(/[٠-٩۰-۹]/g, (c) => c.charCodeAt(0) & 15);
    if (f.required && !v) return { name: 'Please enter your name.', phone: 'Please enter your contact number.', location: 'Please enter the location of the work.' }[f.name] || 'Please fill in this box.';
    // A date or time that is only half filled in arrives as empty
    if (f.validity.badInput) return f.name === 'time' ? 'Please choose a correct time.' : 'Please choose a date.';
    if (f.name === 'name' && v.length < 2) return 'Please enter your name.';
    if (f.name === 'phone') { const d = v.replace(/\D/g, '').length; if (d < 7 || d > 15 || /[^\d\s+().-]/.test(v)) return 'Please enter a correct contact number, for example 7052 0350.'; }
    if (f.name === 'date' && v && f.min && v < f.min) return 'This date has passed. Please choose today or a later day.';
    if (f.name === 'date' && f.max && v > f.max) return 'Please choose a date within the next 12 months.';
    if (f.name === 'time' && v) { const [day, now] = new Date().toLocaleString('sv-SE', { timeZone: 'Asia/Qatar' }).split(' '); if (f.form.elements.date?.value === day && v <= now.slice(0, 5)) return 'This time has passed. Please choose a later time.'; }
    return '';
  };
  const check = (f) => {
    const m = t(problem(f)), box = f.closest('.field');
    box.classList.toggle('bad', !!m); $('.err', box).textContent = m;
    m ? f.setAttribute('aria-invalid', 'true') : f.removeAttribute('aria-invalid');
    return !m;
  };
  for (const form of $$('form.form')) {
    const fields = $$('.field input, .field select, .field textarea', form);
    fields.forEach((f) => f.addEventListener(f.tagName === 'SELECT' ? 'change' : 'input', () => { if (f.closest('.bad')) check(f); const time = form.elements.time; if (f.name === 'date' && time?.closest('.bad')) check(time); }));
    form.addEventListener('submit', (e) => {
      const wrong = fields.filter((f) => !check(f));
      $('.form-err', form).textContent = wrong.length ? t('Please check the boxes marked in red.') : '';
      if (wrong.length) { e.preventDefault(); wrong[0].focus(); return; }
      const b = $('button[type=submit]', form); setTimeout(() => { b.disabled = true; b.textContent = t('Sending…'); });
    });
    if ($('.bad', form)) $('.bad input, .bad select, .bad textarea', form).focus();
  }
  addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });

  // Gallery filter
  const filters = $$('[data-filter]');
  filters.forEach((b) => b.addEventListener('click', () => {
    filters.forEach((x) => x.setAttribute('aria-pressed', x === b));
    let n = 0;
    $$('.grid [data-cat]').forEach((li) => { li.hidden = b.dataset.filter !== '' && li.dataset.cat !== b.dataset.filter; if (!li.hidden && li.querySelector('a')) n++; });
    $('[data-filter-status]').textContent = t(n === 1 ? '{type}: 1 photo' : '{type}: {n} photos', { type: b.textContent, n });
  }));

  // Lightbox
  if ($('[data-lightbox] a')) {
    const d = document.createElement('dialog');
    d.className = 'lightbox'; d.setAttribute('aria-label', t('Photo'));
    const svg = (p) => `<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="${p}"/></svg>`;
    d.innerHTML = `<img alt=""><p aria-live="polite"></p><button type="button" class="lb-p" aria-label="${t('Previous photo')}">${svg('M15 5l-7 7 7 7')}</button><button type="button" class="lb-n" aria-label="${t('Next photo')}">${svg('M9 5l7 7-7 7')}</button><button type="button" class="lb-x" aria-label="${t('Close')}">${svg('M6 6l12 12M18 6L6 18')}</button>`;
    document.body.append(d);
    let list = [], at = 0;
    const show = (n) => { at = (n + list.length) % list.length; const a = list[at]; $('img', d).src = a.href; $('img', d).alt = $('img', a).alt; $('p', d).textContent = [a.dataset.caption, t('{a} of {b}', { a: at + 1, b: list.length })].filter(Boolean).join(rtl ? '، ' : ', '); };
    $$('[data-lightbox]').forEach((ul) => ul.addEventListener('click', (e) => {
      const a = e.target.closest('a'); if (!a) return;
      e.preventDefault(); list = $$('li:not([hidden]) a', ul); show(list.indexOf(a)); d.showModal();
    }));
    $('.lb-p', d).onclick = () => show(at - 1); $('.lb-n', d).onclick = () => show(at + 1); $('.lb-x', d).onclick = () => d.close();
    d.addEventListener('click', (e) => { if (e.target === d) d.close(); });
    d.addEventListener('keydown', (e) => { if (e.key === 'ArrowLeft') show(at - (rtl ? -1 : 1)); if (e.key === 'ArrowRight') show(at + (rtl ? -1 : 1)); });
    d.addEventListener('close', () => list[at]?.focus());
  }

  // Tells the website that somebody is here, for the map in the admin panel. The number is random and new every day.
  if (!$('.preview-bar')) {
    const day = new Date().toDateString(); let id;
    try { const [d, x] = (localStorage.getItem('visit') || '').split('|'); if (d === day) id = x; } catch { /* storage is off */ }
    id ||= Array.from(crypto.getRandomValues(new Uint8Array(8)), (b) => b.toString(16).padStart(2, '0')).join('');
    try { localStorage.setItem('visit', `${day}|${id}`); } catch { /* storage is off */ }
    // Where the visitor came from: the name in the link of an ad, or only the name of the other website
    const q = new URLSearchParams(location.search); let from = q.get('utm_source') || ['fbclid', 'ttclid', 'gclid'].find((k) => q.has(k)) || '', open = '1';
    try { from ||= new URL(document.referrer).hostname; } catch { /* came directly */ }
    const here = () => {
      if (document.hidden) return;
      const d = new FormData(); Object.entries({ id, from, open, zone: Intl.DateTimeFormat().resolvedOptions().timeZone || '', page: location.pathname, touch: navigator.maxTouchPoints > 1 ? '1' : '' }).forEach(([k, v]) => d.append(k, v));
      if (navigator.sendBeacon('/visit', d)) open = '';
    };
    here(); setInterval(here, 45000); document.addEventListener('visibilitychange', here);
  }
}
