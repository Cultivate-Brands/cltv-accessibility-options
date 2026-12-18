/**
 * Accessibility Options panel: open and close, focus return, saving, the count,
 * the tip and announcements; plus the color passes for High contrast and Color
 * blindness mode. Adapted from the Glover theme's Accessibility Options.
 *
 * The head script (includes/render.php) has already applied the saved choices
 * as data-a11y-* attributes on <html> and left window.cltvAccessibilityOptions.
 * read-aloud.js builds on the helpers this file adds to that object.
 */
(function () {
	'use strict';

	var options = window.cltvAccessibilityOptions;

	if (!options) {
		return;
	}

	var DEFAULTS = { size: '100', spacing: '0', font: '0', contrast: '0', vision: '0', links: '0' };
	var DISPLAY = Object.keys(DEFAULTS);

	var LABELS = {
		size: { label: 'Text size', values: { '100': 'Default', '125': 'Larger', '150': 'Largest' } },
		spacing: { label: 'Wider text spacing' },
		font: { label: 'Easy-to-read font' },
		contrast: { label: 'High contrast' },
		vision: { label: 'Color blindness mode' },
		links: { label: 'Highlight links and focus' }
	};

	/* -----------------------------------------------------------------------
	 * Color passes. Slant has no color tokens, so High contrast and Color
	 * blindness mode read each element's real colors and override them inline
	 * (with !important, to beat the theme's own !important rules). Every
	 * original inline value is kept, so turning a mode off restores the page
	 * exactly.
	 * --------------------------------------------------------------------- */
	var SKIP = '.cltv-a11y, #wpadminbar, script, style, noscript, img, video, iframe, canvas, picture, source';
	var BG_LAYERS = ':scope > .column-bg-overlay-wrap > .column-bg-overlay, :scope > .row-bg-wrap > .row-bg-overlay, :scope > .row-bg-wrap > .row-bg, :scope > .column-image-bg-wrap > .column-bg-overlay';
	var touched = new Map();

	function setStyle(el, prop, value) {
		var list = touched.get(el);

		if (!list) {
			list = [];
			touched.set(el, list);
		}

		if (!list.some(function (entry) { return entry[0] === prop; })) {
			list.push([prop, el.style.getPropertyValue(prop), el.style.getPropertyPriority(prop)]);
		}

		el.style.setProperty(prop, value, 'important');
	}

	function restoreStyles() {
		touched.forEach(function (list, el) {
			list.forEach(function (entry) {
				if (entry[1]) {
					el.style.setProperty(entry[0], entry[1], entry[2]);
				} else {
					el.style.removeProperty(entry[0]);
				}
			});
		});
		touched.clear();
	}

	function parseColor(value) {
		if (!value || value === 'transparent') {
			return null;
		}

		var m = value.match(/rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)(?:[,\s/]+([\d.]+%?))?/);

		if (!m) {
			return null;
		}

		var a = m[4] === undefined ? 1 : (m[4].slice(-1) === '%' ? parseFloat(m[4]) / 100 : parseFloat(m[4]));

		return { r: +m[1], g: +m[2], b: +m[3], a: a };
	}

	function toCss(c) {
		return c.a < 1
			? 'rgba(' + Math.round(c.r) + ', ' + Math.round(c.g) + ', ' + Math.round(c.b) + ', ' + c.a + ')'
			: 'rgb(' + Math.round(c.r) + ', ' + Math.round(c.g) + ', ' + Math.round(c.b) + ')';
	}

	function luminance(c) {
		var f = function (v) {
			v /= 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
		};

		return 0.2126 * f(c.r) + 0.7152 * f(c.g) + 0.0722 * f(c.b);
	}

	function toHsl(c) {
		var r = c.r / 255, g = c.g / 255, b = c.b / 255;
		var max = Math.max(r, g, b), min = Math.min(r, g, b);
		var l = (max + min) / 2, h = 0, s = 0, d = max - min;

		if (d) {
			s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
			h = max === r ? ((g - b) / d + (g < b ? 6 : 0)) : (max === g ? (b - r) / d + 2 : (r - g) / d + 4);
			h *= 60;
		}

		return { h: h, s: s, l: l };
	}

	function fromHsl(h, s, l) {
		var k = function (n) { return (n + h / 30) % 12; };
		var a = s * Math.min(l, 1 - l);
		var f = function (n) { return l - a * Math.max(-1, Math.min(k(n) - 3, Math.min(9 - k(n), 1))); };

		return { r: f(0) * 255, g: f(8) * 255, b: f(4) * 255, a: 1 };
	}

	// The color actually painted behind an element: its own and its ancestors'
	// backgrounds, including Salient's row and column color layers, with
	// translucent layers blended. null when a photo or gradient is behind it.
	function effectiveBackground(el) {
		var translucent = [];
		var base = null;

		for (var node = el; node && node.nodeType === 1 && !base; node = node.parentElement) {
			var candidates = [];
			var layers = node.querySelectorAll(BG_LAYERS);

			for (var i = layers.length - 1; i >= 0; i--) {
				var layerStyle = window.getComputedStyle(layers[i]);
				var layerColor = parseColor(layerStyle.backgroundColor);

				if (layerColor && layerColor.a > 0) {
					layerColor.a *= parseFloat(layerStyle.opacity);
					candidates.push(layerColor);
				} else if (layerStyle.backgroundImage !== 'none' && parseFloat(layerStyle.opacity) > 0.3) {
					return null;
				}
			}

			var style = window.getComputedStyle(node);
			var own = parseColor(style.backgroundColor);

			if (own && own.a > 0) {
				candidates.push(own);
			}

			for (var j = 0; j < candidates.length && !base; j++) {
				if (candidates[j].a >= 0.95) {
					base = candidates[j];
				} else {
					translucent.push(candidates[j]);
				}
			}

			if (!base && style.backgroundImage !== 'none') {
				return null;
			}
		}

		var result = base || { r: 255, g: 255, b: 255, a: 1 };

		for (var t = translucent.length - 1; t >= 0; t--) {
			var top = translucent[t];
			result = {
				r: top.r * top.a + result.r * (1 - top.a),
				g: top.g * top.a + result.g * (1 - top.a),
				b: top.b * top.a + result.b * (1 - top.a),
				a: 1
			};
		}

		return result;
	}

	function hasOwnText(el) {
		for (var n = el.firstChild; n; n = n.nextSibling) {
			if (n.nodeType === 3 && n.nodeValue.trim()) {
				return true;
			}
		}

		return false;
	}

	function elementsIn(root) {
		var list = [];

		if (root.nodeType === 1 && !root.closest(SKIP)) {
			list.push(root);
		}

		root.querySelectorAll('*').forEach(function (el) {
			if (!el.closest(SKIP)) {
				list.push(el);
			}
		});

		return list;
	}

	// Color blindness mode: every green becomes a blue with the same
	// luminance, so every contrast ratio stays exactly as it was.
	function isGreen(c) {
		if (!c || c.a === 0) {
			return false;
		}

		var hsl = toHsl(c);

		return hsl.h >= 70 && hsl.h <= 170 && hsl.s >= 0.2 && hsl.l >= 0.1 && hsl.l <= 0.92;
	}

	function blueFor(c) {
		var hsl = toHsl(c);
		var target = luminance(c);
		var lo = 0, hi = 1, best = null;

		for (var i = 0; i < 24; i++) {
			var mid = (lo + hi) / 2;
			best = fromHsl(212, Math.min(hsl.s, 0.75), mid);

			if (luminance(best) < target) {
				lo = mid;
			} else {
				hi = mid;
			}
		}

		best.a = c.a;
		return best;
	}

	function visionPass(elements) {
		elements.forEach(function (el) {
			var style = window.getComputedStyle(el);
			var isSvg = el instanceof SVGElement;

			['color', 'background-color'].forEach(function (prop) {
				var c = parseColor(style.getPropertyValue(prop));

				if (isGreen(c)) {
					setStyle(el, prop, toCss(blueFor(c)));
				}
			});

			if (parseFloat(style.borderTopWidth) || parseFloat(style.borderBottomWidth) || parseFloat(style.borderLeftWidth)) {
				['top', 'right', 'bottom', 'left'].forEach(function (side) {
					var prop = 'border-' + side + '-color';
					var c = parseColor(style.getPropertyValue(prop));

					if (isGreen(c)) {
						setStyle(el, prop, toCss(blueFor(c)));
					}
				});
			}

			if (isSvg) {
				['fill', 'stroke'].forEach(function (prop) {
					var c = parseColor(style.getPropertyValue(prop));

					if (isGreen(c)) {
						setStyle(el, prop, toCss(blueFor(c)));
					}
				});
			}

			el.querySelectorAll(BG_LAYERS).forEach(function (layer) {
				var c = parseColor(window.getComputedStyle(layer).backgroundColor);

				if (isGreen(c)) {
					setStyle(layer, 'background-color', toCss(blueFor(c)));
				}
			});
		});
	}

	// High contrast: pale greys become white, then text becomes black on light
	// backgrounds (dark plum for links) and white on dark ones. Text over photos
	// is left alone, since its background can't be known.
	function isPaleGrey(c) {
		if (!c || c.a < 0.95) {
			return false;
		}

		var spread = Math.max(c.r, c.g, c.b) - Math.min(c.r, c.g, c.b);

		return spread <= 24 && luminance(c) >= 0.7 && luminance(c) < 1;
	}

	// A mid-tone fill (coral buttons, teal banners) behind text is darkened,
	// keeping its hue, until white text on it reaches 4.5:1.
	function isMidTone(c) {
		if (!c || c.a < 0.95) {
			return false;
		}

		var lum = luminance(c);
		return lum > 0.175 && lum <= 0.45 && toHsl(c).s >= 0.2;
	}

	function darkened(c) {
		var hsl = toHsl(c);
		var next = c;

		for (var l = hsl.l; l > 0 && luminance(next) > 0.175; l -= 0.01) {
			next = fromHsl(hsl.h, hsl.s, l);
		}

		return next;
	}

	// Links in High Contrast: the panel's dark color (Settings > Look), a
	// color dark enough for 4.5:1 on white by the settings page's own check.
	function linkColor() {
		var value = window.getComputedStyle(document.documentElement).getPropertyValue('--cltv-a11y-dark').trim();

		return value || '#000000';
	}

	function contrastPass(elements) {
		elements.forEach(function (el) {
			var own = parseColor(window.getComputedStyle(el).backgroundColor);

			if (isPaleGrey(own)) {
				setStyle(el, 'background-color', '#ffffff');
			} else if (isMidTone(own) && el.textContent.trim()) {
				setStyle(el, 'background-color', toCss(darkened(own)));
			}

			el.querySelectorAll(BG_LAYERS).forEach(function (layer) {
				if (isPaleGrey(parseColor(window.getComputedStyle(layer).backgroundColor))) {
					setStyle(layer, 'background-color', '#ffffff');
				}
			});
		});

		elements.forEach(function (el) {
			if (!hasOwnText(el) && !(el.matches('a, button, label, input[type="submit"], input[type="button"]'))) {
				return;
			}

			var bg = effectiveBackground(el);

			if (!bg) {
				return;
			}

			if (luminance(bg) > 0.4) {
				setStyle(el, 'color', el.closest('a') ? linkColor() : '#000000');
			} else if (luminance(bg) < 0.25) {
				setStyle(el, 'color', '#ffffff');
			}
		});
	}

	var colorModes = function () {
		var data = document.documentElement.dataset;
		return { vision: data.a11yColorVision === 'red-green', contrast: data.a11yContrast === 'high' };
	};

	function colorPass(root) {
		var modes = colorModes();

		if (!modes.vision && !modes.contrast) {
			return;
		}

		var elements = elementsIn(root);

		// Vision first, so High contrast judges text against the new blues.
		if (modes.vision) {
			visionPass(elements);
		}

		if (modes.contrast) {
			contrastPass(elements);
		}
	}

	function refreshColors() {
		restoreStyles();
		colorPass(document.body);
	}

	// Content added later (quiz results, dialogs, WooCommerce fragments) gets
	// the same treatment.
	var pending = [];
	var pendingTimer = null;

	new MutationObserver(function (records) {
		var modes = colorModes();

		if (!modes.vision && !modes.contrast) {
			return;
		}

		records.forEach(function (record) {
			record.addedNodes.forEach(function (node) {
				if (node.nodeType === 1 && !node.closest(SKIP)) {
					pending.push(node);
				}
			});
		});

		if (pending.length && !pendingTimer) {
			pendingTimer = window.setTimeout(function () {
				var nodes = pending.filter(function (node) { return node.isConnected; });
				pending = [];
				pendingTimer = null;
				nodes.forEach(colorPass);
			}, 150);
		}
	}).observe(document.documentElement, { childList: true, subtree: true });

	/* -----------------------------------------------------------------------
	 * The panel
	 * --------------------------------------------------------------------- */
	function init() {
		var root = document.querySelector('[data-cltv-a11y]');

		if (!root) {
			refreshColors();
			rerunAfterTheme();
			return;
		}

		var panel = root.querySelector('.cltv-a11y__panel');
		var title = panel.querySelector('.cltv-a11y__title');
		var status = root.querySelector('[data-cltv-a11y-status]');
		var launcher = root.querySelector('[data-cltv-a11y-launcher]');
		var tip = root.querySelector('[data-cltv-a11y-tip]');
		var count = root.querySelector('[data-cltv-a11y-count]');
		var countText = root.querySelector('[data-cltv-a11y-count-text]');
		var controls = Array.prototype.slice.call(panel.querySelectorAll('[data-cltv-a11y-option]'));
		var announceTimer;

		// Every saved value is kept, including ones for settings switched off
		// in WordPress, so they come back if the setting is switched on again.
		var saved = Object.assign({}, options.saved);
		var choices = Object.assign({}, DEFAULTS);

		options.enabled.forEach(function (name) {
			if (DEFAULTS[name] !== undefined && saved[name] !== undefined) {
				choices[name] = String(saved[name]);
			}
		});

		var extrasOn = {};

		function settingsOn() {
			var on = options.enabled.filter(function (name) {
				return DEFAULTS[name] !== undefined && choices[name] !== DEFAULTS[name];
			}).length;

			return on + Object.keys(extrasOn).filter(function (name) { return extrasOn[name]; }).length;
		}

		function updateCount() {
			var on = settingsOn();
			count.hidden = on === 0;
			count.textContent = on ? String(on) : '';
			countText.textContent = on ? on + ' ' + (on === 1 ? 'setting' : 'settings') + ' on' : '';
		}

		function syncControls() {
			controls.forEach(function (control) {
				var name = control.dataset.cltvA11yOption;
				control.checked = control.type === 'radio' ? choices[name] === control.value : choices[name] === '1';
			});
		}

		function write() {
			try {
				if (Object.keys(saved).length) {
					window.localStorage.setItem(options.key, JSON.stringify(saved));
				} else {
					window.localStorage.removeItem(options.key);
				}
			} catch (e) {
				// Storage blocked: the choice still applies to this page.
			}
		}

		function save() {
			DISPLAY.forEach(function (name) {
				if (options.enabled.indexOf(name) === -1) {
					return;
				}

				if (choices[name] === DEFAULTS[name]) {
					delete saved[name];
				} else {
					saved[name] = choices[name];
				}
			});
			write();
		}

		// Cleared first so the same words are announced again.
		function announce(text) {
			window.clearTimeout(announceTimer);
			status.textContent = '';
			announceTimer = window.setTimeout(function () {
				status.textContent = text;
			}, 50);
		}

		function update(name) {
			options.apply(choices);
			save();
			updateCount();

			if (!name || name === 'contrast' || name === 'vision') {
				refreshColors();
			}
		}

		function setExpanded(expanded) {
			launcher.setAttribute('aria-expanded', expanded ? 'true' : 'false');
		}

		function hideTip() {
			tip.hidden = true;
		}

		function open() {
			panel.hidden = false;
			setExpanded(true);
			hideTip();
			title.focus();
		}

		function close(returnFocus) {
			panel.hidden = true;
			setExpanded(false);

			if (returnFocus !== false) {
				launcher.focus();
			}
		}

		panel.addEventListener('change', function (event) {
			var control = event.target.closest('[data-cltv-a11y-option]');

			if (!control) {
				return;
			}

			var name = control.dataset.cltvA11yOption;
			var meta = LABELS[name];
			choices[name] = control.type === 'radio' ? control.value : (control.checked ? '1' : '0');
			update(name);
			announce(meta.values ? meta.label + ': ' + meta.values[choices[name]] + '.' : meta.label + ' ' + (choices[name] === '1' ? 'on' : 'off') + '.');
		});

		panel.querySelector('[data-cltv-a11y-reset]').addEventListener('click', function () {
			choices = Object.assign({}, DEFAULTS);
			update();
			syncControls();
			root.dispatchEvent(new CustomEvent('cltv-a11y-reset'));
			announce('All accessibility options reset.');
		});

		panel.querySelector('[data-cltv-a11y-close]').addEventListener('click', function () {
			close();
		});

		launcher.hidden = false;
		launcher.addEventListener('click', function () {
			if (panel.hidden) {
				open();
			} else {
				close();
			}
		});

		document.addEventListener('keydown', function (event) {
			if (event.key !== 'Escape') {
				return;
			}

			if (!panel.hidden) {
				event.preventDefault();
				close();
			} else {
				hideTip();
			}
		});

		// A click outside closes the panel and leaves focus where the click put it.
		document.addEventListener('pointerdown', function (event) {
			if (panel.hidden || panel.contains(event.target) || launcher.contains(event.target)) {
				return;
			}

			close(false);
		});

		launcher.addEventListener('mouseenter', function () {
			if (panel.hidden) {
				tip.hidden = false;
			}
		});
		launcher.addEventListener('mouseleave', hideTip);
		launcher.addEventListener('focus', function () {
			if (panel.hidden && launcher.matches(':focus-visible')) {
				tip.hidden = false;
			}
		});
		launcher.addEventListener('blur', hideTip);

		// Other things fixed in the panel's corner: a theme's sticky bottom bar,
		// a Back to Top button (Salient's #to-top), Google's reCAPTCHA v3 badge
		// (added by Google's script after load), a chat widget. The launcher,
		// panel and player stack above whatever is there, so nothing is
		// covered. The reCAPTCHA badge must stay visible (Google's terms); it is
		// never hidden or moved.
		var left = root.getAttribute('data-position') === 'left';

		// The fixed or bottom-stuck element an element sits in, if any.
		function pinnedAncestor(el) {
			for (; el && el !== document.body && el !== document.documentElement; el = el.parentElement) {
				var position = window.getComputedStyle(el).position;

				if (position === 'fixed' || (position === 'sticky' && el.getBoundingClientRect().bottom >= window.innerHeight - 2)) {
					return el;
				}
			}

			return null;
		}

		function updateLift() {
			var lift = 0;
			var toTop = document.getElementById('to-top');
			var size = 56;
			var edge = 16;

			// Salient's Back to Top button slides in and out on scroll; keep room for it.
			if (toTop && !left) {
				lift = 52;
			}

			// Probe the launcher's own spot, its middle and its two inner corners.
			var x = left ? edge : window.innerWidth - edge - size;
			var y = window.innerHeight - edge - size;
			var points = [[x + size / 2, y + size / 2], [x + 4, y + 4], [x + size - 4, y + 4], [x + 4, y + size - 4], [x + size - 4, y + size - 4]];
			var seen = [];

			points.forEach(function (point) {
				document.elementsFromPoint(point[0], point[1]).forEach(function (el) {
					if (root.contains(el)) {
						return;
					}

					var pinned = pinnedAncestor(el);

					if (!pinned || seen.indexOf(pinned) > -1) {
						return;
					}

					seen.push(pinned);

					var rect = pinned.getBoundingClientRect();
					var style = window.getComputedStyle(pinned);

					// Skip full-screen layers (an open menu or modal covers everything).
					if (style.visibility === 'hidden' || style.opacity === '0' || rect.height > window.innerHeight * 0.5) {
						return;
					}

					// 12px is the gap above it.
					lift = Math.max(lift, Math.ceil(window.innerHeight - rect.top + 12 - edge));
				});
			});

			root.style.setProperty('--cltv-a11y-lift', lift + 'px');
		}

		var liftTimer;

		function updateLiftSoon() {
			window.clearTimeout(liftTimer);
			liftTimer = window.setTimeout(updateLift, 200);
		}

		updateLift();
		window.addEventListener('resize', updateLiftSoon);
		window.addEventListener('scroll', updateLiftSoon, { passive: true });
		window.addEventListener('load', updateLift);

		if (!document.querySelector('.grecaptcha-badge') && window.MutationObserver) {
			var badgeWatch = new MutationObserver(function () {
				if (document.querySelector('.grecaptcha-badge')) {
					badgeWatch.disconnect();
					// Google positions the badge just after inserting it.
					window.setTimeout(updateLift, 300);
				}
			});

			badgeWatch.observe(document.body, { childList: true, subtree: true });
			// Stop watching on pages that never get one.
			window.setTimeout(function () { badgeWatch.disconnect(); }, 15000);
		}

		// For read-aloud.js: shared storage, announcements and the count.
		options.root = root;
		options.announce = announce;
		options.closePanel = close;
		options.getExtra = function (name) {
			return saved[name];
		};
		options.setExtra = function (name, value, countsAsOn) {
			if (value === null || value === undefined) {
				delete saved[name];
			} else {
				saved[name] = value;
			}

			extrasOn[name] = !!countsAsOn;
			write();
			updateCount();
		};

		syncControls();
		updateCount();
		refreshColors();
		rerunAfterTheme();
	}

	// The child theme recolors some blocks once the page is idle (coral and
	// plum fixes, dark blog cards), so the color passes run again after it.
	function rerunAfterTheme() {
		var run = function () {
			var modes = colorModes();

			if (modes.vision || modes.contrast) {
				refreshColors();
			}
		};

		var later = function () {
			window.setTimeout(function () {
				if ('requestIdleCallback' in window) {
					window.requestIdleCallback(run, { timeout: 2000 });
				} else {
					run();
				}
			}, 1600);
		};

		if (document.readyState === 'complete') {
			later();
		} else {
			window.addEventListener('load', later);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
