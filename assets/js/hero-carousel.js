/**
 * Accessible homepage notification/event hero slideshow controller for Snowlight.
 *
 * Implements W3C APG Carousel Pattern:
 * - Pause/Play first in control focus order, Prev/Next, roving-tabindex tablist
 * - Respects prefers-reduced-motion (load & dynamic change), hover, focus-within,
 *   hidden tab (visibilitychange), and deliberate user actions
 * - Crossfades incoming slide directly over opaque outgoing slide (no white splash)
 * - No dependencies or external requests; leaves reading.js & menu logic untouched
 */
(function () {
	'use strict';

	window.__slCdnRan = window.__slCdnRan || {};
	if (window.__slCdnRan['snowlight-hero-carousel']) {
		return;
	}
	window.__slCdnRan['snowlight-hero-carousel'] = 1;

	var i18n = window.snowlightHeroCarouselI18n || {};
	var TRANSITION_MS = 450;

	function text(key, fallback) {
		return typeof i18n[key] === 'string' && i18n[key] !== '' ? i18n[key] : fallback;
	}

	function formatStatus(currentNum, totalNum, title) {
		var cleanTitle = typeof title === 'string' ? title.trim() : '';
		if (cleanTitle) {
			return text('slideStatus', '第 %1$d 张，共 %2$d 张：%3$s')
				.replace('%1$d', String(currentNum))
				.replace('%2$d', String(totalNum))
				.replace('%3$s', cleanTitle);
		}
		return text('slideStatusNoTitle', '第 %1$d 张，共 %2$d 张')
			.replace('%1$d', String(currentNum))
			.replace('%2$d', String(totalNum));
	}

	function setSlideHiddenState(slide, isHidden) {
		var focusables;
		var i;
		if (isHidden) {
			slide.setAttribute('aria-hidden', 'true');
			if ('inert' in slide) {
				slide.inert = true;
			}
			focusables = slide.querySelectorAll('a[href], button, input, select, textarea, [tabindex]');
			for (i = 0; i < focusables.length; i++) {
				var el = focusables[i];
				if (!el.hasAttribute('data-sl-prev-tabindex')) {
					el.setAttribute(
						'data-sl-prev-tabindex',
						el.hasAttribute('tabindex') ? el.getAttribute('tabindex') : 'none'
					);
				}
				el.setAttribute('tabindex', '-1');
			}
		} else {
			slide.removeAttribute('aria-hidden');
			if ('inert' in slide) {
				slide.inert = false;
			}
			focusables = slide.querySelectorAll('[data-sl-prev-tabindex]');
			for (i = 0; i < focusables.length; i++) {
				var restored = focusables[i];
				var prev = restored.getAttribute('data-sl-prev-tabindex');
				if (prev === 'none' || prev === null) {
					restored.removeAttribute('tabindex');
				} else {
					restored.setAttribute('tabindex', prev);
				}
				restored.removeAttribute('data-sl-prev-tabindex');
			}
		}
	}

	function initCarousel(root) {
		if (!root || root.dataset.slCarouselReady === 'true') {
			return;
		}

		var slides = Array.prototype.slice.call(root.querySelectorAll('[data-sl-slide]'));
		if (slides.length < 2) {
			return;
		}

		var controls = root.querySelector('[data-sl-controls]');
		var toggleBtn = root.querySelector('[data-sl-toggle]');
		var prevBtn = root.querySelector('[data-sl-prev]');
		var nextBtn = root.querySelector('[data-sl-next]');
		var tabList = root.querySelector('[data-sl-tabs]');
		var tabs = Array.prototype.slice.call(root.querySelectorAll('[data-sl-tab]'));
		var counterEl = root.querySelector('[data-sl-counter]');
		var statusEl = root.querySelector('[data-sl-status]');

		var autoplayConfigured = root.dataset.autoplay === '1';
		var rawInterval = parseInt(root.dataset.interval || '6000', 10);
		var intervalMs = Number.isFinite(rawInterval)
			? Math.min(15000, Math.max(4000, rawInterval))
			: 6000;

		var motionMq = window.matchMedia
			? window.matchMedia('(prefers-reduced-motion: reduce)')
			: null;
		var prefersReducedMotion = Boolean(motionMq && motionMq.matches);

		var currentIndex = 0;
		var timerId = null;
		var cleanupTimerId = null;
		var rafId = null;
		var statusRafId = null;

		var userPaused = !autoplayConfigured || prefersReducedMotion;
		var hoverPaused = false;
		var focusPaused = false;
		var hiddenPaused = Boolean(document.hidden);

		// Upgrade semantic roles for W3C APG Carousel Pattern once JS is active.
		root.setAttribute('aria-roledescription', text('carouselRole', '轮播'));
		slides.forEach(function (slide, idx) {
			slide.setAttribute('role', 'tabpanel');
			slide.setAttribute('aria-roledescription', text('slideRole', '幻灯片'));
			if (slide.dataset.slideTab) {
				slide.setAttribute('aria-labelledby', slide.dataset.slideTab);
				slide.removeAttribute('aria-label');
			}
			if (idx === 0) {
				slide.dataset.slideState = 'active';
				setSlideHiddenState(slide, false);
			} else {
				slide.removeAttribute('data-slide-state');
				setSlideHiddenState(slide, true);
			}
		});

		if (controls) {
			controls.hidden = false;
		}
		root.dataset.slCarouselReady = 'true';

		function shouldRotate() {
			return !userPaused && !hoverPaused && !focusPaused && !hiddenPaused;
		}

		function stopTimer() {
			if (timerId !== null) {
				window.clearTimeout(timerId);
				timerId = null;
			}
		}

		var firstSlideSettled = false;
		function ensureTimer() {
			if (timerId !== null || !firstSlideSettled || !shouldRotate()) {
				return;
			}
			timerId = window.setTimeout(function () {
				timerId = null;
				if (!shouldRotate()) {
					return;
				}
				goToSlide((currentIndex + 1) % slides.length, { reason: 'auto' });
			}, intervalMs);
		}

		function restartTimer() {
			stopTimer();
			ensureTimer();
		}

		function announce(message) {
			if (!statusEl || !message) {
				return;
			}
			if (statusRafId !== null) {
				window.cancelAnimationFrame(statusRafId);
			}
			statusEl.textContent = '';
			statusRafId = window.requestAnimationFrame(function () {
				statusEl.textContent = message;
				statusRafId = null;
			});
		}

		function syncToggleButton() {
			if (!toggleBtn) {
				return;
			}
			if (userPaused) {
				toggleBtn.dataset.state = 'paused';
				toggleBtn.setAttribute('aria-label', text('playLabel', '开始自动轮播'));
			} else {
				toggleBtn.dataset.state = 'playing';
				toggleBtn.setAttribute('aria-label', text('pauseLabel', '暂停自动轮播'));
			}
		}

		function syncTabsAndCounter() {
			tabs.forEach(function (tab, idx) {
				var selected = idx === currentIndex;
				tab.setAttribute('aria-selected', selected ? 'true' : 'false');
				tab.setAttribute('tabindex', selected ? '0' : '-1');
			});
			if (counterEl) {
				counterEl.textContent = String(currentIndex + 1) + ' / ' + String(slides.length);
			}
		}

		function eagerLoadSlideImage(slide) {
			var img = slide.querySelector('img');
			if (img && img.getAttribute('loading') === 'lazy') {
				img.removeAttribute('fetchpriority');
				img.setAttribute('loading', 'eager');
			}
		}

		function goToSlide(targetIndex, options) {
			var opts = options || {};
			var nextIndex = ((targetIndex % slides.length) + slides.length) % slides.length;
			var isUserAction = opts.reason === 'user';

			if (isUserAction && !userPaused) {
				userPaused = true;
				stopTimer();
				syncToggleButton();
			}

			if (nextIndex === currentIndex) {
				if (opts.focusTab && tabs[currentIndex]) {
					tabs[currentIndex].focus();
				}
				return;
			}

			if (rafId !== null) {
				window.cancelAnimationFrame(rafId);
				rafId = null;
			}
			if (cleanupTimerId !== null) {
				window.clearTimeout(cleanupTimerId);
				cleanupTimerId = null;
			}

			var prevSlide = slides[currentIndex];
			var nextSlide = slides[nextIndex];

			// Guard against dropping focus to document.body if focus lived inside prevSlide.
			if (document.activeElement && prevSlide.contains(document.activeElement) && toggleBtn) {
				toggleBtn.focus();
			}

			firstSlideSettled = true;
			eagerLoadSlideImage(nextSlide);

			slides.forEach(function (slide, idx) {
				if (idx !== currentIndex && idx !== nextIndex) {
					slide.removeAttribute('data-slide-state');
					setSlideHiddenState(slide, true);
				}
			});

			setSlideHiddenState(prevSlide, true);
			setSlideHiddenState(nextSlide, false);

			if (prefersReducedMotion) {
				prevSlide.removeAttribute('data-slide-state');
				nextSlide.dataset.slideState = 'active';
			} else {
				// Outgoing stays fully opaque at z-index 1 while incoming fades in on top at z-index 2.
				prevSlide.dataset.slideState = 'leaving';
				nextSlide.dataset.slideState = 'entering';
				// Force style flush before transitioning entering -> active.
				void nextSlide.offsetWidth;
				rafId = window.requestAnimationFrame(function () {
					nextSlide.dataset.slideState = 'active';
					rafId = null;
				});
				cleanupTimerId = window.setTimeout(function () {
					prevSlide.removeAttribute('data-slide-state');
					cleanupTimerId = null;
				}, TRANSITION_MS);
			}

			currentIndex = nextIndex;
			syncTabsAndCounter();

			if (opts.focusTab && tabs[currentIndex]) {
				tabs[currentIndex].focus();
			}

			if (isUserAction) {
				announce(formatStatus(currentIndex + 1, slides.length, nextSlide.dataset.slideTitle));
			} else {
				restartTimer();
			}
		}

		// Pause / Play button
		if (toggleBtn) {
			toggleBtn.addEventListener('click', function () {
				if (userPaused) {
					userPaused = false;
					hoverPaused = false;
					focusPaused = false;
					syncToggleButton();
					announce(text('playingStatus', '已开启自动轮播'));
					restartTimer();
				} else {
					userPaused = true;
					stopTimer();
					syncToggleButton();
					announce(text('pausedStatus', '已暂停自动轮播'));
				}
			});
		}

		// Previous / Next buttons (deliberate user navigation pauses rotation)
		if (prevBtn) {
			prevBtn.addEventListener('click', function () {
				goToSlide(currentIndex - 1, { reason: 'user' });
			});
		}
		if (nextBtn) {
			nextBtn.addEventListener('click', function () {
				goToSlide(currentIndex + 1, { reason: 'user' });
			});
		}

		// Slide picker tabs (click + W3C APG ArrowLeft/ArrowRight/Home/End)
		tabs.forEach(function (tab, idx) {
			tab.addEventListener('click', function () {
				goToSlide(idx, { reason: 'user' });
			});
		});

		if (tabList) {
			tabList.addEventListener('keydown', function (event) {
				var isRtl = window.getComputedStyle(root).direction === 'rtl';
				if (event.key === 'ArrowRight') {
					event.preventDefault();
					goToSlide(currentIndex + (isRtl ? -1 : 1), { reason: 'user', focusTab: true });
				} else if (event.key === 'ArrowLeft') {
					event.preventDefault();
					goToSlide(currentIndex + (isRtl ? 1 : -1), { reason: 'user', focusTab: true });
				} else if (event.key === 'Home') {
					event.preventDefault();
					goToSlide(0, { reason: 'user', focusTab: true });
				} else if (event.key === 'End') {
					event.preventDefault();
					goToSlide(slides.length - 1, { reason: 'user', focusTab: true });
				}
			});
		}

		// Pause on non-touch pointer hover
		root.addEventListener('pointerenter', function (event) {
			if (event.pointerType === 'touch') {
				return;
			}
			hoverPaused = true;
			stopTimer();
		});
		root.addEventListener('pointerleave', function (event) {
			if (event.pointerType === 'touch') {
				return;
			}
			hoverPaused = false;
			ensureTimer();
		});

		// Pause while focus resides inside carousel
		root.addEventListener('focusin', function () {
			focusPaused = true;
			stopTimer();
		});
		root.addEventListener('focusout', function (event) {
			if (event.relatedTarget && root.contains(event.relatedTarget)) {
				return;
			}
			focusPaused = false;
			ensureTimer();
		});

		// Pause when browser tab is hidden
		document.addEventListener('visibilitychange', function () {
			hiddenPaused = Boolean(document.hidden);
			if (hiddenPaused) {
				stopTimer();
			} else {
				ensureTimer();
			}
		});

		// React to dynamic OS reduced-motion preference changes
		if (motionMq) {
			var onMotionChange = function (event) {
				prefersReducedMotion = Boolean(event.matches);
				if (prefersReducedMotion && !userPaused) {
					userPaused = true;
					stopTimer();
					syncToggleButton();
				}
			};
			if (typeof motionMq.addEventListener === 'function') {
				motionMq.addEventListener('change', onMotionChange);
			} else if (typeof motionMq.addListener === 'function') {
				motionMq.addListener(onMotionChange);
			}
		}

		// Lightweight passive horizontal touch swipe (counts as deliberate user action)
		var touchStartX = 0;
		var touchStartY = 0;
		var trackingTouch = false;

		root.addEventListener(
			'touchstart',
			function (event) {
				if (!event.touches || event.touches.length !== 1) {
					trackingTouch = false;
					return;
				}
				touchStartX = event.touches[0].clientX;
				touchStartY = event.touches[0].clientY;
				trackingTouch = true;
			},
			{ passive: true }
		);

		root.addEventListener(
			'touchend',
			function (event) {
				if (!trackingTouch || !event.changedTouches || event.changedTouches.length !== 1) {
					return;
				}
				trackingTouch = false;
				var dx = event.changedTouches[0].clientX - touchStartX;
				var dy = event.changedTouches[0].clientY - touchStartY;
				if (Math.abs(dx) < 48 || Math.abs(dx) < Math.abs(dy) * 1.3) {
					return;
				}
				var isRtl = window.getComputedStyle(root).direction === 'rtl';
				var step = dx < 0 ? 1 : -1;
				if (isRtl) {
					step = -step;
				}
				goToSlide(currentIndex + step, { reason: 'user' });
			},
			{ passive: true }
		);

		syncToggleButton();
		syncTabsAndCounter();
		var firstImage = slides[0].querySelector('img');
		function firstReady() {
			firstSlideSettled = true;
			ensureTimer();
		}
		if (!firstImage || firstImage.complete) {
			firstReady();
		} else {
			firstImage.addEventListener('load', firstReady, { once: true });
			firstImage.addEventListener('error', firstReady, { once: true });
		}

	}

	function initAll() {
		var carousels = document.querySelectorAll('[data-sl-carousel]');
		for (var i = 0; i < carousels.length; i++) {
			initCarousel(carousels[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAll);
	} else {
		initAll();
	}
})();
