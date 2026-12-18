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

	// The same safety net as cltv_a11y_options_font() in PHP: a list that
	// doesn't end in a generic family gets the device font after it.
	var DEVICE_FONT = 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';
	var GENERIC = ['sans-serif', 'serif', 'monospace', 'cursive', 'fantasy', 'system-ui', 'ui-sans-serif', 'ui-serif', 'ui-monospace', 'ui-rounded', 'math'];

	function families(list) {
		return String(list || '').split(',').map(function (f) {
			return f.trim().replace(/^['"]|['"]$/g, '').trim();
		}).filter(Boolean);
	}

	function fontStack(list) {
		var names = families(list);

		if (!names.length) {
			return DEVICE_FONT;
		}

		return GENERIC.indexOf(names[names.length - 1].toLowerCase()) > -1 ? list.trim() : list.trim().replace(/,\s*$/, '') + ', ' + DEVICE_FONT;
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
			preview.style.setProperty('--cltv-a11y-font', fontStack(fontInput.value));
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

	/* -----------------------------------------------------------------------
	 * Panel font. The site's fonts aren't loaded on admin screens, so the
	 * homepage is opened in a hidden frame (same site) and read: the font
	 * faces it declares, which ones its text uses, and the @font-face rules or
	 * font stylesheets that load them, so the preview can use the real font.
	 * Typed fonts are checked against that list and the fonts installed on
	 * this computer.
	 * --------------------------------------------------------------------- */
	var fontField = form.querySelector('[data-cltv-a11y-font-field]');
	var fontPicker = form.querySelector('[data-cltv-a11y-font-picker]');
	var fontChoice = form.querySelector('[data-cltv-a11y-font-choice]');
	var fontStatus = form.querySelector('[data-cltv-a11y-font-status]');
	var fontOther = form.querySelector('[data-cltv-a11y-font-other]');
	var fontCheck = form.querySelector('[data-cltv-a11y-font-check]');
	var siteFonts = null; // { lowercased family: { name, roles, generic, rules, links } }, null until read.
	var fontsRead = false;
	var loadedFaces = {};

	// Icon fonts and the plugin's own font aren't text fonts.
	var NOT_TEXT = /icon|awesome|dashicons|fontello|linecons|linea-|icomoon|ionicons|material symbols|material icons|eicons|genericons|socicon|steadysets|iconsmind|entypo|glyph|^star$|^woocommerce$|^nectar|atkinson hyperlegible/i;

	function quote(name) {
		return /^[a-z-]+$/i.test(name) && GENERIC.indexOf(name.toLowerCase()) === -1 ? name : "'" + name.replace(/'/g, '') + "'";
	}

	function absolutize(cssText, base) {
		return cssText.replace(/url\(\s*(['"]?)([^'")]+)\1\s*\)/g, function (match, q, url) {
			try {
				return 'url("' + new URL(url, base).href + '")';
			} catch (e) {
				return match;
			}
		});
	}

	function readFonts(doc) {
		var found = {};

		function add(name) {
			name = String(name || '').trim().replace(/^['"]|['"]$/g, '');

			if (!name || NOT_TEXT.test(name) || GENERIC.indexOf(name.toLowerCase()) > -1 || /^-apple-system$|^blinkmacsystemfont$/i.test(name)) {
				return null;
			}

			var key = name.toLowerCase();

			if (!found[key]) {
				found[key] = { name: name, roles: [], generic: 'sans-serif', rules: [], links: [], declared: false };
			}

			return found[key];
		}

		// Faces the page declares (CSS @font-face, Google Fonts, Adobe Fonts, JS).
		if (doc.fonts && doc.fonts.forEach) {
			doc.fonts.forEach(function (face) {
				var entry = add(face.family);

				if (entry) {
					entry.declared = true;
				}
			});
		}

		// Where those faces come from, so the preview can load them too.
		Array.prototype.forEach.call(doc.styleSheets, function (sheet) {
			var rules = null;

			try {
				rules = sheet.cssRules;
			} catch (e) {
				rules = null; // Another domain: keep the link if it's a font service.
			}

			if (!rules) {
				if (sheet.href && /fonts\.googleapis\.com|use\.typekit\.net|fonts\.bunny\.net|p\.typekit\.net/.test(sheet.href)) {
					Object.keys(found).forEach(function (key) {
						if (found[key].links.indexOf(sheet.href) === -1) {
							found[key].links.push(sheet.href);
						}
					});
				}
				return;
			}

			var base = sheet.href || doc.baseURI;

			(function walk(list) {
				Array.prototype.forEach.call(list, function (rule) {
					if (rule.type === 5) { // CSSFontFaceRule
						var entry = found[String(rule.style.getPropertyValue('font-family')).trim().replace(/^['"]|['"]$/g, '').toLowerCase()];

						if (entry) {
							entry.rules.push(absolutize(rule.cssText, base));
						}
					} else if (rule.cssRules) {
						walk(rule.cssRules);
					}
				});
			})(rules);
		});

		// Which text uses which font: the first family that the page declares,
		// plus the generic family at the end of that element's list.
		var roles = [
			['Body text', 'body, main p, article p, .main-content p, p'],
			['Headings', 'h1, h2, h3'],
			['Buttons and menus', 'nav a, button, .button, .nectar-button']
		];

		roles.forEach(function (role) {
			var el = doc.querySelector(role[1].split(', ').map(function (s) {
				return s;
			}).join(', '));
			var all = doc.querySelectorAll(role[1]);

			for (var i = 0; i < all.length && i < 40; i++) {
				if (!all[i].closest('.cltv-a11y, #wpadminbar') && (all[i].textContent || '').trim()) {
					el = all[i];
					break;
				}
			}

			if (!el) {
				return;
			}

			var list = families(doc.defaultView.getComputedStyle(el).fontFamily);
			var generic = list.length && GENERIC.indexOf(list[list.length - 1].toLowerCase()) > -1 ? list[list.length - 1].toLowerCase() : 'sans-serif';

			for (var j = 0; j < list.length; j++) {
				var entry = found[list[j].toLowerCase()];

				if (entry) {
					if (entry.roles.indexOf(role[0]) === -1) {
						entry.roles.push(role[0]);
					}
					entry.generic = generic;
					break;
				}
			}
		});

		Object.keys(found).forEach(function (key) {
			if (!found[key].declared && !found[key].rules.length) {
				delete found[key];
			} else if (!found[key].roles.length) {
				found[key].generic = guessGeneric(found[key].name);
			}
		});

		return found;
	}

	// A backup family for a font no text on the homepage uses, from its name.
	function guessGeneric(name) {
		if (/mono|code|courier|consol/i.test(name)) {
			return 'monospace';
		}

		if (/sans/i.test(name)) {
			return 'sans-serif';
		}

		if (/serif|stix|besley|georgia|garamond|times|playfair|merriweather|lora|baskerville|caslon|bodoni|didot|crimson|spectral|literata|fraunces|cormorant|domine|bitter|vollkorn|newsreader/i.test(name)) {
			return 'serif';
		}

		return 'sans-serif';
	}

	// Loads a site font into this screen for the preview.
	function useFace(entry) {
		if (!entry || loadedFaces[entry.name.toLowerCase()]) {
			return;
		}

		loadedFaces[entry.name.toLowerCase()] = true;

		if (entry.rules.length) {
			var style = document.createElement('style');
			style.setAttribute('data-cltv-a11y-face', entry.name);
			style.textContent = entry.rules.join('\n');
			document.head.appendChild(style);
		}

		entry.links.forEach(function (href) {
			if (!document.querySelector('link[data-cltv-a11y-face][href="' + href.replace(/"/g, '') + '"]')) {
				var link = document.createElement('link');
				link.rel = 'stylesheet';
				link.href = href;
				link.setAttribute('data-cltv-a11y-face', entry.name);
				document.head.appendChild(link);
			}
		});
	}

	// Whether a font is installed on this computer: text set in it measures
	// differently from the generic fallbacks.
	var measure = document.createElement('canvas').getContext('2d');

	function installed(name) {
		if (!measure) {
			return false;
		}

		var sample = 'mmmmmmmmmmlli10WQ@#';

		return ['monospace', 'serif', 'sans-serif'].some(function (fallback) {
			measure.font = '72px ' + fallback;
			var base = measure.measureText(sample).width;
			measure.font = '72px ' + quote(name) + ', ' + fallback;
			return measure.measureText(sample).width !== base;
		});
	}

	function checkTyped() {
		if (!fontCheck) {
			return;
		}

		var names = families(fontInput.value).filter(function (n) {
			return GENERIC.indexOf(n.toLowerCase()) === -1;
		});

		fontCheck.className = 'cltv-a11y-font-check';

		if (!names.length) {
			fontCheck.textContent = '';
			return;
		}

		var all = families(fontInput.value);
		var last = all.length ? all[all.length - 1].toLowerCase() : '';
		var fallback = GENERIC.indexOf(last) > -1 && last !== 'system-ui' ? 'a ' + last.replace('ui-', '') + ' font' : 'the device font';
		var first = names[0];
		var onSite = function (name) {
			return !!(siteFonts && siteFonts[name.toLowerCase()]);
		};

		// What visitors without the first font get: the next one the site
		// loads, else the list's generic family, else the device font.
		var next = names.slice(1).filter(onSite)[0];
		var instead = next ? next : fallback;

		if (onSite(first)) {
			fontCheck.textContent = first + ' is loaded by the site.';
			fontCheck.classList.add('is-good');
		} else if (installed(first)) {
			fontCheck.textContent = (siteFonts ? first + ' isn\'t loaded by the site. It\'s installed on this computer, but' : first + ' is installed on this computer, but the site\'s fonts couldn\'t be checked. Unless the site loads it,') + ' visitors whose devices don\'t have it will see ' + instead + '.';
			fontCheck.classList.add('is-warn');
		} else {
			fontCheck.textContent = first + (siteFonts ? ' isn\'t loaded by the site or installed on this computer' : ' isn\'t installed on this computer, and the site\'s fonts couldn\'t be checked') + '. Check the spelling. Visitors will see ' + instead + '.';
			fontCheck.classList.add('is-bad');
		}
	}

	function pickFromList() {
		var value = fontChoice.value;

		if (value === '__other') {
			fontOther.hidden = false;
			fontInput.focus();
		} else {
			fontOther.hidden = true;
			fontInput.value = value;
			var first = families(value)[0];
			useFace(first && siteFonts && siteFonts[first.toLowerCase()]);
		}

		checkTyped();
	}

	function fillPicker() {
		var keys = Object.keys(siteFonts || {});

		// Used fonts first (body text first), then fonts loaded but unused.
		keys.sort(function (a, b) {
			var ra = siteFonts[a].roles.length ? (siteFonts[a].roles[0] === 'Body text' ? 0 : 1) : 2;
			var rb = siteFonts[b].roles.length ? (siteFonts[b].roles[0] === 'Body text' ? 0 : 1) : 2;
			return ra - rb || a.localeCompare(b);
		});

		var other = fontChoice.querySelector('option[value="__other"]');

		keys.forEach(function (key) {
			var entry = siteFonts[key];
			var option = document.createElement('option');
			option.value = quote(entry.name) + ', ' + entry.generic;
			option.textContent = entry.name + ' · ' + (entry.roles.length ? entry.roles.join(', ') : 'Loaded, not used on the homepage');
			fontChoice.insertBefore(option, other);
		});

		// Select what's saved.
		var saved = fontInput.value.trim();
		var first = families(saved)[0];
		var match = null;

		if (!saved) {
			fontChoice.value = '';
		} else {
			Array.prototype.forEach.call(fontChoice.options, function (option) {
				if (!match && option.value && option.value !== '__other' && families(option.value)[0].toLowerCase() === String(first).toLowerCase()) {
					match = option;
				}
			});

			// A saved list that starts with a site font shows as that font;
			// the saved list itself is kept until another choice is made.
			if (match) {
				fontChoice.value = match.value;
			} else {
				fontChoice.value = '__other';
			}
		}

		fontOther.hidden = fontChoice.value !== '__other';

		if (first && siteFonts[first.toLowerCase()]) {
			useFace(siteFonts[first.toLowerCase()]);
		}
	}

	function finishFonts(found, failed) {
		if (fontsRead) {
			return;
		}

		fontsRead = true;
		siteFonts = failed ? null : found;

		if (failed) {
			fontStatus.textContent = 'Couldn\'t read the site\'s fonts. Choose Other to type one.';
		} else {
			var count = Object.keys(found).length;
			fontStatus.textContent = count ? 'Fonts the homepage loads: ' + count + '.' : 'The homepage doesn\'t load any fonts of its own. Choose Device font, or Other to type one.';
			fillPicker();
		}

		checkTyped();
		update();
	}

	if (fontField && fontPicker && fontChoice && fontInput) {
		// The picker replaces the typed field; Other brings the field back.
		fontPicker.hidden = false;
		form.querySelector('[data-cltv-a11y-font-other-label]').textContent = 'Font list (Other)';
		fontOther.hidden = !fontInput.value.trim();
		fontChoice.value = fontInput.value.trim() ? '__other' : '';

		fontChoice.addEventListener('change', pickFromList);

		var typedTimer;
		fontInput.addEventListener('input', function () {
			window.clearTimeout(typedTimer);
			typedTimer = window.setTimeout(checkTyped, 300);
		});

		var frame = document.createElement('iframe');
		var url = new URL(fontField.getAttribute('data-home'), window.location.href);
		url.searchParams.set('cltv_a11y_font_scan', '1');
		frame.src = url.href;
		frame.setAttribute('aria-hidden', 'true');
		frame.setAttribute('tabindex', '-1');
		frame.title = 'Reading the site\'s fonts';
		frame.className = 'cltv-a11y-font-frame';

		var giveUp = window.setTimeout(function () {
			finishFonts(null, true);
			frame.remove();
		}, 20000);

		frame.addEventListener('load', function () {
			var doc;

			try {
				doc = frame.contentDocument;
			} catch (e) {
				doc = null;
			}

			if (!doc || !doc.body || doc.location.href === 'about:blank') {
				window.clearTimeout(giveUp);
				finishFonts(null, true);
				frame.remove();
				return;
			}

			var ready = doc.fonts && doc.fonts.ready ? doc.fonts.ready : Promise.resolve();

			// Fonts loaded by scripts can arrive a moment after load.
			Promise.race([
				ready.then(function () {
					return new Promise(function (resolve) {
						window.setTimeout(resolve, 600);
					});
				}),
				new Promise(function (resolve) {
					window.setTimeout(resolve, 8000);
				})
			]).then(function () {
				var found = null;

				try {
					found = readFonts(doc);
				} catch (e) {
					found = null;
				}

				window.clearTimeout(giveUp);
				finishFonts(found || {}, !found);
				frame.remove();
			});
		});

		document.body.appendChild(frame);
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
