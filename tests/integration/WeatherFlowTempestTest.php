<?php
/**
 * A WeatherFlow Tempest station (#109): the observation that the WeatherFlow API returns for a Tempest is read
 * into the modules, and its pressure trend is kept (it always read "stable" before). The answer of the API is
 * stubbed with the fields of a Tempest observation, no request leaves the test. A storm counts more than 50 strikes
 * in 3 hours: the former boundary of 50 refused the value and froze the counter.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\SDK\WeatherFlow\Plugin\StationUpdater;
use WeatherStation\System\Plugin\Updater;

class WeatherFlowTempestTest extends WP_UnitTestCase {

	private $trend = 'falling';

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		update_option( 'live_weather_station_quota_mode', 0 );
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_stations' );
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_measurements' );
		$wpdb->insert(
			$wpdb->prefix . 'live_weather_station_stations',
			array(
				'station_type'     => LIVE_WEATHER_STATION_WFLW_SID,
				'connection_type'  => 1,
				'service_id'       => '12345' . LIVE_WEATHER_STATION_SERVICE_SEPARATOR . 'token-of-the-owner',
				'station_name'     => 'Tempest test station',
				'loc_city'         => 'Cognac',
				'loc_country_code' => 'FR',
				'loc_timezone'     => 'Europe/Paris',
				'loc_latitude'     => 45.6958,
				'loc_longitude'    => -0.3287,
				'loc_altitude'     => 20,
			)
		);
		add_filter( 'pre_http_request', array( $this, 'answer' ), 5, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'answer' ), 5 );
		parent::tear_down();
	}

	public function answer( $pre, $args, $url ) {
		$this->assertStringContainsString( 'swd.weatherflow.com/swd/rest/observations/station/12345', $url );
		$body = array(
			'station_id'   => 12345,
			'station_name' => 'Tempest test station',
			'public_name'  => 'Cognac',
			'timezone'     => 'Europe/Paris',
			'obs'          => array(
				array(
					'timestamp'                       => time() - 60,
					'air_temperature'                 => 8.4,
					'relative_humidity'               => 81,
					'station_pressure'                => 1012.3,
					'sea_level_pressure'              => 1014.7,
					'pressure_trend'                  => $this->trend,
					'wind_avg'                        => 2.1,
					'wind_direction'                  => 250,
					'wind_gust'                       => 3.4,
					'precip'                          => 0,
					'precip_accum_last_1hr'           => 0.2,
					'precip_accum_local_day'          => 1.2,
					'precip_accum_local_yesterday'    => 0.3,
					'solar_radiation'                 => 120,
					'uv'                              => 1.2,
					'brightness'                      => 15000,
					'lightning_strike_last_epoch'     => time() - 600,
					'lightning_strike_last_distance'  => 12,
					'lightning_strike_count_last_3hr' => 63,
				),
			),
			'status'       => array( 'status_code' => 0, 'status_message' => 'SUCCESS' ),
		);
		return array(
			'headers'  => array(),
			'body'     => wp_json_encode( $body ),
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'cookies'  => array(),
			'filename' => null,
		);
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

	public function test_the_tempest_observation_fills_the_modules() {
		$this->collect();
		$this->assertEqualsWithDelta( 8.4, (float) $this->measure( 'NAModule1', 'temperature' ), 0.01 );
		$this->assertEqualsWithDelta( 250, (float) $this->measure( 'NAModule2', 'windangle' ), 0.01 );
		$this->assertEqualsWithDelta( 1.2, (float) $this->measure( 'NAModule3', 'rain_day_aggregated' ), 0.01 );
		$this->assertEqualsWithDelta( 0.3, (float) $this->measure( 'NAModule3', 'rain_yesterday_aggregated' ), 0.01 );
		$this->assertEqualsWithDelta( 63, (float) $this->measure( 'NAModule7', 'strike_count' ), 0.01 );
	}

	public function test_the_thunderstorm_widget_shows_the_strikes() {
		global $wpdb;
		$this->collect();
		$stations = $wpdb->prefix . 'live_weather_station_stations';
		$wpdb->query( "UPDATE $stations SET public_access = 1" );
		$id     = $wpdb->get_var( "SELECT station_id FROM $stations" );
		$widget = new WeatherStation\UI\Widget\Thunderstorm();
		$html   = $widget->widget_content(
			array( 'before_widget' => '', 'after_widget' => '' ),
			array( 'station' => $id, 'title' => 'Storm', 'show_strikecount' => 1, 'show_strikedistance' => 1, 'show_current' => 1 )
		);
		$text   = preg_replace( '/\s+/', ' ', wp_strip_all_tags( $html ) );
		$this->assertStringContainsString( '63', $text );
		$this->assertStringContainsString( '/ 3 hr', $text );
		$this->assertMatchesRegularExpression( '/12 ?km/', $text );
		// The time of the last strike is in the time zone of the station, not in UTC.
		$last = new DateTime( '@' . strtotime( $this->strike_time() . ' UTC' ) );
		$last->setTimezone( new DateTimeZone( 'Europe/Paris' ) );
		$this->assertStringContainsString( $last->format( get_option( 'time_format' ) ), $text );
	}

	private function strike_time() {
		global $wpdb;
		return $wpdb->get_var( 'SELECT measure_timestamp FROM ' . $wpdb->prefix . "live_weather_station_measurements WHERE module_type = 'NAModule7' AND measure_type = 'strike_distance'" );
	}

	public static function trends() {
		return array(
			'falling' => array( 'falling', 'down' ),
			'steady'  => array( 'steady', 'stable' ),
			'rising'  => array( 'rising', 'up' ),
		);
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'trends' )]
	public function test_the_pressure_trend_of_the_tempest_is_kept( $sent, $stored ) {
		$this->trend = $sent;
		$this->collect();
		$this->assertSame( $stored, $this->measure( 'NAMain', 'pressure_trend' ) );
		$this->assertSame( $stored, $this->measure( 'NAMain', 'pressure_sl_trend' ) );
	}

	public function test_an_upgrade_raises_the_former_strike_boundary() {
		update_option( 'live_weather_station_strike_count_max_boundary', 50 );
		Updater::update( '3.8.14' );
		$this->assertSame( 10000, (int) get_option( 'live_weather_station_strike_count_max_boundary' ) );
	}

	public function test_an_upgrade_keeps_a_strike_boundary_set_by_the_user() {
		update_option( 'live_weather_station_strike_count_max_boundary', 200 );
		Updater::update( '3.8.14' );
		$this->assertSame( 200, (int) get_option( 'live_weather_station_strike_count_max_boundary' ) );
	}
}
