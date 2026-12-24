<?php
/**
 * Recorded answers of the weather services, replayed in the tests.
 *
 * Replay (default): every outgoing HTTP request is answered from tests/fixtures/http/; a request
 * without a recording fails the test, so no test ever calls a real service by accident.
 * Record: put LWS_RECORD=1 and the service keys (for example LWS_OWM_KEY) in tests/record.ini, which
 * is never committed, and run the tests; the real answers are saved, with the keys removed from the
 * file names.
 */
class LwsHttpFixtures {

	const SECRETS = array( 'appid', 'api_key', 'apiKey', 'applicationKey', 'access_token', 'token', 'client_secret' );

	private static $recording = false;

	public static function install() {
		add_filter( 'pre_http_request', array( __CLASS__, 'answer' ), 10, 3 );
	}

	public static function uninstall() {
		remove_filter( 'pre_http_request', array( __CLASS__, 'answer' ), 10 );
	}

	/**
	 * The fixture file of a request, named after the URL without its secrets.
	 */
	public static function file( $url ) {
		$parts = wp_parse_url( $url );
		$query = array();
		if ( isset( $parts['query'] ) ) {
			parse_str( $parts['query'], $query );
		}
		$secrets = array_map( 'strtolower', self::SECRETS );
		foreach ( array_keys( $query ) as $name ) {
			if ( in_array( strtolower( $name ), $secrets, true ) ) {
				unset( $query[ $name ] );
			}
		}
		ksort( $query );
		$key  = $parts['host'] . ( $parts['path'] ?? '' ) . '?' . http_build_query( $query );
		$slug = trim( preg_replace( '/[^a-z0-9]+/i', '-', $parts['host'] . ( $parts['path'] ?? '' ) ), '-' );
		return dirname( __FILE__ ) . '/fixtures/http/' . $slug . '-' . substr( sha1( $key ), 0, 10 ) . '.json';
	}

	public static function answer( $pre, $args, $url ) {
		if ( self::$recording ) {
			return $pre;
		}
		$file = self::file( $url );
		if ( '1' === getenv( 'LWS_RECORD' ) ) {
			self::$recording = true;
			$response        = wp_remote_request( $url, $args );
			self::$recording = false;
			if ( ! is_wp_error( $response ) ) {
				file_put_contents(
					$file,
					wp_json_encode(
						array(
							'code' => wp_remote_retrieve_response_code( $response ),
							'body' => wp_remote_retrieve_body( $response ),
						),
						JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
					) . "\n"
				);
			}
			return $response;
		}
		if ( ! file_exists( $file ) ) {
			throw new RuntimeException( 'No recorded answer for ' . preg_replace( '/(' . implode( '|', self::SECRETS ) . ')=[^&]+/i', '$1=…', $url ) . ' (record with LWS_RECORD=1).' );
		}
		$saved = json_decode( file_get_contents( $file ), true );
		return array(
			'headers'  => array(),
			'body'     => $saved['body'],
			'response' => array(
				'code'    => $saved['code'],
				'message' => get_status_header_desc( $saved['code'] ),
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}
}
