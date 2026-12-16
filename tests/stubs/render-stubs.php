<?php
/**
 * Minimal escaping stubs for rendering tests. They are stricter than the
 * real functions, which is fine for checking our own markup.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $text ) {
		return trim( strip_tags( preg_replace( '#<(script|style)[^>]*?>.*?</\1>#si', '', (string) $text ) ) );
	}
}

if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( $html ) {
		$html = preg_replace( '#<(script|style)[^>]*?>.*?</\1>#si', '', (string) $html );
		$html = strip_tags( $html, '<p><a><strong><em><b><i><ul><ol><li><br>' );
		return preg_replace( '#\s+on[a-z]+="[^"]*"#i', '', $html );
	}
}
