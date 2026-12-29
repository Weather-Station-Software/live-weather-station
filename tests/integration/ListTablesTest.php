<?php
/**
 * The tables of the admin are lists of WordPress (WP_List_Table): they get its fixes and its accessibility.
 */

use WeatherStation\System\Plugin\Activator;

class ListTablesTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		Activator::activate( false );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		live_weather_station_font_awesome();
		set_current_screen( 'dashboard' );
		$_SERVER['HTTP_HOST']   = 'example.org';
		$_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=lws-stations';
	}

	public function tear_down() {
		set_current_screen( 'front' );
		parent::tear_down();
	}

	private function render( $name ) {
		$class = 'WeatherStation\UI\ListTable\\' . $name;
		$table = new $class();
		$this->assertInstanceOf( WP_List_Table::class, $table );
		$table->prepare_items();
		ob_start();
		$table->display();
		return (string) ob_get_clean();
	}

	public static function names() {
		return array( array( 'Stations' ), array( 'Maps' ), array( 'Log' ), array( 'File' ), array( 'Tasks' ), array( 'ColorSchemes' ) );
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'names' )]
	public function test_every_table_is_displayed_by_wordpress( $name ) {
		$html = $this->render( $name );
		$this->assertStringContainsString( 'wp-list-table', $html );
		$this->assertStringContainsString( '<tbody id="the-list"', $html );
	}

	public static function unpaged() {
		return array( array( 'Tasks' ), array( 'ColorSchemes' ) );
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'unpaged' )]
	public function test_a_table_on_one_page_gives_its_number_of_rows( $name ) {
		$html = $this->render( $name );
		$rows = substr_count( $html, '<tr' ) - 2;
		$this->assertGreaterThan( 1, $rows );
		$this->assertStringContainsString( '<span class="displaying-num">' . $rows . ' items</span>', $html );
	}

	public function test_the_sort_order_is_announced() {
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'live_weather_station_stations' );
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_stations', array( 'station_id' => 'test-table', 'station_type' => LIVE_WEATHER_STATION_REAL_SID, 'station_name' => 'Table station', 'loc_timezone' => 'Europe/Paris' ) );
		$guid            = $wpdb->insert_id;
		$_GET['orderby'] = 'station_name';
		$_GET['order']   = 'desc';
		$html = $this->render( 'Stations' );
		unset( $_GET['orderby'], $_GET['order'] );
		$this->assertStringContainsString( 'Table station', $html );
		$this->assertStringContainsString( 'aria-sort="descending"', $html );
		$this->assertStringContainsString( 'column-primary', $html );
		$this->assertSame( 1, substr_count( $html, 'toggle-row' ) );
		// The name and the View link open the same address.
		$this->assertSame( 2, substr_count( $html, 'tab=view&service=station&id=' . $guid . '"' ) );
	}
}
