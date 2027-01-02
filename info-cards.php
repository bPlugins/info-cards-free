<?php
/**
 * Plugin Name:       Info Cards
 * Description:       Create beautiful cards with text and image.
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Version:           3.0.8
 * Author:            bPlugins
 * Author URI:        https://bplugins.com
 * Plugin URI:        https://wordpress.org/plugins/info-cards/
 * License:           GPLv3 or later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       info-cards
 *
 * @package InfoCards
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Whether Info Cards Pro is active on this site (single site or network-wide).
 * Pro replaces this free plugin and registers the same block, post type and shortcode, so while it is
 * active the free code does not load at all. Pro defines info_cards_fs() when it loads first; the folder
 * check covers every other load order. A closure, so no global function is declared just for this check.
 */
$infocards_pro_active = ( static function () {
	if ( function_exists( 'info_cards_fs' ) ) {
		return true;
	}

	$active = (array) get_option( 'active_plugins', [] );

	if ( is_multisite() ) {
		$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', [] ) ) );
	}

	foreach ( $active as $plugin ) {
		if ( is_string( $plugin ) && 0 === strpos( $plugin, 'info-cards-pro/' ) ) {
			return true;
		}
	}

	return false;
} )();

if ( ! $infocards_pro_active && ! defined( 'INFOCARDS_VERSION' ) ) {
	define( 'INFOCARDS_VERSION', '3.0.8' );
	define( 'INFOCARDS_FILE', __FILE__ );
	define( 'INFOCARDS_DIR_URL', plugin_dir_url( __FILE__ ) );
	define( 'INFOCARDS_DIR_PATH', plugin_dir_path( __FILE__ ) );

	require_once INFOCARDS_DIR_PATH . 'includes/class-infocards-settings.php';
	require_once INFOCARDS_DIR_PATH . 'includes/class-infocards-analytics.php';
	require_once INFOCARDS_DIR_PATH . 'includes/class-infocards-rest-controller.php';
	require_once INFOCARDS_DIR_PATH . 'includes/class-infocards-plugin.php';

	new InfoCards_Settings();
	new InfoCards_Analytics();
	new InfoCards_Plugin();

	register_deactivation_hook( __FILE__, [ 'InfoCards_Analytics', 'unschedule' ] );
}
