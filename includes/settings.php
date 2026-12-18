<?php
/**
 * Settings > Accessibility Options: who sees the panel, which settings it
 * offers, its colors, font and corner, how it fits the theme, the optional
 * accessibility statement link, and the GitHub token for updates.
 *
 * Everything but the token is one option, cltv_accessibility_options, saved
 * through the WordPress Settings API. The token is its own option (never
 * autoloaded, never printed back into the form), or a wp-config.php constant.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLTV_A11Y_OPTIONS_OPTION       = 'cltv_accessibility_options';
const CLTV_A11Y_OPTIONS_TOKEN_OPTION = 'cltv_accessibility_options_github_token';
const CLTV_A11Y_OPTIONS_SCHEMA       = 2;

/**
 * Panel settings: key => [admin label, admin description]. The keys are the
 * ones the panel, the head script and the visitor's saved choices use.
 */
function cltv_a11y_options_setting_labels() {
	return array(
		'size'     => array( 'Text size', 'Default, Larger (125%) and Largest (150%), applied to the page content below the header.' ),
		'spacing'  => array( 'Wider text spacing', 'More room between lines, letters and words.' ),
		'font'     => array( 'Easy-to-read font', 'Atkinson Hyperlegible, served from this site.' ),
		'contrast' => array( 'High contrast', 'Black text and lines on white, darker links.' ),
		'vision'   => array( 'Color blindness mode', 'Greens become blues so they are never confused with red.' ),
		'links'    => array( 'Highlight links and focus', 'A highlight behind every text link and a thicker keyboard focus ring.' ),
		'read'     => array( 'Read Aloud', 'Reads the page, or a clicked paragraph, aloud using the browser\'s built-in speech. Hidden in browsers without speech support.' ),
	);
}

/**
 * The panel colors: key => [label, what it colors].
 */
function cltv_a11y_options_color_labels() {
	return array(
		'primary'   => array( 'Main color', 'The round button, panel header, buttons, switches and the selected choice\'s text and border.' ),
		'dark'      => array( 'Dark color', 'Hover states, text on the accent color, and link text in High Contrast and Highlight Links.' ),
		'accent'    => array( 'Accent color', 'The round button while the panel is open, and the count of settings that are on.' ),
		'tint'      => array( 'Selected background', 'Behind the selected Text Size and Reading Speed choice.' ),
		'highlight' => array( 'Highlight color', 'Behind links with Highlight Links on, and the outer ring around the block being read aloud.' ),
		'focus'     => array( 'Keyboard focus ring', 'The outline on the panel\'s controls when they are reached with the keyboard.' ),
	);
}

/**
 * Neutral colors for a new site.
 */
function cltv_a11y_options_default_colors() {
	return array(
		'primary'   => '#1f3a5f',
		'dark'      => '#10223a',
		'accent'    => '#f4b942',
		'tint'      => '#e6eef7',
		'highlight' => '#ffe27a',
		'focus'     => '#005fcc',
	);
}

/**
 * The look the plugin had before these settings existed. Given to installs
 * upgraded from 1.1.x, so their look doesn't change.
 */
function cltv_a11y_options_legacy_settings() {
	return array(
		'color_primary'   => '#54114a',
		'color_dark'      => '#3a0c33',
		'color_accent'    => '#ee6055',
		'color_tint'      => '#e3f6f8',
		'color_highlight' => '#ffe27a',
		'color_focus'     => '#005fcc',
		'font'            => "'Lexend', Arial, sans-serif",
	);
}

/**
 * Saved settings merged over the defaults. Starts visible to administrators
 * only, with every panel setting on.
 *
 * @return array
 */
function cltv_a11y_options_get() {
	$defaults = array(
		'schema'           => CLTV_A11Y_OPTIONS_SCHEMA,
		'audience'         => 'admins',
		'statement_page'   => 0,
		'position'         => 'right',
		'font'             => '',
		'content_selector' => '',
		'read_selectors'   => '',
		'icon'             => '',
	);
	foreach ( array_keys( cltv_a11y_options_setting_labels() ) as $key ) {
		$defaults[ 'setting_' . $key ] = 1;
	}
	foreach ( cltv_a11y_options_default_colors() as $key => $value ) {
		$defaults[ 'color_' . $key ] = $value;
	}

	$saved = get_option( CLTV_A11Y_OPTIONS_OPTION, array() );

	return array_merge( $defaults, is_array( $saved ) ? $saved : array() );
}

/**
 * Upgrades settings saved by 1.1.x (no schema number) to the colors and
 * font 1.1.x had, so an update never changes how an existing site looks.
 */
function cltv_a11y_options_maybe_upgrade() {
	$saved = get_option( CLTV_A11Y_OPTIONS_OPTION );

	if ( ! is_array( $saved ) || isset( $saved['schema'] ) ) {
		return;
	}

	$saved           = array_merge( $saved, cltv_a11y_options_legacy_settings() );
	$saved['schema'] = CLTV_A11Y_OPTIONS_SCHEMA;
	update_option( CLTV_A11Y_OPTIONS_OPTION, $saved );
}
add_action( 'plugins_loaded', 'cltv_a11y_options_maybe_upgrade' );

/**
 * The panel settings switched on (size, spacing, font, contrast, vision,
 * links, read). Empty when the current visitor shouldn't see the panel, on
 * admin screens, or when every setting is off.
 *
 * @return string[]
 */
function cltv_a11y_options_settings() {
	static $settings = null;

	if ( null !== $settings ) {
		return $settings;
	}

	$settings = array();
	$options  = cltv_a11y_options_get();

	if ( is_admin() ) {
		return $settings;
	}

	if ( 'everyone' !== $options['audience'] && ! current_user_can( 'manage_options' ) ) {
		return $settings;
	}

	foreach ( array_keys( cltv_a11y_options_setting_labels() ) as $key ) {
		if ( ! empty( $options[ 'setting_' . $key ] ) ) {
			$settings[] = $key;
		}
	}

	return $settings;
}

/**
 * Whether anything from this plugin reaches the current page.
 *
 * @return bool
 */
function cltv_a11y_options_enabled() {
	return (bool) cltv_a11y_options_settings();
}

/**
 * Whether one panel setting is offered.
 *
 * @param string $key
 * @return bool
 */
function cltv_a11y_options_setting_enabled( $key ) {
	return in_array( $key, cltv_a11y_options_settings(), true );
}

/**
 * The accessibility statement page's address, or '' when none is chosen.
 *
 * @return string
 */
function cltv_a11y_options_statement_url() {
	$page_id = absint( cltv_a11y_options_get()['statement_page'] );

	if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
		return '';
	}

	return (string) get_permalink( $page_id );
}

/* ---------------------------------------------------------------------------
 * Fitting the theme
 * ------------------------------------------------------------------------- */

/**
 * The page content that Text Size enlarges: the saved selector, or one picked
 * for the theme. It must match a single element that holds the content but
 * not the header (enlarging nested matches would multiply the zoom).
 *
 * @return string
 */
function cltv_a11y_options_content_selector() {
	$selector = trim( (string) cltv_a11y_options_get()['content_selector'] );

	if ( '' === $selector ) {
		$selector = cltv_a11y_options_auto_content_selector();
	}

	/**
	 * Filters the selector for the content Text Size enlarges.
	 *
	 * @param string $selector
	 */
	return (string) apply_filters( 'cltv_a11y_options_content_selector', $selector );
}

/**
 * The content selector chosen when the setting is left blank.
 *
 * @return string
 */
function cltv_a11y_options_auto_content_selector() {
	// Salient wraps everything below the header in #ajax-content-wrap.
	if ( 'salient' === get_template() ) {
		return '#ajax-content-wrap';
	}

	return 'main';
}

/**
 * Where Read Aloud looks for the page's content, in order: the first one on
 * the page is read. The saved list (one per line), or a list for the theme
 * and plugins in use, always ending with the Text Size content.
 *
 * @return string[]
 */
function cltv_a11y_options_read_selectors() {
	$saved = trim( (string) cltv_a11y_options_get()['read_selectors'] );
	$list  = '' === $saved ? cltv_a11y_options_auto_read_selectors() : preg_split( '/\R/', $saved );
	$list  = array_values( array_filter( array_map( 'trim', $list ) ) );

	$content = cltv_a11y_options_content_selector();
	if ( ! in_array( $content, $list, true ) ) {
		$list[] = $content;
	}

	/**
	 * Filters where Read Aloud looks for the page's content, in order.
	 *
	 * @param string[] $list
	 */
	return array_values( (array) apply_filters( 'cltv_a11y_options_read_selectors', $list ) );
}

/**
 * The Read Aloud list used when the setting is left blank.
 *
 * @return string[]
 */
function cltv_a11y_options_auto_read_selectors() {
	$list = array();

	// LearnDash lesson, topic and quiz content, without the course menu.
	if ( defined( 'LEARNDASH_VERSION' ) ) {
		$list[] = '.course-content-right';
	}

	// Salient's content column, without the sidebar.
	if ( 'salient' === get_template() ) {
		$list[] = '#ajax-content-wrap .main-content';
	}

	return $list;
}

/* ---------------------------------------------------------------------------
 * Colors
 * ------------------------------------------------------------------------- */

/**
 * The saved colors, key => #rrggbb.
 *
 * @return array
 */
function cltv_a11y_options_colors() {
	$options = cltv_a11y_options_get();
	$colors  = array();

	foreach ( cltv_a11y_options_default_colors() as $key => $default ) {
		$value          = sanitize_hex_color( $options[ 'color_' . $key ] );
		$colors[ $key ] = $value ? $value : $default;
	}

	return $colors;
}

/**
 * The panel's font-family, or the default stack.
 *
 * @return string
 */
function cltv_a11y_options_font() {
	$device = 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';
	$font   = trim( (string) cltv_a11y_options_get()['font'], " \t\n\r\0\x0B," );

	if ( '' === $font ) {
		return $device;
	}

	// Safety net: a list that doesn't end in a generic family (a typo, a font
	// the site doesn't load) falls back to the device font, never the
	// browser's default serif.
	$families = array_map( 'trim', explode( ',', $font ) );
	$last     = strtolower( trim( end( $families ), '\'" ' ) );
	$generic  = array( 'sans-serif', 'serif', 'monospace', 'cursive', 'fantasy', 'system-ui', 'ui-sans-serif', 'ui-serif', 'ui-monospace', 'ui-rounded', 'math' );

	return in_array( $last, $generic, true ) ? $font : $font . ', ' . $device;
}

/**
 * WCAG contrast ratio between two #rrggbb colors.
 *
 * @param string $a
 * @param string $b
 * @return float
 */
function cltv_a11y_options_contrast( $a, $b ) {
	$luminance = function ( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$rgb = array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
		$rgb = array_map(
			function ( $c ) {
				$c /= 255;
				return $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
			},
			$rgb
		);
		return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
	};

	$la = $luminance( $a );
	$lb = $luminance( $b );

	return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
}

/**
 * Every color pair the panel puts together, with the ratio WCAG asks of it.
 *
 * @param array $colors
 * @return array[] Each: [description, ratio, required ratio].
 */
function cltv_a11y_options_contrast_checks( $colors ) {
	$pairs = array(
		array( 'White text on the main color (buttons, panel header)', '#ffffff', $colors['primary'], 4.5 ),
		array( 'Main color text on white (labels, choices)', $colors['primary'], '#ffffff', 4.5 ),
		array( 'Main color text on the selected background', $colors['primary'], $colors['tint'], 4.5 ),
		array( 'White text on the dark color (buttons on hover)', '#ffffff', $colors['dark'], 4.5 ),
		array( 'Dark color text on the accent color (open button, count)', $colors['dark'], $colors['accent'], 4.5 ),
		array( 'Dark color text on the highlight color (highlighted links)', $colors['dark'], $colors['highlight'], 4.5 ),
		array( 'Keyboard focus ring against white', $colors['focus'], '#ffffff', 3 ),
	);

	return array_map(
		function ( $pair ) {
			return array( $pair[0], cltv_a11y_options_contrast( $pair[1], $pair[2] ), $pair[3] );
		},
		$pairs
	);
}

/* ---------------------------------------------------------------------------
 * Updates: the GitHub token
 * ------------------------------------------------------------------------- */

/**
 * The optional GitHub token for update checks: the wp-config.php constant
 * CLTV_A11Y_OPTIONS_GITHUB_TOKEN if it is defined, else the one saved here.
 *
 * @return string
 */
function cltv_a11y_options_github_token() {
	if ( defined( 'CLTV_A11Y_OPTIONS_GITHUB_TOKEN' ) && CLTV_A11Y_OPTIONS_GITHUB_TOKEN ) {
		return (string) CLTV_A11Y_OPTIONS_GITHUB_TOKEN;
	}

	return (string) get_option( CLTV_A11Y_OPTIONS_TOKEN_OPTION, '' );
}

/* ---------------------------------------------------------------------------
 * Saving
 * ------------------------------------------------------------------------- */

/**
 * On first activation, save the defaults (administrators only) so the panel
 * never appears to visitors until someone chooses Everyone.
 */
function cltv_a11y_options_activate() {
	if ( false === get_option( CLTV_A11Y_OPTIONS_OPTION ) ) {
		add_option( CLTV_A11Y_OPTIONS_OPTION, cltv_a11y_options_get() );
	}
}

/**
 * A selector typed into the settings: CSS braces, comments, at-rules and HTML
 * are removed so it can only ever be a selector.
 *
 * @param string $selector
 * @return string
 */
function cltv_a11y_options_clean_selector( $selector ) {
	$selector = wp_strip_all_tags( (string) $selector );
	$selector = str_replace( array( '/*', '*/' ), '', $selector );
	$selector = preg_replace( '/[{};@\\\\<>]/', '', $selector );

	return trim( substr( $selector, 0, 300 ) );
}

/**
 * @param mixed $input
 * @return array
 */
function cltv_a11y_options_sanitize( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$previous = cltv_a11y_options_get();
	$clean    = array(
		'schema'           => CLTV_A11Y_OPTIONS_SCHEMA,
		'audience'         => ( isset( $input['audience'] ) && 'everyone' === $input['audience'] ) ? 'everyone' : 'admins',
		'statement_page'   => isset( $input['statement_page'] ) ? absint( $input['statement_page'] ) : 0,
		'position'         => ( isset( $input['position'] ) && 'left' === $input['position'] ) ? 'left' : 'right',
		'font'             => isset( $input['font'] ) ? trim( preg_replace( '/[^A-Za-z0-9 ,\'"\-]/', '', (string) $input['font'] ) ) : $previous['font'],
		'content_selector' => isset( $input['content_selector'] ) ? cltv_a11y_options_clean_selector( $input['content_selector'] ) : $previous['content_selector'],
		'read_selectors'   => $previous['read_selectors'],
	);

	if ( isset( $input['read_selectors'] ) ) {
		$lines                   = array_filter( array_map( 'cltv_a11y_options_clean_selector', preg_split( '/\R/', (string) $input['read_selectors'] ) ) );
		$clean['read_selectors'] = implode( "\n", $lines );
	}

	foreach ( array_keys( cltv_a11y_options_setting_labels() ) as $key ) {
		$clean[ 'setting_' . $key ] = empty( $input[ 'setting_' . $key ] ) ? 0 : 1;
	}

	foreach ( cltv_a11y_options_default_colors() as $key => $default ) {
		$value                    = isset( $input[ 'color_' . $key ] ) ? sanitize_hex_color( $input[ 'color_' . $key ] ) : '';
		$clean[ 'color_' . $key ] = $value ? $value : $previous[ 'color_' . $key ];
	}

	if ( ! empty( $input['reset_colors'] ) ) {
		foreach ( cltv_a11y_options_default_colors() as $key => $default ) {
			$clean[ 'color_' . $key ] = $default;
		}
	}

	// The button icon: a new upload, the built-in one, or the saved one.
	$clean['icon'] = cltv_a11y_options_sanitize_icon( $input, $previous['icon'] );

	// The token lives in its own option; a blank field keeps the saved one.
	if ( ! empty( $input['remove_github_token'] ) ) {
		delete_option( CLTV_A11Y_OPTIONS_TOKEN_OPTION );
	} elseif ( ! empty( $input['github_token'] ) ) {
		$token = preg_replace( '/[^A-Za-z0-9_]/', '', (string) $input['github_token'] );
		if ( $token ) {
			update_option( CLTV_A11Y_OPTIONS_TOKEN_OPTION, $token, false );
			delete_site_transient( 'update_plugins' );
		}
	}

	return $clean;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'cltv_accessibility_options',
			CLTV_A11Y_OPTIONS_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'cltv_a11y_options_sanitize',
				'default'           => array(),
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page(
			'Accessibility Options',
			'Accessibility Options',
			'manage_options',
			'cltv-accessibility-options',
			'cltv_a11y_options_render_settings_page'
		);
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( CLTV_A11Y_OPTIONS_FILE ),
	function ( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">Settings</a>', esc_url( admin_url( 'options-general.php?page=cltv-accessibility-options' ) ) )
		);
		return $links;
	}
);

/* ---------------------------------------------------------------------------
 * The settings screen
 * ------------------------------------------------------------------------- */

/**
 * Icons (Dashicons, which WordPress admin already loads) for the panel settings.
 */
function cltv_a11y_options_setting_icons() {
	return array(
		'size'     => 'dashicons-editor-textcolor',
		'spacing'  => 'dashicons-editor-expand',
		'font'     => 'dashicons-editor-paragraph',
		'contrast' => 'dashicons-admin-appearance',
		'vision'   => 'dashicons-visibility',
		'links'    => 'dashicons-admin-links',
		'read'     => 'dashicons-controls-volumeon',
	);
}

/**
 * The settings screen's own stylesheet and script, on that screen only. The
 * script adds the live preview and live contrast check; without it the
 * screen still works, and the check shows the saved colors.
 *
 * @param string $hook The admin page.
 */
function cltv_a11y_options_admin_enqueue( $hook ) {
	if ( 'settings_page_cltv-accessibility-options' !== $hook ) {
		return;
	}

	$version = function ( $file ) {
		$path = CLTV_A11Y_OPTIONS_DIR . $file;
		return file_exists( $path ) ? CLTV_A11Y_OPTIONS_VERSION . '.' . filemtime( $path ) : CLTV_A11Y_OPTIONS_VERSION;
	};

	wp_enqueue_style( 'cltv-a11y-admin', CLTV_A11Y_OPTIONS_URL . 'assets/css/admin-settings.css', array(), $version( 'assets/css/admin-settings.css' ) );
	wp_enqueue_script( 'cltv-a11y-admin', CLTV_A11Y_OPTIONS_URL . 'assets/js/admin-settings.js', array(), $version( 'assets/js/admin-settings.js' ), true );
}
add_action( 'admin_enqueue_scripts', 'cltv_a11y_options_admin_enqueue' );

/**
 * What the theme-fit settings are using, in a few words, for the section's
 * folded heading.
 *
 * @param array $options Saved settings.
 * @return string
 */
function cltv_a11y_options_fit_summary( $options ) {
	if ( '' !== $options['content_selector'] || '' !== $options['read_selectors'] ) {
		return 'Custom';
	}

	$found = array();

	if ( 'salient' === get_template() ) {
		$found[] = 'Salient';
	} else {
		$theme   = wp_get_theme( get_template() );
		$found[] = $theme->exists() ? $theme->get( 'Name' ) : get_template();
	}

	if ( defined( 'LEARNDASH_VERSION' ) ) {
		$found[] = 'LearnDash';
	}

	return 'Automatic · ' . implode( ' + ', $found );
}

/**
 * The settings screen: cards for Visibility, Panel settings, Look (with a live
 * preview), Fitting the theme (folded) and Updates.
 */
function cltv_a11y_options_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$options     = cltv_a11y_options_get();
	$name        = CLTV_A11Y_OPTIONS_OPTION;
	$colors      = cltv_a11y_options_colors();
	$defaults    = cltv_a11y_options_default_colors();
	$checks      = cltv_a11y_options_contrast_checks( $colors );
	$failing     = count(
		array_filter(
			$checks,
			function ( $check ) {
				return $check[1] < $check[2];
			}
		)
	);
	$labels      = cltv_a11y_options_setting_labels();
	$icons       = cltv_a11y_options_setting_icons();
	$on_count    = count(
		array_filter(
			array_keys( $labels ),
			function ( $key ) use ( $options ) {
				return (int) $options[ 'setting_' . $key ];
			}
		)
	);
	$everyone    = 'everyone' === $options['audience'];
	$custom_fit  = '' !== $options['content_selector'] || '' !== $options['read_selectors'];
	$token_const = defined( 'CLTV_A11Y_OPTIONS_GITHUB_TOKEN' ) && CLTV_A11Y_OPTIONS_GITHUB_TOKEN;
	$token_saved = (bool) get_option( CLTV_A11Y_OPTIONS_TOKEN_OPTION, '' );
	$repo_url    = 'https://github.com/' . CLTV_A11Y_OPTIONS_REPO;
	$token_url   = 'https://github.com/settings/personal-access-tokens/new';

	// For the live contrast check: [label, foreground, background, minimum],
	// where a color is a key of $colors or a fixed hex.
	$pairs = array(
		array( 'White text on the main color (buttons, panel header)', '#ffffff', 'primary', 4.5 ),
		array( 'Main color text on white (labels, choices)', 'primary', '#ffffff', 4.5 ),
		array( 'Main color text on the selected background', 'primary', 'tint', 4.5 ),
		array( 'White text on the dark color (buttons on hover)', '#ffffff', 'dark', 4.5 ),
		array( 'Dark color text on the accent color (open button, count)', 'dark', 'accent', 4.5 ),
		array( 'Dark color text on the highlight color (highlighted links)', 'dark', 'highlight', 4.5 ),
		array( 'Keyboard focus ring against white', 'focus', '#ffffff', 3 ),
	);

	$preview_style = '';
	foreach ( $colors as $key => $value ) {
		$preview_style .= '--cltv-a11y-' . $key . ':' . $value . ';';
	}
	$preview_style .= '--cltv-a11y-font:' . cltv_a11y_options_font() . ';';
	?>
	<div class="wrap cltv-a11y-admin">
		<div class="cltv-a11y-admin__header">
			<span class="cltv-a11y-admin__logo" aria-hidden="true"><?php echo cltv_a11y_options_icon_svg( 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped values. ?></span>
			<div class="cltv-a11y-admin__title">
				<h1>Accessibility Options</h1>
				<p>Version <?php echo esc_html( CLTV_A11Y_OPTIONS_VERSION ); ?> · Display preferences and Read Aloud for visitors</p>
			</div>
			<?php if ( $everyone ) : ?>
				<span class="cltv-a11y-tag is-good"><span class="dashicons dashicons-visibility" aria-hidden="true"></span>Live for everyone</span>
			<?php else : ?>
				<span class="cltv-a11y-tag is-warn"><span class="dashicons dashicons-hidden" aria-hidden="true"></span>Preview: admins only</span>
			<?php endif; ?>
		</div>
		<hr class="wp-header-end">
		<p class="cltv-a11y-admin__intro">A round button in a bottom corner of every front-end page opens a panel of display preferences and Read Aloud. Visitors' choices are saved in their own browser only. It's an extra on top of the site's own accessibility work: every page must still meet WCAG 2.1 AA with the panel off.</p>

		<form method="post" action="options.php" class="cltv-a11y-admin__form" enctype="multipart/form-data">
			<?php settings_fields( 'cltv_accessibility_options' ); ?>

			<section class="cltv-a11y-card" aria-labelledby="cltv-a11y-visibility">
				<h2 class="cltv-a11y-card__title" id="cltv-a11y-visibility"><span class="dashicons dashicons-visibility" aria-hidden="true"></span>Visibility</h2>
				<p class="cltv-a11y-card__sub">Who sees the button, and the optional statement link.</p>
				<div class="cltv-a11y-cols">
					<fieldset>
						<legend class="cltv-a11y-label">Show to</legend>
						<div class="cltv-a11y-segmented">
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[audience]" value="admins" <?php checked( ! $everyone ); ?>><span>Admins only (preview)</span></label>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[audience]" value="everyone" <?php checked( $everyone ); ?>><span>Everyone</span></label>
						</div>
						<p class="description">With admins only, signed-out visitors get nothing from the plugin at all.</p>
					</fieldset>
					<div>
						<label class="cltv-a11y-label" for="cltv-a11y-statement-page">Accessibility statement page</label>
						<?php
						wp_dropdown_pages(
							array(
								'name'              => esc_attr( $name . '[statement_page]' ),
								'id'                => 'cltv-a11y-statement-page',
								'selected'          => absint( $options['statement_page'] ),
								'show_option_none'  => '— None —',
								'option_none_value' => '0',
							)
						);
						?>
						<p class="description">Adds an "About Accessibility on This Site" link to the panel.</p>
					</div>
				</div>
			</section>

			<section class="cltv-a11y-card" aria-labelledby="cltv-a11y-panel-settings">
				<h2 class="cltv-a11y-card__title" id="cltv-a11y-panel-settings"><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>Panel settings <span class="cltv-a11y-card__meta" data-cltv-a11y-count><?php echo esc_html( $on_count . ' of ' . count( $labels ) . ' on' ); ?></span></h2>
				<p class="cltv-a11y-card__sub">A setting switched off is removed from the panel, and visitors who had it on get the default. With every setting off, nothing shows.</p>
				<fieldset>
					<legend class="screen-reader-text">Panel settings</legend>
					<div class="cltv-a11y-switches">
						<?php foreach ( $labels as $key => $label ) : ?>
							<label class="cltv-a11y-switch">
								<span class="dashicons <?php echo esc_attr( $icons[ $key ] ?? 'dashicons-yes' ); ?>" aria-hidden="true"></span>
								<span class="cltv-a11y-switch__text">
									<strong><?php echo esc_html( $label[0] ); ?></strong>
									<span><?php echo esc_html( $label[1] ); ?></span>
								</span>
								<input type="checkbox" role="switch" name="<?php echo esc_attr( $name . '[setting_' . $key . ']' ); ?>" value="1" <?php checked( 1, (int) $options[ 'setting_' . $key ] ); ?>>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			</section>

			<section class="cltv-a11y-card" aria-labelledby="cltv-a11y-look">
				<h2 class="cltv-a11y-card__title" id="cltv-a11y-look"><span class="dashicons dashicons-art" aria-hidden="true"></span>Look
					<span class="cltv-a11y-tag <?php echo $failing ? 'is-bad' : 'is-good'; ?>" data-cltv-a11y-contrast-tag>
						<?php echo esc_html( $failing ? $failing . ' of ' . count( $checks ) . ' contrast checks fail' : 'All ' . count( $checks ) . ' contrast checks pass' ); ?>
					</span>
				</h2>
				<p class="cltv-a11y-card__sub">The site's colors, font and corner. The preview updates as you change them; nothing changes on the site until you save.</p>

				<div class="cltv-a11y-look">
					<div>
						<div class="cltv-a11y-colors">
							<?php foreach ( cltv_a11y_options_color_labels() as $key => $label ) : ?>
								<div class="cltv-a11y-color">
									<input type="color" id="cltv-a11y-color-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name . '[color_' . $key . ']' ); ?>" value="<?php echo esc_attr( $colors[ $key ] ); ?>" data-cltv-a11y-color="<?php echo esc_attr( $key ); ?>" data-default="<?php echo esc_attr( $defaults[ $key ] ); ?>" aria-describedby="cltv-a11y-color-<?php echo esc_attr( $key ); ?>-help">
									<label for="cltv-a11y-color-<?php echo esc_attr( $key ); ?>">
										<strong><?php echo esc_html( $label[0] ); ?></strong>
										<code data-cltv-a11y-hex="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $colors[ $key ] ); ?></code>
									</label>
									<p class="screen-reader-text" id="cltv-a11y-color-<?php echo esc_attr( $key ); ?>-help"><?php echo esc_html( $label[1] ); ?></p>
								</div>
							<?php endforeach; ?>
						</div>

						<div class="cltv-a11y-font-field" data-cltv-a11y-font-field data-home="<?php echo esc_url( home_url( '/' ) ); ?>">
							<label class="cltv-a11y-label" for="cltv-a11y-font-choice">Panel font</label>
							<div class="cltv-a11y-font-choice" data-cltv-a11y-font-picker hidden>
								<select id="cltv-a11y-font-choice" aria-describedby="cltv-a11y-font-status" data-cltv-a11y-font-choice>
									<option value="">Device font</option>
									<option value="__other">Other…</option>
								</select>
								<p class="description" id="cltv-a11y-font-status" aria-live="polite" data-cltv-a11y-font-status>Finding the fonts the site loads…</p>
							</div>
							<div data-cltv-a11y-font-other>
								<label class="cltv-a11y-label cltv-a11y-font-other-label" for="cltv-a11y-font" data-cltv-a11y-font-other-label>Font list</label>
								<input type="text" class="widefat" id="cltv-a11y-font" name="<?php echo esc_attr( $name ); ?>[font]" value="<?php echo esc_attr( $options['font'] ); ?>" placeholder="'Lexend', Arial, sans-serif" aria-describedby="cltv-a11y-font-help cltv-a11y-font-check" data-cltv-a11y-font>
								<p class="description" id="cltv-a11y-font-help">A CSS font list using a font the site loads. Blank uses the device's own font. If none of the fonts can be found, visitors get the device font.</p>
								<p class="cltv-a11y-font-check" id="cltv-a11y-font-check" aria-live="polite" data-cltv-a11y-font-check></p>
							</div>
						</div>

						<div class="cltv-a11y-icon-field">
							<label class="cltv-a11y-label" for="cltv-a11y-icon">Button icon</label>
							<p class="description" id="cltv-a11y-icon-help">SVG only, in one color, 50 KB or less. A square icon works best. Its colors are replaced with the panel's colors, so a multicolor icon becomes one color. Only its shapes are kept; text and embedded images are dropped.</p>
							<input type="file" id="cltv-a11y-icon" name="cltv_a11y_icon" accept=".svg,image/svg+xml" aria-describedby="cltv-a11y-icon-help cltv-a11y-icon-error" data-cltv-a11y-icon>
							<p class="cltv-a11y-icon-field__error" id="cltv-a11y-icon-error" aria-live="polite" data-cltv-a11y-icon-error></p>
							<?php if ( cltv_a11y_options_has_custom_icon() ) : ?>
								<label class="cltv-a11y-reset"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[icon_default]" value="1" data-cltv-a11y-icon-default> Use the built-in icon</label>
							<?php endif; ?>
						</div>

						<fieldset class="cltv-a11y-corner">
							<legend class="cltv-a11y-label">Corner</legend>
							<div class="cltv-a11y-segmented">
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="left" <?php checked( 'left', $options['position'] ); ?> data-cltv-a11y-position><span>Bottom left</span></label>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="right" <?php checked( 'right', $options['position'] ); ?> data-cltv-a11y-position><span>Bottom right</span></label>
							</div>
						</fieldset>

						<label class="cltv-a11y-reset"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[reset_colors]" value="1" data-cltv-a11y-reset> Reset colors to the plugin's defaults when saving</label>
					</div>

					<div class="cltv-a11y-preview" style="<?php echo esc_attr( $preview_style ); ?>" data-position="<?php echo esc_attr( 'left' === $options['position'] ? 'left' : 'right' ); ?>" aria-label="Preview of the panel" role="img">
						<div class="cltv-a11y-preview__page" aria-hidden="true">
							<span class="cltv-a11y-preview__bar is-nav"></span>
							<span class="cltv-a11y-preview__bar is-title"></span>
							<span class="cltv-a11y-preview__bar"></span>
							<span class="cltv-a11y-preview__bar"></span>
							<span class="cltv-a11y-preview__bar is-short"></span>
							<span class="cltv-a11y-preview__block"></span>
							<span class="cltv-a11y-preview__bar"></span>
							<span class="cltv-a11y-preview__bar is-short"></span>
						</div>
						<div class="cltv-a11y-preview__panel">
							<div class="cltv-a11y-preview__head">Accessibility Options <span>Close</span></div>
							<div class="cltv-a11y-preview__body">
								<div class="cltv-a11y-preview__heading">Text Size</div>
								<div class="cltv-a11y-preview__choices"><span>Default</span><span class="is-on">Larger</span><span>Largest</span></div>
								<div class="cltv-a11y-preview__button">Read This Page</div>
								<p>A <span class="cltv-a11y-preview__link">highlighted link</span> in a sentence, and a <span class="cltv-a11y-preview__focus">focused</span> control.</p>
							</div>
						</div>
						<div class="cltv-a11y-preview__launcher"><span class="cltv-a11y-preview__icon" data-cltv-a11y-preview-icon><?php echo cltv_a11y_options_icon_svg( 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped values. ?></span><span class="cltv-a11y-preview__count">2</span></div>
						<template data-cltv-a11y-default-icon><?php echo cltv_a11y_options_icon_svg( 28, cltv_a11y_options_default_icon() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped values. ?></template>
					</div>
				</div>

				<details class="cltv-a11y-contrast"<?php echo $failing ? ' open' : ''; ?> data-cltv-a11y-contrast data-pairs="<?php echo esc_attr( wp_json_encode( $pairs ) ); ?>">
					<summary>Contrast checks</summary>
					<table class="widefat striped">
						<thead><tr><th scope="col">Pair</th><th scope="col">Ratio</th><th scope="col">Result</th></tr></thead>
						<tbody>
							<?php foreach ( $checks as $check ) : ?>
								<?php $pass = $check[1] >= $check[2]; ?>
								<tr>
									<td><?php echo esc_html( $check[0] ); ?></td>
									<td><?php echo esc_html( number_format( $check[1], 2 ) ); ?>:1</td>
									<td class="<?php echo $pass ? 'is-pass' : 'is-fail'; ?>"><?php echo $pass ? 'Passes' : esc_html( 'Too low: needs ' . $check[2] . ':1' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<p class="description">Text needs 4.5:1 and the focus ring 3:1 (WCAG 2.1 AA).</p>
				</details>
			</section>

			<section class="cltv-a11y-card cltv-a11y-card--folded" aria-labelledby="cltv-a11y-fit">
				<details<?php echo $custom_fit ? ' open' : ''; ?>>
					<summary>
						<h2 class="cltv-a11y-card__title" id="cltv-a11y-fit"><span class="dashicons dashicons-layout" aria-hidden="true"></span>Fitting the theme <span class="cltv-a11y-card__meta"><?php echo esc_html( cltv_a11y_options_fit_summary( $options ) ); ?></span></h2>
					</summary>
					<p class="cltv-a11y-card__sub">Usually left blank: the plugin picks these for the theme and plugins in use.</p>

					<label class="cltv-a11y-label" for="cltv-a11y-content">Content to enlarge</label>
					<input type="text" class="widefat code" id="cltv-a11y-content" name="<?php echo esc_attr( $name ); ?>[content_selector]" value="<?php echo esc_attr( $options['content_selector'] ); ?>" placeholder="<?php echo esc_attr( cltv_a11y_options_auto_content_selector() ); ?>" aria-describedby="cltv-a11y-content-help">
					<p class="description" id="cltv-a11y-content-help">A CSS selector for the one element Text Size enlarges: all the page content, but not the header or menus. Now using <code><?php echo esc_html( cltv_a11y_options_content_selector() ); ?></code>. It must match a single element; if it matched one inside another, the text would be enlarged twice.</p>

					<label class="cltv-a11y-label" for="cltv-a11y-read">Content to read aloud</label>
					<textarea class="widefat code" rows="3" id="cltv-a11y-read" name="<?php echo esc_attr( $name ); ?>[read_selectors]" aria-describedby="cltv-a11y-read-help"><?php echo esc_textarea( $options['read_selectors'] ); ?></textarea>
					<p class="description" id="cltv-a11y-read-help">CSS selectors, one per line, in order: Read This Page reads the first one found on the page. Leave out sidebars and menus. Now using: <code><?php echo esc_html( implode( ' → ', cltv_a11y_options_read_selectors() ) ); ?></code></p>
				</details>
			</section>

			<section class="cltv-a11y-card" id="updates" aria-labelledby="cltv-a11y-updates">
				<h2 class="cltv-a11y-card__title" id="cltv-a11y-updates"><span class="dashicons dashicons-update" aria-hidden="true"></span>Updates
					<?php if ( $token_const ) : ?>
						<span class="cltv-a11y-tag is-good">Automatic · token in wp-config.php</span>
					<?php elseif ( $token_saved ) : ?>
						<span class="cltv-a11y-tag is-good">Automatic · token saved</span>
					<?php else : ?>
						<span class="cltv-a11y-tag is-good">Automatic</span>
					<?php endif; ?>
				</h2>
				<p class="cltv-a11y-card__sub"><a href="<?php echo esc_url( $repo_url ); ?>"><?php echo esc_html( preg_replace( '#^https://#', '', $repo_url ) ); ?></a></p>

				<details class="cltv-a11y-steps"<?php echo $token_saved ? ' open' : ''; ?>>
					<summary>Optional GitHub token</summary>
					<p>New versions show on the Plugins page and Dashboard &gt; Updates with nothing to set up. A token is only worth adding on a server that hosts many sites: GitHub allows 60 checks an hour per server without one, and each site checks about twice a day.</p>

					<?php if ( $token_const ) : ?>
						<p>The token in wp-config.php (<code>CLTV_A11Y_OPTIONS_GITHUB_TOKEN</code>) is used instead of any token saved here.</p>
					<?php else : ?>
						<label class="cltv-a11y-label" for="cltv-a11y-token"><?php echo $token_saved ? 'Replace the token' : 'GitHub token'; ?></label>
						<input type="password" class="widefat code cltv-a11y-token" id="cltv-a11y-token" name="<?php echo esc_attr( $name ); ?>[github_token]" value="" autocomplete="off" spellcheck="false" placeholder="github_pat_…" aria-describedby="cltv-a11y-token-help">
						<p class="description" id="cltv-a11y-token-help">
							<?php echo $token_saved ? 'A token is saved. It is never shown again; paste a new one to replace it.' : 'Saved with the rest of the settings.'; ?>
						</p>
						<?php if ( $token_saved ) : ?>
							<label class="cltv-a11y-reset"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[remove_github_token]" value="1"> Remove the saved token</label>
						<?php endif; ?>
					<?php endif; ?>

					<p><strong>To make one:</strong></p>
					<ol>
						<li>Sign in to any GitHub account and open <a href="<?php echo esc_url( $token_url ); ?>" target="_blank" rel="noopener noreferrer">New fine-grained token<span class="screen-reader-text"> (opens in a new tab)</span></a>.</li>
						<li><strong>Token name:</strong> the site, for example <code><?php echo esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ); ?> accessibility updates</code>. Pick the longest expiration offered.</li>
						<li><strong>Repository access:</strong> Public repositories (read-only). Add no permissions.</li>
						<li>Click <strong>Generate token</strong>, copy it, paste it above and click <strong>Save changes</strong>.</li>
					</ol>
					<p>To keep it out of the database instead, put <code>define( 'CLTV_A11Y_OPTIONS_GITHUB_TOKEN', 'github_pat_…' );</code> in wp-config.php.</p>
				</details>
			</section>

			<div class="cltv-a11y-savebar">
				<span class="cltv-a11y-savebar__note" data-cltv-a11y-dirty aria-live="polite"></span>
				<?php submit_button( 'Save changes', 'primary', 'submit', false ); ?>
			</div>
		</form>
	</div>
	<?php
}
