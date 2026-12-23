<?php
use WeatherStation\UI\Widget\WidgetHelper;

/**
 * Widget styles: the widgets saved before 4.0.0 keep their look, the new styles only add CSS.
 */
class WidgetStyleTest extends WP_UnitTestCase {

	public function test_former_values_keep_their_style() {
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_GRADIENT, WidgetHelper::sanitize_style( 0 ) );
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_FLAT, WidgetHelper::sanitize_style( 1 ) );
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_FLAT, WidgetHelper::sanitize_style( true ) );
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_GRADIENT, WidgetHelper::sanitize_style( 'junk' ) );
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_GRADIENT, WidgetHelper::sanitize_style( 9 ) );
		$this->assertSame( WidgetHelper::STYLE_MODERN, WidgetHelper::sanitize_style( '2' ) );
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_GRADIENT, WidgetHelper::sanitize_style( 3 ) );
	}

	public function test_classic_styles_add_nothing() {
		$this->assertSame( '', WidgetHelper::style_css( 0, 'abc', 'outdoor', '#ffffff', 'rgba(68,68,68,1)' ) );
		$this->assertSame( '', WidgetHelper::style_css( 1, 'abc', 'outdoor', '#ffffff', 'rgba(68,68,68,1)' ) );
	}

	public function test_modern_style_passes_the_css_whitelist() {
		$css = WidgetHelper::style_css( 2, 'abc', 'outdoor', '#ffffff', 'rgba(31,111,178,1)' );
		$this->assertNotSame( '', $css );
		$this->assertSame( $css, preg_replace( '/[^A-Za-z0-9\s#,.:;(){}%_!-]/', '', $css ) );
		$this->assertStringNotContainsString( 'url', WidgetHelper::style_css( 2, 'abc', 'outdoor', '#fff', 'url(x)' ) );
	}
}
