<?php
/**
 * Text helper tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\Text;
use PHPUnit\Framework\TestCase;

final class TextTest extends TestCase {

	public function test_plain_removes_tags_entities_and_extra_space() {
		$this->assertSame( 'Tom & Jerry say hi', Text::plain( "<p>Tom &amp; Jerry</p>\n\n  say <em>hi</em>" ) );
		$this->assertSame( 'ok', Text::plain( '<style>p{}</style>ok' ) );
		$this->assertSame( '', Text::plain( array( 'x' ) ) );
	}

	public function test_truncate_keeps_short_text() {
		$this->assertSame( 'Short', Text::truncate( 'Short', 10 ) );
	}

	public function test_truncate_respects_the_limit_and_word_boundaries() {
		$text = str_repeat( 'word ', 40 );
		$cut  = Text::truncate( $text, 110 );
		$this->assertLessThanOrEqual( 110, mb_strlen( $cut ) );
		$this->assertStringEndsWith( "word\u{2026}", $cut );
	}

	public function test_truncate_is_multibyte_safe() {
		$urdu = str_repeat( 'پاکستان ', 30 );
		$cut  = Text::truncate( $urdu, 50 );
		$this->assertLessThanOrEqual( 50, mb_strlen( $cut ) );
		$this->assertTrue( mb_check_encoding( $cut, 'UTF-8' ) );
	}

	public function test_url_accepts_only_absolute_http_urls() {
		$this->assertSame( 'https://example.com/a', Text::url( ' https://example.com/a ' ) );
		$this->assertSame( 'https://example.com/a%20b', Text::url( 'https://example.com/a b' ) );
		$this->assertSame( '', Text::url( 'javascript:alert(1)' ) );
		$this->assertSame( '', Text::url( '/relative' ) );
		$this->assertSame( '', Text::url( null ) );
	}
}
