<?php
/**
 * Suggested text for the privacy policy.
 *
 * @package ESEcom\Esforms
 */

namespace ESEcom\Esforms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a suggestion under Settings → Privacy → Policy Guide.
 */
class Privacy {

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'admin_init', array( self::class, 'policy' ) );
	}

	/**
	 * Register the suggestion.
	 */
	public static function policy(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$text = '<p>' . __( 'Forms on this website are provided by esForms, a service of ES eCommerce (https://es-ecommerce.de). When you open a page with a form, your browser loads the form from forms.esecom.de; your IP address is transmitted for this. What you enter in a form and send is processed by esForms on our behalf (data processing agreement) and passed on to us. esForms sets no cookies and does not track you.', 'esecom-esforms' ) . '</p>';

		wp_add_privacy_policy_content( __( '[ESeCom] esForms', 'esecom-esforms' ), wp_kses_post( $text ) );
	}
}
