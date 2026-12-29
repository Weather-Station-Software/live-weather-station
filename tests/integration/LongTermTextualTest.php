<?php
/**
 * Long-term textual shortcode on the yearly history: the cache miss, the amplitude and middle
 * counts and the meteorological seasons on a single year give an answer instead of an empty text
 * or an invalid SQL query.
 */
use WeatherStation\System\Plugin\Activator;

class LongTermTextualTest extends WP_UnitTestCase {

	const STATION = '70:ee:50:00:00:01';
	const MODULE  = '02:00:00:00:00:01';

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_stations' );
		$wpdb->insert(
			$wpdb->prefix . 'live_weather_station_stations',
			array(
				'station_id'       => self::STATION,
				'station_type'     => LIVE_WEATHER_STATION_REAL_SID,
				'station_name'     => 'History test station',
				'loc_timezone'     => 'Europe/Paris',
				'loc_latitude'     => 45.76,
				'loc_longitude'    => 4.84,
				'loc_altitude'     => 170,
				'public_access'    => 1,
			)
		);
		$table = $wpdb->prefix . 'live_weather_station_measurements_year';
		$wpdb->query( "DELETE FROM $table" );
		// Four days, daily minimum and maximum: the amplitude is 10 on two days and 4 on the others.
		$days = array( '2024-01-10' => array( 0, 10 ), '2024-01-11' => array( 2, 12 ), '2024-01-12' => array( 1, 5 ), '2024-01-13' => array( 3, 7 ) );
		foreach ( $days as $day => $mm ) {
			foreach ( array( 'min' => $mm[0], 'max' => $mm[1] ) as $set => $value ) {
				$wpdb->insert( $table, array( 'timestamp' => $day, 'device_id' => self::STATION, 'module_id' => self::MODULE, 'module_type' => 'NAModule1', 'measure_type' => 'temperature', 'measure_set' => $set, 'measure_value' => $value ) );
			}
		}
	}

	private function shortcode( $extra, $cache = 'no_cache' ) {
		do_action( 'init' );
		$attributes = array_merge(
			array( 'device_id' => self::STATION, 'module_id' => self::MODULE, 'measurement' => 'temperature', 'periodtype' => 'fixed-month', 'period' => '2024-01-01:2024-01-31', 'cache' => $cache ),
			$extra
		);
		$list = '';
		foreach ( $attributes as $key => $value ) {
			$list .= ' ' . $key . '="' . $value . '"';
		}
		return do_shortcode( '[live-weather-station-lttextual' . $list . ']' );
	}

	public function test_days_with_an_amplitude_above_a_threshold_are_counted() {
		$out = $this->shortcode( array( 'set' => 'amp', 'computed' => 'count-day', 'condition' => 'comp-g', 'th1' => '8', 'ref' => '0' ) );
		$this->assertStringContainsString( '2 days', $out );
		$out = $this->shortcode( array( 'set' => 'amp', 'computed' => 'duration-day', 'condition' => 'comp-g', 'th1' => '8', 'ref' => '0' ) );
		$this->assertStringContainsString( '2 days', $out );
	}

	public function test_a_malformed_shortcode_says_so_with_the_cache_on() {
		$out = $this->shortcode( array( 'set' => '', 'computed' => 'count-day' ), 'cache' );
		$this->assertStringContainsString( 'Malformed shortcode', $out );
	}

	public function test_meteorological_season_on_a_single_year_does_not_break_the_query() {
		global $wpdb;
		$wpdb->suppress_errors( false );
		$wpdb->last_error = '';
		$this->shortcode( array( 'set' => 'avg', 'computed' => 'simple-avg', 'periodtype' => 'aggregated-mseason', 'period' => '2024-12-01:2025-02-28' ) );
		$this->assertSame( '', $wpdb->last_error );
	}
}
