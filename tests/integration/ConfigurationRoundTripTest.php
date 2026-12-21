<?php
/**
 * Configuration export and import: what goes out comes back unchanged, and credentials
 * only leave the site when they are explicitly requested.
 */

use WeatherStation\System\Plugin\Activator;

class LwsTestDb {
	use \WeatherStation\DB\Query;
}

class LwsTestOptions {
	use \WeatherStation\System\Options\Handling;
}

class ConfigurationRoundTripTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		global $wpdb;
		$table = $wpdb->prefix . LwsTestDb::live_weather_station_stations_table();
		$wpdb->query( "DELETE FROM $table" );
		$wpdb->insert(
			$table,
			array(
				'station_id'   => 'xx:xx:xx:xx:xx:01',
				'station_name' => 'Roundtrip station',
				'station_type' => 1,
				'service_id'   => 'file://user:secret@example.org/realtime.txt',
				'owm_user'     => 'owm-user',
				'owm_password' => 'owm-secret',
				'loc_city'     => 'Lyon',
			)
		);
	}

	public function test_export_strips_credentials_by_default() {
		$rows = LwsTestDb::get_stations_table( false );
		$this->assertCount( 1, $rows );
		$this->assertArrayNotHasKey( 'owm_password', $rows[0] );
		$this->assertArrayNotHasKey( 'owm_user', $rows[0] );
		$this->assertSame( 'file://example.org/realtime.txt', $rows[0]['service_id'] );
	}

	public function test_export_keeps_credentials_when_asked() {
		$rows = LwsTestDb::get_stations_table( true );
		$this->assertSame( 'owm-secret', $rows[0]['owm_password'] );
		$this->assertSame( 'file://user:secret@example.org/realtime.txt', $rows[0]['service_id'] );
	}

	public function test_weatherlink_service_id_keeps_only_its_identifier() {
		$sep = LIVE_WEATHER_STATION_SERVICE_SEPARATOR;
		$this->assertSame( 'id' . $sep . $sep, LwsTestDb::strip_service_credentials( 'id' . $sep . 'token' . $sep . 'pwd' ) );
	}

	public function test_stations_round_trip_unchanged() {
		$before = LwsTestDb::get_stations_table( true );
		$this->assertTrue( LwsTestDb::validate_table_rows( LwsTestDb::live_weather_station_stations_table(), $before ) );
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . LwsTestDb::live_weather_station_stations_table() );
		$this->assertTrue( (bool) LwsTestDb::set_stations_table( $before ) );
		$this->assertEquals( $before, LwsTestDb::get_stations_table( true ) );
	}

	public function test_settings_round_trip_unchanged() {
		$before = LwsTestOptions::get_all_options( true );
		$this->assertNotEmpty( $before );
		LwsTestOptions::set_all_options( $before );
		$this->assertEquals( $before, LwsTestOptions::get_all_options( true ) );
	}

	public function test_import_rejects_rows_with_unknown_columns() {
		$rows = LwsTestDb::get_stations_table( true );
		$rows[0]['not_a_column'] = 'x';
		$this->assertFalse( LwsTestDb::validate_table_rows( LwsTestDb::live_weather_station_stations_table(), $rows ) );
	}
}
