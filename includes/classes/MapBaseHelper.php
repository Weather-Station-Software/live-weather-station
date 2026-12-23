<?php

namespace WeatherStation\UI\Map;

use WeatherStation\Data\Output;
use WeatherStation\Data\Arrays\Generator;
use WeatherStation\UI\SVG\Handling as SVG;
use WeatherStation\Utilities\ColorBrewer;
use WeatherStation\System\Output\Guard;

/**
 * This class is the base class for all map handler.
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.7.0
 */

abstract class BaseHandling {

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

    protected $type = 0;
    public $service = '';
    protected $set = false;
    protected $map_id;
    protected $map_name;
    protected $map_type;
    protected $map_information;
    protected $map_params;
    protected $uniq;
    protected $size = 'auto';
    protected $minzoom = 2;
    protected $maxzoom = 22;

    /**
     * Initialize the class and set its properties.
     *
     * @param array $map Optional. The parameters of the map.
     * @param string $size Optional. Forced height.
     * @since 3.7.0
     */
    public function __construct($map=null, $size='auto') {
        $this->set_map($map, $size);
    }

    /**
     * Initialize the class and set its properties.
     *
     * @param array $map The parameters of the map.
     * @param string $size Forced height.
     * @since 3.7.0
     */
    public function set_map($map, $size) {
        if (isset($map)) {
            $this->map_information = $map;
            $this->map_id = $map['id'];
            $this->map_name = $map['name'];
            $this->map_params = unserialize($map['params'], array('allowed_classes' => false));
            if (!is_array($this->map_params)) {
                $this->map_params = array();
            }
            if (!isset($this->map_params['marker']) || !is_array($this->map_params['marker'])) {
                $this->map_params['marker'] = array();
            }
            if (!array_key_exists('page', $this->map_params['marker'])) {
                $this->map_params['marker']['page'] = 'none';
            }
            // Stored values are re-validated before being used to build markup, CSS or JS.
            $this->map_params['marker']['type'] = Guard::enum(isset($this->map_params['marker']['type']) ? $this->map_params['marker']['type'] : null, array('none', 'pin', 'old', 'logo', 'brand', 'weather:current', 'weather:temp', 'weather:colortemp', 'weather:wind'), 'pin');
            $this->map_params['marker']['data'] = Guard::enum(isset($this->map_params['marker']['data']) ? $this->map_params['marker']['data'] : null, array('current', 'calendar', 'station'), 'current');
            $this->map_params['marker']['style'] = Guard::enum(isset($this->map_params['marker']['style']) ? $this->map_params['marker']['style'] : null, array('minimalist', 'standard', 'extended'), 'standard');
            $this->map_params['marker']['contrast'] = Guard::enum(isset($this->map_params['marker']['contrast']) ? $this->map_params['marker']['contrast'] : null, array('light', 'medium', 'dark'), 'medium');
            $this->map_params['marker']['shadow'] = Guard::enum(isset($this->map_params['marker']['shadow']) ? $this->map_params['marker']['shadow'] : null, array('none', 'medium', 'dark'), 'medium');
            $this->map_params['marker']['page'] = Guard::enum(isset($this->map_params['marker']['page']) ? $this->map_params['marker']['page'] : null, array('none', 'link1', 'link2', 'link3'), 'none');
            $this->set = true;
        }
        if (function_exists('wp_unique_id')) {
            $this->uniq = wp_unique_id('lws-map-');
        }
        else {
            $this->uniq = 'map' . substr(md5(random_bytes(12)), 0, 12);
        }
        $this->size = $size;
    }

    /**
     * Initialize the map and set its specific properties.
     *
     * @return array The specific parameters.
     * @since 3.7.0
     */
    abstract protected function specific_params();

    /**
     * Initialize the map and set its properties.
     *
     * @param array $common The common parameters to add.
     * @return integer The new map ID.
     * @since 3.7.0
     */
    public function new_map($common) {
        $params = array();
        $params['common'] = $common;
        if ($params['common']['loc_zoom'] < $this->minzoom) {
            $params['common']['loc_zoom'] = $this->minzoom;
        }
        if ($params['common']['loc_zoom'] > $this->maxzoom) {
            $params['common']['loc_zoom'] = $this->maxzoom;
        }
        $params['stations'] = array();
        $params['marker'] = array();
        $params['marker']['type'] = 'pin';
        $params['marker']['data'] = 'current';
        $params['marker']['style'] = 'standard';
        $params['marker']['contrast'] = 'medium';
        $params['marker']['shadow'] = 'medium';
        $params['marker']['page'] = 'none';
        $params['specific'] = $this->specific_params();
        return $this->add_new_map($this->type, sprintf(/* translators: %s: map service name, like Maptiler */ __('New %s map', 'live-weather-station'), $this->service), $params);
    }

    /**
     * Save the map parameters from the posted form.
     *
     * @since 3.7.0
     */
    public function save_map() {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- the 'lws-map-<id>' nonce and the manage capability are verified by MapHelper::edit_map() before it calls save_map()
        $params = $this->map_params;
        if (array_key_exists('common-name', $_POST)) {
            $this->map_name = sanitize_text_field(wp_unslash($_POST['common-name']));
        }
        if (array_key_exists('common-width', $_POST)) {
            $params['common']['width'] = live_weather_station_sanitize_width_field(sanitize_text_field(wp_unslash($_POST['common-width'])));
        }
        if (array_key_exists('common-height', $_POST)) {
            $params['common']['height'] = live_weather_station_sanitize_height_field(sanitize_text_field(wp_unslash($_POST['common-height'])));
        }
        if (array_key_exists('common-loc_zoom', $_POST)) {
            $i = (int)sanitize_text_field(wp_unslash($_POST['common-loc_zoom']));
            if ($i < $this->minzoom) {
                $i = $this->minzoom;
            }
            if ($i > $this->maxzoom) {
                $i = $this->maxzoom;
            }
            $params['common']['loc_zoom'] = $i;
        }
        if (array_key_exists('common-station-selector', $_POST)) {
            if (in_array(sanitize_text_field(wp_unslash($_POST['common-station-selector'])), array('all', 'select'), true)) {
                $params['common']['all'] = sanitize_text_field(wp_unslash($_POST['common-station-selector'])) == 'all';
            }
        }
        if (array_key_exists('stations-selector', $_POST) && is_array($_POST['stations-selector'])) {
            $tab = array();
            foreach (array_map('sanitize_text_field', wp_unslash($_POST['stations-selector'])) as $sid) {
                if (is_numeric($sid)) {
                    $tab[] = (int)round($sid);
                }
            }
            $params['stations'] = $tab;
        }
        if (array_key_exists('marker-type', $_POST)) {
            if (in_array(sanitize_text_field(wp_unslash($_POST['marker-type'])), array('none', 'pin', 'old', 'logo', 'brand', 'weather:current', 'weather:temp', 'weather:colortemp', 'weather:wind'), true)) {
                $params['marker']['type'] = sanitize_text_field(wp_unslash($_POST['marker-type']));
            }
        }
        if (array_key_exists('marker-data', $_POST)) {
            if (in_array(sanitize_text_field(wp_unslash($_POST['marker-data'])), array('current', 'calendar', 'station'), true)) {
                $params['marker']['data'] = sanitize_text_field(wp_unslash($_POST['marker-data']));
            }
        }
        if (array_key_exists('marker-style', $_POST)) {
            if (in_array(sanitize_text_field(wp_unslash($_POST['marker-style'])), array('minimalist', 'standard', 'extended'), true)) {
                $params['marker']['style'] = sanitize_text_field(wp_unslash($_POST['marker-style']));
            }
        }
        if (array_key_exists('marker-contrast', $_POST)) {
            if (in_array(sanitize_text_field(wp_unslash($_POST['marker-contrast'])), array('light', 'medium', 'dark'), true)) {
                $params['marker']['contrast'] = sanitize_text_field(wp_unslash($_POST['marker-contrast']));
            }
        }
        if (array_key_exists('marker-shadow', $_POST)) {
            if (in_array(sanitize_text_field(wp_unslash($_POST['marker-shadow'])), array('none', 'medium', 'dark'), true)) {
                $params['marker']['shadow'] = sanitize_text_field(wp_unslash($_POST['marker-shadow']));
            }
        }
        if (array_key_exists('marker-page', $_POST)) {
            if (in_array(sanitize_text_field(wp_unslash($_POST['marker-page'])), array('none', 'link1', 'link2', 'link3'), true)) {
                $params['marker']['page'] = sanitize_text_field(wp_unslash($_POST['marker-page']));
            }
        }
        $params['specific'] = $this->get_specific_post_values();
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        $this->update_map($this->map_id, $this->type, $this->map_name, $params);
    }

    /**
     * The script of the OpenStreetMap layer, used when the key of a tile provider is missing.
     *
     * @return string The script defining the "layer" variable, ready to print.
     * @since 4.0.0
     */
    protected function osm_fallback_layer_script() {
        $result = "var layer = new L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {" . PHP_EOL;
        $result .= '  attribution: "Data &copy; <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap contributors</a>",' . PHP_EOL;
        $result .= '  maxZoom: 19' . PHP_EOL;
        $result .= '});' . PHP_EOL;
        return $result;
    }

    /**
     * The notice shown to the administrators only, in the admin screens, when a map uses OpenStreetMap for lack of a key.
     *
     * @param string $provider The name of the tile provider.
     * @return string The notice, ready to print.
     * @since 4.0.0
     */
    protected function key_fallback_notice($provider) {
        if (!is_admin() || !current_user_can(live_weather_station_manage_capability())) {
            return '';
        }
        $link = '<a href="' . esc_url(live_weather_station_get_admin_page_url('lws-settings', null, 'services')) . '">' . esc_html__('Settings > Services', 'live-weather-station') . '</a>';
        $notice = sprintf(
            /* translators: 1: name of a map provider, 2: link to the Services settings */
            esc_html__('This map uses OpenStreetMap because no %1$s API key is set. Enter your key in %2$s to use %1$s.', 'live-weather-station'),
            esc_html($provider),
            $link
        );
        if (function_exists('wp_get_admin_notice')) {
            return wp_get_admin_notice($notice, array('type' => 'warning', 'additional_classes' => array('inline')));
        }
        return '<p class="notice notice-warning inline">' . $notice . '</p>';
    }

    /**
     * Output the specific resources.
     *
     * @return string The output of the specific resources, ready to print.
     * @since 3.7.0
     */
    abstract protected function specific_resources();

    /**
     * The registered Leaflet version a map needs.
     *
     * @return string The handle of the Leaflet script and style.
     * @since 4.0.0
     */
    protected function leaflet_handle() {
        return 'lws-leaflet';
    }

    /**
     * Output the resources.
     *
     * @return string The output of the resources, ready to print.
     * @since 3.7.0
     */
    protected function output_resources() {
        $result = '';
        wp_enqueue_script('jquery');
        wp_enqueue_script($this->leaflet_handle());
        wp_enqueue_style($this->leaflet_handle());
        if ($this->map_params['marker']['type'] != 'none') {
            wp_enqueue_style('lws-weather-icons');
            wp_enqueue_style('lws-weather-icons-wind');
            live_weather_station_font_awesome();
        }
        $result .= $this->specific_resources();
        return $result;
    }

    /**
     * Output the specific styles.
     *
     * @return string The output of the specific styles, ready to print.
     * @since 3.7.0
     */
    abstract protected function specific_styles();

    /**
     * Output the styles.
     *
     * @param integer $id Id of the color.
     * @return string The color of the id.
     * @since 3.7.0
     */
    protected function color($id) {
        switch ($this->map_params['marker']['contrast']) {
            case 'light':
                if ($id === 1) {return '#FFFFFF';}
                if ($id === 2) {return '#ffd200';}
                if ($id === 3) {return '#2d7dd2';}
                if ($id === 4) {return '#FFFFFF';}
                break;
            case 'dark':
                if ($id === 1) {return '#273043';}
                if ($id === 2) {return '#ffd200';}
                if ($id === 3) {return '#ffd200';}
                if ($id === 4) {return '#273043';}
                break;
            default:
                if ($id === 1) {return '#2d7dd2';}
                if ($id === 2) {return '#ffd200';}
                if ($id === 3) {return '#ffffff';}
                if ($id === 4) {return '#FFFFFF';}
        }
    }

    /**
     * Output the styles.
     *
     * @return string The output of the styles, ready to print.
     * @since 3.7.0
     */
    protected function output_styles() {
        $shadow_shadow_layer = '';
        $shadow_marker_layer = '';
        if ($this->map_params['marker']['shadow'] == 'medium') {
            $shadow_shadow_layer = 'filter: drop-shadow(3px 3px 2px rgba(0,0,0,.5));';
        }
        if ($this->map_params['marker']['shadow'] == 'dark') {
            $shadow_shadow_layer = 'filter: drop-shadow(3px 3px 2px rgba(0,0,0,.75));';
        }
        if ($this->map_params['marker']['type'] != 'brand') {
            $shadow_marker_layer = $shadow_shadow_layer;
        }
        $shadow_popup_layer = $shadow_shadow_layer;
        $result = '<style>';
        $result .= $this->specific_styles();
        $result .= '#' . $this->uniq .' .leaflet-shadow-pane {';
        $result .= $shadow_shadow_layer;
        $result .= '}';
        $result .= '#' . $this->uniq .' .leaflet-marker-pane {';
        $result .= $shadow_marker_layer;
        $result .= '}';
        $result .= '#' . $this->uniq .' .leaflet-popup {';
        $result .= $shadow_popup_layer;
        $result .= '}';
        $result .= '#' . $this->uniq .' .leaflet-popup-content-wrapper {';
        $result .= 'opacity: 1;';
        $result .= 'border-radius: 3px;';
        $result .= 'background: ' . $this->color(1) . ';';
        $result .= 'color: ' . $this->color(3) . ';';
        $result .= '}';
        $result .= '#' . $this->uniq .' .leaflet-popup-tip {';
        $result .= 'opacity: 1;';
        $result .= 'background: ' . $this->color(1) . ';';
        $result .= '}';
        $result .= '#' . $this->uniq .' .leaflet-div-icon {';
        $result .= 'background: ' . $this->color(1) . ' !important;';
        $result .= 'border: none !important;';
        $result .= 'border-radius: 50%;';
        $result .= 'text-align: center;';
        $result .= '}';
        $result .= '#' . $this->uniq .' .leaflet-control-container a {';
        $result .= 'text-decoration: none;';
        $result .= '}';
        if (strpos($this->map_params['marker']['type'], 'weather:') === 0) {
            $result .= '#' . $this->uniq .' .leaflet-popup-pane {';
            $result .= 'top: -24px;';
            $result .= '}';
        }
        if ($this->map_params['marker']['style'] === 'minimalist') {
            $result .= '#' . $this->uniq .' .leaflet-popup-content {';
            $result .= 'margin: 6px;';
            $result .= 'text-align: center;';
            $result .= '}';
            $result .= '#' . $this->uniq .' .leaflet-popup-content .title {';
            $result .= 'font-size:10px;';
            $result .= 'padding-bottom:4px;';
            $result .= 'border-bottom: 1px solid ' . $this->color(3) . ';';
            $result .= '}';
            $result .= '#' . $this->uniq .' .leaflet-popup-content .values {';
            $result .= 'font-size:10px;';
            $result .= 'padding-top:4px;';
            $result .= '}';
        }
        if ($this->map_params['marker']['style'] === 'standard' || $this->map_params['marker']['style'] === 'extended') {
            $result .= '#' . $this->uniq .' .leaflet-popup-content {';
            $result .= 'margin: 10px;';
            $result .= 'text-align: center;';
            $result .= '}';
            $result .= '#' . $this->uniq .' .leaflet-popup-content .title {';
            $result .= 'font-size:14px;';
            $result .= 'padding-bottom:14px;';
            $result .= 'padding-top:4px;';
            $result .= 'border-bottom: 1px solid ' . $this->color(3) . ';';
            $result .= 'font-weight:bold;';
            $result .= 'margin-bottom: 6px;';
            $result .= '}';
            $result .= '#' . $this->uniq .' .leaflet-popup-content .subsubtitle {';
            $result .= 'font-size:12px;';
            $result .= 'padding-bottom:12px;';
            $result .= 'padding-top:4px;';
            $result .= 'border-bottom: 1px solid ' . $this->color(3) . ';';
            $result .= 'margin-bottom: 6px;';
            $result .= '}';
            $result .= '#' . $this->uniq .' .leaflet-popup-content .logo {';
            $result .= 'float:left;';
            $result .= 'margin-top:-6px;';
            $result .= 'width:30px;';
            $result .= 'height:30px;';
            $result .= 'background: #FFF !important;';
            $result .= 'border: none !important;';
            $result .= 'border-radius: 50%;';
            $result .= '}';
            $result .= '#' . $this->uniq .' .leaflet-popup-content .text {';
            $result .= '}';
            $result .= '#' . $this->uniq .' .leaflet-popup-content .values {';
            $result .= 'font-size:14px;';
            $result .= 'padding-top:9px;';
            $result .= 'line-height: 1.8em;';
            $result .= '}';
        }
        $result .= '#' . $this->uniq .' .leaflet-popup-content .update {';
        $result .= 'font-size:10px;';
        $result .= 'margin-bottom: -4px;';
        $result .= 'text-align:left;';
        $result .= 'float:left;';
        $result .= 'margin-top: 8px;';
        $result .= 'color: ' . $this->color(3) . ';';
        $result .= '}';
        $result .= '#' . $this->uniq .' .leaflet-popup-content .page {';
        $result .= 'font-size:10px;';
        $result .= 'margin-bottom: -4px;';
        $result .= 'text-align:right;';
        $result .= 'margin-top: 8px;';
        $result .= 'color: ' . $this->color(3) . ';';
        $result .= '}';
        $result .= '#' . $this->uniq .' .leaflet-popup-content .page a,';
        $result .= '#' . $this->uniq .' .leaflet-popup-content .page a:hover,';
        $result .= '#' . $this->uniq .' .leaflet-popup-content .page a:visited {';
        $result .= 'text-decoration: none;';
        $result .= 'color: ' . $this->color(3) . ';';
        $result .= '}';
        $result .= '</style>';
        return $result;
    }

    /**
     * Output the specific container.
     *
     * @return string The output of the specific container, ready to print.
     * @since 3.7.0
     */
    abstract protected function specific_container();

    /**
     * Output the container.
     *
     * @return string The output of the container, ready to print.
     * @since 3.7.0
     */
    protected function output_container() {
        $height = ($this->size === 'auto' ? live_weather_station_sanitize_height_field($this->map_params['common']['height']) : Guard::css_size($this->size, '100px'));
        $width = ($this->size === 'auto' ? live_weather_station_sanitize_width_field($this->map_params['common']['width']) : '100%');
        $result = '<div id="' . esc_attr($this->uniq) . '" class="lws-map" style="width:' . esc_attr($width) . ';height:' . esc_attr($height) . ';">' . PHP_EOL;
        $result .= $this->specific_container() . PHP_EOL;
        $result .= '</div>';
        return $result;
    }

    /**
     * Output the specific script.
     *
     * @return string The output of the specific script, ready to print.
     * @since 3.7.0
     */
    abstract protected function specific_script();

    /**
     * Output the script.
     *
     * @return string The output of the script, ready to print.
     * @since 3.7.0
     */
    protected function output_script() {
        $jsInitId = md5(random_bytes(18));
        $result = live_weather_station_print_begin_script($jsInitId);
        $result .= 'lwsReady(function($) {';
        $result .= $this->specific_script();
        $result .= '});';
        $result .= live_weather_station_print_end_script($jsInitId);
        return $result;
    }

    /**
     * Output markers.
     *
     * @return string The output of the script, ready to print.
     * @since 3.7.0
     */
    protected function output_markers() {
        $result = '';
        $sep = ' • ';
        $st = array();
        $classname = 'lws-popup-' . $this->map_params['marker']['contrast'] . ' ' . 'lws-popup-' . $this->map_params['marker']['style'];

        if ($this->map_params['common']['all']) {
            $stations = $this->get_ordered_stations_list();
        }
        else {
            $stations = $this->get_ordered_stations_list($this->map_params['stations']);
        }
        foreach ($stations as $station) {
            // The visitors do not see the markers of the stations which are not public.
            if (!live_weather_station_visitor_may_see(array('device_id' => isset($station['station_id']) ? $station['station_id'] : ''))) {
                continue;
            }
            $s = array();
            $s['id'] = $station['guid'];
            $s['lat'] = $station['loc_latitude'];
            $s['lon'] = $station['loc_longitude'];
            $s['url'] = '';
            for ($i=1; $i<=3; $i++) {
                if ($this->map_params['marker']['page'] == 'link' . $i) {
                    if (array_key_exists('link_' . $i, $station) && isset($station['link_' . $i])) {
                        $s['url'] = $station['link_' . $i];
                    }
                }
            }
            $s['iconUrl'] = SVG::get_base64_station_icon($station['station_type'], $this->color(3));
            $image = "<img style='width:28px;padding-top: 0px' src='" . set_url_scheme(SVG::get_base64_station_color_logo($station['station_type'])) . "' />";
            if ($this->map_params['marker']['data'] == 'current' || $this->map_params['marker']['data'] == 'station' || $this->map_params['marker']['type'] == 'weather:current' || $this->map_params['marker']['type'] == 'weather:wind') {
                $modules = $this->get_widget_data($station['station_id'], 'outdoor');
                $day = null;
                $weather = null;
                $wind_angle = null;
                $rain = null;
                $wind_force = null;
                $wind_strength = null;
                $temperature = null;
                $temperature_ref = null;
                $humidity = null;
                $pressure = null;
                $params = null;
                $timestamp = 0;
                $alt = $this->output_value($station['loc_altitude'], 'loc_altitude', true);
                $lat = $this->output_coordinate($station['loc_latitude'], 'loc_latitude', 6);
                $lon = $this->output_coordinate($station['loc_longitude'], 'loc_longitude', 6);
                $timezone = $this->output_value($station['loc_timezone'], 'loc_timezone', true);
                if (array_key_exists('modules', $modules)) {
                    foreach ($modules['modules'] as $module) {
                        switch ($module['type']) {
                            case 'NACurrent':
                                if (array_key_exists('is_day', $module['measurements'])) {
                                    $day = ($module['measurements']['is_day']['raw_value'] == 1 ? 'day' : 'night');
                                }
                                if (array_key_exists('weather', $module['measurements'])) {
                                    $weather = $module['measurements']['weather']['raw_value'];
                                    if (array_key_exists('timestamp', $module['measurements']['weather'])) {
                                        if ($module['measurements']['weather']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['weather']['timestamp'];
                                        }
                                    }
                                }
                                if (array_key_exists('windangle', $module['measurements']) && array_key_exists('windstrength', $module['measurements']) && !isset($wind_force)) {
                                    $wind_angle = $this->get_angle_text($module['measurements']['windangle']['raw_value']);
                                    $wind_strength = $this->output_value($module['measurements']['windstrength']['raw_value'], 'windstrength', true);
                                    $wind_force = $this->get_wind_speed($module['measurements']['windstrength']['raw_value'], 3);
                                    if (array_key_exists('timestamp', $module['measurements']['windangle'])) {
                                        if ($module['measurements']['windangle']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['windangle']['timestamp'];
                                        }
                                    }
                                    if (array_key_exists('timestamp', $module['measurements']['windstrength'])) {
                                        if ($module['measurements']['windstrength']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['windstrength']['timestamp'];
                                        }
                                    }
                                }
                                if (array_key_exists('humidity', $module['measurements']) && !isset($humidity)) {
                                    $humidity = $this->output_value($module['measurements']['humidity']['raw_value'], 'humidity', true);
                                    if (array_key_exists('timestamp', $module['measurements']['humidity'])) {
                                        if ($module['measurements']['humidity']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['humidity']['timestamp'];
                                        }
                                    }
                                }
                                if (array_key_exists('temperature', $module['measurements']) && !isset($temperature)) {
                                    $temperature = $this->output_value($module['measurements']['temperature']['raw_value'], 'temperature', true);
                                    $temperature_ref = $module['measurements']['temperature']['raw_value'];
                                    if (array_key_exists('timestamp', $module['measurements']['temperature'])) {
                                        if ($module['measurements']['temperature']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['temperature']['timestamp'];
                                        }
                                    }
                                }
                                if (array_key_exists('pressure_sl', $module['measurements']) && !isset($pressure)){
                                    $pressure = $this->output_value($module['measurements']['pressure_sl']['raw_value'], 'pressure_sl', true);
                                    if (array_key_exists('timestamp', $module['measurements']['pressure_sl'])) {
                                        if ($module['measurements']['pressure_sl']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['pressure_sl']['timestamp'];
                                        }
                                    }
                                }
                                if (array_key_exists('rain', $module['measurements']) && !isset($rain)) {
                                    $rain = $this->output_value($module['measurements']['rain']['raw_value'], 'rain', true, false, 'NACurrent');
                                    if (array_key_exists('timestamp', $module['measurements']['rain'])) {
                                        if ($module['measurements']['rain']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['rain']['timestamp'];
                                        }
                                    }
                                }
                                break;
                            case 'NAModule3': // Rain gauge
                                if (array_key_exists('rain', $module['measurements'])) {
                                    $rain = $this->output_value($module['measurements']['rain']['raw_value'], 'rain', true, false, 'NAModule3');
                                    if (array_key_exists('timestamp', $module['measurements']['rain'])) {
                                        if ($module['measurements']['rain']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['rain']['timestamp'];
                                        }
                                    }
                                }
                                break;
                            case 'NAModule2': // Wind gauge
                                if (array_key_exists('windangle', $module['measurements']) && array_key_exists('windstrength', $module['measurements'])) {
                                    $wind_angle = $this->get_angle_text($module['measurements']['windangle']['raw_value']);
                                    $wind_strength = $this->output_value($module['measurements']['windstrength']['raw_value'], 'windstrength', true);
                                    $wind_force = $this->get_wind_speed($module['measurements']['windstrength']['raw_value'], 3);
                                    if (array_key_exists('timestamp', $module['measurements']['windangle'])) {
                                        if ($module['measurements']['windangle']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['windangle']['timestamp'];
                                        }
                                    }
                                    if (array_key_exists('timestamp', $module['measurements']['windstrength'])) {
                                        if ($module['measurements']['windstrength']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['windstrength']['timestamp'];
                                        }
                                    }
                                }
                                break;
                            case 'NAModule1': // Outdoor module
                                if (array_key_exists('humidity', $module['measurements'])) {
                                    $humidity = $this->output_value($module['measurements']['humidity']['raw_value'], 'humidity', true);
                                    if (array_key_exists('timestamp', $module['measurements']['humidity'])) {
                                        if ($module['measurements']['humidity']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['humidity']['timestamp'];
                                        }
                                    }
                                }
                                if (array_key_exists('temperature', $module['measurements'])) {
                                    $temperature = $this->output_value($module['measurements']['temperature']['raw_value'], 'temperature', true);
                                    $temperature_ref = $module['measurements']['temperature']['raw_value'];
                                    if (array_key_exists('timestamp', $module['measurements']['temperature'])) {
                                        if ($module['measurements']['temperature']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['temperature']['timestamp'];
                                        }
                                    }
                                }
                                break;
                            case 'NAMain':
                                if (array_key_exists('pressure_sl', $module['measurements'])){
                                    $pressure = $this->output_value($module['measurements']['pressure_sl']['raw_value'], 'pressure_sl', true);
                                    if (array_key_exists('timestamp', $module['measurements']['pressure_sl'])) {
                                        if ($module['measurements']['pressure_sl']['timestamp'] > $timestamp) {
                                            $timestamp = $module['measurements']['pressure_sl']['timestamp'];
                                        }
                                    }
                                }
                                break;
                        }
                    }
                }
            }
            if ($this->map_params['marker']['data'] == 'calendar') {
                $modules = $this->get_widget_data($station['station_id'], 'ephemeris');
                $moonrise = null;
                $moonset = null;
                $sunrise = null;
                $sunset = null;
                if (array_key_exists('modules', $modules)) {
                    foreach ($modules['modules'] as $module) {
                        switch ($module['type']) {
                            case 'NAEphemer':
                                if (array_key_exists('sunrise', $module['measurements']) && array_key_exists('sunset', $module['measurements'])) {
                                    $sunrise = $this->output_value($module['measurements']['sunrise']['raw_value'], 'sunrise', true, false, '', $station['loc_timezone']);
                                    $sunset = $this->output_value($module['measurements']['sunset']['raw_value'], 'sunset', true, false, '', $station['loc_timezone']);
                                }
                                if (array_key_exists('moonrise', $module['measurements']) && array_key_exists('moonset', $module['measurements'])) {
                                    $moonrise = $this->output_value($module['measurements']['moonrise']['raw_value'], 'moonrise', true, false, '', $station['loc_timezone']);
                                    $moonset = $this->output_value($module['measurements']['moonset']['raw_value'], 'moonset', true, false, '', $station['loc_timezone']);
                                }
                                break;
                        }
                    }
                }
            }
            if (isset($day) && isset($weather)) {
                $s['weatherDiv'] = '<i class=\'wi wi-owm-' . ($day === 'night' ? 'night' : 'day') .'-' . (int)$weather . '\' style=\'color:' . $this->color(3) . ';font-size:2em;margin-top: 10px;\'></i>';
            }
            else {
                $s['weatherDiv'] = '';
            }
            if (isset($wind_force)) {
                $s['windDiv'] = '<i class=\'wi wi-wind-beaufort-' . (int)$wind_force . '\' style=\'color:' . $this->color(3) . ';font-size:2em;margin-top: 10px;\'></i>';
            }
            else {
                $s['windDiv'] = '';
            }
            if (isset($temperature)) {
                $ref = get_option('live_weather_station_unit_temperature') ;
                $t = (int)round($this->get_temperature($temperature_ref, $ref), 0);
                $temp = $t . str_replace('&nbsp;', '', $this->unit_nbspace.$this->get_temperature_unit($ref));
                $colors = ColorBrewer::getGradient('RdYlBu', 8, 56, true);
                if ($t < -15) {
                    $t = -15;
                }
                if ($t > 40) {
                    $t = 40;
                }
                $color = $colors[$t+15];
                $s['tempDiv'] = '<span style=\'color:' . $this->color(3) . ';font-size:12px;font-weight:900;position:relative;top:14px;\'>' . esc_html($temp) . '</span>';
                $s['tempColDiv'] = '<span style=\'display:block;width:100%;height:100%;border-radius: 50%;background-color:' . $color . ';\'><span style=\'color:' . $this->color(4) . ';font-size:12px;font-weight:900;position:relative;top:14px;\'>' . esc_html($temp) . '</span></span>';
            }
            else {
                $s['tempDiv'] = '';
                $s['tempColDiv'] = '';
            }
            switch ($this->map_params['marker']['style']) {
                case 'minimalist':
                    $content = '<div class="title">' . esc_html($station['station_name']) . '</div>';
                    $minwidth = '';
                    switch ($this->map_params['marker']['data']) {
                        case 'current':
                            $content .= '<div class="values">&nbsp;' . $temperature . $sep . $humidity . '&nbsp;</div>';
                            $content .= '<div class="values">&nbsp;' . $pressure . '&nbsp;</div>';
                            break;
                        case 'calendar':
                            $content .= '<div class="values">' . $sunrise . '&nbsp;<i class="wi fa-fw wi-day-sunny" style="font-size: 10px;"></i>&nbsp;' . $sunset . '</div>';
                            $content .= '<div class="values">' . $moonrise . '&nbsp;<i class="wi fa-fw wi-night-clear" style="font-size: 10px;"></i>&nbsp;' . $moonset . '</div>';
                            break;
                        case 'station':
                            $content .= '<div class="values">&nbsp;' . $lat . '&nbsp;</div>';
                            $content .= '<div class="values">&nbsp;' . $lon . '&nbsp;</div>';
                            $content .= '<div class="values">&nbsp;' . $alt . '&nbsp;</div>';
                            break;
                    }
                    break;
                case 'extended':
                    $minwidth = 'minWidth: 200, ';
                    $content = '<div class="title"><div class="logo">' . $image . '</div><div class="text">' . str_replace(' ', '&nbsp;', esc_html($station['station_name'])) . '</div></div>';
                    switch ($this->map_params['marker']['data']) {
                        case 'current':
                            $content .= '<div class="values"><i class="wi fa-fw wi-thermometer" style="font-size: 16px;"></i>&nbsp;' . $temperature . '&nbsp; &nbsp;<i class="wi fa-fw wi-humidity" style="font-size: 16px;"></i>&nbsp;' . $humidity . '&nbsp;</div>';
                            $content .= '<div class="values"><i class="wi fa-fw wi-barometer" style="font-size: 16px;"></i>&nbsp;' . $pressure . '&nbsp;</div>';
                            $content .= '<div class="values"><i class="wi fa-fw wi-strong-wind" style="font-size: 16px;"></i>&nbsp;' . $wind_angle . $sep . $wind_strength . '&nbsp;</div>';
                            $content .= '<div class="values"><i class="wi fa-fw wi-umbrella" style="font-size: 16px;"></i>&nbsp;' . $rain . '&nbsp;</div>';
                            break;
                        case 'calendar':
                            $content .= '<div class="values"><i class="wi fa-fw wi-sunrise" style="font-size: 16px;"></i>&nbsp;' . $sunrise . '&nbsp;</div>';
                            $content .= '<div class="values"><i class="wi fa-fw wi-sunset" style="font-size: 16px;"></i>&nbsp;' . $sunset . '&nbsp;</div>';
                            $content .= '<div class="values"><i class="wi fa-fw wi-moonrise" style="font-size: 16px;"></i>&nbsp;' . $moonrise . '&nbsp;</div>';
                            $content .= '<div class="values"><i class="wi fa-fw wi-moonset" style="font-size: 16px;"></i>&nbsp;' . $moonset . '&nbsp;</div>';
                            break;
                        case 'station':
                            $content .= '<div class="subsubtitle">' . esc_html($station['station_model']) . '</div>';
                            $content .= '<div class="values">' . $lat . '&nbsp;<i style="font-size: 14px;" class="' . LIVE_WEATHER_STATION_FAS . ' fa-fw ' . (LIVE_WEATHER_STATION_FA5?'fa-map-marker-alt':'fa-map-marker') . '"></i>&nbsp;' . $lon . '</div>';
                            $content .= '<div class="values"><i style="font-size: 14px;" class="' . LIVE_WEATHER_STATION_FAS . ' fa-fw fa-rotate-315 fa-location-arrow"></i>&nbsp;' . $alt . '</div>';
                            $content .= '<div class="values"><i style="font-size: 14px;" class="' . LIVE_WEATHER_STATION_FAR . ' fa-fw ' . (LIVE_WEATHER_STATION_FA5?'fa-clock ':'fa-clock-o') . '"></i>&nbsp;' . esc_html($timezone) . '</div>';
                            break;
                    }

                    break;
                default:
                    $minwidth = 'minWidth: 180, ';
                    $content = '<div class="title"><div class="logo">' . $image . '</div><div class="text">' . str_replace(' ', '&nbsp;', esc_html($station['station_name'])) . '</div></div>';
                    switch ($this->map_params['marker']['data']) {
                        case 'current':
                            $content .= '<div class="values"><i class="wi fa-fw wi-thermometer" style="font-size: 16px;"></i>&nbsp;' . $temperature . '&nbsp;</div>';
                            $content .= '<div class="values"><i class="wi fa-fw wi-humidity" style="font-size: 16px;"></i>&nbsp;' . $humidity . '&nbsp;</div>';
                            $content .= '<div class="values"><i class="wi fa-fw wi-barometer" style="font-size: 16px;"></i>&nbsp;' . $pressure . '&nbsp;</div>';
                            break;
                        case 'calendar':
                            $content .= '<div class="values">' . $sunrise . '&nbsp;<i class="wi fa-fw wi-day-sunny" style="font-size: 16px;"></i>&nbsp;' . $sunset . '</div>';
                            $content .= '<div class="values">' . $moonrise . '&nbsp;<i class="wi fa-fw wi-night-clear" style="font-size: 16px;"></i>&nbsp;' . $moonset . '</div>';
                            break;
                        case 'station':
                            $content .= '<div class="values">' . $lat . '&nbsp;<i style="font-size: 14px;" class="' . LIVE_WEATHER_STATION_FAS . ' fa-fw ' . (LIVE_WEATHER_STATION_FA5?'fa-map-marker-alt':'fa-map-marker') . '"></i>&nbsp;' . $lon . '</div>';
                            $content .= '<div class="values"><i style="font-size: 14px;" class="' . LIVE_WEATHER_STATION_FAS . ' fa-fw fa-rotate-315 fa-location-arrow"></i>&nbsp;' . $alt . '</div>';
                            $content .= '<div class="values"><i style="font-size: 14px;" class="' . LIVE_WEATHER_STATION_FAR . ' fa-fw ' . (LIVE_WEATHER_STATION_FA5?'fa-clock ':'fa-clock-o') . '"></i>&nbsp;' . esc_html($timezone) . '</div>';
                            break;
                    }
                    break;
            }
            $lr = $this->output_iconic_value(0, 'last_refresh');
            if ($station['last_seen'] != '0000-00-00 00:00:00') {
                $date = new \DateTime($station['last_seen']);
            }
            else {
                $date = new \DateTime($station['last_refresh']);
            }
            try {
                $date->setTimezone(new \DateTimeZone((string)$station['loc_timezone']));
            }
            catch (\Exception $ex) {
                // Invalid timezone stored for this station: keep the date as is.
            }
            $lr = $lr . '&nbsp;' . $date->format('H:i');
            $s['url'] = esc_url($s['url'], array('http', 'https'));
            if ($s['url'] != '') {
                $ic = '&nbsp;' . $this->output_iconic_value(0, 'external_link');
                $url = '<a href="' . $s['url'] . '">' . esc_html__('station', 'live-weather-station') . $ic . '</a>';
            }
            else {
                $url = '&nbsp;';
            }
            $content .= '<div class="update">' . $lr . '</div><div class="page">' . $url . '</div>';
            $s['content'] = str_replace('"', '\'', $content);
            $st[] = $s;
        }
        if (count($st) > 0) {
            $result = 'var stations = {';
            foreach ($st as $s) {
                $result .= Guard::js((string)$s['id']) . ':{"lat":' . (float)$s['lat'] . ', "lon":' . (float)$s['lon'] . ', "icn":' . Guard::js($s['iconUrl']) . ', "tmp":' . Guard::js($s['tempDiv']) . ', "tmpcol":' . Guard::js($s['tempColDiv']) . ', "wtr":' . Guard::js($s['weatherDiv']) . ',"wnd":' . Guard::js($s['windDiv']) . ',"cnt":' . Guard::js($s['content']) . '},';
            }
            $result .= "};";
            if ($this->map_params['marker']['type'] == 'pin') {
                $result .= "  var stationIcon = L.icon({iconUrl: " . Guard::js(SVG::get_base64_pin_icon($this->color(1))) .", iconSize: [32, 32], iconAnchor: [16, 32], popupAnchor:  [0, -34]});" . PHP_EOL;
            }
            if ($this->map_params['marker']['type'] == 'logo') {
                $result .= "  var stationIcon = L.icon({iconUrl: " . Guard::js(SVG::get_base64_menu_icon($this->color(1), $this->color(2))) .", iconSize: [32, 32], iconAnchor: [16, 32], popupAnchor:  [0, -34]});" . PHP_EOL;
            }
            $result .= "for (const id in stations) {";
            if ($this->map_params['marker']['type'] == 'brand') {
                $result .= "  var stationIcon = L.icon({iconUrl: stations[id].icn, iconSize: [32, 32], iconAnchor: [16, 52], shadowSize: [56, 56], shadowAnchor: [28, 56], popupAnchor:  [0, -58], shadowUrl: " . Guard::js(SVG::get_base64_marker_icon($this->color(1))) .",});" . PHP_EOL;
            }
            if ($this->map_params['marker']['type'] == 'weather:current') {
                $result .= "  var stationIcon = L.divIcon({html: stations[id].wtr, iconSize: [44, 44]});" . PHP_EOL;
            }
            if ($this->map_params['marker']['type'] == 'weather:temp') {
                $result .= "  var stationIcon = L.divIcon({html: stations[id].tmp, iconSize: [44, 44]});" . PHP_EOL;
            }
            if ($this->map_params['marker']['type'] == 'weather:colortemp') {
                $result .= "  var stationIcon = L.divIcon({html: stations[id].tmpcol, iconSize: [44, 44]});" . PHP_EOL;
            }
            if ($this->map_params['marker']['type'] == 'weather:wind') {
                $result .= "  var stationIcon = L.divIcon({html: stations[id].wnd, iconSize: [44, 44]});" . PHP_EOL;
            }
            $result .= " var marker = L.marker([stations[id].lat, stations[id].lon], {icon: stationIcon}).addTo(map).bindPopup(stations[id].cnt, {" . $minwidth . "keepInView: true, closeButton: false, autoClose: true, className:" . Guard::js($classname) . "});" . PHP_EOL;
            $result .= "}";
        }
        $result .= '';
        return $result;
    }

    /**
     * Verify if quota allows to display the map.
     *
     * @return boolean True if quota allows to output the map, false otherwise.
     * @since 3.7.0
     */
    abstract protected function quota_verify();

    /**
     * Output the map.
     *
     * @return string The output of the map, ready to print.
     * @since 3.7.0
     */
    public function output() {
        if ($this->quota_verify()) {
            return $this->output_resources() . $this->output_styles() . $this->output_container() . $this->output_script();
        }
        else {
            return __('This map can not be displayed due to exceeded quota.', 'live-weather-station');
        }
    }

    /**
     * Get an option select control.
     *
     * @param string $id The control id.
     * @param string $title The control title.
     * @param string $options Optional. The options of the control.
     * @param boolean $label Optional. Display the th of the table.
     * @param boolean $hidden Optional. Hide the select option.
     * @param boolean $displayed Optional. Display the select option.
     * @param boolean $multiple Optional. Display multi select.
     * @return string The control ready to print.
     * @since 3.7.0
     */
    protected function get_option_select($id, $title, $options='', $label=true, $hidden=false, $displayed=true, $multiple=false) {
        $visibility = '';
        if ($multiple) {
            $id = $id . '[]';
        }
        if ($id == '') {
            $visibility = ' class="lws-placeholder" style="visibility:hidden;"';
            $id = 'o' . md5(random_bytes(20));
            $title = '';
        }
        $style = array();
        if ($hidden) {
            $style[] = 'visibility:hidden';
        }
        if (!$displayed) {
            $style[] = 'display:none';
        }
        if (count($style) > 0) {
            $visibility .= ' style="' . implode(';', $style) . '"';
        }
        $result = '';
        $result .= '<tr' . $visibility .'>';
        if ($label) {
            $result .= '<th class="lws-option" width="35%" align="left" scope="row">' . wp_kses_post($title) . '</th>';
            $result .= '<td width="2%"></td>';
        }
        $result .= '<td align="left" class="lws-option-setting">';
        $result .= '<span class="select-option">';
        if ($multiple) {
            $result .= '<select multiple class="option-select" id="' . esc_attr($id) .'" name="' . esc_attr($id) .'">';
        }
        else {
            $result .= '<select class="option-select" id="' . esc_attr($id) .'" name="' . esc_attr($id) .'">';
        }
        if ($options != '') {
            $result .= $options;
        }
        $result .= '</select>';
        $result .= '</span>';
        $result .= '</td>';
        $result .= '</tr>';
        return $result;
    }

    /**
     * Get an option select control.
     *
     * @param string $id The control id.
     * @param string $title The control title.
     * @param string $value The current value.
     * @param boolean $label Optional. Display the th of the table.
     * @param boolean $hidden Optional. Hide the select option.
     * @param boolean $displayed Optional. Display the select option.
     * @return string The control ready to print.
     * @since 3.7.0
     */
    protected function get_input_text($id, $title, $value, $label=true, $hidden=false, $displayed=true) {
        $visibility = '';
        if ($id == '') {
            $visibility = ' class="lws-placeholder" style="visibility:hidden;"';
            $id = 'o' . md5(random_bytes(20));
            $title = '';
        }
        $style = array();
        if ($hidden) {
            $style[] = 'visibility:hidden';
        }
        if (!$displayed) {
            $style[] = 'display:none';
        }
        if (count($style) > 0) {
            $visibility .= ' style="' . implode(';', $style) . '"';
        }
        $result = '';
        $result .= '<tr' . $visibility .'>';
        if ($label) {
            $result .= '<th class="lws-option" width="35%" align="left" scope="row">' . wp_kses_post($title) . '</th>';
            $result .= '<td width="2%"></td>';
        }
        $result .= '<td align="left" class="lws-option-setting">';
        $result .= '<span class="select-option">';
        $result .= '<input id="' . esc_attr($id) . '" name="' . esc_attr($id) . '" type="text" size="60" value="' . esc_attr($value) . '" class="regular-text" />';
        $result .= '</span>';
        $result .= '</td>';
        $result .= '</tr>';
        return $result;
    }

    /**
     * Get an option select control.
     *
     * @param string $id The control id.
     * @param string $title The control title.
     * @param array $items The array of items.
     * @param boolean $label Optional. Display the th of the table.
     * @param mixed $selected Optional. Set the selected item.
     * @param boolean $hidden Optional. Hide the select option.
     * @param boolean $displayed Optional. Display the select option.
     * @return string The control ready to print.
     * @since 3.7.0
     */
    protected function get_key_value_option_select($id, $title, $items, $label=true, $selected=null, $hidden=false, $displayed=true) {
        $result = '';
        $cpt = 0;
        foreach ($items as $item) {
            if (strlen($item[1]) > $cpt && strpos($item[1], '//->') === false) {
                $cpt = strlen($item[1]);
            }
        }
        $b = '';
        for ($i=1; $i<$cpt/2; $i++) {
            $b .= '█';
        }
        foreach ($items as $item) {
            $sel = '';
            if (!is_null($selected)){
                if ($selected === $item[0]) {
                    $sel = ' SELECTED';
                }
            }
            if (strpos($item[1], '//->') === 0) {
                $sel = ' DISABLED';
                $item[1] = str_replace('//->', '', $item[1]);
                $item[1] = $b . ' ' . $item[1];
            }
            $result .= '<option value="' . esc_attr($item[0]) . '"' . $sel . '>' . esc_html($item[1]) . '</option>';
        }
        return $this->get_option_select($id, $title, $result, $label, $hidden, $displayed);
    }

    /**
     * Get an option select control.
     *
     * @param string $id The control id.
     * @param string $title The control title.
     * @param array $items The array of items.
     * @param boolean $label Optional. Display the th of the table.
     * @param array $selected Optional. Set the selected item.
     * @param boolean $hidden Optional. Hide the select option.
     * @param boolean $displayed Optional. Display the select option.
     * @return string The control ready to print.
     * @since 3.7.0
     */
    protected function get_key_value_option_multiselect($id, $title, $items, $label=true, $selected=array(), $hidden=false, $displayed=true) {
        $result = '';
        $cpt = 0;
        foreach ($items as $item) {
            if (strlen($item[1]) > $cpt && strpos($item[1], '//->') === false) {
                $cpt = strlen($item[1]);
            }
        }
        $b = '';
        for ($i=1; $i<$cpt/2; $i++) {
            $b .= '█';
        }
        foreach ($items as $item) {
            $sel = '';
            if (!is_null($selected)){
                if (in_array($item[0], $selected)) {
                    $sel = ' SELECTED';
                }
            }
            if (strpos($item[1], '//->') === 0) {
                $sel = ' DISABLED';
                $item[1] = str_replace('//->', '', $item[1]);
                $item[1] = $b . ' ' . $item[1];
            }
            $result .= '<option value="' . esc_attr($item[0]) . '"' . $sel . '>' . esc_html($item[1]) . '</option>';
        }
        return $this->get_option_select($id, $title, $result, $label, $hidden, $displayed, true);
    }

    /**
     * Verify if the map has feature box.
     *
     * @return boolean True if the map has feature box, false otherwise.
     * @since 3.7.0
     */
    abstract public function has_feature();

    /**
     * Output the feature box.
     *
     * @return string The control ready to print.
     * @since 3.7.0
     */
    abstract public function output_feature();

    /**
     * Verify if the map has control box.
     *
     * @return boolean True if the map has control box, false otherwise.
     * @since 3.7.0
     */
    abstract public function has_control();

    /**
     * Output the control box.
     *
     * @return string The control ready to print.
     * @since 3.7.0
     */
    abstract public function output_control();

    /**
     * Get the post values.
     *
     * @return array The specific parameters.
     * @since 3.7.0
     */
    abstract public function get_specific_post_values();

    /**
     * Output the map detail box.
     *
     * @return string The control ready to print.
     * @since 3.7.0
     */
    public function output_detail() {
        $content = '<table cellspacing="0" style="display:table;" class="lws-settings"><tbody>';
        $content .= $this->get_input_text('common-name', __('Name', 'live-weather-station'), $this->map_name, true);
        $content .= $this->get_input_text('common-width', __('Width', 'live-weather-station'), $this->map_params['common']['width'], true);
        $content .= $this->get_input_text('common-height', __('Height', 'live-weather-station'), $this->map_params['common']['height'], true);
        $content .= $this->get_key_value_option_select('common-loc_zoom', __('Zoom', 'live-weather-station'), $this->get_zoom_js_array($this->minzoom, $this->maxzoom), true, $this->map_params['common']['loc_zoom']);
        $content .= '</tbody></table>';
        return $content;
    }

    /**
     * Output the station box.
     *
     * @return string The control ready to print.
     * @since 3.7.0
     */
    public function output_stations() {
        $content = '<table cellspacing="0" style="display:table;" class="lws-settings"><tbody>';
        $content .= $this->get_key_value_option_select('common-station-selector', __('Sources', 'live-weather-station'), $this->get_station_selector_js_array(), true, $this->map_params['common']['all'] ? 'all' : 'select');
        $content .= $this->get_key_value_option_multiselect('stations-selector', __('Selection', 'live-weather-station'), $this->get_stations_selector_js_array(), true, $this->map_params['stations']);
        $content .= $this->get_key_value_option_select('marker-type', __('Marker', 'live-weather-station'), $this->get_map_marker_js_array(), true, $this->map_params['marker']['type']);
        $content .= $this->get_key_value_option_select('marker-data', __('Data', 'live-weather-station'), $this->get_map_data_js_array(), true, $this->map_params['marker']['data']);
        $content .= $this->get_key_value_option_select('marker-style', __('Style', 'live-weather-station'), $this->get_map_style_js_array(), true, $this->map_params['marker']['style']);
        $content .= $this->get_key_value_option_select('marker-contrast', __('Contrast', 'live-weather-station'), $this->get_map_contrast_js_array(), true, $this->map_params['marker']['contrast']);
        $content .= $this->get_key_value_option_select('marker-shadow', __('Shadows', 'live-weather-station'), $this->get_map_shadow_js_array(), true, $this->map_params['marker']['shadow']);
        $content .= $this->get_key_value_option_select('marker-page', __('Page', 'live-weather-station'), $this->get_map_page_js_array(), true, $this->map_params['marker']['page']);
        $content .= '</tbody></table>';
        return $content;
    }

}