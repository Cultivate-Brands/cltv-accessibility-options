<?php
/*
  Plugin Name: Cltv Accessibility Options
  Plugin URI:
  Author: Cultivatebrands
  Version: 1.1.1
  Description: A panel of visitor display preferences (text size, spacing, readable font, high contrast, color blindness mode, highlighted links) and Read Aloud, using the browser's built-in speech. Settings > Accessibility Options. Deactivate to remove it completely.
  Text Domain: cltv-accessibility-options
  License: commercial
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLTV_A11Y_OPTIONS_VERSION', '1.1.1' );
define( 'CLTV_A11Y_OPTIONS_FILE', __FILE__ );
define( 'CLTV_A11Y_OPTIONS_URL', plugin_dir_url( __FILE__ ) );
define( 'CLTV_A11Y_OPTIONS_DIR', plugin_dir_path( __FILE__ ) );

require_once CLTV_A11Y_OPTIONS_DIR . 'includes/settings.php';
require_once CLTV_A11Y_OPTIONS_DIR . 'includes/render.php';

register_activation_hook( __FILE__, 'cltv_a11y_options_activate' );
