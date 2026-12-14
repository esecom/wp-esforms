<?php
/**
 * Connection to esForms: address of the service and the stored token.
 *
 * @package ESEcom\Esforms
 */

namespace ESEcom\Esforms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores the connection. The token may only read the list of forms; it is kept
 * encrypted with the salts from wp-config.php and never sent to the browser.
 */
class Connection {

	/** Option with token, customer name and time of connecting (not autoloaded). */
	public const OPTION = 'esecom_esforms_connection';

	/** Transient with the cached list of forms. */
	public const FORMS_TRANSIENT = 'esecom_esforms_forms';

	/**
	 * Base address of esForms, without trailing slash. Changeable for development
	 * with the constant ESECOM_ESFORMS_SERVICE_URL in wp-config.php.
	 */
	public static function base_url(): string {
		$url = defined( 'ESECOM_ESFORMS_SERVICE_URL' ) ? (string) ESECOM_ESFORMS_SERVICE_URL : 'https://forms.esecom.de';

		return untrailingslashit( $url );
	}

	/**
	 * Host of esForms (for wp_safe_redirect).
	 */
	public static function host(): string {
		return (string) wp_parse_url( self::base_url(), PHP_URL_HOST );
	}

	/**
	 * Whether a token is stored.
	 */
	public static function is_connected(): bool {
		return '' !== self::token();
	}

	/**
	 * Name of the esForms customer, as returned when connecting.
	 */
	public static function tenant(): string {
		$data = get_option( self::OPTION, array() );

		return is_array( $data ) ? (string) ( $data['tenant'] ?? '' ) : '';
	}

	/**
	 * Decrypted token, or an empty string.
	 */
	public static function token(): string {
		$data = get_option( self::OPTION, array() );

		if ( ! is_array( $data ) || empty( $data['token'] ) ) {
			return '';
		}

		$raw = base64_decode( (string) $data['token'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- stored ciphertext.

		if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return '';
		}

		try {
			$plain = sodium_crypto_secretbox_open(
				substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
				substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
				self::key()
			);
		} catch ( \Throwable $e ) {
			return '';
		}

		return is_string( $plain ) ? $plain : '';
	}

	/**
	 * Save a new connection.
	 *
	 * @param string $token  Token from esForms.
	 * @param string $tenant Name of the customer.
	 */
	public static function save( string $token, string $tenant ): void {
		$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = $nonce . sodium_crypto_secretbox( $token, $nonce, self::key() );

		update_option(
			self::OPTION,
			array(
				'token'        => base64_encode( $cipher ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- stored ciphertext.
				'tenant'       => $tenant,
				'connected_at' => time(),
			),
			false
		);
		delete_transient( self::FORMS_TRANSIENT );
	}

	/**
	 * Forget the connection.
	 */
	public static function forget(): void {
		delete_option( self::OPTION );
		delete_transient( self::FORMS_TRANSIENT );
	}

	/**
	 * Key derived from the salts in wp-config.php.
	 */
	private static function key(): string {
		return hash( 'sha256', wp_salt( 'auth' ) . 'esecom-esforms', true );
	}
}
