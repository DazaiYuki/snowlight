/* The first challenge is server-rendered. Only an explicit retry issues a new one. */
(() => {
    'use strict';
    const box = document.getElementById('sl-login-captcha');
    const form = box?.closest('form');
    if (!form) return;

    const text = box.dataset;
    const token = box.querySelector('[name=sl_login_captcha_token]');
    const answer = box.querySelector('[name=sl_login_captcha_answer]');
    const fields = box.querySelector('.sl-login-check');
    const question = box.querySelector('.sl-login-sum span');
    const widget = box.querySelector('.sl-login-widget');
    const status = box.querySelector('[role=status]');
    const retry = box.querySelector('.sl-login-retry');
    const refresh = box.querySelector('.sl-login-new');
    let expires, timer, widgetId, version = 0, busy = false, solved = false;

    function clear() {
        version++;
        clearTimeout(timer);
        token.value = '';
        expires = 0;
        solved = false;
        if (answer) {
            answer.disabled = true;
            if (question) answer.value = '';
            else answer.checked = false;
        }
        if (widgetId != null) {
            try { window.turnstile.remove(widgetId); } catch {}
            widgetId = null;
        }
    }

    function failed(message) {
        const focused = box.contains(document.activeElement);
        clear();
        fields.hidden = true;
        status.textContent = message || text.error;
        retry.hidden = false;
        if (focused) retry.focus();
    }

    function checkTime() {
        if (expires && Date.now() >= expires) failed(text.expired);
    }

    function turnstile(reload) {
        const current = version;
        function reject(message) {
            if (current === version) failed(message);
            return true;
        }
        function render() {
            if (current !== version || widgetId != null) return;
            if (!window.turnstile?.render) return reject();
            clearTimeout(timer);
            timer = setTimeout(checkTime, Math.max(0, expires - Date.now()));
            const scheme = document.documentElement.dataset.slScheme;
            try {
                const id = window.turnstile.render(widget, {
                    sitekey: widget.dataset.sitekey,
                    action: 'snowlight_login', cData: 'login_' + token.value,
                    theme: ['light', 'dark'].includes(scheme) ? scheme : 'auto',
                    size: fields.clientWidth < 302 ? 'compact' : 'normal',
                    retry: 'never', 'refresh-expired': 'manual', 'refresh-timeout': 'manual',
                    callback(value) {
                        if (current !== version || !value) return;
                        solved = true;
                        status.textContent = '';
                    },
                    'expired-callback': () => reject(text.expired),
                    'timeout-callback': () => reject(text.expired),
                    'error-callback': () => reject(),
                    'unsupported-callback': () => reject()
                });
                if (current === version) widgetId = id;
                else if (id != null) window.turnstile.remove(id);
            } catch { reject(); }
        }

        if (window.turnstile?.render) return render();
        let script = document.getElementById('snowlight-login-turnstile-js');
        if (!script) return reject();
        if (reload && script.src === 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit') {
            const next = document.createElement('script');
            next.src = script.src;
            next.id = script.id;
            next.async = true;
            if (script.nonce) next.nonce = script.nonce;
            script.replaceWith(next);
            script = next;
        }
        status.textContent = text.wait;
        timer = setTimeout(() => reject(), 12000);
        script.addEventListener('load', () => {
            if (current === version) status.textContent = '';
            render();
        }, {once: true});
        script.addEventListener('error', () => reject(), {once: true});
    }

    function ready(ttl, renewed) {
        expires = Date.now() + Math.min(300, ttl) * 1000;
        fields.hidden = false;
        retry.hidden = true;
        status.textContent = '';
        if (widget) turnstile(renewed);
        else {
            answer.disabled = false;
            if (refresh) refresh.hidden = false;
            timer = setTimeout(checkTime, Math.max(0, expires - Date.now()));
        }
    }

    async function request(event) {
        if (busy) return;
        const button = event.currentTarget;
        clear();
        busy = true;
        button.setAttribute('aria-disabled', 'true');
        status.textContent = text.wait;
        const controller = new AbortController();
        timer = setTimeout(() => controller.abort(), 12000);
        try {
            const response = await fetch(text.url, {
                method: 'POST', body: new URLSearchParams({action: 'snowlight_login_captcha'}),
                credentials: 'same-origin', mode: 'same-origin', redirect: 'error',
                cache: 'no-store', signal: controller.signal
            });
            const {success, data} = await response.json();
            clearTimeout(timer);
            if (!response.ok || !success || !/^[a-f0-9]{48}$/.test(data?.token) || !(data.ttl > 0) ||
                (question && (typeof data.question !== 'string' || !data.question))) {
                failed(typeof data?.message === 'string' ? data.message : text.error);
                return;
            }
            const focused = document.activeElement === button;
            token.value = data.token;
            if (question) question.textContent = data.question;
            ready(data.ttl, true);
            if (focused) (fields.hidden ? retry : answer || widget).focus();
        } catch { failed(); }
        finally {
            busy = false;
            button.removeAttribute('aria-disabled');
        }
    }

    function validate(event) {
        checkTime();
        if (token.value && (widget ? solved : answer.validity.valid)) return;
        event.preventDefault();
        if (busy) return;
        if (fields.hidden) {
            retry.focus();
            return;
        }
        status.textContent = text.required;
        (answer || widget).focus();
    }

    refresh?.addEventListener('click', request);
    retry.addEventListener('click', request);
    answer?.addEventListener('input', () => { if (answer.validity.valid) status.textContent = ''; });
    box.addEventListener('sl:login-validate', validate);
    form.addEventListener('submit', validate);
    window.addEventListener('pageshow', checkTime);
    if (token.value && Number(text.ttl) > 0) ready(Number(text.ttl), false);
    else retry.hidden = false;
})();
