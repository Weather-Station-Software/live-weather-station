<?php
/**
 * The news box of the dashboard reads the feed of the project only after an administrator agrees.
 */
use WeatherStation\UI\Dashboard\Handling;

class DashboardNewsConsentTest extends WP_UnitTestCase {

	private $requests = 0;

	public function set_up() {
		parent::set_up();
		delete_option( 'live_weather_station_news_consent' );
		delete_option( 'live_weather_station_news_last' );
		$this->requests = 0;
		add_filter(
			'pre_http_request',
			function ( $pre, $args, $url ) {
				if ( false !== strpos( (string) $url, 'weather.station.software' ) ) {
					++$this->requests;
				}
				return new WP_Error( 'blocked', 'No network in tests' );
			},
			10,
			3
		);
	}

	private function render() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$dashboard = new Handling( 'live-weather-station', '4.0.0', 'lws-dashboard' );
		ob_start();
		$dashboard->news_widget();
		return ob_get_clean();
	}

	public function test_nothing_is_requested_before_consent() {
		$html = $this->render();
		$this->assertSame( 0, $this->requests );
		$this->assertStringContainsString( 'name="lws-news-consent" value="allow"', $html );
	}

	public function test_page_does_not_wait_for_the_feed() {
		update_option( 'live_weather_station_news_consent', 1 );
		$html = $this->render();
		$this->assertSame( 0, $this->requests );
		$this->assertStringContainsString( 'class="lws-news-feed"', $html );
		$this->assertStringContainsString( 'name="lws-news-consent" value="withdraw"', $html );
	}

	public function test_feed_is_read_by_the_ajax_call() {
		Handling::news_items( 'https://weather.station.software/feed/' );
		$this->assertGreaterThan( 0, $this->requests );
	}

	public function test_last_news_are_shown_when_the_site_does_not_answer() {
		$last = array( array( 'title' => 'Last news', 'link' => 'https://weather.station.software/a/', 'date' => 1700000000, 'summary' => 'Text' ) );
		update_option( 'live_weather_station_news_last', $last );
		$news = Handling::news_items( 'https://weather.station.software/feed/' );
		$this->assertTrue( $news['stale'] );
		$this->assertSame( $last, $news['items'] );
	}

	public function test_consent_can_be_given_and_withdrawn() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_POST['lws-news-consent'] = 'allow';
		$_POST['_wpnonce']         = wp_create_nonce( 'lws-news-consent' );
		$dashboard                 = new Handling( 'live-weather-station', '4.0.0', 'lws-dashboard' );
		ob_start();
		$dashboard->news_widget();
		ob_end_clean();
		$this->assertTrue( (bool) get_option( 'live_weather_station_news_consent' ) );
		$_POST['lws-news-consent'] = 'withdraw';
		ob_start();
		$dashboard->news_widget();
		ob_end_clean();
		$this->assertFalse( (bool) get_option( 'live_weather_station_news_consent' ) );
		unset( $_POST['lws-news-consent'], $_POST['_wpnonce'] );
	}

	public function test_boxes_are_not_wrapped_in_a_form() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$dashboard = new Handling( 'live-weather-station', '4.0.0', 'lws-dashboard' );
		ob_start();
		$dashboard->get();
		$html = ob_get_clean();
		$this->assertStringNotContainsString( '<form name="lws_dashboard"', $html );
		$this->assertStringContainsString( 'id="dashboard-widgets"', $html );
	}
}
