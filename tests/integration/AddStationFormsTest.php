<?php
/**
 * The forms which add a station by hand open with an empty station. The one of WeatherFlow called a method removed as
 * unused, which stopped the page with a fatal error. Request values cannot be set in the tests, so the calls are read
 * from the source and the form is rendered with the same variables.
 */
use WeatherStation\System\Plugin\Admin;

class AddStationFormsTest extends WP_UnitTestCase {

	private function admin() {
		return new Admin( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
	}

	public function test_every_method_called_by_the_admin_exists() {
		preg_match_all( '/\$this->(\w+)\(/', file_get_contents( LIVE_WEATHER_STATION_ADMIN_DIR . 'SystemPluginAdmin.php' ), $calls );
		$missing = array_filter(
			array_unique( $calls[1] ),
			static function ( $method ) {
				return ! method_exists( Admin::class, $method );
			}
		);
		$this->assertSame( array(), array_values( $missing ) );
	}

	public function test_a_new_weatherflow_station_opens_an_empty_form() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$admin   = $this->admin();
		$station = ( new ReflectionMethod( $admin, 'get_wflw_station' ) )->invoke( $admin );
		$this->assertSame( 0, $station['guid'] );
		$this->assertSame( LIVE_WEATHER_STATION_WFLW_SID, $station['station_type'] );
		$countries     = ( new ReflectionMethod( $admin, 'get_country_names' ) )->invoke( $admin );
		$error         = 0;
		$error_message = '';
		$dashboard     = false;
		// The plugin defines the icon classes when the admin loads.
		live_weather_station_font_awesome();
		ob_start();
		include LIVE_WEATHER_STATION_ADMIN_DIR . 'partials/FormAddEditWeatherflow.php';
		$html = ob_get_clean();
		$this->assertStringContainsString( '<form', $html );
		$this->assertStringContainsString( 'name="service_id"', $html );
	}
}
