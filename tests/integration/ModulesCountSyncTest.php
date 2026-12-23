<?php
/**
 * The count of modules of the stations is written only when it changed.
 */

use WeatherStation\System\Plugin\Activator;

class LwsModulesDb {
	use \WeatherStation\DB\Query;

	public static $modules = array();

	protected function get_operational_modules_list() {
		return self::$modules;
	}

	public function sync() {
		$this->synchronize_modules_count();
	}
}

class ModulesCountSyncTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		global $wpdb;
		$table = $wpdb->prefix . LwsModulesDb::live_weather_station_stations_table();
		$wpdb->query( "DELETE FROM $table" );
		$wpdb->insert(
			$table,
			array(
				'station_id'   => 'xx:xx:xx:xx:xx:02',
				'station_name' => 'Modules station',
				'station_type' => 1,
				'comp_bas'     => 1,
				'comp_ext'     => 1,
			)
		);
		LwsModulesDb::$modules = array(
			'xx:xx:xx:xx:xx:02' => array( 'comp_bas' => 1, 'comp_ext' => 1, 'comp_int' => 0, 'comp_xtd' => 0, 'comp_vrt' => 0 ),
		);
	}

	private function count_writes() {
		$writes = 0;
		$filter = function ( $sql ) use ( &$writes ) {
			if ( preg_match( '/^\s*(REPLACE|UPDATE|INSERT)\b/i', $sql ) && false !== stripos( $sql, 'stations' ) ) {
				$writes++;
			}
			return $sql;
		};
		add_filter( 'query', $filter );
		( new LwsModulesDb() )->sync();
		remove_filter( 'query', $filter );
		return $writes;
	}

	public function test_nothing_is_written_when_the_counts_are_the_same() {
		$this->assertSame( 0, $this->count_writes() );
	}

	public function test_a_changed_count_is_written() {
		LwsModulesDb::$modules['xx:xx:xx:xx:xx:02']['comp_ext'] = 3;
		$this->assertGreaterThan( 0, $this->count_writes() );
		global $wpdb;
		$value = $wpdb->get_var( 'SELECT comp_ext FROM ' . $wpdb->prefix . LwsModulesDb::live_weather_station_stations_table() . " WHERE station_id='xx:xx:xx:xx:xx:02'" );
		$this->assertSame( '3', $value );
	}
}
