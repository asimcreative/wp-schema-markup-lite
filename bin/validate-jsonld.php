<?php
/**
 * Validate JSON-LD from a file, a saved web page or standard input.
 *
 * Usage:
 *   php bin/validate-jsonld.php page.html
 *   php bin/validate-jsonld.php graph.json
 *   curl -s https://example.com/ | php bin/validate-jsonld.php -
 *
 * Every <script type="application/ld+json"> element in an HTML document is
 * checked; a .json file is checked as one document. Exit code 0 when all
 * documents pass, 1 when any fails, 2 on usage errors.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

// Command line only. This must stay the first statement: if the file is
// requested through a web server, it stops before loading or printing anything.
if ( 'cli' !== PHP_SAPI ) {
	exit( 2 );
}

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput

require dirname( __DIR__ ) . '/tests/Support/SchemaValidator.php';

use AsimSaleem\SchemaMarkupLite\Tests\Support\SchemaValidator;

$source = isset( $argv[1] ) ? $argv[1] : '';
if ( '' === $source || in_array( $source, array( '-h', '--help' ), true ) ) {
	fwrite( STDERR, "Usage: php bin/validate-jsonld.php <file.html|file.json|->\n" );
	exit( 2 );
}

$input = '-' === $source ? stream_get_contents( STDIN ) : ( is_readable( $source ) ? file_get_contents( $source ) : false );
if ( false === $input ) {
	fwrite( STDERR, "Cannot read $source\n" );
	exit( 2 );
}

$documents = array();
if ( preg_match_all( '#<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $input, $matches ) ) {
	$documents = $matches[1];
} elseif ( '' !== trim( $input ) && in_array( ltrim( $input )[0], array( '{', '[' ), true ) ) {
	$documents = array( $input );
}

if ( ! $documents ) {
	fwrite( STDERR, "No JSON-LD found in $source\n" );
	exit( 1 );
}

$failed = 0;
foreach ( $documents as $index => $json ) {
	$number = $index + 1;
	$errors = SchemaValidator::validate_json( $json );
	$data   = json_decode( $json, true );
	$types  = array();
	if ( is_array( $data ) ) {
		foreach ( isset( $data['@graph'] ) && is_array( $data['@graph'] ) ? $data['@graph'] : array( $data ) as $node ) {
			if ( is_array( $node ) && isset( $node['@type'] ) && is_string( $node['@type'] ) ) {
				$types[] = $node['@type'];
			}
		}
	}
	$label = $types ? implode( ', ', $types ) : 'unknown';

	if ( $errors ) {
		++$failed;
		echo "FAIL  #$number ($label)\n";
		foreach ( $errors as $error ) {
			echo "      - $error\n";
		}
	} else {
		echo "OK    #$number ($label)\n";
	}
}

exit( $failed ? 1 : 0 );
