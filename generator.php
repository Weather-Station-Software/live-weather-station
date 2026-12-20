<?php
// phpcs:ignoreFile -- standalone redirect, called directly without WordPress, it loads nothing and outputs no user data.

/**
 * Redirect for the old direct feed address.
 *
 * Before 4.0.0, the feeds were served by this file (…/plugins/live-weather-station/generator.php?type=…&station=…).
 * They are now served by WordPress itself. A site or a service which still calls this file is sent, with a permanent
 * redirection, to the same feed on the front page of the site (query string address, which works with every permalink
 * setting). Nothing of WordPress is loaded here and only known values are passed on.
 *
 * @package Bootstrap
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 4.0.0
 */

$live_weather_station_types = array('stickertags', 'yowindow', 'clientraw', 'realtime');
$live_weather_station_type = isset($_GET['type']) ? strtolower((string)$_GET['type']) : '';
$live_weather_station_type = (string)preg_replace('/\.(txt|xml)$/', '', $live_weather_station_type);
$live_weather_station_station = isset($_GET['station']) ? (string)$_GET['station'] : '';
$live_weather_station_subformat = isset($_GET['subformat']) ? (string)$_GET['subformat'] : '';

if (!in_array($live_weather_station_type, $live_weather_station_types, true) || preg_match('/^[A-Za-z0-9:%._-]{1,64}$/', $live_weather_station_station) !== 1) {
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
    exit;
}

$live_weather_station_query = array(
    'live_weather_station_type' => $live_weather_station_type,
    'live_weather_station_station' => $live_weather_station_station,
);
if ($live_weather_station_subformat !== '' && preg_match('/^[A-Z]{1,40}$/', $live_weather_station_subformat) === 1) {
    $live_weather_station_query['live_weather_station_subformat'] = $live_weather_station_subformat;
}

// This file is in <site>/<plugins folder>/live-weather-station/: the front page of the site is three levels up in the
// standard layout (wp-content/plugins).
header('Location: ../../../?' . http_build_query($live_weather_station_query), true, 301);
exit;
