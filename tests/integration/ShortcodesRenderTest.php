<?php
/**
 * Every shortcode shown to visitors renders without PHP notice, warning or error,
 * on a site that has one station and no data yet.
 */
use PHPUnit\Framework\Attributes\DataProvider;
use WeatherStation\System\Plugin\Activator;

class ShortcodesRenderTest extends WP_UnitTestCase {

	public static function shortcodes() {
		$tags = array( 'icon', 'liveicon', 'textual', 'livetextual', 'snapshot', 'livesnapshot', 'lcd', 'timelapse', 'justgage', 'steelmeter', 'graph', 'radial', 'ltgraph', 'lttextual', 'map', 'changelog', 'historical-capabilities', 'statistics', 'translations' );
		return array_map( static fn( $t ) => array( 'live-weather-station-' . $t ), $tags );
	}

	#[DataProvider( 'shortcodes' )]
	public function test_renders_without_php_error( $tag ) {
		Activator::activate( false );
		do_action( 'init' );
		$this->assertTrue( shortcode_exists( $tag ), "$tag is not registered" );
		$errors = array();
		set_error_handler(
			static function ( $no, $str, $file, $line ) use ( &$errors ) {
				$errors[] = "$str ($file:$line)";
				return true;
			}
		);
		try {
			$html = do_shortcode( '[' . $tag . ' device_id="xx:xx:xx:xx:xx:01" module_id="xx:xx:xx:xx:xx:01" measure_type="temperature" element="measure_value" format="computed" id="1"]' );
		} finally {
			restore_error_handler();
		}
		$this->assertIsString( $html );
		$this->assertSame( array(), $errors, "$tag raised PHP errors" );
	}
}
