<?php
use WeatherStation\System\Plugin\Activator;
use WeatherStation\System\Plugin\Frontend;

/**
 * The gauge of a measurement without data must still get a range: min equal to max makes the drawing divide by zero.
 */
class JustgageRangeTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
	}

	public function test_unknown_measurement_gets_a_range() {
		// An unknown station is not public: the range is checked with the preview of an administrator.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$frontend = new Frontend( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		$result   = $frontend->justgage_value(
			array( 'device_id' => '70:ee:50:99:99:99', 'module_id' => '02:00:00:99:99:99', 'measure_type' => 'temperature' )
		);
		$this->assertArrayHasKey( 'min', $result );
		$this->assertGreaterThan( $result['min'], $result['max'] );
	}
}
