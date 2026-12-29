<?php
/**
 * The scripts and styles go through the functions of WordPress: attributes of the script tags, defer, styles on demand.
 */

use WeatherStation\System\Cache\Cache;
use WeatherStation\System\Schedules\Watchdog;

class NativeAssetsTest extends WP_UnitTestCase {

	public function tear_down() {
		wp_dequeue_style( 'lws-public' );
		parent::tear_down();
	}

	private function add_nonce( $value ) {
		add_filter(
			'wp_inline_script_attributes',
			static function ( $attributes ) use ( $value ) {
				$attributes['nonce'] = $value;
				return $attributes;
			}
		);
	}

	public function test_no_script_tag_is_written_by_hand() {
		$found = array();
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__, 2 ) . '/admin' ) ) as $file ) {
			if ( 'php' === $file->getExtension() && preg_match( '/<script[ >]/', file_get_contents( $file->getPathname() ) ) ) {
				$found[] = $file->getFilename();
			}
		}
		$this->assertSame( array(), $found );
	}

	public function test_the_script_of_a_control_has_the_attributes_given_by_wordpress() {
		$this->add_nonce( 'abc' );
		$html = live_weather_station_print_begin_script( 'x' ) . 'var a=1;' . live_weather_station_print_end_script( 'x' );
		$this->assertMatchesRegularExpression( '/^<script[^>]* nonce="abc"[^>]*>/', $html );
		$this->assertStringEndsWith( '</script>', trim( $html ) );
		$this->assertSame( 1, substr_count( $html, '<script' ) );
	}

	public function test_a_cached_control_gets_the_attributes_of_the_current_request() {
		$html = '<div></div><script nonce="old">var a="$1";</script><script src="x.js"></script>';
		$this->assertSame( $html, live_weather_station_refresh_script_tags( $html ) );
		$this->add_nonce( 'new' );
		$result = live_weather_station_refresh_script_tags( $html );
		$this->assertStringContainsString( 'nonce="new"', $result );
		$this->assertStringNotContainsString( 'nonce="old"', $result );
		$this->assertStringContainsString( '>var a="$1";</script><script src="x.js"></script>', $result );
		$this->assertFalse( live_weather_station_refresh_script_tags( false ) );
	}

	/**
	 * The live controls start with lwsReady(), which waits for jQuery: a theme may not load it by itself.
	 */
	public function test_the_scripts_of_the_live_controls_bring_jquery() {
		do_action( 'wp_enqueue_scripts' );
		foreach ( array( 'lws-lcd', 'lws-justgage', 'lws-steelseries', 'lws-d3', 'lws-d4', 'lws-nvd3', 'lws-cal-heatmap', 'lws-radarchart', 'lws-bilinechart', 'lws-windrose' ) as $handle ) {
			$scripts = clone wp_scripts();
			$scripts->to_do = array();
			$scripts->all_deps( $handle );
			$this->assertContains( 'jquery', $scripts->to_do, $handle );
		}
	}

	public function test_the_icon_scripts_are_deferred_by_wordpress() {
		live_weather_station_register_script( 'lws-test-defer', 'https://example.org/', 'a.js', array(), true );
		$this->assertSame( 'defer', wp_scripts()->get_data( 'lws-test-defer', 'strategy' ) );
		wp_deregister_script( 'lws-test-defer' );
	}

	public function test_the_public_stylesheet_is_only_loaded_with_a_shortcode() {
		do_action( 'wp_enqueue_scripts' );
		$this->assertFalse( wp_style_is( 'lws-public', 'enqueued' ) );
		do_shortcode( '[gallery]' );
		$this->assertFalse( wp_style_is( 'lws-public', 'enqueued' ) );
		do_shortcode( '[live-weather-station-textual]' );
		$this->assertTrue( wp_style_is( 'lws-public', 'enqueued' ) );
	}

	public function test_wordpress_deletes_the_expired_transients_and_the_full_purge_stays() {
		$this->assertNotContains( 'lws_cache_flush', Watchdog::$cron_system );
		$this->assertContains( 'lws_cache_flush', Watchdog::$cron_old );
		set_transient( 'lws_backend_test', 1, HOUR_IN_SECONDS );
		Cache::reset();
		$this->assertFalse( get_transient( 'lws_backend_test' ) );
	}
}
