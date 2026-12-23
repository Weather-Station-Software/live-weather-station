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
}
