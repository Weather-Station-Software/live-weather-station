<?php
/**
 * The Weather Underground upload sends only the parameters of the PWS upload protocol, and only
 * for the measurements which exist. No request leaves the test: the answer is given by a filter.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\SDK\Realtime\Plugin\StationUpdater;
use WeatherStation\SDK\WeatherUnderground\Plugin\Pusher;
use WeatherStation\System\Schedules\Watchdog;

class WeatherUndergroundPushTest extends WP_UnitTestCase {

	const PROTOCOL = array( 'ID', 'PASSWORD', 'dateutc', 'tempf', 'humidity', 'dewptf', 'baromin', 'winddir', 'windspeedmph', 'windgustmph', 'windgustdir', 'rainin', 'dailyrainin', 'softwaretype', 'action' );

	private $requests = array();

	private $status = 200;

	private $body = "success\n";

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
		return array( 'headers' => array(), 'body' => $this->body, 'response' => array( 'code' => $this->status, 'message' => get_status_header_desc( $this->status ) ), 'cookies' => array(), 'filename' => null );
	}

	public function test_the_upload_is_not_scheduled_while_its_box_is_hidden() {
		$this->assertFalse( LIVE_WEATHER_STATION_WU_ACTIVE );
		$this->assertNotContains( 'lws_wug_current_push', Watchdog::$cron_push );
		wp_schedule_event( time(), 'hourly', 'lws_wug_current_push' );
		Watchdog::stop();
		$this->assertFalse( wp_next_scheduled( 'lws_wug_current_push' ) );
		Watchdog::reschedule_cron( 'lws_wug_current_push' );
		Watchdog::reschedule_cron( 'lws_pws_current_push' );
		$this->assertFalse( wp_next_scheduled( 'lws_wug_current_push' ) );
		$this->assertNotFalse( wp_next_scheduled( 'lws_pws_current_push' ) );
	}

	private function process( $data ) {
		$pusher = new Pusher();
		$method = new ReflectionMethod( $pusher, 'process_data' );
		return $method->invoke( $pusher, $data );
	}

	public function test_a_missing_pressure_sends_neither_barom_nor_zero() {
		$result = $this->process( array( 'temperature' => 10, 'humidity' => 70 ) );
		$this->assertArrayNotHasKey( 'barom', $result );
		$this->assertArrayNotHasKey( 'baromin', $result );
		$this->assertSame( '50.0', $result['tempf'] );
	}

	public function test_only_protocol_parameters_with_converted_values() {
		$result = $this->process( array( 'pressure' => 1013.25, 'temperature' => 20, 'humidity' => 55, 'dew_point' => 10, 'windangle' => 90, 'windstrength' => 16.09344, 'gustangle' => 100, 'guststrength' => 32.18688, 'rain_hour_aggregated' => 2.54, 'rain_day_aggregated' => 25.4, 'unknown' => 5 ) );
		$this->assertSame( array( 'baromin', 'tempf', 'humidity', 'rainin', 'dailyrainin', 'winddir', 'windspeedmph', 'windgustdir', 'windgustmph', 'dewptf', 'dateutc' ), array_keys( $result ) );
		$this->assertSame( '29.92', $result['baromin'] );
		$this->assertSame( '68.0', $result['tempf'] );
		$this->assertSame( '10.00', $result['windspeedmph'] );
		$this->assertSame( '20.00', $result['windgustmph'] );
		$this->assertSame( '0.10', $result['rainin'] );
		$this->assertSame( '1.00', $result['dailyrainin'] );
	}

	public function test_empty_or_text_values_are_not_sent() {
		$result = $this->process( array( 'pressure' => null, 'temperature' => '', 'windangle' => 'N', 'guststrength' => 'n/a', 'humidity' => 40 ) );
		$this->assertSame( array( 'humidity', 'dateutc' ), array_keys( $result ) );
	}

	public function test_the_upload_has_only_protocol_parameters_and_no_redirection() {
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_stations' );
		$wpdb->insert(
			$wpdb->prefix . 'live_weather_station_stations',
			array( 'station_type' => LIVE_WEATHER_STATION_REAL_SID, 'connection_type' => 1, 'service_id' => dirname( __DIR__ ) . '/fixtures/realtime.txt', 'station_name' => 'WU test', 'loc_timezone' => 'Europe/Paris', 'loc_latitude' => 45.76, 'loc_longitude' => 4.84, 'loc_altitude' => 170, 'public_access' => 1, 'wug_sync' => 1, 'wug_user' => 'ISTATION1', 'wug_password' => 'secret' )
		);
		$updater = new StationUpdater( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		$updater->get_and_store_data();
		( new Pusher() )->push_data();
		$this->assertCount( 1, $this->requests );
		$body = $this->requests[0][1]['body'];
		$this->assertSame( array(), array_diff( array_keys( $body ), self::PROTOCOL ) );
		$this->assertSame( 'ISTATION1', $body['ID'] );
		$this->assertSame( 'updateraw', $body['action'] );
		$this->assertSame( 0, $this->requests[0][1]['redirection'] );
	}

	public function test_a_refused_upload_is_reported_without_the_password() {
		$this->status = 401;
		$this->body   = 'unauthorized';
		$pusher       = new Pusher();
		$station      = array( 'station_id' => 'x', 'station_name' => 'WU test', 'wug_sync' => 1, 'wug_user' => 'ISTATION1', 'wug_password' => 'secret-password' );
		$message      = $pusher->push_data( array( $station ) );
		$this->assertNotSame( '', $message );
		$this->assertStringNotContainsString( 'secret-password', $message );
	}
}
