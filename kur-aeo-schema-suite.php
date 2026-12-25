<?php
/**
 * Plugin Name:       KUR AEO & JSON-LD Schema Suite
 * Plugin URI:        https://khalilurrehman.com/
 * Description:       Generates a dynamic /llms.txt endpoint and clean JSON-LD structured data for Answer Engine Optimization (AEO).
 * Version:           1.1.0
 * Requires at least: 6.2
 * Requires PHP:      8.0
 * Author:            Khalil Ur Rehman
 * Author URI:        https://khalilurrehman.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kur-aeo-schema
 *
 * @package KUR_AEO_Schema
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KUR_AEO_VERSION', '1.1.0' );
define( 'KUR_AEO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'KUR_AEO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once KUR_AEO_PLUGIN_DIR . 'includes/class-kur-aeo-settings.php';
require_once KUR_AEO_PLUGIN_DIR . 'includes/class-kur-aeo-llms.php';
require_once KUR_AEO_PLUGIN_DIR . 'includes/class-kur-aeo-schema.php';

/**
 * Convert WordPress-formatted text into clean, single-line plain text.
 *
 * Tags are removed and HTML entities decoded, so the result must be escaped
 * again (or JSON encoded with JSON_HEX_TAG) wherever it is printed as HTML.
 *
 * @param string $text Text that may contain HTML or entities.
 * @return string
 */
function kur_aeo_plain_text( $text ) {
	$text = wp_strip_all_tags( (string) $text );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * Initialize plugin modules.
 *
 * @return void
 */
function kur_aeo_init_plugin() {
	new KUR_AEO_Settings();
	new KUR_AEO_LLMS();
	new KUR_AEO_Schema();
}
add_action( 'plugins_loaded', 'kur_aeo_init_plugin' );

/**
 * Register rewrite rules on plugin activation.
 *
 * @return void
 */
function kur_aeo_activate_plugin() {
	KUR_AEO_LLMS::add_rewrite_rules();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'kur_aeo_activate_plugin' );

/**
 * Drop stored rewrite rules on plugin deactivation.
 *
 * The /llms.txt rule is already registered for this request, so flushing now
 * would save it again. WordPress rebuilds the rules on the next request.
 *
 * @return void
 */
function kur_aeo_deactivate_plugin() {
	delete_option( 'rewrite_rules' );
}
register_deactivation_hook( __FILE__, 'kur_aeo_deactivate_plugin' );
