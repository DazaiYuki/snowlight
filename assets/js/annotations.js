/*! Snowlight glossary inline annotations. Dependency-free progressive enhancement. */
(function () {
  'use strict';
  window.__slCdnRan = window.__slCdnRan || {};
  if (window.__slCdnRan['snowlight-annotations']) return;
  window.__slCdnRan['snowlight-annotations'] = 1;

  var doc = document;
  var win = window;
  var MAX_TERMS = 20;
  var MAX_NODES = 3000;
  var MAX_TERM_LEN = 40;
  var MARGIN = 8;
  var GAP = 8;
  var WORD = /[A-Za-z0-9_]/;
  var SKIP = [
    'a', 'button', 'input', 'textarea', 'select', 'option', 'label', 'pre', 'code', 'kbd', 'samp',
    'script', 'style', 'noscript', 'template', 'svg', 'img', 'iframe', 'figure', 'details', 'dialog',
    'nav', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
    '[role=heading]', '[role=button]', '[role=link]', '[role=dialog]', '[role=tooltip]', '[role=navigation]',
    '[hidden]', '[aria-hidden=true]', '[inert]',
    '[contenteditable]:not([contenteditable=false])',
    '.sl-annotations-glossary', '.sl-ai-summary', '.sl-annotation-term', '.sl-annotation-panel',
    'yukicat-slider', 'picture-compare', '[data-no-lightbox]', '[class*=slider i]', '[class*=compare i]', '[class*=carousel i]', '[class*=swiper i]',
    '[class*=spoiler i]', '[id*=spoiler i]', '[data-spoiler]', '[class*=tooltip i]',
    '#comments', '.comments-area', '.comment-list', '.comment-respond'
  ].join(',');

  var zh = (doc.documentElement.lang || '').toLowerCase().indexOf('zh') === 0;
  var i18n = win.snowlightAnnotationsI18n || {};
  var L = {
    close: String(i18n.close || (zh ? '关闭' : 'Close')),
    explanation: String(i18n.explanation || (zh ? '注解' : 'Explanation'))
  };

  var defs = new WeakMap();
  var mq = win.matchMedia ? win.matchMedia('(max-width: 640px)') : { matches: false };
  var panel, label, title, body, active = null;

  function clean(s) {
    return String(s || '').replace(/\s+/g, ' ').trim();
  }

  function bad(el) {
    var tag=el.localName || ''; return el.matches(SKIP) || /spoiler|slider|carousel|picture-compare/.test(tag);
  }

  function readTerms(glossary) {
    var seen = Object.create(null);
    var out = [];
    var dts = glossary.querySelectorAll('dt');
    for (var i = 0; i < dts.length && out.length < MAX_TERMS; i++) {
      var dd = dts[i].nextElementSibling;
      var t = clean(dts[i].textContent);
      var d = dd && dd.localName === 'dd' ? clean(dd.textContent) : '';
      if (!t || !d || t.length > MAX_TERM_LEN || seen[t]) continue;
      seen[t] = 1;
      out.push({ t: t, d: d });
    }
    return out.sort(function (a, b) { return b.t.length - a.t.length; });
  }

  function collect(root, minLen) {
    var list = [];
    if (bad(root)) return list;
    for (var p = root.parentElement; p && p !== doc.body && p !== doc.documentElement; p = p.parentElement) {
      if (bad(p)) return list;
    }
    var walker = doc.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        if (n.nodeType === 1) return bad(n) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_SKIP;
        return n.nodeValue.length >= minLen && /\S/.test(n.nodeValue) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP;
      }
    });
    while (list.length < MAX_NODES && walker.nextNode()) list.push(walker.currentNode);
    return list;
  }

  function find(s, t) {
    var a = WORD.test(t.charAt(0));
    var z = WORD.test(t.charAt(t.length - 1));
    var i = -1, e;
    while ((i = s.indexOf(t, i + 1)) > -1) {
      e = i + t.length;
      if (a && i && WORD.test(s.charAt(i - 1))) continue;
      if (z && e < s.length && WORD.test(s.charAt(e))) continue;
      return i;
    }
    return -1;
  }

  function makeTerm(item) {
    var b = doc.createElement('button');
    b.type = 'button';
    b.className = 'sl-annotation-term';
    b.textContent = item.t;
    b.setAttribute('aria-haspopup', 'dialog');
    b.setAttribute('aria-expanded', 'false');
    b.setAttribute('aria-label', item.t + ' \u00b7 ' + L.explanation);
    defs.set(b, item);
    return b;
  }

  function annotate(list, items) {
    items.forEach(function (it) {
      for (var i = 0; i < list.length; i++) {
        var node = list[i];
        var at = find(node.nodeValue, it.t);
        if (at < 0) continue;
        var mid = at ? node.splitText(at) : node;
        var after = mid.length > it.t.length ? mid.splitText(it.t.length) : null;
        mid.parentNode.replaceChild(makeTerm(it), mid);
        var add = after ? [after] : [];
        list.splice.apply(list, (at ? [i + 1, 0] : [i, 1]).concat(add));
        break;
      }
    });
  }

  function build() {
    panel = doc.createElement('div');
    panel.className = 'sl-annotation-panel';
    panel.id = 'sl-annotation-panel';
    panel.hidden = true;
    panel.tabIndex = -1;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-modal', 'false');
    panel.setAttribute('aria-labelledby', 'sl-annotation-title');
    panel.setAttribute('aria-describedby', 'sl-annotation-body');

    var head = doc.createElement('div');
    head.className = 'sl-annotation-head';
    var text = doc.createElement('div');
    label = doc.createElement('p');
    label.className = 'sl-annotation-label';
    label.textContent = L.explanation;
    title = doc.createElement('h2');
    title.className = 'sl-annotation-title';
    title.id = 'sl-annotation-title';
    text.appendChild(label);
    text.appendChild(title);

    var x = doc.createElement('button');
    x.type = 'button';
    x.className = 'sl-annotation-close';
    x.setAttribute('aria-label', L.close);
    x.title = L.close;
    var mark = doc.createElement('span');
    mark.setAttribute('aria-hidden', 'true');
    mark.textContent = '\u00d7';
    x.appendChild(mark);
    x.addEventListener('click', function () { close(true); });

    head.appendChild(text);
    head.appendChild(x);
    body = doc.createElement('p');
    body.className = 'sl-annotation-body';
    body.id = 'sl-annotation-body';
    panel.appendChild(head);
    panel.appendChild(body);
    doc.body.appendChild(panel);
  }

  function place() {
    if (!active) return;
    if (!active.isConnected) return close(false);
    if (mq.matches) {
      panel.setAttribute('data-mode', 'sheet');
      panel.style.left = panel.style.top = '';
      return;
    }
    panel.setAttribute('data-mode', 'float');
    var rects = active.getClientRects();
    var r = rects.length ? rects[0] : null;
    var de = doc.documentElement;
    var vw = de.clientWidth, vh = de.clientHeight;
    if (!r || r.bottom < 0 || r.top > vh) return close(false);
    var pw = panel.offsetWidth, ph = panel.offsetHeight;
    var left = Math.min(Math.max(r.left, MARGIN), Math.max(MARGIN, vw - pw - MARGIN));
    var top = r.bottom + GAP;
    if (top + ph > vh - MARGIN) {
      top = r.top - GAP - ph >= MARGIN ? r.top - GAP - ph : Math.max(MARGIN, vh - ph - MARGIN);
    }
    panel.style.left = left + 'px';
    panel.style.top = top + 'px';
  }

  function bind(on) {
    var fn = on ? 'addEventListener' : 'removeEventListener';
    doc[fn]('keydown', onKey);
    doc[fn]('pointerdown', onDown, true);
    win[fn]('scroll', onScroll, { capture: true, passive: true });
    win[fn]('resize', place);
    win[fn]('popstate', dismiss);
    win[fn]('hashchange', dismiss);
    win[fn]('pagehide', dismiss);
    if (win.navigation && win.navigation[fn]) win.navigation[fn]('navigate', dismiss);
  }

  function dismiss() { close(false); }

  function onScroll(e) {
    if (e.target instanceof Node && panel.contains(e.target)) return;
    if (mq.matches && active && active.isConnected) return;
    place();
  }

  function onDown(e) {
    var t = e.target;
    if (panel.contains(t) || (t.closest && t.closest('.sl-annotation-term'))) return;
    close(false);
  }

  function onKey(e) {
    if (!active) return;
    if (e.key === 'Escape') {
      var a = doc.activeElement;
      close(!a || a === doc.body || a === active || panel.contains(a));
    } else if (e.key === 'Tab' && panel.contains(e.target)) {
      if (e.target === panel && !e.shiftKey) return; // allow focus to reach the close button
      e.preventDefault();
      close(true);
    }
  }

  function open(b) {
    if (!panel) build();
    if (active && active !== b) {
      active.setAttribute('aria-expanded', 'false');
      active.removeAttribute('aria-controls');
    }
    var wasOpen = !!active;
    var d = defs.get(b);
    active = b;
    b.setAttribute('aria-expanded', 'true');
    b.setAttribute('aria-controls', panel.id);
    title.textContent = d.t;
    body.textContent = d.d;
    panel.hidden = false;
    panel.scrollTop = 0;
    place();
    if (!active) return;
    if (!wasOpen) bind(true);
    panel.focus({ preventScroll: true });
  }

  function close(restore) {
    if (!active) return;
    var b = active;
    active = null;
    panel.hidden = true;
    b.setAttribute('aria-expanded', 'false');
    b.removeAttribute('aria-controls');
    bind(false);
    if (restore && b.isConnected) b.focus({ preventScroll: true });
  }

  function init() {
    var glossary = doc.querySelector('article .entry-content .sl-annotations-glossary') ||
      doc.querySelector('.entry-content .sl-annotations-glossary');
    var root = glossary && glossary.closest('.entry-content');
    if (!root || root.hasAttribute('data-sl-annotated')) return;
    root.setAttribute('data-sl-annotated', '');

    var items = readTerms(glossary);
    if (!items.length) return;
    var minLen = items[items.length - 1].t.length;
    var list = collect(root, minLen);
    if (!list.length) return;
    annotate(list, items);

    root.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('.sl-annotation-term');
      if (!b || !root.contains(b)) return;
      if (active === b) close(true); else open(b);
    });
  }

  if (doc.readyState === 'loading') doc.addEventListener('DOMContentLoaded', init);
  else init();
}());
