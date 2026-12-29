<?php
/**
 * What the visitors may read of the hidden modules and of the unknown stations, how the connectors read an address and
 * follow a redirection, what an export keeps of a station address, and the limits of the imported settings, of the
 * public cache and of the log of the feeds.
 */
use WeatherStation\SDK\Generic\Fetcher\FileGetContentsFetcher;
use WeatherStation\SDK\Pioupiou\Fetcher\WPFetcher as PiouFetcher;
use WeatherStation\System\Cache\Cache;
use WeatherStation\Engine\Page\Standalone\Framework;

class LwsVisibilityTestDb {
	use \WeatherStation\DB\Query;
}

class LwsVisibilityTestOptions {
	use \WeatherStation\System\Options\Handling;
}

class VisibilityAndRequestsTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		WeatherStation\System\Plugin\Activator::activate( false );
	}

	public function tear_down() {
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	public function test_unknown_station_is_not_public() {
		$this->assertFalse( live_weather_station_visitor_may_see( array( 'device_id' => 'zz:00:00:00:00:99' ) ) );
	}

	public function test_rows_of_hidden_modules_are_removed_for_a_visitor_only() {
		global $wpdb;
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_stations', array( 'station_id' => 'zz:00:00:00:00:02', 'station_name' => 'Public', 'public_access' => 1 ) );
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_module_detail', array( 'device_id' => 'zz:00:00:00:00:02', 'module_id' => 'zz:00:00:00:00:21', 'module_type' => 'NAModule4', 'module_name' => 'Indoor', 'hidden' => 1 ) );
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_module_detail', array( 'device_id' => 'zz:00:00:00:00:02', 'module_id' => 'zz:00:00:00:00:22', 'module_type' => 'NAModule1', 'module_name' => 'Outdoor', 'hidden' => 0 ) );
		$rows = array(
			array( 'module_id' => 'zz:00:00:00:00:21', 'measure_value' => 21 ),
			array( 'module_id' => 'zz:00:00:00:00:22', 'measure_value' => 5 ),
		);
		$visible = live_weather_station_filter_hidden_modules( $rows );
		$this->assertCount( 1, $visible );
		$this->assertSame( 'zz:00:00:00:00:22', reset( $visible )['module_id'] );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertCount( 2, live_weather_station_filter_hidden_modules( $rows ) );
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'ambiguous_urls' )]
	public function test_ambiguous_authority_is_refused( $url ) {
		$this->expectException( Exception::class );
		FileGetContentsFetcher::validate( $url );
	}

	public static function ambiguous_urls() {
		return array(
			'fragment before user' => array( 'http://169.254.169.254#@example.org/' ),
			'query before user'    => array( 'http://169.254.169.254?@example.org/' ),
			'backslash'            => array( 'http://169.254.169.254\\@example.org/' ),
			'ftp fragment'         => array( 'ftp://169.254.169.254#@example.org/file.txt' ),
		);
	}

	public function test_host_is_read_after_the_last_user_part() {
		$this->assertSame( '192.168.1.20', FileGetContentsFetcher::host_of( 'http://user:p@ss@192.168.1.20:8080/realtime.txt' ) );
		$this->assertSame( '::1', FileGetContentsFetcher::host_of( 'http://[::1]/realtime.txt' ) );
	}

	public function test_credentials_are_not_sent_again_in_clear_text() {
		$headers = array();
		$filter  = function ( $pre, $args, $url ) use ( &$headers ) {
			$headers[] = isset( $args['headers']['Authorization'] );
			if ( 1 === count( $headers ) ) {
				return array( 'headers' => array( 'location' => 'http://192.168.1.20/realtime.txt' ), 'body' => '', 'response' => array( 'code' => 301, 'message' => 'Moved' ), 'cookies' => array(), 'filename' => null );
			}
			return array( 'headers' => array(), 'body' => 'ok', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
		};
		add_filter( 'pre_http_request', $filter, 10, 3 );
		FileGetContentsFetcher::http_get( 'https://192.168.1.20/realtime.txt', array( 'headers' => array( 'Authorization' => 'Basic dTpw' ) ) );
		remove_filter( 'pre_http_request', $filter, 10 );
		$this->assertSame( array( true, false ), $headers );
	}

	public function test_fixed_api_host_does_not_reach_a_local_address() {
		$safe   = null;
		$filter = function ( $pre, $args ) use ( &$safe ) {
			$safe = ! empty( $args['reject_unsafe_urls'] );
			return $pre;
		};
		// The fetcher is loaded with its client.
		$this->assertTrue( class_exists( 'WeatherStation\\SDK\\Pioupiou\\PIOUApiClient' ) );
		add_filter( 'pre_http_request', $filter, 10, 2 );
		$fetcher = new PiouFetcher();
		$this->assertSame( '', $fetcher->fetch( 'http://127.0.0.1/v1/live/1' ) );
		remove_filter( 'pre_http_request', $filter, 10 );
		$this->assertTrue( $safe );
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'service_ids' )]
	public function test_export_strips_every_form_of_credentials( $stored, $exported ) {
		$this->assertSame( $exported, LwsVisibilityTestDb::strip_service_credentials( $stored ) );
	}

	public static function service_ids() {
		return array(
			'ftp without scheme'      => array( 'user:secret@ftp.example.org/dir/realtime.txt', 'ftp.example.org/dir/realtime.txt' ),
			'password with @'         => array( 'user:se@cret@ftp.example.org/realtime.txt', 'ftp.example.org/realtime.txt' ),
			'with scheme'             => array( 'ftp://user:secret@ftp.example.org/realtime.txt', 'ftp://ftp.example.org/realtime.txt' ),
			'key in the query string' => array( 'http://example.org/realtime.txt?key=secret#top', 'http://example.org/realtime.txt' ),
			'local path'              => array( '/var/www/site/wp-content/uploads/a@b/realtime.txt', '/var/www/site/wp-content/uploads/a@b/realtime.txt' ),
			'host only'               => array( 'example.org/realtime.txt', 'example.org/realtime.txt' ),
		);
	}

	public function test_imported_integers_get_the_range_of_the_settings_screen() {
		update_option( 'live_weather_station_rate_limit_public', 120 );
		update_option( 'live_weather_station_logger_rotate', 10000 );
		LwsVisibilityTestOptions::set_all_options( array(
			'live_weather_station_rate_limit_public' => '999999999999',
			'live_weather_station_logger_rotate'     => '5',
		) );
		$this->assertSame( 120, (int) get_option( 'live_weather_station_rate_limit_public' ) );
		$this->assertSame( 10000, (int) get_option( 'live_weather_station_logger_rotate' ) );
		LwsVisibilityTestOptions::set_all_options( array( 'live_weather_station_rate_limit_public' => '300' ) );
		$this->assertSame( 300, (int) get_option( 'live_weather_station_rate_limit_public' ) );
	}

	public function test_public_cache_writes_are_counted_across_requests() {
		$allowed = new ReflectionMethod( Cache::class, 'public_write_allowed' );
		$bucket  = 'lws_test_budget_' . wp_rand();
		$results = array();
		for ( $request = 0; $request < 4; $request++ ) {
			$results[] = $allowed->invoke( null, 'item', $bucket, 3 );
			Cache::flush_write_budgets();
		}
		$this->assertSame( array( true, true, true, false ), $results );
	}

	public function test_request_errors_of_the_feeds_are_logged_twenty_times_an_hour() {
		delete_transient( 'lws_standalone_log_rate_e' );
		$may_log = new ReflectionMethod( Framework::class, 'may_log_request_error' );
		$allowed = 0;
		for ( $i = 0; $i < 30; $i++ ) {
			$allowed += $may_log->invoke( null ) ? 1 : 0;
		}
		$this->assertSame( 20, $allowed );
	}

	public function test_site_health_names_the_services_with_shared_keys() {
		update_option( 'live_weather_station_netatmo_connected', 1 );
		update_option( 'live_weather_station_netatmo_own_keys', 0 );
		update_option( 'live_weather_station_ambient_connected', 1 );
		update_option( 'live_weather_station_ambient_application_key', 'own' );
		$this->assertSame( array( 'Netatmo' ), WeatherStation\System\Plugin\SiteHealth::services_with_shared_keys() );
		$this->assertSame( 'recommended', WeatherStation\System\Plugin\SiteHealth::test_shared_keys()['status'] );
		update_option( 'live_weather_station_netatmo_own_keys', 1 );
		$this->assertSame( 'good', WeatherStation\System\Plugin\SiteHealth::test_shared_keys()['status'] );
	}

	public function test_indoor_widget_is_checked_through_its_module() {
		global $wpdb;
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_stations', array( 'station_id' => 'zz:00:00:00:00:03', 'station_name' => 'Private', 'public_access' => 0 ) );
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_module_detail', array( 'device_id' => 'zz:00:00:00:00:03', 'module_id' => 'zz:00:00:00:00:31', 'module_type' => 'NAModule4', 'module_name' => 'Indoor', 'hidden' => 0 ) );
		$attributes = new ReflectionMethod( 'WeatherStation\\UI\\Widget\\Base', 'visibility_attributes' );
		$this->assertFalse( live_weather_station_visitor_may_see( $attributes->invoke( null, array( 'module' => 'zz:00:00:00:00:31' ) ) ) );
		$this->assertFalse( live_weather_station_visitor_may_see( $attributes->invoke( null, array() ) ) );
	}

	public function test_module_not_yet_listed_follows_its_station() {
		global $wpdb;
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_stations', array( 'station_id' => 'zz:00:00:00:00:04', 'station_name' => 'Private', 'public_access' => 0 ) );
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_measurements', array( 'device_id' => 'zz:00:00:00:00:04', 'module_id' => 'zz:00:00:00:00:41', 'module_type' => 'NAModule1', 'measure_type' => 'temperature', 'measure_value' => '5' ) );
		$this->assertFalse( live_weather_station_visitor_may_see( array( 'module_id' => 'zz:00:00:00:00:41' ) ) );
	}

	public function test_imported_keys_get_the_names_of_the_columns() {
		$rows = LwsVisibilityTestDb::canonical_table_rows( LwsVisibilityTestDb::live_weather_station_stations_table(), array( array( 'STATION_TYPE' => 4, 'Connection_Type' => 1 ) ) );
		$this->assertSame( array( array( 'station_type' => 4, 'connection_type' => 1 ) ), $rows );
		$this->assertFalse( LwsVisibilityTestDb::canonical_table_rows( LwsVisibilityTestDb::live_weather_station_stations_table(), array( array( 'station_type' => 4, 'STATION_TYPE' => 1 ) ) ) );
	}

	public function test_a_background_job_does_not_bring_back_a_deleted_station() {
		global $wpdb;
		$table = $wpdb->prefix . 'live_weather_station_stations';
		$wpdb->insert( $table, array( 'station_id' => 'zz:00:00:00:00:05', 'station_name' => 'Kept', 'public_access' => 0 ) );
		$writer = new class() {
			use \WeatherStation\DB\Storage;
			public function write( $id, $fields ) {
				return $this->update_station_fields( $id, $fields );
			}
		};
		$this->assertTrue( $writer->write( 'zz:00:00:00:00:05', array( 'oldest_data' => '2026-01-01' ) ) );
		$this->assertSame( '0', $wpdb->get_var( "SELECT public_access FROM $table WHERE station_id='zz:00:00:00:00:05'" ) );
		$this->assertFalse( $writer->write( 'zz:00:00:00:00:06', array( 'oldest_data' => '2026-01-01' ) ) );
		$this->assertNull( $wpdb->get_var( "SELECT station_id FROM $table WHERE station_id='zz:00:00:00:00:06'" ) );
	}

	public function test_stations_of_a_3x_configuration_stay_public() {
		global $wpdb;
		$table = $wpdb->prefix . 'live_weather_station_stations';
		$wpdb->query( "DELETE FROM $table" );
		$wpdb->insert( $table, array( 'station_id' => 'zz:00:00:00:00:07', 'station_name' => 'Private here', 'public_access' => 0 ) );
		$rows = array(
			array( 'station_id' => 'zz:00:00:00:00:07', 'station_name' => 'Private here' ),
			array( 'station_id' => 'zz:00:00:00:00:08', 'station_name' => 'From 3.x' ),
			array( 'station_id' => 'zz:00:00:00:00:09', 'station_name' => 'From 4.x', 'public_access' => 0 ),
		);
		$this->assertTrue( LwsVisibilityTestDb::set_stations_table( $rows ) );
		$this->assertSame( array( '0', '1', '0' ), $wpdb->get_col( "SELECT public_access FROM $table ORDER BY station_id" ) );
	}

	public function test_new_counters_of_the_request_limiter_are_capped() {
		delete_transient( 'lws_rl_counters' );
		$cap = function () {
			return 3;
		};
		add_filter( 'live_weather_station_public_rate_counters', $cap );
		$allowed = 0;
		for ( $i = 0; $i < 5; $i++ ) {
			$allowed += live_weather_station_rate_limit_new_counter_allowed() ? 1 : 0;
		}
		remove_filter( 'live_weather_station_public_rate_counters', $cap );
		$this->assertSame( 3, $allowed );
	}

	public function test_clients_past_the_cap_share_a_counter() {
		$count = 0;
		for ( $i = 0; $i < 8; $i++ ) {
			$count = live_weather_station_shared_rate_count( '192.0.2.7', 'test', DAY_IN_SECONDS, 1 );
		}
		$this->assertSame( 7, $count );
		$this->assertSame( 0, live_weather_station_shared_rate_count( '192.0.2.7', 'other', DAY_IN_SECONDS, 1 ) );
	}

	public function test_a_new_client_is_still_limited_past_the_cap() {
		wp_set_current_user( 0 );
		$one = function () {
			return 1;
		};
		$day = function () {
			return DAY_IN_SECONDS;
		};
		add_filter( 'live_weather_station_public_rate_counters', $one );
		add_filter( 'live_weather_station_public_rate_window', $day );
		add_filter( 'live_weather_station_public_rate_limit', $one );
		set_transient( 'lws_rl_counters', array( 's' => time(), 'c' => 1 ), HOUR_IN_SECONDS );
		$waits = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$waits[] = live_weather_station_public_rate_exceeded( 'cap' );
		}
		remove_filter( 'live_weather_station_public_rate_counters', $one );
		remove_filter( 'live_weather_station_public_rate_window', $day );
		remove_filter( 'live_weather_station_public_rate_limit', $one );
		$this->assertSame( 0, $waits[0] );
		$this->assertSame( DAY_IN_SECONDS, $waits[3] );
	}
}
