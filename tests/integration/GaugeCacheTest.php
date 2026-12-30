<?php
/**
 * A gauge and a steel meter of the same measurement keep separate cached values.
 */
use WeatherStation\System\Plugin\Activator;

class GaugeCacheTest extends WP_UnitTestCase {

	const STATION = '70:ee:50:00:00:0a';
	const MODULE  = '02:00:00:00:00:0a';

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		do_action( 'init' );
		update_option( 'live_weather_station_frontend_cache', 1 );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		global $wpdb;
		$prefix = $wpdb->prefix . 'live_weather_station_';
		$wpdb->insert( $prefix . 'stations', array( 'station_id' => self::STATION, 'station_type' => 1, 'station_name' => 'Example', 'loc_city' => 'Example', 'loc_country_code' => 'FR', 'loc_timezone' => 'Europe/Paris', 'loc_latitude' => '45.7', 'loc_longitude' => '-0.33', 'loc_altitude' => '30' ) );
		foreach ( array( 'temperature' => '18.4', 'temperature_trend' => 'up' ) as $type => $value ) {
			$wpdb->insert( $prefix . 'measurements', array( 'device_id' => self::STATION, 'device_name' => 'Example', 'module_id' => self::MODULE, 'module_type' => 'NAModule1', 'module_name' => 'Outdoor', 'measure_timestamp' => gmdate( 'Y-m-d H:i:s' ), 'measure_type' => $type, 'measure_value' => $value ) );
		}
	}

	private function render( $tag, $options ) {
		return do_shortcode( '[live-weather-station-' . $tag . ' device_id="' . self::STATION . '" module_id="' . self::MODULE . '" measure_type="temperature" ' . $options . ']' );
	}

	public function test_steel_meter_keeps_its_trend_after_a_gauge() {
		$errors = array();
		set_error_handler(
			static function ( $no, $str, $file, $line ) use ( &$errors ) {
				$errors[] = "$str ($file:$line)";
				return true;
			}
		);
		try {
			$this->render( 'justgage', 'design="full-flat-standard" size="medium"' );
			$html = $this->render( 'steelmeter', 'design="analog-1-4" trend="standard" lcd="standard" size="medium"' );
		} finally {
			restore_error_handler();
		}
		$this->assertSame( array(), $errors );
		$this->assertMatchesRegularExpression( '/setTrend\(steelseries\.TrendState\.UP\);\s+setInterval/', $html );
	}
}
