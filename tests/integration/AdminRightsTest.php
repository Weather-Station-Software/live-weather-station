<?php
/**
 * Every administration action refuses a user who lacks the plugin's management capability, and
 * changes nothing. A refusal is any of the three forms the plugin uses today: a 403 settings
 * error, a returned array with error 403, or wp_die().
 */
use PHPUnit\Framework\Attributes\DataProvider;
use WeatherStation\System\Plugin\Activator;
use WeatherStation\System\Plugin\Admin;

class AdminRightsTest extends WP_UnitTestCase {

	public static function actions() {
		$list = array(
			'add_ambient'               => array(),
			'add_bloomsky'              => array(),
			'add_file'                  => array(),
			'add_loc'                   => array(),
			'add_netatmo'               => array(),
			'add_piou'                  => array(),
			'add_raw'                   => array(),
			'add_real'                  => array(),
			'add_txt'                   => array(),
			'add_wflw'                  => array(),
			'add_wlink'                 => array(),
			'cron_reschedule'           => array(),
			'delete_map'                => array( 1 ),
			'delete_station'            => array( 1 ),
			'export_configuration'      => array(),
			'import_configuration'      => array( 'x' ),
			'manage_connection'         => array(),
			'purge_data'                => array(),
			'relaunch_watchdog'         => array(),
			'reset_analytics_meta'      => array(),
			'reset_cache'               => array(),
			'reset_dashboard_meta'      => array(),
			'reset_log'                 => array(),
			'reset_palette'             => array( 1 ),
			'reset_services_meta'       => array(),
			'reset_stations_meta'       => array(),
			'reset_to_defaults'         => array( 'general' ),
			'save_options'              => array( 'general' ),
			'save_palette'              => array(),
			'subscribe_email'           => array( 'someone@example.org' ),
			'switch_extended'           => array(),
			'switch_full_translation'   => array(),
			'switch_imperial'           => array(),
			'switch_metric'             => array(),
			'switch_partial_translation' => array(),
			'switch_simplified'         => array(),
			'sync_data'                 => array(),
		);
		$out = array();
		foreach ( $list as $method => $args ) {
			$out[ $method ] = array( $method, $args );
		}
		return $out;
	}

	#[DataProvider( 'actions' )]
	public function test_refused_without_capability( $method, $args ) {
		Activator::activate( false );
		$options_before = wp_load_alloptions( true );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		global $wp_settings_errors;
		$wp_settings_errors = array();
		$admin = new Admin( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		$ref   = new ReflectionMethod( $admin, $method );
		$refused = false;
		try {
			$result = $ref->invoke( $admin, ...$args );
			$refused = is_array( $result ) && isset( $result['error'] ) && 403 === (int) $result['error'];
		} catch ( WPDieException $e ) {
			$refused = true;
		}
		$codes   = array_map( 'intval', wp_list_pluck( get_settings_errors(), 'code' ) );
		$refused = $refused || in_array( 403, $codes, true );
		$this->assertTrue( $refused, "$method did not refuse" );
		$this->assertEquals( $options_before, wp_load_alloptions( true ), "$method changed options" );
	}
}
