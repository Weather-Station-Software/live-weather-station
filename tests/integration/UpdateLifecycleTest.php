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

	public function test_old_3x_steps_run_only_when_coming_from_before_them() {
		update_option( 'live_weather_station_cbi_max_boundary', 999 );
		update_option( 'live_weather_station_absolute_humidity_min_boundary', 5 );
		$this->assertTrue( Updater::update( '3.8.14' ) );
		$this->assertSame( 999, (int) get_option( 'live_weather_station_cbi_max_boundary' ) );

		$this->assertTrue( Updater::update( '3.5.0' ) );
		$this->assertSame( 999, (int) get_option( 'live_weather_station_cbi_max_boundary' ) );
		$this->assertEquals( 0.00001, (float) get_option( 'live_weather_station_absolute_humidity_min_boundary' ) );
	}

	public function test_tables_of_1x_and_2x_are_dropped() {
		global $wpdb;
		$table = $wpdb->prefix . 'live_weather_station_infos';
		$wpdb->query( "CREATE TABLE IF NOT EXISTS `$table` (id int)" );
		$this->assertTrue( Updater::update( '3.8.14' ) );
		$this->assertNull( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) );
	}

	public function test_options_cleaned_even_from_a_pre_release() {
		update_option( 'live_weather_station_plugin_stat', 1 );
		Updater::update( '4.0.0-beta.1' );
		$this->assertFalse( get_option( 'live_weather_station_plugin_stat' ) );
	}

	/** The update runs while WordPress loads its plugins, before its locale switcher exists. */
	public function test_update_from_3_8_with_a_stamen_map_before_wordpress_is_ready() {
		global $wpdb;
		delete_option( 'live_weather_station_stadia_apikey' );
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_maps', array( 'type' => 2, 'name' => 'Old Stamen map', 'params' => '' ) );
		$switcher = $GLOBALS['wp_locale_switcher'];
		unset( $GLOBALS['wp_locale_switcher'] );
		try {
			$this->assertTrue( Updater::update( '3.8.13' ) );
			$this->assertNotSame( '', live_weather_station_get_display_locale() );
		} finally {
			$GLOBALS['wp_locale_switcher'] = $switcher;
		}
		$notices = $wpdb->get_col( 'SELECT name FROM ' . $wpdb->prefix . 'live_weather_station_notifications' );
		$this->assertContains( 'Stamen maps need a Stadia Maps API key', $notices );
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
