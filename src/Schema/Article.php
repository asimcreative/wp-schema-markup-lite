<?php
/**
 * Article / BlogPosting node builder.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the Article node and its author Person for a single post.
 */
final class Article {

	/**
	 * Google truncates longer headlines in rich results.
	 */
	const HEADLINE_MAX = 110;

	/**
	 * Build the article and author nodes.
	 *
	 * Keys: type, url, home_url, headline, description, date_published,
	 * date_modified, timezone, author (array: id, name, url, same_as),
	 * images (URL list), word_count, section, keywords (list), language,
	 * publisher_id, webpage_id.
	 *
	 * @param array<string, mixed> $post Post data.
	 * @return array<int, array<string, mixed>> Article node and Person node; empty when required data is missing.
	 */
	public static function build( array $post ) {
		$url       = isset( $post['url'] ) ? Text::url( $post['url'] ) : '';
		$home      = isset( $post['home_url'] ) ? Text::url( $post['home_url'] ) : '';
		$headline  = isset( $post['headline'] ) ? Text::plain( $post['headline'], self::HEADLINE_MAX ) : '';
		$timezone  = isset( $post['timezone'] ) ? (string) $post['timezone'] : 'UTC';
		$published = isset( $post['date_published'] ) ? Dates::iso8601( $post['date_published'], $timezone ) : '';
		$author    = isset( $post['author'] ) && is_array( $post['author'] ) ? $post['author'] : array();
		$name      = isset( $author['name'] ) ? Text::plain( $author['name'], 100 ) : '';

		if ( '' === $url || '' === $home || '' === $headline || '' === $published || '' === $name ) {
			return array();
		}

		$types = array( 'Article', 'BlogPosting', 'NewsArticle', 'TechArticle' );
		$type  = isset( $post['type'] ) && in_array( $post['type'], $types, true ) ? $post['type'] : 'BlogPosting';

		$person = array(
			'@type' => 'Person',
			'@id'   => Ids::person( $home, isset( $author['id'] ) ? $author['id'] : $name ),
			'name'  => $name,
		);
		if ( ! empty( $author['url'] ) && '' !== Text::url( $author['url'] ) ) {
			$person['url'] = Text::url( $author['url'] );
		}
		if ( ! empty( $author['same_as'] ) && is_array( $author['same_as'] ) ) {
			$same_as = array_values( array_filter( array_map( array( Text::class, 'url' ), $author['same_as'] ) ) );
			if ( $same_as ) {
				$person['sameAs'] = $same_as;
			}
		}

		$node = array(
			'@type'         => $type,
			'@id'           => Ids::page( $url, 'article' ),
			'headline'      => $headline,
			'url'           => $url,
			'datePublished' => $published,
		);

		$modified             = isset( $post['date_modified'] ) ? Dates::iso8601( $post['date_modified'], $timezone ) : '';
		$node['dateModified'] = '' !== $modified && $modified >= $published ? $modified : $published;
		$node['author']       = Ids::ref( $person['@id'] );

		if ( ! empty( $post['publisher_id'] ) ) {
			$node['publisher'] = Ids::ref( (string) $post['publisher_id'] );
		}
		$node['mainEntityOfPage'] = ! empty( $post['webpage_id'] )
			? Ids::ref( (string) $post['webpage_id'] )
			: $url;

		if ( ! empty( $post['description'] ) ) {
			$node['description'] = Text::plain( $post['description'], 300 );
		}
		if ( ! empty( $post['images'] ) && is_array( $post['images'] ) ) {
			$images = array_values( array_unique( array_filter( array_map( array( Text::class, 'url' ), $post['images'] ) ) ) );
			if ( $images ) {
				$node['image'] = $images;
			}
		}
		if ( ! empty( $post['word_count'] ) && (int) $post['word_count'] > 0 ) {
			$node['wordCount'] = (int) $post['word_count'];
		}
		if ( ! empty( $post['section'] ) ) {
			$node['articleSection'] = Text::plain( $post['section'], 100 );
		}
		if ( ! empty( $post['keywords'] ) && is_array( $post['keywords'] ) ) {
			$keywords = array_values( array_filter( array_map( array( Text::class, 'plain' ), $post['keywords'] ) ) );
			if ( $keywords ) {
				$node['keywords'] = implode( ', ', array_slice( $keywords, 0, 20 ) );
			}
		}
		if ( ! empty( $post['language'] ) ) {
			$node['inLanguage'] = WebSite::language( $post['language'] );
		}

		return array( $node, $person );
	}

	/**
	 * Count words in post content: tags, shortcodes and block comments are
	 * ignored, and scripts that do not use spaces (Urdu does) are handled.
	 *
	 * @param string $content Post content.
	 * @return int
	 */
	public static function word_count( $content ) {
		$text = (string) preg_replace( '/<!--.*?-->/s', ' ', (string) $content );
		$text = (string) preg_replace( '/\[\/?[a-zA-Z0-9_\-]+[^\]]*\]/', ' ', $text );
		$text = Text::plain( $text );
		if ( '' === $text ) {
			return 0;
		}
		return count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) );
	}
}
