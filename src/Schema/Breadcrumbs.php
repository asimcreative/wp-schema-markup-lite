<?php
/**
 * BreadcrumbList node builder.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a trail of name/url pairs into a BreadcrumbList.
 */
final class Breadcrumbs {

	/**
	 * Build the node.
	 *
	 * @param array<int, array{name?: string, url?: string}> $trail    Crumbs from home to the current page.
	 * @param string                                         $page_url Current page URL (used for the @id).
	 * @return array<string, mixed>|null Null when fewer than two usable crumbs remain.
	 */
	public static function build( array $trail, $page_url ) {
		$page_url = Text::url( $page_url );
		if ( '' === $page_url ) {
			return null;
		}

		$crumbs = array();
		$last   = count( $trail ) - 1;
		foreach ( array_values( $trail ) as $index => $crumb ) {
			if ( ! is_array( $crumb ) ) {
				continue;
			}
			$name = isset( $crumb['name'] ) ? Text::plain( $crumb['name'], 150 ) : '';
			$url  = isset( $crumb['url'] ) ? Text::url( $crumb['url'] ) : '';
			// Every crumb needs a name; all but the current page need a URL.
			if ( '' === $name || ( '' === $url && $index !== $last ) ) {
				continue;
			}
			// Skip consecutive duplicates (e.g. a page that is also the shop page).
			$previous = end( $crumbs );
			if ( $previous && '' !== $url && isset( $previous['url'] ) && $previous['url'] === $url ) {
				continue;
			}
			$crumbs[] = array(
				'name' => $name,
				'url'  => $url,
			);
		}

		if ( count( $crumbs ) < 2 ) {
			return null;
		}

		$items = array();
		foreach ( $crumbs as $index => $crumb ) {
			$item = array(
				'@type'    => 'ListItem',
				'position' => $index + 1,
				'name'     => $crumb['name'],
			);
			if ( '' !== $crumb['url'] ) {
				$item['item'] = $crumb['url'];
			}
			$items[] = $item;
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => Ids::page( $page_url, 'breadcrumb' ),
			'itemListElement' => $items,
		);
	}
}
