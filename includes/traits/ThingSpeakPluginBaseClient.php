<?php

namespace WeatherStation\SDK\ThingSpeak\Plugin;

use WeatherStation\Data\Dashboard\Handling as Dashboard_Manipulation;
use WeatherStation\Data\ID\Handling as Id_Manipulation;
use WeatherStation\Data\Type\Description;

/**
 * ThingSpeak base client for Weather Station plugin.
 *
 * A ThingSpeak channel has up to 8 fields (field1 to field8) which have no meaning for the plugin: the user tells, for
 * each field, which measure it carries. The setting of a station is kept in its service_id:
 * "channel[;field=measure,field=measure...;u=temperature.pressure.wind.rain]{LIVE_WEATHER_STATION_SERVICE_SEPARATOR}read API key".
 * Only the key (the only secret) is after the separator, so that the export of the configuration without credentials keeps the mapping.
 *
 * @package Includes\Traits
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 4.0.0
 */
trait BaseClient {

    use Dashboard_Manipulation, Id_Manipulation, Description;

    protected $service_name = 'ThingSpeak';
    protected static $service = 'ThingSpeak';

    /**
     * The measures a field can carry: code => array(module, unit group or '', label).
     * The unit group tells which unit the user chooses for the field: temperature (0 °C, 1 °F, 2 K), pressure (0 hPa,
     * 1 inHg, 2 mmHg), wind (0 km/h, 1 mph, 2 m/s, 4 knots) or rain (0 mm, 1 in).
     *
     * @return array The measures.
     * @since 4.0.0
     */
    public static function thsp_measures() {
        return array(
            't'  => array('NAModule1', 'temperature', __('Outdoor temperature', 'live-weather-station')),
            'h'  => array('NAModule1', '', __('Outdoor humidity (%)', 'live-weather-station')),
            'p'  => array('NAMain', 'pressure', __('Station pressure', 'live-weather-station')),
            'ps' => array('NAMain', 'pressure', __('Sea level pressure', 'live-weather-station')),
            'wa' => array('NAModule2', '', __('Wind direction (degrees, 0 = north)', 'live-weather-station')),
            'ws' => array('NAModule2', 'wind', __('Wind speed', 'live-weather-station')),
            'wg' => array('NAModule2', 'wind', __('Wind gust speed', 'live-weather-station')),
            'rh' => array('NAModule3', 'rain', __('Rain over the last hour', 'live-weather-station')),
            'rd' => array('NAModule3', 'rain', __('Rain since midnight', 'live-weather-station')),
            'ti' => array('NAModule4', 'temperature', __('Indoor temperature', 'live-weather-station')),
            'hi' => array('NAModule4', '', __('Indoor humidity (%)', 'live-weather-station')),
            'uv' => array('NAModule5', '', __('UV index', 'live-weather-station')),
            'ir' => array('NAModule5', '', __('Solar irradiance (W/m²)', 'live-weather-station')),
            'il' => array('NAModule5', '', __('Illuminance (lux)', 'live-weather-station')),
        );
    }

    /**
     * The units a user can choose, by unit group: id => label. The ids are the ones of the unit options of the plugin.
     *
     * @return array The units.
     * @since 4.0.0
     */
    public static function thsp_units() {
        return array(
            'temperature' => array(0 => '°C', 1 => '°F', 2 => 'K'),
            'pressure'    => array(0 => 'hPa', 1 => 'inHg', 2 => 'mmHg'),
            'wind'        => array(0 => 'km/h', 1 => 'mph', 2 => 'm/s', 4 => __('knots', 'live-weather-station')),
            'rain'        => array(0 => 'mm', 1 => __('inches', 'live-weather-station')),
        );
    }

    /**
     * Is it a valid ThingSpeak channel id: digits only.
     *
     * @param mixed $channel The channel id.
     * @return boolean True if the id is valid.
     * @since 4.0.0
     */
    public static function is_valid_thsp_channel($channel) {
        return is_string($channel) && preg_match('/^[1-9][0-9]{0,11}$/', $channel) === 1;
    }

    /**
     * Is it a valid ThingSpeak API key: letters and digits only (an empty key is valid, it is for a public channel).
     *
     * @param mixed $key The read API key.
     * @return boolean True if the key is valid.
     * @since 4.0.0
     */
    public static function is_valid_thsp_key($key) {
        return is_string($key) && preg_match('/^[A-Za-z0-9]{0,32}$/', $key) === 1;
    }

    /**
     * Split the service_id of a station.
     *
     * @param string $service_id The service_id of the station.
     * @return array An array (channel id, read API key, fields (field number => measure code), units (unit group => unit id)).
     * @since 4.0.0
     */
    public static function split_thsp_service_id($service_id) {
        $parts = explode(LIVE_WEATHER_STATION_SERVICE_SEPARATOR, (string)$service_id, 2);
        $key = (count($parts) > 1 ? $parts[1] : '');
        $setting = explode(';', $parts[0]);
        $channel = trim($setting[0]);
        $measures = self::thsp_measures();
        $units = array('temperature' => 0, 'pressure' => 0, 'wind' => 0, 'rain' => 0);
        $fields = array();
        for ($i = 1; $i < count($setting); $i++) {
            if (strpos($setting[$i], 'u=') === 0) {
                $values = explode('.', substr($setting[$i], 2));
                $n = 0;
                foreach (array_keys($units) as $group) {
                    if (isset($values[$n]) && array_key_exists((int)$values[$n], self::thsp_units()[$group])) {
                        $units[$group] = (int)$values[$n];
                    }
                    $n++;
                }
            }
            else {
                foreach (explode(',', $setting[$i]) as $pair) {
                    $kv = explode('=', $pair);
                    if (count($kv) == 2 && preg_match('/^[1-8]$/', $kv[0]) === 1 && array_key_exists($kv[1], $measures)) {
                        $fields[(int)$kv[0]] = $kv[1];
                    }
                }
            }
        }
        ksort($fields);
        return array($channel, $key, $fields, $units);
    }

    /**
     * Build the service_id of a station.
     *
     * @param string $channel The channel id.
     * @param string $key The read API key.
     * @param array $fields The measure code of each field number.
     * @param array $units The unit id of each unit group.
     * @return string The service_id.
     * @since 4.0.0
     */
    public static function build_thsp_service_id($channel, $key, $fields, $units) {
        $measures = self::thsp_measures();
        $pairs = array();
        foreach ((array)$fields as $number => $code) {
            if (preg_match('/^[1-8]$/', (string)$number) === 1 && is_string($code) && array_key_exists($code, $measures)) {
                $pairs[] = (int)$number . '=' . $code;
            }
        }
        $u = array();
        foreach (array('temperature', 'pressure', 'wind', 'rain') as $group) {
            $u[] = (isset($units[$group]) && array_key_exists((int)$units[$group], self::thsp_units()[$group])) ? (int)$units[$group] : 0;
        }
        return $channel . ';' . implode(',', $pairs) . ';u=' . implode('.', $u) . LIVE_WEATHER_STATION_SERVICE_SEPARATOR . $key;
    }

    /**
     * Synchronize main table with station table.
     *
     * @since 4.0.0
     */
    protected function synchronize_thsp_station() {
        $list = array();
        $stations = $this->get_all_thsp_id_stations();
        if (count($stations) > 0) {
            foreach ($stations as $station) {
                $device_id = self::get_unique_thsp_id($station['guid']);
                $s = $this->get_station_information_by_guid($station['guid']);
                $s['station_id'] = $device_id;
                $this->update_stations_table($s);
                $list[] = $device_id;
            }
            $this->clean_thsp_from_table($list);
        }
    }
}
