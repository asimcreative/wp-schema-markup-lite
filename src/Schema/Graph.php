<?php
/**
 * Assembles all nodes into one JSON-LD @graph.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free graph assembly.
 *
 * The caller (Output, in WordPress) collects plain data about the current
 * request into a context array:
 *
 *     site    => home_url, name, description, language, logo_url, logo_width,
 *                logo_height, search_url
 *     page    => kind (front, singular, archive, search, 404, other), url,
 *                title, description, type, date_published, date_modified
 *     trail   => breadcrumb crumbs (name, url) from home to the page
 *     article => Article::build() input, or empty
 *     faq     => question/answer pairs, or empty
 *     product => Product::build() input, or empty
 *
 * and gets back a document ready for Json::script().
 */
final class Graph {

	/**
	 * Build the document.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @param array<string, mixed> $context  Request context (see class doc).
	 * @param callable|null        $filter   Called as $filter( $key, $node, $context ) for every node;
	 *                                       return an array to keep (possibly changed) or anything else to drop it.
	 * @return array{@context: string, @graph: array<int, array<string, mixed>>}
	 */
	public static function build( array $settings, array $context, $filter = null ) {
		$site = isset( $context['site'] ) && is_array( $context['site'] ) ? $context['site'] : array();
		$page = isset( $context['page'] ) && is_array( $context['page'] ) ? $context['page'] : array();
		$kind = isset( $page['kind'] ) ? (string) $page['kind'] : 'other';
		$url  = isset( $page['url'] ) ? Text::url( $page['url'] ) : '';

		$nodes = array();

		$organization          = Organization::build( $settings, $site );
		$nodes['organization'] = $organization;
		$org_id                = $organization ? $organization['@id'] : '';

		if ( ! empty( $settings['website'] ) ) {
			$nodes['website'] = WebSite::build(
				array_merge( $site, array( 'publisher_id' => $org_id ) ),
				! empty( $settings['search_action'] )
			);
		}
		$website_id = ! empty( $nodes['website'] ) ? $nodes['website']['@id'] : '';

		if ( '404' === $kind || '' === $url ) {
			return self::finish( $nodes, $context, $filter );
		}

		$breadcrumb = null;
		if ( ! empty( $settings['breadcrumbs'] ) && ! empty( $context['trail'] ) && is_array( $context['trail'] ) ) {
			$breadcrumb = Breadcrumbs::build( $context['trail'], $url );
		}

		$product = null;
		if ( ! empty( $settings['product'] ) && ! empty( $context['product'] ) && is_array( $context['product'] ) ) {
			$product = Product::build( array_merge( $context['product'], array( 'seller_id' => $org_id ) ) );
		}

		$page_type = isset( $page['type'] ) ? $page['type'] : 'WebPage';
		if ( $product ) {
			$page_type = 'ItemPage';
		}
		$webpage          = WebSite::page(
			array_merge(
				$page,
				array(
					'url'           => $url,
					'type'          => $page_type,
					'website_id'    => $website_id,
					'breadcrumb_id' => $breadcrumb ? $breadcrumb['@id'] : '',
					'language'      => isset( $site['language'] ) ? $site['language'] : '',
				)
			)
		);
		$nodes['webpage'] = $webpage;
		$webpage_id       = $webpage ? $webpage['@id'] : '';

		$nodes['breadcrumb'] = $breadcrumb;

		if ( ! empty( $settings['article'] ) && ! empty( $context['article'] ) && is_array( $context['article'] ) ) {
			$article = Article::build(
				array_merge(
					$context['article'],
					array(
						'type'         => isset( $settings['article_type'] ) ? $settings['article_type'] : 'BlogPosting',
						'url'          => $url,
						'home_url'     => isset( $site['home_url'] ) ? $site['home_url'] : '',
						'publisher_id' => $org_id,
						'webpage_id'   => $webpage_id,
						'language'     => isset( $site['language'] ) ? $site['language'] : '',
					)
				)
			);
			if ( $article ) {
				$nodes['article'] = $article[0];
				$nodes['person']  = $article[1];
			}
		}

		if ( ! empty( $settings['faq'] ) && ! empty( $context['faq'] ) && is_array( $context['faq'] ) ) {
			$nodes['faq'] = Faq::build( $context['faq'], $url, $webpage_id );
		}

		$nodes['product'] = $product;

		return self::finish( $nodes, $context, $filter );
	}

	/**
	 * Apply the filter, drop empty nodes and references to dropped nodes.
	 *
	 * @param array<string, array|null> $nodes   Nodes by key.
	 * @param array<string, mixed>      $context Context.
	 * @param callable|null             $filter  Filter.
	 * @return array{@context: string, @graph: array<int, array<string, mixed>>}
	 */
	private static function finish( array $nodes, array $context, $filter ) {
		$graph = array();
		foreach ( $nodes as $key => $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			if ( is_callable( $filter ) ) {
				$node = call_user_func( $filter, $key, $node, $context );
				if ( ! is_array( $node ) || empty( $node['@type'] ) ) {
					continue;
				}
			}
			$graph[] = $node;
		}

		$ids = array();
		foreach ( $graph as $node ) {
			if ( isset( $node['@id'] ) ) {
				$ids[ $node['@id'] ] = true;
			}
		}
		foreach ( $graph as $index => $node ) {
			$graph[ $index ] = self::prune_refs( $node, $ids );
		}

		return array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);
	}

	/**
	 * Remove top-level properties that only reference a node that is not in
	 * the graph (for example a publisher removed through a filter).
	 *
	 * @param array<string, mixed> $node Node.
	 * @param array<string, bool>  $ids  Ids in the graph.
	 * @return array<string, mixed>
	 */
	private static function prune_refs( array $node, array $ids ) {
		foreach ( $node as $property => $value ) {
			if ( '@id' === $property || ! is_array( $value ) ) {
				continue;
			}
			if ( array( '@id' ) === array_keys( $value ) && ! isset( $ids[ $value['@id'] ] ) && ! self::defined_inside( $node, $value['@id'] ) ) {
				unset( $node[ $property ] );
			}
		}
		return $node;
	}

	/**
	 * Whether the node itself defines a nested node with this id (the
	 * Organization's logo, for example).
	 *
	 * @param mixed  $data Data.
	 * @param string $id   Id.
	 * @return bool
	 */
	private static function defined_inside( $data, $id ) {
		if ( ! is_array( $data ) ) {
			return false;
		}
		if ( isset( $data['@id'] ) && $data['@id'] === $id && count( $data ) > 1 ) {
			return true;
		}
		foreach ( $data as $value ) {
			if ( is_array( $value ) && self::defined_inside( $value, $id ) ) {
				return true;
			}
		}
		return false;
	}
}
