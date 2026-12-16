<?php
/**
 * Safe JSON-LD encoding.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Encodes a graph for a <script type="application/ld+json"> element.
 *
 * "<", ">" and "&" are written as \u003C, \u003E and \u0026, so a post title
 * containing "</script>" or "<!--" can never end the element early. Slashes
 * and non-ASCII text (Urdu, emoji) stay readable.
 */
final class Json {

	const FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_INVALID_UTF8_SUBSTITUTE;

	/**
	 * Encode data.
	 *
	 * @param mixed $data   Data.
	 * @param bool  $pretty Pretty print (used for the admin preview).
	 * @return string Empty string on failure.
	 */
	public static function encode( $data, $pretty = false ) {
		$flags = self::FLAGS | ( $pretty ? JSON_PRETTY_PRINT : 0 );
		$json  = function_exists( 'wp_json_encode' )
			? wp_json_encode( $data, $flags )
			: json_encode( $data, $flags ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Fallback outside WordPress.

		return is_string( $json ) ? $json : '';
	}

	/**
	 * Full script element, or an empty string when there is nothing to print.
	 *
	 * @param array<string, mixed> $document JSON-LD document.
	 * @return string
	 */
	public static function script( array $document ) {
		if ( empty( $document['@graph'] ) && empty( $document['@type'] ) ) {
			return '';
		}
		$json = self::encode( $document );
		if ( '' === $json ) {
			return '';
		}
		return '<script type="application/ld+json" class="wpsml-schema">' . $json . "</script>\n";
	}
}
