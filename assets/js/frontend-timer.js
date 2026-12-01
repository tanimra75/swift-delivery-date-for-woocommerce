/**
 * Swift Delivery Date for WooCommerce — Frontend Countdown & Variation Handler.
 */
(function () {
	'use strict';

	function pad(num) {
		return String(num).padStart(2, '0');
	}

	function formatDuration(totalSeconds) {
		var safe = Math.max(0, Math.floor(totalSeconds));
		var days = Math.floor(safe / 86400);
		var hours = Math.floor((safe % 86400) / 3600);
		var minutes = Math.floor((safe % 3600) / 60);
		var seconds = safe % 60;

		if (days > 0) {
			return days + 'd ' + pad(hours) + 'h ' + pad(minutes) + 'm ' + pad(seconds) + 's';
		}

		return pad(hours) + 'h ' + pad(minutes) + 'm ' + pad(seconds) + 's';
	}

	function parsePayload(card) {
		try {
			var raw = card.getAttribute('data-wedc-payload');
			return raw ? JSON.parse(raw) : null;
		} catch (e) {
			return null;
		}
	}

	function applyEstimateToCard(card, data) {
		var rangeEl = card.querySelector('[data-wedc-delivery-range]');
		var dispatchEl = card.querySelector('[data-wedc-dispatch-date]');
		var orderedEl = card.querySelector('[data-wedc-ordered-date]');

		if (rangeEl && data.delivery_range_text) {
			rangeEl.textContent = data.delivery_range_text;
		}
		if (dispatchEl && data.dispatched_date) {
			dispatchEl.textContent = data.dispatched_date;
		}
		if (orderedEl && data.ordered_date) {
			orderedEl.textContent = data.ordered_date;
		}
	}

	/**
	 * Refresh estimate via REST API (wired in Step 10) with strict single-try fallback.
	 */
	function refreshFromServer(card, payload, onUpdated) {
		if (!window.wedcFrontend || !window.wedcFrontend.restUrl) {
			return;
		}
		if (card.dataset.wedcRefreshing === '1') {
			return;
		}

		card.dataset.wedcRefreshing = '1';

		var url = new URL(window.wedcFrontend.restUrl, window.location.origin);
		url.searchParams.set('product_id', String(payload.product_id || 0));

		fetch(url.toString(), {
			method: 'GET',
			headers: { Accept: 'application/json' },
			cache: 'no-store',
		})
			.then(function (response) {
				if (!response.ok) {
					throw new Error('HTTP ' + response.status);
				}
				return response.json();
			})
			.then(function (data) {
				if (!data || !data.server_timestamp || !data.next_cutoff_timestamp) {
					return;
				}
				applyEstimateToCard(card, data);
				if (typeof onUpdated === 'function') {
					onUpdated(data);
				}
			})
			.catch(function () {
				// Fail silently and keep last valid PHP-rendered estimate.
			})
			.finally(function () {
				card.dataset.wedcRefreshing = '0';
			});
	}

	function initCountdown(card, payload) {
		var timeEl = card.querySelector('[data-wedc-countdown]');
		if (!timeEl || !payload.show_countdown) {
			return;
		}

		var state = {
			serverTs: Number(payload.server_timestamp) || 0,
			cutoffTs: Number(payload.next_cutoff_timestamp) || 0,
			anchorClientMs: Date.now(),
			expiredHandled: false,
			timerId: null,
		};

		function tick() {
			var elapsedSec = Math.floor((Date.now() - state.anchorClientMs) / 1000);
			var currentServerTs = state.serverTs + elapsedSec;
			var remaining = state.cutoffTs - currentServerTs;

			if (remaining <= 0) {
				timeEl.textContent = '00h 00m 00s';
				if (state.timerId) {
					clearInterval(state.timerId);
					state.timerId = null;
				}

				if (!state.expiredHandled) {
					state.expiredHandled = true;
					refreshFromServer(card, payload, function (freshData) {
						state.serverTs = Number(freshData.server_timestamp);
						state.cutoffTs = Number(freshData.next_cutoff_timestamp);
						state.anchorClientMs = Date.now();
						if (state.cutoffTs > state.serverTs) {
							tick();
							state.timerId = setInterval(tick, 1000);
						}
					});
				}
				return;
			}

			timeEl.textContent = formatDuration(remaining);
		}

		tick();
		state.timerId = setInterval(tick, 1000);

		// Cache Compatibility Mode (Step 10) fetches fresh estimate once on load.
		if (payload.cache_mode) {
			refreshFromServer(card, payload, function (freshData) {
				state.serverTs = Number(freshData.server_timestamp);
				state.cutoffTs = Number(freshData.next_cutoff_timestamp);
				state.anchorClientMs = Date.now();
				tick();
			});
		}
	}

	/**
	 * Hide delivery card when shopper selects an out-of-stock, backorder, or virtual variation.
	 */
	function initVariationHandler(card, payload) {
		if (payload.product_type !== 'variable' || !window.jQuery) {
			return;
		}

		var $ = window.jQuery;
		var $form = $(card).closest('form.variations_form');

		if (!$form.length) {
			$form = $('form.variations_form').first();
		}
		if (!$form.length) {
			return;
		}

		$form.on('found_variation', function (_event, variation) {
			if (!variation) {
				card.classList.remove('wedc-is-hidden');
				return;
			}

			var isBackorder =
				typeof variation.availability_html === 'string' &&
				variation.availability_html.indexOf('available-on-backorder') !== -1;

			var ineligible =
				!variation.is_in_stock ||
				Boolean(variation.is_virtual) ||
				Boolean(variation.is_downloadable) ||
				isBackorder;

			card.classList.toggle('wedc-is-hidden', ineligible);
		});

		$form.on('reset_data hide_variation', function () {
			card.classList.remove('wedc-is-hidden');
		});
	}

	function boot() {
		var cards = document.querySelectorAll('[data-wedc-card="true"]');
		if (!cards.length) {
			return;
		}

		cards.forEach(function (card) {
			var payload = parsePayload(card);
			if (!payload) {
				return;
			}
			initCountdown(card, payload);
			initVariationHandler(card, payload);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();