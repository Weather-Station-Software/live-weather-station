<?php
/**
 * The statistics of the Performance screen: the criticality of an hour is dated with that hour,
 * and a service known only from older days does not raise a PHP warning.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\System\Analytics\Performance;
use WeatherStation\System\Logs\Logger;

class PerformanceStatisticsTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_log' );
		delete_transient( 'live_weather_station_cache_backend' );
	}

	private function log( $when, $count ) {
		global $wpdb;
		for ( $i = 0; $i < $count; $i++ ) {
			$wpdb->insert( $wpdb->prefix . 'live_weather_station_log', array( 'timestamp' => $when, 'level' => 'error', 'system' => 'Test', 'service' => 'Test', 'message' => 'x' ) );
		}
	}

	public function test_criticality_is_dated_with_the_hour_it_was_computed_for() {
		$h1 = gmdate( 'Y-m-d H:00:00', strtotime( '-5 hours' ) );
		$h2 = gmdate( 'Y-m-d H:00:00', strtotime( '-4 hours' ) );
		$this->log( $h1, 2 );
		$this->log( $h2, 1 );
		$values = Performance::get_event_values();
		$this->assertStringContainsString( mktime( (int) gmdate( 'G', strtotime( $h1 ) ), 0, 0, (int) gmdate( 'n', strtotime( $h1 ) ), (int) gmdate( 'j', strtotime( $h1 ) ), (int) gmdate( 'Y', strtotime( $h1 ) ) ) 	. ':' . ( 2 * Logger::get_criticality( 'error' ) ), $values['dat']['criticality'] );
		$this->assertStringContainsString( mktime( (int) gmdate( 'G', strtotime( $h2 ) ), 0, 0, (int) gmdate( 'n', strtotime( $h2 ) ), (int) gmdate( 'j', strtotime( $h2 ) ), (int) gmdate( 'Y', strtotime( $h2 ) ) ) 	. ':' . Logger::get_criticality( 'error' ), $values['dat']['criticality'] );
	}

	public function test_a_service_without_recent_calls_does_not_break_the_quota_charts() {
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_quota_day' );
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_quota_day' );
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_quota_day', array( 'timestamp' => gmdate( 'Y-m-d H:i:s', strtotime( '-3 days' ) ), 'service' => 'Netatmo', 'get' => 4 ) );
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_quota_day', array( 'timestamp' => gmdate( 'Y-m-d H:i:s', strtotime( '-2 hours' ) ), 'service' => 'Ambient', 'get' => 2 ) );
		$values = Performance::get_quota_values();
		$this->assertArrayHasKey( 'dat', $values );
	}
}
