<?php
/**
 * The objects of the tasks are created when a task runs, the admin class is only created in the admin, and only the
 * tasks of the services used by a station are scheduled.
 */

use WeatherStation\System\Plugin\Activator;
use WeatherStation\System\Plugin\Admin;
use WeatherStation\System\Schedules\Watchdog;

class LoadOnDemandTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_stations' );
		update_option( 'live_weather_station_owm_apikey', '' );
	}

	private function add_station( $type, $fields = array() ) {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'live_weather_station_stations',
			$fields + array( 'station_id' => 'test-' . $type, 'station_type' => $type, 'connection_type' => 1, 'service_id' => dirname( __DIR__ ) . '/fixtures/realtime.txt', 'station_name' => 'On demand', 'loc_timezone' => 'Europe/Paris', 'loc_latitude' => 45.69, 'loc_longitude' => -0.32, 'loc_altitude' => 30 )
		);
	}

	private function service_tasks() {
		return array_values( array_diff( Watchdog::get_active_crons(), Watchdog::$cron_system, Watchdog::$cron_history ) );
	}

	private function callbacks( $hook ) {
		global $wp_filter;
		$result = array();
		foreach ( isset( $wp_filter[ $hook ] ) ? $wp_filter[ $hook ]->callbacks : array() as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$result[] = $callback['function'];
			}
		}
		return $result;
	}

	public function test_no_task_object_is_created_before_the_task_runs() {
		foreach ( array_merge( Watchdog::$cron_system, Watchdog::$cron_pull, Watchdog::$cron_push, Watchdog::$cron_history ) as $cron ) {
			$ours = $this->callbacks( $cron );
			$this->assertCount( 1, $ours, $cron );
			$this->assertIsString( $ours[0][0], $cron );
			$this->assertTrue( is_callable( $ours[0] ), $cron );
		}
	}

	public function test_every_task_has_an_existing_class_and_method() {
		$method  = new ReflectionMethod( Watchdog::class, 'get_task_runners' );
		$runners = $method->invoke( null );
		$all     = array_merge( Watchdog::$cron_system, Watchdog::$cron_pull, Watchdog::$cron_push, Watchdog::$cron_history );
		$this->assertSame( array(), array_values( array_diff( $all, array_keys( $runners ), array( 'lws_watchdog' ) ) ) );
		foreach ( $runners as $cron => $runner ) {
			$this->assertTrue( method_exists( $runner[0], $runner[1] ), $cron );
		}
	}

	public function test_the_admin_object_is_not_created_outside_the_admin() {
		foreach ( array( 'admin_menu', 'admin_init', 'admin_notices', 'script_loader_tag' ) as $hook ) {
			foreach ( $this->callbacks( $hook ) as $callback ) {
				$this->assertFalse( is_array( $callback ) && $callback[0] instanceof Admin, $hook );
			}
		}
	}

	public function test_hooks_needed_everywhere_are_still_registered() {
		$this->assertCount( 7, array_filter( $this->callbacks( 'widgets_init' ), static fn( $c ) => is_array( $c ) && is_string( $c[0] ) && str_contains( $c[0], 'WeatherStation\UI\Widget' ) ) );
		foreach ( array( 'shutdown', 'http_api_debug', 'site_status_tests', 'debug_information' ) as $hook ) {
			$this->assertNotEmpty( array_filter( $this->callbacks( $hook ), static fn( $c ) => is_array( $c ) && is_string( $c[0] ) && str_contains( $c[0], 'WeatherStation' ) ), $hook );
		}
	}

	public function test_a_site_without_station_has_only_internal_tasks() {
		update_option( 'live_weather_station_owm_apikey', 'key' );
		$this->assertSame( array(), $this->service_tasks() );
	}

	public function test_tasks_follow_the_type_of_the_stations() {
		$this->add_station( LIVE_WEATHER_STATION_REAL_SID );
		$this->assertSame( array( 'lws_real_station_update' ), $this->service_tasks() );
		$this->add_station( LIVE_WEATHER_STATION_NETATMO_SID );
		$this->assertSame( array( 'lws_netatmo_update', 'lws_real_station_update' ), $this->service_tasks() );
	}

	public function test_openweathermap_reads_every_station_once_a_key_is_set() {
		$this->add_station( LIVE_WEATHER_STATION_REAL_SID );
		update_option( 'live_weather_station_owm_apikey', 'key' );
		$this->assertSame( array( 'lws_owm_current_update', 'lws_owm_pollution_update', 'lws_real_station_update' ), $this->service_tasks() );
	}

	public function test_a_virtual_station_keeps_its_ephemeris_without_key() {
		$this->add_station( LIVE_WEATHER_STATION_LOC_SID );
		$this->assertSame( array( 'lws_owm_current_update' ), $this->service_tasks() );
	}

	public function test_sharing_tasks_follow_the_sharing_settings() {
		$this->add_station( LIVE_WEATHER_STATION_REAL_SID, array( 'wow_sync' => 1, 'pws_sync' => 1, 'owm_sync' => 1 ) );
		$this->assertSame( array( 'lws_real_station_update', 'lws_wow_current_push', 'lws_pws_current_push' ), $this->service_tasks() );
		update_option( 'live_weather_station_owm_apikey', 'key' );
		$this->assertContains( 'lws_owm_current_push', $this->service_tasks() );
	}

	public function test_a_stopped_service_has_no_task() {
		$this->add_station( LIVE_WEATHER_STATION_BSKY_SID );
		$this->assertNotContains( 'lws_bsky_station_update', $this->service_tasks() );
		add_filter( 'live_weather_station_bloomsky_enabled', '__return_true' );
		$this->assertContains( 'lws_bsky_station_update', $this->service_tasks() );
	}

	public function test_no_task_is_removed_when_the_stations_can_not_be_read() {
		global $wpdb;
		$prefix       = $wpdb->prefix;
		$wpdb->prefix = 'missing_';
		$active       = Watchdog::get_active_crons();
		$wpdb->prefix = $prefix;
		$this->assertCount( count( array_merge( Watchdog::$cron_system, Watchdog::$cron_pull, Watchdog::$cron_push, Watchdog::$cron_history ) ), $active );
	}

	public function test_the_watchdog_adds_and_removes_the_tasks() {
		wp_schedule_event( time() + 100, 'hourly', 'lws_piou_station_update' );
		wp_clear_scheduled_hook( 'lws_real_station_update' );
		$this->add_station( LIVE_WEATHER_STATION_REAL_SID );
		Watchdog::cron_run();
		$this->assertFalse( wp_next_scheduled( 'lws_piou_station_update' ) );
		$this->assertNotFalse( wp_next_scheduled( 'lws_real_station_update' ) );
		$this->assertNotFalse( wp_next_scheduled( 'lws_history_build' ) );
	}

	public function test_firing_the_hook_runs_the_task() {
		global $wpdb;
		$this->add_station( LIVE_WEATHER_STATION_REAL_SID );
		$count = 'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'live_weather_station_measurements';
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_measurements' );
		do_action( 'lws_real_station_update' );
		$this->assertGreaterThan( 0, (int) $wpdb->get_var( $count ) );
	}
}
