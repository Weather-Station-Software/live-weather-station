<?php

namespace WeatherStation\Data\History;

use WeatherStation\DB\Query;
use WeatherStation\System\Schedules\Watchdog;
use WeatherStation\System\Logs\Logger;
use WeatherStation\Data\DateTime\Conversion;

/**
 * This class is responsible of history cleaning.
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.4.0
 */

class Cleaner
{

    use Query;
    use Conversion;

    private $Live_Weather_Station;
    private $version;
    private $facility = 'History Cleaner';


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
     * Cron to execute once a day to execute the cleaning.
     *
     * @since 3.4.0
     */
    public function cron() {
        $cron_id = Watchdog::init_chrono(Watchdog::$history_clean_name);
        $this->clean();
        Watchdog::stop_chrono($cron_id);
    }

    /**
     * Main process of the cleaner.
     *
     * @since 3.4.0
     */
    private function clean() {
        $stations = $this->get_stations_list();
        foreach ($stations as $station) {
            $device_id = $station['station_id'];
            if ($this->delete_old_yearly_values($device_id, $station['loc_timezone'])) {
                Logger::notice($this->facility, null, $station['station_id'], $station['station_name'], null, null, null, 'Old historical data cleaned.');
            }
            else {
                Logger::info($this->facility, null, $station['station_id'], $station['station_name'], null, null, null, 'No old historical data to clean.');
            }
            $this->update_oldest_data($station);
        }
        if ($this->delete_old_daily_values()) {
            Logger::notice($this->facility, null, null, null, null, null, null, 'Stale daily data cleaned.');
        }
        if ($this->delete_old_medias()) {
            Logger::notice($this->facility, null, null, null, null, null, null, 'Old medias cleaned.');
        }
    }

    /**
     * Delete old medias.
     *
     * @return bool True if operation was fully done, false otherwise.
     * @since 3.6.0
     */
    private function delete_old_medias() {
        global $wpdb;
        $result = false;
        $table_name = $wpdb->prefix . self::live_weather_station_media_table();
        $purges = array('live_weather_station_picture_retention' => 'NAModuleP', 'live_weather_station_video_retention' => 'NAModuleV');
        foreach ($purges as $option => $module_type) {
            $retention = (int)get_option($option);
            if ($retention > 0) {
                $max = gmdate('Y-m-d H:i:s', self::get_local_n_days_ago_midnight(1 + $retention));
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- custom plugin table live_weather_station_medias: the table name is $wpdb->prefix plus a live_weather_station_*_table() method and every value is bound in prepare(), a purge must act on the live table
                $sql = $wpdb->prepare("DELETE FROM " . $table_name . " WHERE `timestamp`<=%s AND `module_type`=%s;", $max, $module_type);
                // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- custom plugin table live_weather_station_medias: query prepared above, a purge must act on the live table
                $deleted = $wpdb->query($sql);
                if ($deleted === false) {
                    Logger::error($this->facility, null, null, null, null, null, null, 'Unable to clean old medias (' . $module_type . ').');
                }
                $result = $result || ($deleted !== false && $deleted > 0);
            }
        }
        return $result;
    }

    /**
     * Delete old daily values.
     *
     * @return bool True if some rows were deleted, false otherwise.
     * @since 3.4.0
     */
    private function delete_old_daily_values() {
        $max = gmdate('Y-m-d', self::get_local_n_days_ago_midnight(3, 'UTC'));
        global $wpdb;
        $table_name = $wpdb->prefix . self::live_weather_station_histo_daily_table();
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- custom plugin table (live_weather_station_medias, _measurements_day, _measurements_year): the table name is $wpdb->prefix plus a live_weather_station_*_table() method and every value is bound with %s in prepare(), a purge must act on the live table
        $sql = $wpdb->prepare("DELETE FROM " . $table_name . " WHERE `timestamp`<=%s;", $max);
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- custom plugin table (live_weather_station_medias, _measurements_day, _measurements_year): the table name is $wpdb->prefix plus a live_weather_station_*_table() method and every value is bound with %s in prepare(), a purge must act on the live table
        $deleted = $wpdb->query($sql);
        if ($deleted === false) {
            Logger::error($this->facility, null, null, null, null, null, null, 'Unable to clean stale daily data.');
        }
        return ($deleted !== false && $deleted > 0);
    }

    /**
     * Delete old yearly values.
     *
     * @param string $device_id The station.
     * @param string $tz The timezone.
     * @return bool True if some rows were deleted, false otherwise.
     * @since 3.4.0
     */
    private function delete_old_yearly_values($device_id, $tz) {
        $retention = (int)get_option('live_weather_station_retention_history');
        if ($retention > 0) {
            $max = gmdate('Y-m-d', self::get_local_n_days_ago_midnight(7 * $retention, $tz));
            global $wpdb;
            $table_name = $wpdb->prefix . self::live_weather_station_histo_yearly_table();
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- custom plugin table (live_weather_station_medias, _measurements_day, _measurements_year): the table name is $wpdb->prefix plus a live_weather_station_*_table() method and every value is bound with %s in prepare(), a purge must act on the live table
            $sql = $wpdb->prepare("DELETE FROM " . $table_name . " WHERE `timestamp`<=%s AND `device_id`=%s;", $max, $device_id);
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- custom plugin table (live_weather_station_medias, _measurements_day, _measurements_year): the table name is $wpdb->prefix plus a live_weather_station_*_table() method and every value is bound with %s in prepare(), a purge must act on the live table
            $deleted = $wpdb->query($sql);
            if ($deleted === false) {
                Logger::error($this->facility, null, $device_id, null, null, null, null, 'Unable to clean old historical data.');
            }
            return ($deleted !== false && $deleted > 0);
        }
        else {
            return false;
        }
    }

    /**
     * Update the value 'oldest_data' for a station.
     *
     * @param array $station The station.
     * @since 3.4.0
     */
    private function update_oldest_data($station) {
        if ($date = $this->get_oldest_data($station)) {
            $station['oldest_data'] = $date;
            $this->update_stations_table($station);
            Logger::debug($this->facility, null, $station['station_id'], $station['station_name'], null, null, null, '"oldest_data" field updated.');
        }
    }

}