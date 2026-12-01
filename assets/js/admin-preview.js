/**
 * Swift Delivery Date for WooCommerce — Admin Split-Screen Live Preview.
 */
(function () {
	'use strict';

	var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

	function pad(num) {
		return String(num).padStart(2, '0');
	}

	function formatShortDate(dateObj) {
		return MONTHS[dateObj.getMonth()] + ' ' + dateObj.getDate();
	}

	function formatIsoDate(dateObj) {
		return (
			dateObj.getFullYear() +
			'-' +
			pad(dateObj.getMonth() + 1) +
			'-' +
			pad(dateObj.getDate())
		);
	}

	function cloneDate(d) {
		return new Date(d.getTime());
	}

	function addDays(d, days) {
		var next = cloneDate(d);
		next.setDate(next.getDate() + days);
		return next;
	}

	function isBusinessDay(d, weekends, holidays) {
		if (weekends.length < 7 && weekends.indexOf(d.getDay()) !== -1) {
			return false;
		}
		if (holidays.indexOf(formatIsoDate(d)) !== -1) {
			return false;
		}
		return true;
	}

	function getNextBusinessDay(d, weekends, holidays) {
		var cur = cloneDate(d);
		var guard = 0;
		while (!isBusinessDay(cur, weekends, holidays) && guard < 366) {
			cur = addDays(cur, 1);
			guard++;
		}
		return cur;
	}

	function addBusinessDays(startDate, count, weekends, holidays) {
		var cur = cloneDate(startDate);
		if (count <= 0) {
			return cur;
		}
		var added = 0;
		var guard = 0;
		while (added < count && guard < 366) {
			cur = addDays(cur, 1);
			if (isBusinessDay(cur, weekends, holidays)) {
				added++;
			}
			guard++;
		}
		return cur;
	}

	function formatDuration(diffSec) {
		var safe = Math.max(0, Math.floor(diffSec));
		var days = Math.floor(safe / 86400);
		var hours = Math.floor((safe % 86400) / 3600);
		var minutes = Math.floor((safe % 3600) / 60);
		var seconds = safe % 60;

		if (days > 0) {
			return days + 'd ' + pad(hours) + 'h ' + pad(minutes) + 'm';
		}
		return pad(hours) + 'h ' + pad(minutes) + 'm ' + pad(seconds) + 's';
	}

	function boot() {
		var form = document.getElementById('wedc-settings-form');
		if (!form) {
			return;
		}

		var cfg = window.wedcAdminPreview || {};
		var p = cfg.storeDateParts || null;
		var holidays = Array.isArray(cfg.holidays) ? cfg.holidays : [];

		function getStoreNow() {
			if (p) {
				return new Date(p.year, p.month - 1, p.day, p.hour, p.minute, p.second);
			}
			return new Date();
		}

		var colorInput = form.querySelector('[data-wedc-input="accent_color"]');
		var colorHex = form.querySelector('[data-wedc-color-hex]');
		var swatches = form.querySelectorAll('[data-wedc-swatch]');

		function getFormState() {
			var enabledEl = form.querySelector('[data-wedc-input="enabled"]');
			var procEl = form.querySelector('[data-wedc-input="processing_days"]');
			var minEl = form.querySelector('[data-wedc-input="transit_min_days"]');
			var maxEl = form.querySelector('[data-wedc-input="transit_max_days"]');
			var cutoffEl = form.querySelector('[data-wedc-input="cutoff_time"]');
			var countDayEl = form.querySelector('[data-wedc-input="count_order_day"]');
			var countdownEl = form.querySelector('[data-wedc-input="show_countdown"]');
			var styleEl = form.querySelector('input[name="template_style"]:checked');
			var labelEl = form.querySelector('[data-wedc-input="label_prefix"]');
			var cdPrefixEl = form.querySelector('[data-wedc-input="countdown_prefix"]');
			var weekendEls = form.querySelectorAll('[data-wedc-input="weekend_days"]:checked');

			var weekends = [];
			weekendEls.forEach(function (cb) {
				weekends.push(parseInt(cb.value, 10));
			});

			var procDays = Math.max(0, Math.min(30, parseInt(procEl.value, 10) || 0));
			var minDays = Math.max(0, Math.min(60, parseInt(minEl.value, 10) || 0));
			var maxDays = Math.max(minDays, Math.min(90, parseInt(maxEl.value, 10) || 0));

			return {
				enabled: enabledEl ? enabledEl.checked : true,
				processingDays: procDays,
				transitMin: minDays,
				transitMax: maxDays,
				cutoffTime: cutoffEl && /^\d{2}:\d{2}$/.test(cutoffEl.value) ? cutoffEl.value : '14:00',
				countOrderDay: countDayEl ? countDayEl.checked : false,
				showCountdown: countdownEl ? countdownEl.checked : true,
				templateStyle: styleEl ? styleEl.value : 'timeline',
				accentColor: colorInput ? colorInput.value : '#0f766e',
				labelPrefix: labelEl && labelEl.value.trim() ? labelEl.value.trim() : 'Estimated Delivery:',
				countdownPrefix: cdPrefixEl && cdPrefixEl.value.trim() ? cdPrefixEl.value.trim() : 'Order within',
				weekends: weekends,
			};
		}

		function updatePreview() {
			var state = getFormState();
			var now = getStoreNow();

			// Toggle active/paused badge
			var statusEl = document.querySelector('[data-wedc-preview-status]');
			if (statusEl) {
				statusEl.textContent = state.enabled ? 'Active' : 'Paused';
				statusEl.classList.toggle('is-paused', !state.enabled);
			}

			// Toggle Minimal vs Timeline preview slot
			document.querySelectorAll('[data-wedc-preview-style]').forEach(function (slot) {
				var match = slot.getAttribute('data-wedc-preview-style') === state.templateStyle;
				slot.classList.toggle('wedc-preview-hidden', !match);
			});

			// Apply Accent Color
			document.querySelectorAll('[data-wedc-preview-card]').forEach(function (card) {
				card.style.setProperty('--wedc-accent', state.accentColor);
			});

			// Apply Labels
			var cleanHeading = state.labelPrefix.replace(/:+$/, '').trim() || 'Estimated Delivery';
			document.querySelectorAll('[data-wedc-preview-heading]').forEach(function (el) {
				el.textContent = cleanHeading;
			});
			document.querySelectorAll('[data-wedc-preview-label]').forEach(function (el) {
				el.textContent = state.labelPrefix;
			});
			document.querySelectorAll('[data-wedc-preview-countdown-prefix]').forEach(function (el) {
				el.textContent = state.countdownPrefix;
			});

			// Toggle Countdown Visibility
			document.querySelectorAll('[data-wedc-preview-countdown-wrap]').forEach(function (el) {
				el.classList.toggle('wedc-preview-hidden', !state.showCountdown);
			});

			// Recalculate Preview Dates (mirroring PHP Date_Calculator rules)
			var parts = state.cutoffTime.split(':');
			var cutoffHour = parseInt(parts[0], 10);
			var cutoffMin = parseInt(parts[1], 10);

			var cutoffToday = cloneDate(now);
			cutoffToday.setHours(cutoffHour, cutoffMin, 0, 0);

			var todayIsBiz = isBusinessDay(now, state.weekends, holidays);
			var isAfterCutoff = !todayIsBiz || now.getTime() >= cutoffToday.getTime();

			var effectiveStart = isAfterCutoff
				? getNextBusinessDay(addDays(now, 1), state.weekends, holidays)
				: cloneDate(now);

			var procSteps = state.processingDays;
			if (state.countOrderDay && procSteps > 0) {
				procSteps--;
			}

			var dispatched = addBusinessDays(effectiveStart, procSteps, state.weekends, holidays);
			var minDelivery = addBusinessDays(dispatched, state.transitMin, state.weekends, holidays);
			var maxDelivery = addBusinessDays(dispatched, state.transitMax, state.weekends, holidays);

			var orderedText = formatShortDate(now);
			var dispatchedText = formatShortDate(dispatched);
			var minText = formatShortDate(minDelivery);
			var maxText = formatShortDate(maxDelivery);
			var rangeText = minText === maxText ? minText : minText + ' – ' + maxText;

			// Next Cut-off countdown preview
			var nextCutoff;
			if (todayIsBiz && now.getTime() < cutoffToday.getTime()) {
				nextCutoff = cutoffToday;
			} else {
				var nextBiz = getNextBusinessDay(addDays(now, 1), state.weekends, holidays);
				nextBiz.setHours(cutoffHour, cutoffMin, 0, 0);
				nextCutoff = nextBiz;
			}

			var diffSec = Math.max(0, Math.floor((nextCutoff.getTime() - now.getTime()) / 1000));
			var cdText = formatDuration(diffSec);

			document.querySelectorAll('[data-wedc-preview-ordered]').forEach(function (el) {
				el.textContent = orderedText;
			});
			document.querySelectorAll('[data-wedc-preview-dispatched]').forEach(function (el) {
				el.textContent = dispatchedText;
			});
			document.querySelectorAll('[data-wedc-preview-range]').forEach(function (el) {
				el.textContent = rangeText;
			});
			document.querySelectorAll('[data-wedc-preview-countdown]').forEach(function (el) {
				el.textContent = cdText;
			});
		}

		// Sync color picker <-> hex input <-> swatches
		if (colorInput && colorHex) {
			colorInput.addEventListener('input', function () {
				colorHex.value = colorInput.value.toUpperCase();
				updatePreview();
			});

			colorHex.addEventListener('input', function () {
				var val = colorHex.value.trim();
				if (/^#[0-9a-fA-F]{6}$/.test(val)) {
					colorInput.value = val;
					updatePreview();
				}
			});
		}

		swatches.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var hex = btn.getAttribute('data-wedc-swatch');
				if (hex && colorInput && colorHex) {
					colorInput.value = hex;
					colorHex.value = hex.toUpperCase();
					updatePreview();
				}
			});
		});

		form.addEventListener('input', updatePreview);
		form.addEventListener('change', updatePreview);

		// Shortcode Copy Button
		var copyBtn = form.querySelector('[data-wedc-copy]');
		if (copyBtn) {
			copyBtn.addEventListener('click', function () {
				var text = copyBtn.getAttribute('data-wedc-copy') || '[swift_delivery_date]';
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(text).then(function () {
						copyBtn.textContent = cfg.copiedText || 'Copied!';
						setTimeout(function () {
							copyBtn.textContent = cfg.copyText || 'Copy';
						}, 1600);
					});
				}
			});
		}

		updatePreview();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();