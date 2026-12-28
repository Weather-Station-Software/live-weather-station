<?php
/**
 * A ThingSpeak channel as a station (#111): the last entry of the channel is read, each field is stored as the measure
 * the user chose for it (with the unit of the channel converted), and a wrong channel or an error answer stores nothing
 * and is logged. The answers of the API are written by hand in the documented format
 * (https://www.mathworks.com/help/thingspeak/readlastfeed.html), no request leaves the test.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\System\Plugin\Admin;
use WeatherStation\SDK\ThingSpeak\Plugin\StationUpdater;
use WeatherStation\SDK\ThingSpeak\Plugin\StationCollector;

class LwsThingSpeakTestDb {
	use \WeatherStation\DB\Query;
}

class ThingSpeakStationTest extends WP_UnitTestCase {

	/** @var array The answer of the API: HTTP code and body. */
	private $answer = array( 200, '' );

	/** @var array The URLs requested. */
	private $requests = array();

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		update_option( 'live_weather_station_quota_mode', 0 );
		update_option( 'live_weather_station_logger_level', 6 );
		global $wpdb;
		foreach ( array( 'stations', 'measurements', 'log' ) as $table ) {
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_' . $table );
		}
		$this->requests = array();
		$this->answer   = array( 200, wp_json_encode( $this->entry() ) );
		add_filter( 'pre_http_request', array( $this, 'answer' ), 5, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'answer' ), 5 );
		$_POST = array();
		parent::tear_down();
	}

	public function answer( $pre, $args, $url ) {
		if ( false === strpos( $url, 'api.thingspeak.com/channels/' ) ) {
			return new WP_Error( 'blocked', 'No other request in this test.' );
		}
		$this->requests[] = $url;
		if ( false !== strpos( $url, 'feeds.json?results=0' ) ) {
			$body = wp_json_encode( array( 'channel' => array( 'id' => 12397, 'name' => 'Garden channel', 'latitude' => '45.6958', 'longitude' => '-0.3287', 'elevation' => '20', 'field1' => 'Wind' ), 'feeds' => array() ) );
			return $this->response( 200 === $this->answer[0] ? 200 : $this->answer[0], 200 === $this->answer[0] ? $body : $this->answer[1] );
		}
		return $this->response( $this->answer[0], $this->answer[1] );
	}

	private function response( $code, $body ) {
		return array(
			'headers'  => array(),
			'body'     => $body,
			'response' => array( 'code' => $code, 'message' => get_status_header_desc( $code ) ),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/** The last entry of a channel as ThingSpeak sends it: the values are strings, an empty field is null. */
	private function entry( $changes = array() ) {
		return array_merge(
			array(
				'created_at' => gmdate( 'Y-m-d\TH:i:s\Z', time() - 120 ),
				'entry_id'   => 5808904,
				'field1'     => '250',
				'field2'     => '10',
				'field3'     => '56',
				'field4'     => '68',
				'field5'     => '0.5',
				'field6'     => '29.92',
				'field7'     => '70',
				'field8'     => null,
			),
			$changes
		);
	}

	/** A station reading the channel 12397: wind direction, wind speed (mph), humidity, temperature (°F), rain of the day (in), pressure (inHg), indoor temperature (°F). */
	private function insert_station( $service_id = null ) {
		global $wpdb;
		if ( null === $service_id ) {
			$service_id = StationCollector::build_thsp_service_id( '12397', 'READKEY0123456789', array( 1 => 'wa', 2 => 'ws', 3 => 'h', 4 => 't', 5 => 'rd', 6 => 'p', 7 => 'ti' ), array( 'temperature' => 1, 'pressure' => 1, 'wind' => 1, 'rain' => 1 ) );
		}
		$wpdb->insert(
			$wpdb->prefix . 'live_weather_station_stations',
			array(
				'station_type'     => LIVE_WEATHER_STATION_THSP_SID,
				'connection_type'  => 1,
				'service_id'       => $service_id,
				'station_name'     => 'Garden channel',
				'loc_city'         => 'Cognac',
				'loc_country_code' => 'FR',
				'loc_timezone'     => 'Europe/Paris',
				'loc_latitude'     => 45.6958,
				'loc_longitude'    => -0.3287,
				'loc_altitude'     => 20,
			)
		);
		return (int) $wpdb->insert_id;
	}

	private function collect() {
		$updater = new StationUpdater( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		$updater->get_and_store_data();
	}

	private function measure( $module_type, $measure_type ) {
		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare(
				'SELECT measure_value FROM ' . $wpdb->prefix . 'live_weather_station_measurements WHERE module_type = %s AND measure_type = %s',
				$module_type,
				$measure_type
			)
		);
	}

	private function count_measures() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'live_weather_station_measurements' );
	}

	private function logged( $text ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'live_weather_station_log WHERE message LIKE %s', '%' . $wpdb->esc_like( $text ) . '%' ) );
	}

	public function test_the_channel_entry_fills_the_chosen_modules_in_standard_units() {
		$this->insert_station();
		$this->collect();
		$this->assertStringContainsString( '/channels/12397/feeds/last.json?api_key=READKEY0123456789', $this->requests[0] );
		$this->assertEqualsWithDelta( 250, (float) $this->measure( 'NAModule2', 'windangle' ), 0.01 );
		$this->assertEqualsWithDelta( 70, (float) $this->measure( 'NAModule2', 'winddirection' ), 0.01 );
		$this->assertEqualsWithDelta( 16, (float) $this->measure( 'NAModule2', 'windstrength' ), 0.01, '10 mph in km/h' );
		$this->assertEqualsWithDelta( 56, (float) $this->measure( 'NAModule1', 'humidity' ), 0.01 );
		$this->assertEqualsWithDelta( 20, (float) $this->measure( 'NAModule1', 'temperature' ), 0.01, '68 °F in °C' );
		$this->assertEqualsWithDelta( 12.7, (float) $this->measure( 'NAModule3', 'rain_day_aggregated' ), 0.01, '0.5 in in mm' );
		$this->assertEqualsWithDelta( 1013.2, (float) $this->measure( 'NAMain', 'pressure' ), 0.1, '29.92 inHg in hPa' );
		$this->assertEqualsWithDelta( 21.1, (float) $this->measure( 'NAModule4', 'temperature' ), 0.01, '70 °F in °C' );
		$this->assertNotNull( $this->measure( 'NAModule1', 'absolute_humidity' ) );
		$this->assertSame( 'Cognac', $this->measure( 'NAMain', 'loc_city' ) );
	}

	public function test_a_field_without_measure_or_without_value_is_ignored() {
		$this->answer = array( 200, wp_json_encode( $this->entry( array( 'field4' => '21' ) ) ) );
		$this->insert_station( StationCollector::build_thsp_service_id( '12397', '', array( 4 => 't', 8 => 'uv' ), array() ) );
		$this->collect();
		$this->assertStringNotContainsString( 'api_key', $this->requests[0] );
		$this->assertEqualsWithDelta( 21, (float) $this->measure( 'NAModule1', 'temperature' ), 0.01 );
		// Field 8 is null, and the fields 1 to 3 are not mapped.
		$this->assertNull( $this->measure( 'NAModule5', 'uv_index' ) );
		$this->assertNull( $this->measure( 'NAModule2', 'windangle' ) );
		$this->assertNull( $this->measure( 'NAModule1', 'humidity' ) );
	}

	public function test_an_implausible_value_is_not_stored() {
		$this->answer = array( 200, wp_json_encode( $this->entry( array( 'field3' => '150', 'field4' => 'abc', 'field1' => '361' ) ) ) );
		$this->insert_station();
		$this->collect();
		$this->assertNull( $this->measure( 'NAModule1', 'humidity' ) );
		$this->assertNull( $this->measure( 'NAModule1', 'temperature' ) );
		$this->assertNull( $this->measure( 'NAModule2', 'windangle' ) );
		$this->assertEqualsWithDelta( 16, (float) $this->measure( 'NAModule2', 'windstrength' ), 0.01 );
	}

	public function test_the_time_of_the_entry_is_the_time_of_the_measures() {
		$stamp        = gmdate( 'Y-m-d\TH:i:s\Z', time() - 7200 );
		$this->answer = array( 200, wp_json_encode( $this->entry( array( 'created_at' => $stamp ) ) ) );
		$this->insert_station();
		$this->collect();
		$this->assertSame( gmdate( 'Y-m-d H:i:s', strtotime( $stamp ) ), $this->measure( 'NAModule1', 'last_seen' ) );
	}

	public function test_a_channel_id_which_is_not_a_number_stores_nothing_and_sends_nothing() {
		$this->insert_station( '12397abc;4=t;u=0.0.0.0' . LIVE_WEATHER_STATION_SERVICE_SEPARATOR );
		$this->collect();
		$this->assertSame( array(), $this->requests );
		$this->assertSame( 0, $this->count_measures() );
		$this->assertSame( 1, $this->logged( 'channel ID or the read API key of this station is invalid' ) );
	}

	public function test_a_key_which_is_not_valid_is_not_sent() {
		$this->insert_station( '12397;4=t;u=0.0.0.0' . LIVE_WEATHER_STATION_SERVICE_SEPARATOR . 'a&b=c' );
		$this->collect();
		$this->assertSame( array(), $this->requests );
		$this->assertSame( 0, $this->count_measures() );
	}

	public function test_an_error_answer_stores_nothing_and_is_logged() {
		$this->answer = array( 404, '-1' );
		$this->insert_station();
		$this->collect();
		$this->assertSame( 1, count( $this->requests ) );
		$this->assertSame( 0, $this->count_measures() );
		$this->assertSame( 1, $this->logged( 'channel not found, or private channel' ) );
		$this->assertSame( 0, $this->logged( 'READKEY0123456789' ), 'the key never goes to the log' );
	}

	public function test_an_answer_which_is_not_json_stores_nothing_and_is_logged() {
		$this->answer = array( 200, '<html>maintenance</html>' );
		$this->insert_station();
		$this->collect();
		$this->assertSame( 0, $this->count_measures() );
		$this->assertSame( 1, $this->logged( 'empty response' ) );
	}

	public function test_a_rate_limit_answer_stores_nothing_and_is_logged() {
		$this->answer = array( 429, '' );
		$this->insert_station();
		$this->collect();
		$this->assertSame( 0, $this->count_measures() );
		$this->assertSame( 1, $this->logged( 'too many requests' ) );
	}

	public function test_the_setting_of_a_station_round_trips_and_ignores_what_is_unknown() {
		$id      = StationCollector::build_thsp_service_id( '12397', 'abc', array( 1 => 'wa', 4 => 't', 9 => 't', 5 => 'nope' ), array( 'temperature' => 2, 'pressure' => 9, 'wind' => 4, 'rain' => 1 ) );
		$setting = StationCollector::split_thsp_service_id( $id );
		$this->assertSame( '12397', $setting[0] );
		$this->assertSame( 'abc', $setting[1] );
		$this->assertSame( array( 1 => 'wa', 4 => 't' ), $setting[2] );
		$this->assertSame( array( 'temperature' => 2, 'pressure' => 0, 'wind' => 4, 'rain' => 1 ), $setting[3] );
		// The export without credentials keeps the mapping and drops the key.
		$this->assertSame( StationCollector::build_thsp_service_id( '12397', '', array( 1 => 'wa', 4 => 't' ), $setting[3] ), LwsThingSpeakTestDb::strip_service_credentials( $id ) );
		// A service_id without any setting (nothing is read).
		$this->assertSame( array( '12397', '', array(), array( 'temperature' => 0, 'pressure' => 0, 'wind' => 0, 'rain' => 0 ) ), StationCollector::split_thsp_service_id( '12397' ) );
	}

	private function post( $changes = array() ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_POST = array_merge(
			array(
				'_wpnonce'         => wp_create_nonce( 'add-edit-thsp' ),
				'guid'             => '0',
				'station_id'       => 'TMP-123',
				'loc_city'         => 'Cognac',
				'loc_country_code' => 'FR',
				'service_id'       => '12397',
				'service_token'    => '',
				'thsp_field_4'     => 't',
				'thsp_field_3'     => 'h',
				'thsp_unit_temperature' => '1',
			),
			$changes
		);
		$admin = new Admin( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		return $admin->add_thsp();
	}

	private function stations() {
		global $wpdb;
		return (array) $wpdb->get_results( 'SELECT * FROM ' . $wpdb->prefix . 'live_weather_station_stations WHERE station_type = ' . (int) LIVE_WEATHER_STATION_THSP_SID, ARRAY_A );
	}

	public function test_a_channel_is_added_with_its_name_and_its_mapping() {
		$result = $this->post( array( 'service_token' => 'READKEY0123456789' ) );
		$this->assertSame( 0, $result['error'] );
		$stations = $this->stations();
		$this->assertCount( 1, $stations );
		$this->assertSame( 'Garden channel', $stations[0]['station_name'] );
		$this->assertSame( '45.6958', $stations[0]['loc_latitude'] );
		$this->assertSame( 'ThingSpeak channel', $stations[0]['station_model'] );
		$this->assertStringStartsWith( 'zt:', $stations[0]['station_id'] );
		$setting = StationCollector::split_thsp_service_id( $stations[0]['service_id'] );
		$this->assertSame( array( '12397', 'READKEY0123456789', array( 3 => 'h', 4 => 't' ) ), array( $setting[0], $setting[1], $setting[2] ) );
		$this->assertSame( 1, $setting[3]['temperature'] );
		$this->assertStringContainsString( 'feeds.json?results=0&api_key=READKEY0123456789', $this->requests[0] );
	}

	public function test_a_channel_id_which_is_not_a_number_is_refused() {
		$result = $this->post( array( 'service_id' => '12397/../x' ) );
		$this->assertSame( 1, $result['error'] );
		$this->assertCount( 0, $this->stations() );
		$this->assertSame( array(), $this->requests );
	}

	public function test_a_channel_which_does_not_answer_is_refused() {
		$this->answer = array( 404, '-1' );
		$result       = $this->post();
		$this->assertSame( 1, $result['error'] );
		$this->assertStringContainsString( 'channel not found', $result['message'] );
		$this->assertCount( 0, $this->stations() );
	}

	public function test_a_measure_chosen_twice_or_no_measure_is_refused() {
		$result = $this->post( array( 'thsp_field_5' => 't' ) );
		$this->assertSame( 1, $result['error'] );
		$result = $this->post( array( 'thsp_field_3' => '', 'thsp_field_4' => '' ) );
		$this->assertSame( 1, $result['error'] );
		$this->assertCount( 0, $this->stations() );
		$this->assertSame( array(), $this->requests );
	}

	public function test_editing_a_channel_keeps_its_key_unless_it_is_removed() {
		$this->post( array( 'service_token' => 'READKEY0123456789' ) );
		$station = $this->stations()[0];
		$this->post( array( 'guid' => $station['guid'], 'station_id' => $station['station_id'], 'thsp_field_6' => 'p' ) );
		$setting = StationCollector::split_thsp_service_id( $this->stations()[0]['service_id'] );
		$this->assertSame( 'READKEY0123456789', $setting[1] );
		$this->assertSame( 'p', $setting[2][6] );
		$this->post( array( 'guid' => $station['guid'], 'station_id' => $station['station_id'], 'thsp_clear_key' => '1' ) );
		$this->assertSame( '', StationCollector::split_thsp_service_id( $this->stations()[0]['service_id'] )[1] );
		// A key kept for the former channel is not sent to another channel.
		$this->post( array( 'service_token' => 'READKEY0123456789' ) );
		$other = $this->stations();
		$this->requests = array();
		$this->post( array( 'guid' => $other[0]['guid'], 'station_id' => $other[0]['station_id'], 'service_id' => '999' ) );
		$this->assertStringNotContainsString( 'api_key', $this->requests[0] );
	}

	public function test_adding_a_channel_is_refused_without_the_capability() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$_POST = array( '_wpnonce' => wp_create_nonce( 'add-edit-thsp' ), 'service_id' => '12397' );
		$admin = new Admin( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		$this->assertSame( 403, $admin->add_thsp()['error'] );
		$this->assertCount( 0, $this->stations() );
		$this->assertSame( array(), $this->requests );
	}

	public function test_adding_a_channel_is_refused_without_the_nonce() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_POST = array( '_wpnonce' => 'wrong', 'service_id' => '12397', 'guid' => '0', 'station_id' => 'x', 'loc_city' => 'x', 'loc_country_code' => 'FR', 'thsp_field_1' => 't' );
		$admin = new Admin( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		$admin->add_thsp();
		$this->assertCount( 0, $this->stations() );
		$this->assertSame( array(), $this->requests );
	}

	public function test_the_form_shows_the_setting_and_never_the_key() {
		$station = array(
			'guid'             => 7,
			'station_id'       => 'zt:00:00:00:00:07',
			'loc_city'         => 'Cognac',
			'loc_country_code' => 'FR',
			'service_id'       => StationCollector::build_thsp_service_id( '12397', 'READKEY0123456789', array( 4 => 't' ), array( 'temperature' => 1 ) ),
		);
		$countries     = array( 'FR' => 'France' );
		$dashboard     = false;
		$error         = 0;
		$error_message = '';
		ob_start();
		include dirname( __DIR__, 2 ) . '/admin/partials/FormAddEditThingspeak.php';
		$html = ob_get_clean();
		$this->assertStringContainsString( 'value="12397"', $html );
		$this->assertStringNotContainsString( 'READKEY0123456789', $html );
		$this->assertMatchesRegularExpression( '/<option value="t" selected="selected">/', $html );
		$this->assertMatchesRegularExpression( '/<option value="1" selected="selected">°F<\/option>/', $html );
		$this->assertStringContainsString( 'name="thsp_clear_key"', $html );
		foreach ( array( 'service_id', 'service_token', 'thsp_field_1', 'thsp_field_8', 'thsp_unit_wind' ) as $id ) {
			$this->assertStringContainsString( 'for="' . $id . '"', $html );
		}
	}

	public function test_the_cron_of_the_channels_is_known_to_the_scheduler() {
		$this->assertContains( 'lws_thsp_station_update', WeatherStation\System\Schedules\Watchdog::$cron_pull );
		$this->assertSame( 'ThingSpeak - Channel', WeatherStation\System\Schedules\Watchdog::get_cron_name( 'lws_thsp_station_update' ) );
	}
}
