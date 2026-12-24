/**
 * KH Author Suite — trailer play overlay.
 * Enhances existing .kh-trailer-wrap markup and plain video blocks.
 */
(function () {
	'use strict';

	var PLAY_PATH = 'M8 5.2v13.6c0 .8.9 1.3 1.6.9l10.6-6.8c.6-.4.6-1.4 0-1.8L9.6 4.3C8.9 3.9 8 4.4 8 5.2z';

	function playButton(label) {
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'kh-trailer-play-overlay';
		btn.setAttribute('aria-label', label);
		btn.innerHTML = '<span class="kh-trailer-play-badge" aria-hidden="true"><svg viewBox="0 0 24 24" width="96" height="96" focusable="false" aria-hidden="true"><path d="' + PLAY_PATH + '" fill="#FFFFFF"/></svg></span>';
		return btn;
	}

	function wrapVideo(video) {
		if (video.closest('.kh-trailer-wrap')) {
			return video.closest('.kh-trailer-wrap');
		}
		var wrap = document.createElement('div');
		wrap.className = 'kh-trailer-wrap';
		video.parentNode.insertBefore(wrap, video);
		wrap.appendChild(video);
		var title = video.getAttribute('aria-label') || video.getAttribute('title') || 'book trailer';
		wrap.appendChild(playButton('Play ' + title));
		return wrap;
	}

	function bind(wrap) {
		if (wrap.getAttribute('data-kh-trailer-ready') === '1') {
			return;
		}
		var video = wrap.querySelector('video');
		var btn = wrap.querySelector('.kh-trailer-play-overlay');
		if (!video || !btn) {
			return;
		}
		if (!btn.querySelector('svg')) {
			var badge = btn.querySelector('.kh-trailer-play-badge') || btn;
			badge.innerHTML = '<svg viewBox="0 0 24 24" width="96" height="96" focusable="false" aria-hidden="true"><path d="' + PLAY_PATH + '" fill="#FFFFFF"/></svg>';
		}
		wrap.setAttribute('data-kh-trailer-ready', '1');

		function hideOverlay() {
			btn.classList.add('is-playing');
			btn.setAttribute('tabindex', '-1');
			btn.setAttribute('aria-hidden', 'true');
		}
		function showOverlay() {
			btn.classList.remove('is-playing');
			btn.removeAttribute('tabindex');
			btn.removeAttribute('aria-hidden');
		}

		btn.addEventListener('click', function (event) {
			event.preventDefault();
			video.muted = false;
			var play = video.play();
			hideOverlay();
			if (play && typeof play.catch === 'function') {
				play.catch(function () {
					if (video.paused) {
						showOverlay();
					}
				});
			}
		});
		video.addEventListener('play', hideOverlay);
		video.addEventListener('playing', hideOverlay);
		video.addEventListener('ended', showOverlay);
	}

	function boot() {
		Array.prototype.forEach.call(document.querySelectorAll('.kh-trailer-wrap'), bind);
		Array.prototype.forEach.call(document.querySelectorAll('.wp-block-video video, video.kh-trailer-video'), function (video) {
			bind(wrapVideo(video));
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
