<?php
/**
 * Single sign-on endpoint for the Vereinsflieger club overview.
 *
 * @package Vereinsflieger_Login
 */

namespace Vereinsflieger_Login;

defined( 'ABSPATH' ) || exit;

/**
 * Logs in users that open the site from Vereinsflieger with an access token.
 *
 * URL: index.php?vfl_api (or /VfL-API.php with pretty permalinks).
 */
class Sso_Endpoint {

	/**
	 * Query variable of the endpoint.
	 */
	const QUERY_VAR = 'vfl_api';

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * API client.
	 *
	 * @var Api_Client
	 */
	private $api;

	/**
	 * User mapping.
	 *
	 * @var User_Sync
	 */
	private $users;

	/**
	 * Constructor.
	 *
	 * @param Settings   $settings Plugin settings.
	 * @param Api_Client $api      API client.
	 * @param User_Sync  $users    User mapping.
	 */
	public function __construct( Settings $settings, Api_Client $api, User_Sync $users ) {
		$this->settings = $settings;
		$this->api      = $api;
		$this->users    = $users;
	}

	/**
	 * Registers the hooks.
	 */
	public function register() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rule' ) );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_action( 'parse_request', array( $this, 'parse_request' ) );
	}

	/**
	 * Returns the URL to enter in Vereinsflieger.
	 *
	 * @return string
	 */
	public static function get_url() {
		return site_url( 'index.php?' . self::QUERY_VAR, 'https' );
	}

	/**
	 * Adds the rewrite rule for /VfL-API.php.
	 */
	public static function add_rewrite_rule() {
		add_rewrite_rule( 'VfL-API\.php$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
	}

	/**
	 * Registers the query variable.
	 *
	 * @param string[] $vars Public query variables.
	 * @return string[]
	 */
	public function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	/**
	 * Handles requests to the endpoint.
	 *
	 * @param \WP $wp Current request.
	 */
	public function parse_request( $wp ) {
		if ( ! array_key_exists( self::QUERY_VAR, $wp->query_vars ) ) {
			return;
		}

		nocache_headers();

		if ( ! $this->settings->get( 'enabled' ) ) {
			$this->fail( __( 'Login with Vereinsflieger is disabled.', 'vereinsflieger-login' ), 403 );
		}

		if ( ! $this->is_allowed_origin() ) {
			$this->fail( __( 'This address can only be opened from Vereinsflieger.', 'vereinsflieger-login' ), 403 );
		}

		// The request comes from Vereinsflieger and carries no WordPress nonce; the token itself is verified below.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token = isset( $_REQUEST['accesstoken'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['accesstoken'] ) ) : '';
		if ( '' === $token ) {
			$this->fail( __( 'No access token was sent.', 'vereinsflieger-login' ), 400 );
		}

		$profile = $this->api->get_user( $token );
		if ( is_wp_error( $profile ) ) {
			$this->fail( $profile->get_error_message(), 401 );
		}

		// auth/getuser does not tell the club of the token, so only accounts
		// linked by an earlier password login are accepted here.
		$user = $this->users->find_linked_user( $profile['uid'] );
		if ( ! $user ) {
			$this->fail( __( 'No WordPress user is linked to your Vereinsflieger account yet. Please log in once with your Vereinsflieger username and password.', 'vereinsflieger-login' ), 403 );
		}

		$this->users->update_user_meta( $user, $profile );

		if ( is_user_logged_in() && get_current_user_id() !== $user->ID ) {
			wp_logout();
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, false, is_ssl() );

		/** This action is documented in wp-includes/user.php */
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by wp_safe_redirect().
		$redirect = isset( $_REQUEST['redirect_to'] ) ? wp_unslash( $_REQUEST['redirect_to'] ) : home_url( '/' );

		/**
		 * Filters the redirect target after a single sign-on login.
		 *
		 * @param string   $redirect Redirect URL.
		 * @param \WP_User $user     Logged in user.
		 */
		$redirect = apply_filters( 'vereinsflieger_login_sso_redirect', $redirect, $user );

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Checks the Origin header of the request.
	 *
	 * @return bool
	 */
	private function is_allowed_origin() {
		/**
		 * Filters the origins that may call the endpoint.
		 *
		 * @param string[] $origins Allowed origins.
		 */
		$origins = apply_filters(
			'vereinsflieger_login_sso_origins',
			array(
				'https://vereinsflieger.de',
				'https://www.vereinsflieger.de',
				'https://flightcenterplus.de',
				'https://www.flightcenterplus.de',
			)
		);

		$origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) : '';

		return in_array( untrailingslashit( $origin ), $origins, true );
	}

	/**
	 * Stops the request with an error page.
	 *
	 * @param string $message Error message.
	 * @param int    $status  HTTP status code.
	 */
	private function fail( $message, $status ) {
		wp_die(
			esc_html( $message ),
			esc_html__( 'Vereinsflieger Login', 'vereinsflieger-login' ),
			array(
				'response'  => (int) $status,
				'link_url'  => esc_url( wp_login_url() ),
				'link_text' => esc_html__( 'Go to the login page', 'vereinsflieger-login' ),
			)
		);
	}
}
