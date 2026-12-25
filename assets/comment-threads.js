(function () {
	'use strict';

	window.__slCdnRan = window.__slCdnRan || {};
	if (window.__slCdnRan['snowlight-comment-threads']) {
		return;
	}
	window.__slCdnRan['snowlight-comment-threads'] = 1;

	var VISIBLE_LIMIT = 2;
	var config = window.snowlightCommentThreads || {};
	var labels = {
		expandLabel: typeof config.expandLabel === 'string' && config.expandLabel ? config.expandLabel : '共%d条回复，点击查看',
		collapseLabel: typeof config.collapseLabel === 'string' && config.collapseLabel ? config.collapseLabel : '收起回复',
		expandedStatus: typeof config.expandedStatus === 'string' && config.expandedStatus ? config.expandedStatus : '已展开全部回复',
		collapsedStatus: typeof config.collapsedStatus === 'string' && config.collapsedStatus ? config.collapsedStatus : '已收起部分回复',
		activeReplyStatus: typeof config.activeReplyStatus === 'string' && config.activeReplyStatus ? config.activeReplyStatus : '当前正在回复此条评论，已保持展开'
	};

	function formatExpandLabel(count) {
		return labels.expandLabel.replace('%d', String(count));
	}

	function prefersReducedMotion() {
		return Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	}

	function getDirectChildrenList(topItem) {
		var children = topItem.children;
		for (var i = 0; i < children.length; i += 1) {
			if (children[i].tagName === 'OL' && children[i].classList.contains('children')) {
				return children[i];
			}
		}
		return null;
	}

	function hasPendingComment(container) {
		return Boolean(container.querySelector('.comment-awaiting-moderation, .unapproved'));
	}

	function getNormalDescendants(childrenList) {
		var all = childrenList.querySelectorAll('li.comment');
		var result = [];
		for (var i = 0; i < all.length; i += 1) {
			var item = all[i];
			if (!item.classList.contains('pingback') && !item.classList.contains('trackback')) {
				result.push(item);
			}
		}
		return result;
	}

	function ensureUniqueId(listEl, fallbackKey) {
		if (listEl.id) {
			return listEl.id;
		}
		var base = 'sl-replies-' + fallbackKey;
		var candidate = base;
		var n = 2;
		while (document.getElementById(candidate)) {
			candidate = base + '-' + n;
			n += 1;
		}
		listEl.id = candidate;
		return candidate;
	}

	function getHashTarget() {
		var raw = window.location.hash ? window.location.hash.slice(1) : '';
		if (!raw) {
			return null;
		}
		var decoded = raw;
		try {
			decoded = decodeURIComponent(raw);
		} catch (err) {
			decoded = raw;
		}
		return decoded ? document.getElementById(decoded) : null;
	}

	function getReplyToTarget() {
		var search = window.location.search || '';
		if (!search) {
			return null;
		}
		var id = '';
		if (typeof window.URLSearchParams === 'function') {
			id = new window.URLSearchParams(search).get('replytocom') || '';
		} else {
			var match = search.match(/[?&]replytocom=(\d+)/);
			id = match ? match[1] : '';
		}
		if (!/^\d+$/.test(id)) {
			return null;
		}
		return document.getElementById('comment-' + id) || document.getElementById('div-comment-' + id);
	}

	function threadHasActiveOverflowForm(thread) {
		var respond = document.getElementById('respond');
		if (respond) {
			for (var i = 0; i < thread.overflowItems.length; i += 1) {
				if (thread.overflowItems[i].contains(respond)) {
					return true;
				}
			}
		}
		var parentInput = document.getElementById('comment_parent');
		if (parentInput && /^\d+$/.test(parentInput.value) && parentInput.value !== '0') {
			var targetEl = document.getElementById('comment-' + parentInput.value);
			if (targetEl) {
				for (var j = 0; j < thread.overflowItems.length; j += 1) {
					if (thread.overflowItems[j] === targetEl || thread.overflowItems[j].contains(targetEl)) {
						return true;
					}
				}
			}
		}
		return false;
	}

	function threadContainsOverflowTarget(thread, targetEl) {
		if (!targetEl) {
			return false;
		}
		for (var i = 0; i < thread.overflowItems.length; i += 1) {
			if (thread.overflowItems[i] === targetEl || thread.overflowItems[i].contains(targetEl)) {
				return true;
			}
		}
		return false;
	}

	var temporaryCommentFocus = null;
	function clearCommentFocus() {
		if (temporaryCommentFocus) temporaryCommentFocus.removeAttribute('tabindex');
		temporaryCommentFocus = null;
	}
	function focusComment(el, reveal) {
		if (!el) return;
		if (el.matches('li.comment')) {
			el = Array.prototype.find.call(el.children, function (child) {
				return child.classList.contains('comment-body');
			}) || el;
		}
		if (temporaryCommentFocus && temporaryCommentFocus !== el) clearCommentFocus();
		var temporary = !el.hasAttribute('tabindex') && el.tabIndex < 0;
		if (temporary) el.setAttribute('tabindex', '-1');
		try { el.focus({preventScroll: true}); } catch (err) { el.focus(); }
		if (temporary) {
			if (document.activeElement === el) {
				temporaryCommentFocus = el;
				el.addEventListener('blur', function () { if (temporaryCommentFocus === el) clearCommentFocus(); }, {once: true});
			} else el.removeAttribute('tabindex');
		}
		if (reveal && document.activeElement === el) el.scrollIntoView({block: 'nearest', behavior: 'instant'});
	}

	function updateNestedListEmptyState(thread, expanded) {
		for (var i = 0; i < thread.nestedLists.length; i += 1) {
			var nested = thread.nestedLists[i];
			if (expanded) {
				nested.classList.remove('sl-children-empty');
			} else {
				var hasVisible = Boolean(nested.querySelector('li.comment:not([hidden])'));
				nested.classList.toggle('sl-children-empty', !hasVisible);
			}
		}
	}

	function setThreadExpanded(thread, expanded, animate) {
		if (thread.replyAnimations) thread.replyAnimations.forEach(function (a) { a.cancel(); });
		thread.replyAnimations = [];
		thread.expanded = Boolean(expanded);
		for (var i = 0; i < thread.overflowItems.length; i += 1) {
			var item = thread.overflowItems[i];
			item.hidden = !thread.expanded;
			item.classList.toggle('sl-reply-hidden', !thread.expanded);
		}
		updateNestedListEmptyState(thread, thread.expanded);
		thread.topItem.classList.toggle('sl-thread-expanded', thread.expanded);
		thread.topItem.classList.toggle('sl-thread-collapsed', !thread.expanded);
		thread.button.setAttribute('aria-expanded', thread.expanded ? 'true' : 'false');
		thread.button.textContent = thread.expanded ? labels.collapseLabel : formatExpandLabel(thread.totalCount);
		if (animate && thread.expanded && !prefersReducedMotion()) {
			thread.overflowItems.forEach(function (item, idx, items) {
				if (typeof item.animate !== 'function' || items.slice(0, idx).some(function (parent) { return parent.contains(item); })) return;
				thread.replyAnimations.push(item.animate(
					[{opacity: 0, transform: 'translateY(-4px)'}, {opacity: 1, transform: 'translateY(0)'}],
					{duration: 180, easing: 'ease-out'}
				));
			});
		}
	}

	function init() {
		var commentsArea = document.getElementById('comments') || document.querySelector('.comments-area');
		if (!commentsArea || commentsArea.dataset.slThreadsInit === '1') {
			return;
		}
		var commentList = commentsArea.querySelector('.comment-list');
		if (!commentList) {
			return;
		}
		commentsArea.dataset.slThreadsInit = '1';

		// Core moves the form back when cancelling but does not restore opener focus.
		commentsArea.addEventListener('click', function (event) {
			var cancel = document.getElementById('cancel-comment-reply-link');
			if (!cancel || !cancel.contains(event.target)) {
				return;
			}
			var parentInput = document.getElementById('comment_parent');
			if (!parentInput || !/^[1-9]\d*$/.test(parentInput.value)) {
				return;
			}
			var opener = commentList.querySelector('.comment-reply-link[data-commentid="' + parentInput.value + '"]');
			if (!opener) {
				return;
			}
			window.setTimeout(function () {
				var focused = document.activeElement;
				if (parentInput.value === '0' && opener.getClientRects().length &&
						(!focused || focused === document.body || focused === cancel)) {
					opener.focus();
				}
			}, 0);
		}, true);

		var statusEl = document.createElement('p');
		statusEl.className = 'screen-reader-text sl-thread-status';
		statusEl.setAttribute('role', 'status');
		statusEl.setAttribute('aria-live', 'polite');
		commentsArea.appendChild(statusEl);

		function announce(message) {
			statusEl.textContent = '';
			window.setTimeout(function () {
				statusEl.textContent = message;
			}, 16);
		}

		var hashTarget = getHashTarget();
		var replyTarget = getReplyToTarget();
		var threads = [];
		var topChildren = commentList.children;

		for (var i = 0; i < topChildren.length; i += 1) {
			var topItem = topChildren[i];
			if (topItem.tagName !== 'LI' || !topItem.classList.contains('comment')) {
				continue;
			}
			if (hasPendingComment(topItem)) {
				continue;
			}
			var childrenList = getDirectChildrenList(topItem);
			if (!childrenList) {
				continue;
			}
			var descendants = getNormalDescendants(childrenList);
			if (descendants.length <= VISIBLE_LIMIT) {
				continue;
			}

			var listId = ensureUniqueId(childrenList, topItem.id || 'thread-' + (i + 1));
			var controls = document.createElement('div');
			controls.className = 'sl-thread-controls';

			var button = document.createElement('button');
			button.type = 'button';
			button.className = 'sl-thread-toggle';
			button.setAttribute('aria-controls', listId);
			controls.appendChild(button);
			childrenList.insertAdjacentElement('afterend', controls);

			var thread = {
				topItem: topItem,
				childrenList: childrenList,
				nestedLists: Array.prototype.slice.call(childrenList.querySelectorAll('ol.children')),
				overflowItems: descendants.slice(VISIBLE_LIMIT),
				totalCount: descendants.length,
				button: button,
				expanded: false
			};

			var shouldStartExpanded =
				threadHasActiveOverflowForm(thread) ||
				threadContainsOverflowTarget(thread, hashTarget) ||
				threadContainsOverflowTarget(thread, replyTarget);

			setThreadExpanded(thread, shouldStartExpanded);

			(function (currentThread) {
				currentThread.button.addEventListener('click', function (event) {
					if (currentThread.expanded) {
						if (threadHasActiveOverflowForm(currentThread)) {
							announce(labels.activeReplyStatus);
							return;
						}
						var restoreFocus = threadContainsOverflowTarget(currentThread, document.activeElement);
						if (restoreFocus) currentThread.button.focus();
						if (threadContainsOverflowTarget(currentThread, temporaryCommentFocus)) clearCommentFocus();
						setThreadExpanded(currentThread, false);
						announce(labels.collapsedStatus);
					} else {
						setThreadExpanded(currentThread, true, true);
						if (event.detail === 0) focusComment(currentThread.overflowItems[0], true);
						announce(labels.expandedStatus);
					}
				});
			})(thread);

			threads.push(thread);
		}

		if (!threads.length) {
			return;
		}

		window.addEventListener('hashchange', function () {
			var target = getHashTarget();
			if (!target) {
				return;
			}
			for (var j = 0; j < threads.length; j += 1) {
				if (!threads[j].expanded && threadContainsOverflowTarget(threads[j], target)) {
					setThreadExpanded(threads[j], true);
					focusComment(target, false);
					if (typeof target.scrollIntoView === 'function') {
						target.scrollIntoView({
							behavior: prefersReducedMotion() ? 'auto' : 'smooth',
							block: 'nearest'
						});
					}
					break;
				}
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init, { once: true });
	} else {
		init();
	}
})();
