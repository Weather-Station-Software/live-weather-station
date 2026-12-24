<?php

namespace WeatherStation\UI\Map;

use WeatherStation\Data\Output;
use WeatherStation\System\Quota\Quota;
use WeatherStation\Data\Arrays\Generator;
use WeatherStation\System\Output\Guard;

/**
 * This class builds elements of the map view for Openweathermap maps.
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.7.0
 */

class OpenweathermapHandling extends BaseHandling {

    use Output, Generator {
        Output::get_service_name insteadof Generator;
        Output::get_comparable_dimensions insteadof Generator;
        Output::get_module_type insteadof Generator;
        Output::get_fake_module_name insteadof Generator;
        Output::get_measurement_type insteadof Generator;
        Output::get_dimension_name insteadof Generator;
        Output::get_operation_name insteadof Generator;
        Output::get_extension_description insteadof Generator;
    }

    protected $type = 5;
    public $service = 'OpenWeatherMap';
    protected $minzoom = 2;
    protected $maxzoom = 18;

    /**
     * Initialize the map and set its specific properties.
     *
     * @return array The specific parameters.
     * @since 3.7.0
     */
    protected function specific_params() {
        $result = array();
        $result['controls']['zoom'] = true;
        $result['options']['overlay'] = 'owm:temp_new';
        $result['options']['basemap'] = 'none';
        return $result;
    }

    /**
     * Get the post values.
     *
     * @return array The specific parameters.
     * @since 3.7.0
     */
    public function get_specific_post_values() {
        $result = array();
        $result['controls'] = $this->map_params['specific']['controls'];
        $result['options'] = $this->map_params['specific']['options'];
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Only called by MapBaseHelper::save_map(), itself reached from MapHelper::edit_map() after wp_verify_nonce() on the map form nonce.
        if (array_key_exists('controls-zoom', $_POST)) {
            $result['controls']['zoom'] = ($_POST['controls-zoom'] == 'on');
        }
        if (array_key_exists('options-overlay', $_POST)) {
            if (is_string($_POST['options-overlay']) && in_array(sanitize_text_field(wp_unslash($_POST['options-overlay'])), array('owm:rain', 'owm:snow', 'owm:clouds_new', 'owm:precipitation_new', 'owm:pressure_new', 'owm:wind_new', 'owm:temp_new', 'vane:rgb', 'vane:nir', 'vane:ndvi', 'vane:ndwi'), true)) {
                $result['options']['overlay'] = sanitize_text_field(wp_unslash($_POST['options-overlay']));
            }
        }
        if (array_key_exists('options-basemap', $_POST)) {
            if (is_string($_POST['options-basemap']) && in_array(sanitize_text_field(wp_unslash($_POST['options-basemap'])), array('none', 'carto:light_all', 'carto:light_nolabels', 'carto:light_only_labels', 'carto:dark_all', 'carto:dark_nolabels', 'carto:dark_only_labels'), true)) {
                $result['options']['basemap'] = sanitize_text_field(wp_unslash($_POST['options-basemap']));
            }
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        return $result;
    }

    /**
     * Output the specific resources.
     *
     * @return string The output of the specific resources, ready to print.
     * @since 3.7.0
     */
    protected function specific_resources(){
        $result = '';
        return $result;
    }

    /**
     * Output the specific styles.
     *
     * @return string The output of the specific styles, ready to print.
     * @since 3.7.0
     */
    protected function specific_styles(){
        $result = '';
        if (!$this->map_params['specific']['controls']['zoom']) {
            $result .= "#" . $this->uniq . " #openweathermap-" . $this->uniq . " .leaflet-control-zoom {display: none !important;}" . PHP_EOL;
        }
        return $result;
    }

    /**
     * Output the specific container.
     *
     * @return string The output of the specific container, ready to print.
     * @since 3.7.0
     */
    protected function specific_container(){
        $result = '<div id="openweathermap-' . $this->uniq . '" style="width:100%;height:100%;"></div>';
        return $result;
    }

    /**
     * Output the specific script.
     *
     * @return string The output of the specific script, ready to print.
     * @since 3.7.0
     */
    protected function specific_script(){
        $result = '';
        $quota = true;
        $bg_defined = false;
        if ($this->map_params['specific']['options']['basemap'] != 'none') {
            $m = explode(':', $this->map_params['specific']['options']['basemap']);
            if (count($m) === 2) {
                if (strtolower($m[0]) === 'carto') {
                    $quota = Quota::verify('Carto', 'GET', 20);
                    $bg_defined = true;
                    $result .= "var bg = new L.tileLayer(" . Guard::js('https://{s}.basemaps.cartocdn.com/' . rawurlencode($m[1]) . '/{z}/{x}/{y}.png') . ", {" . PHP_EOL;
                    $result .= '  attribution: "Maps &copy; <a href=\"https://openweathermap.org\">OpenWeatherMap</a> &amp; <a href=\"https://carto.com/attribution/\">CARTO</a>. Data &copy; <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap contributors</a>",' . PHP_EOL;
                    $result .= '});' . PHP_EOL;
                }
            }
            else {
                $bg_defined = true;
                $result .= "var bg = new L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {" . PHP_EOL;
                $result .= '  attribution: "Maps &copy; <a href=\"https://openweathermap.org\">OpenWeatherMap</a>. Data &copy; <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap contributors</a>",' . PHP_EOL;
                $result .= '});' . PHP_EOL;
            }
        }
        $overlay = $this->map_params['specific']['options']['overlay'];
        if (!in_array($overlay, array('owm:rain', 'owm:snow', 'owm:clouds_new', 'owm:precipitation_new', 'owm:pressure_new', 'owm:wind_new', 'owm:temp_new', 'vane:rgb', 'vane:nir', 'vane:ndvi', 'vane:ndwi'), true)) {
            $overlay = 'owm:rain';
        }
        $layer = explode(':', $overlay);
        if (!isset($layer[1])) {
            $layer[1] = '';
        }
        if ($layer[0] === 'vane' && $this->map_params['common']['loc_zoom'] < 6) {
            $this->map_params['common']['loc_zoom'] = 6;
            $this->minzoom = 6;
        }
        // The key is sent to every visitor of the map: the key dedicated to the maps when there is one.
        $tiles_key = (string)get_option('live_weather_station_owm_tiles_apikey', '');
        if ($tiles_key === '') {
            $tiles_key = (string)get_option('live_weather_station_owm_apikey');
        }
        if ($layer[0] === 'owm') {
            $result .= "var layer = new L.tileLayer(" . Guard::js('https://tile.openweathermap.org/map/' . rawurlencode($layer[1]) . '/{z}/{x}/{y}.png?appid=' . rawurlencode($tiles_key)) . ", {" . PHP_EOL;
            $result .= '});' . PHP_EOL;
        }
        else {
            if ($layer[1] === 'rgb') {
                $result .= "var layer = new L.tileLayer(" . Guard::js('https://{s}.sat.owm.io/sql/{z}/{x}/{y}?from=s2&overzoom=true&appid=' . rawurlencode($tiles_key)) . ", {" . PHP_EOL;
                $result .= '});' . PHP_EOL;
            }
            if ($layer[1] === 'nir') {
                $result .= "var layer = new L.tileLayer(" . Guard::js('https://{s}.sat.owm.io/sql/{z}/{x}/{y}?select=b8,b3,b2&from=s2&overzoom=true&appid=' . rawurlencode($tiles_key)) . ", {" . PHP_EOL;
                $result .= '});' . PHP_EOL;
            }
            if ($layer[1] === 'ndvi') {
                $result .= "var layer = new L.tileLayer(" . Guard::js('https://{s}.sat.owm.io/sql/{z}/{x}/{y}?from=s2&op=ndvi&overzoom=true&appid=' . rawurlencode($tiles_key)) . ", {" . PHP_EOL;
                $result .= '});' . PHP_EOL;
            }
            if ($layer[1] === 'ndwi') {
                $result .= "var layer = new L.tileLayer(" . Guard::js('https://{s}.sat.owm.io/sql/{z}/{x}/{y}?select=b8,b12&from=s2&overzoom=true&op=ndi&appid=' . rawurlencode($tiles_key)) . ", {" . PHP_EOL;
                $result .= '});' . PHP_EOL;
            }
        }
        $result .= "var map = new L.Map('openweathermap-" . $this->uniq . "', {" . PHP_EOL;
        $result .= "  center: new L.LatLng(" . (float)$this->map_params['common']['loc_latitude'] . ", " . (float)$this->map_params['common']['loc_longitude'] . ")," . PHP_EOL;
        $result .= '  maxZoom: ' . $this->maxzoom . ',' . PHP_EOL;
        $result .= '  minZoom: ' . $this->minzoom . ',' . PHP_EOL;
        if (!$this->map_params['specific']['controls']['zoom']) {
            $result .= "  scrollWheelZoom: false," . PHP_EOL;
        }
        $result .= "  zoom: " . (int)$this->map_params['common']['loc_zoom'] . PHP_EOL;
        $result .= "});" . PHP_EOL;
        $result .= "map.attributionControl.setPrefix('');" . PHP_EOL;
        if ($quota && $bg_defined) {
            $result .= "map.addLayer(bg);" . PHP_EOL;
        }
        $result .= "map.addLayer(layer);" . PHP_EOL;
        if ($this->map_params['marker']['type'] != 'none') {
            $result .= "" . PHP_EOL;
            $result .= $this->output_markers();
            $result .= "" . PHP_EOL;
        }
        return $result;
    }


    /**
     * Verify if quota allows to display the map.
     *
     * @return boolean True if quota allows to output the map, false otherwise.
     * @since 3.7.0
     */
    protected function quota_verify() {
        return Quota::verify($this->service, 'GET', 20);
    }

    /**
     * Verify if the map has feature box.
     *
     * @return boolean True if the map has feature box, false otherwise.
     * @since 3.7.0
     */
    public function has_feature() {
        return true;
    }

    /**
     * Output the feature box.
     *
     * @return string The control ready to print.
     * @since 3.7.0
     */
    public function output_feature() {
        $content = '<table cellspacing="0" style="display:table;" class="lws-settings"><tbody>';
        $content .= $this->get_key_value_option_select('options-basemap', __('Base map', 'live-weather-station'), $this->get_basemap_js_array(), true, $this->map_params['specific']['options']['basemap']);
        $content .= $this->get_key_value_option_select('options-overlay', __('Overlay', 'live-weather-station'), $this->get_openweathermapmap_overlay_js_array(), true, $this->map_params['specific']['options']['overlay']);
        $content .= '</tbody></table>';
        return $content;
    }

    /**
     * Verify if the map has control box.
     *
     * @return boolean True if the map has control box, false otherwise.
     * @since 3.7.0
     */
    public function has_control() {
        return true;
    }

    /**
     * Output the control box.
     *
     * @return string The control ready to print.
     * @since 3.7.0
     */
    public function output_control() {
        $content = '<table cellspacing="0" style="display:table;" class="lws-settings"><tbody>';
        $content .= $this->get_key_value_option_select('controls-zoom', __('Zoom', 'live-weather-station'), $this->get_activated_js_array(), true, $this->map_params['specific']['controls']['zoom'] ? 'on' : 'off');
        $content .= '</tbody></table>';
        return $content;
    }

}