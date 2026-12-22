<?php
/**
 * On the plugin screens, the notices of the plugin are printed under the title of the page, so that
 * WordPress does not move them once the page is loaded (the whole page used to jump). Elsewhere in
 * the admin, they are printed as usual.
 */
use WeatherStation\System\Plugin\Activator;
use WeatherStation\System\Plugin\Admin;

class AdminNoticesPlacementTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		update_option( 'live_weather_station_show_update', 1 );
		$this->reset_deferred_notices();
	}

	public function tear_down() {
		unset( $_GET['page'] );
		$this->reset_deferred_notices();
		parent::tear_down();
	}

	private function reset_deferred_notices() {
		foreach ( array( 'deferred_notices' => '', 'deferred_notices_printed' => false ) as $name => $value ) {
			$property = new ReflectionProperty( Admin::class, $name );
			$property->setValue( null, $value );
		}
	}

	private function capture( $callback ) {
		ob_start();
		$callback();
		return (string) ob_get_clean();
	}

	public function test_plugin_screen_prints_notices_under_the_title() {
		$_GET['page'] = 'lws-settings';
		$admin        = new Admin( 'live-weather-station', '4.0.0' );
		$this->assertSame( '', $this->capture( array( $admin, 'plugin_notices' ) ), 'A notice is printed before the content of a plugin screen' );
		$header = $this->capture( array( Admin::class, 'print_header_end' ) );
		$this->assertStringEndsWith( '<hr class="wp-header-end">', $header, 'The plugin notices must come before the header end, where WordPress puts the other notices' );
		$this->assertStringContainsString( 'id="whatsnew" class="notice inline ', $header );
		$this->assertSame( 1, substr_count( $header, 'id="lwswhatsnewnonce"' ), 'The nonce of the notice is printed more than once' );
		$this->assertSame( '<hr class="wp-header-end">', $this->capture( array( Admin::class, 'print_header_end' ) ), 'The notices are printed twice' );
		$this->assertSame( '', $this->capture( array( Admin::class, 'print_deferred_notices' ) ) );
	}

	public function test_plugin_screen_without_header_end_keeps_its_notices() {
		$_GET['page'] = 'lws-settings';
		$admin        = new Admin( 'live-weather-station', '4.0.0' );
		$this->capture( array( $admin, 'plugin_notices' ) );
		$footer = $this->capture( array( Admin::class, 'print_deferred_notices' ) );
		$this->assertStringContainsString( 'id="whatsnew" class="notice notice-info', $footer );
	}

	public function test_other_admin_pages_print_notices_as_usual() {
		$admin = new Admin( 'live-weather-station', '4.0.0' );
		$this->assertStringContainsString( 'id="whatsnew" class="notice notice-info', $this->capture( array( $admin, 'plugin_notices' ) ) );
		$this->assertSame( '<hr class="wp-header-end">', $this->capture( array( Admin::class, 'print_header_end' ) ) );
	}
}
