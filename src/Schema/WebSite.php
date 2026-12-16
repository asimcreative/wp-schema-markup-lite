<?php
/**
 * WebSite and WebPage node builders.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * The site itself (with a SearchAction for the sitelinks search box) and the
 * page being viewed.
 */
final class WebSite {

	/**
	 * Placeholder used in the search URL template.
	 */
	const SEARCH_PLACEHOLDER = '{search_term_string}';

	/**
	 * Build the WebSite node.
	 *
	 * @param array<string, mixed> $site home_url, name, description, language, search_url (template containing
	 *                                   {search_term_string}, defaults to ?s=), publisher_id.
	 * @param bool                 $with_search Add a SearchAction.
	 * @return array<string, mixed>|null
	 */
	public static function build( array $site, $with_search = true ) {
		$home = isset( $site['home_url'] ) ? Text::url( $site['home_url'] ) : '';
		$name = isset( $site['name'] ) ? Text::plain( $site['name'], 200 ) : '';
		if ( '' === $home || '' === $name ) {
			return null;
		}

		$node = array(
			'@type' => 'WebSite',
			'@id'   => Ids::site( $home, 'website' ),
			'url'   => Ids::home( $home ),
			'name'  => $name,
		);
		if ( ! empty( $site['description'] ) ) {
			$node['description'] = Text::plain( $site['description'], 500 );
		}
		if ( ! empty( $site['publisher_id'] ) ) {
			$node['publisher'] = Ids::ref( (string) $site['publisher_id'] );
		}
		if ( ! empty( $site['language'] ) ) {
			$node['inLanguage'] = self::language( $site['language'] );
		}

		if ( $with_search ) {
			$template = isset( $site['search_url'] ) ? (string) $site['search_url'] : '';
			if ( false === strpos( $template, self::SEARCH_PLACEHOLDER ) ) {
				$template = Ids::home( $home ) . '?s=' . self::SEARCH_PLACEHOLDER;
			}
			$node['potentialAction'] = array(
				array(
					'@type'       => 'SearchAction',
					'target'      => array(
						'@type'       => 'EntryPoint',
						'urlTemplate' => $template,
					),
					'query-input' => 'required name=search_term_string',
				),
			);
		}

		return $node;
	}

	/**
	 * Build the WebPage node for the current URL.
	 *
	 * @param array<string, mixed> $page url, title, description, type (WebPage, CollectionPage,
	 *                                   SearchResultsPage, ProfilePage, AboutPage, ContactPage),
	 *                                   website_id, breadcrumb_id, language, date_published, date_modified.
	 * @return array<string, mixed>|null
	 */
	public static function page( array $page ) {
		$url   = isset( $page['url'] ) ? Text::url( $page['url'] ) : '';
		$title = isset( $page['title'] ) ? Text::plain( $page['title'], 200 ) : '';
		if ( '' === $url || '' === $title ) {
			return null;
		}

		$types = array( 'WebPage', 'CollectionPage', 'SearchResultsPage', 'ProfilePage', 'AboutPage', 'ContactPage', 'ItemPage', 'FAQPage' );
		$type  = isset( $page['type'] ) && in_array( $page['type'], $types, true ) ? $page['type'] : 'WebPage';

		$node = array(
			'@type' => $type,
			'@id'   => Ids::page( $url, 'webpage' ),
			'url'   => $url,
			'name'  => $title,
		);
		if ( ! empty( $page['description'] ) ) {
			$node['description'] = Text::plain( $page['description'], 500 );
		}
		if ( ! empty( $page['website_id'] ) ) {
			$node['isPartOf'] = Ids::ref( (string) $page['website_id'] );
		}
		if ( ! empty( $page['breadcrumb_id'] ) ) {
			$node['breadcrumb'] = Ids::ref( (string) $page['breadcrumb_id'] );
		}
		if ( ! empty( $page['language'] ) ) {
			$node['inLanguage'] = self::language( $page['language'] );
		}
		foreach ( array(
			'date_published' => 'datePublished',
			'date_modified'  => 'dateModified',
		) as $key => $property ) {
			if ( ! empty( $page[ $key ] ) ) {
				$date = Dates::iso8601( $page[ $key ] );
				if ( '' !== $date ) {
					$node[ $property ] = $date;
				}
			}
		}

		return $node;
	}

	/**
	 * BCP 47 language tag from a WordPress locale ("ur_PK" => "ur-PK").
	 *
	 * @param string $locale Locale.
	 * @return string
	 */
	public static function language( $locale ) {
		return str_replace( '_', '-', (string) preg_replace( '/[^A-Za-z_\-]/', '', (string) $locale ) );
	}
}
