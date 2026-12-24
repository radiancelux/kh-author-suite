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
				var glyph = btn.querySelector('.kh-ereader-collapse-glyph');
				var srLabel = btn.querySelector('.screen-reader-text');
				btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
				if (glyph) {
					glyph.textContent = collapsed ? '▾' : '▴';
				}
				if (srLabel) {
					srLabel.textContent = collapsed
						? (btn.getAttribute('data-label-expand') || 'Expand reading controls')
						: (btn.getAttribute('data-label-collapse') || 'Collapse reading controls');
				}
				return;
			} else if (btn.classList.contains('kh-ereader-resume-go')) {
				var saved = readPosition(storyId);
				if (saved && typeof saved.y === 'number') {
					window.scrollTo({ top: saved.y, behavior: prefersReduced() ? 'auto' : 'smooth' });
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
		});

		function prefersReduced() {
			return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		}

		var saved = readPosition(storyId);
		if (resume && saved && saved.pct >= THRESHOLD && saved.pct < 96) {
			resume.hidden = false;
			resume.classList.add('is-visible');
		}

		window.addEventListener('scroll', function () {
			updateProgress();
			savePosition();
		}, { passive: true });
		window.addEventListener('resize', updateProgress);
		updateProgress();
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
