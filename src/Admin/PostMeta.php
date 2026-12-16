<?php
/**
 * Per-post "no schema markup" toggle.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Admin;

use AsimSaleem\SchemaMarkupLite\Output;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the meta key and a small side meta box. Works in the classic
 * editor and the block editor (meta boxes are shown below the content).
 */
final class PostMeta {

	const NONCE = 'wpsml_post_meta';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Register the protected meta key for every post type.
	 *
	 * @return void
	 */
	public function register_meta() {
		register_post_meta(
			'',
			Output::DISABLE_META,
			array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
				'show_in_rest'      => true,
			)
		);
	}

	/**
	 * Add the box to public post types.
	 *
	 * @param string $post_type Current post type.
	 * @return void
	 */
	public function add_meta_box( $post_type ) {
		$object = get_post_type_object( $post_type );
		if ( ! $object || ! $object->public || 'attachment' === $post_type ) {
			return;
		}
		add_meta_box(
			'wpsml-schema',
			__( 'Schema markup', 'wp-schema-markup-lite' ),
			array( $this, 'render' ),
			$post_type,
			'side',
			'low'
		);
	}

	/**
	 * Render the checkbox.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function render( $post ) {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		printf(
			'<label for="wpsml-disable"><input type="checkbox" id="wpsml-disable" name="wpsml_disable" value="1" %1$s /> %2$s</label><p class="description">%3$s</p>',
			checked( (bool) get_post_meta( $post->ID, Output::DISABLE_META, true ), true, false ),
			esc_html__( 'No JSON-LD on this page', 'wp-schema-markup-lite' ),
			esc_html__( 'Use this when another plugin or the theme already prints schema here.', 'wp-schema-markup-lite' )
		);
	}

	/**
	 * Save the checkbox.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE . '_nonce' ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		unset( $post );

		if ( ! empty( $_POST['wpsml_disable'] ) ) {
			update_post_meta( $post_id, Output::DISABLE_META, true );
		} else {
			delete_post_meta( $post_id, Output::DISABLE_META );
		}
	}
}
