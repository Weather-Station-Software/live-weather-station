<?php
/**
 * The export of the configuration with the credentials has its own token: the link of the simple export can not be turned into it.
 */
use WeatherStation\System\Plugin\Admin;

class ExportCredentialsTokenTest extends WP_UnitTestCase {

	private function export( $nonce_action, $credentials ) {
		global $wp_settings_errors;
		$wp_settings_errors = array();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET = array( '_wpnonce' => wp_create_nonce( $nonce_action ) );
		if ( $credentials ) {
			$_GET['include-credentials'] = '1';
		}
		$admin  = new Admin( 'live-weather-station', '4.0.0' );
		$method = new ReflectionMethod( $admin, 'export_configuration' );
		$method->invoke( $admin );
		$_GET   = array();
		return wp_list_pluck( get_settings_errors(), 'type' );
	}

	public function test_simple_token_does_not_export_credentials() {
		$this->assertContains( 'error', $this->export( 'export-configuration', true ) );
	}

	public function test_each_export_works_with_its_own_token() {
		$this->assertNotContains( 'error', $this->export( 'export-configuration', false ) );
		$this->assertNotContains( 'error', $this->export( 'export-configuration-credentials', true ) );
	}
}
