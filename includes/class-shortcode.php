<?php
/**
 * Shortcode [esforms form="slug" mode="inline"] for page builders and the classic editor.
 *
 * @package ESEcom\Esforms
 */

namespace ESEcom\Esforms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode with the same output as the block.
 */
class Shortcode {

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_shortcode( 'esforms', array( self::class, 'render' ) );
	}

	/**
	 * Render the shortcode.
	 *
	 * @param array|string $atts Attributes.
	 */
	public static function render( $atts ): string {
		$atts = shortcode_atts(
			array(
				'form' => '',
				'id'   => '',
				'mode' => Renderer::MODE_FRAME,
			),
			is_array( $atts ) ? $atts : array(),
			'esforms'
		);

		$slug = '' !== $atts['form'] ? $atts['form'] : $atts['id'];

		return Renderer::render( (string) $slug, (string) $atts['mode'] );
	}
}
