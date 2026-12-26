/* The comment form is moved, not cloned, by core's reply handler. Keep state per form. */
(function () {
  'use strict';

  function init(box) {
    var form = box.closest('form');
    if (!form || box.dataset.ready) return;
    var text = box.dataset;
    var math = text.mode === 'math';
    var widget = box.querySelector('.cf-turnstile');
    var fields = box.querySelector('.sl-captcha__fields');
    var button = box.querySelector('button');
    var label = button.querySelector('span');
    var status = box.querySelector('[role=status]');
    var token = box.querySelector('[name="sl_captcha_token"]');
    var answer = box.querySelector('[name="sl_captcha_answer"]');
    var question = box.querySelector('.sl-captcha__question');
    var serial = 0, expires = 0, timer, pending = false, solved = false;
    var widgetId, compact, observer;
    text.ready = '1';
    token.value = '';
    fields.hidden = false;

    function action(title, disabled) {
      label.textContent = title || '';
      button.hidden = !title;
      button.setAttribute('aria-disabled', String(!!disabled));
    }

    function clear() {
      serial++;
      clearTimeout(timer);
      pending = solved = false;
      token.value = '';
      expires = 0;
      if (answer) answer.value = '';
      if (math) {
        question.textContent = '';
        answer.disabled = true;
        answer.removeAttribute('aria-invalid');
      }
      if (widget) widget.dataset.cdata = text.post;
      if (widgetId != null) {
        try { window.turnstile.remove(widgetId); } catch (e) {}
        widgetId = null;
      }
    }

    function fail(message) {
      clear();
      text.state = 'error';
      status.textContent = message || text.error;
      action(math && message === text.stale ? text.new : text.retry);
    }

    function checkExpiry() {
      if (expires && Date.now() >= expires) fail(math ? text.stale : text.expired);
    }

    function renderWidget() {
      if (!widget || !token.value || widgetId != null) return;
      if (!window.turnstile || !window.turnstile.render) return;
      var id = serial;
      compact = fields.clientWidth < 302;
      widget.dataset.cdata = text.post + '_' + token.value;
      var scheme = document.documentElement.dataset.slScheme;
      function failed(message) {
        if (id === serial) fail(message);
        return true;
      }
      try {
        clearTimeout(timer);
        timer = setTimeout(checkExpiry, Math.max(0, expires - Date.now()));
        pending = false;
        text.state = 'ready';
        status.textContent = '';
        action('');
        var rendered = window.turnstile.render(widget, {
          sitekey: widget.dataset.sitekey, action: 'snowlight_comment', cData: widget.dataset.cdata,
          size: compact ? 'compact' : 'normal', theme: scheme === 'dark' || scheme === 'light' ? scheme : 'auto',
          retry: 'never', 'refresh-expired': 'manual', 'refresh-timeout': 'manual',
          callback: function (value) {
            if (id !== serial || !value) return;
            solved = true;
            status.textContent = '';
          },
          'expired-callback': function () { failed(text.expired); },
          'timeout-callback': function () { failed(text.expired); },
          'error-callback': function () { return failed(text.error); },
          'unsupported-callback': function () { failed(text.error); }
        });
        if (id === serial) widgetId = rendered;
        else if (rendered != null) window.turnstile.remove(rendered);
      } catch (e) { failed(text.error); }
    }

    // Only a user retry can reload a failed, explicitly enqueued Turnstile script.
    function watchScript(retry) {
      var script = document.getElementById('snowlight-turnstile-js');
      if (!script || window.turnstile) return;
      if (retry && script.src === 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit') {
        var replacement = document.createElement('script');
        replacement.id = script.id;
        replacement.src = script.src;
        replacement.async = true;
        if (script.nonce) replacement.nonce = script.nonce;
        script.replaceWith(replacement);
        script = replacement;
      }
      script.addEventListener('load', renderWidget, {once: true});
      script.addEventListener('error', function () {
        if (pending && !window.turnstile) fail();
      }, {once: true});
    }

    async function request(retry) {
      if (pending) return;
      if (observer) observer.disconnect();
      clear();
      var id = serial;
      var start = Date.now();
      pending = true;
      text.state = 'busy';
      action(widget ? '' : math ? text.new : text.verify, true);
      status.textContent = math ? text.loading : text.busy;
      var controller = new AbortController();
      timer = setTimeout(function () { controller.abort(); }, 12000);
      try {
        if (widget) watchScript(retry);
        var body = new URLSearchParams({action: 'snowlight_captcha', post_id: text.post});
        var response = await fetch(text.url, {
          method: 'POST', body: body, credentials: 'same-origin', mode: 'same-origin',
          redirect: 'error', cache: 'no-store', signal: controller.signal
        });
        var result = await response.json();
        if (serial !== id) return;
        clearTimeout(timer);
        var data = result && result.data;
        if (!response.ok || !result.success || !data || typeof data.token !== 'string' || !data.token ||
            (math && (typeof data.question !== 'string' || !data.question))) {
          fail(data && typeof data.message === 'string' ? data.message : text.error);
          return;
        }
        expires = start + Math.min(300, Number(data.ttl) || 300) * 1000;
        token.value = data.token;
        if (widget) {
          timer = setTimeout(fail, Math.max(0, Math.min(12000, expires - Date.now())));
          renderWidget();
          return;
        }
        pending = false;
        timer = setTimeout(checkExpiry, Math.max(0, expires - Date.now()));
        text.state = 'ready';
        status.textContent = '';
        if (math) {
          question.textContent = data.question;
          answer.disabled = false;
          action(text.new);
          if (document.activeElement === button) answer.focus();
        } else {
          answer.value = '1';
          action(text.verified, true);
          status.textContent = text.verified;
        }
      } catch (e) { if (id === serial) fail(); }
    }

    button.addEventListener('click', function () {
      if (button.getAttribute('aria-disabled') !== 'true') request(true);
    });
    if (math) answer.addEventListener('input', function () {
      answer.value = answer.value.replace(/[０-９]/g, function (n) { return String(n.charCodeAt(0) - 65296); });
      answer.removeAttribute('aria-invalid');
      status.textContent = '';
    });
    form.addEventListener('submit', function (event) {
      checkExpiry();
      var response = widget && widget.querySelector('[name="cf-turnstile-response"]');
      var active = token.value && !pending;
      if (active && (widget ? solved && response && response.value :
          math ? /^[0-9]{1,2}$/.test(answer.value) : answer.value === '1')) return;
      event.preventDefault();
      if (active && math) {
        status.textContent = text.missing;
        answer.setAttribute('aria-invalid', 'true');
        answer.focus();
      } else {
        if (!status.textContent) status.textContent = text.required;
        (button.hidden ? (widget && widget.querySelector('iframe')) || status : button).focus();
      }
    });
    window.addEventListener('pageshow', checkExpiry);
    document.addEventListener('visibilitychange', checkExpiry);
    if (!math && !widget) {
      action(text.verify);
      return;
    }
    function start() { if (!serial) request(false); }
    if (math) action(text.new);
    if (window.IntersectionObserver) {
      observer = new IntersectionObserver(function (entries) {
        if (entries.some(function (e) { return e.isIntersecting; })) start();
      }, {rootMargin: '180px'});
      observer.observe(form);
      form.addEventListener('focusin', start, {once: true});
    } else start();
    if (!widget) return;

    // Reconnect only the embedded frame if core moves an unfinished challenge.
    var respond = form.closest('#respond') || form;
    var parent = respond.parentNode;
    function reflow() {
      var moved = parent !== respond.parentNode;
      parent = respond.parentNode;
      if (widgetId == null || !token.value || !fields.clientWidth) return;
      if ((moved && !solved) || (!compact && fields.clientWidth < 302)) {
        serial++;
        try { window.turnstile.remove(widgetId); } catch (e) { fail(); return; }
        widgetId = null;
        solved = false;
        renderWidget();
      }
    }
    if (window.ResizeObserver) new ResizeObserver(reflow).observe(fields);
    var comments = form.closest('.comments-area');
    if (comments) new MutationObserver(reflow).observe(comments, {subtree: true, childList: true});
  }

  function boot() { document.querySelectorAll('.sl-captcha').forEach(init); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, {once: true});
  else boot();
})();
