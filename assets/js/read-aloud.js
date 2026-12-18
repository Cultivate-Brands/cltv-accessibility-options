/**
 * Read Aloud: reads the page, a clicked paragraph or selected text aloud with
 * the browser's built-in speech (the Web Speech API). Nothing is sent
 * anywhere; the voice is the visitor's own device voice for the page's
 * language. The section stays hidden in browsers without speech support.
 *
 * Text is spoken one sentence at a time: Chrome stops long utterances after
 * about 15 seconds, and short ones let the reader highlight and follow along.
 */
(function () {
	'use strict';

	var options = window.cltvAccessibilityOptions;
	var synth = window.speechSynthesis;

	if (!options || !synth || typeof window.SpeechSynthesisUtterance !== 'function') {
		return;
	}

	var BLOCKS = 'h1, h2, h3, h4, h5, h6, p, li, blockquote, figcaption, td, th, dt, dd, .wpProQuiz_question_text, .ld-item-title';
	var SKIP = '.cltv-a11y, #wpadminbar, nav, [aria-hidden="true"], script, style, noscript, .screen-reader-text, [hidden], header#top, #header-outer, #slide-out-widget-area, .ld-focus-sidebar';
	var INTERACTIVE = 'a, button, input, select, textarea, label, summary, [role="button"], [role="link"], [contenteditable=""], [contenteditable="true"], .cltv-a11y';
	var RATES = ['0.8', '1', '1.25'];

	function init() {
		var root = options.root;
		var section = root && root.querySelector('[data-cltv-a11y-read]');

		if (!section) {
			return;
		}

		section.hidden = false;

		var playButton = section.querySelector('[data-cltv-a11y-read-play]');
		var stopButton = section.querySelector('[data-cltv-a11y-read-stop]');
		var rateInputs = Array.prototype.slice.call(section.querySelectorAll('[data-cltv-a11y-rate]'));
		var clickSwitch = section.querySelector('[data-cltv-a11y-clickread]');
		var player = root.querySelector('[data-cltv-a11y-player]');
		var playerStatus = root.querySelector('[data-cltv-a11y-player-status]');
		var playerPause = root.querySelector('[data-cltv-a11y-player-pause]');
		var playerStop = root.querySelector('[data-cltv-a11y-player-stop]');
		var lang = document.documentElement.lang || 'en-US';

		var queue = [];
		var index = 0;
		var session = 0;
		var state = 'idle'; // idle | playing | paused
		var current = null;
		var rate = RATES.indexOf(String(options.getExtra('rate'))) > -1 ? String(options.getExtra('rate')) : '1';
		var clickRead = options.getExtra('clickread') === '1';
		var voice = null;

		/* ----- voice ----- */
		function pickVoice() {
			var voices = synth.getVoices();
			var base = lang.toLowerCase().split('-')[0];
			var exact = voices.filter(function (v) { return v.lang && v.lang.toLowerCase().replace('_', '-') === lang.toLowerCase(); });
			var near = voices.filter(function (v) { return v.lang && v.lang.toLowerCase().indexOf(base) === 0; });
			var pool = exact.length ? exact : near;
			voice = pool.filter(function (v) { return v.default; })[0] || pool.filter(function (v) { return v.localService; })[0] || pool[0] || null;
		}

		pickVoice();
		if (typeof synth.addEventListener === 'function') {
			synth.addEventListener('voiceschanged', pickVoice);
		}

		/* ----- finding text ----- */
		function isVisible(el) {
			if (!el.getClientRects().length) {
				return false;
			}

			var style = window.getComputedStyle(el);
			return style.visibility !== 'hidden' && style.display !== 'none' && parseFloat(style.opacity) > 0;
		}

		function textOf(el) {
			var clone = el.cloneNode(true);
			clone.querySelectorAll('script, style, noscript, .screen-reader-text, [aria-hidden="true"], .cltv-a11y').forEach(function (n) { n.remove(); });
			return (clone.textContent || '').replace(/\s+/g, ' ').trim();
		}

		function contentRoot() {
			// Settings > Fitting the theme > Content to read aloud, in order.
			var candidates = options.read && options.read.length ? options.read : ['main'];

			for (var i = 0; i < candidates.length; i++) {
				var el;

				try {
					el = document.querySelector(candidates[i]);
				} catch (e) {
					continue; // A selector the browser can't parse.
				}

				if (el && isVisible(el) && textOf(el)) {
					return el;
				}
			}

			return document.body;
		}

		// The nearest element that starts its own line: the block a piece of
		// text belongs to. Inline elements (links, bold, spans) are part of it.
		var displays = new Map();

		function blockOf(el, stopAt) {
			while (el && el !== stopAt && el !== document.body) {
				var display = displays.get(el);

				if (display === undefined) {
					display = window.getComputedStyle(el).display;
					displays.set(el, display);
				}

				if (display.indexOf('inline') !== 0 && display !== 'contents') {
					return el;
				}

				el = el.parentElement;
			}

			return el;
		}

		// Every visible piece of text in reading order, grouped by the block it
		// sits in. Text in a block's nested blocks is read with those blocks, so
		// nothing is read twice. Works for WPBakery and LearnDash content that
		// is plain text in divs as well as paragraphs and headings.
		function entriesIn(container) {
			var entries = [];
			var last = null;
			var walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT, {
				acceptNode: function (node) {
					var parent = node.parentElement;

					if (!node.nodeValue.trim() || !parent || parent.closest(SKIP) || parent.closest('button, select, option, textarea')) {
						return NodeFilter.FILTER_REJECT;
					}

					return NodeFilter.FILTER_ACCEPT;
				}
			});
			var node;

			while ((node = walker.nextNode())) {
				if (!isVisible(node.parentElement)) {
					continue;
				}

				var block = blockOf(node.parentElement, container);

				if (last && last.el === block) {
					last.text += node.nodeValue;
				} else {
					last = { el: block, text: node.nodeValue };
					entries.push(last);
				}
			}

			return entries;
		}

		function sentences(text) {
			var parts = text.match(/[^.!?…]+[.!?…]+["'”’)\]]*|[^.!?…]+$/g) || [text];
			var out = [];

			parts.forEach(function (part) {
				part = part.trim();

				while (part.length > 220) {
					var cut = part.lastIndexOf(', ', 220);
					cut = cut > 80 ? cut + 1 : part.lastIndexOf(' ', 220);
					cut = cut > 0 ? cut : 220;
					out.push(part.slice(0, cut).trim());
					part = part.slice(cut).trim();
				}

				if (part) {
					out.push(part);
				}
			});

			return out;
		}

		function queueFor(entries) {
			var items = [];

			entries.forEach(function (entry) {
				var text = entry.text.replace(/\s+/g, ' ').trim();

				if (text) {
					sentences(text).forEach(function (sentence) {
						items.push({ el: entry.el, text: sentence });
					});
				}
			});

			return items;
		}

		function pageQueue() {
			var container = contentRoot();
			var entries = entriesIn(container);

			// The page title often sits in the header area, outside the content.
			var heading = Array.prototype.filter.call(document.querySelectorAll('h1'), function (h) {
				return !h.closest(SKIP) && isVisible(h) && textOf(h);
			})[0];

			if (heading && !container.contains(heading)) {
				entries.unshift({ el: heading, text: textOf(heading) });
			}

			return queueFor(entries);
		}

		/* ----- highlighting ----- */
		function mark(el) {
			if (current === el) {
				return;
			}

			unmark();
			current = el;

			if (!el) {
				return;
			}

			el.classList.add('cltv-a11y-reading');

			var rect = el.getBoundingClientRect();

			if (rect.top < 80 || rect.bottom > window.innerHeight - 100) {
				var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
				el.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' });
			}
		}

		function unmark() {
			if (current) {
				current.classList.remove('cltv-a11y-reading');
			}

			current = null;
		}

		/* ----- the controls' state ----- */
		function render() {
			var active = state !== 'idle';

			playButton.textContent = state === 'playing' ? 'Pause' : (state === 'paused' ? 'Resume' : 'Read This Page');
			// Stop shows only while there is something to stop.
			stopButton.hidden = !active;
			player.hidden = !active;
			playerStatus.textContent = state === 'paused' ? 'Paused' : 'Reading';
			playerPause.textContent = state === 'paused' ? 'Resume' : 'Pause';
		}

		/* ----- speaking ----- */
		function speakNext(token) {
			if (token !== session || state === 'idle') {
				return;
			}

			if (index >= queue.length) {
				stop();
				return;
			}

			var item = queue[index];
			var utterance = new window.SpeechSynthesisUtterance(item.text);

			utterance.lang = lang;
			utterance.rate = parseFloat(rate);

			if (voice) {
				utterance.voice = voice;
			}

			utterance.onend = function () {
				if (token === session) {
					index += 1;
					speakNext(token);
				}
			};

			utterance.onerror = function (event) {
				if (token !== session || event.error === 'interrupted' || event.error === 'canceled') {
					return;
				}

				index += 1;
				speakNext(token);
			};

			mark(item.el);
			synth.speak(utterance);
		}

		function start(items) {
			if (!items.length) {
				options.announce('There is no text to read here.');
				return;
			}

			session += 1;
			synth.cancel();
			queue = items;
			index = 0;
			state = 'playing';
			render();
			speakNext(session);
		}

		function pause() {
			if (state !== 'playing') {
				return;
			}

			synth.pause();
			state = 'paused';
			render();
		}

		function resume() {
			if (state !== 'paused') {
				return;
			}

			state = 'playing';
			render();

			// Some browsers lose a long-paused utterance; if nothing is pending,
			// start again from the sentence that was playing.
			if (synth.paused && synth.speaking) {
				synth.resume();
			} else {
				session += 1;
				synth.cancel();
				speakNext(session);
			}
		}

		function stop() {
			// Don't strand keyboard focus on the player as it hides.
			var focusInPlayer = player.contains(document.activeElement);

			session += 1;
			synth.cancel();
			queue = [];
			index = 0;
			state = 'idle';
			unmark();
			render();

			if (focusInPlayer) {
				var launcher = root.querySelector('[data-cltv-a11y-launcher]');
				if (launcher) {
					launcher.focus();
				}
			}
		}

		function togglePause() {
			if (state === 'playing') {
				pause();
			} else if (state === 'paused') {
				resume();
			}
		}

		playButton.addEventListener('click', function () {
			if (state === 'idle') {
				start(pageQueue());

				if (state !== 'idle') {
					// Close the panel so the page can be followed, and put focus
					// on the player so the keyboard can still pause and stop.
					options.closePanel(false);
					playerPause.focus();
				}
			} else {
				togglePause();
			}
		});

		stopButton.addEventListener('click', stop);
		playerPause.addEventListener('click', togglePause);
		playerStop.addEventListener('click', stop);

		/* ----- speed ----- */
		function syncRate() {
			rateInputs.forEach(function (input) {
				input.checked = input.value === rate;
			});
		}

		rateInputs.forEach(function (input) {
			input.addEventListener('change', function () {
				rate = input.value;
				options.setExtra('rate', rate === '1' ? null : rate, false);
				options.announce('Reading speed: ' + input.parentNode.textContent.trim() + '.');
			});
		});

		/* ----- click to read ----- */
		function setClickRead(on, quiet) {
			clickRead = on;
			clickSwitch.checked = on;
			document.documentElement.classList.toggle('cltv-a11y-clickread', on);
			options.setExtra('clickread', on ? '1' : null, on);

			if (!quiet) {
				options.announce('Click to read ' + (on ? 'on.' : 'off.'));
			}
		}

		clickSwitch.addEventListener('change', function () {
			setClickRead(clickSwitch.checked);
		});

		document.addEventListener('mouseup', function (event) {
			if (!clickRead || event.button !== 0 || event.target.closest('.cltv-a11y')) {
				return;
			}

			var selection = window.getSelection ? String(window.getSelection()).replace(/\s+/g, ' ').trim() : '';

			if (selection.length > 2) {
				start(sentences(selection).map(function (text) { return { el: null, text: text }; }));
				return;
			}

			if (event.target.closest(INTERACTIVE)) {
				return;
			}

			// Only text that was actually clicked: a paragraph-like block, or a
			// block holding text of its own. Clicking empty space in a column
			// reads nothing rather than the whole column.
			var block = event.target.closest(BLOCKS) || blockOf(event.target, document.body);
			var ownText = block && Array.prototype.some.call(block.childNodes, function (n) {
				return n.nodeType === 3 && n.nodeValue.trim();
			});

			if (block && block !== document.body && !block.closest(SKIP) && (block.matches(BLOCKS) || ownText)) {
				start(queueFor([{ el: block, text: textOf(block) }]));
			}
		});

		/* ----- reset and leaving ----- */
		root.addEventListener('cltv-a11y-reset', function () {
			stop();
			rate = '1';
			options.setExtra('rate', null, false);
			syncRate();
			setClickRead(false, true);
		});

		window.addEventListener('pagehide', function () {
			synth.cancel();
		});

		// A leftover utterance from a previous page in some browsers.
		synth.cancel();
		syncRate();
		setClickRead(clickRead, true);
		render();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
