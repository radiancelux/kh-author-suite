/**
 * KH Author Suite — accessibility enhancements for existing markup.
 */
(function () {
	'use strict';

	function enhanceBooks() {
		Array.prototype.forEach.call(document.querySelectorAll('.kh-flip-toggle'), function (toggle) {
			toggle.setAttribute('aria-checked', toggle.checked ? 'true' : 'false');
			var label = toggle.id ? document.querySelector('label[for="' + toggle.id + '"]') : null;
			if (label) {
				var title = label.getAttribute('title') || '';
				if (title.indexOf('Hover for spine') !== -1) {
					label.removeAttribute('title');
				}
				if (!label.getAttribute('aria-label') && toggle.getAttribute('aria-label')) {
					label.setAttribute('aria-label', toggle.getAttribute('aria-label'));
				}
			}
			toggle.addEventListener('change', function () {
				toggle.setAttribute('aria-checked', toggle.checked ? 'true' : 'false');
			});
		});
	}

	function enhanceArrows() {
		Array.prototype.forEach.call(document.querySelectorAll('.kh-rev-arrow'), function (arrow) {
			arrow.setAttribute('role', 'button');
			if (!arrow.hasAttribute('tabindex')) {
				arrow.setAttribute('tabindex', '0');
			}
			arrow.addEventListener('keydown', function (event) {
				if (event.key === 'Enter' || event.key === ' ') {
					event.preventDefault();
					arrow.click();
				}
			});
		});
	}

	function boot() {
		enhanceBooks();
		enhanceArrows();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
