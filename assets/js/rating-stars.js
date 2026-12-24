/**
 * KH Author Suite — fractional stars for rating summaries only.
 * Individual review cards keep their existing full-star glyphs.
 */
(function () {
	'use strict';

	function ratingFrom(summary) {
		var strong = summary.querySelector('strong');
		var raw = strong ? strong.textContent : summary.textContent;
		var match = raw && raw.match(/(\d+(?:\.\d+)?)/);
		if (!match) {
			return null;
		}
		var value = parseFloat(match[1]);
		if (isNaN(value)) {
			return null;
		}
		return Math.max(0, Math.min(5, value));
	}

	function enhance(summary) {
		var rating = ratingFrom(summary);
		if (rating === null) {
			return;
		}
		var stars = summary.querySelector('.kh-stars');
		if (!stars) {
			return;
		}
		stars.classList.add('kh-stars-frac');
		stars.setAttribute('aria-hidden', 'true');
		var fill = stars.querySelector('.kh-stars-fill');
		if (!fill) {
			stars.textContent = '★★★★★';
			fill = document.createElement('span');
			fill.className = 'kh-stars-fill';
			fill.textContent = '★★★★★';
			stars.appendChild(fill);
		}
		summary.style.setProperty('--kh-rating', String(rating));
		fill.style.width = ((rating / 5) * 100) + '%';
	}

	function boot() {
		Array.prototype.forEach.call(document.querySelectorAll('.kh-rating-summary'), enhance);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
