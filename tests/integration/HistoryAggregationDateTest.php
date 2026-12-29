<?php
/**
 * The aggregations of yesterday are all stored under the same day: the local day of the station.
 */
use WeatherStation\System\Plugin\Activator;

class HistoryAggregationDateTest extends WP_UnitTestCase {

	const STATION = '70:ee:50:00:00:02';
	const MODULE  = '02:00:00:00:00:02';

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_measurements_day' );
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_measurements_year' );
		// Three readings at midday, local time, yesterday.
		$noon = new DateTime( 'yesterday 12:00', new DateTimeZone( 'Pacific/Auckland' ) );
		foreach ( array( 5, 7, 9 ) as $i => $value ) {
			$when = clone $noon;
			$when->modify( '+' . $i . ' minutes' )->setTimezone( new DateTimeZone( 'UTC' ) );
			$wpdb->insert( $wpdb->prefix . 'live_weather_station_measurements_day', array( 'timestamp' => $when->format( 'Y-m-d H:i:s' ), 'device_id' => self::STATION, 'module_id' => self::MODULE, 'module_type' => 'NAModule1', 'measure_type' => 'temperature', 'measure_value' => $value ) );
		}
	}

	public function test_every_aggregation_uses_the_local_yesterday() {
		$tz       = 'Pacific/Auckland';
		$expected = ( new DateTime( 'yesterday', new DateTimeZone( $tz ) ) )->format( 'Y-m-d' );
		$builder  = new WeatherStation\Data\History\Builder( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		$method   = new ReflectionMethod( $builder, 'perform_standard_aggregation' );
		$method->invoke( $builder, self::STATION, self::MODULE, 'NAModule1', 'temperature', $tz, array( 'AVG' => 'avg', 'MED' => 'med', 'FQC_MAX' => 'fqc', 'HR_MAX' => 'hrmax' ) );
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT measure_set, timestamp FROM ' . $wpdb->prefix . 'live_weather_station_measurements_year', ARRAY_A );
		$this->assertNotEmpty( $rows );
		foreach ( $rows as $row ) {
			$this->assertSame( $expected, $row['timestamp'], $row['measure_set'] );
		}
		$this->assertContains( 'med', array_column( $rows, 'measure_set' ) );
	}
}
