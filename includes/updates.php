<?php
/**
 * Updates from the private GitHub repository, through Plugin Update Checker
 * (vendor/plugin-update-checker, MIT). A release is a GitHub release whose
 * tag is the version (v1.2.1) with the built zip attached as an asset; see
 * .github/workflows/release.yml and the readme.
 *
 * Without a token the checker isn't started, so a site with no token makes no
 * requests to GitHub at all.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		$token = cltv_a11y_options_github_token();

		// Checked from admin screens and WordPress's scheduled update checks only.
		if ( '' === $token || ( ! is_admin() && ! wp_doing_cron() ) ) {
			return;
		}

		require_once CLTV_A11Y_OPTIONS_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';

		$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
			'https://github.com/' . CLTV_A11Y_OPTIONS_REPO . '/',
			CLTV_A11Y_OPTIONS_FILE,
			'cltv-accessibility-options'
		);

		$checker->setAuthentication( $token );
		$checker->getVcsApi()->enableReleaseAssets( '/cltv-accessibility-options\.zip$/i' );
	}
);

/**
 * A reminder on the Plugins page while no token is set.
 */
add_action(
	'after_plugin_row_' . plugin_basename( CLTV_A11Y_OPTIONS_FILE ),
	function () {
		if ( '' !== cltv_a11y_options_github_token() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$url = admin_url( 'options-general.php?page=cltv-accessibility-options#updates' );
		printf(
			'<tr class="plugin-update-tr active"><td colspan="4" class="plugin-update colspanchange"><div class="update-message notice inline notice-warning notice-alt"><p>Automatic updates are off until a GitHub token is added. <a href="%s">Add a token</a>.</p></div></td></tr>',
			esc_url( $url )
		);
	}
);
