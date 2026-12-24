<?php

namespace WeatherStation\SDK\Ambient\Plugin;

use WeatherStation\System\Logs\Logger;
use WeatherStation\SDK\Ambient\AMBTApiClient;
use WeatherStation\SDK\Generic\Plugin\Ephemeris\Computer as Ephemeris_Computer;
use WeatherStation\SDK\Generic\Plugin\Weather\Index\Computer as Weather_Index_Computer;
use WeatherStation\System\Schedules\Watchdog;
use WeatherStation\System\Quota\Quota;
use WeatherStation\System\HTTP\Handling as HTTP;
use WeatherStation\Data\ID\Handling as IDManager;

/**
 * Netatmo client for Weather Station plugin.
 *
 * @package Includes\Traits
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.6.0
 */
trait Client {

    use BaseClient, HTTP, IDManager;

    protected $last_ambient_warning = null;
    private $ambient_refused = false;


    /**
     * Connects to the Netatmo account.
     *
     * @since 3.6.0
     */
    public function authentication($apikey) {
        $apikey = sanitize_text_field((string)$apikey);
        $config_key = live_weather_station_credential_from_config('live_weather_station_ambient_key');
        if ($config_key !== null) {
            $apikey = $config_key;
        }
        $this->get_measurements(false, $apikey);
        if ($this->ambient_refused) {
            // The key has not been tested (quota manager refusal): keep the stored settings as they are.
            $this->last_ambient_error = __('the request quota of the service is reached, please try again later', 'live-weather-station');
            return false;
        }
        if ($apikey !== '' && $this->last_ambient_error == '' && $this->last_ambient_warning !== null) {
            // The servers did not answer (timeout, server error): the key has not been tested, so it is not accepted.
            $this->last_ambient_error = __('the key could not be tested because the Ambient servers did not answer, please try again later', 'live-weather-station');
            update_option('live_weather_station_ambient_key', '');
            update_option('live_weather_station_ambient_connected', 0);
            return false;
        }
        // An empty key is never a valid connection.
        if ($apikey !== '' && $this->last_ambient_error == '') {
            update_option('live_weather_station_ambient_key', $apikey);
            update_option('live_weather_station_ambient_connected', 1);
            return true;
        }
        else {
            update_option('live_weather_station_ambient_key', '');
            update_option('live_weather_station_ambient_connected', 0);
            return false;
        }
    }

    /**
     * Get station's measurements.
     *
     * @param boolean $store Optional. Store the data.
     * @param string|boolean $apikey Optional. New API key if needed.
     *
     * @return array The ambient collected measurements.
     * @since 3.6.0
     */
    public function get_measurements($store=true, $apikey=false) {
        $currentkey = get_option('live_weather_station_ambient_key');
        $this->last_ambient_error = '';
        $this->last_ambient_warning = null;
        $this->ambient_refused = false;
        $this->ambient_measurements = array();
        if ($currentkey != '' || $apikey) {
            if ($apikey) {
                $currentkey = $apikey;
            }
            $this->ambient_client = new AMBTApiClient($currentkey);
            try {
                if (Quota::verify($this->service_name, 'GET')) {
                    $this->ambient_measurements = $this->ambient_client->getData();
                    $this->normalize_ambient_measurements();
                    if ($store) {
                        $this->store_ambient_measurements($this->get_all_ambt_stations());
                    }
                    Logger::notice($this->facility, $this->service_name, null, null, null, null, 0, 'Data retrieved.');
                }
                else {
                    $this->ambient_refused = true;
                    Logger::warning($this->facility, $this->service_name, null, null, null, null, 0, 'Quota manager has forbidden to retrieve data.');
                    return array ();
                }
            }
            catch (\Throwable $ex) {
                switch ($ex->getCode()) {
                    case 401:
                        $this->last_ambient_error = __('Wrong credentials. Please, verify your API key.', 'live-weather-station');
                        Logger::critical('Authentication', $this->service_name, null, null, null, null, $ex->getCode(), 'Wrong credentials. Please, verify your API key.');
                        break;
                    default:
                        $this->last_ambient_warning = __('Temporary unable to contact Ambient servers. Retry will be done shortly.', 'live-weather-station');
                        Logger::warning($this->facility, $this->service_name, null, null, null, null, $ex->getCode(), substr(sanitize_text_field($ex->getMessage()), 0, 500));
                }
                Logger::critical($this->facility, $this->service_name, null, null, null, null, $ex->getCode(), self::get_http_status($ex->getCode()) . ' => ' . substr(sanitize_text_field($ex->getMessage()), 0, 500));
                return array();
            }
        }
        return $this->ambient_measurements;
    }

    /**
     * Detect the Ambient stations.
     *
     * @return array An array containing stations details.
     *
     * @since 3.6.0
     */
    protected function __get_stations(){
        $result = array();
        try {
            $this->get_measurements(false);
            $measurements = $this->ambient_measurements ;
            foreach($measurements as $station){
                $result[] = array('device_id' => $station['device_id'], 'station_name' => $station['fixed_device_name'] ?? '< NO NAME >', 'installed' => false);
            }
            foreach ($this->get_all_ambt_stations() as $item) {
                foreach ($result as &$station) {
                    if ($item['station_id'] == $station['device_id']) {
                        $station['installed'] = true;
                    }
                }
            }
            Logger::info('Backend', $this->service_name, null, null, null, null, 0, 'Job done: detecting stations.');
        }
        catch (\Throwable $ex) {
            Logger::critical('Backend', $this->service_name, null, null, null, null, $ex->getCode(), 'Error while detecting stations: ' . substr(sanitize_text_field($ex->getMessage()), 0, 500));
            return array();
        }
        return $result;
    }

    /**
     * Do the main job.
     *
     * @param string $system The calling system.
     * @since 3.6.0
     */
    protected function __run($system){
        $cron_id = Watchdog::init_chrono(Watchdog::$ambt_update_station_schedule_name);
        $err = '';
        try {
            $err = 'collecting weather';
            $this->get_measurements();
            $err = 'computing weather';
            $weather = new Weather_Index_Computer();
            $weather->compute(LIVE_WEATHER_STATION_AMBT_SID);
            $err = 'computing ephemeris';
            $ephemeris = new Ephemeris_Computer();
            $ephemeris->compute(LIVE_WEATHER_STATION_AMBT_SID);
            Logger::info($system, $this->service_name, null, null, null, null, 0, 'Job done: collecting and computing weather and ephemeris data.');
        }
        catch (\Throwable $ex) {
            Logger::critical($system, $this->service_name, null, null, null, null, $ex->getCode(), 'Error while ' . $err . ' data: ' . substr(sanitize_text_field($ex->getMessage()), 0, 500));
        }
        $this->synchronize_modules_count();
        Watchdog::stop_chrono($cron_id);
    }
}