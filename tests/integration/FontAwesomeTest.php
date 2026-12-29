<?php
/**
 * Font Awesome 7 is the only version shipped: the sites set to version 4 are migrated, the icons used in the code exist,
 * and the class of version 4 is left to the theme.
 */
class FontAwesomeTest extends WP_UnitTestCase {

	private function css() {
		return file_get_contents( LIVE_WEATHER_STATION_PLUGIN_DIR . 'public/css/fontawesome-7.min.css' );
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'modes' )]
	public function test_mode_after_the_update( $before, $after ) {
		update_option( 'live_weather_station_fa_mode', $before );
		( new ReflectionMethod( 'WeatherStation\System\Plugin\Updater', 'migrate_options' ) )->invoke( null, '3.8.14' );
		$this->assertSame( $after, (int) get_option( 'live_weather_station_fa_mode' ) );
	}

	public static function modes() {
		return array( array( 0, 1 ), array( 1, 1 ), array( 2, 2 ), array( 3, 1 ), array( 4, 4 ), array( 5, 5 ) );
	}

	public function test_an_imported_former_mode_loads_the_styles() {
		update_option( 'live_weather_station_fa_mode', 0 );
		( new WeatherStation\System\Plugin\Frontend( 'live-weather-station', LIVE_WEATHER_STATION_VERSION ) )->register_styles();
		wp_dequeue_style( 'lws-font-awesome-7' );
		live_weather_station_font_awesome();
		$this->assertTrue( wp_style_is( 'lws-font-awesome-7', 'enqueued' ) );
		wp_dequeue_style( 'lws-font-awesome-7' );
	}

	public function test_the_class_of_version_4_is_left_to_the_theme() {
		$this->assertDoesNotMatchRegularExpression( '/\.fa(?![-a-z])/', $this->css() );
		$this->assertStringNotContainsString( '"FontAwesome"', $this->css() );
	}

	public function test_the_icons_of_the_code_exist() {
		$css = $this->css() . file_get_contents( LIVE_WEATHER_STATION_PLUGIN_DIR . 'admin/css/live-weather-station-admin.css' );
		preg_match_all( '/\.fa-([a-z0-9-]+)/', $css, $known );
		$known   = array_flip( $known[1] );
		$missing = array();
		foreach ( array( 'admin', 'includes', 'public' ) as $folder ) {
			$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( LIVE_WEATHER_STATION_PLUGIN_DIR . $folder, FilesystemIterator::SKIP_DOTS ) );
			foreach ( $files as $file ) {
				if ( 'php' === $file->getExtension() ) {
					preg_match_all( '/[\'" ]fa-([a-z0-9-]+[a-z0-9])(?=[\'" ])/', file_get_contents( $file->getPathname() ), $used );
					foreach ( $used[1] as $icon ) {
						if ( ! isset( $known[ $icon ] ) ) {
							$missing[ $icon ] = $file->getFilename();
						}
					}
				}
			}
		}
		$this->assertSame( array(), $missing );
	}
}
