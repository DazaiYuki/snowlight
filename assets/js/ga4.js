/* Optional external analytics: never load the Google tag before visitor opt-in. */
(() => {
  'use strict';
  const cfg = window.snowlightGA4;
  const control = document.querySelector('[data-snowlight-ga4-consent]');
  if (!cfg || !control || !/^G-[A-Z0-9]{4,20}$/.test(cfg.id) || navigator.globalPrivacyControl || navigator.doNotTrack === '1' || window.gtag || document.querySelector('script[src*="googletagmanager.com/gtag/js"]')) return;
  // Skip URLs with arbitrary query data; allow only native WP routing parameters.
  if (location.hash.includes('=')) return;
  const query = new URLSearchParams(location.search);
  for (const [key, value] of query) if (!/^(p|page_id|paged|cat|author|m)$/.test(key) || !/^\d+$/.test(value)) return;
  const storageKey = 'snowlight.ga4.consent.' + cfg.id;
  const disabled = 'ga-disable-' + cfg.id;
  let active = false, loaded = false;
  try { active = localStorage.getItem(storageKey) === 'yes'; } catch (_) { return; }
  const reflect = () => {
    control.textContent = active ? cfg.revoke : cfg.allow;
    control.setAttribute('aria-pressed', String(active));
  };
  const load = () => {
    window[disabled] = false;
    if (loaded) { window.gtag('consent', 'update', {analytics_storage: 'granted'}); return; }
    loaded = true;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { window.dataLayer.push(arguments); };
    window.gtag('consent', 'default', {analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied'});
    window.gtag('js', new Date());
    const page = new URL(location.href); page.hash = '';
    window.gtag('config', cfg.id, {page_location: page.href, page_referrer: '', allow_google_signals: false, allow_ad_personalization_signals: false});
    const script = document.createElement('script');
    script.async = true;
    script.referrerPolicy = 'no-referrer';
    script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.id);
    document.head.appendChild(script);
  };
  const revoke = () => {
    window[disabled] = true;
    active = false;
    if (loaded) {
      try { window.gtag('consent', 'update', {analytics_storage: 'denied'}); } catch (_) {}
    }
    reflect();
  };
  // A consent withdrawal must reach already-open same-origin tabs. Recheck
  // after a frozen/BFCache page returns, in case its storage event was delayed.
  // Do not start analytics in a background tab merely because another grants.
  const checkWithdrawal = () => {
    if (!active) return;
    try { if (localStorage.getItem(storageKey) === 'yes') return; } catch (_) {}
    revoke();
  };
  window.addEventListener('storage', event => {
    if (event.key === storageKey || event.key === null) checkWithdrawal();
  });
  window.addEventListener('pageshow', checkWithdrawal);
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') checkWithdrawal();
  });
  control.hidden = false;
  reflect();
  if (active) load();
  control.addEventListener('click', () => {
    try {
      if (active) {
        window[disabled] = true;
        localStorage.removeItem(storageKey);
        revoke();
      } else {
        localStorage.setItem(storageKey, 'yes');
        active = true;
        load();
        reflect();
      }
    } catch (_) { revoke(); }
  });
})();
