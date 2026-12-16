<?php
/**
 * Product node builder (WooCommerce).
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Builds a Product with an Offer (simple products) or an AggregateOffer
 * (variable products with a price range). Takes plain data so it does not
 * depend on WooCommerce classes.
 */
final class Product {

	/**
	 * WooCommerce stock statuses mapped to schema.org ItemAvailability.
	 *
	 * @return array<string, string>
	 */
	public static function availability_map() {
		return array(
			'instock'     => 'InStock',
			'outofstock'  => 'OutOfStock',
			'onbackorder' => 'BackOrder',
			'preorder'    => 'PreOrder',
		);
	}

	/**
	 * Full availability URL for a WooCommerce stock status or schema name.
	 *
	 * @param string $status Stock status, e.g. "instock" or "InStock".
	 * @return string
	 */
	public static function availability( $status ) {
		$map    = self::availability_map();
		$status = (string) $status;
		if ( isset( $map[ strtolower( $status ) ] ) ) {
			return 'https://schema.org/' . $map[ strtolower( $status ) ];
		}
		if ( in_array( $status, $map, true ) ) {
			return 'https://schema.org/' . $status;
		}
		return 'https://schema.org/InStock';
	}

	/**
	 * Price as a plain decimal string: "1,499.00" and "Rs 1499" become "1499.00".
	 *
	 * @param mixed $price Raw price.
	 * @return string Empty string when not a number.
	 */
	public static function price( $price ) {
		if ( is_int( $price ) || is_float( $price ) ) {
			$number = (float) $price;
		} elseif ( is_string( $price ) ) {
			// First number in the string, so "Rs. 1,499" does not read as ".1499".
			if ( ! preg_match( '/(-?)\s*(\d[\d,]*(?:\.\d+)?)/', $price, $m ) ) {
				return '';
			}
			$number = (float) ( $m[1] . str_replace( ',', '', $m[2] ) );
		} else {
			return '';
		}
		if ( $number < 0 ) {
			return '';
		}
		return number_format( $number, 2, '.', '' );
	}

	/**
	 * Build the node.
	 *
	 * Keys: name, url, sku, gtin, description, images (list), brand,
	 * price, low_price, high_price, offer_count, currency, availability,
	 * price_valid_until, rating_value, review_count, seller_id, condition.
	 *
	 * @param array<string, mixed> $product Product data.
	 * @return array<string, mixed>|null Null without a name, URL or any offer/rating.
	 */
	public static function build( array $product ) {
		$url  = isset( $product['url'] ) ? Text::url( $product['url'] ) : '';
		$name = isset( $product['name'] ) ? Text::plain( $product['name'], 200 ) : '';
		if ( '' === $url || '' === $name ) {
			return null;
		}

		$node = array(
			'@type' => 'Product',
			'@id'   => Ids::page( $url, 'product' ),
			'name'  => $name,
			'url'   => $url,
		);

		if ( ! empty( $product['description'] ) ) {
			$node['description'] = Text::plain( $product['description'], 5000 );
		}
		if ( ! empty( $product['sku'] ) ) {
			$node['sku'] = Text::plain( $product['sku'], 100 );
		}
		if ( ! empty( $product['gtin'] ) && preg_match( '/^\d{8,14}$/', (string) $product['gtin'] ) ) {
			$node['gtin'] = (string) $product['gtin'];
		}
		if ( ! empty( $product['images'] ) && is_array( $product['images'] ) ) {
			$images = array_values( array_unique( array_filter( array_map( array( Text::class, 'url' ), $product['images'] ) ) ) );
			if ( $images ) {
				$node['image'] = $images;
			}
		}
		if ( ! empty( $product['brand'] ) ) {
			$node['brand'] = array(
				'@type' => 'Brand',
				'name'  => Text::plain( $product['brand'], 100 ),
			);
		}

		$offer = self::offer( $product, $url );
		if ( null !== $offer ) {
			$node['offers'] = $offer;
		}

		$rating = isset( $product['rating_value'] ) ? (float) $product['rating_value'] : 0.0;
		$count  = isset( $product['review_count'] ) ? (int) $product['review_count'] : 0;
		if ( $rating > 0 && $count > 0 ) {
			$node['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => round( min( $rating, 5.0 ), 2 ),
				'reviewCount' => $count,
				'bestRating'  => 5,
				'worstRating' => 1,
			);
		}

		if ( ! isset( $node['offers'] ) && ! isset( $node['aggregateRating'] ) ) {
			// Google requires offers, review or aggregateRating.
			return null;
		}

		return $node;
	}

	/**
	 * Offer or AggregateOffer.
	 *
	 * @param array<string, mixed> $product Product data.
	 * @param string               $url     Product URL.
	 * @return array<string, mixed>|null
	 */
	private static function offer( array $product, $url ) {
		$currency = isset( $product['currency'] ) && preg_match( '/^[A-Za-z]{3}$/', (string) $product['currency'] )
			? strtoupper( $product['currency'] )
			: 'PKR';
		$low      = isset( $product['low_price'] ) ? self::price( $product['low_price'] ) : '';
		$high     = isset( $product['high_price'] ) ? self::price( $product['high_price'] ) : '';
		$price    = isset( $product['price'] ) ? self::price( $product['price'] ) : '';

		$availability = self::availability( isset( $product['availability'] ) ? $product['availability'] : 'instock' );

		if ( '' !== $low && '' !== $high && (float) $low < (float) $high ) {
			$offer = array(
				'@type'         => 'AggregateOffer',
				'lowPrice'      => $low,
				'highPrice'     => $high,
				'priceCurrency' => $currency,
				'availability'  => $availability,
				'url'           => $url,
			);
			if ( ! empty( $product['offer_count'] ) ) {
				$offer['offerCount'] = (int) $product['offer_count'];
			}
		} else {
			if ( '' === $price ) {
				$price = '' !== $low ? $low : '';
			}
			if ( '' === $price ) {
				return null;
			}
			$offer = array(
				'@type'         => 'Offer',
				'price'         => $price,
				'priceCurrency' => $currency,
				'availability'  => $availability,
				'url'           => $url,
				'itemCondition' => 'https://schema.org/' . ( isset( $product['condition'] ) && in_array( $product['condition'], array( 'NewCondition', 'UsedCondition', 'RefurbishedCondition', 'DamagedCondition' ), true ) ? $product['condition'] : 'NewCondition' ),
			);
		}

		if ( ! empty( $product['price_valid_until'] ) ) {
			$until = Dates::date( $product['price_valid_until'] );
			if ( '' !== $until ) {
				$offer['priceValidUntil'] = $until;
			}
		}
		if ( ! empty( $product['seller_id'] ) ) {
			$offer['seller'] = Ids::ref( (string) $product['seller_id'] );
		}

		return $offer;
	}
}
