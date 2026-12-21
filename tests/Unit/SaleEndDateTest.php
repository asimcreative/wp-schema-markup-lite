<?php
/**
 * The sale end date is a day in the store's time zone.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\Product;
use AsimSaleem\SchemaMarkupLite\WooCommerce;
use PHPUnit\Framework\TestCase;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class SaleEndDateTest extends TestCase {

	/**
	 * @dataProvider sale_ends
	 *
	 * @param string $end      Local date and time.
	 * @param string $timezone Store time zone.
	 */
	public function test_price_valid_until_is_the_local_day( $end, $timezone ) {
		require_once dirname( __DIR__ ) . '/stubs/content-stubs.php';

		$product       = new \WC_Product();
		$product->data = array(
			'get_name'            => 'Lawn suit',
			'get_price'           => '2400',
			'is_on_sale'          => true,
			'get_date_on_sale_to' => new \WC_DateTime( $end, new \DateTimeZone( $timezone ) ),
		);

		$node = Product::build( WooCommerce::product_data( $product ) );
		$this->assertSame( '2027-01-31', $node['offers']['priceValidUntil'] );
	}

	public static function sale_ends() {
		return array(
			'end of the day in New York' => array( '2027-01-31 23:59:59', 'America/New_York' ),
			'end of the day in Karachi'  => array( '2027-01-31 23:59:59', 'Asia/Karachi' ),
			'midnight in Karachi'        => array( '2027-01-31 00:00:00', 'Asia/Karachi' ),
		);
	}
}
