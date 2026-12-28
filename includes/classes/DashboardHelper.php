<?php

namespace WeatherStation\UI\Dashboard;

use WeatherStation\System\Help\InlineHelp as RSS;
use WeatherStation\System\I18N\Handling as I18N;
use WeatherStation\System\Analytics\Performance;
use WeatherStation\System\Notifications\Notifier;
use WeatherStation\DB\Query;

/**
 * This class builds elements of the dashboard.
 *
 * @since 3.0.0
 */

class Handling {

    use Query;

    private $Live_Weather_Station;
    private $version;
    private $screen;
    private $action;

    /**
     * Initialize the class and set its properties.
     *
     * @param string $Live_Weather_Station The name of this plugin.
     * @param string $version The version of this plugin.
     * @param string $dashboard The dashboard screen.
     * @since 3.0.0
     */
    public function __construct($Live_Weather_Station, $version, $dashboard) {
        $this->Live_Weather_Station = $Live_Weather_Station;
        $this->version = $version;
        $this->screen = $dashboard;
        $this->action = null;
        if (!($this->action = filter_input(INPUT_GET, 'action'))) {
            $this->action = filter_input(INPUT_POST, 'action');
        }
        add_action('load-' . $dashboard, array($this, 'dashboard_add_options'));
        add_action('admin_footer-' . $dashboard, array($this, 'dashboard_add_footer'));
        if (!isset($this->action) || (isset($this->action) && ($this->action != 'configuration' && $this->action != 'changelog'))) {
            add_filter('screen_settings', array($this, 'append_screen_settings'), 10, 2);
        }
    }

    /**
     * @since 3.0.0
     */
    public function dashboard_add_options() {
        $this->add_metaboxes();
    }

    /**
     * Add footer scripts.
     *
     * @since 3.0.0
     */
    public function dashboard_add_footer() {
        $result = '';
        $jsInitId = md5(random_bytes(18));
        $result .= live_weather_station_print_begin_script($jsInitId);
        $result .= "    jQuery(document).ready( function($) {";
        $result .= "        $('.if-js-closed').removeClass('if-js-closed').addClass('closed');";
        $result .= "        if(typeof postboxes !== 'undefined')";
        $result .= "            postboxes.add_postbox_toggles('lws-dashboard');";
        $result .= "    });";
        $result .= live_weather_station_print_end_script($jsInitId);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $result is built by live_weather_station_print_begin_script()/print_end_script() (literal script wrapper, id reduced to [A-Za-z0-9_] by preg_replace) and literal JavaScript; it is an inline script block that must not go through kses
        echo $result;
    }

    /**
     * Append custom panel HTML to the "Screen Options" box of the current page.
     * Callback for the 'screen_settings' filter.
     *
     * @param string $current Current content.
     * @param \WP_Screen $screen Screen object.
     * @return string The HTML code to append to "Screen Options"
     */
    public function append_screen_settings($current, $screen){
        if (!isset($screen->id)) {
            return $current;
        }
        $s = convert_to_screen($this->screen);
        if ($screen->id !== $s->id) {
            return $current;
        }
        $current .= '<div id="lws_dashboard" class="metabox-prefs custom-options-panel requires-autosave"><input type="hidden" name="_wpnonce-lws_dashboard" value="' . wp_create_nonce('save_settings_lws_dashboard') . '" />';
        $current .= $this->get_options();
        $current .= '</div>';
        return $current ;
    }

    /**
     * Get the box options.
     *
     * @return string The HTML code to append.
     * @since 3.0.0
     */
    public function get_options() {
        $result = '<fieldset class="metabox-prefs">';
        $result .= '<legend>' . __('Boxes', 'live-weather-station') . '</legend>';
        $result .= $this->meta_box_prefs('lws-dashboard');
        // The welcome panel state can be changed by GET only with a valid nonce and capability.
        if (isset($_GET['welcome']) && current_user_can(live_weather_station_manage_capability()) && isset($_GET['_wpnonce']) && is_string($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'lws-welcome-toggle')) {
            $welcome_checked = (empty($_GET['welcome']) ? 0 : 1);
            update_user_meta(get_current_user_id(), 'show_lws_welcome_panel', $welcome_checked);
        }
        else {
            if (!metadata_exists('user', get_current_user_id(), 'show_lws_welcome_panel')) {
                update_user_meta(get_current_user_id(), 'show_lws_welcome_panel', true);
            }
            $welcome_checked = get_user_meta(get_current_user_id(), 'show_lws_welcome_panel', true);
            $result .= '<label for="lws_welcome_panel-hide">';
            $result .= '<input class="hide-postbox-tog" type="checkbox" value="welcome_panel" name="lws_welcome_panel-hide" id="lws_welcome_panel-hide"' . checked((bool)$welcome_checked, true, false ) . ' />';
            $result .= __('Welcome', 'live-weather-station') . '</label>';
        }
        $result .= '</fieldset>';
        return $result;
    }

    /**
     * Prints the meta box preferences for dashboard screen meta.
     *
     * @param string|\WP_Screen $screen Screen object or name.
     * @return string The HTML code to append.
     * @since 3.0.0
     */
    public function meta_box_prefs($screen) {
        global $wp_meta_boxes;
        $result = '';
        if (is_string($screen)) {
            $screen = convert_to_screen($screen);
        }
        if (empty($wp_meta_boxes[$screen->id])) {
            return '';
        }
        $hidden = get_hidden_meta_boxes($screen);
        foreach (array_keys($wp_meta_boxes[$screen->id]) as $context) {
            foreach (array('high', 'core', 'default', 'low') as $priority) {
                if (!isset( $wp_meta_boxes[$screen->id][$context][$priority])) {
                    continue;
                }
                foreach ($wp_meta_boxes[$screen->id][$context][$priority] as $box) {
                    if (false == $box || ! $box['title']) {
                        continue;
                    }
                    if ('submitdiv' == $box['id'] || 'linksubmitdiv' == $box['id']) {
                        continue;
                    }
                    $box_id = $box['id'];
                    $result .= '<label for="' . esc_attr($box_id) . '-hide">';
                    $result .= '<input class="hide-postbox-tog" name="' . esc_attr($box_id) . '-hide" type="checkbox" id="' . esc_attr($box_id) . '-hide" value="' . esc_attr($box_id) . '"' . (!in_array($box_id, $hidden) ? ' checked="checked"' : '') . ' />';
                    $result .= wp_kses_post($box['title']) . '</label>';
                }
            }
        }
        return $result;
    }

    /**
     * Ajax handler for updating whether to display the welcome panel.
     *
     * @since 3.0.0
     */
    public static function update_lws_welcome_panel_callback() {
        if (!current_user_can(live_weather_station_manage_capability())) {
            wp_die(-1);
        }
        
        check_ajax_referer('lws-welcome-panel-nonce', 'lwswelcomepanelnonce');
        $visible = (isset($_POST['visible']) && is_scalar($_POST['visible'])) ? sanitize_text_field(wp_unslash((string)$_POST['visible'])) : '';
        update_user_meta(get_current_user_id(), 'show_lws_welcome_panel', empty($visible) ? 0 : 1);
        wp_die(1);
    }

    /**
     * Ajax handler for deleting dashboard notification.
     *
     * @since 3.6.0
     */
    public static function delete_notification_callback() {
        if (!current_user_can(live_weather_station_manage_capability())) {
            wp_die(-1);
        }
        
        check_ajax_referer('lws-delete-notification', 'nonce');
        
        $id = (isset($_POST['id']) && is_scalar($_POST['id'])) ? absint($_POST['id']) : 0;
        if ($id > 0) {
            Notifier::delete($id);
            wp_die(1);
        }
        wp_die(0);
    }

    /**
     * Get the full dashboard.
     *
     * @since 3.0.0
     **/
    public function get() {
        echo '<div class="wrap">';
        echo '<h1>' . esc_html(sprintf(/* translators: %s: plugin name */ __('%s Dashboard', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME)) . '</h1>';
        live_weather_station_admin_header_end();
        settings_errors();
        // No form around the boxes: the News and Subscribe boxes have their own forms, which cannot be nested.
        echo '<div class="lws-dashboard">';
        $this->welcome_panel();
        echo '<div id="dashboard-widgets-wrap">';
        wp_nonce_field('closedpostboxes', 'closedpostboxesnonce', false);
        wp_nonce_field('meta-box-order', 'meta-box-order-nonce', false);
        echo '    <div id="dashboard-widgets" class="metabox-holder">';
        echo '        <div id="postbox-container-1" class="postbox-container">';
        do_meta_boxes('lws-dashboard','normal',null);
        echo '        </div>';
        echo '        <div id="postbox-container-2" class="postbox-container">';
        do_meta_boxes('lws-dashboard','side',null);
        echo '        </div>';
        echo '        <div id="postbox-container-3" class="postbox-container">';
        do_meta_boxes('lws-dashboard','column3',null);
        echo '        </div>';
        echo '        <div id="postbox-container-4" class="postbox-container">';
        do_meta_boxes('lws-dashboard','column4',null);
        echo '        </div>';
        echo '    </div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Add all the needed meta boxes.
     *
     * @since 3.0.0
     */
    public function add_metaboxes() {
        $count = Notifier::count();
        if ($count > 0) {
            $bubble = ' <span class="lws-notification count-' . (int)$count . '"><span class="plugin-count">' . number_format_i18n($count) . '</span></span>';
        }
        else {
            $bubble = '';
        }
        // Left column
        add_meta_box('lws-summary', __('At a Glance', 'live-weather-station'), array($this, 'summary_widget'), 'lws-dashboard', 'normal');
        if ((bool)get_option('live_weather_station_advanced_mode')) {
            add_meta_box('lws-notifications', __('Latest notifications', 'live-weather-station') . $bubble, array($this, 'notifications_widget'), 'lws-dashboard', 'normal');
        }
        if ((bool)get_option('live_weather_station_netatmo_connected') ||
            (bool)get_option('live_weather_station_netatmohc_connected') ||
            get_option('live_weather_station_owm_apikey') != '' ||
            get_option('live_weather_station_wug_apikey') != '') {
            add_meta_box('lws-perf-quota', __('Quota usage', 'live-weather-station') . ' - ' . __('24 hours', 'live-weather-station'), array($this, 'perf_quota_widget'), 'lws-dashboard', 'normal');
        }
        if ((bool)get_option('live_weather_station_frontend_cache') ||
            (bool)get_option('live_weather_station_widget_cache') ||
            (bool)get_option('live_weather_station_backend_cache')) {
            add_meta_box('lws-perf-cache', __('Cache performance', 'live-weather-station') . ' - ' . __('24 hours', 'live-weather-station'), array($this, 'perf_cache_widget'), 'lws-dashboard', 'normal');
        }
        add_meta_box('lws-perf-event24', __('Events', 'live-weather-station') . ' - ' . __('24 hours', 'live-weather-station'), array($this, 'perf_event_widget_24'), 'lws-dashboard', 'normal');
        add_meta_box('lws-version', __('Versions', 'live-weather-station'), array($this, 'version_widget'), 'lws-dashboard', 'normal');
        // Right column
        $intl = new I18N();
        if ($intl->is_translatable()) {
            add_meta_box('lws-translation', __('Translation', 'live-weather-station'), array($this, 'translation_widget'), 'lws-dashboard', 'side', 'high', array('message' => $intl->get_message()));
        }
        add_meta_box('lws-news', sprintf(/* translators: %s: plugin name */ __('%s News', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME), array($this, 'news_widget'), 'lws-dashboard', 'side');
        add_meta_box('lws-signup', __('Subscribe', 'live-weather-station'), array($this, 'signup_widget'), 'lws-dashboard', 'side');
        add_meta_box('lws-about', __('About', 'live-weather-station'), array($this, 'about_widget'), 'lws-dashboard', 'side');
        add_meta_box('lws-licenses', __('Licenses and trademarks', 'live-weather-station'), array($this, 'licenses_widget'), 'lws-dashboard', 'side');
    }

    /**
     * Callback for add_action('wp_dashboard_setup'...).
     *
     * @since 3.0.0
     */
    public static function add_wp_dashboard_widget() {
        if (!current_user_can(live_weather_station_manage_capability())) {
            return;
        }
        wp_add_dashboard_widget('lws_dashboard_widget', LIVE_WEATHER_STATION_FULL_NAME, array(get_called_class(), '_summary_widget'));
    }

    /**
     * Callback for add_action('custom_glance_items'...).
     *
     * @since 3.8.0
     */
    public static function add_wp_glance_items() {
        wp_enqueue_style('lws-admin');
        $stations = self::get_stations_count();
        if ($stations > 0) {
            $s = sprintf( '<a class="lws-station-count" href="admin.php?page=lws-stations">%s</a>', sprintf(/* translators: %s: number of weather stations */ _n('%s Weather station', '%s Weather stations', $stations, 'live-weather-station'), number_format_i18n($stations))) . "\n";
        }
        else {
            $s = sprintf( '<span class="lws-station-count">%s</span>', __('No weather station', 'live-weather-station') ) . "\n";
        }
        echo wp_kses_post('<li class="lws-station-count">' . $s . '</li>');

        $maps = self::get_maps_count();
        if ($maps > 0) {
            $s = sprintf( '<a class="lws-map-count" href="admin.php?page=lws-maps">%s</a>', sprintf(/* translators: %s: number of weather maps */ _n('%s Weather map', '%s Weather maps', $maps, 'live-weather-station'), number_format_i18n($maps))) . "\n";
        }
        else {
            $s = sprintf( '<span class="lws-map-count">%s</span>', __('No weather map', 'live-weather-station') ) . "\n";
        }
        echo wp_kses_post('<li class="lws-map-count">' . $s . '</li>');
    }

    /**
     * Get content of the main dashboard widget and "At a Glance" box.
     *
     * @since 3.0.0
     */
    public static function _summary_widget() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardSummary.php');
    }

    /**
     * Get content of the main dashboard widget and "At a Glance" box.
     *
     * @since 3.0.0
     */
    public function summary_widget() {
        self::_summary_widget();
    }

    /**
     * Get content of the "Notifications" box.
     *
     * @since 3.6.0
     */
    public static function notifications_widget() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardNotifications.php');
    }

    /**
     * Get content of the Quota Usage box.
     *
     * @since 3.2.0
     */
    public function perf_quota_widget() {
        $val = Performance::get_quota_values()['agr24'];
        $show_link = true;
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardPerformanceQuota.php');
    }

    /**
     * Get content of the Cache Performance box.
     *
     * @since 3.1.0
     */
    public function perf_cache_widget() {
        $val = Performance::get_cache_values()['agr24'];
        $show_link = true;
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardPerformanceCache.php');
    }

    /**
     * Get content of the events performance box.
     *
     * @since 3.2.0
     */
    public function perf_event_widget_24() {
        $val = Performance::get_event_values()['agr24'];
        $show_link = true;
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardPerformanceEvent.php');
    }

    /**
     * Get content of the versions box.
     *
     * @since 3.0.0
     */
    public function version_widget() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardVersions.php');
    }

    /**
     * Get content of the news box.
     *
     * @since 3.0.0
     */
    public function news_widget() {
        $can_manage = current_user_can(live_weather_station_manage_capability());
        // The consent is stored for the whole site (an option, not a user meta): it is the server of the site which reads the feed, and the answer is cached for every administrator.
        if ($can_manage && isset($_POST['lws-news-consent'], $_POST['_wpnonce']) && is_string($_POST['lws-news-consent']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string)$_POST['_wpnonce'])), 'lws-news-consent')) {
            if (sanitize_key(wp_unslash($_POST['lws-news-consent'])) === 'allow') {
                update_option('live_weather_station_news_consent', 1, false);
            }
            else {
                delete_option('live_weather_station_news_consent');
                delete_option('live_weather_station_news_last');
            }
        }
        $consent = (bool)get_option('live_weather_station_news_consent', 0);
        // The feed is read by an Ajax call once the page is displayed, so a slow or unreachable site never delays the dashboard.
        $deferred = true;
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardNews.php');
    }

    /**
     * Ajax handler which returns the list of the news.
     *
     * @since 4.0.0
     */
    public static function news_feed_callback() {
        if (!current_user_can(live_weather_station_manage_capability())) {
            wp_die(-1);
        }
        check_ajax_referer('lws-news-feed', 'nonce');
        if (!get_option('live_weather_station_news_consent', 0)) {
            wp_die('');
        }
        $news = self::news_items(RSS::get(-4));
        $consent = true;
        $feed_only = true;
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardNews.php');
        wp_die();
    }

    /**
     * Reads the news feed of the project, or the last news received when the site does not answer.
     *
     * @param string $url The address of the feed.
     * @return array The news ('items': title, link, date and, for the first one, summary; 'stale': true if they come from the last copy).
     * @since 4.0.0
     */
    public static function news_items($url) {
        $lifetime = function ($seconds, $feed_url = '') use ($url) {
            return $feed_url === $url ? DAY_IN_SECONDS : $seconds;
        };
        $timeout = function ($feed, $feed_url = '') use ($url) {
            if ($feed_url === $url) {
                $feed->set_timeout(3);
            }
        };
        add_filter('wp_feed_cache_transient_lifetime', $lifetime, 10, 2);
        add_action('wp_feed_options', $timeout, 10, 2);
        try {
            $rss = $url !== '' ? fetch_feed($url) : null;
        } catch (\Exception $ex) {
            $rss = null;
        }
        remove_filter('wp_feed_cache_transient_lifetime', $lifetime, 10);
        remove_action('wp_feed_options', $timeout, 10);
        $items = array();
        if (isset($rss) && !is_wp_error($rss)) {
            foreach ($rss->get_items(0, $rss->get_item_quantity(4)) as $item) {
                $news = array('title' => (string)$item->get_title(), 'link' => (string)$item->get_permalink(), 'date' => (int)$item->get_date('U'));
                if (count($items) === 0) {
                    $description = (string)$item->get_description(true);
                    $pos = strpos($description, '</p>');
                    if ($pos > 0) {
                        $description = substr($description, 0, $pos);
                    }
                    $news['summary'] = wp_trim_words(wp_strip_all_tags($description), 33);
                }
                $items[] = $news;
            }
        }
        if (count($items) > 0) {
            update_option('live_weather_station_news_last', $items, false);
            return array('items' => $items, 'stale' => false);
        }
        $last = get_option('live_weather_station_news_last', array());
        return array('items' => is_array($last) ? $last : array(), 'stale' => true);
    }

    /**
     * Get content of the news box.
     *
     * @since 3.0.0
     */
    public function signup_widget() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardSignup.php');
    }

    /**
     * Get content of the translation box.
     *
     * @since 3.0.0
     */
    public function translation_widget($n, $args) {
        $message = '';
        if (array_key_exists('message', $args['args'])) {
            $message = $args['args']['message'];
        }
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardTranslation.php');
    }

    /**
     * Get content of the about box.
     *
     * @since 3.0.0
     */
    public function about_widget() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardAbout.php');
    }

    /**
     * Get content of the licenses box.
     *
     * @since 3.0.0
     */
    public function licenses_widget() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardLicenses.php');
    }

    /**
     * Names of the connected services, as shown in the dashboard.
     *
     * @return array The names of the connected services.
     * @since 4.0.0
     */
    public static function get_connected_services() {
        $services = array();
        if (get_option('live_weather_station_ambient_connected')) {
            $services[] = 'Ambient';
        }
        if (get_option('live_weather_station_bloomsky_connected')) {
            $services[] = 'BloomSky';
        }
        if (get_option('live_weather_station_mapbox_apikey') != '') {
            $services[] = 'Mapbox';
        }
        if (get_option('live_weather_station_maptiler_apikey') != '') {
            $services[] = 'MapTiler';
        }
        if ((bool)get_option('live_weather_station_netatmo_connected') || (bool)get_option('live_weather_station_netatmohc_connected')) {
            $services[] = 'Netatmo';
        }
        if (get_option('live_weather_station_owm_apikey') != '') {
            $services[] = 'OpenWeatherMap';
        }
        if (get_option('live_weather_station_stadia_apikey') != '') {
            $services[] = 'Stadia Maps';
        }
        if (get_option('live_weather_station_thunderforest_apikey') != '') {
            $services[] = 'ThunderForest';
        }
        if (get_option('live_weather_station_wug_apikey') != '') {
            $services[] = 'Weather Underground';
        }
        if (get_option('live_weather_station_windy_apikey') != '') {
            $services[] = 'Windy';
        }
        return $services;
    }

    /**
     * Is the weather data shown on the site, by a widget or a shortcode of a published content?
     *
     * @return boolean True if a widget of the plugin is placed or a published content holds one of its shortcodes.
     * @since 4.0.0
     */
    public static function is_data_shown() {
        global $wp_widget_factory, $wpdb;
        if (isset($wp_widget_factory) && is_array($wp_widget_factory->widgets)) {
            foreach ($wp_widget_factory->widgets as $widget) {
                if ($widget instanceof \WeatherStation\UI\Widget\Base && is_active_widget(false, false, $widget->id_base, true)) {
                    return true;
                }
            }
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one light query, only on the dashboard of the plugin while its welcome panel is shown.
        return (bool)$wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_content LIKE %s LIMIT 1", '%' . $wpdb->esc_like('[live-weather-station') . '%'));
    }

    /**
     * Get the welcome panel of the dashboard.
     *
     * @since 3.0.0
     */
    private function welcome_panel() {
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DashboardWelcome.php');
    }
}