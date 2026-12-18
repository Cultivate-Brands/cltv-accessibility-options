<?php
/*
  Plugin Name: Cltv Accessibility Options
  Plugin URI: https://github.com/Cultivate-Brands/cltv-accessibility-options
  Update URI: https://github.com/Cultivate-Brands/cltv-accessibility-options
  Author: Cultivate Brands
  Version: 1.2.3
  Requires at least: 6.0
  Requires PHP: 7.4
  Description: A panel of visitor display preferences (text size, spacing, readable font, high contrast, color blindness mode, highlighted links) and Read Aloud, using the browser's built-in speech. Settings > Accessibility Options. Deactivate to remove it completely.
  Text Domain: cltv-accessibility-options
  License: GPL-2.0-or-later
  License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLTV_A11Y_OPTIONS_VERSION', '1.2.3' );
define( 'CLTV_A11Y_OPTIONS_FILE', __FILE__ );
define( 'CLTV_A11Y_OPTIONS_URL', plugin_dir_url( __FILE__ ) );
define( 'CLTV_A11Y_OPTIONS_DIR', plugin_dir_path( __FILE__ ) );
define( 'CLTV_A11Y_OPTIONS_REPO', 'Cultivate-Brands/cltv-accessibility-options' );

require_once CLTV_A11Y_OPTIONS_DIR . 'includes/settings.php';
require_once CLTV_A11Y_OPTIONS_DIR . 'includes/icon.php';
require_once CLTV_A11Y_OPTIONS_DIR . 'includes/render.php';
require_once CLTV_A11Y_OPTIONS_DIR . 'includes/updates.php';

register_activation_hook( __FILE__, 'cltv_a11y_options_activate' );
