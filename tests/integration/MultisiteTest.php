<?php
/**
 * The rules of a network: the files and the network of the server belong to the network administrator.
 *
 * Run with: lerd composer test:multisite
 */

use PHPUnit\Framework\Attributes\Group;
use WeatherStation\SDK\Generic\Fetcher\FileGetContentsFetcher;

#[Group('ms-required')]
class MultisiteTest extends WP_UnitTestCase {

	private $site_admin;
	private $super_admin;
	private $sub_site;

	public function set_up() {
		parent::set_up();
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only: lerd composer test:multisite' );
		}
		WeatherStation\System\Plugin\Activator::activate( false );
		class_exists( 'WeatherStation\SDK\Generic\FileClient' );
		$this->super_admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		grant_super_admin( $this->super_admin );
		$this->site_admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$this->sub_site   = self::factory()->blog->create( array( 'user_id' => $this->super_admin ) );
		add_user_to_blog( $this->sub_site, $this->site_admin, 'administrator' );
	}

	public function tear_down() {
		if ( is_multisite() ) {
			restore_current_blog();
		}
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	private function allowed( $url ) {
		try {
			FileGetContentsFetcher::validate( $url );
			return true;
		} catch ( \Exception $e ) {
			return false;
		}
	}

	private function import_allowed( $stations ) {
		$method = new ReflectionMethod( 'WeatherStation\System\Plugin\Admin', 'imported_local_files_allowed' );
		return $method->invoke( null, $stations );
	}

	public function test_a_site_admin_reaches_public_addresses_only() {
		switch_to_blog( $this->sub_site );
		wp_set_current_user( $this->site_admin );
		$this->assertFalse( $this->allowed( 'http://127.0.0.1/clientraw.txt' ) );
		$this->assertFalse( $this->allowed( 'http://192.168.1.20/clientraw.txt' ) );
		$this->assertFalse( $this->allowed( 'ftp://10.0.0.5/realtime.txt' ) );
		$this->assertFalse( $this->allowed( __FILE__ ) );
		$this->assertTrue( $this->allowed( 'http://93.184.215.14/clientraw.txt' ) );
	}

	public function test_the_network_admin_reaches_the_server_network() {
		switch_to_blog( $this->sub_site );
		wp_set_current_user( $this->super_admin );
		$this->assertTrue( $this->allowed( 'http://192.168.1.20/clientraw.txt' ) );
		$this->assertTrue( $this->allowed( 'ftp://10.0.0.5/realtime.txt' ) );
	}

	public function test_the_collection_of_a_site_keeps_the_rule() {
		wp_set_current_user( 0 );
		switch_to_blog( $this->sub_site );
		$this->assertFalse( $this->allowed( 'http://192.168.1.20/clientraw.txt' ) );
		$open = function () {
			return true;
		};
		add_filter( 'live_weather_station_sites_reach_server_network', $open );
		$this->assertTrue( $this->allowed( 'http://192.168.1.20/clientraw.txt' ) );
		remove_filter( 'live_weather_station_sites_reach_server_network', $open );
		restore_current_blog();
		$this->assertTrue( is_main_site() );
		$this->assertTrue( $this->allowed( 'http://192.168.1.20/clientraw.txt' ) );
	}

	public function test_a_site_admin_cannot_import_a_station_of_the_server() {
		switch_to_blog( $this->sub_site );
		wp_set_current_user( $this->site_admin );
		$local   = array( 'station_type' => LIVE_WEATHER_STATION_RAW_SID, 'connection_type' => 1, 'service_id' => '/var/www/clientraw.txt' );
		$private = array( 'station_type' => LIVE_WEATHER_STATION_RAW_SID, 'connection_type' => 2, 'service_id' => '192.168.1.20/clientraw.txt' );
		$public  = array( 'station_type' => LIVE_WEATHER_STATION_RAW_SID, 'connection_type' => 2, 'service_id' => '93.184.215.14/clientraw.txt' );
		$this->assertFalse( $this->import_allowed( array( $local ) ) );
		$this->assertFalse( $this->import_allowed( array( $private ) ) );
		$this->assertTrue( $this->import_allowed( array( $public ) ) );
		wp_set_current_user( $this->super_admin );
		$this->assertTrue( $this->import_allowed( array( $local, $private ) ) );
	}

	public function test_upper_case_keys_do_not_escape_the_import_rule() {
		// The tables of the plugin exist on the main site of the tests: the keys are read against them.
		$rows = WeatherStation\System\Plugin\Admin::canonical_table_rows(
			'live_weather_station_stations',
			array( array( 'STATION_TYPE' => LIVE_WEATHER_STATION_RAW_SID, 'Connection_Type' => 1, 'SERVICE_ID' => '/var/www/clientraw.txt' ) )
		);
		$this->assertIsArray( $rows );
		switch_to_blog( $this->sub_site );
		wp_set_current_user( $this->site_admin );
		$this->assertFalse( $this->import_allowed( $rows ) );
	}
}
