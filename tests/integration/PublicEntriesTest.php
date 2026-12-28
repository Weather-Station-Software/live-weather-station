<?php
/**
 * Public entries (the list of the open AJAX actions is in PublicEntryPointsTest): the feeds of a 3.x site get a request limit,
 * the query string is not logged, and a page where an administrator sees a private station is not cached.
 */
use WeatherStation\System\HTTP\Client as HTTP;
use WeatherStation\System\Plugin\Updater;

class PublicEntriesTest extends WP_UnitTestCase {

	public function test_feeds_of_a_3x_site_get_a_limit() {
		$method = new ReflectionMethod( Updater::class, 'migrate_options' );
		update_option( 'live_weather_station_rate_limit_feed', 0 );
		$method->invoke( null, '3.8.14' );
		$this->assertSame( 60, (int) get_option( 'live_weather_station_rate_limit_feed' ) );
		update_option( 'live_weather_station_rate_limit_feed', 0 );
		$method->invoke( null, '4.0.0-beta.1' );
		$this->assertSame( 0, (int) get_option( 'live_weather_station_rate_limit_feed' ) );
	}

	public function test_query_string_is_not_logged() {
		$_SERVER['REQUEST_URI'] = '/get-weather/70:ee:50:00:00:01/json?key=secret';
		$text = HTTP::get_request_detail_as_text();
		$this->assertStringNotContainsString( 'secret', $text );
		$this->assertStringContainsString( '/json?[hidden]', $text );
	}

	public function test_private_station_seen_by_an_admin_is_not_cached() {
		WeatherStation\System\Plugin\Activator::activate( false );
		global $wpdb;
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_stations', array( 'station_id' => 'zz:00:00:00:00:01', 'station_name' => 'Private', 'public_access' => 0 ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertTrue( live_weather_station_visitor_may_see( array( 'device_id' => 'zz:00:00:00:00:01' ) ) );
		$this->assertTrue( defined( 'DONOTCACHEPAGE' ) );
		wp_set_current_user( 0 );
		$this->assertFalse( live_weather_station_visitor_may_see( array( 'device_id' => 'zz:00:00:00:00:01' ) ) );
	}
}
