(() => {
  'use strict';
  const i18n = (typeof window !== 'undefined' && window.snowlightReadingI18n && typeof window.snowlightReadingI18n === 'object')
    ? window.snowlightReadingI18n
    : {};
  const t = (key, fallback) => (typeof i18n[key] === 'string' && i18n[key]) ? i18n[key] : fallback;
  const root = document.documentElement;
  const tools = document.querySelector('.sl-tools');
  const header = document.querySelector('.site-header');
  const narrow = matchMedia('(max-width: 959px)');
  if (tools) {
    const button = tools.querySelector('button');
    const panel = tools.querySelector('fieldset');
    const key = 'snowlight.scheme';
    function apply(value) {
      const scheme = ['light', 'dark'].includes(value) ? value : 'auto';
      if (scheme === 'auto') delete root.dataset.slScheme;
      else root.dataset.slScheme = scheme;
      panel.querySelector('[value="' + scheme + '"]').checked = true;
    }
    const accountThemeSlot = header?.classList.contains('site-header--reference-home')
      ? header.querySelector('.sl-ref-account__theme')
      : null;
    function toggle(open, restore = false) {
      if (accountThemeSlot) {
        button.hidden = true;
        button.removeAttribute('aria-expanded');
        panel.hidden = false;
        return;
      }
      button.setAttribute('aria-expanded', String(open));
      panel.hidden = !open;
      if (open) panel.querySelector(':checked').focus({preventScroll:true});
      else if (restore) button.focus({preventScroll:true});
    }
    // Keep the control clear of body text on narrow screens.
    const brand = header?.querySelector('.site-brand');
    function place() {
      if (accountThemeSlot) {
        tools.classList.add('sl-tools--embedded');
        if (tools.parentElement !== accountThemeSlot) accountThemeSlot.append(tools);
        toggle(true);
        return;
      }
      if (!brand) return;
      const focused = tools.contains(document.activeElement);
      toggle(false);
      if (narrow.matches) brand.after(tools);
      else document.body.append(tools);
      if (focused) button.focus({preventScroll:true});
    }
    place();
    narrow.addEventListener('change', place);
    apply(root.dataset.slScheme);
    tools.hidden = false;
    button.addEventListener('click', () => {
      if (!accountThemeSlot) toggle(panel.hidden);
    });
    panel.addEventListener('change', event => {
      const value = event.target.value;
      apply(value);
      try {
        if (value === 'auto') localStorage.removeItem(key);
        else localStorage.setItem(key, value);
      } catch { /* The in-page choice still works without storage. */ }
    });
    window.addEventListener('storage', e => {
      if (e.key === key || e.key === null) apply(e.newValue);
    });
    window.addEventListener('pageshow', () => {
      try { apply(localStorage.getItem(key)); } catch { apply(root.dataset.slScheme); }
    });
    for (const type of ['pointerdown', 'focusin']) {
      document.addEventListener(type, e => {
        if (!accountThemeSlot && !panel.hidden && !tools.contains(e.target)) toggle(false);
      });
    }
    tools.addEventListener('keydown', e => {
      if (!accountThemeSlot && e.key === 'Escape' && !panel.hidden) {
        e.preventDefault();
        toggle(false, true);
      }
    });
  }
  if (!header) return;
  let anchor = window.scrollY;
  let pending = false;
  function reveal() {
    if (header.classList.contains('sl-away')) header.classList.remove('sl-away');
    anchor = window.scrollY;
  }
  function update() {
    pending = false;
    const y = Math.max(0, window.scrollY);
    const raised = y > 12;
    if (header.classList.contains('sl-raised') !== raised) {
      header.classList.toggle('sl-raised', raised);
    }
    if (!narrow.matches || y < 96 || header.querySelector(':focus-visible') ||
        (header.dataset.slReadingFocusHandoff === '1' && document.activeElement === header.querySelector('.site-nav-checkbox')) ||
        header.querySelector('input[type=checkbox]:checked, details[open], [aria-expanded="true"]')) {
      reveal();
    } else if (Math.abs(y - anchor) >= 12) {
      const away = y > anchor;
      if (header.classList.contains('sl-away') !== away) {
        header.classList.toggle('sl-away', away);
      }
      anchor = y;
    }
  }
  function queue() {
    if (!pending) {
      pending = true;
      requestAnimationFrame(update);
    }
  }
  const navToggle = header.querySelector('.site-nav-checkbox');
  const siteNav = header.querySelector('.site-nav');
  const isRefHome = header.classList.contains('site-header--reference-home');
  const accountDetails = isRefHome ? header.querySelector('.sl-ref-account') : null;
  if (accountDetails) accountDetails.querySelectorAll('.sl-ref-account__avatar img,.sl-ref-account__badge img').forEach((photo) => {
    const onError = () => { photo.hidden = true; };
    photo.addEventListener('error', onError, { once: true });
    if (photo.complete && !photo.naturalWidth) onError();
  });
  // Keep native avatar failures decorative and let their local fallback or name remain.
  const authorAvatarSelector = 'img.entry-author__avatar,img.entry-author-panel__photo,img.post-card__author-avatar,img.author-profile__avatar-img,img.sl-comment-avatar,img.sl-comment-avatar__img';
  const hideFailedAuthorAvatar = (photo) => { if (photo && photo.matches && photo.matches(authorAvatarSelector)) photo.hidden = true; };
  document.addEventListener('error', (event) => hideFailedAuthorAvatar(event.target), true);
  document.querySelectorAll(authorAvatarSelector).forEach((photo) => { if (photo.complete && !photo.naturalWidth) hideFailedAuthorAvatar(photo); });

  const accountSummary = accountDetails ? accountDetails.querySelector(':scope > summary') : null;
  const desktopMenu = matchMedia('(min-width: 960px)');
  const coarseDesktop = matchMedia('(min-width: 960px) and (pointer: coarse)');
  const menuEntries = [];
  const pendingSync = new Set();
  let syncFrame = 0;
  let submenuIndex = 0;
  for (const item of header.querySelectorAll('.site-menu > li.menu-item-has-children')) {
    const link = item.querySelector(':scope > a');
    const submenu = item.querySelector(':scope > .sub-menu');
    if (!link || !submenu) continue;
    if (!submenu.id) {
      let candidate;
      do {
        submenuIndex += 1;
        candidate = 'sl-submenu-' + submenuIndex;
      } while (document.getElementById(candidate));
      submenu.id = candidate;
    }
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'sl-submenu-toggle';
    const linkText = (link.textContent || '').trim();
    toggle.setAttribute('aria-label', linkText ? t('submenuLabel', '%s 子菜单').replace('%s', () => linkText) : t('submenuGeneric', '子菜单'));
    toggle.setAttribute('aria-controls', submenu.id);
    toggle.setAttribute('aria-expanded', 'false');
    toggle.hidden = !desktopMenu.matches;
    link.after(toggle);
    menuEntries.push({item, link, submenu, toggle});
  }
  function isSubmenuVisible(entry, settled) {
    const {item, submenu} = entry;
    if (item.classList.contains('sl-submenu-dismissed')) return false;
    if (item.classList.contains('sl-submenu-open')) return true;
    if (!coarseDesktop.matches && (item.matches(':hover') || item.matches(':focus-within'))) {
      return true;
    }
    return false;
  }
  function flushSync() {
    syncFrame = 0;
    for (const entry of pendingSync) {
      pendingSync.delete(entry);
      syncMenuEntry(entry, true);
    }
  }
  function scheduleSync(entry) {
    pendingSync.add(entry);
    if (!syncFrame) syncFrame = requestAnimationFrame(flushSync);
  }
  const submenuReducedMotionMQ = typeof window.matchMedia === 'function'
    ? window.matchMedia('(prefers-reduced-motion: reduce)')
    : null;
  const mobileSubmenuOpen = new WeakSet();
  const submenuCloseState = new WeakMap();
  function cancelSubmenuClose(entry) {
    const state = submenuCloseState.get(entry);
    const {item, submenu} = entry;
    if (!state && !item.classList.contains('sl-submenu-closing')) return;
    if (state) {
      submenuCloseState.delete(entry);
      window.clearTimeout(state.timer);
      submenu.removeEventListener('animationend', state.onEnd);
      submenu.removeEventListener('animationcancel', state.onEnd);
    }
    item.classList.remove('sl-submenu-closing');
    submenu.style.removeProperty('--sl-submenu-close-display');
    submenu.style.removeProperty('--sl-submenu-close-h');
  }
  function cancelAllSubmenuCloses() {
    for (const entry of menuEntries) cancelSubmenuClose(entry);
  }
  function startSubmenuClose(entry) {
    cancelSubmenuClose(entry);
    const {item, submenu} = entry;
    item.classList.add('sl-submenu-open');
    const openDisplay = window.getComputedStyle(submenu).display;
    const startHeight = submenu.getBoundingClientRect().height;
    item.classList.remove('sl-submenu-open');
    if (!openDisplay || openDisplay === 'none' || startHeight <= 0) return;
    submenu.style.setProperty('--sl-submenu-close-display', openDisplay);
    submenu.style.setProperty('--sl-submenu-close-h', startHeight + 'px');
    item.classList.add('sl-submenu-closing');
    const onEnd = e => {
      if (e.target !== submenu || e.animationName !== 'sl-mobile-submenu-out') return;
      cancelSubmenuClose(entry);
    };
    const timer = window.setTimeout(() => cancelSubmenuClose(entry), 260);
    submenuCloseState.set(entry, {onEnd, timer});
    submenu.addEventListener('animationend', onEnd);
    submenu.addEventListener('animationcancel', onEnd);
  }
  let wasRefNavOpen = false;
  let navCloseState = null;
  function cancelNavClose() {
    if (navCloseState) {
      window.clearTimeout(navCloseState.timer);
      if (siteNav) {
        siteNav.removeEventListener('animationend', navCloseState.onEnd);
        siteNav.removeEventListener('animationcancel', navCloseState.onEnd);
      }
      navCloseState = null;
    }
    header.classList.remove('sl-ref-nav-closing');
  }
  function startNavClose() {
    cancelNavClose();
    if (!siteNav || desktopMenu.matches || submenuReducedMotionMQ?.matches) return;
    header.classList.add('sl-ref-nav-closing');
    const onEnd = e => {
      if (e.target !== siteNav || e.animationName !== 'sl-mobile-drawer-out') return;
      cancelNavClose();
    };
    const timer = window.setTimeout(cancelNavClose, 220);
    navCloseState = {onEnd, timer};
    siteNav.addEventListener('animationend', onEnd);
    siteNav.addEventListener('animationcancel', onEnd);
  }
  if (isRefHome) {
    if (typeof desktopMenu.addEventListener === 'function') {
      desktopMenu.addEventListener('change', () => {
        if (desktopMenu.matches) {
          wasRefNavOpen = false;
          for (const entry of menuEntries) mobileSubmenuOpen.delete(entry);
        }
        cancelNavClose();
        cancelAllSubmenuCloses();
      });
    }
    window.addEventListener('resize', () => {
      cancelNavClose();
      cancelAllSubmenuCloses();
    });
    window.addEventListener('pageshow', () => {
      cancelNavClose();
      cancelAllSubmenuCloses();
    });
    if (submenuReducedMotionMQ && typeof submenuReducedMotionMQ.addEventListener === 'function') {
      submenuReducedMotionMQ.addEventListener('change', () => {
        if (submenuReducedMotionMQ.matches) {
          cancelNavClose();
          cancelAllSubmenuCloses();
        }
      });
    }
  }
  function syncMenuEntry(entry, settled = false) {
    const {item, submenu, toggle} = entry;
    if (!desktopMenu.matches) {
      if (isRefHome) {
        toggle.hidden = false;
        const open = Boolean(navToggle?.checked && item.classList.contains('sl-submenu-open'));
        const wasOpen = mobileSubmenuOpen.has(entry);
        if (!open) item.classList.remove('sl-submenu-open');
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
          cancelSubmenuClose(entry);
          mobileSubmenuOpen.add(entry);
          submenu.removeAttribute('aria-hidden');
          submenu.inert = false;
        } else {
          mobileSubmenuOpen.delete(entry);
          if (submenu.contains(document.activeElement) && typeof document.activeElement?.blur === 'function') {
            document.activeElement.blur();
          }
          submenu.setAttribute('aria-hidden', 'true');
          submenu.inert = true;
          if (wasOpen && navToggle?.checked && !submenuReducedMotionMQ?.matches) {
            startSubmenuClose(entry);
          } else if (!navToggle?.checked || submenuReducedMotionMQ?.matches) {
            cancelSubmenuClose(entry);
          }
        }
        return;
      }
      mobileSubmenuOpen.delete(entry);
      cancelSubmenuClose(entry);
      toggle.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
      submenu.removeAttribute('aria-hidden');
      submenu.inert = false;
      return;
    }
    mobileSubmenuOpen.delete(entry);
    cancelSubmenuClose(entry);
    toggle.hidden = false;
    const open = isSubmenuVisible(entry, settled);
    toggle.setAttribute('aria-expanded', String(open));
    if (open) {
      submenu.removeAttribute('aria-hidden');
      submenu.inert = false;
    } else {
      submenu.setAttribute('aria-hidden', 'true');
      submenu.inert = true;
    }
  }
  function closeOtherMenus(currentItem) {
    for (const entry of menuEntries) {
      if (entry.item !== currentItem) {
        entry.item.classList.remove('sl-submenu-open');
        syncMenuEntry(entry);
        scheduleSync(entry);
      }
    }
  }
  function syncRefNavState() {
    if (!isRefHome) return;
    const navOpen = Boolean(!desktopMenu.matches && navToggle?.checked);
    const navHidden = Boolean(navToggle && !desktopMenu.matches && !navOpen);
    const shouldAnimateClose = wasRefNavOpen && !navOpen && !desktopMenu.matches;
    wasRefNavOpen = navOpen;
    if (navOpen) {
      cancelNavClose();
    }
    header.classList.toggle('sl-ref-nav-open', navOpen);
    if (siteNav) {
      if (navHidden && siteNav.contains(document.activeElement) && typeof document.activeElement?.blur === 'function') {
        document.activeElement.blur();
      }
      siteNav.inert = navHidden;
      if (navHidden) {
        siteNav.setAttribute('aria-hidden', 'true');
      } else {
        siteNav.removeAttribute('aria-hidden');
      }
    }
    if (shouldAnimateClose) {
      startNavClose();
    } else if (!navOpen && desktopMenu.matches) {
      cancelNavClose();
    }
    if (navOpen && accountDetails?.open) {
      accountDetails.open = false;
    }
    if (!desktopMenu.matches) {
      for (const entry of menuEntries) {
        if (!navOpen) entry.item.classList.remove('sl-submenu-open', 'sl-submenu-dismissed');
        syncMenuEntry(entry);
      }
    }
    if (navOpen) reveal();
  }
  header.addEventListener('keydown', e => {
    if (e.key !== 'Escape' || e.defaultPrevented) return;
    if (tools && !tools.classList.contains('sl-tools--embedded') && !tools.querySelector('fieldset')?.hidden) return;
    if (accountDetails?.open) {
      e.preventDefault();
      const shouldRestore = accountDetails.contains(document.activeElement);
      accountDetails.open = false;
      if (shouldRestore && accountSummary) accountSummary.focus({preventScroll:true});
      reveal();
      return;
    }
    if (narrow.matches && navToggle?.checked) {
      e.preventDefault();
      const shouldRestore = Boolean(siteNav?.contains(document.activeElement));
      navToggle.checked = false;
      syncRefNavState();
      if (shouldRestore) {
        navToggle.focus({preventScroll:true});
      }
      reveal();
      return;
    }
    if (!desktopMenu.matches) return;
    const active = document.activeElement instanceof Element
      ? document.activeElement.closest('.site-menu > li.menu-item-has-children')
      : null;
    const entry = menuEntries.find(e => e.item === active) ||
      menuEntries.find(e => isSubmenuVisible(e, false));
    if (entry) {
      e.preventDefault();
      if (entry.item.contains(document.activeElement)) {
        if (document.activeElement === entry.toggle || entry.submenu.contains(document.activeElement)) {
          entry.toggle.focus({preventScroll:true});
        } else {
          entry.link.focus({preventScroll:true});
        }
      }
      entry.item.classList.remove('sl-submenu-open');
      entry.item.classList.add('sl-submenu-dismissed');
      syncMenuEntry(entry);
      scheduleSync(entry);
    }
  });
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape' || e.defaultPrevented || !desktopMenu.matches || header.contains(e.target)) return;
    const opened = menuEntries.filter(entry => isSubmenuVisible(entry, false));
    if (!opened.length) return;
    e.preventDefault();
    for (const entry of opened) {
      entry.item.classList.remove('sl-submenu-open');
      entry.item.classList.add('sl-submenu-dismissed');
      syncMenuEntry(entry);
      scheduleSync(entry);
    }
  });
  for (const entry of menuEntries) {
    const {item, toggle} = entry;
    toggle.addEventListener('click', () => {
      const isExplicitOpen = item.classList.contains('sl-submenu-open');
      if (isExplicitOpen) {
        item.classList.remove('sl-submenu-open');
        item.classList.add('sl-submenu-dismissed');
      } else {
        closeOtherMenus(item);
        item.classList.remove('sl-submenu-dismissed');
        item.classList.add('sl-submenu-open');
      }
      syncMenuEntry(entry);
      scheduleSync(entry);
    });
    item.addEventListener('focusin', () => {
      syncMenuEntry(entry);
      scheduleSync(entry);
    });
    item.addEventListener('focusout', e => {
      if (!desktopMenu.matches) return;
      if (!item.contains(e.relatedTarget)) {
        const wasOpen = item.classList.contains('sl-submenu-open');
        item.classList.remove('sl-submenu-open');
        if (wasOpen && !coarseDesktop.matches && item.matches(':hover')) {
          item.classList.add('sl-submenu-dismissed');
        } else {
          item.classList.remove('sl-submenu-dismissed');
        }
        syncMenuEntry(entry);
        scheduleSync(entry);
      }
    });
    item.addEventListener('pointerenter', e => {
      if (!desktopMenu.matches || coarseDesktop.matches || e.pointerType === 'touch') return;
      item.classList.remove('sl-submenu-dismissed');
      syncMenuEntry(entry);
      scheduleSync(entry);
    });
    item.addEventListener('pointerleave', e => {
      if (!desktopMenu.matches || coarseDesktop.matches || e.pointerType === 'touch') return;
      if (!item.matches(':focus-within')) item.classList.remove('sl-submenu-dismissed');
      syncMenuEntry(entry);
      scheduleSync(entry);
    });
    syncMenuEntry(entry);
  }
  if (isRefHome && navToggle) {
    navToggle.addEventListener('change', syncRefNavState);
    syncRefNavState();
  }
  if (accountDetails) {
    accountDetails.addEventListener('toggle', () => {
      if (accountDetails.open) {
        if (navToggle?.checked) {
          navToggle.checked = false;
          syncRefNavState();
        }
        closeOtherMenus(null);
        reveal();
      }
    });
    document.addEventListener('focusin', e => {
      if (accountDetails.open && !accountDetails.contains(e.target)) {
        accountDetails.open = false;
      }
    });
    document.addEventListener('keydown', e => {
      if (e.key !== 'Escape' || e.defaultPrevented) return;
      if (!accountDetails.open) return;
      e.preventDefault();
      const shouldRestore = accountDetails.contains(document.activeElement);
      accountDetails.open = false;
      if (shouldRestore && accountSummary) accountSummary.focus({preventScroll:true});
      reveal();
    });
  }
  document.addEventListener('pointerdown', e => {
    if (accountDetails?.open && !accountDetails.contains(e.target)) {
      accountDetails.open = false;
    }
    if (isRefHome && narrow.matches && navToggle?.checked && !header.contains(e.target)) {
      navToggle.checked = false;
      syncRefNavState();
    }
    if (!desktopMenu.matches) return;
    for (const entry of menuEntries) {
      if (!entry.item.contains(e.target)) {
        entry.item.classList.remove('sl-submenu-open');
        if (!coarseDesktop.matches && (entry.item.matches(':hover') || entry.item.matches(':focus-within'))) {
          entry.item.classList.add('sl-submenu-dismissed');
        } else {
          entry.item.classList.remove('sl-submenu-dismissed');
        }
        syncMenuEntry(entry);
        scheduleSync(entry);
      }
    }
  });
  for (const mq of [desktopMenu, coarseDesktop]) {
    mq.addEventListener('change', () => {
      if (isRefHome && desktopMenu.matches && navToggle?.checked) {
        navToggle.checked = false;
      }
      for (const entry of menuEntries) {
        entry.item.classList.remove('sl-submenu-open', 'sl-submenu-dismissed');
        syncMenuEntry(entry);
        scheduleSync(entry);
      }
      syncRefNavState();
    });
  }
  header.addEventListener('focusin', reveal);
  window.addEventListener('scroll', queue, {passive:true});
  window.addEventListener('resize', queue);
  window.addEventListener('pageshow', () => { syncRefNavState(); reveal(); update(); });
  update();
  root.classList.add('sl-enhanced');

  // The server always renders visible cards. Never replay on history restoration.
  const motion = matchMedia('(prefers-reduced-motion: no-preference)');
  const grid = document.querySelector('.snowlight--has-hero .post-grid');
  if (grid && motion.matches && 'IntersectionObserver' in window &&
      performance.getEntriesByType('navigation')[0]?.type !== 'back_forward') {
    const initialCards = new WeakSet();
    const observer = new IntersectionObserver(entries => {
      for (const entry of entries) {
        const card = entry.target;
        if (!initialCards.has(card)) {
          // The first observer snapshot already has layout geometry; never force
          // synchronous layout merely to exclude initially visible cards.
          initialCards.add(card);
          if (entry.boundingClientRect.top < (entry.rootBounds?.bottom ?? window.innerHeight)) {
            observer.unobserve(card);
          }
          continue;
        }
        if (!entry.isIntersecting) continue;
        observer.unobserve(card);
        if (motion.matches && !card.matches(':focus-within')) card.classList.add('sl-arrive');
      }
    });
    for (const card of grid.querySelectorAll('.post-card--with-media')) observer.observe(card);
    function stop() {
      observer.disconnect();
      grid.querySelectorAll('.sl-arrive').forEach(card => card.classList.remove('sl-arrive'));
      motion.removeEventListener('change', stop);
    }
    grid.addEventListener('animationend', event => {
      if (event.animationName === 'sl-arrive') event.target.closest('.post-card')?.classList.remove('sl-arrive');
    });
    motion.addEventListener('change', stop);
    window.addEventListener('pagehide', stop, {once:true});
  }

  // Subtle waiting indicator for native same-origin navigation (never intercepts).
  const navDelay = 160;
  const navTimeout = 12000;
  let navShowTimer = 0;
  let navClearTimer = 0;
  let navStatus = null;
  let navLabel = null;

  function ensureNavStatus() {
    if (navStatus) return;
    navStatus = document.createElement('div');
    navStatus.className = 'sl-nav-status';
    navStatus.hidden = true;
    navLabel = document.createElement('span');
    navLabel.className = 'sl-nav-status__label';
    navLabel.setAttribute('role', 'status');
    navLabel.setAttribute('aria-live', 'polite');
    navStatus.append(navLabel);
    document.body.append(navStatus);
  }

  function clearNavPending() {
    clearTimeout(navShowTimer);
    clearTimeout(navClearTimer);
    navShowTimer = 0;
    navClearTimer = 0;
    root.classList.remove('sl-nav-pending');
    if (navStatus) navStatus.hidden = true;
    if (navLabel) navLabel.textContent = '';
  }

  function isNavigableLink(link) {
    if (!link || link.hasAttribute('download') || link.closest('#wpadminbar, [data-sl-fp-composer]')) return false;
    const target = (link.getAttribute('target') || '').trim().toLowerCase();
    if (target && target !== '_self') return false;
    const raw = link.getAttribute('href');
    if (!raw || raw.startsWith('#')) return false;
    let url;
    try {
      url = new URL(link.href, location.href);
    } catch {
      return false;
    }
    if (url.protocol !== 'http:' && url.protocol !== 'https:') return false;
    if (url.origin !== location.origin) return false;
    if (url.pathname === location.pathname && url.search === location.search) return false;
    if (/\/wp-(?:admin|login\.php|cron\.php|json)(?:\/|$)/i.test(url.pathname)) return false;
    if (url.searchParams.has('preview') || url.searchParams.has('preview_id') ||
        url.searchParams.has('preview_nonce')) return false;
    return true;
  }

  document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 ||
        event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
    if (!isNavigableLink(link)) return;
    clearNavPending();
    navShowTimer = setTimeout(() => {
      navShowTimer = 0;
      if (event.defaultPrevented) return;
      ensureNavStatus();
      navStatus.hidden = false;
      navLabel.textContent = t('loading', '正在加载…');
      root.classList.add('sl-nav-pending');
      navClearTimer = setTimeout(clearNavPending, navTimeout);
    }, navDelay);
  }, {passive:true});

  for (const type of ['pageshow', 'pagehide', 'popstate', 'hashchange']) {
    window.addEventListener(type, clearNavPending);
  }
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) clearNavPending();
  });
  window.addEventListener('keydown', event => {
    if (event.key === 'Escape') clearNavPending();
  });

  // Editorial reading outline for long single posts (>=4 eligible visible H2/H3 headings).
  const entryContent = document.querySelector('article.entry > .entry-content');
  if (entryContent) {
    const excludedSelector = [
      'details',
      '.sl-spoiler',
      '.spoiler',
      '.su-spoiler',
      '.wp-block-details',
      '.collapseomatic_content',
      '[data-spoiler]',
      '[hidden]',
      '[aria-hidden="true"]',
      '[inert]',
      '.screen-reader-text',
      'nav',
      'aside',
      'footer',
      'header',
      'blockquote',
      'figure',
      'figcaption',
      'form',
      '.page-links',
      '.sharedaddy',
      '.jp-relatedposts',
      '.wp-block-embed',
      '.entry-footer',
      '.post-nav',
      '.comments-area',
      '[role="dialog"]'
    ].join(', ');

    const idCounts = new Map();
    const usedIds = new Set();
    for (const el of document.querySelectorAll('[id]')) {
      const existingId = el.getAttribute('id');
      if (existingId === null || existingId === '') continue;
      usedIds.add(existingId);
      idCounts.set(existingId, (idCounts.get(existingId) || 0) + 1);
    }

    function slugifyHeading(text, index) {
      const cleaned = text
        .normalize('NFKC')
        .trim()
        .toLowerCase()
        .replace(/[\s\u3000]+/g, '-')
        .replace(/[^\p{L}\p{N}_-]+/gu, '')
        .replace(/-+/g, '-')
        .replace(/^-+|-+$/g, '');
      return cleaned ? 'section-' + cleaned.slice(0, 64) : 'section-' + index;
    }

    const assignedIds = new Set();
    const tocItems = [];
    let generatedIndex = 0;

    for (const heading of entryContent.querySelectorAll('h2, h3')) {
      if (heading.closest(excludedSelector)) continue;
      if (heading.getClientRects().length === 0) continue;
      const style = getComputedStyle(heading);
      if (style.visibility === 'hidden' || style.visibility === 'collapse') continue;
      const label = (heading.textContent || '').replace(/\s+/g, ' ').trim();
      if (!label) continue;

      const rawId = heading.getAttribute('id');
      let targetId = '';
      let needsId = false;
      if (rawId !== null && rawId !== '') {
        if ((idCounts.get(rawId) || 0) === 1 && !assignedIds.has(rawId)) {
          targetId = rawId;
        } else {
          continue;
        }
      } else {
        generatedIndex += 1;
        const base = slugifyHeading(label, generatedIndex);
        let candidate = base;
        let suffix = 2;
        while (usedIds.has(candidate) || assignedIds.has(candidate)) {
          candidate = base + '-' + suffix;
          suffix += 1;
        }
        targetId = candidate;
        needsId = true;
        usedIds.add(candidate);
      }

      assignedIds.add(targetId);
      tocItems.push({
        heading,
        id: targetId,
        needsId,
        label,
        level: heading.tagName === 'H3' ? 3 : 2
      });
    }

    if (tocItems.length >= 4) {
      const generatedIds = new Set();
      for (const item of tocItems) {
        if (item.needsId) {
          item.heading.id = item.id;
          generatedIds.add(item.id);
        }
      }

      const scrollToGeneratedHash = () => {
        if (location.hash.length <= 1) return;
        let decodedHash = '';
        try {
          decodedHash = decodeURIComponent(location.hash.slice(1));
        } catch {
          decodedHash = '';
        }
        if (decodedHash && generatedIds.has(decodedHash)) {
          const target = document.getElementById(decodedHash);
          if (target) target.scrollIntoView();
        }
      };

      if (document.body?.classList.contains('sl-auto-toc-disabled')) {
        scrollToGeneratedHash();
        return;
      }

      const toc = document.createElement('details');
      toc.className = 'sl-toc';

      const summary = document.createElement('summary');
      summary.className = 'sl-toc__summary';
      summary.textContent = t('tocTitle', '目录');
      toc.append(summary);

      const nav = document.createElement('nav');
      nav.className = 'sl-toc__nav';
      nav.setAttribute('aria-label', t('tocAriaLabel', '文章目录'));

      const list = document.createElement('ol');
      list.className = 'sl-toc__list';

      const tocLinks = [];
      const tocIdToIndex = new Map();
      let clonedTocLinks = null;
      let activeTocIndex = -1;

      function setActiveTocIndex(nextIndex) {
        if (nextIndex === activeTocIndex) return;
        if (activeTocIndex >= 0) {
          tocLinks[activeTocIndex]?.removeAttribute('aria-current');
          clonedTocLinks?.[activeTocIndex]?.removeAttribute('aria-current');
        }
        activeTocIndex = nextIndex;
        if (activeTocIndex >= 0) {
          tocLinks[activeTocIndex]?.setAttribute('aria-current', 'location');
          clonedTocLinks?.[activeTocIndex]?.setAttribute('aria-current', 'location');
        }
      }

      for (const item of tocItems) {
        const li = document.createElement('li');
        li.className = 'sl-toc__item sl-toc__item--h' + item.level;

        const link = document.createElement('a');
        link.className = 'sl-toc__link';
        link.setAttribute('href', '#' + encodeURIComponent(item.id));
        link.textContent = item.label;

        tocIdToIndex.set(item.id, tocLinks.length);
        tocLinks.push(link);
        li.append(link);
        list.append(li);
      }

      nav.append(list);
      toc.append(nav);
      entryContent.before(toc);

      const resolveTocTarget = (link) => {
        const hash = link.getAttribute('href');
        if (!hash || hash.length <= 1) return null;
        let targetId = hash.slice(1);
        try {
          targetId = decodeURIComponent(targetId);
        } catch {}
        return targetId ? document.getElementById(targetId) : null;
      };

      const focusTocTarget = (target) => {
        if (!target) return;
        if (!target.hasAttribute('tabindex')) {
          target.setAttribute('tabindex', '-1');
          target.addEventListener(
            'blur',
            () => {
              target.removeAttribute('tabindex');
            },
            { once: true }
          );
        }
        target.focus({ preventScroll: true });
        if (document.activeElement !== target) {
          setTimeout(() => {
            if (target.isConnected) target.focus({ preventScroll: true });
          }, 0);
        }
      };

      nav.addEventListener('click', (e) => {
        const link = e.target && typeof e.target.closest === 'function'
          ? e.target.closest('a[href^="#"]')
          : null;
        if (!link || !nav.contains(link)) return;
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        const target = resolveTocTarget(link);
        if (target) {
          const idx = tocIdToIndex.get(target.id);
          if (idx !== undefined) setActiveTocIndex(idx);
          focusTocTarget(target);
        }
      });

      var headerNavCheckbox = header && header.querySelector('.site-nav-checkbox');
      var sourceTocNav = toc.querySelector('nav');
      var tocDialog = typeof HTMLDialogElement === 'function' ? document.createElement('dialog') : null;
      if (
        header &&
        headerNavCheckbox &&
        sourceTocNav &&
        tocDialog &&
        typeof tocDialog.showModal === 'function' &&
        typeof window.matchMedia === 'function' &&
        sourceTocNav.querySelectorAll('a[href^="#"]').length >= 4
      ) {
        var tocMq = window.matchMedia('(width < 960px)');
        var tocTrigger = document.createElement('button');
        tocTrigger.type = 'button';
        tocTrigger.className = 'toc-dialog-trigger';
        tocTrigger.setAttribute('aria-haspopup', 'dialog');
        tocTrigger.setAttribute('aria-expanded', 'false');
        tocTrigger.setAttribute('aria-label', t('tocAriaLabel', '文章目录'));
        tocTrigger.title = t('tocTitle', '目录');

        var svgNs = 'http://www.w3.org/2000/svg';
        var tocIcon = document.createElementNS(svgNs, 'svg');
        tocIcon.setAttribute('class', 'toc-dialog-trigger__icon');
        tocIcon.setAttribute('width', '18');
        tocIcon.setAttribute('height', '18');
        tocIcon.setAttribute('viewBox', '0 0 24 24');
        tocIcon.setAttribute('fill', 'none');
        tocIcon.setAttribute('stroke', 'currentColor');
        tocIcon.setAttribute('stroke-width', '2');
        tocIcon.setAttribute('stroke-linecap', 'round');
        tocIcon.setAttribute('stroke-linejoin', 'round');
        tocIcon.setAttribute('aria-hidden', 'true');
        tocIcon.setAttribute('focusable', 'false');

        var tocIconPath = document.createElementNS(svgNs, 'path');
        tocIconPath.setAttribute(
          'd',
          'M4 6h.5M8.5 6h11.5M4 12h.5M8.5 12h11.5M4 18h.5M8.5 18h11.5'
        );
        tocIcon.append(tocIconPath);
        tocTrigger.append(tocIcon);
        headerNavCheckbox.before(tocTrigger);

        tocDialog.className = 'toc-dialog';
        tocDialog.setAttribute('aria-label', t('tocAriaLabel', '文章目录'));

        var tocPanel = document.createElement('div');
        tocPanel.className = 'toc-dialog-panel';

        var tocDialogHeader = document.createElement('div');
        tocDialogHeader.className = 'toc-dialog-header';

        var tocDialogHeading = document.createElement('span');
        tocDialogHeading.className = 'toc-dialog-title';
        tocDialogHeading.textContent = t('tocTitle', '目录');

        var tocCloseBtn = document.createElement('button');
        tocCloseBtn.type = 'button';
        tocCloseBtn.className = 'toc-dialog-close';
        tocCloseBtn.setAttribute('aria-label', t('closeToc', '关闭目录'));
        tocCloseBtn.setAttribute('autofocus', '');
        tocCloseBtn.textContent = '×';

        tocDialogHeader.append(tocDialogHeading, tocCloseBtn);

        var tocDialogBody = document.createElement('div');
        tocDialogBody.className = 'toc-dialog-body';

        var clonedTocNav = sourceTocNav.cloneNode(true);
        clonedTocNav.removeAttribute('id');
        clonedTocNav.querySelectorAll('[id]').forEach(function (el) {
          el.removeAttribute('id');
        });
        tocDialogBody.appendChild(clonedTocNav);
        var dialogLinks = Array.from(clonedTocNav.querySelectorAll('.sl-toc__link'));
        if (dialogLinks.length === tocLinks.length) {
          clonedTocLinks = dialogLinks;
        }

        tocPanel.append(tocDialogHeader, tocDialogBody);
        tocDialog.appendChild(tocPanel);
        document.body.appendChild(tocDialog);

        var skipRestoreTocFocus = false;
        var restoreDesktopTocFocusOnClose = false;

        function isTocTargetVisible(el) {
          if (!el || !el.isConnected || el.getClientRects().length === 0) return false;
          var style = window.getComputedStyle(el);
          return style.display !== 'none' && style.visibility !== 'hidden' && style.visibility !== 'collapse';
        }

        function focusDesktopTocFallback() {
          var candidate = null;
          if (!toc.classList.contains('sl-toc--hidden') && isTocTargetVisible(toc)) {
            if (toc.open) {
              var firstRailLink = sourceTocNav.querySelector('.sl-toc__link');
              if (isTocTargetVisible(firstRailLink)) candidate = firstRailLink;
            }
            if (!candidate && isTocTargetVisible(summary)) candidate = summary;
          }
          if (!candidate) candidate = document.querySelector('main#content');
          if (candidate) candidate.focus({ preventScroll: true });
        }


        tocTrigger.addEventListener('click', function () {
          if (!tocMq.matches || tocDialog.open) return;
          skipRestoreTocFocus = false;
          restoreDesktopTocFocusOnClose = false;
          tocDialog.showModal();
          tocTrigger.setAttribute('aria-expanded', 'true');
          if (activeTocIndex >= 0 && clonedTocLinks && clonedTocLinks[activeTocIndex]) {
            var bodyRect = tocDialogBody.getBoundingClientRect();
            var linkRect = clonedTocLinks[activeTocIndex].getBoundingClientRect();
            if (bodyRect.height > 0 && (linkRect.top < bodyRect.top || linkRect.bottom > bodyRect.bottom)) {
              tocDialogBody.scrollTop += (linkRect.top - bodyRect.top) - Math.max(0, (bodyRect.height - linkRect.height) / 2);
            }
          }
          tocCloseBtn.focus({ preventScroll: true });
        });

        tocCloseBtn.addEventListener('click', function () {
          skipRestoreTocFocus = false;
          tocDialog.close();
        });

        tocDialog.addEventListener('cancel', function (e) {
          e.preventDefault();
          skipRestoreTocFocus = false;
          tocDialog.close();
        });

        tocDialog.addEventListener('click', function (e) {
          if (e.target === tocDialog) {
            skipRestoreTocFocus = false;
            tocDialog.close();
          }
        });

        clonedTocNav.addEventListener('click', function (e) {
          var link = e.target && typeof e.target.closest === 'function'
            ? e.target.closest('a[href^="#"]')
            : null;
          if (!link || !clonedTocNav.contains(link)) return;
          if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

          var target = resolveTocTarget(link);
          skipRestoreTocFocus = Boolean(target);
          if (tocDialog.open) {
            tocDialog.close();
          }

          if (target) {
            var idx = tocIdToIndex.get(target.id);
            if (idx !== undefined) setActiveTocIndex(idx);
            focusTocTarget(target);
          }
        });

        tocDialog.addEventListener('close', function () {
          tocTrigger.setAttribute('aria-expanded', 'false');
          var shouldRestore = !skipRestoreTocFocus && tocMq.matches;
          var shouldRestoreDesktop = restoreDesktopTocFocusOnClose && !tocMq.matches;
          skipRestoreTocFocus = false;
          restoreDesktopTocFocusOnClose = false;
          if (shouldRestore) {
            tocTrigger.focus({ preventScroll: true });
          } else if (shouldRestoreDesktop) {
            focusDesktopTocFallback();
          }
        });

        function onTocViewportChange(e) {
          if (!e.matches && tocDialog.open) {
            skipRestoreTocFocus = true;
            restoreDesktopTocFocusOnClose = true;
            tocDialog.close();
          }
        }

        if (typeof tocMq.addEventListener === 'function') {
          tocMq.addEventListener('change', onTocViewportChange);
        } else if (typeof tocMq.addListener === 'function') {
          tocMq.addListener(onTocViewportChange);
        }
      }

      scrollToGeneratedHash();

      if ('IntersectionObserver' in window) {
        const headingToIndex = new Map();
        const passedHeadings = new Array(tocItems.length).fill(false);
        let headingObserver;
        let resizeTimer;
        const callback = (entries) => {
          let changed = false;
          for (const entry of entries) {
            const idx = headingToIndex.get(entry.target);
            if (idx === undefined) continue;
            const nextState = entry.isIntersecting;
            if (passedHeadings[idx] !== nextState) {
              passedHeadings[idx] = nextState;
              changed = true;
            }
          }
          let nextIndex = -1;
          for (let i = passedHeadings.length - 1; i >= 0; i -= 1) {
            if (passedHeadings[i]) {
              nextIndex = i;
              break;
            }
          }
          setActiveTocIndex(nextIndex);
        };
        function observeHeadings() {
          headingObserver?.disconnect();
          passedHeadings.fill(false);
          const line = Math.max(100, Math.round(window.innerHeight * .25));
          headingObserver = new IntersectionObserver(callback, {
            rootMargin: '1000000px 0px -' + Math.max(0, window.innerHeight - line) + 'px 0px',
            threshold: 0
          });
          tocItems.forEach((item, i) => {
            headingToIndex.set(item.heading, i);
            headingObserver.observe(item.heading);
          });
        }
        observeHeadings();
        window.addEventListener('resize', () => {
          clearTimeout(resizeTimer);
          resizeTimer = setTimeout(observeHeadings, 100);
        }, {passive:true});
      }

      const desktopToc = matchMedia('(min-width: 1500px)');
      let isIntersecting = true;
      let rafId = 0;

      function syncRailPosition() {
        rafId = 0;
        if (!desktopToc.matches) {
          if (toc.classList.contains('sl-toc--rail') || toc.classList.contains('sl-toc--hidden')) {
            toc.classList.remove('sl-toc--rail', 'sl-toc--hidden');
          }
          if (toc.style.top !== '') toc.style.top = '';
          return;
        }
        if (!toc.classList.contains('sl-toc--rail')) {
          toc.classList.add('sl-toc--rail');
        }
        if (!isIntersecting) {
          if (!toc.contains(document.activeElement) && !toc.classList.contains('sl-toc--hidden')) {
            toc.classList.add('sl-toc--hidden');
          }
          return;
        }
        const rect = entryContent.getBoundingClientRect();
        const adminBar = document.body.classList.contains('admin-bar')
          ? (document.getElementById('wpadminbar')?.offsetHeight || 32)
          : 0;
        const minTop = 88 + adminBar;
        if (rect.bottom <= minTop || rect.top >= window.innerHeight) {
          if (!toc.contains(document.activeElement) && !toc.classList.contains('sl-toc--hidden')) {
            toc.classList.add('sl-toc--hidden');
          }
          return;
        }
        if (toc.classList.contains('sl-toc--hidden')) {
          toc.classList.remove('sl-toc--hidden');
        }
        const tocHeight = toc.offsetHeight || 0;
        const clampedTop = Math.min(Math.max(rect.top, minTop), rect.bottom - tocHeight);
        const nextTop = Math.round(clampedTop) + 'px';
        if (toc.style.top !== nextTop) toc.style.top = nextTop;
      }

      function queueRailPosition() {
        if (!rafId) rafId = requestAnimationFrame(syncRailPosition);
      }

      function onRailScroll() {
        if (desktopToc.matches && (isIntersecting || (!toc.classList.contains('sl-toc--hidden') && !toc.contains(document.activeElement)))) {
          queueRailPosition();
        }
      }

      function syncTocMode() {
        if (desktopToc.matches) {
          toc.open = true;
        } else {
          toc.open = false;
        }
        queueRailPosition();
      }

      if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
          isIntersecting = entries[0].isIntersecting;
          queueRailPosition();
        }, { rootMargin: '0px' });
        observer.observe(entryContent);
      }

      toc.addEventListener('toggle', queueRailPosition);
      toc.addEventListener('focusin', queueRailPosition);
      window.addEventListener('scroll', onRailScroll, { passive: true });
      window.addEventListener('resize', queueRailPosition);
      desktopToc.addEventListener('change', syncTocMode);
      syncTocMode();
    }
  }
})();

/* Snowlight RC4 — "阅读岛" compact article title & sole JS state controller.
   Full replacement for assets/reading.js append. Uses DOM API only; preserves
   all existing listeners, submenu handling, tools placement, and mobile RC4
   hide/reveal logic. Desktop island activates at >= 960px (768..959 uses native
   disclosure pill synchronized with reading.js narrow/desktopMenu queries). */
(() => {
  'use strict';
  const i18n = (typeof window !== 'undefined' && window.snowlightReadingI18n && typeof window.snowlightReadingI18n === 'object')
    ? window.snowlightReadingI18n
    : {};
  const t = (key, fallback) => (typeof i18n[key] === 'string' && i18n[key]) ? i18n[key] : fallback;
  const header = document.querySelector('.site-header');
  if (!header || header.dataset.slIslandInit === '1') return;
  header.dataset.slIslandInit = '1';

  const isSingleArticle = document.body.classList.contains('single') &&
    !document.body.classList.contains('home');
  const titleSource = isSingleArticle ? document.querySelector('.entry-title') : null;
  const articleTitle = titleSource ? (titleSource.textContent || '').trim().replace(/\s+/g, ' ') : '';
  if (!isSingleArticle || !articleTitle) return;

  const inner = header.querySelector('.site-header__inner');
  const brand = header.querySelector('.site-brand');
  const nav = header.querySelector('.site-nav');
  if (!inner || !brand || !nav) return;

  // Build compact reading-title button strictly with DOM API.
  // Hidden and without aria-expanded by default so it never blocks RC4 mobile hide
  // or enters tab order when expanded/mobile/tablet.
  const islandBtn = document.createElement('button');
  islandBtn.type = 'button';
  islandBtn.className = 'sl-island-title';
  islandBtn.setAttribute('aria-label', t('islandExpand', '展开导航菜单：%s').replace('%s', () => articleTitle));
  islandBtn.hidden = true;

  const dot = document.createElement('span');
  dot.className = 'sl-island-title__dot';
  dot.setAttribute('aria-hidden', 'true');

  const text = document.createElement('span');
  text.className = 'sl-island-title__text';
  text.textContent = articleTitle;

  islandBtn.append(dot, text);
  const desktopMQ = matchMedia('(min-width: 960px)');
  if (desktopMQ.matches) brand.after(islandBtn);
  const reducedMotionMQ = matchMedia('(prefers-reduced-motion: reduce)');
  const tools = document.querySelector('.sl-tools');

  let isCompact = false;
  let isPinned = false;
  let pointerHovered = false;
  let hoverExpandedAtY = 0;
  let pinnedY = 0;
  let desktopActive = desktopMQ.matches;
  let lastY = desktopActive ? Math.max(0, window.scrollY) : 0;
  let queued = false;
  // Remember title focus if a responsive display:none blurs it before the media-query callback.
  let compactTitleFocused = false;
  islandBtn.addEventListener('focusin', () => { compactTitleFocused = true; });
  islandBtn.addEventListener('focusout', e => {
    if (e.relatedTarget || desktopMQ.matches) compactTitleFocused = false;
  });
  document.addEventListener('focusin', e => {
    if (e.target !== islandBtn && !islandBtn.contains(e.target)) compactTitleFocused = false;
  });

  function hasOpenControl() {
    if (header.querySelector('.sl-submenu-open, input[type="checkbox"]:checked')) return true;
    if (document.querySelector('dialog.sl-search-dialog[open]')) return true;
    if (header.querySelector('.sl-ref-account[open]')) return true;
    const panel = tools ? tools.querySelector('fieldset') : null;
    return Boolean(panel && !panel.hidden && !tools.classList.contains('sl-tools--embedded'));
  }

  function hasFocusOnTitle() {
    const active = document.activeElement;
    return Boolean(active && (active === islandBtn || islandBtn.contains(active)));
  }

  function hasFocusInBrandOrNav() {
    const active = document.activeElement;
    return Boolean(active && (brand.contains(active) || nav.contains(active)));
  }

  function clearIslandWidth() {
    inner.style.width = '';
    inner.style.maxWidth = '';
    inner.style.overflow = '';
  }

  function getFirstNavFocusable() {
    const controls = nav.querySelectorAll('a[href]:not([tabindex="-1"]), button:not([disabled]):not([tabindex="-1"]), input:not([disabled]):not([type="hidden"]):not([tabindex="-1"]), [tabindex]:not([tabindex="-1"])');
    for (const el of controls) {
      if (el.hidden || el.closest('[hidden], [inert]')) continue;
      let hidden = false;
      for (let node = el; node && node !== header; node = node.parentElement) {
        const style = window.getComputedStyle(node);
        if (style.display === 'none' || style.visibility === 'hidden') {
          hidden = true;
          break;
        }
      }
      if (!hidden) return el;
    }
    return null;
  }

  function restoreCompactTitleFocus() {
    const target = desktopMQ.matches
      ? getFirstNavFocusable()
      : header.querySelector('.site-nav-checkbox');
    if (!desktopMQ.matches) {
      header.classList.remove('sl-away');
      if (target) {
        header.dataset.slReadingFocusHandoff = '1';
        target.addEventListener('blur', e => {
          if (e.relatedTarget || !desktopMQ.matches) delete header.dataset.slReadingFocusHandoff;
        }, {once:true});
      }
    } else {
      delete header.dataset.slReadingFocusHandoff;
    }
    if (target) target.focus({preventScroll:true});
    compactTitleFocused = false;
  }

  const isRefHomeHeader = header.classList.contains('site-header--reference-home');
  let islandExpandState = null;

  function clearIslandExpand() {
    if (islandExpandState) {
      window.clearTimeout(islandExpandState.timer);
      nav.removeEventListener('animationend', islandExpandState.onEnd);
      nav.removeEventListener('animationcancel', islandExpandState.onEnd);
      islandExpandState = null;
    }
    header.classList.remove('sl-island-expanding');
  }

  function triggerIslandExpand() {
    clearIslandExpand();
    if (!isRefHomeHeader || !desktopMQ.matches || reducedMotionMQ.matches) return;
    header.classList.add('sl-island-expanding');
    const onEnd = e => {
      if (e.target !== nav || e.animationName !== 'sl-island-enter') return;
      clearIslandExpand();
    };
    const timer = window.setTimeout(clearIslandExpand, 240);
    islandExpandState = { onEnd, timer };
    nav.addEventListener('animationend', onEnd);
    nav.addEventListener('animationcancel', onEnd);
  }

  function setCompact(nextCompact) {
    const shouldCompact = Boolean(nextCompact && desktopMQ.matches);
    if (shouldCompact === isCompact) return;
    const wasCompact = isCompact;
    const restoreTitle = !shouldCompact && (hasFocusOnTitle() ||
      (!desktopMQ.matches && compactTitleFocused &&
        (!document.activeElement || document.activeElement === document.body)));
    isCompact = shouldCompact;

    if (isRefHomeHeader || !desktopMQ.matches || reducedMotionMQ.matches) {
      clearIslandWidth();
      if (shouldCompact) {
        clearIslandExpand();
      }
      header.classList.toggle('sl-island-compact', shouldCompact);
      if (shouldCompact) {
        islandBtn.hidden = false;
        islandBtn.setAttribute('aria-expanded', 'false');
      } else {
        islandBtn.hidden = true;
        islandBtn.removeAttribute('aria-expanded');
        if (wasCompact && desktopMQ.matches) {
          triggerIslandExpand();
        }
      }
      if (restoreTitle) restoreCompactTitleFocus();
      return;
    }

    const fromWidth = Math.ceil(inner.getBoundingClientRect().width);
    const prevInnerTransition = inner.style.transition;
    const prevNavTransition = nav.style.transition;
    inner.style.transition = 'none';
    nav.style.transition = 'none';

    header.classList.toggle('sl-island-compact', shouldCompact);
    if (shouldCompact) {
      islandBtn.hidden = false;
      islandBtn.setAttribute('aria-expanded', 'false');
    } else {
      islandBtn.hidden = true;
      islandBtn.removeAttribute('aria-expanded');
    }

    inner.style.width = '';
    inner.style.maxWidth = '';
    const targetWidth = Math.ceil(inner.getBoundingClientRect().width);

    inner.style.maxWidth = 'none';
    inner.style.width = fromWidth + 'px';
    inner.style.overflow = 'hidden';
    inner.getBoundingClientRect();

    inner.style.transition = prevInnerTransition;
    nav.style.transition = prevNavTransition;

    if (targetWidth && targetWidth !== fromWidth) {
      inner.style.width = targetWidth + 'px';
    } else {
      clearIslandWidth();
    }
    if (restoreTitle) restoreCompactTitleFocus();
  }

  function unpin() {
    if (!isPinned && !header.classList.contains('sl-island-pinned')) return;
    isPinned = false;
    header.classList.remove('sl-island-pinned');
  }

  function syncIsland() {
    queued = false;
    if (!desktopMQ.matches) {
      desktopActive = false;
      pointerHovered = false;
      unpin();
      setCompact(false);
      return;
    }

    if (!islandBtn.isConnected) brand.after(islandBtn);
    const y = Math.max(0, window.scrollY);
    if (!desktopActive) {
      desktopActive = true;
      lastY = y;
    }

    if (pointerHovered && Math.abs(y - hoverExpandedAtY) >= 24) {
      pointerHovered = false;
    }

    if (pointerHovered) {
      lastY = y;
      return;
    }

    if (y <= 120) {
      unpin();
      setCompact(false);
      lastY = y;
      return;
    }

    if (hasOpenControl() || hasFocusInBrandOrNav()) {
      setCompact(false);
      lastY = y;
      return;
    }

    if (hasFocusOnTitle()) {
      // Keep compact title button visible while keyboard focus rests on it.
      lastY = y;
      return;
    }

    if (isPinned) {
      if (y - pinnedY >= 36) {
        unpin();
        setCompact(true);
      }
      lastY = y;
      return;
    }

    if (y > 180 && y - lastY >= 14) {
      setCompact(true);
      lastY = y;
    } else if (lastY - y >= 14) {
      setCompact(false);
      lastY = y;
    }
  }

  function queueSync() {
    if (!queued) {
      queued = true;
      requestAnimationFrame(syncIsland);
    }
  }

  // Pointer hover on centered capsule (mouse/pen only, never touch): expand and stay expanded
  // until pointer leaves or user subsequently scrolls. Do not hide a focused title button.
  inner.addEventListener('pointerenter', e => {
    if (!desktopMQ.matches) return;
    if (e.pointerType !== 'mouse' && e.pointerType !== 'pen') return;
    if (hasFocusOnTitle()) return;
    if (isCompact) {
      pointerHovered = true;
      hoverExpandedAtY = Math.max(0, window.scrollY);
      setCompact(false);
    }
  });

  inner.addEventListener('pointerleave', () => {
    if (!pointerHovered) return;
    pointerHovered = false;
    if (desktopMQ.matches && window.scrollY > 180 && !isPinned && !hasOpenControl() && !hasFocusInBrandOrNav()) {
      setCompact(true);
      lastY = Math.max(0, window.scrollY);
    }
  });

  // Clicking or pressing Enter/Space on the compact title button expands, pins,
  // and moves focus to the first actual focusable control in nav.
  islandBtn.addEventListener('click', () => {
    if (!desktopMQ.matches) return;
    isPinned = true;
    pointerHovered = false;
    pinnedY = Math.max(0, window.scrollY);
    header.classList.add('sl-island-pinned');
    setCompact(false);
    requestAnimationFrame(() => {
      if (!desktopMQ.matches || isCompact || !isPinned || nav.contains(document.activeElement)) return;
      const firstLink = getFirstNavFocusable();
      if (firstLink && typeof firstLink.focus === 'function') {
        firstLink.focus({ preventScroll: true });
      }
    });
  });

  // Keyboard focus on compact title keeps button visible (no flicker or lost click).
  // Focusing brand or nav naturally expands the capsule.
  header.addEventListener('focusin', e => {
    if (!desktopMQ.matches || !isCompact) return;
    const target = e.target;
    if (target === islandBtn || islandBtn.contains(target)) return;
    if (brand.contains(target) || nav.contains(target)) {
      setCompact(false);
    }
  });

  let escapeHadOpenControl = false;
  header.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      escapeHadOpenControl = hasOpenControl();
    }
  }, true);

  header.addEventListener('keydown', e => {
    if (e.key !== 'Escape' || e.defaultPrevented || e.isComposing || e.keyCode === 229) return;
    const hadOpenControl = escapeHadOpenControl;
    escapeHadOpenControl = false;
    if (!isPinned || hadOpenControl || hasOpenControl()) return;
    e.preventDefault();
    e.stopPropagation();
    unpin();
    pointerHovered = false;
    if (desktopMQ.matches && window.scrollY > 120) {
      const shouldFocusIsland = header.contains(document.activeElement);
      setCompact(true);
      lastY = Math.max(0, window.scrollY);
      if (shouldFocusIsland && !islandBtn.hidden) {
        islandBtn.focus({ preventScroll: true });
      }
    }
  });

  inner.addEventListener('transitionend', e => {
    if (e.target !== inner || e.propertyName !== 'width') return;
    clearIslandWidth();
  });

  window.addEventListener('scroll', queueSync, { passive: true });
  window.addEventListener('resize', () => {
    clearIslandWidth();
    queueSync();
  });
  desktopMQ.addEventListener('change', () => {
    const returnFromMobile = desktopMQ.matches &&
      header.dataset.slReadingFocusHandoff === '1' &&
      (!document.activeElement || document.activeElement === document.body ||
        document.activeElement === header.querySelector('.site-nav-checkbox'));
    pointerHovered = false;
    unpin();
    clearIslandWidth();
    clearIslandExpand();
    syncIsland();
    if (returnFromMobile) {
      setCompact(false);
      restoreCompactTitleFocus();
    }
  });
  reducedMotionMQ.addEventListener('change', () => {
    if (reducedMotionMQ.matches) {
      clearIslandWidth();
      clearIslandExpand();
    }
  });
  window.addEventListener('pageshow', () => {
    pointerHovered = false;
    unpin();
    clearIslandWidth();
    clearIslandExpand();
    if (desktopMQ.matches) lastY = Math.max(0, window.scrollY);
    syncIsland();
  });

  syncIsland();
})();


(() => {
  const i18n = (typeof window !== 'undefined' && window.snowlightReadingI18n && typeof window.snowlightReadingI18n === 'object')
    ? window.snowlightReadingI18n
    : {};
  const t = (key, fallback) => (typeof i18n[key] === 'string' && i18n[key]) ? i18n[key] : fallback;
  if (typeof HTMLDialogElement !== 'function') return;
  const probe = document.createElement('dialog');
  if (typeof probe.showModal !== 'function') return;

  const header = document.querySelector('.site-header');
  if (!header) return;

  const siteSearch = header.querySelector('.site-search');
  if (!siteSearch || siteSearch.classList.contains('sl-search-enhanced')) return;

  const form = siteSearch.querySelector(':scope > .search-form');
  if (!form) return;
  const nativeToggle = siteSearch.querySelector(':scope > .sl-search-native-toggle');
  const nativeLabel = siteSearch.querySelector(':scope > .sl-search-native-label');
  const nativeWasOpen = Boolean(nativeToggle && nativeToggle.checked);

  const searchInput = form.querySelector('input[type="search"], .search-field');
  if (!searchInput) return;
  const nativeSelection = nativeWasOpen && document.activeElement === searchInput
    ? [searchInput.selectionStart, searchInput.selectionEnd] : null;

  let seq = 1;
  let dialogId = 'sl-search-dialog-' + seq;
  while (document.getElementById(dialogId)) {
    seq += 1;
    dialogId = 'sl-search-dialog-' + seq;
  }
  const titleId = dialogId + '-title';

  const opener = document.createElement('button');
  opener.type = 'button';
  opener.className = 'sl-search-open';
  opener.setAttribute('aria-haspopup', 'dialog');
  opener.setAttribute('aria-expanded', 'false');
  opener.setAttribute('aria-controls', dialogId);
  opener.setAttribute('aria-label', t('search', '搜索'));

  const openerIcon = document.createElement('span');
  openerIcon.className = 'sl-search-open__icon';
  openerIcon.setAttribute('aria-hidden', 'true');

  const openerText = document.createElement('span');
  openerText.className = 'sl-search-open__label';
  openerText.textContent = t('search', '搜索');

  opener.append(openerIcon, openerText);

  const dialog = document.createElement('dialog');
  dialog.id = dialogId;
  dialog.className = 'sl-search-dialog';
  dialog.setAttribute('aria-labelledby', titleId);

  const panel = document.createElement('div');
  panel.className = 'sl-search-dialog__panel';

  const head = document.createElement('div');
  head.className = 'sl-search-dialog__head';

  const title = document.createElement('h2');
  title.id = titleId;
  title.className = 'sl-search-dialog__title';
  title.textContent = t('searchPosts', '搜索文章');

  const closeBtn = document.createElement('button');
  closeBtn.type = 'button';
  closeBtn.className = 'sl-search-dialog__close';
  closeBtn.setAttribute('aria-label', t('closeSearch', '关闭搜索'));
  closeBtn.textContent = '×';

  const isRefHome = header.classList.contains('site-header--reference-home');
  const refNav = isRefHome ? header.querySelector('.site-nav') : null;
  const desktopSearchMQ = isRefHome ? matchMedia('(min-width: 960px)') : null;
  let suppressRestore = false;
  let openerFocused = false;
  opener.addEventListener('focusin', () => { openerFocused = true; });
  opener.addEventListener('focusout', e => {
    if (e.relatedTarget || !desktopSearchMQ || desktopSearchMQ.matches) openerFocused = false;
  });
  document.addEventListener('focusin', e => {
    if (e.target !== opener && !opener.contains(e.target)) openerFocused = false;
  });

  head.append(title, closeBtn);
  panel.append(head);
  dialog.append(panel);
  document.body.append(dialog);

  function isVisible(el) {
    if (!el || !el.isConnected || el.hidden) return false;
    if (el.closest('[hidden], [inert]')) return false;
    const style = window.getComputedStyle(el);
    if (style.display === 'none' || style.visibility === 'hidden' || style.opacity === '0') return false;
    const rect = el.getBoundingClientRect();
    return rect.width > 0 && rect.height > 0;
  }

  function focusSafe(el) {
    if (!el || typeof el.focus !== 'function') return false;
    try {
      el.focus({ preventScroll: true });
    } catch (_) {
      el.focus();
    }
    return document.activeElement === el;
  }

  function restoreFocus() {
    if (isVisible(opener) && focusSafe(opener)) {
      return;
    }
    const navToggle = header.querySelector('.site-nav-toggle');
    if (navToggle && isVisible(navToggle)) {
      const navTarget = navToggle.tagName === 'LABEL'
        ? (navToggle.control || (navToggle.htmlFor ? document.getElementById(navToggle.htmlFor) : null))
        : navToggle;
      if (navTarget && !navTarget.disabled) {
        if (navTarget.classList.contains('site-nav-checkbox')) {
          header.classList.remove('sl-away');
        }
        if (focusSafe(navTarget)) {
          return;
        }
      }
    }
    const candidates = [
      header.querySelector('.menu-toggle'),
      header.querySelector('.sl-island-title'),
      header.querySelector('button[aria-controls]'),
      ...header.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), summary, [tabindex]:not([tabindex="-1"])')
    ];
    for (const el of candidates) {
      if (isVisible(el) && focusSafe(el)) {
        return;
      }
    }
  }

  function syncSearchMode() {
    const useModal = !isRefHome || desktopSearchMQ.matches;
    const active = document.activeElement;
    const wasFormFocused = Boolean(active && form.contains(active));
    const wasOpenerFocused = active === opener ||
      (openerFocused && (!active || active === document.body));
    openerFocused = false;
    if (useModal) {
      if (form.parentElement !== panel) panel.append(form);
      if (opener.parentElement !== siteSearch) siteSearch.append(opener);
      opener.hidden = false;
      siteSearch.classList.remove('sl-search-inline');
      siteSearch.classList.add('sl-search-enhanced');
      if (refNav && siteSearch.parentElement === refNav) {
        refNav.append(siteSearch);
      }
      if (wasFormFocused) {
        restoreFocus();
      }
    } else {
      const wasDialogOpen = dialog.open;
      if (wasDialogOpen) {
        suppressRestore = true;
        dialog.close();
      }
      opener.setAttribute('aria-expanded', 'false');
      opener.hidden = true;
      siteSearch.classList.remove('sl-search-enhanced');
      siteSearch.classList.add('sl-search-inline');
      if (form.parentElement !== siteSearch) siteSearch.append(form);
      if (refNav && siteSearch.parentElement === refNav) {
        refNav.prepend(siteSearch);
      }
      if (wasFormFocused || wasDialogOpen || wasOpenerFocused) {
        // The form may now be hidden in the collapsed mobile navigation.
        requestAnimationFrame(() => {
          if (desktopSearchMQ.matches) { restoreFocus(); return; }
          if (isVisible(searchInput) && focusSafe(searchInput)) return;
          const navCheckbox = header.querySelector('.site-nav-checkbox:not([disabled])');
          if (navCheckbox) {
            header.classList.remove('sl-away');
            if (focusSafe(navCheckbox)) return;
          }
          restoreFocus();
        });
      }
    }
  }

  syncSearchMode();
  if (nativeToggle) { nativeToggle.checked = false; nativeToggle.hidden = true; }
  if (nativeLabel) nativeLabel.hidden = true;
  if (desktopSearchMQ) {
    desktopSearchMQ.addEventListener('change', syncSearchMode);
  }

  opener.addEventListener('click', () => {
    if (opener.hidden || dialog.open) return;
    suppressRestore = false;
    dialog.showModal();
    opener.setAttribute('aria-expanded', 'true');
    focusSafe(searchInput);
  });

  closeBtn.addEventListener('click', () => {
    if (dialog.open) dialog.close();
  });

  dialog.addEventListener('click', (e) => {
    if (e.target === dialog && dialog.open) {
      dialog.close();
    }
  });

  dialog.addEventListener('keydown', function (event) {
      if (!dialog.open || event.defaultPrevented || event.isComposing || event.keyCode === 229 || event.key !== 'Escape') {
          return;
      }

      event.preventDefault();
      event.stopPropagation();
      dialog.close();
  }, true);

  dialog.addEventListener('close', () => {
    opener.setAttribute('aria-expanded', 'false');
    if (suppressRestore) {
      suppressRestore = false;
      return;
    }
    restoreFocus();
  });
  if (nativeWasOpen && (!desktopSearchMQ || desktopSearchMQ.matches)) {
    opener.click();
    if (nativeSelection && typeof searchInput.setSelectionRange === 'function') {
      try { searchInput.setSelectionRange(nativeSelection[0], nativeSelection[1]); } catch (_) {}
    }
  }
})();

(function () {
  'use strict';

  var INIT_KEY = '__themeDecorativeImageFallbackInit';
  if (document[INIT_KEY]) {
    return;
  }
  document[INIT_KEY] = true;

  var IMG_FAILED_CLASS = 'is-image-failed';
  var CONTAINER_FAILED_CLASS = 'has-image-failed';
  var SELECTOR = '.site-hero__image, .sl-hero-cinematic__image, .sl-wallpaper-stage__image, .post-card__image, .entry-hero__image';

  function hasRealSource(img) {
    var currentSrc = (img.currentSrc || '').trim();
    if (currentSrc) {
      return true;
    }
    var srcAttr = (img.getAttribute('src') || '').trim();
    return srcAttr.length > 0;
  }

  function getMatchedParent(img) {
    if (!img || img.tagName !== 'IMG' || img.closest('.entry-content')) {
      return null;
    }

    if (img.classList.contains('site-hero__image') || img.classList.contains('sl-hero-cinematic__image')) {
      return img.closest('.site-hero');
    }

    if (img.classList.contains('sl-wallpaper-stage__image')) {
      return img.closest('.sl-wallpaper-stage');
    }

    if (img.classList.contains('post-card__image')) {
      return img.closest('.post-card__media');
    }

    if (img.classList.contains('entry-hero__image')) {
      var media = img.closest('.entry-hero__media');
      if (media && media.closest('.entry-header--cover')) {
        return media;
      }
    }

    return null;
  }

  function markFailed(img) {
    var parent = getMatchedParent(img);
    if (!parent) {
      return;
    }
    img.classList.add(IMG_FAILED_CLASS);
    parent.classList.add(CONTAINER_FAILED_CLASS);
  }

  function clearFailed(img) {
    var parent = getMatchedParent(img);
    if (!parent) {
      return;
    }
    img.classList.remove(IMG_FAILED_CLASS);
    if (!parent.querySelector('.' + IMG_FAILED_CLASS)) {
      parent.classList.remove(CONTAINER_FAILED_CLASS);
    }
  }

  function syncImage(img) {
    if (!getMatchedParent(img)) {
      return;
    }
    if (!img.complete) {
      return;
    }
    if (img.naturalWidth > 0) {
      clearFailed(img);
      return;
    }
    if (hasRealSource(img)) {
      markFailed(img);
    }
  }

  function scanImages() {
    var images = document.querySelectorAll(SELECTOR);
    for (var i = 0; i < images.length; i += 1) {
      syncImage(images[i]);
    }
  }

  document.addEventListener(
    'error',
    function (event) {
      var target = event.target;
      if (target && target.tagName === 'IMG' && hasRealSource(target)) {
        markFailed(target);
      }
    },
    true
  );

  document.addEventListener(
    'load',
    function (event) {
      var target = event.target;
      if (target && target.tagName === 'IMG' && target.naturalWidth > 0) {
        clearFailed(target);
      }
    },
    true
  );

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scanImages, { once: true });
  } else {
    scanImages();
  }
}());


(function () {
  'use strict';

  var tables = document.querySelectorAll(':is(body.single, body.page) .entry-content > table');
  if (!tables.length) {
    return;
  }

  var labels = window.snowlightReadingI18n || {};
  var wrappers = Array.prototype.map.call(tables, function (table) {
    var wrapper = document.createElement('div');
    wrapper.className = 'sl-table-scroll';
    table.before(wrapper);
    wrapper.appendChild(table);
    return wrapper;
  });

  function syncOverflow() {
    var states = wrappers.map(function (wrapper) {
      return wrapper.scrollWidth - wrapper.clientWidth > 1;
    });
    wrappers.forEach(function (wrapper, index) {
      if (states[index] === wrapper.hasAttribute('tabindex')) {
        return;
      }
      if (states[index]) {
        var caption = tables[index].caption;
        var label = (caption && caption.textContent.trim()) || labels.tableLabel;
        wrapper.tabIndex = 0;
        if (label) {
          wrapper.setAttribute('role', 'region');
          wrapper.setAttribute('aria-label', label);
        }
      } else {
        wrapper.removeAttribute('tabindex');
        wrapper.removeAttribute('role');
        wrapper.removeAttribute('aria-label');
      }
    });
  }

  syncOverflow();
  if (typeof window.ResizeObserver === 'function') {
    var observer = new ResizeObserver(syncOverflow);
    wrappers.forEach(function (wrapper, index) {
      observer.observe(wrapper);
      observer.observe(tables[index]);
    });
  } else {
    window.addEventListener('resize', syncOverflow, { passive: true });
  }
}());
