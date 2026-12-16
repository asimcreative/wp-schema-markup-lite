<?php
/**
 * BreadcrumbList builder tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\Breadcrumbs;
use AsimSaleem\SchemaMarkupLite\Tests\Support\AssertsSchema;
use PHPUnit\Framework\TestCase;

final class BreadcrumbsTest extends TestCase {

	use AssertsSchema;

	public function test_post_trail_with_category_parents() {
		$node = Breadcrumbs::build(
			array(
				array(
					'name' => 'Home',
					'url'  => 'https://example.com/',
				),
				array(
					'name' => 'Recipes',
					'url'  => 'https://example.com/category/recipes/',
				),
				array(
					'name' => 'Rice',
					'url'  => 'https://example.com/category/recipes/rice/',
				),
				array(
					'name' => 'Sindhi Biryani',
					'url'  => 'https://example.com/sindhi-biryani/',
				),
			),
			'https://example.com/sindhi-biryani/'
		);

		$this->assertSame( 'https://example.com/sindhi-biryani/#breadcrumb', $node['@id'] );
		$this->assertSame( array( 1, 2, 3, 4 ), array_column( $node['itemListElement'], 'position' ) );
		$this->assertSame( 'https://example.com/category/recipes/rice/', $node['itemListElement'][2]['item'] );
		$this->assertValidGraph( array( $node ) );
	}

	public function test_last_crumb_may_have_no_url() {
		$node = Breadcrumbs::build(
			array(
				array(
					'name' => 'Home',
					'url'  => 'https://example.com/',
				),
				array( 'name' => 'Search results for "biryani"' ),
			),
			'https://example.com/?s=biryani'
		);
		$this->assertArrayNotHasKey( 'item', $node['itemListElement'][1] );
		$this->assertValidGraph( array( $node ) );
	}

	public function test_invalid_crumbs_are_skipped_and_positions_stay_consecutive() {
		$node = Breadcrumbs::build(
			array(
				array(
					'name' => 'Home',
					'url'  => 'https://example.com/',
				),
				array( 'name' => 'No URL in the middle' ),
				array(
					'name' => '',
					'url'  => 'https://example.com/empty-name/',
				),
				array(
					'name' => 'Shop',
					'url'  => 'https://example.com/shop/',
				),
				array(
					'name' => 'Shop again',
					'url'  => 'https://example.com/shop/',
				),
				array(
					'name' => 'Kurta',
					'url'  => 'https://example.com/product/kurta/',
				),
			),
			'https://example.com/product/kurta/'
		);
		$this->assertSame( array( 'Home', 'Shop', 'Kurta' ), array_column( $node['itemListElement'], 'name' ) );
		$this->assertSame( array( 1, 2, 3 ), array_column( $node['itemListElement'], 'position' ) );
	}

	public function test_single_crumb_is_not_output() {
		$this->assertNull(
			Breadcrumbs::build(
				array(
					array(
						'name' => 'Home',
						'url'  => 'https://example.com/',
					),
				),
				'https://example.com/'
			)
		);
	}

	public function test_gap_in_positions_fails_validation() {
		$node = Breadcrumbs::build(
			array(
				array(
					'name' => 'Home',
					'url'  => 'https://example.com/',
				),
				array(
					'name' => 'Page',
					'url'  => 'https://example.com/page/',
				),
			),
			'https://example.com/page/'
		);
		$node['itemListElement'][1]['position'] = 3;
		$this->assertInvalidGraph( array( $node ), 'positions must be 1..n' );
	}
}
