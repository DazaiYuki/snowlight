/* One approximate reading per browser and article per UTC day, after visible dwell. */
(() => {
  'use strict';
  const cfg = window.snowlightReader;
  if (!cfg || !Number.isInteger(Number(cfg.post)) || Number(cfg.post) < 1 || !window.crypto || !crypto.getRandomValues || navigator.webdriver || !window.fetch) return;
  let endpoint;
  try { endpoint = new URL(cfg.url, location.href); if (endpoint.origin !== location.origin) return; } catch (_) { return; }
  let timer = 0, started = 0, elapsed = 0, done = false;
  const threshold = 12000;
  const submit = async () => {
    if (done || document.visibilityState !== 'visible') return;
    done = true;
    try {
      const day = Math.floor(Date.now() / 86400000);
      const key = 'snowlight.reader.day';
      let state = JSON.parse(localStorage.getItem(key) || '{}');
      if (state.day !== day || typeof state.reader !== 'string' || !/^[a-f0-9]{32}$/.test(state.reader)) {
        state = { day, reader: Array.from(crypto.getRandomValues(new Uint8Array(16)), n => n.toString(16).padStart(2, '0')).join(''), posts: [] };
        localStorage.setItem(key, JSON.stringify(state));
        // Re-read after writing; other tabs may also have generated today's key.
        state = JSON.parse(localStorage.getItem(key));
      }
      if (!Array.isArray(state.posts)) state.posts = [];
      const id = Number(cfg.post);
      if (state.posts.includes(id)) return;
      const response = await fetch(endpoint.href, { method: 'POST', credentials: 'same-origin', cache: 'no-store', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({post: id, reader: state.reader}) });
      if (!response.ok) return;
      const latest = JSON.parse(localStorage.getItem(key) || '{}');
      if (latest.day === day && latest.reader === state.reader) {
        latest.posts = [...new Set([...(Array.isArray(latest.posts) ? latest.posts : []), id])].slice(-500);
        localStorage.setItem(key, JSON.stringify(latest));
      }
    } catch (_) { /* Storage disabled or failed request: deliberately don't count. */ }
  };
  const resume = () => {
    if (done || started || document.visibilityState !== 'visible') return;
    started = performance.now();
    timer = window.setTimeout(() => { elapsed += performance.now() - started; started = 0; if (elapsed >= threshold - 50) submit(); else resume(); }, Math.max(0, threshold - elapsed));
  };
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') resume();
    else if (started) { window.clearTimeout(timer); elapsed += performance.now() - started; started = 0; }
  });
  window.addEventListener('pagehide', () => { if (started) { clearTimeout(timer); elapsed += performance.now() - started; started = 0; } });
  window.addEventListener('pageshow', resume);
  resume();
})();
