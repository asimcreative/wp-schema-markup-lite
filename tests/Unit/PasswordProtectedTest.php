<?php
/**
 * Content behind a post password must not leak through the JSON-LD.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Context;
use AsimSaleem\SchemaMarkupLite\Settings;
use AsimSaleem\SchemaMarkupLite\WooCommerce;
use PHPUnit\Framework\TestCase;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class PasswordProtectedTest extends TestCase {

	protected function setUp(): void {
		require_once dirname( __DIR__ ) . '/stubs/content-stubs.php';
	}

	public function test_faq_pairs_wait_for_the_password() {
		$post               = new \WP_Post();
		$post->post_content = '<!-- wp:wpsml/faq {"items":[{"question":"Trade price?","answer":"Rs 900 for members."}]} /-->';
		$faq                = new \ReflectionMethod( Context::class, 'faq' );
		$faq->setAccessible( true );

		$GLOBALS['wpsml_test_locked'] = true;
		$this->assertSame( array(), $faq->invoke( null, $post ) );

		$GLOBALS['wpsml_test_locked'] = false;
		$this->assertSame( 'Trade price?', $faq->invoke( null, $post )[0]['question'] );
	}

	public function test_product_data_waits_for_the_password() {
		$product                       = new \WC_Product();
		$product->data                 = array(
			'get_name'        => 'Wholesale lawn suit',
			'get_price'       => '900',
			'get_description' => 'Members only.',
		);
		$GLOBALS['wpsml_test_product'] = $product;
		$context                       = array(
			'article' => array( 'headline' => 'Wholesale lawn suit' ),
			'product' => array(),
		);
		$integration                   = new WooCommerce();

		$GLOBALS['wpsml_test_locked'] = true;
		$locked                       = $integration->add_product( $context, Settings::defaults() );
		$this->assertSame( array(), $locked['product'] );
		$this->assertSame( array(), $locked['article'] );

		$GLOBALS['wpsml_test_locked'] = false;
		$open                         = $integration->add_product( $context, Settings::defaults() );
		$this->assertSame( 'Members only.', $open['product']['description'] );
		$this->assertSame( 900.0, $open['product']['price'] );
	}
}
