<?php
/**
 * Plugin Name: Castellers API
 * Description: Shows the upcoming events and the past results of a colla castellera from the castellscat.cat API, using shortcodes. Configure it under Settings → Castellers API.
 * Version: 1.5.0
 * Requires at least: 5.3
 * Requires PHP: 7.4
 * Text Domain: castellers-api
 * Domain Path: /languages
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 *
 * SPDX-License-Identifier: MIT
 *
 * AI assistance: this plugin was developed with the assistance of Claude, an AI assistant made by Anthropic.
 * Review and test it before using it in production. See README.md (English) and README.ca.md (Català).
 *
 * Optional wp-config.php constants (each one overrides the matching field on the settings page):
 *   define( 'CCCC_API_TOKEN_ID',    '...' );
 *   define( 'CCCC_API_TOKEN_KEY',   '...' );
 *   define( 'CCCC_API_COLLA_ID',    46 );
 *   define( 'CCCC_API_OWN_NAME',    'Castellers de Badalona' );
 *   define( 'CCCC_API_SHORT_NAMES', true );
 *
 * Reserved internal constants: CCCC_API_VERSION, CCCC_API_FILE, CCCC_API_DIR.
 */

defined( 'ABSPATH' ) || exit;

define( 'CCCC_API_VERSION', '1.5.0' );
define( 'CCCC_API_FILE', __FILE__ );
define( 'CCCC_API_DIR', plugin_dir_path( __FILE__ ) );

// Shared code (used by both the public and the admin side).
require_once CCCC_API_DIR . 'includes/class-cccc-settings.php';
require_once CCCC_API_DIR . 'includes/class-cccc-format.php';
require_once CCCC_API_DIR . 'includes/class-cccc-client.php';

// Public-facing code. Always loaded: shortcodes can also be rendered during admin-ajax.php,
// REST and page-builder preview requests, where is_admin() or similar checks would hide them.
require_once CCCC_API_DIR . 'public/class-cccc-shortcodes.php';

/**
 * Loads the translations from /languages (English is the source language; Catalan is bundled).
 * Hooked to init, as WordPress recommends, so the right locale (site or user) is already known.
 */
function cccc_api_load_textdomain() {
	load_plugin_textdomain( 'castellers-api', false, dirname( plugin_basename( CCCC_API_FILE ) ) . '/languages' );
}
add_action( 'init', 'cccc_api_load_textdomain' );

function cccc_api_boot() {
	CCCC_Shortcodes::register();

	// Admin-only code is loaded only in the dashboard.
	if ( is_admin() ) {
		require_once CCCC_API_DIR . 'admin/class-cccc-admin.php';
		CCCC_Admin::register();
	}
}
add_action( 'plugins_loaded', 'cccc_api_boot' );
