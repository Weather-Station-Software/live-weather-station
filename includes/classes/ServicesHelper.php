<?php

namespace WeatherStation\UI\Services;

/**
 * This class builds elements of services tab for settings page.
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.0.0
 */

class Handling {

    private $Live_Weather_Station;
    private $version;
    private $screen;

    /**
     * Initialize the class and set its properties.
     *
     * @param string $Live_Weather_Station The name of this plugin.
     * @param string $version The version of this plugin.
     * @param string $settings The settings page.
     * @since 3.0.0
     */
    public function __construct($Live_Weather_Station, $version, $settings) {
        $this->Live_Weather_Station = $Live_Weather_Station;
        $this->version = $version;
        $this->screen = $settings;
    }

    /**
     * Get the full content of services tab (in settings page).
     *
     * The services are grouped by use, each group in a grid of panels of the same height. Each panel
     * keeps its own form: a form inside another form is dropped by the browsers.
     *
     * @since 3.0.0
     **/
    public function get() {
        $stations = array();
        $stations[] = array('netatmo', 'Netatmo', 'netatmo_box');
        $stations[] = array('netatmohc', 'Netatmo (Healthy Home Coach)', 'netatmohc_box');
        $stations[] = array('ambient', 'Ambient Weather Network', 'ambient_box');
        // BloomSky stopped its service in 2022: its panel is only shown to disconnect an account which is still stored.
        if (get_option('live_weather_station_bloomsky_connected')) {
            $stations[] = array('bloomsky', 'Bloomsky', 'bloomsky_box');
        }
        $sections = array(
            array(__('Weather stations', 'live-weather-station'), __('Accounts of the stations whose data the plugin collects.', 'live-weather-station'), $stations),
            array(__('Weather data', 'live-weather-station'), __('Data of the stations created from a location, and the OpenWeatherMap maps.', 'live-weather-station'), array(
                array('owm', 'OpenWeatherMap', 'owm_box'),
            )),
            array(__('Maps', 'live-weather-station'), __('Map providers: a type of map can be added once its provider is connected.', 'live-weather-station'), array(
                array('mapbox', 'Mapbox', 'mapbox_box'),
                array('maptiler', 'MapTiler', 'maptiler_box'),
                array('stadia', 'Stadia Maps (Stamen)', 'stadia_box'),
                array('thunderforest', 'Thunderforest', 'thunderforest_box'),
                array('windy', 'Windy', 'windy_box'),
            )),
        );
        echo '<div id="services-widgets-wrap" class="lws-services">';
        foreach ($sections as $section) {
            echo '<section class="lws-services-section">';
            echo '<h2>' . esc_html($section[0]) . '</h2>';
            echo '<p class="description">' . esc_html($section[1]) . '</p>';
            echo '<div class="lws-services-grid">';
            foreach ($section[2] as $panel) {
                echo '<div id="lws-connect-' . esc_attr($panel[0]) . '" class="postbox lws-service-card">';
                echo '<div class="postbox-header"><h3>' . esc_html($panel[1]) . '</h3></div>';
                call_user_func(array($this, $panel[2]));
                echo '</div>';
            }
            echo '</div>';
            echo '</section>';
        }
        echo '</div>';
    }

    /**
     * Get content of the Netatmo box.
     *
     * @since 3.0.0
     */
    public function netatmo_box() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ConnectNetatmo.php');
    }

    /**
     * Get content of the BloomSky box.
     *
     * @since 3.6.0
     */
    public function bloomsky_box() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ConnectBloomsky.php');
    }

    /**
     * Get content of the Ambient Weather box.
     *
     * @since 3.6.0
     */
    public function ambient_box() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ConnectAmbient.php');
    }

    /**
     * Get content of the NetatmoHC box.
     *
     * @since 3.1.0
     */
    public function netatmohc_box() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ConnectNetatmoHC.php');
    }

    /**
     * Get content of the OpenWeatherMap box.
     *
     * @since 3.0.0
     */
    public function owm_box() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ConnectOpenWeatherMap.php');
    }

    /**
     * Get content of the Mapbox box.
     *
     * @since 3.7.0
     */
    public function mapbox_box() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ConnectMapbox.php');
    }

    /**
     * Get content of the MapTiler box.
     *
     * @since 3.8.0
     */
    public function maptiler_box() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ConnectMaptiler.php');
    }

    /**
     * Get content of the Stadia Maps box.
     *
     * @since 4.0.0
     */
    public function stadia_box() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ConnectStadia.php');
    }

    /**
     * Get content of the Thunderforest box.
     *
     * @since 3.7.0
     */
    public function thunderforest_box() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ConnectThunderforest.php');
    }

    /**
     * Get content of the Windy box.
     *
     * @since 3.7.0
     */
    public function windy_box() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ConnectWindy.php');
    }
}