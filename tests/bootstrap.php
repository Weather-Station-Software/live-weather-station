<?php
/**
 * PHPUnit bootstrap: loads the WordPress test suite, then the plugin.
 *
 * Run with: lerd composer test
 */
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
require $lws_tests_dir . '/includes/bootstrap.php';
