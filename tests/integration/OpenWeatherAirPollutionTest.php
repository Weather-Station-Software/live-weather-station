<?php
/**
 * Air quality with the OpenWeather Air Pollution API (#103): the surface concentrations (μg/m³) and the index of a
 * located station are stored in a pollution module under their own measurement types, never under "o3" and "co"
 * (atmospheric column quantities of the retired pollution API), and the textual shortcode shows them. The answer of
 * the API (shape recorded from a real call) is stubbed, no request leaves the test.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\SDK\OpenWeatherMap\Plugin\PollutionUpdater;
use WeatherStation\System\Schedules\Watchdog;

class OpenWeatherAirPollutionTest extends WP_UnitTestCase {

	private $requests = array();
	private $payload;
	private $station_id;

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		update_option( 'live_weather_station_quota_mode', 0 );
		update_option( 'live_weather_station_owm_apikey', str_repeat( 'a', 32 ) );
		$this->requests = array();
		$this->payload  = array(
			'coord' => array( 'lon' => -0.3287, 'lat' => 45.6958 ),
			'list'  => array(
				array(
					'main'       => array( 'aqi' => 2 ),
					'components' => array( 'co' => 132.65, 'no' => 0.02, 'no2' => 1.47, 'o3' => 78.41, 'so2' => 0.32, 'pm2_5' => 3.54, 'pm10' => 8.3, 'nh3' => 0.11 ),
					'dt'         => time() - 120,
				),
			),
		);
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_stations' );
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_measurements' );
		add_filter( 'pre_http_request', array( $this, 'answer' ), 5, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'answer' ), 5 );
		parent::tear_down();
	}

	public function answer( $pre, $args, $url ) {
		$this->requests[] = $url;
		return array(
			'headers'  => array(),
			'body'     => wp_json_encode( $this->payload ),
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	private function add_station( $latitude = 45.6958, $longitude = -0.3287 ) {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'live_weather_station_stations',
			array(
				'station_type'     => LIVE_WEATHER_STATION_LOC_SID,
				'station_name'     => 'Cognac (OpenWeather)',
				'loc_city'         => 'Cognac',
				'loc_country_code' => 'FR',
				'loc_timezone'     => 'Europe/Paris',
				'loc_latitude'     => $latitude,
				'loc_longitude'    => $longitude,
				'loc_altitude'     => 20,
				'public_access'    => 1,
			)
		);
		$this->station_id = $wpdb->get_var( 'SELECT station_id FROM ' . $wpdb->prefix . 'live_weather_station_stations LIMIT 1' );
	}

	private function collect() {
		$updater = new PollutionUpdater( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		return $updater->get_measurements();
	}

	private function measure( $measure_type ) {
		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare(
				'SELECT measure_value FROM ' . $wpdb->prefix . "live_weather_station_measurements WHERE module_type = 'NAPollution' AND measure_type = %s",
				$measure_type
			)
		);
	}

	public function test_the_air_pollution_of_a_located_station_is_stored() {
		$this->add_station();
		$this->assertCount( 1, $this->collect() );
		$this->assertCount( 1, $this->requests );
		$this->assertStringContainsString( 'api.openweathermap.org/data/2.5/air_pollution?lat=45.6958&lon=-0.3287&appid=', $this->requests[0] );
		$this->assertEqualsWithDelta( 2, (float) $this->measure( 'aqi' ), 0.001 );
		$this->assertEqualsWithDelta( 3.54, (float) $this->measure( 'pm25' ), 0.001 );
		$this->assertEqualsWithDelta( 8.3, (float) $this->measure( 'pm10' ), 0.001 );
		$this->assertEqualsWithDelta( 132.65, (float) $this->measure( 'co_conc' ), 0.001 );
		$this->assertEqualsWithDelta( 0.02, (float) $this->measure( 'no_conc' ), 0.001 );
		$this->assertEqualsWithDelta( 1.47, (float) $this->measure( 'no2_conc' ), 0.001 );
		$this->assertEqualsWithDelta( 78.41, (float) $this->measure( 'o3_conc' ), 0.001 );
		$this->assertEqualsWithDelta( 0.32, (float) $this->measure( 'so2_conc' ), 0.001 );
		$this->assertEqualsWithDelta( 0.11, (float) $this->measure( 'nh3_conc' ), 0.001 );
	}

	public function test_the_former_column_measurements_are_not_filled() {
		// "o3" is in Dobson units and "co" in ppmv: μg/m³ values must never land there.
		$this->add_station();
		$this->collect();
		$this->assertNull( $this->measure( 'o3' ) );
		$this->assertNull( $this->measure( 'co' ) );
	}

	public function test_nothing_is_asked_without_an_openweather_key() {
		update_option( 'live_weather_station_owm_apikey', '' );
		$this->add_station();
		$this->assertSame( array(), $this->collect() );
		$this->assertSame( array(), $this->requests );
	}

	public function test_a_station_without_coordinates_is_skipped() {
		$this->add_station( null, null );
		$this->assertSame( array(), $this->collect() );
		$this->assertSame( array(), $this->requests );
		$this->assertNull( $this->measure( 'aqi' ) );
	}

	public function test_an_error_answer_stores_nothing() {
		$this->payload = array( 'cod' => 401, 'message' => 'Invalid API key. Please see https://openweathermap.org/faq#error401 for more info.' );
		$this->add_station();
		$this->assertSame( array(), $this->collect() );
		$this->assertNull( $this->measure( 'aqi' ) );
	}

	public function test_an_answer_without_data_stores_nothing() {
		$this->payload = array( 'coord' => array( 'lon' => 1, 'lat' => 1 ), 'list' => array() );
		$this->add_station();
		$this->assertSame( array(), $this->collect() );
		$this->assertNull( $this->measure( 'aqi' ) );
	}

	public function test_a_missing_component_is_not_stored_as_zero() {
		unset( $this->payload['list'][0]['components']['nh3'] );
		$this->add_station();
		$this->collect();
		$this->assertNull( $this->measure( 'nh3_conc' ) );
		$this->assertNotNull( $this->measure( 'pm25' ) );
	}

	private function textual( $measure_type, $format ) {
		global $wpdb;
		$row = $wpdb->get_row( 'SELECT device_id, module_id FROM ' . $wpdb->prefix . "live_weather_station_measurements WHERE module_type = 'NAPollution' LIMIT 1" );
		$module_id = $row->module_id;
		do_action( 'init' );
		return do_shortcode( '[live-weather-station-textual device_id="' . $row->device_id . '" module_id="' . $module_id . '" measure_type="' . $measure_type . '" element="measure_value" format="' . $format . '"]' );
	}

	public function test_the_textual_shortcode_shows_the_concentration_with_its_unit() {
		$this->add_station();
		$this->collect();
		$this->assertStringContainsString( '3.5', $this->textual( 'pm25', 'computed' ) );
		$with_unit = html_entity_decode( $this->textual( 'pm25', 'computed-unit' ) );
		$this->assertStringContainsString( 'μg/m³', $with_unit );
	}

	public function test_the_textual_shortcode_names_the_air_quality_index() {
		$this->add_station();
		$this->collect();
		$this->assertStringContainsString( '2', $this->textual( 'aqi', 'computed' ) );
		$this->assertStringContainsString( 'Fair', $this->textual( 'aqi', 'plain-text' ) );
	}

	public function test_the_air_quality_is_kept_in_the_history() {
		global $wpdb;
		update_option( 'live_weather_station_collect_history', 1 );
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_measurements_day' );
		$this->add_station();
		$this->collect();
		$types = $wpdb->get_col( 'SELECT DISTINCT measure_type FROM ' . $wpdb->prefix . "live_weather_station_measurements_day WHERE module_type = 'NAPollution'" );
		$this->assertContains( 'aqi', $types );
		$this->assertContains( 'pm25', $types );
		$this->assertContains( 'o3_conc', $types );
	}

	public function test_the_gauges_have_limits_for_the_air_quality() {
		$options = \WeatherStation\System\Plugin\Activator::get_thresholds_options();
		$this->assertSame( 25, $options['live_weather_station_pm25_max_alarm'] );
		$this->assertSame( 5, $options['live_weather_station_aqi_max_value'] );
		$this->assertSame( 180, $options['live_weather_station_o3_conc_max_alarm'] );
		foreach ( array( 'aqi', 'pm25', 'pm10', 'no_conc', 'no2_conc', 'o3_conc', 'so2_conc', 'co_conc', 'nh3_conc' ) as $type ) {
			$this->assertArrayHasKey( 'live_weather_station_' . $type . '_max_boundary', $options, $type );
		}
	}

	public function test_the_task_is_scheduled_and_named() {
		wp_clear_scheduled_hook( 'lws_owm_pollution_update' );
		$this->assertTrue( Watchdog::reschedule_cron( 'lws_owm_pollution_update', 'Watchdog', false, true ) );
		$this->assertNotFalse( wp_next_scheduled( 'lws_owm_pollution_update' ) );
		$this->assertSame( 'hourly', wp_get_schedule( 'lws_owm_pollution_update' ) );
		$this->assertSame( 'OpenWeatherMap - Air pollution', Watchdog::get_cron_name( 'lws_owm_pollution_update' ) );
	}
}
