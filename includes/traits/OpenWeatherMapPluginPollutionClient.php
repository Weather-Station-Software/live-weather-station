<?php

namespace WeatherStation\SDK\OpenWeatherMap\Plugin;

use WeatherStation\System\Logs\Logger;
use WeatherStation\SDK\OpenWeatherMap\OWMApiClient;
use WeatherStation\System\Schedules\Watchdog;
use WeatherStation\System\Quota\Quota;

/**
 * OpenWeatherMap air pollution client for Weather Station plugin.
 *
 * It reads the "Air Pollution API" of OpenWeather (https://openweathermap.org/api/air-pollution). The answer is made of
 * surface concentrations in μg/m³ and of an index from 1 (good) to 5 (very poor): they are stored under their own
 * measurement types (aqi, pm25, pm10, co_conc, no_conc, no2_conc, o3_conc, so2_conc, nh3_conc), never under the types
 * "o3" and "co" of the former pollution API, which were atmospheric column quantities (DU and ppmv).
 *
 * @package Includes\Traits
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 4.0.0
 */
trait PollutionClient {

    use BaseClient;

    protected $facility = 'Pollution Collector';
    protected $owm_pollution_measurements;

    /**
     * The components of the answer of the API and the measurement type where each one is stored.
     *
     * @var array
     * @since 4.0.0
     */
    private static $owm_pollution_components = array(
        'co' => 'co_conc', 'no' => 'no_conc', 'no2' => 'no2_conc', 'o3' => 'o3_conc', 'so2' => 'so2_conc',
        'pm2_5' => 'pm25', 'pm10' => 'pm10', 'nh3' => 'nh3_conc');

    /**
     * Get the data array of a station.
     *
     * @param   string  $json_pollution Answer of the API, json formatted.
     * @param   array   $station        Station array.
     * @param   string  $device_id      The device id.
     * @return  array   A standard array with value, empty if the answer has nothing usable.
     * @throws  \Exception
     * @since    4.0.0
     */
    private function get_owm_pollution_array($json_pollution, $station, $device_id) {
        $pollution = json_decode($json_pollution, true);
        if (!is_array($pollution)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- caught in the same class (only tested with strpos() then logged with a fixed text, never printed), and the payload is already cleaned by live_weather_station_clean_text() (sanitize_text_field)
            throw new \Exception('JSON / '.live_weather_station_clean_text($json_pollution, 200));
        }
        Logger::debug($this->facility, $this->service_name, null, null, null, null, null, Logger::dump($pollution));
        if (array_key_exists('cod', $pollution) && $pollution['cod'] != 200) {
            if (array_key_exists('message', $pollution)) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- caught in the same class (only tested with strpos() then logged with a fixed text, never printed), and the message is already cleaned by live_weather_station_clean_text() (sanitize_text_field)
                throw new \Exception(live_weather_station_clean_text($pollution['message'], 200));
            }
            throw new \Exception('OpenWeatherMap unknown exception');
        }
        if (!isset($pollution['list'][0]) || !is_array($pollution['list'][0])) {
            return array();
        }
        $record = $pollution['list'][0];
        $result = array();
        $dashboard = array();
        $data_type = array();
        if (isset($record['main']['aqi']) && is_numeric($record['main']['aqi'])) {
            $dashboard['aqi'] = (int)$record['main']['aqi'];
            $data_type[] = 'aqi';
        }
        if (isset($record['components']) && is_array($record['components'])) {
            foreach (self::$owm_pollution_components as $component => $measure_type) {
                if (isset($record['components'][$component]) && is_numeric($record['components'][$component])) {
                    $dashboard[$measure_type] = round((float)$record['components'][$component], 2);
                    $data_type[] = $measure_type;
                }
            }
        }
        if (empty($data_type)) {
            return array();
        }
        $dashboard['time_utc'] = live_weather_station_clean_number(isset($record['dt']) ? $record['dt'] : time(), 0);
        $result['device_id'] = $device_id;
        $result['device_name'] = $station['device_name'];
        $result['_id'] = self::get_owm_pollution_virtual_id($device_id);
        $result['type'] = 'NAPollution';
        $result['module_name'] = __('[OpenWeatherMap Pollution]', 'live-weather-station');
        $result['battery_vp'] = 6000;
        $result['rf_status'] = 0;
        $result['firmware'] = LIVE_WEATHER_STATION_VERSION;
        $result['data_type'] = $data_type;
        $result['dashboard_data'] = $dashboard;
        Logger::debug($this->facility, $this->service_name, $result['device_id'], $result['device_name'], $result['_id'], $result['module_name'], 0, 'Success while collecting air pollution data.');
        return $result;
    }

    /**
     * Get the air pollution of the located stations.
     *
     * @return  array     OWM collected measurements.
     * @since    4.0.0
     */
    public function get_measurements() {
        $this->owm_pollution_measurements = array();
        $key = get_option('live_weather_station_owm_apikey');
        if ($key == '') {
            return array();
        }
        $this->synchronize_owm();
        $stations = $this->get_located_operational_stations_list();
        $owm = new OWMApiClient();
        foreach ($stations as $device_id => $station) {
            $device_name = $station['device_name'];
            $values = null;
            try {
                if (!isset($station['loc_latitude']) || !isset($station['loc_longitude']) || !is_numeric($station['loc_latitude']) || !is_numeric($station['loc_longitude'])) {
                    Logger::warning($this->facility, $this->service_name, $device_id, $device_name, null, null, 135, 'Can\'t get air pollution for a station without coordinates.');
                    continue;
                }
                if (!Quota::verify($this->service_name, 'GET')) {
                    Logger::warning($this->facility, $this->service_name, $device_id, $device_name, null, null, 0, 'Quota manager has forbidden to retrieve data.');
                    break;
                }
                $raw_data = $owm->getRawAirPollutionData($station['loc_latitude'], $station['loc_longitude'], $key);
                $values = $this->get_owm_pollution_array($raw_data, $station, $device_id);
                if (empty($values)) {
                    Logger::notice($this->facility, $this->service_name, $device_id, $device_name, null, null, 0, 'Air pollution data are empty or irrelevant.');
                    continue;
                }
                $place = array();
                $place['country'] = isset($station['loc_country']) ? $station['loc_country'] : '';
                $place['city'] = isset($station['loc_city']) ? $station['loc_city'] : '';
                $place['altitude'] = isset($station['loc_altitude']) ? $station['loc_altitude'] : 0;
                $place['timezone'] = isset($station['loc_timezone']) ? $station['loc_timezone'] : '';
                $place['location'] = array($station['loc_longitude'], $station['loc_latitude']);
                $values['place'] = $place;
                Logger::notice($this->facility, $this->service_name, $device_id, $device_name, $values['_id'], $values['module_name'], 0, 'Data retrieved.');
            }
            catch (\Throwable $ex) {
                if (strpos($ex->getMessage(), 'Invalid API key') !== false) {
                    Logger::critical('Authentication', $this->service_name, $device_id, $device_name, null, null, $ex->getCode(), 'Wrong credentials. Please, verify your OpenWeatherMap API key.');
                    return array();
                }
                if (strpos($ex->getMessage(), 'JSON /') !== false) {
                    Logger::warning($this->facility, $this->service_name, $device_id, $device_name, null, null, $ex->getCode(), 'OpenWeatherMap servers has returned empty response. Retry will be done shortly.');
                }
                else {
                    Logger::warning($this->facility, $this->service_name, $device_id, $device_name, null, null, $ex->getCode(), 'Temporary unable to contact OpenWeatherMap servers. Retry will be done shortly.');
                }
                continue;
            }
            $this->owm_pollution_measurements[] = $values;
        }
        $this->store_owm_measurements($this->owm_pollution_measurements);
        return $this->owm_pollution_measurements;
    }

    /**
     * Do the main job.
     *
     * @param string $system The calling system.
     * @since 4.0.0
     */
    protected function __run($system){
        $cron_id = Watchdog::init_chrono(Watchdog::$owm_update_pollution_schedule_name);
        try {
            $this->get_measurements();
            Logger::info($system, $this->service_name, null, null, null, null, 0, 'Job done: collecting air pollution data.');
        }
        catch (\Throwable $ex) {
            Logger::critical($system, $this->service_name, null, null, null, null, $ex->getCode(), 'Error while collecting air pollution data: ' . substr(sanitize_text_field($ex->getMessage()), 0, 500));
        }
        $this->synchronize_modules_count();
        Watchdog::stop_chrono($cron_id);
    }
}
