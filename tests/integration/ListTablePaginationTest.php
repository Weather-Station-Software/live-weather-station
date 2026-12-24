<?php
/**
 * The pagination of the plugin list tables: an empty list has no page to go to, so it offers no
 * link to a next or a last page (they used to point to paged=0).
 */
use WeatherStation\UI\ListTable\Base;

class ListTablePaginationTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		set_current_screen( 'dashboard' );
		$_SERVER['HTTP_HOST']   = 'example.org';
		$_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=lws-maps';
	}

	public function tear_down() {
		unset( $_REQUEST['paged'] );
		parent::tear_down();
	}

	private function pagination( $total_items, $per_page ) {
		$table = new Base( array( 'plural' => 'maps', 'singular' => 'map' ) );
		$table->set_pagination_args( array( 'total_items' => $total_items, 'per_page' => $per_page, 'total_pages' => ceil( $total_items / $per_page ) ) );
		ob_start();
		$table->pagination( 'top' );
		return (string) ob_get_clean();
	}

	public function test_empty_list_has_no_link_to_another_page() {
		$html = $this->pagination( 0, 20 );
		$this->assertStringNotContainsString( 'paged=0', $html );
		$this->assertStringNotContainsString( 'next-page', $html );
		$this->assertStringNotContainsString( 'last-page', $html );
	}

	public function test_first_of_three_pages_links_to_the_next_and_the_last() {
		$html = $this->pagination( 50, 20 );
		$this->assertStringContainsString( 'paged=2', $html );
		$this->assertStringContainsString( 'paged=3', $html );
		$this->assertStringNotContainsString( 'first-page', $html );
	}
}
