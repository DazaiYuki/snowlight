/* Only loaded on Appearance > SnowLight > Homepage Showcase. */
(function () {
  'use strict';

  var form = document.querySelector('[data-sl-sc-root]');
  if (!form) {
    return;
  }

  var i18n = window.snowlightShowcaseAdminI18n || {};
  var sectionsBox = form.querySelector('[data-sl-sc-sections]');
  var emptyState = form.querySelector('[data-sl-sc-empty]');
  var addSectionBtn = form.querySelector('[data-sl-sc-add-section]');
  var sectionCountEl = form.querySelector('[data-sl-sc-section-count]');
  var jsonInput = form.querySelector('[data-sl-sc-json]');
  var liveEl = form.querySelector('[data-sl-sc-live]');
  var sectionTpl = document.getElementById('sl-sc-section-tpl');
  var cardTpl = document.getElementById('sl-sc-card-tpl');
  var iconBank = document.querySelector('[data-sl-sc-icon-bank]');

  var maxSections = parseInt(form.getAttribute('data-max-sections'), 10) || 6;
  var maxCards = parseInt(form.getAttribute('data-max-cards'), 10) || 12;
  var uidCounter = 1;

  function announce(msg) {
    if (!liveEl || !msg) {
      return;
    }
    liveEl.textContent = '';
    window.setTimeout(function () {
      liveEl.textContent = msg;
    }, 30);
  }

  function makeUid(prefix) {
    uidCounter += 1;
    var stamp = Date.now().toString(36).slice(-5);
    return prefix + '_' + stamp + '_' + uidCounter;
  }

  function format2(tpl, a, b) {
    return String(tpl || '')
      .replace('%1$d', String(a))
      .replace('%2$d', String(b))
      .replace('%d', String(a));
  }

  function getSections() {
    return Array.prototype.slice.call(sectionsBox.querySelectorAll(':scope > [data-sl-sc-section]'));
  }

  function getCards(sectionEl) {
    var box = sectionEl.querySelector('[data-sl-sc-cards]');
    if (!box) {
      return [];
    }
    return Array.prototype.slice.call(box.querySelectorAll(':scope > [data-sl-sc-card]'));
  }

  function updateIconPreview(cardEl) {
    var select = cardEl.querySelector('[data-sl-sc-field="icon"]');
    var preview = cardEl.querySelector('[data-sl-sc-icon-preview]');
    if (!select || !preview) {
      return;
    }
    preview.replaceChildren();
    if (!select.value || !/^[a-z0-9-]+$/.test(select.value) || !iconBank) {
      return;
    }
    var src = iconBank.querySelector('[data-sl-sc-icon-key="' + select.value + '"] svg');
    if (src) {
      preview.appendChild(src.cloneNode(true));
    }
  }

  function setPanelActive(panel, isActive) {
    panel.hidden = !isActive;
    panel.querySelectorAll('input, select, textarea, button').forEach(function (ctrl) {
      if (ctrl.getAttribute('data-sl-sc-tmp-disabled') === '1') {
        return;
      }
      ctrl.disabled = !isActive;
    });
  }

  function syncCardPanels(cardEl) {
    var imgSel = cardEl.querySelector('[data-sl-sc-field="image_source"]');
    var imgMode = imgSel ? imgSel.value : 'none';
    cardEl.querySelectorAll('[data-sl-sc-img-panel]').forEach(function (panel) {
      setPanelActive(panel, panel.getAttribute('data-sl-sc-img-panel') === imgMode);
    });

    var linkSel = cardEl.querySelector('[data-sl-sc-field="link_type"]');
    var linkMode = linkSel ? linkSel.value : 'none';
    cardEl.querySelectorAll('[data-sl-sc-link-panel]').forEach(function (panel) {
      setPanelActive(panel, panel.getAttribute('data-sl-sc-link-panel') === linkMode);
    });
  }

  function syncCardSummary(cardEl, cardIndex, totalCards) {
    var idxEl = cardEl.querySelector('[data-sl-sc-card-index]');
    if (idxEl) {
      idxEl.textContent = '#' + (cardIndex + 1);
    }
    var titleInput = cardEl.querySelector('[data-sl-sc-field="title"]');
    var titlePreview = cardEl.querySelector('[data-sl-sc-card-title-preview]');
    if (titlePreview) {
      var val = titleInput ? titleInput.value.trim() : '';
      titlePreview.textContent = val || (i18n.unnamedCard || 'Untitled card');
    }
    var enabledInput = cardEl.querySelector('[data-sl-sc-field="enabled"]');
    var enabled = enabledInput ? enabledInput.checked : true;
    cardEl.classList.toggle('is-disabled', !enabled);
    var statusEl = cardEl.querySelector('[data-sl-sc-card-status]');
    if (statusEl) {
      statusEl.textContent = enabled ? (i18n.enabled || 'Enabled') : (i18n.disabled || 'Paused');
      statusEl.classList.toggle('sl-sc-badge--on', enabled);
      statusEl.classList.toggle('sl-sc-badge--off', !enabled);
    }
    var upBtn = cardEl.querySelector('[data-sl-sc-card-up]');
    var downBtn = cardEl.querySelector('[data-sl-sc-card-down]');
    if (upBtn) {
      upBtn.disabled = cardIndex === 0;
    }
    if (downBtn) {
      downBtn.disabled = cardIndex >= totalCards - 1;
    }
  }

  function syncSectionSummary(secEl, secIndex, totalSections) {
    var idxEl = secEl.querySelector('[data-sl-sc-section-index]');
    if (idxEl) {
      idxEl.textContent = '#' + (secIndex + 1);
    }
    var titleInput = secEl.querySelector('[data-sl-sc-sec-field="title"]');
    var titlePreview = secEl.querySelector('[data-sl-sc-section-title-preview]');
    if (titlePreview) {
      var val = titleInput ? titleInput.value.trim() : '';
      titlePreview.textContent = val || (i18n.unnamedSection || 'Untitled section');
    }
    var posSelect = secEl.querySelector('[data-sl-sc-sec-field="position"]');
    var posPreview = secEl.querySelector('[data-sl-sc-section-pos-preview]');
    if (posPreview && posSelect) {
      posPreview.textContent = posSelect.value === 'after_posts'
        ? (i18n.posAfter || 'After posts')
        : (i18n.posBefore || 'After hero');
    }
    var enabledInput = secEl.querySelector('[data-sl-sc-sec-field="enabled"]');
    var enabled = enabledInput ? enabledInput.checked : true;
    secEl.classList.toggle('is-disabled', !enabled);
    var statusEl = secEl.querySelector('[data-sl-sc-section-status]');
    if (statusEl) {
      statusEl.textContent = enabled ? (i18n.enabled || 'Enabled') : (i18n.disabled || 'Paused');
      statusEl.classList.toggle('sl-sc-badge--on', enabled);
      statusEl.classList.toggle('sl-sc-badge--off', !enabled);
    }
    var upBtn = secEl.querySelector('[data-sl-sc-section-up]');
    var downBtn = secEl.querySelector('[data-sl-sc-section-down]');
    if (upBtn) {
      upBtn.disabled = secIndex === 0;
    }
    if (downBtn) {
      downBtn.disabled = secIndex >= totalSections - 1;
    }

    var cards = getCards(secEl);
    var countBadge = secEl.querySelector('[data-sl-sc-section-card-count]');
    if (countBadge) {
      countBadge.textContent = format2(i18n.cardsCount || '%d cards', cards.length, maxCards);
    }
    var limitEl = secEl.querySelector('[data-sl-sc-cards-limit]');
    if (limitEl) {
      limitEl.textContent = format2(i18n.cardsLimit || '(%1$d / %2$d)', cards.length, maxCards);
    }
    var addCardBtn = secEl.querySelector('[data-sl-sc-add-card]');
    if (addCardBtn) {
      addCardBtn.disabled = cards.length >= maxCards;
    }
    var emptyCardsEl = secEl.querySelector('[data-sl-sc-empty-cards]');
    if (emptyCardsEl) {
      emptyCardsEl.hidden = cards.length > 0;
    }

    var cardsEmptyInput = secEl.querySelector('[data-sl-sc-sec-fallback="cards_empty"]');
    if (cardsEmptyInput && cardsEmptyInput.getAttribute('data-sl-sc-tmp-disabled') !== '1') {
      cardsEmptyInput.disabled = cards.length > 0;
    }

    cards.forEach(function (cardEl, cIdx) {
      syncCardSummary(cardEl, cIdx, cards.length);
      syncCardPanels(cardEl);
      var cardPrefix = 'sl_showcase[sections][' + secIndex + '][cards][' + cIdx + ']';
      cardEl.querySelectorAll('[data-sl-sc-field], [data-sl-sc-fallback]').forEach(function (field) {
        var key = field.getAttribute('data-sl-sc-field') || field.getAttribute('data-sl-sc-fallback');
        field.setAttribute('name', cardPrefix + '[' + key + ']');
      });
    });

    var secPrefix = 'sl_showcase[sections][' + secIndex + ']';
    secEl.querySelectorAll('[data-sl-sc-sec-field], [data-sl-sc-sec-fallback]').forEach(function (field) {
      var key = field.getAttribute('data-sl-sc-sec-field') || field.getAttribute('data-sl-sc-sec-fallback');
      field.setAttribute('name', secPrefix + '[' + key + ']');
    });
  }

  function syncAll() {
    var sections = getSections();
    if (emptyState) {
      emptyState.hidden = sections.length > 0;
    }
    var emptyMarker = form.querySelector('[data-sl-sc-empty-marker]');
    if (emptyMarker) {
      emptyMarker.disabled = sections.length > 0;
    }
    if (addSectionBtn) {
      addSectionBtn.disabled = sections.length >= maxSections;
    }
    if (sectionCountEl) {
      sectionCountEl.textContent = format2(i18n.sectionsCount || '%1$d / %2$d sections', sections.length, maxSections);
    }
    sections.forEach(function (secEl, idx) {
      syncSectionSummary(secEl, idx, sections.length);
    });
  }

  function updateMediaPreview(mediaBox, id, src) {
    var input = mediaBox.querySelector('[data-sl-sc-field="image_id"]');
    var preview = mediaBox.querySelector('[data-sl-sc-media-preview]');
    if (input) {
      input.value = String(id || 0);
    }
    if (!preview) {
      return;
    }
    preview.replaceChildren();
    if (src) {
      var img = document.createElement('img');
      img.src = src;
      img.alt = '';
      preview.appendChild(img);
    } else {
      var span = document.createElement('span');
      span.textContent = i18n.emptyImage || 'No image selected';
      preview.appendChild(span);
    }
  }

  function openMediaPicker(mediaBox) {
    if (!window.wp || !wp.media) {
      return;
    }
    var frame = mediaBox._slMediaFrame;
    if (!frame) {
      frame = wp.media({
        title: i18n.chooseImage || 'Choose image',
        button: { text: i18n.useImage || 'Use image' },
        library: { type: 'image' },
        multiple: false
      });
      frame.on('select', function () {
        var selection = frame.state().get('selection').first();
        if (!selection) {
          return;
        }
        var att = selection.toJSON();
        if (att && att.id) {
          var thumb = (att.sizes && att.sizes.thumbnail && att.sizes.thumbnail.url) ? att.sizes.thumbnail.url : (att.url || '');
          updateMediaPreview(mediaBox, att.id, thumb);
        }
      });
      mediaBox._slMediaFrame = frame;
    }
    frame.open();
  }

  function addCard(secEl, focusTitle) {
    if (!cardTpl || !secEl) {
      return null;
    }
    var cards = getCards(secEl);
    if (cards.length >= maxCards) {
      return null;
    }
    var frag = cardTpl.content.cloneNode(true);
    var cardEl = frag.querySelector('[data-sl-sc-card]');
    if (!cardEl) {
      return null;
    }
    var idField = cardEl.querySelector('[data-sl-sc-field="id"]');
    if (idField) {
      idField.value = makeUid('card');
    }
    var cardsBox = secEl.querySelector('[data-sl-sc-cards]');
    if (cardsBox) {
      cardsBox.appendChild(cardEl);
    }
    syncAll();
    updateIconPreview(cardEl);
    if (focusTitle) {
      var titleInput = cardEl.querySelector('[data-sl-sc-field="title"]');
      if (titleInput) {
        titleInput.focus();
      }
    }
    announce(i18n.cardAdded || 'Card added.');
    return cardEl;
  }

  function addSection() {
    if (!sectionTpl) {
      return;
    }
    var sections = getSections();
    if (sections.length >= maxSections) {
      return;
    }
    var frag = sectionTpl.content.cloneNode(true);
    var secEl = frag.querySelector('[data-sl-sc-section]');
    if (!secEl) {
      return;
    }
    var idField = secEl.querySelector('[data-sl-sc-sec-field="id"]');
    if (idField) {
      idField.value = makeUid('sec');
    }
    sectionsBox.appendChild(secEl);
    addCard(secEl, false);
    syncAll();
    var titleInput = secEl.querySelector('[data-sl-sc-sec-field="title"]');
    if (titleInput) {
      titleInput.focus();
    }
    announce(i18n.sectionAdded || 'Section added.');
  }

  function readFieldValue(container, selector, fallback) {
    var el = container.querySelector(selector);
    if (!el) {
      return fallback;
    }
    if (el.tagName === 'SELECT' && el.selectedIndex >= 0 && el.options && el.options[el.selectedIndex]) {
      return el.options[el.selectedIndex].value;
    }
    return el.value;
  }

  function serializeState() {
    var payload = { sections: [] };
    getSections().forEach(function (secEl) {
      var secObj = {
        id: readFieldValue(secEl, '[data-sl-sc-sec-field="id"]', ''),
        enabled: Boolean((secEl.querySelector('[data-sl-sc-sec-field="enabled"]') || {}).checked),
        title: readFieldValue(secEl, '[data-sl-sc-sec-field="title"]', ''),
        description: readFieldValue(secEl, '[data-sl-sc-sec-field="description"]', ''),
        position: readFieldValue(secEl, '[data-sl-sc-sec-field="position"]', 'before_posts'),
        columns: readFieldValue(secEl, '[data-sl-sc-sec-field="columns"]', 'auto'),
        mobile_columns: readFieldValue(secEl, '[data-sl-sc-sec-field="mobile_columns"]', '1'),
        cards: []
      };
      getCards(secEl).forEach(function (cardEl) {
        secObj.cards.push({
          id: readFieldValue(cardEl, '[data-sl-sc-field="id"]', ''),
          enabled: Boolean((cardEl.querySelector('[data-sl-sc-field="enabled"]') || {}).checked),
          title: readFieldValue(cardEl, '[data-sl-sc-field="title"]', ''),
          description: readFieldValue(cardEl, '[data-sl-sc-field="description"]', ''),
          icon: readFieldValue(cardEl, '[data-sl-sc-field="icon"]', ''),
          image_source: readFieldValue(cardEl, '[data-sl-sc-field="image_source"]', 'none'),
          image_id: readFieldValue(cardEl, '[data-sl-sc-field="image_id"]', '0'),
          image_url: readFieldValue(cardEl, '[data-sl-sc-field="image_url"]', ''),
          link_type: readFieldValue(cardEl, '[data-sl-sc-field="link_type"]', 'none'),
          post_id: readFieldValue(cardEl, '[data-sl-sc-field="post_id"]', '0'),
          url: readFieldValue(cardEl, '[data-sl-sc-field="url"]', ''),
          new_tab: Boolean((cardEl.querySelector('[data-sl-sc-field="new_tab"]') || {}).checked)
        });
      });
      payload.sections.push(secObj);
    });
    return payload;
  }

  function restoreDisabledInputs() {
    sectionsBox.querySelectorAll('[data-sl-sc-tmp-disabled="1"]').forEach(function (el) {
      el.disabled = false;
      el.removeAttribute('data-sl-sc-tmp-disabled');
    });
    syncAll();
  }

  if (addSectionBtn) {
    addSectionBtn.addEventListener('click', addSection);
  }

  form.addEventListener('click', function (ev) {
    var btn = ev.target && ev.target.closest ? ev.target.closest('button') : null;
    if (!btn) {
      return;
    }

    if (btn.hasAttribute('data-sl-sc-add-card')) {
      var targetSec = btn.closest('[data-sl-sc-section]');
      addCard(targetSec, true);
      return;
    }

    if (btn.hasAttribute('data-sl-sc-section-up') || btn.hasAttribute('data-sl-sc-section-down')) {
      var sec = btn.closest('[data-sl-sc-section]');
      if (!sec) {
        return;
      }
      var dir = btn.hasAttribute('data-sl-sc-section-up') ? -1 : 1;
      var sibling = dir < 0 ? sec.previousElementSibling : sec.nextElementSibling;
      if (sibling && sibling.hasAttribute('data-sl-sc-section')) {
        if (dir < 0) {
          sectionsBox.insertBefore(sec, sibling);
        } else {
          sectionsBox.insertBefore(sibling, sec);
        }
        syncAll();
        if (!btn.disabled) {
          btn.focus();
        } else {
          var altBtn = sec.querySelector(dir < 0 ? '[data-sl-sc-section-down]' : '[data-sl-sc-section-up]');
          if (altBtn && !altBtn.disabled) {
            altBtn.focus();
          }
        }
        announce(i18n.sectionMoved || 'Section order updated.');
      }
      return;
    }

    if (btn.hasAttribute('data-sl-sc-section-delete-ask')) {
      var secDel = btn.closest('[data-sl-sc-section]');
      var confirmBox = secDel ? secDel.querySelector('[data-sl-sc-section-confirm]') : null;
      if (confirmBox) {
        confirmBox.hidden = false;
        var confirmBtn = confirmBox.querySelector('[data-sl-sc-section-delete-confirm]');
        if (confirmBtn) {
          confirmBtn.focus();
        }
      }
      return;
    }

    if (btn.hasAttribute('data-sl-sc-section-delete-cancel')) {
      var secCancel = btn.closest('[data-sl-sc-section]');
      var boxCancel = secCancel ? secCancel.querySelector('[data-sl-sc-section-confirm]') : null;
      if (boxCancel) {
        boxCancel.hidden = true;
      }
      var askBtn = secCancel ? secCancel.querySelector('[data-sl-sc-section-delete-ask]') : null;
      if (askBtn) {
        askBtn.focus();
      }
      return;
    }

    if (btn.hasAttribute('data-sl-sc-section-delete-confirm')) {
      var secRemove = btn.closest('[data-sl-sc-section]');
      if (secRemove) {
        secRemove.remove();
        syncAll();
        if (addSectionBtn) {
          addSectionBtn.focus();
        }
        announce(i18n.sectionDeleted || 'Section removed.');
      }
      return;
    }

    if (btn.hasAttribute('data-sl-sc-card-up') || btn.hasAttribute('data-sl-sc-card-down')) {
      var card = btn.closest('[data-sl-sc-card]');
      var parentBox = card ? card.parentNode : null;
      if (!card || !parentBox) {
        return;
      }
      var cDir = btn.hasAttribute('data-sl-sc-card-up') ? -1 : 1;
      var cSib = cDir < 0 ? card.previousElementSibling : card.nextElementSibling;
      if (cSib && cSib.hasAttribute('data-sl-sc-card')) {
        if (cDir < 0) {
          parentBox.insertBefore(card, cSib);
        } else {
          parentBox.insertBefore(cSib, card);
        }
        syncAll();
        if (!btn.disabled) {
          btn.focus();
        } else {
          var altCardBtn = card.querySelector(cDir < 0 ? '[data-sl-sc-card-down]' : '[data-sl-sc-card-up]');
          if (altCardBtn && !altCardBtn.disabled) {
            altCardBtn.focus();
          }
        }
        announce(i18n.cardMoved || 'Card order updated.');
      }
      return;
    }

    if (btn.hasAttribute('data-sl-sc-card-delete-ask')) {
      var cardDel = btn.closest('[data-sl-sc-card]');
      var cConfirm = cardDel ? cardDel.querySelector('[data-sl-sc-card-confirm]') : null;
      if (cConfirm) {
        cConfirm.hidden = false;
        var cConfirmBtn = cConfirm.querySelector('[data-sl-sc-card-delete-confirm]');
        if (cConfirmBtn) {
          cConfirmBtn.focus();
        }
      }
      return;
    }

    if (btn.hasAttribute('data-sl-sc-card-delete-cancel')) {
      var cardCancel = btn.closest('[data-sl-sc-card]');
      var cBoxCancel = cardCancel ? cardCancel.querySelector('[data-sl-sc-card-confirm]') : null;
      if (cBoxCancel) {
        cBoxCancel.hidden = true;
      }
      var cAskBtn = cardCancel ? cardCancel.querySelector('[data-sl-sc-card-delete-ask]') : null;
      if (cAskBtn) {
        cAskBtn.focus();
      }
      return;
    }

    if (btn.hasAttribute('data-sl-sc-card-delete-confirm')) {
      var cardRemove = btn.closest('[data-sl-sc-card]');
      var hostSec = cardRemove ? cardRemove.closest('[data-sl-sc-section]') : null;
      if (cardRemove) {
        cardRemove.remove();
        syncAll();
        var hostAdd = hostSec ? hostSec.querySelector('[data-sl-sc-add-card]') : null;
        if (hostAdd && !hostAdd.disabled) {
          hostAdd.focus();
        }
        announce(i18n.cardDeleted || 'Card removed.');
      }
      return;
    }

    if (btn.hasAttribute('data-sl-sc-media-choose')) {
      var mediaBox = btn.closest('[data-sl-sc-media]');
      if (mediaBox) {
        openMediaPicker(mediaBox);
      }
      return;
    }

    if (btn.hasAttribute('data-sl-sc-media-remove')) {
      var mediaBoxRm = btn.closest('[data-sl-sc-media]');
      if (mediaBoxRm) {
        updateMediaPreview(mediaBoxRm, 0, '');
      }
    }
  });

  form.addEventListener('change', function (ev) {
    var target = ev.target;
    if (!target) {
      return;
    }
    var cardEl = target.closest ? target.closest('[data-sl-sc-card]') : null;
    if (cardEl) {
      if (target.getAttribute('data-sl-sc-field') === 'icon') {
        updateIconPreview(cardEl);
      }
      syncAll();
      return;
    }
    if (target.closest && target.closest('[data-sl-sc-section]')) {
      syncAll();
    }
  });

  form.addEventListener('input', function (ev) {
    var target = ev.target;
    if (!target) {
      return;
    }
    if (target.getAttribute('data-sl-sc-field') === 'title' || target.getAttribute('data-sl-sc-sec-field') === 'title') {
      syncAll();
    }
  });

  var owner = form.closest('form');
  if (!owner) return;
  syncAll();
  var original = JSON.stringify(serializeState());
  var unchanged = form.querySelector('[data-sl-sc-unchanged]');
  var resetClicked = false;
  var resetBtn = owner.querySelector('[name="sl_reset"]');
  if (resetBtn) {
    resetBtn.formNoValidate = true;
    resetBtn.addEventListener('click', function () {
      resetClicked = true;
    });
  }

  owner.addEventListener('invalid', function (ev) {
    var el = ev.target;
    while (el && el !== owner) {
      if (el.tagName === 'DETAILS' && !el.open) {
        el.open = true;
      }
      el = el.parentElement;
    }
  }, true);

  owner.addEventListener('submit', function (ev) {
    var isReset = resetClicked || Boolean(ev.submitter && ev.submitter.name === 'sl_reset');
    resetClicked = false;

    if (jsonInput) {
      try {
        jsonInput.value = JSON.stringify(serializeState());
        unchanged.value = !isReset && original === jsonInput.value ? '1' : '0';
      } catch (e) {
        unchanged.value = '0';
        jsonInput.value = '';
      }
      if (jsonInput.value) {
        // Avoid PHP max_input_vars truncation on multi-section configs.
        var fieldEls = sectionsBox.querySelectorAll('input[name], select[name], textarea[name]');
        fieldEls.forEach(function (el) {
          if (!el.disabled) {
            el.disabled = true;
            el.setAttribute('data-sl-sc-tmp-disabled', '1');
          }
        });
      }
    }
  });

  window.addEventListener('pageshow', restoreDisabledInputs);

  syncAll();
})();
