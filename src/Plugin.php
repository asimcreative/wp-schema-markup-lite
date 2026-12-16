<?php
/**
 * Plugin bootstrap.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite;

use AsimSaleem\SchemaMarkupLite\Admin\PostMeta;
use AsimSaleem\SchemaMarkupLite\Admin\SettingsPage;
use AsimSaleem\SchemaMarkupLite\Blocks\FaqBlock;

defined( 'ABSPATH' ) || exit;

/**
 * Wires everything together.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Boot on plugins_loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

		( new Output() )->register();
		( new PostMeta() )->register();
		( new FaqBlock() )->register();
		( new WooCommerce() )->register();

		if ( is_admin() ) {
			( new SettingsPage() )->register();
		}
	}

	/**
	 * Effective settings: stored values merged over defaults, then the
	 * "wpsml_settings" filter. The result is sanitized again.
	 *
	 * @return array<string, mixed>
	 */
	public static function settings() {
		$settings = Settings::from_storage( get_option( Settings::OPTION, array() ) );

		/**
		 * Filter the effective settings, for example to set the business
		 * details from code on a multisite network.
		 *
		 * @param array<string, mixed> $settings Settings.
		 */
		$filtered = apply_filters( 'wpsml_settings', $settings );

		return Settings::from_storage( is_array( $filtered ) ? $filtered : $settings );
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'wp-schema-markup-lite', false, dirname( plugin_basename( WPSML_FILE ) ) . '/languages' );
	}
}
