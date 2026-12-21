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
        add_action('load-' . $settings, array($this, 'settings_add_options'));
        add_action('admin_footer-' . $settings, array($this, 'settings_add_footer'));
    }

    /**
     * Add options.
     *
     * @since 3.0.0
     */
    public function settings_add_options() {
        $this->add_metaboxes();
    }

    /**
     * Add footer scripts.
     *
     * @since 3.0.0
     */
    public function settings_add_footer() {
        $result = '';
        $jsInitId = md5(random_bytes(18));
        $result .= live_weather_station_print_begin_script($jsInitId);
        $result .= "    jQuery(document).ready( function($) {";
        $result .= "        $('.if-js-closed').removeClass('if-js-closed').addClass('closed');";
        $result .= "        if(typeof postboxes !== 'undefined')";
        $result .= "            postboxes.add_postbox_toggles('lws-settings');";
        $result .= "    });";
        $result .= live_weather_station_print_end_script($jsInitId);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static JavaScript written in this method plus the script tags of live_weather_station_print_begin_script() and live_weather_station_print_end_script(), which sanitise the init id; no dynamic value
        echo $result;
    }

    /**
     * Get the full content of services tab (in settings page).
     *
     * @since 3.0.0
     **/
    public function get() {
        // No form around the panels: each panel has its own form, and a form inside a form is dropped by the browsers.
        echo '<div id="services-widgets-wrap">';
        wp_nonce_field('closedpostboxes', 'closedpostboxesnonce', false);
        wp_nonce_field('meta-box-order', 'meta-box-order-nonce', false);
        echo '    <div id="dashboard-widgets" class="metabox-holder">';
        echo '        <div id="postbox-container-1" class="postbox-container">';
        do_meta_boxes('lws-settings','normal',null);
        echo '        </div>';
        echo '        <div id="postbox-container-2" class="postbox-container">';
        do_meta_boxes('lws-settings','side',null);
        echo '        </div>';
        echo '        <div id="postbox-container-3" class="postbox-container">';
        do_meta_boxes('lws-settings','column3',null);
        echo '        </div>';
        echo '        <div id="postbox-container-4" class="postbox-container">';
        do_meta_boxes('lws-settings','column4',null);
        echo '        </div>';
        echo '    </div>';
        echo '</div>';
    }

    /**
     * Add all the needed meta boxes.
     *
     * @since 3.0.0
     */
    public function add_metaboxes() {
        // Left column (normal)
        // BloomSky stopped its service in 2022: its box is only shown to disconnect an account which is still stored.
        if (get_option('live_weather_station_bloomsky_connected')) {
            add_meta_box('lws-connect-bloomsky', 'Bloomsky', array($this, 'bloomsky_box'), 'lws-settings', 'normal');
        }
        add_meta_box('lws-connect-netatmo', 'Netatmo', array($this, 'netatmo_box'), 'lws-settings', 'normal');
        add_meta_box('lws-connect-netatmohc', 'Netatmo (Healthy Home Coach)', array($this, 'netatmohc_box'), 'lws-settings', 'normal');

        // Right column (side)
        add_meta_box('lws-connect-ambient', 'Ambient Weather Network', array($this, 'ambient_box'), 'lws-settings', 'side');
        add_meta_box('lws-connect-owm', 'OpenWeatherMap', array($this, 'owm_box'), 'lws-settings', 'side');
        // Third column (column3): maps providers
        add_meta_box('lws-connect-mapbox', 'Mapbox', array($this, 'mapbox_box'), 'lws-settings', 'column3');
        add_meta_box('lws-connect-maptiler', 'MapTiler', array($this, 'maptiler_box'), 'lws-settings', 'column3');
        add_meta_box('lws-connect-stadia', 'Stadia Maps (Stamen)', array($this, 'stadia_box'), 'lws-settings', 'column3');
        add_meta_box('lws-connect-thunderforest', 'Thunderforest', array($this, 'thunderforest_box'), 'lws-settings', 'column3');
        add_meta_box('lws-connect-windy', 'Windy', array($this, 'windy_box'), 'lws-settings', 'column3');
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