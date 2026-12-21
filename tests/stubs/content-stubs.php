<?php
/**
 * Minimal WordPress and WooCommerce stubs for reading posts and products.
 * Load them only in tests that run in a separate process.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

require_once __DIR__ . '/render-stubs.php';

class WP_Post {
	public $ID           = 7;
	public $post_content = '';
}

class WC_Product {
	public $data = array();

	public function __call( $name, $args ) {
		return isset( $this->data[ $name ] ) ? $this->data[ $name ] : '';
	}

	public function get_gallery_image_ids() {
		return array();
	}
}

/**
 * Like the real class: date() formats in the store's time zone.
 */
class WC_DateTime extends DateTime {
	public function date( $format ) {
		return $this->format( $format );
	}
}

function post_password_required( $post = null ) {
	return ! empty( $GLOBALS['wpsml_test_locked'] );
}

function has_block( $name, $post ) {
	return false !== strpos( $post->post_content, '<!-- wp:' . $name );
}

function parse_blocks( $content ) {
	preg_match( '/<!-- wp:(\S+) (.+) \/-->/', $content, $m );
	return array(
		array(
			'blockName' => $m[1],
			'attrs'     => json_decode( $m[2], true ),
		),
	);
}

function is_singular() {
	return true;
}

function get_queried_object_id() {
	return 7;
}

function wc_get_product() {
	return $GLOBALS['wpsml_test_product'];
}

function get_permalink() {
	return 'https://example.com/product/lawn-suit/';
}

function get_woocommerce_currency() {
	return 'PKR';
}

function wc_get_price_to_display( $product ) {
	return (float) $product->get_price();
}

function taxonomy_exists() {
	return false;
}

function apply_filters( $hook, $value ) {
	return $value;
}
