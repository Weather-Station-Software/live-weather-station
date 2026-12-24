<?php

namespace WeatherStation\SDK\WeatherLink;

/**
 * Abstract cache class to be overwritten by custom cache implementations.
 *
 * @package Includes\Libraries
 * @author Based on the OpenWeatherMap PHP API client (MIT) by Christian Flach <https://github.com/cmfcmf/OpenWeatherMap-PHP-API>.
 * @author Modified by Jason Rouet <https://jasonrouet.com/>.
 * @since 3.8.0
 * @license MIT
 */
abstract class AbstractCache
{
    /**
     * @var int $seconds Cache time in seconds.
     */
    protected $seconds;

    /**
     * Checks whether a cached weather data is available.
     *
     * @param string $url The unique url of the cached content.
     *
     * @return bool False if no cached information is available, otherwise true.
     *
     * You need to check if a cached result is outdated here. Return false in that case.
     */
    abstract public function isCached($url);

    /**
     * Returns cached weather data.
     *
     * @param string $url The unique url of the cached content.
     *
     * @return string|bool The cached data if it exists, false otherwise.
     */
    abstract public function getCached($url);

    /**
     * Saves cached weather data.
     *
     * @param string $url     The unique url of the cached content.
     * @param string $content The weather data to cache.
     *
     * @return bool True on success, false on failure.
     */
    abstract public function setCached($url, $content);

    /**
     * Set after how much seconds the cache shall expire.
     *
     * @param int $seconds
     */
    public function setSeconds($seconds)
    {
        $this->seconds = $seconds;
    }
}
