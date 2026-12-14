<?php
/**
 * Calls to the esForms interface for WordPress (/api/wp/v1).
 *
 * @package ESEcom\Esforms
 */

namespace ESEcom\Esforms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small HTTP client. Errors come back as WP_Error with the code from esForms
 * (disconnected, tenant_inactive, invalid_code, rate_limited, http_error).
 */
class Client {

	/** How long the list of forms is cached, in seconds. */
	public const CACHE_SECONDS = 300;

	/**
	 * Exchange the one-time code for a token.
	 *
	 * @param string $code One-time code from esForms.
	 * @return array{token: string, tenant: string}|\WP_Error
	 */
	public static function exchange( string $code ) {
		$result = self::request(
			'POST',
			'/connect',
			array(
				'code' => $code,
				'site' => home_url(),
			),
			''
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( empty( $result['token'] ) || ! is_string( $result['token'] ) ) {
			return new \WP_Error( 'http_error', __( 'esForms sent an unexpected answer.', 'esecom-esforms' ) );
		}

		return array(
			'token'  => $result['token'],
			'tenant' => sanitize_text_field( (string) ( $result['tenant'] ?? '' ) ),
		);
	}

	/**
	 * Forms of the connected customer, cached for a few minutes.
	 *
	 * @param bool $refresh Ignore the cache.
	 * @return array<int, array<string, string>>|\WP_Error
	 */
	public static function forms( bool $refresh = false ) {
		$cached = get_transient( Connection::FORMS_TRANSIENT );

		if ( ! $refresh && is_array( $cached ) ) {
			return $cached;
		}

		$result = self::authorized( 'GET', '/forms' );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$forms = array();

		foreach ( (array) ( $result['forms'] ?? array() ) as $form ) {
			if ( ! is_array( $form ) || ! Renderer::valid_slug( (string) ( $form['slug'] ?? '' ) ) ) {
				continue;
			}

			$forms[] = array(
				'slug'        => (string) $form['slug'],
				'title'       => sanitize_text_field( (string) ( $form['title'] ?? '' ) ),
				'status'      => sanitize_key( (string) ( $form['status'] ?? '' ) ),
				'url'         => esc_url_raw( (string) ( $form['url'] ?? '' ) ),
				'edit_url'    => esc_url_raw( (string) ( $form['edit_url'] ?? '' ) ),
				'answers_url' => esc_url_raw( (string) ( $form['answers_url'] ?? '' ) ),
			);
		}

		set_transient( Connection::FORMS_TRANSIENT, $forms, self::CACHE_SECONDS );

		return $forms;
	}

	/**
	 * Check the connection (settings page).
	 *
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function check() {
		return self::authorized( 'GET', '/connection' );
	}

	/**
	 * Tell esForms to forget this site. Errors are ignored by the caller.
	 *
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function disconnect() {
		return self::authorized( 'DELETE', '/connection' );
	}

	/**
	 * Request with the stored token. A 401 means esForms no longer knows this
	 * site: then the local connection is forgotten as well.
	 *
	 * @param string $method HTTP method.
	 * @param string $path   Path below /api/wp/v1.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function authorized( string $method, string $path ) {
		$token = Connection::token();

		if ( '' === $token ) {
			return new \WP_Error( 'disconnected', __( 'Not connected to esForms.', 'esecom-esforms' ) );
		}

		$result = self::request( $method, $path, null, $token );

		if ( is_wp_error( $result ) && 'disconnected' === $result->get_error_code() ) {
			Connection::forget();
		}

		return $result;
	}

	/**
	 * One request to esForms.
	 *
	 * @param string     $method HTTP method.
	 * @param string     $path   Path below /api/wp/v1.
	 * @param array|null $body   JSON body.
	 * @param string     $token  Bearer token, may be empty.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function request( string $method, string $path, ?array $body, string $token ) {
		$headers = array( 'Accept' => 'application/json' );

		if ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}

		$args = array(
			'method'  => $method,
			'timeout' => 10,
			'headers' => $headers,
		);

		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}

		$response = wp_remote_request( Connection::base_url() . '/api/wp/v1' . $path, $args );

		if ( is_wp_error( $response ) ) {
			return new \WP_Error(
				'http_error',
				/* translators: %s: technical error message */
				sprintf( __( 'esForms could not be reached: %s', 'esecom-esforms' ), $response->get_error_message() )
			);
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$data   = is_array( $data ) ? $data : array();

		if ( $status >= 200 && $status < 300 ) {
			return $data;
		}

		$code = is_string( $data['code'] ?? null ) ? sanitize_key( $data['code'] ) : '';

		if ( 401 === $status ) {
			$code = 'disconnected';
		}

		return new \WP_Error(
			'' !== $code ? $code : 'http_error',
			self::message( $code, $status ),
			array( 'status' => $status )
		);
	}

	/**
	 * Readable message for an error code.
	 *
	 * @param string $code   Error code from esForms.
	 * @param int    $status HTTP status.
	 */
	private static function message( string $code, int $status ): string {
		switch ( $code ) {
			case 'disconnected':
				return __( 'The connection to esForms was removed. Please connect again.', 'esecom-esforms' );
			case 'tenant_inactive':
				return __( 'Your esForms account is locked or no longer active.', 'esecom-esforms' );
			case 'invalid_code':
				return __( 'The confirmation from esForms has expired. Please connect again.', 'esecom-esforms' );
			case 'rate_limited':
				return __( 'Too many requests to esForms. Please try again in a minute.', 'esecom-esforms' );
		}

		/* translators: %d: HTTP status code */
		return sprintf( __( 'esForms answered with an error (HTTP %d).', 'esecom-esforms' ), $status );
	}
}
