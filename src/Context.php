<?php
/**
 * Collects plain data about the current request for the graph builder.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite;

use AsimSaleem\SchemaMarkupLite\Schema\Article;
use AsimSaleem\SchemaMarkupLite\Schema\Faq;
use AsimSaleem\SchemaMarkupLite\Schema\Text;
use WP_Post;
use WP_Term;

defined( 'ABSPATH' ) || exit;

/**
 * The only place that reads WordPress conditionals, posts and terms. Every
 * value it returns is a plain string, number or array.
 */
final class Context {

	/**
	 * Context for the current front-end request.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return array<string, mixed>
	 */
	public static function current( array $settings ) {
		$context = array(
			'site'    => self::site( $settings ),
			'page'    => array( 'kind' => 'other' ),
			'trail'   => array(),
			'article' => array(),
			'faq'     => array(),
			'product' => array(),
		);

		$home  = array(
			'name' => '' !== $settings['breadcrumb_home'] ? $settings['breadcrumb_home'] : __( 'Home', 'wp-schema-markup-lite' ),
			'url'  => home_url( '/' ),
		);
		$trail = array( $home );

		if ( is_404() ) {
			$context['page']['kind'] = '404';
		} elseif ( is_front_page() ) {
			$context['page'] = array(
				'kind'        => 'front',
				'url'         => home_url( '/' ),
				'title'       => get_bloginfo( 'name' ),
				'description' => get_bloginfo( 'description' ),
			);
			$post            = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$context['faq'] = self::faq( $post );
			}
		} elseif ( is_home() ) {
			$page_id         = (int) get_option( 'page_for_posts' );
			$context['page'] = array(
				'kind'  => 'archive',
				'type'  => 'CollectionPage',
				'url'   => $page_id ? get_permalink( $page_id ) : home_url( '/' ),
				'title' => $page_id ? get_the_title( $page_id ) : get_bloginfo( 'name' ),
			);
			$trail[]         = array(
				'name' => $context['page']['title'],
				'url'  => $context['page']['url'],
			);
		} elseif ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$context['page']    = self::singular_page( $post );
				$trail              = array_merge( $trail, self::singular_trail( $post ) );
				$context['article'] = in_array( $post->post_type, $settings['article_post_types'], true ) ? self::article( $post ) : array();
				$context['faq']     = self::faq( $post );
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$link            = get_term_link( $term );
				$context['page'] = array(
					'kind'        => 'archive',
					'type'        => 'CollectionPage',
					'url'         => is_wp_error( $link ) ? '' : $link,
					'title'       => $term->name,
					'description' => term_description( $term ),
				);
				$trail           = array_merge( $trail, self::term_trail( $term ) );
			}
		} elseif ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			$post_type = is_array( $post_type ) ? reset( $post_type ) : $post_type;
			$link      = get_post_type_archive_link( $post_type );
			if ( $link ) {
				$context['page'] = array(
					'kind'  => 'archive',
					'type'  => 'CollectionPage',
					'url'   => $link,
					'title' => post_type_archive_title( '', false ),
				);
				$trail[]         = array(
					'name' => $context['page']['title'],
					'url'  => $link,
				);
			}
		} elseif ( is_author() ) {
			$author = get_queried_object();
			if ( $author instanceof \WP_User ) {
				$context['page'] = array(
					'kind'  => 'archive',
					'type'  => 'ProfilePage',
					'url'   => get_author_posts_url( $author->ID ),
					'title' => $author->display_name,
				);
				$trail[]         = array(
					'name' => $author->display_name,
					'url'  => $context['page']['url'],
				);
			}
		} elseif ( is_search() ) {
			$title = sprintf(
				/* translators: %s: search query. */
				__( 'Search results for "%s"', 'wp-schema-markup-lite' ),
				get_search_query( false )
			);
			$context['page'] = array(
				'kind'  => 'search',
				'type'  => 'SearchResultsPage',
				'url'   => get_search_link(),
				'title' => $title,
			);
			$trail[]         = array( 'name' => $title );
		}

		if ( count( $trail ) > 1 ) {
			/**
			 * Filter the breadcrumb trail. Each crumb is array( 'name' => ..., 'url' => ... );
			 * the last one may omit the URL.
			 *
			 * @param array[] $trail   Crumbs from home to the current page.
			 * @param array   $context Context collected so far.
			 */
			$context['trail'] = (array) apply_filters( 'wpsml_breadcrumb_trail', $trail, $context );
		}

		return $context;
	}

	/**
	 * Site-wide values.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return array<string, mixed>
	 */
	public static function site( array $settings ) {
		$site = array(
			'home_url'    => home_url( '/' ),
			'name'        => get_bloginfo( 'name' ),
			'description' => get_bloginfo( 'description' ),
			'language'    => get_bloginfo( 'language' ),
			/**
			 * Filter the search URL template used by the SearchAction. Must
			 * contain {search_term_string}.
			 *
			 * @param string $template URL template.
			 */
			'search_url'  => (string) apply_filters( 'wpsml_search_url', home_url( '/' ) . '?s={search_term_string}' ),
		);

		$logo_id = (int) $settings['logo_id'];
		if ( ! $logo_id ) {
			$logo_id = (int) get_theme_mod( 'custom_logo' );
		}
		$image = $logo_id ? wp_get_attachment_image_src( $logo_id, 'full' ) : false;
		if ( $image ) {
			$site['logo_url']    = $image[0];
			$site['logo_width']  = (int) $image[1];
			$site['logo_height'] = (int) $image[2];
		} elseif ( get_site_icon_url() ) {
			$site['logo_url']    = get_site_icon_url( 512 );
			$site['logo_width']  = 512;
			$site['logo_height'] = 512;
		}

		return $site;
	}

	/**
	 * WebPage data for a post, page or custom post type.
	 *
	 * @param WP_Post $post Post.
	 * @return array<string, mixed>
	 */
	private static function singular_page( WP_Post $post ) {
		return array(
			'kind'           => 'singular',
			'url'            => get_permalink( $post ),
			'title'          => get_the_title( $post ),
			'description'    => self::excerpt( $post ),
			'date_published' => get_the_date( 'c', $post ),
			'date_modified'  => get_the_modified_date( 'c', $post ),
		);
	}

	/**
	 * Article data for a post.
	 *
	 * @param WP_Post $post Post.
	 * @return array<string, mixed>
	 */
	private static function article( WP_Post $post ) {
		$author_id = (int) $post->post_author;
		$author    = get_userdata( $author_id );
		$images    = array();
		if ( has_post_thumbnail( $post ) ) {
			$image = wp_get_attachment_image_url( get_post_thumbnail_id( $post ), 'full' );
			if ( $image ) {
				$images[] = $image;
			}
		}

		$section    = '';
		$categories = 'post' === $post->post_type ? get_the_category( $post->ID ) : array();
		if ( $categories ) {
			$section = $categories[0]->name;
		}
		$tags = 'post' === $post->post_type ? get_the_tags( $post->ID ) : array();

		return array(
			'headline'       => get_the_title( $post ),
			'description'    => self::excerpt( $post ),
			'date_published' => get_the_date( 'c', $post ),
			'date_modified'  => get_the_modified_date( 'c', $post ),
			'author'         => array(
				'id'      => $author_id,
				'name'    => $author ? $author->display_name : '',
				'url'     => $author ? get_author_posts_url( $author_id ) : '',
				'same_as' => $author && $author->user_url ? array( $author->user_url ) : array(),
			),
			'images'         => $images,
			'word_count'     => Article::word_count( $post->post_content ),
			'section'        => $section,
			'keywords'       => is_array( $tags ) ? wp_list_pluck( $tags, 'name' ) : array(),
		);
	}

	/**
	 * FAQ pairs from the post's FAQ blocks. None while the visitor has not
	 * entered the password of a protected post.
	 *
	 * @param WP_Post $post Post.
	 * @return array<int, array{question: string, answer: string}>
	 */
	private static function faq( WP_Post $post ) {
		if ( post_password_required( $post ) || ! has_block( Faq::BLOCK, $post ) ) {
			return array();
		}
		return Faq::pairs_from_blocks( parse_blocks( $post->post_content ) );
	}

	/**
	 * Crumbs between home and a singular item, ending with the item.
	 *
	 * @param WP_Post $post Post.
	 * @return array[]
	 */
	private static function singular_trail( WP_Post $post ) {
		$trail = array();

		if ( 'post' === $post->post_type ) {
			$page_for_posts = (int) get_option( 'page_for_posts' );
			if ( $page_for_posts && 'page' === get_option( 'show_on_front' ) ) {
				$trail[] = array(
					'name' => get_the_title( $page_for_posts ),
					'url'  => get_permalink( $page_for_posts ),
				);
			}
			$term = self::primary_term( $post, 'category' );
			if ( $term ) {
				$trail = array_merge( $trail, self::term_trail( $term ) );
			}
		} elseif ( is_post_type_hierarchical( $post->post_type ) ) {
			foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor_id ) {
				$trail[] = array(
					'name' => get_the_title( $ancestor_id ),
					'url'  => get_permalink( $ancestor_id ),
				);
			}
		} else {
			if ( 'product' === $post->post_type && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
				$shop_id = wc_get_page_id( 'shop' );
				$trail[] = array(
					'name' => get_the_title( $shop_id ),
					'url'  => get_permalink( $shop_id ),
				);
			} else {
				$object = get_post_type_object( $post->post_type );
				$link   = get_post_type_archive_link( $post->post_type );
				if ( $object && $link ) {
					$trail[] = array(
						'name' => $object->labels->name,
						'url'  => $link,
					);
				}
			}
			$taxonomy = 'product' === $post->post_type ? 'product_cat' : '';
			if ( '' === $taxonomy ) {
				foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $object ) {
					if ( $object->hierarchical && $object->public ) {
						$taxonomy = $object->name;
						break;
					}
				}
			}
			$term = '' !== $taxonomy ? self::primary_term( $post, $taxonomy ) : null;
			if ( $term ) {
				$trail = array_merge( $trail, self::term_trail( $term ) );
			}
		}

		$trail[] = array(
			'name' => get_the_title( $post ),
			'url'  => get_permalink( $post ),
		);
		return $trail;
	}

	/**
	 * The post's main term: a "primary" term set by a popular SEO plugin
	 * when present, otherwise the deepest of its terms.
	 *
	 * @param WP_Post $post     Post.
	 * @param string  $taxonomy Taxonomy.
	 * @return WP_Term|null
	 */
	private static function primary_term( WP_Post $post, $taxonomy ) {
		$terms = get_the_terms( $post, $taxonomy );
		if ( ! is_array( $terms ) || ! $terms ) {
			return null;
		}

		$primary = (int) get_post_meta( $post->ID, '_yoast_wpseo_primary_' . $taxonomy, true );
		if ( ! $primary ) {
			$primary = (int) get_post_meta( $post->ID, 'rank_math_primary_' . $taxonomy, true );
		}
		foreach ( $terms as $term ) {
			if ( $primary && $term->term_id === $primary ) {
				return $term;
			}
		}

		usort(
			$terms,
			static function ( $a, $b ) use ( $taxonomy ) {
				return count( get_ancestors( $b->term_id, $taxonomy, 'taxonomy' ) ) - count( get_ancestors( $a->term_id, $taxonomy, 'taxonomy' ) );
			}
		);
		return $terms[0];
	}

	/**
	 * Crumbs for a term and its parents.
	 *
	 * @param WP_Term $term Term.
	 * @return array[]
	 */
	private static function term_trail( WP_Term $term ) {
		$trail = array();
		$ids   = array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) );
		$ids[] = $term->term_id;
		foreach ( $ids as $id ) {
			$item = get_term( $id, $term->taxonomy );
			$link = $item instanceof WP_Term ? get_term_link( $item ) : '';
			if ( $item instanceof WP_Term && ! is_wp_error( $link ) ) {
				$trail[] = array(
					'name' => $item->name,
					'url'  => $link,
				);
			}
		}
		return $trail;
	}

	/**
	 * Manual excerpt, or the start of the content.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	private static function excerpt( WP_Post $post ) {
		if ( post_password_required( $post ) ) {
			return '';
		}
		$text = '' !== $post->post_excerpt ? $post->post_excerpt : excerpt_remove_blocks( strip_shortcodes( $post->post_content ) );
		return Text::plain( wp_strip_all_tags( $text ), 300 );
	}
}
