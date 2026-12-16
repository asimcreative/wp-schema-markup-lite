<?php
/**
 * Small string helpers shared by the schema builders.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free text cleaning. No WordPress functions are used, so every
 * builder that relies on it can be tested with plain PHPUnit.
 */
final class Text {

	/**
	 * Plain text: tags removed, entities decoded, whitespace collapsed and
	 * the result cut to $max characters.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $max   Maximum length in characters, 0 for no limit.
	 * @return string
	 */
	public static function plain( $value, $max = 0 ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$text = (string) $value;
		// Remove script and style contents, not only the tags.
		$text = (string) preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $text );
		$text = strip_tags( $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Framework-free helper.
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $text );
		$text = trim( $text );

		return $max > 0 ? self::truncate( $text, $max ) : $text;
	}

	/**
	 * Cut text to $max characters on a word boundary where possible and add
	 * an ellipsis when something was removed. The result, ellipsis included,
	 * is never longer than $max.
	 *
	 * @param string $text Text.
	 * @param int    $max  Maximum length in characters.
	 * @return string
	 */
	public static function truncate( $text, $max ) {
		$text = (string) $text;
		if ( $max < 1 || self::length( $text ) <= $max ) {
			return $text;
		}

		$cut   = self::substr( $text, 0, $max - 1 );
		$space = function_exists( 'mb_strrpos' ) ? mb_strrpos( $cut, ' ', 0, 'UTF-8' ) : strrpos( $cut, ' ' );
		if ( false !== $space && $space > (int) ( $max * 0.6 ) ) {
			$cut = self::substr( $cut, 0, $space );
		}

		return rtrim( $cut, " \t\n\r\0\x0B,;:-" ) . "\u{2026}";
	}

	/**
	 * Multibyte-safe length.
	 *
	 * @param string $text Text.
	 * @return int
	 */
	public static function length( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
	}

	/**
	 * Multibyte-safe substring.
	 *
	 * @param string $text   Text.
	 * @param int    $start  Start.
	 * @param int    $length Length.
	 * @return string
	 */
	public static function substr( $text, $start, $length ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, $start, $length, 'UTF-8' ) : substr( $text, $start, $length );
	}

	/**
	 * An absolute http(s) URL, or an empty string.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function url( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$url = trim( $value );
		if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
			return '';
		}
		// Spaces are the most common copy-paste problem; encode them.
		$url = str_replace( ' ', '%20', $url );

		return false === filter_var( $url, FILTER_VALIDATE_URL ) ? '' : $url;
	}
}
