// Keep the shared icons local to the navigation and search modules.
(() => {
  const strokeIcon = (shape, size = 22) => {
    const ns = 'http://www.w3.org/2000/svg';
    const icon = document.createElementNS(ns, 'svg');
    const path = document.createElementNS(ns, 'path');
    const attrs = {
      viewBox: '0 0 24 24', width: size, height: size, fill: 'none', stroke: 'currentColor',
      'stroke-width': 1.8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round',
      'aria-hidden': 'true', focusable: 'false'
    };
    Object.entries(attrs).forEach(([key, value]) => icon.setAttribute(key, value));
    path.setAttribute('d', shape);
    icon.append(path);
    return icon;
  };
  const closeIcon = () => strokeIcon('M5.75 5.75 18.25 18.25M18.25 5.75 5.75 18.25');

(() => {
  'use strict';
  const i18n = (typeof window !== 'undefined' && window.snowlightReadingI18n && typeof window.snowlightReadingI18n === 'object')
    ? window.snowlightReadingI18n
    : {};
  const t = (key, fallback) => (typeof i18n[key] === 'string' && i18n[key]) ? i18n[key] : fallback;
  const root = document.documentElement;
  // A CSP may allow this file but block the inline gallery selector. Restore
  // one static, server-validated image without parsing fallback markup as HTML.
  document.querySelectorAll('noscript[data-sl-wp-cfg]:not([data-sl-picked])').forEach(marker => {
    try {
      const cfg = JSON.parse(marker.dataset.slWpCfg);
      const mobile = matchMedia('(max-width:768px)').matches;
      const item = (mobile && cfg.long[0]) || cfg.wide[0] || cfg.long[0];
      if (!item || !/^https?:\/\//i.test(item.u)) return;
      const img = new Image();
      img.alt = '';
      img.className = cfg.hero || 'sl-wallpaper-stage__image';
      if (item.s) { img.sizes = cfg.sizes || '100vw'; img.srcset = item.s; }
      img.src = item.u;
      marker.dataset.slPicked = '1';
      marker.after(img);
    } catch {}
  });
  const tools = document.querySelector('.sl-tools');
  const header = document.querySelector('.site-header');
  const narrow = matchMedia('(max-width: 959px)');
  let closeAppearancePanel = null;
  let closeHeaderOverlays = null;
  const toolsTopBtn = tools ? tools.querySelector('.sl-tools__top') : null;
  const toolsAppearanceBtn = tools
    ? (tools.querySelector('.sl-tools__appearance') || tools.querySelector('button[aria-controls="sl-appearance"]'))
    : null;
  const quickScrollReducedMotionMQ = typeof window.matchMedia === 'function'
    ? window.matchMedia('(prefers-reduced-motion: reduce)')
    : null;
  const quickScrollKeys = new Set([
    'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight',
    'PageUp', 'PageDown', 'Home', 'End', ' '
  ]);
  const quickScrollCaptureOpts = { passive: true, capture: true };
  let quickScrollRaf = 0;
  let quickScrollActive = false;
  let quickScrollLastY = 0;
  let supportsInstantScroll;

  function setScrollTopInstant(y) {
    if (supportsInstantScroll !== false) {
      try {
        window.scrollTo({ top: y, behavior: 'instant' });
        supportsInstantScroll = true;
        return;
      } catch {
        supportsInstantScroll = false;
      }
    }
    const prevBehavior = root.style.scrollBehavior;
    root.style.scrollBehavior = 'auto';
    window.scrollTo(window.scrollX, y);
    root.style.scrollBehavior = prevBehavior;
  }

  function onQuickScrollKeydown(e) {
    if (e.metaKey || e.ctrlKey || e.altKey || !quickScrollKeys.has(e.key)) return;
    const target = e.target;
    if (target instanceof Element && (target.isContentEditable || target.closest('input, textarea, select'))) return;
    cancelQuickScroll();
  }

  function onQuickScrollVisibility() {
    if (document.hidden) cancelQuickScroll();
  }

  function cancelQuickScroll() {
    if (quickScrollRaf) {
      cancelAnimationFrame(quickScrollRaf);
      quickScrollRaf = 0;
    }
    if (!quickScrollActive) return;
    quickScrollActive = false;
    window.removeEventListener('wheel', cancelQuickScroll, quickScrollCaptureOpts);
    window.removeEventListener('touchstart', cancelQuickScroll, quickScrollCaptureOpts);
    window.removeEventListener('keydown', onQuickScrollKeydown, quickScrollCaptureOpts);
    window.removeEventListener('popstate', cancelQuickScroll);
    window.removeEventListener('hashchange', cancelQuickScroll);
    window.removeEventListener('pagehide', cancelQuickScroll);
    document.removeEventListener('visibilitychange', onQuickScrollVisibility);
  }

  function getScrollTopOffset(target) {
    const rootStyle = window.getComputedStyle(root);
    const scrollPaddingTop = parseFloat(rootStyle.scrollPaddingTop) || 0;
    const scrollMarginTop = target ? (parseFloat(window.getComputedStyle(target).scrollMarginTop) || 0) : 0;
    let fixedTop = 0;
    const adminBar = document.getElementById('wpadminbar');
    if (adminBar) {
      const adminStyle = window.getComputedStyle(adminBar);
      const adminRect = adminBar.getBoundingClientRect();
      if (adminStyle.position === 'fixed' && adminStyle.display !== 'none' &&
          adminStyle.visibility !== 'hidden' && adminRect.height > 0 && adminRect.bottom > 0) {
        fixedTop = adminRect.bottom;
      }
    }
    if (header) {
      const headerStyle = window.getComputedStyle(header);
      const headerRect = header.getBoundingClientRect();
      if ((headerStyle.position === 'fixed' || headerStyle.position === 'sticky') &&
          headerStyle.display !== 'none' && headerStyle.visibility !== 'hidden' && headerRect.height > 0) {
        const headerBottom = (!header.classList.contains('sl-away') && headerRect.top >= 0)
          ? headerRect.bottom
          : Math.max((parseFloat(headerStyle.top) || 0) + (parseFloat(headerStyle.marginTop) || 0), fixedTop) + headerRect.height;
        if (headerBottom > fixedTop) fixedTop = headerBottom;
      }
    }
    return Math.max(scrollPaddingTop + scrollMarginTop, fixedTop + 12);
  }

  function quickScrollTo(destY, immediate = false) {
    cancelQuickScroll();
    const maxScrollY = Math.max(0, root.scrollHeight - window.innerHeight);
    const targetY = Math.min(maxScrollY, Math.max(0, Math.round(destY)));
    const startY = window.scrollY;
    const delta = targetY - startY;
    if (Math.abs(delta) < 1) {
      if (startY !== targetY) setScrollTopInstant(targetY);
      return;
    }
    if (immediate || quickScrollReducedMotionMQ?.matches || typeof requestAnimationFrame !== 'function') {
      setScrollTopInstant(targetY);
      return;
    }
    const duration = Math.min(340, Math.max(180, Math.round(160 + Math.sqrt(Math.abs(delta)) * 3.2)));
    let startTime = null;
    quickScrollActive = true;
    quickScrollLastY = startY;
    window.addEventListener('wheel', cancelQuickScroll, quickScrollCaptureOpts);
    window.addEventListener('touchstart', cancelQuickScroll, quickScrollCaptureOpts);
    window.addEventListener('keydown', onQuickScrollKeydown, quickScrollCaptureOpts);
    window.addEventListener('popstate', cancelQuickScroll);
    window.addEventListener('hashchange', cancelQuickScroll);
    window.addEventListener('pagehide', cancelQuickScroll);
    document.addEventListener('visibilitychange', onQuickScrollVisibility);

    const step = (now) => {
      quickScrollRaf = 0;
      if (!quickScrollActive) return;
      if (quickScrollReducedMotionMQ?.matches) {
        cancelQuickScroll();
        setScrollTopInstant(targetY);
        return;
      }
      if (Math.abs(window.scrollY - quickScrollLastY) > 3) {
        cancelQuickScroll();
        return;
      }
      if (startTime === null) startTime = now;
      const progress = Math.min(1, Math.max(0, (now - startTime) / duration));
      const eased = 1 - Math.pow(1 - progress, 3);
      const nextY = progress >= 1 ? targetY : Math.round(startY + delta * eased);
      setScrollTopInstant(nextY);
      quickScrollLastY = window.scrollY;
      if (progress >= 1) {
        if (header) reveal();
        cancelQuickScroll();
        return;
      }
      quickScrollRaf = requestAnimationFrame(step);
    };
    quickScrollRaf = requestAnimationFrame(step);
  }

  function quickScrollToTarget(target) {
    if (!target) return;
    const rect = target.getBoundingClientRect();
    const offset = getScrollTopOffset(target);
    quickScrollTo(rect.top + window.scrollY - offset);
  }
  if (tools) {
    const button = toolsAppearanceBtn;
    const topBtn = toolsTopBtn;
    const panel = tools.querySelector('fieldset');
    const key = 'snowlight.scheme';
    const reduceMotionMQ = matchMedia('(prefers-reduced-motion: reduce)');
    function apply(value) {
      const scheme = ['light', 'dark'].includes(value) ? value : 'auto';
      if (scheme === 'auto') delete root.dataset.slScheme;
      else root.dataset.slScheme = scheme;
      const radio = panel?.querySelector('input[type="radio"][value="' + scheme + '"]');
      if (radio) radio.checked = true;
      return scheme;
    }
    function toggle(open, restore = false) {
      if (!button || !panel) return;
      const nextOpen = Boolean(open);
      button.setAttribute('aria-expanded', String(nextOpen));
      panel.hidden = !nextOpen;
      if ('inert' in panel) panel.inert = !nextOpen;
      if (nextOpen) (panel.querySelector(':checked') || panel.querySelector('input[type="radio"]'))?.focus({preventScroll:true});
      else if (restore) button.focus({preventScroll:true});
    }
    let initialScheme = root.dataset.slScheme;
    if (!initialScheme) {
      try { initialScheme = localStorage.getItem(key); } catch {}
    }
    apply(initialScheme);
    if (panel && 'inert' in panel) panel.inert = panel.hidden;
    tools.hidden = false;
    if (button && panel) {
      closeAppearancePanel = () => {
        if (!panel.hidden) toggle(false);
      };
      button.addEventListener('click', () => {
        const opening = panel.hidden;
        if (opening) closeHeaderOverlays?.();
        toggle(opening);
      });
      panel.addEventListener('change', event => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement) || target.name !== 'sl-scheme') return;
        const scheme = apply(target.value);
        try {
          if (scheme === 'auto') localStorage.removeItem(key);
          else localStorage.setItem(key, scheme);
        } catch { /* The in-page choice still works without storage. */ }
      });
      for (const type of ['pointerdown', 'focusin']) {
        document.addEventListener(type, e => {
          if (!panel.hidden && !panel.contains(e.target) && !button.contains(e.target)) toggle(false);
        }, { passive: true });
      }
      tools.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !panel.hidden) {
          e.preventDefault();
          toggle(false, true);
        }
      });
    }
    window.addEventListener('storage', e => {
      if (e.key === key || e.key === null) apply(e.newValue);
    });
    window.addEventListener('pageshow', () => {
      try { apply(localStorage.getItem(key)); } catch { apply(root.dataset.slScheme); }
    });
    if (topBtn) {
      let topVisible = false;
      let topRaf = 0;
      let topThreshold = Math.max(360, Math.round(window.innerHeight * 0.55));
      topBtn.hidden = false;
      if ('inert' in topBtn) topBtn.inert = true;
      function transferTopFocus() {
        const target = header || document.querySelector('main') || document.body;
        if (!target) return;
        const needsTabIndex = !target.matches('a[href], button, input, select, textarea, [tabindex]');
        if (needsTabIndex) {
          target.setAttribute('tabindex', '-1');
          target.addEventListener('blur', () => target.removeAttribute('tabindex'), { once: true });
        }
        target.focus({ preventScroll: true });
      }
      // Watch only the current keyboard control within the tools' footprint.
      // A short link can sit entirely behind a button even after native Tab
      // scrolling. Keep the tool group in tab order; never scroll the article.
      let focusGuard = null;
      function clearFocusGuard() {
        focusGuard?.disconnect();
        focusGuard = null;
        tools.classList.remove('sl-tools--yield');
      }
      function guardFocus(target) {
        if (!narrow.matches || !('IntersectionObserver' in window) ||
            !target.matches(':focus-visible') || !target.closest('main, footer') ||
            !target.matches('a[href], button, input, select, textarea, summary, [role="button"]') ||
            target.closest('dialog, .sl-tools')) return;
        const bounds = tools.getBoundingClientRect();
        const top = topVisible ? topBtn.getBoundingClientRect().top : bounds.top;
        const y = Math.max(0, Math.floor(top) - 6);
        const x = Math.max(0, Math.floor(bounds.left) - 6);
        focusGuard?.disconnect();
        focusGuard = new IntersectionObserver(([entry], observer) => {
          if (focusGuard === observer) tools.classList.toggle('sl-tools--yield', entry.isIntersecting);
        }, { rootMargin: '-' + y + 'px 0px 0px -' + x + 'px' });
        focusGuard.observe(target);
        target.addEventListener('blur', clearFocusGuard, { once: true });
      }
      document.addEventListener('focusin', event => guardFocus(event.target));
      function syncTopVisibility() {
        topRaf = 0;
        const show = window.scrollY > topThreshold;
        if (show === topVisible) return;
        topVisible = show;
        if (!show && (document.activeElement === topBtn || topBtn.contains(document.activeElement))) {
          button?.focus({ preventScroll: true });
        }
        topBtn.classList.toggle('is-visible', show);
        topBtn.setAttribute('aria-hidden', String(!show));
        topBtn.tabIndex = show ? 0 : -1;
        if ('inert' in topBtn) topBtn.inert = !show;
        if (focusGuard) guardFocus(document.activeElement);
      }
      function onTopScroll() {
        if (!topRaf) topRaf = requestAnimationFrame(syncTopVisibility);
      }
      function onTopResize() {
        topThreshold = Math.max(360, Math.round(window.innerHeight * 0.55));
        if (focusGuard) {
          clearFocusGuard();
          guardFocus(document.activeElement);
        }
        onTopScroll();
      }
      syncTopVisibility();
      window.addEventListener('scroll', onTopScroll, { passive: true });
      window.addEventListener('resize', onTopResize, { passive: true });
      window.addEventListener('pageshow', onTopResize);
      topBtn.addEventListener('click', (event) => {
        if (!topVisible) return;
        if (panel && !panel.hidden) toggle(false);
        const wasFocused = document.activeElement === topBtn || topBtn.contains(document.activeElement);
        quickScrollTo(0, reduceMotionMQ.matches);
        // Only keyboard / assistive activation needs a new focus destination.
        if (!event.detail) transferTopFocus();
        else if (wasFocused) topBtn.blur();
      });
    }
  }
  if (!header) return;
  let anchor = window.scrollY;
  let pending = false;
  let syncReadingProgress = null;
  let onReadingChapterChange = null;
  let hideReadingProgress = null;
  function reveal() {
    const wasAway = header.classList.contains('sl-away');
    if (wasAway) header.classList.remove('sl-away');
    anchor = window.scrollY;
    if (wasAway) syncReadingProgress?.(false, false);
  }
  function update() {
    pending = false;
    const y = Math.max(0, window.scrollY);
    const raised = y > 12;
    if (header.classList.contains('sl-raised') !== raised) {
      header.classList.toggle('sl-raised', raised);
    }
    if (!narrow.matches || y < 96 || quickScrollActive || header.querySelector(':focus-visible') ||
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
    syncReadingProgress?.(true, false);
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
  const isRefInner = header.classList.contains('site-header--reference-inner');
  let navViewportBound = false;
  let navReturnY = null;
  function restoreNavScroll() {
    if (navReturnY !== null && Math.abs(window.scrollY - navReturnY) > 1) {
      setScrollTopInstant(navReturnY);
    }
  }
  // Let the browser follow same-document links after releasing the drawer's
  // scroll lock. Never restore the previous position over a fragment jump.
  siteNav?.addEventListener('click', e => {
    if (!navViewportBound || e.defaultPrevented || e.button !== 0 ||
        e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const link = e.target.closest('a[href]');
    if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    if (typeof link.href === 'string' && link.href.includes('#') && link.href.split('#')[0] === location.href.split('#')[0]) {
      navReturnY = null;
      closeHeaderOverlays();
    }
  });

  let navViewportRaf = 0;
  let navVvOffsetApplied = 0;
  let lastNavMaxH = '';
  let lastHeaderMaxH = '';
  let lastNavVvTop = '';
  let lastNavSafeBottom = '';
  function clearNavViewportVars() {
    if (navViewportRaf) {
      cancelAnimationFrame(navViewportRaf);
      navViewportRaf = 0;
    }
    navVvOffsetApplied = 0;
    if (lastNavMaxH) {
      header.style.removeProperty('--sl-nav-max-h');
      lastNavMaxH = '';
    }
    if (lastHeaderMaxH) {
      header.style.removeProperty('--sl-nav-header-max-h');
      lastHeaderMaxH = '';
    }
    if (lastNavVvTop) {
      header.style.removeProperty('--sl-nav-vv-top');
      lastNavVvTop = '';
    }
    if (lastNavSafeBottom) {
      header.style.removeProperty('--sl-nav-safe-bottom');
      lastNavSafeBottom = '';
    }
    header.classList.remove('sl-ref-vv-shifted');
  }
  function syncNavViewport() {
    navViewportRaf = 0;
    if (!isRefHome || desktopMenu.matches || !navToggle?.checked) {
      clearNavViewportVars();
      return;
    }
    const vv = window.visualViewport;
    const scale = vv ? vv.scale : 1;
    if (vv && Number.isFinite(scale) && scale > 1.05) {
      clearNavViewportVars();
      return;
    }
    const vvHeight = vv ? vv.height : window.innerHeight;
    const vvOffsetTop = vv ? Math.max(0, vv.offsetTop) : 0;
    if (!Number.isFinite(vvHeight) || vvHeight <= 0) return;

    const headerRect = header.getBoundingClientRect();
    // Measure the drawer in layout coordinates, without the opening
    // animation's translateY. The pill is its positioned parent.
    const drawerInset = isRefInner && siteNav
      ? siteNav.offsetTop + (siteNav.offsetParent?.getBoundingClientRect().top ?? headerRect.top) - headerRect.top
      : 0;
    const baseHeaderTop = headerRect.top - navVvOffsetApplied;
    const desiredVvOffset = Math.max(0, Math.round(vvOffsetTop - Math.max(0, baseHeaderTop)));
    const effectiveHeaderTopInVV = (baseHeaderTop + desiredVvOffset) - vvOffsetTop;

    const nextVvTop = desiredVvOffset > 0 ? desiredVvOffset + 'px' : '';
    if (nextVvTop !== lastNavVvTop) {
      lastNavVvTop = nextVvTop;
      navVvOffsetApplied = desiredVvOffset;
      if (nextVvTop) {
        header.style.setProperty('--sl-nav-vv-top', nextVvTop);
        header.classList.add('sl-ref-vv-shifted');
      } else {
        header.style.removeProperty('--sl-nav-vv-top');
        header.classList.remove('sl-ref-vv-shifted');
      }
    } else {
      navVvOffsetApplied = desiredVvOffset;
    }

    if (vv && vvHeight >= window.innerHeight - 2 && !vvOffsetTop) restoreNavScroll();
    const kbOpen = Boolean(vv && (window.innerHeight - vvHeight) > 120);
    const nextSafeBottom = kbOpen ? '0px' : '';
    if (nextSafeBottom !== lastNavSafeBottom) {
      lastNavSafeBottom = nextSafeBottom;
      if (nextSafeBottom) header.style.setProperty('--sl-nav-safe-bottom', nextSafeBottom);
      else header.style.removeProperty('--sl-nav-safe-bottom');
    }

    if (isRefInner) {
      const navAvailable = Math.max(44, Math.floor(vvHeight - effectiveHeaderTopInVV - drawerInset - 10));
      const nextNavMaxH = navAvailable + 'px';
      if (nextNavMaxH !== lastNavMaxH) {
        lastNavMaxH = nextNavMaxH;
        header.style.setProperty('--sl-nav-max-h', nextNavMaxH);
      }
    } else {
      const headerAvailable = Math.max(88, Math.floor(vvHeight - Math.max(0, effectiveHeaderTopInVV)));
      const nextHeaderMaxH = headerAvailable + 'px';
      if (nextHeaderMaxH !== lastHeaderMaxH) {
        lastHeaderMaxH = nextHeaderMaxH;
        header.style.setProperty('--sl-nav-header-max-h', nextHeaderMaxH);
      }
    }
  }
  function scheduleNavViewport() {
    if (!navViewportBound || navViewportRaf) return;
    navViewportRaf = requestAnimationFrame(syncNavViewport);
  }
  function bindNavViewport() {
    if (navViewportBound) {
      scheduleNavViewport();
      return;
    }
    cancelQuickScroll();
    navReturnY = window.scrollY;
    root.classList.add('sl-menu-open');
    if (tools) tools.inert = true;
    navViewportBound = true;
    if (window.visualViewport) {
      window.visualViewport.addEventListener('resize', scheduleNavViewport, { passive: true });
      window.visualViewport.addEventListener('scroll', scheduleNavViewport, { passive: true });
    }
    window.addEventListener('resize', scheduleNavViewport, { passive: true });
    window.addEventListener('orientationchange', scheduleNavViewport, { passive: true });
    scheduleNavViewport();
  }
  function unbindNavViewport() {
    if (navViewportBound) {
      navViewportBound = false;
      root.classList.remove('sl-menu-open');
      if (tools) tools.inert = false;
      restoreNavScroll();
      navReturnY = null;
      if (window.visualViewport) {
        window.visualViewport.removeEventListener('resize', scheduleNavViewport);
        window.visualViewport.removeEventListener('scroll', scheduleNavViewport);
      }
      window.removeEventListener('resize', scheduleNavViewport);
      window.removeEventListener('orientationchange', scheduleNavViewport);
    }
    clearNavViewportVars();
  }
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
    if (navOpen) {
      closeAppearancePanel?.();
    }
    if (!desktopMenu.matches) {
      for (const entry of menuEntries) {
        if (!navOpen) entry.item.classList.remove('sl-submenu-open', 'sl-submenu-dismissed');
        syncMenuEntry(entry);
      }
    }
    if (navOpen) {
      hideReadingProgress?.();
      reveal();
      bindNavViewport();
    } else {
      unbindNavViewport();
    }
  }
  closeHeaderOverlays = () => {
    if (accountDetails?.open) {
      accountDetails.open = false;
    }
    if (isRefHome && navToggle?.checked) {
      navToggle.checked = false;
      syncRefNavState();
    }
  };
  header.addEventListener('keydown', e => {
    if (e.key !== 'Escape' || e.defaultPrevented || e.isComposing || e.keyCode === 229) return;
    if (tools && !tools.querySelector('fieldset')?.hidden) return;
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
    if (e.key !== 'Escape' || e.defaultPrevented || e.isComposing || e.keyCode === 229 || header.contains(e.target)) return;
    if (!desktopMenu.matches) {
      // Dismissing a virtual keyboard can leave focus on the document.
      if (navViewportBound && navToggle?.checked && !document.querySelector('dialog[open]')) {
        e.preventDefault();
        closeHeaderOverlays();
        navToggle.focus({ preventScroll: true });
        reveal();
      }
      return;
    }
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
    // Native label activation scrolls the clipped checkbox into view before change.
    header.querySelector('label.site-nav-toggle')?.addEventListener('click', e => {
      if (desktopMenu.matches || e.defaultPrevented || e.target === navToggle || navToggle.disabled) return;
      e.preventDefault();
      navToggle.focus({ preventScroll: true });
      navToggle.click();
    });
    // This is a disclosure, not a modal. Let Tab leave in either direction,
    // releasing the scroll lock before the browser reveals the new focus.
    document.addEventListener('focusin', e => {
      if (!navViewportBound || e.target === navToggle || siteNav?.contains(e.target)) return;
      if (!header.contains(e.target)) navReturnY = null;
      navToggle.checked = false;
      syncRefNavState();
    });
    navToggle.addEventListener('change', syncRefNavState);
    syncRefNavState();
  }
  if (accountDetails) {
    // A discrete exit keeps the closing frame painted. Remove it from the
    // focus order as soon as the native disclosure changes, even on reversal.
    const panel = accountDetails.querySelector('.sl-ref-account__panel');
    if (panel && 'inert' in panel) {
      const syncPanel = () => { panel.inert = !accountDetails.open; };
      new MutationObserver(syncPanel).observe(accountDetails, {attributes:true, attributeFilter:['open']});
      syncPanel();
      accountDetails.classList.add('sl-account-motion');
    }
    // Only mouse previews expire. A click pins the same disclosure.
    let preview = false;
    let leaveTimer;
    accountDetails.addEventListener('pointerenter', e => {
      if (e.pointerType !== 'mouse' || !desktopMenu.matches) return;
      clearTimeout(leaveTimer);
      // A hover preview must not compete with an explicit appearance choice.
      if (accountDetails.open || toolsAppearanceBtn?.getAttribute('aria-expanded') === 'true') return;
      preview = true;
      accountDetails.open = true;
    });
    accountDetails.addEventListener('pointerleave', e => {
      if (!preview || e.pointerType !== 'mouse') return;
      leaveTimer = setTimeout(() => {
        if (preview && !accountDetails.contains(document.activeElement)) accountDetails.open = false;
      }, 220);
    });
    // Focusing an action in the popover takes over from mouse preview.
    // Summary focus also occurs before a pointer click; keep that click to pin.
    accountDetails.addEventListener('focusin', e => {
      if (!accountSummary?.contains(e.target)) {
        preview = false;
        clearTimeout(leaveTimer);
      }
    });
    accountSummary?.addEventListener('click', e => {
      if (preview && accountDetails.open) {
        e.preventDefault();
        preview = false;
      }
    });
    desktopMenu.addEventListener('change', () => {
      if (preview) accountDetails.open = false;
    });
    accountDetails.addEventListener('toggle', () => {
      if (!accountDetails.open) {
        preview = false;
        clearTimeout(leaveTimer);
      } else {
        if (navToggle?.checked) {
          navToggle.checked = false;
          syncRefNavState();
        }
        closeOtherMenus(null);
        hideReadingProgress?.();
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
  window.addEventListener('pagehide', unbindNavViewport);
  window.addEventListener('pageshow', e => { if (e.persisted) syncRefNavState(); });
  window.addEventListener('pageshow', () => { syncRefNavState(); reveal(); update(); });
  const readingArticle = (document.body?.classList.contains('single') && !document.body.classList.contains('home'))
    ? document.querySelector('article.entry > .entry-content')
    : null;
  const readingBrand = readingArticle ? header.querySelector('.site-brand') : null;
  if (readingArticle && readingBrand) {
    const progressChip = document.createElement('span');
    progressChip.className = 'sl-reading-pill-progress';
    progressChip.setAttribute('aria-hidden', 'true');
    readingBrand.append(progressChip);

    const phoneMQ = narrow;
    let rangeStartY = 0;
    let rangeEndY = 1;
    let rangeValid = false;
    let lastPct = -1;
    let shownPct = -1;
    let pendingReveal = false;
    let hasScrolled = false;
    let initialScrollY = window.scrollY;
    let hideTimer = 0;

    const clearHideTimer = () => {
      if (hideTimer) {
        clearTimeout(hideTimer);
        hideTimer = 0;
      }
    };

    hideReadingProgress = () => {
      clearHideTimer();
      progressChip.classList.remove('is-active');
    };

    const scheduleHide = () => {
      clearHideTimer();
      hideTimer = window.setTimeout(() => {
        hideTimer = 0;
        progressChip.classList.remove('is-active');
      }, 1800);
    };

    const measureReadingRange = () => {
      const rect = readingArticle.getBoundingClientRect();
      const top = rect.top + window.scrollY;
      const height = rect.height;
      const viewH = window.innerHeight || 1;
      if (!Number.isFinite(height) || height <= Math.max(240, viewH * 0.65)) {
        rangeValid = false;
        hideReadingProgress();
        return;
      }
      rangeStartY = Math.max(0, top - Math.round(viewH * 0.2));
      rangeEndY = Math.max(rangeStartY + 1, top + height - Math.round(viewH * 0.8));
      rangeValid = true;
    };

    const computeReadingPct = () => {
      if (!rangeValid) return -1;
      const y = Math.max(0, window.scrollY);
      const ratio = (y - rangeStartY) / (rangeEndY - rangeStartY);
      return Math.max(0, Math.min(100, Math.round(ratio * 100)));
    };

    syncReadingProgress = (fromScroll, forceChapter) => {
      if (!narrow.matches || !rangeValid) {
        pendingReveal = false;
        hideReadingProgress();
        return;
      }
      if (navToggle?.checked || accountDetails?.open || header.classList.contains('sl-ref-nav-open')) {
        hideReadingProgress();
        return;
      }
      const y = Math.max(0, window.scrollY);
      if (fromScroll && !hasScrolled && (y >= 48 || Math.abs(y - initialScrollY) >= 16)) {
        hasScrolled = true;
      }
      const pct = computeReadingPct();
      if (pct < 0) {
        hideReadingProgress();
        return;
      }
      const pctChanged = pct !== lastPct;
      if (pctChanged) {
        lastPct = pct;
        progressChip.textContent = pct + '%';
      }
      if (!forceChapter && (!hasScrolled || pct <= 0)) {
        if (!progressChip.classList.contains('is-active')) pendingReveal = false;
        return;
      }
      const shouldShow = forceChapter || pendingReveal || (fromScroll && pctChanged && pct !== shownPct);
      if (!shouldShow) return;
      if (header.classList.contains('sl-away') && phoneMQ.matches) {
        pendingReveal = true;
        clearHideTimer();
        progressChip.classList.remove('is-active');
        return;
      }
      if (pct <= 0 && !forceChapter) return;
      pendingReveal = false;
      shownPct = pct;
      progressChip.textContent = pct + '%';
      progressChip.classList.add('is-active');
      scheduleHide();
    };

    onReadingChapterChange = () => {
      syncReadingProgress(false, true);
    };

    const remeasureReading = () => {
      measureReadingRange();
      syncReadingProgress(false, false);
    };

    measureReadingRange();
    window.addEventListener('resize', remeasureReading, { passive: true });
    window.addEventListener('load', remeasureReading, { once: true });
    window.addEventListener('pageshow', () => {
      initialScrollY = window.scrollY;
      remeasureReading();
    });
    window.addEventListener('pagehide', clearHideTimer);
    if ('ResizeObserver' in window) new ResizeObserver(remeasureReading).observe(readingArticle);
    if (typeof narrow.addEventListener === 'function') {
      narrow.addEventListener('change', () => {
        if (!narrow.matches) {
          pendingReveal = false;
          hideReadingProgress();
        } else {
          remeasureReading();
        }
      });
    }
  }

  update();
  root.classList.add('sl-enhanced');

  // The server always renders visible cards. Never replay on history restoration.
  const motion = matchMedia('(prefers-reduced-motion: no-preference)');
  const nextCover = document.querySelector('.sl-fullscreen-cover-next[href="#content"]');
  if (nextCover) {
    const isCoverTargetVisible = (el) => {
      if (!el || !el.isConnected || el.hidden || el.closest('[hidden], [inert]')) return false;
      const style = window.getComputedStyle(el);
      if (style.display === 'none' || style.visibility === 'hidden' || style.visibility === 'collapse') return false;
      const rect = el.getBoundingClientRect();
      return rect.width > 0 && rect.height > 0;
    };
    const resolveCoverTarget = () => {
      const selectors = ['.listing-header .listing-title', '.post-grid', '.listing-empty', '#content'];
      for (const selector of selectors) {
        for (const candidate of document.querySelectorAll(selector)) {
          if (isCoverTargetVisible(candidate)) return candidate;
        }
      }
      return document.getElementById('content');
    };
    const getCoverScrollOffset = () => {
      const vv = window.visualViewport;
      const vvTop = vv && Number.isFinite(vv.offsetTop) ? Math.max(0, vv.offsetTop) : 0;
      let fixedTop = vvTop;
      const adminBar = document.getElementById('wpadminbar');
      if (adminBar) {
        const adminStyle = window.getComputedStyle(adminBar);
        const adminRect = adminBar.getBoundingClientRect();
        if (adminStyle.position === 'fixed' && adminStyle.display !== 'none' &&
            adminStyle.visibility !== 'hidden' && adminRect.height > 0 && adminRect.bottom > 0) {
          fixedTop = Math.max(fixedTop, adminRect.bottom);
        }
      }
      if (header) {
        const headerStyle = window.getComputedStyle(header);
        const headerRect = header.getBoundingClientRect();
        if ((headerStyle.position === 'fixed' || headerStyle.position === 'sticky') &&
            headerStyle.display !== 'none' && headerStyle.visibility !== 'hidden' && headerRect.height > 0) {
          const pill = header.querySelector('.site-header__inner') || header;
          const pillRect = pill.getBoundingClientRect();
          const cssTop = (parseFloat(headerStyle.top) || 0) + (parseFloat(headerStyle.marginTop) || 0);
          const restingTop = Math.max(cssTop, fixedTop);
          const pillOffset = pillRect.height > 0 ? (pillRect.bottom - headerRect.top) : headerRect.height;
          const isAway = header.classList.contains('sl-away') || headerRect.top < -1;
          const isUnstuckSticky = headerStyle.position === 'sticky' && headerRect.top > restingTop + 1;
          const headerBottom = (isAway || isUnstuckSticky)
            ? restingTop + Math.max(headerRect.height, pillOffset)
            : Math.max(headerRect.bottom, pillRect.bottom);
          if (headerBottom > fixedTop) fixedTop = headerBottom;
        }
      }
      return Math.ceil(fixedTop + 12);
    };
    const focusCoverTarget = (target) => {
      if (!target) return;
      if (!target.hasAttribute('tabindex') &&
          !target.matches('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), summary')) {
        target.setAttribute('tabindex', '-1');
        target.addEventListener('blur', () => target.removeAttribute('tabindex'), { once: true });
      }
      target.focus({ preventScroll: true });
    };
    nextCover.addEventListener('click', (e) => {
      if (e.defaultPrevented || e.button !== 0 ||
          e.metaKey || e.ctrlKey || e.altKey || e.shiftKey) return;
      const target = resolveCoverTarget();
      if (!target) return;
      e.preventDefault();
      const targetHash = target.id ? '#' + encodeURIComponent(target.id) : '#content';
      if (location.hash !== targetHash) {
        try {
          history.pushState(history.state, '', location.href.split('#')[0] + targetHash);
        } catch {}
      }
      closeHeaderOverlays?.();
      focusCoverTarget(target);
      const destY = target.getBoundingClientRect().top + window.scrollY - getCoverScrollOffset();
      quickScrollTo(destY);
      if (!quickScrollActive) reveal();
    });
  }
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
  const navDelay = 320;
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

  // Editorial reading outline for long single posts (>=4 eligible visible H1–H3 headings).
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
      // Keep existing 64-code-unit anchors, but never split a surrogate pair
      // at the boundary (encodeURIComponent would abort the entire outline).
      return cleaned ? 'section-' + cleaned.slice(0, 64).replace(/[\uD800-\uDBFF]$/, '') : 'section-' + index;
    }

    const assignedIds = new Set();
    const tocItems = [];
    let generatedIndex = 0;

    for (const heading of entryContent.querySelectorAll('h1, h2, h3')) {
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
        level: Number(heading.tagName.slice(1))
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
      let railCurrentPending = false;

      function setActiveTocIndex(nextIndex) {
        if (nextIndex === activeTocIndex) return;
        const hadActive = activeTocIndex >= 0;
        if (hadActive) {
          tocLinks[activeTocIndex]?.removeAttribute('aria-current');
          clonedTocLinks?.[activeTocIndex]?.removeAttribute('aria-current');
        }
        activeTocIndex = nextIndex;
        if (activeTocIndex >= 0) {
          tocLinks[activeTocIndex]?.setAttribute('aria-current', 'location');
          clonedTocLinks?.[activeTocIndex]?.setAttribute('aria-current', 'location');
          if (hadActive) onReadingChapterChange?.();
          railCurrentPending = true;
          if (desktopToc.matches) queueRailPosition();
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

      const pushTocHash = (link) => {
        const nextHash = link.getAttribute('href');
        if (!nextHash || nextHash.length <= 1) return;
        const nextRaw = nextHash.slice(1);
        let currentDecoded = location.hash.slice(1);
        let nextDecoded = nextRaw;
        try { currentDecoded = decodeURIComponent(currentDecoded); } catch {}
        try { nextDecoded = decodeURIComponent(nextRaw); } catch {}
        if (location.hash.length > 1 && currentDecoded === nextDecoded) return;
        try {
          history.pushState(history.state, '', location.href.split('#')[0] + nextHash);
        } catch {}
      };

      let pendingTocFocusTimer = 0;
      const focusTocTarget = (target) => {
        if (!target) return;
        if (pendingTocFocusTimer) {
          clearTimeout(pendingTocFocusTimer);
          pendingTocFocusTimer = 0;
        }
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
          pendingTocFocusTimer = setTimeout(() => {
            pendingTocFocusTimer = 0;
            if (target.isConnected && document.activeElement !== target) {
              target.focus({ preventScroll: true });
            }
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
          e.preventDefault();
          const idx = tocIdToIndex.get(target.id);
          if (idx !== undefined) setActiveTocIndex(idx);
          pushTocHash(link);
          focusTocTarget(target);
          quickScrollToTarget(target);
        }
      });

      var isSingleToc = Boolean(
        document.body &&
        document.body.classList.contains('single') &&
        !document.body.classList.contains('home')
      );
      var sourceTocNav = toc.querySelector('nav');
      var tocDialog = typeof HTMLDialogElement === 'function' ? document.createElement('dialog') : null;
      if (
        isSingleToc &&
        tools &&
        toolsAppearanceBtn &&
        sourceTocNav &&
        tocDialog &&
        typeof tocDialog.showModal === 'function' &&
        typeof window.matchMedia === 'function' &&
        sourceTocNav.querySelectorAll('a[href^="#"]').length >= 4
      ) {
        var tocMq = window.matchMedia('(width < 960px)');
        var tocTrigger = document.createElement('button');
        tocTrigger.type = 'button';
        tocTrigger.className = 'sl-tools__btn toc-dialog-trigger';
        tocTrigger.setAttribute('aria-haspopup', 'dialog');
        tocTrigger.setAttribute('aria-expanded', 'false');
        tocTrigger.setAttribute('aria-label', t('tocAriaLabel', '文章目录'));
        tocTrigger.title = t('tocTitle', '目录');
        tocTrigger.hidden = !tocMq.matches;

        var tocIcon = strokeIcon('M4 6h.4M8.6 6H20M4 12h.4M8.6 12H20M4 18h.4M8.6 18H20');
        tocIcon.classList.add('toc-dialog-trigger__icon');
        tocTrigger.append(tocIcon);
        if (toolsTopBtn && toolsTopBtn.parentElement === tools) {
          toolsTopBtn.after(tocTrigger);
        } else {
          toolsAppearanceBtn.before(tocTrigger);
        }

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
        tocCloseBtn.append(closeIcon());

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

        function focusDesktopTocFallback() {
          // A closed inline outline may be thousands of pixels above the
          // current chapter. Restore to the adjacent tool in that case.
          let candidate = toolsAppearanceBtn;
          if (!toc.classList.contains('sl-toc--hidden') && toc.getClientRects().length) {
            const bounds = toc.getBoundingClientRect();
            const top = Math.max(0, header.getBoundingClientRect().bottom, bounds.top);
            const bottom = Math.min(window.innerHeight, bounds.bottom);
            const title = summary.getBoundingClientRect();
            if (title.top >= top && title.bottom <= bottom) candidate = summary;
            const current = toc.open && tocLinks[activeTocIndex];
            if (current) {
              const rect = current.getBoundingClientRect();
              if (rect.top >= Math.max(top, title.bottom) && rect.bottom <= bottom) candidate = current;
            }
          }
          candidate.focus({ preventScroll: true });
        }

        tocTrigger.addEventListener('click', function () {
          if (!tocMq.matches || tocTrigger.hidden || tocDialog.open) return;
          closeAppearancePanel?.();
          closeHeaderOverlays?.();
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
          if (target) {
            e.preventDefault();
          }
          if (tocDialog.open) {
            tocDialog.close();
          }

          if (target) {
            var idx = tocIdToIndex.get(target.id);
            if (idx !== undefined) setActiveTocIndex(idx);
            pushTocHash(link);
            focusTocTarget(target);
            quickScrollToTarget(target);
          }
        });

        tocDialog.addEventListener('close', function () {
          tocTrigger.setAttribute('aria-expanded', 'false');
          var shouldRestore = !skipRestoreTocFocus && tocMq.matches && !tocTrigger.hidden;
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
          tocTrigger.hidden = !e.matches;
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
          // Even in landscape the tracking line must clear a logged-in
          // reader's toolbar and the heading's actual fragment inset.
          const line = Math.max(100, Math.round(window.innerHeight * .25),
            Math.ceil(getScrollTopOffset(tocItems[0].heading)) + 2);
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

      // Measure the text column and wider blocks only on layout changes, never on scroll.
      let railLayoutDirty = true;
      function resizeRail() {
        railLayoutDirty = true;
        queueRailPosition();
      }

      // Only move the outline's own scrollport, never the article. A reader
      // inspecting links by pointer or keyboard owns the rail until they leave.
      function revealRailChapter() {
        if (!railCurrentPending || !toc.open || activeTocIndex < 0 ||
            toc.matches(':hover') || toc.contains(document.activeElement)) return;
        railCurrentPending = false;
        if (toc.scrollHeight <= toc.clientHeight) return;
        const link = tocLinks[activeTocIndex].getBoundingClientRect();
        const top = summary.getBoundingClientRect().bottom + 4;
        const bottom = toc.getBoundingClientRect().bottom - 4;
        if (link.top < top || link.bottom > bottom) {
          toc.scrollTop += link.top - top - Math.max(0, (bottom - top - link.height) / 2);
        }
      }

      function syncRailPosition() {
        rafId = 0;
        if (!desktopToc.matches) {
          if (toc.classList.contains('sl-toc--rail') || toc.classList.contains('sl-toc--hidden')) {
            toc.classList.remove('sl-toc--rail', 'sl-toc--hidden');
          }
          toc.style.removeProperty('--sl-rail-top');
          return;
        }
        if (!toc.classList.contains('sl-toc--rail')) {
          toc.classList.add('sl-toc--rail');
        }
        if (railLayoutDirty) {
          railLayoutDirty = false;
          const center = document.documentElement.clientWidth / 2;
          let extent = 0;
          for (const child of entryContent.children) {
            const box = child.getBoundingClientRect();
            if (box.width) extent = Math.max(extent, center - box.left, box.right - center);
          }
          const offset = Math.ceil(extent + 32) + 'px';
          if (toc.style.getPropertyValue('--sl-rail-offset') !== offset) {
            toc.style.setProperty('--sl-rail-offset', offset);
          }
        }
        const focused = toc.contains(document.activeElement);
        if (!isIntersecting && !focused) {
          if (!toc.classList.contains('sl-toc--hidden')) toc.classList.add('sl-toc--hidden');
          return;
        }
        const rect = entryContent.getBoundingClientRect();
        const adminBar = document.body.classList.contains('admin-bar')
          ? (document.getElementById('wpadminbar')?.offsetHeight || 32)
          : 0;
        const minTop = 88 + adminBar;
        if (!focused && (rect.bottom <= minTop || rect.top >= window.innerHeight - 68)) {
          toc.classList.add('sl-toc--hidden');
          return;
        }
        if (toc.classList.contains('sl-toc--hidden')) {
          toc.classList.remove('sl-toc--hidden');
        }
        const tocHeight = toc.offsetHeight || 0;
        const naturalTop = Math.min(Math.max(rect.top, minTop), rect.bottom - tocHeight);
        const clampedTop = focused && document.activeElement.matches(':focus-visible')
          ? Math.max(minTop, Math.min(naturalTop, window.innerHeight - tocHeight - 24))
          : naturalTop;
        const nextTop = Math.round(clampedTop) + 'px';
        if (toc.style.getPropertyValue('--sl-rail-top') !== nextTop) {
          toc.style.setProperty('--sl-rail-top', nextTop);
        }
        revealRailChapter();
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

      toc.addEventListener('toggle', () => {
        if (toc.open) railCurrentPending = true;
        queueRailPosition();
      });
      toc.addEventListener('focusin', queueRailPosition);
      toc.addEventListener('focusout', queueRailPosition);
      toc.addEventListener('pointerleave', () => {
        if (railCurrentPending && desktopToc.matches) queueRailPosition();
      });
      window.addEventListener('scroll', onRailScroll, { passive: true });
      window.addEventListener('resize', resizeRail);
      if ('ResizeObserver' in window) new ResizeObserver(resizeRail).observe(entryContent);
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
    return Boolean(panel && !panel.hidden);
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

  const openerIcon = strokeIcon('M17.25 10.5a6.75 6.75 0 1 1-13.5 0 6.75 6.75 0 1 1 13.5 0ZM15.5 15.5l4.75 4.75');
  openerIcon.classList.add('sl-search-open__icon');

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
  closeBtn.append(closeIcon());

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

(function () {
  'use strict';

  if (!('IntersectionObserver' in window)) return;

  const pending = 'sl-img-pending';
  const reveal = 'sl-img-reveal';
  const selector = [
    '.site-hero img', '.entry-page-reading__image', '.entry-page-editorial__image', '.sl-wallpaper-stage__image', '.entry-hero__image',
    '.post-card__image', '.sl-showcase-card__image', '.entry-content img',
    '.comment-content img', '.comment-body img', '.sl-comment-body img'
  ].join(',');
  const timers = new Map();
  const frames = new WeakMap();
  const deferred = new WeakSet();
  const reduced = matchMedia('(prefers-reduced-motion: reduce), (forced-colors: active)');

  function stop(img) {
    clearTimeout(timers.get(img));
    timers.delete(img);
    if (!img.classList.contains(pending)) return;
    img.classList.remove(pending);
    const frame = frames.get(img);
    if (frame) {
      frames.delete(img);
      if (!frame.querySelector('img.' + pending)) frame.classList.remove('sl-frame-wait');
    }
  }

  function eligible(img) {
    return !img.complete && img.isConnected && !document.hidden && !img.hidden &&
      !img.closest('[inert], [data-sl-slide][aria-hidden="true"], .sl-iv, .avatar, .emoji, .wp-smiley') &&
      (img.currentSrc || img.src || img.srcset);
  }

  const io = new IntersectionObserver(entries => {
    for (const entry of entries) {
      const img = entry.target;
      if (!eligible(img)) {
        stop(img);
        io.unobserve(img);
      } else if (!entry.isIntersecting || !entry.intersectionRatio) {
        if (entry.boundingClientRect.top >= innerHeight) deferred.add(img);
        stop(img);
      } else if (!timers.has(img) && !img.classList.contains(pending)) {
        timers.set(img, setTimeout(() => {
          timers.delete(img);
          if (eligible(img) && img.clientWidth >= 32 && img.clientHeight >= 32) {
            img.classList.add(pending);
            const frame = img.closest('.post-card__media,.entry-hero__media,.entry-page-reading__media,.entry-page-editorial__media,.sl-showcase-card__media,figure.wp-block-image,.sl-wallpaper-stage,.site-hero--cinematic,.sl-hero-carousel__slide');
            if (frame) {
              frames.set(img, frame);
              frame.classList.add('sl-frame-wait');
            }
          }
        }, 350));
      }
    }
  }, {threshold: [0, 0.001]});

  function track(img) {
    if (eligible(img)) io.observe(img);
  }

  function settle(event) {
    const img = event.target;
    if (img.tagName !== 'IMG' || !img.complete) return;
    const delayed = img.classList.contains(pending);
    io.unobserve(img);
    if (!delayed && !timers.has(img)) return;
    stop(img);
    // Never fade the first viewport, a cover, or a high-priority image.
    if (event.type === 'load' && delayed && deferred.has(img) && !reduced.matches &&
        img.fetchPriority !== 'high' && !img.closest('.site-hero,.entry-header,.sl-wallpaper-stage')) {
      img.classList.add(reveal);
      setTimeout(() => img.classList.remove(reveal), 260);
    }
  }

  function refresh(img) {
    io.unobserve(img);
    stop(img);
    img.classList.remove(reveal);
    if (img.matches(selector)) track(img);
  }

  function visit(node) {
    if (node.nodeType !== 1) return;
    if (node.tagName === 'IMG') refresh(node);
    else node.querySelectorAll('img').forEach(refresh);
  }

  // Only watch content regions. Recheck changed nodes, not the full document.
  const changes = new MutationObserver(records => {
    for (const record of records) {
      if (record.type === 'attributes') {
        const target = record.target;
        if (target.tagName === 'IMG') refresh(target);
        else if (target.tagName === 'SOURCE' && target.parentElement?.tagName === 'PICTURE') visit(target.parentElement);
        else if (target.hasAttribute('data-sl-slide')) visit(target);
      } else {
        record.removedNodes.forEach(visit);
        record.addedNodes.forEach(visit);
      }
    }
  });

  function pause() {
    changes.disconnect();
    io.disconnect();
    timers.forEach(id => clearTimeout(id));
    timers.clear();
    document.querySelectorAll('img.' + pending).forEach(stop);
  }

  function resume() {
    if (document.hidden) return;
    for (const img of document.images) {
      if (!img.complete && img.matches(selector)) track(img);
    }
    document.querySelectorAll('main, .site-hero, .sl-wallpaper-stage, #comments, .post-grid, .entry-content, .entry-header').forEach(region => {
      changes.observe(region, {
        childList: true, subtree: true, attributes: true,
        attributeFilter: ['src', 'srcset', 'data-slide-state', 'inert', 'aria-hidden']
      });
    });
  }

  document.addEventListener('load', settle, true);
  document.addEventListener('error', settle, true);
  window.addEventListener('pagehide', pause);
  window.addEventListener('pageshow', e => { if (e.persisted) resume(); });
  document.addEventListener('visibilitychange', () => document.hidden ? pause() : resume());
  // Leave initial parsing and fast image paints alone.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => setTimeout(resume, 100), {once:true});
  } else {
    setTimeout(resume, 100);
  }
}());
