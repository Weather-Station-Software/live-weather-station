<?php
/**
 * Every type of chart is drawn, with its data and without PHP error, when the station has a history.
 */
use PHPUnit\Framework\Attributes\DataProvider;
use WeatherStation\System\Plugin\Activator;

class GraphTypesTest extends WP_UnitTestCase {

	const STATION = '70:ee:50:00:00:09';
	const MODULES = array(
		'out'  => array( '02:00:00:00:00:09', 'NAModule1' ),
		'wind' => array( '06:00:00:00:00:09', 'NAModule2' ),
		'rain' => array( '05:00:00:00:00:09', 'NAModule3' ),
	);
	const MONTH   = ' periodtype="fixed-month" periodvalue="2025-07-01:2025-07-31"';

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		do_action( 'init' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		global $wpdb;
		$prefix = $wpdb->prefix . 'live_weather_station_';
		$wpdb->query( "DELETE FROM {$prefix}measurements_day" );
		$wpdb->query( "DELETE FROM {$prefix}measurements_year" );
		$wpdb->insert( $prefix . 'stations', array( 'station_id' => self::STATION, 'station_type' => 1, 'station_name' => 'Example', 'loc_city' => 'Example', 'loc_country_code' => 'FR', 'loc_timezone' => 'Europe/Paris', 'loc_latitude' => '45.7', 'loc_longitude' => '-0.33', 'loc_altitude' => '30' ) );
		$rows  = array();
		$today = new DateTime( 'today', new DateTimeZone( 'Europe/Paris' ) );
		for ( $i = 0; $i < 24; $i++ ) {
			$when = ( clone $today )->modify( "+$i hours" )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
			foreach ( array( array( 'out', 'temperature', 10 + $i / 3 ), array( 'out', 'humidity', 80 - $i ), array( 'wind', 'windangle', $i * 15 ), array( 'wind', 'gustangle', $i * 14 ), array( 'wind', 'windstrength', 5 + $i ) ) as $m ) {
				$rows[] = $wpdb->prepare( '(%s,%s,%s,%s,%s,%f)', $when, self::STATION, self::MODULES[ $m[0] ][0], self::MODULES[ $m[0] ][1], $m[1], $m[2] );
			}
		}
		$wpdb->query( "INSERT INTO {$prefix}measurements_day (timestamp,device_id,module_id,module_type,measure_type,measure_value) VALUES " . implode( ',', $rows ) );
		$rows = array();
		foreach ( array( '2024', '2025' ) as $year ) {
			for ( $day = 1; $day <= 31; $day++ ) {
				foreach ( array( array( 'out', 'temperature', array( 'min' => 10, 'max' => 25, 'avg' => 17 + $day % 4, 'med' => 18 ) ), array( 'wind', 'windstrength', array( 'min' => 2, 'max' => 30, 'avg' => 12 ) ), array( 'rain', 'rain_day_aggregated', array( 'agg' => $day % 5 ) ) ) as $m ) {
					foreach ( $m[2] as $set => $value ) {
						$rows[] = $wpdb->prepare( '(%s,%s,%s,%s,%s,%s,%f)', sprintf( '%s-07-%02d', $year, $day ), self::STATION, self::MODULES[ $m[0] ][0], self::MODULES[ $m[0] ][1], $m[1], $set, $value );
					}
				}
			}
		}
		$wpdb->query( "INSERT INTO {$prefix}measurements_year (timestamp,device_id,module_id,module_type,measure_type,measure_set,measure_value) VALUES " . implode( ',', $rows ) );
	}

	private static function series( $n, $module, $measurement, $line_mode = 'line', $dot_style = 'none' ) {
		return " device_id_$n=\"" . self::STATION . "\" module_id_$n=\"" . self::MODULES[ $module ][0] . "\" measurement_$n=\"$measurement\" line_mode_$n=\"$line_mode\" dot_style_$n=\"$dot_style\" line_style_$n=\"solid\" line_size_$n=\"regular\"";
	}

	private static function graph( $mode, $type, $series, $interpolation = 'linear' ) {
		return "[live-weather-station-graph mode=\"$mode\" type=\"$type\" data=\"inline\" cache=\"no_cache\" color=\"Blues\" interpolation=\"$interpolation\"$series]";
	}

	private static function comparison( $periods, $periodtype = 'fixed-month' ) {
		$series = '';
		foreach ( $periods as $i => $period ) {
			$n       = $i + 1;
			$series .= " set_$n=\"avg\" period_$n=\"$period\" line_mode_$n=\"line\" dot_style_$n=\"none\" line_style_$n=\"solid\" line_size_$n=\"regular\"";
		}
		return '[live-weather-station-ltgraph mode="climat" type="lines" data="inline" cache="no_cache" color="Blues" device_id="' . self::STATION . '" module_id="' . self::MODULES['out'][0] . '" measurement="temperature" periodtype="' . $periodtype . '"' . $series . ']';
	}

	public static function charts() {
		$wind = self::series( 1, 'wind', 'windangle', '8s', 'res-10' ) . self::series( 2, 'wind', 'windstrength', 'color-step-4' );
		$temp = self::series( 1, 'out', 'avg|med:temperature' );
		return array(
			'line'                 => array( self::graph( 'daily', 'line', self::series( 1, 'out', 'temperature' ) ) ),
			'lines'                => array( self::graph( 'daily', 'lines', self::series( 1, 'out', 'temperature' ) . self::series( 2, 'out', 'humidity' ) ) ),
			'double line'          => array( self::graph( 'daily', 'doubleline', self::series( 1, 'out', 'temperature' ) . self::series( 2, 'out', 'humidity' ) ) ),
			'angular stream'       => array( self::graph( 'daily', 'astream', $wind ) ),
			'wind rose'            => array( self::graph( 'daily', 'windrose', $wind ) ),
			'distribution radar'   => array( self::graph( 'daily', 'distributionrc', self::series( 1, 'wind', 'windangle', '8s', 'res-10' ) . self::series( 2, 'wind', 'gustangle', '8s', 'res-10' ) ) ),
			'value radar'          => array( self::graph( 'daily', 'valuerc', self::series( 1, 'wind', 'windangle', '8s', 'res-10' ) . self::series( 2, 'wind', 'windstrength' ) ) ),
			'bar'                  => array( self::graph( 'yearly', 'bar', self::MONTH . self::series( 1, 'rain', 'agg:rain_day_aggregated' ) ) ),
			'bars'                 => array( self::graph( 'yearly', 'bars', self::MONTH . self::series( 1, 'out', 'min:temperature' ) . self::series( 2, 'out', 'max:temperature' ) ) ),
			'line and bar'         => array( self::graph( 'yearly', 'bcline', self::MONTH . self::series( 1, 'out', 'avg:temperature' ) . self::series( 2, 'rain', 'agg:rain_day_aggregated' ) ) ),
			'stacked areas'        => array( self::graph( 'yearly', 'sareas', self::MONTH . self::series( 1, 'wind', 'min:windstrength' ) . self::series( 2, 'wind', 'max:windstrength' ) ) ),
			'candlestick'          => array( self::graph( 'yearly', 'cstick', self::MONTH . $temp ) ),
			'climate candlestick'  => array( self::graph( 'climat', 'ccstick', ' periodtype="aggregated-month" periodvalue="2024-07-01:2025-07-31"' . $temp ) ),
			'calendar'             => array( self::graph( 'yearly', 'calendarhm', self::MONTH . self::series( 1, 'out', 'avg:temperature' ), 'color-step-6' ) ),
			'comparison of months' => array( self::comparison( array( '2024-07-01:2024-07-31', '2025-07-01:2025-07-31' ) ) ),
			'radial'               => array( '[live-weather-station-radial mode="climat" type="radial" data="inline" cache="no_cache" device_id="' . self::STATION . '" periodtype="fixed-year" period="2025-01-01:2025-12-31"]' ),
		);
	}

	private function render( $shortcode, &$errors ) {
		$errors = array();
		set_error_handler(
			static function ( $no, $str, $file, $line ) use ( &$errors ) {
				$errors[] = "$str ($file:$line)";
				return true;
			}
		);
		try {
			return do_shortcode( $shortcode );
		} finally {
			restore_error_handler();
		}
	}

	#[DataProvider( 'charts' )]
	public function test_chart_is_drawn_with_its_data( $shortcode ) {
		$html = $this->render( $shortcode, $errors );
		$this->assertSame( array(), $errors );
		$this->assertStringContainsString( 'lws-module-chart', $html, substr( $html, 0, 200 ) );
		$this->assertMatchesRegularExpression( '/var data\w+\s*=\s*[\[{].*\d/', $html );
	}

	/**
	 * The first of the month, just after midnight for the station, is still the previous month in UTC.
	 * The clock is the real one, so the station is on the time zone the furthest ahead of UTC.
	 */
	public function test_month_title_is_the_month_of_the_station() {
		global $wpdb;
		$wpdb->update( $wpdb->prefix . 'live_weather_station_stations', array( 'loc_timezone' => 'Pacific/Kiritimati' ), array( 'station_id' => self::STATION ) );
		$charts = self::charts();
		foreach ( array( 'bar', 'bars', 'line and bar', 'stacked areas', 'candlestick' ) as $chart ) {
			$html = $this->render( str_replace( ' color=', ' label="generic" color=', $charts[ $chart ][0] ), $errors );
			$this->assertSame( array(), $errors );
			$this->assertStringContainsString( 'July 2025', $html, $chart );
			$this->assertStringNotContainsString( 'June 2025', $html, $chart );
		}
	}

	public function test_comparison_keeps_every_period() {
		$html = $this->render( self::comparison( array( '2024-07-01:2024-07-31', '2025-07-01:2025-07-31' ) ), $errors );
		$this->assertSame( 2, substr_count( $html, '"key":' ) );
		$this->assertStringContainsString( '2024, July', $html );
		$this->assertStringContainsString( '2025, July', $html );
	}

	public static function unusable_periods() {
		return array(
			'no date'         => array( 'none' ),
			'sliding period'  => array( 'month-1' ),
			'impossible date' => array( '2025-02-31:2025-03-31' ),
			'too long'        => array( '1000-01-01:2025-12-31' ),
		);
	}

	#[DataProvider( 'unusable_periods' )]
	public function test_comparison_refuses_an_unusable_period( $period ) {
		$html = $this->render( self::comparison( array( '2024-07-01:2024-07-31', $period ) ), $errors );
		$this->assertSame( array(), $errors );
		$this->assertStringNotContainsString( 'lws-module-chart', $html );
	}

	public function test_radial_of_a_station_without_history_has_no_data() {
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->prefix}live_weather_station_measurements_year" );
		$html = $this->render( '[live-weather-station-radial mode="yearly" type="radial" data="inline" cache="no_cache" device_id="' . self::STATION . '" periodtype="fixed-year" period="2025-01-01:2025-12-31"]', $errors );
		$this->assertSame( 'No data to display', $html );
		$html = $this->render( '[live-weather-station-radial mode="yearly" type="radial" data="inline" cache="no_cache" device_id="00:00:00:00:00:00" periodtype="fixed-year" period="2025-01-01:2025-12-31"]', $errors );
		$this->assertStringContainsString( 'Malformed shortcode', $html );
	}
}
