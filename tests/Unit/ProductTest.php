<?php
/**
 * Product builder tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\Product;
use AsimSaleem\SchemaMarkupLite\Tests\Support\AssertsSchema;
use PHPUnit\Framework\TestCase;

final class ProductTest extends TestCase {

	use AssertsSchema;

	private function product( array $overrides = array() ) {
		return array_merge(
			array(
				'name'         => 'Lawn Kurta - Embroidered',
				'url'          => 'https://example.com/product/lawn-kurta/',
				'sku'          => 'LK-001',
				'description'  => '<p>Three-piece <strong>lawn</strong> suit.</p>',
				'images'       => array( 'https://example.com/wp-content/uploads/kurta.jpg' ),
				'brand'        => 'Example Brand',
				'price'        => '4,999',
				'currency'     => 'PKR',
				'availability' => 'instock',
			),
			$overrides
		);
	}

	public function test_simple_product_with_pkr_offer() {
		$node = Product::build( $this->product() );

		$this->assertSame( 'https://example.com/product/lawn-kurta/#product', $node['@id'] );
		$this->assertSame( 'Three-piece lawn suit.', $node['description'] );
		$this->assertSame(
			array(
				'@type' => 'Brand',
				'name'  => 'Example Brand',
			),
			$node['brand']
		);
		$this->assertSame( 'Offer', $node['offers']['@type'] );
		$this->assertSame( '4999.00', $node['offers']['price'] );
		$this->assertSame( 'PKR', $node['offers']['priceCurrency'] );
		$this->assertSame( 'https://schema.org/InStock', $node['offers']['availability'] );
		$this->assertValidGraph( array( $node ) );
	}

	public function test_variable_product_uses_aggregate_offer() {
		$node = Product::build(
			$this->product(
				array(
					'price'       => '',
					'low_price'   => '2500',
					'high_price'  => '6500',
					'offer_count' => 4,
				)
			)
		);
		$this->assertSame( 'AggregateOffer', $node['offers']['@type'] );
		$this->assertSame( '2500.00', $node['offers']['lowPrice'] );
		$this->assertSame( 4, $node['offers']['offerCount'] );
		$this->assertValidGraph( array( $node ) );
	}

	public function test_currency_defaults_to_pkr_and_stock_maps_to_schema() {
		$node = Product::build(
			$this->product(
				array(
					'currency'     => 'Rs',
					'availability' => 'onbackorder',
				)
			)
		);
		$this->assertSame( 'PKR', $node['offers']['priceCurrency'] );
		$this->assertSame( 'https://schema.org/BackOrder', $node['offers']['availability'] );
		$this->assertSame( 'https://schema.org/OutOfStock', Product::availability( 'outofstock' ) );
	}

	public function test_rating_only_product_is_valid() {
		$node = Product::build(
			$this->product(
				array(
					'price'        => '',
					'rating_value' => '4.567',
					'review_count' => 12,
				)
			)
		);
		$this->assertArrayNotHasKey( 'offers', $node );
		$this->assertSame( 4.57, $node['aggregateRating']['ratingValue'] );
		$this->assertValidGraph( array( $node ) );
	}

	public function test_product_without_price_or_reviews_is_not_output() {
		$this->assertNull( Product::build( $this->product( array( 'price' => '' ) ) ) );
		$this->assertNull( Product::build( $this->product( array( 'name' => '' ) ) ) );
	}

	public function test_price_normalisation() {
		$this->assertSame( '1499.00', Product::price( 'Rs. 1,499' ) );
		$this->assertSame( '0.50', Product::price( 0.5 ) );
		$this->assertSame( '', Product::price( 'free' ) );
		$this->assertSame( '', Product::price( -1 ) );
	}

	public function test_price_with_currency_symbol_fails_validation() {
		$node                    = Product::build( $this->product() );
		$node['offers']['price'] = 'Rs 4,999';
		$this->assertInvalidGraph( array( $node ), 'price must be numeric' );
	}
}
