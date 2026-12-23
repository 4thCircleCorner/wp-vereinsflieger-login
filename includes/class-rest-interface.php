<?php
/**
 * Transport for the official Vereinsflieger REST client.
 *
 * @package Vereinsflieger_Login
 */

namespace Vereinsflieger_Login;

defined( 'ABSPATH' ) || exit;

/**
 * Official VereinsfliegerRestInterface with requests through the WordPress HTTP API.
 *
 * Only SendRequest() is replaced, so includes/VereinsfliegerRestInterface.php
 * can be updated with new versions from Vereinsflieger without changes. The
 * official transport uses cURL without SSL certificate verification.
 */
class Rest_Interface extends \VereinsfliegerRestInterface {

	/**
	 * Error of the last request, null if it reached the API.
	 *
	 * @var \WP_Error|null
	 */
	private $last_error = null;

	/**
	 * Constructor.
	 *
	 * @param string $base_url REST API base URL with trailing slash.
	 */
	public function __construct( $base_url ) {
		$this->SetInterfaceUrl( $base_url );
	}

	/**
	 * Uses an existing access token, e.g. one sent by Vereinsflieger for single sign-on.
	 *
	 * @param string $token Access token.
	 */
	public function set_access_token( $token ) {
		$this->set_parent_property( 'AccessToken', (string) $token );
	}

	/**
	 * Returns the error of the last request if it did not reach the API.
	 *
	 * @return \WP_Error|null
	 */
	public function get_last_error() {
		return $this->last_error;
	}

	/**
	 * Sends a request and stores status code and response like the parent class.
	 *
	 * Like the official client, GET requests are sent as POST with form data.
	 *
	 * @param string     $method   HTTP method.
	 * @param string     $resource Resource path relative to the base URL.
	 * @param array|null $data     Form data.
	 * @return bool Whether the response could be decoded.
	 */
	public function SendRequest( $method, $resource, $data ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid, Universal.NamingConventions.NoReservedKeywordParameterNames.resourceFound -- Overrides the official client.
		$url = $this->get_parent_property( 'InterfaceUrl' ) . $resource;

		/**
		 * Filters whether requests to the API are forced to use IPv4.
		 *
		 * @param bool $force_ipv4 Default true.
		 */
		$force_ipv4 = apply_filters( 'vereinsflieger_login_force_ipv4', true );
		$ipv4       = static function ( $handle, $args, $request_url ) use ( $url ) {
			if ( $request_url === $url && defined( 'CURL_IPRESOLVE_V4' ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt -- The HTTP API offers no option for the IP version.
				curl_setopt( $handle, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4 );
			}
		};

		if ( $force_ipv4 ) {
			add_action( 'http_api_curl', $ipv4, 10, 3 );
		}

		$response = wp_remote_request(
			$url,
			array(
				'method'  => 'GET' === $method ? 'POST' : $method,
				'timeout' => 15,
				'body'    => is_array( $data ) ? $data : array(),
			)
		);

		if ( $force_ipv4 ) {
			remove_action( 'http_api_curl', $ipv4, 10 );
		}

		if ( is_wp_error( $response ) ) {
			$this->last_error = $response;
			$this->set_parent_property( 'HttpStatusCode', 0 );
			$this->set_parent_property( 'aResponse', array() );

			return false;
		}

		$this->last_error = null;
		$this->set_parent_property( 'HttpStatusCode', (int) wp_remote_retrieve_response_code( $response ) );

		$body = wp_remote_retrieve_body( $response );

		if ( 'application/zip' === wp_remote_retrieve_header( $response, 'content-type' ) ) {
			$this->set_parent_property( 'aResponse', $body );

			return true;
		}

		$decoded = json_decode( $body, true );
		$this->set_parent_property( 'aResponse', $decoded );

		return (bool) $decoded;
	}

	/**
	 * Writes a private property of the official client.
	 *
	 * @param string $name  Property name.
	 * @param mixed  $value Value.
	 */
	private function set_parent_property( $name, $value ) {
		$setter = function () use ( $name, $value ) {
			$this->$name = $value;
		};

		\Closure::bind( $setter, $this, \VereinsfliegerRestInterface::class )();
	}

	/**
	 * Reads a private property of the official client.
	 *
	 * @param string $name Property name.
	 * @return mixed
	 */
	private function get_parent_property( $name ) {
		$getter = function () use ( $name ) {
			return $this->$name;
		};

		return \Closure::bind( $getter, $this, \VereinsfliegerRestInterface::class )();
	}
}
