<?php
/**
 * A map of a provider which needs a key falls back to OpenStreetMap when no key is set.
 */
use WeatherStation\UI\Map\MapboxHandling;
use WeatherStation\UI\Map\MaptilerHandling;
use WeatherStation\UI\Map\ThunderforestHandling;

class MapWithoutKeyTest extends WP_UnitTestCase {

	private function script( $class, $overlay ) {
		$params = array(
			'common'   => array( 'loc_latitude' => 48.8, 'loc_longitude' => 2.3, 'loc_zoom' => 8 ),
			'marker'   => array( 'type' => 'none' ),
			'stations' => array(),
			'specific' => array( 'controls' => array( 'zoom' => true ), 'options' => array( 'overlay' => $overlay ) ),
		);
		$map    = new $class( array( 'id' => 1, 'name' => 'Test', 'params' => serialize( $params ) ) );
		$method = new ReflectionMethod( $map, 'specific_script' );
		$method->setAccessible( true );
		return $method->invoke( $map );
	}

	public function test_providers_fall_back_to_openstreetmap_without_key() {
		$cases = array(
			array( MapboxHandling::class, 'live_weather_station_mapbox_apikey', 'streets', 'api.mapbox.com' ),
			array( MaptilerHandling::class, 'live_weather_station_maptiler_apikey', 'styles:hybrid', 'api.maptiler.com' ),
			array( ThunderforestHandling::class, 'live_weather_station_thunderforest_apikey', 'outdoors', 'thunderforest.com' ),
		);
		foreach ( $cases as $case ) {
			list( $class, $option, $overlay, $host ) = $case;
			update_option( $option, '' );
			$script = $this->script( $class, $overlay );
			$this->assertStringContainsString( 'tile.openstreetmap.org', $script, $class );
			$this->assertStringContainsString( 'OpenStreetMap contributors', $script, $class );
			$this->assertStringNotContainsString( $host, $script, $class );
			update_option( $option, 'abc' );
			$this->assertStringContainsString( $host, $this->script( $class, $overlay ), $class );
		}
	}
}
