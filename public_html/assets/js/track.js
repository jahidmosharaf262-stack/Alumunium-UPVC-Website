'use strict';
// Sends the events that are switched on in Admin > Tags & tracking. Loaded only while a tool is on.
{
  const cfg = JSON.parse(document.getElementById('track').textContent);
  const send = (key, data = {}, id = '') => {
    const names = cfg.events[key]; if (!names) return;
    const [name, meta, tiktok] = names;
    const about = data.service || data.project || (meta === 'Contact' ? key : '');
    // Page views are counted by their own code in the head.
    if (cfg.gtm) { window.dataLayer = window.dataLayer || []; dataLayer.push({ event: name, ...data, ...(id && { event_id: id }) }); }
    if (cfg.ga) gtag('event', name, data);
    if (cfg.pixel) fbq('track', meta, { ...(about && { content_name: about }), ...(data.search_term && { search_string: data.search_term }) }, id ? { eventID: id } : {});
    if (cfg.tiktok) ttq.track(tiktok, { ...(about && { content_name: about }), ...(data.search_term && { search_string: data.search_term }) }, id ? { event_id: id } : {});
    if (cfg.clarity) clarity('event', name);
  };
  for (const [key, data, id] of cfg.now) send(key, data, id);

  document.addEventListener('click', (e) => {
    const a = e.target.closest?.('a[href]'); if (!a) return;
    if ('work' in a.dataset) { send('gallery', a.dataset.work ? { project: a.dataset.work } : {}); return; }
    const url = a.getAttribute('href');
    const key = a.dataset.event || (url.startsWith('tel:') ? 'call' : url.startsWith('mailto:') ? 'email' : /^https:\/\/(wa\.me|api\.whatsapp\.com)\//.test(url) ? 'whatsapp' : '');
    if (!key || !cfg.events[key]) return;
    const id = Array.from(crypto.getRandomValues(new Uint8Array(12)), (b) => b.toString(16).padStart(2, '0')).join('');
    send(key, { page: location.pathname }, id);
    if (cfg.server) { const d = new FormData(); d.append('event', key); d.append('id', id); d.append('page', location.pathname); navigator.sendBeacon('/track', d); }
  }, true);
}
