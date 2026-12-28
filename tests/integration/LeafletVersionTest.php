<?php
/**
 * A page loads one version of Leaflet only: 1.4.0 with a Windy map, whatever the order of the maps, else 1.9.4.
 */
class LeafletVersionTest extends WP_UnitTestCase {

	private $scripts;

	private $styles;

	public function set_up() {
		parent::set_up();
		WeatherStation\System\Plugin\Activator::activate( false );
		$this->scripts = $GLOBALS['wp_scripts'] ?? null;
		$this->styles  = $GLOBALS['wp_styles'] ?? null;
		unset( $GLOBALS['wp_scripts'], $GLOBALS['wp_styles'] );
		$frontend = new WeatherStation\System\Plugin\Frontend( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		$frontend->register_styles();
		$frontend->register_scripts();
	}

	public function tear_down() {
		$GLOBALS['wp_scripts'] = $this->scripts;
		$GLOBALS['wp_styles']  = $this->styles;
		parent::tear_down();
	}

	private function files( $classes ) {
		foreach ( $classes as $class ) {
			$map    = ( new ReflectionClass( $class ) )->newInstanceWithoutConstructor();
			$handle = ( new ReflectionMethod( $map, 'leaflet_handle' ) )->invoke( $map );
			wp_enqueue_script( $handle );
			wp_enqueue_style( $handle );
		}
		$files = array();
		foreach ( array( wp_scripts(), wp_styles() ) as $assets ) {
			foreach ( $assets->queue as $handle ) {
				if ( strpos( $handle, 'lws-leaflet' ) === 0 && isset( $assets->registered[ $handle ] ) ) {
					$files[] = basename( $assets->registered[ $handle ]->src );
				}
			}
		}
		return $files;
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'pages' )]
	public function test_one_version_by_page( $classes, $expected ) {
		$this->assertSame( $expected, $this->files( $classes ) );
	}

	public function test_scripts_not_registered_yet() {
		unset( $GLOBALS['wp_scripts'], $GLOBALS['wp_styles'] );
		$this->assertSame( array(), $this->files( array( 'WeatherStation\UI\Map\WindyHandling' ) ) );
	}

	/**
	 * A block theme renders the content of the page before the scripts are registered.
	 */
	#[PHPUnit\Framework\Attributes\DataProvider( 'pages' )]
	public function test_block_theme( $classes, $expected ) {
		unset( $GLOBALS['wp_scripts'], $GLOBALS['wp_styles'] );
		remove_all_actions( 'wp_enqueue_scripts' );
		$frontend = new WeatherStation\System\Plugin\Frontend( 'live-weather-station', LIVE_WEATHER_STATION_VERSION );
		add_action( 'wp_enqueue_scripts', array( $frontend, 'register_scripts' ), 1 );
		add_action( 'wp_enqueue_scripts', array( $frontend, 'register_styles' ), 1 );
		$this->files( $classes );
		do_action( 'wp_enqueue_scripts' );
		$this->assertSame( $expected, $this->files( array() ) );
	}

	public static function pages() {
		$windy = 'WeatherStation\UI\Map\WindyHandling';
		$other = 'WeatherStation\UI\Map\StamenHandling';
		$old   = array( 'leaflet-140.min.js', 'leaflet-140.min.css' );
		return array(
			'windy first' => array( array( $windy, $other ), $old ),
			'windy last'  => array( array( $other, $windy ), $old ),
			'windy only'  => array( array( $windy ), $old ),
			'no windy'    => array( array( $other ), array( 'leaflet-194.min.js', 'leaflet.min.css' ) ),
		);
	}
}
