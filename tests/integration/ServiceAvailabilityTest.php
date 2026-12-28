<?php
/**
 * The availability of the remote services (#1): every request to a known weather service is counted by service and by
 * hour, failures are sorted by origin (remote service or site configuration), old rows are purged, and the tab of the
 * Analytics screen shows it to an administrator only. No request leaves the test: the answers are built by hand.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\System\Availability\Availability;

class ServiceAvailabilityTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_availability' );
	}

	private function answer( $code, $message = '' ) {
		return array( 'headers' => array(), 'body' => '', 'response' => array( 'code' => $code, 'message' => $message ), 'cookies' => array(), 'filename' => null );
	}

	private function call( $response, $url ) {
		Availability::record( $response, 'response', 'WP_Http_Curl', array(), $url );
	}

	public function test_the_hook_is_registered_and_unknown_hosts_are_ignored() {
		// The loader of the plugin is not run by the test bootstrap: the registration is read from its source.
		$this->assertStringContainsString( "add_action('http_api_debug', '\\WeatherStation\\System\\Availability\\Availability', 'record', 10, 5)", file_get_contents( LIVE_WEATHER_STATION_INCLUDES_DIR . 'classes/SystemPluginCore.php' ) );
		$this->call( $this->answer( 200, 'OK' ), 'https://example.org/api' );
		Availability::flush();
		$this->assertSame( array(), Availability::get_summary() );
	}

	public function test_successes_and_failures_are_aggregated_by_service() {
		$u = 'https://api.weatherlink.com/v2/current/1?api-key=SECRET&t=12';
		$this->call( $this->answer( 200, 'OK' ), $u );
		$this->call( $this->answer( 200, 'OK' ), $u );
		$this->call( $this->answer( 503, 'Service Unavailable' ), $u );
		$this->call( $this->answer( 401, 'Unauthorized' ), $u );
		$this->call( $this->answer( 200, 'OK' ), 'https://swd.weatherflow.com/swd/rest/observations/station/1' );
		Availability::flush();
		$s = Availability::get_summary();
		$this->assertSame( array( 'WeatherFlow', 'WeatherLink' ), array_keys( $s ) );
		$this->assertSame( 4, $s['WeatherLink']['24h']['calls'] );
		$this->assertSame( 2, $s['WeatherLink']['24h']['failures'] );
		$this->assertSame( 1, $s['WeatherLink']['24h'][ Availability::KIND_REMOTE ] );
		$this->assertSame( 1, $s['WeatherLink']['24h'][ Availability::KIND_CONFIG ] );
		$this->assertSame( 50, Availability::get_success_rate( $s['WeatherLink']['24h'] ) );
		$this->assertSame( 100, Availability::get_success_rate( $s['WeatherFlow']['24h'] ) );
		$this->assertNotNull( $s['WeatherLink']['last_success'] );
		$this->assertSame( '401', $s['WeatherLink']['last_error']['code'] );
		$this->assertSame( 'Unauthorized', $s['WeatherLink']['last_error']['message'] );
		$this->assertNull( $s['WeatherFlow']['last_error'] );
		$this->assertSame( '', $s['WeatherFlow']['origin'] );
	}

	public function test_kinds_of_failure() {
		$timeout = new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out after 10001 milliseconds with 0 bytes received' );
		$dns     = new WP_Error( 'http_request_failed', 'cURL error 6: Could not resolve host: api.netatmo.com' );
		$blocked = new WP_Error( 'http_request_blocked', 'User has blocked requests through HTTP.' );
		$cases   = array(
			array( $timeout, 'timeout', Availability::KIND_REMOTE ),
			array( $dns, 'dns', Availability::KIND_REMOTE ),
			array( $blocked, 'blocked', Availability::KIND_CONFIG ),
			array( $this->answer( 500 ), '500', Availability::KIND_REMOTE ),
			array( $this->answer( 403 ), '403', Availability::KIND_CONFIG ),
			array( $this->answer( 429 ), '429', Availability::KIND_CONFIG ),
			array( $this->answer( 404 ), '404', Availability::KIND_OTHER ),
		);
		foreach ( $cases as $case ) {
			$r = Availability::classify( $case[0] );
			$this->assertFalse( $r[0] );
			$this->assertSame( $case[1], $r[1] );
			$this->assertSame( $case[2], $r[2] );
		}
		$this->assertTrue( Availability::classify( $this->answer( 301 ) )[0] );
	}

	public function test_the_message_holds_no_address_and_no_key() {
		$e = new WP_Error( 'http_request_failed', 'cURL error 7: Failed to connect to https://api.netatmo.com/api?access_token=SECRET <b>x</b>' );
		$this->call( $e, 'https://api.netatmo.com/api/getstationsdata?access_token=SECRET' );
		Availability::flush();
		global $wpdb;
		$row = $wpdb->get_row( 'SELECT * FROM ' . $wpdb->prefix . 'live_weather_station_availability', ARRAY_A );
		$this->assertStringNotContainsString( 'SECRET', implode( ' ', $row ) );
		$this->assertStringNotContainsString( 'http', $row['last_error_message'] );
		$this->assertStringNotContainsString( '<b>', $row['last_error_message'] );
	}

	public function test_origin_follows_the_main_kind_of_failure() {
		$u = 'https://api.openweathermap.org/data/2.5/weather';
		$this->call( $this->answer( 502 ), $u );
		$this->call( $this->answer( 504 ), $u );
		$this->call( $this->answer( 401 ), $u );
		$u2 = 'https://api.ambientweather.net/v1/devices';
		$this->call( $this->answer( 401 ), $u2 );
		Availability::flush();
		$s = Availability::get_summary();
		$this->assertSame( Availability::KIND_REMOTE, $s['OpenWeatherMap']['origin'] );
		$this->assertSame( Availability::KIND_CONFIG, $s['Ambient']['origin'] );
	}

	public function test_two_flushes_add_up_and_keep_the_latest_error() {
		$u = 'https://api.pioupiou.fr/v1/live/1';
		$this->call( $this->answer( 500 ), $u );
		Availability::flush();
		$this->call( $this->answer( 200 ), $u );
		$this->call( $this->answer( 429, 'Too Many Requests' ), $u );
		Availability::flush();
		$s = Availability::get_summary();
		$this->assertSame( 3, $s['Pioupiou']['24h']['calls'] );
		$this->assertSame( 2, $s['Pioupiou']['24h']['failures'] );
		$this->assertSame( '429', $s['Pioupiou']['last_error']['code'] );
		$this->assertNotNull( $s['Pioupiou']['last_success'] );
	}

	public function test_the_shutdown_store_writes_the_counters() {
		// Performance::store() runs on every shutdown: it must reach the availability class (a missing import was fatal).
		update_option( 'active_plugins', array( 'live-weather-station/live-weather-station.php' ) );
		$this->call( $this->answer( 200 ), 'https://api.pioupiou.fr/v1/live/1' );
		\WeatherStation\System\Analytics\Performance::store();
		$s = Availability::get_summary();
		$this->assertSame( 1, $s['Pioupiou']['24h']['calls'] );
	}

	public function test_the_two_periods_and_the_purge() {
		global $wpdb;
		$t = $wpdb->prefix . 'live_weather_station_availability';
		$wpdb->insert( $t, array( 'timestamp' => gmdate( 'Y-m-d H:00:00', strtotime( '-3 days' ) ), 'service' => 'Netatmo', 'calls' => 10, 'failures' => 4, 'failures_remote' => 4 ) );
		$wpdb->insert( $t, array( 'timestamp' => gmdate( 'Y-m-d H:00:00', strtotime( '-2 hours' ) ), 'service' => 'Netatmo', 'calls' => 5, 'failures' => 1, 'failures_config' => 1 ) );
		$wpdb->insert( $t, array( 'timestamp' => gmdate( 'Y-m-d H:00:00', strtotime( '-10 days' ) ), 'service' => 'Netatmo', 'calls' => 99, 'failures' => 99 ) );
		$s = Availability::get_summary();
		$this->assertSame( 5, $s['Netatmo']['24h']['calls'] );
		$this->assertSame( 15, $s['Netatmo']['7d']['calls'] );
		Availability::rotate();
		$this->assertSame( 2, (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $t ) );
	}

	public function test_the_tab_is_shown_to_an_administrator() {
		$this->call( $this->answer( 503, 'Service Unavailable' ), 'https://api.weatherlink.com/v2/current/1' );
		Availability::flush();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		ob_start();
		include LIVE_WEATHER_STATION_ADMIN_DIR . 'partials/AnalyticsAvailability.php';
		$html = ob_get_clean();
		$this->assertStringContainsString( 'WeatherLink', $html );
		$this->assertStringContainsString( 'Service Unavailable', $html );
		$this->assertStringContainsString( 'remote service or the network', $html );
	}

	public function test_the_tab_is_refused_without_the_capability() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->expectException( 'WPDieException' );
		ob_start();
		try {
			include LIVE_WEATHER_STATION_ADMIN_DIR . 'partials/AnalyticsAvailability.php';
		} finally {
			ob_end_clean();
		}
	}
}
