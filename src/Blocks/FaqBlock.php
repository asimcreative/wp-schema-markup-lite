<?php
/**
 * FAQ (Schema) block registration and rendering.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * Dynamic block registered from blocks/faq/block.json. The questions are
 * printed as <details>/<summary> elements, which are keyboard and screen
 * reader accessible without any JavaScript. The same pairs feed the
 * FAQPage node (see Context::faq()).
 */
final class FaqBlock {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Register the block type and its script translations.
	 *
	 * @return void
	 */
	public function register_block() {
		$type = register_block_type(
			WPSML_DIR . 'blocks/faq',
			array( 'render_callback' => array( __CLASS__, 'render' ) )
		);
		if ( $type && ! empty( $type->editor_script_handles ) ) {
			foreach ( $type->editor_script_handles as $handle ) {
				wp_set_script_translations( $handle, 'wp-schema-markup-lite', WPSML_DIR . 'languages' );
			}
		}
	}

	/**
	 * Render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$items = self::items( isset( $attributes['items'] ) ? $attributes['items'] : array() );
		if ( ! $items ) {
			return '';
		}
		return self::render_items(
			$items,
			! empty( $attributes['openFirst'] ),
			get_block_wrapper_attributes( array( 'class' => 'wpsml-faq' ) )
		);
	}

	/**
	 * Complete pairs only.
	 *
	 * @param mixed $items Raw items attribute.
	 * @return array<int, array{question: string, answer: string}>
	 */
	public static function items( $items ) {
		$clean = array();
		if ( ! is_array( $items ) ) {
			return $clean;
		}
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || empty( $item['question'] ) || empty( $item['answer'] ) ) {
				continue;
			}
			$question = trim( wp_strip_all_tags( (string) $item['question'] ) );
			$answer   = trim( (string) $item['answer'] );
			if ( '' !== $question && '' !== trim( wp_strip_all_tags( $answer ) ) ) {
				$clean[] = array(
					'question' => $question,
					'answer'   => $answer,
				);
			}
		}
		return $clean;
	}

	/**
	 * HTML for the accordion.
	 *
	 * @param array[] $items      Clean pairs.
	 * @param bool    $open_first Open the first item.
	 * @param string  $wrapper    Escaped wrapper attributes from get_block_wrapper_attributes().
	 * @return string
	 */
	public static function render_items( array $items, $open_first, $wrapper ) {
		$html = '<div ' . $wrapper . '>';
		foreach ( $items as $index => $item ) {
			$answer = wp_kses_post( $item['answer'] );
			if ( ! preg_match( '#<(p|ul|ol|div|h[1-6]|table|blockquote)\b#i', $answer ) ) {
				$answer = '<p>' . $answer . '</p>';
			}
			$html .= sprintf(
				'<details class="wpsml-faq__item"%1$s><summary class="wpsml-faq__question">%2$s</summary><div class="wpsml-faq__answer">%3$s</div></details>',
				( 0 === $index && $open_first ) ? ' open' : '',
				esc_html( $item['question'] ),
				$answer
			);
		}
		return $html . '</div>';
	}
}
