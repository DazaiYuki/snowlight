/* Native password sign-in is the fallback. No conditional mediation or automatic prompt. */
(function () {
    'use strict';

    const login = document.getElementById('sl-pk-login');
    const profile = document.getElementById('sl-pk-profile');
    const root = login || profile;
    if (!root || !window.isSecureContext || !window.fetch || !window.AbortController) return;
    const endpoint = new URL(root.dataset.url, location.href);
    if (endpoint.origin !== location.origin) return;
    const webauthn = window.PublicKeyCredential && navigator.credentials;
    const labels = root.dataset;

    async function post(op, values, signal) {
        const data = new URLSearchParams(values);
        data.set('action', 'snowlight_passkey');
        data.set('op', op);
        if (profile) data.set('_ajax_nonce', labels.nonce);
        const transfer = new AbortController();
        const cancel = () => transfer.abort();
        const timeout = setTimeout(cancel, 20000);
        signal.addEventListener('abort', cancel, {once: true});
        let response, result;
        try {
            response = await fetch(endpoint, {
                method: 'POST', mode: 'same-origin', credentials: 'same-origin',
                cache: 'no-store', redirect: 'error', body: data, signal: transfer.signal
            });
            result = await response.json();
        } finally {
            clearTimeout(timeout);
            signal.removeEventListener('abort', cancel);
        }
        if (!response.ok || !result || !result.success || !result.data) {
            const error = new Error();
            if (profile && typeof result?.data?.message === 'string') error.notice = result.data.message;
            throw error;
        }
        return result.data;
    }

    function decode(value) {
        const binary = atob(value.replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(binary, c => c.charCodeAt(0));
    }
    function encode(value) {
        let bytes = '';
        for (const b of new Uint8Array(value)) bytes += String.fromCharCode(b);
        return btoa(bytes).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }
    function options(json, create) {
        const method = create ? 'parseCreationOptionsFromJSON' : 'parseRequestOptionsFromJSON';
        if (typeof PublicKeyCredential[method] === 'function') return PublicKeyCredential[method](json);
        const data = {...json, challenge: decode(json.challenge)};
        if (create) data.user = {...json.user, id: decode(json.user.id)};
        const list = create ? 'excludeCredentials' : 'allowCredentials';
        if (json[list]) data[list] = json[list].map(k => ({...k, id: decode(k.id)}));
        return data;
    }
    function serialize(key, create) {
        const r = key.response;
        const response = {clientDataJSON: encode(r.clientDataJSON)};
        const result = {id: key.id, rawId: encode(key.rawId), type: key.type, response};
        if (create) {
            response.attestationObject = encode(r.attestationObject);
            if (r.getTransports) response.transports = r.getTransports();
            if (r.getPublicKeyAlgorithm) response.publicKeyAlgorithm = r.getPublicKeyAlgorithm();
            const resident = key.getClientExtensionResults?.()?.credProps?.rk;
            if (typeof resident === 'boolean') result.clientExtensionResults = {credProps: {rk: resident}};
        } else {
            response.authenticatorData = encode(r.authenticatorData);
            response.signature = encode(r.signature);
            response.userHandle = r.userHandle == null ? null : encode(r.userHandle);
        }
        return result;
    }

    if (login) {
        const form = login.closest('#loginform');
        const username = form?.querySelector('#user_login');
        const password = form?.querySelector('#user_pass');
        const requireUsername = labels.requireUsername !== '0';
        const identity = username?.closest('p');
        const wrap = password?.closest('.user-pass-wrap');
        const submit = form?.querySelector('#wp-submit');
        const row = submit?.closest('p.submit');
        const remember = form?.querySelector('.forgetmenot');
        if (!webauthn || typeof navigator.credentials.get !== 'function' || !form?.requestSubmit ||
            !username || !wrap || !row || password.disabled || submit.disabled ||
            (!requireUsername && (!identity || identity.hidden || username.disabled ||
                identity.querySelector('input:not(#user_login), select, textarea, button, #sl-login-captcha'))) ||
            new URL(form.action).origin !== location.origin || form.method !== 'post') return;

        const use = login.querySelector('#sl-pk-use');
        const toggle = login.querySelector('#sl-pk-switch');
        const status = login.querySelector('#sl-pk-login-status');
        let request;
        function reset() {
            if (request) request.abort();
            request = null;
            use.removeAttribute('aria-disabled');
            status.textContent = '';
        }
        function select(active) {
            reset();
            labels.active = active ? 'passkey' : 'password';
            if (!requireUsername) {
                identity.classList.add('sl-pk-identity');
                identity.hidden = username.disabled = active;
            }
            wrap.hidden = password.disabled = row.hidden = submit.disabled = active;
            use.hidden = !active;
            toggle.textContent = active ? labels.password : labels.passkey;
            if (remember) {
                if (active) remember.after(login);
                else remember.before(login);
            }
        }
        toggle.addEventListener('click', function () {
            select(use.hidden);
            if (!use.hidden && (!requireUsername || username.value)) use.focus();
            else (use.hidden && username.value ? password : username).focus();
        });
        username.addEventListener('input', reset);
        window.addEventListener('pagehide', reset);

        use.addEventListener('click', async function () {
            if (request || use.hidden || (requireUsername && !username.reportValidity())) return;
            const captcha = form.querySelector('#sl-login-captcha');
            if (captcha && !captcha.dispatchEvent(new Event('sl:login-validate', {cancelable: true}))) return;
            if (!form.reportValidity()) return;
            const name = requireUsername ? username.value : '';
            const pending = new AbortController();
            const signal = pending.signal;
            request = pending;
            use.setAttribute('aria-disabled', 'true');
            status.textContent = labels.busy;
            try {
                const {ticket, publicKey} = await post('login_begin', {username: name}, signal);
                if (signal.aborted) return;
                const key = await navigator.credentials.get({publicKey: options(publicKey, false), signal});
                if (signal.aborted) return;
                if (!ticket || (requireUsername ? name !== username.value : !username.disabled) ||
                    new URL(form.action).origin !== location.origin ||
                    form.method !== 'post' || !password.disabled || use.hidden) throw new Error();

                // Keep core's remember-me, redirect, test cookie and plugin fields intact.
                const assertion = document.createElement('input');
                const empty = document.createElement('input');
                assertion.type = empty.type = 'hidden';
                assertion.name = 'sl_pk_assertion';
                assertion.value = JSON.stringify({ticket, credential: serialize(key, false)});
                empty.name = 'pwd';
                // Keep any autofilled account intact for switching back to a password.
                const anonymous = requireUsername ? null : empty.cloneNode(false);
                if (anonymous) {
                    anonymous.name = 'log';
                    form.append(anonymous);
                }
                form.append(empty, assertion);
                submit.disabled = false;
                try {
                    form.requestSubmit(submit);
                } finally {
                    submit.disabled = true;
                    assertion.remove();
                    empty.remove();
                    anonymous?.remove();
                }
                reset();
            } catch (error) {
                if (request === pending) {
                    reset();
                    status.textContent = labels.error;
                }
            }
        });
        select(labels.default !== 'password');
        login.hidden = false;
        return;
    }

    const list = profile.querySelector('#sl-pk-list');
    const add = profile.querySelector('#sl-pk-add');
    const feedback = profile.querySelector('#sl-pk-profile-status');
    const available = webauthn && typeof navigator.credentials.create === 'function';
    if (!window.HTMLDialogElement || !HTMLDialogElement.prototype.showModal) {
        profile.querySelector('#sl-pk-unavailable').hidden = false;
        return;
    }
    profile.querySelector('#sl-pk-unavailable').hidden = !!available;
    add.hidden = !available;

    function controls(item) {
        const actions = document.createElement('div');
        actions.className = 'sl-pk-actions';
        for (const op of ['rename', 'delete']) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'button';
            button.dataset.op = op;
            button.textContent = labels[op];
            button.setAttribute('aria-label', labels[op] + ' ' + item.querySelector('strong').textContent);
            actions.append(button);
        }
        item.append(actions);
    }
    function update(keys) {
        const fragment = document.createDocumentFragment();
        for (const key of keys) {
            const item = document.createElement('li');
            item.dataset.keyId = key.id;
            const detail = document.createElement('div');
            const label = document.createElement('strong');
            label.textContent = key.label;
            const created = document.createElement('span');
            created.textContent = key.created;
            detail.append(label, created);
            item.append(detail);
            controls(item);
            fragment.append(item);
        }
        list.replaceChildren(fragment);
        profile.querySelector('#sl-pk-empty').hidden = !!keys.length;
    }

    list.querySelectorAll('li').forEach(controls);
    profile.addEventListener('click', function (event) {
        const trigger = event.target.closest('button[data-op]');
        if (!trigger || document.getElementById('sl-pk-dialog')) return;
        const op = trigger.dataset.op;
        const item = trigger.closest('li[data-key-id]');
        const id = item?.dataset.keyId;
        const title = item?.querySelector('strong').textContent;
        const remove = op === 'delete';
        const create = op === 'register';
        if (create && !available) return;

        // Mount only on request, outside #your-profile. These inputs have no form or name.
        const dialog = profile.querySelector('template').content.firstElementChild.cloneNode(true);
        document.body.append(dialog);
        const name = dialog.querySelector('#sl-pk-label');
        const password = dialog.querySelector('#sl-pk-password');
        const submit = dialog.querySelector('#sl-pk-confirm');
        const cancel = dialog.querySelector('#sl-pk-cancel');
        const message = dialog.querySelector('#sl-pk-error');
        submit.textContent = trigger.textContent;
        dialog.dataset.op = op;
        dialog.querySelector('#sl-pk-heading').textContent = trigger.textContent + (title ? ' · ' + title : '');
        dialog.querySelector('#sl-pk-warning').hidden = !remove;
        name.closest('label').hidden = name.disabled = remove;
        name.value = title || '';
        feedback.textContent = '';
        let controller, writing = false;
        let restore = trigger;
        function close() {
            if (controller) controller.abort();
            password.value = '';
            window.removeEventListener('pagehide', close);
            dialog.close();
            dialog.remove();
            if (restore?.isConnected) restore.focus();
            else if (!add.hidden) add.focus();
            else {
                feedback.tabIndex = -1;
                feedback.focus();
            }
        }
        window.addEventListener('pagehide', close);
        cancel.addEventListener('click', close);
        dialog.addEventListener('cancel', e => {
            e.preventDefault();
            if (!writing) close();
        });
        dialog.addEventListener('keydown', e => {
            if (e.key === 'Enter' && !e.isComposing && e.target.matches('input')) {
                e.preventDefault();
                if (e.target === name && !password.value) password.focus();
                else submit.click();
            }
        });

        submit.addEventListener('click', async function () {
            if (controller) return;
            if (!remove) name.value = name.value.trim();
            if ((!remove && !name.reportValidity()) || !password.reportValidity()) return;
            controller = new AbortController();
            const {signal} = controller;
            const payload = {password: password.value};
            password.value = '';
            if (!remove) payload.label = name.value;
            if (!create) payload.key_id = id;
            name.readOnly = password.readOnly = submit.disabled = true;
            writing = cancel.disabled = !create;
            message.textContent = create ? labels.verify : labels.busy;
            try {
                const start = post(create ? 'register_begin' : op, payload, signal);
                delete payload.password;
                let result = await start;
                if (signal.aborted) return;
                if (create) {
                    const key = await navigator.credentials.create({publicKey: options(result.publicKey, true), signal});
                    if (signal.aborted) return;
                    writing = cancel.disabled = true;
                    message.textContent = labels.busy;
                    result = await post('register_finish', {
                        ticket: result.ticket, credential: JSON.stringify(serialize(key, true))
                    }, signal);
                }
                if (signal.aborted || !Array.isArray(result.keys)) throw new Error();
                update(result.keys);
                feedback.textContent = create ? labels.added : remove ? labels.deleted : labels.renamed;
                restore = Array.from(list.children).find(row => row.dataset.keyId === id)?.querySelector('[data-op=rename]');
                close();
            } catch (error) {
                if (!dialog.isConnected) return;
                controller = null;
                writing = name.readOnly = password.readOnly = submit.disabled = cancel.disabled = false;
                message.textContent = error.notice || labels.error;
                password.focus();
            }
        });
        dialog.showModal();
        (remove ? password : name).focus();
    });
})();
