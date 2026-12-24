<?php
/**
 * Connecting Netatmo (keys of the site's own application) and Ambient: each answer of the service
 * gives its own message, and only a real success marks the service as connected. The answers are
 * written by hand, in the format the services document: recorded ones would carry tokens and
 * account data into the repository.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\SDK\Netatmo\Plugin\Collector as NetatmoCollector;
use WeatherStation\SDK\Ambient\Plugin\StationCollector as AmbientCollector;

class ServiceConnectionErrorsTest extends WP_UnitTestCase {

	const ID     = 'client-id-0123456789';
	const SECRET = 'client-secret-0123456789';
	const TOKEN  = 'refresh-token-0123456789';

	/** @var array|WP_Error The answer given to every request: no request leaves the test. */
	private $answer;

	/** @var array The requests sent, URL and arguments. */
	private $requests = array();

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		update_option( 'live_weather_station_quota_mode', 0 );
		add_filter( 'pre_http_request', array( $this, 'answer' ), 5, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'answer' ), 5 );
		parent::tear_down();
	}

	public function answer( $pre, $args, $url ) {
		$this->requests[] = array( $url, $args );
		return $this->answer;
	}

	private function reply( $code, $body ) {
		$this->answer = array(
			'headers'  => array(),
			'body'     => is_string( $body ) ? $body : wp_json_encode( $body ),
			'response' => array( 'code' => $code, 'message' => get_status_header_desc( $code ) ),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	private function netatmo() {
		$collector = new NetatmoCollector();
		return $collector->netatmo_connect_with_own_keys( 'netatmo', self::ID, self::SECRET, 'refresh_token', self::TOKEN );
	}

	public function test_netatmo_tokens_connect_the_site_application() {
		$this->reply( 200, array( 'access_token' => 'access-token-0123456789', 'refresh_token' => 'refresh-token-9876543210', 'expires_in' => 10800 ) );
		$this->assertSame( '', $this->netatmo() );
		$this->assertSame( 'refresh_token', $this->requests[0][1]['body']['grant_type'] );
		$this->assertSame( self::TOKEN, $this->requests[0][1]['body']['refresh_token'] );
		$this->assertSame( 'refresh-token-9876543210', get_option( 'live_weather_station_netatmo_refresh_token' ) );
		$this->assertSame( self::ID, get_option( 'live_weather_station_netatmo_client_id' ) );
		$this->assertEquals( 1, get_option( 'live_weather_station_netatmo_own_keys' ) );
		$this->assertEquals( 1, get_option( 'live_weather_station_netatmo_connected' ) );
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'netatmo_failures' )]
	public function test_netatmo_failure_gives_its_own_message( $code, $body, $expected ) {
		update_option( 'live_weather_station_netatmo_connected', 0 );
		if ( null === $code ) {
			$this->answer = new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' );
		} else {
			$this->reply( $code, $body );
		}
		$this->assertStringContainsString( $expected, $this->netatmo() );
		$this->assertEquals( 0, get_option( 'live_weather_station_netatmo_connected' ) );
	}

	public static function netatmo_failures() {
		return array(
			'unknown application' => array( 400, array( 'error' => 'invalid_client' ), 'does not recognize this client id' ),
			'refused token'       => array( 400, array( 'error' => 'invalid_grant' ), 'refused the authorization code or the token' ),
			'refused request'     => array( 403, array( 'error' => array( 'code' => 3, 'message' => 'Access denied' ) ), 'refused this request' ),
			'server error'        => array( 500, 'Internal Server Error', 'Temporarily unable to contact Netatmo' ),
			'unreachable'         => array( null, null, 'Temporarily unable to contact Netatmo' ),
			'no tokens'           => array( 200, array( 'expires_in' => 10800 ), 'without usable tokens' ),
		);
	}

	public function test_netatmo_rejects_keys_with_spaces_without_calling_it() {
		$collector = new NetatmoCollector();
		$error     = $collector->netatmo_connect_with_own_keys( 'netatmo', 'client id', self::SECRET, 'refresh_token', self::TOKEN );
		$this->assertStringContainsString( 'without spaces', $error );
		$this->assertCount( 0, $this->requests );
	}

	public function test_ambient_account_without_device_connects() {
		$this->reply( 200, array() );
		$ambient = new AmbientCollector();
		$this->assertTrue( $ambient->authentication( 'ambient-api-key-0123456789' ) );
		$this->assertSame( '', $ambient->last_ambient_error );
		$this->assertStringStartsWith( 'https://api.ambientweather.net/v1/devices?', $this->requests[0][0] );
		$this->assertEquals( 1, get_option( 'live_weather_station_ambient_connected' ) );
	}

	public function test_ambient_wrong_key_is_named() {
		$this->reply( 401, array( 'error' => 'apiKey-missing' ) );
		$ambient = new AmbientCollector();
		$this->assertFalse( $ambient->authentication( 'wrong-key' ) );
		$this->assertStringContainsString( 'Wrong credentials', $ambient->last_ambient_error );
		$this->assertEquals( 0, get_option( 'live_weather_station_ambient_connected' ) );
		$this->assertSame( '', get_option( 'live_weather_station_ambient_key' ) );
	}

	public function test_ambient_empty_key_never_connects() {
		$ambient = new AmbientCollector();
		$this->assertFalse( $ambient->authentication( '' ) );
		$this->assertEquals( 0, get_option( 'live_weather_station_ambient_connected' ) );
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'netatmo_failures' )]
	public function test_netatmo_failure_message_reaches_the_screen( $code, $body, $expected ) {
		if ( null === $code ) {
			$this->answer = new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' );
		} else {
			$this->reply( $code, $body );
		}
		$error = $this->netatmo();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		set_transient( 'lws_netatmo_result_' . get_current_user_id(), array( 'service' => 'Netatmo', 'error' => $error ), 300 );
		$_GET['page'] = 'lws-settings';
		ob_start();
		( new WeatherStation\System\Plugin\Admin( 'live-weather-station', '4.0.0' ) )->netatmo_result_notice();
		$html = ob_get_clean();
		unset( $_GET['page'] );
		$this->assertStringContainsString( 'notice-error', $html );
		$this->assertStringContainsString( esc_html( $expected ), $html );
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'ambient_failures' )]
	public function test_ambient_failure_message_reaches_the_screen( $code, $expected ) {
		if ( null === $code ) {
			$this->answer = new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' );
		} else {
			$this->reply( $code, array( 'error' => 'x' ) );
		}
		$admin  = new WeatherStation\System\Plugin\Admin( 'live-weather-station', '4.0.0' );
		$method = new ReflectionMethod( $admin, 'connect_ambient' );
		$this->assertStringContainsString( $expected, $method->invoke( $admin, 'ambient-api-key-0123456789' ) );
		$this->assertEquals( 0, get_option( 'live_weather_station_ambient_connected' ) );
	}

	public static function ambient_failures() {
		return array(
			'wrong key'   => array( 401, 'Wrong credentials' ),
			'server down' => array( 500, 'Ambient servers did not answer' ),
			'unreachable' => array( null, 'Ambient servers did not answer' ),
		);
	}
}

