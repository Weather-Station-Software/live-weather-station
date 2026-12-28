<?php
/**
 * The history import of Netatmo stays under an hourly number of calls (#240): it waits before a slice it can not finish,
 * then resumes at the same date, and the collection of current data is never held back. The answers are written by hand.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\System\Quota\Quota;
use WeatherStation\Process\NetatmoStationImporter;
use WeatherStation\SDK\Netatmo\Plugin\Collector as NetatmoCollector;

class NetatmoImportRateTest extends WP_UnitTestCase {

	const DEVICE = '70:ee:50:00:00:01';
	const START  = 1767225600; // 2026-01-01.

	/** @var string[] The URLs requested. */
	private $requests = array();

	/** @var int[] HTTP codes given in order, 200 when empty. */
	private $codes = array();

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		$this->forget_calls();
		update_option( 'live_weather_station_quota_mode', 0 );
		update_option( 'live_weather_station_netatmo_import_rate', 50 );
		update_option( 'live_weather_station_netatmo_refresh_token', 'refresh' );
		update_option( 'live_weather_station_netatmo_access_token', 'access' );
		delete_transient( 'live_weather_station_netatmo_backoff' );
		add_filter( 'pre_http_request', array( $this, 'answer' ), 5, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'answer' ), 5 );
		delete_transient( 'live_weather_station_netatmo_backoff' );
		$this->forget_calls();
		parent::tear_down();
	}

	private function forget_calls() {
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . Quota::live_weather_station_quota_day_table() );
		( new ReflectionProperty( Quota::class, 'stats' ) )->setValue( null, array() );
	}

	private function past_calls( $count, $age ) {
		global $wpdb;
		$slot = 10 * MINUTE_IN_SECONDS;
		$this->assertSame( 1, $wpdb->insert( $wpdb->prefix . Quota::live_weather_station_quota_day_table(), array(
			'timestamp' => gmdate( 'Y-m-d H:i:s', (int) floor( ( time() - $age ) / $slot ) * $slot ),
			'service'   => 'Netatmo',
			'get'       => $count,
		) ) );
	}

	public function answer( $pre, $args, $url ) {
		$this->requests[] = $url;
		$code = count( $this->codes ) > 0 ? array_shift( $this->codes ) : 200;
		$body = array( 'error' => array( 'code' => 26, 'message' => 'User usage reached' ) );
		if ( 200 === $code ) {
			parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
			$first = isset( $query['date_begin'] ) ? (int) $query['date_begin'] : self::START;
			$body  = array( 'body' => array( $first + 43200 => array( 1, 1, 1, 1, 1 ) ) );
		}
		return array(
			'headers'  => array(),
			'body'     => wp_json_encode( $body ),
			'response' => array( 'code' => $code, 'message' => '' ),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	private function importer( $slices = 3 ) {
		$end    = self::START + $slices * 21 * DAY_IN_SECONDS;
		$params = array(
			'init'     => array( 'station_id' => self::DEVICE, 'station_name' => 'Test', 'loc_timezone' => 'UTC', 'loc_altitude' => 0, 'start_date' => self::START, 'end_date' => $end ),
			'process'  => array( 'start_date' => self::START, 'end_date' => $end, 'now_ext_date' => self::START, 'now_int_date' => self::START ),
			'todo_ext' => array(),
			'todo_int' => array(),
			'done'     => array(),
			'summary'  => array(),
		);
		foreach ( array( 'NAMain' => 'ext', 'NAModule1' => 'ext', 'NAModule3' => 'int', 'NAModule4' => 'int' ) as $type => $kind ) {
			$params[ 'todo_' . $kind ][ $type ] = array( 'device_id' => self::DEVICE, 'module_id' => $type, 'module_name' => $type, 'module_type' => $type, 'start_date' => self::START );
			$params['summary'][ $type ]         = array( 'name' => $type, 'measurements' => 0, 'days_done' => 0, 'days_todo' => $slices * 21 );
		}
		$importer = new NetatmoStationImporter();
		$this->property( $importer, 'params' )->setValue( $importer, $params );
		return $importer;
	}

	private function property( $object, $name ) {
		return new ReflectionProperty( $object, $name );
	}

	private function params( $importer ) {
		return $this->property( $importer, 'params' )->getValue( $importer );
	}

	private function run_once( $importer ) {
		( new ReflectionMethod( $importer, 'run_core' ) )->invoke( $importer );
	}

	public function test_the_import_waits_when_the_hour_is_full_then_resumes_at_the_same_date() {
		$this->past_calls( 49, 5 * MINUTE_IN_SECONDS );
		$importer = $this->importer();
		$this->run_once( $importer );
		$this->assertCount( 0, $this->requests );
		$this->assertSame( self::START, $this->params( $importer )['process']['now_ext_date'] );
		$this->assertSame( 0, $this->params( $importer )['summary']['NAMain']['days_done'] );

		$this->forget_calls();
		$this->run_once( $importer );
		$this->assertGreaterThan( 0, count( $this->requests ) );
		$this->assertGreaterThan( self::START, $this->params( $importer )['process']['now_ext_date'] );
	}

	public function test_the_import_never_goes_over_the_limit() {
		update_option( 'live_weather_station_netatmo_import_rate', 40 );
		$this->past_calls( 33, 5 * MINUTE_IN_SECONDS );
		$importer = $this->importer( 60 );
		for ( $i = 0; $i < 5; $i++ ) {
			$this->run_once( $importer );
		}
		// Whole slices of 2 calls only: 33 + 6 = 39, the next one would reach 41.
		$this->assertCount( 6, $this->requests );
		$this->assertSame( 39, Quota::get_last_hour_count( 'Netatmo' ) );
	}

	public function test_a_refusal_in_the_middle_of_a_slice_does_not_count_its_days() {
		$this->codes = array( 200, 429 );
		$importer    = $this->importer();
		$this->run_once( $importer );
		$this->assertCount( 2, $this->requests );
		$params = $this->params( $importer );
		$this->assertSame( 0, $params['summary']['NAMain']['days_done'] );
		$this->assertSame( self::START, $params['process']['now_ext_date'] );
		$this->assertSame( self::START, $params['process']['now_int_date'] );
	}

	public function test_the_collection_is_not_held_back_by_the_import_limit() {
		$this->past_calls( 60, 5 * MINUTE_IN_SECONDS );
		$this->codes = array( 429 );
		$collector   = new NetatmoCollector();
		$collector->get_measurements( false );
		$this->assertCount( 1, $this->requests );
	}

	public function test_only_the_last_hour_of_this_service_counts() {
		$this->past_calls( 30, 2 * HOUR_IN_SECONDS );
		$this->assertSame( 0, Quota::get_last_hour_count( 'Netatmo' ) );
		$this->past_calls( 7, 30 * MINUTE_IN_SECONDS );
		Quota::record( 'Netatmo', 'POST' );
		Quota::record( 'OpenWeatherMap', 'GET', 5 );
		$this->assertSame( 8, Quota::get_last_hour_count( 'Netatmo' ) );
	}

	public function test_an_imported_setting_is_kept_within_its_range() {
		$range = new ReflectionMethod( Activator::class, 'imported_int_ranges' );
		$this->assertSame( array( 40, 400 ), $range->invoke( null )['live_weather_station_netatmo_import_rate'] );
	}

	public function test_the_settings_screen_saves_the_limit_within_its_range() {
		$class = new ReflectionClass( 'WeatherStation\System\Plugin\Admin' );
		$admin = $class->newInstance( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		ob_start();
		$admin->lws_system_netatmo_import_rate_callback( array( 'Description' ) );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'min="40" max="400"', $html );
		$this->assertStringContainsString( 'value="50"', $html );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		foreach ( array( 5 => 40, 120 => 120, 9999 => 400 ) as $typed => $saved ) {
			$_POST = array( 'submit' => '1', 'lws_system_netatmo_import_rate' => (string) $typed );
			$class->getMethod( 'save_options' )->invoke( $admin, 'system' );
			$this->assertSame( $saved, (int) get_option( 'live_weather_station_netatmo_import_rate' ) );
		}
		$_POST = array();
	}
}
