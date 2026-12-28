<?php
/**
 * The live controls keep a valid script in a template or a template part, where WordPress formats the output of the shortcodes.
 */
class ShortcodeInTemplateTest extends WP_UnitTestCase {

	const STATION = 'zz:00:00:00:28:01';
	const MODULE  = 'zz:00:00:00:28:11';

	public function set_up() {
		parent::set_up();
		WeatherStation\System\Plugin\Activator::activate( false );
		global $wpdb;
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_stations', array( 'station_id' => self::STATION, 'station_name' => 'Test', 'public_access' => 1 ) );
		$wpdb->insert(
			$wpdb->prefix . 'live_weather_station_measurements',
			array(
				'device_id'         => self::STATION,
				'device_name'       => 'Test',
				'module_id'         => self::MODULE,
				'module_type'       => 'NAModule1',
				'module_name'       => 'Outdoor',
				'measure_timestamp' => gmdate( 'Y-m-d H:i:s' ),
				'measure_type'      => 'temperature',
				'measure_value'     => '11.1',
			)
		);
	}

	public static function controls() {
		return array(
			'livetextual' => array( "livetextual element='measure_value' format='plain-text' fx='none' color='#00aa00' speed='10'" ),
			'liveicon'    => array( "liveicon element='measure_value' format='plain-text' fx='none' color='#00aa00' speed='10'" ),
			'lcd'         => array( "lcd design='standard' size='medium' speed='10'" ),
			'justgage'    => array( "justgage design='standard' color='standard' force='standard' pointer='external' title='measure' subtitle='station' unit='unit' size='medium'" ),
			'steelmeter'  => array( "steelmeter design='standard' frame='metal' background='dark_gray' lcd='standard_green' size='medium'" ),
		);
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'controls' )]
	public function test_the_script_of_a_control_is_not_formatted( $control ) {
		list( $name, $options ) = explode( ' ', $control, 2 );
		$shortcode = "[live-weather-station-$name device_id='" . self::STATION . "' module_id='" . self::MODULE . "' measure_type='temperature' $options]";
		// Same order as get_the_block_template_html().
		$html = do_blocks( do_shortcode( shortcode_unautop( "<!-- wp:shortcode -->\n$shortcode\n<!-- /wp:shortcode -->" ) ) );
		$this->assertGreaterThan( 0, preg_match_all( '#<script\b[^>]*>(.*?)</script>#s', $html, $scripts ) );
		foreach ( $scripts[1] as $script ) {
			$this->assertDoesNotMatchRegularExpression( '#</?p>|<br#', $script );
		}
	}

	public function test_the_shortcodes_of_other_plugins_are_left_alone() {
		add_shortcode(
			'other-plugin',
			static function () {
				return "<script>a();\n\nb();</script>";
			}
		);
		$this->assertSame( "<script>a();\n\nb();</script>", do_shortcode( '[other-plugin]' ) );
		remove_shortcode( 'other-plugin' );
	}
}
