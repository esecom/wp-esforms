<?php
/**
 * Server-side output of the block „esForms Form“.
 *
 * @package ESEcom\Esforms
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$esecom_esforms_slug = (string) ( $attributes['slug'] ?? '' );

if ( ESEcom\Esforms\Renderer::valid_slug( $esecom_esforms_slug ) ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- slug is escaped in Renderer, wrapper attributes by WordPress.
	echo ESEcom\Esforms\Renderer::render( $esecom_esforms_slug, (string) ( $attributes['mode'] ?? 'frame' ), get_block_wrapper_attributes() );
}
