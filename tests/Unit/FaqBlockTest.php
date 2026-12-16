<?php
/**
 * FAQ block rendering tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Blocks\FaqBlock;
use AsimSaleem\SchemaMarkupLite\Schema\Faq;
use PHPUnit\Framework\TestCase;

final class FaqBlockTest extends TestCase {

	public static function setUpBeforeClass(): void {
		require_once dirname( __DIR__ ) . '/stubs/render-stubs.php';
	}

	public function test_block_json_matches_the_schema_collector() {
		$json = json_decode( file_get_contents( dirname( __DIR__, 2 ) . '/blocks/faq/block.json' ), true );

		$this->assertSame( Faq::BLOCK, $json['name'] );
		$this->assertSame( 3, $json['apiVersion'] );
		$this->assertSame( 'wp-schema-markup-lite', $json['textdomain'] );
		$this->assertSame( 'file:./editor.js', $json['editorScript'] );
		$this->assertFileExists( dirname( __DIR__, 2 ) . '/blocks/faq/editor.js' );
		$this->assertFileExists( dirname( __DIR__, 2 ) . '/blocks/faq/editor.asset.php' );
		$this->assertArrayHasKey( 'hideFromSchema', $json['attributes'] );
	}

	public function test_items_keeps_only_complete_pairs() {
		$items = FaqBlock::items(
			array(
				array(
					'question' => '<b>Q1</b>',
					'answer'   => 'A1',
				),
				array(
					'question' => 'Q2',
					'answer'   => '<p> </p>',
				),
				array( 'question' => 'Q3' ),
				'junk',
			)
		);
		$this->assertSame(
			array(
				array(
					'question' => 'Q1',
					'answer'   => 'A1',
				),
			),
			$items
		);
		$this->assertSame( array(), FaqBlock::items( null ) );
	}

	public function test_renders_accessible_details_and_escapes_content() {
		$html = FaqBlock::render_items(
			array(
				array(
					'question' => 'Is <COD> available?',
					'answer'   => 'Yes, <strong>everywhere</strong>.<script>alert(1)</script>',
				),
				array(
					'question' => 'Second',
					'answer'   => '<p>Already wrapped</p>',
				),
			),
			true,
			'class="wp-block-wpsml-faq wpsml-faq"'
		);

		$this->assertStringStartsWith( '<div class="wp-block-wpsml-faq wpsml-faq">', $html );
		$this->assertSame( 2, substr_count( $html, '<details class="wpsml-faq__item"' ) );
		$this->assertStringContainsString( '<details class="wpsml-faq__item" open><summary class="wpsml-faq__question">Is &lt;COD&gt; available?</summary>', $html );
		$this->assertStringContainsString( '<p>Yes, <strong>everywhere</strong>.</p>', $html );
		$this->assertStringContainsString( '<div class="wpsml-faq__answer"><p>Already wrapped</p></div>', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertSame( 1, substr_count( $html, ' open>' ) );
	}
}
