<?php

namespace WeatherStation\SDK\ThingSpeak\Plugin;

use WeatherStation\System\Logs\Logger;
use WeatherStation\SDK\Generic\Plugin\Ephemeris\Computer as Ephemeris_Computer;
use WeatherStation\SDK\Generic\Plugin\Weather\Index\Computer as Weather_Index_Computer;
use WeatherStation\System\Schedules\Watchdog;
use WeatherStation\System\Quota\Quota;
use WeatherStation\Data\Unit\Conversion;

/**
 * ThingSpeak channel client for Weather Station plugin.
 *
 * It reads the last entry of a channel ("https://api.thingspeak.com/channels/{id}/feeds/last.json", with the read API
 * key of a private channel) and stores each field as the measure the user chose for it.
 * See https://www.mathworks.com/help/thingspeak/readlastfeed.html
 *
 * @package Includes\Traits
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 4.0.0
 */
trait PublicClient {

    use BaseClient, Conversion;

    protected $facility = 'Weather Collector';
    public $detected_station_name = '';
    public $detected_latitude = '';
    public $detected_longitude = '';
    public $detected_altitude = '';

    /**
     * Get an answer of the ThingSpeak API.
     *
     * @param string $channel The channel id (already validated).
     * @param string $key The read API key (already validated), empty for a public channel.
     * @param string $path What to read: "feeds/last.json" or "feeds.json?results=0".
     * @return array An array (HTTP code, body): the code is 0 when the server is not reachable.
     * @since 4.0.0
     */
    private function thsp_fetch($channel, $key, $path) {
        $url = 'https://api.thingspeak.com/channels/' . $channel . '/' . $path;
        if ($key !== '') {
            $url .= (strpos($path, '?') === false ? '?' : '&') . 'api_key=' . rawurlencode($key);
        }
        $args = array(
            'user-agent' => LIVE_WEATHER_STATION_PLUGIN_AGENT,
            'timeout' => ((int)get_option('live_weather_station_collection_http_timeout') > 0 ? max(5, min(120, (int)get_option('live_weather_station_collection_http_timeout'))) : 10),
            'blocking'    => true,
            'redirection' => 3,
            'limit_response_size' => 2097152,
        );
        // The API host is fixed and public: wp_safe_remote_get() refuses a redirection to a private or local address.
        $response = wp_safe_remote_get($url, $args);
        if (is_wp_error($response)) {
            return array(0, '');
        }
        return array((int)wp_remote_retrieve_response_code($response), (string)wp_remote_retrieve_body($response));
    }

    /**
     * The explanation of an error answer of ThingSpeak.
     *
     * @param integer $code The HTTP code.
     * @return string The explanation.
     * @since 4.0.0
     */
    private function thsp_error($code) {
        if ($code == 404) {
            return 'channel not found, or private channel and the read API key is missing or wrong';
        }
        if ($code == 429) {
            return 'too many requests to ThingSpeak';
        }
        if ($code == 0) {
            return 'unable to contact ThingSpeak servers';
        }
        return 'ThingSpeak servers have returned HTTP ' . (int)$code;
    }

    /**
     * Verify if a channel is accessible.
     *
     * @param string $channel The channel id.
     * @param string $key Optional. The read API key of a private channel.
     * @return string The error message, empty string otherwise.
     * @since 4.0.0
     */
    public function test_station($channel, $key='') {
        if (!self::is_valid_thsp_channel($channel)) {
            return 'the channel ID must be a number';
        }
        if (!self::is_valid_thsp_key($key)) {
            return 'the read API key must contain only letters and digits';
        }
        try {
            if (!Quota::verify($this->service_name, 'GET')) {
                return 'the quota of requests to ThingSpeak is reached';
            }
            list($code, $body) = $this->thsp_fetch($channel, $key, 'feeds.json?results=0');
            if ($code != 200) {
                return $this->thsp_error($code);
            }
            $answer = json_decode($body, true);
            if (!is_array($answer) || !isset($answer['channel']) || !is_array($answer['channel'])) {
                return 'ThingSpeak servers have returned unknown response';
            }
            $info = $answer['channel'];
            $this->detected_station_name = (isset($info['name']) && is_string($info['name'])) ? live_weather_station_clean_text($info['name']) : '';
            foreach (array('latitude' => 'detected_latitude', 'longitude' => 'detected_longitude', 'elevation' => 'detected_altitude') as $source => $target) {
                if (isset($info[$source]) && is_numeric($info[$source])) {
                    $this->$target = live_weather_station_clean_number($info[$source]);
                }
            }
            return '';
        }
        catch (\Throwable $ex) {
            return 'unable to contact ThingSpeak servers';
        }
    }

    /**
     * Convert the value of a field to the standard unit of the plugin.
     *
     * @param string $code The code of the measure.
     * @param mixed $raw The value sent by ThingSpeak.
     * @param array $units The units chosen for the station.
     * @return float|null The value, null when it is not a number or is out of the plausible range of the measure.
     * @since 4.0.0
     */
    private function thsp_convert($code, $raw, $units) {
        if (!is_string($raw) && !is_int($raw) && !is_float($raw)) {
            return null;
        }
        $raw = trim((string)$raw);
        if ($raw === '' || !is_numeric($raw) || !is_finite((float)$raw)) {
            return null;
        }
        $value = (float)$raw;
        $min = -INF;
        $max = INF;
        switch ($code) {
            case 't':
            case 'ti':
                $value = (float)$this->get_reverse_temperature($value, $units['temperature']);
                $min = -90;
                $max = 70;
                break;
            case 'p':
            case 'ps':
                $value = (float)$this->get_reverse_pressure($value, $units['pressure']);
                $min = 300;
                $max = 1100;
                break;
            case 'ws':
            case 'wg':
                $value = (float)$this->get_reverse_wind_speed($value, $units['wind']);
                $min = 0;
                $max = 500;
                break;
            case 'rh':
            case 'rd':
                $value = (float)$this->get_reverse_rain($value, $units['rain']);
                $min = 0;
                $max = 2000;
                break;
            case 'h':
            case 'hi':
                $min = 0;
                $max = 100;
                break;
            case 'wa':
                $min = 0;
                $max = 360;
                break;
            case 'uv':
                $min = 0;
                $max = 30;
                break;
            case 'ir':
                $min = 0;
                $max = 2000;
                break;
            case 'il':
                $min = 0;
                $max = 250000;
                break;
        }
        if ($value < $min || $value > $max) {
            return null;
        }
        return $value;
    }

    /**
     * Write the header of a module (it is created at its first measure).
     *
     * @param array $updates The row in preparation.
     * @param array $station The station.
     * @param string $type The module type, NAMain or NAModuleX.
     * @param string $timestamp The UTC time of the measure.
     * @param string $timezone The time zone of the station.
     * @since 4.0.0
     */
    private function thsp_open_module(&$updates, $station, $type, $timestamp, $timezone) {
        $updates['device_id'] = $station['station_id'];
        $updates['device_name'] = $station['station_name'];
        $updates['module_id'] = ($type === 'NAMain' ? $station['station_id'] : $this->get_fake_modulex_id($station['guid'], (int)substr($type, -1)));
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
    }

    /**
     * Format and store data.
     *
     * @param string $json_weather The last entry of the channel, json formatted.
     * @param array $station Station array.
     * @param array $setting The setting of the station (see split_thsp_service_id()).
     * @throws \Exception
     * @since 4.0.0
     */
    private function format_and_store($json_weather, $station, $setting) {
        $weather = json_decode($json_weather, true);
        if (!is_array($weather)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The exception is caught by the caller and its message only goes to the plugin events log (Logger), where it is escaped on display; it is never printed directly. The remote text is first cleaned by live_weather_station_clean_text().
            throw new \Exception('JSON / ' . live_weather_station_clean_text($json_weather, 200));
        }
        Logger::debug($this->facility, $this->service_name, null, null, null, null, null, Logger::dump($weather));
        if (empty($weather) || !array_key_exists('created_at', $weather) || !is_string($weather['created_at']) || strtotime($weather['created_at']) === false) {
            Logger::notice($this->facility, $this->service_name, $station['station_id'], $station['station_name'], null, null, 0, 'Data are empty or irrelevant.');
            return;
        }
        $timestamp = gmdate('Y-m-d H:i:s', strtotime($weather['created_at']));
        $timezone = $this->get_timezone($station, null, $station['guid'], $station['station_id']);
        if ($station['station_name'] == '') {
            $station['station_name'] = '< NO NAME >';
        }
        // The measures by module.
        $values = array();
        foreach ($setting[2] as $number => $code) {
            if (!array_key_exists('field' . $number, $weather)) {
                continue;
            }
            $value = $this->thsp_convert($code, $weather['field' . $number], $setting[3]);
            if ($value === null) {
                continue;
            }
            $values[$code] = $value;
        }
        $updates = array();

        // NAMain
        $this->thsp_open_module($updates, $station, 'NAMain', $timestamp, $timezone);
        $updates['measure_timestamp'] = $timestamp;
        $updates['measure_type'] = 'loc_city';
        $updates['measure_value'] = $station['loc_city'];
        $this->update_data_table($updates, $timezone);
        $updates['measure_type'] = 'loc_country';
        $updates['measure_value'] = $station['loc_country_code'];
        $this->update_data_table($updates, $timezone);
        foreach (array('loc_timezone', 'loc_latitude', 'loc_longitude', 'loc_altitude') as $loc) {
            if (isset($station[$loc]) && $station[$loc] !== '') {
                $updates['measure_type'] = $loc;
                $updates['measure_value'] = $station[$loc];
                $this->update_data_table($updates, $timezone);
            }
        }
        $pressure_ref = null;
        if (array_key_exists('p', $values)) {
            $updates['measure_type'] = 'pressure';
            $pressure_ref = $values['p'];
            $updates['measure_value'] = $pressure_ref;
            $this->update_data_table($updates, $timezone);
        }
        if (array_key_exists('ps', $values)) {
            $updates['measure_type'] = 'pressure_sl';
            $updates['measure_value'] = $values['ps'];
            $this->update_data_table($updates, $timezone);
            if ($pressure_ref === null) {
                $pressure_ref = $values['ps'];
            }
        }
        $station['last_refresh'] = gmdate('Y-m-d H:i:s');
        $station['last_seen'] = $timestamp;
        $this->update_table(self::live_weather_station_stations_table(), $station);
        Logger::debug($this->facility, $this->service_name, $updates['device_id'], $updates['device_name'], $updates['module_id'], $updates['module_name'], 0, 'Success while collecting current weather data.');

        // The other modules: module type => measure type => code of the measure.
        $modules = array(
            'NAModule1' => array('temperature' => 't', 'humidity' => 'h'),
            'NAModule2' => array('windstrength' => 'ws', 'guststrength' => 'wg'),
            'NAModule3' => array('rain_hour_aggregated' => 'rh', 'rain_day_aggregated' => 'rd'),
            'NAModule4' => array('temperature' => 'ti', 'humidity' => 'hi'),
            'NAModule5' => array('uv_index' => 'uv', 'irradiance' => 'ir', 'illuminance' => 'il'),
        );
        foreach ($modules as $type => $types) {
            $present = array_intersect($types, array_keys($values));
            if ($type === 'NAModule2' && array_key_exists('wa', $values)) {
                $present[] = 'wa';
            }
            if (empty($present)) {
                continue;
            }
            $this->thsp_open_module($updates, $station, $type, $timestamp, $timezone);
            foreach ($types as $measure_type => $code) {
                if (!array_key_exists($code, $values)) {
                    continue;
                }
                $updates['measure_type'] = $measure_type;
                $updates['measure_value'] = $values[$code];
                $this->update_data_table($updates, $timezone);
            }
            if ($type === 'NAModule2' && array_key_exists('wa', $values)) {
                $opposite = (int)fmod($values['wa'] + 180, 360);
                foreach (array('windangle' => $values['wa'], 'gustangle' => $values['wa'], 'winddirection' => $opposite, 'gustdirection' => $opposite) as $measure_type => $value) {
                    $updates['measure_type'] = $measure_type;
                    $updates['measure_value'] = $value;
                    $this->update_data_table($updates, $timezone);
                }
            }
            if (($type === 'NAModule1' || $type === 'NAModule4') && $pressure_ref !== null) {
                $t = ($type === 'NAModule1' ? 't' : 'ti');
                $h = ($type === 'NAModule1' ? 'h' : 'hi');
                if (array_key_exists($t, $values) && array_key_exists($h, $values)) {
                    $updates['measure_type'] = 'absolute_humidity';
                    $updates['measure_value'] = $this->compute_partial_absolute_humidity($values[$t], 100 * $pressure_ref, $values[$h]);
                    $this->update_data_table($updates, $timezone);
                }
            }
            Logger::debug($this->facility, $this->service_name, $updates['device_id'], $updates['device_name'], $updates['module_id'], $updates['module_name'], 0, 'Success while collecting current weather data.');
        }
    }

    /**
     * Get and store station's data.
     *
     * @since 4.0.0
     */
    public function get_and_store_data() {
        $this->synchronize_thsp_station();
        $stations = $this->get_all_thsp_id_stations();
        foreach ($stations as $station) {
            $device_id = $station['station_id'];
            $device_name = $station['station_name'];
            $setting = self::split_thsp_service_id($station['service_id']);
            if (!self::is_valid_thsp_channel($setting[0]) || !self::is_valid_thsp_key($setting[1])) {
                Logger::warning($this->facility, $this->service_name, $device_id, $device_name, null, null, 0, 'The channel ID or the read API key of this station is invalid: edit the station.');
                continue;
            }
            try {
                if (Quota::verify($this->service_name, 'GET')) {
                    list($code, $body) = $this->thsp_fetch($setting[0], $setting[1], 'feeds/last.json');
                    if ($code != 200) {
                        throw new \Exception($this->thsp_error($code), (int)$code); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- the message is one of the fixed texts of thsp_error(), the exception is only caught and logged below
                    }
                    $this->format_and_store($body, $station, $setting);
                    Logger::notice($this->facility, $this->service_name, $device_id, $device_name, null, null, 0, 'Data retrieved.');
                }
                else {
                    Logger::warning($this->facility, $this->service_name, $device_id, $device_name, null, null, 0, 'Quota manager has forbidden to retrieve data.');
                }
            }
            catch (\Throwable $ex) {
                if (strpos($ex->getMessage(), 'JSON /') > -1) {
                    Logger::warning($this->facility, $this->service_name, $device_id, $device_name, null, null, $ex->getCode(), 'ThingSpeak servers has returned empty response. Retry will be done shortly.');
                }
                else {
                    Logger::warning($this->facility, $this->service_name, $device_id, $device_name, null, null, $ex->getCode(), 'Unable to read the channel: ' . substr(sanitize_text_field($ex->getMessage()), 0, 200) . '. Retry will be done shortly.');
                }
            }
        }
    }

    /**
     * Do the main job.
     *
     * @param string $system The calling system.
     * @since 4.0.0
     */
    protected function __run($system){
        $cron_id = Watchdog::init_chrono(Watchdog::$thsp_update_station_schedule_name);
        $err = '';
        try {
            $err = 'collecting weather';
            $this->get_and_store_data();
            $err = 'computing weather';
            $weather = new Weather_Index_Computer();
            $weather->compute(LIVE_WEATHER_STATION_THSP_SID);
            $err = 'computing ephemeris';
            $ephemeris = new Ephemeris_Computer();
            $ephemeris->compute(LIVE_WEATHER_STATION_THSP_SID);
            Logger::info($system, $this->service_name, null, null, null, null, 0, 'Job done: collecting and computing weather and ephemeris data.');
        }
        catch (\Throwable $ex) {
            Logger::critical($system, $this->service_name, null, null, null, null, $ex->getCode(), 'Error while ' . $err . ' data: ' . substr(sanitize_text_field($ex->getMessage()), 0, 500));
        }
        $this->synchronize_modules_count();
        Watchdog::stop_chrono($cron_id);
    }
}
