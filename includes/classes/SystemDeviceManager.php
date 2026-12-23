<?php

namespace WeatherStation\System\Device;

use WeatherStation\DB\Query;
use WeatherStation\System\Schedules\Watchdog;
use WeatherStation\System\Logs\Logger;
use WeatherStation\Data\History\Builder as HistoryBuilder;
use WeatherStation\System\Cache\Cache;
use WeatherStation\Data\Type\Description;

/**
 * This class is responsible for device & modules management.
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.4.0
 */

class Manager
{

    use Query;
    use Description;

    private $Live_Weather_Station;
    private $version;
    private $facility = 'Device Manager';
    private $stations = array();

    /**
     * Synchronize the module details table.
     *
     * @return boolean False if operation fails, true otherwise.
     *
     * @since 3.5.0
     */
    public static function synchronize_modules() {
        $result = true;
        try {
            global $wpdb;
            $table_name = $wpdb->prefix.self::live_weather_station_measurements_table();
            $sql = "SELECT device_id, module_id, module_name, module_type FROM `" . $table_name . "` WHERE module_id in (SELECT DISTINCT module_id FROM `" . $table_name . "`) GROUP BY device_id, module_id;" ;
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table live_weather_station_measurements: $sql holds only the table name from self::live_weather_station_measurements_table(), no value; modules are read live to synchronize them
            $devices = $wpdb->get_results($sql, ARRAY_A);
            foreach ($devices as $device) {
                self::insert_update_table(self::live_weather_station_module_detail_table(), $device);
            }
            Cache::flush_query();
        }
        catch (\Exception $ex) {
            $result = false;
        }
        return $result;
    }

    /**
     * Indicates whether a module is hidden or visible.
     *
     * @param string $device_id The device id.
     * @param string $module_id The module id.
     * @return boolean False is module is hidden, true otherwise.
     *
     * @since 3.5.0
     */
    public static function is_visible($device_id, $module_id) {
        $result = true;
        $list = self::get_modules_details($device_id);
        foreach ($list as $module) {
            if ($module['module_id'] == $module_id) {
                $result = !(bool)$module['hidden'];
                break;
            }
        }
        return $result;
    }

    /**
     * Indicates whether a module is hardware or virtual/software.
     *
     * @param string $device_type The type of the device.
     * @return boolean False is module is virtual/software, true otherwise.
     *
     * @since 3.6.0
     */
    public static function is_hardware($device_type) {
        return ((strpos(strtolower($device_type), 'amodule') === 1) || (strtolower($device_type) === 'namain'));
    }

    /**
     * Returns the module name.
     *
     * @param string $device_id The device id.
     * @param string $module_id The module id.
     * @return string The module name.
     *
     * @since 3.5.0
     */
    public static function get_module_name($device_id, $module_id) {
        $result = 'unknown';
        $list = self::get_modules_details($device_id);
        foreach ($list as $module) {
            if ($module['module_id'] == $module_id) {
                $result = $module['screen_name'];
                if ($result == '') {
                    $result = $module['module_name'];
                }
                break;
            }
        }
        if ($result === 'unknown') {
            global $wpdb;
            $table_name = $wpdb->prefix . self::live_weather_station_measurements_table();
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- every value goes through the %s placeholders of $wpdb->prepare(); the table name is $wpdb->prefix plus a plugin table helper (self::live_weather_station_*_table()), not a request value
            $sql = $wpdb->prepare("SELECT DISTINCT module_type, module_name FROM " . $table_name . " WHERE device_id=%s AND module_id=%s;", $device_id, $module_id);
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, name from a plugin table helper; $sql was built by $wpdb->prepare() on the line above (values bound by %s placeholders); data is read or modified live (measurements, modules, history export), caching would return stale rows
            $query = $wpdb->get_results($sql, ARRAY_A);
            if (count($query) > 0) {
                $m = array();
                $m['device_id'] = $device_id;
                $m['module_id'] = $module_id;
                $m['module_type'] = $query[0]['module_type'];
                $m['module_name'] = $query[0]['module_name'];
                $m['screen_name'] = '';
                $m['hidden'] = 0;
                $modules = array();
                $modules[] = $m;
                if (self::set_modules_details($modules)) {
                    $result = $query[0]['module_name'];
                }
            }
        }
        return $result;
    }

    /**
     * Get a detailed array about modules.
     *
     * @param string $device_id The device id.
     * @return array An array of the modules details (same structure as set_modules_details).
     *
     * @since 3.5.0
     */
    public static function get_modules_details($device_id) {
        $cache_id = 'module-detail-' . $device_id;
        $result = Cache::get_query($cache_id) ;
        if ($result === false) {
            try {
                global $wpdb;
                $table_name = $wpdb->prefix . self::live_weather_station_module_detail_table();
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- every value goes through the %s placeholders of $wpdb->prepare(); the table name is $wpdb->prefix plus a plugin table helper (self::live_weather_station_*_table()), not a request value
                $sql = $wpdb->prepare("SELECT * FROM `" . $table_name . "` WHERE device_id = %s;", $device_id);
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, name from a plugin table helper; $sql was built by $wpdb->prepare() on the line above (values bound by %s placeholders); data is read or modified live (measurements, modules, history export), caching would return stale rows
                $result = $wpdb->get_results($sql, ARRAY_A);
                Cache::set_query($cache_id, $result);
            } catch (\Exception $ex) {
                $result = array();
            }
        }
        return $result;
    }

    /**
     * Get an array of modules names.
     *
     * @param string $device_id The device id.
     * @return array An array of the modules names.
     *
     * @since 3.7.0
     */
    public static function get_modules_names($device_id) {
        $modules = self::get_modules_details($device_id);
        $result = array();
        foreach ($modules as $module) {
            $result[$module['module_id']] = $module['module_name'];
        }
        return $result;
    }

    /**
     * Set a detailed array about modules.
     *
     * @param array $modules Details about the modules (same structure as get_modules_details).
     * @return boolean True if operation was successful, false otherwise.
     *
     * @since 3.5.0
     */
    public static function set_modules_details($modules) {
        $device_id = '';
        if (count($modules) > 0) {
            $device_id = $modules[0]['device_id'];
        }
        $cache_id = 'module-detail-' . $device_id;
        $result = true;
        try {
            foreach ($modules as $module) {
                if (!array_key_exists('screen_name', $module)) {
                    $module['screen_name'] = '';
                }
                self::insert_update_table(self::live_weather_station_module_detail_table(), $module);
            }
            Cache::invalidate_query($cache_id);
        }
        catch (\Exception $ex) {
            $result = false;
        }
        return $result;
    }

    /**
     * Reset modules.
     *
     * @param string $device_id Device id of the station.
     * @return boolean True if operation was successful, false otherwise.
     * @since 3.8.0
     */
    public static function reset_modules_details($device_id) {
        $cache_id = 'module-detail-' . $device_id;
        $result = true;
        try {
            global $wpdb;
            $table_name = $wpdb->prefix . self::live_weather_station_module_detail_table();
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- every value goes through the %s placeholders of $wpdb->prepare(); the table name is $wpdb->prefix plus a plugin table helper (self::live_weather_station_*_table()), not a request value
            $sql = $wpdb->prepare("DELETE FROM ".$table_name." WHERE device_id=%s", $device_id);
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, name from a plugin table helper; $sql was built by $wpdb->prepare() on the line above (values bound by %s placeholders); data is read or modified live (measurements, modules, history export), caching would return stale rows
            $wpdb->query($sql);
            Cache::invalidate_query($cache_id);
            self::synchronize_modules();
        }
        catch (\Exception $ex) {
            $result = false;
        }
        return $result;
    }

    /**
     * Initialize the class and set its properties.
     *
     * @since 3.4.0
     * @param string $Live_Weather_Station The name of this plugin.
     * @param string $version The version of this plugin.
     */
    public function __construct($Live_Weather_Station, $version) {
        $this->Live_Weather_Station = $Live_Weather_Station;
        $this->version = $version;
    }

    /**
     * Cron to execute once a day to execute the device management.
     *
     * @since 3.4.0
     */
    public function cron() {
        $cron_id = Watchdog::init_chrono(Watchdog::$device_management_name);
        $this->manage_netatmo();
        Watchdog::stop_chrono($cron_id);

        if (count($this->stations) > 0) {
            $cron_id = Watchdog::init_chrono(Watchdog::$history_build_name);
            $hb = new HistoryBuilder(LIVE_WEATHER_STATION_PLUGIN_NAME, LIVE_WEATHER_STATION_VERSION);
            foreach ($this->stations as $device_id) {
                $hb->build_for($this->get_station_information_by_station_id($device_id));
            }
            Cache::flush_full(false);
            Watchdog::stop_chrono($cron_id);
        }
    }

    /**
     * Device manager for Netatmo.
     * For now manage add/remove of wind and rain gauge.
     *
     * @since 3.4.0
     */
    private function manage_netatmo() {
        $single_module = array('NAModule2', 'NAModule3');
        $stations = $this->get_all_netatmo_stations();
        foreach ($stations as $station) {
            $managed = array();
            foreach ($single_module as $module) {
                $managed[$module] = array();
                if ($m = $this->get_duplicate_data($station['station_id'], $module)) {
                    $managed[$module][] = $station['station_id'];
                    foreach ($m['old'] as $old) {
                        $this->delete_duplicate_data($station['station_id'], $old);
                    }
                }
                if ($m = $this->get_duplicate_data_histo($station['station_id'], $module, self::live_weather_station_histo_daily_table())) {
                    $managed[$module][] = $station['station_id'];
                    foreach ($m['old'] as $old) {
                        $this->rename_duplicate_data($station['station_id'], $m['new'], $old, self::live_weather_station_histo_daily_table());
                    }
                }
                if ($m = $this->get_duplicate_data_histo($station['station_id'], $module, self::live_weather_station_histo_yearly_table())) {
                    $managed[$module][] = $station['station_id'];
                    foreach ($m['old'] as $old) {
                        $this->rename_duplicate_data($station['station_id'], $m['new'], $old, self::live_weather_station_histo_yearly_table());
                    }
                }
            }
            foreach ($single_module as $module) {
                if (count($managed[$module]) > 0) {
                    if (!in_array($station['station_id'], $this->stations)) {
                        $this->stations[] = $station['station_id'];
                    }
                    Logger::warning($this->facility, $this->get_service_name(0), $station['station_id'], $station['station_name'], null, null, null, sprintf('The new %s has been fully integrated.', live_weather_station_lcfirst($this->get_module_type($module))));
                }
            }
        }
    }

    /**
     * Get duplicate modules.
     *
     * @param string $device_id The station.
     * @param string $module The module type.
     * @param string $table The module type.
     * @return boolean|array The duplicated modules.
     * @since 3.4.0
     */
    private function get_duplicate_data_histo($device_id, $module, $table) {
        $result = array();
        $rows = array();
        global $wpdb;
        $table_name = $wpdb->prefix . $table;
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- every value goes through the %s placeholders of $wpdb->prepare(); the table name is $wpdb->prefix plus a plugin table helper (self::live_weather_station_*_table()), not a request value
        $sql = $wpdb->prepare("SELECT module_id, MAX(`timestamp`) as val FROM " . $table_name . " WHERE `device_id`=%s AND `module_type`=%s GROUP BY module_id;", $device_id, $module);
        try {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, name from a plugin table helper; $sql was built by $wpdb->prepare() on the line above (values bound by %s placeholders); data is read or modified live (measurements, modules, history export), caching would return stale rows
            $query = (array)$wpdb->get_results($sql);
            $query_a = (array)$query;
            foreach ($query_a as $val) {
                $rows[] = (array)$val;
            }
        } catch (\Exception $ex) {
            //
        }
        if (count($rows) > 1) {
            $time = 0;
            $new = '';
            foreach ($rows as $row) {
                if (strtotime($row['val']) > $time) {
                    if ($new != '') {
                        $result['old'][] = $new;
                    }
                    $time = strtotime($row['val']);
                    $new = $row['module_id'];
                }
                else {
                    $result['old'][] = $row['module_id'];
                }
            }
            $result['new'] = $new;
            return $result;
        }
        else {
            return false;
        }
    }

    /**
     * Get duplicate modules.
     *
     * @param string $device_id The station.
     * @param string $module The module type.
     * @return boolean|array The duplicated modules.
     * @since 3.4.0
     */
    private function get_duplicate_data($device_id, $module) {
        $result = array();
        $rows = array();
        global $wpdb;
        $table_name = $wpdb->prefix . self::live_weather_station_measurements_table();
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- every value goes through the %s placeholders of $wpdb->prepare(); the table name is $wpdb->prefix plus a plugin table helper (self::live_weather_station_*_table()), not a request value
        $sql = $wpdb->prepare("SELECT DISTINCT module_id, measure_value FROM " . $table_name . " WHERE `device_id`=%s AND `module_type`=%s AND `measure_type`='last_seen';", $device_id, $module);
        try {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, name from a plugin table helper; $sql was built by $wpdb->prepare() on the line above (values bound by %s placeholders); data is read or modified live (measurements, modules, history export), caching would return stale rows
            $query = (array)$wpdb->get_results($sql);
            $query_a = (array)$query;
            foreach ($query_a as $val) {
                $rows[] = (array)$val;
            }
        } catch (\Exception $ex) {
            //
        }
        if (count($rows) > 1) {
            $time = 0;
            $new = '';
            foreach ($rows as $row) {
                if (strtotime($row['measure_value']) > $time) {
                    if ($new != '') {
                        $result['old'][] = $new;
                    }
                    $time = strtotime($row['measure_value']);
                    $new = $row['module_id'];
                }
                else {
                    $result['old'][] = $row['module_id'];
                }
            }
            $result['new'] = $new;
            return $result;
        }
        else {
            return false;
        }
    }

    /**
     * Delete one duplicate module.
     *
     * @param string $device_id The station.
     * @param string $old The module type.
     * @return bool True if operation was fully done, false otherwise.
     * @since 3.4.0
     */
    private function delete_duplicate_data($device_id, $old) {
        global $wpdb;
        $table_name = $wpdb->prefix . self::live_weather_station_measurements_table();
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- every value goes through the %s placeholders of $wpdb->prepare(); the table name is $wpdb->prefix plus a plugin table helper (self::live_weather_station_*_table()), not a request value
        $sql = $wpdb->prepare("DELETE FROM " . $table_name . " WHERE `device_id`=%s AND `module_id`=%s;", $device_id, $old);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, name from a plugin table helper; $sql was built by $wpdb->prepare() on the line above (values bound by %s placeholders); data is read or modified live (measurements, modules, history export), caching would return stale rows
        return $wpdb->query($sql);
    }

    /**
     * Rename one duplicate module.
     *
     * @param string $device_id The station.
     * @param string $new The new module id.
     * @param string $old The old module id.
     * @param string $table The module type.
     * @return bool True if operation was fully done, false otherwise.
     * @since 3.4.0
     */
    private function rename_duplicate_data($device_id, $new, $old, $table) {
        global $wpdb;
        $table_name = $wpdb->prefix . $table;
        // IGNORE: a point of the old module which has the same timestamp and measure as one of the new module would break the unique
        // key of the table and make the whole rename fail. Every other point moves to the new module, and only these
        // duplicates (a point of the new module already exists) are removed afterwards.
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- every value goes through the %s placeholders of $wpdb->prepare(); the table name is $wpdb->prefix plus a plugin table helper (self::live_weather_station_*_table()), not a request value
        $sql = $wpdb->prepare("UPDATE IGNORE " . $table_name . " SET `module_id`=%s WHERE `device_id`=%s AND `module_id`=%s;", $new, $device_id, $old);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, name from a plugin table helper; $sql was built by $wpdb->prepare() on the line above (values bound by %s placeholders); data is read or modified live (measurements, modules, history export), caching would return stale rows
        $result = $wpdb->query($sql);
        if ($result === false) {
            return false;
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- every value goes through the %s placeholders of $wpdb->prepare(); the table name is $wpdb->prefix plus a plugin table helper (self::live_weather_station_*_table()), not a request value
        $sql = $wpdb->prepare("DELETE FROM " . $table_name . " WHERE `device_id`=%s AND `module_id`=%s;", $device_id, $old);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, name from a plugin table helper; $sql was built by $wpdb->prepare() on the line above (values bound by %s placeholders); data is read or modified live (measurements, modules, history export), caching would return stale rows
        return ($wpdb->query($sql) !== false);
    }

}
