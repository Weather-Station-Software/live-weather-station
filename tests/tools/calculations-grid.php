<?php
/**
 * Shared input grid and runner for the calculation characterization tests.
 *
 * Used by tests/tools/make-golden-calculations.php (to record what 3.8.13 returned)
 * and by tests/unit/CalculationsTest.php (to compare the current code with it).
 */

/**
 * Inputs for each compute_* function, as lists of argument lists.
 *
 * @return array<string, array<int, array<int, float|int|bool>>>
 */
function lws_calculations_grid() {
	$t   = array( -20, -5, 0, 10, 20, 30, 38 );
	$h   = array( 10, 40, 70, 95 );
	$p   = array( 98000, 101325, 103000 );
	$w   = array( 0, 10, 30, 60 );
	$dew = array( -10, 5, 15, 25 );
	$th  = array();
	$tp  = array();
	$tph = array();
	$tw  = array();
	$td  = array();
	foreach ( $t as $a ) {
		foreach ( $h as $b ) {
			$th[] = array( $a, $b );
			foreach ( $p as $c ) {
				$tph[] = array( $a, $c, $b );
			}
		}
		foreach ( $p as $c ) {
			$tp[] = array( $a, $c );
		}
		foreach ( $w as $c ) {
			$tw[] = array( $a, $c );
		}
		foreach ( $dew as $c ) {
			$td[] = array( $a, $c );
		}
	}
	$thw = array();
	foreach ( $th as $x ) {
		foreach ( $w as $c ) {
			$thw[] = array( $x[0], $x[1], $c );
		}
	}
	$health = array();
	foreach ( array( 15, 21, 28 ) as $a ) {
		foreach ( array( 25, 50, 80 ) as $b ) {
			foreach ( array( 400, 1200, 3000 ) as $c ) {
				foreach ( array( 30, 60, 90 ) as $d ) {
					$health[] = array( $a, $b, $c, $d );
				}
			}
		}
	}
	$zambretti = array();
	foreach ( array( 97000, 100000, 102500 ) as $a ) {
		foreach ( array( 'down', 'stable', 'up' ) as $b ) {
			foreach ( array( 0, 90, 180, 270 ) as $c ) {
				$zambretti[] = array( $a, $b, $c );
			}
		}
	}
	return array(
		'compute_zambretti_forecast'              => $zambretti,
		'compute_partial_vapor_pressure'          => $th,
		'compute_saturation_vapor_pressure'       => array_map( static fn( $a ) => array( $a ), $t ),
		'compute_partial_absolute_humidity'       => $tph,
		'compute_saturation_absolute_humidity'    => $tp,
		'compute_specific_enthalpy'               => $tph,
		'compute_air_density'                     => $tph,
		'compute_emc'                             => $th,
		'compute_wet_bulb'                        => $th,
		'compute_delta_t'                         => $th,
		'compute_potential_temperature'           => $tp,
		'compute_equivalent_temperature'          => $tp,
		'compute_equivalent_potential_temperature' => $tp,
		'compute_density_altitude'                => $tph,
		'compute_pressure_altitude'               => array_map( static fn( $a ) => array( $a ), $p ),
		'compute_cbi'                             => $th,
		'compute_dew_point'                       => $th,
		'compute_frost_point'                     => $td,
		'compute_heat_index'                      => $th,
		'compute_humidex'                         => $td,
		'compute_wind_chill'                      => $tw,
		'compute_steadman'                        => $thw,
		'compute_summer_simmer'                   => $th,
		'compute_cloud_ceiling'                   => $td,
		'compute_health_index'                    => $health,
	);
}

/**
 * Runs every function of the grid on an object that uses the Utilities trait.
 *
 * @param object $calc Object exposing the protected compute_* methods through call().
 * @return array<string, array<int, mixed>> Results, or 'error: …' when a call fails.
 */
function lws_calculations_run( $calc ) {
	$out = array();
	foreach ( lws_calculations_grid() as $fn => $calls ) {
		foreach ( $calls as $args ) {
			try {
				$r = $calc->call( $fn, $args );
				if ( is_float( $r ) ) {
					$r = round( $r, 6 );
				}
			} catch ( Throwable $e ) {
				$r = 'error: ' . get_class( $e );
			}
			$out[ $fn ][] = $r;
		}
	}
	return $out;
}
