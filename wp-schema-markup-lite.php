<?php
/**
 * Plugin Name:       WP Schema Markup Lite
 * Plugin URI:        https://github.com/asimcreative/wp-schema-markup-lite
 * Description:       Lightweight JSON-LD schema markup: Organization or LocalBusiness with Pakistani address fields, WebSite with a sitelinks search box, Article / BlogPosting, BreadcrumbList, an FAQ block and WooCommerce Product basics, in one connected graph.
 * Version:           1.0.2
 * Requires at least: 6.6
 * Tested up to:      7.2
 * Requires PHP:      7.4
 * Author:            Muhammad Asim Saleem
 * Author URI:        https://www.asimsaleem.dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-schema-markup-lite
 * Domain Path:       /languages
 * WC requires at least: 9.0
 * WC tested up to:   10.4
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WPSML_VERSION' ) ) {
	return;
}

define( 'WPSML_VERSION', '1.0.2' );
define( 'WPSML_FILE', __FILE__ );
define( 'WPSML_DIR', __DIR__ . '/' );

/*
 * Small PSR-4 autoloader for the plugin's own classes. Composer is only used
 * for development tooling, so the plugin runs without a vendor directory.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'AsimSaleem\\SchemaMarkupLite\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = WPSML_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

add_action( 'plugins_loaded', array( \AsimSaleem\SchemaMarkupLite\Plugin::class, 'boot' ) );

/*
 * Declare compatibility with WooCommerce High-Performance Order Storage.
 * The plugin never reads or writes orders.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
