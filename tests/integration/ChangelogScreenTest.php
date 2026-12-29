<?php
/**
 * The Changelog screen reads changelog.txt: versions, theme headings, one label per line, the newest version open.
 */
class ChangelogScreenTest extends WP_UnitTestCase {

	public function test_versions_themes_and_labels_are_read() {
		$text     = "#4.0.0 / not released yet\n\n#### Before you update\n* Changed: a change\n  wrapped on two lines.\n\n#### Maps\n* New: a map\n* Bug fix: a fix\n* New language: Breton\n\n#3.8.14 / September 6th, 2023\n* Improvement: older\n* Security: safer\n";
		$versions = WeatherStation\System\Help\Changelog::parse( $text );
		$this->assertCount( 2, $versions );
		$this->assertSame( '4.0.0', $versions[0]['version'] );
		$this->assertSame( 'not released yet', $versions[0]['date'] );
		$this->assertSame( array( 'Before you update', 'Maps' ), array_column( $versions[0]['groups'], 'title' ) );
		$this->assertSame(
			array(
				'type' => 'changed',
				'text' => 'A change wrapped on two lines.',
			),
			$versions[0]['groups'][0]['items'][0]
		);
		$this->assertSame( array( 'new', 'fix', 'new' ), array_column( $versions[0]['groups'][1]['items'], 'type' ) );
		$this->assertSame( 'New language: Breton', $versions[0]['groups'][1]['items'][2]['text'] );
		$this->assertSame( '', $versions[1]['groups'][0]['title'] );
		$this->assertSame( array( 'improved', 'security' ), array_column( $versions[1]['groups'][0]['items'], 'type' ) );
	}

	public function test_screen_shows_the_newest_version_open_and_escapes_the_text() {
		$html = WeatherStation\System\Help\Changelog::html();
		$this->assertSame( 1, preg_match_all( '/<details[^>]* open>/', $html ) );
		$this->assertStringContainsString( 'id="lws-changelog-4-0-0" open', $html );
		$this->assertStringContainsString( 'lws-changelog-label lws-changelog-fix', $html );
		$this->assertStringContainsString( '<h3 class="lws-changelog-first">Before you update</h3>', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( '3.9.0', $html );
	}

	public function test_the_changelog_shortcode_is_left_to_the_website() {
		$this->assertTrue( shortcode_exists( 'live-weather-station-textual' ) );
		$this->assertFalse( shortcode_exists( 'live-weather-station-changelog' ) );
	}
}
