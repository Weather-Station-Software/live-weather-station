<?php
use WeatherStation\System\Cache\Cache;

/**
 * When a station stops being public, the page caches are asked to empty themselves.
 */
class PurgePageCachesTest extends WP_UnitTestCase {

	public function test_page_caches_are_asked_to_purge() {
		$before = did_action( 'litespeed_purge_all' );
		$heard  = 0;
		add_action(
			'live_weather_station_purge_page_cache',
			static function () use ( &$heard ) {
				$heard++;
			}
		);
		Cache::purge_page_caches();
		$this->assertSame( $before + 1, did_action( 'litespeed_purge_all' ) );
		$this->assertSame( 1, $heard );
	}
}
