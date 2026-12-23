<?php
/**
 * Sharing a station with OpenWeatherMap through the Weather Stations API 3.0: the station is
 * registered once with the key of the site, then its readings are sent. No request leaves the
 * test: the answers are given by a filter, in the format the API documents (written by hand).
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\SDK\Realtime\Plugin\StationUpdater;
use WeatherStation\SDK\OpenWeatherMap\Plugin\Pusher;

class OpenWeatherMapPushTest extends WP_UnitTestCase {

	const KEY = 'test-owm-api-key-not-a-real-one';

	/** @var array The requests sent: method, URL, arguments. */
	private $requests = array();

	/** @var array Answers by "METHOD path": code and body. */
	private $answers = array();

	private $file;

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		update_option( 'live_weather_station_quota_mode', 0 );
		update_option( 'live_weather_station_owm_apikey', self::KEY );
		$this->answers = array(
			'GET stations'      => array( 200, array() ),
			'POST stations'     => array( 201, array( 'ID' => '5b6f1d2c3e4a5b6c7d8e9f01', 'external_id' => 'x' ) ),
			'POST measurements' => array( 204, '' ),
		);
		add_filter( 'pre_http_request', array( $this, 'answer' ), 5, 3 );
		// A realtime.txt of this very minute, so that the readings are recent.
		$line = trim( file_get_contents( dirname( __DIR__ ) . '/fixtures/realtime.txt' ) );
		$f    = explode( ' ', $line );
		$now  = new DateTime( 'now', new DateTimeZone( 'Europe/Paris' ) );
		$f[0] = $now->format( 'd/m/y' );
		$f[1] = $now->format( 'H:i:s' );
		$this->file = wp_tempnam( 'lws-realtime' );
		file_put_contents( $this->file, implode( ' ', $f ) );
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_stations' );
		$wpdb->insert(
			$wpdb->prefix . 'live_weather_station_stations',
			array( 'station_type' => LIVE_WEATHER_STATION_REAL_SID, 'connection_type' => 1, 'service_id' => $this->file, 'station_name' => 'OWM test', 'loc_timezone' => 'Europe/Paris', 'loc_latitude' => 45.76, 'loc_longitude' => 4.84, 'loc_altitude' => 170, 'public_access' => 1, 'owm_sync' => 1 )
		);
		( new StationUpdater( 'live-weather-station', LIVE_WEATHER_STATION_VERSION ) )->get_and_store_data();
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'answer' ), 5 );
		if ( $this->file && file_exists( $this->file ) ) {
			unlink( $this->file );
		}
		parent::tear_down();
	}

	public function answer( $pre, $args, $url ) {
		$path = preg_replace( '#^https://api\.openweathermap\.org/data/3\.0/([a-z]+)\?.*$#', '$1', $url );
		$this->requests[] = array( $args['method'], $url, $args );
		$key = $args['method'] . ' ' . $path;
		list( $code, $body ) = isset( $this->answers[ $key ] ) ? $this->answers[ $key ] : array( 404, array( 'message' => 'not found' ) );
		return array( 'headers' => array(), 'body' => is_string( $body ) ? $body : wp_json_encode( $body ), 'response' => array( 'code' => $code, 'message' => get_status_header_desc( $code ) ), 'cookies' => array(), 'filename' => null );
	}

	private function station() {
		global $wpdb;
		return $wpdb->get_row( 'SELECT * FROM ' . $wpdb->prefix . 'live_weather_station_stations LIMIT 1', ARRAY_A );
	}

	public function test_the_station_is_registered_once_then_its_readings_are_sent() {
		$pusher = new Pusher();
		$pusher->push_data();
		// The account is searched first, so that a station already registered is never created twice.
		$this->assertSame( 'GET', $this->requests[0][0] );
		array_shift( $this->requests );
		$this->assertSame( 'POST', $this->requests[0][0] );
		$this->assertStringStartsWith( 'https://api.openweathermap.org/data/3.0/stations?appid=' . self::KEY, $this->requests[0][1] );
		$registration = json_decode( $this->requests[0][2]['body'], true );
		$this->assertSame( 'OWM test', $registration['name'] );
		$this->assertEqualsWithDelta( 45.76, $registration['latitude'], 0.001 );
		$this->assertSame( 170.0, (float) $registration['altitude'] );
		$this->assertSame( '5b6f1d2c3e4a5b6c7d8e9f01', $this->station()['owm_id'] );

		$this->assertStringStartsWith( 'https://api.openweathermap.org/data/3.0/measurements?appid=', $this->requests[1][1] );
		$readings = json_decode( $this->requests[1][2]['body'], true );
		$this->assertCount( 1, $readings );
		$this->assertSame( '5b6f1d2c3e4a5b6c7d8e9f01', $readings[0]['station_id'] );
		$this->assertEqualsWithDelta( 8.4, $readings[0]['temperature'], 0.05 );
		$this->assertEqualsWithDelta( 24.2 * 1.609344 / 3.6, $readings[0]['wind_speed'], 0.05, 'mean wind speed (the file is in mph) in m/s' );
		$this->assertArrayHasKey( 'wind_gust', $readings[0] );
		$this->assertNotEquals( $readings[0]['wind_gust'], $readings[0]['wind_speed'], 'the gust does not replace the mean wind' );
		$this->assertSame( 0, $this->requests[0][2]['redirection'] );

		// The next upload does not register again.
		$this->requests = array();
		$pusher->push_data();
		$this->assertCount( 1, $this->requests );
		$this->assertStringContainsString( '/measurements?', $this->requests[0][1] );
	}

	public function test_a_station_shared_with_the_old_address_is_registered_again_and_its_password_cleared() {
		global $wpdb;
		$wpdb->update( $wpdb->prefix . 'live_weather_station_stations', array( 'owm_user' => 'old-user', 'owm_password' => 'old-password', 'owm_id' => 'oldid0000000000000000000' ), array( 'owm_sync' => 1 ) );
		( new Pusher() )->push_data();
		$station = $this->station();
		$this->assertSame( '5b6f1d2c3e4a5b6c7d8e9f01', $station['owm_id'] );
		$this->assertSame( '', $station['owm_user'] );
		$this->assertSame( '', $station['owm_password'] );
		$this->assertSame( '1', (string) $station['owm_sync'] );
	}

	public function test_no_key_is_a_clear_message_and_no_request() {
		update_option( 'live_weather_station_owm_apikey', '' );
		$message = ( new Pusher() )->push_data( array( $this->station() ) );
		$this->assertStringContainsString( 'no OpenWeatherMap API key', $message );
		$this->assertCount( 0, $this->requests );
	}

	public function test_an_invalid_key_is_a_clear_message_without_the_key() {
		$this->answers['POST stations'] = array( 401, array( 'cod' => 401, 'message' => 'Invalid API key' ) );
		$message = ( new Pusher() )->push_data( array( $this->station() ) );
		$this->assertStringContainsString( 'API key is invalid', $message );
		$this->assertStringNotContainsString( self::KEY, $message );
	}

	public function test_a_refused_registration_says_why() {
		$this->answers['POST stations'] = array( 400, array( 'code' => 400000, 'message' => 'latitude is out of range' ) );
		$this->answers['GET stations']  = array( 200, array() );
		$message = ( new Pusher() )->push_data( array( $this->station() ) );
		$this->assertStringContainsString( 'refused to register the station: latitude is out of range', $message );
	}

	public function test_a_deleted_station_is_registered_again_at_the_next_upload() {
		( new Pusher() )->push_data();
		$this->answers['POST measurements'] = array( 404, array( 'code' => 404000, 'message' => 'Station not found' ) );
		( new Pusher() )->push_data();
		$this->assertSame( '', $this->station()['owm_id'] );
	}
}
