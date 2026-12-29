<?php
/**
 * Computed weather indexes retain the age of their source measurements.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\SDK\Generic\Plugin\Weather\Index\Computer;

class WeatherIndexTimestampTest extends WP_UnitTestCase {

	const DEVICE = '70:00:00:00:00:01';

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		global $wpdb;
		$wpdb->delete( $wpdb->prefix . 'live_weather_station_measurements', array( 'device_id' => self::DEVICE ) );
		update_option( 'live_weather_station_obsolescence', 0 );
		update_option( 'live_weather_station_build_history', 0 );
		update_option( 'live_weather_station_collect_history', 0 );
		update_option( 'live_weather_station_query_cache', 0 );
	}

	private function measurement( $measure, $value, $module, $timestamp ) {
		global $wpdb;
		$this->assertSame( 1, $wpdb->replace( $wpdb->prefix . 'live_weather_station_measurements', array(
			'device_id' => self::DEVICE,
			'device_name' => 'Timestamp test station',
			'module_id' => $module,
			'module_type' => $module,
			'module_name' => $module,
			'measure_type' => $measure,
			'measure_value' => $value,
			'measure_timestamp' => gmdate( 'Y-m-d H:i:s', $timestamp ),
		) ) );
	}

	private function stored( $measure, $field = 'measure_timestamp' ) {
		global $wpdb;
		// The field name is fixed by these tests; fetch the full record.
		$row = $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . $wpdb->prefix . 'live_weather_station_measurements WHERE device_id = %s AND module_type = %s AND measure_type = %s',
			self::DEVICE, 'NAComputed', $measure
		), ARRAY_A );
		$this->assertNotNull( $row, $measure );
		return $row[ $field ];
	}

	private function pushed( $computer ) {
		$method = new ReflectionMethod( $computer, 'get_all_measurements_for_push' );
		return $method->invoke( $computer, self::DEVICE );
	}

	public function test_index_timestamps_follow_the_selected_sources() {
		$now = time();
		$old = $now - 5 * DAY_IN_SECONDS;
		$this->measurement( 'temperature', 30, 'NACurrent', $now - 20 );
		$this->measurement( 'temperature', 20, 'NAModule1', $now - 60 );
		$this->measurement( 'humidity', 60, 'NAModule1', $old );
		$this->measurement( 'windstrength', 10, 'NAModule2', $now - 120 );
		$this->measurement( 'winddirection', 90, 'NAModule2', $now - 130 );
		$this->measurement( 'pressure', 1000, 'NAMain', $now - 180 );
		$this->measurement( 'pressure_sl', 1010, 'NAMain', $now - 190 );
		$this->measurement( 'pressure_trend', 'stable', 'NAMain', $now - 200 );
		$this->measurement( 'loc_timezone', 'UTC', 'NAMain', $now );

		$computer = new Computer();
		$computer->compute();

		$expected = array(
			'temperature_ref' => $now - 60,
			'humidity_ref' => $old,
			'wind_ref' => $now - 120,
			'pressure_ref' => $now - 180,
			'dew_point' => $old,
			'air_density' => $old,
			'saturation_absolute_humidity' => $now - 180,
			'saturation_vapor_pressure' => $now - 60,
			'alt_pressure' => $now - 180,
			'wind_chill' => $now - 120,
			'steadman' => $old,
			'zcast_live' => $now - 200,
		);
		foreach ( $expected as $measure => $timestamp ) {
			$this->assertSame( gmdate( 'Y-m-d H:i:s', $timestamp ), $this->stored( $measure ), $measure );
		}
		$this->assertEquals( 20, $this->stored( 'temperature_ref', 'measure_value' ) );
		$this->assertArrayNotHasKey( 'dew_point', $this->pushed( $computer ) );
		$this->assertArrayHasKey( 'temperature', $this->pushed( $computer ) );
	}

	public function test_fresh_fallback_source_still_produces_a_pushable_index() {
		$now = time();
		$this->measurement( 'temperature', 20, 'NAModule1', $now - 60 );
		$this->measurement( 'humidity', 60, 'NACurrent', $now - 90 );
		$this->measurement( 'loc_timezone', 'UTC', 'NAMain', $now );

		$computer = new Computer();
		$computer->compute();

		$this->assertSame( gmdate( 'Y-m-d H:i:s', $now - 90 ), $this->stored( 'dew_point' ) );
		$this->assertArrayHasKey( 'dew_point', $this->pushed( $computer ) );
	}

	private function displayed( $computer ) {
		$method = new ReflectionMethod( $computer, 'get_all_measurements' );
		return array_column( $method->invoke( $computer, self::DEVICE, true ), 'measure_type' );
	}

	public function test_an_index_is_displayed_as_long_as_its_current_conditions() {
		update_option( 'live_weather_station_obsolescence', 1 );
		$old = time() - 45 * MINUTE_IN_SECONDS;
		$this->measurement( 'temperature', 20, 'NACurrent', $old );
		$this->measurement( 'humidity', 60, 'NACurrent', $old );

		$computer = new Computer();
		$computer->compute();

		$this->assertContains( 'temperature', $this->displayed( $computer ) );
		$this->assertContains( 'dew_point', $this->displayed( $computer ) );
		$this->assertArrayNotHasKey( 'dew_point', $this->pushed( $computer ) );
	}

	public function test_an_index_of_an_old_sensor_is_not_displayed() {
		$old = time() - 45 * MINUTE_IN_SECONDS;
		$this->measurement( 'temperature', 20, 'NAModule1', $old );
		$this->measurement( 'humidity', 60, 'NAModule1', $old );
		// Fresh current conditions on the same station do not extend an index computed from the sensors.
		$this->measurement( 'pressure', 1000, 'NACurrent', time() - 60 );

		$computer = new Computer();
		$computer->compute();
		update_option( 'live_weather_station_obsolescence', 1 );

		$this->assertNotContains( 'temperature', $this->displayed( $computer ) );
		$this->assertNotContains( 'dew_point', $this->displayed( $computer ) );
	}
}
