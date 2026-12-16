<?php
/**
 * FAQPage node builder.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Builds a FAQPage from question/answer pairs, and collects those pairs from
 * the FAQ blocks in a post.
 */
final class Faq {

	/**
	 * Name of the FAQ block.
	 */
	const BLOCK = 'wpsml/faq';

	/**
	 * HTML tags Google allows in an Answer's text.
	 */
	const ANSWER_TAGS = '<h1><h2><h3><h4><h5><h6><br><ol><ul><li><a><p><div><b><strong><i><em>';

	/**
	 * Build the node.
	 *
	 * @param array<int, array{question?: string, answer?: string}> $pairs    Questions and answers.
	 * @param string                                                 $page_url Page URL.
	 * @param string                                                 $webpage_id Optional WebPage @id for isPartOf.
	 * @return array<string, mixed>|null Null without at least one complete pair.
	 */
	public static function build( array $pairs, $page_url, $webpage_id = '' ) {
		$page_url = Text::url( $page_url );
		if ( '' === $page_url ) {
			return null;
		}

		$questions = array();
		$seen      = array();
		foreach ( $pairs as $pair ) {
			if ( ! is_array( $pair ) ) {
				continue;
			}
			$question = isset( $pair['question'] ) ? Text::plain( $pair['question'], 300 ) : '';
			$answer   = isset( $pair['answer'] ) ? self::answer_html( $pair['answer'] ) : '';
			if ( '' === $question || '' === $answer || isset( $seen[ strtolower( $question ) ] ) ) {
				continue;
			}
			$seen[ strtolower( $question ) ] = true;

			$questions[] = array(
				'@type'          => 'Question',
				'name'           => $question,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer,
				),
			);
		}

		if ( ! $questions ) {
			return null;
		}

		$node = array(
			'@type'      => 'FAQPage',
			'@id'        => Ids::page( $page_url, 'faq' ),
			'url'        => $page_url,
			'mainEntity' => $questions,
		);
		if ( '' !== $webpage_id ) {
			$node['isPartOf'] = Ids::ref( $webpage_id );
		}
		return $node;
	}

	/**
	 * Answer text: only the tags Google supports, attributes removed except
	 * href on links, whitespace tidied.
	 *
	 * @param mixed $html Answer HTML from the block editor.
	 * @return string
	 */
	public static function answer_html( $html ) {
		if ( ! is_scalar( $html ) ) {
			return '';
		}
		$html = (string) preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', '', (string) $html );
		$html = strip_tags( $html, self::ANSWER_TAGS ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Allow-list of tags, framework-free.

		// Drop every attribute except a safe href on <a>.
		$html = (string) preg_replace_callback(
			'#<(a|[a-z0-9]+)\b([^>]*)>#i',
			static function ( $m ) {
				$tag = strtolower( $m[1] );
				if ( 'a' === $tag && preg_match( '#\bhref\s*=\s*(["\'])(.*?)\1#i', $m[2], $href ) ) {
					$url = Text::url( html_entity_decode( $href[2], ENT_QUOTES, 'UTF-8' ) );
					return '' === $url ? '<a>' : '<a href="' . htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' ) . '">';
				}
				return '<' . $tag . ( '/' === substr( trim( $m[2] ), -1 ) ? ' /' : '' ) . '>';
			},
			$html
		);

		$html = trim( (string) preg_replace( '/\s+/u', ' ', $html ) );
		return '' === Text::plain( $html ) ? '' : $html;
	}

	/**
	 * Collect question/answer pairs from parsed blocks (the output of
	 * parse_blocks()), including FAQ blocks nested in groups and columns.
	 *
	 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
	 * @return array<int, array{question: string, answer: string}>
	 */
	public static function pairs_from_blocks( array $blocks ) {
		$pairs = array();
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			if ( isset( $block['blockName'] ) && self::BLOCK === $block['blockName']
				&& ! empty( $block['attrs']['items'] ) && is_array( $block['attrs']['items'] )
				&& empty( $block['attrs']['hideFromSchema'] ) ) {
				foreach ( $block['attrs']['items'] as $item ) {
					if ( is_array( $item ) ) {
						$pairs[] = array(
							'question' => isset( $item['question'] ) ? (string) $item['question'] : '',
							'answer'   => isset( $item['answer'] ) ? (string) $item['answer'] : '',
						);
					}
				}
			}
			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$pairs = array_merge( $pairs, self::pairs_from_blocks( $block['innerBlocks'] ) );
			}
		}
		return $pairs;
	}
}
