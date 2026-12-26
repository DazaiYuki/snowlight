/* One explicit gesture. Only challenge state goes to admin-ajax, never the form. */
(() => {
    function init(box) {
        const form = box.closest('form');
        if (!form || box.dataset.ready || !window.fetch || !window.AbortController) return;
        const text = box.dataset;
        const login = text.post === 'login';
        const fallback = box.querySelector('.sl-check-fallback');
        // Leave an already opened or partially completed arithmetic check intact.
        if (fallback && (fallback.open || fallback.querySelector('input')?.value)) return;
        const card = box.querySelector('.sl-check-button');
        const btn = fallback ? document.createElement('button') : card;
        const label = box.querySelector('.sl-check-label');
        const status = box.querySelector('.sl-check-status');
        const token = box.querySelector('.sl-check-token');
        const proof = box.querySelector('.sl-check-answer');
        let expires = 0, timer, controller;

        function state(name, message = '') {
            text.state = name;
            label.textContent = text[name];
            status.textContent = message;
            btn.setAttribute('aria-disabled', String(name === 'wait' || name === 'done'));
        }
        function reset(message) {
            controller?.abort();
            controller = null;
            clearTimeout(timer);
            expires = 0;
            token.value = proof.value = '';
            state(message ? 'retry' : 'start', message);
        }
        function expiry() {
            if (expires && Date.now() >= expires) reset(text.expired);
        }
        async function send(signal, ticket) {
            const body = new URLSearchParams({
                action: login ? 'snowlight_login_captcha' : 'snowlight_captcha',
                post_id: text.post, step: ticket ? 'finish' : 'start', ticket,
                website_confirm: box.querySelector('.sl-check-pot').value
            });
            const response = await fetch(text.url, {
                method: 'POST', body, signal, credentials: 'same-origin', mode: 'same-origin',
                headers: {'X-SnowLight-Check': '1'}, redirect: 'error', cache: 'no-store'
            });
            const result = await response.json();
            if (!response.ok || !result.success || !/^[0-9a-f]{48}$/.test(result.data?.token)) {
                throw typeof result.data?.message === 'string' ? result.data.message : text.error;
            }
            return result.data;
        }
        btn.addEventListener('click', async () => {
            expiry();
            if (controller || expires) return;
            const req = controller = new AbortController();
            state('wait');
            timer = setTimeout(() => req.abort(), 15000);
            try {
                const first = await send(req.signal, '');
                const start = Date.now();
                const last = await send(req.signal, first.token);
                if (controller !== req) return;
                if (!/^[a-f0-9]{32}$/.test(last.proof) || last.ttl !== 300) throw text.error;
                clearTimeout(timer);
                controller = null;
                token.value = last.token;
                proof.value = last.proof;
                expires = start + 295000;
                timer = setTimeout(expiry, Math.max(0, expires - Date.now()));
                state('done');
            } catch (err) {
                if (req === controller) reset(typeof err === 'string' ? err : text.error);
            }
        });
        function validate(event) {
            expiry();
            if (expires && token.value && proof.value) return;
            event.preventDefault();
            if (!controller && !status.textContent) status.textContent = text.required;
            btn.focus();
        }
        form.addEventListener('submit', validate, true);
        box.addEventListener('sl:login-validate', validate);
        form.addEventListener('reset', () => reset());
        window.addEventListener('pageshow', event => event.persisted ? reset() : expiry());
        document.addEventListener('visibilitychange', expiry);
        if (fallback) {
            const focused = document.activeElement === card;
            btn.type = 'button';
            btn.className = card.className;
            btn.setAttribute('aria-describedby', status.id);
            btn.append(...card.childNodes);
            fallback.replaceWith(btn);
            if (focused) btn.focus({preventScroll: true});
        } else {
            // Cached markup from before the native disclosure.
            box.querySelector('.sl-check-alt').remove();
            btn.hidden = false;
        }
        proof.disabled = false;
        text.ready = '1';
        reset();
    }
    function boot() { document.querySelectorAll('.sl-check').forEach(init); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, {once: true});
    else boot();
})();
