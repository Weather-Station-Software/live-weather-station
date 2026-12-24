<?php
use WeatherStation\SDK\OpenWeatherMap\Plugin\Pusher;

/**
 * A station already registered for this site in the OpenWeather account is reused: it is never created twice.
 */
class OwmRegisterOnceTest extends WP_UnitTestCase {

	public $posts = 0;

	public function test_existing_station_is_reused() {
		update_option( 'live_weather_station_owm_apikey', 'test-owm-api-key-not-a-real-one' );
		$station = array( 'guid' => 9, 'station_name' => 'Test', 'loc_latitude' => 45.69, 'loc_longitude' => -0.33, 'loc_altitude' => 28 );
		$external = 'lws-' . substr( md5( home_url() . '|9' ), 0, 16 );
		$test = $this;
		add_filter(
			'pre_http_request',
			static function ( $pre, $args, $url ) use ( $external, $test ) {
				if ( 'POST' === $args['method'] ) {
					$test->posts++;
					return array( 'response' => array( 'code' => 201 ), 'body' => '{"ID":"bbbbbbbbbbbbbbbbbbbbbbbb"}', 'headers' => array(), 'cookies' => array() );
				}
				return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( array( 'id' => 'aaaaaaaaaaaaaaaaaaaaaaaa', 'external_id' => $external ) ) ), 'headers' => array(), 'cookies' => array() );
			},
			10,
			3
		);
		$pusher = new Pusher( LIVE_WEATHER_STATION_FULL_NAME, LIVE_WEATHER_STATION_VERSION );
		$method = new ReflectionMethod( $pusher, 'register_station' );
		$this->assertSame( 'aaaaaaaaaaaaaaaaaaaaaaaa', $method->invoke( $pusher, $station ) );
		$this->assertSame( 0, $this->posts );
	}
}
