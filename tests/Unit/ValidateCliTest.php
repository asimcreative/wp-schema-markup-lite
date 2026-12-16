<?php
/**
 * Tests for bin/validate-jsonld.php.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ValidateCliTest extends TestCase {

	private function run_cli( $file ) {
		$root    = dirname( __DIR__, 2 );
		$command = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $root . '/bin/validate-jsonld.php' ) . ' ' . escapeshellarg( $root . '/tests/fixtures/' . $file ) . ' 2>&1';
		exec( $command, $output, $code );
		return array( $code, implode( "\n", $output ) );
	}

	public function test_valid_fixture_passes() {
		list( $code, $output ) = $this->run_cli( 'restaurant-post.html' );
		$this->assertSame( 0, $code, $output );
		$this->assertStringContainsString( 'OK    #1 (Restaurant, WebSite, WebPage, BreadcrumbList, BlogPosting, Person, FAQPage)', $output );

		list( $code ) = $this->run_cli( 'restaurant-post.json' );
		$this->assertSame( 0, $code );
	}

	public function test_broken_fixture_fails_with_reasons() {
		list( $code, $output ) = $this->run_cli( 'broken.html' );
		$this->assertSame( 1, $code );
		$this->assertStringContainsString( 'Offer.price must be numeric', $output );
		$this->assertStringContainsString( 'BlogPosting.author is required', $output );
		$this->assertStringContainsString( 'BlogPosting.datePublished is required', $output );
		$this->assertStringContainsString( 'Invalid JSON', $output );
	}

	public function test_missing_file_is_a_usage_error() {
		list( $code ) = $this->run_cli( 'does-not-exist.html' );
		$this->assertSame( 2, $code );
	}
}
