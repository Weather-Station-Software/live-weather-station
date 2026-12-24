<?php

namespace WeatherStation\SDK\WeatherUnderground\Plugin;

use WeatherStation\SDK\Generic\Plugin\Weather\Current\Pusher as Abstract_Pusher;
use WeatherStation\System\Schedules\Watchdog;
use WeatherStation\System\Logs\Logger;

/**
 * Class to push data to Weather Underground.
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 2.6.0
 */
class Pusher extends Abstract_Pusher {

    /**
     * Get the service Name.
     *
     * @return  string   The service name.
     * @since   3.0.0
     */
    protected function get_service_name() {
        return 'Weather Underground';
    }

    /**
     * Process the data before pushing it.
     *
     * @param array $data Collected data.
     * @return array Data ready to push.
     * @since 3.0.0
     */
    protected function process_data($data) {
        // Only the parameters of the PWS upload protocol (https://support.weather.com/s/article/PWS-Upload-Protocol),
        // and only for the measurements which really exist: a missing value is not sent, never replaced by 0.
        $result = array();
        $has = static function ($key) use ($data) {
            return (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '' && is_numeric($data[$key]));
        };
        if ($has('pressure')) {
            $result['baromin'] = $this->get_pressure($data['pressure'], 1);
        }
        if ($has('temperature')) {
            $result['tempf'] = $this->get_temperature($data['temperature'], 1);
        }
        if ($has('humidity')) {
            $result['humidity'] = $this->get_humidity($data['humidity']);
        }
        if ($has('rain_hour_aggregated')) {
            $result['rainin'] = $this->get_rain($data['rain_hour_aggregated'], 2);
        }
        if ($has('rain_day_aggregated')) {
            $result['dailyrainin'] = $this->get_rain($data['rain_day_aggregated'], 2);
        }
        if ($has('windangle')) {
            $result['winddir'] = $this->get_wind_angle($data['windangle']);
        }
        if ($has('windstrength')) {
            $result['windspeedmph'] = $this->get_wind_speed($data['windstrength'], 6);
        }
        if ($has('gustangle')) {
            $result['windgustdir'] = $this->get_wind_angle($data['gustangle']);
        }
        if ($has('guststrength')) {
            $result['windgustmph'] = $this->get_wind_speed($data['guststrength'], 6);
        }
        if ($has('dew_point')) {
            $result['dewptf'] = $this->get_temperature($data['dew_point'], 1);
        }
        $result['dateutc'] = gmdate('Y-m-d H:i:s', time()-60);
        return $result;
    }

    /**
     * Completes data to be pushed.
     *
     * @param   array   $device      The actual device.
     * @param   array   $station      Station details.
     * @return  array   The completed device.
     * @since   2.6.0
     */
    protected function complete_pushed_data($device, $station) {
        $result = $device;
        $result['ID'] = $station['wug_user'];
        $result['PASSWORD'] = $station['wug_password'];
        $result['softwaretype'] = LIVE_WEATHER_STATION_PLUGIN_SIGNATURE;
        $result['action'] = 'updateraw';
        return $result;
    }

    /**
     * Test if these station data must be pushed.
     *
     * @param   array   $station      Station details.
     * @return  boolean   True if these station data must be pushed, false otherwise.
     * @since   2.6.0
     */
    protected function ready_for_push($station) {
        return ($station['wug_sync'] == 1 && $station['wug_user'] != '' && $station['wug_password'] != '');
    }

    /**
     * Get the post url.
     *
     * @return  string   The url where to post data.
     * @since   2.6.0
     */
    protected function get_post_url() {
        return 'https://weatherstation.wunderground.com/weatherstation/updateweatherstation.php';
    }

    /**
     * Get the user/pwd string option.
     *
     * @param   array   $station      Station details.
     * @return  string   User and password ready to use.
     * @since   2.6.0
     */
    protected function get_userpwd($station) {
        return '';
    }

    /**
     * Process the result of the post.
     *
     * @param   array   $content      Result of the post.
     * @param   array   $station      Station details.
     * @throws \Exception Contains parsed error message
     * @since   2.6.0
     */
    protected function process_result($content, $station) {
        $body = $content['body'];
        if (strpos(strtolower($body), 'success') === false) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- the message is stripped of tags by wp_strip_all_tags() and is only logged, never printed as HTML.
            throw new \Exception(substr(wp_strip_all_tags($body), 0, 255));
        }
    }

    /**
     * Do the main job.
     *
     * @since 3.2.0
     */
    public function cron_run(){
        $cron_id = Watchdog::init_chrono(Watchdog::$wug_push_schedule_name);
        try {
            $this->push_data();
            Logger::info('Cron Engine', $this->get_service_name(), null, null, null, null, 0, 'Job done: pushing weather data.');
        }
        catch (\Exception $ex) {
            Logger::error('Cron Engine', $this->get_service_name(), null, null, null, null, $ex->getCode(), 'Error while pushing weather data: ' . $ex->getMessage());
        }
        Watchdog::stop_chrono($cron_id);
    }
}