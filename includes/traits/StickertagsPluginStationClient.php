<?php

namespace WeatherStation\SDK\Stickertags\Plugin;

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
 * Stickertags station client for Weather Station plugin.
 *
 * @package Includes\Traits
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.3.0
 */
trait StationClient {

    use Dashboard_Manipulation, Id_Manipulation, Conversion, Description, Units;

    protected $facility = 'Weather Collector';
    protected $service = 'File Handler - Stickertags';

    /**
     * Convert the time of a stickertags file (24 or 12 hour clock) to HH:MM on a 24 hour clock.
     *
     * 12 am is midnight (00:xx) and 12 pm is noon (12:xx).
     *
     * @param string $time The time, like "9:05 am", " 9:05pm", "12:30 AM" or "21:45".
     * @return string The time as HH:MM.
     * @since 4.0.0
     */
    protected function normalize_clock_time($time) {
        $time = strtolower(trim((string)$time));
        $pm = (strpos($time, 'p') !== false);
        $am = (strpos($time, 'a') !== false);
        $hm = explode(':', preg_replace('/[^0-9:]/', '', $time));
        $hour = (int)$hm[0];
        $minute = isset($hm[1]) ? (int)$hm[1] : 0;
        if ($pm && $hour < 12) {
            $hour += 12;
        }
        elseif ($am && $hour == 12) {
            $hour = 0;
        }
        return sprintf('%02d:%02d', $hour % 24, $minute % 60);
    }

    /**
     * Format and store data.
     *
     * @param string $raw_data Weather raw data.
     * @param array $station Station array.
     * @throws \Exception
     * @since 3.3.0
     */
    private function format_and_store($raw_data, $station) {
        $raw_data = str_replace(array("\n\r", "\n", "\r"), '', $raw_data);
        if (is_string($raw_data) && strpos($raw_data, 'Err #') === 0) {
            // The file could not be fetched: get_data() already explains why.
            throw new \Exception($raw_data); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- the message is only logged by the caller (Logger), never printed.
        }
        $error = '';
        $weather = $this->explode_data($raw_data, $error);
        if (!$weather) {
            throw new \Exception('Bad file format: ' . $error); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- the message is only logged by the caller (Logger), never printed.
        }
        Logger::debug($this->facility, $this->service, null, null, null, null, null, Logger::dump($weather));
        $weather[0] = $this->normalize_clock_time($weather[0]);
        $timezone = $station['loc_timezone'];
        $locat_ts = gmmktime($weather[0][0].$weather[0][1], $weather[0][3].$weather[0][4], '00', $weather[1][3].$weather[1][4], $weather[1][0].$weather[1][1], '20'.$weather[1][strlen($weather[1])-2].$weather[1][strlen($weather[1])-1]);
        $timestamp = gmdate('Y-m-d H:i:s', $this->get_date_from_tz($locat_ts, $timezone));
        $units = explode('|', strtolower($weather[17]));
        $wind_unit = 0;
        $temperature_unit = 0;
        $pressure_unit = 0;
        $rain_unit = 0;
        $pressure_ref = null;
        $temperature_ref = null;
        $humidity_ref = null;
        if (count($units) == 4) {
            switch ($units[1]) {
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
            switch (strtolower($units[0])) {
                case 'f':
                case '°f':
                    $temperature_unit = 1;
                    break;
                case 'k':
                    $temperature_unit = 2;
                    break;
            }
            if (strlen(strtolower($units[0])) > 1) {
                if (strtolower($units[0])[1] == 'f') {
                    $temperature_unit = 1;
                }
            }
            if (strtolower($units[2]) == 'in') {
                $pressure_unit = 1;
            }
            if (strtolower($units[3]) == 'in') {
                $rain_unit = 1;
            }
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
        if (isset($weather[7])) {
            $updates['measure_type'] = 'pressure_sl';
            $updates['measure_value'] = $this->get_reverse_pressure($weather[7], $pressure_unit);
            $this->update_data_table($updates, $timezone);
            if (isset($weather[2])) {
                $temperature = $this->get_reverse_temperature($weather[2], $temperature_unit);
            }
            else {
                $temperature = 15.0;
            }
            $updates['measure_type'] = 'pressure';
            $pressure_ref = $this->convert_from_mslp_to_baro($updates['measure_value'], $station['loc_altitude'], $temperature);
            $updates['measure_value'] = $pressure_ref;
            $this->update_data_table($updates, $timezone);
        }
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
        if (isset($weather[2])) {
            $updates['measure_type'] = 'temperature';
            $temperature_ref = $this->get_reverse_temperature($weather[2], $temperature_unit);
            $updates['measure_value'] = $temperature_ref;
            $this->update_data_table($updates, $timezone);
        }
        if (isset($weather[5]) && is_numeric($weather[5])) {
            $updates['measure_type'] = 'humidity';
            $humidity_ref = live_weather_station_clean_number($weather[5]);
            $updates['measure_value'] = $humidity_ref;
            $this->update_data_table($updates, $timezone);
        }
        if (isset($temperature_ref) && isset($pressure_ref) && isset($humidity_ref)) {
            $updates['measure_type'] = 'absolute_humidity';
            $updates['measure_value'] = $this->compute_partial_absolute_humidity($temperature_ref, 100 * $pressure_ref, $humidity_ref);
            $this->update_data_table($updates, $timezone);
        }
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
        if (isset($weather[10])) {
            $angle = $this->get_reverse_wind_angle_text($weather[10]);
            $updates['measure_type'] = 'windangle';
            $updates['measure_value'] = $angle;
            $this->update_data_table($updates, $timezone);
            $updates['measure_type'] = 'winddirection';
            $updates['measure_value'] = (int)fmod((float)$angle + 180, 360);
            $this->update_data_table($updates, $timezone);
            $updates['measure_type'] = 'gustangle';
            $updates['measure_value'] = $angle;
            $this->update_data_table($updates, $timezone);
            $updates['measure_type'] = 'gustdirection';
            $updates['measure_value'] = (int)fmod((float)$angle + 180, 360);
            $this->update_data_table($updates, $timezone);
        }
        if (isset($weather[9])) {
            $updates['measure_type'] = 'windstrength';
            $updates['measure_value'] = $this->get_reverse_wind_speed($weather[9], $wind_unit);
            $this->update_data_table($updates, $timezone);
        }
        if (isset($weather[16])) {
            $updates['measure_type'] = 'guststrength';
            if (!is_numeric($weather[16])) {
                $weather[16] = 0;
            }
            $updates['measure_value'] = $this->get_reverse_wind_speed($weather[16], $wind_unit);
            $this->update_data_table($updates, $timezone);
        }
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
        if (isset($weather[11])) {
            $updates['measure_type'] = 'rain_day_aggregated';
            $updates['measure_value'] = $this->get_reverse_rain($weather[11], $rain_unit);
            $this->update_data_table($updates, $timezone);
        }
        Logger::debug($this->facility, $this->service, $updates['device_id'], $updates['device_name'], $updates['module_id'], $updates['module_name'], 0, 'Success while collecting current weather data.');
    }

    /**
     * Explode raw data.
     *
     * @param string $raw_data Raw data to explode.
     * @param string $error Optional. Filled with the reason of the rejection, when the result is false.
     * @return array|boolean Exploded data array if all is ok, false otherwise.
     * @since 3.3.0
     */
    public function explode_data($raw_data, &$error = null) {
        $expected = 18;
        try {
            $error = FileClient::diagnose_raw($raw_data);
            if ($error !== '') {
                return false;
            }
            $error = FileClient::diagnose_separator($raw_data, ',');
            if ($error !== '') {
                return false;
            }
            $weather = explode(',', $raw_data);
            if (count($weather) != $expected) {
                /* translators: 1: the number of fields expected, 2: the number of fields found. */
                $error = sprintf(__('Wrong number of fields: exactly %1$d fields separated by a comma are expected, %2$d found.', 'live-weather-station'), $expected, count($weather));
                return false;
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
     * @since 3.3.0
     */
    public function test($connection_type, $resource) {
        $result = '';
        $raw_data = $this->get_data($connection_type, $resource);
        if (strpos($raw_data, 'Err #') !== false) {
            $result = live_weather_station_clean_text($raw_data, 200);
        }
        else {
            $error = '';
            $weather = $this->explode_data(str_replace(array("\n\r", "\n", "\r"), '', $raw_data), $error);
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
     * @since 3.3.0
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
     * @since 3.3.0
     */
    private function synchronize_station() {
        $list = array();
        $stations = $this->get_all_stickertags_id_stations();
        if (count($stations) > 0) {
            foreach ($stations as $station) {
                $device_id = self::get_unique_txt_id($station['guid']);
                $s = $this->get_station_information_by_guid($station['guid']);
                $s['station_id'] = $device_id;
                $this->update_stations_table($s);
                $list[] = $device_id;
            }
            $this->clean_stickertags_from_table($list);
        }
    }

    /**
     * Get and store station's data.
     *
     * @since 3.3.0
     */
    public function get_and_store_data(){
        $this->synchronize_station();
        $stations = $this->get_all_stickertags_id_stations();
        foreach ($stations as $station) {
            try {
                $raw_data = $this->get_data($station['connection_type'], $station['service_id'], $station['station_id'], $station['station_name']);
                $this->format_and_store($raw_data, $station);
            }
            catch (\Throwable $ex) {
                Logger::error($this->facility, $this->service, $station['station_id'], $station['station_name'], null, null, $ex->getCode(), 'Error while collecting weather from Stickertags file data: ' . substr(sanitize_text_field($ex->getMessage()), 0, 500));
                continue;
            }
        }
    }

    /**
     * Do the main job.
     *
     * @param string $system The calling system.
     * @since 3.3.0
     */
    protected function __run($system){
        $cron_id = Watchdog::init_chrono(Watchdog::$txt_update_station_schedule_name);
        $err = '';
        try {
            $err = 'collecting weather from Stickertags file';
            $this->get_and_store_data();
            $err = 'computing weather';
            $weather = new Weather_Index_Computer();
            $weather->compute(LIVE_WEATHER_STATION_TXT_SID);
            $err = 'computing ephemeris';
            $ephemeris = new Ephemeris_Computer();
            $ephemeris->compute(LIVE_WEATHER_STATION_TXT_SID);
            Logger::info($system, $this->service, null, null, null, null, 0, 'Job done: collecting from Realtime file and computing weather and ephemeris data.');
        }
        catch (\Throwable $ex) {
            Logger::critical($system, $this->service, null, null, null, null, $ex->getCode(), 'Error while ' . $err . ' data: ' . substr(sanitize_text_field($ex->getMessage()), 0, 500));
        }
        $this->synchronize_modules_count();
        Watchdog::stop_chrono($cron_id);
    }
}