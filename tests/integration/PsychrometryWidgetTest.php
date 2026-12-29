<?php
use WeatherStation\UI\Widget\Psychrometry;

/**
 * Psychrometry widget: a value which the station does not give is left out, without PHP warning.
 */
class PsychrometryWidgetTest extends WP_UnitTestCase {

	private const SHOWN = array( 'temperature', 'pressure', 'humidity', 'dew', 'vapor_pressure', 'absolute_humidity', 'wet_bulb', 'air_density', 'emc', 'enthalpy' );

	private const COMPUTED = array(
		'temperature_ref',
		'dew_point',
		'frost_point',
		'wet_bulb',
		'delta_t',
		'partial_vapor_pressure',
		'saturation_vapor_pressure',
		'wood_emc',
		'partial_absolute_humidity',
		'saturation_absolute_humidity',
		'air_density',
		'specific_enthalpy',
		'potential_temperature',
		'equivalent_temperature',
	);

	private const NEED_PRESSURE = array( 'partial_absolute_humidity', 'saturation_absolute_humidity', 'air_density', 'specific_enthalpy', 'potential_temperature', 'equivalent_temperature' );

	private function measurements( array $types ): array {
		$value = array(
			'value'     => 12,
			'raw_value' => 12,
			'unit'      => array( 'unit' => 'u' ),
		);
		return array_fill_keys( $types, $value );
	}

	/**
	 * @param string[]      $main Measurements of the main module.
	 * @param string[]|null $computed Computed values, null without the module which holds them.
	 */
	private function render( array $main, ?array $computed ): string {
		$modules = array(
			array(
				'type'         => 'NAMain',
				'measurements' => $this->measurements( $main ),
			),
			array(
				'type'         => 'NAModule1',
				'measurements' => $this->measurements( array( 'temperature', 'humidity' ) ),
			),
		);
		if ( null !== $computed ) {
			$modules[] = array(
				'type'         => 'NAComputed',
				'measurements' => $this->measurements( $computed ),
			);
		}
		$widget          = new class() extends Psychrometry {
			public $modules = array();

			protected function get_widget_data( $id, $type = 'outdoor', $obsolescence_filtering = false ) {
				return array(
					'modules'   => $this->modules,
					'timestamp' => time(),
				);
			}
		};
		$widget->modules = $modules;

		$instance = array(
			'title'    => 'Test',
			'station'  => 0,
			'subtitle' => 0,
		);
		foreach ( self::SHOWN as $name ) {
			$instance[ 'show_' . $name ] = 1;
		}

		$warnings = array();
		set_error_handler(
			function ( $level, $message ) use ( &$warnings ) {
				$warnings[] = $message;
				return true;
			}
		);
		try {
			$html = $widget->widget_content(
				array(
					'before_widget' => '',
					'after_widget'  => '',
				),
				$instance
			);
		} finally {
			restore_error_handler();
		}
		$this->assertSame( array(), $warnings );
		return $html;
	}

	public function test_every_value_is_shown_when_the_station_gives_it() {
		$html = $this->render( array( 'pressure' ), self::COMPUTED );
		foreach ( array( 'pot.', 'equiv.', '<!-- WET BULB -->', '<!-- ABSOLUTE HUMIDITY -->', '<!-- VAPOR PRESSURE -->', '<!-- AIR DENSITY -->', '<!-- SPECIFIC ENTHALPY -->', '<!-- EMC -->' ) as $part ) {
			$this->assertStringContainsString( $part, $html );
		}
	}

	public function test_station_without_pressure_keeps_the_other_values() {
		$html = $this->render( array(), array_diff( self::COMPUTED, self::NEED_PRESSURE ) );
		$this->assertStringContainsString( '<!-- TEMPERATURE -->', $html );
		$this->assertStringContainsString( '<!-- WET BULB -->', $html );
		foreach ( array( 'pot.', 'equiv.', '<!-- PRESSURE -->', '<!-- AIR DENSITY -->' ) as $part ) {
			$this->assertStringNotContainsString( $part, $html );
		}
	}

	public function test_station_without_computed_values_shows_only_its_measurements() {
		$html = $this->render( array( 'pressure' ), null );
		$this->assertStringContainsString( '<!-- TEMPERATURE -->', $html );
		$this->assertStringContainsString( '<!-- PRESSURE -->', $html );
		$this->assertStringContainsString( '<!-- HUMIDITY -->', $html );
		foreach ( array( 'pot.', '<!-- WET BULB -->', '<!-- DEW POINT -->', '<!-- ABSOLUTE HUMIDITY -->', '<!-- VAPOR PRESSURE -->', '<!-- AIR DENSITY -->', '<!-- SPECIFIC ENTHALPY -->', '<!-- EMC -->' ) as $part ) {
			$this->assertStringNotContainsString( $part, $html );
		}
	}
}
