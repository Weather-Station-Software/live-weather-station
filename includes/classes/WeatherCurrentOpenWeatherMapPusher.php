<?php

namespace WeatherStation\SDK\OpenWeatherMap\Plugin;

use WeatherStation\SDK\Generic\Plugin\Weather\Current\Pusher as Abstract_Pusher;
use WeatherStation\System\Schedules\Watchdog;
use WeatherStation\System\Logs\Logger;
use WeatherStation\System\Quota\Quota;


/**
 * Class to push data to OpenWeatherMap.
 *
 * @since 2.5.0
 */
class Pusher extends Abstract_Pusher {

    /**
     * @return  string   The service name.
     * @since   3.0.0
     */
    protected function get_service_name() {
        return 'OpenWeatherMap';
    }

    /**
     * The base address of the Weather Stations API 3.0 (https://openweathermap.org/stations).
     *
     * @since 4.0.0
     */
    const API_URL = 'https://api.openweathermap.org/data/3.0/';

    /**
     * Process the data before pushing it.
     *
     * The measurements are expressed in the units of the Weather Stations API: Celsius, hPa, m/s, mm.
     * Only the measurements which exist are sent. The wind speed is the mean speed, the gust has its own field.
     *
     * @param array $data Collected data.
     * @return array Data ready to push.
     * @since 3.0.0
     */
    protected function process_data($data) {
        $result = array();
        $has = static function ($key) use ($data) {
            return (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '' && is_numeric($data[$key]));
        };
        if ($has('pressure')) {
            $result['pressure'] = (float)$this->get_pressure($data['pressure'], 3);
        }
        if ($has('temperature')) {
            $result['temperature'] = (float)$this->get_temperature($data['temperature'], 0);
        }
        if ($has('humidity')) {
            $result['humidity'] = (int)$this->get_humidity($data['humidity']);
        }
        if ($has('rain_hour_aggregated')) {
            $result['rain_1h'] = (float)$this->get_rain($data['rain_hour_aggregated'], 0);
        }
        if ($has('windangle')) {
            $result['wind_deg'] = (int)$this->get_wind_angle($data['windangle']) % 360;
        }
        if ($has('windstrength')) {
            $result['wind_speed'] = (float)$this->get_wind_speed($data['windstrength'], 5);
        }
        if ($has('guststrength')) {
            $result['wind_gust'] = (float)$this->get_wind_speed($data['guststrength'], 5);
        }
        if ($has('dew_point')) {
            $result['dew_point'] = (float)$this->get_temperature($data['dew_point'], 0);
        }
        return $result;
    }

    /**
     * @param   array   $device      The actual device.
     * @param   array   $station      Station details.
     * @return  array   The completed device.
     * @since   2.5.0
     */
    protected function complete_pushed_data($device, $station) {
        $result = $device;
        $result['station_id'] = (string)$station['owm_id'];
        $result['dt'] = time();
        return $result;
    }

    /**
     * Test if these station data must be pushed.
     *
     * The station shares its data with the API key of the site (Settings > Services): no user and no password.
     *
     * @param   array   $station      Station details.
     * @return  boolean   True if these station data must be pushed, false otherwise.
     * @since   2.5.0
     */
    protected function ready_for_push($station) {
        return (!empty($station['owm_sync']) && $this->get_api_key() !== '');
    }

    /**
     * Get the post url (the one of the measurements).
     *
     * @return  string   The url where to post data.
     * @since   2.5.0
     */
    protected function get_post_url() {
        return self::API_URL . 'measurements';
    }

    /**
     * No HTTP authentication: the key is a parameter of the address.
     *
     * @param   array   $station      Station details.
     * @return  string   Always empty.
     * @since   2.5.0
     */
    protected function get_userpwd($station) {
        return '';
    }

    /**
     * Not used: the answers are processed by the requests of this class.
     *
     * @param   array   $content      Result of the post.
     * @param   array   $station      Station details.
     * @since   2.5.0
     */
    protected function process_result($content, $station) {
    }

    /**
     * The OpenWeatherMap key of the site (stored, or defined in wp-config.php).
     *
     * @return string The key, empty if there is none.
     * @since 4.0.0
     */
    protected function get_api_key() {
        $key = get_option('live_weather_station_owm_apikey');
        return (is_string($key) ? trim($key) : '');
    }

    /**
     * Send a JSON request to the Weather Stations API.
     *
     * @param string $method GET or POST.
     * @param string $path The path under the base address.
     * @param array|null $body The body to encode, none for a GET.
     * @return array The code, and the decoded body (empty array if none).
     * @throws \Exception With a message which never contains the key.
     * @since 4.0.0
     */
    protected function api_request($method, $path, $body = null) {
        $key = $this->get_api_key();
        $url = self::API_URL . $path . '?appid=' . rawurlencode($key);
        $args = array(
            'method' => $method,
            'headers' => array('Content-Type' => 'application/json'),
            'timeout' => max(1, min(60, (int)get_option('live_weather_station_sharing_http_timeout'))),
            // The key is in the address: a redirection would forward it to another host.
            'redirection' => 0,
            'user-agent' => LIVE_WEATHER_STATION_PLUGIN_AGENT,
        );
        if ($body !== null) {
            $args['body'] = wp_json_encode($body);
        }
        if (!Quota::verify($this->get_service_name(), $method)) {
            throw new \Exception('Quota manager has forbidden to post data.', 0);
        }
        $response = wp_remote_request($url, $args);
        if (is_wp_error($response)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- not printed: the caller cleans the message before it is logged or returned.
            throw new \Exception($this->sanitize_remote_message(str_replace($key, '***', $response->get_error_message())), 0);
        }
        $code = (int)wp_remote_retrieve_response_code($response);
        $decoded = json_decode((string)wp_remote_retrieve_body($response), true);
        return array($code, is_array($decoded) ? $decoded : array());
    }

    /**
     * The message of an error answer of the API, without anything private.
     *
     * @param array $decoded The decoded body.
     * @return string The message, empty if there is none.
     * @since 4.0.0
     */
    protected function api_message($decoded) {
        return (isset($decoded['message']) ? $this->sanitize_remote_message($decoded['message']) : '');
    }

    /**
     * Finds a station already registered for this site in the OpenWeather account.
     *
     * @param string $external_id The identifier of this station for this site.
     * @return string The OpenWeatherMap station id, or an empty string.
     * @since 4.0.0
     */
    protected function find_registered_station($external_id) {
        list($code, $list) = $this->api_request('GET', 'stations');
        if ($code !== 200 || !is_array($list)) {
            return '';
        }
        foreach ($list as $item) {
            if (is_array($item) && isset($item['external_id']) && $item['external_id'] === $external_id) {
                foreach (array('id', 'ID') as $field) {
                    if (isset($item[$field]) && is_string($item[$field]) && preg_match('/^[A-Za-z0-9]{8,64}$/', $item[$field])) {
                        return $item[$field];
                    }
                }
            }
        }
        return '';
    }

    /**
     * Register a station in the OpenWeather account of the key, once.
     *
     * @param array $station Station details.
     * @return string The identifier of the station at OpenWeather.
     * @throws \Exception With a clear message when the registration is refused.
     * @since 4.0.0
     */
    protected function register_station($station) {
        // The same identifier for the same station of the same site: a lost answer does not create a second station.
        $external_id = 'lws-' . substr(md5(home_url() . '|' . $station['guid']), 0, 16);
        $body = array(
            'external_id' => $external_id,
            'name' => (string)$station['station_name'],
            'latitude' => (float)$station['loc_latitude'],
            'longitude' => (float)$station['loc_longitude'],
            'altitude' => (float)$station['loc_altitude'],
        );
        // A station already registered for this site (an earlier test or upload) is reused, never created twice.
        $id = $this->find_registered_station($external_id);
        if ($id !== '') {
            return $id;
        }
        list($code, $decoded) = $this->api_request('POST', 'stations', $body);
        if ($code === 201 || $code === 200) {
            $id = '';
            foreach (array('ID', 'id') as $field) {
                if (isset($decoded[$field]) && is_string($decoded[$field])) {
                    $id = $decoded[$field];
                    break;
                }
            }
            if (preg_match('/^[A-Za-z0-9]{8,64}$/', $id)) {
                return $id;
            }
            throw new \Exception('OpenWeatherMap registered the station but its answer can not be interpreted.', 498);
        }
        if ($code === 401) {
            throw new \Exception('The OpenWeatherMap API key is invalid, or it is not allowed to register stations.', 401);
        }
        // Already registered by a try whose answer was lost: find it again.
        $id = $this->find_registered_station($external_id);
        if ($id !== '') {
            return $id;
        }
        $message = $this->api_message($decoded);
        // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- not printed: the caller cleans the message before it is logged or returned.
        throw new \Exception('OpenWeatherMap refused to register the station' . ($message !== '' ? ': ' . $message : '.') . ' (HTTP ' . $code . ')', $code);
    }

    /**
     * Post station's measurements to service: register the station once, then send the readings.
     *
     * @param array $stations Optional. Test specifically these stations.
     * @return string Error string if any.
     * @since 4.0.0
     */
    public function push_data($stations = array()) {
        if (empty($stations)) {
            $test = false;
            $stations = $this->get_stations_information();
        }
        else {
            $test = true;
        }
        foreach ($stations as $station) {
            if (!$this->ready_for_push($station) && !$test) {
                continue;
            }
            $sid = $station['station_id'];
            $sname = $station['station_name'];
            try {
                if ($this->get_api_key() === '') {
                    throw new \Exception('There is no OpenWeatherMap API key: add it in Settings > Services.', 0);
                }
                // A station which shared with the old address (user and password) is registered again with the API 3.0.
                if (!empty($station['owm_user']) || !empty($station['owm_password'])) {
                    $station['owm_id'] = '';
                }
                if (empty($station['owm_id'])) {
                    $station['owm_id'] = $this->register_station($station);
                    $station['owm_user'] = '';
                    $station['owm_password'] = '';
                    $this->update_station_fields($sid, array('owm_id' => $station['owm_id'], 'owm_user' => '', 'owm_password' => ''));
                }
                $measures = $this->process_data($this->get_all_measurements_for_push($sid));
                if (count($measures) > 0) {
                    list($code, $decoded) = $this->api_request('POST', 'measurements', array($this->complete_pushed_data($measures, $station)));
                    if ($code === 404) {
                        // The station was deleted in the OpenWeather account: it is registered again at the next upload.
                        $this->update_station_fields($sid, array('owm_id' => ''));
                        throw new \Exception('The station no longer exists in the OpenWeather account, it will be registered again at the next upload.', 404);
                    }
                    if ($code === 401) {
                        throw new \Exception('The OpenWeatherMap API key is invalid.', 401);
                    }
                    if ($code !== 204 && $code !== 200) {
                        $message = $this->api_message($decoded);
                        throw new \Exception('OpenWeatherMap refused the measurements' . ($message !== '' ? ': ' . $message : '.') . ' (HTTP ' . $code . ')', $code);
                    }
                }
                if ($test) {
                    Logger::notice($this->facility, $this->get_service_name(), $sid, $sname, null, null, null, 'Service connectivity test: OK.');
                    return '';
                }
                Logger::notice($this->facility, $this->get_service_name(), $sid, $sname, null, null, null, (count($measures) > 0 ? 'Outdoor data pushed.' : 'No recent outdoor data to push.'));
            }
            catch (\Exception $ex) {
                $msg = $this->sanitize_remote_message($ex->getMessage());
                if ($test) {
                    Logger::notice($this->facility, $this->get_service_name(), $sid, $sname, null, null, $ex->getCode(), 'Service connectivity test: KO / ' . $msg);
                    return $msg;
                }
                Logger::error($this->facility, $this->get_service_name(), $sid, $sname, null, null, $ex->getCode(), $msg);
            }
        }
        return '';
    }

    /**
     * Do the main job.
     *
     * @since 3.2.0
     */
    public function cron_run(){
        $cron_id = Watchdog::init_chrono(Watchdog::$owm_push_schedule_name);
        $svc = 'OpenWeatherMap';
        try {
            $this->push_data();
            Logger::info('Cron Engine', $svc, null, null, null, null, 0, 'Job done: pushing weather data.');
        }
        catch (\Exception $ex) {
            Logger::error('Cron Engine', $svc, null, null, null, null, $ex->getCode(), 'Error while pushing weather data: ' . $ex->getMessage());
        }
        Watchdog::stop_chrono($cron_id);
    }
}