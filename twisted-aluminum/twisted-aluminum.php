<?php
/**
 * Plugin Name:       Twisted Aluminum by Alubend
 * Plugin URI:        https://www.twistedaluminum.com/
 * Description:       The Twisted Fin Wall Designer, customer accounts with saved designs, quote requests and the staff quote list for twistedaluminum.com.
 * Version:           1.3.10
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Alubend USA LLC
 * Author URI:        https://www.alubend.com/
 * Text Domain:       twisted-aluminum
 * License:           Proprietary – Alubend USA LLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TA_VERSION', '1.3.10' );
define( 'TA_FILE', __FILE__ );
define( 'TA_DIR', plugin_dir_path( __FILE__ ) );
define( 'TA_URL', plugin_dir_url( __FILE__ ) );

require_once TA_DIR . 'includes/helpers.php';
require_once TA_DIR . 'includes/security.php';
require_once TA_DIR . 'includes/setup.php';
require_once TA_DIR . 'includes/template.php';
require_once TA_DIR . 'includes/designs.php';
require_once TA_DIR . 'includes/accounts.php';
require_once TA_DIR . 'includes/quotes.php';
require_once TA_DIR . 'includes/designer.php';
require_once TA_DIR . 'includes/downloads.php';
require_once TA_DIR . 'includes/content.php';
require_once TA_DIR . 'includes/marketing.php';
require_once TA_DIR . 'includes/newsletter.php';
require_once TA_DIR . 'includes/launch-content.php';
require_once TA_DIR . 'includes/admin.php';
require_once TA_DIR . 'includes/deploy.php';

register_activation_hook( __FILE__, 'ta_activate' );
register_deactivation_hook( __FILE__, 'ta_deactivate' );
