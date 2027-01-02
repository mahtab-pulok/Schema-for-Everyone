<?php
/**
 * Plugin Name: Schema for Everyone
 * Description: A complete JSON-LD schema manager for WordPress. Add multiple schemas to any page, post, product, category or archive from one popup, auto-fill fields from page data, set Global Schemas with Display Conditions, and validate the generated code before it goes live.
 * Version: 1.67.11
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Mahtab Pulok
 * License: GPL-2.0-or-later
 * Text Domain: schema-for-everyone
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SFE_VERSION', '1.67.11' );
define( 'SFE_FILE', __FILE__ );
define( 'SFE_DIR', plugin_dir_path( __FILE__ ) );
define( 'SFE_URL', plugin_dir_url( __FILE__ ) );

require_once SFE_DIR . 'includes/class-sfe-settings.php';
require_once SFE_DIR . 'includes/class-sfe-templates.php';
require_once SFE_DIR . 'includes/class-sfe-global.php';
require_once SFE_DIR . 'includes/class-sfe-grid.php';
require_once SFE_DIR . 'includes/class-sfe-ctemplates.php';
require_once SFE_DIR . 'includes/class-sfe-rest.php';
require_once SFE_DIR . 'includes/class-sfe-output.php';
require_once SFE_DIR . 'includes/class-sfe-editors.php';
require_once SFE_DIR . 'includes/class-sfe-tools.php';

add_action( 'plugins_loaded', function () {
	SFE_Settings::init();
	SFE_Rest::init();
	SFE_Output::init();
	SFE_Editors::init();
	SFE_Tools::init();
} );

// "Settings" link next to Deactivate on the Plugins screen
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	$url = admin_url( 'options-general.php?page=' . SFE_Settings::SLUG );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">Settings</a>' );
	return $links;
} );

register_activation_hook( __FILE__, function () {
	if ( false === get_option( SFE_Settings::OPTION ) ) {
		add_option( SFE_Settings::OPTION, SFE_Settings::defaults() );
	}
} );
