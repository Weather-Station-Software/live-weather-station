<?php
/**
 * The REST routes of the live displays and widgets: same answers, rate limit and visibility as the AJAX actions they replace.
 */
class LiveRestTest extends WP_UnitTestCase {

	const BASE = '/live-weather-station/v1/live/';

	public function set_up() {
		parent::set_up();
		WeatherStation\System\Plugin\Activator::activate( false );
		global $wpdb, $wp_rest_server;
		$wp_rest_server = null;
		foreach ( array( 'zz:00:00:00:27:01' => 1, 'zz:00:00:00:27:02' => 0 ) as $station => $public ) {
			$wpdb->insert( $wpdb->prefix . 'live_weather_station_stations', array( 'station_id' => $station, 'station_name' => 'Test', 'public_access' => $public ) );
		}
		$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
	}

	public function tear_down() {
		global $wp_rest_server;
		$wp_rest_server = null;
		while ( is_locale_switched() ) {
			restore_previous_locale();
		}
		parent::tear_down();
	}

	private function get( $route, $params = array() ) {
		$request = new WP_REST_Request( 'GET', self::BASE . $route );
		$request->set_query_params( $params );
		return rest_get_server()->dispatch( $request );
	}

	public function test_only_expected_routes_are_public_and_read_only() {
		$routes = array();
		foreach ( rest_get_server()->get_routes( 'live-weather-station/v1' ) as $route => $handlers ) {
			if ( str_starts_with( $route, self::BASE ) ) {
				$routes[] = substr( $route, strlen( self::BASE ) );
				$this->assertSame( array( 'GET' => true ), $handlers[0]['methods'] );
			}
		}
		sort( $routes );
		$this->assertSame(
			array( 'graph', 'justgage', 'lcd', 'ltgraph', 'radial', 'shortcode', 'steelmeter', 'widget/ephemeris', 'widget/fire', 'widget/indoor', 'widget/outdoor', 'widget/psychrometry', 'widget/solar', 'widget/thunderstorm' ),
			$routes
		);
	}

	public static function displays() {
		return array(
			'lcd'        => array( 'lcd', array() ),
			'justgage'   => array( 'justgage', array() ),
			'steelmeter' => array( 'steelmeter', array() ),
			'graph'      => array( 'graph', array( 'mode' => 'daily', 'type' => 'line', 'measurement_1' => 'temperature' ) ),
			'ltgraph'    => array( 'ltgraph', array( 'mode' => 'climat', 'type' => 'lines', 'measurement' => 'temperature' ) ),
			'radial'     => array( 'radial', array( 'mode' => 'yearly', 'type' => 'temperature' ) ),
		);
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'displays' )]
	public function test_a_display_answers_for_a_public_station_only( $display, $params ) {
		$key      = 'graph' === $display ? 'device_id_1' : 'device_id';
		$params  += array( 'module_id' => 'zz:00:00:00:27:11', 'measure_type' => 'temperature' );
		$response = $this->get( $display, array( $key => 'zz:00:00:00:27:01' ) + $params );
		$this->assertSame( 200, $response->get_status() );
		$this->assertNotNull( $response->get_data() );
		$this->assertSame( 'public, max-age=60', $response->get_headers()['Cache-Control'] );
		$response = $this->get( $display, array( $key => 'zz:00:00:00:27:02' ) + $params );
		$this->assertSame( 404, $response->get_status() );
		$this->assertArrayNotHasKey( 'Cache-Control', $response->get_headers() );
	}

	public function test_an_administrator_gets_the_answer_of_a_private_station_and_it_is_not_kept() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$response = $this->get( 'lcd', array( 'device_id' => 'zz:00:00:00:27:02', 'module_id' => 'x', 'measure_type' => 'temperature' ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertArrayNotHasKey( 'Cache-Control', $response->get_headers() );
	}

	public function test_only_the_harmless_shortcodes_of_the_plugin_are_rendered() {
		$text = "live-weather-station-textual device_id='%s' module_id='zz:00:00:00:27:11' measure_type='temperature' element='measurement_value' format='type-formated'";
		$this->assertSame( 200, $this->get( 'shortcode', array( 'sc' => sprintf( $text, 'zz:00:00:00:27:01' ) ) )->get_status() );
		$this->assertSame( 404, $this->get( 'shortcode', array( 'sc' => sprintf( $text, 'zz:00:00:00:27:02' ) ) )->get_status() );
		$this->assertSame( 404, $this->get( 'shortcode', array( 'sc' => '[gallery]' ) )->get_status() );
		$this->assertSame( 404, $this->get( 'shortcode', array( 'sc' => '[live-weather-station-textual][gallery]' ) )->get_status() );
	}

	public function test_a_widget_is_rendered_from_its_saved_settings() {
		update_option(
			'widget_live-weather-station-outdoor',
			array(
				3 => array( 'station' => 'zz:00:00:00:27:01', 'title' => 'Garden' ),
				4 => array( 'station' => 'zz:00:00:00:27:02', 'title' => 'Garden' ),
			)
		);
		$id = ( new WeatherStation\UI\Widget\Outdoor() )->id_base;
		update_option( 'widget_' . $id, get_option( 'widget_live-weather-station-outdoor' ) );
		$response = $this->get( 'widget/outdoor', array( 'wnum' => 3 ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertIsString( $response->get_data() );
		$this->assertSame( 404, $this->get( 'widget/outdoor', array( 'wnum' => 4 ) )->get_status() );
		$this->assertSame( 404, $this->get( 'widget/outdoor', array( 'wnum' => 9 ) )->get_status() );
		$this->assertSame( 400, $this->get( 'widget/outdoor' )->get_status() );
	}

	public function test_the_rate_limit_applies() {
		add_filter( 'live_weather_station_public_rate_limit', static fn() => 1 );
		$status = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$response = $this->get( 'lcd', array( 'device_id' => 'zz:00:00:00:27:01' ) );
			$status[] = $response->get_status();
		}
		$this->assertSame( 200, $status[0] );
		$this->assertSame( 429, $status[3] );
		$this->assertArrayHasKey( 'Retry-After', $response->get_headers() );
	}

	public function test_the_answer_is_in_the_language_of_the_page_whatever_the_profile() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator', 'locale' => 'de_DE' ) ) );
		set_current_screen( 'dashboard' );
		$this->assertSame( 'de_DE', live_weather_station_get_display_locale() );
		add_filter( 'get_available_languages', static fn() => array( 'fr_FR', 'de_DE' ) );
		$prefix = WeatherStation\System\Environment\Manager::get_cache_prefix();
		$switcher = $GLOBALS['wp_locale_switcher'];
		$GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher();
		$GLOBALS['wp_locale_switcher']->init();
		live_weather_station_use_page_locale( '../../x' );
		$this->assertFalse( is_locale_switched() );
		live_weather_station_use_page_locale( 'fr_FR' );
		$this->assertSame( 'fr_FR', live_weather_station_get_display_locale() );
		$this->assertStringEndsWith( 'fr_fr_', WeatherStation\System\Environment\Manager::get_cache_prefix() );
		$this->assertNotSame( $prefix, WeatherStation\System\Environment\Manager::get_cache_prefix() );
		restore_previous_locale();
		$GLOBALS['wp_locale_switcher'] = $switcher;
		set_current_screen( 'front' );
	}

	public function test_the_script_asks_the_rest_api_first_and_has_no_character_the_themes_change() {
		$helper = live_weather_station_query_helper();
		$this->assertStringContainsString( 'live-weather-station', $helper );
		$this->assertStringContainsString( 'admin-ajax.php', stripslashes( $helper ) );
		$this->assertDoesNotMatchRegularExpression( '/[&<]/', $helper );
	}
}
