<?php

namespace WeatherStation\SDK\OpenWeatherMap\Fetcher;

/**
 * @package Includes\Libraries
 * @author Originally written by Christian Flach <https://github.com/cmfcmf>.
 * @author Modified by Jason Rouet <https://jasonrouet.com/>.
 * @since 3.7.5
 * @license MIT
 */
class WPFetcher implements FetcherInterface
{

    public function fetch($url)
    {
        $timeout = (int)get_option('live_weather_station_collection_http_timeout');
        $args = array(
            'user-agent' => LIVE_WEATHER_STATION_PLUGIN_AGENT,
            'timeout' => ($timeout > 0 ? max(5, min(120, $timeout)) : 10),
            'blocking'    => true,
            'redirection' => 3,
            'limit_response_size' => 2097152,
        );
        // Fixed public API host: the safe variant refuses private and loopback addresses, redirects included.
        // The body is returned whatever the HTTP status: the client parses the error payload sent by the API.
        $response = wp_safe_remote_get($url, $args);
        if (is_wp_error($response)) {
            return '';
        }
        return wp_remote_retrieve_body($response);
    }
}
