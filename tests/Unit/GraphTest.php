<?php
/**
 * Full graph tests: every page kind must produce valid, connected JSON-LD.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\Graph;
use AsimSaleem\SchemaMarkupLite\Schema\Json;
use AsimSaleem\SchemaMarkupLite\Settings;
use AsimSaleem\SchemaMarkupLite\Tests\Support\AssertsSchema;
use AsimSaleem\SchemaMarkupLite\Tests\Support\SchemaValidator;
use PHPUnit\Framework\TestCase;

final class GraphTest extends TestCase {

	use AssertsSchema;

	private function settings( array $overrides = array() ) {
		return Settings::from_storage(
			array_merge(
				array(
					'org_type'      => 'Store',
					'name'          => 'Example Store',
					'telephone'     => '0300 0000000',
					'street'        => 'Shop 7, Liberty Market',
					'city'          => 'Lahore',
					'postal_code'   => '54000',
					'opening_hours' => 'Mon-Sat 11:00-22:00',
				),
				$overrides
			)
		);
	}

	private function site() {
		return array(
			'home_url'    => 'https://example.com/',
			'name'        => 'Example Store',
			'description' => 'Clothing in Lahore',
			'language'    => 'en_US',
			'logo_url'    => 'https://example.com/logo.png',
		);
	}

	private function types( array $document ) {
		return array_column( $document['@graph'], '@type' );
	}

	public function test_front_page() {
		$document = Graph::build(
			$this->settings(),
			array(
				'site' => $this->site(),
				'page' => array(
					'kind'  => 'front',
					'url'   => 'https://example.com/',
					'title' => 'Example Store',
				),
			)
		);

		$this->assertSame( array( 'Store', 'WebSite', 'WebPage' ), $this->types( $document ) );
		$this->assertSame( array( '@id' => 'https://example.com/#organization' ), $document['@graph'][1]['publisher'] );
		$this->assertValidGraph( $document['@graph'] );
	}

	public function test_blog_post_with_breadcrumbs_and_faq() {
		$document = Graph::build(
			$this->settings(),
			array(
				'site'    => $this->site(),
				'page'    => array(
					'kind'  => 'singular',
					'url'   => 'https://example.com/eid-sale/',
					'title' => 'Eid sale </script> is live',
				),
				'trail'   => array(
					array(
						'name' => 'Home',
						'url'  => 'https://example.com/',
					),
					array(
						'name' => 'News',
						'url'  => 'https://example.com/category/news/',
					),
					array(
						'name' => 'Eid sale',
						'url'  => 'https://example.com/eid-sale/',
					),
				),
				'article' => array(
					'headline'       => 'Eid sale </script> is live',
					'date_published' => '2026-12-01 10:00:00',
					'timezone'       => 'Asia/Karachi',
					'author'         => array(
						'id'   => 1,
						'name' => 'Admin',
					),
				),
				'faq'     => array(
					array(
						'question' => 'Is COD available?',
						'answer'   => 'Yes, across Pakistan.',
					),
				),
			)
		);

		$this->assertSame( array( 'Store', 'WebSite', 'WebPage', 'BreadcrumbList', 'BlogPosting', 'Person', 'FAQPage' ), $this->types( $document ) );
		$article = $document['@graph'][4];
		$this->assertSame( array( '@id' => 'https://example.com/#organization' ), $article['publisher'] );
		$this->assertSame( array( '@id' => 'https://example.com/eid-sale/#webpage' ), $article['mainEntityOfPage'] );
		$this->assertSame( array( '@id' => 'https://example.com/eid-sale/#breadcrumb' ), $document['@graph'][2]['breadcrumb'] );

		$this->assertValidGraph( $document['@graph'] );
		$this->assertSame( 1, substr_count( Json::script( $document ), '</script>' ) );
	}

	public function test_product_page() {
		$document = Graph::build(
			$this->settings(),
			array(
				'site'    => $this->site(),
				'page'    => array(
					'kind'  => 'singular',
					'url'   => 'https://example.com/product/kurta/',
					'title' => 'Kurta',
				),
				'product' => array(
					'name'     => 'Kurta',
					'url'      => 'https://example.com/product/kurta/',
					'price'    => '3500',
					'currency' => 'PKR',
				),
			)
		);

		$this->assertSame( array( 'Store', 'WebSite', 'ItemPage', 'Product' ), $this->types( $document ) );
		$this->assertSame( array( '@id' => 'https://example.com/#organization' ), $document['@graph'][3]['offers']['seller'] );
		$this->assertValidGraph( $document['@graph'] );
	}

	public function test_disabled_types_are_left_out() {
		$document = Graph::build(
			$this->settings(
				array(
					'website'     => false,
					'article'     => false,
					'breadcrumbs' => false,
					'faq'         => false,
					'product'     => false,
				)
			),
			array(
				'site'    => $this->site(),
				'page'    => array(
					'kind'  => 'singular',
					'url'   => 'https://example.com/x/',
					'title' => 'X',
				),
				'trail'   => array(
					array(
						'name' => 'Home',
						'url'  => 'https://example.com/',
					),
					array( 'name' => 'X' ),
				),
				'article' => array(
					'headline'       => 'X',
					'date_published' => '2026-12-01',
					'author'         => array( 'name' => 'A' ),
				),
				'product' => array(
					'name'  => 'X',
					'url'   => 'https://example.com/x/',
					'price' => 1,
				),
			)
		);

		$this->assertSame( array( 'Store', 'WebPage' ), $this->types( $document ) );
		$this->assertArrayNotHasKey( 'isPartOf', $document['@graph'][1] );
		$this->assertValidGraph( $document['@graph'] );
	}

	public function test_not_found_page_has_only_site_nodes() {
		$document = Graph::build(
			$this->settings(),
			array(
				'site' => $this->site(),
				'page' => array(
					'kind'  => '404',
					'url'   => 'https://example.com/missing/',
					'title' => 'Not found',
				),
			)
		);
		$this->assertSame( array( 'Store', 'WebSite' ), $this->types( $document ) );
	}

	public function test_filter_can_change_or_drop_nodes_and_references_are_pruned() {
		$document = Graph::build(
			$this->settings(),
			array(
				'site' => $this->site(),
				'page' => array(
					'kind'  => 'front',
					'url'   => 'https://example.com/',
					'title' => 'Home',
				),
			),
			static function ( $key, $node ) {
				if ( 'organization' === $key ) {
					return false;
				}
				if ( 'website' === $key ) {
					$node['alternateName'] = 'ES';
				}
				return $node;
			}
		);

		$this->assertSame( array( 'WebSite', 'WebPage' ), $this->types( $document ) );
		$this->assertSame( 'ES', $document['@graph'][0]['alternateName'] );
		$this->assertArrayNotHasKey( 'publisher', $document['@graph'][0], 'Reference to the removed organization is pruned.' );
		$this->assertValidGraph( $document['@graph'] );
	}

	public function test_validator_rejects_a_broken_script_element() {
		$this->assertNotEmpty( SchemaValidator::validate_html( '<script type="application/ld+json">{"name":"</script>"}</script>' ) );
		$this->assertNotEmpty( SchemaValidator::validate_html( '<script type="application/ld+json">{"name":</script>' ) );
		$this->assertNotEmpty( SchemaValidator::validate_json( '{"@context":"https://schema.org","@graph":[{"@type":"Thing"}]}' ) );
	}
}
