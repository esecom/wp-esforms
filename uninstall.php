<?php
/**
 * Remove the connection and cached data when the plugin is deleted.
 *
 * @package ESEcom\Esforms
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'esecom_esforms_connection' );
delete_transient( 'esecom_esforms_forms' );
