<?php
/**
 * A Cumulus realtime.txt station, read from a local file: the data are collected,
 * stored and shown by the shortcodes. Fully local, no external service involved.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\SDK\Realtime\Plugin\StationUpdater;

class RealtimeStationTest extends WP_UnitTestCase {

	private $station_id;

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_stations' );
		$wpdb->insert(
			$wpdb->prefix . 'live_weather_station_stations',
			array(
				'station_type'    => LIVE_WEATHER_STATION_REAL_SID,
				'connection_type' => 1,
				'service_id'      => dirname( __DIR__ ) . '/fixtures/realtime.txt',
				'station_name'    => 'Realtime test station',
				'loc_city'        => 'Lyon',
				'loc_country_code' => 'FR',
				'loc_timezone'    => 'Europe/Paris',
				'loc_latitude'    => 45.76,
				'loc_longitude'   => 4.84,
				'loc_altitude'    => 170,
				'public_access'   => 1,
			)
		);
		$updater = new StationUpdater( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		$updater->get_and_store_data();
		$this->station_id = $wpdb->get_var( 'SELECT station_id FROM ' . $wpdb->prefix . 'live_weather_station_stations LIMIT 1' );
	}

	public function test_station_gets_an_identifier() {
		$this->assertNotEmpty( $this->station_id );
	}

	public function test_measurements_are_stored() {
		global $wpdb;
		$temperature = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT measure_value FROM ' . $wpdb->prefix . "live_weather_station_measurements WHERE device_id = %s AND module_type = 'NAModule1' AND measure_type = 'temperature'",
				$this->station_id
			)
		);
		$this->assertEqualsWithDelta( 8.4, (float) $temperature, 0.01 );
	}

	/** A clock set back or an older file: the trends are of today, the new reading is not. */
	public function test_a_reading_older_than_the_trends_of_today_is_stored() {
		global $wpdb;
		$table = $wpdb->prefix . 'live_weather_station_measurements';
		$wpdb->query( "UPDATE $table SET measure_timestamp = UTC_TIMESTAMP() + INTERVAL 1 MINUTE WHERE measure_type LIKE '%\_trend'" );
		$wpdb->query( "DELETE FROM $table WHERE measure_type = 'temperature'" );
		( new StationUpdater( 'live-weather-station', LIVE_WEATHER_STATION_VERSION ) )->get_and_store_data();
		$this->test_measurements_are_stored();
	}

	public function test_yesterday_rain_is_stored() {
		// Field 21 of realtime.txt (#38): the fixture holds 11.6 mm.
		global $wpdb;
		$rain = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT measure_value FROM ' . $wpdb->prefix . "live_weather_station_measurements WHERE device_id = %s AND module_type = 'NAModule3' AND measure_type = 'rain_yesterday_aggregated'",
				$this->station_id
			)
		);
		$this->assertEqualsWithDelta( 11.6, (float) $rain, 0.01 );
	}

	private function textual_temperature_with( $decimals ) {
		global $wpdb;
		$module_id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT module_id FROM ' . $wpdb->prefix . "live_weather_station_measurements WHERE device_id = %s AND module_type = 'NAModule1' LIMIT 1",
				$this->station_id
			)
		);
		do_action( 'init' );
		return do_shortcode( '[live-weather-station-textual device_id="' . $this->station_id . '" module_id="' . $module_id . '" measure_type="temperature" element="measure_value" format="computed-unit" decimals="' . $decimals . '"]' );
	}

	public static function decimals() {
		return array(
			'none'    => array( '0', '8&nbsp;' ),
			'two'     => array( '2', '8.40&nbsp;' ),
			'invalid' => array( 'abc', '8.4&nbsp;' ),
			'too big' => array( '9', '8.4&nbsp;' ),
		);
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'decimals' )]
	public function test_the_number_of_decimals_can_be_chosen( $decimals, $expected ) {
		// #7: decimals="0" shows 8 instead of 8.4.
		$this->assertStringStartsWith( $expected, $this->textual_temperature_with( $decimals ) );
	}

	private function textual_temperature() {
		global $wpdb;
		$module_id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT module_id FROM ' . $wpdb->prefix . "live_weather_station_measurements WHERE device_id = %s AND module_type = 'NAModule1' LIMIT 1",
				$this->station_id
			)
		);
		do_action( 'init' );
		return do_shortcode( '[live-weather-station-textual device_id="' . $this->station_id . '" module_id="' . $module_id . '" measure_type="temperature" element="measure_value" format="computed"]' );
	}

	public function test_textual_shortcode_shows_the_temperature() {
		$this->assertStringContainsString( '8.4', $this->textual_temperature() );
	}

	public function test_private_station_shows_nothing_to_visitors() {
		global $wpdb;
		$wpdb->update( $wpdb->prefix . 'live_weather_station_stations', array( 'public_access' => 0 ), array( 'station_id' => $this->station_id ) );
		wp_set_current_user( 0 );
		$this->assertSame( '', $this->textual_temperature() );
	}
}
