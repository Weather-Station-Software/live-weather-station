<?php
/**
 * Every battery level has an icon which exists in the Font Awesome styles shipped with the plugin.
 */
class BatteryIconTest extends WP_UnitTestCase {

	#[PHPUnit\Framework\Attributes\DataProvider( 'levels' )]
	public function test_battery_icon_exists( $level ) {
		$probe = new class( $level ) {
			use WeatherStation\Data\Output {
				output_iconic_value as public;
			}
			private $level;
			public function __construct( $level ) {
				$this->level = $level;
			}
			protected function get_battery_level( $value, $type ) {
				return $this->level;
			}
		};
		$this->assertSame( 1, preg_match( '/fa-battery-[a-z-]+/', $probe->output_iconic_value( 50, 'battery', 'NAModule1', true ), $icon ) );
		$css = file_get_contents( LIVE_WEATHER_STATION_PLUGIN_DIR . 'public/css/fontawesome-7.min.css' );
		$this->assertMatchesRegularExpression( '/\.' . $icon[0] . '[,{]/', $css );
	}

	public function test_the_shortcode_screen_previews_the_battery_of_the_module() {
		$icons  = ( new ReflectionClass( WeatherStation\Engine\Module\Current\Icon::class ) )->newInstanceWithoutConstructor();
		$method = new ReflectionMethod( $icons, 'subiconize_measure_array' );
		$line   = array( '', '', array( array( '', '', 6000 ) ) );
		$this->assertStringContainsString( 'fa-battery-full', $method->invoke( $icons, $line, 'battery', true, false, 'NAModule1' )[2][0][2] );
		$this->assertStringContainsString( 'fa-plug', $method->invoke( $icons, $line, 'battery', true, false )[2][0][2] );
	}

	public static function levels() {
		return array( array( 0 ), array( 1 ), array( 2 ), array( 3 ), array( 4 ) );
	}
}
