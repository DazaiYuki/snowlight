/* Snowlight AI management: client-side hints only. The server re-validates everything. */
(function () {
  'use strict';
  var i18n = window.snowlightAiManageI18n || {};
  var form = document.getElementById('sl-ai-bulk-form');
  if (!form) { return; }
  var error = document.getElementById('sl-ai-form-error');
  var locked = [];
  function show(message, field) {
    if (!error) { return; }
    error.textContent = message;
    error.hidden = false;
    if (field && field.focus) { field.focus(); }
  }
  form.addEventListener('submit', function (event) {
    var submitter = event.submitter || null;
    var single = submitter && submitter.name === 'single_post_id';
    if (error) { error.hidden = true; error.textContent = ''; }
    if (!single) {
      var mode = form.querySelector('[name=bulk_mode]');
      var checked = form.querySelectorAll('input[name="post_ids[]"]:checked').length;
      if (!mode || mode.value === '') { event.preventDefault(); show(i18n.noMode || 'Choose a bulk action.', mode); return; }
      if (checked === 0) { event.preventDefault(); show(i18n.noPosts || 'Select at least one post.'); return; }
      if (checked > 30) { event.preventDefault(); show(i18n.tooMany || 'At most 30 posts.'); return; }
    }
    // Prevent double submits; disable after the browser has captured the submitter value.
    window.setTimeout(function () {
      form.setAttribute('aria-busy', 'true');
      form.querySelectorAll('button[type=submit]').forEach(function (button) {
        if (!button.disabled) { button.disabled = true; locked.push(button); }
      });
    }, 0);
  });
  // Restore buttons if the page is restored from the back/forward cache.
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
      form.removeAttribute('aria-busy');
      locked.forEach(function (button) { button.disabled = false; });
      locked = [];
    }
  });
})();
