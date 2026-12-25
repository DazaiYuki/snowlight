/* Loaded only on WordPress profile.php / user-edit.php when no external avatar plugin is active. */
(function () {
  'use strict';

  var root = document.querySelector('[data-sl-profile-avatar]');
  if (!root) {
    return;
  }

  var cfg = window.snowlightProfileAvatar || {};
  var allowedMimes = Array.isArray(cfg.allowedMimes) && cfg.allowedMimes.length
    ? cfg.allowedMimes
    : ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'];

  var userId = root.getAttribute('data-user-id') || '';
  var cropNonce = root.getAttribute('data-crop-nonce') || '';
  var idInput = root.querySelector('[data-sl-avatar-id]');
  var pendingInput = root.querySelector('[data-sl-avatar-pending]');
  var actionInput = root.querySelector('[data-sl-avatar-action]');
  var previewBox = root.querySelector('[data-sl-avatar-preview]');
  var chooseBtn = root.querySelector('[data-sl-avatar-choose]');
  var removeBtn = root.querySelector('[data-sl-avatar-remove]');
  var statusEl = root.querySelector('[data-sl-avatar-status]');
  var errorEl = root.querySelector('[data-sl-avatar-error]');

  var cropper = root.querySelector('[data-sl-cropper]');
  var stage = root.querySelector('[data-sl-crop-stage]');
  var sourceImg = root.querySelector('[data-sl-crop-source]');
  var cropBox = root.querySelector('[data-sl-crop-box]');
  var canvas = root.querySelector('[data-sl-crop-canvas]');
  var scaleInput = root.querySelector('[data-sl-crop-scale]');
  var xInput = root.querySelector('[data-sl-crop-x]');
  var yInput = root.querySelector('[data-sl-crop-y]');
  var applyBtn = root.querySelector('[data-sl-crop-apply]');
  var cancelBtn = root.querySelector('[data-sl-crop-cancel]');

  var frame = null;
  var sourceRequest = 0;
  var state = {
    attachmentId: 0,
    natW: 0,
    natH: 0,
    scalePct: 100,
    xPct: 50,
    yPct: 50,
    dragging: false,
    startClientX: 0,
    startClientY: 0,
    startXPct: 50,
    startYPct: 50
  };

  function showStatus(msg) {
    if (errorEl) {
      errorEl.hidden = true;
      errorEl.textContent = '';
    }
    if (statusEl) {
      statusEl.textContent = msg || '';
      statusEl.hidden = !msg;
    }
  }

  function showError(msg) {
    if (statusEl) {
      statusEl.hidden = true;
      statusEl.textContent = '';
    }
    if (errorEl) {
      errorEl.textContent = msg || '';
      errorEl.hidden = !msg;
    }
  }

  function setPreview(url) {
    if (!previewBox) {
      return;
    }
    var existing = previewBox.querySelector('[data-sl-avatar-img]');
    if (!url) {
      if (existing) {
        existing.remove();
      }
      return;
    }
    if (!existing) {
      existing = document.createElement('img');
      existing.setAttribute('data-sl-avatar-img', '');
      existing.alt = '';
      existing.width = 96;
      existing.height = 96;
      previewBox.appendChild(existing);
    }
    existing.src = url;
  }

  function computeCropRect() {
    var minSide = Math.min(state.natW, state.natH);
    var side = Math.max(1, Math.round((minSide * state.scalePct) / 100));
    var maxX = Math.max(0, state.natW - side);
    var maxY = Math.max(0, state.natH - side);
    var x = Math.round((maxX * state.xPct) / 100);
    var y = Math.round((maxY * state.yPct) / 100);
    return { x: x, y: y, side: side };
  }

  function renderCropUI() {
    if (!sourceImg || !cropBox || !state.natW || !state.natH) {
      return;
    }
    var rect = computeCropRect();
    var dispW = sourceImg.clientWidth;
    var dispH = sourceImg.clientHeight;
    if (!dispW || !dispH) {
      return;
    }

    var rx = dispW / state.natW;
    var ry = dispH / state.natH;
    cropBox.style.left = (rect.x * rx).toFixed(2) + 'px';
    cropBox.style.top = (rect.y * ry).toFixed(2) + 'px';
    cropBox.style.width = (rect.side * rx).toFixed(2) + 'px';
    cropBox.style.height = (rect.side * ry).toFixed(2) + 'px';

    if (canvas && canvas.getContext) {
      var ctx = canvas.getContext('2d');
      if (ctx) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        try {
          ctx.drawImage(
            sourceImg,
            rect.x,
            rect.y,
            rect.side,
            rect.side,
            0,
            0,
            canvas.width,
            canvas.height
          );
        } catch (err) {
          // Canvas preview is decorative; server-side WP_Image_Editor performs the real crop.
        }
      }
    }
  }

  function openCropper(attachment) {
    if (!cropper || !sourceImg) {
      return;
    }
    state.attachmentId = Number(attachment.id) || 0;
    state.natW = 0;
    state.natH = 0;
    if (applyBtn) applyBtn.disabled = true;
    state.scalePct = 100;
    state.xPct = 50;
    state.yPct = 50;
    if (scaleInput) scaleInput.value = '100';
    if (xInput) xInput.value = '50';
    if (yInput) yInput.value = '50';

    showError('');
    showStatus('');
    cropper.hidden = false;

    sourceImg.onload = function () {
      state.natW = sourceImg.naturalWidth || Number(attachment.width) || 0;
      state.natH = sourceImg.naturalHeight || Number(attachment.height) || 0;
      if (applyBtn) applyBtn.disabled = false;
      renderCropUI();
    };
    sourceImg.onerror = function () {
      closeCropper();
      showError(cfg.cropFailed || "Crop failed.");
    };
    sourceImg.src = attachment.url;
    if (sourceImg.complete && sourceImg.naturalWidth) {
      state.natW = sourceImg.naturalWidth;
      state.natH = sourceImg.naturalHeight;
      if (applyBtn) applyBtn.disabled = false;
      renderCropUI();
    }
  }

  function closeCropper() {
    sourceRequest++;
    if (cropper) {
      cropper.hidden = true;
    }
    state.attachmentId = 0;
    state.dragging = false;
  }

  if (chooseBtn) {
    chooseBtn.addEventListener('click', function () {
      if (!window.wp || !wp.media) {
        return;
      }
      if (!frame) {
        frame = wp.media({
          title: cfg.chooseTitle || 'Select local avatar',
          button: { text: cfg.chooseButton || 'Select & Crop' },
          library: { type: 'image' },
          multiple: false
        });
        frame.on('select', function () {
          var sel = frame.state().get('selection').first();
          if (!sel) {
            return;
          }
          var item = sel.toJSON();
          var mime = String(item.mime || '').toLowerCase();
          if (!item.id || allowedMimes.indexOf(mime) === -1) {
            showError(cfg.invalidMime || 'Unsupported image type.');
            return;
          }
          closeCropper();
          var requestId = ++sourceRequest;
          if (!cfg.ajaxUrl || !cropNonce || !userId) return;
          var body = new URLSearchParams();
          body.set('action', 'snowlight_crop_user_avatar');
          body.set('nonce', cropNonce);
          body.set('user_id', userId);
          body.set('attachment_id', String(item.id));
          body.set('preview_only', '1');
          showStatus(cfg.cropping || 'Loading image...');
          fetch(cfg.ajaxUrl, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString()
          }).then(function (res) { return res.json(); })
            .then(function (payload) {
              if (requestId !== sourceRequest) return;
              if (!payload || !payload.success || !payload.data || !payload.data.url) {
                showError(payload && payload.data && payload.data.message ? payload.data.message : (cfg.cropFailed || 'Crop failed.'));
                return;
              }
              var local;
              try { local = new URL(payload.data.url, location.href); }
              catch (err) { showError(cfg.cropFailed || 'Crop failed.'); return; }
              if (local.origin !== location.origin) {
                showError(cfg.cropFailed || 'Crop failed.');
                return;
              }
              openCropper({ id: payload.data.attachment_id, url: local.href, width: payload.data.width, height: payload.data.height });
            }).catch(function () {
              if (requestId === sourceRequest) showError(cfg.cropFailed || 'Crop failed.');
            });
        });
      }
      frame.open();
    });
  }

  if (removeBtn) {
    removeBtn.addEventListener('click', function () {
      closeCropper();
      if (idInput) idInput.value = '0';
      if (actionInput) actionInput.value = 'remove';
      setPreview('');
      removeBtn.hidden = true;
      if (chooseBtn && cfg.chooseLabel) {
        chooseBtn.textContent = cfg.chooseLabel;
      }
      showStatus(cfg.removed || '');
    });
  }

  if (scaleInput) {
    scaleInput.addEventListener('input', function () {
      state.scalePct = Math.max(20, Math.min(100, Number(scaleInput.value) || 100));
      renderCropUI();
    });
  }

  if (xInput) {
    xInput.addEventListener('input', function () {
      state.xPct = Math.max(0, Math.min(100, Number(xInput.value) || 50));
      renderCropUI();
    });
  }

  if (yInput) {
    yInput.addEventListener('input', function () {
      state.yPct = Math.max(0, Math.min(100, Number(yInput.value) || 50));
      renderCropUI();
    });
  }

  if (stage) {
    stage.addEventListener('pointerdown', function (e) {
      if (!state.natW || !state.natH) {
        return;
      }
      state.dragging = true;
      state.startClientX = e.clientX;
      state.startClientY = e.clientY;
      state.startXPct = state.xPct;
      state.startYPct = state.yPct;
      if (stage.setPointerCapture) {
        try {
          stage.setPointerCapture(e.pointerId);
        } catch (err) {}
      }
    });

    stage.addEventListener('pointermove', function (e) {
      if (!state.dragging || !sourceImg || !state.natW || !state.natH) {
        return;
      }
      var dispW = sourceImg.clientWidth;
      var dispH = sourceImg.clientHeight;
      var minSide = Math.min(state.natW, state.natH);
      var side = Math.max(1, Math.round((minSide * state.scalePct) / 100));
      var maxX = state.natW - side;
      var maxY = state.natH - side;

      if (maxX > 0 && dispW > 0) {
        var dxNat = ((e.clientX - state.startClientX) / dispW) * state.natW;
        state.xPct = Math.max(0, Math.min(100, state.startXPct + (dxNat / maxX) * 100));
        if (xInput) xInput.value = String(Math.round(state.xPct));
      }
      if (maxY > 0 && dispH > 0) {
        var dyNat = ((e.clientY - state.startClientY) / dispH) * state.natH;
        state.yPct = Math.max(0, Math.min(100, state.startYPct + (dyNat / maxY) * 100));
        if (yInput) yInput.value = String(Math.round(state.yPct));
      }
      renderCropUI();
    });

    var stopDrag = function () {
      state.dragging = false;
    };
    stage.addEventListener('pointerup', stopDrag);
    stage.addEventListener('pointercancel', stopDrag);

    stage.addEventListener('keydown', function (e) {
      var step = e.shiftKey ? 10 : 3;
      if (e.key === 'ArrowLeft') {
        e.preventDefault();
        state.xPct = Math.max(0, state.xPct - step);
        if (xInput) xInput.value = String(Math.round(state.xPct));
        renderCropUI();
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        state.xPct = Math.min(100, state.xPct + step);
        if (xInput) xInput.value = String(Math.round(state.xPct));
        renderCropUI();
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        state.yPct = Math.max(0, state.yPct - step);
        if (yInput) yInput.value = String(Math.round(state.yPct));
        renderCropUI();
      } else if (e.key === 'ArrowDown') {
        e.preventDefault();
        state.yPct = Math.min(100, state.yPct + step);
        if (yInput) yInput.value = String(Math.round(state.yPct));
        renderCropUI();
      }
    });
  }

  window.addEventListener('resize', renderCropUI);

  if (cancelBtn) {
    cancelBtn.addEventListener('click', function () {
      closeCropper();
    });
  }

  if (applyBtn) {
    applyBtn.addEventListener('click', function () {
      if (!state.attachmentId || !state.natW || !state.natH || !cfg.ajaxUrl || !cropNonce || !userId) {
        return;
      }
      var rect = computeCropRect();
      applyBtn.disabled = true;
      showStatus(cfg.cropping || 'Cropping...');

      var body = new URLSearchParams();
      body.set('action', 'snowlight_crop_user_avatar');
      body.set('nonce', cropNonce);
      body.set('user_id', userId);
      body.set('attachment_id', String(state.attachmentId));
      body.set('crop_x', String(rect.x));
      body.set('crop_y', String(rect.y));
      body.set('crop_width', String(rect.side));
      body.set('crop_height', String(rect.side));
      if (pendingInput && pendingInput.value && pendingInput.value !== '0') {
        body.set('previous_pending_id', pendingInput.value);
      }

      fetch(cfg.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body.toString()
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (payload) {
          if (!payload || !payload.success || !payload.data || !payload.data.attachment_id) {
            var msg = payload && payload.data && payload.data.message ? payload.data.message : (cfg.cropFailed || 'Crop failed.');
            showError(msg);
            return;
          }
          if (idInput) idInput.value = String(payload.data.attachment_id);
          if (pendingInput) pendingInput.value = String(payload.data.attachment_id);
          if (actionInput) actionInput.value = 'set';
          setPreview(payload.data.url || '');
          if (removeBtn) removeBtn.hidden = false;
          if (chooseBtn && cfg.reselectLabel) {
            chooseBtn.textContent = cfg.reselectLabel;
          }
          closeCropper();
          showStatus(cfg.cropReady || '');
        })
        .catch(function () {
          showError(cfg.cropFailed || 'Crop failed.');
        })
        .finally(function () {
          applyBtn.disabled = false;
        });
    });
  }
})();
