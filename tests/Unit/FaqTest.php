<?php
/**
 * FAQPage builder tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\Faq;
use AsimSaleem\SchemaMarkupLite\Tests\Support\AssertsSchema;
use PHPUnit\Framework\TestCase;

final class FaqTest extends TestCase {

	use AssertsSchema;

	public function test_builds_questions_and_answers() {
		$node = Faq::build(
			array(
				array(
					'question' => 'Do you deliver in Lahore?',
					'answer'   => 'Yes, <strong>cash on delivery</strong> is available across Pakistan.',
				),
				array(
					'question' => 'How long does delivery take?',
					'answer'   => '<p>2 to 4 working days.</p>',
				),
			),
			'https://example.com/faq/',
			'https://example.com/faq/#webpage'
		);

		$this->assertSame( 'https://example.com/faq/#faq', $node['@id'] );
		$this->assertCount( 2, $node['mainEntity'] );
		$this->assertSame( 'Do you deliver in Lahore?', $node['mainEntity'][0]['name'] );
		$this->assertSame( 'Yes, <strong>cash on delivery</strong> is available across Pakistan.', $node['mainEntity'][0]['acceptedAnswer']['text'] );

		$page = array(
			'@type' => 'WebPage',
			'@id'   => 'https://example.com/faq/#webpage',
			'url'   => 'https://example.com/faq/',
			'name'  => 'FAQ',
		);
		$this->assertValidGraph( array( $page, $node ) );
	}

	public function test_answer_html_keeps_only_allowed_tags_and_safe_links() {
		$html = '<p class="x" onclick="evil()">See <a href="https://example.com/terms" target="_blank">terms</a>'
			. ' and <a href="javascript:alert(1)">this</a><script>alert(1)</script><img src="x.png"></p>';

		$this->assertSame(
			'<p>See <a href="https://example.com/terms">terms</a> and <a>this</a></p>',
			Faq::answer_html( $html )
		);
	}

	public function test_incomplete_and_duplicate_pairs_are_skipped() {
		$node = Faq::build(
			array(
				array(
					'question' => 'Same?',
					'answer'   => 'One',
				),
				array(
					'question' => 'same?',
					'answer'   => 'Two',
				),
				array(
					'question' => 'No answer',
					'answer'   => '<p> </p>',
				),
				'not an array',
			),
			'https://example.com/faq/'
		);
		$this->assertCount( 1, $node['mainEntity'] );
		$this->assertNull( Faq::build( array(), 'https://example.com/faq/' ) );
	}

	public function test_collects_pairs_from_nested_blocks() {
		$blocks = array(
			array(
				'blockName'   => 'core/group',
				'attrs'       => array(),
				'innerBlocks' => array(
					array(
						'blockName'   => Faq::BLOCK,
						'attrs'       => array(
							'items' => array(
								array(
									'question' => 'Q1',
									'answer'   => 'A1',
								),
							),
						),
						'innerBlocks' => array(),
					),
				),
			),
			array(
				'blockName'   => Faq::BLOCK,
				'attrs'       => array(
					'items'          => array(
						array(
							'question' => 'Hidden',
							'answer'   => 'Not in schema',
						),
					),
					'hideFromSchema' => true,
				),
				'innerBlocks' => array(),
			),
			array(
				'blockName' => 'core/paragraph',
				'attrs'     => array(),
			),
		);

		$this->assertSame(
			array(
				array(
					'question' => 'Q1',
					'answer'   => 'A1',
				),
			),
			Faq::pairs_from_blocks( $blocks )
		);
	}

	public function test_question_without_answer_fails_validation() {
		$node = Faq::build(
			array(
				array(
					'question' => 'Q',
					'answer'   => 'A',
				),
			),
			'https://example.com/faq/'
		);
		unset( $node['mainEntity'][0]['acceptedAnswer'] );
		$this->assertInvalidGraph( array( $node ), 'acceptedAnswer' );
	}
}
