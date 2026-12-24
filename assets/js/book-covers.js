/**
 * KH Author Suite — 3D book cover interactions.
 *
 * Works with [kh_book_cover], raw .kh-book-stage markup, the KDP wrap block,
 * and .kh-trilogy-stack showcases. Flip state stays on the existing checkbox.
 */
(function () {
	'use strict';

	var STAGE_SELECTOR = '.kh-book-stage, .kh-trilogy-stack';

	function toggles() {
		return Array.prototype.slice.call(document.querySelectorAll('.kh-flip-toggle'));
	}

	function stageFor(toggle) {
		return toggle.closest ? toggle.closest(STAGE_SELECTOR) : null;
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
	}

	document.addEventListener('change', function (event) {
		var toggle = event.target;
		if (!toggle || !toggle.classList || !toggle.classList.contains('kh-flip-toggle')) {
			return;
		}
		if (toggle.checked) {
			closeAll(toggle);
		}
	});

	document.addEventListener('click', function (event) {
		closeOpenBooksOutside(event.target);
	});

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') {
			closeAll(null);
		}
	});
})();
