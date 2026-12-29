<?php
/**
 * Netatmo gives a new refresh token at each renewal, and the old one stops working (#194). When the access token
 * has expired, the plugin renews it, then asks for the data again: if that second call fails, the new tokens must
 * still be saved, or the next collection replays the old refresh token and the site is disconnected. The answers are
 * written by hand, in the format Netatmo documents.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\SDK\Netatmo\Plugin\Collector as NetatmoCollector;

class NetatmoTokenRotationTest extends WP_UnitTestCase {

	/** @var array The answers, given in order to the requests. */
	private $answers = array();

	/** @var array The requests sent, URL and arguments. */
	private $requests = array();

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		update_option( 'live_weather_station_quota_mode', 0 );
		update_option( 'live_weather_station_netatmo_refresh_token', 'refresh-old' );
		update_option( 'live_weather_station_netatmo_access_token', 'access-old' );
		delete_transient( 'live_weather_station_netatmo_backoff' );
		add_filter( 'pre_http_request', array( $this, 'answer' ), 5, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'answer' ), 5 );
		delete_transient( 'live_weather_station_netatmo_backoff' );
		parent::tear_down();
	}

	public function answer( $pre, $args, $url ) {
		$this->requests[] = array( $url, $args );
		$answer = array_shift( $this->answers );
		$this->assertNotNull( $answer, 'Unexpected request to ' . $url );
		if ( isset( $answer[2] ) ) {
			$this->renewed_elsewhere( 'cache cleared' === $answer[2] );
		}
		return array(
			'headers'  => array(),
			'body'     => wp_json_encode( $answer[1] ),
			'response' => array( 'code' => $answer[0], 'message' => get_status_header_desc( $answer[0] ) ),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	private function renewal_then( $code, $body ) {
		$this->answers = array(
			array( 403, array( 'error' => array( 'code' => 3, 'message' => 'Access token expired' ) ) ),
			array( 200, array( 'access_token' => 'access-new', 'refresh_token' => 'refresh-new', 'expires_in' => 10800 ) ),
			array( $code, $body ),
		);
	}

	public function test_new_tokens_are_kept_when_the_data_call_fails_after_the_renewal() {
		$this->renewal_then( 500, array( 'error' => array( 'code' => 500, 'message' => 'Internal error' ) ) );
		$collector = new NetatmoCollector();
		$collector->get_measurements( false );
		$this->assertCount( 3, $this->requests );
		$this->assertSame( 'refresh_token', $this->requests[1][1]['body']['grant_type'] );
		$this->assertSame( 'refresh-new', get_option( 'live_weather_station_netatmo_refresh_token' ) );
		$this->assertSame( 'access-new', get_option( 'live_weather_station_netatmo_access_token' ) );
	}

	public function test_new_tokens_are_kept_when_the_rate_limit_follows_the_renewal() {
		$this->renewal_then( 429, array( 'error' => array( 'code' => 26, 'message' => 'User usage reached' ) ) );
		$collector = new NetatmoCollector();
		$collector->get_measurements( false );
		$this->assertSame( 'refresh-new', get_option( 'live_weather_station_netatmo_refresh_token' ) );
		$this->assertGreaterThan( time(), (int) get_transient( 'live_weather_station_netatmo_backoff' ) );
	}

	public function test_tokens_are_unchanged_when_nothing_was_renewed() {
		$this->answers = array( array( 500, array( 'error' => array( 'code' => 500, 'message' => 'Internal error' ) ) ) );
		$collector = new NetatmoCollector();
		$collector->get_measurements( false );
		$this->assertSame( 'refresh-old', get_option( 'live_weather_station_netatmo_refresh_token' ) );
		$this->assertSame( 'access-old', get_option( 'live_weather_station_netatmo_access_token' ) );
	}

	/**
	 * Another process saves new tokens: this one still has the old ones in its cache, unless it was cleared meanwhile.
	 *
	 * @param bool $clear_cache Clear the options cache of this process.
	 */
	private function renewed_elsewhere( $clear_cache ) {
		global $wpdb;
		foreach ( array( 'refresh_token' => 'refresh-else', 'access_token' => 'access-else' ) as $name => $value ) {
			$wpdb->update( $wpdb->options, array( 'option_value' => $value ), array( 'option_name' => 'live_weather_station_netatmo_' . $name ) );
			if ( $clear_cache ) {
				wp_cache_delete( 'alloptions', 'options' );
				wp_cache_delete( 'live_weather_station_netatmo_' . $name, 'options' );
			}
		}
	}

	private function stored( $name ) {
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'live_weather_station_netatmo_' . $name, 'options' );
		return get_option( 'live_weather_station_netatmo_' . $name );
	}

	private function warnings() {
		global $wpdb;
		return $wpdb->get_col( "SELECT message FROM {$wpdb->prefix}live_weather_station_log WHERE level IN ('warning','error','critical','alert','emergency')" );
	}

	public function test_a_successful_call_does_not_put_back_outdated_tokens() {
		$this->answers = array( array( 200, array( 'body' => array( 'devices' => array() ) ), 'cache cleared' ) );
		$collector     = new NetatmoCollector();
		$collector->get_measurements( false );
		$this->assertCount( 1, $this->requests );
		$this->assertSame( 'refresh-else', $this->stored( 'refresh_token' ) );
		$this->assertSame( 'access-else', $this->stored( 'access_token' ) );
	}

	public function test_tokens_renewed_by_another_process_are_used_without_a_second_renewal() {
		$this->answers = array(
			array( 403, array( 'error' => array( 'code' => 3, 'message' => 'Access token expired' ) ), true ),
			array( 200, array( 'body' => array( 'devices' => array() ) ) ),
		);
		$collector = new NetatmoCollector();
		$collector->get_measurements( false );
		$this->assertCount( 2, $this->requests );
		$this->assertSame( 'Bearer access-else', $this->requests[1][1]['headers']['Authorization'] );
		$this->assertSame( 'refresh-else', $this->stored( 'refresh_token' ) );
	}

	public function test_no_renewal_while_another_process_holds_the_lock() {
		$this->answers = array( array( 403, array( 'error' => array( 'code' => 3, 'message' => 'Access token expired' ) ) ) );
		add_option( 'lws_test_renew_lock', time() + 60, '', 'no' );
		$client = new WeatherStation\SDK\Netatmo\Clients\NAWSApiClient( array(
			'client_id' => 'id', 'client_secret' => 'secret', 'access_token' => 'access-old', 'refresh_token' => 'refresh-old',
			'renew_lock' => 'lws_test_renew_lock', 'renew_lock_tries' => 2,
		) );
		try {
			$client->getData();
			$this->fail( 'The expired token must be reported.' );
		} catch ( WeatherStation\SDK\Netatmo\Exceptions\NAApiErrorType $ex ) {
			$this->assertSame( 3, $ex->getCode() );
		}
		$this->assertCount( 1, $this->requests );
		$this->assertNotFalse( get_option( 'lws_test_renew_lock' ) );
	}

	public function test_a_normal_renewal_is_not_a_warning_and_releases_the_lock() {
		update_option( 'live_weather_station_logger_level', 7 );
		$this->renewal_then( 200, array( 'body' => array( 'devices' => array() ) ) );
		$collector = new NetatmoCollector();
		$collector->get_measurements( false );
		$this->assertCount( 3, $this->requests );
		$this->assertSame( array(), $this->warnings() );
		$this->assertSame( 'refresh-new', $this->stored( 'refresh_token' ) );
		$this->assertFalse( get_option( 'live_weather_station_netatmo_renew_lock' ) );
	}

	public function test_a_refused_renewal_is_a_warning_and_releases_the_lock() {
		update_option( 'live_weather_station_logger_level', 7 );
		$this->answers = array(
			array( 403, array( 'error' => array( 'code' => 3, 'message' => 'Access token expired' ) ) ),
			array( 400, array( 'error' => 'invalid_grant' ) ),
		);
		$collector = new NetatmoCollector();
		$collector->get_measurements( false );
		$this->assertCount( 2, $this->requests );
		$this->assertNotEmpty( $this->warnings() );
		$this->assertSame( 'refresh-old', $this->stored( 'refresh_token' ) );
		$this->assertFalse( get_option( 'live_weather_station_netatmo_renew_lock' ) );
	}

	public function test_a_rate_limit_on_the_renewal_pauses_the_collection() {
		$this->answers = array(
			array( 403, array( 'error' => array( 'code' => 3, 'message' => 'Access token expired' ) ) ),
			array( 429, array( 'error' => array( 'code' => 26, 'message' => 'User usage reached' ) ) ),
		);
		$collector = new NetatmoCollector();
		$collector->get_measurements( false );
		$this->assertGreaterThan( time(), (int) get_transient( 'live_weather_station_netatmo_backoff' ) );
	}

	public function test_the_station_requests_have_named_parameters() {
		$this->answers = array_fill( 0, 3, array( 200, array( 'body' => array() ) ) );
		$client        = new WeatherStation\SDK\Netatmo\Clients\NAWSApiClient( array( 'access_token' => 'access-old' ) );
		$client->getData();
		$client->getData( '70:ee:50:00:00:01' );
		$client->getHCData();
		$queries = array();
		foreach ( $this->requests as $request ) {
			parse_str( (string) wp_parse_url( $request[0], PHP_URL_QUERY ), $query );
			$queries[] = $query;
		}
		$this->assertSame( array( 'get_favorites' => 'false' ), $queries[0] );
		$this->assertSame( array( 'get_favorites' => 'false', 'device_id' => '70:ee:50:00:00:01' ), $queries[1] );
		$this->assertSame( array(), $queries[2] );
	}
}
