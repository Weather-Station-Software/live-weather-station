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
}
