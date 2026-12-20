<?php

namespace WeatherStation\UI\Analytics;

use WeatherStation\System\Analytics\Performance;

/**
 * This class builds elements of general tab for analytics page.
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.1.0
 */

class Handling {

    private $screen;

    /**
     * Initialize the class and set its properties.
     *
     * @param string $Live_Weather_Station The name of this plugin.
     * @param string $version The version of this plugin.
     * @param string $analytics The analytics page.
     * @since 3.1.0
     */
    public function __construct($Live_Weather_Station, $version, $analytics) {
        $this->screen = $analytics;
        add_action('load-' . $analytics, array($this, 'analytics_add_options'));
        add_action('admin_footer-' . $analytics, array($this, 'analytics_add_footer'));
    }

    /**
     * Add options.
     *
     * @since 3.1.0
     */
    public function analytics_add_options() {
        $this->add_metaboxes();
    }

    /**
     * Add footer scripts.
     *
     * @since 3.1.0
     */
    public function analytics_add_footer() {
        $result = '';
        $jsInitId = md5(random_bytes(18));
        $result .= live_weather_station_print_begin_script($jsInitId);
        $result .= "    jQuery(document).ready( function($) {";
        $result .= "        $('.if-js-closed').removeClass('if-js-closed').addClass('closed');";
        $result .= "        if(typeof postboxes !== 'undefined')";
        $result .= "            postboxes.add_postbox_toggles('lws-analytics');";
        $result .= "    });";
        $result .= live_weather_station_print_end_script($jsInitId);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $result is built by live_weather_station_print_begin_script()/print_end_script() (literal script wrapper, id reduced to [A-Za-z0-9_] by preg_replace) and literal JavaScript; it is an inline script block that must not go through kses
        echo $result;
    }

    /**
     * Get the full content of general tab (in analytics page).
     *
     * @since 3.1.0
     **/
    public function get() {
        echo '<form name="lws_analytics" method="post">';
        echo '<div id="analytics-widgets-wrap">';
        wp_nonce_field('closedpostboxes', 'closedpostboxesnonce', false);
        wp_nonce_field('meta-box-order', 'meta-box-order-nonce', false);
        echo '    <div id="dashboard-widgets" class="metabox-holder">';
        echo '        <div id="postbox-container-1" class="postbox-container">';
        do_meta_boxes('lws-analytics','normal',null);
        echo '        </div>';
        echo '        <div id="postbox-container-2" class="postbox-container">';
        do_meta_boxes('lws-analytics','side',null);
        echo '        </div>';
        echo '        <div id="postbox-container-3" class="postbox-container">';
        do_meta_boxes('lws-analytics','column3',null);
        echo '        </div>';
        echo '        <div id="postbox-container-4" class="postbox-container">';
        do_meta_boxes('lws-analytics','column4',null);
        echo '        </div>';
        echo '    </div>';
        echo '</div>';
        echo '</form>';
    }

    /**
     * Add all the needed meta boxes.
     *
     * @since 3.1.0
     */
    public function add_metaboxes() {
        // Left column
        if ((bool)get_option('live_weather_station_netatmo_connected') ||
            (bool)get_option('live_weather_station_netatmohc_connected') ||
            get_option('live_weather_station_owm_apikey') != '' ||
            get_option('live_weather_station_wug_apikey') != '') {
            add_meta_box('lws-perf-quota_24', __('Quota usage', 'live-weather-station') . ' - ' . __('24 hours', 'live-weather-station'), array($this, 'render_performance_box'), 'lws-analytics', 'normal', 'default', array('kind' => 'quota', 'period' => 'agr24'));
        }
        if ((bool)get_option('live_weather_station_frontend_cache') ||
            (bool)get_option('live_weather_station_widget_cache') ||
            (bool)get_option('live_weather_station_dgraph_cache') ||
            (bool)get_option('live_weather_station_ygraph_cache') ||
            (bool)get_option('live_weather_station_cgraph_cache') ||
            (bool)get_option('live_weather_station_backend_cache')) {
            add_meta_box('lws-perf-cache24', __('Cache performance', 'live-weather-station') . ' - ' . __('24 hours', 'live-weather-station'), array($this, 'render_performance_box'), 'lws-analytics', 'normal', 'default', array('kind' => 'cache', 'period' => 'agr24'));
        }
        add_meta_box('lws-perf-cron24', __('Tasks', 'live-weather-station') . ' - ' . __('24 hours', 'live-weather-station'), array($this, 'render_performance_box'), 'lws-analytics', 'normal', 'default', array('kind' => 'cron', 'period' => 'agr24'));
        add_meta_box('lws-perf-event24', __('Events', 'live-weather-station') . ' - ' . __('24 hours', 'live-weather-station'), array($this, 'render_performance_box'), 'lws-analytics', 'normal', 'default', array('kind' => 'event', 'period' => 'agr24'));
        // Right column
        if ((bool)get_option('live_weather_station_netatmo_connected') ||
            (bool)get_option('live_weather_station_netatmohc_connected') ||
            get_option('live_weather_station_owm_apikey') != '' ||
            get_option('live_weather_station_wug_apikey') != '') {
            add_meta_box('lws-perf-quota_30', __('Quota usage', 'live-weather-station') . ' - ' . __('30 days', 'live-weather-station'), array($this, 'render_performance_box'), 'lws-analytics', 'side', 'default', array('kind' => 'quota', 'period' => 'agr30'));
        }
        if ((bool)get_option('live_weather_station_frontend_cache') ||
            (bool)get_option('live_weather_station_widget_cache') ||
            (bool)get_option('live_weather_station_dgraph_cache') ||
            (bool)get_option('live_weather_station_ygraph_cache') ||
            (bool)get_option('live_weather_station_cgraph_cache') ||
            (bool)get_option('live_weather_station_backend_cache')) {
            add_meta_box('lws-perf-cache30', __('Cache performance', 'live-weather-station') . ' - ' . __('30 days', 'live-weather-station'), array($this, 'render_performance_box'), 'lws-analytics', 'side', 'default', array('kind' => 'cache', 'period' => 'agr30'));
        }
        add_meta_box('lws-perf-cron30', __('Tasks', 'live-weather-station') . ' - ' . __('30 days', 'live-weather-station'), array($this, 'render_performance_box'), 'lws-analytics', 'side', 'default', array('kind' => 'cron', 'period' => 'agr30'));
        add_meta_box('lws-perf-event30', __('Events', 'live-weather-station') . ' - ' . __('30 days', 'live-weather-station'), array($this, 'render_performance_box'), 'lws-analytics', 'side', 'default', array('kind' => 'event', 'period' => 'agr30'));
    }

    /**
     * Render one of the performance boxes (quota, cache, cron or event).
     *
     * @param mixed $object The object passed by do_meta_boxes() (unused).
     * @param array $box The meta box definition, with the callback arguments in $box['args'].
     * @since 4.0.0
     */
    public function render_performance_box($object, $box) {
        $kind = isset($box['args']['kind']) ? (string)$box['args']['kind'] : '';
        $period = (isset($box['args']['period']) && $box['args']['period'] === 'agr30') ? 'agr30' : 'agr24';
        switch ($kind) {
            case 'quota':
                $val = Performance::get_quota_values()[$period];
                $partial = 'DashboardPerformanceQuota.php';
                break;
            case 'cache':
                $val = Performance::get_cache_values()[$period];
                $partial = 'DashboardPerformanceCache.php';
                break;
            case 'cron':
                $val = Performance::get_cron_values()[$period];
                $partial = 'DashboardPerformanceCron.php';
                break;
            case 'event':
                $val = Performance::get_event_values()[$period];
                $partial = 'DashboardPerformanceEvent.php';
                break;
            default:
                return;
        }
        $show_link = false;
        include(LIVE_WEATHER_STATION_ADMIN_DIR . 'partials/' . $partial);
    }
}
