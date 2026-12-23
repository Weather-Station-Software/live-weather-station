<?php

namespace WeatherStation\SDK\Realtime\Plugin;

use WeatherStation\System\Logs\Logger;
use WeatherStation\SDK\Generic\FileClient;
use WeatherStation\Data\Dashboard\Handling as Dashboard_Manipulation;
use WeatherStation\Data\ID\Handling as Id_Manipulation;
use WeatherStation\SDK\Generic\Plugin\Ephemeris\Computer as Ephemeris_Computer;
use WeatherStation\SDK\Generic\Plugin\Weather\Index\Computer as Weather_Index_Computer;
use WeatherStation\Data\DateTime\Conversion;
use WeatherStation\Data\Type\Description;
use WeatherStation\Data\Unit\Conversion as Units;
use WeatherStation\System\Schedules\Watchdog;


/**
 * Realtime station client for Weather Station plugin.
 *
 * @package Includes\Traits
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.0.0
 */
trait StationClient {

    use Dashboard_Manipulation, Id_Manipulation, Conversion, Description, Units;

    protected $facility = 'Weather Collector';
    protected $service = 'File Handler - Realtime';

    /**
     * Converts a time of the day of the file (hh:mm, station time) into a UTC date.
     *
     * @param string $hhmm The time of the day, as written in the file.
     * @param integer $locat_ts The time of the file, as a timestamp which reads the local time (see format_and_store()).
     * @param string $timezone The timezone of the station.
     * @param string $default UTC date to return when the time is not readable.
     * @return string The UTC date (Y-m-d H:i:s) of the last occurrence of this time, never later than the time of the file.
     * @since 4.0.0
     */
    private function get_time_of_the_day($hhmm, $locat_ts, $timezone, $default) {
        if (!preg_match('/^([01]?[0-9]|2[0-3])[:.]([0-5][0-9])/', trim((string)$hhmm), $m)) {
            return $default;
        }
        $day = gmdate('Y-m-d', $locat_ts);
        $local = gmmktime((int)$m[1], (int)$m[2], 0, (int)substr($day, 5, 2), (int)substr($day, 8, 2), (int)substr($day, 0, 4));
        if ($local > $locat_ts) {
            $local -= 86400;
        }
        return gmdate('Y-m-d H:i:s', $this->get_date_from_tz($local, $timezone));
    }

    /**
     * Format and store data.
     *
     * @param string $raw_data Weather raw data.
     * @param array $station Station array.
     * @throws \Exception
     * @since 3.0.0
     */
    private function format_and_store($raw_data, $station) {
        if (is_string($raw_data) && strpos($raw_data, 'Err #') === 0) {
            // The file could not be fetched: get_data() already explains why.
            throw new \Exception($raw_data); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- the message is only logged by the caller (Logger), never printed.
        }
        $error = '';
        $weather = $this->explode_data($raw_data, $error);
        if ($weather === false) {
            throw new \Exception('Bad file format: ' . $error); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- the message is only logged by the caller (Logger), never printed.
        }
        Logger::debug($this->facility, $this->service, null, null, null, null, null, Logger::dump($weather));
        $timezone = $station['loc_timezone'];
        $locat_ts = gmmktime($weather[1][0].$weather[1][1], $weather[1][3].$weather[1][4], $weather[1][6].$weather[1][7], $weather[0][3].$weather[0][4], $weather[0][0].$weather[0][1], '20'.$weather[0][strlen($weather[0])-2].$weather[0][strlen($weather[0])-1]);
        $timestamp = gmdate('Y-m-d H:i:s', $this->get_date_from_tz($locat_ts, $timezone));
        $wind_unit = 0;
        switch (strtolower($weather[13])) {
            case 'm/s':
                $wind_unit = 2;
                break;
            case 'mph':
                $wind_unit = 1;
                break;
            case 'kts':
                $wind_unit = 4;
                break;
        }
        $temperature_unit = 0;
        switch (strtolower($weather[14])) {
            case 'f':
                $temperature_unit = 1;
                break;
            case 'k':
                $temperature_unit = 2;
                break;
        }
        if (strtolower($weather[15]) == 'in') {
            $pressure_unit = 1;
        }
        else {
            $pressure_unit = 0;
        }
        if (strtolower($weather[16]) == 'in') {
            $rain_unit = 1;
        }
        else {
            $rain_unit = 0;
        }


        // NAMain
        $type = 'NAMain';
        $updates['device_id'] = $station['station_id'];
        $updates['device_name'] = $station['station_name'];
        $updates['module_id'] = $station['station_id'];
        $updates['module_type'] = $type;
        $updates['module_name'] = $this->get_fake_module_name($type);
        $updates['measure_timestamp'] = gmdate('Y-m-d H:i:s');
        $updates['measure_type'] = 'last_refresh';
        $updates['measure_value'] = gmdate('Y-m-d H:i:s');
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'last_seen';
        $updates['measure_value'] = $timestamp;
        $updates['measure_timestamp'] = $timestamp;
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'loc_city';
        $updates['measure_value'] = $station['loc_city'];
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'loc_country';
        $updates['measure_value'] = $station['loc_country_code'];
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'loc_timezone';
        $updates['measure_value'] = $station['loc_timezone'];
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'loc_altitude';
        $updates['measure_value'] = $station['loc_altitude'];
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'loc_latitude';
        $updates['measure_value'] = $station['loc_latitude'];
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'loc_longitude';
        $updates['measure_value'] = $station['loc_longitude'];
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'pressure_sl';
        $updates['measure_value'] = $this->get_reverse_pressure($weather[10], $pressure_unit);
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'pressure';
        $updates['measure_value'] = $this->convert_from_mslp_to_baro($updates['measure_value'], $station['loc_altitude'], $this->get_reverse_temperature($weather[2], $temperature_unit));
        $pressure_ref = $updates['measure_value'];
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'battery';
        $updates['measure_value'] = 100;
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'signal';
        $updates['measure_value'] = 9999;
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'firmware';
        $updates['measure_value'] = $weather[38] . ' / ' . $weather[39];
        $this->update_data_table($updates, $timezone);
        $station['last_refresh'] = gmdate('Y-m-d H:i:s');
        $station['last_seen'] = $timestamp;
        $this->update_table(self::live_weather_station_stations_table(), $station);
        Logger::debug($this->facility, $this->service, $updates['device_id'], $updates['device_name'], $updates['module_id'], $updates['module_name'], 0, 'Success while collecting current weather data.');


        // NAModule1
        $type = 'NAModule1';
        $updates['device_id'] = $station['station_id'];
        $updates['device_name'] = $station['station_name'];
        $updates['module_id'] = $this->get_fake_modulex_id($station['guid'], 1);
        $updates['module_type'] = $type;
        $updates['module_name'] = $this->get_fake_module_name($type);
        $updates['measure_timestamp'] = gmdate('Y-m-d H:i:s');
        $updates['measure_type'] = 'last_refresh';
        $updates['measure_value'] = gmdate('Y-m-d H:i:s');
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'last_seen';
        $updates['measure_value'] = $timestamp;
        $updates['measure_timestamp'] = $timestamp;
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'temperature';
        $updates['measure_value'] = $this->get_reverse_temperature($weather[2], $temperature_unit);
        $this->update_data_table($updates, $timezone);
        // The minimum and the maximum of the day carry the time of their reading (fields 29 and 27), not the time of the last measure.
        $updates['measure_type'] = 'temperature_min';
        $updates['measure_value'] = $this->get_reverse_temperature($weather[28], $temperature_unit);
        $updates['measure_timestamp'] = $this->get_time_of_the_day($weather[29], $locat_ts, $timezone, $timestamp);
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'temperature_max';
        $updates['measure_value'] = $this->get_reverse_temperature($weather[26], $temperature_unit);
        $updates['measure_timestamp'] = $this->get_time_of_the_day($weather[27], $locat_ts, $timezone, $timestamp);
        $this->update_data_table($updates, $timezone);
        $updates['measure_timestamp'] = $timestamp;
        $updates['measure_type'] = 'humidity';
        $updates['measure_value'] = $weather[3];
        $this->update_data_table($updates, $timezone);
        $trend = 'stable';
        if ($weather[25] > 0) {
            $trend = 'up';
        }
        if ($weather[25] < 0) {
            $trend = 'down';
        }
        $updates['measure_type'] = 'temperature_trend';
        $updates['measure_value'] = $trend;
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'absolute_humidity';
        $updates['measure_value'] = $this->compute_partial_absolute_humidity($this->get_reverse_temperature($weather[2], $temperature_unit), 100 * $pressure_ref, $weather[3]);
        $this->update_data_table($updates, $timezone);
        Logger::debug($this->facility, $this->service, $updates['device_id'], $updates['device_name'], $updates['module_id'], $updates['module_name'], 0, 'Success while collecting current weather data.');


        // NAModule2
        $type = 'NAModule2';
        $updates['device_id'] = $station['station_id'];
        $updates['device_name'] = $station['station_name'];
        $updates['module_id'] = $this->get_fake_modulex_id($station['guid'], 2);
        $updates['module_type'] = $type;
        $updates['module_name'] = $this->get_fake_module_name($type);
        $updates['measure_timestamp'] = gmdate('Y-m-d H:i:s');
        $updates['measure_type'] = 'last_refresh';
        $updates['measure_value'] = gmdate('Y-m-d H:i:s');
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'last_seen';
        $updates['measure_value'] = $timestamp;
        $updates['measure_timestamp'] = $timestamp;
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'windangle';
        $updates['measure_value'] = $weather[7];
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'winddirection';
        $updates['measure_value'] = (int)fmod((float)$weather[7] + 180, 360);
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'windstrength';
        $updates['measure_value'] = $this->get_reverse_wind_speed($weather[5], $wind_unit);
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'gustangle';
        $updates['measure_value'] = $weather[7];
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'gustdirection';
        $updates['measure_value'] = (int)fmod((float)$weather[7] + 180, 360);
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'guststrength';
        $updates['measure_value'] = $this->get_reverse_wind_speed($weather[40], $wind_unit);
        $this->update_data_table($updates, $timezone);
        Logger::debug($this->facility, $this->service, $updates['device_id'], $updates['device_name'], $updates['module_id'], $updates['module_name'], 0, 'Success while collecting current weather data.');

        // NAModule3
        $type = 'NAModule3';
        $updates['device_id'] = $station['station_id'];
        $updates['device_name'] = $station['station_name'];
        $updates['module_id'] = $this->get_fake_modulex_id($station['guid'], 3);
        $updates['module_type'] = $type;
        $updates['module_name'] = $this->get_fake_module_name($type);
        $updates['measure_timestamp'] = gmdate('Y-m-d H:i:s');
        $updates['measure_type'] = 'last_refresh';
        $updates['measure_value'] = gmdate('Y-m-d H:i:s');
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'last_seen';
        $updates['measure_value'] = $timestamp;
        $updates['measure_timestamp'] = $timestamp;
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'rain';
        $updates['measure_value'] = $this->get_reverse_rain($weather[8], $rain_unit);
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'rain_hour_aggregated';
        $updates['measure_value'] = $this->get_reverse_rain($weather[47], $rain_unit);
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'rain_day_aggregated';
        $updates['measure_value'] = $this->get_reverse_rain($weather[9], $rain_unit);
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'rain_month_aggregated';
        $updates['measure_value'] = $this->get_reverse_rain($weather[19], $rain_unit);
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'rain_year_aggregated';
        $updates['measure_value'] = $this->get_reverse_rain($weather[20], $rain_unit);
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'rain_yesterday_aggregated';
        $updates['measure_value'] = $this->get_reverse_rain($weather[21], $rain_unit);
        $this->update_data_table($updates, $timezone);
        Logger::debug($this->facility, $this->service, $updates['device_id'], $updates['device_name'], $updates['module_id'], $updates['module_name'], 0, 'Success while collecting current weather data.');

        // NAModule4
        $type = 'NAModule4';
        $updates['device_id'] = $station['station_id'];
        $updates['device_name'] = $station['station_name'];
        $updates['module_id'] = $this->get_fake_modulex_id($station['guid'], 4);
        $updates['module_type'] = $type;
        $updates['module_name'] = $this->get_fake_module_name($type);
        $updates['measure_timestamp'] = gmdate('Y-m-d H:i:s');
        $updates['measure_type'] = 'last_refresh';
        $updates['measure_value'] = gmdate('Y-m-d H:i:s');
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'last_seen';
        $updates['measure_value'] = $timestamp;
        $updates['measure_timestamp'] = $timestamp;
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'temperature';
        $updates['measure_value'] = $this->get_reverse_temperature($weather[22], $temperature_unit);
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'humidity';
        $updates['measure_value'] = $weather[23];
        $this->update_data_table($updates, $timezone);
        $health = $this->compute_health_index($this->get_reverse_temperature($weather[22], $temperature_unit), $weather[23], null, null);
        foreach ($health as $key => $idx) {
            $updates['measure_type'] = $key;
            $updates['measure_value'] = $idx;
            $this->update_data_table($updates, $timezone);
        }
        $updates['measure_type'] = 'absolute_humidity';
        $updates['measure_value'] = $this->compute_partial_absolute_humidity($this->get_reverse_temperature($weather[22], $temperature_unit), 100 * $pressure_ref, $weather[23]);
        $this->update_data_table($updates, $timezone);
        Logger::debug($this->facility, $this->service, $updates['device_id'], $updates['device_name'], $updates['module_id'], $updates['module_name'], 0, 'Success while collecting current weather data.');


        // NAModule5
        $type = 'NAModule5';
        $updates['device_id'] = $station['station_id'];
        $updates['device_name'] = $station['station_name'];
        $updates['module_id'] = $this->get_fake_modulex_id($station['guid'], 5);
        $updates['module_type'] = $type;
        $updates['module_name'] = $this->get_fake_module_name($type);
        $updates['measure_timestamp'] = gmdate('Y-m-d H:i:s');
        $updates['measure_type'] = 'last_refresh';
        $updates['measure_value'] = gmdate('Y-m-d H:i:s');
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'last_seen';
        $updates['measure_value'] = $timestamp;
        $updates['measure_timestamp'] = $timestamp;
        $this->update_data_table($updates, $timezone);
        $updates['measure_timestamp'] = $timestamp;
        $updates['measure_type'] = 'uv_index';
        if (is_numeric($weather[43])) {
            $updates['measure_value'] = $weather[43];
        }
        else {
            $updates['measure_value'] = 0;
        }
        $this->update_data_table($updates, $timezone);
        $updates['measure_timestamp'] = $timestamp;
        $updates['measure_type'] = 'irradiance';
        if (is_numeric($weather[45])) {
            $updates['measure_value'] = $weather[45];
        }
        else {
            $updates['measure_value'] = 0;
        }
        $this->update_data_table($updates, $timezone);
        $updates['measure_timestamp'] = $timestamp;
        $updates['measure_type'] = 'sunshine';
        if (is_numeric($weather[55])) {
            $updates['measure_value'] = $weather[55]*3600;
        }
        else {
            $updates['measure_value'] = 0;
        }
        $this->update_data_table($updates, $timezone);
        Logger::debug($this->facility, $this->service, $updates['device_id'], $updates['device_name'], $updates['module_id'], $updates['module_name'], 0, 'Success while collecting current weather data.');

        // NAModule6
        $type = 'NAModule6';
        $updates['device_id'] = $station['station_id'];
        $updates['device_name'] = $station['station_name'];
        $updates['module_id'] = $this->get_fake_modulex_id($station['guid'], 6);
        $updates['module_type'] = $type;
        $updates['module_name'] = $this->get_fake_module_name($type);
        $updates['measure_timestamp'] = gmdate('Y-m-d H:i:s');
        $updates['measure_type'] = 'last_refresh';
        $updates['measure_value'] = gmdate('Y-m-d H:i:s');
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'last_seen';
        $updates['measure_value'] = $timestamp;
        $updates['measure_timestamp'] = $timestamp;
        $this->update_data_table($updates, $timezone);
        $updates['measure_timestamp'] = $timestamp;
        $updates['measure_type'] = 'evapotranspiration';
        if (is_numeric($weather[44])) {
            $updates['measure_value'] = $weather[44];
        }
        else {
            $updates['measure_value'] = 0;
        }
        $this->update_data_table($updates, $timezone);
        Logger::debug($this->facility, $this->service, $updates['device_id'], $updates['device_name'], $updates['module_id'], $updates['module_name'], 0, 'Success while collecting current weather data.');
    }

    /**
     * Explode raw data.
     *
     * @param string $raw_data Raw data to explode.
     * @param string $error Optional. Filled with the reason of the rejection, when the result is false.
     * @return array|boolean Exploded data array if all is ok, false otherwise.
     * @since 3.0.0
     */
    public function explode_data($raw_data, &$error = null) {
        $weather = false;
        $min_fields = 58;
        try {
            $error = FileClient::diagnose_raw($raw_data);
            if ($error !== '') {
                return false;
            }
            $error = FileClient::diagnose_separator($raw_data, ' ');
            if ($error !== '') {
                return false;
            }
            $weather = explode(' ', $raw_data);
            if (count($weather) < $min_fields) {
                /* translators: 1: the number of fields expected, 2: the number of fields found. */
                $error = sprintf(__('Wrong number of fields: at least %1$d fields separated by a space are expected, %2$d found.', 'live-weather-station'), $min_fields, count($weather));
                return false;
            }
            else {
                if (($weather[57] != 0) && ($weather[57] != 1)) {
                    /* translators: 1: the field number, 2: the value found. */
                    $error = sprintf(__('Field %1$d must be 0 or 1, but %2$s was found.', 'live-weather-station'), 58, FileClient::quote_value($weather[57]));
                    return false;
                }
                // The wind fields (average speed, bearing, gust) go through arithmetic: text there aborted the whole refresh on PHP 8.
                foreach (array(5, 7, 40) as $field) {
                    if (!is_numeric($weather[$field])) {
                        /* translators: 1: the field number, 2: the value found. */
                        $error = sprintf(__('Field %1$d must be a number, but %2$s was found.', 'live-weather-station'), $field + 1, FileClient::quote_value($weather[$field]));
                        return false;
                    }
                }
            }
        }
        catch (\Throwable $ex)
        {
            $error = __('Unexpected error while reading the file.', 'live-weather-station');
            return false;
        }
        $error = '';
        return $weather;
    }

    /**
     * Test the resource (is it accessible, is it correctly formatted?).
     *
     * @param integer $connection_type Type of connection.
     * @param string $resource The resource to query.
     * @return string Empty string if all is ok, a string message explaining error otherwise.
     * @since 3.0.0
     */
    public function test($connection_type, $resource) {
        $result = '';
        $raw_data = $this->get_data($connection_type, $resource);
        if (strpos($raw_data, 'Err #') !== false) {
            $result = live_weather_station_clean_text($raw_data, 200);
        }
        else {
            $error = '';
            $weather = $this->explode_data($raw_data, $error);
            if (!is_array($weather)) {
                $result = ($error !== '' ? $error : __('Unable to read this file. This may mean that the file is inaccessible, unreadable, contains corrupted data, or is not in the correct format.', 'live-weather-station'));
            }
        }
        return $result;
    }

    /**
     * Get station's data.
     *
     * @param integer $connection_type Type of connection.
     * @param string $resource The resource to query.
     * @param string $device_id Optional. The device ID.
     * @param string $device_name Optional. The device name.
     * @return array|string Data array if all is ok, a string message explaining error otherwise.
     * @since 3.0.0
     */
    private function get_data($connection_type, $resource, $device_id = null, $device_name = null) {
        $collector = new FileClient($connection_type);
        try {
            $result = $collector->getRawStationData($resource);
            Logger::notice($this->facility, $this->service, $device_id, $device_name, null, null, 0, 'Data retrieved.');
        }
        catch (\Throwable $ex)
        {
            $msg = substr(sanitize_text_field($ex->getMessage()), 0, 200);
            if ($msg == '') {
                $msg = 'Unknown error';
            }
            $result = 'Err #' . $ex->getCode() . ' / ' . $msg;
            Logger::warning($this->facility, $this->service, $device_id, $device_name, null, null, $ex->getCode(), $msg);
        }
        return $result;
    }

    /**
     * Synchronize main table with station table.
     *
     * @since 3.0.0
     */
    private function synchronize_station() {
        $list = array();
        $stations = $this->get_all_realtime_id_stations();
        if (count($stations) > 0) {
            foreach ($stations as $station) {
                $device_id = self::get_unique_realtime_id($station['guid']);
                $s = $this->get_station_information_by_guid($station['guid']);
                $s['station_id'] = $device_id;
                $this->update_stations_table($s);
                $list[] = $device_id;
            }
            $this->clean_realtime_from_table($list);
        }
    }

    /**
     * Get and store station's data.
     *
     * @since 3.0.0
     */
    public function get_and_store_data(){
        $this->synchronize_station();
        $stations = $this->get_all_realtime_id_stations();
        foreach ($stations as $station) {
            try {
                $raw_data = $this->get_data($station['connection_type'], $station['service_id'], $station['station_id'], $station['station_name']);
                $this->format_and_store($raw_data, $station);
            }
            catch (\Throwable $ex) {
                Logger::error($this->facility, $this->service, $station['station_id'], $station['station_name'], null, null, $ex->getCode(), 'Error while collecting weather from Realtime file data: ' . substr(sanitize_text_field($ex->getMessage()), 0, 500));
                continue;
            }
        }
    }

    /**
     * Do the main job.
     *
     * @param string $system The calling system.
     * @since 3.0.0
     */
    protected function __run($system){
        $cron_id = Watchdog::init_chrono(Watchdog::$real_update_station_schedule_name);
        $err = '';
        try {
            $err = 'collecting weather from Realtime file';
            $this->get_and_store_data();
            $err = 'computing weather';
            $weather = new Weather_Index_Computer();
            $weather->compute(LIVE_WEATHER_STATION_REAL_SID);
            $err = 'computing ephemeris';
            $ephemeris = new Ephemeris_Computer();
            $ephemeris->compute(LIVE_WEATHER_STATION_REAL_SID);
            Logger::info($system, $this->service, null, null, null, null, 0, 'Job done: collecting from Realtime file and computing weather and ephemeris data.');
        }
        catch (\Throwable $ex) {
            Logger::critical($system, $this->service, null, null, null, null, $ex->getCode(), 'Error while ' . $err . ' data: ' . substr(sanitize_text_field($ex->getMessage()), 0, 500));
        }
        $this->synchronize_modules_count();
        Watchdog::stop_chrono($cron_id);
    }
}