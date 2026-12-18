/**
 * Settings > Accessibility Options: live preview, live contrast check, the
 * "on" count, and an unsaved-changes note. Loaded on that screen only. The
 * screen works without it; the contrast table then shows the saved colors.
 */
(function () {
	'use strict';

	var form = document.querySelector('.cltv-a11y-admin__form');

	if (!form) {
		return;
	}

	var preview = form.querySelector('.cltv-a11y-preview');
	var colorInputs = form.querySelectorAll('[data-cltv-a11y-color]');
	var fontInput = form.querySelector('[data-cltv-a11y-font]');
	var resetInput = form.querySelector('[data-cltv-a11y-reset]');
	var contrast = form.querySelector('[data-cltv-a11y-contrast]');
	var tag = form.querySelector('[data-cltv-a11y-contrast-tag]');
	var pairs = [];

	try {
		pairs = JSON.parse(contrast.getAttribute('data-pairs')) || [];
	} catch (e) {
		pairs = [];
	}

	// The same WCAG math as cltv_a11y_options_contrast() in PHP.
	function channel(value) {
		value /= 255;
		return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
	}

	function luminance(hex) {
		hex = hex.replace('#', '');

		if (hex.length === 3) {
			hex = hex.replace(/(.)/g, '$1$1');
		}

		var r = parseInt(hex.slice(0, 2), 16);
		var g = parseInt(hex.slice(2, 4), 16);
		var b = parseInt(hex.slice(4, 6), 16);

		return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
	}

	function ratio(a, b) {
		var la = luminance(a);
		var lb = luminance(b);

		return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
	}

	function currentColors() {
		var colors = {};

		colorInputs.forEach(function (input) {
			var key = input.getAttribute('data-cltv-a11y-color');
			colors[key] = resetInput && resetInput.checked ? input.getAttribute('data-default') : input.value;
		});

		return colors;
	}

	function resolve(value, colors) {
		return value.charAt(0) === '#' ? value : colors[value];
	}

	function update() {
		var colors = currentColors();

		Object.keys(colors).forEach(function (key) {
			preview.style.setProperty('--cltv-a11y-' + key, colors[key]);

			var hex = form.querySelector('[data-cltv-a11y-hex="' + key + '"]');

			if (hex) {
				hex.textContent = colors[key];
			}
		});

		if (fontInput) {
			preview.style.setProperty('--cltv-a11y-font', fontInput.value.trim() || 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif');
		}

		var position = form.querySelector('[data-cltv-a11y-position]:checked');

		if (position) {
			preview.setAttribute('data-position', position.value);
		}

		// Contrast table and tag.
		var rows = contrast.querySelectorAll('tbody tr');
		var failing = 0;

		pairs.forEach(function (pair, i) {
			var value = ratio(resolve(pair[1], colors), resolve(pair[2], colors));
			var pass = value >= pair[3];
			var cells = rows[i] ? rows[i].querySelectorAll('td') : [];

			if (!pass) {
				failing++;
			}

			if (cells.length === 3) {
				cells[1].textContent = value.toFixed(2) + ':1';
				cells[2].textContent = pass ? 'Passes' : 'Too low: needs ' + pair[3] + ':1';
				cells[2].className = pass ? 'is-pass' : 'is-fail';
			}
		});

		if (tag) {
			tag.textContent = failing ? failing + ' of ' + pairs.length + ' contrast checks fail' : 'All ' + pairs.length + ' contrast checks pass';
			tag.className = 'cltv-a11y-tag ' + (failing ? 'is-bad' : 'is-good');
		}

		if (failing) {
			contrast.open = true;
		}
	}

	function updateCount() {
		var switches = form.querySelectorAll('input[role="switch"]');
		var on = form.querySelectorAll('input[role="switch"]:checked').length;
		var count = form.querySelector('[data-cltv-a11y-count]');

		if (count) {
			count.textContent = on + ' of ' + switches.length + ' on';
		}
	}

	// Button icon: check the chosen file and show it in the preview before
	// saving. The file is drawn as a CSS mask (an image, so nothing in it can
	// run); the server cleans it when the form is saved.
	var iconInput = form.querySelector('[data-cltv-a11y-icon]');
	var iconError = form.querySelector('[data-cltv-a11y-icon-error]');
	var iconDefault = form.querySelector('[data-cltv-a11y-icon-default]');
	var iconSlot = form.querySelector('[data-cltv-a11y-preview-icon]');
	var defaultIcon = form.querySelector('[data-cltv-a11y-default-icon]');
	var savedIcon = iconSlot ? iconSlot.innerHTML : '';
	var iconUrl = null;

	function showIcon() {
		if (!iconSlot) {
			return;
		}

		if (iconUrl) {
			URL.revokeObjectURL(iconUrl);
			iconUrl = null;
		}

		var file = iconInput && iconInput.files && iconInput.files[0];

		if (file) {
			iconUrl = URL.createObjectURL(file);
			iconSlot.innerHTML = '<span class="cltv-a11y-preview__mask"></span>';
			iconSlot.firstChild.style.setProperty('--cltv-a11y-icon-url', 'url("' + iconUrl + '")');
		} else if (iconDefault && iconDefault.checked && defaultIcon) {
			iconSlot.innerHTML = defaultIcon.innerHTML;
		} else {
			iconSlot.innerHTML = savedIcon;
		}
	}

	if (iconInput) {
		iconInput.addEventListener('change', function () {
			var file = iconInput.files && iconInput.files[0];
			var message = '';

			if (file && !/\.svg$/i.test(file.name)) {
				message = 'Choose an .svg file. Other image types can\'t be recolored.';
			} else if (file && file.size > 51200) {
				message = 'That file is over 50 KB. Simplify it or export it again.';
			}

			iconError.textContent = message;

			if (message) {
				iconInput.value = '';
			} else if (file && iconDefault) {
				iconDefault.checked = false;
			}

			showIcon();
		});
	}

	if (iconDefault) {
		iconDefault.addEventListener('change', function () {
			if (iconDefault.checked && iconInput) {
				iconInput.value = '';
				iconError.textContent = '';
			}

			showIcon();
		});
	}

	// "Unsaved changes" next to the Save button once anything changes.
	var dirty = form.querySelector('[data-cltv-a11y-dirty]');
	var changed = false;

	function markDirty() {
		if (!changed && dirty) {
			changed = true;
			dirty.textContent = 'Unsaved changes';
		}
	}

	form.addEventListener('input', function (event) {
		markDirty();

		if (event.target.closest('.cltv-a11y-look')) {
			update();
		}
	});

	form.addEventListener('change', function (event) {
		markDirty();

		if (event.target.matches('input[role="switch"]')) {
			updateCount();
		}

		if (event.target.closest('.cltv-a11y-look')) {
			update();
		}
	});

	window.addEventListener('beforeunload', function (event) {
		if (changed) {
			event.preventDefault();
			event.returnValue = '';
		}
	});

	form.addEventListener('submit', function () {
		changed = false;
	});
})();
