<?php
/**
 * The help links (#293): the website for the handbook, the WordPress.org forum for the support, since the forum of the
 * website is closed.
 */
use WeatherStation\System\Help\InlineHelp;

class HelpLinksTest extends WP_UnitTestCase {

	public function test_support_goes_to_wordpress_org() {
		$this->assertSame( 'https://wordpress.org/support/plugin/live-weather-station/', InlineHelp::url( 18 ) );
		$sidebar = InlineHelp::get_standard_help_sidebar();
		$this->assertStringContainsString( 'href="https://wordpress.org/support/plugin/live-weather-station/"', $sidebar );
		$this->assertStringNotContainsString( 'station.software/community/', $sidebar );
	}

	public function test_handbook_links_stay_on_the_website() {
		$this->assertSame( 'https://weather.station.software/handbook/', InlineHelp::url( 17 ) );
		$this->assertStringContainsString( 'href="https://weather.station.software/handbook/settings/history/#compiled-data"', InlineHelp::get( 6, '%s', 'x' ) );
		$this->assertSame( 'https://weather.station.software/', InlineHelp::url( 999 ) );
	}
}
