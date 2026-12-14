<?php
/**
 * REST route for the editor: list of forms, fetched server-side.
 *
 * @package ESEcom\Esforms
 */

namespace ESEcom\Esforms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GET /wp-json/esecom-esforms/v1/forms — the token never leaves the server.
 */
class Rest {

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Register the route.
	 */
	public static function routes(): void {
		register_rest_route(
			'esecom-esforms/v1',
			'/forms',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'forms' ),
				'permission_callback' => static fn () => current_user_can( 'edit_posts' ),
				'args'                => array(
					'refresh' => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);
	}

	/**
	 * List of forms for the block.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public static function forms( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! Connection::is_connected() ) {
			return new \WP_REST_Response(
				array(
					'connected' => false,
					'forms'     => array(),
				)
			);
		}

		$forms = Client::forms( (bool) $request->get_param( 'refresh' ) );

		if ( is_wp_error( $forms ) ) {
			return new \WP_REST_Response(
				array(
					'connected' => Connection::is_connected(),
					'forms'     => array(),
					'error'     => $forms->get_error_message(),
				)
			);
		}

		return new \WP_REST_Response(
			array(
				'connected' => true,
				'tenant'    => Connection::tenant(),
				'forms'     => $forms,
			)
		);
	}
}
