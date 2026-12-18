<?php
/**
 * Front end, when the panel is on for the current visitor: the @font-face
 * rules and the first-paint script in <head>, the stylesheets and scripts,
 * and the launcher and panel in the footer.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLTV_A11Y_OPTIONS_STORAGE_KEY = 'cltv-accessibility-options';

/**
 * Earlier storage names, read once and moved to the current one so visitors
 * keep their choices: 1.1.x saved under 'slant-accessibility-options'.
 */
const CLTV_A11Y_OPTIONS_LEGACY_KEYS = array( 'slant-accessibility-options' );
const CLTV_A11Y_OPTIONS_PANEL_ID    = 'cltv-a11y-panel';

/**
 * Atkinson Hyperlegible, self-hosted. Browsers only download a face once
 * something uses it, so it costs nothing until a visitor turns the font on.
 */
function cltv_a11y_options_print_font_faces() {
	$base   = CLTV_A11Y_OPTIONS_URL . 'assets/fonts/atkinson-hyperlegible/atkinson-hyperlegible-';
	$faces  = array(
		array( 'regular', 'normal', 400 ),
		array( 'bold', 'normal', 700 ),
		array( 'italic', 'italic', 400 ),
	);
	$ranges = array(
		'latin'     => 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD',
		'latin-ext' => 'U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C4, U+2113, U+2C60-2C7F, U+A720-A7FF',
	);

	echo "<style id=\"cltv-a11y-font\">\n";
	foreach ( $faces as list( $file, $style, $weight ) ) {
		foreach ( $ranges as $subset => $range ) {
			printf(
				"@font-face{font-family:\"Atkinson Hyperlegible\";font-style:%s;font-weight:%d;font-display:swap;src:url(\"%s\") format(\"woff2\");unicode-range:%s}\n",
				esc_attr( $style ),
				(int) $weight,
				esc_url( $base . $file . '-' . $subset . '.woff2' ),
				esc_attr( $range )
			);
		}
	}
	echo "</style>\n";
}

/**
 * Reads the visitor's saved choices and sets the matching attributes on
 * <html> before the page paints. Saved values for settings switched off in
 * WordPress are ignored here but kept in storage. Every storage call is
 * wrapped so a blocked storage API leaves the defaults.
 */
function cltv_a11y_options_print_head() {
	if ( ! cltv_a11y_options_enabled() ) {
		return;
	}

	if ( cltv_a11y_options_setting_enabled( 'font' ) ) {
		cltv_a11y_options_print_font_faces();
	}
	?>
<script id="cltv-a11y-head">
(function () {
	var enabled = <?php echo wp_json_encode( cltv_a11y_options_settings() ); ?>;
	var key = <?php echo wp_json_encode( CLTV_A11Y_OPTIONS_STORAGE_KEY ); ?>;
	var legacyKeys = <?php echo wp_json_encode( CLTV_A11Y_OPTIONS_LEGACY_KEYS ); ?>;
	var attributes = {
		size: ['a11yTextSize', function (v) { return v === '125' || v === '150' ? v : null; }],
		spacing: ['a11yTextSpacing', function (v) { return v === '1' ? 'wide' : null; }],
		font: ['a11yFont', function (v) { return v === '1' ? 'readable' : null; }],
		contrast: ['a11yContrast', function (v) { return v === '1' ? 'high' : null; }],
		vision: ['a11yColorVision', function (v) { return v === '1' ? 'red-green' : null; }],
		links: ['a11yHighlightLinks', function (v) { return v === '1' ? 'on' : null; }]
	};
	var saved = {};

	try {
		if (window.localStorage.getItem(key) === null) {
			legacyKeys.some(function (legacy) {
				var value = window.localStorage.getItem(legacy);

				if (value !== null) {
					window.localStorage.setItem(key, value);
					window.localStorage.removeItem(legacy);
					return true;
				}

				return false;
			});
		}

		saved = JSON.parse(window.localStorage.getItem(key)) || {};
	} catch (e) {}

	if (typeof saved !== 'object' || Array.isArray(saved)) {
		saved = {};
	}

	/*
	 * Text Size breakpoints. The content is zoomed, but the theme picks its
	 * desktop, tablet or phone layout from the real window width. Browser zoom
	 * narrows the window the page sees; a page can't do that, so instead every
	 * width breakpoint in the site's stylesheets is multiplied by the zoom
	 * (Largest: "below 1000px" becomes "below 1500px"). The header follows too,
	 * so it switches to the mobile menu sooner. Each rule's original condition
	 * is kept and put back at Default. The panel's own stylesheet is skipped
	 * (it isn't zoomed), and so are stylesheets from other domains (the
	 * browser won't let a page read them).
	 */
	var factors = { '125': 1.25, '150': 1.5 };
	var originals = new WeakMap();
	var sheetFactors = new WeakMap();

	function scaledCondition(text, factor) {
		return text.replace(/\(([^()]*width[^()]*)\)/gi, function (match, feature) {
			return '(' + feature.replace(/(\d*\.?\d+)(px|em|rem)\b/gi, function (m, number, unit) {
				return String(Math.round(parseFloat(number) * factor * 100) / 100) + unit;
			}) + ')';
		});
	}

	/*
	 * Window units (vw, vh) are the other half: zoom multiplies them too, so
	 * Salient's full-width rows (width: 100vw) come out 1.5 times the window.
	 * While the text is enlarged, each declaration that uses them is rewritten
	 * to read --cltv-a11y-vw / --cltv-a11y-vh, which accessibility-modes.css
	 * sets to 1vw / 1vh divided by the zoom inside #ajax-content-wrap only. The
	 * header keeps the plain unit (the variables' fallback).
	 */
	var unitPattern = /(-?\d*\.?\d+)(vw|vh)\b/g;
	var unitOriginals = new WeakMap();

	function scaleUnits(rule, factor) {
		var style = rule.style;
		var saved = unitOriginals.get(rule);

		if (!saved) {
			if (factor === 1 || style.cssText.indexOf('v') === -1 || !/\d(vw|vh)\b/.test(style.cssText)) {
				return;
			}

			saved = [];

			for (var i = 0; i < style.length; i++) {
				var value = style.getPropertyValue(style[i]);

				if (/\d(vw|vh)\b/.test(value)) {
					saved.push([style[i], value, style.getPropertyPriority(style[i])]);
				}
			}

			unitOriginals.set(rule, saved);
		}

		saved.forEach(function (entry) {
			var value = factor === 1 ? entry[1] : entry[1].replace(unitPattern, function (m, number, unit) {
				return 'calc(' + number + ' * var(--cltv-a11y-' + unit + ', 1' + unit + '))';
			});

			if (style.getPropertyValue(entry[0]) !== value) {
				style.setProperty(entry[0], value, entry[2]);
			}
		});
	}

	function scaleRules(rules, factor) {
		for (var i = 0; i < rules.length; i++) {
			var rule = rules[i];

			if (rule.selectorText && rule.style) {
				scaleUnits(rule, factor);
			}

			if (rule.media && rule.cssRules) {
				if (!originals.has(rule)) {
					originals.set(rule, rule.media.mediaText);
				}

				var original = originals.get(rule);
				var target = factor === 1 ? original : scaledCondition(original, factor);

				if (rule.media.mediaText !== target) {
					rule.media.mediaText = target;
				}
			}

			if (rule.styleSheet) {
				scaleSheet(rule.styleSheet, factor);
			} else if (rule.cssRules) {
				scaleRules(rule.cssRules, factor);
			}
		}
	}

	function scaleSheet(sheet, factor) {
		var owner = sheet.ownerNode;
		var href = sheet.href || '';

		// The plugin's own styles: its files, and its inline ones (cltv-a11y-*).
		if (sheetFactors.get(sheet) === factor || /cltv-accessibility-options/.test(href) || (owner && /^cltv-a11y/.test(owner.id || ''))) {
			return;
		}

		try {
			scaleRules(sheet.cssRules, factor);
			sheetFactors.set(sheet, factor);
		} catch (e) {
			// Another domain's stylesheet, or one still loading.
		}
	}

	function scaleBreakpoints() {
		var factor = factors[document.documentElement.dataset.a11yTextSize] || 1;

		for (var i = 0; i < document.styleSheets.length; i++) {
			scaleSheet(document.styleSheets[i], factor);
		}
	}

	function apply(choices) {
		var data = document.documentElement.dataset;

		Object.keys(attributes).forEach(function (name) {
			var value = enabled.indexOf(name) === -1 ? null : attributes[name][1](String(choices[name]));

			if (value === null) {
				delete data[attributes[name][0]];
			} else {
				data[attributes[name][0]] = value;
			}
		});

		if (enabled.indexOf('size') !== -1) {
			scaleBreakpoints();
		}
	}

	apply(saved);

	// Stylesheets added after this point (the rest of <head>, footer styles,
	// ones added by scripts) are scaled as they arrive and when they load.
	if (enabled.indexOf('size') !== -1 && window.MutationObserver) {
		new MutationObserver(function (records) {
			if (!factors[document.documentElement.dataset.a11yTextSize]) {
				return;
			}

			var styles = false;

			records.forEach(function (record) {
				if (record.target.nodeName === 'STYLE') {
					styles = true;
				}

				record.addedNodes.forEach(function (node) {
					if (node.nodeName === 'LINK') {
						node.addEventListener('load', scaleBreakpoints);
						styles = true;
					} else if (node.nodeName === 'STYLE') {
						styles = true;
					}
				});
			});

			if (styles) {
				scaleBreakpoints();
			}
		}).observe(document.documentElement, { childList: true, subtree: true });

		document.addEventListener('DOMContentLoaded', scaleBreakpoints);
		window.addEventListener('load', scaleBreakpoints);
	}

	window.cltvAccessibilityOptions = {
		key: key,
		enabled: enabled,
		saved: saved,
		apply: apply,
		scaleBreakpoints: scaleBreakpoints,
		content: <?php echo wp_json_encode( cltv_a11y_options_content_selector() ); ?>,
		read: <?php echo wp_json_encode( cltv_a11y_options_read_selectors() ); ?>
	};
})();
</script>
	<?php
}
add_action( 'wp_head', 'cltv_a11y_options_print_head', 1 );

/**
 * Runs the Text Size breakpoint scaling again once the <head> stylesheets
 * are in, before the page first paints, so a saved Larger or Largest choice
 * never flashes the desktop layout. (A script waits for the stylesheets
 * above it, so they are all readable here.)
 */
function cltv_a11y_options_print_head_breakpoints() {
	if ( ! cltv_a11y_options_enabled() || ! cltv_a11y_options_setting_enabled( 'size' ) ) {
		return;
	}
	?>
<script id="cltv-a11y-breakpoints">window.cltvAccessibilityOptions && window.cltvAccessibilityOptions.scaleBreakpoints();</script>
	<?php
}
add_action( 'wp_head', 'cltv_a11y_options_print_head_breakpoints', 999 );

/**
 * The site's colors and font as the panel's CSS variables, printed after the
 * panel stylesheet so they replace its defaults.
 *
 * @return string
 */
function cltv_a11y_options_color_css() {
	$vars = array();

	foreach ( cltv_a11y_options_colors() as $key => $value ) {
		$vars[] = '--cltv-a11y-' . $key . ':' . $value;
	}

	// Already limited to letters, digits, spaces, quotes, commas and hyphens.
	$vars[] = '--cltv-a11y-font:' . cltv_a11y_options_font();

	return ':root{' . implode( ';', $vars ) . '}';
}

/**
 * assets/css/accessibility-modes.css with CLTV_A11Y_CONTENT replaced by the
 * site's content area. Cached per file version and selector.
 *
 * @return string
 */
function cltv_a11y_options_modes_css() {
	$file     = CLTV_A11Y_OPTIONS_DIR . 'assets/css/accessibility-modes.css';
	$selector = cltv_a11y_options_content_selector();
	$cache    = 'cltv_a11y_modes_' . md5( $selector . '|' . ( file_exists( $file ) ? filemtime( $file ) : '' ) . '|' . CLTV_A11Y_OPTIONS_VERSION );
	$css      = get_transient( $cache );

	if ( false === $css ) {
		$css = file_exists( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );
		$css = str_replace( 'CLTV_A11Y_CONTENT', ':is(' . $selector . ')', $css );
		$css = trim( preg_replace( '/\n\s*\n+/', "\n", $css ) );
		set_transient( $cache, $css, WEEK_IN_SECONDS );
	}

	return $css;
}

/**
 * Stylesheets and scripts. Versioned by file modification time, like the
 * child theme's stylesheet, so edits are never served stale.
 */
function cltv_a11y_options_enqueue() {
	if ( ! cltv_a11y_options_enabled() ) {
		return;
	}

	$version = function ( $path ) {
		$file = CLTV_A11Y_OPTIONS_DIR . $path;
		return file_exists( $file ) ? (string) filemtime( $file ) : CLTV_A11Y_OPTIONS_VERSION;
	};

	// Late, so the mode rules come after the theme's own stylesheets.
	wp_enqueue_style( 'cltv-a11y-panel', CLTV_A11Y_OPTIONS_URL . 'assets/css/accessibility-options.css', array(), $version( 'assets/css/accessibility-options.css' ) );
	wp_add_inline_style( 'cltv-a11y-panel', cltv_a11y_options_color_css() );

	// The modes are printed inline, fitted to the site's content area.
	wp_register_style( 'cltv-a11y-modes', false, array( 'cltv-a11y-panel' ), $version( 'assets/css/accessibility-modes.css' ) );
	wp_enqueue_style( 'cltv-a11y-modes' );
	wp_add_inline_style( 'cltv-a11y-modes', cltv_a11y_options_modes_css() );

	wp_enqueue_script( 'cltv-a11y-panel', CLTV_A11Y_OPTIONS_URL . 'assets/js/accessibility-options.js', array(), $version( 'assets/js/accessibility-options.js' ), true );

	if ( cltv_a11y_options_setting_enabled( 'read' ) ) {
		wp_enqueue_script( 'cltv-a11y-read-aloud', CLTV_A11Y_OPTIONS_URL . 'assets/js/read-aloud.js', array( 'cltv-a11y-panel' ), $version( 'assets/js/read-aloud.js' ), true );
	}
}
add_action( 'wp_enqueue_scripts', 'cltv_a11y_options_enqueue', 200 );

/**
 * The launcher and panel, once per page.
 */
function cltv_a11y_options_print_panel() {
	if ( ! cltv_a11y_options_enabled() ) {
		return;
	}

	$settings      = cltv_a11y_options_settings();
	$panel_id      = CLTV_A11Y_OPTIONS_PANEL_ID;
	$statement_url = cltv_a11y_options_statement_url();

	$sizes = array(
		'100' => array( 'Default', '16px' ),
		'125' => array( 'Larger', '20px' ),
		'150' => array( 'Largest', '24px' ),
	);

	$switches = array(
		'spacing'  => array( 'Wider Text Spacing', 'More room between lines, letters and words.' ),
		'font'     => array( 'Easy-to-Read Font', 'Atkinson Hyperlegible, made for low vision readers.' ),
		'contrast' => array( 'High Contrast', 'Darker text and stronger outlines on a white background.' ),
		'vision'   => array( 'Color Blindness Mode', 'Easier-to-tell-apart colors for red-green color blindness.' ),
		'links'    => array( 'Highlight Links and Focus', 'Makes links and the keyboard focus easier to spot.' ),
	);

	$speeds = array(
		'0.8'  => 'Slower',
		'1'    => 'Normal',
		'1.25' => 'Faster',
	);
	?>
<aside class="cltv-a11y" aria-label="Accessibility Options" data-position="<?php echo esc_attr( 'left' === cltv_a11y_options_get()['position'] ? 'left' : 'right' ); ?>" data-cltv-a11y>
	<svg class="cltv-a11y__symbols" width="0" height="0" aria-hidden="true" focusable="false">
		<symbol id="cltv-a11y-icon" viewBox="3.5 3.1 17 17">
			<circle cx="12" cy="6.4" r="1.75" fill="currentColor"/>
			<path d="M6.3 9.3c1.9.55 3.8.85 5.7.85s3.8-.3 5.7-.85" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
			<path d="M12 10.3v3.9M12 14.2l-2.5 4.4M12 14.2l2.5 4.4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
		</symbol>
	</svg>

	<div class="cltv-a11y__panel" id="<?php echo esc_attr( $panel_id ); ?>" hidden>
		<div class="cltv-a11y__head">
			<h2 class="cltv-a11y__title" tabindex="-1">Accessibility Options</h2>
			<button type="button" class="cltv-a11y__button cltv-a11y__button--ghost" data-cltv-a11y-close>Close</button>
		</div>

		<div class="cltv-a11y__body">
			<?php if ( in_array( 'read', $settings, true ) ) : ?>
				<div class="cltv-a11y__group cltv-a11y__read" data-cltv-a11y-read hidden>
					<p class="cltv-a11y__label" id="cltv-a11y-read-label">Read Aloud</p>
					<p class="cltv-a11y__help">Uses your browser's built-in voice.</p>
					<div class="cltv-a11y__read-actions" role="group" aria-labelledby="cltv-a11y-read-label">
						<button type="button" class="cltv-a11y__button cltv-a11y__button--primary" data-cltv-a11y-read-play>Read This Page</button>
						<button type="button" class="cltv-a11y__button cltv-a11y__button--outline" data-cltv-a11y-read-stop hidden>Stop</button>
					</div>
					<div class="cltv-a11y__switch cltv-a11y__switch--nested">
						<label class="cltv-a11y__label" for="cltv-a11y-clickread">Click to Read</label>
						<p class="cltv-a11y__help" id="cltv-a11y-clickread-help">Click a paragraph, or select some text, to hear just that part.</p>
						<input type="checkbox" role="switch" class="cltv-a11y__toggle" id="cltv-a11y-clickread" value="1" aria-describedby="cltv-a11y-clickread-help" data-cltv-a11y-clickread>
					</div>
					<fieldset class="cltv-a11y__subgroup">
						<legend class="cltv-a11y__sublabel">Reading Speed</legend>
						<div class="cltv-a11y__choices cltv-a11y__choices--speed">
							<?php foreach ( $speeds as $value => $label ) : ?>
								<label class="cltv-a11y__choice">
									<input type="radio" name="cltv-a11y-rate" value="<?php echo esc_attr( $value ); ?>" data-cltv-a11y-rate<?php checked( '1', $value ); ?>>
									<span class="cltv-a11y__choice-text"><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				</div>
			<?php endif; ?>

			<?php if ( in_array( 'size', $settings, true ) ) : ?>
				<fieldset class="cltv-a11y__group">
					<legend class="cltv-a11y__label">Text Size</legend>
					<div class="cltv-a11y__choices">
						<?php foreach ( $sizes as $value => list( $label, $sample ) ) : ?>
							<label class="cltv-a11y__choice">
								<input type="radio" name="cltv-a11y-size" value="<?php echo esc_attr( $value ); ?>" data-cltv-a11y-option="size"<?php checked( '100', $value ); ?>>
								<span class="cltv-a11y__choice-text">
									<span class="cltv-a11y__choice-sample" style="font-size: <?php echo esc_attr( $sample ); ?>" aria-hidden="true">A</span>
									<?php echo esc_html( $label ); ?>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>

			<?php foreach ( $switches as $key => list( $label, $description ) ) : ?>
				<?php if ( in_array( $key, $settings, true ) ) : ?>
					<div class="cltv-a11y__group cltv-a11y__switch">
						<label class="cltv-a11y__label" for="cltv-a11y-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
						<p class="cltv-a11y__help" id="cltv-a11y-<?php echo esc_attr( $key ); ?>-help"><?php echo esc_html( $description ); ?></p>
						<input type="checkbox" role="switch" class="cltv-a11y__toggle" id="cltv-a11y-<?php echo esc_attr( $key ); ?>" value="1" aria-describedby="cltv-a11y-<?php echo esc_attr( $key ); ?>-help" data-cltv-a11y-option="<?php echo esc_attr( $key ); ?>">
					</div>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>

		<div class="cltv-a11y__foot">
			<button type="button" class="cltv-a11y__button cltv-a11y__button--outline" data-cltv-a11y-reset>Reset All</button>
			<?php if ( $statement_url ) : ?>
				<a class="cltv-a11y__link" href="<?php echo esc_url( $statement_url ); ?>">About Accessibility on This Site<span aria-hidden="true"> →</span></a>
			<?php endif; ?>
			<p class="cltv-a11y__note">‘Accessibility Options’ is a supplemental feature, provided in addition to the site’s own accessibility work.</p>
		</div>
	</div>

	<?php if ( in_array( 'read', $settings, true ) ) : ?>
		<div class="cltv-a11y__player" role="region" aria-label="Read Aloud player" data-cltv-a11y-player hidden>
			<span class="cltv-a11y__player-status" data-cltv-a11y-player-status>Reading</span>
			<button type="button" class="cltv-a11y__button cltv-a11y__button--small" data-cltv-a11y-player-pause>Pause</button>
			<button type="button" class="cltv-a11y__button cltv-a11y__button--small" data-cltv-a11y-player-stop>Stop</button>
		</div>
	<?php endif; ?>

	<p class="screen-reader-text cltv-a11y__sr" aria-live="polite" data-cltv-a11y-status></p>

	<button type="button" class="cltv-a11y__launcher" aria-controls="<?php echo esc_attr( $panel_id ); ?>" aria-expanded="false" aria-describedby="cltv-a11y-count" data-cltv-a11y-launcher hidden>
		<svg width="34" height="34" aria-hidden="true" focusable="false"><use href="#cltv-a11y-icon"/></svg>
		<span class="screen-reader-text cltv-a11y__sr">Accessibility Options</span>
		<span class="cltv-a11y__count" aria-hidden="true" data-cltv-a11y-count hidden></span>
		<span class="cltv-a11y__tip" aria-hidden="true" data-cltv-a11y-tip hidden>Accessibility Options</span>
	</button>
	<span class="screen-reader-text cltv-a11y__sr" id="cltv-a11y-count" data-cltv-a11y-count-text></span>
</aside>
	<?php
}
add_action( 'wp_footer', 'cltv_a11y_options_print_panel', 5 );
