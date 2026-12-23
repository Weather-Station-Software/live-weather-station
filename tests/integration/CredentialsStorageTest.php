<?php
/**
 * Storage of the credentials typed by the user: no clear secret in the Netatmo authorization transient,
 * credential options not autoloaded, passwords of the sharing services kept as typed.
 */
use WeatherStation\System\Plugin\Admin;

class CredentialsStorageTest extends WP_UnitTestCase {

	public function test_netatmo_secret_is_sealed_with_the_state() {
		$admin  = new Admin( 'live-weather-station', '4.0.0' );
		$seal   = new ReflectionMethod( $admin, 'netatmo_seal' );
		$unseal = new ReflectionMethod( $admin, 'netatmo_unseal' );
		$state  = bin2hex( random_bytes( 16 ) );
		$sealed = $seal->invoke( null, 'my-client-secret', $state );
		$this->assertStringNotContainsString( 'my-client-secret', base64_decode( $sealed ) );
		$this->assertSame( 'my-client-secret', $unseal->invoke( null, $sealed, $state ) );
		$this->assertSame( '', $unseal->invoke( null, $sealed, bin2hex( random_bytes( 16 ) ) ) );
		$this->assertSame( '', $unseal->invoke( null, 'not base64 !', $state ) );
	}

	public function test_credential_options_are_not_autoloaded() {
		global $wpdb;
		delete_option( 'live_weather_station_owm_apikey' );
		update_option( 'live_weather_station_owm_apikey', 'abcdef0123456789' );
		$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", 'live_weather_station_owm_apikey' ) );
		$this->assertContains( $autoload, array( 'no', 'off' ) );
		$this->assertSame( 'abcdef0123456789', get_option( 'live_weather_station_owm_apikey' ) );
	}
}
