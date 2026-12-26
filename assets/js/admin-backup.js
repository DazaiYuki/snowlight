/* Backups are generated on demand. Without JS the export form downloads a file. */
(function () {
  'use strict';
  var form = document.getElementById('sl-backup-export');
  if (!form) return;
  var result = document.getElementById('sl-backup-result');
  var output = document.getElementById('sl-backup-output');
  var download = document.getElementById('sl-backup-download');
  var status = document.getElementById('sl-backup-status');
  var generate = form.querySelector('[type=submit]');
  if (window.fetch && window.FormData && window.URL && URL.createObjectURL) {
    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      if (generate.disabled) return;
      generate.disabled = true;
      result.hidden = true;
      output.value = '';
      if (download.hasAttribute('href')) {
        URL.revokeObjectURL(download.href);
        download.removeAttribute('href');
      }
      status.textContent = status.dataset.busy;
      try {
        var data = new FormData(form);
        data.set('ajax', '1');
        var response = await fetch(form.getAttribute('action'), {
          method: 'POST', body: data, credentials: 'same-origin', mode: 'same-origin',
          cache: 'no-store', redirect: 'error'
        });
        var body = response.ok && await response.json();
        var code = body && body.success && body.data && body.data.code;
        if (typeof code !== 'string' || !code || code.length > 262144) throw new Error();
        download.href = URL.createObjectURL(new Blob([code], {type: 'text/plain;charset=utf-8'}));
        output.value = code;
        result.hidden = false;
        status.textContent = status.dataset.ready;
      } catch (error) {
        status.textContent = status.dataset.error;
      } finally {
        generate.disabled = false;
      }
    });
    document.getElementById('sl-backup-copy').addEventListener('click', async function () {
      var value = output.value;
      if (!value) return;
      try {
        await navigator.clipboard.writeText(value);
        if (value === output.value) status.textContent = status.dataset.copied;
      } catch (error) {
        if (value !== output.value) return;
        output.focus();
        output.select();
        status.textContent = status.dataset.manual;
      }
    });
  }

  var restore = document.getElementById('sl-backup-restore');
  var submit = restore.querySelector('[type=submit]');
  var input = document.getElementById('sl-backup-input');
  var file = document.getElementById('sl-backup-file');
  function clearError() {
    input.setCustomValidity('');
    file.setCustomValidity('');
  }
  input.addEventListener('input', clearError);
  file.addEventListener('change', clearError);
  restore.addEventListener('submit', function (event) {
    if (submit.disabled) { event.preventDefault(); return; }
    var selected = file.files[0];
    if (Boolean(input.value.trim()) === Boolean(selected)) {
      input.setCustomValidity(input.dataset.choice);
    } else if (selected && (!selected.size || selected.size > 262144 || !/\.txt$/i.test(selected.name))) {
      file.setCustomValidity(file.dataset.invalid);
    }
    if (!restore.reportValidity()) { event.preventDefault(); return; }
    submit.disabled = true;
  });
  window.addEventListener('pageshow', function () { submit.disabled = false; });
})();

(function () {
  const copy = document.getElementById('sl-style-copy');
  const text = document.getElementById('sl-style-output');
  if (!copy || !text) return;
  copy.hidden = false;
  copy.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(text.value);
      copy.textContent = copy.dataset.done;
    } catch {
      text.select();
      copy.textContent = copy.dataset.manual;
    }
  });
})();
