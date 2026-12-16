<?php
/**
 * Prints the JSON-LD script in the page head.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite;

use AsimSaleem\SchemaMarkupLite\Schema\Graph;
use AsimSaleem\SchemaMarkupLite\Schema\Json;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks into wp_head and prints one script element per page.
 */
final class Output {

	/**
	 * Post meta key that turns the markup off for a single post.
	 */
	const DISABLE_META = '_wpsml_disable';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_head', array( $this, 'print_script' ), 2 );
	}

	/**
	 * Print the script element.
	 *
	 * @return void
	 */
	public function print_script() {
		if ( is_feed() || is_robots() || is_trackback() || is_embed() ) {
			return;
		}

		$settings = Plugin::settings();
		$enabled  = true;
		if ( is_singular() && get_post_meta( (int) get_queried_object_id(), self::DISABLE_META, true ) ) {
			$enabled = false;
		}

		/**
		 * Whether to print schema markup on the current request.
		 *
		 * @param bool  $enabled  True unless turned off for this post.
		 * @param array $settings Settings.
		 */
		if ( ! apply_filters( 'wpsml_enabled', $enabled, $settings ) ) {
			return;
		}

		$document = self::document( $settings, Context::current( $settings ) );

		// Json::script() hex-escapes <, > and & inside the JSON, so the element cannot be broken out of.
		echo Json::script( $document ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Build the filtered document for a context.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $context  Context.
	 * @return array<string, mixed>
	 */
	public static function document( array $settings, array $context ) {
		/**
		 * Filter the request context before nodes are built: page data,
		 * breadcrumb trail, article, FAQ pairs and product.
		 *
		 * @param array $context  Context.
		 * @param array $settings Settings.
		 */
		$context = (array) apply_filters( 'wpsml_context', $context, $settings );

		$document = Graph::build(
			$settings,
			$context,
			static function ( $key, $node, $context ) {
				/**
				 * Filter one node. Return false to remove it. $key is one of
				 * organization, website, webpage, breadcrumb, article, person,
				 * faq or product.
				 *
				 * @param array $node    Node.
				 * @param array $context Context.
				 */
				return apply_filters( "wpsml_node_{$key}", $node, $context );
			}
		);

		/**
		 * Filter the complete document right before it is printed.
		 *
		 * @param array $document Document with @context and @graph.
		 * @param array $context  Context.
		 */
		$filtered = apply_filters( 'wpsml_graph', $document, $context );

		return is_array( $filtered ) ? $filtered : $document;
	}
}
