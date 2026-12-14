<?php
/**
 * Block „esForms Form“.
 *
 * @package ESEcom\Esforms
 */

namespace ESEcom\Esforms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the dynamic block and hands the editor what it needs to know.
 */
class Block {

	/** Editor script handle generated from block.json. */
	private const EDITOR_SCRIPT = 'esecom-esforms-form-editor-script';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'editor_data' ) );
	}

	/**
	 * Register the block from build/form.
	 */
	public static function register(): void {
		register_block_type( ESECOM_ESFORMS_DIR . 'build/form' );

		// Translations of the editor (language packs from WordPress.org take precedence).
		wp_set_script_translations( self::EDITOR_SCRIPT, 'esecom-esforms', ESECOM_ESFORMS_DIR . 'languages' );
	}

	/**
	 * Settings for the editor: address of esForms and whether we are connected.
	 */
	public static function editor_data(): void {
		$data = array(
			'serviceUrl'  => Connection::base_url(),
			'connected'   => Connection::is_connected(),
			'tenant'      => Connection::tenant(),
			'settingsUrl' => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=' . Settings_Page::SLUG ) : '',
		);

		wp_add_inline_script( self::EDITOR_SCRIPT, 'window.esecomEsforms = ' . wp_json_encode( $data ) . ';', 'before' );
	}
}
