<?php
/**
 * Plugin bootstrap.
 *
 * @package Vereinsflieger_Login
 */

namespace Vereinsflieger_Login;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin components together.
 */
final class Plugin {

	/**
	 * Plugin instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Returns the plugin instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->settings = new Settings();
	}

	/**
	 * Returns the plugin settings.
	 *
	 * @return Settings
	 */
	public function settings() {
		return $this->settings;
	}

	/**
	 * Registers all hooks. Runs on "plugins_loaded".
	 */
	public function init() {
		$api = new Api_Client(
			$this->settings->get_api_url(),
			$this->settings->get( 'appkey' ),
			$this->settings->get( 'cid' )
		);

		$users = new User_Sync( $this->settings );

		( new Authenticator( $this->settings, $api, $users ) )->register();
		( new Sso_Endpoint( $this->settings, $api, $users ) )->register();

		add_action( 'init', array( $this, 'load_textdomain' ) );

		if ( is_admin() ) {
			( new Admin( $this->settings ) )->register();
			( new User_Profile() )->register();
			add_action( 'admin_init', array( $this, 'maybe_upgrade' ) );
		}
	}

	/**
	 * Loads the translations shipped with the plugin.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'vereinsflieger-login', false, dirname( plugin_basename( PLUGIN_FILE ) ) . '/languages' );
	}

	/**
	 * Stores the settings in the current format after an update.
	 */
	public function maybe_upgrade() {
		if ( VERSION !== $this->settings->get( 'version' ) ) {
			$this->settings->update( array( 'version' => VERSION ) );
		}
	}

	/**
	 * Activation hook.
	 *
	 * @param bool $network_wide Whether the plugin is network activated.
	 */
	public static function activate( $network_wide = false ) {
		// The plugin is not marked as network active yet while this runs.
		$settings = new Settings( $network_wide && is_multisite() );
		$settings->update( array( 'version' => VERSION ) );

		Sso_Endpoint::add_rewrite_rule();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation hook.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
