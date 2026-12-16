<?php
/**
 * WebSite and WebPage builder tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\WebSite;
use AsimSaleem\SchemaMarkupLite\Tests\Support\AssertsSchema;
use PHPUnit\Framework\TestCase;

final class WebSiteTest extends TestCase {

	use AssertsSchema;

	public function test_website_with_search_action() {
		$node = WebSite::build(
			array(
				'home_url'    => 'https://example.com/',
				'name'        => 'Example',
				'description' => 'Just another site',
				'language'    => 'ur_PK',
			)
		);

		$this->assertSame( 'https://example.com/#website', $node['@id'] );
		$this->assertSame( 'ur-PK', $node['inLanguage'] );
		$this->assertSame(
			array(
				array(
					'@type'       => 'SearchAction',
					'target'      => array(
						'@type'       => 'EntryPoint',
						'urlTemplate' => 'https://example.com/?s={search_term_string}',
					),
					'query-input' => 'required name=search_term_string',
				),
			),
			$node['potentialAction']
		);
		$this->assertValidGraph( array( $node ) );
	}

	public function test_custom_search_url_and_no_search() {
		$node = WebSite::build(
			array(
				'home_url'   => 'https://example.com',
				'name'       => 'Example',
				'search_url' => 'https://example.com/search/{search_term_string}/',
			)
		);
		$this->assertSame( 'https://example.com/search/{search_term_string}/', $node['potentialAction'][0]['target']['urlTemplate'] );

		$node = WebSite::build(
			array(
				'home_url' => 'https://example.com',
				'name'     => 'Example',
			),
			false
		);
		$this->assertArrayNotHasKey( 'potentialAction', $node );
	}

	public function test_broken_search_template_fails_validation() {
		$node = WebSite::build(
			array(
				'home_url' => 'https://example.com',
				'name'     => 'Example',
			)
		);
		$node['potentialAction'][0]['target']['urlTemplate'] = 'https://example.com/?s=';
		$this->assertInvalidGraph( array( $node ), '{search_term_string}' );
	}

	public function test_web_page_links_to_website_and_breadcrumb() {
		$website = WebSite::build(
			array(
				'home_url' => 'https://example.com',
				'name'     => 'Example',
			)
		);
		$page    = WebSite::page(
			array(
				'url'            => 'https://example.com/about/',
				'title'          => 'About <em>us</em>',
				'type'           => 'AboutPage',
				'website_id'     => $website['@id'],
				'date_published' => '2026-01-01 09:00:00',
			)
		);

		$this->assertSame( 'AboutPage', $page['@type'] );
		$this->assertSame( 'About us', $page['name'] );
		$this->assertSame( array( '@id' => 'https://example.com/#website' ), $page['isPartOf'] );
		$this->assertSame( '2026-01-01T09:00:00+00:00', $page['datePublished'] );
		$this->assertValidGraph( array( $website, $page ) );
	}

	public function test_unknown_page_type_falls_back_to_web_page() {
		$page = WebSite::page(
			array(
				'url'   => 'https://example.com/x/',
				'title' => 'X',
				'type'  => 'Spaceship',
			)
		);
		$this->assertSame( 'WebPage', $page['@type'] );
		$this->assertNull( WebSite::page( array( 'url' => 'https://example.com/' ) ) );
	}

	public function test_dangling_reference_fails_validation() {
		$page = WebSite::page(
			array(
				'url'        => 'https://example.com/x/',
				'title'      => 'X',
				'website_id' => 'https://example.com/#website',
			)
		);
		$this->assertInvalidGraph( array( $page ), 'unknown @id' );
	}
}
