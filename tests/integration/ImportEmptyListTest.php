<?php
/**
 * With no file to import, the import form says where to add one and links to it (#76): the Files screen in
 * extended mode, the general settings (where the extended mode is turned on) in simplified mode, because the Files
 * screen is not registered then.
 */
class ImportEmptyListTest extends WP_UnitTestCase {

	private function render() {
		$show_files = true;
		$ndjson     = array();
		ob_start();
		include LIVE_WEATHER_STATION_ADMIN_DIR . 'partials/ChooseFormat.php';
		return ob_get_clean();
	}

	public function tearDown(): void {
		delete_option( 'live_weather_station_advanced_mode' );
		parent::tearDown();
	}

	public function test_extended_mode_links_to_the_files_screen() {
		update_option( 'live_weather_station_advanced_mode', 1 );
		$html = $this->render();
		$this->assertStringContainsString( 'disabled', $html );
		$this->assertStringContainsString( 'href="' . esc_url( live_weather_station_get_admin_page_url( 'lws-files' ) ) . '"', $html );
	}

	public function test_simplified_mode_links_to_the_settings() {
		update_option( 'live_weather_station_advanced_mode', 0 );
		$html = $this->render();
		$this->assertStringNotContainsString( 'page=lws-files', $html );
		$this->assertStringContainsString( 'href="' . esc_url( live_weather_station_get_admin_page_url( 'lws-settings' ) ) . '"', $html );
	}
}
