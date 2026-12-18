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
 * Slant's look, as the plugin had it before these settings existed. Given to
 * installs upgraded from 1.1.x (every one of which is a Slant site), so their
 * look doesn't change.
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
 * Upgrades settings saved by 1.1.x (no schema number) to Slant's colors and
 * font, so an update never changes how an existing site looks.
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
	$font = trim( (string) cltv_a11y_options_get()['font'] );

	return '' === $font ? 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif' : $font;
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
 * The token for the private GitHub repository: the wp-config.php constant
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

function cltv_a11y_options_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$options     = cltv_a11y_options_get();
	$name        = CLTV_A11Y_OPTIONS_OPTION;
	$colors      = cltv_a11y_options_colors();
	$checks      = cltv_a11y_options_contrast_checks( $colors );
	$token_const = defined( 'CLTV_A11Y_OPTIONS_GITHUB_TOKEN' ) && CLTV_A11Y_OPTIONS_GITHUB_TOKEN;
	$token_saved = (bool) get_option( CLTV_A11Y_OPTIONS_TOKEN_OPTION, '' );
	$repo_url    = 'https://github.com/' . CLTV_A11Y_OPTIONS_REPO;
	$token_url   = 'https://github.com/settings/personal-access-tokens/new';
	$updates_url = admin_url( 'update-core.php?force-check=1' );
	?>
	<div class="wrap">
		<h1>Accessibility Options</h1>
		<p>A panel of display preferences and Read Aloud, opened from a round button in a bottom corner of every front-end page. Visitors' choices are saved in their own browser only. Deactivate the plugin to remove it completely.</p>
		<p>This is an extra on top of the site's own accessibility work, not a substitute for it: every page must still meet WCAG 2.1 AA with the panel off.</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'cltv_accessibility_options' ); ?>

			<h2>Visibility</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Show to</th>
					<td>
						<fieldset>
							<legend class="screen-reader-text">Show to</legend>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[audience]" value="admins" <?php checked( 'admins', $options['audience'] ); ?>> Administrators only (preview)</label><br>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[audience]" value="everyone" <?php checked( 'everyone', $options['audience'] ); ?>> Everyone</label>
							<p class="description">With Administrators only, signed-out visitors get nothing from the plugin at all.</p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row">Panel settings</th>
					<td>
						<fieldset>
							<legend class="screen-reader-text">Panel settings</legend>
							<?php foreach ( cltv_a11y_options_setting_labels() as $key => $label ) : ?>
								<p>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( $name . '[setting_' . $key . ']' ); ?>" value="1" <?php checked( 1, (int) $options[ 'setting_' . $key ] ); ?>>
										<strong><?php echo esc_html( $label[0] ); ?></strong>
									</label>
									<br><span class="description"><?php echo esc_html( $label[1] ); ?></span>
								</p>
							<?php endforeach; ?>
							<p class="description">A setting switched off is removed from the panel, and visitors who had it on get the default. If every setting is off, nothing shows.</p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cltv-a11y-statement-page">Accessibility statement page</label></th>
					<td>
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
						<p class="description">The panel's "About Accessibility on This Site" link. Left out when none is chosen.</p>
					</td>
				</tr>
			</table>

			<h2>Look</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Corner</th>
					<td>
						<fieldset>
							<legend class="screen-reader-text">Corner</legend>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="right" <?php checked( 'right', $options['position'] ); ?>> Bottom right</label><br>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="left" <?php checked( 'left', $options['position'] ); ?>> Bottom left</label>
							<p class="description">In either corner the button moves up above a Back to Top button or reCAPTCHA badge there.</p>
						</fieldset>
					</td>
				</tr>
				<?php foreach ( cltv_a11y_options_color_labels() as $key => $label ) : ?>
					<tr>
						<th scope="row"><label for="cltv-a11y-color-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label[0] ); ?></label></th>
						<td>
							<input type="color" id="cltv-a11y-color-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name . '[color_' . $key . ']' ); ?>" value="<?php echo esc_attr( $colors[ $key ] ); ?>" aria-describedby="cltv-a11y-color-<?php echo esc_attr( $key ); ?>-help">
							<code><?php echo esc_html( $colors[ $key ] ); ?></code>
							<p class="description" id="cltv-a11y-color-<?php echo esc_attr( $key ); ?>-help"><?php echo esc_html( $label[1] ); ?></p>
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row">Color contrast</th>
					<td>
						<table class="widefat striped" style="max-width: 640px">
							<thead><tr><th scope="col">Pair</th><th scope="col">Ratio</th><th scope="col">Result</th></tr></thead>
							<tbody>
								<?php foreach ( $checks as $check ) : ?>
									<?php $pass = $check[1] >= $check[2]; ?>
									<tr>
										<td><?php echo esc_html( $check[0] ); ?></td>
										<td><?php echo esc_html( number_format( $check[1], 2 ) ); ?>:1</td>
										<td>
											<?php if ( $pass ) : ?>
												Passes
											<?php else : ?>
												<strong style="color:#b32d2e">Too low: needs <?php echo esc_html( $check[2] ); ?>:1</strong>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
						<p class="description">Checked for the saved colors, so save to recheck. Every pair should pass.</p>
						<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[reset_colors]" value="1"> Reset all colors to the plugin's defaults when saving</label></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cltv-a11y-font">Panel font</label></th>
					<td>
						<input type="text" class="regular-text" id="cltv-a11y-font" name="<?php echo esc_attr( $name ); ?>[font]" value="<?php echo esc_attr( $options['font'] ); ?>" placeholder="system-ui, Arial, sans-serif" aria-describedby="cltv-a11y-font-help">
						<p class="description" id="cltv-a11y-font-help">A CSS font list using a font the site already loads, for example <code>'Lexend', Arial, sans-serif</code>. Blank uses the device's own interface font. The panel never loads a font itself.</p>
					</td>
				</tr>
			</table>

			<h2>Fitting the theme</h2>
			<p>Usually left blank: the plugin picks these for the theme and plugins in use.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cltv-a11y-content">Content to enlarge</label></th>
					<td>
						<input type="text" class="regular-text code" id="cltv-a11y-content" name="<?php echo esc_attr( $name ); ?>[content_selector]" value="<?php echo esc_attr( $options['content_selector'] ); ?>" placeholder="<?php echo esc_attr( cltv_a11y_options_auto_content_selector() ); ?>" aria-describedby="cltv-a11y-content-help">
						<p class="description" id="cltv-a11y-content-help">A CSS selector for the one element Text Size enlarges: all the page content, but not the header or menus. Now using <code><?php echo esc_html( cltv_a11y_options_content_selector() ); ?></code>. It must match a single element; if it matched one inside another, the text would be enlarged twice.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cltv-a11y-read">Content to read aloud</label></th>
					<td>
						<textarea class="large-text code" rows="3" id="cltv-a11y-read" name="<?php echo esc_attr( $name ); ?>[read_selectors]" aria-describedby="cltv-a11y-read-help"><?php echo esc_textarea( $options['read_selectors'] ); ?></textarea>
						<p class="description" id="cltv-a11y-read-help">CSS selectors, one per line, in order: Read This Page reads the first one found on the page. Leave out sidebars and menus. Now using: <code><?php echo esc_html( implode( ' → ', cltv_a11y_options_read_selectors() ) ); ?></code></p>
					</td>
				</tr>
			</table>

			<h2 id="updates">Updates</h2>
			<p>Updates come from the private GitHub repository <a href="<?php echo esc_url( $repo_url ); ?>"><?php echo esc_html( CLTV_A11Y_OPTIONS_REPO ); ?></a> and show on the Plugins page like any other plugin update. Because the repository is private, this site needs a read-only GitHub token to see them.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Token</th>
					<td>
						<?php if ( $token_const ) : ?>
							<p><strong>Set in wp-config.php</strong> (<code>CLTV_A11Y_OPTIONS_GITHUB_TOKEN</code>). It is used instead of any token saved here.</p>
						<?php elseif ( $token_saved ) : ?>
							<p><strong>A token is saved.</strong> It is never shown again. Paste a new one below to replace it.</p>
						<?php else : ?>
							<p><strong>No token yet</strong>, so this site can't check for updates.</p>
						<?php endif; ?>

						<?php if ( ! $token_const ) : ?>
							<p>
								<label for="cltv-a11y-token" class="screen-reader-text">GitHub token</label>
								<input type="password" class="regular-text code" id="cltv-a11y-token" name="<?php echo esc_attr( $name ); ?>[github_token]" value="" autocomplete="off" spellcheck="false" placeholder="github_pat_…">
							</p>
							<?php if ( $token_saved ) : ?>
								<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[remove_github_token]" value="1"> Remove the saved token</label></p>
							<?php endif; ?>
						<?php endif; ?>

						<details<?php echo ( $token_const || $token_saved ) ? '' : ' open'; ?>>
							<summary><strong>How to make a token (about 2 minutes)</strong></summary>
							<ol>
								<li>Sign in to GitHub as someone in the <strong>Cultivate-Brands</strong> organization and open <a href="<?php echo esc_url( $token_url ); ?>" target="_blank" rel="noopener noreferrer">New fine-grained token<span class="screen-reader-text"> (opens in a new tab)</span></a>.</li>
								<li><strong>Token name:</strong> the site, for example <code><?php echo esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ); ?> accessibility updates</code>.</li>
								<li><strong>Expiration:</strong> pick the longest your organization allows, and note the date: updates stop when it expires.</li>
								<li><strong>Resource owner:</strong> Cultivate-Brands.</li>
								<li><strong>Repository access:</strong> Only select repositories, then choose <code><?php echo esc_html( CLTV_A11Y_OPTIONS_REPO ); ?></code>.</li>
								<li><strong>Permissions:</strong> under Repository permissions set <strong>Contents</strong> to <strong>Read-only</strong>. Nothing else (Metadata: Read-only is added by GitHub on its own).</li>
								<li>Click <strong>Generate token</strong>, copy it (it starts with <code>github_pat_</code>), paste it above and click <strong>Save Changes</strong>. If the organization asks an owner to approve tokens, it works once approved.</li>
								<li>To check it, open <a href="<?php echo esc_url( $updates_url ); ?>">Dashboard &gt; Updates</a>: a newer release shows there and on the Plugins page.</li>
							</ol>
							<p>The token can only read this one repository. To keep it out of the database instead, put <code>define( 'CLTV_A11Y_OPTIONS_GITHUB_TOKEN', 'github_pat_…' );</code> in wp-config.php.</p>
						</details>
					</td>
				</tr>
				<tr>
					<th scope="row">Installed version</th>
					<td><?php echo esc_html( CLTV_A11Y_OPTIONS_VERSION ); ?></td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
