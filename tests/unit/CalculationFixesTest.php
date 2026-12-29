<?php
/**
 * Calculations whose result was proven wrong in 3.8.13 and fixed in 4.0.0 (the other results stay
 * pinned to 3.8.13 by CalculationsTest).
 */
class CalculationFixesTest extends WP_UnitTestCase {

	private function calc() {
		return new class() {
			use \WeatherStation\SDK\Generic\Plugin\Common\Utilities;
			public function call( $fn, ...$args ) {
				return $this->$fn( ...$args );
			}
		};
	}

	/**
	 * Wood Handbook, table of the equilibrium moisture content: 6.3 % (30 % humidity), 9.2 %
	 * (50 %) and 16.0 % (80 %) at 70 F, that is 21.1 C.
	 */
	public function test_emc_matches_the_wood_handbook() {
		$c = $this->calc();
		$this->assertEqualsWithDelta( 6.3, $c->call( 'compute_emc', 21.1, 30 ), 0.15 );
		$this->assertEqualsWithDelta( 9.2, $c->call( 'compute_emc', 21.1, 50 ), 0.1 );
		$this->assertEqualsWithDelta( 16.0, $c->call( 'compute_emc', 21.1, 80 ), 0.1 );
	}

	public function test_a_dangerous_humidex_lowers_the_health_index() {
		$c = $this->calc();
		// 38 C and 80 % humidity: humidex far above 50, it used to give a perfect index of 100.
		$hot = $c->call( 'compute_health_index', 38, 80, 600, 30 );
		$this->assertSame( -100, $hot['hi_humidex'] );
		$this->assertLessThan( 50, $hot['health_idx'] );
		$mild = $c->call( 'compute_health_index', 19, 52, 600, 30 );
		$this->assertGreaterThan( 80, $mild['health_idx'] );
	}

	public function test_period_list_ends_when_the_oldest_date_is_in_the_future() {
		$t = new class() {
			use \WeatherStation\Data\DateTime\Conversion;
		};
		$station = array( 'loc_timezone' => 'Europe/Paris', 'loc_latitude' => 45.0 );
		$past    = $t->get_period_values( $station, gmdate( 'Y-m-d', strtotime( '-14 months' ) ) );
		$future  = $t->get_period_values( $station, gmdate( 'Y-m-d', strtotime( '+3 years' ) ) );
		$months  = static function ( $list ) {
			foreach ( $list as $item ) {
				if ( 'fixed-month' === $item[0] ) {
					return $item[1];
				}
			}
			return array();
		};
		$this->assertCount( 15, $months( $past ) );
		$this->assertCount( 1, $months( $future ) );
	}

	public function test_stickertags_twelve_hour_clock() {
		$c = new class() {
			use \WeatherStation\SDK\Stickertags\Plugin\StationClient;
			public function hhmm( $t ) {
				return $this->normalize_clock_time( $t );
			}
		};
		$this->assertSame( '00:15', $c->hhmm( '12:15 am' ) );
		$this->assertSame( '12:15', $c->hhmm( '12:15 pm' ) );
		$this->assertSame( '09:05', $c->hhmm( ' 9:05 am' ) );
		$this->assertSame( '21:45', $c->hhmm( '9:45pm' ) );
		$this->assertSame( '21:45', $c->hhmm( '21:45' ) );
		$this->assertSame( '00:00', $c->hhmm( '12:00 AM' ) );
	}

	public function test_realtime_refuses_a_text_wind_field() {
		$c = new class() {
			use \WeatherStation\SDK\Realtime\Plugin\StationClient;
		};
		$line = trim( file_get_contents( dirname( __DIR__ ) . '/fixtures/realtime.txt' ) );
		$error = '';
		$this->assertIsArray( $c->explode_data( $line, $error ) );
		foreach ( array( 5, 7, 40 ) as $field ) {
			$fields           = explode( ' ', $line );
			$fields[ $field ] = 'NNW';
			$this->assertFalse( $c->explode_data( implode( ' ', $fields ), $error ), "field $field" );
			$this->assertStringContainsString( 'Field ' . ( $field + 1 ), $error );
		}
	}
}
