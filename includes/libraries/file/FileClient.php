<?php

namespace WeatherStation\SDK\Generic;

use WeatherStation\SDK\Generic\AbstractCache;
use WeatherStation\SDK\Generic\Exception as FileException;
use WeatherStation\SDK\Generic\Fetcher\WPFetcher;
use WeatherStation\SDK\Generic\Fetcher\FetcherInterface;
use WeatherStation\SDK\Generic\Fetcher\FileGetContentsFetcher;

/**
 * File client implementation.
 *
 * @package Includes\Libraries
 * @author Originally written by Christian Flach <https://github.com/cmfcmf>.
 * @author Modified by Jason Rouet <https://jasonrouet.com/>.
 * @since 3.0.0
 * @license MIT
 */
class FileClient
{

    /**
     * @var \WeatherStation\SDK\Generic\AbstractCache|bool $cacheClass The cache class.
     */
    private $cacheClass = false;

    /**
     * @var int
     */
    private $seconds;

    /**
     * @var FetcherInterface The file fetcher.
     */
    private $fetcher;

    /**
     * @var integer The type of connection.
     */
    private $type;

    /**
     * Constructs the FileClient object.
     *
     * @param integer $connection_type The type of fetcher to create if needed.
     * @param null|FetcherInterface $fetcher    The interface to fetch the data from HTTP. Defaults to
     *                                          WPFetcher(). Otherwise defaults to
     *                                          FileGetContentsFetcher() using 'file_get_contents()'.
     * @param bool|string           $cacheClass If set to false, caching is disabled. Otherwise this must be a class
     *                                          extending AbstractCache. Defaults to false.
     * @param int                   $seconds    How long weather data shall be cached. Default 10 minutes.
     *
     * @throws \Exception If $cache is neither false nor a valid callable extending wug\HTTP\Util\Cache.
     * @api
     */
    public function __construct($connection_type, $fetcher = null, $cacheClass = false, $seconds = 600)
    {
        if ($cacheClass !== false && !($cacheClass instanceof AbstractCache)) {
            throw new \Exception("The cache class must implement the FetcherInterface!");
        }
        if (!is_numeric($seconds)) {
            throw new \Exception("\$seconds must be numeric.");
        }
        if (!isset($fetcher)) {
            if ($connection_type == 2 || $connection_type == 3) {
                $fetcher = new WPFetcher();
            }
            else {
                $fetcher = new FileGetContentsFetcher();
            }
        }
        if ($seconds == 0) {
            $cacheClass = false;
        }
        $this->cacheClass = $cacheClass;
        $this->seconds = $seconds;
        $this->fetcher = $fetcher;
        $this->type = $connection_type;
    }

    /**
     * Get the string returned by HTTP for a specific station.
     *
     * @param string $url The full url with fqdn and filename where to obtain data files.
     * @return bool|string Returns false on failure and the fetched data in the format you specified on success.
     * @since 3.0.0
     */
    public function getRawStationData($url) {
        switch ($this->type) {
            case 1:
                $proto = '';//'file://';
                break;
            case 2:
                $proto = 'http://';
                break;
            case 3:
                $proto = 'https://';
                break;
            case 4:
                $proto = 'ftp://';
                break;
            case 5:
                $proto = 'ftps://';
                break;
            default:
                $proto = '';
        }
        // Whatever the type, the locator must not carry its own scheme (except a local path, which is validated by
        // the fetcher): it prevents stream wrappers like php://, phar://, data: or file:// from being smuggled in.
        $url = trim((string)$url);
        if ($proto === '' && stripos($url, 'file://') === 0) {
            $url = substr($url, 7); // A user typing a file:// local path is tolerated.
        }
        if ($proto !== '' && preg_match('#^[a-z][a-z0-9+.\-]*://#i', $url)) {
            throw new FileException('Invalid resource', 12);
        }
        FileGetContentsFetcher::validate($proto.$url);
        return $this->cacheOrFetchResult($proto.$url);
    }

    /**
     * Fetches the result or delivers a cached version of the result.
     *
     * @param string $url The url to fetch.
     * @return bool|string Returns false on failure and the fetched data in the format you specified on success.
     */
    private function cacheOrFetchResult($url) {
        if ($this->cacheClass !== false) {
            $cache = $this->cacheClass;
            $cache->setSeconds($this->seconds);
            if ($cache->isCached($url)) {
                return $cache->getCached($url);
            }
            $result = $this->fetcher->fetch($url);
            $cache->setCached($url, $result);
        } else {
            $result = $this->fetcher->fetch($url);
        }
        return $result;
    }

    /**
     * Checks that a fetched resource is usable at all, before it is parsed.
     *
     * @param mixed $raw The raw content.
     * @return string Empty string if the content may be parsed, a message explaining what is wrong otherwise.
     * @since 4.0.0
     */
    public static function diagnose_raw($raw) {
        if (!is_string($raw) || trim($raw) === '') {
            return __('The file is empty.', 'live-weather-station');
        }
        if (preg_match('/^\s*<(!doctype|html|head|body|\?xml)/i', $raw)) {
            return __('The address returns a web page (HTML) and not a data file.', 'live-weather-station');
        }
        return '';
    }

    /**
     * Detects a wrong field separator.
     *
     * @param string $raw The raw content.
     * @param string $expected The separator expected by the format.
     * @return string Empty string if the separator looks right, a message otherwise.
     * @since 4.0.0
     */
    public static function diagnose_separator($raw, $expected) {
        $names = array(' ' => __('space', 'live-weather-station'), ',' => __('comma', 'live-weather-station'), ';' => __('semicolon', 'live-weather-station'), '|' => __('vertical bar', 'live-weather-station'), "\t" => __('tab', 'live-weather-station'));
        $best = null;
        $best_count = substr_count((string)$raw, $expected);
        foreach ($names as $sep => $name) {
            $count = substr_count((string)$raw, $sep);
            if ($sep !== $expected && $count >= 5 && $count > $best_count) {
                $best = $sep;
                $best_count = $count;
            }
        }
        if ($best === null) {
            return '';
        }
        /* translators: 1: the separator found (comma, tab...), 2: the separator expected. */
        return sprintf(__('Wrong separator: the fields are separated by a %1$s, but a %2$s is expected.', 'live-weather-station'), $names[$best], $names[$expected]);
    }

    /**
     * Shortens a value read in a file, to quote it in a message.
     *
     * @param mixed $value The value.
     * @return string The sanitized and shortened value.
     * @since 4.0.0
     */
    public static function quote_value($value) {
        $value = trim((string)$value);
        // Only a short value made of digits and signs is quoted: the content of a file is never copied into a message.
        if (preg_match('/^[0-9.,:+\-\/ ]{1,12}$/', $value)) {
            return '"' . $value . '"';
        }
        return ($value === '') ? __('an empty value', 'live-weather-station') : __('a text value', 'live-weather-station');
    }
}
