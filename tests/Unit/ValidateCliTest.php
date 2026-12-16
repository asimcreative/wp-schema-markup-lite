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

	public function test_cli_guard_is_the_first_statement() {
		$tokens = token_get_all( (string) file_get_contents( dirname( __DIR__, 2 ) . '/bin/validate-jsonld.php' ) );
		$code   = '';
		foreach ( $tokens as $token ) {
			if ( is_array( $token ) && in_array( $token[0], array( T_OPEN_TAG, T_COMMENT, T_DOC_COMMENT, T_WHITESPACE ), true ) ) {
				continue;
			}
			$code .= is_array( $token ) ? $token[1] : $token;
			if ( strlen( $code ) > 60 ) {
				break;
			}
		}

		$this->assertStringStartsWith( "if('cli'!==PHP_SAPI){exit(2);}", $code, 'Nothing may run before the CLI check.' );
	}

	public function test_refuses_to_run_outside_the_command_line() {
		$cgi = dirname( PHP_BINARY ) . DIRECTORY_SEPARATOR . ( '\\' === DIRECTORY_SEPARATOR ? 'php-cgi.exe' : 'php-cgi' );
		if ( ! is_executable( $cgi ) ) {
			$this->markTestSkipped( 'php-cgi is not installed next to the PHP binary.' );
		}
		$root    = dirname( __DIR__, 2 );
		$command = escapeshellarg( $cgi ) . ' -q -f ' . escapeshellarg( $root . '/bin/validate-jsonld.php' ) . ' ' . escapeshellarg( $root . '/tests/fixtures/broken.html' ) . ' 2>&1';
		exec( $command, $output, $code );

		$this->assertSame( '', trim( implode( "\n", $output ) ), 'No output through a web SAPI.' );
	}

	public function test_missing_file_is_a_usage_error() {
		list( $code ) = $this->run_cli( 'does-not-exist.html' );
		$this->assertSame( 2, $code );
	}
}
