<?php
/**
 * The AJAX actions open to visitors who are not logged in are exactly the expected ones.
 *
 * Any change to this list must be deliberate: update ALLOWED in the same commit.
 */
class PublicEntryPointsTest extends WP_UnitTestCase {

	const ALLOWED = array(
		'lws_query_graph_code',
		'lws_query_graph_measurements',
		'lws_query_justgage_config',
		'lws_query_justgage_measurements',
		'lws_query_lcd_measurements',
		'lws_query_ltgraph_code',
		'lws_query_ltgraph_measurements',
		'lws_query_lttextual_code',
		'lws_query_radial_code',
		'lws_query_radial_measurements',
		'lws_query_steelmeter_config',
		'lws_query_steelmeter_measurements',
		'lws_shortcode',
	);

	public function test_only_expected_actions_are_public() {
		do_action( 'init' );
		global $wp_filter;
		$public = array();
		foreach ( array_keys( $wp_filter ) as $hook ) {
			if ( str_starts_with( $hook, 'wp_ajax_nopriv_' ) ) {
				$action = substr( $hook, strlen( 'wp_ajax_nopriv_' ) );
				if ( str_starts_with( $action, 'lws' ) && ! str_starts_with( $action, 'lws_w_' ) ) {
					$public[] = $action;
				}
			}
		}
		sort( $public );
		$this->assertSame( self::ALLOWED, $public );
	}
}
