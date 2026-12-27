/**
 * KH Author Suite — in-browser short story e-reader.
 *
 * Themes, type, comfort, focus mode, persisted preferences, reading progress,
 * and per-story resume.
 */
(function () {
	'use strict';

	var PREFS_KEY = 'khAuthorSuiteEreaderPrefs';
	var POS_PREFIX = 'khAuthorSuiteEreaderPos:';
	var config = window.khAuthorSuiteEreader || {};
	var THRESHOLD = parseInt(config.resumeThreshold, 10) || 15;

	var SIZE_STEPS = [0.95, 1.05, 1.15, 1.28, 1.42];
	var LEADING_STEPS = [1.5, 1.7, 1.9];
	var MEASURE_STEPS = ['38rem', '44rem', '52rem'];

	function $(root, sel) {
		return root.querySelector(sel);
	}

	function readPrefs() {
		try {
			return JSON.parse(localStorage.getItem(PREFS_KEY) || '{}') || {};
		} catch (e) {
			return {};
		}
	}

	function writePrefs(prefs) {
		try {
			localStorage.setItem(PREFS_KEY, JSON.stringify(prefs));
		} catch (e) {
			/* private mode */
		}
	}

	function posKey(storyId) {
		return POS_PREFIX + String(storyId);
	}

	function readPosition(storyId) {
		try {
			return JSON.parse(localStorage.getItem(posKey(storyId)) || 'null');
		} catch (e) {
			return null;
		}
	}

	function writePosition(storyId, data) {
		try {
			localStorage.setItem(posKey(storyId), JSON.stringify(data));
		} catch (e) {
			/* private mode */
		}
	}

	function clamp(n, min, max) {
		return Math.max(min, Math.min(max, n));
	}

	function applyPrefs(root, prefs) {
		var theme = prefs.theme || 'dark';
		var font = prefs.font || 'serif';
		var size = clamp(parseInt(prefs.size, 10) || 2, 0, SIZE_STEPS.length - 1);
		var leading = clamp(parseInt(prefs.leading, 10) || 1, 0, LEADING_STEPS.length - 1);
		var measure = clamp(parseInt(prefs.measure, 10) || 1, 0, MEASURE_STEPS.length - 1);
		var dropcap = prefs.dropcap !== 0 && prefs.dropcap !== false;
		var focus = !!prefs.focus;

		root.setAttribute('data-theme', theme);
		root.setAttribute('data-font', font);
		root.setAttribute('data-size', String(size));
		root.setAttribute('data-leading', String(leading));
		root.setAttribute('data-measure', String(measure));
		root.setAttribute('data-dropcap', dropcap ? '1' : '0');
		root.style.setProperty('--kh-ereader-size', SIZE_STEPS[size] + 'rem');
		root.style.setProperty('--kh-ereader-leading', String(LEADING_STEPS[leading]));
		root.style.setProperty('--kh-ereader-measure', MEASURE_STEPS[measure]);

		document.body.classList.toggle('kh-ereader-focus', focus);
		document.documentElement.setAttribute('data-kh-ereader-theme', theme);

		root.querySelectorAll('[data-kh-theme]').forEach(function (btn) {
			btn.setAttribute('aria-pressed', btn.getAttribute('data-kh-theme') === theme ? 'true' : 'false');
		});
		root.querySelectorAll('[data-kh-font]').forEach(function (btn) {
			btn.setAttribute('aria-pressed', btn.getAttribute('data-kh-font') === font ? 'true' : 'false');
		});
		var dropBtn = root.querySelector('[data-kh-dropcap]');
		if (dropBtn) {
			dropBtn.setAttribute('aria-pressed', dropcap ? 'true' : 'false');
		}
		var focusBtn = root.querySelector('[data-kh-focus]');
		if (focusBtn) {
			focusBtn.setAttribute('aria-pressed', focus ? 'true' : 'false');
			focusBtn.textContent = focus
				? ((config.i18n && config.i18n.focusOff) || 'Exit focus')
				: ((config.i18n && config.i18n.focusOn) || 'Focus mode');
		}
	}

	function scrollPercent() {
		var doc = document.documentElement;
		var max = Math.max(1, doc.scrollHeight - window.innerHeight);
		return (window.scrollY / max) * 100;
	}

	/**
	 * Same scroll hide/reveal decision as header-autohide.js.
	 * Prefer the shared helper when that script is also loaded.
	 */
	function decideToolbar(y, last, flags) {
		if (typeof window.khAuthorSuiteHeaderDecide === 'function') {
			return window.khAuthorSuiteHeaderDecide(y, last, flags);
		}
		var delta = y - last;
		if (flags.reduceMotion || y <= flags.threshold || flags.drawerOpen || flags.focusLocked) {
			return 'show';
		}
		if (delta >= 6) {
			return 'hide';
		}
		if (delta <= -4) {
			return 'show';
		}
		return 'keep';
	}

	window.khAuthorSuiteEreaderToolbarDecide = decideToolbar;

	/**
	 * Visible site-header occupancy at the top of the viewport (px).
	 * Used so the sticky toolbar can sit under a sticky/fixed header without
	 * leaving a blank gap when a static/relative header has scrolled away.
	 *
	 * @param {object} input
	 * @param {boolean} [input.focusMode]
	 * @param {boolean} [input.present]
	 * @param {boolean} [input.headerHidden]
	 * @param {string} [input.display]
	 * @param {string} [input.visibility]
	 * @param {string} [input.position]
	 * @param {{ top?: number, bottom?: number, height?: number }} [input.rect]
	 * @param {number} [input.offsetHeight]
	 * @return {number}
	 */
	function visibleHeaderOffset(input) {
		input = input || {};
		if (input.focusMode || !input.present || input.headerHidden) {
			return 0;
		}
		if (input.display === 'none' || input.visibility === 'hidden') {
			return 0;
		}
		var rect = input.rect || {};
		var bottom = typeof rect.bottom === 'number' ? rect.bottom : 0;
		if (bottom <= 0) {
			return 0;
		}
		var height = Math.round(rect.height) || Math.round(input.offsetHeight) || 0;
		if (height <= 0) {
			return 0;
		}
		/*
		 * Clamp to the on-screen overlap from the top of the viewport.
		 * Sticky/fixed headers usually report bottom ≈ height (or height + admin-bar top).
		 * Static/relative headers that have partially scrolled away report bottom < height.
		 */
		return Math.max(0, Math.min(height, Math.round(bottom)));
	}

	window.khAuthorSuiteEreaderVisibleHeaderOffset = visibleHeaderOffset;

	function init() {
		var root = document.querySelector('.kh-ereader');
		if (!root) {
			return;
		}

		var storyId = root.getAttribute('data-story-id') || String(config.storyId || '');
		var prefs = readPrefs();
		applyPrefs(root, prefs);

		var progress = $(root, '.kh-ereader-progress');
		var bar = $(root, '.kh-ereader-progress-bar');
		var resume = $(root, '.kh-ereader-resume');
		var toolbar = $(root, '.kh-ereader-toolbar');

		function updateProgress() {
			var pct = clamp(scrollPercent(), 0, 100);
			if (bar) {
				bar.style.width = pct + '%';
			}
			if (progress) {
				progress.setAttribute('aria-valuenow', String(Math.round(pct)));
			}
		}

		var saveTimer = null;
		function savePosition() {
			window.clearTimeout(saveTimer);
			saveTimer = window.setTimeout(function () {
				writePosition(storyId, {
					y: window.scrollY,
					pct: scrollPercent(),
					t: Date.now()
				});
			}, 200);
		}

		function prefersReduced() {
			return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		}

		/* ----- Toolbar auto-hide (mirrors header-autohide) ----- */
		var TOOLBAR_HIDDEN = 'kh-ereader-toolbar-hidden';
		var headerCfg = window.khAuthorSuiteHeader || {};
		var headerSelector = headerCfg.selector || 'header#header.ct-header, .site-header';
		var scrollThreshold = parseInt(headerCfg.threshold, 10) || 80;
		var lastY = Math.max(0, window.scrollY || window.pageYOffset || 0);
		var ticking = false;
		var kbFocus = false;
		var reduceMotion = prefersReduced();

		function siteHeaderEl() {
			return document.querySelector(headerSelector);
		}

		function measureHeaderOffset() {
			var header = siteHeaderEl();
			if (!header) {
				return visibleHeaderOffset({ present: false });
			}
			var style = window.getComputedStyle(header);
			var rect = header.getBoundingClientRect();
			return visibleHeaderOffset({
				focusMode: document.body.classList.contains('kh-ereader-focus'),
				present: true,
				headerHidden: header.classList.contains('kh-header-hidden'),
				display: style.display,
				visibility: style.visibility,
				position: style.position,
				rect: {
					top: rect.top,
					bottom: rect.bottom,
					height: rect.height
				},
				offsetHeight: header.offsetHeight
			});
		}

		function syncHeaderOffset() {
			if (!toolbar) {
				return;
			}
			var offset = measureHeaderOffset();
			/*
			 * While the toolbar is hidden, do not shrink the offset. The hide
			 * transform includes --kh-ereader-below-header so collapsing it
			 * early would peek the toolbar over a still-visible site header.
			 */
			if (toolbar.classList.contains(TOOLBAR_HIDDEN)) {
				var current = parseInt(toolbar.style.getPropertyValue('--kh-ereader-below-header'), 10) || 0;
				if (offset < current) {
					return;
				}
			}
			toolbar.style.setProperty('--kh-ereader-below-header', offset + 'px');
		}

		function showToolbar() {
			if (!toolbar) {
				return;
			}
			toolbar.classList.remove(TOOLBAR_HIDDEN);
			toolbar.style.setProperty('--kh-ereader-below-header', measureHeaderOffset() + 'px');
		}

		function hideToolbar() {
			if (!toolbar) {
				return;
			}
			if (reduceMotion) {
				showToolbar();
				return;
			}
			/* Capture header height before hiding so the transform clears it. */
			toolbar.style.setProperty('--kh-ereader-below-header', measureHeaderOffset() + 'px');
			toolbar.classList.add(TOOLBAR_HIDDEN);
		}

		function drawerOpen() {
			var oc = document.getElementById('offcanvas');
			if (oc && oc.classList.contains('active')) {
				return true;
			}
			var panel = document.body.getAttribute('data-panel');
			if (panel && panel.indexOf('in') !== -1) {
				return true;
			}
			if (document.body.classList.contains('nav-open') || document.documentElement.classList.contains('nav-open')) {
				return true;
			}
			return !!document.querySelector('.ct-drawer-canvas.active, #offcanvas.active, dialog[open]');
		}

		function focusLocked() {
			if (!toolbar) {
				return false;
			}
			if (toolbar.matches && toolbar.matches(':focus-within')) {
				return true;
			}
			if (!kbFocus) {
				return false;
			}
			var active = document.activeElement;
			return !!(active && toolbar.contains(active));
		}

		function updateToolbar() {
			ticking = false;
			if (!toolbar) {
				return;
			}
			var y = Math.max(0, window.scrollY || window.pageYOffset || 0);
			var action = decideToolbar(y, lastY, {
				threshold: scrollThreshold,
				drawerOpen: drawerOpen(),
				focusLocked: focusLocked(),
				reduceMotion: reduceMotion
			});
			if (action === 'show') {
				showToolbar();
				lastY = y;
				return;
			}
			if (action === 'hide') {
				hideToolbar();
				lastY = y;
				return;
			}
			syncHeaderOffset();
		}

		function onScrollToolbar() {
			if (ticking) {
				return;
			}
			ticking = true;
			window.requestAnimationFrame(updateToolbar);
		}

		if (toolbar) {
			toolbar.addEventListener('focusin', function (event) {
				var visible = true;
				try {
					if (event.target.matches) {
						visible = event.target.matches(':focus-visible');
					}
				} catch (err) {
					visible = true;
				}
				if (!visible) {
					return;
				}
				kbFocus = true;
				showToolbar();
			});
			toolbar.addEventListener('focusout', function () {
				kbFocus = false;
			});
			toolbar.addEventListener('pointerdown', function () {
				kbFocus = false;
			});

			if (window.MutationObserver) {
				var observer = new MutationObserver(function () {
					if (drawerOpen()) {
						showToolbar();
					}
					syncHeaderOffset();
				});
				observer.observe(document.body, { attributes: true, attributeFilter: ['class', 'data-panel'] });
				var offcanvas = document.getElementById('offcanvas');
				if (offcanvas) {
					observer.observe(offcanvas, { attributes: true, attributeFilter: ['class'] });
				}
				var header = siteHeaderEl();
				if (header) {
					observer.observe(header, { attributes: true, attributeFilter: ['class'] });
				}
			}

			syncHeaderOffset();
		}

		root.addEventListener('click', function (e) {
			var btn = e.target.closest ? e.target.closest('button') : null;
			if (!btn || !root.contains(btn)) {
				return;
			}

			if (btn.hasAttribute('data-kh-theme')) {
				prefs.theme = btn.getAttribute('data-kh-theme');
			} else if (btn.hasAttribute('data-kh-font')) {
				prefs.font = btn.getAttribute('data-kh-font');
			} else if (btn.hasAttribute('data-kh-size')) {
				var nextSize = clamp((parseInt(prefs.size, 10) || 2) + parseInt(btn.getAttribute('data-kh-size'), 10), 0, SIZE_STEPS.length - 1);
				prefs.size = nextSize;
			} else if (btn.hasAttribute('data-kh-leading')) {
				prefs.leading = ((parseInt(prefs.leading, 10) || 1) + 1) % LEADING_STEPS.length;
			} else if (btn.hasAttribute('data-kh-measure')) {
				prefs.measure = ((parseInt(prefs.measure, 10) || 1) + 1) % MEASURE_STEPS.length;
			} else if (btn.hasAttribute('data-kh-dropcap')) {
				prefs.dropcap = prefs.dropcap === 0 || prefs.dropcap === false ? 1 : 0;
			} else if (btn.hasAttribute('data-kh-focus')) {
				prefs.focus = !prefs.focus;
			} else if (btn.classList.contains('kh-ereader-toolbar-collapse')) {
				var collapsed = toolbar.classList.toggle('is-collapsed');
				btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
				btn.textContent = collapsed ? '▾' : '▴';
				return;
			} else if (btn.classList.contains('kh-ereader-resume-go')) {
				var savedGo = readPosition(storyId);
				if (savedGo && typeof savedGo.y === 'number') {
					window.scrollTo({ top: savedGo.y, behavior: prefersReduced() ? 'auto' : 'smooth' });
				}
				if (resume) {
					resume.hidden = true;
					resume.classList.remove('is-visible');
				}
				return;
			} else if (btn.classList.contains('kh-ereader-resume-reset')) {
				writePosition(storyId, { y: 0, pct: 0, t: Date.now() });
				window.scrollTo({ top: 0, behavior: prefersReduced() ? 'auto' : 'smooth' });
				if (resume) {
					resume.hidden = true;
					resume.classList.remove('is-visible');
				}
				return;
			} else {
				return;
			}

			writePrefs(prefs);
			applyPrefs(root, prefs);
			syncHeaderOffset();
		});

		var saved = readPosition(storyId);
		if (resume && saved && saved.pct >= THRESHOLD && saved.pct < 96) {
			resume.hidden = false;
			resume.classList.add('is-visible');
		}

		window.addEventListener('scroll', function () {
			updateProgress();
			savePosition();
			onScrollToolbar();
		}, { passive: true });
		window.addEventListener('resize', function () {
			updateProgress();
			syncHeaderOffset();
		});
		updateProgress();
		syncHeaderOffset();
	}

	/* Apply theme immediately to reduce a flash of the wrong palette. */
	try {
		var early = readPrefs();
		if (early.theme) {
			document.documentElement.setAttribute('data-kh-ereader-theme', early.theme);
		}
		if (early.focus) {
			document.documentElement.classList.add('kh-ereader-focus-pending');
		}
	} catch (e) {
		/* ignore */
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
