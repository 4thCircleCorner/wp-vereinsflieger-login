<?php
/**
 * Vereinsflieger REST API client.
 *
 * @package Vereinsflieger_Login
 */

namespace Vereinsflieger_Login;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Authentication on top of the official VereinsfliegerRestInterface.
 *
 * Turns the boolean results of the official client into WP_Error objects
 * with translated messages.
 */
class Api_Client {

	/**
	 * Base URL with trailing slash.
	 *
	 * @var string
	 */
	private $base_url;

	/**
	 * Application key of the club.
	 *
	 * @var string
	 */
	private $app_key;

	/**
	 * Club ID, 0 if not set.
	 *
	 * @var int
	 */
	private $cid;

	/**
	 * Constructor.
	 *
	 * @param string $base_url Base URL with trailing slash.
	 * @param string $app_key  Application key.
	 * @param int    $cid      Club ID.
	 */
	public function __construct( $base_url, $app_key, $cid ) {
		$this->base_url = $base_url;
		$this->app_key  = $app_key;
		$this->cid      = (int) $cid;
	}

	/**
	 * Returns a new client for the configured service.
	 *
	 * Each instance holds one access token, so use a new one per session.
	 *
	 * @return Rest_Interface
	 */
	public function create_interface() {
		return new Rest_Interface( $this->base_url );
	}

	/**
	 * Signs in with username and password and returns the user profile.
	 *
	 * The session is closed again after reading the profile.
	 *
	 * @param string $username Vereinsflieger username or email address.
	 * @param string $password Plain text password.
	 * @return array|WP_Error Profile from auth/getuser.
	 */
	public function sign_in( $username, $password ) {
		$rest = $this->create_interface();

		if ( ! $rest->SignIn( $username, $password, $this->cid, $this->app_key ) ) {
			if ( $rest->get_last_error() ) {
				return $this->connection_error( $rest );
			}

			if ( ! $rest->GetAccessToken() ) {
				return new WP_Error( 'vereinsflieger_login_api', __( 'Vereinsflieger did not return an access token.', 'vereinsflieger-login' ) );
			}

			$response = $rest->GetResponse();
			if ( ! empty( $response['need_2fa'] ) ) {
				return new WP_Error( 'vereinsflieger_login_2fa', __( 'Two-factor authentication is enabled for this Vereinsflieger account, which is not supported yet.', 'vereinsflieger-login' ) );
			}

			return new WP_Error( 'vereinsflieger_login_invalid_credentials', __( 'Vereinsflieger rejected the credentials.', 'vereinsflieger-login' ) );
		}

		$profile = $this->read_profile( $rest );
		$rest->SignOut();

		return $profile;
	}

	/**
	 * Returns the profile of the user that owns the given access token.
	 *
	 * The session is not closed, it belongs to the user's Vereinsflieger login.
	 *
	 * @param string $token Access token.
	 * @return array|WP_Error
	 */
	public function get_user( $token ) {
		$rest = $this->create_interface();
		$rest->set_access_token( $token );

		return $this->read_profile( $rest );
	}

	/**
	 * Reads the profile of the signed in user.
	 *
	 * @param Rest_Interface $rest Signed in client.
	 * @return array|WP_Error
	 */
	private function read_profile( Rest_Interface $rest ) {
		$profile = $rest->GetUser();

		if ( $rest->get_last_error() ) {
			return $this->connection_error( $rest );
		}

		if ( empty( $profile['uid'] ) ) {
			return new WP_Error( 'vereinsflieger_login_no_profile', __( 'Vereinsflieger did not return a user profile.', 'vereinsflieger-login' ) );
		}

		return $profile;
	}

	/**
	 * Returns the connection error of the last request.
	 *
	 * @param Rest_Interface $rest Client.
	 * @return WP_Error
	 */
	private function connection_error( Rest_Interface $rest ) {
		return new WP_Error(
			'vereinsflieger_login_connection',
			sprintf(
				/* translators: %s: error message of the HTTP request */
				__( 'Could not connect to Vereinsflieger: %s', 'vereinsflieger-login' ),
				$rest->get_last_error()->get_error_message()
			)
		);
	}
}
