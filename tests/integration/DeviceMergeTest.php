<?php
/**
 * Merging the history of a duplicated Netatmo module keeps every point which does not exist yet on the new module.
 */

use WeatherStation\System\Plugin\Activator;
use WeatherStation\System\Device\Manager;

class DeviceMergeTest extends WP_UnitTestCase {

	public function test_rename_keeps_the_points_and_survives_a_collision() {
		Activator::activate( false );
		global $wpdb;
		$table = $wpdb->prefix . Manager::live_weather_station_histo_daily_table();
		$wpdb->query( "DELETE FROM $table" );
		$dev = '70:ee:50:00:00:01';
		foreach ( array( 'old', 'new' ) as $module ) {
			foreach ( array( '2023-01-01 00:00:00', '2023-01-01 00:05:00' ) as $ts ) {
				if ( 'new' === $module && '2023-01-01 00:05:00' === $ts ) {
					continue;
				}
				$wpdb->insert(
					$table,
					array(
						'timestamp'     => $ts,
						'device_id'     => $dev,
						'module_id'     => $module,
						'module_type'   => 'NAModule2',
						'measure_type'  => 'wind_strength',
						'measure_value' => 3,
					)
				);
			}
		}
		$method = new ReflectionMethod( Manager::class, 'rename_duplicate_data' );
		$instance = ( new ReflectionClass( Manager::class ) )->newInstanceWithoutConstructor();
		$this->assertTrue( $method->invoke( $instance, $dev, 'new', 'old', Manager::live_weather_station_histo_daily_table() ) );
		$this->assertSame( '2', $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE module_id='new'" ) );
		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE module_id='old'" ) );
	}
}
