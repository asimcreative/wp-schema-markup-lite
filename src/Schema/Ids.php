<?php
/**
 * Stable @id values.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Every node gets an @id made from a URL and a fragment, so nodes can point
 * to each other ("publisher": {"@id": ".../#organization"}) and the same
 * entity keeps the same id on every page.
 */
final class Ids {

	/**
	 * Home URL with exactly one trailing slash.
	 *
	 * @param string $home_url Home URL.
	 * @return string
	 */
	public static function home( $home_url ) {
		return rtrim( (string) $home_url, '/' ) . '/';
	}

	/**
	 * Site-wide entity id, e.g. https://example.com/#organization.
	 *
	 * @param string $home_url Home URL.
	 * @param string $fragment Fragment without "#".
	 * @return string
	 */
	public static function site( $home_url, $fragment ) {
		return self::home( $home_url ) . '#' . $fragment;
	}

	/**
	 * Page-level entity id, e.g. https://example.com/hello/#article.
	 *
	 * @param string $url      Page URL.
	 * @param string $fragment Fragment without "#".
	 * @return string
	 */
	public static function page( $url, $fragment ) {
		$url = (string) $url;
		$pos = strpos( $url, '#' );
		if ( false !== $pos ) {
			$url = substr( $url, 0, $pos );
		}
		return $url . '#' . $fragment;
	}

	/**
	 * Id of a person (post author).
	 *
	 * @param string     $home_url Home URL.
	 * @param string|int $key      Stable key, e.g. the user ID.
	 * @return string
	 */
	public static function person( $home_url, $key ) {
		return self::home( $home_url ) . '#/schema/person/' . rawurlencode( (string) $key );
	}

	/**
	 * Reference to another node.
	 *
	 * @param string $id Node id.
	 * @return array{@id: string}
	 */
	public static function ref( $id ) {
		return array( '@id' => $id );
	}
}
