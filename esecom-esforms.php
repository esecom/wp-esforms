<?php
/**
 * Plugin Name:       [ESeCom] esForms
 * Plugin URI:        https://github.com/esecom/wp-esforms
 * Description:       Embed your esForms forms in WordPress: connect once, then pick a form in the „esForms Form“ block or use a shortcode. GDPR-friendly, no cookies.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            ES eCommerce
 * Author URI:        https://es-ecommerce.de
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       esecom-esforms
 * Domain Path:       /languages
 *
 * Copyright (C) 2026 ES eCommerce – https://es-ecommerce.de
 * Contact / support: support@esecom.de
 *
 * @package ESEcom\Esforms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ESECOM_ESFORMS_VERSION', '1.0.0' );
define( 'ESECOM_ESFORMS_FILE', __FILE__ );
define( 'ESECOM_ESFORMS_DIR', plugin_dir_path( __FILE__ ) );
define( 'ESECOM_ESFORMS_URL', plugin_dir_url( __FILE__ ) );

require_once ESECOM_ESFORMS_DIR . 'includes/class-connection.php';
require_once ESECOM_ESFORMS_DIR . 'includes/class-client.php';
require_once ESECOM_ESFORMS_DIR . 'includes/class-renderer.php';
require_once ESECOM_ESFORMS_DIR . 'includes/class-block.php';
require_once ESECOM_ESFORMS_DIR . 'includes/class-shortcode.php';
require_once ESECOM_ESFORMS_DIR . 'includes/class-rest.php';
require_once ESECOM_ESFORMS_DIR . 'includes/class-privacy.php';
require_once ESECOM_ESFORMS_DIR . 'admin/class-settings-page.php';

ESEcom\Esforms\Block::init();
ESEcom\Esforms\Shortcode::init();
ESEcom\Esforms\Rest::init();
ESEcom\Esforms\Privacy::init();
ESEcom\Esforms\Settings_Page::init();
