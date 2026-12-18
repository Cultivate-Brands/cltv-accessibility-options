<?php
/**
 * Updates from the public GitHub repository, through Plugin Update Checker
 * (vendor/plugin-update-checker, MIT). A release is a GitHub release whose
 * tag is the version (v1.2.2) with the built zip attached as an asset; see
 * .github/workflows/release.yml and the readme.
 *
 * No token is needed. An optional one (Settings > Accessibility Options >
 * Updates, or CLTV_A11Y_OPTIONS_GITHUB_TOKEN in wp-config.php) raises
 * GitHub's limit on checks, for servers that host many sites.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		// Checked from admin screens and WordPress's scheduled update checks only.
		if ( ! is_admin() && ! wp_doing_cron() ) {
			return;
		}

		require_once CLTV_A11Y_OPTIONS_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';

		$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
			'https://github.com/' . CLTV_A11Y_OPTIONS_REPO . '/',
			CLTV_A11Y_OPTIONS_FILE,
			'cltv-accessibility-options'
		);

		$token = cltv_a11y_options_github_token();

		if ( '' !== $token ) {
			$checker->setAuthentication( $token );
		}

		$checker->getVcsApi()->enableReleaseAssets( '/cltv-accessibility-options\.zip$/i' );
	}
);
