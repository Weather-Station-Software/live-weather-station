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
		foreach ( array( 4, 7 ) as $version ) {
			$css = file_get_contents( LIVE_WEATHER_STATION_PLUGIN_DIR . 'public/css/fontawesome-' . $version . '.min.css' );
			$this->assertMatchesRegularExpression( '/\.' . $icon[0] . '(:{1,2}before|[,{])/', $css );
		}
	}

	public static function levels() {
		return array( array( 0 ), array( 1 ), array( 2 ), array( 3 ), array( 4 ) );
	}
}
