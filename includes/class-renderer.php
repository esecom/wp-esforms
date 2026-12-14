<?php
/**
 * Output of a form: placeholder plus embed.js, shared by block and shortcode.
 *
 * @package ESEcom\Esforms
 */

namespace ESEcom\Esforms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders exactly what the „Embed“ dialog in esForms offers for copying. No
 * request to esForms happens here, so pages stay cacheable.
 */
class Renderer {

	public const MODE_FRAME = 'frame';

	public const MODE_INLINE = 'inline';

	/** Handle of embed.js. */
	public const SCRIPT = 'esecom-esforms-embed';

	/**
	 * Whether a slug looks like an esForms slug.
	 *
	 * @param string $slug Slug of the form.
	 */
	public static function valid_slug( string $slug ): bool {
		return 1 === preg_match( '/^[a-z0-9-]{3,40}$/', $slug );
	}

	/**
	 * Mode from user input, defaulting to the frame.
	 *
	 * @param string $mode Mode.
	 */
	public static function mode( string $mode ): string {
		return self::MODE_INLINE === $mode ? self::MODE_INLINE : self::MODE_FRAME;
	}

	/**
	 * HTML for one form, or an empty string without a valid slug.
	 *
	 * @param string $slug       Slug of the form.
	 * @param string $mode       frame or inline.
	 * @param string $attributes Additional wrapper attributes (already escaped), e.g. from get_block_wrapper_attributes().
	 */
	public static function render( string $slug, string $mode = self::MODE_FRAME, string $attributes = '' ): string {
		$slug = strtolower( trim( $slug ) );

		if ( ! self::valid_slug( $slug ) ) {
			return '';
		}

		self::enqueue();

		$extra = self::MODE_INLINE === self::mode( $mode ) ? ' data-esforms-mode="inline"' : '';

		return sprintf(
			'<div %s><div data-esforms="%s"%s></div></div>',
			'' !== $attributes ? $attributes : 'class="esecom-esforms"',
			esc_attr( $slug ),
			$extra
		);
	}

	/**
	 * Load embed.js once, asynchronously in the footer.
	 */
	public static function enqueue(): void {
		if ( ! wp_script_is( self::SCRIPT, 'registered' ) ) {
			wp_register_script(
				self::SCRIPT,
				Connection::base_url() . '/embed.js',
				array(),
				null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- esForms versions embed.js itself; a ?ver would only split the cache.
				array(
					'strategy'  => 'async',
					'in_footer' => true,
				)
			);
		}

		wp_enqueue_script( self::SCRIPT );
	}
}
