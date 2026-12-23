<?php

namespace WeatherStation\UI\Map;

use WeatherStation\Data\Output;
use WeatherStation\System\Quota\Quota;
use WeatherStation\Data\Arrays\Generator;
use WeatherStation\System\Output\Guard;

/**
 * This class builds elements of the map view for Mapbox maps.
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.7.0
 */

class MapboxHandling extends BaseHandling {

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

    protected $type = 4;
    public $service = 'Mapbox';
    protected $maxzoom = 21;

    /**
     * The overlays offered for Mapbox and the current Mapbox style of each one.
     *
     * @since 4.0.0
     */
    private static $mapbox_styles = array('streets' => 'streets-v12', 'outdoors' => 'outdoors-v12', 'light' => 'light-v11', 'dark' => 'dark-v11', 'satellite' => 'satellite-v9', 'streets-satellite' => 'satellite-streets-v12');

    /**
     * The classic Mapbox styles retired by Mapbox, with the overlay that replaces them for the maps saved with them.
     *
     * @since 4.0.0
     */
    private static $mapbox_retired = array('run-bike-hike' => 'outdoors', 'terrain-rgb' => 'outdoors', 'high-contrast' => 'dark', 'streets-basic' => 'streets', 'comic' => 'streets', 'emerald' => 'streets', 'pencil' => 'streets', 'pirates' => 'streets', 'wheatpaste' => 'streets');

    /**
     * The Mapbox style to load for an overlay, including the overlays of maps saved before 4.0.0.
     *
     * @param string $overlay The overlay saved with the map.
     * @return string The id of the Mapbox style.
     * @since 4.0.0
     */
    public static function mapbox_style($overlay) {
        return self::$mapbox_styles[self::mapbox_overlay($overlay)];
    }

    /**
     * The overlay offered today for an overlay saved with a map, retired classic styles included.
     *
     * @param string $overlay The overlay saved with the map.
     * @return string The overlay.
     * @since 4.0.0
     */
    public static function mapbox_overlay($overlay) {
        $overlay = (string)$overlay;
        if (array_key_exists($overlay, self::$mapbox_retired)) {
            $overlay = self::$mapbox_retired[$overlay];
        }
        if (!array_key_exists($overlay, self::$mapbox_styles)) {
            $overlay = 'streets';
        }
        return $overlay;
    }

    /**
     * Initialize the map and set its specific properties.
     *
     * @return array The specific parameters.
     * @since 3.7.0
     */
    protected function specific_params() {
        $result = array();
        $result['controls']['zoom'] = true;
        $result['options']['overlay'] = 'outdoors';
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
            if (in_array($_POST['options-overlay'], array_keys(self::$mapbox_styles), true)) {
                $result['options']['overlay'] = sanitize_text_field(wp_unslash($_POST['options-overlay']));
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
        if ((string)get_option('live_weather_station_mapbox_apikey') === '') {
            $result .= $this->key_fallback_notice('Mapbox');
        }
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
            $result .= "#" . $this->uniq . " #mapbox-" . $this->uniq . " .leaflet-control-zoom {display: none !important;}" . PHP_EOL;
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
        $result = '<div id="mapbox-' . $this->uniq . '" style="width:100%;height:100%;"></div>';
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
        if ((string)get_option('live_weather_station_mapbox_apikey') === '') {
            $result .= $this->osm_fallback_layer_script();
        }
        else {
            // Static Tiles API: 512 px tiles (the cheapest size), hence the zoom offset for Leaflet.
            $result .= "var layer = new L.tileLayer('https://api.mapbox.com/styles/v1/mapbox/{id}/tiles/512/{z}/{x}/{y}?access_token={accessToken}', {" . PHP_EOL;
            $result .= '  tileSize: 512,' . PHP_EOL;
            $result .= '  zoomOffset: -1,' . PHP_EOL;
            $result .= '  attribution: "Maps &copy; <a href=\"https://www.mapbox.com/\">Mapbox</a>. Data &copy; <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap contributors</a>",' . PHP_EOL;
            $result .= '  maxZoom: ' . $this->maxzoom . ',' . PHP_EOL;
            $result .= '  minZoom: ' . $this->minzoom . ',' . PHP_EOL;
            $result .= '  id: ' . Guard::js(self::mapbox_style($this->map_params['specific']['options']['overlay'])) . ',' . PHP_EOL;
            $result .= '  accessToken: ' . Guard::js(get_option('live_weather_station_mapbox_apikey')) . PHP_EOL;
            $result .= '});' . PHP_EOL;
        }
        $result .= "var map = new L.Map('mapbox-" . $this->uniq . "', {" . PHP_EOL;
        $result .= "  center: new L.LatLng(" . (float)$this->map_params['common']['loc_latitude'] . ", " . (float)$this->map_params['common']['loc_longitude'] . ")," . PHP_EOL;
        if (!$this->map_params['specific']['controls']['zoom']) {
            $result .= "  scrollWheelZoom: false," . PHP_EOL;
        }
        $result .= "  zoom: " . (int)$this->map_params['common']['loc_zoom'] . PHP_EOL;
        $result .= "});" . PHP_EOL;
        $result .= "map.attributionControl.setPrefix('');" . PHP_EOL;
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
        return Quota::verify($this->service, 'GET');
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
        $content .= $this->get_key_value_option_select('options-overlay', __('Overlay', 'live-weather-station'), $this->get_mapboxmap_overlay_js_array(), true, self::mapbox_overlay($this->map_params['specific']['options']['overlay']));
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