/**
 * KH Author Suite — 3D book cover interactions.
 *
 * Works with [kh_book_cover], raw .kh-book-stage markup, the KDP wrap block,
 * and .kh-trilogy-stack showcases. Flip state stays on the existing checkbox.
 */
(function () {
	'use strict';

	var STAGE_SELECTOR = '.kh-book-stage, .kh-trilogy-stack';
	var overlay = null;

	function toggles() {
		return Array.prototype.slice.call(document.querySelectorAll('.kh-flip-toggle'));
	}

	function stageFor(toggle) {
		return toggle.closest ? toggle.closest(STAGE_SELECTOR) : null;
	}

	function anyOpen() {
		return toggles().some(function (toggle) {
			return toggle.checked;
		});
	}

	function ensureOverlay() {
		if (overlay) {
			return overlay;
		}
		overlay = document.createElement('div');
		overlay.className = 'kh-flip-overlay';
		overlay.setAttribute('aria-hidden', 'true');
		overlay.hidden = true;
		document.body.appendChild(overlay);
		overlay.addEventListener('click', function (event) {
			event.preventDefault();
			event.stopPropagation();
			closeAll(null);
		});
		return overlay;
	}

	function syncOverlay() {
		var node = ensureOverlay();
		var open = anyOpen();
		node.hidden = !open;
		node.classList.toggle('is-active', open);
		document.body.classList.toggle('kh-book-flipped', open);
	}

	function closeToggle(toggle) {
		if (toggle && toggle.checked) {
			toggle.checked = false;
		}
	}

	function closeAll(except) {
		toggles().forEach(function (toggle) {
			if (toggle !== except) {
				closeToggle(toggle);
			}
		});
		syncOverlay();
	}

	function closeOpenBooksOutside(target) {
		var clickedStage = target && target.closest ? target.closest(STAGE_SELECTOR) : null;
		toggles().forEach(function (toggle) {
			if (!toggle.checked) {
				return;
			}
			if (stageFor(toggle) !== clickedStage) {
				closeToggle(toggle);
			}
		});
		syncOverlay();
	}

	document.addEventListener('change', function (event) {
		var toggle = event.target;
		if (!toggle || !toggle.classList || !toggle.classList.contains('kh-flip-toggle')) {
			return;
		}
		if (toggle.checked) {
			closeAll(toggle);
			return;
		}
		syncOverlay();
	});

	document.addEventListener('click', function (event) {
		if (event.target && event.target.classList && event.target.classList.contains('kh-flip-overlay')) {
			return;
		}
		closeOpenBooksOutside(event.target);
	});

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') {
			closeAll(null);
		}
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', syncOverlay);
	} else {
		syncOverlay();
	}
})();
