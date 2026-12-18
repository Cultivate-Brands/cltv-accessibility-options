<?php
/**
 * Settings > Accessibility Options: who sees the panel, which settings it
 * offers, and the optional accessibility statement link. Stored in one option,
 * cltv_accessibility_options, through the WordPress Settings API.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLTV_A11Y_OPTIONS_OPTION = 'cltv_accessibility_options';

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
		'vision'   => array( 'Color blindness mode', 'Greens become blues so they are never confused with red or coral.' ),
		'links'    => array( 'Highlight links and focus', 'A yellow highlight behind every text link and a thicker keyboard focus ring.' ),
		'read'     => array( 'Read Aloud', 'Reads the page, or a clicked paragraph, aloud using the browser\'s built-in speech. Hidden in browsers without speech support.' ),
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
		'audience'       => 'admins',
		'statement_page' => 0,
	);
	foreach ( array_keys( cltv_a11y_options_setting_labels() ) as $key ) {
		$defaults[ 'setting_' . $key ] = 1;
	}

	$saved = get_option( CLTV_A11Y_OPTIONS_OPTION, array() );

	return array_merge( $defaults, is_array( $saved ) ? $saved : array() );
}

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
 * @param mixed $input
 * @return array
 */
function cltv_a11y_options_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	$clean = array(
		'audience'       => ( isset( $input['audience'] ) && 'everyone' === $input['audience'] ) ? 'everyone' : 'admins',
		'statement_page' => isset( $input['statement_page'] ) ? absint( $input['statement_page'] ) : 0,
	);

	foreach ( array_keys( cltv_a11y_options_setting_labels() ) as $key ) {
		$clean[ 'setting_' . $key ] = empty( $input[ 'setting_' . $key ] ) ? 0 : 1;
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

/**
 * The settings screen.
 */
function cltv_a11y_options_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$options = cltv_a11y_options_get();
	$name    = CLTV_A11Y_OPTIONS_OPTION;
	?>
	<div class="wrap">
		<h1>Accessibility Options</h1>
		<p>A panel of display preferences and Read Aloud, opened from a round button at the bottom right of every front-end page. Visitors' choices are saved in their own browser only. Deactivate the plugin to remove it completely.</p>
		<p>This is an extra on top of the site's own accessibility work, not a substitute for it: every page must still meet WCAG 2.1 AA with the panel off.</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'cltv_accessibility_options' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Show to</th>
					<td>
						<fieldset>
							<legend class="screen-reader-text">Show to</legend>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[audience]" value="admins" <?php checked( 'admins', $options['audience'] ); ?>> Administrators only (preview)</label><br>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[audience]" value="everyone" <?php checked( 'everyone', $options['audience'] ); ?>> Everyone</label>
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
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
