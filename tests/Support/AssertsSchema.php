<?php
/**
 * PHPUnit assertions for JSON-LD.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Support;

use AsimSaleem\SchemaMarkupLite\Schema\Json;

trait AssertsSchema {

	/**
	 * Wrap nodes in a document, encode it like the plugin does, decode it
	 * again and validate the result.
	 *
	 * @param array[] $nodes Nodes.
	 * @return array Decoded document.
	 */
	protected function assertValidGraph( array $nodes ) {
		$document = array(
			'@context' => 'https://schema.org',
			'@graph'   => array_values( $nodes ),
		);
		$script   = Json::script( $document );
		$errors   = SchemaValidator::validate_html( $script );
		$this->assertSame( array(), $errors, "JSON-LD errors:\n" . implode( "\n", $errors ) . "\n" . $script );

		$decoded = json_decode( substr( $script, strpos( $script, '>' ) + 1, -strlen( "</script>\n" ) ), true );
		$this->assertSame( $document, $decoded, 'JSON-LD must survive an encode/decode round trip.' );

		return $decoded;
	}

	/**
	 * Assert that validation fails with a message containing $needle.
	 *
	 * @param array  $nodes  Nodes.
	 * @param string $needle Expected part of an error.
	 * @return void
	 */
	protected function assertInvalidGraph( array $nodes, $needle ) {
		$errors = SchemaValidator::validate(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => array_values( $nodes ),
			)
		);
		$this->assertNotEmpty( $errors, 'Expected validation errors.' );
		$this->assertStringContainsString( $needle, implode( "\n", $errors ) );
	}
}
