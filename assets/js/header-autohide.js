/**
 * KH Author Suite — hide the sticky header on scroll down, reveal on scroll up.
 */
(function () {
	'use strict';

	var config = window.khAuthorSuiteHeader || {};
	var selector = config.selector || 'header#header.ct-header, .site-header';
	var threshold = parseInt(config.threshold, 10) || 80;
	var header = document.querySelector(selector);
	if (!header) {
		return;
	}

	var HIDDEN = 'kh-header-hidden';
	var lastY = Math.max(0, window.scrollY || window.pageYOffset || 0);
	var ticking = false;
	var kbFocus = false;
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function show() {
		header.classList.remove(HIDDEN);
	}

	function hide() {
		if (reduceMotion) {
			show();
			return;
		}
		header.classList.add(HIDDEN);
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
		if (header.matches && header.matches(':focus-within')) {
			return true;
		}
		if (!kbFocus) {
			return false;
		}
		var active = document.activeElement;
		return !!(active && header.contains(active));
	}

	function decide(y, last, flags) {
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

	function update() {
		ticking = false;
		var y = Math.max(0, window.scrollY || window.pageYOffset || 0);
		var action = decide(y, lastY, {
			threshold: threshold,
			drawerOpen: drawerOpen(),
			focusLocked: focusLocked(),
			reduceMotion: reduceMotion
		});
		if (action === 'show') {
			show();
			lastY = y;
			return;
		}
		if (action === 'hide') {
			hide();
			lastY = y;
		}
	}

	function onScroll() {
		if (ticking) {
			return;
		}
		ticking = true;
		window.requestAnimationFrame(update);
	}

	window.khAuthorSuiteHeaderDecide = decide;

	window.addEventListener('scroll', onScroll, { passive: true });

	header.addEventListener('focusin', function (event) {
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
		show();
	});
	header.addEventListener('focusout', function () {
		kbFocus = false;
	});
	header.addEventListener('pointerdown', function () {
		kbFocus = false;
	});

	if (window.MutationObserver) {
		var observer = new MutationObserver(function () {
			if (drawerOpen()) {
				show();
			}
		});
		observer.observe(document.body, { attributes: true, attributeFilter: ['class', 'data-panel'] });
		var offcanvas = document.getElementById('offcanvas');
		if (offcanvas) {
			observer.observe(offcanvas, { attributes: true, attributeFilter: ['class'] });
		}
	}
})();
