<?php
/**
 * Organization / LocalBusiness builder tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\Organization;
use AsimSaleem\SchemaMarkupLite\Settings;
use AsimSaleem\SchemaMarkupLite\Tests\Support\AssertsSchema;
use PHPUnit\Framework\TestCase;

final class OrganizationTest extends TestCase {

	use AssertsSchema;

	private function site() {
		return array(
			'home_url'    => 'https://example.com',
			'name'        => 'Example Site',
			'logo_url'    => 'https://example.com/wp-content/uploads/logo.png',
			'logo_width'  => 512,
			'logo_height' => 512,
		);
	}

	public function test_plain_organization_uses_the_site_title() {
		$node = Organization::build( Settings::defaults(), $this->site() );

		$this->assertSame( 'Organization', $node['@type'] );
		$this->assertSame( 'https://example.com/#organization', $node['@id'] );
		$this->assertSame( 'Example Site', $node['name'] );
		$this->assertSame( 'https://example.com/', $node['url'] );
		$this->assertSame( 'https://example.com/#logo', $node['logo']['@id'] );
		$this->assertSame( 512, $node['logo']['width'] );
		$this->assertSame( array( '@id' => 'https://example.com/#logo' ), $node['image'] );
		$this->assertArrayNotHasKey( 'geo', $node );
		$this->assertValidGraph( array( $node ) );
	}

	public function test_local_business_in_karachi() {
		$settings = Settings::sanitize(
			array(
				'org_type'            => 'Restaurant',
				'name'                => 'Example Biryani House',
				'telephone'           => '+92 300 0000000',
				'email'               => 'hello@example.com',
				'same_as'             => "https://www.facebook.com/example\nhttps://www.instagram.com/example",
				'street'              => 'Shop 4, Tariq Road',
				'city'                => 'Karachi',
				'postal_code'         => '75400',
				'latitude'            => '24.8728',
				'longitude'           => '67.0598',
				'opening_hours'       => "Mon-Thu 12:00-23:00\nFri-Sun 12:00-01:00",
				'price_range'         => 'PKR 500-2000',
				'currencies_accepted' => 'PKR',
				'payment_accepted'    => 'Cash, Card, JazzCash, Easypaisa',
			)
		);

		$node = Organization::build( $settings, $this->site() );

		$this->assertSame( 'Restaurant', $node['@type'] );
		$this->assertSame( 'Example Biryani House', $node['name'] );
		$this->assertSame( 'Sindh', $node['address']['addressRegion'] );
		$this->assertSame( 'PK', $node['address']['addressCountry'] );
		$this->assertSame( 24.8728, $node['geo']['latitude'] );
		$this->assertCount( 2, $node['openingHoursSpecification'] );
		$this->assertSame( 'PKR', $node['currenciesAccepted'] );
		$this->assertSame( array( 'https://www.facebook.com/example', 'https://www.instagram.com/example' ), $node['sameAs'] );
		$this->assertValidGraph( array( $node ) );
	}

	public function test_local_business_without_address_fails_validation() {
		$node = Organization::build( Settings::sanitize( array( 'org_type' => 'Store' ) ), $this->site() );
		$this->assertInvalidGraph( array( $node ), 'needs an address' );
	}

	public function test_no_logo_means_no_logo_or_image() {
		$site = $this->site();
		unset( $site['logo_url'] );
		$node = Organization::build( Settings::defaults(), $site );
		$this->assertArrayNotHasKey( 'logo', $node );
		$this->assertArrayNotHasKey( 'image', $node );
	}

	public function test_returns_null_without_name_or_url() {
		$this->assertNull( Organization::build( Settings::defaults(), array( 'home_url' => 'https://example.com' ) ) );
		$this->assertNull( Organization::build( Settings::defaults(), array( 'name' => 'x' ) ) );
	}
}
