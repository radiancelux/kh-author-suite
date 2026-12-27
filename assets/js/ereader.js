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
	var AA_MQ = '(max-width: 720px)';

	var SIZE_STEPS = [0.95, 1.05, 1.15, 1.28, 1.42];
	var LEADING_STEPS = [1.5, 1.7, 1.9];
	var MEASURE_STEPS = ['38rem', '44rem', '52rem'];

	function $(root, sel) {
		return root.querySelector(sel);
	}

	function i18n(key, fallback) {
		return (config.i18n && config.i18n[key]) || fallback;
	}

	/**
	 * Format Spacing / Width step badge + accessible labels.
	 *
	 * @param {'leading'|'measure'} kind
	 * @param {number} index 0-based step index
	 * @param {number} total Step count
	 * @return {{ stepText: string, ariaLabel: string, title: string }}
	 */
	function formatComfortStep(kind, index, total) {
		var count = Math.max(1, parseInt(total, 10) || 1);
		var current = clamp(parseInt(index, 10) || 0, 0, count - 1) + 1;
		var stepText = current + '/' + count;
		var key = kind === 'measure' ? 'measureStep' : 'leadingStep';
		var fallback = kind === 'measure'
			? 'Width %1$d/%2$d'
			: 'Spacing %1$d/%2$d';
		var label = i18n(key, fallback)
			.replace(/%1\$d/g, String(current))
			.replace(/%2\$d/g, String(count));
		return {
			stepText: stepText,
			ariaLabel: label,
			title: label
		};
	}

	window.khAuthorSuiteEreaderFormatComfortStep = formatComfortStep;

	/**
	 * Keep Spacing / Width button step badge + aria-label / title in sync.
	 *
	 * @param {HTMLElement|null} btn
	 * @param {'leading'|'measure'} kind
	 * @param {number} index
	 * @param {number} total
	 */
	function syncComfortStepButton(btn, kind, index, total) {
		if (!btn) {
			return;
		}
		var formatted = formatComfortStep(kind, index, total);
		var stepEl = btn.querySelector('.kh-ereader-step');
		if (stepEl) {
			stepEl.textContent = formatted.stepText;
		}
		btn.setAttribute('aria-label', formatted.ariaLabel);
		btn.setAttribute('title', formatted.title);
	}

	window.khAuthorSuiteEreaderSyncComfortStepButton = syncComfortStepButton;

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
		var leading = clamp(typeof prefs.leading === 'number' ? prefs.leading : 1, 0, LEADING_STEPS.length - 1);
		var measure = clamp(typeof prefs.measure === 'number' ? prefs.measure : 1, 0, MEASURE_STEPS.length - 1);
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
				? i18n('focusOff', 'Exit focus')
				: i18n('focusOn', 'Focus mode');
		}

		syncComfortStepButton(
			root.querySelector('[data-kh-leading]'),
			'leading',
			leading,
			LEADING_STEPS.length
		);
		syncComfortStepButton(
			root.querySelector('[data-kh-measure]'),
			'measure',
			measure,
			MEASURE_STEPS.length
		);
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

	/**
	 * Bottom space (px) to reserve while the fixed resume prompt is visible.
	 *
	 * @param {object} input
	 * @param {boolean} [input.visible]
	 * @param {number} [input.height] Prompt offsetHeight / rendered height
	 * @param {number} [input.bottomOffset] CSS `bottom` (e.g. 18)
	 * @param {number} [input.safeArea] env(safe-area-inset-bottom)
	 * @return {number}
	 */
	function resumeReservePadding(input) {
		input = input || {};
		if (!input.visible) {
			return 0;
		}
		var height = Math.max(0, Math.round(input.height) || 0);
		var bottom = Math.max(0, Math.round(input.bottomOffset) || 0);
		var safe = Math.max(0, Math.round(input.safeArea) || 0);
		return height + bottom + safe;
	}

	window.khAuthorSuiteEreaderResumeReservePadding = resumeReservePadding;

	/**
	 * True when a transition event targets the header transform used by autohide.
	 *
	 * @param {TransitionEvent|object|null} event
	 * @return {boolean}
	 */
	function isHeaderTransformTransition(event) {
		if (!event) {
			return true;
		}
		var prop = event.propertyName || '';
		return !prop || prop === 'transform' || prop.indexOf('transform') !== -1;
	}

	window.khAuthorSuiteEreaderIsHeaderTransformTransition = isHeaderTransformTransition;

	/**
	 * Sync collapse control accessible name + glyph.
	 *
	 * @param {HTMLElement} btn
	 * @param {boolean} collapsed
	 */
	function syncCollapseButton(btn, collapsed) {
		if (!btn) {
			return;
		}
		var label = collapsed
			? i18n('expand', 'Expand reading controls')
			: i18n('collapse', 'Collapse reading controls');
		btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
		btn.setAttribute('aria-label', label);
		btn.setAttribute('title', label);
		var icon = btn.querySelector('.kh-ereader-toolbar-collapse-icon');
		if (icon) {
			icon.textContent = collapsed ? '▾' : '▴';
			icon.setAttribute('aria-hidden', 'true');
		}
	}

	window.khAuthorSuiteEreaderSyncCollapseButton = syncCollapseButton;

	function aaPanelActive() {
		return !!(window.matchMedia && window.matchMedia(AA_MQ).matches);
	}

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
		var aaPanel = $(root, '[data-kh-aa-panel]');
		var aaToggle = $(root, '[data-kh-aa-toggle]');
		var collapseBtn = $(root, '.kh-ereader-toolbar-collapse');

		if (collapseBtn) {
			syncCollapseButton(collapseBtn, !!(toolbar && toolbar.classList.contains('is-collapsed')));
		}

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

		/* ----- Aa display panel (mobile) ----- */
		function isAaOpen() {
			return !!(aaPanel && aaPanel.classList.contains('is-open'));
		}

		function firstAaPanelControl() {
			if (!aaPanel) {
				return null;
			}
			return aaPanel.querySelector(
				'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
			);
		}

		function setAaOpen(open) {
			if (!aaPanel || !aaToggle) {
				return;
			}
			if (!aaPanelActive()) {
				open = false;
			}
			aaPanel.classList.toggle('is-open', !!open);
			aaPanel.setAttribute('aria-hidden', open ? 'false' : 'true');
			aaToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) {
				showToolbar();
				/* Mobile Aa panel precedes Focus/Collapse in DOM after the toggle;
				 * move focus into the panel so Tab enters its controls. */
				if (aaPanelActive()) {
					var focusTarget = firstAaPanelControl();
					if (focusTarget && typeof focusTarget.focus === 'function') {
						window.requestAnimationFrame(function () {
							focusTarget.focus();
						});
					}
				}
			}
		}

		function closeAaPanel(returnFocus) {
			if (!isAaOpen()) {
				return false;
			}
			setAaOpen(false);
			if (returnFocus && aaToggle && typeof aaToggle.focus === 'function') {
				aaToggle.focus();
			}
			return true;
		}

		function syncAaForViewport() {
			if (!aaPanel || !aaToggle) {
				return;
			}
			if (!aaPanelActive()) {
				aaPanel.classList.remove('is-open');
				aaPanel.removeAttribute('aria-hidden');
				aaToggle.setAttribute('aria-expanded', 'false');
				return;
			}
			if (!isAaOpen()) {
				aaPanel.setAttribute('aria-hidden', 'true');
			}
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

		/* Track site-header CSS hide/reveal so --kh-ereader-below-header stays flush. */
		var headerTransitionTracking = false;
		var headerTransitionRaf = 0;

		function measureHeaderOffset(options) {
			options = options || {};
			var header = siteHeaderEl();
			if (!header) {
				return visibleHeaderOffset({ present: false });
			}
			var style = window.getComputedStyle(header);
			var rect = header.getBoundingClientRect();
			var hidden = header.classList.contains('kh-header-hidden');
			/*
			 * During an active transform transition, trust live geometry so the
			 * toolbar/progress track the animating header instead of jumping on
			 * the kh-header-hidden class flip (which finishes ~0.28s earlier).
			 */
			if (options.live || headerTransitionTracking) {
				hidden = false;
			}
			return visibleHeaderOffset({
				focusMode: document.body.classList.contains('kh-ereader-focus'),
				present: true,
				headerHidden: hidden,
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

		function applyHeaderOffset(offset) {
			var value = offset + 'px';
			root.style.setProperty('--kh-ereader-below-header', value);
			if (progress) {
				progress.style.setProperty('--kh-ereader-below-header', value);
			}
			if (toolbar) {
				toolbar.style.setProperty('--kh-ereader-below-header', value);
			}
		}

		function syncHeaderOffset(options) {
			var offset = measureHeaderOffset(options);
			/*
			 * Progress always tracks the live header occupancy so it tucks under
			 * a visible header and rises when the header hides.
			 */
			root.style.setProperty('--kh-ereader-below-header', offset + 'px');
			if (progress) {
				progress.style.setProperty('--kh-ereader-below-header', offset + 'px');
			}
			if (!toolbar) {
				return;
			}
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

		function stopHeaderTransitionTracking() {
			headerTransitionTracking = false;
			if (headerTransitionRaf) {
				window.cancelAnimationFrame(headerTransitionRaf);
				headerTransitionRaf = 0;
			}
		}

		function tickHeaderTransition() {
			headerTransitionRaf = 0;
			if (!headerTransitionTracking) {
				return;
			}
			syncHeaderOffset({ live: true });
			headerTransitionRaf = window.requestAnimationFrame(tickHeaderTransition);
		}

		function beginHeaderTransitionTracking(event) {
			if (reduceMotion || !isHeaderTransformTransition(event)) {
				return;
			}
			headerTransitionTracking = true;
			if (!headerTransitionRaf) {
				headerTransitionRaf = window.requestAnimationFrame(tickHeaderTransition);
			}
		}

		function endHeaderTransitionTracking(event) {
			if (!isHeaderTransformTransition(event)) {
				return;
			}
			stopHeaderTransitionTracking();
			syncHeaderOffset();
		}

		function bindHeaderTransitionListeners(header) {
			if (!header || header.getAttribute('data-kh-ereader-header-bound') === '1') {
				return;
			}
			header.setAttribute('data-kh-ereader-header-bound', '1');
			header.addEventListener('transitionrun', beginHeaderTransitionTracking);
			header.addEventListener('transitionstart', beginHeaderTransitionTracking);
			header.addEventListener('transitionend', endHeaderTransitionTracking);
			header.addEventListener('transitioncancel', endHeaderTransitionTracking);
		}

		function syncResumePadding() {
			if (!resume) {
				return;
			}
			var visible = !resume.hidden && resume.classList.contains('is-visible');
			if (!visible) {
				root.style.setProperty('--kh-ereader-resume-pad', '0px');
				root.classList.remove('kh-ereader-resume-pad');
				return;
			}
			var height = 0;
			if (typeof resume.offsetHeight === 'number' && resume.offsetHeight > 0) {
				height = resume.offsetHeight;
			} else if (typeof resume.getBoundingClientRect === 'function') {
				height = resume.getBoundingClientRect().height || 0;
			}
			var bottomOffset = 18;
			var safeArea = 0;
			try {
				var style = window.getComputedStyle(resume);
				var bottomProp = parseFloat(style.bottom);
				if (!isNaN(bottomProp)) {
					bottomOffset = bottomProp;
				}
			} catch (err) {
				/* ignore */
			}
			/*
			 * CSS bottom already includes env(safe-area-inset-bottom) when
			 * supported; avoid double-counting by reading computed bottom only.
			 */
			var pad = resumeReservePadding({
				visible: true,
				height: height,
				bottomOffset: bottomOffset,
				safeArea: safeArea
			});
			root.style.setProperty('--kh-ereader-resume-pad', pad + 'px');
			root.classList.add('kh-ereader-resume-pad');
		}

		function dismissResume() {
			if (!resume) {
				return;
			}
			resume.hidden = true;
			resume.classList.remove('is-visible');
			syncResumePadding();
		}

		function showToolbar() {
			if (!toolbar) {
				return;
			}
			toolbar.classList.remove(TOOLBAR_HIDDEN);
			applyHeaderOffset(measureHeaderOffset());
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
			applyHeaderOffset(measureHeaderOffset());
			toolbar.classList.add(TOOLBAR_HIDDEN);
		}

		function drawerOpen() {
			if (isAaOpen()) {
				return true;
			}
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
				var headerObs = siteHeaderEl();
				if (headerObs) {
					observer.observe(headerObs, { attributes: true, attributeFilter: ['class'] });
				}
			}

			syncHeaderOffset();
		}

		var siteHeader = siteHeaderEl();
		if (siteHeader) {
			bindHeaderTransitionListeners(siteHeader);
		}

		syncAaForViewport();

		root.addEventListener('click', function (e) {
			var btn = e.target.closest ? e.target.closest('button') : null;
			if (!btn || !root.contains(btn)) {
				return;
			}

			if (btn.hasAttribute('data-kh-aa-toggle')) {
				setAaOpen(!isAaOpen());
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
				prefs.leading = ((typeof prefs.leading === 'number' ? prefs.leading : 1) + 1) % LEADING_STEPS.length;
			} else if (btn.hasAttribute('data-kh-measure')) {
				prefs.measure = ((typeof prefs.measure === 'number' ? prefs.measure : 1) + 1) % MEASURE_STEPS.length;
			} else if (btn.hasAttribute('data-kh-dropcap')) {
				prefs.dropcap = prefs.dropcap === 0 || prefs.dropcap === false ? 1 : 0;
			} else if (btn.hasAttribute('data-kh-focus')) {
				prefs.focus = !prefs.focus;
				if (prefs.focus) {
					closeAaPanel(false);
				}
			} else if (btn.classList.contains('kh-ereader-toolbar-collapse')) {
				var collapsed = toolbar.classList.toggle('is-collapsed');
				syncCollapseButton(btn, collapsed);
				if (collapsed) {
					closeAaPanel(false);
				}
				return;
			} else if (btn.classList.contains('kh-ereader-resume-go')) {
				var savedGo = readPosition(storyId);
				if (savedGo && typeof savedGo.y === 'number') {
					window.scrollTo({ top: savedGo.y, behavior: prefersReduced() ? 'auto' : 'smooth' });
				}
				dismissResume();
				return;
			} else if (btn.classList.contains('kh-ereader-resume-reset')) {
				writePosition(storyId, { y: 0, pct: 0, t: Date.now() });
				window.scrollTo({ top: 0, behavior: prefersReduced() ? 'auto' : 'smooth' });
				dismissResume();
				return;
			} else {
				return;
			}

			writePrefs(prefs);
			applyPrefs(root, prefs);
			syncHeaderOffset();
		});

		document.addEventListener('pointerdown', function (e) {
			if (!isAaOpen()) {
				return;
			}
			var target = e.target;
			if (target && target.nodeType === 3) {
				target = target.parentElement;
			}
			if (target && aaPanel && aaPanel.contains(target)) {
				return;
			}
			if (target && aaToggle && (aaToggle === target || aaToggle.contains(target))) {
				return;
			}
			closeAaPanel(false);
		});

		document.addEventListener('keydown', function (e) {
			var key = e.key || e.code;
			if (key !== 'Escape' && key !== 'Esc' && e.keyCode !== 27) {
				return;
			}

			/* Close Aa panel / e-reader dialogs before exiting Focus mode. */
			if (closeAaPanel(true)) {
				e.preventDefault();
				e.stopPropagation();
				return;
			}

			var openDialog = root.querySelector('dialog[open]');
			if (openDialog) {
				if (typeof openDialog.close === 'function') {
					openDialog.close();
				} else {
					openDialog.removeAttribute('open');
				}
				e.preventDefault();
				return;
			}

			if (!document.body.classList.contains('kh-ereader-focus')) {
				return;
			}

			prefs.focus = false;
			writePrefs(prefs);
			applyPrefs(root, prefs);
			syncHeaderOffset();
			e.preventDefault();
		}, true);

		var saved = readPosition(storyId);
		if (resume && saved && saved.pct >= THRESHOLD && saved.pct < 96) {
			resume.hidden = false;
			resume.classList.add('is-visible');
			syncResumePadding();
		} else {
			syncResumePadding();
		}

		window.addEventListener('scroll', function () {
			updateProgress();
			savePosition();
			onScrollToolbar();
		}, { passive: true });
		window.addEventListener('resize', function () {
			updateProgress();
			syncAaForViewport();
			syncHeaderOffset();
			syncResumePadding();
		});
		if (window.matchMedia) {
			var aaMql = window.matchMedia(AA_MQ);
			var onAaMq = function () {
				syncAaForViewport();
			};
			if (typeof aaMql.addEventListener === 'function') {
				aaMql.addEventListener('change', onAaMq);
			} else if (typeof aaMql.addListener === 'function') {
				aaMql.addListener(onAaMq);
			}
		}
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
