;(function () {
	'use strict';

	window.__slCdnRan = window.__slCdnRan || {};
	if (window.__slCdnRan['snowlight-load-more']) {
		return;
	}
	window.__slCdnRan['snowlight-load-more'] = 1;

	if (
		typeof window === 'undefined' ||
		typeof document === 'undefined' ||
		typeof window.fetch !== 'function' ||
		typeof window.DOMParser !== 'function' ||
		typeof window.URL !== 'function' ||
		typeof window.Set !== 'function'
	) {
		return;
	}

	var POST_CARD_ID_RE = /^post-[1-9]\d*$/;
	var REQUEST_TIMEOUT_MS = 20000;
	var MAX_RESPONSE_BYTES = 4 * 1024 * 1024;
	var MAX_EMPTY_HOPS = 0;
	var uidSeq = 0;

	var FORBIDDEN_TAGS = {
		script: true,
		style: true,
		iframe: true,
		frame: true,
		frameset: true,
		object: true,
		embed: true,
		applet: true,
		base: true,
		link: true,
		meta: true,
		template: true,
		foreignobject: true,
		animate: true,
		set: true,
		discard: true,
		animatemotion: true,
		animatetransform: true
	};

	var URL_ATTRS = {
		href: true,
		src: true,
		'xlink:href': true,
		action: true,
		formaction: true,
		poster: true,
		cite: true
	};

	function parseSameOriginHttpUrl(rawHref, baseHref) {
		if (typeof rawHref !== 'string') {
			return null;
		}
		var trimmed = rawHref.trim();
		if (!trimmed) {
			return null;
		}
		var parsed;
		try {
			parsed = new URL(trimmed, baseHref || window.location.href);
		} catch (err) {
			return null;
		}
		if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
			return null;
		}
		if (parsed.origin !== window.location.origin) {
			return null;
		}
		return parsed;
	}

	function normalizePageKey(urlObj) {
		return urlObj.origin + urlObj.pathname + urlObj.search;
	}

	function isSafeUrlAttributeValue(attrName, rawValue) {
		if (typeof rawValue !== 'string') {
			return false;
		}
		var cleaned = rawValue.replace(/[\u0000-\u0020]+/g, '');
		if (!cleaned) {
			return false;
		}
		var lower = cleaned.toLowerCase();
		if (attrName === 'xlink:href' && lower.charAt(0) === '#') {
			return true;
		}
		if (
			lower.indexOf('javascript:') === 0 ||
			lower.indexOf('vbscript:') === 0 ||
			lower.indexOf('data:') === 0
		) {
			return false;
		}
		var schemeMatch = /^([a-z][a-z0-9+.-]*):/i.exec(lower);
		if (!schemeMatch) {
			return true;
		}
		var scheme = schemeMatch[1];
		if (attrName === 'href' || attrName === 'cite') {
			return scheme === 'http' || scheme === 'https' || scheme === 'mailto' || scheme === 'tel';
		}
		return scheme === 'http' || scheme === 'https';
	}

	function isSafeSrcsetValue(rawValue) {
		if (typeof rawValue !== 'string') {
			return false;
		}
		var cleaned = rawValue.replace(/[\u0000-\u001f]+/g, '');
		return !/(?:^|[\s,])(?:javascript|vbscript|data)\s*:/i.test(cleaned);
	}

	function isSafeStyleValue(rawValue) {
		if (typeof rawValue !== 'string') {
			return false;
		}
		var normalized = rawValue
			.replace(/\/\*[\s\S]*?\*\//g, '')
			.replace(/[\u0000-\u0020]+/g, '')
			.toLowerCase();
		return (
			normalized.indexOf('expression(') === -1 &&
			normalized.indexOf('javascript:') === -1 &&
			normalized.indexOf('vbscript:') === -1 &&
			normalized.indexOf('@import') === -1 &&
			normalized.indexOf('behavior:') === -1 &&
			normalized.indexOf('-moz-binding') === -1
		);
	}

	function isSameOriginCard(card, baseHref) {
		var primaryLink =
			card.querySelector(
				'h1 a[href], h2 a[href], h3 a[href], a[rel~="bookmark"][href], .post-card__title a[href], .entry-title a[href]'
			) || card.querySelector('a[href]');

		if (!primaryLink) {
			return true;
		}

		return parseSameOriginHttpUrl(primaryLink.getAttribute('href'), baseHref) !== null;
	}

	function sanitizeAttributes(el) {
		var tag = el.tagName ? el.tagName.toLowerCase() : '';
		var attrs = el.attributes;
		for (var i = attrs.length - 1; i >= 0; i--) {
			var attr = attrs[i];
			var name = attr.name.toLowerCase();
			var value = attr.value;

			if (name.indexOf('on') === 0 || name === 'srcdoc') {
				el.removeAttribute(attr.name);
				continue;
			}

			if (name === 'style') {
				if (!isSafeStyleValue(value)) {
					el.removeAttribute(attr.name);
				}
				continue;
			}

			if (name === 'srcset') {
				if (!isSafeSrcsetValue(value)) {
					el.removeAttribute(attr.name);
				}
				continue;
			}

			if (URL_ATTRS[name]) {
				if (tag === 'use' && value.trim().charAt(0) !== '#') {
					el.removeAttribute(attr.name);
				} else if (!isSafeUrlAttributeValue(name, value)) {
					el.removeAttribute(attr.name);
				}
			}
		}
	}

	function rewriteIntraCardIdRefs(root, remappedIds) {
		var refAttrs = ['aria-labelledby', 'aria-describedby', 'aria-controls', 'for'];
		var nodes = [root];
		var descendants = root.getElementsByTagName('*');
		for (var d = 0; d < descendants.length; d++) {
			nodes.push(descendants[d]);
		}

		for (var i = 0; i < nodes.length; i++) {
			var node = nodes[i];
			for (var r = 0; r < refAttrs.length; r++) {
				var attrName = refAttrs[r];
				var val = node.getAttribute(attrName);
				if (!val) {
					continue;
				}
				var tokens = val.trim().split(/\s+/);
				var changed = false;
				for (var t = 0; t < tokens.length; t++) {
					if (Object.prototype.hasOwnProperty.call(remappedIds, tokens[t])) {
						tokens[t] = remappedIds[tokens[t]];
						changed = true;
					}
				}
				if (changed) {
					node.setAttribute(attrName, tokens.join(' '));
				}
			}

			var hashAttrs = ['href', 'xlink:href'];
			for (var h = 0; h < hashAttrs.length; h++) {
				var hAttr = hashAttrs[h];
				var hVal = node.getAttribute(hAttr);
				if (hVal && hVal.charAt(0) === '#') {
					var targetId = hVal.slice(1);
					if (Object.prototype.hasOwnProperty.call(remappedIds, targetId)) {
						node.setAttribute(hAttr, '#' + remappedIds[targetId]);
					}
				}
			}
		}
	}

	function sanitizeCardClone(sourceCard, batchIds) {
		var clone = sourceCard.cloneNode(true);
		var descendants = clone.getElementsByTagName('*');
		var remappedIds = {};
		var hasRemapped = false;

		sanitizeAttributes(clone);

		for (var i = descendants.length - 1; i >= 0; i--) {
			var el = descendants[i];
			var tag = el.tagName ? el.tagName.toLowerCase() : '';
			if (FORBIDDEN_TAGS[tag]) {
				if (el.parentNode) {
					el.parentNode.removeChild(el);
				}
				continue;
			}

			sanitizeAttributes(el);

			var descId = el.getAttribute('id');
			if (descId) {
				if (batchIds.has(descId) || document.getElementById(descId) !== null) {
					var nextId;
					do {
						uidSeq += 1;
						nextId = descId + '-sl-' + uidSeq;
					} while (batchIds.has(nextId) || document.getElementById(nextId) !== null);
					el.setAttribute('id', nextId);
					batchIds.add(nextId);
					remappedIds[descId] = nextId;
					hasRemapped = true;
				} else {
					batchIds.add(descId);
				}
			}
		}

		if (hasRemapped) {
			rewriteIntraCardIdRefs(clone, remappedIds);
		}

		var images = clone.querySelectorAll('img');
		for (var m = 0; m < images.length; m++) {
			images[m].setAttribute('loading', 'lazy');
			images[m].setAttribute('fetchpriority', 'low');
		}

		clone.classList.remove('sl-card-appended');
		return clone;
	}

	function findPostGrid(nav) {
		var prev = nav.previousElementSibling;
		while (prev) {
			if (prev.classList && prev.classList.contains('post-grid')) {
				return prev;
			}
			if (prev.querySelector) {
				var nested = prev.querySelector('.post-grid');
				if (nested) {
					return nested;
				}
			}
			prev = prev.previousElementSibling;
		}
		if (nav.parentElement) {
			var siblingGrid = nav.parentElement.querySelector('.post-grid');
			if (siblingGrid) {
				return siblingGrid;
			}
		}
		return document.querySelector('main .post-grid, .post-grid');
	}

	function extractNextPageUrl(parsedDoc, finalUrlHref) {
		var remoteNav = parsedDoc.querySelector('[data-sl-load-more]');
		var remoteLink = null;
		if (remoteNav) {
			remoteLink = remoteNav.querySelector('[data-sl-load-more-trigger][href]');
		} else {
			remoteLink = parsedDoc.querySelector('.navigation.pagination a.next.page-numbers[href]');
		}
		if (!remoteLink) {
			return null;
		}
		return parseSameOriginHttpUrl(remoteLink.getAttribute('href'), finalUrlHref);
	}

	function focusWithoutScroll(el) {
		if (!el || typeof el.focus !== 'function') {
			return;
		}
		try {
			el.focus({ preventScroll: true });
		} catch (err) {
			el.focus();
		}
	}

	function formatCountMessage(template, count) {
		return String(template || '').replace('%d', String(count));
	}

	function abortFetchController(controller) {
		if (!controller || typeof controller.abort !== 'function') {
			return;
		}
		if (controller.signal && controller.signal.aborted) {
			return;
		}
		try {
			controller.abort();
		} catch (err) {
			// Ignore abort errors during cleanup.
		}
	}

	function cancelReadableStream(streamOrReader) {
		if (!streamOrReader || typeof streamOrReader.cancel !== 'function') {
			return Promise.resolve();
		}
		try {
			return Promise.resolve(streamOrReader.cancel()).catch(function () {});
		} catch (err) {
			return Promise.resolve();
		}
	}

	function readBoundedResponseText(response, maxBytes, controller, isStale) {
		var rawContentLength =
			response && response.headers && typeof response.headers.get === 'function'
				? response.headers.get('content-length')
				: null;
		if (rawContentLength !== null && rawContentLength !== undefined) {
			var trimmedLength = String(rawContentLength).trim();
			if (/^\d+$/.test(trimmedLength) && parseInt(trimmedLength, 10) > maxBytes) {
				cancelReadableStream(response.body);
				abortFetchController(controller);
				return Promise.reject(new Error('Response too large'));
			}
		}

		var hasStream = Boolean(response && response.body && typeof response.body.getReader === 'function');
		var hasTextDecoder = typeof window.TextDecoder === 'function';

		if (hasStream && hasTextDecoder) {
			return new Promise(function (resolve, reject) {
				var decoder;
				var reader;
				try {
					decoder = new window.TextDecoder('utf-8');
					reader = response.body.getReader();
				} catch (err) {
					reject(err);
					return;
				}

				var signal = controller && controller.signal ? controller.signal : null;
				var totalBytes = 0;
				var chunks = [];
				var settled = false;
				var abortedBySignal = false;
				var onAbort = null;

				function removeAbortListener() {
					if (signal && onAbort && typeof signal.removeEventListener === 'function') {
						signal.removeEventListener('abort', onAbort);
						onAbort = null;
					}
				}

				function releaseReader() {
					if (reader && typeof reader.releaseLock === 'function') {
						try {
							reader.releaseLock();
						} catch (err) {
							// Ignore if lock is already released or stream errored.
						}
					}
				}

				function settle(isReject, value) {
					if (settled) {
						return;
					}
					settled = true;
					chunks = null;
					removeAbortListener();
					releaseReader();
					if (isReject) {
						reject(value);
					} else {
						resolve(value);
					}
				}

				function cancelAndSettle(isReject, value) {
					if (settled) {
						return;
					}
					settled = true;
					chunks = null;
					removeAbortListener();
					cancelReadableStream(reader);
					abortFetchController(controller);
					releaseReader();
					if (isReject) {
						reject(value);
					} else {
						resolve(value);
					}
				}

				if (signal && typeof signal.addEventListener === 'function') {
					onAbort = function () {
						abortedBySignal = true;
						cancelAndSettle(true, new Error('Request aborted'));
					};
					signal.addEventListener('abort', onAbort);
				}

				function pump() {
					if (settled) {
						return;
					}
					if (abortedBySignal || (signal && signal.aborted)) {
						cancelAndSettle(true, new Error('Request aborted'));
						return;
					}
					if (typeof isStale === 'function' && isStale()) {
						cancelAndSettle(false, null);
						return;
					}

					var readPromise;
					try {
						readPromise = reader.read();
					} catch (err) {
						settle(true, err);
						return;
					}

					Promise.resolve(readPromise).then(
						function (result) {
							if (settled) {
								return;
							}
							if (abortedBySignal || (signal && signal.aborted)) {
								cancelAndSettle(true, new Error('Request aborted'));
								return;
							}
							if (typeof isStale === 'function' && isStale()) {
								cancelAndSettle(false, null);
								return;
							}
							if (!result || result.done) {
								var trailing;
								try {
									trailing = decoder.decode();
								} catch (decodeEndErr) {
									settle(true, decodeEndErr);
									return;
								}
								if (trailing) {
									chunks.push(trailing);
								}
								settle(false, chunks.join(''));
								return;
							}

							var chunk = result.value;
							if (chunk !== undefined && chunk !== null) {
								var chunkLen = typeof chunk.byteLength === 'number' ? chunk.byteLength : -1;
								if (chunkLen < 0 || !isFinite(chunkLen)) {
									cancelAndSettle(true, new Error('Unexpected stream chunk'));
									return;
								}
								totalBytes += chunkLen;
								if (totalBytes > maxBytes) {
									cancelAndSettle(true, new Error('Response too large'));
									return;
								}
								if (chunkLen > 0) {
									var piece;
									try {
										piece = decoder.decode(chunk, { stream: true });
									} catch (decodeErr) {
										cancelAndSettle(true, decodeErr);
										return;
									}
									if (piece) {
										chunks.push(piece);
									}
								}
							}
							pump();
						},
						function (err) {
							settle(true, err);
						}
					);
				}

				pump();
			});
		}

		if (!response || typeof response.text !== 'function') {
			return Promise.reject(new Error('Unsupported response body'));
		}

		return response.text().then(function (html) {
			if (controller && controller.signal && controller.signal.aborted) {
				throw new Error('Request aborted');
			}
			if (typeof html !== 'string') {
				throw new Error('Invalid response text');
			}
			if (html.length > maxBytes) {
				throw new Error('Response too large');
			}
			return html;
		});
	}

	function initLoadMoreNav(nav) {
		if (!nav || nav.getAttribute('data-sl-load-more-bound') === '1') {
			return;
		}
		var trigger = nav.querySelector('[data-sl-load-more-trigger][href]');
		if (!trigger) {
			return;
		}
		nav.setAttribute('data-sl-load-more-bound', '1');

		var HISTORY_STATE_KEY = 'snowlightLoadMore';
		var MAX_RESTORE_PAGES = 8;
		var MAX_SCROLL_Y = 200000;

		var statusEl = nav.querySelector('[data-sl-load-more-status]');
		var labels = {
			idle: nav.getAttribute('data-sl-label-idle') || trigger.textContent.trim(),
			loading: nav.getAttribute('data-sl-label-loading') || '正在加载…',
			statusLoading: nav.getAttribute('data-sl-status-loading') || '正在加载更早的文章…',
			statusLoaded: nav.getAttribute('data-sl-status-loaded') || '已加载 %d 篇更早的文章',
			statusEnd: nav.getAttribute('data-sl-status-end') || '已经到底了，没有更多文章了',
			statusError: nav.getAttribute('data-sl-status-error') || '加载失败，再次点击将直接打开下一页',
			statusEmpty: nav.getAttribute('data-sl-status-empty') || '当前页暂无新文章，可继续点击加载更早的文章'
		};

		var visitedUrls = new Set();
		var currentUrl = parseSameOriginHttpUrl(window.location.href, window.location.href);
		var listingUrl = currentUrl ? normalizePageKey(currentUrl) : '';
		if (currentUrl) {
			visitedUrls.add(normalizePageKey(currentUrl));
		}

		var seenArticleIds = new Set();
		var existingArticles = document.querySelectorAll('article[id]');
		for (var i = 0; i < existingArticles.length; i++) {
			var existingId = existingArticles[i].getAttribute('id');
			if (existingId && POST_CARD_ID_RE.test(existingId)) {
				seenArticleIds.add(existingId);
			}
		}

		var isLoading = false;
		var requestSeq = 0;
		var failedPageKey = '';
		var loadedPageCount = 0;
		var isRestoring = false;
		var isScrollRestorePending = false;
		var restoreHandled = false;
		var onRestoreAppend = null;
		var abortActiveRestore = null;

		function isPlainObject(value) {
			return value !== null && typeof value === 'object' && !Array.isArray(value);
		}

		function getCurrentScrollY() {
			var y =
				typeof window.scrollY === 'number'
					? window.scrollY
					: window.pageYOffset ||
					  (document.documentElement ? document.documentElement.scrollTop : 0) ||
					  0;
			return isFinite(y) && y > 0 ? y : 0;
		}

		function getCurrentScrollX() {
			var x =
				typeof window.scrollX === 'number'
					? window.scrollX
					: window.pageXOffset ||
					  (document.documentElement ? document.documentElement.scrollLeft : 0) ||
					  0;
			return isFinite(x) && x > 0 ? x : 0;
		}

		function getBoundedScrollY() {
			var y = Math.round(getCurrentScrollY());
			if (y < 0) {
				return 0;
			}
			return y > MAX_SCROLL_Y ? MAX_SCROLL_Y : y;
		}

		function scrollToInstant(y) {
			var x = getCurrentScrollX();
			if (document.documentElement && 'scrollBehavior' in document.documentElement.style) {
				try {
					window.scrollTo({ left: x, top: y, behavior: 'instant' });
					return;
				} catch (e) {
					// Fall back to numeric scrollTo below.
				}
			}
			window.scrollTo(x, y);
		}

		function isBackForwardNavigation() {
			try {
				if (window.performance && typeof window.performance.getEntriesByType === 'function') {
					var entries = window.performance.getEntriesByType('navigation');
					if (entries && entries.length > 0 && entries[0] && typeof entries[0].type === 'string') {
						return entries[0].type === 'back_forward';
					}
				}
			} catch (e) {
				// Fall through to legacy NavigationTiming check.
			}
			try {
				if (window.performance && window.performance.navigation) {
					return window.performance.navigation.type === 2;
				}
			} catch (e2) {
				// Ignore.
			}
			return false;
		}

		function readRawHistoryState() {
			try {
				return window.history ? window.history.state : null;
			} catch (e) {
				return null;
			}
		}

		function readSavedState() {
			if (!listingUrl) {
				return null;
			}
			var rawState = readRawHistoryState();
			if (!isPlainObject(rawState)) {
				return null;
			}
			var saved = rawState[HISTORY_STATE_KEY];
			if (!isPlainObject(saved)) {
				return null;
			}
			if (typeof saved.url !== 'string' || saved.url !== listingUrl) {
				return null;
			}
			if (
				typeof saved.pages !== 'number' ||
				!isFinite(saved.pages) ||
				Math.floor(saved.pages) !== saved.pages ||
				saved.pages < 1 ||
				saved.pages > MAX_RESTORE_PAGES
			) {
				return null;
			}
			if (
				typeof saved.scrollY !== 'number' ||
				!isFinite(saved.scrollY) ||
				Math.floor(saved.scrollY) !== saved.scrollY ||
				saved.scrollY < 0 ||
				saved.scrollY > MAX_SCROLL_Y
			) {
				return null;
			}
			var nextCursor = saved.nextCursor === '' ? '' : parseSameOriginHttpUrl(saved.nextCursor, listingUrl);
			if (saved.nextCursor !== '' && !nextCursor) {
				return null;
			}
			return {
				pages: saved.pages,
				scrollY: saved.scrollY,
				nextCursor: nextCursor ? nextCursor.href : ''
			};
		}

		function persistState() {
			if (!listingUrl || loadedPageCount <= 0 || isRestoring || isScrollRestorePending) {
				return;
			}
			if (!window.history || typeof window.history.replaceState !== 'function') {
				return;
			}
			var nowUrl = parseSameOriginHttpUrl(window.location.href, window.location.href);
			if (!nowUrl || normalizePageKey(nowUrl) !== listingUrl) {
				return;
			}

			var rawState = readRawHistoryState();
			if (rawState !== null && rawState !== undefined && !isPlainObject(rawState)) {
				return;
			}

			var pagesToSave = loadedPageCount > MAX_RESTORE_PAGES ? MAX_RESTORE_PAGES : loadedPageCount;
			var scrollYToSave = getBoundedScrollY();
			var nextCursor = trigger ? parseSameOriginHttpUrl(trigger.getAttribute('href'), listingUrl) : null;
			var nextCursorToSave = nextCursor ? nextCursor.href : '';
			if (rawState && isPlainObject(rawState[HISTORY_STATE_KEY])) {
				var prev = rawState[HISTORY_STATE_KEY];
				if (prev.url === listingUrl && prev.pages === pagesToSave && prev.scrollY === scrollYToSave && prev.nextCursor === nextCursorToSave) {
					return;
				}
			}

			var nextState = {};
			if (rawState) {
				var keys = Object.keys(rawState);
				for (var k = 0; k < keys.length; k++) {
					nextState[keys[k]] = rawState[keys[k]];
				}
			}
			nextState[HISTORY_STATE_KEY] = {
				url: listingUrl,
				pages: pagesToSave,
				scrollY: scrollYToSave,
				nextCursor: nextCursorToSave
			};

			try {
				window.history.replaceState(nextState, '');
			} catch (e) {
				// Ignore blocked or rate-limited history writes.
			}
		}

		function clearSavedState() {
			if (!listingUrl || !window.history || typeof window.history.replaceState !== 'function') {
				return;
			}
			var nowUrl = parseSameOriginHttpUrl(window.location.href, window.location.href);
			if (!nowUrl || normalizePageKey(nowUrl) !== listingUrl) {
				return;
			}
			var rawState = readRawHistoryState();
			if (!isPlainObject(rawState) || !Object.prototype.hasOwnProperty.call(rawState, HISTORY_STATE_KEY)) {
				return;
			}
			var keys = Object.keys(rawState);
			var nextState = null;
			for (var k = 0; k < keys.length; k++) {
				if (keys[k] === HISTORY_STATE_KEY) {
					continue;
				}
				if (nextState === null) {
					nextState = {};
				}
				nextState[keys[k]] = rawState[keys[k]];
			}
			try {
				window.history.replaceState(nextState, '');
			} catch (e) {
				// Ignore blocked history writes.
			}
		}

		function isScrollKey(event) {
			var key = event.key;
			if (
				key !== 'ArrowDown' &&
				key !== 'ArrowUp' &&
				key !== 'PageDown' &&
				key !== 'PageUp' &&
				key !== 'Home' &&
				key !== 'End' &&
				key !== ' ' &&
				key !== 'Spacebar'
			) {
				return false;
			}
			var target = event.target;
			var tag = target && target.tagName ? target.tagName.toLowerCase() : '';
			if (tag === 'input' || tag === 'textarea' || tag === 'select' || (target && target.isContentEditable)) {
				return false;
			}
			return true;
		}

		function setStatus(mode, text) {
			if (!statusEl) {
				return;
			}
			statusEl.classList.remove('sl-load-more-status--sr', 'is-end', 'is-error');
			if (mode === 'sr') {
				statusEl.classList.add('sl-load-more-status--sr');
				if (trigger) {
					trigger.removeAttribute('aria-describedby');
				}
			} else if (mode === 'end') {
				statusEl.classList.add('is-end');
				if (trigger) {
					trigger.removeAttribute('aria-describedby');
				}
			} else if (mode === 'error') {
				statusEl.classList.add('is-error');
				if (trigger && statusEl.id) {
					trigger.setAttribute('aria-describedby', statusEl.id);
				}
			}
			statusEl.textContent = text;
		}

		function setBusy(busy, grid) {
			isLoading = busy;
			if (trigger) {
				if (busy) {
					trigger.setAttribute('aria-busy', 'true');
					trigger.classList.add('is-loading');
					trigger.textContent = labels.loading;
				} else {
					trigger.removeAttribute('aria-busy');
					trigger.classList.remove('is-loading');
					trigger.textContent = labels.idle;
				}
			}
			if (grid) {
				if (busy) {
					grid.setAttribute('aria-busy', 'true');
				} else {
					grid.removeAttribute('aria-busy');
				}
			}
		}

		function finishTerminal(message) {
			var triggerHadFocus = Boolean(trigger && document.activeElement === trigger);
			nav.classList.add('is-complete');
			setStatus('end', message || labels.statusEnd);

			if (triggerHadFocus) {
				if (statusEl) {
					statusEl.setAttribute('tabindex', '-1');
					focusWithoutScroll(statusEl);
				} else {
					focusWithoutScroll(nav.querySelector('.sl-load-more-prev'));
				}
			}

			if (trigger && trigger.parentNode) {
				trigger.parentNode.removeChild(trigger);
			}
			trigger = null;

			var actions = nav.querySelector('[data-sl-load-more-actions]');
			if (actions && actions.children.length === 0 && actions.parentNode) {
				actions.parentNode.removeChild(actions);
			}
		}

		function loadPage(grid, targetUrl, hopCount, isRestore) {
			var seq = ++requestSeq;
			var targetKey = normalizePageKey(targetUrl);

			if (hopCount === 0 && !isRestore) {
				failedPageKey = '';
				setBusy(true, grid);
				setStatus('sr', labels.statusLoading);
			}

			var controller = typeof window.AbortController === 'function' ? new window.AbortController() : null;
			var timeoutId = controller
				? window.setTimeout(function () {
						controller.abort();
				  }, REQUEST_TIMEOUT_MS)
				: null;

			function clearTimer() {
				if (timeoutId !== null) {
					window.clearTimeout(timeoutId);
					timeoutId = null;
				}
			}

			var fetchOptions = {
				method: 'GET',
				credentials: 'same-origin',
				mode: 'same-origin',
				redirect: 'follow',
				headers: {
					Accept: 'text/html,application/xhtml+xml'
				}
			};
			if (controller) {
				fetchOptions.signal = controller.signal;
			}

			return window
				.fetch(targetUrl.href, fetchOptions)
				.then(function (response) {
					if (seq !== requestSeq) {
						return null;
					}
					if (!response.ok) {
						throw new Error('HTTP ' + response.status);
					}
					if (response.type === 'opaque' || response.type === 'opaqueredirect') {
						throw new Error('Opaque response');
					}

					var finalUrl = parseSameOriginHttpUrl(
						response.url ? response.url : targetUrl.href,
						targetUrl.href
					);
					if (!finalUrl) {
						throw new Error('Cross-origin response');
					}

					var mimeType = (response.headers.get('content-type') || '').split(';')[0].trim().toLowerCase();
					if (mimeType !== 'text/html' && mimeType !== 'application/xhtml+xml') {
						throw new Error('Unexpected content type');
					}
					var disposition = (response.headers.get('content-disposition') || '').split(';')[0].trim().toLowerCase();
					if (disposition === 'attachment') {
						throw new Error('Unexpected content disposition');
					}

					var finalKey = normalizePageKey(finalUrl);
					if (visitedUrls.has(finalKey)) {
						return { loopDetected: true };
					}

					return readBoundedResponseText(response, MAX_RESPONSE_BYTES, controller, function () {
						return seq !== requestSeq;
					}).then(function (html) {
						if (html === null) {
							return null;
						}
						return {
							html: html,
							finalUrl: finalUrl,
							finalKey: finalKey
						};
					});
				})
				.then(function (payload) {
					clearTimer();
					if (!payload || seq !== requestSeq) {
						return { ok: false, stale: true };
					}
					if (payload.loopDetected) {
						if (!isRestore) {
							setBusy(false, grid);
						}
						finishTerminal(labels.statusEnd);
						return { ok: true, appended: 0, nextUrl: null, terminal: true };
					}

					var template = document.createElement('template');
					template.innerHTML = payload.html;
					var parsedDoc = template.content;
					var remoteGrid = parsedDoc.querySelector('.post-grid');
					if (!remoteGrid) {
						throw new Error('Missing post grid in response');
					}

					visitedUrls.add(targetKey);
					visitedUrls.add(payload.finalKey);

					var fragment = document.createDocumentFragment();
					var batchIds = new Set();
					var appendedCount = 0;
					var children = remoteGrid.children;

					for (var c = 0; c < children.length; c++) {
						var child = children[c];
						if (
							child.nodeType !== 1 ||
							!child.tagName ||
							child.tagName.toLowerCase() !== 'article' ||
							!child.classList.contains('post-card')
						) {
							continue;
						}

						var cardId = child.getAttribute('id') || '';
						if (!POST_CARD_ID_RE.test(cardId)) {
							continue;
						}
						if (seenArticleIds.has(cardId) || batchIds.has(cardId) || document.getElementById(cardId) !== null) {
							continue;
						}
						if (!isSameOriginCard(child, payload.finalUrl.href)) {
							continue;
						}

						seenArticleIds.add(cardId);
						batchIds.add(cardId);

						var cleanCard = sanitizeCardClone(child, batchIds);
						if (!isRestore) {
							cleanCard.classList.add('sl-card-appended');
						}
						fragment.appendChild(document.importNode(cleanCard, true));
						appendedCount += 1;
					}

					var nextUrl = extractNextPageUrl(parsedDoc, payload.finalUrl.href);
					if (nextUrl && visitedUrls.has(normalizePageKey(nextUrl))) {
						nextUrl = null;
					}

					if (appendedCount > 0) {
						if (isRestore && onRestoreAppend) {
							onRestoreAppend();
						}
						grid.appendChild(fragment);
						loadedPageCount += 1;
						if (!isRestore) {
							setBusy(false, grid);
						}
						if (nextUrl && trigger) {
							trigger.setAttribute('href', nextUrl.href);
							if (!isRestore) {
								setStatus('sr', formatCountMessage(labels.statusLoaded, appendedCount));
							}
						} else {
							finishTerminal(labels.statusEnd);
						}
						if (!isRestore) {
							persistState();
						}
						return {
							ok: true,
							appended: appendedCount,
							nextUrl: nextUrl,
							terminal: !(nextUrl && trigger)
						};
					}

					if (nextUrl && hopCount < MAX_EMPTY_HOPS) {
						if (trigger) {
							trigger.setAttribute('href', nextUrl.href);
						}
						return loadPage(grid, nextUrl, hopCount + 1, isRestore);
					}

					if (!isRestore) {
						setBusy(false, grid);
					}
					if (nextUrl && trigger) {
						trigger.setAttribute('href', nextUrl.href);
						if (!isRestore) {
							setStatus('sr', labels.statusEmpty);
						}
					} else {
						finishTerminal(labels.statusEnd);
					}
					return {
						ok: true,
						appended: 0,
						nextUrl: nextUrl,
						terminal: !(nextUrl && trigger)
					};
				})
				.catch(function () {
					clearTimer();
					if (seq !== requestSeq) {
						return { ok: false, stale: true };
					}
					if (!isRestore) {
						setBusy(false, grid);
						failedPageKey = targetKey;
						setStatus('error', labels.statusError);
					}
					return { ok: false, error: true };
				});
		}

		function restoreSavedState(grid, saved) {
			if (!grid || !trigger || !saved) {
				return;
			}

			isRestoring = true;
			isScrollRestorePending = false;
			failedPageKey = '';
			setBusy(true, grid);
			setStatus('sr', labels.statusLoading);

			var userScrolled = false;
			var suppressScrollCheck = true;
			var baselineScrollY = getCurrentScrollY();
			var scrollListenRafId = null;
			var scrollSyncRafId = null;
			var restoreRaf1 = null;
			var restoreRaf2 = null;
			var scrollListenerAttached = false;
			var passiveOpt = { passive: true };

			function nextFrame(fn) {
				if (typeof window.requestAnimationFrame === 'function') {
					return window.requestAnimationFrame(fn);
				}
				return window.setTimeout(fn, 0);
			}

			function cancelFrame(id) {
				if (id === null) {
					return;
				}
				if (typeof window.cancelAnimationFrame === 'function') {
					window.cancelAnimationFrame(id);
				} else {
					window.clearTimeout(id);
				}
			}

			function cleanupScrollTrackers() {
				window.removeEventListener('wheel', markUserScrolled, passiveOpt);
				window.removeEventListener('touchmove', markUserScrolled, passiveOpt);
				window.removeEventListener('keydown', onKeyDown, false);
				if (scrollListenerAttached) {
					window.removeEventListener('scroll', onScroll, passiveOpt);
					scrollListenerAttached = false;
				}
				cancelFrame(scrollListenRafId);
				scrollListenRafId = null;
				cancelFrame(scrollSyncRafId);
				scrollSyncRafId = null;
				cancelFrame(restoreRaf1);
				restoreRaf1 = null;
				cancelFrame(restoreRaf2);
				restoreRaf2 = null;
			}

			function markUserScrolled() {
				userScrolled = true;
				isScrollRestorePending = false;
				cleanupScrollTrackers();
				if (!isRestoring) {
					abortActiveRestore = null;
					onRestoreAppend = null;
				}
			}

			function onKeyDown(event) {
				if (isScrollKey(event)) {
					markUserScrolled();
				}
			}

			function onScroll() {
				if (suppressScrollCheck) {
					return;
				}
				if (Math.abs(getCurrentScrollY() - baselineScrollY) > 16) {
					markUserScrolled();
				}
			}

			onRestoreAppend = function () {
				if (userScrolled) {
					return;
				}
				suppressScrollCheck = true;
				cancelFrame(scrollSyncRafId);
				scrollSyncRafId = nextFrame(function () {
					scrollSyncRafId = null;
					if (!isRestoring || userScrolled) {
						return;
					}
					baselineScrollY = getCurrentScrollY();
					suppressScrollCheck = false;
				});
			};

			abortActiveRestore = function () {
				var wasRestoring = isRestoring;
				isRestoring = false;
				isScrollRestorePending = false;
				onRestoreAppend = null;
				abortActiveRestore = null;
				cleanupScrollTrackers();
				if (wasRestoring) {
					requestSeq += 1;
					setBusy(false, grid);
				}
			};

			window.addEventListener('wheel', markUserScrolled, passiveOpt);
			window.addEventListener('touchmove', markUserScrolled, passiveOpt);
			window.addEventListener('keydown', onKeyDown, false);
			scrollListenRafId = nextFrame(function () {
				scrollListenRafId = null;
				if (!isRestoring || userScrolled) {
					return;
				}
				baselineScrollY = getCurrentScrollY();
				window.addEventListener('scroll', onScroll, passiveOpt);
				scrollListenerAttached = true;
				if (scrollSyncRafId === null) {
					suppressScrollCheck = false;
				}
			});

			var totalAppended = 0;
			var pagesAttempted = 0;

			function finalizeRestore(endedTerminally) {
				isRestoring = false;
				onRestoreAppend = null;
				setBusy(false, grid);

				if (!endedTerminally) {
					if (totalAppended > 0) {
						setStatus('sr', formatCountMessage(labels.statusLoaded, totalAppended));
					} else {
						setStatus('sr', '');
					}
				}

				var finalCursor = trigger ? parseSameOriginHttpUrl(trigger.getAttribute('href'), listingUrl) : null;
				var cursorMatches = (finalCursor ? finalCursor.href : '') === saved.nextCursor;
				if (userScrolled || totalAppended <= 0 || pagesAttempted !== saved.pages || !cursorMatches) {
					isScrollRestorePending = false;
					abortActiveRestore = null;
					cleanupScrollTrackers();
					return;
				}

				isScrollRestorePending = true;
				suppressScrollCheck = true;
				restoreRaf1 = nextFrame(function () {
					restoreRaf1 = null;
					if (userScrolled) {
						isScrollRestorePending = false;
						abortActiveRestore = null;
						cleanupScrollTrackers();
						return;
					}
					restoreRaf2 = nextFrame(function () {
						restoreRaf2 = null;
						var shouldScroll = !userScrolled;
						isScrollRestorePending = false;
						abortActiveRestore = null;
						cleanupScrollTrackers();
						if (!shouldScroll) {
							return;
						}
						var docHeight = Math.max(
							document.documentElement ? document.documentElement.scrollHeight : 0,
							document.body ? document.body.scrollHeight : 0
						);
						var maxScrollY = Math.max(0, docHeight - (window.innerHeight || 0));
						var targetY = saved.scrollY > maxScrollY ? maxScrollY : saved.scrollY;
						if (Math.abs(getCurrentScrollY() - targetY) > 1) {
							scrollToInstant(targetY);
						}
					});
				});
			}

			function loadNextStep() {
				if (!isRestoring) {
					return;
				}
				if (pagesAttempted >= saved.pages || !trigger) {
					finalizeRestore(!trigger);
					return;
				}

				var nextTargetUrl = parseSameOriginHttpUrl(trigger.getAttribute('href'), window.location.href);
				if (!nextTargetUrl) {
					finalizeRestore(false);
					return;
				}
				if (visitedUrls.has(normalizePageKey(nextTargetUrl))) {
					finishTerminal(labels.statusEnd);
					finalizeRestore(true);
					return;
				}

				pagesAttempted += 1;
				loadPage(grid, nextTargetUrl, 0, true).then(function (result) {
					if (!isRestoring) {
						return;
					}
					if (!result || !result.ok) {
						finalizeRestore(false);
						return;
					}
					totalAppended += result.appended || 0;
					if (result.terminal || !result.nextUrl || !trigger) {
						finalizeRestore(Boolean(result.terminal || !trigger));
						return;
					}
					loadNextStep();
				});
			}

			loadNextStep();
		}

		function handleInitialBackRestore(persisted) {
			if (persisted) {
				restoreHandled = true;
				return;
			}
			if (restoreHandled) {
				return;
			}
			restoreHandled = true;

			if (!isBackForwardNavigation()) {
				clearSavedState();
				return;
			}

			if (isLoading || loadedPageCount > 0 || requestSeq > 0 || !trigger) {
				return;
			}

			var saved = readSavedState();
			if (!saved) {
				return;
			}

			var grid = findPostGrid(nav);
			if (!grid) {
				return;
			}

			restoreSavedState(grid, saved);
		}

		window.addEventListener('pageshow', function (event) {
			handleInitialBackRestore(Boolean(event && event.persisted));
		});

		if (document.readyState === 'complete') {
			window.setTimeout(function () {
				if (!restoreHandled) {
					handleInitialBackRestore(false);
				}
			}, 0);
		}

		window.addEventListener('pagehide', function (event) {
			if (isRestoring || isScrollRestorePending) {
				if (abortActiveRestore && !event.persisted) {
					abortActiveRestore();
				}
				return;
			}
			if (loadedPageCount > 0) {
				persistState();
			}
		});

		document.addEventListener('click', function (event) {
			if (
				loadedPageCount <= 0 ||
				isRestoring ||
				isScrollRestorePending ||
				event.defaultPrevented ||
				event.button !== 0 ||
				event.metaKey ||
				event.ctrlKey ||
				event.shiftKey ||
				event.altKey
			) {
				return;
			}

			var target = event.target;
			if (target && target.nodeType !== 1) {
				target = target.parentElement;
			}
			var link = target && typeof target.closest === 'function' ? target.closest('a[href]') : null;
			if (!link) {
				return;
			}

			var linkTarget = link.getAttribute('target');
			if ((linkTarget && linkTarget.toLowerCase() !== '_self') || link.hasAttribute('download')) {
				return;
			}

			var rawHref = (link.getAttribute('href') || '').trim();
			if (!rawHref || rawHref.charAt(0) === '#' || rawHref.toLowerCase().indexOf('javascript:') === 0) {
				return;
			}

			persistState();
		});

		trigger.addEventListener('click', function (event) {
			if (
				event.defaultPrevented ||
				event.button !== 0 ||
				event.metaKey ||
				event.ctrlKey ||
				event.shiftKey ||
				event.altKey
			) {
				return;
			}

			var targetAttr = trigger.getAttribute('target');
			if ((targetAttr && targetAttr.toLowerCase() !== '_self') || trigger.hasAttribute('download')) {
				return;
			}

			var grid = findPostGrid(nav);
			if (!grid) {
				return;
			}

			var targetUrl = parseSameOriginHttpUrl(trigger.getAttribute('href'), window.location.href);
			if (!targetUrl) {
				return;
			}

			var targetKey = normalizePageKey(targetUrl);
			if (failedPageKey && failedPageKey === targetKey) {
				return;
			}

			if (isLoading) {
				event.preventDefault();
				return;
			}

			if (visitedUrls.has(targetKey)) {
				event.preventDefault();
				finishTerminal(labels.statusEnd);
				return;
			}

			if (abortActiveRestore) {
				abortActiveRestore();
			}

			event.preventDefault();
			loadPage(grid, targetUrl, 0, false);
		});
	}

	function initAll() {
		var navs = document.querySelectorAll('[data-sl-load-more]');
		for (var i = 0; i < navs.length; i++) {
			initLoadMoreNav(navs[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAll, { once: true });
	} else {
		initAll();
	}
})();
