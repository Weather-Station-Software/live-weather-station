<?php

namespace WeatherStation\SDK\WeatherFlow\Fetcher;

/**
 * @package Includes\Libraries
 * @author Based on the OpenWeatherMap PHP API client (MIT) by Christian Flach <https://github.com/cmfcmf/OpenWeatherMap-PHP-API>.
 * @author Modified by Jason Rouet <https://jasonrouet.com/>.
 * @since 3.3.0
 * @license MIT
 */
interface FetcherInterface
{
    /**
     * Fetch contents from the specified url.
     *
     * @param string $url The url to be fetched.
     * @param array $headers Optional. Additional HTTP headers.
     *
     * @return string The fetched content.
     *
     * @api
     */
    public function fetch($url, $headers = array());
}
