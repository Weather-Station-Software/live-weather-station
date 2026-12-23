<?php
/**
 * PHPUnit bootstrap: loads the WordPress test suite, then the plugin.
 *
 * Run with: lerd composer test
 */
// Recording settings and service keys, never committed (tests/record.ini, see CONTRIBUTING.md).
if ( is_readable( __DIR__ . '/record.ini' ) ) {
	foreach ( parse_ini_file( __DIR__ . '/record.ini' ) as $lws_key => $lws_value ) {
		putenv( $lws_key . '=' . $lws_value );
	}
}
require dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
$lws_tests_dir = dirname( __DIR__ ) . '/vendor/wp-phpunit/wp-phpunit';
require $lws_tests_dir . '/includes/functions.php';
tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__ ) . '/live-weather-station.php';
	}
);
// The fixtures are read as local station files: their folder is outside the WordPress tree of the tests.
tests_add_filter(
	'live_weather_station_file_allowed_folders',
	static function ( $folders ) {
		$folders[] = __DIR__ . '/fixtures';
		$folders[] = sys_get_temp_dir(); // Files written by the tests.
		return $folders;
	}
);
require $lws_tests_dir . '/includes/bootstrap.php';
require __DIR__ . '/HttpFixtures.php';
