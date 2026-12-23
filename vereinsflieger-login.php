<?php
/**
 * Plugin Name:       Vereinsflieger Login
 * Plugin URI:        https://github.com/4thCircleCorner/wp-vereinsflieger-login
 * Description:       Authenticate WordPress users against the Vereinsflieger.de REST API.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Fabian
 * Author URI:        https://github.com/4thCircleCorner
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       vereinsflieger-login
 * Domain Path:       /languages
 *
 * @package Vereinsflieger_Login
 */

namespace Vereinsflieger_Login;

defined( 'ABSPATH' ) || exit;

const VERSION     = '1.0.0';
const PLUGIN_FILE = __FILE__;

// Official client from Vereinsflieger, kept unchanged so it can be updated by replacing the file.
if ( ! class_exists( 'VereinsfliegerRestInterface', false ) ) {
	require_once __DIR__ . '/includes/VereinsfliegerRestInterface.php';
}

require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-rest-interface.php';
require_once __DIR__ . '/includes/class-api-client.php';
require_once __DIR__ . '/includes/class-user-sync.php';
require_once __DIR__ . '/includes/class-authenticator.php';
require_once __DIR__ . '/includes/class-sso-endpoint.php';
require_once __DIR__ . '/includes/class-user-profile.php';
require_once __DIR__ . '/includes/class-admin.php';
require_once __DIR__ . '/includes/class-plugin.php';

register_activation_hook( __FILE__, array( Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Plugin::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( Plugin::instance(), 'init' ) );
