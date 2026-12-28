<?php

namespace WeatherStation\System\Quota;
use WeatherStation\System\Logs\Logger;
use WeatherStation\System\SQL\Guard;
use WeatherStation\DB\Storage;
use WeatherStation\System\Cache\Cache;

/**
 * The class to manage API and files quotas.
 *
 * @since 3.2.0
 */
class Quota {

    use Storage;

    private $Live_Weather_Station;
    private $version;
    private static $facility = 'Quota Manager';
    private static $stats = array();
    private static $ratio_threshold = 0.2;



    /**
     * Initialize the class and set its properties.
     *
     * @param string $Live_Weather_Station The name of this plugin.
     * @param string $version The version of this plugin.
     * @since 3.2.0
     */
    public function __construct($Live_Weather_Station, $version) {
        $this->Live_Weather_Station = $Live_Weather_Station;
        $this->version = $version;
    }



    /**
     * Get the actual consumption of the *verb* for *service*.
     *
     * @param string $service The service to query.
     * @param string $verb The verb to apply (GET, POST, PUT, etc.).
     * @return array The values of the verb for the specific service.
     *
     * @since 3.2.0
     */
    private static function get_actual($service, $verb){
        $verbs = array('post', 'get', 'put', 'patch', 'delete');
        $modes = array('rolling', 'strict');
        $result = array();
        foreach ($modes as $mode) {
            $result[$mode] = 0;
        }
        $values = Cache::get_backend(Cache::$db_stat_quota);
        if (!$values) {
            $values = array();
            global $wpdb;
            $fields = array();
            foreach ($verbs as $v) {
                    $fields[] = 'sum(`' . $v . '`) as ' . 'sum_' . $v;
            }
            $cutoff['rolling'] = gmdate('Y-m-d H:i:s',time() - (DAY_IN_SECONDS));
            $cutoff['strict'] = gmdate('Y-m-d',time()) . ' 00:00:00';
            foreach ($modes as $mode) {
                $select = "service, " . implode(', ', $fields);
                $where = "timestamp>=%s";
                $sql = "SELECT " . $select . " FROM " . $wpdb->prefix.self::live_weather_station_quota_day_table() . " WHERE ";
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- custom plugin table, values bound by prepare().
                $sql .= $wpdb->prepare($where, $cutoff[$mode]) . " GROUP BY service;";
                try {
                    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, values bound by prepare().
                    $query = (array)$wpdb->get_results($sql);
                    $query_a = (array)$query;
                    foreach ($query_a as $val) {
                        $detail = (array)$val;
                        foreach ($verbs as $v) {
                            $values[$mode][$detail['service']][$v] = $detail['sum_'.$v];
                        }
                    }
                } catch (\Exception $ex) {
                    $values = array();
                }
            }
            Cache::set_backend(Cache::$db_stat_quota, $values);
        }
        foreach ($modes as $mode) {
            if (array_key_exists($mode, $values)) {
                if (array_key_exists($service, $values[$mode])) {
                    if (array_key_exists($verb, $values[$mode][$service])) {
                        $result[$mode] = $values[$mode][$service][$verb];
                    }
                }
            }
        }
        return $result;
    }

    /**
     * Verify if it's ok to query *verb* on *service*.
     *
     * @param string $service The service to query.
     * @param string $verb The verb to apply (GET, POST, PUT, etc.).
     * @param integer $count Optional. The number of calls to do.
     * @param boolean $import Optional. Set mode for import (3="Distribute queries in the remaining time").
     * @return boolean True if it's ok to query, false otherwise.
     *
     * @since 3.2.0
     */
    public static function verify($service, $verb, $count=1, $import=false){
        $verified = true;
        $verb = strtolower($verb);
        $quota = self::get_count_quota($service, $verb);
        if ($import) {
            $mode = 3;
        }
        else {
            $mode = get_option('live_weather_station_quota_mode');
        }
        if ($quota != 0 && $mode != 0) {
            $values = self::get_actual($service, $verb);
            $verb = strtolower($verb);
            $delta = 0;
            $admitted = 100;
            if (array_key_exists($service, self::$stats)) {
                if (array_key_exists($verb, self::$stats[$service])) {
                    $delta = self::$stats[$service][$verb];
                }
            }
            $max_potential_consumption = $values['rolling'] * Cache::$backend_expiry / DAY_IN_SECONDS;
            $actual_rolling = round($values['rolling'] + $max_potential_consumption + $delta, 0) + $count;
            $warning = ($actual_rolling > $quota);
            $error = ($actual_rolling > $quota);
            $d1 = new \DateTime(gmdate('Y-m-d H:i:s',time()));
            $d2 = new \DateTime(gmdate('Y-m-d',time()) . ' 00:00:00');
            $t = $d2->diff($d1, true);
            $diff = $t->s + MINUTE_IN_SECONDS * $t->i + HOUR_IN_SECONDS * $t->h;
            $ratio = $diff / DAY_IN_SECONDS;
            $actual_strict = 0;
            if ($ratio > self::$ratio_threshold) {
                $max_potential_consumption = $values['strict'] * Cache::$backend_expiry / $diff;
                $actual_strict = round($values['strict'] + $max_potential_consumption + $delta, 0) + $count;
                $full_strict = round($actual_strict / $ratio, 0);
                $warning = ($full_strict > $quota);
                $error = ($actual_strict > $quota);
                if ($full_strict > $quota) {
                    $remaining = $quota - $actual_strict;
                    $projected = $full_strict - $actual_strict;
                    $admitted = ($projected > 0 ? 100 * $remaining / $projected : 0);
                    $s = 'diff='.$diff.' / ';
                    $s .= 'ratio='.$ratio.' / ';
                    $s .= 'actual_strict='.$actual_strict.' / ';
                    $s .= 'full_strict='.$full_strict.' / ';
                    $s .= 'remaining='.$remaining.' / ';
                    $s .= 'projected='.$projected.' / ';
                    $s .= 'admitted='.$admitted;
                    Logger::debug(self::$facility, $service, null, null, null, null, null, $s);
                }
            }
            switch ($mode) {
                case 1:
                    if ($error) {
                        set_transient('live_weather_station_quota_alert', 2, 660);
                        Logger::error(self::$facility, $service, null, null, null, null, 105, sprintf('%s API usage has exceeded quotas.', strtoupper($verb)));
                    }
                    elseif ($warning) {
                        set_transient('live_weather_station_quota_alert', 1, 660);
                        Logger::warning(self::$facility, $service, null, null, null, null, 106, sprintf('%s API usage will soon exceed quotas.', strtoupper($verb)));
                    }
                    break;
                case 2:
                    $verified = ($actual_rolling < $quota);
                    break;
                case 3:
                    $verified = (wp_rand(0, 100) <= $admitted);
                    break;
                default:
            }
            Logger::debug(self::$facility, $service, null, null, null, null, 104, sprintf('%s API call usage was %s (rolling) and %s (strict).', strtoupper($verb), $actual_rolling, $actual_strict));
        }
        if ($verified) {
            self::record($service, $verb, $count);
        }
        else {
            Logger::warning(self::$facility, $service, null, null, null, null, 104, sprintf('%s API call denied.', strtoupper($verb)));
        }
        return $verified;
    }

    /**
     * Count calls, without checking any quota.
     *
     * @param string $service The queried service.
     * @param string $verb The verb used (GET, POST, PUT, etc.).
     * @param integer $count Optional. The number of calls.
     * @since 4.0.0
     */
    public static function record($service, $verb, $count=1) {
        $verb = strtolower($verb);
        if (!isset(self::$stats[$service][$verb])) {
            self::$stats[$service][$verb] = 0;
        }
        self::$stats[$service][$verb] += $count;
    }

    /**
     * Get the number of calls made to *service* during the last hour, whatever the verb.
     *
     * The calls are stored by slots of 10 minutes: the oldest slot is counted in full, so the result is never too low.
     *
     * @param string $service The queried service.
     * @return integer The number of calls.
     * @since 4.0.0
     */
    public static function get_last_hour_count($service) {
        global $wpdb;
        $slot = 10 * MINUTE_IN_SECONDS;
        $since = gmdate('Y-m-d H:i:s', (int)floor((time() - HOUR_IN_SECONDS) / $slot) * $slot);
        $sql = "SELECT SUM(`get`+`post`+`put`+`patch`+`delete`) FROM " . $wpdb->prefix . self::live_weather_station_quota_day_table() . " WHERE `service`=%s AND `timestamp`>=%s;";
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, values bound by prepare().
        $stored = (int)$wpdb->get_var($wpdb->prepare($sql, $service, $since));
        // The calls of the current request are only stored when it ends.
        $pending = isset(self::$stats[$service]) ? (int)array_sum(self::$stats[$service]) : 0;
        return $stored + $pending;
    }

    /**
     * Get the 24 hours quota.
     *
     * @param string $service The service to query.
     * @param string $verb The verb to apply (GET, POST, PUT, etc.).
     * @return integer The value of the quota or 0 if there is no quota.
     *
     * @since 3.2.0
     */
    public static function get_count_quota($service, $verb){
        $quota = 0;
        $verb = strtoupper($verb);
        switch ($service) {
            case 'Netatmo':
                switch ($verb) {
                    case 'GET' :
                        $quota = 12000;
                        break;
                }
                break;
            case 'Thunderforest':
                switch ($verb) {
                    case 'GET' :
                        switch (get_option('live_weather_station_thunderforest_plan', 0)) {
                            case 0:
                                $quota = 5000;
                                break;
                            case 1:
                                $quota = 50000;
                                break;
                            case 2:
                                $quota = 500000;
                                break;
                            case 3:
                                $quota = 5000000;
                                break;
                        }
                        break;
                }
                break;
            case 'Maptiler':
                switch ($verb) {
                    case 'GET' :
                        switch (get_option('live_weather_station_maptiler_plan', 0)) {
                            case 0:
                                $quota = 10000;
                                break;
                            case 1:
                                $quota = 50000;
                                break;
                            case 2:
                                $quota = 500000;
                                break;
                        }
                        break;
                }
                break;
            case 'Mapbox':
                switch ($verb) {
                    case 'GET' :
                        $quota = 1700;
                        break;
                }
                break;
            case 'Carto':
                switch ($verb) {
                    case 'GET' :
                        $quota = 48350;
                        break;
                }
                break;
            case 'Weather Underground':
                switch ($verb) {
                    case 'GET' :
                        switch (get_option('live_weather_station_wug_plan', 0)) {
                            case 0:
                            case 4:
                            case 8:
                                $quota = 500;
                                break;
                            case 1:
                            case 5:
                            case 9:
                                $quota = 5000;
                                break;
                            case 2:
                            case 6:
                            case 10:
                                $quota = 100000;
                                break;
                            case 3:
                            case 7:
                            case 11:
                                $quota = 1000000;
                                break;

                        }
                        break;
                }
                break;
            }
        return $quota;
    }

    /**
     * Get the rate quota (queries by minutes).
     *
     * @param string $service The service to query.
     * @param string $verb The verb to apply (GET, POST, PUT, etc.).
     * @return integer The value of the quota or 0 if there is no quota.
     *
     * @since 3.2.0
     */
    public static function get_rate_quota($service, $verb){
        $quota = 0;
        $verb = strtoupper($verb);
        switch ($service) {
            case 'Weather Underground':
                switch ($verb) {
                    case 'GET' :
                        switch (get_option('live_weather_station_wug_plan', 0)) {
                            case 0:
                            case 4:
                            case 8:
                                $quota = 10;
                                break;
                            case 1:
                            case 5:
                            case 9:
                                $quota = 100;
                                break;
                            case 2:
                            case 6:
                            case 10:
                                $quota = 1000;
                                break;
                            case 3:
                            case 7:
                            case 11:
                                $quota = 10000;
                                break;

                        }
                        break;
                    case 'POST' :
                        $quota = 24;
                        break;
                }
                break;
            case 'PWS Weather':
                switch ($verb) {
                    case 'POST' :
                        $quota = 1;
                        break;
                }
                break;
            case 'WOW Met Office':
                switch ($verb) {
                    case 'POST' :
                        $quota = 0.07;
                        break;
                }
                break;
            case 'OpenWeatherMap':
                switch ($verb) {
                    case 'GET' :
                        switch (get_option('live_weather_station_owm_plan', 0)) {
                            case 0:
                                $quota = 60;
                                break;
                            case 1:
                                $quota = 600;
                                break;
                            case 2:
                                $quota = 3000;
                                break;
                            case 3:
                                $quota = 30000;
                                break;
                            case 4:
                                $quota = 200000;
                                break;

                        }
                        break;
                }
                break;
            case 'Netatmo':
                switch ($verb) {
                    case 'GET' :
                        $quota = 300;
                        break;
                }
                break;
            case 'Pioupiou':
                switch ($verb) {
                    case 'GET' :
                        $quota = 10;
                        break;
                }
                break;
            case 'ThingSpeak':
                switch ($verb) {
                    case 'GET' :
                        $quota = 10;
                        break;
                }
                break;
            case 'Ambient':
                switch ($verb) {
                    case 'GET' :
                        $quota = 60;
                        break;
                }
                break;
            case 'BloomSky':
                switch ($verb) {
                    case 'GET' :
                        $quota = 60;
                        break;
                }
                break;
        }
        return $quota;
    }

    /**
     * Write cache stats.
     *
     * @since 3.2.0
     */
    public static function write_stats(){
        $now = gmdate('Y-m-d H:i');
        $now = substr($now, 0, strlen($now)-1);
        $now .= '0:00';
        global $wpdb;
        $err_bup = $wpdb->show_errors(false);
        foreach (self::$stats as $key => $values) {
            $field_insert = array('timestamp', 'service');
            $value_insert = array('%s', '%s');
            $value_update = array();
            $args_insert = array($now, $key);
            $args_update = array();
            foreach ($values as $k => $v) {
                $column = Guard::ident($k);
                if ($column === null) {
                    continue;
                }
                $field_insert[] = '`'.$column.'`';
                $value_insert[] = '%d';
                $args_insert[] = $v;
                $value_update[] = '`'.$column.'`=`'.$column.'`+%d';
                $args_update[] = $v;
            }
            $sql = "INSERT INTO " . $wpdb->prefix.self::live_weather_station_quota_day_table() . " ";
            $sql .= "(" . implode(',', $field_insert) . ") ";
            $sql .= "VALUES (" . implode(',', $value_insert) . ") ";
            $sql .= "ON DUPLICATE KEY UPDATE " . implode(',', $value_update) . ";";
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table live_weather_station_quota_day: table name is the prefix plus a constant, column names are validated by Guard::ident(), every value goes through the %s/%d placeholders of prepare(); quota counters are written live and must never be cached.
            $wpdb->query($wpdb->prepare($sql, array_merge($args_insert, $args_update)));
        }
        $wpdb->show_errors($err_bup);
    }

    /**
     * Compile daily statistics.
     *
     * @since 3.2.0
     */
    private static function compile() {
        $verbs = array('post', 'get', 'put', 'patch', 'delete');
        $idx = array('sum', 'max');
        $fields = array();
        foreach ($idx as $id) {
            foreach ($verbs as $verb) {
                $fields[] = $id . '(`' . $verb . '`) as ' . $id . '_' . $verb;
            }
        }
        $select = "service, " . implode(',', $fields);
        global $wpdb;
        $time = time();
        for ($i=0; $i<3; $i++) {
            $time_min = gmdate('Y-m-d', $time - $i * DAY_IN_SECONDS) . ' 00:00:00';
            $time_max = gmdate('Y-m-d', $time - $i * DAY_IN_SECONDS) . ' 23:59:59';
            $where = "timestamp>=%s AND timestamp<=%s";
            $sql = "SELECT " . $select . " FROM " . $wpdb->prefix.self::live_weather_station_quota_day_table() . " WHERE ";
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- custom plugin table, values bound by prepare().
            $sql .= $wpdb->prepare($where, $time_min, $time_max) . " GROUP BY service;";
            try {
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, values bound by prepare().
                $query = (array)$wpdb->get_results($sql);
                $query_a = (array)$query;
                foreach ($query_a as $val) {
                    $detail = (array)$val;
                    $replace = array('%s', '%s');
                    $args = array($time_min, $detail['service']);
                    foreach ($verbs as $verb) {
                        $replace[] = '%d';
                        $args[] = $detail['sum_'.$verb];
                        $rate = $detail['max_'.$verb] / 10;
                        if ($detail['max_'.$verb] % 10 > 0) {
                            $rate += 1;
                        }
                        $replace[] = '%f';
                        $args[] = $rate;
                        $replace[] = '%d';
                        $args[] = self::get_count_quota($detail['service'], $verb);
                        $replace[] = '%d';
                        $args[] = self::get_rate_quota($detail['service'], $verb);
                    }
                    $req = "REPLACE INTO " . $wpdb->prefix.self::live_weather_station_quota_year_table() . " VALUES (" . implode(',', $replace) . ");";
                    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, values bound by prepare().
                    $wpdb->query($wpdb->prepare($req, $args));
                }
            } catch (\Exception $ex) {
                //
            }
        }
    }

    /**
     * Delete old records.
     *
     * @since 3.2.0
     */
    public static function rotate() {
        self::compile();
        global $wpdb;
        $now = gmdate('Y-m-d', time() - 4 * DAY_IN_SECONDS) . ' 00:00:00';
        $sql = "DELETE FROM " . $wpdb->prefix.self::live_weather_station_quota_day_table() . " WHERE ";
        $sql .= "timestamp<%s;";
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, values bound by prepare().
        $wpdb->query($wpdb->prepare($sql, $now));
        $now = gmdate('Y-m-d', time() - YEAR_IN_SECONDS - DAY_IN_SECONDS) . ' 00:00:00';
        $sql = "DELETE FROM " . $wpdb->prefix.self::live_weather_station_quota_year_table() . " WHERE ";
        $sql .= "timestamp<%s;";
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, values bound by prepare().
        $wpdb->query($wpdb->prepare($sql, $now));
    }
}