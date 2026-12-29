<?php
/**
 * WordPress loads the translations of the plugin: no option, no task and no request of its own.
 */

use WeatherStation\System\Plugin\Activator;
use WeatherStation\System\Plugin\I18n;
use WeatherStation\System\Plugin\Updater;
use WeatherStation\System\Schedules\Watchdog;

class NativeTranslationTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
	}

	public function tear_down() {
		unload_textdomain( 'live-weather-station' );
		restore_previous_locale();
		parent::tear_down();
	}

	public function test_the_shipped_french_file_translates_the_plugin_without_any_request() {
		$requests = 0;
		add_filter(
			'pre_http_request',
			function () use ( &$requests ) {
				$requests++;
				return new WP_Error( 'blocked' );
			}
		);
		add_filter( 'locale', static fn() => 'fr_FR' );
		unload_textdomain( 'live-weather-station', true );
		( new I18n() )->load_shipped_translation();
		$this->assertSame( 'Température', __( 'Temperature', 'live-weather-station' ) );
		$this->assertSame( 0, $requests );
		remove_all_filters( 'locale' );
	}

	public function test_no_filter_replaces_the_file_chosen_by_wordpress() {
		$this->assertFalse( has_filter( 'override_load_textdomain' ) );
		$this->assertNotContains( 'lws_translation_update', Watchdog::get_active_crons() );
	}

	public function test_the_update_removes_the_option_the_task_and_the_files() {
		$dir = wp_upload_dir( null, false )['basedir'] . '/live-weather-station/languages/';
		wp_mkdir_p( $dir );
		file_put_contents( $dir . 'live-weather-station-stable-nl_NL.mo', 'x' );
		file_put_contents( $dir . 'other.txt', 'x' );
		update_option( 'live_weather_station_partial_translation', 1 );
		wp_schedule_event( time() + 100, 'daily', 'lws_translation_update' );
		delete_transient( 'lws_updating_now' );
		$this->assertTrue( Updater::update( '3.8.13' ) );
		$this->assertFalse( get_option( 'live_weather_station_partial_translation' ) );
		$this->assertFalse( wp_next_scheduled( 'lws_translation_update' ) );
		$this->assertFileDoesNotExist( $dir . 'live-weather-station-stable-nl_NL.mo' );
		$this->assertFileExists( $dir . 'other.txt' );
		wp_delete_file( $dir . 'other.txt' );
	}
}
