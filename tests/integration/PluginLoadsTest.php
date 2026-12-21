<?php
/**
 * Smoke test: the plugin loads inside WordPress and registers its shortcodes.
 */
class PluginLoadsTest extends WP_UnitTestCase {
	public function test_main_constants_are_defined() {
		$this->assertTrue( defined( 'LWS_VERSION' ) || defined( 'LIVE_WEATHER_STATION_VERSION' ) );
	}

	public function test_shortcodes_are_registered() {
		do_action( 'init' );
		global $shortcode_tags;
		$ours = array_filter( array_keys( $shortcode_tags ), static fn( $tag ) => str_starts_with( $tag, 'live-weather-station' ) );
		$this->assertNotEmpty( $ours );
	}
}
