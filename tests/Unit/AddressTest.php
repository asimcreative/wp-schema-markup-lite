<?php
/**
 * PostalAddress builder tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\Address;
use PHPUnit\Framework\TestCase;

final class AddressTest extends TestCase {

	public function test_lists_all_provinces_and_territories() {
		$this->assertSame(
			array( 'Punjab', 'Sindh', 'Khyber Pakhtunkhwa', 'Balochistan', 'Islamabad Capital Territory', 'Gilgit-Baltistan', 'Azad Jammu and Kashmir' ),
			array_values( Address::provinces() )
		);
	}

	public function test_every_city_points_to_a_known_province() {
		$provinces = Address::provinces();
		foreach ( Address::cities() as $city => $code ) {
			$this->assertArrayHasKey( $code, $provinces, $city );
		}
	}

	/**
	 * @dataProvider postal_codes
	 */
	public function test_pakistani_postal_codes_are_five_digits( $code, $valid ) {
		$this->assertSame( $valid, Address::is_valid_pk_postal_code( $code ) );
	}

	public function postal_codes() {
		return array(
			'karachi'     => array( '75500', true ),
			'with spaces' => array( ' 54000 ', true ),
			'four digits' => array( '7550', false ),
			'six digits'  => array( '755000', false ),
			'letters'     => array( '75A00', false ),
			'integer'     => array( 44000, true ),
			'array'       => array( array( '75500' ), false ),
		);
	}

	public function test_other_countries_accept_alphanumeric_postal_codes() {
		$this->assertSame( 'SW1A 1AA', Address::postal_code( 'sw1a 1aa', 'GB' ) );
		$this->assertSame( '', Address::postal_code( 'sw1a 1aa', 'PK' ) );
		$this->assertSame( '', Address::postal_code( '<b>', 'GB' ) );
	}

	public function test_province_lookup_by_code_or_name() {
		$this->assertSame( 'Sindh', Address::province_name( 'PK-SD' ) );
		$this->assertSame( 'Khyber Pakhtunkhwa', Address::province_name( 'khyber pakhtunkhwa' ) );
		$this->assertSame( '', Address::province_name( 'Texas' ) );
	}

	public function test_builds_a_karachi_address_and_fills_the_province() {
		$address = Address::build(
			array(
				'street'      => 'Office 12, Shahrah-e-Faisal',
				'city'        => 'Karachi',
				'postal_code' => '75350',
			)
		);

		$this->assertSame(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => 'Office 12, Shahrah-e-Faisal',
				'addressLocality' => 'Karachi',
				'addressRegion'   => 'Sindh',
				'postalCode'      => '75350',
				'addressCountry'  => 'PK',
			),
			$address
		);
	}

	public function test_other_city_uses_the_free_text_field() {
		$address = Address::build(
			array(
				'city'       => Address::OTHER_CITY,
				'city_other' => 'Hunza',
				'region'     => 'PK-GB',
			)
		);
		$this->assertSame( 'Hunza', $address['addressLocality'] );
		$this->assertSame( 'Gilgit-Baltistan', $address['addressRegion'] );
	}

	public function test_invalid_postal_code_is_dropped_not_output() {
		$address = Address::build(
			array(
				'city'        => 'Lahore',
				'postal_code' => '5400',
			)
		);
		$this->assertArrayNotHasKey( 'postalCode', $address );
		$this->assertSame( 'Punjab', $address['addressRegion'] );
	}

	public function test_empty_address_returns_null() {
		$this->assertNull( Address::build( array() ) );
		$this->assertNull( Address::build( array( 'country' => 'PK' ) ) );
	}

	public function test_strips_tags_from_street() {
		$address = Address::build( array( 'street' => '<script>x</script>Main <b>Boulevard</b>' ) );
		$this->assertSame( 'Main Boulevard', $address['streetAddress'] );
	}
}
