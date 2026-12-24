<?php
/**
 * WordPress test suite configuration, local only.
 *
 * Every value can be overridden by an environment variable. The defaults match the
 * maintainer's local Lerd setup: a WordPress install to borrow core files from, and an
 * empty database that the test suite installs into and empties at each run.
 */
define( 'ABSPATH', rtrim( getenv( 'LWS_WP_CORE_DIR' ) ?: getenv( 'HOME' ) . '/Lerd/lws-test-site', '/' ) . '/' );
define( 'DB_NAME', getenv( 'LWS_TESTS_DB_NAME' ) ?: 'lws_tests_testing' );
define( 'DB_USER', getenv( 'LWS_TESTS_DB_USER' ) ?: 'root' );
define( 'DB_PASSWORD', getenv( 'LWS_TESTS_DB_PASSWORD' ) ?: 'lerd' );
define( 'DB_HOST', getenv( 'LWS_TESTS_DB_HOST' ) ?: 'lerd-mysql' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
$table_prefix = 'wptests_';
define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Weather Station tests' );
define( 'WP_PHP_BINARY', 'php' );
define( 'WPLANG', '' );
define( 'WP_DEBUG', true );
