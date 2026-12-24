<?php

namespace WeatherStation\System\Cache;
use WeatherStation\System\Logs\Logger;
use WeatherStation\System\SQL\Guard;
use WeatherStation\DB\Storage;
use WeatherStation\System\Schedules\Watchdog;
use WeatherStation\System\Environment\Manager as Env;

/**
 * The class to manage backend and frontend cache.
 *
 * @package Includes\System
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.0.0
 */
class Cache {

    use Storage;

    private $Live_Weather_Station;
    private $version;
    private $facility = 'Cache Manager';
    private static $chrono = array();
    private static $stats = array();
    private static $budget_pending = array();
    private static $query_group = 'live_weather_station_query';
    public static $backend_expiry = 900;   // 15 minutes
    public static $frontend_expiry = 119;  // 2 minutes - 1 second
    public static $widget_expiry = 119;    // 2 minutes - 1 second
    public static $dgraph_expiry = 119;    // 2 minutes - 1 second
    public static $ygraph_expiry = 43200;  // 12 hours
    public static $cgraph_expiry = 172800;  // 48 hours
    public static $wp_expiry = 7200;       // 2 hours
    public static $i18n_expiry = 43200;    // 12 hours
    public static $db_stat = 'stat';
    public static $db_stat_log = 'stat_log';
    public static $db_bg_processes = 'stat_bgp';
    public static $db_stat_quota = 'stat_quota';
    public static $db_stat_perf = 'stat_perf';
    public static $db_stat_perf_cache = 'stat_perf_cache';
    public static $db_stat_perf_cron = 'stat_perf_cron';
    public static $db_stat_perf_database = 'stat_perf_database';
    public static $db_stat_perf_event = 'stat_perf_event';
    public static $db_stat_perf_quota = 'stat_perf_quota';
    public static $db_stat_operational = 'stat_operational';
    public static $widget = 'lws_cache_widget';
    public static $dgraph = 'lws_cache_dgraph';
    public static $ygraph = 'lws_cache_ygraph';
    public static $cgraph = 'lws_cache_cgraph';
    public static $frontend = 'lws_cache_control';
    public static $backend = 'lws_cache_backend';
    public static $i18n = 'lws_i18n';

    /**
     * Initialize the class and set its properties.
     *
     * @param string $Live_Weather_Station The name of this plugin.
     * @param string $version The version of this plugin.
     * @since 3.0.0
     */
    public function __construct($Live_Weather_Station, $version) {
        $this->Live_Weather_Station = $Live_Weather_Station;
        $this->version = $version;
    }

    /**
     * Flush all the specified transient element.
     *
     * @param string $pref Optional. Prefix of transients to delete.
     * @param bool $expired Optional. Delete only expired transients.
     * @return integer Count of deleted transients.
     * @since 3.1.0
     *
     */
    private static function _flush($pref='lws_', $expired=true) {
    	$cron_id = Watchdog::init_chrono(Watchdog::$cache_flush_name);
        global $wpdb;
        $result = 0;
        if (wp_using_ext_object_cache()) {
            // With an external object cache the transients are not in the options table: nothing can be listed there. The
            // expired ones are evicted by the cache itself; a full purge empties the group of the transients when the cache
            // can do it.
            if (!$expired && function_exists('wp_cache_supports') && wp_cache_supports('flush_group') && function_exists('wp_cache_flush_group')) {
                wp_cache_flush_group('transient');
            }
            Watchdog::stop_chrono($cron_id);
            return 0;
        }
        if ($expired) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WordPress options table: expired transients of this plugin are purged live (a cached list would defeat the purge); the LIKE pattern and the timestamp go through $wpdb->prepare()
            $delete = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d;", $wpdb->esc_like('_transient_timeout_' . $pref) . '%', time()));
        }
        else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WordPress options table: expired transients of this plugin are purged live (a cached list would defeat the purge); the LIKE pattern and the timestamp go through $wpdb->prepare()
            $delete = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s;", $wpdb->esc_like('_transient_timeout_' . $pref) . '%'));
        }
        foreach($delete as $transient) {
            $key = str_replace('_transient_timeout_', '', $transient);
            if (delete_transient($key)) {
                $result += 1;
            }
            else {
                // The value is already gone: do not leave its timeout row behind.
                delete_option($transient);
            }
        }
        Watchdog::stop_chrono($cron_id);
        return $result;
    }

    /**
     * Init a chrono.
     *
     * @param string $cache_id The cached element slug.
     * @since 3.1.0
     *
     */
    private static function _init_chrono($cache_id) {
        self::$chrono[$cache_id] = microtime(true);
    }

    /**
     * Stop a chrono.
     *
     * @param string $cache_id The cached element slug.
     * @param boolean $hit Optional. True if it was in cache, false otherwise.
     * @since 3.1.0
     *
     */
    private static function _stop_chrono($cache_id, $hit=true) {
        if (array_key_exists($cache_id, self::$chrono)) {
            $time = round(1000*(microtime(true) - self::$chrono[$cache_id]), 0);
            unset(self::$chrono[$cache_id]);
            if ($time >=0) {
                $key = 'unknown';
                if ($hit) {
                    $pref = 'hit_';
                }
                else {
                    $pref = 'miss_';
                }
                if ((strpos($cache_id, self::$i18n)!==false) || (strpos($cache_id, self::$backend)!==false)) {
                    $key = 'backend';
                }
                if (strpos($cache_id, self::$widget)!==false) {
                    $key = 'widget';
                }
                if (strpos($cache_id, self::$frontend)!==false) {
                    $key = 'frontend';
                }
                if (strpos($cache_id, self::$dgraph)!==false) {
                    $key = 'dgraph';
                }
                if (strpos($cache_id, self::$ygraph)!==false) {
                    $key = 'ygraph';
                }
                if (strpos($cache_id, self::$cgraph)!==false) {
                    $key = 'cgraph';
                }
                if (!array_key_exists($key, self::$stats)) {
                    self::$stats[$key]['hit_count'] = 0;
                    self::$stats[$key]['hit_time'] = 0;
                    self::$stats[$key]['miss_count'] = 0;
                    self::$stats[$key]['miss_time'] = 0;
                }
                self::$stats[$key][$pref.'count'] += 1;
                self::$stats[$key][$pref.'time'] += $time;
            }
        }
    }

    /**
     * Get the value of a cached element.
     *
     * If the element does not exist, does not have a value, or has expired,
     * then the return value will be false.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @return mixed Value of element.
     * @since 3.0.0
     *
     */
    public static function get_backend($cache_id) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_backend_cache')) {
            return false;
        }
        else {
            self::_init_chrono(self::$backend.'_'.$cache_id);
            if ($r = live_weather_station_meta_uncache(self::$backend.'_'.$cache_id, self::$backend_expiry)) {
                self::_stop_chrono(self::$backend.'_'.$cache_id);
            }
            return $r;
        }
    }

    /**
     * Set/update the value of a cached element.
     *
     * You do not need to serialize values. If the value needs to be serialized, then
     * it will be serialized before it is set.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @param mixed $value Cached element value, must be serializable if non-scalar. Expected to not be SQL-escaped.
     * @return bool False if value was not set and true if value was set.
     * @since 3.0.0
     *
     */
    public static function set_backend($cache_id, $value) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_backend_cache')) {
            return false;
        }
        else {
            $r = live_weather_station_meta_cache(self::$backend.'_'.$cache_id, $value, self::$backend_expiry);
            self::_stop_chrono(self::$backend.'_'.$cache_id, false);
            return $r;
        }
    }

    /**
     * Delete the cached element.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @return bool True if successful, false otherwise.
     * @since 3.0.0
     *
     */
    public static function invalidate_backend($cache_id) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_backend_cache')) {
            return false;
        }
        else {
            return live_weather_station_meta_rmcache(self::$backend.'_'.$cache_id);
        }
    }

    /**
     * Flush all the cached element.
     *
     * @param bool $expired Optional. Delete only expired transients.
     * @return integer Count of deleted transients.
     * @since 3.0.0
     *
     */
    public static function flush_backend($expired=true) {
        return self::_flush(self::$backend.'_'.self::$db_stat, $expired);
    }

    /**
     * Flush the cached performance element.
     *
     * @param bool $expired Optional. Delete only expired transients.
     * @return integer Count of deleted transients.
     * @since 3.2.0
     *
     */
    public static function flush_performance($expired=true) {
        return self::_flush(self::$backend.'_'.self::$db_stat_perf, $expired);
    }

    /**
     * Get the value of a cached element.
     *
     * If the element does not exist, does not have a value, or has expired,
     * then the return value will be false.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @return mixed Value of element.
     * @since 3.0.0
     *
     */
    public static function get_frontend($cache_id) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_frontend_cache')) {
            return false;
        }
        else {
            self::_init_chrono(self::$frontend.'_'.$cache_id);
            if ($r = live_weather_station_meta_uncache(self::$frontend.'_'.$cache_id, self::$frontend_expiry)) {
                self::_stop_chrono(self::$frontend.'_'.$cache_id);
            }
            return $r;
        }
    }

    /**
     * Check that a write to the public caches (frontend, graph, widget) stays bounded.
     *
     * The name must fit in a transient name (172 characters), and the number of entries written per hour is capped
     * (same mechanism as the budget of the lttextual cache in DataOutput). The cap is far above what a site needs
     * (entries are shared between visitors and live 2 minutes); when it is reached, the value is just not cached.
     *
     * @param string $name The full name of the cache item.
     * @param string $bucket The name of the counter.
     * @param integer $max Optional. The maximum number of writes per hour (default: the option, 6000; 0 removes the limit).
     * @return boolean True if the item can be written.
     * @since 4.0.0
     */
    private static function public_write_allowed($name, $bucket, $max=null) {
        if (strlen($name) > 150) {
            return false;
        }
        if ($max === null) {
            $max = (int)apply_filters('live_weather_station_cache_budget', (int)get_option('live_weather_station_cache_budget', 6000), $bucket);
        }
        if ($max <= 0) {
            return true;
        }
        if (wp_using_ext_object_cache()) {
            // Atomic counter in the object cache: no write in the database at all.
            wp_cache_add($bucket, 0, 'live_weather_station', HOUR_IN_SECONDS);
            $count = wp_cache_incr($bucket, 1, 'live_weather_station');
            return ($count === false) || ((int)$count <= $max);
        }
        // Without an object cache each bookkeeping write is a database write: the items of one request are counted in
        // memory and written once, every 20 items and at the end of the request (the cap is soft, a few more items than
        // the cap can pass).
        $state = get_transient($bucket);
        $now = time();
        if (!is_array($state) || !isset($state['start'], $state['count']) || ($now - (int)$state['start']) >= HOUR_IN_SECONDS) {
            $state = array('start' => $now, 'count' => 0);
        }
        $pending = isset(self::$budget_pending[$bucket]) ? self::$budget_pending[$bucket] : 0;
        if ((int)$state['count'] + $pending >= $max) {
            return false;
        }
        if (empty(self::$budget_pending)) {
            register_shutdown_function(array(__CLASS__, 'flush_write_budgets'));
        }
        self::$budget_pending[$bucket] = $pending + 1;
        if (self::$budget_pending[$bucket] >= 20) {
            self::flush_write_budget($bucket);
        }
        return true;
    }

    /**
     * Adds the items counted in memory to the stored counter of one bucket.
     *
     * @param string $bucket The name of the counter.
     * @since 4.0.0
     */
    private static function flush_write_budget($bucket) {
        $pending = isset(self::$budget_pending[$bucket]) ? (int)self::$budget_pending[$bucket] : 0;
        if ($pending <= 0) {
            return;
        }
        $state = get_transient($bucket);
        $now = time();
        if (!is_array($state) || !isset($state['start'], $state['count']) || ($now - (int)$state['start']) >= HOUR_IN_SECONDS) {
            $state = array('start' => $now, 'count' => 0);
        }
        $state['count'] = (int)$state['count'] + $pending;
        self::$budget_pending[$bucket] = 0;
        set_transient($bucket, $state, HOUR_IN_SECONDS - min(HOUR_IN_SECONDS - 1, max(0, $now - (int)$state['start'])));
    }

    /**
     * Adds the items counted in memory to the stored counters, at the end of the request.
     *
     * @since 4.0.0
     */
    public static function flush_write_budgets() {
        foreach (array_keys(self::$budget_pending) as $bucket) {
            self::flush_write_budget($bucket);
        }
    }

    /**
     * Set/update the value of a cached element.
     *
     * You do not need to serialize values. If the value needs to be serialized, then
     * it will be serialized before it is set.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @param mixed $value Cached element value, must be serializable if non-scalar. Expected to not be SQL-escaped.
     * @return bool False if value was not set and true if value was set.
     * @since 3.0.0
     *
     */
    public static function set_frontend($cache_id, $value) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_frontend_cache')) {
            return false;
        }
        else {
            if (!self::public_write_allowed(self::$frontend.'_'.$cache_id, 'lws_frontend_cache_budget')) {
                return false;
            }
            $r = live_weather_station_meta_cache(self::$frontend.'_'.$cache_id, $value, self::$frontend_expiry);
            self::_stop_chrono(self::$frontend.'_'.$cache_id, false);
            return $r;
        }
    }

    /**
     * Delete the cached element.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @return bool True if successful, false otherwise.
     * @since 3.0.0
     *
     */
    public static function invalidate_frontend($cache_id) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_frontend_cache')) {
            return false;
        }
        else {
            return live_weather_station_meta_rmcache(self::$frontend.'_'.$cache_id);
        }
    }

    /**
     * Flush all the cached element.
     *
     * @param bool $expired Optional. Delete only expired transients.
     * @return integer Count of deleted transients.
     * @since 3.1.0
     *
     */
    public static function flush_frontend($expired=true) {
        return self::_flush(self::$frontend, $expired);
    }

    /**
     * Asks the page caches of the site to empty themselves, so that a page cached while a station was public
     * no longer shows it. Only the caches present on the site are called; others can hook the action.
     *
     * @return array The names of the page caches which were asked.
     * @since 4.0.0
     */
    public static function purge_page_caches() {
        $asked = array();
        if (function_exists('wp_cache_clear_cache')) {
            wp_cache_clear_cache();
            $asked[] = 'WP Super Cache';
        }
        if (function_exists('rocket_clean_domain')) {
            rocket_clean_domain();
            $asked[] = 'WP Rocket';
        }
        if (function_exists('w3tc_flush_all')) {
            w3tc_flush_all();
            $asked[] = 'W3 Total Cache';
        }
        if (function_exists('wpfc_clear_all_cache')) {
            wpfc_clear_all_cache(true);
            $asked[] = 'WP Fastest Cache';
        }
        if (function_exists('sg_cachepress_purge_cache')) {
            sg_cachepress_purge_cache();
            $asked[] = 'SiteGround Optimizer';
        }
        // Caches which listen to an action: calling it does nothing when they are absent.
        do_action('litespeed_purge_all');
        do_action('cache_enabler_clear_complete_cache');
        do_action('breeze_clear_all_cache');
        do_action('wphb_clear_page_cache');
        do_action('rt_nginx_helper_purge_all');
        do_action('live_weather_station_purge_page_cache');
        return $asked;
    }

    /**
     * Get the value of a cached element.
     *
     * If the element does not exist, does not have a value, or has expired,
     * then the return value will be false.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @param string $mode Optional. The mode in which searching for.
     * @return mixed Value of element.
     * @since 3.4.0
     *
     */
    public static function get_graph($cache_id, $mode='daily') {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if ($mode == 'climat') {
            $id = self::$cgraph.'_'.$cache_id;
            $expiry = self::$cgraph_expiry;
            $cache = (bool)get_option('live_weather_station_cgraph_cache');
        }
        elseif ($mode == 'yearly') {
            $id = self::$ygraph.'_'.$cache_id;
            $expiry = self::$ygraph_expiry;
            $cache = (bool)get_option('live_weather_station_ygraph_cache');
        }
        else {
            $id = self::$dgraph.'_'.$cache_id;
            $expiry = self::$dgraph_expiry;
            $cache = (bool)get_option('live_weather_station_dgraph_cache');
        }
        if (!$cache) {
            return false;
        }
        else {
            self::_init_chrono($id);
            if ($r = live_weather_station_meta_uncache($id, $expiry)) {
                self::_stop_chrono($id);
            }
            return $r;
        }
    }

    /**
     * Set/update the value of a cached element.
     *
     * You do not need to serialize values. If the value needs to be serialized, then
     * it will be serialized before it is set.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @param string $mode The mode in which searching for.
     * @param mixed $value Cached element value, must be serializable if non-scalar. Expected to not be SQL-escaped.
     * @return bool False if value was not set and true if value was set.
     * @since 3.4.0
     *
     */
    public static function set_graph($cache_id, $mode, $value) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if ($mode == 'climat') {
            $id = self::$cgraph.'_'.$cache_id;
            $expiry = self::$cgraph_expiry;
            $cache = (bool)get_option('live_weather_station_cgraph_cache');
        }
        elseif ($mode == 'yearly') {
            $id = self::$ygraph.'_'.$cache_id;
            $expiry = self::$ygraph_expiry;
            $cache = (bool)get_option('live_weather_station_ygraph_cache');
        }
        else {
            $id = self::$dgraph.'_'.$cache_id;
            $expiry = self::$dgraph_expiry;
            $cache = (bool)get_option('live_weather_station_dgraph_cache');
        }
        if (!$cache) {
            return false;
        }
        else {
            if (!self::public_write_allowed($id, 'lws_graph_cache_budget')) {
                return false;
            }
            $r = live_weather_station_meta_cache($id, $value, $expiry);
            self::_stop_chrono($id, false);
            return $r;
        }
    }

    /**
     * Delete the cached element.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @param string $mode Optional. The mode in which searching for.
     * @return bool True if successful, false otherwise.
     * @since 3.4.0
     *
     */
    public static function invalidate_graph($cache_id, $mode='daily') {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if ($mode == 'climat') {
            $id = self::$cgraph.'_'.$cache_id;
            $cache = (bool)get_option('live_weather_station_cgraph_cache');
        }
        elseif ($mode == 'yearly') {
            $id = self::$ygraph.'_'.$cache_id;
            $cache = (bool)get_option('live_weather_station_ygraph_cache');
        }
        else {
            $id = self::$dgraph.'_'.$cache_id;
            $cache = (bool)get_option('live_weather_station_dgraph_cache');
        }
        if (!$cache) {
            return false;
        }
        else {
            return live_weather_station_meta_rmcache($id);
        }
    }

    /**
     * Flush all the cached element.
     *
     * @param bool $expired Optional. Delete only expired transients.
     * @return integer Count of deleted transients.
     * @since 3.4.0
     *
     */
    public static function flush_graph($expired=true) {
        return self::_flush(self::$dgraph, $expired) + self::_flush(self::$ygraph, $expired) + self::_flush(self::$cgraph, $expired);
    }

    /**
     * Get the value of a cached element.
     *
     * If the element does not exist, does not have a value, or has expired,
     * then the return value will be false.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @return mixed Value of element.
     * @since 3.1.0
     *
     */
    public static function get_widget($cache_id) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_widget_cache')) {
            return false;
        }
        else {
            self::_init_chrono(self::$widget.'_'.$cache_id);
            if ($r = live_weather_station_meta_uncache(self::$widget.'_'.$cache_id, self::$widget_expiry)) {
                self::_stop_chrono(self::$widget.'_'.$cache_id);
            }
            return $r;
        }
    }

    /**
     * Set/update the value of a cached element.
     *
     * You do not need to serialize values. If the value needs to be serialized, then
     * it will be serialized before it is set.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @param mixed $value Cached element value, must be serializable if non-scalar. Expected to not be SQL-escaped.
     * @return bool False if value was not set and true if value was set.
     * @since 3.1.0
     *
     */
    public static function set_widget($cache_id, $value) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_widget_cache')) {
            return false;
        }
        else {
            if (!self::public_write_allowed(self::$widget.'_'.$cache_id, 'lws_widget_cache_budget')) {
                return false;
            }
            $r = live_weather_station_meta_cache(self::$widget.'_'.$cache_id, $value, self::$widget_expiry);
            self::_stop_chrono(self::$widget.'_'.$cache_id, false);
            return $r;
        }
    }

    /**
     * Delete the cached element.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @return bool True if successful, false otherwise.
     * @since 3.1.0
     *
     */
    public static function invalidate_widget($cache_id) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_widget_cache')) {
            return false;
        }
        else {
            return live_weather_station_meta_rmcache(self::$widget.'_'.$cache_id);
        }
    }

    /**
     * Flush all the cached element.
     *
     * @param bool $expired Optional. Delete only expired transients.
     * @return integer Count of deleted transients.
     * @since 3.1.0
     *
     */
    public static function flush_widget($expired=true) {
        return self::_flush(self::$widget, $expired);
    }

    /**
     * Get the value of a cached element.
     *
     * If the element does not exist, does not have a value, or has expired,
     * then the return value will be false.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @return mixed Value of element.
     * @since 3.1.0
     *
     */
    public static function get_i18n($cache_id) {
        self::_init_chrono(self::$i18n.'_'.$cache_id);
        if ($r = live_weather_station_meta_uncache(self::$i18n.'_'.$cache_id, self::$i18n_expiry)) {
            self::_stop_chrono(self::$i18n.'_'.$cache_id);
        }
        return $r;
    }

    /**
     * Set/update the value of a cached element.
     *
     * You do not need to serialize values. If the value needs to be serialized, then
     * it will be serialized before it is set.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @param mixed $value Cached element value, must be serializable if non-scalar. Expected to not be SQL-escaped.
     * @return bool False if value was not set and true if value was set.
     * @since 3.1.0
     *
     */
    public static function set_i18n($cache_id, $value) {
        $r = live_weather_station_meta_cache(self::$i18n.'_'.$cache_id, $value, self::$i18n_expiry);
        self::_stop_chrono(self::$i18n.'_'.$cache_id, false);
        return $r;
    }

    /**
     * Delete the cached element.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @return bool True if successful, false otherwise.
     * @since 3.1.0
     *
     */
    public static function invalidate_i18n($cache_id) {
        return live_weather_station_meta_rmcache(self::$i18n.'_'.$cache_id);
    }

    /**
     * Flush all the cached element.
     *
     * @param bool $expired Optional. Delete only expired transients.
     * @return integer Count of deleted transients.
     * @since 3.1.0
     *
     */
    public static function flush_i18n($expired=true) {
        return self::_flush(self::$i18n, $expired);
    }

    /**
     * Get the value of a cached element.
     *
     * If the element does not exist, does not have a value, or has expired,
     * then the return value will be false.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @return mixed Value of element.
     * @since 3.0.0
     *
     */
    public static function get_query($cache_id) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_query_cache')) {
            return false;
        }
        else {
            return wp_cache_get(self::query_key($cache_id), self::$query_group);
        }
    }

    /**
     * Set/update the value of a cached element.
     *
     * You do not need to serialize values. If the value needs to be serialized, then
     * it will be serialized before it is set.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @param mixed $value Cached element value, must be serializable if non-scalar. Expected to not be SQL-escaped.
     * @param integer $expiry Optional. Override default cache expiry time.
     * @return bool False if value was not set and true if value was set.
     * @since 3.0.0
     *
     */
    public static function set_query($cache_id, $value, $expiry=null) {
        if (!$expiry) {
            $expiry = self::$wp_expiry;
        }
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_query_cache')) {
            return false;
        }
        else {
            return wp_cache_set(self::query_key($cache_id), $value, self::$query_group, $expiry);
        }
    }

    /**
     * Delete the cached element.
     *
     * @param string $cache_id The cached element slug. Expected to not be SQL-escaped.
     * @return bool True if successful, false otherwise.
     * @since 3.0.0
     *
     */
    public static function invalidate_query($cache_id) {
        $cache_id = Env::get_cache_prefix() . $cache_id;
        if (!(bool)get_option('live_weather_station_query_cache')) {
            return false;
        }
        else {
            return wp_cache_delete(self::query_key($cache_id), self::$query_group);
        }
    }

    /**
     * Flush the cache.
     *
     * @return bool True if successful, false otherwise.
     * @since 3.0.0
     *
     */
    public static function flush_query() {
        if (!(bool)get_option('live_weather_station_query_cache')) {
            return false;
        }
        // Only the items of the plugin are concerned (the whole object cache of the site is not emptied, which is
        // costly and hits every other plugin): the keys carry a version, a new version makes the old items unreachable
        // (they expire by themselves).
        return wp_cache_set('version', self::new_query_version(), self::$query_group);
    }

    /**
     * Get a new version tag for the query cache.
     *
     * @return string The tag.
     * @since 4.0.0
     */
    private static function new_query_version() {
        return str_replace('.', '', (string)microtime(true)) . wp_rand(10, 99);
    }

    /**
     * Get the key of a query cache item, which carries the current version of the cache.
     *
     * @param string $cache_id The cached element slug (with its prefix).
     * @return string The key.
     * @since 4.0.0
     */
    private static function query_key($cache_id) {
        $version = wp_cache_get('version', self::$query_group);
        if ($version === false) {
            $version = self::new_query_version();
            wp_cache_set('version', $version, self::$query_group);
        }
        return $version . '_' . $cache_id;
    }

    /**
     * Flush all cached elements.
     *
     * @param bool $expired Optional. Delete only expired transients.
     * @return integer Count of deleted transients.
     * @since 3.1.0
     *
     */
    public static function flush_full($expired=true) {
        $result = 0;
        $result += self::flush_backend($expired);
        $result += self::flush_frontend($expired);
        $result += self::flush_performance($expired);
        $result += self::flush_widget($expired);
        $result += self::flush_graph($expired);
        if (!$expired) {
            $result += self::flush_i18n($expired);
        }
        return $result;
    }

    /**
     * Reset the plugin cache.
     *
     * @since 3.2.0
     */
    public static function reset(){
        self::_flush('lws_', false);
        Logger::notice('Cache Manager',null,null,null,null,null,null,'Cache has been reset.');
    }

    /**
     * Flush all obsolete cached items.
     *
     * @since 3.1.0
     */
    public function flush(){
        $result = self::flush_full();
        if ($result > 0) {
            if ($result == 1) {
                Logger::notice($this->facility,null,null,null,null,null,null,'1 obsolete item flushed.');
            }
            if ($result > 1) {
                Logger::notice($this->facility,null,null,null,null,null,null,$result . ' obsolete items flushed.');
            }
        }
        else {
            Logger::info($this->facility,null,null,null,null,null,null,'No obsolete item to flush.');
        }
    }

    /**
     * Write cache stats.
     *
     * @since 3.1.0
     */
    public static function write_stats(){
        $now = gmdate('Y-m-d H') . ':00:00';
        global $wpdb;
        $err_bup = $wpdb->show_errors(false);
        $fields = array ('hit_count', 'hit_time', 'miss_count', 'miss_time');
        $field_insert = array('timestamp');
        $value_insert = array('%s');
        $value_update = array();
        $args_insert = array($now);
        $args_update = array();
        foreach (self::$stats as $key => $values) {
            foreach ($fields as $field) {
                if (self::$stats[$key][$field] >0) {
                    $column = Guard::ident($key.'_'.$field);
                    if ($column === null) {
                        continue;
                    }
                    $type = (substr($field, -5) === '_time') ? '%f' : '%d';
                    $field_insert[] = $column;
                    $value_insert[] = $type;
                    $args_insert[] = self::$stats[$key][$field];
                    $value_update[] = $column . '=' . $column . '+' . $type;
                    $args_update[] = self::$stats[$key][$field];
                }
            }
        }
        if (count($value_update) > 0) {
            $sql = "INSERT INTO " . $wpdb->prefix.self::live_weather_station_performance_cache_table() . " ";
            $sql .= "(" . implode(',', $field_insert) . ") ";
            $sql .= "VALUES (" . implode(',', $value_insert) . ") ";
            $sql .= "ON DUPLICATE KEY UPDATE " . implode(',', $value_update) . ";";
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table live_weather_station_performance_cache: column names are checked by Guard::ident(), values are bound through the %d/%f placeholders of $wpdb->prepare(); write path, cannot be cached
            $wpdb->query($wpdb->prepare($sql, array_merge($args_insert, $args_update)));
        }
        $wpdb->show_errors($err_bup);
    }

    /**
     * Delete old records.
     *
     * @since 3.1.0
     */
    public static function rotate() {
        global $wpdb;
        $now = gmdate('Y-m-d H:i:s', time() - MONTH_IN_SECONDS);
        $sql = "DELETE FROM " . $wpdb->prefix.self::live_weather_station_performance_cache_table() . " WHERE ";
        $sql .= "timestamp<%s;";
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table live_weather_station_performance_cache: table name from self::live_weather_station_performance_cache_table(), the date is bound by $wpdb->prepare(); write path, cannot be cached
        $wpdb->query($wpdb->prepare($sql, $now));
    }
}