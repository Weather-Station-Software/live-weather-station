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

	public function test_import_cleans_the_text_of_the_rows() {
		$rows = LwsTestDb::get_stations_table( true );
		$rows[0]['station_name'] = '<script>alert(1)</script>Home  station';
		$this->assertTrue( LwsTestDb::set_stations_table( $rows ) );
		$after = LwsTestDb::get_stations_table( true );
		$this->assertSame( 'Home station', $after[0]['station_name'] );
		$this->assertSame( 'owm-secret', $after[0]['owm_password'] );
	}

	public function test_failed_import_keeps_the_former_stations() {
		$rows                    = LwsTestDb::get_stations_table( true );
		$rows[1]                 = $rows[0];
		$rows[1]['station_id']   = 'xx:xx:xx:xx:xx:99';
		$rows[1]['station_name'] = 'Refused by the database';
		$before                  = LwsTestDb::get_stations_table( true );
		// The database refuses the write of the second row.
		$fail = function ( $sql ) {
			return false !== strpos( $sql, 'Refused by the database' ) ? 'SELECT * FROM lws_table_which_does_not_exist' : $sql;
		};
		add_filter( 'query', $fail );
		global $wpdb;
		$wpdb->suppress_errors( true );
		$result = LwsTestDb::set_stations_table( $rows );
		$wpdb->suppress_errors( false );
		remove_filter( 'query', $fail );
		$this->assertFalse( $result );
		$this->assertEquals( $before, LwsTestDb::get_stations_table( true ) );
	}

	public function test_import_ignores_the_connection_flags() {
		delete_option( 'live_weather_station_netatmo_connected' );
		LwsTestOptions::set_all_options( array( 'live_weather_station_netatmo_connected' => '1' ) );
		$this->assertEmpty( get_option( 'live_weather_station_netatmo_connected' ) );
	}

	public function test_import_refuses_values_out_of_the_choices() {
		update_option( 'live_weather_station_w_text_shadow_position', 'top-left' );
		LwsTestOptions::set_all_options(
			array(
				'live_weather_station_w_text_shadow_position' => 'url(javascript:x)',
				'live_weather_station_w_box_shadow_length'    => 'faraway',
			)
		);
		$this->assertSame( 'top-left', get_option( 'live_weather_station_w_text_shadow_position' ) );
		$this->assertSame( 'faraway', get_option( 'live_weather_station_w_box_shadow_length' ) );
	}
}
