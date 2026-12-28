<?php

namespace WeatherStation\System\Availability;

use WeatherStation\DB\Storage;

/**
 * The class to record and report the availability of the remote services.
 *
 * Every HTTP request made through the WordPress HTTP API ("http_api_debug" action) to a known weather service is counted
 * (never its address, its parameters or its answer, which can hold keys). The counters are aggregated by service and by hour
 * in a small table, written once at the end of the request, and purged after eight days.
 *
 * @package Includes\System
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 4.0.0
 */
class Availability {

    use Storage;

    /** The failure comes from the remote service or the network: HTTP 5xx, timeout, DNS or connection error. */
    const KIND_REMOTE = 'remote';

    /** The failure comes from the site configuration: HTTP 401, 403, 429 (credentials, rights, quota) or a blocked request. */
    const KIND_CONFIG = 'config';

    /** Any other failure (HTTP 4xx like 400 or 404). */
    const KIND_OTHER = 'other';

    private static $retention_days = 8;
    private static $buffer = array();

    /**
     * The host names (or their suffix) of the remote services, and the service they belong to.
     *
     * @return array The services, indexed by host.
     * @since 4.0.0
     */
    private static function hosts() {
        return array(
            'netatmo.com' => 'Netatmo',
            'openweathermap.org' => 'OpenWeatherMap',
            'weatherlink.com' => 'WeatherLink',
            'weatherflow.com' => 'WeatherFlow',
            'ambientweather.net' => 'Ambient',
            'bloomsky.com' => 'BloomSky',
            'pioupiou.fr' => 'Pioupiou',
            'wunderground.com' => 'Weather Underground',
            'pwsweather.com' => 'PWS Weather',
            'wow.meteo.be' => 'WOW Met Office',
        );
    }

    /**
     * Get the service served by a host.
     *
     * @param string $host The host name.
     * @return string|null The service name, null if the host is not a known weather service.
     * @since 4.0.0
     */
    public static function get_service($host) {
        $host = strtolower((string)$host);
        foreach (self::hosts() as $suffix => $service) {
            if ($host === $suffix || substr($host, -strlen($suffix) - 1) === '.' . $suffix) {
                return $service;
            }
        }
        return null;
    }

    /**
     * Classify the result of an HTTP request.
     *
     * @param array|\WP_Error $response The response, as returned by the HTTP API.
     * @return array The ok flag, the code (HTTP status or short label), the kind of failure and a short cleaned message.
     * @since 4.0.0
     */
    public static function classify($response) {
        if (is_wp_error($response)) {
            $raw = strtolower((string)$response->get_error_message());
            $code = 'network';
            $kind = self::KIND_REMOTE;
            if ($response->get_error_code() === 'http_request_blocked') {
                $code = 'blocked';
                $kind = self::KIND_CONFIG;
            }
            elseif (strpos($raw, 'timed out') !== false || strpos($raw, 'curl error 28') !== false || strpos($raw, 'timeout') !== false) {
                $code = 'timeout';
            }
            elseif (strpos($raw, 'resolve host') !== false || strpos($raw, 'curl error 6') !== false || strpos($raw, 'getaddrinfo') !== false) {
                $code = 'dns';
            }
            return array(false, $code, $kind, self::clean_message($response->get_error_message()));
        }
        $status = (int)wp_remote_retrieve_response_code($response);
        if ($status > 0 && $status < 400) {
            return array(true, (string)$status, '', '');
        }
        if ($status >= 500) {
            $kind = self::KIND_REMOTE;
        }
        elseif (in_array($status, array(401, 403, 429), true)) {
            $kind = self::KIND_CONFIG;
        }
        elseif ($status >= 400) {
            $kind = self::KIND_OTHER;
        }
        else {
            $kind = self::KIND_REMOTE;
        }
        return array(false, ($status > 0 ? (string)$status : 'network'), $kind, self::clean_message((string)wp_remote_retrieve_response_message($response)));
    }

    /**
     * Clean a message: no address (it can hold a key), no markup, short.
     *
     * @param string $message The raw message.
     * @return string The cleaned message.
     * @since 4.0.0
     */
    public static function clean_message($message) {
        $message = preg_replace('#https?://\S+#i', '', (string)$message);
        return trim(mb_substr(sanitize_text_field((string)$message), 0, 150));
    }

    /**
     * The "http_api_debug" callback: count a request to a known service.
     *
     * @param array|\WP_Error $response The response.
     * @param string $context The context (only "response" is counted).
     * @param string $class The transport class (unused).
     * @param array $args The arguments of the request (unused).
     * @param string $url The address of the request, used only to find the service.
     * @since 4.0.0
     */
    public static function record($response, $context = 'response', $class = '', $args = array(), $url = '') {
        if ($context !== 'response') {
            return;
        }
        $host = wp_parse_url((string)$url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return;
        }
        $service = self::get_service($host);
        if ($service === null) {
            return;
        }
        list($ok, $code, $kind, $message) = self::classify($response);
        $hour = gmdate('Y-m-d H:00:00');
        $key = $hour . '|' . $service;
        if (!isset(self::$buffer[$key])) {
            self::$buffer[$key] = array('timestamp' => $hour, 'service' => $service, 'calls' => 0, 'failures' => 0,
                self::KIND_REMOTE => 0, self::KIND_CONFIG => 0, self::KIND_OTHER => 0,
                'last_success' => null, 'last_error_time' => null, 'last_error_code' => '', 'last_error_message' => '');
        }
        $now = gmdate('Y-m-d H:i:s');
        self::$buffer[$key]['calls']++;
        if ($ok) {
            self::$buffer[$key]['last_success'] = $now;
        }
        else {
            self::$buffer[$key]['failures']++;
            self::$buffer[$key][$kind]++;
            self::$buffer[$key]['last_error_time'] = $now;
            self::$buffer[$key]['last_error_code'] = $code;
            self::$buffer[$key]['last_error_message'] = $message;
        }
    }

    /**
     * Write the pending counters in the database.
     *
     * @since 4.0.0
     */
    public static function flush() {
        if (count(self::$buffer) === 0) {
            return;
        }
        global $wpdb;
        $buffer = self::$buffer;
        self::$buffer = array();
        $table = $wpdb->prefix . self::live_weather_station_availability_table();
        foreach ($buffer as $row) {
            // A date without value is a literal NULL in the statement, never an empty string.
            $args = array($row['timestamp'], $row['service'], $row['calls'], $row['failures'], $row[self::KIND_REMOTE], $row[self::KIND_CONFIG], $row[self::KIND_OTHER]);
            $success = '%s';
            if ($row['last_success'] === null) {
                $success = 'NULL';
            }
            else {
                $args[] = $row['last_success'];
            }
            $error = '%s';
            if ($row['last_error_time'] === null) {
                $error = 'NULL';
            }
            else {
                $args[] = $row['last_error_time'];
            }
            $args[] = $row['last_error_code'];
            $args[] = $row['last_error_message'];
            $better = "VALUES(`last_error_time`) IS NOT NULL AND (`last_error_time` IS NULL OR VALUES(`last_error_time`)>=`last_error_time`)";
            $sql = "INSERT INTO " . $table . " (`timestamp`, `service`, `calls`, `failures`, `failures_remote`, `failures_config`, `failures_other`, `last_success`, `last_error_time`, `last_error_code`, `last_error_message`) ";
            $sql .= "VALUES (%s, %s, %d, %d, %d, %d, %d, " . $success . ", " . $error . ", %s, %s) ON DUPLICATE KEY UPDATE ";
            $sql .= "`calls`=`calls`+VALUES(`calls`), `failures`=`failures`+VALUES(`failures`), ";
            $sql .= "`failures_remote`=`failures_remote`+VALUES(`failures_remote`), `failures_config`=`failures_config`+VALUES(`failures_config`), `failures_other`=`failures_other`+VALUES(`failures_other`), ";
            $sql .= "`last_success`=IF(VALUES(`last_success`) IS NOT NULL AND (`last_success` IS NULL OR VALUES(`last_success`)>=`last_success`), VALUES(`last_success`), `last_success`), ";
            $sql .= "`last_error_code`=IF(" . $better . ", VALUES(`last_error_code`), `last_error_code`), ";
            $sql .= "`last_error_message`=IF(" . $better . ", VALUES(`last_error_message`), `last_error_message`), ";
            $sql .= "`last_error_time`=IF(" . $better . ", VALUES(`last_error_time`), `last_error_time`)";
            $sql = $wpdb->prepare($sql, $args);
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- custom plugin table live_weather_station_availability: the table name is the prefix plus a constant, every value goes through prepare(); written once at the end of the request, never cached.
            $wpdb->query($sql);
        }
    }

    /**
     * Delete old records.
     *
     * @since 4.0.0
     */
    public static function rotate() {
        global $wpdb;
        $limit = gmdate('Y-m-d', time() - self::$retention_days * DAY_IN_SECONDS) . ' 00:00:00';
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table live_weather_station_availability: the table name is the prefix plus a constant, the date is bound with %s; purge of old rows, never cached.
        $wpdb->query($wpdb->prepare("DELETE FROM " . $wpdb->prefix . self::live_weather_station_availability_table() . " WHERE `timestamp`<%s", $limit));
    }

    /**
     * Get the availability of every service seen during the last seven days.
     *
     * @param integer|null $now Optional. The reference time (Unix timestamp), now by default.
     * @return array The services, indexed by name, each one with the "24h" and "7d" counters, the last error and the last success.
     * @since 4.0.0
     */
    public static function get_summary($now = null) {
        global $wpdb;
        $now = ($now === null) ? time() : (int)$now;
        $table = $wpdb->prefix . self::live_weather_station_availability_table();
        $result = array();
        $periods = array('24h' => gmdate('Y-m-d H:00:00', $now - DAY_IN_SECONDS), '7d' => gmdate('Y-m-d H:00:00', $now - 7 * DAY_IN_SECONDS));
        foreach ($periods as $period => $since) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table live_weather_station_availability: the table name is the prefix plus a constant, the date is bound with %s; read for the admin screen only.
            $rows = (array)$wpdb->get_results($wpdb->prepare("SELECT service, SUM(calls) AS calls, SUM(failures) AS failures, SUM(failures_remote) AS remote, SUM(failures_config) AS config, SUM(failures_other) AS other, MAX(last_success) AS last_success FROM " . $table . " WHERE `timestamp`>=%s GROUP BY service ORDER BY service ASC", $since), ARRAY_A);
            foreach ($rows as $row) {
                $service = (string)$row['service'];
                if (!isset($result[$service])) {
                    $result[$service] = array('24h' => self::empty_counters(), '7d' => self::empty_counters(), 'last_error' => null, 'last_success' => null);
                }
                $result[$service][$period] = array(self::KIND_REMOTE => (int)$row['remote'], self::KIND_CONFIG => (int)$row['config'], self::KIND_OTHER => (int)$row['other'],
                    'calls' => (int)$row['calls'], 'failures' => (int)$row['failures']);
                if ($period === '7d') {
                    $result[$service]['last_success'] = ($row['last_success'] !== null) ? (string)$row['last_success'] : null;
                }
            }
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table live_weather_station_availability: the table name is the prefix plus a constant, the date is bound with %s; read for the admin screen only.
        $rows = (array)$wpdb->get_results($wpdb->prepare("SELECT service, last_error_time, last_error_code, last_error_message FROM " . $table . " WHERE `timestamp`>=%s AND last_error_time IS NOT NULL ORDER BY last_error_time DESC", $periods['7d']), ARRAY_A);
        foreach ($rows as $row) {
            $service = (string)$row['service'];
            if (isset($result[$service]) && $result[$service]['last_error'] === null) {
                $result[$service]['last_error'] = array('time' => (string)$row['last_error_time'], 'code' => (string)$row['last_error_code'], 'message' => (string)$row['last_error_message']);
            }
        }
        foreach ($result as $service => $data) {
            $result[$service]['origin'] = self::get_origin($data['24h']['failures'] > 0 ? $data['24h'] : $data['7d']);
        }
        return $result;
    }

    /**
     * Get the empty counters of a period.
     *
     * @return array The counters.
     * @since 4.0.0
     */
    private static function empty_counters() {
        return array('calls' => 0, 'failures' => 0, self::KIND_REMOTE => 0, self::KIND_CONFIG => 0, self::KIND_OTHER => 0);
    }

    /**
     * Get the most probable origin of the failures of a period.
     *
     * @param array $counters The counters of the period.
     * @return string One of the KIND_* constants, or an empty string if there is no failure.
     * @since 4.0.0
     */
    public static function get_origin($counters) {
        if ((int)$counters['failures'] === 0) {
            return '';
        }
        $kinds = array(self::KIND_REMOTE => (int)$counters[self::KIND_REMOTE], self::KIND_CONFIG => (int)$counters[self::KIND_CONFIG], self::KIND_OTHER => (int)$counters[self::KIND_OTHER]);
        arsort($kinds);
        return (string)key($kinds);
    }

    /**
     * Get the share of successful calls.
     *
     * @param array $counters The counters of the period.
     * @return integer|null The percentage (0 to 100), null if there is no call.
     * @since 4.0.0
     */
    public static function get_success_rate($counters) {
        $calls = (int)$counters['calls'];
        if ($calls === 0) {
            return null;
        }
        return (int)floor(100 * ($calls - (int)$counters['failures']) / $calls);
    }
}
