<?php
/**
 * Each panel of the services settings tab keeps its own form: a form inside another
 * form is dropped by the browsers, which sent the first panel to the wrong address.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\UI\Services\Handling;

class ServicesPanelsFormsTest extends WP_UnitTestCase {

	public function test_no_form_inside_another_form() {
		Activator::activate( false );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		set_current_screen( 'lws-settings' );
		live_weather_station_font_awesome();
		$services = new Handling( 'live-weather-station', '4.0.0', 'lws-settings' );
		$services->settings_add_options();
		ob_start();
		$services->get();
		$html = ob_get_clean();
		preg_match_all( '#<(/?)form\b#i', $html, $tags, PREG_SET_ORDER );
		$this->assertNotEmpty( $tags, 'No panel form rendered' );
		$depth = 0;
		foreach ( $tags as $tag ) {
			$depth += ( $tag[1] === '/' ) ? -1 : 1;
			$this->assertLessThanOrEqual( 1, $depth, 'A form is opened inside another form' );
			$this->assertGreaterThanOrEqual( 0, $depth, 'A form is closed without being opened' );
		}
		$this->assertSame( 0, $depth );
	}
}
