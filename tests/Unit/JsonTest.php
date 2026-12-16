<?php
/**
 * JSON encoding, id and date helper tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\Dates;
use AsimSaleem\SchemaMarkupLite\Schema\Ids;
use AsimSaleem\SchemaMarkupLite\Schema\Json;
use PHPUnit\Framework\TestCase;

final class JsonTest extends TestCase {

	public function test_closing_script_tag_in_content_cannot_break_out() {
		$script = Json::script(
			array(
				'@context' => 'https://schema.org',
				'@type'    => 'Thing',
				'name'     => '</script><script>alert(1)</script> & <!-- \'quoted\'',
			)
		);

		$this->assertSame( 1, substr_count( $script, '</script>' ) );
		$this->assertStringNotContainsString( '<!--', $script );
		$this->assertStringContainsString( '\u003C/script\u003E', $script );
		$this->assertStringContainsString( '\u0026', $script );

		$json = substr( $script, strpos( $script, '>' ) + 1, -strlen( "</script>\n" ) );
		$this->assertSame( '</script><script>alert(1)</script> & <!-- \'quoted\'', json_decode( $json, true )['name'] );
	}

	public function test_slashes_and_unicode_stay_readable() {
		$json = Json::encode(
			array(
				'url'  => 'https://example.com/a/b/',
				'name' => 'کراچی بریانی',
			)
		);
		$this->assertSame( '{"url":"https://example.com/a/b/","name":"کراچی بریانی"}', $json );
	}

	public function test_invalid_utf8_does_not_empty_the_output() {
		$this->assertNotSame( '', Json::encode( array( 'name' => "bad \xB1 byte" ) ) );
	}

	public function test_empty_document_prints_nothing() {
		$this->assertSame(
			'',
			Json::script(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => array(),
				)
			)
		);
	}

	public function test_ids_are_stable() {
		$this->assertSame( 'https://example.com/#organization', Ids::site( 'https://example.com', 'organization' ) );
		$this->assertSame( 'https://example.com/#organization', Ids::site( 'https://example.com/', 'organization' ) );
		$this->assertSame( 'https://example.com/post/#article', Ids::page( 'https://example.com/post/#comments', 'article' ) );
		$this->assertSame( 'https://example.com/#/schema/person/7', Ids::person( 'https://example.com', 7 ) );
	}

	public function test_dates_are_iso_8601_with_offset() {
		$this->assertSame( '2026-12-16T10:30:00+05:00', Dates::iso8601( '2026-12-16 10:30:00', 'Asia/Karachi' ) );
		$this->assertSame( '2026-12-16T10:30:00+05:00', Dates::iso8601( '2026-12-16T10:30:00+05:00' ), 'An explicit offset is kept.' );
		$this->assertSame( '1970-01-01T00:00:00+00:00', Dates::iso8601( 0 ) );
		$this->assertSame( '', Dates::iso8601( 'not a date' ) );
		$this->assertSame( '', Dates::iso8601( '0000-00-00 00:00:00' ) );
		$this->assertSame( '2027-01-31', Dates::date( '2027-01-31 23:59:59' ) );
	}
}
