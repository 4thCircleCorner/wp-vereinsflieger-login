<?php
/**
 * Login form authentication.
 *
 * @package Vereinsflieger_Login
 */

namespace Vereinsflieger_Login;

use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Authenticates logins from the WordPress login form against Vereinsflieger.
 */
class Authenticator {

	/**
	 * Hook priorities for the "order" setting.
	 */
	const PRIORITIES = array(
		'first'   => 1,
		'default' => 10,
		'last'    => 100,
	);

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
		if ( ! $this->settings->get( 'enabled' ) ) {
			return;
		}

		add_filter( 'authenticate', array( $this, 'authenticate' ), self::PRIORITIES[ $this->settings->get( 'order' ) ], 3 );
	}

	/**
	 * Callback for the "authenticate" filter.
	 *
	 * @param WP_User|WP_Error|null $user     Result of previous callbacks.
	 * @param string                $username Username or email address.
	 * @param string                $password Password, slashed like all of $_POST.
	 * @return WP_User|WP_Error|null
	 */
	public function authenticate( $user, $username, $password ) {
		if ( $user instanceof WP_User ) {
			return $user;
		}

		// Let WordPress report empty fields and handle names Vereinsflieger does not use.
		if ( '' === (string) $username || '' === (string) $password || ! $this->is_vereinsflieger_username( $username ) ) {
			return $user;
		}

		$exclusive = $this->is_exclusive( $username );
		if ( $exclusive ) {
			remove_filter( 'authenticate', 'wp_authenticate_username_password', 20 );
			remove_filter( 'authenticate', 'wp_authenticate_email_password', 20 );
		}

		$profile = $this->api->sign_in( $username, wp_unslash( $password ) );

		if ( is_wp_error( $profile ) ) {
			/**
			 * Fires when the sign-in at Vereinsflieger failed.
			 *
			 * @param string   $username Username.
			 * @param WP_Error $error    Error.
			 */
			do_action( 'vereinsflieger_login_auth_failure', $username, $profile );

			if ( $exclusive || 'vereinsflieger_login_2fa' === $profile->get_error_code() ) {
				return $this->error( $profile );
			}

			// Fall back to the WordPress user database.
			return $user;
		}

		$wp_user = $this->users->get_or_create_user( $profile );
		if ( is_wp_error( $wp_user ) ) {
			return $this->error( $wp_user );
		}

		/**
		 * Fires after a user was authenticated by Vereinsflieger.
		 *
		 * @param WP_User $wp_user WordPress user.
		 * @param array   $profile Profile from auth/getuser.
		 */
		do_action( 'vereinsflieger_login_auth_success', $wp_user, $profile );

		return $wp_user;
	}

	/**
	 * Checks whether a username has the format Vereinsflieger uses.
	 *
	 * Avoids API calls (limited to 500 per day) for local usernames.
	 *
	 * @param string $username Username.
	 * @return bool
	 */
	private function is_vereinsflieger_username( $username ) {
		$matches = is_email( $username ) || 1 === preg_match( '/^[a-z]{2}[0-9]{5,6}$/i', $username );

		/**
		 * Filters whether a username is sent to Vereinsflieger.
		 *
		 * @param bool   $matches  Whether the username is an email address or has the format "AB12345".
		 * @param string $username Username.
		 */
		return (bool) apply_filters( 'vereinsflieger_login_is_vereinsflieger_username', $matches, $username );
	}

	/**
	 * Checks whether only Vereinsflieger may authenticate this login.
	 *
	 * Local administrators can always use their WordPress password, so a
	 * Vereinsflieger outage cannot lock them out.
	 *
	 * @param string $username Username.
	 * @return bool
	 */
	private function is_exclusive( $username ) {
		$exclusive = (bool) $this->settings->get( 'high_security' );

		if ( $exclusive ) {
			$local_user = get_user_by( is_email( $username ) ? 'email' : 'login', $username );
			if ( $local_user && user_can( $local_user, 'update_core' ) ) {
				$exclusive = false;
			}
		}

		/**
		 * Filters whether the WordPress password check is skipped for this login.
		 *
		 * @param bool   $exclusive Whether only Vereinsflieger may authenticate.
		 * @param string $username  Username.
		 */
		return (bool) apply_filters( 'vereinsflieger_login_exclusive', $exclusive, $username );
	}

	/**
	 * Returns an error that later "authenticate" callbacks cannot replace.
	 *
	 * @param WP_Error $error Error.
	 * @return WP_Error
	 */
	private function error( WP_Error $error ) {
		remove_all_filters( 'authenticate' );

		return new WP_Error(
			$error->get_error_code(),
			sprintf(
				/* translators: %s: error message */
				__( '<strong>Vereinsflieger Login:</strong> %s', 'vereinsflieger-login' ),
				esc_html( $error->get_error_message() )
			)
		);
	}
}
