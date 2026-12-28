<?php
/**
 * Characterization test: the calculations give the same results as 3.8.13.
 *
 * The reference values come from tests/tools/make-golden-calculations.php. When a formula is
 * fixed on purpose, list it in INTENDED_CHANGES with the reason, so that every other result
 * stays pinned to what users had before.
 */
require_once dirname( __DIR__ ) . '/tools/calculations-grid.php';

use PHPUnit\Framework\Attributes\DataProvider;

class CalculationsTest extends WP_UnitTestCase {

	/**
	 * Functions whose results changed on purpose since 3.8.13, with the reason.
	 */
	const INTENDED_CHANGES = array(
		'compute_emc' => 'the equilibrium moisture content formula used K2^3 instead of K2*K^2 and a K2 coefficient 100 times too small; it now matches the Wood Handbook table (9.2 % at 70 F and 50 % humidity), see CalculationFixesTest',
	);

	public static function functions() {
		return array_map( static fn( $fn ) => array( $fn ), array_keys( lws_calculations_grid() ) );
	}

	#[DataProvider( 'functions' )]
	public function test_same_results_as_3_8_13( $fn ) {
		if ( isset( self::INTENDED_CHANGES[ $fn ] ) ) {
			$this->markTestSkipped( 'Changed on purpose: ' . self::INTENDED_CHANGES[ $fn ] );
		}
		$golden = json_decode( file_get_contents( dirname( __DIR__ ) . '/fixtures/calculations-3.8.13.json' ), true );
		$calc   = new class() {
			use \WeatherStation\SDK\Generic\Plugin\Common\Utilities;
			public function call( $fn, $args ) {
				return $this->$fn( ...$args );
			}
		};
		$now = lws_calculations_run( $calc );
		// Before PHP 8.4, round() takes 15.149999999999999 for 15.15 and gives 15.2 instead of 15.1: the reference values come from a later PHP.
		$delta = ( PHP_VERSION_ID < 80400 && 'compute_steadman' === $fn ) ? 0.1 + 1e-6 : 1e-6;
		$this->assertEqualsWithDelta( $golden[ $fn ], $now[ $fn ], $delta, "$fn differs from 3.8.13" );
	}
}
