<?php
/**
 * The maintenance buttons which delete something send a form with their own nonce: no link of the page does it.
 */
class MaintenanceFormsTest extends WP_UnitTestCase {

	public function test_deletions_are_sent_by_a_form() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		live_weather_station_font_awesome();
		ob_start();
		include LIVE_WEATHER_STATION_ADMIN_DIR . 'partials/SettingsMaintenance.php';
		$html = ob_get_clean();
		foreach ( array( 'purge-data', 'sync-data', 'reset-cache', 'purge-log' ) as $action ) {
			$this->assertMatchesRegularExpression( '~<form method="post" id="lws-maintenance-' . $action . '" action="[^"]*action=' . $action . '[^"]*"><input type="hidden" name="_wpnonce" value="\w+"~', $html );
			$this->assertStringContainsString( 'form="lws-maintenance-' . $action . '"', $html );
			$this->assertDoesNotMatchRegularExpression( '~<a [^>]*action=' . $action . '~', $html );
		}
	}
}
