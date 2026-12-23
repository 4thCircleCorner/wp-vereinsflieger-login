<?php
/**
 * Mapping between Vereinsflieger profiles and WordPress users.
 *
 * @package Vereinsflieger_Login
 */

namespace Vereinsflieger_Login;

use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Finds, creates and updates WordPress users for Vereinsflieger profiles.
 */
class User_Sync {

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Returns the WordPress user for a profile, creating it if allowed.
	 *
	 * @param array $profile Profile from auth/getuser.
	 * @return WP_User|WP_Error
	 */
	public function get_or_create_user( array $profile ) {
		if ( empty( $profile['email'] ) ) {
			return new WP_Error( 'vereinsflieger_login_no_email', __( 'Your Vereinsflieger account has no email address. Please add one in Vereinsflieger.', 'vereinsflieger-login' ) );
		}

		$user = $this->find_linked_user( $profile['uid'] );
		if ( ! $user ) {
			$user = $this->find_user_by_setting( $profile );
		}

		if ( ! $user ) {
			if ( ! $this->settings->get( 'create_users' ) ) {
				return new WP_Error( 'vereinsflieger_login_no_user', __( 'Your Vereinsflieger credentials are correct, but there is no matching WordPress user and user creation is disabled.', 'vereinsflieger-login' ) );
			}

			$user = $this->create_user( $profile );
			if ( is_wp_error( $user ) ) {
				return $user;
			}
		}

		$this->update_user_meta( $user, $profile );

		return $user;
	}

	/**
	 * Returns the user that is linked to a Vereinsflieger uid.
	 *
	 * The link is the "vfl_uid" user meta, which is only written after a
	 * successful sign-in with the club's credentials.
	 *
	 * @param int|string $uid Vereinsflieger uid.
	 * @return WP_User|null
	 */
	public function find_linked_user( $uid ) {
		$users = get_users(
			array(
				'meta_key'    => Settings::FIXED_USER_META['uid'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => (string) $uid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'number'      => 1,
				'count_total' => false,
				'blog_id'     => 0,
			)
		);

		return $users ? $users[0] : null;
	}

	/**
	 * Stores the configured profile attributes as user meta.
	 *
	 * @param WP_User $user    WordPress user.
	 * @param array   $profile Profile from auth/getuser.
	 */
	public function update_user_meta( WP_User $user, array $profile ) {
		foreach ( $this->settings->get_user_meta_map() as $attribute => $meta_key ) {
			if ( array_key_exists( $attribute, $profile ) ) {
				update_user_meta( $user->ID, $meta_key, $profile[ $attribute ] );
			}
		}
	}

	/**
	 * Finds a user by the configured comparison fields.
	 *
	 * @param array $profile Profile from auth/getuser.
	 * @return WP_User|null
	 */
	private function find_user_by_setting( array $profile ) {
		$field = $this->settings->get( 'compare_vfl' );

		if ( empty( $profile[ $field ] ) ) {
			return null;
		}

		$user = get_user_by( $this->settings->get( 'compare_wp' ), $profile[ $field ] );

		return $user ? $user : null;
	}

	/**
	 * Creates a WordPress user for a profile.
	 *
	 * @param array $profile Profile from auth/getuser.
	 * @return WP_User|WP_Error
	 */
	private function create_user( array $profile ) {
		$login = sanitize_user( (string) $this->profile_value( $profile, $this->settings->get( 'user_login' ) ), true );
		if ( '' === $login ) {
			$login = sanitize_user( (string) $profile['uid'], true );
		}

		$user_data = array(
			'user_login'    => $login,
			'user_pass'     => wp_generate_password( 32, true, true ),
			'user_email'    => sanitize_email( $profile['email'] ),
			'user_nicename' => sanitize_title( $this->profile_value( $profile, $this->settings->get( 'user_nicename' ), '-' ) ),
			'display_name'  => sanitize_text_field( $this->profile_value( $profile, $this->settings->get( 'user_display_name' ) ) ),
			'first_name'    => sanitize_text_field( isset( $profile['firstname'] ) ? $profile['firstname'] : '' ),
			'last_name'     => sanitize_text_field( isset( $profile['lastname'] ) ? $profile['lastname'] : '' ),
			'role'          => $this->settings->get( 'role' ),
		);

		/**
		 * Filters the data of a new user before it is created.
		 *
		 * @param array $user_data Arguments for wp_insert_user().
		 * @param array $profile   Profile from auth/getuser.
		 */
		$user_data = apply_filters( 'vereinsflieger_login_new_user_data', $user_data, $profile );

		$user_id = wp_insert_user( $user_data );

		if ( is_wp_error( $user_id ) ) {
			return new WP_Error(
				'vereinsflieger_login_create_user',
				sprintf(
					/* translators: %s: error message from WordPress */
					__( 'Your Vereinsflieger credentials are correct, but the WordPress user could not be created: %s', 'vereinsflieger-login' ),
					$user_id->get_error_message()
				)
			);
		}

		$user = new WP_User( $user_id );

		/**
		 * Fires after a user was created for a Vereinsflieger profile.
		 *
		 * @param WP_User $user    New user.
		 * @param array   $profile Profile from auth/getuser.
		 */
		do_action( 'vereinsflieger_login_user_created', $user, $profile );

		return $user;
	}

	/**
	 * Returns a profile value for a setting like "firstname" or "first_lastname".
	 *
	 * @param array  $profile   Profile from auth/getuser.
	 * @param string $field     Field name.
	 * @param string $separator Separator for "first_lastname".
	 * @return string
	 */
	private function profile_value( array $profile, $field, $separator = ' ' ) {
		if ( 'first_lastname' === $field ) {
			$parts = array(
				isset( $profile['firstname'] ) ? $profile['firstname'] : '',
				isset( $profile['lastname'] ) ? $profile['lastname'] : '',
			);

			return trim( implode( $separator, array_filter( $parts ) ) );
		}

		return isset( $profile[ $field ] ) ? (string) $profile[ $field ] : '';
	}
}
