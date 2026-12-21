<?php
/**
 * WooCommerce integration: Product data for the graph.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite;

defined( 'ABSPATH' ) || exit;

/**
 * Adds product data to the context on single product pages and, if asked,
 * stops WooCommerce from printing its own Product markup so search engines
 * do not see two different Product entities.
 */
final class WooCommerce {

	/**
	 * Register hooks. Safe to call without WooCommerce: nothing happens then.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'wpsml_context', array( $this, 'add_product' ), 5, 2 );
		add_action( 'init', array( $this, 'maybe_replace_wc_markup' ) );
	}

	/**
	 * Remove WooCommerce's own Product JSON-LD when ours replaces it.
	 *
	 * @return void
	 */
	public function maybe_replace_wc_markup() {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}
		$settings = Plugin::settings();
		if ( $settings['product'] && $settings['product_replace_wc'] ) {
			// An empty array has no @type, so WC_Structured_Data::set_data() discards it.
			add_filter( 'woocommerce_structured_data_product', '__return_empty_array' );
		}
	}

	/**
	 * Add product data on single product pages.
	 *
	 * @param array $context  Context.
	 * @param array $settings Settings.
	 * @return array
	 */
	public function add_product( $context, $settings ) {
		if ( empty( $settings['product'] ) || ! function_exists( 'wc_get_product' ) || ! is_singular( 'product' ) ) {
			return $context;
		}
		if ( post_password_required( get_queried_object_id() ) ) {
			// Price, description and images are hidden behind the password form.
			$context['article'] = array();
			return $context;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( $product instanceof \WC_Product ) {
			$context['product'] = self::product_data( $product, (string) $settings['product_brand'] );
			// Product pages get Product markup, not Article markup.
			$context['article'] = array();
		}
		return $context;
	}

	/**
	 * Plain data for Product::build().
	 *
	 * @param \WC_Product $product        Product.
	 * @param string      $brand_taxonomy Brand taxonomy or attribute (e.g. "pa_brand"); empty for WooCommerce Brands.
	 * @return array<string, mixed>
	 */
	public static function product_data( $product, $brand_taxonomy = '' ) {
		$images = array();
		$ids    = array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) );
		foreach ( array_filter( $ids ) as $id ) {
			$url = wp_get_attachment_image_url( $id, 'full' );
			if ( $url ) {
				$images[] = $url;
			}
		}

		$data = array(
			'name'         => $product->get_name(),
			'url'          => get_permalink( $product->get_id() ),
			'sku'          => $product->get_sku(),
			'description'  => wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : $product->get_description() ),
			'images'       => $images,
			'brand'        => self::brand( $product, $brand_taxonomy ),
			'currency'     => get_woocommerce_currency(),
			'availability' => $product->get_stock_status(),
			'rating_value' => (float) $product->get_average_rating(),
			'review_count' => (int) $product->get_review_count(),
		);

		if ( method_exists( $product, 'get_global_unique_id' ) ) {
			$data['gtin'] = (string) $product->get_global_unique_id();
		}

		if ( $product->is_type( 'variable' ) ) {
			$data['low_price']   = wc_get_price_to_display( $product, array( 'price' => $product->get_variation_price( 'min' ) ) );
			$data['high_price']  = wc_get_price_to_display( $product, array( 'price' => $product->get_variation_price( 'max' ) ) );
			$data['offer_count'] = count( $product->get_children() );
		} elseif ( '' !== (string) $product->get_price() ) {
			$data['price'] = wc_get_price_to_display( $product );
		}

		$sale_end = $product->get_date_on_sale_to();
		if ( $sale_end && $product->is_on_sale() ) {
			// The day in the store's time zone; a timestamp would be read as UTC and can be a day off.
			$data['price_valid_until'] = $sale_end->date( 'Y-m-d' );
		}

		/**
		 * Filter the product data before the Product node is built.
		 *
		 * @param array       $data    Product data.
		 * @param \WC_Product $product Product.
		 */
		return (array) apply_filters( 'wpsml_product_data', $data, $product );
	}

	/**
	 * Brand name from WooCommerce Brands, a chosen taxonomy, or an attribute.
	 *
	 * @param \WC_Product $product  Product.
	 * @param string      $taxonomy Taxonomy or attribute name.
	 * @return string
	 */
	private static function brand( $product, $taxonomy ) {
		$taxonomy = '' !== $taxonomy ? $taxonomy : 'product_brand';
		if ( taxonomy_exists( $taxonomy ) ) {
			$terms = get_the_terms( $product->get_id(), $taxonomy );
			if ( is_array( $terms ) && $terms ) {
				return $terms[0]->name;
			}
		}
		$attribute = $product->get_attribute( $taxonomy );
		return is_string( $attribute ) ? trim( explode( ',', $attribute )[0] ) : '';
	}
}
