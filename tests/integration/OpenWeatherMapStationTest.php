<?php
/**
 * An OpenWeatherMap location station: current weather is fetched (replayed from a recording),
 * stored and shown. Record again with LWS_RECORD=1 and LWS_OWM_KEY in tests/record.ini.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\SDK\OpenWeatherMap\Plugin\CurrentUpdater;

class OpenWeatherMapStationTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		LwsHttpFixtures::install();
		Activator::activate( false );
		update_option( 'live_weather_station_owm_apikey', getenv( 'LWS_OWM_KEY' ) ?: str_repeat( 'f', 32 ) );
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_stations' );
		$wpdb->insert(
			$wpdb->prefix . 'live_weather_station_stations',
			array(
				'station_type'     => LIVE_WEATHER_STATION_LOC_SID,
				'station_name'     => 'Lyon (OpenWeatherMap)',
				'loc_city'         => 'Lyon',
				'loc_country_code' => 'FR',
				'loc_timezone'     => 'Europe/Paris',
				'loc_latitude'     => 45.76,
				'loc_longitude'    => 4.84,
				'loc_altitude'     => 170,
				'public_access'    => 1,
			)
		);
	}

	public function tear_down() {
		LwsHttpFixtures::uninstall();
		parent::tear_down();
	}

	public function test_current_weather_is_stored() {
		$updater = new CurrentUpdater( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		$result  = $updater->get_measurements();
		$this->assertCount( 1, $result );
		$file     = glob( dirname( __DIR__ ) . '/fixtures/http/api-openweathermap-org-data-2-5-weather-*.json' )[0];
		$expected = json_decode( json_decode( file_get_contents( $file ), true )['body'], true );
		global $wpdb;
		$stored = $wpdb->get_var( 'SELECT measure_value FROM ' . $wpdb->prefix . "live_weather_station_measurements WHERE module_type = 'NACurrent' AND measure_type = 'temperature'" );
		$this->assertEqualsWithDelta( $expected['main']['temp'], (float) $stored, 0.1 );
	}
}
