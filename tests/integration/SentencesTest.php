<?php
/**
 * The sentences which hold a value or a list (#229): they are whole translatable texts with a placeholder, never
 * pieces glued by the code, so that every language can choose its word order and its plural.
 */
use WeatherStation\System\Help\InlineHelp;

class SentencesTest extends WP_UnitTestCase {

	private function converter() {
		return new class() {
			use WeatherStation\Data\Output;
		};
	}

	private function call( $target, $method, $args ) {
		return ( new ReflectionMethod( $target, $method ) )->invokeArgs( is_object( $target ) ? $target : null, $args );
	}

	private function french( $callback ) {
		load_textdomain( 'live-weather-station', dirname( __DIR__, 2 ) . '/languages/live-weather-station-fr_FR.mo', 'fr_FR' );
		$locale = static function () {
			return 'fr_FR';
		};
		add_filter( 'locale', $locale );
		try {
			return $callback();
		} finally {
			remove_filter( 'locale', $locale );
			unload_textdomain( 'live-weather-station', true );
		}
	}

	public function test_durations_choose_the_plural() {
		$o = $this->converter();
		$this->assertSame( '1 hour, 2 minutes, 1 second', $o::get_age_hours_from_seconds( 3721 ) );
		$this->assertSame( '2 hours, 5 seconds', $o::get_age_hours_from_seconds( 7205 ) );
		$this->assertSame( 'less than 1 second', $o::get_age_hours_from_seconds( 0 ) );
		$this->assertSame( array( 2, 0, 5 ), $o::get_age_array_from_seconds( 7205 ) );
		$this->assertSame( '1 day, 12 hours', $o::get_age_from_days( 1.5 ) );
		$this->assertSame( '29 days, 1 hour', $o::get_age_from_days( 29.04 ) );
	}

	public function test_durations_in_french() {
		$text = $this->french(
			function () {
				$o = $this->converter();
				return $o::get_age_hours_from_seconds( 7261 );
			}
		);
		$this->assertSame( '2 heures, 1 minute, 1 seconde', $text );
	}

	public function test_exceptional_forecast_is_one_sentence() {
		$this->assertSame( 'Exceptional weather: settled fine.', $this->call( $this->converter(), 'get_zcast_text', array( 'X:0' ) ) );
		$this->assertSame( 'Settled fine', $this->call( $this->converter(), 'get_zcast_text', array( 'N:0' ) ) );
	}

	public function test_names_of_fields_are_listed_and_acronyms_keep_their_capitals() {
		$this->assertSame(
			'<strong>country</strong>, <strong>API Token</strong>, and <strong>password</strong>',
			$this->call( InlineHelp::class, 'fields_list', array( array( 'Country', 'API Token', 'Password' ) ) )
		);
	}

	public static function services() {
		$out = array();
		foreach ( array( 'weatherflow', 'weatherlink', 'thingspeak', 'pioupiou', 'location', 'ambient', 'realtime', 'clientraw', 'stickertags' ) as $service ) {
			$out[ $service ] = array( $service );
		}
		return $out;
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'services' )]
	public function test_contextual_help_of_each_service_is_a_whole_sentence( $service ) {
		$_GET = array( 'action' => 'form', 'tab' => 'add', 'service' => $service );
		set_current_screen( 'dashboard' );
		InlineHelp::set_contextual_stations();
		$tab  = get_current_screen()->get_help_tab( 'lws-contextual-' . $service . '-settings' );
		$_GET = array();
		$this->assertIsArray( $tab );
		$this->assertMatchesRegularExpression( '/fill in these fields: <strong>.+<\/strong>,? and <strong>[^<]+<\/strong>\./', $tab['content'] );
		$this->assertStringNotContainsString( '%s', $tab['content'] );
		$this->assertStringNotContainsString( 'aPI', $tab['content'] );
	}

	public function test_composition_of_a_station() {
		$table = ( new ReflectionClass( 'WeatherStation\UI\ListTable\Stations' ) )->newInstanceWithoutConstructor();
		$item  = array( 'guid' => 1, 'comp_bas' => 1, 'comp_ext' => 0, 'comp_int' => 2, 'comp_xtd' => 0, 'comp_vrt' => 3 );
		$this->assertStringStartsWith( '1 main base, 2 indoor modules, and 3 virtual modules.', $this->call( $table, 'column_composition', array( $item ) ) );
		$item = array_merge( $item, array( 'comp_int' => 0 ) );
		$this->assertStringStartsWith( '1 main base and 3 virtual modules.', $this->call( $table, 'column_composition', array( $item ) ) );
		$item = array_merge( $item, array( 'comp_bas' => 0, 'comp_vrt' => 0 ) );
		$this->assertStringStartsWith( 'none', $this->call( $table, 'column_composition', array( $item ) ) );
	}
}
