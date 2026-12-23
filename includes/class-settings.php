<?php
/**
 * Plugin settings storage.
 *
 * @package Vereinsflieger_Login
 */

namespace Vereinsflieger_Login;

defined( 'ABSPATH' ) || exit;

/**
 * Reads, normalizes and stores the plugin settings.
 *
 * All settings live in one option array. The option name is kept from
 * version 0.x so existing installations keep their configuration.
 */
class Settings {

	/**
	 * Option name (site option when network activated).
	 */
	const OPTION = 'vfl_settings';

	/**
	 * Settings group used with the Settings API.
	 */
	const GROUP = 'vereinsflieger_login';

	/**
	 * User meta that is always stored: Vereinsflieger attribute => meta key.
	 */
	const FIXED_USER_META = array(
		'uid'      => 'vfl_uid',
		'memberid' => 'vfl_memberid',
	);

	/**
	 * Allowed values for the select type settings.
	 */
	const CHOICES = array(
		'api'               => array( 'vereinsflieger', 'flightcenter' ),
		'order'             => array( 'first', 'default', 'last' ),
		'compare_wp'        => array( 'login', 'email', 'slug', 'id' ),
		'compare_vfl'       => array( 'uid', 'memberid', 'email' ),
		'user_login'        => array( 'uid', 'memberid', 'email' ),
		'user_nicename'     => array( 'first_lastname', 'firstname', 'lastname', 'email' ),
		'user_display_name' => array( 'first_lastname', 'firstname', 'lastname', 'email' ),
	);

	/**
	 * Cached, normalized settings.
	 *
	 * @var array|null
	 */
	private $values = null;

	/**
	 * Whether the plugin is network activated.
	 *
	 * @var bool|null
	 */
	private $network = null;

	/**
	 * Constructor.
	 *
	 * @param bool|null $network Whether to use network settings, null to detect it.
	 */
	public function __construct( $network = null ) {
		$this->network = $network;
	}

	/**
	 * Default values for all settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'           => false,
			'api'               => 'vereinsflieger',
			'cid'               => 0,
			'appkey'            => '',
			'order'             => 'first',
			'compare_wp'        => 'login',
			'compare_vfl'       => 'uid',
			'high_security'     => false,
			'create_users'      => true,
			'role'              => 'contributor',
			'user_login'        => 'uid',
			'user_nicename'     => 'first_lastname',
			'user_display_name' => 'first_lastname',
			'user_meta_data'    => array(),
			'version'           => '',
		);
	}

	/**
	 * Returns a single setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed Setting value or null for unknown settings.
	 */
	public function get( $key ) {
		$values = $this->all();

		if ( ! array_key_exists( $key, $values ) ) {
			return null;
		}

		/**
		 * Filters a single setting value.
		 *
		 * @param mixed  $value Setting value.
		 * @param string $key   Setting name.
		 */
		return apply_filters( 'vereinsflieger_login_setting', $values[ $key ], $key );
	}

	/**
	 * Returns all settings, merged with the defaults.
	 *
	 * @return array
	 */
	public function all() {
		if ( null === $this->values ) {
			$raw          = $this->is_network() ? get_site_option( self::OPTION, array() ) : get_option( self::OPTION, array() );
			$this->values = self::normalize( is_array( $raw ) ? $raw : array() );
		}

		return $this->values;
	}

	/**
	 * Stores the given settings.
	 *
	 * @param array $values Settings to store. Missing keys keep their current value.
	 * @return bool
	 */
	public function update( array $values ) {
		$values       = self::normalize( array_merge( $this->all(), $values ) );
		$this->values = $values;

		if ( $this->is_network() ) {
			return update_site_option( self::OPTION, $values );
		}

		return update_option( self::OPTION, $values );
	}

	/**
	 * Returns the user meta mapping including the fixed entries.
	 *
	 * @return array Vereinsflieger attribute => meta key.
	 */
	public function get_user_meta_map() {
		$map = self::FIXED_USER_META;

		foreach ( $this->get( 'user_meta_data' ) as $pair ) {
			$map[ $pair[0] ] = $pair[1];
		}

		/**
		 * Filters which Vereinsflieger attributes are stored as user meta.
		 *
		 * @param array $map Vereinsflieger attribute => meta key.
		 */
		return apply_filters( 'vereinsflieger_login_user_meta_map', $map );
	}

	/**
	 * Returns the REST API base URL for the configured service.
	 *
	 * @return string
	 */
	public function get_api_url() {
		$url = 'flightcenter' === $this->get( 'api' )
			? 'https://www.flightcenterplus.de/interface/rest/'
			: 'https://www.vereinsflieger.de/interface/rest/';

		/**
		 * Filters the REST API base URL.
		 *
		 * @param string $url Base URL with trailing slash.
		 */
		return trailingslashit( apply_filters( 'vereinsflieger_login_api_url', $url ) );
	}

	/**
	 * Returns whether the plugin is network activated.
	 *
	 * @return bool
	 */
	public function is_network() {
		if ( null === $this->network ) {
			if ( ! is_multisite() ) {
				$this->network = false;
			} else {
				if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
					require_once ABSPATH . 'wp-admin/includes/plugin.php';
				}
				$this->network = is_plugin_active_for_network( plugin_basename( PLUGIN_FILE ) );
			}
		}

		return $this->network;
	}

	/**
	 * Sanitize callback for submitted settings.
	 *
	 * Submitted values are merged into the stored ones, so every settings
	 * tab only needs to submit its own fields.
	 *
	 * @param mixed $input Submitted settings.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();

		if ( isset( $input['user_meta_data'] ) && is_string( $input['user_meta_data'] ) ) {
			$input['user_meta_data'] = self::parse_user_meta_data( $input['user_meta_data'] );
		}

		return self::normalize( array_merge( $this->all(), $input ) );
	}

	/**
	 * Converts the textarea format "vfl_attribute:meta_key" into pairs.
	 *
	 * @param string $text One mapping per line (or separated by semicolons).
	 * @return array List of array( vfl_attribute, meta_key ).
	 */
	public static function parse_user_meta_data( $text ) {
		$pairs = array();

		foreach ( preg_split( '/\r\n|\r|\n|;/', $text ) as $line ) {
			$parts = array_map( 'trim', explode( ':', $line, 2 ) );
			if ( 2 === count( $parts ) ) {
				$pairs[] = $parts;
			}
		}

		return $pairs;
	}

	/**
	 * Converts the stored pairs back into the textarea format.
	 *
	 * @param array $pairs List of array( vfl_attribute, meta_key ).
	 * @return string
	 */
	public static function format_user_meta_data( array $pairs ) {
		return implode(
			"\n",
			array_map(
				static function ( $pair ) {
					return $pair[0] . ':' . $pair[1];
				},
				$pairs
			)
		);
	}

	/**
	 * Brings raw settings (including the 0.x format) into a valid shape.
	 *
	 * @param array $raw Raw settings.
	 * @return array
	 */
	public static function normalize( array $raw ) {
		$defaults = self::defaults();
		$values   = array();

		// Version 0.x used "mid" for the member number.
		if ( isset( $raw['user_login'] ) && 'mid' === $raw['user_login'] ) {
			$raw['user_login'] = 'memberid';
		}

		foreach ( $defaults as $key => $default ) {
			$value = array_key_exists( $key, $raw ) ? $raw[ $key ] : $default;

			if ( is_bool( $default ) ) {
				$value = filter_var( $value, FILTER_VALIDATE_BOOLEAN );
			} elseif ( is_int( $default ) ) {
				$value = max( 0, absint( $value ) );
			} elseif ( isset( self::CHOICES[ $key ] ) ) {
				$value = in_array( $value, self::CHOICES[ $key ], true ) ? $value : $default;
			} elseif ( 'user_meta_data' === $key ) {
				$value = self::normalize_user_meta_data( $value );
			} else {
				$value = sanitize_text_field( (string) $value );
			}

			$values[ $key ] = $value;
		}

		if ( null === get_role( $values['role'] ) && did_action( 'init' ) ) {
			$values['role'] = $defaults['role'];
		}

		return $values;
	}

	/**
	 * Validates the user meta mapping.
	 *
	 * @param mixed $pairs Raw mapping.
	 * @return array
	 */
	private static function normalize_user_meta_data( $pairs ) {
		$result = array();

		if ( ! is_array( $pairs ) ) {
			return $result;
		}

		foreach ( $pairs as $pair ) {
			if ( ! is_array( $pair ) || count( $pair ) < 2 ) {
				continue;
			}

			$attribute = sanitize_key( $pair[0] );
			$meta_key  = sanitize_key( $pair[1] );

			// Skip empty entries and the fixed mapping, which is always added.
			if ( '' === $attribute || '' === $meta_key || isset( self::FIXED_USER_META[ $attribute ] ) ) {
				continue;
			}

			$result[ $attribute ] = array( $attribute, $meta_key );
		}

		return array_values( $result );
	}
}
