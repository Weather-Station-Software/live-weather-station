<?php
use WeatherStation\UI\Widget\WidgetHelper;

/**
 * Widget styles: gradient or flat, the widgets saved before 4.0.0 keep their look, the fixes only add CSS.
 */
class WidgetStyleTest extends WP_UnitTestCase {

	public function test_stored_values_give_a_valid_style() {
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_GRADIENT, WidgetHelper::sanitize_style( 0 ) );
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_FLAT, WidgetHelper::sanitize_style( 1 ) );
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_FLAT, WidgetHelper::sanitize_style( true ) );
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_FLAT, WidgetHelper::sanitize_style( '2' ) );
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_GRADIENT, WidgetHelper::sanitize_style( 'junk' ) );
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_GRADIENT, WidgetHelper::sanitize_style( 9 ) );
		$this->assertSame( WidgetHelper::STYLE_CLASSIC_FLAT, WidgetHelper::STYLE_DEFAULT );
		$this->assertSame( array( WidgetHelper::STYLE_CLASSIC_FLAT, WidgetHelper::STYLE_CLASSIC_GRADIENT ), array_keys( WidgetHelper::style_options() ) );
	}

	public function test_readable_dark_widget_needs_no_fix() {
		$this->assertSame( '', WidgetHelper::style_css( 0, 'abc', 'outdoor', '#ffffff', 'rgba(68,68,68,1)', 'rgba(40,40,40,1)', true ) );
		$this->assertSame( '', WidgetHelper::style_css( 1, 'abc', 'outdoor', '#ffffff', 'rgba(68,68,68,1)', 'rgba(68,68,68,1)', false ) );
	}

	public function test_classic_gradient_light_end_is_darkened_for_contrast() {
		$css = WidgetHelper::style_css( 0, 'abc', 'outdoor', '#ffffff', 'rgba(90,160,224,1)', 'rgba(31,111,178,1)', true );
		$this->assertStringContainsString( 'linear-gradient(to bottom,rgba(31,111,178,1) 10px,', $css );
		$this->assertSame( $css, preg_replace( '/[^A-Za-z0-9\s#,.:;(){}%_!-]/', '', $css ) );
	}

	public function test_light_widget_without_border_gets_an_edge() {
		$this->assertStringContainsString( 'box-shadow:0 0 0 1px', WidgetHelper::style_css( 1, 'abc', 'outdoor', '#333333', '#ffffff', '#ffffff', false ) );
		$this->assertStringNotContainsString( 'box-shadow:0 0 0 1px', WidgetHelper::style_css( 1, 'abc', 'outdoor', '#333333', '#ffffff', '#ffffff', true ) );
		$this->assertStringNotContainsString( 'url', WidgetHelper::style_css( 1, 'abc', 'outdoor', '#333', 'url(x)', '', false ) );
	}
}
