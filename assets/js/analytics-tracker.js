/**
 * Reports clicks on Info Cards cards. Which card it was comes from the block itself: render.php prints
 * each card's title and signature in data-clicks (InfoCards_Analytics::click_data()), except where clicks do
 * not count (previews, drafts). A page that a page cache kept from before version 3.0.7 has neither
 * data-clicks nor data-google-fonts: there the title is read from the card and the server looks it up in
 * the post.
 */
(function () {
	'use strict';

	const config = window.infocardsAnalytics;

	if (!config || !config.ajaxurl) {
		return;
	}

	const recent = new Set();

	const send = function (payload) {
		if (navigator.sendBeacon) {
			navigator.sendBeacon(config.ajaxurl, payload);
		} else if (window.fetch) {
			window.fetch(config.ajaxurl, { method: 'POST', body: payload, keepalive: true }).catch(function () {});
		}
	};

	document.addEventListener('click', function (event) {
		const target = event.target;
		const block = target && target.closest ? target.closest('.wp-block-icb-cards') : null;
		const list = block ? block.querySelector('.icbCards') : null;

		if (!list) {
			return;
		}

		const index = Array.prototype.findIndex.call(list.children, function (card) {
			return card.contains(target);
		});

		if (index < 0) {
			return;
		}

		let data;
		let card;

		if (block.hasAttribute('data-clicks')) {
			try {
				data = JSON.parse(block.getAttribute('data-clicks'));
			} catch (e) {
				return;
			}

			card = data && data.cards ? data.cards[index] : null;

			// A card without a title has its own name for its button.
			if (card && card.btn && target.closest('.btnWrapper a, .actionBtn button')) {
				card = card.btn;
			}
		} else if (block.hasAttribute('data-google-fonts')) {
			// Clicks do not count here.
			return;
		} else {
			const heading = list.children[index].querySelector('h2');

			data = { page: window.location.href };
			card = { title: heading ? heading.textContent.trim().substring(0, 200).trim() : '', key: '' };
		}

		if (!card || !card.title) {
			return;
		}

		// The same card counts once within 2 seconds.
		const id = card.key || card.title;
		if (recent.has(id)) {
			return;
		}
		recent.add(id);
		setTimeout(function () {
			recent.delete(id);
		}, 2000);

		const payload = new URLSearchParams();
		payload.append('action', config.action);
		payload.append('title', card.title);
		payload.append('source_url', data.page);
		payload.append('key', card.key);

		send(payload);
	}, true);
})();
