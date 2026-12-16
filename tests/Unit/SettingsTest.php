<?php
/**
 * Settings sanitizer tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\Address;
use AsimSaleem\SchemaMarkupLite\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase {

	public function test_non_array_input_returns_defaults() {
		$this->assertSame( Settings::defaults(), Settings::sanitize( 'x' ) );
		$this->assertSame( Settings::defaults(), Settings::from_storage( false ) );
	}

	public function test_defaults_are_pakistan_friendly() {
		$defaults = Settings::defaults();
		$this->assertSame( 'PK', $defaults['country'] );
		$this->assertSame( 'PKR', $defaults['currencies_accepted'] );
		$this->assertTrue( $defaults['website'] );
	}

	public function test_sanitize_is_idempotent() {
		$input = array(
			'org_type'      => 'Restaurant',
			'name'          => 'Karachi Biryani House',
			'telephone'     => '+92 300 0000000',
			'same_as'       => "https://www.facebook.com/example\nnot a url\nhttps://www.instagram.com/example",
			'city'          => 'Karachi',
			'region'        => 'pk-sd',
			'postal_code'   => '75500',
			'latitude'      => '24.8607',
			'longitude'     => '67.0011',
			'opening_hours' => "Mon-Sat 12:00-23:00\nnonsense",
			'website'       => '1',
		);
		$once  = Settings::sanitize( $input );
		$this->assertSame( $once, Settings::sanitize( $once ) );
		$this->assertSame( 'PK-SD', $once['region'] );
		$this->assertSame( array( 'Mon-Sat 12:00-23:00' ), $once['opening_hours'] );
		$this->assertCount( 2, $once['same_as'] );
	}

	public function test_unknown_choices_fall_back() {
		$clean = Settings::sanitize(
			array(
				'org_type'     => 'SecretSociety',
				'article_type' => 'Poem',
				'region'       => 'Texas',
			)
		);
		$this->assertSame( 'Organization', $clean['org_type'] );
		$this->assertSame( 'BlogPosting', $clean['article_type'] );
		$this->assertSame( '', $clean['region'] );
	}

	public function test_missing_checkboxes_are_false_but_storage_keeps_defaults() {
		$clean = Settings::sanitize( array() );
		$this->assertFalse( $clean['website'] );
		$this->assertFalse( $clean['product'] );

		$stored = Settings::from_storage( array( 'name' => 'Example' ) );
		$this->assertTrue( $stored['website'] );
		$this->assertSame( 'Example', $stored['name'] );
	}

	public function test_city_not_in_list_moves_to_free_text() {
		$clean = Settings::sanitize( array( 'city' => 'Hunza' ) );
		$this->assertSame( Address::OTHER_CITY, $clean['city'] );
		$this->assertSame( 'Hunza', $clean['city_other'] );
	}

	public function test_invalid_postal_code_and_coordinates_are_dropped() {
		$clean = Settings::sanitize(
			array(
				'postal_code' => '7550',
				'latitude'    => '95',
				'longitude'   => '67.0011',
			)
		);
		$this->assertSame( '', $clean['postal_code'] );
		$this->assertSame( '', $clean['latitude'] );
		$this->assertSame( '', $clean['longitude'], 'Half a coordinate pair is useless.' );
	}

	public function test_coordinates_are_normalised() {
		$this->assertSame( '24.8607', Settings::coordinate( ' 24.86070 ', 90 ) );
		$this->assertSame( '-73.9855', Settings::coordinate( -73.9855, 180 ) );
		$this->assertSame( '0', Settings::coordinate( '0', 90 ) );
		$this->assertSame( '', Settings::coordinate( 'north', 90 ) );
	}

	public function test_telephone_email_and_currency() {
		$this->assertSame( '+92 300 0000000', Settings::telephone( '+92 300 0000000<script>' ) );
		$this->assertSame( '', Settings::telephone( 'call us' ) );

		$this->assertSame( 'hello@example.com', Settings::sanitize( array( 'email' => ' Hello@Example.com ' ) )['email'] );
		$this->assertSame( '', Settings::sanitize( array( 'email' => 'nope' ) )['email'] );

		$this->assertSame( 'PKR, USD', Settings::currencies( 'pkr, usd, PKR' ) );
	}

	public function test_post_types_are_slugs() {
		$clean = Settings::sanitize( array( 'article_post_types' => array( 'post', 'Post', 'news<script>', '', 7 ) ) );
		$this->assertSame( array( 'post', 'newsscript' ), $clean['article_post_types'] );
	}

	public function test_local_business_types() {
		$this->assertTrue( Settings::is_local_business( 'Restaurant' ) );
		$this->assertFalse( Settings::is_local_business( 'Organization' ) );
		$this->assertFalse( Settings::is_local_business( 'Unknown' ) );
	}
}
