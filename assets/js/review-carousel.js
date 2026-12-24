/**
 * KH Author Suite — reader review carousel.
 *
 * Ported from the production controller: horizontal slide-out-left /
 * slide-in-right, hover pause, resume after manual arrows, and a See more
 * toggle only on reviews that actually overflow.
 */
(function () {
	'use strict';

	var config = window.khAuthorSuiteCarousel || {};
	var DEFAULT_DELAY = parseInt(config.interval, 10) || 4500;
	var SLIDE = 600;

	function prefersReducedMotion() {
		return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	}

	function resolveDelay(shell, car) {
		var raw = shell.getAttribute('data-interval') || (car && car.getAttribute('data-interval')) || DEFAULT_DELAY;
		var n = parseInt(raw, 10);
		if (!n || n < 1000) {
			return DEFAULT_DELAY;
		}
		return n;
	}

	function findCarousel(shell) {
		return shell.querySelector('.kh-reviews-carousel') || shell.querySelector('.kh-review-carousel');
	}

	function ensureSeeMoreMarkup(card) {
		var quote = card.querySelector('.kh-review-quote');
		if (!quote) {
			return;
		}
		var toggle = card.querySelector('.kh-review-more-toggle');
		var btn = card.querySelector('.kh-review-more-btn');
		if (toggle && !toggle.getAttribute('aria-label')) {
			toggle.setAttribute('aria-label', 'See more');
		}
		if (toggle && btn) {
			return;
		}
		var id = 'kh-rm-auto-' + Math.random().toString(36).slice(2, 9);
		if (!toggle) {
			toggle = document.createElement('input');
			toggle.type = 'checkbox';
			toggle.className = 'kh-review-more-toggle';
			toggle.id = id;
			toggle.setAttribute('aria-label', 'See more');
			card.insertBefore(toggle, quote);
		}
		if (!btn) {
			btn = document.createElement('label');
			btn.className = 'kh-review-more-btn';
			btn.setAttribute('for', toggle.id);
			var sr = document.createElement('span');
			sr.className = 'screen-reader-text';
			sr.textContent = 'See more';
			btn.appendChild(sr);
			if (quote.nextSibling) {
				card.insertBefore(btn, quote.nextSibling);
			} else {
				card.appendChild(btn);
			}
		}
	}

	function syncSeeMore(card) {
		var quote = card.querySelector('.kh-review-quote');
		if (!quote) {
			return;
		}
		ensureSeeMoreMarkup(card);
		var toggle = card.querySelector('.kh-review-more-toggle');
		var btn = card.querySelector('.kh-review-more-btn');
		var wasChecked = !!(toggle && toggle.checked);

		card.classList.add('kh-review-card--long');
		if (toggle) {
			toggle.checked = false;
		}

		var overflow = quote.scrollHeight > quote.clientHeight + 2;

		if (toggle) {
			toggle.checked = wasChecked && overflow;
		}

		if (overflow) {
			card.classList.add('kh-review-card--long');
			if (btn) {
				btn.hidden = false;
			}
		} else {
			card.classList.remove('kh-review-card--long');
			if (btn) {
				btn.hidden = true;
			}
		}
	}

	function prepareCards(cards) {
		cards.forEach(syncSeeMore);
	}

	function init(shell) {
		var car = findCarousel(shell);
		if (!car || shell.classList.contains('kh-js')) {
			return;
		}

		var cards = Array.prototype.filter.call(car.children, function (el) {
			return el.classList.contains('kh-review-card');
		});

		if (!shell.classList.contains('kh-reviews-shell--pullquote')) {
			prepareCards(cards);
		}

		if (cards.length < 2) {
			return;
		}

		if (prefersReducedMotion()) {
			return;
		}

		if (!car.hasAttribute('tabindex')) {
			car.setAttribute('tabindex', '0');
		}

		shell.classList.add('kh-js');

		var delay = resolveDelay(shell, car);
		var idx = 0;
		var timer = null;
		var busy = false;
		var pending = null;
		var hover = false;
		var focus = false;
		var radios = shell.querySelectorAll('.kh-rev-radio');

		function syncRadio() {
			if (!radios.length) {
				return;
			}
			Array.prototype.forEach.call(radios, function (radio, i) {
				radio.checked = i === idx;
			});
		}

		cards.forEach(function (card, i) {
			card.classList.toggle('kh-active', i === 0);
		});
		syncRadio();

		function expanded() {
			return !!car.querySelector('.kh-review-more-toggle:checked');
		}

		function stop() {
			if (timer) {
				clearInterval(timer);
				timer = null;
			}
		}

		function start() {
			stop();
			if (hover || focus || expanded()) {
				return;
			}
			timer = setInterval(function () {
				go(idx + 1, 1);
			}, delay);
		}

		function go(n, dir) {
			if (busy) {
				pending = { n: n, dir: dir };
				return;
			}
			n = (n + cards.length) % cards.length;
			if (n === idx) {
				return;
			}
			busy = true;
			pending = null;
			var cur = cards[idx];
			var nxt = cards[n];
			nxt.classList.add(dir > 0 ? 'kh-from-right' : 'kh-from-left');
			void nxt.offsetWidth;
			nxt.classList.add('kh-slide', 'kh-active');
			nxt.classList.remove('kh-from-right', 'kh-from-left');
			cur.classList.add('kh-slide');
			cur.classList.remove('kh-active');
			cur.classList.add(dir > 0 ? 'kh-exit-left' : 'kh-exit-right');
			idx = n;
			window.setTimeout(function () {
				cur.classList.remove('kh-slide', 'kh-exit-left', 'kh-exit-right');
				nxt.classList.remove('kh-slide');
				busy = false;
				syncRadio();
				syncSeeMore(nxt);
				if (pending) {
					var queued = pending;
					pending = null;
					go(queued.n, queued.dir);
				}
			}, SLIDE);
		}

		function onArrow(e) {
			var arrow = e.target.closest ? e.target.closest('.kh-rev-arrow') : null;
			if (!arrow || !car.contains(arrow)) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			stop();
			var next = arrow.classList.contains('kh-rev-next');
			go(idx + (next ? 1 : -1), next ? 1 : -1);
			start();
		}

		car.addEventListener('click', onArrow);
		shell.addEventListener('pointerdown', function (e) {
			if (e.target.closest && e.target.closest('.kh-rev-arrow')) {
				stop();
			}
		});

		car.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight') {
				e.preventDefault();
				go(idx + 1, 1);
				start();
			} else if (e.key === 'ArrowLeft') {
				e.preventDefault();
				go(idx - 1, -1);
				start();
			}
		});

		if (!window.matchMedia || window.matchMedia('(hover: hover)').matches) {
			shell.addEventListener('mouseenter', function () {
				hover = true;
				stop();
			});
			shell.addEventListener('mouseleave', function () {
				hover = false;
				start();
			});
		}
		car.addEventListener('focusin', function (e) {
			if (
				e.target &&
				e.target.matches &&
				e.target.matches(':focus-visible') &&
				!( e.target.closest && e.target.closest('.kh-rev-arrow') )
			) {
				focus = true;
				stop();
			}
		});
		car.addEventListener('focusout', function () {
			focus = false;
			start();
		});
		car.addEventListener('change', function (e) {
			if (e.target.classList.contains('kh-review-more-toggle')) {
				start();
			}
		});

		var resizeTimer = null;
		window.addEventListener('resize', function () {
			window.clearTimeout(resizeTimer);
			resizeTimer = window.setTimeout(function () {
				prepareCards(cards);
			}, 150);
		});

		start();
	}

	function boot() {
		Array.prototype.forEach.call(document.querySelectorAll('.kh-reviews-shell'), init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
