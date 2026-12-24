<?php
/**
 * The watchdog runs every three minutes for every task: a task already scheduled must not write anything in the options table.
 */

use WeatherStation\System\Schedules\Watchdog;

class WatchdogReschedulingTest extends WP_UnitTestCase {

	public function test_scheduled_task_is_left_alone_by_the_watchdog() {
		wp_clear_scheduled_hook( 'lws_netatmo_update' );
		wp_schedule_event( time() + 100, 'hourly', 'lws_netatmo_update' );
		$writes = 0;
		add_action(
			'add_option_lws_cron_lock_lws_netatmo_update',
			function () use ( &$writes ) {
				$writes++;
			}
		);
		$this->assertTrue( Watchdog::reschedule_cron( 'lws_netatmo_update', 'Watchdog', false, true ) );
		$this->assertSame( 0, $writes );
	}

	public function test_missing_task_is_scheduled_by_the_watchdog() {
		wp_clear_scheduled_hook( 'lws_netatmo_update' );
		$this->assertTrue( Watchdog::reschedule_cron( 'lws_netatmo_update', 'Watchdog', false, true ) );
		$this->assertNotFalse( wp_next_scheduled( 'lws_netatmo_update' ) );
	}

	public function test_generic_lock_is_taken_once() {
		$this->assertTrue( live_weather_station_acquire_lock( 'lws_test_lock', 60 ) );
		$this->assertFalse( live_weather_station_acquire_lock( 'lws_test_lock', 60 ) );
		delete_option( 'lws_test_lock' );
	}
}
