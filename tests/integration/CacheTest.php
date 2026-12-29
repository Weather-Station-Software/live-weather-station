<?php
/**
 * Cache of the plugin: the query cache is really flushed, only for the plugin, and the purge cleans what it lists.
 */

use WeatherStation\System\Cache\Cache;

class CacheTest extends WP_UnitTestCase {

	public function test_flush_query_empties_the_query_cache_only() {
		update_option( 'live_weather_station_query_cache', 1 );
		wp_cache_set( 'foreign', 'kept' );
		Cache::set_query( 'abc', array( 1, 2 ) );
		$this->assertSame( array( 1, 2 ), Cache::get_query( 'abc' ) );
		$this->assertTrue( Cache::flush_query() );
		$this->assertFalse( Cache::get_query( 'abc' ) );
		$this->assertSame( 'kept', wp_cache_get( 'foreign' ) );
	}

	public function test_each_flush_gives_a_new_version_even_at_the_same_instant() {
		update_option( 'live_weather_station_query_cache', 1 );
		for ( $i = 0; $i < 3000; $i++ ) {
			Cache::set_query( 'abc', $i );
			Cache::flush_query();
			if ( Cache::get_query( 'abc' ) !== false ) {
				$this->fail( 'The flush number ' . $i . ' left the old data readable.' );
			}
		}
		$this->assertFalse( Cache::get_query( 'abc' ) );
	}

	public function test_flush_query_does_nothing_when_the_query_cache_is_off() {
		update_option( 'live_weather_station_query_cache', 0 );
		$this->assertFalse( Cache::flush_query() );
	}

	public function test_reset_removes_orphan_timeouts() {
		update_option( '_transient_timeout_lws_orphan', time() + 1000 );
		Cache::reset();
		$this->assertFalse( get_option( '_transient_timeout_lws_orphan' ) );
	}
}
