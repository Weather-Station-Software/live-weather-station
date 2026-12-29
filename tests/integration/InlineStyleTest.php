<?php
/**
 * The CSS of the widgets, graphs and maps goes to the WordPress style queue while a page is built, instead of a
 * <style> block in the body that fails the W3C validation (#74). Where nothing would print the queue, the <style>
 * block is kept.
 */
class InlineStyleTest extends WP_UnitTestCase {

	private $actions;

	public function set_up() {
		parent::set_up();
		global $wp_actions;
		$this->actions = $wp_actions;
	}

	public function tear_down() {
		global $wp_actions;
		$wp_actions = $this->actions;
		parent::tear_down();
	}

	private function building_a_page() {
		global $wp_actions;
		$wp_actions['template_redirect'] = 1;
		unset( $wp_actions['wp_print_footer_scripts'] );
	}

	private function queued_css() {
		$css = '';
		foreach ( wp_styles()->queue as $handle ) {
			if ( 0 === strpos( $handle, 'live-weather-station-inline-' ) ) {
				$css .= implode( '', (array) wp_styles()->get_data( $handle, 'after' ) );
			}
		}
		return $css;
	}

	public function test_the_css_joins_the_style_queue_while_a_page_is_built() {
		$this->building_a_page();
		$this->assertSame( '', live_weather_station_inline_style( '#lws-a {color:red;}' ) );
		$this->assertStringContainsString( '#lws-a {color:red;}', $this->queued_css() );
	}

	public function test_two_elements_get_two_handles() {
		$this->building_a_page();
		live_weather_station_inline_style( '#lws-a {color:red;}' );
		live_weather_station_inline_style( '#lws-b {color:blue;}' );
		$this->assertStringContainsString( '#lws-b {color:blue;}', $this->queued_css() );
		$this->assertGreaterThanOrEqual( 2, count( preg_grep( '/^live-weather-station-inline-/', wp_styles()->queue ) ) );
	}

	public function test_the_style_block_is_kept_when_nothing_prints_the_queue() {
		global $wp_actions;
		unset( $wp_actions['template_redirect'] );
		$this->assertSame( '<style type="text/css">#lws-a {color:red;}</style>', live_weather_station_inline_style( '#lws-a {color:red;}' ) );
	}

	public function test_the_style_block_is_kept_once_the_footer_is_printed() {
		$this->building_a_page();
		global $wp_actions;
		$wp_actions['wp_print_footer_scripts'] = 1;
		$this->assertStringStartsWith( '<style', live_weather_station_inline_style( '#lws-a {color:red;}' ) );
	}

	public function test_the_css_cannot_close_its_block() {
		$this->assertStringNotContainsString( '</style><script', live_weather_station_inline_style( '#a{}</style><script>alert(1)</script>' ) );
	}

	public function test_an_empty_css_gives_nothing() {
		$this->assertSame( '', live_weather_station_inline_style( '  ' ) );
	}

	public function test_no_style_block_is_left_in_the_front_end_code() {
		$root  = dirname( __DIR__, 2 );
		$files = array_merge( glob( $root . '/public/partials/*.php' ), array( $root . '/includes/traits/DataOutput.php', $root . '/includes/classes/MapBaseHelper.php' ) );
		foreach ( $files as $file ) {
			$this->assertDoesNotMatchRegularExpression( '/[\'">]<style/i', file_get_contents( $file ), basename( $file ) . ' prints a <style> block' );
		}
	}
}
