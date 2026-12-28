<?php
/**
 * Update and uninstall: a migration already running does not mark the site as migrated, the options are only
 * verified when the version changes, and the uploads folder goes away with the tables.
 */

use WeatherStation\System\Plugin\Activator;
use WeatherStation\System\Plugin\Updater;
use WeatherStation\System\Plugin\Uninstaller;

class LwsTestUninstaller extends Uninstaller {
	public static function uploads() {
		return self::delete_uploads_dir();
	}
}

class UpdateLifecycleTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
	}

	public function test_update_does_nothing_while_another_one_runs() {
		set_transient( 'lws_updating_now', 1, 600 );
		$this->assertFalse( Updater::update( '3.8.14' ) );
		delete_transient( 'lws_updating_now' );
	}

	public function test_update_runs_and_releases_its_lock() {
		$this->assertTrue( Updater::update( '3.8.14' ) );
		$this->assertFalse( get_transient( 'lws_updating_now' ) );
	}

	public function test_options_cleaned_even_from_a_pre_release() {
		update_option( 'live_weather_station_plugin_stat', 1 );
		Updater::update( '4.0.0-beta.1' );
		$this->assertFalse( get_option( 'live_weather_station_plugin_stat' ) );
	}

	public function test_uploads_folder_is_removed() {
		$upload = wp_upload_dir( null, false );
		$dir    = trailingslashit( $upload['basedir'] ) . LIVE_WEATHER_STATION_PLUGIN_SLUG;
		wp_mkdir_p( $dir . '/exports' );
		file_put_contents( $dir . '/exports/a.json', '{}' );
		$this->assertTrue( LwsTestUninstaller::uploads() );
		$this->assertDirectoryDoesNotExist( $dir );
	}
}
