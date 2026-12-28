<?php

namespace WeatherStation\System\Plugin;

use WeatherStation\System\Environment\Manager as EnvManager;
use WeatherStation\SDK\Clientraw\Plugin\StationCollector as ClientrawCollector;
use WeatherStation\SDK\Realtime\Plugin\StationCollector as RealtimeCollector;
use WeatherStation\SDK\WeatherFlow\Plugin\StationCollector as WeatherFlowCollector;
use WeatherStation\SDK\ThingSpeak\Plugin\StationCollector as ThingSpeakCollector;
use WeatherStation\SDK\WeatherLink\Plugin\StationCollector as WeatherLinkCollector;
use WeatherStation\SDK\Pioupiou\Plugin\StationCollector as PioupiouCollector;
use WeatherStation\SDK\BloomSky\Plugin\StationCollector as BloomskyCollector;
use WeatherStation\SDK\Ambient\Plugin\StationCollector as AmbientCollector;
use WeatherStation\SDK\Stickertags\Plugin\StationCollector as StickertagsCollector;
use WeatherStation\System\Cache\Cache;
use WeatherStation\System\Environment\Manager;
use WeatherStation\System\Schedules\Handling as Schedule;
use WeatherStation\System\Schedules\Watchdog;
use WeatherStation\UI\Dashboard\Handling as Dashboard;
use WeatherStation\UI\Services\Handling as Services;
use WeatherStation\UI\Analytics\Handling as Analytics;
use WeatherStation\UI\Station\Handling as Station;
use WeatherStation\System\Help\InlineHelp;
use WeatherStation\System\Logs\Logger;
use WeatherStation\System\Options\Handling as Options;
use WeatherStation\Data\Arrays\Generator as Arrays;
use WeatherStation\UI\Forms\Handling as FormsRenderer;
use WeatherStation\UI\SVG\Handling as SVG;
use WeatherStation\UI\ListTable\ColorSchemes;
use WeatherStation\System\I18N\Handling as Intl;
use WeatherStation\System\Subscription\Handling as Subscription;
use WeatherStation\SDK\Netatmo\Plugin\Collector as Netatmo_Collector;
use WeatherStation\SDK\Netatmo\Plugin\Initiator as Netatmo_Initiator;
use WeatherStation\SDK\Netatmo\Plugin\HCCollector as Netatmo_HCCollector;
use WeatherStation\SDK\Netatmo\Plugin\HCInitiator as Netatmo_HCInitiator;
use WeatherStation\SDK\OpenWeatherMap\Plugin\BaseCollector as OWM_Base_Collector;
use WeatherStation\SDK\OpenWeatherMap\Plugin\CurrentCollector as OWM_Current_Collector;
use WeatherStation\SDK\OpenWeatherMap\Plugin\CurrentInitiator as OpenWeatherMap_Current_Initiator;
use WeatherStation\SDK\Clientraw\Plugin\StationInitiator as Clientraw_Station_Initiator;
use WeatherStation\SDK\Realtime\Plugin\StationInitiator as Realtime_Station_Initiator;
use WeatherStation\SDK\Stickertags\Plugin\StationInitiator as Stickertags_Station_Initiator;
use WeatherStation\SDK\WeatherFlow\Plugin\StationInitiator as WeatherFlow_Station_Initiator;
use WeatherStation\SDK\ThingSpeak\Plugin\StationInitiator as ThingSpeak_Station_Initiator;
use WeatherStation\SDK\WeatherLink\Plugin\StationInitiator as WeatherLink_Station_Initiator;
use WeatherStation\SDK\Pioupiou\Plugin\StationInitiator as Pioupiou_Station_Initiator;
use WeatherStation\SDK\BloomSky\Plugin\StationInitiator as Bloomsky_Station_Initiator;
use WeatherStation\SDK\Ambient\Plugin\StationInitiator as Ambient_Station_Initiator;
use WeatherStation\System\Device\Manager as DeviceManager;
use WeatherStation\System\Notifications\Notifier;
use WeatherStation\System\Storage\Manager as FS;
use WeatherStation\UI\Map\Handling as Map;
use WeatherStation\System\Background\ProcessManager;
use WeatherStation\SDK\Generic\Fetcher\FileGetContentsFetcher;



/**
 * The admin-specific functionality of the plugin.
 *
 * @package Admin
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 1.0.0
 */
class Admin {

    use Schedule, Options, Arrays, FormsRenderer {
        FormsRenderer::get_service_name insteadof Arrays;
        FormsRenderer::get_comparable_dimensions insteadof Arrays;
        FormsRenderer::get_module_type insteadof Arrays;
        FormsRenderer::get_fake_module_name insteadof Arrays;
        FormsRenderer::get_measurement_type insteadof Arrays;
        FormsRenderer::get_dimension_name insteadof Arrays;
        FormsRenderer::get_operation_name insteadof Arrays;
        FormsRenderer::get_extension_description insteadof Arrays;
    }

	private $Live_Weather_Station;
	private $version;

	private $reload = false;

    private $settings = array('general', 'services', 'display', 'thresholds', 'history', 'system', 'styles');
    private $services = array('Netatmo', 'NetatmoHC', 'OpenWeatherMap', 'WeatherUnderground', 'Bloomsky', 'Ambient', 'Windy', 'Stamen', 'Stadia', 'Thunderforest', 'Mapbox', 'Maptiler');
    private $service = 'Backend';

    private $_station = null;
    private $_dashboard = null;
    private $_map = null;
    private $_services = null;
    private $_analytics = null;

    /**
     * Initialize the class and set its properties.
     *
     * @param string $Live_Weather_Station The name of this plugin.
     * @param string $version The version of this plugin.
     * @since 1.0.0
     */
    public function __construct($Live_Weather_Station, $version) {
        $this->Live_Weather_Station = $Live_Weather_Station;
        $this->version = $version;
    }

    /**
     * Registers (but don't enqueues) the styles for the backend side of the site.
     *
     * In doing this way, we can enqueue the needed styles only when rendering pages...
     *
     * @since 3.4.0
     */
    public function register_styles() {
        live_weather_station_register_style('lws-admin', LIVE_WEATHER_STATION_ADMIN_URL, 'css/live-weather-station-admin.min.css');
        live_weather_station_register_style('lws-public', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/live-weather-station-public.min.css');
        wp_add_inline_style('lws-public', live_weather_station_lcd_font_face());
        live_weather_station_register_style('lws-font-chart-icons', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/font-chart-icons.min.css');
        live_weather_station_register_style('lws-lcd', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/lws-lcd.min.css');
        wp_add_inline_style('lws-lcd', live_weather_station_lcd_font_face());
        live_weather_station_register_style('lws-table', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/live-weather-station-table.min.css');
        live_weather_station_register_style('lws-font-awesome-4', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/fontawesome-4.min.css');
        live_weather_station_register_style('lws-font-awesome-5', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/fontawesome-5.min.css');
        live_weather_station_register_style('lws-weather-icons', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/weather-icons.min.css');
        live_weather_station_register_style('lws-weather-icons-wind', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/weather-icons-wind.min.css');
        live_weather_station_register_style('lws-nvd3', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/nv.d3.min.css', array(), false);
        live_weather_station_register_style('lws-cal-heatmap', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/cal-heatmap.min.css');
        live_weather_station_register_style('lws-leaflet', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/leaflet.min.css');
        live_weather_station_register_style('lws-leaflet-140', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/leaflet-140.min.css');
    }

    /**
     * Enqueues the stylesheets for the admin area.
     *
     * @since 1.0.0
     */
    public function enqueue_styles($hook_suffix = '') {
        if (!self::needs_assets((string)$hook_suffix)) {
            return;
        }
        wp_enqueue_style('lws-admin');
        wp_enqueue_style('lws-public');
        live_weather_station_font_awesome(true);
        wp_enqueue_style('lws-weather-icons');
        wp_enqueue_style('lws-weather-icons-wind');
    }

    /**
     * Modify the tags when rendering scripts.
     *
     * For now, only "defer" tag is supported.
     *
     * @since 3.5.3
     */
    public function modify_scripts($tag, $handle) {
        $scripts_to_defer = array('lws-fa-brands', 'lws-fa-regular', 'lws-fa-solid');
        foreach($scripts_to_defer as $defer_script) {
            if ($defer_script === $handle) {
                return str_replace(' src', ' defer src', $tag);
            }
        }
        return $tag;
    }

    /**
     * Registers (but don't enqueues) the scripts for the backend side of the site.
     *
     * In doing this way, we can enqueue the needed scripts only when rendering pages...
     *
     * @since 3.4.0
     */
    public function register_scripts() {
        live_weather_station_register_script('lws-admin', LIVE_WEATHER_STATION_ADMIN_URL, 'js/live-weather-station-admin.min.js', array('jquery', 'postbox', 'thickbox'));
        live_weather_station_register_script('lws-lcd', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/lws-lcd.min.js', array('jquery'));
        live_weather_station_register_script('lws-tween', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/tween.min.js');
        live_weather_station_register_script('lws-steelseries', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/steelseries.min.js', array('lws-tween'));
        live_weather_station_register_script('lws-radarchart', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/radarchart.min.js', array('lws-d3'));
        live_weather_station_register_script('lws-bilinechart', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/bilinechart.min.js', array('lws-nvd3'));
        live_weather_station_register_script('lws-scale-radial', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/d3-scale-radial.min.js', array('lws-d4'));
        live_weather_station_register_script('lws-windrose', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/windrose.min.js', array('lws-d4', 'lws-scale-radial'));
        wp_register_script('lws-clipboard', false, array('clipboard', 'jquery'), LIVE_WEATHER_STATION_VERSION, false); // the copy of clipboard.js shipped with WordPress is used (the plugin no longer bundles its own)
        live_weather_station_register_script('lws-raphael', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/raphael.min.js', array('jquery'));
        live_weather_station_register_script('lws-justgage', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/justgage.min.js', array('lws-raphael'));
        live_weather_station_register_script('lws-d3', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/d3.v3.min.js', array('jquery'));
        live_weather_station_register_script('lws-d4', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/d3.v4.min.js', array('jquery'));
        live_weather_station_register_script('lws-nvd3', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/nv.d3.v3.min.js', array('lws-d3'));
        live_weather_station_register_script('lws-cal-heatmap', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/cal-heatmap.min.js', array('lws-d3'));
        live_weather_station_register_script('lws-colorbrewer', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/colorbrewer.min.js');
        live_weather_station_register_script('lws-spin', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/spin.min.js');
        live_weather_station_register_script('lws-fa-loader', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/fontawesome.min.js');
        live_weather_station_register_script('lws-fa-all', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/fontawesome-all.min.js');
        live_weather_station_register_script('lws-fa-brands', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/fa-brands.min.js', array('lws-fa-loader'));
        live_weather_station_register_script('lws-fa-regular', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/fa-regular.min.js', array('lws-fa-loader'));
        live_weather_station_register_script('lws-fa-solid', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/fa-solid.min.js', array('lws-fa-loader'));
        live_weather_station_register_script('lws-leaflet', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/leaflet-194.min.js');
        // Leaflet 1.4 stays for the Windy maps only: the Windy map API accepts no other version.
        live_weather_station_register_script('lws-leaflet-140', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/leaflet-140.min.js');
        live_weather_station_register_script('lws-stamen-boot', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/stamen.min.js');
        wp_register_script('lws-windy-boot', 'https://api.windy.com/assets/map-forecast/libBoot.js'); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion, WordPress.WP.EnqueuedResourceParameters.NotInFooter -- third-party loader hosted by Windy: no plugin version applies (WordPress appends its own default query string), and the registration is kept exactly as before (header, no dependency).
    }

    /**
     * Enqueues the javascripts for the admin area.
     *
     * @since 1.0.0
     */
    public function enqueue_scripts($hook_suffix = '') {
        if (!self::needs_assets((string)$hook_suffix)) {
            return;
        }
        wp_enqueue_script('lws-admin');
        live_weather_station_font_awesome(true);
    }

    /**
     * Initializes settings sections and fields.
     *
     *
     * @since 3.0.0
     */
    public function init_settings() {
        add_settings_section('lws_general_section', null, array($this, 'general_section_callback'), 'lws_general');
        add_settings_section('lws_services_section', null, array($this, 'services_section_callback'), 'lws_services');
        add_settings_section('lws_display_section', null, array($this, 'display_section_callback'), 'lws_display');
        add_settings_section('lws_styles_section', null, array($this, 'styles_section_callback'), 'lws_styles');
        add_settings_section('lws_thresholds_section', null, array($this, 'thresholds_section_callback'), 'lws_thresholds');
        add_settings_section('lws_history_section', null, array($this, 'history_section_callback'), 'lws_history');
        add_settings_section('lws_system_section', null, array($this, 'system_section_callback'), 'lws_system');
        add_settings_section('lws_maintenance_section', null, array($this, 'maintenance_section_callback'), 'lws_maintenance');
        add_settings_section('lws_tasks_section', null, array($this, 'tasks_section_callback'), 'lws_tasks');
        $this->init_system_settings();
        $this->init_display_settings();
        $this->init_thresholds_settings();
        $this->init_history_settings();
    }

    /**
     * Show a notice after update.
     *
     * @since 3.3.0
     */
    public function admin_notice_update_done() {
        $s = sprintf(/* translators: %s: name of the plugin */ esc_html__('%s has been updated.', 'live-weather-station'), esc_html(LIVE_WEATHER_STATION_PLUGIN_NAME)) ;
        $s .= ' '. sprintf(/* translators: %s: version number of the plugin */ esc_html__('Your site now uses version %s.', 'live-weather-station'), esc_html(LIVE_WEATHER_STATION_VERSION)) ;
        $n = wp_nonce_field( 'lws-whatsnew-nonce', 'lwswhatsnewnonce', false, false );
        print('<div id="whatsnew" class="notice notice-info is-dismissible">' . $n . '<p>' . $s . ' ' . InlineHelp::whats_new() . '</p></div>'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $n is the output of wp_nonce_field(), $s is built just above from esc_html__() and esc_html(), InlineHelp::whats_new() returns a link whose URL goes through esc_url().
    }

    /**
     * Notices of the plugin waiting to be printed under the title of a plugin screen.
     *
     * @since 4.0.0
     */
    private static $deferred_notices = '';

    /**
     * Whether the deferred notices were already printed.
     *
     * @since 4.0.0
     */
    private static $deferred_notices_printed = false;

    /**
     * Is the current admin page a screen of the plugin?
     *
     * @since 4.0.0
     */
    public static function is_plugin_screen() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: the page slug only decides where notices are printed, nothing is changed.
        return isset($_GET['page']) && is_string($_GET['page']) && strpos(sanitize_key(wp_unslash($_GET['page'])), 'lws-') === 0;
    }

    /**
     * Does the current admin screen need the stylesheets and scripts of the plugin?
     *
     * They are loaded on the plugin screens, on the dashboard of WordPress (glance items and widget of the plugin)
     * and on the screens where its widgets are set. The other admin pages do not load them.
     *
     * @param string $hook_suffix The hook suffix of the current admin page.
     * @return boolean True if the assets are needed.
     * @since 4.0.0
     */
    public static function needs_assets($hook_suffix) {
        return self::is_plugin_screen() || in_array($hook_suffix, array('index.php', 'widgets.php', 'customize.php', 'site-editor.php'), true);
    }

    /**
     * Collects the notices of the plugin (hooked on admin_notices).
     *
     * WordPress prints admin notices before the content of the page, then moves them under the title once the page
     * is loaded: the whole page jumps. On the plugin screens, the notices are kept and printed directly under the
     * title by print_header_end(). On the other admin pages, they are printed as usual.
     *
     * @since 4.0.0
     */
    public function plugin_notices() {
        ob_start();
        $this->netatmo_result_notice();
        $this->admin_notice_dead_services();
        if ((bool)get_option('live_weather_station_show_update', 1)) {
            $this->admin_notice_update_done();
        }
        $html = (string)ob_get_clean();
        if (self::is_plugin_screen() && !self::$deferred_notices_printed) {
            self::$deferred_notices .= $html;
            return;
        }
        if ($html !== '') {
            // The dismiss button of these notices is handled by the admin script, which other pages do not load.
            wp_enqueue_script('lws-admin');
        }
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- output of the notice methods above, each of them escapes what it prints.
    }

    /**
     * Prints the notices of the plugin under the title of a plugin screen, then the end of its header.
     *
     * The notices get the "inline" class so that WordPress does not move them again.
     *
     * @since 4.0.0
     */
    public static function print_header_end() {
        // The notices of the plugin come before the header end: WordPress puts the other notices
        // (settings_errors() of the screen, other plugins) right after it, so nothing swaps places once loaded.
        if (!self::$deferred_notices_printed) {
            self::$deferred_notices_printed = true;
            echo str_replace('class="notice ', 'class="notice inline ', self::$deferred_notices); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- output of the notice methods collected by plugin_notices(), each of them escapes what it prints.
            self::$deferred_notices = '';
        }
        echo '<hr class="wp-header-end">';
    }

    /**
     * Prints the notices which were kept for a plugin screen that has no header end (hooked on admin_footer).
     *
     * WordPress then moves them under the title, as for any other notice: they are never lost.
     *
     * @since 4.0.0
     */
    public static function print_deferred_notices() {
        if (self::$deferred_notices_printed || self::$deferred_notices === '') {
            return;
        }
        self::$deferred_notices_printed = true;
        echo self::$deferred_notices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- output of the notice methods collected by plugin_notices(), each of them escapes what it prints.
        self::$deferred_notices = '';
    }

    /**
     * Notices about services that changed or stopped: WOW (new platform, one-time dismissible notice), WeatherFlow
     * stations without personal access token and BloomSky stations (only on the plugin screens).
     *
     * @since 4.0.0
     */
    public function admin_notice_dead_services() {
        if (!current_user_can($this->get_manage_options_cap())) {
            return;
        }
        global $wpdb;
        $table_name = $wpdb->prefix . self::live_weather_station_stations_table();
        if (get_option('live_weather_station_wow_be_notice', '') !== 'hidden') {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table: $table_name is the prefix plus the fixed name returned by live_weather_station_stations_table(), no value is interpolated; a live count of stations still synchronized with WOW, needed to know whether the notice must be shown.
            $count = (int)$wpdb->get_var("SELECT COUNT(*) FROM " . $table_name . " WHERE wow_sync=1");
            if ($count > 0) {
                $nonce = wp_create_nonce('lws-wow-be-nonce');
                $s = '<strong>' . esc_html__('WOW Met Office will be discontinued at the end of 2026 and is replaced by WOW-BE.', 'live-weather-station') . '</strong> ';
                $s .= esc_html__('Register your station again on wow.meteo.be, then enter its new station ID and authentication key in the sharing settings of your station. The history of your station cannot be transferred.', 'live-weather-station');
                $s .= ' <a href="' . esc_url('https://wow.meteo.be/en/join/') . '">' . esc_html__('How to migrate', 'live-weather-station') . '</a>';
                print('<div id="lws-wow-be-notice" class="notice notice-warning is-dismissible" data-nonce="' . esc_attr($nonce) . '"><p>' . $s . '</p></div>'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $s is built just above from esc_html__() strings and a link whose URL goes through esc_url(); the nonce goes through esc_attr().
                print('<script>jQuery(function($){$(document).on("click","#lws-wow-be-notice .notice-dismiss",function(){$.post(ajaxurl,{action:"hide_lws_wow_be_notice",lwswowbenonce:$("#lws-wow-be-notice").data("nonce")});});});</script>');
            }
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: the page slug only decides whether notices are displayed on the plugin screens, nothing is changed.
        $plugin_screen = isset($_GET['page']) && strpos(sanitize_key(wp_unslash($_GET['page'])), 'lws-') === 0;
        if (($plugin_screen || (isset($GLOBALS['pagenow']) && $GLOBALS['pagenow'] === 'index.php')) && self::netatmo_uses_shared_keys()) {
            $s = '<strong>' . esc_html__('This site still uses the Netatmo key provided by the plugin.', 'live-weather-station') . '</strong> ';
            $s .= esc_html__('This method will soon be deprecated. It may already have stopped working, or may stop working at any time. Create your own Netatmo application and connect again.', 'live-weather-station');
            $s .= ' <a href="' . esc_url('https://github.com/Weather-Station-Software/live-weather-station#how-do-i-connect-netatmo-to-my-site') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('How to do it', 'live-weather-station') . '</a>';
            $s .= ' &middot; <a href="' . esc_url(live_weather_station_get_admin_page_url('lws-settings', null, 'services')) . '">' . esc_html__('Netatmo settings', 'live-weather-station') . '</a>';
            print('<div class="notice notice-error"><p>' . $s . '</p></div>'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $s is built just above from esc_html__() strings and links whose URLs go through esc_url().
        }
        if ($plugin_screen) {
            $no_token = false;
            foreach ($this->get_all_stations_by_type(LIVE_WEATHER_STATION_WFLW_SID) as $station) {
                $parts = WeatherFlowCollector::split_wflw_service_id($station['service_id']);
                if ($parts[1] === '') {
                    $no_token = true;
                    break;
                }
            }
            if ($no_token) {
                print('<div class="notice notice-error"><p><strong>' . esc_html__('Some WeatherFlow stations are no longer updated.', 'live-weather-station') . '</strong> ' . esc_html__('Since 27 March 2025, WeatherFlow only lets you read the stations of your own account. Edit these stations and enter the personal access token of their owner.', 'live-weather-station') . '</p></div>');
            }
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table: $table_name is the prefix plus the fixed name returned by live_weather_station_stations_table(); the only value (the BloomSky station type constant) goes through prepare(); a live count of stations, needed to know whether the notice must be shown.
            if ((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM " . $table_name . " WHERE station_type=%d", (int)LIVE_WEATHER_STATION_BSKY_SID)) > 0) {
                print('<div class="notice notice-warning"><p><strong>' . esc_html__('Service no longer available', 'live-weather-station') . '</strong> &mdash; ' . esc_html__('BloomSky stopped its service in 2022: its stations are no longer updated, but their stored data are kept.', 'live-weather-station') . '</p></div>');
            }
        }
    }

    /**
     * Whether a Netatmo connection (station or Healthy Home Coach) still relies on the keys built in the plugin.
     *
     * @return boolean True if a stored Netatmo token was issued for the built-in application.
     * @since 4.0.0
     */
    private static function netatmo_uses_shared_keys() {
        foreach (array('netatmo', 'netatmohc') as $prefix) {
            if ((string)get_option('live_weather_station_' . $prefix . '_refresh_token', '') === '') {
                continue;
            }
            $own = (bool)get_option('live_weather_station_' . $prefix . '_own_keys')
                && (string)get_option('live_weather_station_' . $prefix . '_client_id') !== ''
                && (string)get_option('live_weather_station_' . $prefix . '_client_secret') !== '';
            if (!$own) {
                return true;
            }
        }
        return false;
    }

    /**
     * Ajax handler for dismissing the WOW-BE notice.
     *
     * @since 4.0.0
     */
    public static function hide_lws_wow_be_notice_callback() {
        if (!current_user_can(live_weather_station_manage_capability())) {
            wp_die(-1);
        }
        check_ajax_referer('lws-wow-be-nonce', 'lwswowbenonce');
        update_option('live_weather_station_wow_be_notice', 'hidden');
        wp_die(1);
    }

    /**
     * Ajax handler for updating whether to display the what's new notice.
     *
     * @since 3.3.0
     */
    public static function hide_lws_whatsnew_callback() {
        // Check user capabilities
        if (!current_user_can(live_weather_station_manage_capability())) {
            wp_die(-1);
        }
        
        check_ajax_referer('lws-whatsnew-nonce', 'lwswhatsnewnonce');
        update_option('live_weather_station_show_update', 0);
        wp_die(1);
    }

    /**
     * Force resync data if it is needed (i.e. by a migration).
     *
     * @since 3.0.0
     */
    public function force_resync_if_needed() {
        // admin_init also fires for anonymous requests to admin-ajax.php and admin-post.php.
        if (!current_user_can($this->get_manage_options_cap())) {
            return;
        }
        if (get_option('live_weather_station_force_resync') == 'yes') {
            update_option('live_weather_station_force_resync', 'no');
            $this->sync_data(true);
        }
    }

    public function general_section_callback() {
    }

    public function services_section_callback() {
        $h = InlineHelp::get(2, /* translators: %s: link to the help page (an HTML anchor) */ __('You can find help on these settings on %s.', 'live-weather-station'), __('this page', 'live-weather-station'));
        echo '<p>' . sprintf(/* translators: %s: name of the plugin */ esc_html__('In order to work properly, %s has to be connected to some services. You can manage here these connections.', 'live-weather-station'), esc_html(LIVE_WEATHER_STATION_PLUGIN_NAME)) . ' ' . $h . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $h comes from InlineHelp::get(), which builds a link to a fixed plugin documentation URL (static table) plus a language marker; the translated text is escaped with esc_html__() and the plugin name with esc_html().
    }

    public function display_section_callback() {
        $h = InlineHelp::get(3, /* translators: %s: link to the help page (an HTML anchor) */ __('You can find help on these settings on %s.', 'live-weather-station'), __('this page', 'live-weather-station'));
        echo '<p>' . esc_html__('You can set here all the units and display options for controls and widgets.', 'live-weather-station') . ' ' . $h . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $h comes from InlineHelp::get(), which builds a link to a fixed plugin documentation URL (static table) plus a language marker; the translated text is escaped with esc_html__() and the plugin name with esc_html().
    }

    public function styles_section_callback() {
        $h = InlineHelp::get(20, /* translators: %s: link to the help page (an HTML anchor) */ __('You can find help on these settings on %s.', 'live-weather-station'), __('this page', 'live-weather-station'));
        echo '<p>' . esc_html__('You can set here all the misc styles options for controls and widgets.', 'live-weather-station') . ' ' . $h . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $h comes from InlineHelp::get(), which builds a link to a fixed plugin documentation URL (static table) plus a language marker; the translated text is escaped with esc_html__() and the plugin name with esc_html().
    }

    public function thresholds_section_callback() {
        $h = InlineHelp::get(4, /* translators: %s: link to the help page (an HTML anchor) */ __('You can find help on these settings on %s.', 'live-weather-station'), __('this page', 'live-weather-station'));
        echo '<p>' . esc_html__('You can set here all the thresholds which define limits and alarms in some controls (LCD panel, gauges, meters, etc.).', 'live-weather-station') . ' ' . $h . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $h comes from InlineHelp::get(), which builds a link to a fixed plugin documentation URL (static table) plus a language marker; the translated text is escaped with esc_html__() and the plugin name with esc_html().
    }

    public function history_section_callback() {
        $h = InlineHelp::get(1, /* translators: %s: link to the help page (an HTML anchor) */ __('You can find help on these settings on %s.', 'live-weather-station'), __('this page', 'live-weather-station'));
        echo '<p>' . sprintf(/* translators: %s: name of the plugin */ esc_html__('Here, you can set and review the settings used by %s to store and manage historical data.', 'live-weather-station'), esc_html(LIVE_WEATHER_STATION_PLUGIN_NAME)) . ' ' . $h . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $h comes from InlineHelp::get(), which builds a link to a fixed plugin documentation URL (static table) plus a language marker; the translated text is escaped with esc_html__() and the plugin name with esc_html().
    }

    public function system_section_callback() {
        $h = InlineHelp::get(5, /* translators: %s: link to the help page (an HTML anchor) */ __('You can find help on these settings on %s.', 'live-weather-station'), __('this page', 'live-weather-station'));
        echo '<p>' . sprintf(/* translators: %s: name of the plugin */ esc_html__('You can set here all the parameters related to the operation of the %s subsystems.', 'live-weather-station'), esc_html(LIVE_WEATHER_STATION_PLUGIN_NAME)) . ' ' . $h . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $h comes from InlineHelp::get(), which builds a link to a fixed plugin documentation URL (static table) plus a language marker; the translated text is escaped with esc_html__() and the plugin name with esc_html().
    }

    public function maintenance_section_callback() {
        $h = InlineHelp::get(15, /* translators: %s: link to the help page (an HTML anchor) */ __('You can find help on these maintenance operations on %s.', 'live-weather-station'), __('this page', 'live-weather-station'));
        echo '<p>' . esc_html__('Here, you can make some maintenance operations that are not directly accessible elsewhere.', 'live-weather-station') . ' ' . $h . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $h comes from InlineHelp::get(), which builds a link to a fixed plugin documentation URL (static table) plus a language marker; the translated text is escaped with esc_html__() and the plugin name with esc_html().
    }

    public function tasks_section_callback() {
        echo '<p>' . esc_html__('Here, you can view all scheduled tasks, force their execution or reschedule them.', 'live-weather-station') . '</p>';
    }

    /**
     * Initializes system fields.
     *
     * @since 3.0.0
     */
    public function init_system_settings() {
        add_settings_field('lws_system_cache_manage', __('Cache mechanism', 'live-weather-station'),
            array($this, 'lws_system_cache_manage_callback'), 'lws_system', 'lws_system_section',
            array());
        register_setting('lws_system', 'lws_system_cache_manage', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_resources', __('Resources', 'live-weather-station'),
            array($this, 'lws_system_resources_callback'), 'lws_system', 'lws_system_section',
            array());
        register_setting('lws_system', 'lws_system_resources', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_quota', __('API quota policy', 'live-weather-station'),
            array($this, 'lws_system_quota_callback'), 'lws_system', 'lws_system_section',
            array(__('Operation performed when the API usage exceeds quotas allowed by the services.', 'live-weather-station'), 'label_for' => 'lws_system_quota'));
        register_setting('lws_system', 'lws_system_quota', array('sanitize_callback' => 'sanitize_text_field'));

        add_settings_field('lws_system_rate_limit', __('Public requests limit', 'live-weather-station'),
            array($this, 'lws_system_rate_limit_callback'), 'lws_system', 'lws_system_section',
            array(__('Maximum number of requests per minute and per visitor on the live controls and charts of your pages (the default is 120), and on the /get-weather/ feeds (the default is 60). 0 means no limit. A limit per visitor does not protect against an attack coming from many addresses: use the firewall or the CDN of your host for that. Behind a proxy or a CDN all the visitors share the same address: raise the limits or set them to 0.', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_rate_limit', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_cache_budget', __('Cache entries limit', 'live-weather-station'),
            array($this, 'lws_system_cache_budget_callback'), 'lws_system', 'lws_system_section',
            array(__('Maximum number of new entries written per hour in the caches of your pages, to keep the database small when a bot requests endless variations (the defaults are 6000 for the widgets, controls and charts, and 300 for the textual climate shortcode). Beyond it, the data is computed again instead of being cached. 0 removes the limit.', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_cache_budget', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_late_collection', __('Late data warning', 'live-weather-station'),
            array($this, 'lws_system_late_collection_callback'), 'lws_system', 'lws_system_section',
            array(__('The Site Health screen of WordPress warns when a station has not been refreshed for more than this number of minutes (the default is 60). 0 turns the warning off.', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_late_collection', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_log_level', __('Logging policy', 'live-weather-station'),
            array($this, 'lws_system_log_level_callback'), 'lws_system', 'lws_system_section',
            array(__('Minimum level of severity that will be recorded in the events log.', 'live-weather-station'), 'label_for' => 'lws_system_log_level'));
        register_setting('lws_system', 'lws_system_log_level', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_log_mask', '',
            array($this, 'lws_system_log_mask_callback'), 'lws_system', 'lws_system_section',
            array(__('When the "debug" level is recorded, the answers of the services are written in the events log. Hiding the position, the altitude, the address and the identifiers of the stations in these entries lets you share a log (for example in a support request) without publishing them. Uncheck it if you need the raw values to diagnose a problem.', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_log_mask', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_log_retention', '',
            array($this, 'lws_system_log_retention_callback'), 'lws_system', 'lws_system_section',
            array(__('Maximum number and maximum age of events stored in the events log.', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_log_retention', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_notif_retention', '',
            array($this, 'lws_system_notif_retention_callback'), 'lws_system', 'lws_system_section',
            array(__('Maximum age of notifications before deletion.', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_notif_retention', array('sanitize_callback' => 'sanitize_text_field'));


        add_settings_field('lws_system_upload_allowed', __('Files', 'live-weather-station'),
            array($this, 'lws_system_upload_allowed_callback'), 'lws_system', 'lws_system_section',
            array(__('Check this to allow adding files, right in the file manager. As a best-practice, it is recommended to activate it before adding a file, and to disable it just after.', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_upload_allowed', array('sanitize_callback' => 'sanitize_text_field'));

        add_settings_field('lws_system_file_retention', '',
            array($this, 'lws_system_file_retention_callback'), 'lws_system', 'lws_system_section',
            array(__('Maximum age of files kept in the file manager.', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_file_retention', array('sanitize_callback' => 'sanitize_text_field'));



        add_settings_field('lws_system_cron_speed', __('Task scheduler activity', 'live-weather-station'),
            array($this, 'lws_system_cron_speed_callback'), 'lws_system', 'lws_system_section',
            array(sprintf(/* translators: %s: name of the fastest scheduler option */ __('Speed of the task scheduler. Selecting "%s" requires you to have configured an efficient cron.', 'live-weather-station') . InlineHelp::article(0), $this->get_cron_speed_array()[1][1]), 'label_for' => 'lws_system_cron_speed'));
        register_setting('lws_system', 'lws_system_cron_speed', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_auto_manage', __('Automatic management', 'live-weather-station'),
            array($this, 'lws_system_auto_manage_callback'), 'lws_system', 'lws_system_section',
            array());
        register_setting('lws_system', 'lws_system_auto_manage', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_overload_hc', __('Health index', 'live-weather-station'),
            array($this, 'lws_system_overload_hc_callback'), 'lws_system', 'lws_system_section',
            array(sprintf(/* translators: %s: name of the plugin */ __('If you check this, %s will override the Healthy Home Coach health index with its own computed value.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME)));
        register_setting('lws_system', 'lws_system_overload_hc', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_time_shift_threshold', __('Servers time shift', 'live-weather-station'),
            array($this, 'lws_system_time_shift_threshold_callback'), 'lws_system', 'lws_system_section',
            array(__('Maximum allowed servers time shift before warning (useful for Netatmo accuracy).', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_time_shift_threshold', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_media', __('Medias retention', 'live-weather-station'),
            array($this, 'lws_system_media_callback'), 'lws_system', 'lws_system_section',
            array());
        register_setting('lws_system', 'lws_system_media', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_show_technical', __('Stations views', 'live-weather-station'),
            array($this, 'lws_system_show_technical_callback'), 'lws_system', 'lws_system_section',
            array(__('If you check this, stations views will display detailed technical information for each module.', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_show_technical', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_fa_mode', __('Font Awesome', 'live-weather-station'),
            array($this, 'lws_system_fa_mode_callback'), 'lws_system', 'lws_system_section',
            array(__('How Font Awesome (used by Weather Station) is enqueued, and which version.', 'live-weather-station'), 'label_for' => 'lws_system_fa_mode'));
        register_setting('lws_system', 'lws_system_fa_mode', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_compatibility', __('Compatibility modes', 'live-weather-station'),
            array($this, 'lws_system_compatibility_callback'), 'lws_system', 'lws_system_section',
            array());
        register_setting('lws_system', 'lws_system_compatibility', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_redirect_links', __('Links', 'live-weather-station'),
            array($this, 'lws_system_redirect_links_callback'), 'lws_system', 'lws_system_section',
            array());
        register_setting('lws_system', 'lws_system_redirect_links', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_timeout_manage', __('HTTP timeout', 'live-weather-station'),
            array($this, 'lws_system_timeout_manage_callback'), 'lws_system', 'lws_system_section',
            array(__('Maximum time to wait for a server response.', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_timeout_manage', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_special', __('Special', 'live-weather-station'),
            array($this, 'lws_system_special_callback'), 'lws_system', 'lws_system_section',
            array());
        register_setting('lws_system', 'lws_system_special', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_analytics_cutoff', __('Performance data cutoff', 'live-weather-station'),
            array($this, 'lws_system_analytics_cutoff_callback'), 'lws_system', 'lws_system_section',
            array(__('Maximum age of performance data displayed in statistical reports.', 'live-weather-station')));
        register_setting('lws_system', 'lws_system_analytics_cutoff', array('sanitize_callback' => 'sanitize_text_field'));
    }

    /**
     * Initializes display fields.
     *
     * @since 3.0.0
     */
    public function init_display_settings() {
        add_settings_field('lws_display_temperature_unit', __('Temperature unit', 'live-weather-station'),
            array($this, 'lws_display_temperature_unit_callback'), 'lws_display', 'lws_display_section',
            array(__('Unit of measurement in which temperatures are expressed.', 'live-weather-station'), 'label_for' => 'lws_display_temperature_unit'));
        register_setting('lws_display', 'lws_display_temperature_unit', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_pressure_unit', __('Pressure unit', 'live-weather-station'),
            array($this, 'lws_display_pressure_unit_callback'), 'lws_display', 'lws_display_section',
            array(__('Unit of measurement in which pressures are expressed.', 'live-weather-station'), 'label_for' => 'lws_display_pressure_unit'));
        register_setting('lws_display', 'lws_display_pressure_unit', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_wind_strength_unit', __('Wind speed unit', 'live-weather-station'),
            array($this, 'lws_display_wind_strength_unit_callback'), 'lws_display', 'lws_display_section',
            array(__('Unit of measurement in which wind speeds are expressed.', 'live-weather-station'), 'label_for' => 'lws_display_wind_strength_unit'));
        register_setting('lws_display', 'lws_display_wind_strength_unit', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_gas_unit', __('Gases', 'live-weather-station'),
            array($this, 'lws_display_gas_unit_callback'), 'lws_display', 'lws_display_section',
            array(__('Way to express the concentrations of gases.', 'live-weather-station'), 'label_for' => 'lws_display_gas_unit'));
        register_setting('lws_display', 'lws_display_gas_unit', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_distance_unit', __('Distances', 'live-weather-station'),
            array($this, 'lws_display_distance_unit_callback'), 'lws_display', 'lws_display_section',
            array(__('Units system in which distances are expressed.', 'live-weather-station')));
        register_setting('lws_display', 'lws_display_distance_unit', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_altitude_unit', __('Altitudes', 'live-weather-station'),
            array($this, 'lws_display_altitude_unit_callback'), 'lws_display', 'lws_display_section',
            array(__('Units system in which altitudes are expressed.', 'live-weather-station')));
        register_setting('lws_display', 'lws_display_altitude_unit', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_rain_snow_unit', __('Rain & snow', 'live-weather-station'),
            array($this, 'lws_display_rain_snow_unit_callback'), 'lws_display', 'lws_display_section',
            array(__('Units system in which rain and snow quantities are expressed.', 'live-weather-station')));
        register_setting('lws_display', 'lws_display_rain_snow_unit', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_density_other', __('Psychrometry', 'live-weather-station'),
            array($this, 'lws_display_density_other_callback'), 'lws_display', 'lws_display_section',
            array(__('Units system in which density, energy, etc. are expressed.', 'live-weather-station')));
        register_setting('lws_display', 'lws_display_density_other', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_viewing_options', __('Computed values', 'live-weather-station'),
            array($this, 'lws_display_viewing_options_callback'), 'lws_display', 'lws_display_section',
            array(__('Check this if you want the controls and widgets display the computed values in addition to the measured data.', 'live-weather-station')));
        register_setting('lws_display', 'lws_display_viewing_options', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_minmax', __('Gauges boundaries', 'live-weather-station'),
            array($this, 'lws_display_minmax_callback'), 'lws_display', 'lws_display_section',
            array(sprintf(/* translators: %s: name of the plugin */ __('By default, min/max boundaries in controls are fixed. If you check this, %s will try to adapt it to the amplitude of the measures.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME)));
        register_setting('lws_display', 'lws_display_minmax', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_obsolescence', __('Data obsolescence', 'live-weather-station'),
            array($this, 'lws_display_obsolescence_callback'), 'lws_display', 'lws_display_section',
            array(__('Duration beyond which a data is considered stale (and will therefore neither be shown nor used in computations).', 'live-weather-station'), 'label_for' => 'lws_display_obsolescence'));
        register_setting('lws_display', 'lws_display_obsolescence', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_windsemantics', __('Wind icon', 'live-weather-station'),
            array($this, 'lws_display_windsemantics_callback'), 'lws_display', 'lws_display_section',
            array(__('Semantics of the icon representing the wind direction in widgets.', 'live-weather-station')));
        register_setting('lws_display', 'lws_display_windsemantics', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_moonicons', __('Moon icon set', 'live-weather-station'),
            array($this, 'lws_display_moonicons_callback'), 'lws_display', 'lws_display_section',
            array(__('Type of icons to illustrate moon age and phase in widgets.', 'live-weather-station')));
        register_setting('lws_display', 'lws_display_moonicons', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_display_lcd_font', __('LCD font', 'live-weather-station'),
            array($this, 'lws_display_lcd_font_callback'), 'lws_display', 'lws_display_section',
            array(__('Digits of the LCD panels and of the LCD displays inside gauges.', 'live-weather-station')));
        register_setting('lws_display', 'lws_display_lcd_font', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_system_frontend_style', __('Interface style', 'live-weather-station'),
            array($this, 'lws_system_frontend_style_callback'), 'lws_display', 'lws_display_section',
            array());
        register_setting('lws_display', 'lws_system_frontend_style', array('sanitize_callback' => 'sanitize_text_field'));
    }

    /**
     * Initializes thresholds fields.
     *
     * @since 3.0.0
     */
    private function uasort_reorder_by_threshold_name($a,$b){
        return strcmp(strtolower($this->get_measurement_type($a, false, ($a === 'rain' ? 'namodule3' : 'NAMain'))), strtolower($this->get_measurement_type($b, false, ($b === 'rain' ? 'namodule3' : 'NAMain'))));
    }
    public function init_thresholds_settings() {
        $thresholds = self::get_thresholds();
        uasort($thresholds, array($this, 'uasort_reorder_by_threshold_name'));
        foreach ($thresholds as $threshold) {
            add_settings_field('lws_thresholds_' . $threshold, ucfirst($this->get_measurement_type($threshold, false, ($threshold == 'rain' ? 'namodule3' : 'NAMain'))),
                array($this, 'lws_thresholds_callback'), 'lws_thresholds', 'lws_thresholds_section',
                array($threshold));
            register_setting('lws_thresholds', 'lws_thresholds_' . $threshold, array('sanitize_callback' => 'sanitize_text_field'));
        }
    }

    /**
     * Initializes system fields.
     *
     * @since 3.0.0
     */
    public function init_history_settings() {
        add_settings_field('lws_history_collect', __('Data category', 'live-weather-station'),
            array($this, 'lws_history_collect_callback'), 'lws_history', 'lws_history_section',
            array(sprintf(/* translators: %s: name of the plugin */ __('Category of data compiled by %s.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME), 'label_for' => 'lws_history_collect'));
        register_setting('lws_history', 'lws_history_collect', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_history_full', __('Compilation mode', 'live-weather-station'),
            array($this, 'lws_history_full_callback'), 'lws_history', 'lws_history_section',
            array(sprintf(/* translators: %s: name of the plugin */ __('Types of compiled data and operations computed by %s.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME), 'label_for' => 'lws_history_full'));
        register_setting('lws_history', 'lws_history_full', array('sanitize_callback' => 'sanitize_text_field'));
        add_settings_field('lws_history_retention', __('Retention period', 'live-weather-station'),
            array($this, 'lws_history_retention_callback'), 'lws_history', 'lws_history_section',
            array(__('Duration for which historical data should be retained. Set to 0 for unlimited duration.', 'live-weather-station')));
        register_setting('lws_history', 'lws_history_retention', array('sanitize_callback' => 'sanitize_text_field'));
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.4.0
     */
    public function lws_history_collect_callback($args) {
        $mode = 0;
        if ((bool)get_option('live_weather_station_collect_history')) {
            $mode = 1;
            if ((bool)get_option('live_weather_station_build_history')) {
                $mode = 2;
            }
        }
        echo $this->field_select($this->get_history_collect_js_array(), $mode, 'lws_history_collect', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_history_full_callback($args) {
        echo $this->field_select($this->get_history_full_js_array(), get_option('live_weather_station_full_history'), 'lws_history_full', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.4.0
     */
    public function lws_history_retention_callback($args) {
        echo $this->field_input_number(get_option('live_weather_station_retention_history'), 'lws_history_retention', 0, 600, 1, $args[0], __('weeks', 'live-weather-station')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.5.3
     */
    public function lws_system_fa_mode_callback($args) {
        echo $this->field_select($this->get_fa_mode_js_array(), get_option('live_weather_station_fa_mode'), 'lws_system_fa_mode', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.4.0
     */
    public function lws_system_resources_callback($args) {
        $cbxs = array();
        $cbxs[] = array('text' => __('Scripts in footer', 'live-weather-station'),
            'id' => 'lws_system_footer_scripts',
            'checked' => (bool)get_option('live_weather_station_footer_scripts'),
            'description' => __('Accelerate render time for pages with controls or graphs.', 'live-weather-station'));
        $cbxs[] = array('text' => __('Wait for DOM', 'live-weather-station'),
            'id' => 'lws_system_wait_for_dom',
            'checked' => (bool)get_option('live_weather_station_wait_for_dom'),
            'description' => __('Force script loader to wait the DOM is fully loaded before activating.', 'live-weather-station'));
        echo $this->field_multi_checkbox($cbxs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.2.0
     */
    public function lws_system_quota_callback($args) {
        echo $this->field_select($this->get_quota_js_array(), get_option('live_weather_station_quota_mode'), 'lws_system_quota', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 4.0.0
     */
    public function lws_system_cache_budget_callback($args) {
        $nmbrs = array();
        $nmbrs[] = array('label' => __('Widgets, controls and charts', 'live-weather-station'),
                        'value' => get_option('live_weather_station_cache_budget', 6000),
                        'id' => 'lws_system_cache_budget',
                        'min' => 0,
                        'max' => 10000000,
                        'step' => 1,
                        'unit' => __('entries per hour', 'live-weather-station'));
        $nmbrs[] = array('label' => __('Textual climate', 'live-weather-station'),
                        'value' => get_option('live_weather_station_cache_budget_text', 300),
                        'id' => 'lws_system_cache_budget_text',
                        'min' => 0,
                        'max' => 10000000,
                        'step' => 1,
                        'unit' => __('entries per hour', 'live-weather-station'));
        echo $this->field_multi_horizontal_input_number($nmbrs, $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns markup which escapes its values.
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 4.0.0
     */
    public function lws_system_late_collection_callback($args) {
        $nmbrs = array();
        $nmbrs[] = array('label' => __('Station not refreshed for', 'live-weather-station'),
                        'value' => get_option('live_weather_station_late_collection_minutes', 60),
                        'id' => 'lws_system_late_collection',
                        'min' => 0,
                        'max' => 10080,
                        'step' => 1,
                        'unit' => __('minutes', 'live-weather-station'));
        echo $this->field_multi_horizontal_input_number($nmbrs, $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns markup which is already escaped.
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 4.0.0
     */
    public function lws_system_rate_limit_callback($args) {
        $nmbrs = array();
        $nmbrs[] = array('label' => __('Live controls and charts', 'live-weather-station'),
                        'value' => get_option('live_weather_station_rate_limit_public', 120),
                        'id' => 'lws_system_rate_limit_public',
                        'min' => 0,
                        'max' => 100000,
                        'step' => 1,
                        'unit' => __('requests per minute', 'live-weather-station'));
        $nmbrs[] = array('label' => __('Feeds', 'live-weather-station'),
                        'value' => get_option('live_weather_station_rate_limit_feed', 60),
                        'id' => 'lws_system_rate_limit_feed',
                        'min' => 0,
                        'max' => 100000,
                        'step' => 1,
                        'unit' => __('requests per minute', 'live-weather-station'));
        echo $this->field_multi_horizontal_input_number($nmbrs, $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_system_log_level_callback($args) {
        echo $this->field_select($this->get_log_level_js_array(), get_option('live_weather_station_logger_level'), 'lws_system_log_level', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 4.0.0
     */
    public function lws_system_log_mask_callback($args) {
        echo $this->field_checkbox(__('Hide the personal data of the stations in the debug entries of the events log', 'live-weather-station'), 'lws_system_log_mask', (bool)get_option('live_weather_station_logger_mask_sensitive', 1), $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_system_log_retention_callback($args) {
        $nmbrs = array();
        $nmbrs[] = array('value' => get_option('live_weather_station_logger_rotate'),
                        'id' => 'lws_system_log_rotate',
                        'min' => 1000,
                        'max' => 100000,
                        'step' => 1000,
                        'unit' => __('events', 'live-weather-station'));
        $nmbrs[] = array('value' => get_option('live_weather_station_logger_retention'),
                        'id' => 'lws_system_log_retention',
                        'min' => 2,
                        'max' => 400,
                        'step' => 1,
                        'unit' => __('days', 'live-weather-station'));
        echo $this->field_multi_horizontal_input_number($nmbrs, $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.8.0
     */
    public function lws_system_notif_retention_callback($args) {
        echo $this->field_input_number(get_option('live_weather_station_retention_notifications'), 'lws_system_notif_retention', 1, 30, 1, $args[0], __('days', 'live-weather-station')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.6.0
     */
    public function lws_system_media_callback($args) {
        $sbxs = array();
        $sbxs[] = array('text' => __('Pictures', 'live-weather-station'),
                        'id' => 'lws_system_picture_retention',
                        'list' => $this->get_media_conservation_js_array(),
                        'value' => get_option('live_weather_station_picture_retention'),
                        'description' => __('Time during which pictures and snapshots should be kept.', 'live-weather-station'));
        $sbxs[] = array('text' => __('Videos', 'live-weather-station'),
                        'id' => 'lws_system_video_retention',
                        'list' => $this->get_media_conservation_js_array(),
                        'value' => get_option('live_weather_station_video_retention'),
                        'description' => __('Time during which videos and timelapses should be kept.', 'live-weather-station'));
        echo $this->field_multi_select($sbxs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.3.0
     */
    public function lws_system_cron_speed_callback($args) {
        echo $this->field_select($this->get_cron_speed_array(), get_option('live_weather_station_cron_speed'), 'lws_system_cron_speed', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_system_overload_hc_callback($args) {
        echo $this->field_checkbox(__('Override Healthy Home Coach values', 'live-weather-station'), 'lws_system_overload_hc', (bool)get_option('live_weather_station_overload_hc'), $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.8.0
     */
    public function lws_system_upload_allowed_callback($args) {
        echo $this->field_checkbox(__('Enable "add file" in the file manager', 'live-weather-station'), 'lws_system_upload_allowed', (bool)get_option('live_weather_station_upload_allowed'), $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.8.0
     */
    public function lws_system_file_retention_callback($args) {
        echo $this->field_input_number(get_option('live_weather_station_file_retention'), 'lws_system_file_retention', 1, 90, 1, $args[0], __('days', 'live-weather-station')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_system_auto_manage_callback($args) {
        $cbxs = array();
        $cbxs[] = array('text' => __('Netatmo provisioning', 'live-weather-station'),
            'id' => 'lws_system_auto_manage_netatmo',
            'checked' => (bool)get_option('live_weather_station_auto_manage_netatmo'),
            'description' => sprintf(/* translators: %s: name of the plugin */ __('Check this to let %s manage Netatmo stations for you (add, remove, etc.).', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        $cbxs[] = array('text' => __('BloomSky provisioning', 'live-weather-station'),
            'id' => 'lws_system_auto_manage_bloomsky',
            'checked' => (bool)get_option('live_weather_station_auto_manage_bloomsky'),
            'description' => sprintf(/* translators: %s: name of the plugin */ __('Check this to let %s manage BloomSky stations for you (add, remove, etc.).', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        echo $this->field_multi_checkbox($cbxs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_system_cache_manage_callback($args) {
        $cbxs = array();
        $cbxs[] = array('text' => __('Cache controls', 'live-weather-station'),
            'id' => 'lws_system_frontend_cache',
            'checked' => (bool)get_option('live_weather_station_frontend_cache'),
            'description' => sprintf(/* translators: %s: name of the plugin */ __('Check this to activate the cache manager of %s for the controls rendering (gauges, meters, etc.).', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        $cbxs[] = array('text' => __('Cache widgets', 'live-weather-station'),
            'id' => 'lws_system_widget_cache',
            'checked' => (bool)get_option('live_weather_station_widget_cache'),
            'description' => sprintf(/* translators: %s: name of the plugin */ __('Check this to activate the cache manager of %s for the widgets rendering.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        $cbxs[] = array('text' => __('Cache daily graphs', 'live-weather-station'),
            'id' => 'lws_system_dgraph_cache',
            'checked' => (bool)get_option('live_weather_station_dgraph_cache'),
            'description' => sprintf(/* translators: %s: name of the plugin */ __('Check this to activate the cache manager of %s for all daily graphs rendering.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        $cbxs[] = array('text' => __('Cache historical graphs', 'live-weather-station'),
            'id' => 'lws_system_ygraph_cache',
            'checked' => (bool)get_option('live_weather_station_ygraph_cache'),
            'description' => sprintf(/* translators: %s: name of the plugin */ __('Check this to activate the cache manager of %s for all historical graphs rendering.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        $cbxs[] = array('text' => __('Cache climatological data', 'live-weather-station'),
            'id' => 'lws_system_cgraph_cache',
            'checked' => (bool)get_option('live_weather_station_cgraph_cache'),
            'description' => sprintf(/* translators: %s: name of the plugin */ __('Check this to activate the cache manager of %s for all climatological (long-term) data rendering.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        $cbxs[] = array('text' => __('Cache backend features', 'live-weather-station'),
            'id' => 'lws_system_backend_cache',
            'checked' => (bool)get_option('live_weather_station_backend_cache'),
            'description' => sprintf(/* translators: %s: name of the plugin */ __('Check this to activate the cache manager of %s for backend rendering (admin panel, dashboard, station view, etc.).', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        $cbxs[] = array('text' => __('Do not cache generated text files', 'live-weather-station'),
            'id' => 'lws_system_txt_cache_bypass',
            'checked' => (bool)get_option('live_weather_station_txt_cache_bypass'),
            'description' => __('Check this to prevent caching of the generated text files. Required on some server configurations, particularly when using Varnish.', 'live-weather-station'));
        if (EnvManager::is_cache_installed()) {
            $cbxs[] = array('text' => sprintf(/* translators: %s: name of the installed cache plugin */ __('Follow cache purges initiated by %s ', 'live-weather-station'), EnvManager::get_installed_cache_name()),
                'id' => 'lws_system_purge_cache',
                'checked' => (bool)get_option('live_weather_station_purge_cache'),
                'description' => sprintf(/* translators: 1: name of the installed cache plugin, 2: name of the plugin */ __('As %1$s is installed, you can ask %2$s to flush its own cache when %1$s does.', 'live-weather-station'), EnvManager::get_installed_cache_name(), LIVE_WEATHER_STATION_PLUGIN_NAME));
        }
        echo $this->field_multi_checkbox($cbxs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.3.0
     */
    public function lws_system_timeout_manage_callback($args) {
        $nmbrs = array();
        $nmbrs[] = array('value' => get_option('live_weather_station_collection_http_timeout'),
            'id' => 'lws_collection_http_timeout',
            'label' => ucfirst(sprintf(/* translators: %s: name of a pool of background tasks */ __('%s pool', 'live-weather-station'), self::get_pool_name('pull'))),
            'min' => 1,
            'max' => 90,
            'step' => 1,
            'unit' => __('seconds', 'live-weather-station'));
        $nmbrs[] = array('value' => get_option('live_weather_station_sharing_http_timeout'),
            'id' => 'lws_sharing_http_timeout',
            'label' => ucfirst(sprintf(/* translators: %s: name of a pool of background tasks */ __('%s pool', 'live-weather-station'), self::get_pool_name('push'))),
            'min' => 1,
            'max' => 90,
            'step' => 1,
            'unit' => __('seconds', 'live-weather-station'));
        $nmbrs[] = array('value' => get_option('live_weather_station_system_http_timeout'),
            'id' => 'lws_system_http_timeout',
            'label' => ucfirst(sprintf(/* translators: %s: name of a pool of background tasks */ __('%s pool', 'live-weather-station'), self::get_pool_name('system'))),
            'min' => 1,
            'max' => 60,
            'step' => 1,
            'unit' => __('seconds', 'live-weather-station'));
        echo $this->field_multi_horizontal_input_number($nmbrs, $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.2.0
     */
    public function lws_system_special_callback($args) {
        $cbxs = array();
        $cbxs[] = array('text' => __('I love data analytics', 'live-weather-station'),
            'id' => 'lws_system_show_analytics',
            'checked' => (bool)get_option('live_weather_station_show_analytics'),
            'description' => sprintf(__('Check this only if you really love data analytics and visualization.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        $cbxs[] = array('text' => __('I want to be a time sorcerer', 'live-weather-station'),
            'id' => 'lws_system_show_tasks',
            'checked' => (bool)get_option('live_weather_station_show_tasks'),
            'description' => sprintf(__('Check this to get access to the scheduled tasks tab.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME). InlineHelp::article(10));
        $cbxs[] = array('text' => __('Keep historical tables', 'live-weather-station'),
            'id' => 'lws_system_keep_tables',
            'checked' => (bool)get_option('live_weather_station_keep_tables'),
            'description' => sprintf(__('Check this if you want to keep historical tables after plugin deletion.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        echo $this->field_multi_checkbox($cbxs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.8.0
     */
    public function lws_system_compatibility_callback($args) {
        $cache_name = EnvManager::get_installed_cache_name();
        if ($cache_name == '') {
            $description = __('Check this to prevent your cache manager to cache widgets.', 'live-weather-station');
        }
        else {
            $description = sprintf(/* translators: %s: name of the installed cache plugin */ __('Check this to prevent your cache manager, %s, to cache widgets.', 'live-weather-station'), $cache_name);
        }
        $cbxs = array();
        $cbxs[] = array('text' => __('Tabbed controls', 'live-weather-station'),
            'id' => 'lws_system_mutation_observer',
            'checked' => (bool)get_option('live_weather_station_mutation_observer'),
            'description' => sprintf(__('Check this to allow charts to be correctly rendered in tabbed controls (like in Elementor or Divi).', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        $cbxs[] = array('text' => __('Deferred widgets', 'live-weather-station'),
            'id' => 'lws_system_ajax_widget',
            'checked' => (bool)get_option('live_weather_station_ajax_widget'),
            'description' => $description);
        echo $this->field_multi_checkbox($cbxs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_system_time_shift_threshold_callback($args) {
        echo $this->field_input_number(get_option('live_weather_station_time_shift_threshold'), 'lws_system_time_shift_threshold', 0, 300, 1, $args[0], __('seconds', 'live-weather-station')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.2.0
     */
    public function lws_system_analytics_cutoff_callback($args) {
        echo $this->field_input_number(get_option('live_weather_station_analytics_cutoff'), 'lws_system_analytics_cutoff', 3, 30, 1, $args[0], __('days', 'live-weather-station')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_system_redirect_links_callback($args) {
        $cbxs = array();
        $cbxs[] = array('text' => __('Open internal links in a new window', 'live-weather-station'),
                        'id' => 'lws_system_redirect_internal_links',
                        'checked' => (bool)get_option('live_weather_station_redirect_internal_links'),
                        'description' => __('Check this to have all auxiliary internal links (like events, etc.) opened in a new window.', 'live-weather-station'));
        $cbxs[] = array('text' => __('Open external links in a new window', 'live-weather-station'),
                        'id' => 'lws_system_redirect_external_links',
                        'checked' => (bool)get_option('live_weather_station_redirect_external_links'),
                        'description' => __('Check this to have all external links (like help, etc.) opened in a new window.', 'live-weather-station'));
        echo $this->field_multi_checkbox($cbxs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_system_show_technical_callback($args) {
        echo $this->field_checkbox(__('Display technical information', 'live-weather-station'), 'lws_system_show_technical', (bool)get_option('live_weather_station_show_technical'), $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }


    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_temperature_unit_callback($args) {
        echo $this->field_select($this->get_temperature_unit_name_array(), get_option('live_weather_station_unit_temperature'), 'lws_display_temperature_unit', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_pressure_unit_callback($args) {
        echo $this->field_select($this->get_pressure_unit_name_array(), get_option('live_weather_station_unit_pressure'), 'lws_display_pressure_unit', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_wind_strength_unit_callback($args) {
        echo $this->field_select($this->get_wind_speed_unit_name_array(), get_option('live_weather_station_unit_wind_strength'), 'lws_display_wind_strength_unit', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_gas_unit_callback($args) {
        echo $this->field_select($this->get_gas_unit_name_array(), get_option('live_weather_station_unit_gas'), 'lws_display_gas_unit', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_distance_unit_callback($args) {
        echo $this->field_radio($this->get_distance_unit_name_array(), get_option('live_weather_station_unit_distance'), 'lws_display_distance_unit', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_altitude_unit_callback($args) {
        echo $this->field_radio($this->get_altitude_unit_name_array(), get_option('live_weather_station_unit_altitude'), 'lws_display_altitude_unit', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_density_other_callback($args) {
        echo $this->field_radio($this->get_density_unit_name_array(), get_option('live_weather_station_unit_psychrometry'), 'lws_display_density_other', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_rain_snow_unit_callback($args) {
        echo $this->field_radio($this->get_altitude_unit_name_array(), get_option('live_weather_station_unit_rain_snow'), 'lws_display_rain_snow_unit', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_viewing_options_callback($args) {
        echo $this->field_checkbox(__('Display it in controls and widgets', 'live-weather-station'), 'lws_display_viewing_options', !(bool)get_option('live_weather_station_measure_only'), $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_minmax_callback($args) {
        echo $this->field_checkbox(__('Adjusted whenever possible', 'live-weather-station'), 'lws_display_minmax', (bool)get_option('live_weather_station_min_max_mode'), $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_obsolescence_callback($args) {
        echo $this->field_select($this->get_obsolescence_array(), get_option('live_weather_station_obsolescence'), 'lws_display_obsolescence', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_windsemantics_callback($args) {
        echo $this->field_radio($this->get_windsemantics_array(), get_option('live_weather_station_wind_semantics'), 'lws_display_windsemantics', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_display_lcd_font_callback($args) {
        echo $this->field_radio($this->get_lcd_fonts_array(), get_option('live_weather_station_lcd_font', 0), 'lws_display_lcd_font', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    public function lws_display_moonicons_callback($args) {
        echo $this->field_radio($this->get_moonicons_array(), get_option('live_weather_station_moon_icons'), 'lws_display_moonicons', $args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.3.0
     */
    public function lws_system_frontend_style_callback($args) {
        $cbxs = array();
        $cbxs[] = array('text' => __('Force standard buttons', 'live-weather-station'),
            'id' => 'lws_display_force_frontend_styling',
            'checked' => (bool)get_option('live_weather_station_force_frontend_styling'),
            'description' => __('Check this to apply the standard WordPress style on buttons. Uncheck to let the current theme style them.', 'live-weather-station'));
        echo $this->field_multi_checkbox($cbxs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control whose dynamic parts are escaped there with esc_attr(), esc_html() and wp_kses_post().
    }

    /**
     * Renders the interface elements for the corresponding field.
     *
     * @param array $args An array of arguments which first element is the description to be displayed next to the control.
     * @since 3.0.0
     */
    public function lws_thresholds_callback($args) {
        echo $this->field_thresholds($args[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Forms trait builder (includes/traits/Forms.php) returns a complete form control: field ids go through Guard::token(), values through esc_attr(), units and descriptions through wp_kses_post(), the remaining text is literal translated strings.
    }

    /**
     * Read a posted integer setting (unslashed, sanitized, 0 if absent).
     *
     * @param string $key The name of the posted field.
     * @param int|null $min Optional lower bound (used only together with $max).
     * @param int|null $max Optional upper bound (used only together with $min).
     * @return int The posted value as an integer.
     * @since 4.0.0
     */
    private function posted_int($key, $min = null, $max = null) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only called from save_options(), after check_options() has verified the nonce.
        $value = (isset($_POST[$key]) ? (int)sanitize_text_field(wp_unslash($_POST[$key])) : 0);
        // Same bounds as the HTML number fields, which a crafted request would bypass.
        if ($min !== null && $max !== null) {
            $value = max($min, min($max, $value));
        }
        return $value;
    }

    /**
     * Save options from a specific section of the settings page.
     *
     * @param string $section The section to save.
     * @return boolean True if it's a success, false otherwise.
     * @since 3.0.0
     */
    private function save_options($section) {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to save options.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to save options.');
            return false;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- the only caller, check_options(), has already verified the nonce of the posted section with wp_verify_nonce() before calling this method.
        $result = true;
        $this->reload = false;
        if ($section == 'display') {
            if (array_key_exists('submit', $_POST)) {
                update_option('live_weather_station_unit_temperature', $this->posted_int('lws_display_temperature_unit'));
                update_option('live_weather_station_unit_pressure', $this->posted_int('lws_display_pressure_unit'));
                update_option('live_weather_station_unit_wind_strength', $this->posted_int('lws_display_wind_strength_unit'));
                update_option('live_weather_station_unit_gas', $this->posted_int('lws_display_gas_unit'));
                update_option('live_weather_station_unit_distance', $this->posted_int('lws_display_distance_unit'));
                update_option('live_weather_station_unit_psychrometry', $this->posted_int('lws_display_density_other'));
                update_option('live_weather_station_unit_altitude', $this->posted_int('lws_display_altitude_unit'));
                update_option('live_weather_station_unit_rain_snow', $this->posted_int('lws_display_rain_snow_unit'));
                update_option('live_weather_station_measure_only', (!array_key_exists('lws_display_viewing_options', $_POST) ? 1 : 0));
                update_option('live_weather_station_wind_semantics', $this->posted_int('lws_display_windsemantics'));
                update_option('live_weather_station_moon_icons', $this->posted_int('lws_display_moonicons'));
                update_option('live_weather_station_lcd_font', $this->posted_int('lws_display_lcd_font', 0, 3));
                update_option('live_weather_station_min_max_mode', (array_key_exists('lws_display_minmax', $_POST) ? 1 : 0));
                update_option('live_weather_station_obsolescence', $this->posted_int('lws_display_obsolescence'));
                update_option('live_weather_station_force_frontend_styling', (array_key_exists('lws_display_force_frontend_styling', $_POST) ? 1 : 0));
            }
            else {
                $result = false;
            }
        }
        if ($section == 'history') {
            if (array_key_exists('submit', $_POST)) {
                $mode = $this->posted_int('lws_history_collect');
                if ($mode == 0) {
                    update_option('live_weather_station_collect_history', 0);
                    update_option('live_weather_station_build_history', 0);
                }
                if ($mode == 1) {
                    update_option('live_weather_station_collect_history', 1);
                    update_option('live_weather_station_build_history', 0);
                }
                if ($mode == 2) {
                    update_option('live_weather_station_collect_history', 1);
                    update_option('live_weather_station_build_history', 1);
                }
                update_option('live_weather_station_full_history', $this->posted_int('lws_history_full'));
                update_option('live_weather_station_retention_history', $this->posted_int('lws_history_retention', 0, 600));
            }
            else {
                $result = false;
            }
        }
        if ($section == 'thresholds') {
            if (array_key_exists('submit', $_POST)) {
                $thresholds = self::get_thresholds();
                foreach ($thresholds as $threshold) {
                    foreach (array('_min_value', '_max_value', '_min_alarm', '_max_alarm') as $type) {
                        if (array_key_exists('lws_thresholds_' . $threshold . $type, $_POST)) {
                            $sanitized = sanitize_text_field(wp_unslash($_POST['lws_thresholds_' . $threshold . $type]));
                            if (!is_numeric($sanitized)) {
                                // A non numeric value would raise a TypeError in round() on PHP 8: keep the stored threshold.
                                continue;
                            }
                            update_option('live_weather_station_' . $threshold . $type, $this->convert_value($sanitized, $threshold));
                        }
                    }
                }
            }
            else {
                $result = false;
            }
        }
        if ($section == 'system') {
            $save_auto = get_option('live_weather_station_auto_manage_netatmo');
            $save_auto_bsky = get_option('live_weather_station_auto_manage_bloomsky');
            $analytics = get_option('live_weather_station_show_analytics');
            $cutoff = get_option('live_weather_station_analytics_cutoff');
            $cron = get_option('live_weather_station_cron_speed');
            $override = get_option('live_weather_station_overload_hc');
            if (array_key_exists('submit', $_POST)) {
                update_option('live_weather_station_logger_level', $this->posted_int('lws_system_log_level'));
                update_option('live_weather_station_rate_limit_public', $this->posted_int('lws_system_rate_limit_public', 0, 100000));
                update_option('live_weather_station_rate_limit_feed', $this->posted_int('lws_system_rate_limit_feed', 0, 100000));
                update_option('live_weather_station_cache_budget', $this->posted_int('lws_system_cache_budget', 0, 10000000));
                update_option('live_weather_station_cache_budget_text', $this->posted_int('lws_system_cache_budget_text', 0, 10000000));
                update_option('live_weather_station_late_collection_minutes', $this->posted_int('lws_system_late_collection', 0, 10080));
                update_option('live_weather_station_logger_mask_sensitive', (array_key_exists('lws_system_log_mask', $_POST) ? 1 : 0));
                update_option('live_weather_station_fa_mode', $this->posted_int('lws_system_fa_mode'));
                update_option('live_weather_station_logger_rotate', $this->posted_int('lws_system_log_rotate', 1000, 100000));
                update_option('live_weather_station_logger_retention', $this->posted_int('lws_system_log_retention', 2, 400));
                update_option('live_weather_station_file_retention', $this->posted_int('lws_system_file_retention', 1, 90));
                update_option('live_weather_station_retention_notifications', $this->posted_int('lws_system_notif_retention', 1, 30));
                update_option('live_weather_station_upload_allowed', (array_key_exists('lws_system_upload_allowed', $_POST) ? 1 : 0));
                update_option('live_weather_station_mutation_observer', (array_key_exists('lws_system_mutation_observer', $_POST) ? 1 : 0));
                update_option('live_weather_station_ajax_widget', (array_key_exists('lws_system_ajax_widget', $_POST) ? 1 : 0));
                update_option('live_weather_station_footer_scripts', (array_key_exists('lws_system_footer_scripts', $_POST) ? 1 : 0));
                update_option('live_weather_station_wait_for_dom', (array_key_exists('lws_system_wait_for_dom', $_POST) ? 1 : 0));
                update_option('live_weather_station_txt_cache_bypass', (array_key_exists('lws_system_txt_cache_bypass', $_POST) ? 1 : 0));
                update_option('live_weather_station_frontend_cache', (array_key_exists('lws_system_frontend_cache', $_POST) ? 1 : 0));
                update_option('live_weather_station_widget_cache', (array_key_exists('lws_system_widget_cache', $_POST) ? 1 : 0));
                update_option('live_weather_station_dgraph_cache', (array_key_exists('lws_system_dgraph_cache', $_POST) ? 1 : 0));
                update_option('live_weather_station_ygraph_cache', (array_key_exists('lws_system_ygraph_cache', $_POST) ? 1 : 0));
                update_option('live_weather_station_cgraph_cache', (array_key_exists('lws_system_cgraph_cache', $_POST) ? 1 : 0));
                update_option('live_weather_station_backend_cache', (array_key_exists('lws_system_backend_cache', $_POST) ? 1 : 0));
                update_option('live_weather_station_redirect_internal_links', (array_key_exists('lws_system_redirect_internal_links', $_POST) ? 1 : 0));
                update_option('live_weather_station_redirect_external_links', (array_key_exists('lws_system_redirect_external_links', $_POST) ? 1 : 0));
                update_option('live_weather_station_auto_manage_netatmo', (array_key_exists('lws_system_auto_manage_netatmo', $_POST) ? 1 : 0));
                update_option('live_weather_station_auto_manage_bloomsky', (array_key_exists('lws_system_auto_manage_bloomsky', $_POST) ? 1 : 0));
                update_option('live_weather_station_time_shift_threshold', $this->posted_int('lws_system_time_shift_threshold', 0, 300));
                update_option('live_weather_station_show_technical', (array_key_exists('lws_system_show_technical', $_POST) ? 1 : 0));
                update_option('live_weather_station_show_analytics', (array_key_exists('lws_system_show_analytics', $_POST) ? 1 : 0));
                update_option('live_weather_station_show_tasks', (array_key_exists('lws_system_show_tasks', $_POST) ? 1 : 0));
                update_option('live_weather_station_keep_tables', (array_key_exists('lws_system_keep_tables', $_POST) ? 1 : 0));
                update_option('live_weather_station_overload_hc', (array_key_exists('lws_system_overload_hc', $_POST) ? 1 : 0));
                update_option('live_weather_station_analytics_cutoff', $this->posted_int('lws_system_analytics_cutoff', 3, 30));
                update_option('live_weather_station_quota_mode', $this->posted_int('lws_system_quota'));
                update_option('live_weather_station_cron_speed', $this->posted_int('lws_system_cron_speed'));
                update_option('live_weather_station_picture_retention', $this->posted_int('lws_system_picture_retention'));
                update_option('live_weather_station_video_retention', $this->posted_int('lws_system_video_retention'));
                update_option('live_weather_station_collection_http_timeout', $this->posted_int('lws_collection_http_timeout', 1, 90));
                update_option('live_weather_station_sharing_http_timeout', $this->posted_int('lws_sharing_http_timeout', 1, 90));
                update_option('live_weather_station_system_http_timeout', $this->posted_int('lws_system_http_timeout', 1, 60));
                if (!$save_auto && get_option('live_weather_station_auto_manage_netatmo')) {
                    $this->get_netatmo(true);
                    $this->get_netatmohc(true);
                }
                if (!$save_auto_bsky && get_option('live_weather_station_auto_manage_bloomsky')) {
                    $this->get_bloomsky(true);
                }
                if ($analytics != get_option('live_weather_station_show_analytics')) {
                    $this->reload = true;
                }
                if ($cutoff != get_option('live_weather_station_analytics_cutoff')) {
                    Cache::flush_performance(false);
                }
                if ($override != get_option('live_weather_station_overload_hc')) {
                    $this->get_netatmohc();
                }
                if ($cron != get_option('live_weather_station_cron_speed')) {
                    $this->relaunch_watchdog();
                }
            }
            else {
                $result = false;
            }
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        return $result;
    }

    /**
     * Reset options to defaults from a specific section of the settings page.
     *
     * @param string $section The section to reset.
     * @return boolean True if it's a success, false otherwise.
     * @since 3.0.0
     */
    private function reset_to_defaults($section) {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to reset defaults.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to reset defaults.');
            return false;
        }
        
        $result = true;
        if ($section == 'general') {
            $result = false;
        }
        if ($section == 'services') {
            $result = false;
        }
        if ($section == 'display') {
            self::switch_to_metric(true);
        }
        if ($section == 'thresholds') {
            self::init_thresholds_options();
        }
        if ($section == 'history') {
            self::init_history_options();
        }
        if ($section == 'system') {
            self::init_system_options();
        }
        if ($section == 'styles') {
            self::init_styles_options();
        }
        return $result;
    }

    /**
     * Check options and security from settings page of the plugin.
     *
     * @return boolean True if it's a success, false otherwise.
     * @since 3.0.0
     */
    private function check_options() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to access this page.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to access settings page.');
            return false;
        }
        
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- the posted section and action are read first to know which nonce to verify; the nonce of the posted section is verified with wp_verify_nonce() below, before anything is saved or reset.
        if (empty($_POST)) {
            return false;
        }
        $result = false;
        $sec = false;
        // Only whitelisted sections are accepted: the section is also used in logs and messages.
        $section = 'unknown';
        if (isset($_POST['option_page']) && is_string($_POST['option_page']) && in_array($_POST['option_page'], $this->settings, true)) {
            $section = sanitize_text_field(wp_unslash($_POST['option_page']));
        }
        $action = '';
        if (array_key_exists('action', $_POST) && is_string($_POST['action'])) {
            $action = sanitize_text_field(wp_unslash($_POST['action']));
        }
        if (array_key_exists('reset', $_POST)) {
            $action = 'reset';
        }
        if (array_key_exists('update', $_POST)) {
            $action = 'update';
        }
        // Service connection requests carry their own (per service) nonce, verified in manage_connection().
        if ($section == 'services' && $action == 'manage-connection') {
            $this->manage_connection();
            return false;
        }
        // The nonce must be the one of the posted section, not the one of any section.
        if ($section != 'unknown' && array_key_exists('_wpnonce', $_POST) && is_string($_POST['_wpnonce'])) {
            $sec = wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), $section . '-options');
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        switch ($section) {
            case 'general' : $settings_string = __('General settings', 'live-weather-station'); break;
            case 'services' : $settings_string = __('Services settings', 'live-weather-station'); break;
            case 'display' : $settings_string = __('Display settings', 'live-weather-station'); break;
            case 'thresholds' : $settings_string = __('Thresholds settings', 'live-weather-station'); break;
            case 'history' : $settings_string = __('History settings', 'live-weather-station'); break;
            case 'system' : $settings_string = __('System settings', 'live-weather-station'); break;
            case 'styles' : $settings_string = __('Styles settings', 'live-weather-station'); break;
            default: $settings_string = __('Unknown settings', 'live-weather-station');
        }
        if ($sec) {
            if ($action == 'update') {
                if ($result = $this->save_options($section)) {
                    $message = /* translators: %s: name of the settings section, for example "General settings" */ __('%s have been correctly updated.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . ucfirst($settings_string) . '</em>');
                    if ($this->reload) {
                        $current_url = live_weather_station_get_admin_page_url('lws-settings', null, $section);
                        $submessage = /* translators: %s: URL of the current settings page */ __('In order for the main menu to reflect the updated settings, please <a href="%s">refresh</a> the page', 'live-weather-station').'&hellip;';
                        $message .= '<br/>' . sprintf($submessage, esc_url($current_url));
                        $this->reload = false;
                    }
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::info($this->service, null, null, null, null, null, 0, 'Settings for '. $section . ' category has been correctly updated by an admin.');
                }
                else {
                    $message = /* translators: %s: name of the settings section, for example "General settings" */ __('%s have not been updated. Please try again.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . ucfirst($settings_string) . '</em>');
                    add_settings_error('lws_nonce_error', 200, $message, 'error');
                    Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to correctly update settings for '. $section . ' category.');
                }
            }
            if ($action == 'reset') {
                if ($result = $this->reset_to_defaults($section)) {
                    $message = /* translators: %s: name of the settings section, for example "General settings" */ __('%s have been correctly reset to defaults.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . ucfirst($settings_string) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::info($this->service, null, null, null, null, null, 0, 'Settings for '. $section . ' category has been correctly reset to defaults by an admin.');
                }
                else {
                    $message = /* translators: %s: name of the settings section, for example "General settings" */ __('%s have not been reset to defaults. Please try again.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . ucfirst($settings_string) . '</em>');
                    add_settings_error('lws_nonce_error', 200, $message, 'error');
                    Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to correctly reset to defaults settings for '. $section . ' category.');
                }
            }

        }
        else {
            $message = /* translators: %s: name of the settings section, for example "General settings" */ __('%s has not been updated. Please try again.', 'live-weather-station');
            $message = sprintf($message, '<em>' . ucfirst($settings_string) . '</em>');
            add_settings_error('lws_nonce_error', 403, $message, 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely update settings for '. $section . ' category.');
        }
        return $result;
    }

    /**
     * Returns the manage_options cap.
     *
     * @return mixed
     */
    private function get_manage_options_cap() {
        return live_weather_station_manage_capability();
    }

    /**
     * Suggest a text for the site privacy policy (Settings > Privacy).
     * The plugin stores no personal data tied to a WordPress user, so no exporter/eraser is needed.
     *
     * @since 4.0.0
     */
    public function add_privacy_policy_content() {
        if (!function_exists('wp_add_privacy_policy_content')) {
            return;
        }
        $content = '<h2>' . esc_html__('Weather data and external services', 'live-weather-station') . '</h2>';
        $content .= '<p>' . esc_html__('Weather Station does not collect, store or share personal data about visitors of your site, and does not store personal data tied to WordPress user accounts. The only exception: when a request to one of the public feed addresses (for example the YoWindow feed) is refused or fails, the event log keeps the requested address and the IP address of the visitor with its last part cleared (anonymized). Event log entries are deleted after the retention period set in the plugin settings (14 days by default).', 'live-weather-station') . '</p>';
        $content .= '<p>' . esc_html__('The plugin stores in your database the station settings you enter (names, locations and coordinates of stations, and the credentials needed to query or feed the weather services you connect) as well as the collected measurements. Station credentials are only used server-side and are never displayed on the public pages.', 'live-weather-station') . '</p>';
        $content .= '<p>' . esc_html__('Depending on the stations you configure, your server sends requests (and, for the publishing features, station measurements) to third-party services such as Netatmo, WeatherFlow, WeatherLink, Ambient Weather, BloomSky, Pioupiou, Weather Underground, OpenWeatherMap or PWS/WOW-type services. Your server address is visible to these services.', 'live-weather-station') . '</p>';
        $content .= '<p>' . esc_html__('A station of the ThingSpeak type sends requests to api.thingspeak.com (MathWorks) to read the channel you enter, with its read API key if the channel is private. Your server address is visible to ThingSpeak.', 'live-weather-station') . '</p>';
        $content .= '<p>' . esc_html__('Maps displayed on your pages load tiles and scripts from the tile provider you select (OpenStreetMap, Thunderforest, Mapbox, MapTiler, Stadia Maps, Windy, OpenWeatherMap...). The browser of your visitors therefore sends its IP address and user agent to this provider. Please refer to their privacy policies.', 'live-weather-station') . '</p>';
        $content .= '<p>' . esc_html__('Windy maps also send usage statistics from the browser of your visitors to Windy.', 'live-weather-station') . '</p>';
        wp_add_privacy_policy_content(LIVE_WEATHER_STATION_PLUGIN_NAME, wp_kses_post(wpautop($content, false)));
    }

    /**
     * Set Weather Station admin menu and submenus in the main dashboard menu.
     *
     * @since 3.0.0
     */
    public function lws_admin_menu() {
        $icon_svg = SVG::get_base64_menu_icon();
        $manage_options_cap = $this->get_manage_options_cap();
        if (LIVE_WEATHER_STATION_REQUIREMENTS_OK) {
            $count = (bool)get_option('live_weather_station_advanced_mode') ? Notifier::count() : 0;
            if ($count > 0) {
                $bubble = ' <span class="lws-notification count-' . $count . '"><span class="plugin-count">' . number_format_i18n($count) . '</span></span>';
            }
            else {
                $bubble = '';
            }
            add_menu_page(LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Dashboard', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME, $manage_options_cap, 'lws-dashboard', array($this, 'lws_load_admin_page'), $icon_svg, '99.001357');
            $dashboard = add_submenu_page('lws-dashboard', LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Dashboard', 'live-weather-station'), __('Dashboard', 'live-weather-station') . $bubble, $manage_options_cap, 'lws-dashboard', array($this, 'lws_load_admin_page'));
            $this->_dashboard = new Dashboard(LIVE_WEATHER_STATION_PLUGIN_NAME, LIVE_WEATHER_STATION_VERSION, $dashboard);
            $stations = add_submenu_page('lws-dashboard', LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Stations', 'live-weather-station'), __('Stations', 'live-weather-station'), $manage_options_cap, 'lws-stations', array($this, 'lws_load_admin_page'));
            $this->_station = new Station(LIVE_WEATHER_STATION_PLUGIN_NAME, LIVE_WEATHER_STATION_VERSION, $stations);
            InlineHelp::$station_instance = $this->_station;
            $maps = add_submenu_page('lws-dashboard', LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Maps', 'live-weather-station'), __('Maps', 'live-weather-station'), $manage_options_cap, 'lws-maps', array($this, 'lws_load_admin_page'));
            $this->_map = new Map(LIVE_WEATHER_STATION_PLUGIN_NAME, LIVE_WEATHER_STATION_VERSION, $maps);
            if ((bool)get_option('live_weather_station_advanced_mode')) {
                $files = add_submenu_page('lws-dashboard', LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Files', 'live-weather-station'), __('Files', 'live-weather-station'), $manage_options_cap, 'lws-files', array($this, 'lws_load_admin_page'));
            }
            else {
                $files = null;
            }
            if ((bool)get_option('live_weather_station_show_tasks')) {
                $scheduler = add_submenu_page('lws-dashboard', LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Scheduler', 'live-weather-station'), __('Scheduler', 'live-weather-station'), $manage_options_cap, 'lws-scheduler', array($this, 'lws_load_admin_page'));
            }
            else {
                $scheduler = null;
            }
            $events = add_submenu_page('lws-dashboard', LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Events log', 'live-weather-station'), __('Events', 'live-weather-station'), $manage_options_cap, 'lws-events', array($this, 'lws_load_admin_page'));
            if ((bool)get_option('live_weather_station_show_analytics')) {
                $analytics = add_submenu_page('lws-dashboard', LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Analytics', 'live-weather-station'), __('Analytics', 'live-weather-station'), $manage_options_cap, 'lws-analytics', array($this, 'lws_load_admin_page'));
                $this->_analytics = new Analytics(LIVE_WEATHER_STATION_PLUGIN_NAME, LIVE_WEATHER_STATION_VERSION, $analytics);
            }
            $settings = add_submenu_page('lws-dashboard', LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Settings', 'live-weather-station'), __('Settings', 'live-weather-station'), $manage_options_cap, 'lws-settings', array($this, 'lws_load_admin_page'));
            $this->_services = new Services(LIVE_WEATHER_STATION_PLUGIN_NAME, LIVE_WEATHER_STATION_VERSION, $settings);
            InlineHelp::set_contextual_help('load-' . $dashboard, 'dashboard');
            InlineHelp::set_contextual_help('load-' . $settings, 'settings');
            InlineHelp::set_contextual_help('load-' . $stations, 'stations');
            InlineHelp::set_contextual_help('load-' . $events, 'events');
            InlineHelp::set_contextual_help('load-' . $maps, 'maps');
            if (isset($files)) {
                InlineHelp::set_contextual_help('load-' . $files, 'files');
            }
            if (isset($scheduler)) {
                InlineHelp::set_contextual_help('load-' . $scheduler, 'scheduler');
            }
        }
        else {
            add_menu_page(LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Requirements', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME, $manage_options_cap, 'lws-requirements', array($this, 'lws_load_admin_page'), $icon_svg, '99.001357');
            $requirements = add_submenu_page('lws-requirements', LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Requirements', 'live-weather-station'), __('Requirements', 'live-weather-station'), $manage_options_cap, 'lws-requirements', array($this, 'lws_load_admin_page'));
            $events = add_submenu_page('lws-requirements', LIVE_WEATHER_STATION_FULL_NAME . ' - ' . __('Events log', 'live-weather-station'), __('Events', 'live-weather-station'), $manage_options_cap, 'lws-events', array($this, 'lws_load_admin_page'));
            InlineHelp::set_contextual_help('load-' . $requirements, 'requirements');
            InlineHelp::set_contextual_help('load-' . $events, 'events');
        }
    }

    /**
     * Load the right admin page.
     *
     * @since 3.0.0
     */
    public function lws_load_admin_page() {
        $page = sanitize_text_field((string)filter_input(INPUT_GET, 'page'));
        if (strpos($page, 'lws-') === false) {
            return;
        }
        if (!($tab = filter_input(INPUT_GET, 'tab'))) {
            $tab = filter_input(INPUT_POST, 'tab');
        }
        if (!($action = filter_input(INPUT_GET, 'action'))) {
            $action = filter_input(INPUT_POST, 'action');
        }
        if (!($service = filter_input(INPUT_GET, 'service'))) {
            $service = filter_input(INPUT_POST, 'service');
        }
        $dashboard = false;
        if (!($dashboard = (bool)filter_input(INPUT_GET, 'dashboard'))) {
            $dashboard = (bool)filter_input(INPUT_POST, 'dashboard');
        }
        if (!($id = filter_input(INPUT_GET, 'id'))) {
            $id = filter_input(INPUT_POST, 'id');
        }
        if (!($mid = filter_input(INPUT_GET, 'mid'))) {
            $mid = filter_input(INPUT_POST, 'mid');
        }
        if (!($xid = filter_input(INPUT_GET, 'xid'))) {
            $xid = filter_input(INPUT_POST, 'xid');
        }
        $tab = sanitize_text_field((string)$tab);
        $action = sanitize_text_field((string)$action);
        $service = sanitize_text_field((string)$service);
        $id = sanitize_text_field((string)$id);
        $mid = absint($mid);
        $xid = sanitize_text_field((string)$xid);
        $email = sanitize_email((string)filter_input(INPUT_POST, 'email'));
        $args = array();

        switch ($page) {
            case 'lws-events':
                $log_entry = absint(filter_input(INPUT_GET, 'log-entry'));
                if (isset($log_entry) && $log_entry != 0) {
                    $view = 'log-detail';
                    $log_array = $this->get_log_detail($log_entry);
                    if (is_array($log_array)) {
                        $log = $log_array[0];
                        $log['displayed_timestamp'] = $this->get_date_from_mysql_utc($log['timestamp'], '', 'Y-m-d H:i:s') ;
                        $log['displayed_timestamp'] .= ' (' . $this->get_time_diff_from_mysql_utc($log['timestamp']) .')';
                    }
                    else {
                        $log = array();
                    }
                }
                else {
                    $view = 'list-table-logs';
                    $log = array();
                }
                $args = compact('log');
                break;
            case 'lws-files':
                $view = 'list-table-files';
                if ($service == 'configuration' && $tab == 'import' && $action == 'form') {
                    $view = $action . '-' . $tab . '-' . $service ;
                    $configuration = FS::check_configuration($xid);
                    if ($configuration) {
                        $configuration['uuid'] = $xid;
                    }
                    else {
                        $configuration['uuid'] = 'error';
                    }
                    $args = compact('configuration');
                }
                if ($service == 'configuration' && $tab == 'import' && $action == 'do') {
                    $this->import_configuration($xid);
                }
                if ($service == 'file' && $tab == 'add' && $action == 'do') {
                    $this->add_file();
                }
                break;
            case 'lws-maps':
                $view = 'list-table-maps';
                if ($service != '' && $tab != '' && $action == 'form') {
                    $view = $action . '-' . $tab . '-' . $service ;
                }
                if ($service != 'map' && $action == 'form') {
                    $view = 'map';
                }
                if ($service === 'map' && $tab === 'delete' && $action === 'do') {
                    if (array_key_exists('delete-map', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                        $this->delete_map($mid);
                    }
                }
                break;
            case 'lws-stations':
            case 'lws-dashboard':
                if ($this->station_request_needs_unknown_station_notice($action, $tab, $service, $id)) {
                    $this->lws_view_unknown_station();
                    return;
                }
                if ($page == 'lws-stations') {
                    $view = 'list-table-stations';
                }
                else {
                    $view = 'dashboard';
                }
                if ($action == 'changelog') {
                    $view = 'changelog';
                }
                if ($action == 'configuration') {
                    $view = 'configuration';
                }
                if ($service == 'station' && ($tab == 'edit' || $tab == 'view') && $action == 'manage') {
                    $view = 'station';
                }
                if (($tab == 'current' || $tab == 'daily' || $tab == 'yearly' || $tab == 'climat') && $action == 'shortcode') {
                    $view = 'station';
                }
                if ($service != '' && $tab != '' && $action == 'form') {
                    $view = $action . '-' . $tab . '-' . $service ;
                    switch (strtolower($service)) {
                        case 'ambient':
                            if ($id) {
                                $station = $this->get_station_information_by_guid($id);
                            }
                            else {
                                $station = $this->get_ambt_station();
                            }
                            $countries = $this->get_country_names();
                            $timezones = $this->get_timezones_js_array();
                            $models = $this->get_models_array();
                            $args = compact('station', 'countries', 'timezones', 'models', 'dashboard');
                            break;
                        case 'location':
                            if ($id) {
                                $station = $this->get_station_information_by_guid($id);
                            }
                            else {
                                $station = $this->get_loc_station();
                            }
                            $countries = $this->get_country_names();
                            $timezones = $this->get_timezones_js_array();
                            $error = 0;
                            $args = compact('station', 'countries', 'timezones', 'error', 'dashboard');
                            break;
                        case 'clientraw':
                            if ($id) {
                                $station = $this->get_station_information_by_guid($id);
                            }
                            else {
                                $station = $this->get_raw_station();
                            }
                            $countries = $this->get_country_names();
                            $timezones = $this->get_timezones_js_array();
                            $servertypes = $this->get_server_type_array();
                            $models = $this->get_models_array();
                            $error = 0;
                            $error_message = '';
                            $args = compact('station', 'countries', 'timezones', 'error', 'error_message', 'servertypes', 'models', 'dashboard');
                            break;
                        case 'pioupiou':
                            if ($id) {
                                $station = $this->get_station_information_by_guid($id);
                            }
                            else {
                                $station = $this->get_piou_station();
                            }
                            $countries = $this->get_country_names();
                            $timezones = $this->get_timezones_js_array();
                            $models = $this->get_models_array(array('Pioupiou'));
                            $error = 0;
                            $error_message = '';
                            $args = compact('station', 'countries', 'timezones', 'error', 'error_message', 'models', 'dashboard');
                            break;
                        case 'realtime':
                            if ($id) {
                                $station = $this->get_station_information_by_guid($id);
                            }
                            else {
                                $station = $this->get_real_station();
                            }
                            $countries = $this->get_country_names();
                            $timezones = $this->get_timezones_js_array();
                            $servertypes = $this->get_server_type_array();
                            $models = $this->get_models_array();
                            $error = 0;
                            $error_message = '';
                            $args = compact('station', 'countries', 'timezones', 'error', 'error_message', 'servertypes', 'models', 'dashboard');
                            break;
                        case 'weatherflow':
                            if ($id) {
                                $station = $this->get_station_information_by_guid($id);
                            }
                            else {
                                $station = $this->get_wflw_station();
                            }
                            $countries = $this->get_country_names();
                            $error = 0;
                            $error_message = '';
                            $args = compact('station', 'countries', 'error', 'error_message', 'dashboard');
                            break;
                        case 'thingspeak':
                            if ($id) {
                                $station = $this->get_station_information_by_guid($id);
                            }
                            else {
                                $station = $this->get_thsp_station();
                            }
                            $countries = $this->get_country_names();
                            $error = 0;
                            $error_message = '';
                            $args = compact('station', 'countries', 'error', 'error_message', 'dashboard');
                            break;
                        case 'weatherlink':
                            if ($id) {
                                $station = $this->get_station_information_by_guid($id);
                            }
                            else {
                                $station = $this->get_wlink_station();
                            }
                            $countries = $this->get_country_names();
                            $error = 0;
                            $error_message = '';
                            $args = compact('station', 'countries', 'error', 'error_message', 'dashboard');
                            break;
                        case 'stickertags':
                            if ($id) {
                                $station = $this->get_station_information_by_guid($id);
                            }
                            else {
                                $station = $this->get_txt_station();
                            }
                            $countries = $this->get_country_names();
                            $timezones = $this->get_timezones_js_array();
                            $servertypes = $this->get_server_type_array();
                            $models = $this->get_models_array();
                            $error = 0;
                            $error_message = '';
                            $args = compact('station', 'countries', 'timezones', 'error', 'error_message', 'servertypes', 'models', 'dashboard');
                            break;
                        case 'station':
                            $station = $this->get_station_information_by_guid($id);
                            $station['txt_location'] = $station['loc_city'] . ', ' . $this->get_country_name($station['loc_country_code']);
                            $station['txt_timezone'] = $this->output_timezone($station['loc_timezone']);
                            if ($station['oldest_data'] != '0000-00-00') {
                                $station['oldest_data_txt'] = __('Oldest data from', 'live-weather-station') . ' ' .$this->output_value($station['oldest_data'], 'oldest_data', false, false, 'NAMain', $station['loc_timezone']);
                                $station['oldest_data_diff_txt'] = self::get_positive_time_diff_from_mysql_utc($station['oldest_data']);
                            }
                            else {
                                $station['oldest_data_txt'] = false;
                            }
                            $error = array();
                            $args = compact('station', 'error');
                            break;
                        case 'modules':
                            DeviceManager::synchronize_modules();
                            $station = $this->get_station_information_by_guid($id);
                            $station['txt_location'] = $station['loc_city'] . ', ' . $this->get_country_name($station['loc_country_code']);
                            $station['txt_timezone'] = $this->output_timezone($station['loc_timezone']);
                            if ($station['oldest_data'] != '0000-00-00') {
                                $station['oldest_data_txt'] = __('Oldest data from', 'live-weather-station') . ' ' .$this->output_value($station['oldest_data'], 'oldest_data', false, false, 'NAMain', $station['loc_timezone']);
                                $station['oldest_data_diff_txt'] = self::get_positive_time_diff_from_mysql_utc($station['oldest_data']);
                            }
                            else {
                                $station['oldest_data_txt'] = false;
                            }
                            $station['module_detail'] = DeviceManager::get_modules_details($station['station_id']);
                            $error = array();
                            $args = compact('station', 'error');
                            break;
                        case 'data':
                            DeviceManager::synchronize_modules();
                            $station = $this->get_station_information_by_guid($id);
                            $station['txt_location'] = $station['loc_city'] . ', ' . $this->get_country_name($station['loc_country_code']);
                            $station['txt_timezone'] = $this->output_timezone($station['loc_timezone']);
                            if ($station['oldest_data'] != '0000-00-00') {
                                $station['oldest_data_txt'] = __('Oldest data from', 'live-weather-station') . ' ' .$this->output_value($station['oldest_data'], 'oldest_data', false, false, 'NAMain', $station['loc_timezone']);
                                $station['oldest_data_diff_txt'] = self::get_positive_time_diff_from_mysql_utc($station['oldest_data']);
                            }
                            else {
                                $station['oldest_data_txt'] = false;
                                $station['oldest_data'] = gmdate('Y-m-d');
                            }
                            $station['newest_data'] = gmdate('Y-m-d', time() - 86400);
                            $station['module_detail'] = DeviceManager::get_modules_details($station['station_id']);
                            $export_formats = self::_get_export_formats_array();
                            $import_formats = self::_get_import_formats_array(strtolower($this->get_service_name($station['station_type'])));
                            $ndjson = FS::get_valid(array('ndjson'));
                            $error = array();
                            $args = compact('station', 'error', 'export_formats', 'import_formats', 'ndjson');
                            break;
                        default:
                            $args = compact('dashboard');
                    }
                }
                if ($service != '' && ($tab == 'add' || $tab == 'add-edit' || $tab == 'edit') && $action == 'do') {
                    switch (strtolower($service)) {
                        case 'netatmo':
                            if (array_key_exists('add-netatmo', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $this->add_netatmo($id);
                                if ($dashboard) {
                                    $view = 'dashboard' ;
                                }
                            }
                            if (array_key_exists('add-netatmohc', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $this->add_netatmo($id, true);
                                if ($dashboard) {
                                    $view = 'dashboard' ;
                                }
                            }
                            break;
                        case 'bloomsky':
                            if (array_key_exists('add-bloomsky', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $this->add_bloomsky($id);
                                if ($dashboard) {
                                    $view = 'dashboard' ;
                                }
                            }
                            break;
                        case 'ambient':
                            if (array_key_exists('add-edit-ambient', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $this->add_ambient($id);
                                if ($dashboard) {
                                    $view = 'dashboard' ;
                                }
                            }
                            break;
                        case 'location':
                            if (array_key_exists('add-edit-loc', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $station = $this->add_loc();
                                $error = 0;
                                $countries = $this->get_country_names();
                                $timezones = $this->get_timezones_js_array();
                                if (array_key_exists('error', $station)) {
                                    $error = $station['error'];
                                    unset($station['error']);
                                }
                                if ($error == 0) {
                                    if ($dashboard) {
                                        $view = 'dashboard' ;
                                    }
                                }
                                else {
                                    $view = 'form-add-edit-location' ;
                                    $args = compact('station', 'countries', 'timezones', 'error', 'dashboard');
                                }
                            }
                            break;
                        case 'clientraw':
                            if (array_key_exists('add-edit-raw', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $station = $this->add_raw();
                                $error = 0;
                                $countries = $this->get_country_names();
                                $timezones = $this->get_timezones_js_array();
                                $servertypes = $this->get_server_type_array();
                                $models = $this->get_models_array();
                                if (array_key_exists('error', $station)) {
                                    $error = $station['error'];
                                    unset($station['error']);
                                }
                                if (array_key_exists('message', $station)) {
                                    $error_message = $station['message'];
                                    unset($station['message']);
                                }
                                if ($error == 0) {
                                    if ($dashboard) {
                                        $view = 'dashboard' ;
                                    }
                                }
                                else {
                                    $view = 'form-add-edit-clientraw' ;
                                    $args = compact('station', 'countries', 'timezones', 'error', 'error_message', 'servertypes', 'models', 'dashboard');
                                }
                            }
                            break;
                        case 'pioupiou':
                            if (array_key_exists('add-edit-piou', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $station = $this->add_piou();
                                $error = 0;
                                $countries = $this->get_country_names();
                                $timezones = $this->get_timezones_js_array();
                                $models = $this->get_models_array(array('Pioupiou'));
                                if (array_key_exists('error', $station)) {
                                    $error = $station['error'];
                                    unset($station['error']);
                                }
                                if (array_key_exists('message', $station)) {
                                    $error_message = $station['message'];
                                    unset($station['message']);
                                }
                                if ($error == 0) {
                                    if ($dashboard) {
                                        $view = 'dashboard' ;
                                    }
                                }
                                else {
                                    $view = 'form-add-edit-pioupiou' ;
                                    $args = compact('station', 'countries', 'timezones', 'error', 'error_message', 'models', 'dashboard');
                                }
                            }
                            break;
                        case 'realtime':
                            if (array_key_exists('add-edit-real', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $station = $this->add_real();
                                $error = 0;
                                $countries = $this->get_country_names();
                                $timezones = $this->get_timezones_js_array();
                                $servertypes = $this->get_server_type_array();
                                $models = $this->get_models_array();
                                if (array_key_exists('error', $station)) {
                                    $error = $station['error'];
                                    unset($station['error']);
                                }
                                if (array_key_exists('message', $station)) {
                                    $error_message = $station['message'];
                                    unset($station['message']);
                                }
                                if ($error == 0) {
                                    if ($dashboard) {
                                        $view = 'dashboard' ;
                                    }
                                }
                                else {
                                    $view = 'form-add-edit-realtime' ;
                                    $args = compact('station', 'countries', 'timezones', 'error', 'error_message', 'servertypes', 'models', 'dashboard');
                                }
                            }
                            break;
                        case 'weatherflow':
                            if (array_key_exists('add-edit-wflw', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $station = $this->add_wflw();
                                $error = 0;
                                $countries = $this->get_country_names();
                                if (array_key_exists('error', $station)) {
                                    $error = $station['error'];
                                    unset($station['error']);
                                }
                                if (array_key_exists('message', $station)) {
                                    $error_message = $station['message'];
                                    unset($station['message']);
                                }
                                if ($error == 0) {
                                    if ($dashboard) {
                                        $view = 'dashboard' ;
                                    }
                                }
                                else {
                                    $view = 'form-add-edit-weatherflow' ;
                                    $args = compact('station', 'countries', 'error', 'error_message', 'dashboard');
                                }
                            }
                            break;
                        case 'thingspeak':
                            if (array_key_exists('add-edit-thsp', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $station = $this->add_thsp();
                                $error = 0;
                                $countries = $this->get_country_names();
                                if (array_key_exists('error', $station)) {
                                    $error = $station['error'];
                                    unset($station['error']);
                                }
                                if (array_key_exists('message', $station)) {
                                    $error_message = $station['message'];
                                    unset($station['message']);
                                }
                                if ($error == 0) {
                                    if ($dashboard) {
                                        $view = 'dashboard' ;
                                    }
                                }
                                else {
                                    $view = 'form-add-edit-thingspeak' ;
                                    $args = compact('station', 'countries', 'error', 'error_message', 'dashboard');
                                }
                            }
                            break;
                        case 'weatherlink':
                            if (array_key_exists('add-edit-wlink', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $station = $this->add_wlink();
                                $error = 0;
                                $countries = $this->get_country_names();
                                if (array_key_exists('error', $station)) {
                                    $error = $station['error'];
                                    unset($station['error']);
                                }
                                if (array_key_exists('message', $station)) {
                                    $error_message = $station['message'];
                                    unset($station['message']);
                                }
                                if ($error == 0) {
                                    if ($dashboard) {
                                        $view = 'dashboard' ;
                                    }
                                }
                                else {
                                    $view = 'form-add-edit-weatherlink' ;
                                    $args = compact('station', 'countries', 'error', 'error_message', 'dashboard');
                                }
                            }
                            break;
                        case 'stickertags':
                            if (array_key_exists('add-edit-txt', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $station = $this->add_txt();
                                $error = 0;
                                $countries = $this->get_country_names();
                                $timezones = $this->get_timezones_js_array();
                                $servertypes = $this->get_server_type_array();
                                $models = $this->get_models_array();
                                if (array_key_exists('error', $station)) {
                                    $error = $station['error'];
                                    unset($station['error']);
                                }
                                if (array_key_exists('message', $station)) {
                                    $error_message = $station['message'];
                                    unset($station['message']);
                                }
                                if ($error == 0) {
                                    if ($dashboard) {
                                        $view = 'dashboard' ;
                                    }
                                }
                                else {
                                    $view = 'form-add-edit-stickertags' ;
                                    $args = compact('station', 'countries', 'timezones', 'error', 'error_message', 'servertypes', 'models', 'dashboard');
                                }
                            }
                            break;
                    }
                    DeviceManager::synchronize_modules();
                }
                if ($service == 'station' && $tab == 'delete' && $action == 'do') {
                    if (array_key_exists('delete-station', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                        $this->delete_station($id);
                    }
                }
                if ($action == 'subscribe') {
                    if (array_key_exists('subscribe-submit', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                        $this->subscribe_email($email);
                    }
                }
                break;
            case 'lws-settings':
                $view = 'settings';
                $args = array();
                switch ($action) {
                    case 'switch-simplified': $this->switch_simplified(); break;
                    case 'switch-extended': $this->switch_extended(); break;
                    case 'switch-metric': $this->switch_metric(); break;
                    case 'switch-imperial': $this->switch_imperial(); break;
                    case 'switch-full-translation': $this->switch_full_translation(); break;
                    case 'switch-partial-translation': $this->switch_partial_translation(); break;
                    case 'reset-dashboard': $this->reset_dashboard_meta(); break;
                    case 'reset-services': $this->reset_services_meta(); break;
                    case 'reset-stations': $this->reset_stations_meta(); break;
                    case 'reset-analytics': $this->reset_analytics_meta(); break;
                    case 'purge-data': $this->purge_data(); break;
                    case 'sync-data': $this->sync_data(); break;
                    case 'reset-cache': $this->reset_cache(); break;
                    case 'purge-log': $this->reset_log(); break;
                    case 'export-configuration': $this->export_configuration(); break;
                    case 'reset-cschemes': $this->reset_palette($id); break;
                    case 'form':
                        if ($service != '' && ($tab == 'add' || $tab == 'add-edit' || $tab == 'edit')) {
                            $view = $action . '-' . $tab . '-' . $service;
                        }
                        switch ($service) {
                            case 'palette': $subject = self::get_cscheme($id); break;
                            default: $subject =null;
                        }
                        $args = compact('subject');
                        break;
                    case 'do':
                        if ($service != '') {
                            if (array_key_exists('edit-palette', $_POST)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only: the called handler verifies its own nonce with wp_verify_nonce() before any change.
                                $this->save_palette();
                            }
                        }
                        break;
                    default: $this->check_options();
                }
                break;
            case 'lws-scheduler':
                $view = 'list-table-tasks';
                $args = array();
                switch ($action) {
                    case 'cron-force': $this->cron_reschedule(true); break;
                    case 'cron-reschedule': $this->cron_reschedule(); break;
                    case 'relaunch-watchdog': $this->relaunch_watchdog(); break;
                }
                break;
            case 'lws-requirements':
                $view = 'requirements';
                break;
            case 'lws-analytics':
                $view = 'analytics';
                break;
            default:
                $view = 'dashboard';
                break;
        }
        if ($view != 'dashboard' && $view != 'station' && $view != 'map') {
            $this->lws_view_admin_page($view, $args);
        }
        elseif ($view === 'station') {
            $this->_station->get();
        }
        elseif ($view === 'dashboard') {
            $this->_dashboard->get();
        }
        elseif ($view === 'map') {
            $this->_map->get();
        }
    }

    /**
     * Tell if the request targets an existing station that does not exist.
     *
     * The 'add a new station' forms (empty id or 0) and the views which do not target a station are never concerned.
     *
     * @param string $action The action of the request.
     * @param string $tab The tab of the request.
     * @param string $service The service of the request.
     * @param string $id The raw station id of the request.
     * @return boolean True if the request must be replaced by the "unknown station" message.
     * @since 4.0.0
     */
    protected function station_request_needs_unknown_station_notice($action, $tab, $service, $id) {
        $service = strtolower($service);
        $targeted = false;
        if ($action == 'manage' && $service == 'station' && ($tab == 'edit' || $tab == 'view')) {
            $targeted = true;
        }
        elseif ($action == 'shortcode' && in_array($tab, array('current', 'daily', 'yearly', 'climat'), true)) {
            $targeted = true;
        }
        elseif ($action == 'form' && $service != '' && $tab != '') {
            // Forms to add a new station have no id (or 0); every other form needs an existing station.
            $targeted = in_array($service, array('station', 'modules', 'data'), true) || ($id !== '' && $id !== '0');
        }
        elseif ($action == 'do' && $service == 'station' && $tab == 'delete') {
            $targeted = ($id !== '' && $id !== '0');
        }
        if (!$targeted) {
            return false;
        }
        return (self::get_existing_station_guid($id) === 0);
    }

    /**
     * Show the "unknown station" message with a link back to the stations list.
     *
     * @since 4.0.0
     */
    protected function lws_view_unknown_station() {
        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Station', 'live-weather-station') . '</h1>';
        live_weather_station_admin_header_end();
        echo '<div class="notice notice-error"><p>' . esc_html__('This station does not exist.', 'live-weather-station') . '</p></div>';
        echo '<p><a class="button button-primary" href="' . esc_url(live_weather_station_get_admin_page_url('lws-stations')) . '">' . esc_html__('Back to the stations list', 'live-weather-station') . '</a></p>';
        echo '</div>';
    }

    /**
     * Load the named partial with its values.
     *
     * @param string $name The name of the partial to load.
     * @param array $args The values to pass to the view.
     * @since 3.0.0
     */
    protected function lws_view_admin_page($name, array $args = array()) {
        foreach ($args as $key => $val) {
            $$key = $val;
        }
        if (!preg_match('/^[A-Za-z0-9_-]+$/', (string)$name)) {
            $name = '404';
        }
        $n = explode('-', $name);
        $f = '';
        if (count($n) > 0) {
            foreach ($n as $s) {
                $f .= ucfirst($s);
            }
        }
        $s = $f;
        $f = LIVE_WEATHER_STATION_ADMIN_DIR.'partials/'.$f.'.php';
        // The forms can be requested directly (action=form&tab=&service=) from any admin page, with or without their data.
        if (strpos($name, 'form-') === 0) {
            if (!isset($dashboard)) {
                $dashboard = false;
            }
            if (!isset($subject)) {
                $subject = null;
            }
            $needs_station = array('form-add-edit-ambient', 'form-add-edit-clientraw', 'form-add-edit-location', 'form-add-edit-pioupiou', 'form-add-edit-realtime', 'form-add-edit-stickertags', 'form-add-edit-thingspeak', 'form-add-edit-weatherflow', 'form-add-edit-weatherlink', 'form-delete-station', 'form-export-data', 'form-import-data', 'form-manage-modules');
            if (in_array($name, $needs_station, true) && (!isset($station) || !is_array($station) || !isset($station['guid']))) {
                $f = LIVE_WEATHER_STATION_ADMIN_DIR.'partials/404.php';
            }
        }
        if (file_exists($f)) {
            wp_dequeue_script('media-upload');
            include($f);
        }
        else {
            include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/404.php');
            Logger::error('Security', null, null, null, null, null, null, 'An attempt was made to load an admin view which does not exists: ' . $s . '.');
        }
    }

    /**
     * Switch to simplified mode.
     *
     * @since 3.0.0
     */
    private function switch_simplified() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            wp_die(esc_html__('You do not have sufficient permissions to switch mode.', 'live-weather-station'));
        }
        
        if( isset($_GET['lwssettingsswitchsimplifiednonce']) && wp_verify_nonce( sanitize_text_field(wp_unslash($_GET['lwssettingsswitchsimplifiednonce'])), 'lwssettingsswitchsimplifiednonce') ) {
            update_option('live_weather_station_advanced_mode', 0);
            add_settings_error('lws_nonce_success', 200, sprintf(/* translators: %s: name of the plugin */ __('%s now runs in simplified mode.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME), 'updated');
            Logger::info($this->service, null, null, null, null, null, 0, 'Weather Station now runs in simplified mode.');
        } else {
            wp_die(esc_html__('The security token is missing or has expired. Please reload the page and try again.', 'live-weather-station'), '', array('response' => 403));
        }
    }

    /**
     * Switch to extended mode.
     *
     * @since 3.0.0
     */
    private function switch_extended() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            wp_die(esc_html__('You do not have sufficient permissions to switch mode.', 'live-weather-station'));
        }
        
        if( isset($_GET['lwssettingsswitchextendednonce']) && wp_verify_nonce( sanitize_text_field(wp_unslash($_GET['lwssettingsswitchextendednonce'])), 'lwssettingsswitchextendednonce') ) {
            update_option('live_weather_station_advanced_mode', 1);
            add_settings_error('lws_nonce_success', 200, sprintf(/* translators: %s: name of the plugin */ __('%s now runs in extended mode.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME), 'updated');
            Logger::info($this->service, null, null, null, null, null, 0, 'Weather Station now runs in extended mode.');
        } else {
            wp_die(esc_html__('The security token is missing or has expired. Please reload the page and try again.', 'live-weather-station'), '', array('response' => 403));
        }
    }

    /**
     * Switch to metric mode.
     *
     * @since 3.0.0
     */
    private function switch_metric() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            wp_die(esc_html__('You do not have sufficient permissions to switch mode.', 'live-weather-station'));
        }
        
        if( isset($_GET['lwssettingsswitchmetricnonce']) && wp_verify_nonce( sanitize_text_field(wp_unslash($_GET['lwssettingsswitchmetricnonce'])), 'lwssettingsswitchmetricnonce') ) {
            self::switch_to_metric();
            add_settings_error('lws_nonce_success', 200, sprintf(/* translators: %s: name of the plugin */ __('%s now displays its data in the metric system.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME), 'updated');
            Logger::info($this->service, null, null, null, null, null, 0, 'Weather Station now displays its data in the metric system.');
        } else {
            wp_die(esc_html__('The security token is missing or has expired. Please reload the page and try again.', 'live-weather-station'), '', array('response' => 403));
        }
    }

    /**
     * Switch to imperial mode.
     *
     * @since 3.0.0
     */
    private function switch_imperial() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            wp_die(esc_html__('You do not have sufficient permissions to switch mode.', 'live-weather-station'));
        }
        
        if( isset($_GET['lwssettingsswitchimperialnonce']) && wp_verify_nonce( sanitize_text_field(wp_unslash($_GET['lwssettingsswitchimperialnonce'])), 'lwssettingsswitchimperialnonce' ) ) {
            self::switch_to_imperial();
            add_settings_error('lws_nonce_success', 200, sprintf(/* translators: %s: name of the plugin */ __('%s now displays its data in the imperial system.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME), 'updated');
            Logger::info($this->service, null, null, null, null, null, 0, 'Weather Station now displays its data in the imperial system.');
        } else {
            wp_die(esc_html__('The security token is missing or has expired. Please reload the page and try again.', 'live-weather-station'), '', array('response' => 403));
        }
    }

    /**
     * Switch to full translation only.
     *
     * @since 3.0.0
     */
    private function switch_full_translation() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            wp_die(esc_html__('You do not have sufficient permissions to switch translation mode.', 'live-weather-station'));
        }
        
        if( isset($_GET['lwssettingsswitchfulltranslationnonce']) && wp_verify_nonce( sanitize_text_field(wp_unslash($_GET['lwssettingsswitchfulltranslationnonce'])), 'lwssettingsswitchfulltranslationnonce' ) ) {
            update_option('live_weather_station_partial_translation', 0);
            $i18n = new Intl();
            $i18n->delete_mo_files();
            add_settings_error('lws_nonce_success', 200, sprintf(/* translators: %s: name of the plugin */ __('%s no longer uses partial translations.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME), 'updated');
            Logger::info($this->service, null, null, null, null, null, 0, 'Weather Station no longer uses partial translations.');
        } else {
            wp_die(esc_html__('The security token is missing or has expired. Please reload the page and try again.', 'live-weather-station'), '', array('response' => 403));
        }
    }

    /**
     * Switch to partial translation.
     *
     * @since 3.0.0
     */
    private function switch_partial_translation() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            wp_die(esc_html__('You do not have sufficient permissions to switch translation mode.', 'live-weather-station'));
        }
        
        if( isset($_GET['lwssettingsswitchpartialtranslationnonce']) && wp_verify_nonce( sanitize_text_field(wp_unslash($_GET['lwssettingsswitchpartialtranslationnonce'])), 'lwssettingsswitchpartialtranslationnonce' ) ) {
            update_option('live_weather_station_partial_translation', 1);
            $i18n = new Intl();
            $i18n->cron_run(true);
            add_settings_error('lws_nonce_success', 200, sprintf(/* translators: %s: name of the plugin */ __('%s now uses a partial translation.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME), 'updated');
            Logger::info($this->service, null, null, null, null, null, 0, 'Weather Station now uses a partial translation.');
        } else {
            wp_die(esc_html__('The security token is missing or has expired. Please reload the page and try again.', 'live-weather-station'), '', array('response' => 403));
        }
    }

    /**
     * Reset dashboard meta for current user.
     *
     * @since 3.0.0
     */
    private function reset_dashboard_meta() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to reset dashboard.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to reset dashboard.');
            return;
        }
        
        $nonce_verified = false;
        if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'reset-dashboard')) {
            $nonce_verified = true;
        }
        
        if (!$nonce_verified) {
            add_settings_error('lws_nonce_error', 403, __('Unable to reset dashboard. Security token is missing or invalid.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a dashboard reset request.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely reset dashboard.');
            return;
        }
        
        $this->clean_usermeta('lws-dashboard');
        update_user_meta(get_current_user_id(), 'show_lws_welcome_panel', true);
        add_settings_error('lws_nonce_success', 200, __('Dashboard view has been reset to defaults.', 'live-weather-station'), 'updated');
        Logger::info($this->service, null, null, null, null, null, 0, 'Dashboard view has been reset to defaults.');
    }

    /**
     * Reset dashboard meta for current user.
     *
     * @since 3.0.0
     */
    private function reset_analytics_meta() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to reset analytics.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to reset analytics.');
            return;
        }
        
        $nonce_verified = false;
        if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'reset-analytics')) {
            $nonce_verified = true;
        }
        
        if (!$nonce_verified) {
            add_settings_error('lws_nonce_error', 403, __('Unable to reset analytics. Security token is missing or invalid.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in an analytics reset request.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely reset analytics.');
            return;
        }
        
        $this->clean_usermeta('lws-analytics');
        add_settings_error('lws_nonce_success', 200, __('Analytics view has been reset to defaults.', 'live-weather-station'), 'updated');
        Logger::info($this->service, null, null, null, null, null, 0, 'Analytics view has been reset to defaults.');
    }

    /**
     * Reset services meta for current user.
     *
     * @since 3.0.0
     */
    private function reset_services_meta() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to reset services.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to reset services.');
            return;
        }
        
        $nonce_verified = false;
        if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'reset-services')) {
            $nonce_verified = true;
        }
        
        if (!$nonce_verified) {
            add_settings_error('lws_nonce_error', 403, __('Unable to reset services. Security token is missing or invalid.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a services reset request.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely reset services.');
            return;
        }
        
        $this->clean_usermeta('lws-settings');
        add_settings_error('lws_nonce_success', 200, __('Services view has been reset to defaults.', 'live-weather-station'), 'updated');
        Logger::info($this->service, null, null, null, null, null, 0, 'Services view have been reset to defaults.');
    }

    /**
     * Reset stations meta for current user.
     *
     * @since 3.0.0
     */
    private function reset_stations_meta() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to reset stations.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to reset stations.');
            return;
        }
        
        $nonce_verified = false;
        if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'reset-stations')) {
            $nonce_verified = true;
        }
        
        if (!$nonce_verified) {
            add_settings_error('lws_nonce_error', 403, __('Unable to reset stations. Security token is missing or invalid.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a stations reset request.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely reset stations.');
            return;
        }
        
        $this->clean_usermeta('lws-station');
        add_settings_error('lws_nonce_success', 200, __('Stations views have been reset to defaults.', 'live-weather-station'), 'updated');
        Logger::info($this->service, null, null, null, null, null, 0, 'Stations views have been reset to defaults.');
    }

    /**
     * Purge data table.
     * @param boolean $auto Optional. The message to display.
     *
     * @since 3.0.0
     */
    private function purge_data($auto=false) {
        if (!$auto) {
            // Check user capabilities
            if (!current_user_can($this->get_manage_options_cap())) {
                add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to purge data.', 'live-weather-station'), 'error');
                Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to purge data.');
                return;
            }
            
            // Verify nonce for purge-data action
            $nonce_verified = false;
            if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'purge-data')) {
                $nonce_verified = true;
            }
            
            if (!$nonce_verified) {
                add_settings_error('lws_nonce_error', 403, __('Unable to purge data. Security token is missing or invalid.', 'live-weather-station'), 'error');
                Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a data purge request.');
                Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely purge data.');
                return;
            }
        }
        
        self::truncate_data_table();
        if (!$auto) {
            add_settings_error('lws_nonce_success', 200, __('All stations data have been purged.', 'live-weather-station'), 'updated');
            Logger::notice($this->service, null, null, null, null, null, 0, 'Data table has been truncated.');
        }
        else {
            Logger::notice('Updater', null, null, null, null, null, 0, 'Data table has been truncated.');
        }
    }

    /**
     * Repopulate data table.
     * @param boolean $auto Optional. The message to display.
     *
     * @since 3.0.0
     */
    private function sync_data($auto=false) {
        if (!$auto) {
            // Check user capabilities
            if (!current_user_can($this->get_manage_options_cap())) {
                add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to sync data.', 'live-weather-station'), 'error');
                Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to sync data.');
                return;
            }
            
            // Verify nonce for sync-data action
            $nonce_verified = false;
            if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'sync-data')) {
                $nonce_verified = true;
            }
            
            if (!$nonce_verified) {
                add_settings_error('lws_nonce_error', 403, __('Unable to sync data. Security token is missing or invalid.', 'live-weather-station'), 'error');
                Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a data sync request.');
                Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely sync data.');
                return;
            }
        }
        
        // Capability and nonce of the sync action are already verified: purge without re-verifying another nonce.
        $this->purge_data(true);
        $this->get_all();
        if (!$auto) {
            add_settings_error('lws_nonce_success', 200, __('All stations have been resynchronized.', 'live-weather-station'), 'updated');
            Logger::notice($this->service, null, null, null, null, null, 0, 'All stations have been resynchronized.');
        }
        else {
            Logger::notice('Updater', null, null, null, null, null, 0, 'All stations have been resynchronized.');
        }
    }

    /**
     * Reset cache.
     *
     * @since 3.2.0
     */
    private function reset_cache() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to reset cache.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to reset cache.');
            return;
        }
        
        $nonce_verified = false;
        if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'reset-cache')) {
            $nonce_verified = true;
        }
        
        if (!$nonce_verified) {
            add_settings_error('lws_nonce_error', 403, __('Unable to reset cache. Security token is missing or invalid.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a cache reset request.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely reset cache.');
            return;
        }
        
        Cache::reset();
        add_settings_error('lws_nonce_success', 200, sprintf(/* translators: %s: name of the item that has been reset, for example "Cache" */ __('%s has been reset.', 'live-weather-station'), __('Cache', 'live-weather-station')), 'updated');
    }

    /**
     * Reset events log.
     *
     * @since 3.2.0
     */
    private function reset_log() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to reset log.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to reset log.');
            return;
        }
        
        $nonce_verified = false;
        if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'reset-log')) {
            $nonce_verified = true;
        }
        
        if (!$nonce_verified) {
            add_settings_error('lws_nonce_error', 403, __('Unable to reset log. Security token is missing or invalid.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a log reset request.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely reset log.');
            return;
        }
        
        Cache::flush_backend(false);
        Logger::reset();
        add_settings_error('lws_nonce_success', 200, sprintf(/* translators: %s: name of the item that has been reset, for example "Cache" */ __('%s has been reset.', 'live-weather-station'), __('Events log', 'live-weather-station')), 'updated');
    }

    /**
     * Launch an export of configuration.
     *
     * @since 3.8.0
     */
    private function export_configuration() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to export configuration.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to export configuration.');
            return;
        }
        
        // The export with credentials has its own token: a link of the simple export can not be turned into it.
        $include_credentials = (isset($_GET['include-credentials']) && is_string($_GET['include-credentials']) && wp_unslash($_GET['include-credentials']) === '1');
        $nonce_verified = false;
        if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), $include_credentials ? 'export-configuration-credentials' : 'export-configuration')) {
            $nonce_verified = true;
        }
        
        if (!$nonce_verified) {
            add_settings_error('lws_nonce_error', 403, __('Unable to export configuration. Security token is missing or invalid.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a configuration export request.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely export configuration.');
            return;
        }
        
        // Credentials are excluded from the export unless explicitly requested, with the token of that export.
        ProcessManager::register('ConfigurationExporter', array('include_credentials' => $include_credentials));
        $message = __('Configuration export has been launched. You will be notified by email of the end of treatment.', 'live-weather-station');
        add_settings_error('lws_nonce_success', 200, $message, 'updated');
        Logger::notice('Export Manager', null, null, null, null, null, null, 'Configuration export launched' . ($include_credentials ? ' (with credentials).' : '.'));
    }

    /**
     * Force a immediate execution of e scheduled task.
     *
     * @param boolean $exec Optional. Force execution of the task after reschedule.
     *
     * @since 3.2.0
     */
    private function cron_reschedule($exec=false) {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to reschedule cron tasks.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to reschedule cron.');
            return;
        }
        
        $nonce_verified = false;
        if (isset($_GET['_wpnonce'])) {
            $nonce_action = $exec ? 'cron-force' : 'cron-reschedule';
            if (wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), $nonce_action)) {
                $nonce_verified = true;
            }
        }
        
        if (!$nonce_verified) {
            add_settings_error('lws_nonce_error', 403, __('This action is not allowed. Security token is missing or invalid.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a cron reschedule request.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely reschedule cron.');
            return;
        }
        
        $done = false;
        $hook = '';
        $op = 'reschedule';
        if ($exec) {
            $op = 'reschedule & execute';
        }
        if (array_key_exists('hook', $_GET)) {
            $hook = sanitize_text_field(wp_unslash($_GET['hook']));
        }
        $name = self::get_cron_name($hook);
        if (self::is_legitimate_cron($hook)) {
           if ($exec) {
               $done = self::force_and_reschedule_cron($hook, 'Backend');
           }
           else {
               $done = self::reschedule_cron($hook, 'Backend');
           }

        }
        if ($done) {
            if ($op == 'reschedule') {
                add_settings_error('lws_nonce_success', 200, sprintf(/* translators: %s: name of the scheduled task */ __('The task %s has been rescheduled.', 'live-weather-station'), '<em>'.esc_html($name).'</em>'), 'updated');
            }
            else {
                add_settings_error('lws_nonce_success', 200, sprintf(/* translators: %s: name of the scheduled task */ __('The task %s has been executed.', 'live-weather-station'), '<em>'.esc_html($name).'</em>'), 'updated');
            }
            Logger::info('Backend', null, null, null, null, null, null, sprintf('The operation "%s" has been done for the task named "%s".', $op, $name));
        }
        else {
            add_settings_error('lws_nonce_error', 200, __('This action is not allowed.', 'live-weather-station'), 'error');
            Logger::error('Security', null, null, null, null, null, null, sprintf('An attempt to force an out-of-scope scheduled task was done. The request was not satisfied by %s for security reason. The name of the hook was "%s". The request was "%s".', LIVE_WEATHER_STATION_PLUGIN_NAME, $hook, $op));
        }
    }

    /**
     * Relaunch the watchdog.
     *
     * @since 3.2.0
     */
    private function relaunch_watchdog() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to relaunch watchdog.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to relaunch watchdog.');
            return;
        }
        
        $nonce_verified = false;
        if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'relaunch-watchdog')) {
            $nonce_verified = true;
        }
        
        if (!$nonce_verified) {
            add_settings_error('lws_nonce_error', 403, __('Unable to relaunch watchdog. Security token is missing or invalid.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a watchdog relaunch request.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely relaunch watchdog.');
            return;
        }
        
        Watchdog::restart();
        add_settings_error('lws_nonce_success', 200, __('The watchdog was successfully restarted.', 'live-weather-station').'<br/>'.__('Please wait a few minutes for all the tasks to be rescheduled.', 'live-weather-station'), 'updated');
    }

    /**
     * Reset a custom palette.
     *
     * @param string $id The palette id;
     * @since 3.6.0
     */
    private function reset_palette($id) {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to reset palette.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to reset palette.');
            return;
        }
        
        $nonce_verified = false;
        if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'reset-cschemes')) {
            $nonce_verified = true;
        }
        
        if (!$nonce_verified) {
            add_settings_error('lws_nonce_error', 403, __('Unable to reset palette. Security token is missing or invalid.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a palette reset request.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely reset palette.');
            return;
        }
        
        self::init_cschemes_options($id);
        add_settings_error('lws_nonce_success', 200, __('Custom palette has been reset to defaults.', 'live-weather-station'), 'updated');
        Logger::info($this->service, null, null, null, null, null, 0, 'Custom palette has been reset to defaults.');
    }

    /**
     * Reset a custom palette.
     *
     * @since 3.6.0
     */
    private function save_palette() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to save palette.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to save palette.');
            return;
        }
        
        $sec = false;
        if (array_key_exists('_wpnonce', $_POST)) {
            $sec = wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'edit-palette');
        }
        if ($sec) {
            $id = '';
            if (array_key_exists('id', $_POST)) {
                $id = sanitize_text_field(wp_unslash($_POST['id']));
            }
            $name = '';
            if (array_key_exists('palette_name', $_POST)) {
                $name = sanitize_text_field(wp_unslash($_POST['palette_name']));
            }
            $colors = self::get_cschemes_palette($id);
            for ($i=0 ; $i<8 ; $i++) {
                if (array_key_exists('color_'.$i, $_POST)) {
                    $c = sanitize_hex_color_no_hash(str_replace('#', '', sanitize_text_field(wp_unslash($_POST['color_'.$i]))));
                    if (!empty($c)) {
                        $colors[$i] = $c;
                    }
                }
            }
            self::update_cscheme($id, array('name' => $name, 'colors' => $colors));
            add_settings_error('lws_nonce_success', 200, __('Custom palette has been correctly updated.', 'live-weather-station'), 'updated');
            Logger::info($this->service, null, null, null, null, null, 0, 'Custom palette has been correctly updated.');
        }
        else {
            add_settings_error('lws_nonce_error', 403, __('Custom palette has not been updated. Please try again.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely update a palette.');
        }
    }

    /**
     * Switch to imperial mode.
     *
     * @since 3.0.0
     */
    private function manage_connection() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to manage connections.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to manage connections.');
            return;
        }
        
        $service = '';
        if (array_key_exists('service', $_POST)) {
            $service = sanitize_text_field(wp_unslash($_POST['service']));
        }
        $action = '';
        if (array_key_exists('connect', $_POST)) {
            $action = 'connect';
        }
        if (array_key_exists('disconnect', $_POST)) {
            $action = 'disconnect';
        }
        if (array_key_exists('reconnect', $_POST)) {
            $action = 'reconnect';
        }
        $apikey = '';
        if (array_key_exists('apikey', $_POST)) {
            $apikey = sanitize_text_field(wp_unslash($_POST['apikey']));
        }
        $key = '';
        if (array_key_exists('key', $_POST)) {
            $key = sanitize_text_field(wp_unslash($_POST['key']));
        }
        $plan = '';
        if (array_key_exists('plan', $_POST)) {
            $plan = sanitize_text_field(wp_unslash($_POST['plan']));
        }
        $tiles_key = '';
        if (array_key_exists('tiles_key', $_POST)) {
            $tiles_key = sanitize_text_field(wp_unslash($_POST['tiles_key']));
        }
        $result = false;
        $sec = false;
        // The nonce must be the one of the requested service, not the one of any service.
        if (in_array($service, $this->services, true) && array_key_exists('_wpnonce', $_POST) && is_string($_POST['_wpnonce'])) {
            $sec = wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), $service);
        }
        if ($sec) {
            if ($action == 'connect') {
                $s = __('Unknown service.', 'live-weather-station');
                if ($service == 'Bloomsky') {
                    if ($apikey == '') {
                        $s = __('the API key can not be empty', 'live-weather-station');
                    }
                    else {
                        $s = $this->connect_bloomsky($apikey);
                    }
                }
                if ($service == 'Ambient') {
                    if ($apikey == '') {
                        $s = __('the API key can not be empty', 'live-weather-station');
                    }
                    else {
                        // The application key of the site: a new connection needs one (the shared key shipped with the plugin
                        // only keeps serving the sites connected with it before 4.0.0, until 4.1.0).
                        $application_key = '';
                        if (array_key_exists('application_key', $_POST) && is_string($_POST['application_key'])) {
                            $application_key = sanitize_text_field(wp_unslash($_POST['application_key']));
                        }
                        $has_key = ($application_key !== '')
                            || ((string)get_option('live_weather_station_ambient_application_key', '') !== '')
                            || (live_weather_station_credential_from_config('live_weather_station_ambient_application_key') !== null);
                        if (!$has_key) {
                            $s = __('the application key can not be empty', 'live-weather-station');
                        }
                        else {
                            // The client reads the key from the option: the new one is set for the test only, and the
                            // previous one comes back if the connection is refused (a wrong key never erases a working one).
                            $previous_key = get_option('live_weather_station_ambient_application_key', false);
                            if ($application_key !== '') {
                                update_option('live_weather_station_ambient_application_key', $application_key);
                            }
                            $s = $this->connect_ambient($apikey);
                            if ($s != '' && $application_key !== '') {
                                if ($previous_key === false || $previous_key === '') {
                                    delete_option('live_weather_station_ambient_application_key');
                                }
                                else {
                                    update_option('live_weather_station_ambient_application_key', $previous_key);
                                }
                            }
                        }
                    }
                }
                if ($service == 'OpenWeatherMap') {
                    if ($key == '') {
                        $s = __('the API key can not be empty', 'live-weather-station');
                    }
                    else {
                        $s = $this->connect_owm($key, $plan);
                        // The key of the maps is sent to the visitors: it is set apart from the key of the collection.
                        if ($s === '' && live_weather_station_credential_from_config('live_weather_station_owm_tiles_apikey') === null) {
                            update_option('live_weather_station_owm_tiles_apikey', $tiles_key, false);
                        }
                    }
                }
                if ($service == 'Windy') {
                    if ($key == '') {
                        $s = __('the API key can not be empty', 'live-weather-station');
                    }
                    else {
                        $s = $this->connect_windy($key, $plan);
                    }
                }
                if ($service == 'Thunderforest') {
                    if ($key == '') {
                        $s = __('the API key can not be empty', 'live-weather-station');
                    }
                    else {
                        $s = $this->connect_thunderforest($key, $plan);
                    }
                }
                if ($service == 'Mapbox') {
                    if ($key == '') {
                        $s = __('the API key can not be empty', 'live-weather-station');
                    }
                    else {
                        $s = $this->connect_mapbox($key, $plan);
                    }
                }
                if ($service == 'Maptiler') {
                    if ($key == '') {
                        $s = __('the API key can not be empty', 'live-weather-station');
                    }
                    else {
                        $s = $this->connect_maptiler($key, $plan);
                    }
                }
                if ($service == 'Stadia') {
                    if ($key == '') {
                        $s = __('the API key can not be empty', 'live-weather-station');
                    }
                    else {
                        $s = $this->connect_stadia($key);
                    }
                }
                if ($s == '') {
                    $message = /* translators: 1: name of the plugin, 2: name of the service */ __('%1$s is now connected to %2$s.', 'live-weather-station');
                    $message = sprintf($message, LIVE_WEATHER_STATION_PLUGIN_NAME, '<em>' . esc_html($service) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::info($this->service, null, null, null, null, null, 0, 'Connection to '. $service . ' has been correctly done by an admin.');
                }
                else {
                    $message = /* translators: 1: name of the plugin, 2: name of the service */ __('Unable to connect %1$s to %2$s. Please try again.', 'live-weather-station');
                    $message = sprintf($message, LIVE_WEATHER_STATION_PLUGIN_NAME, '<em>' . esc_html($service) . '</em>');
                    $message .= '<br/>' . /* translators: %s: error message returned by the service */ __('The error message is "%s".', 'live-weather-station');
                    $message = sprintf($message, '<em>' . esc_html($s) . '</em>');
                    add_settings_error('lws_nonce_error', 200, $message, 'error');
                    Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to correctly connect ' . LIVE_WEATHER_STATION_PLUGIN_NAME . ' to '. $service . '.');
                }
            }
            if ($action == 'disconnect') {
                if ($service == 'Netatmo') {
                    $this->disconnect_netatmo();
                    $result = true;
                }
                if ($service == 'NetatmoHC') {
                    $this->disconnect_netatmohc();
                    $result = true;
                }
                if ($service == 'OpenWeatherMap') {
                    $this->disconnect_owm();
                    $result = true;
                }
                if ($service == 'WeatherUnderground') {
                    $this->disconnect_wug();
                    $result = true;
                }
                if ($service == 'Windy') {
                    $this->disconnect_windy();
                    $result = true;
                }
                if ($service == 'Thunderforest') {
                    $this->disconnect_thunderforest();
                    $result = true;
                }
                if ($service == 'Mapbox') {
                    $this->disconnect_mapbox();
                    $result = true;
                }
                if ($service == 'Maptiler') {
                    $this->disconnect_maptiler();
                    $result = true;
                }
                if ($service == 'Stadia') {
                    $this->disconnect_stadia();
                    $result = true;
                }
                if ($service == 'Bloomsky') {
                    $this->disconnect_bloomsky();
                    $result = true;
                }
                if ($service == 'Ambient') {
                    $this->disconnect_ambient();
                    $result = true;
                }
                if ($result) {
                    $message = /* translators: 1: name of the plugin, 2: name of the service */ __('%1$s is now disconnected from %2$s.', 'live-weather-station');
                    $message = sprintf($message, LIVE_WEATHER_STATION_PLUGIN_NAME, '<em>' . esc_html($service) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::info($this->service, null, null, null, null, null, 0, 'Disconnection from '. $service . ' has been correctly done by an admin.');
                }
                else {
                    $message = /* translators: 1: name of the plugin, 2: name of the service */ __('Unable to disconnect %1$s from %2$s. Please try again.', 'live-weather-station');
                    $message = sprintf($message, LIVE_WEATHER_STATION_PLUGIN_NAME, '<em>' . esc_html($service) . '</em>');
                    add_settings_error('lws_nonce_error', 200, $message, 'error');
                    Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to correctly disconnect ' . LIVE_WEATHER_STATION_PLUGIN_NAME . ' from '. $service . '.');
                }
            }
            if ($action == 'reconnect') {
                if ($service == 'Netatmo') {
                    $this->disconnect_netatmo(false);
                    $result = true;
                }
                if ($service == 'NetatmoHC') {
                    $this->disconnect_netatmohc(false);
                    $result = true;
                }
                if ($service == 'OpenWeatherMap') {
                    $this->disconnect_owm(false);
                    $result = true;
                }
                if ($service == 'WeatherUnderground') {
                    $this->disconnect_wug(false);
                    $result = true;
                }
                if ($service == 'Windy') {
                    $this->disconnect_windy();
                    $result = true;
                }
                if ($service == 'Thunderforest') {
                    $this->disconnect_thunderforest();
                    $result = true;
                }
                if ($service == 'Mapbox') {
                    $this->disconnect_mapbox();
                    $result = true;
                }
                if ($service == 'Maptiler') {
                    $this->disconnect_maptiler();
                    $result = true;
                }
                if ($service == 'Stadia') {
                    $this->disconnect_stadia();
                    $result = true;
                }
                if ($service == 'Bloomsky') {
                    $this->disconnect_bloomsky(false);
                    $result = true;
                }
                if ($service == 'Ambient') {
                    $this->disconnect_ambient(false);
                    $result = true;
                }
                if ($result) {
                    $message = /* translators: 1: name of the plugin, 2: name of the service */ __('%1$s is now disconnected from %2$s.', 'live-weather-station');
                    $message .= ' ' . __('You can set your new credentials.', 'live-weather-station');
                    $message = sprintf($message, LIVE_WEATHER_STATION_PLUGIN_NAME, '<em>' . esc_html($service) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::info($this->service, null, null, null, null, null, 0, 'Disconnection from '. $service . ' has been correctly done by an admin.');
                }
                else {
                    $message = /* translators: 1: name of the plugin, 2: name of the service */ __('Unable to disconnect %1$s from %2$s. Please try again.', 'live-weather-station');
                    $message = sprintf($message, LIVE_WEATHER_STATION_PLUGIN_NAME, '<em>' . esc_html($service) . '</em>');
                    add_settings_error('lws_nonce_error', 200, $message, 'error');
                    Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to correctly disconnect ' . LIVE_WEATHER_STATION_PLUGIN_NAME . ' from '. $service . '.');
                }
            }
        }
        else {
            $message = /* translators: %s: name of the service */ __('Connection to %s has not been updated. Please try again.', 'live-weather-station');
            $message = sprintf($message, '<em>' . esc_html($service) . '</em>');
            add_settings_error('lws_nonce_error', 403, $message, 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely update connection to '. $service . ' service.');
        }
    }

    /**
     * Subscribe to the newsletter.
     *
     * @param string $email The email to subscribe.
     * @since 3.0.0
     */
    protected function subscribe_email($email) {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to subscribe.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to subscribe to newsletter.');
            return;
        }

        if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'subscribe') && is_email($email)) {
            $subscribed = new Subscription($email);
            if ($subscribed->is_done()) {
                $message = /* translators: 1: email address, 2: name of the plugin */ __('An email has been sent to %1$s to confirm subscription to %2$s news.', 'live-weather-station');
                $message = sprintf($message, '<em>' . esc_html($email) . '</em>', LIVE_WEATHER_STATION_PLUGIN_NAME);
                add_settings_error('lws_nonce_success', 200, $message, 'updated');
            }
            else {
                $message = /* translators: 1: email address, 2: name of the plugin */ __('Unable to subscribe the email %1$s to %2$s news.', 'live-weather-station');
                $message = sprintf($message, '<em>' . esc_html($email) . '</em>', LIVE_WEATHER_STATION_PLUGIN_NAME);
                add_settings_error('lws_nonce_error', 500, $message, 'error');
            }
        }
        else {
            $message = /* translators: 1: email address, 2: name of the plugin */ __('Unable to subscribe the email %1$s to %2$s news.', 'live-weather-station');
            $message = sprintf($message, '<em>' . esc_html($email) . '</em>', LIVE_WEATHER_STATION_PLUGIN_NAME);
            add_settings_error('lws_nonce_error', 403, $message, 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
        }
    }

    /**
     * Delete a Netatmo station.
     *
     * @param integer $guid The guid of the station.
     * @since 3.0.0
     */
    protected function delete_station($guid=null) {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to delete stations.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to delete station.');
            return;
        }
        
        if (isset($guid) && $guid) {
            $station = $this->get_station_information_by_guid($guid);
            if (empty($station)) {
                return;
            }
            $service = $this->get_service_name($station['station_type']);
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'delete-station-' . (int)$guid)) {
                // The outcome is the deletion of the station itself: the operational table may legitimately have no row to remove.
                if ($res = $this->delete_stations_table(array($guid))) {
                    $this->delete_operational_stations_table(array($station['station_id']));
                    Cache::flush_query();
                    // A page cached while the station existed would keep showing it.
                    Cache::flush_frontend(false);
                    Cache::purge_page_caches();
                }
                if ($res) {
                    $message = /* translators: %s: name of the station */ __('The station %s has been correctly removed.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, $service, $station['station_id'], $station['station_name'], null, null, null, 'Station removed.');
                }
                else {
                    $message = /* translators: %s: name of the station */ __('Unable to remove the station %s.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, $service, $station['station_id'], $station['station_name'], null, null, null, 'Unable to remove this station.');
                }
            }
            else {
                $message = /* translators: %s: name of the station */ __('Unable to remove the station %s.', 'live-weather-station');
                $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', $service, $station['station_id'], $station['station_name'], null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, $service, $station['station_id'], $station['station_name'], null, null, 0, 'It was not possible to securely delete this station.');
            }
        }
        else {
            add_settings_error('lws_nonce_error', 403, __('No station to remove.', 'live-weather-station'), 'error');
            Logger::error('Security', null, null, null, null, null, null, 'An attempt was made to remove a station without ID.');
        }
    }

    /**
     * May the current user import these stations? In a network, only the network administrator may set a station which reads a
     * local file or a local or private address, as in the station test (FileGetContentsFetcher::validate()).
     *
     * @param array $stations The rows of the stations table to import.
     * @return bool True if the import is allowed.
     * @since 4.0.0
     */
    protected static function imported_local_files_allowed($stations) {
        if (!is_multisite() || is_super_admin() || !is_array($stations)) {
            return true;
        }
        $file_types = array(LIVE_WEATHER_STATION_RAW_SID, LIVE_WEATHER_STATION_REAL_SID, LIVE_WEATHER_STATION_TXT_SID);
        $schemes = array(2 => 'http://', 3 => 'https://', 4 => 'ftp://', 5 => 'ftps://');
        foreach ($stations as $station) {
            if (!is_array($station) || !array_key_exists('station_type', $station) || !in_array((int)$station['station_type'], $file_types, true)) {
                continue;
            }
            $connection = array_key_exists('connection_type', $station) ? (int)$station['connection_type'] : 0;
            if (!array_key_exists($connection, $schemes)) {
                return false;
            }
            // The address gets the checks of the station test, made for the current user: public addresses only.
            class_exists('WeatherStation\\SDK\\Generic\\FileClient');
            try {
                FileGetContentsFetcher::validate($schemes[$connection] . (array_key_exists('service_id', $station) ? (string)$station['service_id'] : ''));
            }
            catch (\Exception $e) {
                return false;
            }
        }
        return true;
    }

    /**
     * Import a configuration file.
     *
     * @param integer $uuid The uuid of the configuration file.
     * @since 3.8.0
     */
    protected function import_configuration($uuid=null) {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to import configuration.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to import configuration.');
            return;
        }
        
        if (isset($uuid) && $uuid) {
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'import-configuration')) {
                $error = false;
                if (array_key_exists('do-import-configuration', $_POST)) {
                    $configuration = FS::get_configuration($uuid);
                    if (!is_array($configuration)) {
                        $error = true;
                    }
                    else {
                        // Validate everything which is requested before replacing anything.
                        $do_settings = array_key_exists('configuration-settings', $_POST);
                        $do_maps = array_key_exists('configuration-maps', $_POST);
                        $do_stations = array_key_exists('configuration-stations', $_POST);
                        // The keys of the rows get the exact names of the columns: a key in another case must not escape a check.
                        foreach (array('maps' => self::live_weather_station_maps_table(), 'stations' => self::live_weather_station_stations_table(), 'modules' => self::live_weather_station_module_detail_table()) as $part => $table) {
                            if (array_key_exists($part, $configuration)) {
                                $configuration[$part] = self::canonical_table_rows($table, $configuration[$part]);
                            }
                        }
                        if ($do_settings && !(array_key_exists('settings', $configuration) && is_array($configuration['settings']))) {
                            $error = true;
                        }
                        if ($do_maps && !(array_key_exists('maps', $configuration) && self::validate_table_rows(self::live_weather_station_maps_table(), $configuration['maps']))) {
                            $error = true;
                        }
                        if ($do_stations && !(array_key_exists('stations', $configuration) && array_key_exists('modules', $configuration) &&
                            self::validate_table_rows(self::live_weather_station_stations_table(), $configuration['stations']) &&
                            self::validate_table_rows(self::live_weather_station_module_detail_table(), $configuration['modules']))) {
                            $error = true;
                        }
                        // The test of a station, which refuses a local file to a site administrator of a network, does not run
                        // for an imported station: the same rule is applied here.
                        if ($do_stations && !$error && !self::imported_local_files_allowed($configuration['stations'])) {
                            $error = true;
                            add_settings_error('lws_nonce_error', 403, __('A station of this configuration reads a local file or a private address: only the network administrator can import it.', 'live-weather-station'), 'error');
                        }
                        if (!$error) {
                            if ($do_settings) {
                                self::set_all_options($configuration['settings']);
                            }
                            if ($do_maps) {
                                $error = !self::set_maps_table($configuration['maps']) || $error;
                            }
                            if ($do_stations) {
                                $error = !self::set_stations_table($configuration['stations']) || $error;
                                $error = !self::set_modules_table($configuration['modules']) || $error;
                            }
                        }
                    }
                }
                if (!$error) {
                    // The visibility of the stations and of the modules may have changed: the cached pages are emptied.
                    if (array_key_exists('do-import-configuration', $_POST)) {
                        Cache::flush_frontend(false);
                        Cache::purge_page_caches();
                    }
                    $message = __('The configuration has been correctly imported.', 'live-weather-station');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, null, null, null, null, null, null, 'The configuration has been correctly imported.');
                }
                else {
                    $message = __('Unable to import the configuration.', 'live-weather-station');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, null, null, null, null, null, null, 'Unable to import the configuration.');
                }
            }
            else {
                $message = __('Unable to import the configuration.', 'live-weather-station');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely import this configuration file.');
            }
        }
        else {
            add_settings_error('lws_nonce_error', 403, __('No configuration file to import.', 'live-weather-station'), 'error');
            Logger::error('Security', null, null, null, null, null, null, 'An attempt was made to import a configuration without ID.');
        }
    }

    /**
     * Add a file.
     *
     * @since 3.8.0
     */
    protected function add_file() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to add files.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add file.');
            return;
        }
        
        if ((bool)get_option('live_weather_station_upload_allowed')) {
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-file')) {
                $success = array('done' => false, 'error' => '');
                if (array_key_exists('do-add-file', $_POST)) {
                    $success = FS::upload_file();
                }
                if ($success['done']) {
                    $message = __('The file has been correctly added.', 'live-weather-station');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, null, null, null, null, null, null, 'The file has been correctly added.');
                }
                else {
                    $message = sprintf(/* translators: %s: reason why the file could not be added */ __('Unable to add this file: %s', 'live-weather-station'), esc_html($success['error']));
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, null, null, null, null, null, null, 'Unable to add this file: ' . $success['error']);
                }
            }
            else {
                $message = __('Unable to add this file.', 'live-weather-station');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely add this file.');
            }
        }
        else {
            $message = __('Unable to add this file.', 'live-weather-station');
            add_settings_error('lws_nonce_error', 403, $message, 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Attempt to upload a file while this feature is disabled.');
            Logger::error($this->service, null, null, null, null, null, 0, 'It was not possible to securely add this file.');
        }
    }

    /**
     * Delete a map.
     *
     * @param integer $mid The id of the map.
     * @since 3.7.0
     */
    protected function delete_map($mid=null) {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to delete maps.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to delete map.');
            return;
        }
        
        if (isset($mid) && $mid) {
            $map = $this->get_map_detail($mid);
            if (!is_array($map) || !array_key_exists('type', $map) || !array_key_exists('name', $map)) {
                add_settings_error('lws_nonce_error', 404, esc_html__('This map does not exist.', 'live-weather-station'), 'error');
                Logger::error('Security', null, null, null, null, null, null, 'An attempt was made to remove an inexistent map.');
                return;
            }
            $service = $this->get_service_name(100 + $map['type']);
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'delete-map-' . (int)$mid)) {
                $res = $this->delete_maps_table(array($mid));
                if ($res) {
                    $message = /* translators: %s: name of the map */ __('The map %s has been correctly removed.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . esc_html($map['name']) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, $service, null, null, null, null, null, 'Map removed.');
                }
                else {
                    $message = /* translators: %s: name of the map */ __('Unable to remove the map %s.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . esc_html($map['name']) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, $service, null, null, null, null, null, 'Unable to remove this map.');
                }
            }
            else {
                $message = /* translators: %s: name of the map */ __('Unable to remove the map %s.', 'live-weather-station');
                $message = sprintf($message, '<em>' . esc_html($map['name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', $service, null, null, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, $service, null, null, null, null, 0, 'It was not possible to securely delete this map.');
            }
        }
        else {
            add_settings_error('lws_nonce_error', 403, __('No map to remove.', 'live-weather-station'), 'error');
            Logger::error('Security', null, null, null, null, null, null, 'An attempt was made to remove a map without ID.');
        }
    }

    /**
     * First getting of data for all station (resynchronization)
     *
     * @since 3.0.0
     */
    private function get_all() {
        $n = new Netatmo_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $n = new Netatmo_HCInitiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $n = new Clientraw_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $n = new Realtime_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $n = new Stickertags_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $n = new WeatherFlow_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $n = new WeatherLink_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $n = new Bloomsky_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $n = new Ambient_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $this->get_current();
    }

    /**
     * First getting of data for Netatmo station.
     *
     * @param boolean $auto_init Optional. Force creation of stations.
     * @since 3.0.0
     */
    private function get_netatmo($auto_init=false) {
        $n = new Netatmo_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run($auto_init);
        $this->get_current();
    }

    /**
     * First getting of data for Bloomsky station.
     *
     * @param boolean $auto_init Optional. Force creation of stations.
     * @since 3.6.0
     */
    private function get_bloomsky($auto_init=false) {
        $n = new Bloomsky_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run($auto_init);
        $this->get_current();
    }

    /**
     * First getting of data for Ambient station.
     *
     * @param boolean $auto_init Optional. Force creation of stations.
     * @since 3.6.0
     */
    private function get_ambient($auto_init=false) {
        $n = new Ambient_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run($auto_init);
        $this->get_current();
    }

    /**
     * First getting of data for Netatmo healthy home coaches.
     *
     * @param boolean $auto_init Optional. Force creation of stations.
     *
     * @since 3.1.0
     */
    private function get_netatmohc($auto_init=false) {
        $n = new Netatmo_HCInitiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run($auto_init);
        $this->get_current();
    }

    /**
     * First getting of data for Clientraw station.
     *
     * @since 3.0.0
     */
    private function get_raw() {
        $n = new Clientraw_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $this->get_current();
    }

    /**
     * First getting of data for Pioupiou station.
     *
     * @since 3.5.0
     */
    private function get_piou() {
        $n = new Pioupiou_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $this->get_current();
    }

    /**
     * First getting of data for ThingSpeak station.
     *
     * @since 4.0.0
     */
    private function get_thsp() {
        $n = new ThingSpeak_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $this->get_current();
    }

    /**
     * First getting of data for Realtime station.
     *
     * @since 3.0.0
     */
    private function get_real() {
        $n = new Realtime_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $this->get_current();
    }

    /**
     * First getting of data for WeatherFlow station.
     *
     * @since 3.3.0
     */
    private function get_wflw() {
        $n = new WeatherFlow_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $this->get_current();
    }

    /**
     * First getting of data for WeatherFlow station.
     *
     * @since 3.8.0
     */
    private function get_wlink() {
        $n = new WeatherLink_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $this->get_current();
    }

    /**
     * First getting of data for Stickertags station.
     *
     * @since 3.3.0
     */
    private function get_txt() {
        $n = new Stickertags_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        $this->get_current();
    }

    /**
     * First getting of data for OpenWeatherMap current weather stations.
     *
     * @since 3.0.0
     */
    protected function get_current() {
        $n = new OpenWeatherMap_Current_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
        $n->run();
        Cache::flush_query();
        Cache::flush_backend();
    }

    /**
     * Connect to a BloomSky account.
     *
     * @param string $apikey The API key of the account.
     * @return string The error string if an error occurred, empty string if none.
     *
     * @since 3.6.0
     */
    protected function connect_bloomsky($apikey) {
        $bloomsky = new BloomskyCollector();
        if ($bloomsky->authentication($apikey)) {
            Logger::notice('Authentication', 'Bloomsky', null, null, null, null, null, 'Correctly connected to service.');
            if (get_option('live_weather_station_auto_manage_bloomsky')) {
                $this->get_bloomsky(true);
            }
        }
        else {
            Logger::error('Authentication', 'Bloomsky', null, null, null, null, null, 'Unable to connect to service.');
        }
        return $bloomsky->last_bloomsky_error;
    }

    /**
     * Disconnect from an Bloomsky API key.
     *
     * @since 3.6.0
     */
    protected function disconnect_bloomsky($delete=true) {
        self::init_bloomsky_options();
        Logger::notice('Authentication', 'Bloomsky', null, null, null, null, null, 'Correctly disconnected from service.');
        if ($delete) {
            $this->clear_all_bsky_stations();
            Logger::notice('Backend', 'Bloomsky', null, null, null, null, null, 'All stations have been removed from ' . LIVE_WEATHER_STATION_PLUGIN_NAME . '.');
        }
    }

    /**
     * Connect to a Ambient account.
     *
     * @param string $apikey The API key of the account.
     * @return string The error string if an error occurred, empty string if none.
     *
     * @since 3.6.0
     */
    protected function connect_ambient($apikey) {
        $ambient = new AmbientCollector();
        if ($ambient->authentication($apikey)) {
            Logger::notice('Authentication', 'Ambient', null, null, null, null, null, 'Correctly connected to service.');
        }
        else {
            Logger::error('Authentication', 'Ambient', null, null, null, null, null, 'Unable to connect to service.');
        }
        return $ambient->last_ambient_error;
    }

    /**
     * Disconnect from an Ambient API key.
     *
     * @since 3.6.0
     */
    protected function disconnect_ambient($delete=true) {
        self::init_ambient_options();
        delete_option('live_weather_station_ambient_application_key');
        Logger::notice('Authentication', 'Ambient', null, null, null, null, null, 'Correctly disconnected from service.');
        if ($delete) {
            $this->clear_all_ambt_stations();
            Logger::notice('Backend', 'Ambient', null, null, null, null, null, 'All stations have been removed from ' . LIVE_WEATHER_STATION_PLUGIN_NAME . '.');
        }
    }

    /**
     * Read the keys of the Netatmo application of the site from the posted form (a blank secret keeps the saved one).
     *
     * @param string $prefix Option prefix of the service.
     * @return array The client id and the client secret, empty strings if missing.
     * @since 4.0.0
     */
    private function netatmo_posted_keys($prefix) {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- The nonce of the service is verified by the caller.
        $id = (isset($_POST['client_id']) && is_string($_POST['client_id'])) ? preg_replace('/[^\x21-\x7E]/', '', wp_unslash($_POST['client_id'])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only printable ASCII is kept, then the value is checked against a pattern before any use.
        $secret = (isset($_POST['client_secret']) && is_string($_POST['client_secret'])) ? preg_replace('/[^\x21-\x7E]/', '', wp_unslash($_POST['client_secret'])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only printable ASCII is kept (a secret must not be altered by sanitize_text_field), then the value is checked against a pattern before any use.
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        $config_id = live_weather_station_credential_from_config('live_weather_station_' . $prefix . '_client_id');
        $config_secret = live_weather_station_credential_from_config('live_weather_station_' . $prefix . '_client_secret');
        if ($config_id !== null) {
            $id = $config_id;
        }
        if ($config_secret !== null) {
            $secret = $config_secret;
        }
        if ($secret === '' && $id === (string)get_option('live_weather_station_' . $prefix . '_client_id')) {
            $secret = (string)get_option('live_weather_station_' . $prefix . '_client_secret');
        }
        return array($id, $secret);
    }

    /**
     * Prepare what is needed to connect a Netatmo service from an admin-post request.
     *
     * @return array|null The service name, the option prefix and the collector, null if the request is refused (the user is then redirected).
     * @since 4.0.0
     */
    private function netatmo_connection_context() {
        if (!current_user_can($this->get_manage_options_cap())) {
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to connect Netatmo.');
            wp_die(esc_html__('You do not have sufficient permissions to manage connections.', 'live-weather-station'), '', array('response' => 403));
        }
        $service = (isset($_REQUEST['service']) && is_string($_REQUEST['service'])) ? sanitize_text_field(wp_unslash($_REQUEST['service'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the service whose nonce the caller verifies with check_admin_referer().
        if ($service === 'NetatmoHC') {
            return array($service, 'netatmohc', new Netatmo_HCCollector());
        }
        if ($service === 'Netatmo') {
            return array($service, 'netatmo', new Netatmo_Collector());
        }
        return null;
    }

    /**
     * Keep the result of a Netatmo connection to show it on the services screen, and go back to this screen.
     *
     * @param string $service The service.
     * @param string $error The error message, empty if the connection is done.
     * @since 4.0.0
     */
    private function netatmo_connection_done($service, $error) {
        set_transient('lws_netatmo_result_' . get_current_user_id(), array('service' => $service, 'error' => (string)$error), 300);
        wp_safe_redirect(live_weather_station_get_admin_page_url('lws-settings', null, 'services'));
        exit;
    }

    /**
     * Finish the connection of a Netatmo service once the tokens are stored.
     *
     * @param string $service The service.
     * @since 4.0.0
     */
    private function netatmo_after_connection($service) {
        Logger::notice('Authentication', 'Netatmo', null, null, null, null, null, 'Correctly connected to service.');
        if (get_option('live_weather_station_auto_manage_netatmo')) {
            if ($service === 'NetatmoHC') {
                $this->get_netatmohc(true);
            }
            else {
                $this->get_netatmo(true);
            }
        }
    }

    /**
     * Start the connection with the Netatmo application of the site: send the user to Netatmo (admin-post action).
     *
     * @since 4.0.0
     */
    public function netatmo_oauth_start() {
        $ctx = $this->netatmo_connection_context();
        if ($ctx === null) {
            wp_die(esc_html__('Unknown service.', 'live-weather-station'), '', array('response' => 400));
        }
        list($service, $prefix, $collector) = $ctx;
        check_admin_referer($service);
        list($id, $secret) = $this->netatmo_posted_keys($prefix);
        if (!preg_match('/^[\x21-\x7E]{8,512}$/', $id) || !preg_match('/^[\x21-\x7E]{8,512}$/', $secret)) {
            $this->netatmo_connection_done($service, __('The client id and the client secret of your Netatmo application are required.', 'live-weather-station'));
        }
        $state = bin2hex(random_bytes(16));
        // The secret is not stored in clear: it is sealed with a key derived from the state, which only travels in the
        // browser of the user and in the Netatmo redirection, and the transient is named by a hash of the state.
        set_transient('lws_netatmo_state_' . hash('sha256', $state), array('service' => $service, 'user' => get_current_user_id(), 'id' => $id, 'secret' => self::netatmo_seal($secret, $state)), 10 * MINUTE_IN_SECONDS);
        // The user is sent to the Netatmo site, on purpose.
        wp_redirect(Netatmo_Collector::netatmo_authorize_url($id, $state, $collector->get_netatmo_scope())); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- fixed host (api.netatmo.com) built by netatmo_authorize_url(), wp_safe_redirect() would refuse an external host.
        exit;
    }

    /**
     * Seal a secret with a key derived from the OAuth state and the salts of the site.
     *
     * @param string $secret The secret.
     * @param string $state The random state of the authorization.
     * @return string The sealed secret, base64 encoded.
     * @since 4.0.0
     */
    private static function netatmo_seal($secret, $state) {
        $key = hash('sha256', $state . wp_salt('auth'), true);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox((string)$secret, $nonce, $key));
    }

    /**
     * Open a secret sealed by netatmo_seal().
     *
     * @param string $sealed The sealed secret.
     * @param string $state The random state of the authorization.
     * @return string The secret, empty if it can not be opened.
     * @since 4.0.0
     */
    private static function netatmo_unseal($sealed, $state) {
        $raw = base64_decode((string)$sealed, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return '';
        }
        $key = hash('sha256', $state . wp_salt('auth'), true);
        $secret = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
        return ($secret === false) ? '' : $secret;
    }

    /**
     * Receive the user back from Netatmo and finish the connection (admin-post action).
     *
     * @since 4.0.0
     */
    public function netatmo_oauth_callback() {
        if (!current_user_can($this->get_manage_options_cap())) {
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to connect Netatmo.');
            wp_die(esc_html__('You do not have sufficient permissions to manage connections.', 'live-weather-station'), '', array('response' => 403));
        }
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- The single use random state, bound to the user, replaces the nonce: it is checked just below.
        $state = (isset($_GET['state']) && is_string($_GET['state'])) ? wp_unslash($_GET['state']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked against a strict pattern on the next line.
        $state = preg_match('/^[a-f0-9]{32}$/', $state) ? $state : '';
        $code = (isset($_GET['code']) && is_string($_GET['code'])) ? preg_replace('/[^\x21-\x7E]/', '', wp_unslash($_GET['code'])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only printable ASCII is kept, then sent to Netatmo as a value of a request body.
        $refused = isset($_GET['error']);
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $data = ($state !== '') ? get_transient('lws_netatmo_state_' . hash('sha256', $state)) : false;
        if ($state !== '') {
            delete_transient('lws_netatmo_state_' . hash('sha256', $state));
        }
        if (is_array($data) && isset($data['secret'])) {
            $data['secret'] = self::netatmo_unseal($data['secret'], $state);
            if ($data['secret'] === '') {
                unset($data['secret']);
            }
        }
        if (!is_array($data) || !isset($data['service'], $data['user'], $data['id'], $data['secret']) || (int)$data['user'] !== get_current_user_id()) {
            Logger::warning('Authentication', 'Netatmo', null, null, null, null, 0, 'Netatmo callback with an unknown or expired state.');
            $this->netatmo_connection_done('Netatmo', __('The authorization is not valid or has expired. Please, start again.', 'live-weather-station'));
        }
        $service = ($data['service'] === 'NetatmoHC') ? 'NetatmoHC' : 'Netatmo';
        $prefix = ($service === 'NetatmoHC') ? 'netatmohc' : 'netatmo';
        if ($refused || $code === '') {
            $this->netatmo_connection_done($service, __('Netatmo did not grant the access.', 'live-weather-station'));
        }
        $collector = ($service === 'NetatmoHC') ? new Netatmo_HCCollector() : new Netatmo_Collector();
        $error = $collector->netatmo_connect_with_own_keys($prefix, $data['id'], $data['secret'], 'code', $code);
        if ($error === '') {
            $this->netatmo_after_connection($service);
        }
        else {
            Logger::error('Authentication', 'Netatmo', null, null, null, null, null, 'Unable to connect to service.');
        }
        $this->netatmo_connection_done($service, $error);
    }

    /**
     * Connect a Netatmo service with a refresh token generated by the user (admin-post action).
     *
     * @since 4.0.0
     */
    public function netatmo_token_connect() {
        $ctx = $this->netatmo_connection_context();
        if ($ctx === null) {
            wp_die(esc_html__('Unknown service.', 'live-weather-station'), '', array('response' => 400));
        }
        list($service, $prefix, $collector) = $ctx;
        check_admin_referer($service);
        list($id, $secret) = $this->netatmo_posted_keys($prefix);
        $token = (isset($_POST['refresh_token']) && is_string($_POST['refresh_token'])) ? preg_replace('/[^\x21-\x7E]/', '', wp_unslash($_POST['refresh_token'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified above by check_admin_referer(); only printable ASCII is kept, then checked against a pattern.
        $error = $collector->netatmo_connect_with_own_keys($prefix, $id, $secret, 'refresh_token', $token);
        if ($error === '') {
            $this->netatmo_after_connection($service);
        }
        else {
            Logger::error('Authentication', 'Netatmo', null, null, null, null, null, 'Unable to connect to service.');
        }
        $this->netatmo_connection_done($service, $error);
    }

    /**
     * Show the result of a Netatmo connection on the services screen.
     *
     * @since 4.0.0
     */
    public function netatmo_result_notice() {
        $key = 'lws_netatmo_result_' . get_current_user_id();
        $result = get_transient($key);
        if (!is_array($result) || !isset($result['service'])) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only the page is read, to show the notice on the plugin settings.
        if (!isset($_GET['page']) || !is_string($_GET['page']) || sanitize_key(wp_unslash($_GET['page'])) !== 'lws-settings') {
            return;
        }
        delete_transient($key);
        if ($result['error'] === '') {
            $message = /* translators: 1: name of the plugin, 2: name of the service */ __('%1$s is now connected to %2$s.', 'live-weather-station');
            $message = sprintf($message, LIVE_WEATHER_STATION_PLUGIN_NAME, '<em>' . esc_html($result['service']) . '</em>');
            echo '<div class="notice notice-success is-dismissible"><p>' . wp_kses($message, array('em' => array())) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_kses() above.
        }
        else {
            $message = /* translators: 1: name of the plugin, 2: name of the service */ __('Unable to connect %1$s to %2$s. Please try again.', 'live-weather-station');
            $message = sprintf($message, LIVE_WEATHER_STATION_PLUGIN_NAME, '<em>' . esc_html($result['service']) . '</em>');
            $message .= '<br/>' . /* translators: %s: error message returned by the service */ __('The error message is "%s".', 'live-weather-station');
            $message = sprintf($message, '<em>' . esc_html($result['error']) . '</em>');
            echo '<div class="notice notice-error is-dismissible"><p>' . wp_kses($message, array('em' => array(), 'br' => array())) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_kses() above.
        }
    }

    /**
     * Disconnect from a Netatmo account.
     *
     * @since    2.0.0
     */
    protected function disconnect_netatmo($delete=true) {
        self::init_netatmo_options();
        Logger::notice('Authentication', 'Netatmo', null, null, null, null, null, 'Correctly disconnected from service.');
        if ($delete) {
            $this->clear_all_netatmo_stations();
            Logger::notice('Backend', 'Netatmo', null, null, null, null, null, 'All stations have been removed from ' . LIVE_WEATHER_STATION_PLUGIN_NAME . '.');
        }
    }

    /**
     * Disconnect from a Netatmo HC account.
     *
     * @since 3.1.0
     */
    protected function disconnect_netatmohc($delete=true) {
        self::init_netatmohc_options();
        Logger::notice('Authentication', 'Netatmo', null, null, null, null, null, 'Correctly disconnected from service.');
        if ($delete) {
            $this->clear_all_netatmo_hc_stations();
            Logger::notice('Backend', 'Netatmo', null, null, null, null, null, 'All stations have been removed from ' . LIVE_WEATHER_STATION_PLUGIN_NAME . '.');
        }
    }

    /**
     * Connect to an OpenWeatherMap account.
     *
     * @param string $key The API key of the account.
     * @param string $plan The plan of the account.
     * @return string The error string if an error occurred, empty string if none.
     *
     * @since    3.0.0
     */
    protected function connect_owm($key, $plan) {
        $owm = new OWM_Base_Collector();
        if ($owm->authentication($key, $plan)) {
            Logger::notice('Authentication', 'OpenWeatherMap', null, null, null, null, null, 'Correctly connected to service.');
            $this->get_current();
        }
        else {
            Logger::error('Authentication', 'OpenWeatherMap', null, null, null, null, null, 'Unable to connect to service.');
        }
        return $owm->last_owm_error;
    }

    /**
     * Disconnect from an OpenWeatherMap API key.
     *
     * @since    2.0.0
     */
    protected function disconnect_owm($delete=true) {
        self::init_owm_options();
        Logger::notice('Authentication', 'OpenWeatherMap', null, null, null, null, null, 'Correctly disconnected from service.');
        if ($delete) {
            $this->clear_all_owm_stations();
            $this->clear_all_owm_id_stations();
            Logger::notice('Backend', 'OpenWeatherMap', null, null, null, null, null, 'All stations have been removed from ' . LIVE_WEATHER_STATION_PLUGIN_NAME . '.');
        }
    }

    /**
     * Connect to a Windy account.
     *
     * @param string $key The API key of the account.
     * @param string $plan The plan of the account.
     * @return string The error string if an error occurred, empty string if none.
     *
     * @since 3.7.0
     */
    protected function connect_windy($key, $plan) {
        update_option('live_weather_station_windy_apikey', $key);
        update_option('live_weather_station_windy_plan', $plan);
        Logger::notice('Authentication', 'Windy', null, null, null, null, null, 'API key correctly set.');
        return '';
    }

    /**
     * Connect to a Thunderforest account.
     *
     * @param string $key The API key of the account.
     * @param string $plan The plan of the account.
     * @return string The error string if an error occurred, empty string if none.
     *
     * @since 3.7.0
     */
    protected function connect_thunderforest($key, $plan) {
        update_option('live_weather_station_thunderforest_apikey', $key);
        update_option('live_weather_station_thunderforest_plan', $plan);
        Logger::notice('Authentication', 'Thunderforest', null, null, null, null, null, 'API key correctly set.');
        return '';
    }

    /**
     * Connect to a Mapbox account.
     *
     * @param string $key The API key of the account.
     * @param string $plan The plan of the account.
     * @return string The error string if an error occurred, empty string if none.
     *
     * @since 3.7.0
     */
    protected function connect_mapbox($key, $plan) {
        update_option('live_weather_station_mapbox_apikey', $key);
        update_option('live_weather_station_mapbox_plan', $plan);
        Logger::notice('Authentication', 'Mapbox', null, null, null, null, null, 'API key correctly set.');
        return '';
    }

    /**
     * Connect to a Maptiler account.
     *
     * @param string $key The API key of the account.
     * @param string $plan The plan of the account.
     * @return string The error string if an error occurred, empty string if none.
     *
     * @since 3.8.0
     */
    protected function connect_maptiler($key, $plan) {
        update_option('live_weather_station_maptiler_apikey', $key);
        update_option('live_weather_station_maptiler_plan', $plan);
        Logger::notice('Authentication', 'Maptiler', null, null, null, null, null, 'API key correctly set.');
        return '';
    }

    /**
     * Connect to a Stadia account.
     *
     * @param string $key The API key of the account.
     * @return string The error string if an error occurred, empty string if none.
     *
     * @since 4.0.0
     */
    protected function connect_stadia($key) {
        update_option('live_weather_station_stadia_apikey', $key);
        Logger::notice('Authentication', 'Stadia', null, null, null, null, null, 'API key correctly set.');
        return '';
    }

    /**
     * Disconnect from an WeatherUnderground API key.
     *
     * @since 3.0.0
     */
    protected function disconnect_wug($delete=true) {
        self::init_wug_options();
        Logger::notice('Authentication', 'Weather Underground', null, null, null, null, null, 'Correctly disconnected from service.');
        if ($delete) {
            $this->clear_all_wug_id_stations();
            Logger::notice('Backend', 'Weather Underground', null, null, null, null, null, 'All stations have been removed from ' . LIVE_WEATHER_STATION_PLUGIN_NAME . '.');
        }
    }

    /**
     * Disconnect from an Windy API key.
     *
     * @since 3.7.0
     */
    protected function disconnect_windy() {
        self::init_windy_options();
        Logger::notice('Authentication', 'Windy', null, null, null, null, null, 'Correctly disconnected from service.');
    }

    /**
     * Disconnect from an Thunderforest API key.
     *
     * @since 3.7.0
     */
    protected function disconnect_thunderforest() {
        self::init_thunderforest_options();
        Logger::notice('Authentication', 'Thunderforest', null, null, null, null, null, 'Correctly disconnected from service.');
    }

    /**
     * Disconnect from an Mapbox API key.
     *
     * @since 3.7.0
     */
    protected function disconnect_mapbox() {
        self::init_mapbox_options();
        Logger::notice('Authentication', 'Mapbox', null, null, null, null, null, 'Correctly disconnected from service.');
    }

    /**
     * Disconnect from an MapTiler API key.
     *
     * @since 3.8.0
     */
    protected function disconnect_maptiler() {
        self::init_maptiler_options();
        Logger::notice('Authentication', 'Maptiler', null, null, null, null, null, 'Correctly disconnected from service.');
    }

    /**
     * Disconnect from a Stadia API key.
     *
     * @since 4.0.0
     */
    protected function disconnect_stadia() {
        self::init_stadia_options();
        Logger::notice('Authentication', 'Stadia', null, null, null, null, null, 'Correctly disconnected from service.');
    }

    /**
     * Add a Netatmo station.
     *
     * @param boolean $is_hc Optional. True if it's a healthy home coach;
     * @param string $device_id The id of the station.
     * @since 3.0.0
     */
    protected function add_netatmo($device_id=null, $is_hc=false) {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to add stations.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add Netatmo station.');
            return;
        }
        
        if ($device_id) {
            if ($is_hc) {
                $n = new Netatmo_HCInitiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
                $nonce = 'add-netatmohc';
                $station_type = LIVE_WEATHER_STATION_NETATMOHC_SID;
            }
            else {
                $n = new Netatmo_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
                $nonce = 'add-netatmo';
                $station_type = LIVE_WEATHER_STATION_NETATMO_SID;
            }
            $nonce_ok = wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), $nonce);
            // No remote call before the security token is verified
            $stations = ($nonce_ok ? $n->detect_stations() : array());
            $station['station_name'] = '<unnamed>';
            $station['station_type'] = $station_type;
            $station['station_id'] = $device_id;
            foreach ($stations as $item) {
                if ((string)$item['device_id'] === (string)$device_id) {
                    $station = $item;
                }
            }
            if ($nonce_ok) {
                if ($this->insert_ignore_stations_table($device_id, $station_type)) {
                    $message = /* translators: %s: name of the station */ __('The station %s has been correctly added.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, 'Netatmo', $device_id, $station['station_name'], null, null, null, 'Station added.');
                    if ($is_hc) {
                        $this->get_netatmohc();
                    }
                    else {
                        $this->get_netatmo();
                    }
                }
                else {
                    $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, 'Netatmo', $device_id, $station['station_name'], null, null, null, 'Unable to add this station.');
                }
            }
            else {
                $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', 'Netatmo', $device_id, $station['station_name'], null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, 'Netatmo', $device_id, $station['station_name'], null, null, 0, 'It was not possible to securely add this station.');
            }
        }
        else {
            add_settings_error('lws_nonce_error', 403, __('No station to add.', 'live-weather-station'), 'error');
            Logger::error('Security', 'Netatmo', null, null, null, null, null, 'An attempt was made to add a station without ID.');
        }
    }

    /**
     * Add a Bloomsky station.
     *
     * @param string $device_id The id of the station.
     * @since 3.0.0
     */
    protected function add_bloomsky($device_id=null) {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to add stations.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add BloomSky station.');
            return;
        }
        
        if ($device_id) {
            $n = new Bloomsky_Station_Initiator(LIVE_WEATHER_STATION_PLUGIN_ID, LIVE_WEATHER_STATION_VERSION);
            $nonce = 'add-bloomsky';
            $station_type = LIVE_WEATHER_STATION_BSKY_SID;
            $nonce_ok = wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), $nonce);
            // No remote call before the security token is verified
            $stations = ($nonce_ok ? $n->detect_stations() : array());
            $station['station_name'] = '<unnamed>';
            $station['station_type'] = $station_type;
            $station['station_id'] = $device_id;
            foreach ($stations as $item) {
                if ((string)$item['device_id'] === (string)$device_id) {
                    $station = $item;
                }
            }
            if ($nonce_ok) {
                if ($this->insert_ignore_stations_table($device_id, $station_type)) {
                    $message = /* translators: %s: name of the station */ __('The station %s has been correctly added.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, 'Bloomsky', $device_id, $station['station_name'], null, null, null, 'Station added.');
                    $this->get_bloomsky();
                }
                else {
                    $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, 'Bloomsky', $device_id, $station['station_name'], null, null, null, 'Unable to add this station.');
                }
            }
            else {
                $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', 'Bloomsky', $device_id, $station['station_name'], null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, 'Bloomsky', $device_id, $station['station_name'], null, null, 0, 'It was not possible to securely add this station.');
            }
        }
        else {
            add_settings_error('lws_nonce_error', 403, __('No station to add.', 'live-weather-station'), 'error');
            Logger::error('Security', 'Bloomsky', null, null, null, null, null, 'An attempt was made to add a station without ID.');
        }
    }

    /**
     * Add a Ambient station.
     *
     * @param string $device_id The id of the station.
     * @since 3.0.0
     */
    protected function add_ambient($device_id=null) {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to add stations.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add Ambient station.');
            return;
        }
        
        $station = array();
        $update = true;
        if ($device_id) {
            if (array_key_exists('guid', $_POST) &&
                array_key_exists('id', $_POST) &&
                array_key_exists('station_name', $_POST) &&
                array_key_exists('loc_city', $_POST) &&
                array_key_exists('loc_country_code', $_POST) &&
                array_key_exists('loc_tz', $_POST) &&
                array_key_exists('loc_altitude', $_POST) &&
                array_key_exists('loc_latitude', $_POST) &&
                array_key_exists('loc_longitude', $_POST)) {
                $station['station_type'] = LIVE_WEATHER_STATION_AMBT_SID;
                if (array_key_exists('guid', $_POST)) {
                    $station['guid'] = sanitize_text_field(wp_unslash($_POST['guid']));
                }
                if (array_key_exists('id', $_POST)) {
                    $station['station_id'] = sanitize_text_field(wp_unslash($_POST['id']));
                }
                if (array_key_exists('station_name', $_POST)) {
                    $station['station_name'] = sanitize_text_field(wp_unslash($_POST['station_name']));
                }
                if (array_key_exists('loc_city', $_POST)) {
                    $station['loc_city'] = sanitize_text_field(wp_unslash($_POST['loc_city']));
                }
                if (array_key_exists('loc_country_code', $_POST)) {
                    $station['loc_country_code'] = sanitize_text_field(wp_unslash($_POST['loc_country_code']));
                }
                if (array_key_exists('loc_tz', $_POST)) {
                    $station['loc_timezone'] = sanitize_text_field(wp_unslash($_POST['loc_tz']));
                }
                if (array_key_exists('loc_altitude', $_POST)) {
                    $station['loc_altitude'] = (int)sanitize_text_field(wp_unslash($_POST['loc_altitude']));
                }
                if (array_key_exists('loc_latitude', $_POST) &&
                    array_key_exists('loc_longitude', $_POST)) {
                    if (is_numeric(wp_unslash($_POST['loc_latitude'])) && is_numeric(wp_unslash($_POST['loc_longitude']))) {
                        $station['loc_latitude'] = (float)sanitize_text_field(wp_unslash($_POST['loc_latitude']));
                        $station['loc_longitude'] = (float)sanitize_text_field(wp_unslash($_POST['loc_longitude']));
                        if ($station['loc_latitude'] < -90 || $station['loc_latitude'] > 90) {
                            $station['loc_latitude'] = 0;
                        }
                        if ($station['loc_longitude'] < -180 || $station['loc_longitude'] > 180) {
                            $station['loc_longitude'] = 0;
                        }
                    } else {
                        $station['loc_latitude'] = 0;
                        $station['loc_longitude'] = 0;
                    }
                } else {
                    $station['loc_latitude'] = 0;
                    $station['loc_longitude'] = 0;
                }
                if (array_key_exists('guid', $station)) {
                    if ($station['guid'] == 0) {
                        unset($station['guid']);
                        $update = false;
                    }
                }
                if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-ambient')) {
                    if ($guid = $this->update_stations_table($station, !$update)) {
                        $st = $this->get_station_information_by_guid($guid);
                        $station_id = $st['station_id'];
                        $station_name = $st['station_name'];
                        if ($update) {
                            $message = /* translators: %s: name of the station */ __('The station %s has been correctly updated.', 'live-weather-station');
                            $log = 'Station updated.';
                        }
                        else {
                            $message = /* translators: %s: name of the station */ __('The station %s has been correctly added.', 'live-weather-station');
                            $log = 'Station added.';
                        }
                        $message = sprintf($message, '<em>' . esc_html($station_name) . '</em>');
                        add_settings_error('lws_nonce_success', 200, $message, 'updated');
                        Logger::notice($this->service, 'Ambient', $station_id, $station_name, null, null, null, $log);
                        $this->get_ambient();
                    }
                    else {
                        if ($update) {
                            $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                            $log = 'Unable to update this station.';
                            $station_id = null;
                            $station_name = null;
                        }
                        else {
                            $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                            $log = 'Unable to add this station.';
                            $station_id = null;
                            $station_name = null;
                        }
                        $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                        add_settings_error('lws_nonce_error', 403, $message, 'error');
                        Logger::error($this->service, 'Ambient', $station_id, $station_name, null, null, null, $log);
                    }
                }
            }
            else {
                if ($update) {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                    $station_id = $station['station_id'];
                    $station_name = $station['station_name'];
                }
                else {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                    $station_id = null;
                    $station_name = null;
                }
                $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', 'Ambient', $station_id, $station_name, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, 'Ambient', $station_id, $station_name, null, null, 0, 'It was not possible to securely add or update this station.');
            }
        }
        else {
            add_settings_error('lws_nonce_error', 403, __('No station to add.', 'live-weather-station'), 'error');
            Logger::error('Security', 'Ambient', null, null, null, null, null, 'An attempt was made to add a station without ID.');
        }
    }

    /**
     * Handle a station add/edit request whose security token is invalid.
     * No input is processed, no remote call is done: only a neutral error is returned.
     *
     * @param string $service Optional. The service name for the log.
     * @param boolean $with_message Optional. Add an empty 'message' key to the returned array.
     * @return array The station array to return to the caller (no error code, nothing to redisplay).
     * @since 3.8.4
     */
    private function reject_insecure_station_request($service=null, $with_message=true) {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- the security token was just found invalid: the posted values are only read to name the station in the error message and the log (escaped on output), nothing is saved.
        $guid = 0;
        if (array_key_exists('guid', $_POST)) {
            $guid = sanitize_text_field(wp_unslash($_POST['guid']));
        }
        $name = '';
        if (array_key_exists('station_name', $_POST)) {
            $name = sanitize_text_field(wp_unslash($_POST['station_name']));
        }
        $sid = '';
        if (array_key_exists('station_id', $_POST)) {
            $sid = sanitize_text_field(wp_unslash($_POST['station_id']));
        }
        if ($guid == 0) {
            $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
            $station_id = null;
            $station_name = null;
        }
        else {
            $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
            $station_id = $sid;
            $station_name = $name;
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        $message = sprintf($message, '<em>' . esc_html($name) . '</em>');
        add_settings_error('lws_nonce_error', 403, $message, 'error');
        Logger::critical('Security', $service, $station_id, $station_name, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
        Logger::error($this->service, $service, $station_id, $station_name, null, null, 0, 'It was not possible to securely add or update this station.');
        $station = array('guid' => 0, 'error' => 0);
        if ($with_message) {
            $station['message'] = '';
        }
        return $station;
    }

    /**
     * Add a located OWM station.
     *
     * @since 3.0.0
     */
    public function add_loc() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            add_settings_error('lws_nonce_error', 403, __('You do not have sufficient permissions to add stations.', 'live-weather-station'), 'error');
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add located station.');
            return array('error' => 403, 'message' => __('You do not have sufficient permissions to add stations.', 'live-weather-station'));
        }
        
        // Verify the security token before any input processing or remote call
        if (!wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-loc')) {
            return $this->reject_insecure_station_request('OpenWeatherMap', false);
        }

        $station = array();
        $error = 0;
        if (array_key_exists('guid', $_POST) &&
            array_key_exists('station_id', $_POST) &&
            array_key_exists('station_name', $_POST) &&
            array_key_exists('loc_city', $_POST) &&
            array_key_exists('loc_country_code', $_POST) &&
            array_key_exists('loc_tz', $_POST) &&
            array_key_exists('loc_altitude', $_POST)) {
            $station['station_type'] = LIVE_WEATHER_STATION_LOC_SID;
            if (array_key_exists('guid', $_POST)) {
                $station['guid'] = sanitize_text_field(wp_unslash($_POST['guid']));
            }
            if (array_key_exists('station_id', $_POST)) {
                $station['station_id'] = sanitize_text_field(wp_unslash($_POST['station_id']));
            }
            if (array_key_exists('station_name', $_POST)) {
                $station['station_name'] = sanitize_text_field(wp_unslash($_POST['station_name']));
            }
            if (array_key_exists('loc_city', $_POST)) {
                $station['loc_city'] = sanitize_text_field(wp_unslash($_POST['loc_city']));
            }
            if (array_key_exists('loc_country_code', $_POST)) {
                $station['loc_country_code'] = sanitize_text_field(wp_unslash($_POST['loc_country_code']));
            }
            if (array_key_exists('loc_tz', $_POST)) {
                $station['loc_timezone'] = sanitize_text_field(wp_unslash($_POST['loc_tz']));
            }
            if (array_key_exists('loc_altitude', $_POST)) {
                $station['loc_altitude'] = (int)sanitize_text_field(wp_unslash($_POST['loc_altitude']));
            }
            if (array_key_exists('loc_latitude', $_POST) &&
                array_key_exists('loc_longitude', $_POST)) {
                if (is_numeric(wp_unslash($_POST['loc_latitude'])) && is_numeric(wp_unslash($_POST['loc_longitude']))) {
                    $station['loc_latitude'] = (float)sanitize_text_field(wp_unslash($_POST['loc_latitude']));
                    $station['loc_longitude'] = (float)sanitize_text_field(wp_unslash($_POST['loc_longitude']));
                    if ($station['loc_latitude'] < -90 || $station['loc_latitude'] > 90) {
                        $error = 2;
                    }
                    if ($station['loc_longitude'] < -180 || $station['loc_longitude'] > 180) {
                        $error = 2;
                    }
                }
                else {
                    $station['loc_latitude'] = sanitize_text_field(wp_unslash($_POST['loc_latitude']));
                    $station['loc_longitude'] = sanitize_text_field(wp_unslash($_POST['loc_longitude']));
                    $error = 2;
                }
            }
            else {
                $station['loc_latitude'] = '';
                $station['loc_longitude'] = '';
            }
            if ($station['loc_latitude'] == '' && $station['loc_longitude'] == '') {
                $coord = OWM_Current_Collector::get_coordinates_via_owm($station['loc_city'], $station['loc_country_code']);
                if (count($coord) > 0) {
                    if (array_key_exists('loc_longitude', $coord) && array_key_exists('loc_latitude', $coord)) {
                        $station['loc_longitude'] = $coord['loc_longitude'];
                        $station['loc_latitude'] = $coord['loc_latitude'];
                        $error = 4;
                    }
                    else {
                        $error = 1;
                    }
                }
                else {
                    $error = 1;
                }
            }
        }
        else {
            $error = 3;
        }
        if ($error == 0) {
            $update = true;
            if (array_key_exists('guid', $station)) {
                if ($station['guid'] == 0) {
                    unset($station['guid']);
                    $update = false;
                }
            }
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-loc')) {
                if ($guid = $this->update_stations_table($station, true)) {
                    $st = $this->get_station_information_by_guid($guid);
                    $station_id = $st['station_id'];
                    $station_name = $st['station_name'];
                    if ($update) {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly updated.', 'live-weather-station');
                        $log = 'Station updated.';
                    }
                    else {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly added.', 'live-weather-station');
                        $log = 'Station added.';
                    }
                    $message = sprintf($message, '<em>' . esc_html($station_name) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, 'OpenWeatherMap', $station_id, $station_name, null, null, null, $log);
                    $this->get_current();
                    $st = $this->get_station_information_by_guid($guid);
                    $this->modify_table(self::live_weather_station_log_table(), 'device_id', $station_id, $st['station_id']);
                }
                else {
                    if ($update) {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                        $log = 'Unable to update this station.';
                        $station_id = $station['station_id'];
                        $station_name = $station['station_name'];
                    }
                    else {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                        $log = 'Unable to add this station.';
                        $station_id = null;
                        $station_name = null;
                    }
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, 'OpenWeatherMap', $station_id, $station_name, null, null, null, $log);
                }
            }
            else {
                if ($update) {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                    $station_id = $station['station_id'];
                    $station_name = $station['station_name'];
                }
                else {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                    $station_id = null;
                    $station_name = null;
                }
                $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', 'OpenWeatherMap', $station_id, $station_name, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, 'OpenWeatherMap', $station_id, $station_name, null, null, 0, 'It was not possible to securely add or update this station.');
            }
        }
        if (!array_key_exists('guid', $station)) {
            $station['guid'] = 0;
        }
        $station['error'] = $error;
        return $station;
    }

    /**
     * Add a Clientraw station.
     *
     * @since 3.0.0
     */
    public function add_raw() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            $station = array('error' => 403, 'message' => __('You do not have sufficient permissions to add stations.', 'live-weather-station'));
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add Clientraw station.');
            return $station;
        }
        
        // Verify the security token before any input processing or remote call
        if (!wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-raw')) {
            return $this->reject_insecure_station_request(null);
        }

        $station = array();
        $error = 0;
        $message = '';
        if (array_key_exists('guid', $_POST) &&
            array_key_exists('station_id', $_POST) &&
            array_key_exists('station_name', $_POST) &&
            array_key_exists('loc_city', $_POST) &&
            array_key_exists('loc_country_code', $_POST) &&
            array_key_exists('loc_tz', $_POST) &&
            array_key_exists('connection_type', $_POST) &&
            array_key_exists('service_id', $_POST) &&
            array_key_exists('station_model', $_POST) &&
            array_key_exists('loc_altitude', $_POST)) {
            $station['station_type'] = LIVE_WEATHER_STATION_RAW_SID;
            if (array_key_exists('guid', $_POST)) {
                $station['guid'] = sanitize_text_field(wp_unslash($_POST['guid']));
            }
            if (array_key_exists('station_id', $_POST)) {
                $station['station_id'] = sanitize_text_field(wp_unslash($_POST['station_id']));
            }
            if (array_key_exists('station_name', $_POST)) {
                $station['station_name'] = sanitize_text_field(wp_unslash($_POST['station_name']));
            }
            if (array_key_exists('loc_city', $_POST)) {
                $station['loc_city'] = sanitize_text_field(wp_unslash($_POST['loc_city']));
            }
            if (array_key_exists('loc_country_code', $_POST)) {
                $station['loc_country_code'] = sanitize_text_field(wp_unslash($_POST['loc_country_code']));
            }
            if (array_key_exists('loc_tz', $_POST)) {
                $station['loc_timezone'] = sanitize_text_field(wp_unslash($_POST['loc_tz']));
            }
            if (array_key_exists('connection_type', $_POST)) {
                $station['connection_type'] = sanitize_text_field(wp_unslash($_POST['connection_type']));
            }
            if (array_key_exists('service_id', $_POST)) {
                $station['service_id'] = sanitize_text_field(wp_unslash($_POST['service_id']));
            }
            if (array_key_exists('loc_altitude', $_POST)) {
                $station['loc_altitude'] = (int)sanitize_text_field(wp_unslash($_POST['loc_altitude']));
            }
            $station['service_id'] = str_replace(array('http://', 'https://', 'ftp://'), '', $station['service_id']);
            $station['station_model'] = sanitize_text_field(wp_unslash($_POST['station_model']));
            $collector = new ClientrawCollector();
            if ($message = $collector->test($station['connection_type'], $station['service_id'])) {
                $error = 1;
            }
        }
        else {
            $error = 3;
        }
        if ($error == 0) {
            $update = true;
            if (array_key_exists('guid', $station)) {
                if ($station['guid'] == 0) {
                    unset($station['guid']);
                    $update = false;
                }
            }
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-raw')) {
                if ($guid = $this->update_stations_table($station, true)) {
                    $st = $this->get_station_information_by_guid($guid);
                    $station_id = $st['station_id'];
                    $station_name = $st['station_name'];
                    if ($update) {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly updated.', 'live-weather-station');
                        $log = 'Station updated.';
                    }
                    else {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly added.', 'live-weather-station');
                        $log = 'Station added.';
                    }
                    $message = sprintf($message, '<em>' . esc_html($station_name) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, null, $station_id, $station_name, null, null, null, $log);
                    $this->get_raw();
                    $st = $this->get_station_information_by_guid($guid);
                    $this->modify_table(self::live_weather_station_log_table(), 'device_id', $station_id, $st['station_id']);
                }
                else {
                    if ($update) {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                        $log = 'Unable to update this station.';
                        $station_id = $station['station_id'];
                        $station_name = $station['station_name'];
                    }
                    else {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                        $log = 'Unable to add this station.';
                        $station_id = null;
                        $station_name = null;
                    }
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, null, $station_id, $station_name, null, null, null, $log);
                }
            }
            else {
                if ($update) {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                    $station_id = $station['station_id'];
                    $station_name = $station['station_name'];
                }
                else {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                    $station_id = null;
                    $station_name = null;
                }
                $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', null, $station_id, $station_name, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, null, $station_id, $station_name, null, null, 0, 'It was not possible to securely add or update this station.');
            }
        }
        if (!array_key_exists('guid', $station)) {
            $station['guid'] = 0;
        }
        $station['error'] = $error;
        $station['message'] = $message;
        return $station;
    }

    /**
     * Add a Pioupiou station.
     *
     * @since 3.5.0
     */
    public function add_piou() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            $station = array('error' => 403, 'message' => __('You do not have sufficient permissions to add stations.', 'live-weather-station'));
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add Pioupiou station.');
            return $station;
        }
        
        // Verify the security token before any input processing or remote call
        if (!wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-piou')) {
            return $this->reject_insecure_station_request(null);
        }

        $station = array();
        $error = 0;
        $message = '';
        if (array_key_exists('guid', $_POST) &&
            array_key_exists('station_id', $_POST) &&
            array_key_exists('loc_city', $_POST) &&
            array_key_exists('loc_country_code', $_POST) &&
            array_key_exists('loc_tz', $_POST) &&
            array_key_exists('service_id', $_POST) &&
            array_key_exists('station_model', $_POST) &&
            array_key_exists('loc_altitude', $_POST)) {
            $station['station_type'] = LIVE_WEATHER_STATION_PIOU_SID;
            if (array_key_exists('guid', $_POST)) {
                $station['guid'] = sanitize_text_field(wp_unslash($_POST['guid']));
            }
            if (array_key_exists('station_id', $_POST)) {
                $station['station_id'] = sanitize_text_field(wp_unslash($_POST['station_id']));
            }
            if (array_key_exists('loc_city', $_POST)) {
                $station['loc_city'] = sanitize_text_field(wp_unslash($_POST['loc_city']));
            }
            if (array_key_exists('loc_country_code', $_POST)) {
                $station['loc_country_code'] = sanitize_text_field(wp_unslash($_POST['loc_country_code']));
            }
            if (array_key_exists('loc_tz', $_POST)) {
                $station['loc_timezone'] = sanitize_text_field(wp_unslash($_POST['loc_tz']));
            }
            if (array_key_exists('service_id', $_POST)) {
                $station['service_id'] = sanitize_text_field(wp_unslash($_POST['service_id']));
            }
            if (array_key_exists('loc_altitude', $_POST)) {
                $station['loc_altitude'] = (int)sanitize_text_field(wp_unslash($_POST['loc_altitude']));
            }
            $station['station_model'] = sanitize_text_field(wp_unslash($_POST['station_model']));
            $collector = new PioupiouCollector();
            if ($message = $collector->test_station($station['service_id'])) {
                $error = 1;
            }
        }
        else {
            $error = 3;
        }
        if ($error == 0) {
            $update = true;
            if (array_key_exists('guid', $station)) {
                if ($station['guid'] == 0) {
                    unset($station['guid']);
                    $update = false;
                }
            }
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-piou')) {
                if ($guid = $this->update_stations_table($station, true)) {
                    $st = $this->get_station_information_by_guid($guid);
                    $station_id = $st['station_id'];
                    $station_name = $st['station_name'];
                    if ($update) {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly updated.', 'live-weather-station');
                        $log = 'Station updated.';
                    }
                    else {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly added.', 'live-weather-station');
                        $log = 'Station added.';
                    }
                    $message = sprintf($message, '<em>' . esc_html($station_name) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, null, $station_id, $station_name, null, null, null, $log);
                    $this->get_piou();
                    $st = $this->get_station_information_by_guid($guid);
                    $this->modify_table(self::live_weather_station_log_table(), 'device_id', $station_id, $st['station_id']);
                }
                else {
                    if ($update) {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                        $log = 'Unable to update this station.';
                        $station_id = $station['station_id'];
                        $station_name = (isset($station['station_name']) ? $station['station_name'] : '');
                    }
                    else {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                        $log = 'Unable to add this station.';
                        $station_id = null;
                        $station_name = null;
                    }
                    $message = sprintf($message, '<em>' . esc_html((isset($station['station_name']) ? $station['station_name'] : '')) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, null, $station_id, $station_name, null, null, null, $log);
                }
            }
            else {
                if ($update) {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                    $station_id = $station['station_id'];
                    $station_name = (isset($station['station_name']) ? $station['station_name'] : '');
                }
                else {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                    $station_id = null;
                    $station_name = null;
                }
                $message = sprintf($message, '<em>' . esc_html((isset($station['station_name']) ? $station['station_name'] : '')) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', null, $station_id, $station_name, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, null, $station_id, $station_name, null, null, 0, 'It was not possible to securely add or update this station.');
            }
        }
        if (!array_key_exists('guid', $station)) {
            $station['guid'] = 0;
        }
        $station['error'] = $error;
        $station['message'] = $message;
        return $station;
    }

    /**
     * Add a Realtime station.
     *
     * @since 3.0.0
     */
    public function add_real() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            $station = array('error' => 403, 'message' => __('You do not have sufficient permissions to add stations.', 'live-weather-station'));
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add Realtime station.');
            return $station;
        }
        
        // Verify the security token before any input processing or remote call
        if (!wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-real')) {
            return $this->reject_insecure_station_request(null);
        }

        $station = array();
        $error = 0;
        $message = '';
        if (array_key_exists('guid', $_POST) &&
            array_key_exists('station_id', $_POST) &&
            array_key_exists('station_name', $_POST) &&
            array_key_exists('loc_city', $_POST) &&
            array_key_exists('loc_country_code', $_POST) &&
            array_key_exists('loc_tz', $_POST) &&
            array_key_exists('connection_type', $_POST) &&
            array_key_exists('service_id', $_POST) &&
            array_key_exists('station_model', $_POST) &&
            array_key_exists('loc_latitude', $_POST) &&
            array_key_exists('loc_longitude', $_POST) &&
            array_key_exists('loc_altitude', $_POST)) {
            $station['station_type'] = LIVE_WEATHER_STATION_REAL_SID;
            if (array_key_exists('guid', $_POST)) {
                $station['guid'] = sanitize_text_field(wp_unslash($_POST['guid']));
            }
            if (array_key_exists('station_id', $_POST)) {
                $station['station_id'] = sanitize_text_field(wp_unslash($_POST['station_id']));
            }
            if (array_key_exists('station_name', $_POST)) {
                $station['station_name'] = sanitize_text_field(wp_unslash($_POST['station_name']));
            }
            if (array_key_exists('loc_city', $_POST)) {
                $station['loc_city'] = sanitize_text_field(wp_unslash($_POST['loc_city']));
            }
            if (array_key_exists('loc_country_code', $_POST)) {
                $station['loc_country_code'] = sanitize_text_field(wp_unslash($_POST['loc_country_code']));
            }
            if (array_key_exists('loc_tz', $_POST)) {
                $station['loc_timezone'] = sanitize_text_field(wp_unslash($_POST['loc_tz']));
            }
            if (array_key_exists('connection_type', $_POST)) {
                $station['connection_type'] = sanitize_text_field(wp_unslash($_POST['connection_type']));
            }
            if (array_key_exists('service_id', $_POST)) {
                $station['service_id'] = sanitize_text_field(wp_unslash($_POST['service_id']));
            }
            if (array_key_exists('loc_altitude', $_POST)) {
                $station['loc_altitude'] = (int)sanitize_text_field(wp_unslash($_POST['loc_altitude']));
            }
            if (array_key_exists('loc_latitude', $_POST)) {
                $station['loc_latitude'] = sprintf("%.7F", (float)sanitize_text_field(wp_unslash($_POST['loc_latitude'])));
            }
            if (array_key_exists('loc_longitude', $_POST)) {
                $station['loc_longitude'] = sprintf("%.7F", (float)sanitize_text_field(wp_unslash($_POST['loc_longitude'])));
            }
            $station['service_id'] = str_replace(array('http://', 'https://', 'ftp://'), '', $station['service_id']);
            $station['station_model'] = sanitize_text_field(wp_unslash($_POST['station_model']));
            $collector = new RealtimeCollector();
            if ($message = $collector->test($station['connection_type'], $station['service_id'])) {
                $error = 1;
            }
        }
        else {
            $error = 3;
        }
        if ($error == 0) {
            $update = true;
            if (array_key_exists('guid', $station)) {
                if ($station['guid'] == 0) {
                    unset($station['guid']);
                    $update = false;
                }
            }
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-real')) {
                if ($guid = $this->update_stations_table($station, true)) {
                    $st = $this->get_station_information_by_guid($guid);
                    $station_id = $st['station_id'];
                    $station_name = $st['station_name'];
                    if ($update) {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly updated.', 'live-weather-station');
                        $log = 'Station updated.';
                    }
                    else {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly added.', 'live-weather-station');
                        $log = 'Station added.';
                    }
                    $message = sprintf($message, '<em>' . esc_html($station_name) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, null, $station_id, $station_name, null, null, null, $log);
                    $this->get_real();
                    $st = $this->get_station_information_by_guid($guid);
                    $this->modify_table(self::live_weather_station_log_table(), 'device_id', $station_id, $st['station_id']);
                }
                else {
                    if ($update) {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                        $log = 'Unable to update this station.';
                        $station_id = $station['station_id'];
                        $station_name = $station['station_name'];
                    }
                    else {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                        $log = 'Unable to add this station.';
                        $station_id = null;
                        $station_name = null;
                    }
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, null, $station_id, $station_name, null, null, null, $log);
                }
            }
            else {
                if ($update) {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                    $station_id = $station['station_id'];
                    $station_name = $station['station_name'];
                }
                else {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                    $station_id = null;
                    $station_name = null;
                }
                $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', null, $station_id, $station_name, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, null, $station_id, $station_name, null, null, 0, 'It was not possible to securely add or update this station.');
            }
        }
        if (!array_key_exists('guid', $station)) {
            $station['guid'] = 0;
        }
        $station['error'] = $error;
        $station['message'] = $message;
        return $station;
    }

    /**
     * Add a Stickertags station.
     *
     * @since 3.3.0
     */
    public function add_txt() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            $station = array('error' => 403, 'message' => __('You do not have sufficient permissions to add stations.', 'live-weather-station'));
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add Stickertags station.');
            return $station;
        }
        
        // Verify the security token before any input processing or remote call
        if (!wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-txt')) {
            return $this->reject_insecure_station_request(null);
        }

        $station = array();
        $error = 0;
        $message = '';
        if (array_key_exists('guid', $_POST) &&
            array_key_exists('station_id', $_POST) &&
            array_key_exists('station_name', $_POST) &&
            array_key_exists('loc_city', $_POST) &&
            array_key_exists('loc_country_code', $_POST) &&
            array_key_exists('loc_tz', $_POST) &&
            array_key_exists('connection_type', $_POST) &&
            array_key_exists('service_id', $_POST) &&
            array_key_exists('station_model', $_POST) &&
            array_key_exists('loc_latitude', $_POST) &&
            array_key_exists('loc_longitude', $_POST) &&
            array_key_exists('loc_altitude', $_POST)) {
            $station['station_type'] = LIVE_WEATHER_STATION_TXT_SID;
            if (array_key_exists('guid', $_POST)) {
                $station['guid'] = sanitize_text_field(wp_unslash($_POST['guid']));
            }
            if (array_key_exists('station_id', $_POST)) {
                $station['station_id'] = sanitize_text_field(wp_unslash($_POST['station_id']));
            }
            if (array_key_exists('station_name', $_POST)) {
                $station['station_name'] = sanitize_text_field(wp_unslash($_POST['station_name']));
            }
            if (array_key_exists('loc_city', $_POST)) {
                $station['loc_city'] = sanitize_text_field(wp_unslash($_POST['loc_city']));
            }
            if (array_key_exists('loc_country_code', $_POST)) {
                $station['loc_country_code'] = sanitize_text_field(wp_unslash($_POST['loc_country_code']));
            }
            if (array_key_exists('loc_tz', $_POST)) {
                $station['loc_timezone'] = sanitize_text_field(wp_unslash($_POST['loc_tz']));
            }
            if (array_key_exists('connection_type', $_POST)) {
                $station['connection_type'] = sanitize_text_field(wp_unslash($_POST['connection_type']));
            }
            if (array_key_exists('service_id', $_POST)) {
                $station['service_id'] = sanitize_text_field(wp_unslash($_POST['service_id']));
            }
            if (array_key_exists('loc_altitude', $_POST)) {
                $station['loc_altitude'] = (int)sanitize_text_field(wp_unslash($_POST['loc_altitude']));
            }
            if (array_key_exists('loc_latitude', $_POST)) {
                $station['loc_latitude'] = sprintf("%.7F", (float)sanitize_text_field(wp_unslash($_POST['loc_latitude'])));
            }
            if (array_key_exists('loc_longitude', $_POST)) {
                $station['loc_longitude'] = sprintf("%.7F", (float)sanitize_text_field(wp_unslash($_POST['loc_longitude'])));
            }
            $station['service_id'] = str_replace(array('http://', 'https://', 'ftp://'), '', $station['service_id']);
            $station['station_model'] = sanitize_text_field(wp_unslash($_POST['station_model']));
            $collector = new StickertagsCollector();
            if ($message = $collector->test($station['connection_type'], $station['service_id'])) {
                $error = 1;
            }
        }
        else {
            $error = 3;
        }
        if ($error == 0) {
            $update = true;
            if (array_key_exists('guid', $station)) {
                if ($station['guid'] == 0) {
                    unset($station['guid']);
                    $update = false;
                }
            }
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-txt')) {
                if ($guid = $this->update_stations_table($station, true)) {
                    $st = $this->get_station_information_by_guid($guid);
                    $station_id = $st['station_id'];
                    $station_name = $st['station_name'];
                    if ($update) {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly updated.', 'live-weather-station');
                        $log = 'Station updated.';
                    }
                    else {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly added.', 'live-weather-station');
                        $log = 'Station added.';
                    }
                    $message = sprintf($message, '<em>' . esc_html($station_name) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, null, $station_id, $station_name, null, null, null, $log);
                    $this->get_txt();
                    $st = $this->get_station_information_by_guid($guid);
                    $this->modify_table(self::live_weather_station_log_table(), 'device_id', $station_id, $st['station_id']);
                }
                else {
                    if ($update) {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                        $log = 'Unable to update this station.';
                        $station_id = $station['station_id'];
                        $station_name = $station['station_name'];
                    }
                    else {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                        $log = 'Unable to add this station.';
                        $station_id = null;
                        $station_name = null;
                    }
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, null, $station_id, $station_name, null, null, null, $log);
                }
            }
            else {
                if ($update) {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                    $station_id = $station['station_id'];
                    $station_name = $station['station_name'];
                }
                else {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                    $station_id = null;
                    $station_name = null;
                }
                $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', null, $station_id, $station_name, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, null, $station_id, $station_name, null, null, 0, 'It was not possible to securely add or update this station.');
            }
        }
        if (!array_key_exists('guid', $station)) {
            $station['guid'] = 0;
        }
        $station['error'] = $error;
        $station['message'] = $message;
        return $station;
    }
    
    /**
     * Add a WeatherFlow station.
     *
     * @since 3.0.0
     */
    public function add_wflw() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            $station = array('error' => 403, 'message' => __('You do not have sufficient permissions to add stations.', 'live-weather-station'));
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add WeatherFlow station.');
            return $station;
        }
        
        // Verify the security token before any input processing or remote call
        if (!wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-wflw')) {
            return $this->reject_insecure_station_request(null);
        }

        $station = array();
        $error = 0;
        $message = '';
        if (array_key_exists('guid', $_POST) &&
            array_key_exists('station_id', $_POST) &&
            array_key_exists('loc_city', $_POST) &&
            array_key_exists('loc_country_code', $_POST) &&
            array_key_exists('service_id', $_POST)) {
            $station['station_type'] = LIVE_WEATHER_STATION_WFLW_SID;
            if (array_key_exists('guid', $_POST)) {
                $station['guid'] = sanitize_text_field(wp_unslash($_POST['guid']));
            }
            if (array_key_exists('station_id', $_POST)) {
                $station['station_id'] = sanitize_text_field(wp_unslash($_POST['station_id']));
            }
            if (array_key_exists('loc_city', $_POST)) {
                $station['loc_city'] = sanitize_text_field(wp_unslash($_POST['loc_city']));
            }
            if (array_key_exists('loc_country_code', $_POST)) {
                $station['loc_country_code'] = sanitize_text_field(wp_unslash($_POST['loc_country_code']));
            }
            if (array_key_exists('service_id', $_POST)) {
                $station['service_id'] = sanitize_text_field(wp_unslash($_POST['service_id']));
            }
            $wflw_token = array_key_exists('service_token', $_POST) ? sanitize_text_field(wp_unslash($_POST['service_token'])) : '';
            if ($wflw_token === '' && $station['guid'] != 0) {
                // Secrets are never re-displayed: an empty field means "keep the stored value".
                $stored = $this->get_station_information_by_guid($station['guid']);
                if (is_array($stored) && array_key_exists('service_id', $stored)) {
                    $stored_parts = WeatherFlowCollector::split_wflw_service_id($stored['service_id']);
                    $wflw_token = $stored_parts[1];
                }
            }
            $station['station_model'] = 'WeatherFlow - Smart Weather Station';
            $collector = new WeatherFlowCollector();
            if ($message = $collector->test_station($station['service_id'], $wflw_token)) {
                $error = 1;
            }
            else {
                if ($collector->detected_station_name != '') {
                    $station['station_name'] = $collector->detected_station_name;
                }
                else {
                    $station['station_name'] = __('no name', 'live-weather-station');
                }
                $station['service_id'] .= LIVE_WEATHER_STATION_SERVICE_SEPARATOR . $wflw_token;
            }
        }
        else {
            $error = 3;
        }
        if ($error == 0) {
            $update = true;
            if (array_key_exists('guid', $station)) {
                if ($station['guid'] == 0) {
                    unset($station['guid']);
                    $update = false;
                }
            }
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-wflw')) {
                if ($guid = $this->update_stations_table($station, true)) {
                    $st = $this->get_station_information_by_guid($guid);
                    $station_id = $st['station_id'];
                    $station_name = $st['station_name'];
                    if ($update) {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly updated.', 'live-weather-station');
                        $log = 'Station updated.';
                    }
                    else {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly added.', 'live-weather-station');
                        $log = 'Station added.';
                    }
                    $message = sprintf($message, '<em>' . esc_html($station_name) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, null, $station_id, $station_name, null, null, null, $log);
                    $this->get_wflw();
                    $st = $this->get_station_information_by_guid($guid);
                    $this->modify_table(self::live_weather_station_log_table(), 'device_id', $station_id, $st['station_id']);
                }
                else {
                    if ($update) {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                        $log = 'Unable to update this station.';
                        $station_id = $station['station_id'];
                        $station_name = $station['station_name'];
                    }
                    else {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                        $log = 'Unable to add this station.';
                        $station_id = null;
                        $station_name = null;
                    }
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, null, $station_id, $station_name, null, null, null, $log);
                }
            }
            else {
                if ($update) {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                    $station_id = $station['station_id'];
                    $station_name = $station['station_name'];
                }
                else {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                    $station_id = null;
                    $station_name = null;
                }
                $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', null, $station_id, $station_name, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, null, $station_id, $station_name, null, null, 0, 'It was not possible to securely add or update this station.');
            }
        }
        if (!array_key_exists('guid', $station)) {
            $station['guid'] = 0;
        }
        $station['error'] = $error;
        $station['message'] = $message;
        return $station;
    }

    /**
     * Add a ThingSpeak channel as a station.
     *
     * @since 4.0.0
     */
    public function add_thsp() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            $station = array('error' => 403, 'message' => __('You do not have sufficient permissions to add stations.', 'live-weather-station'));
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add ThingSpeak station.');
            return $station;
        }
        
        // Verify the security token before any input processing or remote call
        if (!wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-thsp')) {
            return $this->reject_insecure_station_request(null);
        }

        $station = array();
        $error = 0;
        $message = '';
        if (array_key_exists('guid', $_POST) &&
            array_key_exists('station_id', $_POST) &&
            array_key_exists('loc_city', $_POST) &&
            array_key_exists('loc_country_code', $_POST) &&
            array_key_exists('service_id', $_POST)) {
            $station['station_type'] = LIVE_WEATHER_STATION_THSP_SID;
            $station['guid'] = sanitize_text_field(wp_unslash($_POST['guid']));
            $station['station_id'] = sanitize_text_field(wp_unslash($_POST['station_id']));
            $station['loc_city'] = sanitize_text_field(wp_unslash($_POST['loc_city']));
            $station['loc_country_code'] = sanitize_text_field(wp_unslash($_POST['loc_country_code']));
            $channel = sanitize_text_field(wp_unslash($_POST['service_id']));
            $station['service_id'] = $channel;
            $thsp_key = array_key_exists('service_token', $_POST) ? sanitize_text_field(wp_unslash($_POST['service_token'])) : '';
            $stored_setting = null;
            if ($station['guid'] != 0) {
                $stored = $this->get_station_information_by_guid($station['guid']);
                if (is_array($stored) && array_key_exists('service_id', $stored)) {
                    $stored_setting = ThingSpeakCollector::split_thsp_service_id($stored['service_id']);
                }
            }
            if ($thsp_key === '' && $stored_setting !== null && !array_key_exists('thsp_clear_key', $_POST) && $stored_setting[0] === $channel) {
                // Secrets are never re-displayed: an empty field means "keep the stored value" (as long as the channel is the same).
                $thsp_key = $stored_setting[1];
            }
            // The measure of each field and the units.
            $fields = array();
            $known = ThingSpeakCollector::thsp_measures();
            for ($n = 1; $n <= 8; $n++) {
                if (array_key_exists('thsp_field_' . $n, $_POST)) {
                    $code = sanitize_text_field(wp_unslash($_POST['thsp_field_' . $n]));
                    if ($code !== '' && $code !== 'none') {
                        if (array_key_exists($code, $known) && !in_array($code, $fields, true)) {
                            $fields[$n] = $code;
                        }
                        else {
                            $message = 'a measure is unknown or used by two fields';
                        }
                    }
                }
            }
            $units = array();
            foreach (array('temperature', 'pressure', 'wind', 'rain') as $group) {
                $units[$group] = array_key_exists('thsp_unit_' . $group, $_POST) ? (int)sanitize_text_field(wp_unslash($_POST['thsp_unit_' . $group])) : 0;
            }
            $station['station_model'] = 'ThingSpeak channel';
            if ($message !== '') {
                $error = 1;
            }
            elseif (count($fields) == 0) {
                $message = 'choose the measure of at least one field';
                $error = 1;
            }
            else {
                $collector = new ThingSpeakCollector();
                if ($message = $collector->test_station($channel, $thsp_key)) {
                    $error = 1;
                }
                else {
                    if ($collector->detected_station_name != '') {
                        $station['station_name'] = $collector->detected_station_name;
                    }
                    else {
                        $station['station_name'] = __('no name', 'live-weather-station');
                    }
                    // The coordinates and the altitude of the channel, when its owner has filled them (ThingSpeak sends 0 for the ones left empty).
                    if ($collector->detected_latitude !== '' && $collector->detected_longitude !== '' && ((float)$collector->detected_latitude != 0 || (float)$collector->detected_longitude != 0)) {
                        $station['loc_latitude'] = $collector->detected_latitude;
                        $station['loc_longitude'] = $collector->detected_longitude;
                    }
                    if ($collector->detected_altitude !== '' && (float)$collector->detected_altitude != 0) {
                        $station['loc_altitude'] = $collector->detected_altitude;
                    }
                    $station['service_id'] = ThingSpeakCollector::build_thsp_service_id($channel, $thsp_key, $fields, $units);
                }
            }
        }
        else {
            $error = 3;
        }
        if ($error != 0 && isset($channel, $fields, $units)) {
            // The form is shown again: it keeps the choices of the user, but never the key.
            $station['service_id'] = ThingSpeakCollector::build_thsp_service_id(preg_replace('/[^0-9]/', '', $channel), '', $fields, $units);
        }
        if ($error == 0) {
            $update = true;
            if (array_key_exists('guid', $station)) {
                if ($station['guid'] == 0) {
                    unset($station['guid']);
                    $update = false;
                }
            }
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-thsp')) {
                if ($guid = $this->update_stations_table($station, true)) {
                    $st = $this->get_station_information_by_guid($guid);
                    $station_id = $st['station_id'];
                    $station_name = $st['station_name'];
                    if ($update) {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly updated.', 'live-weather-station');
                        $log = 'Station updated.';
                    }
                    else {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly added.', 'live-weather-station');
                        $log = 'Station added.';
                    }
                    $message = sprintf($message, '<em>' . esc_html($station_name) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, null, $station_id, $station_name, null, null, null, $log);
                    $this->get_thsp();
                    $st = $this->get_station_information_by_guid($guid);
                    $this->modify_table(self::live_weather_station_log_table(), 'device_id', $station_id, $st['station_id']);
                }
                else {
                    if ($update) {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                        $log = 'Unable to update this station.';
                        $station_id = $station['station_id'];
                        $station_name = $station['station_name'];
                    }
                    else {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                        $log = 'Unable to add this station.';
                        $station_id = null;
                        $station_name = null;
                    }
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, null, $station_id, $station_name, null, null, null, $log);
                }
            }
            else {
                if ($update) {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                    $station_id = $station['station_id'];
                    $station_name = $station['station_name'];
                }
                else {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                    $station_id = null;
                    $station_name = null;
                }
                $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', null, $station_id, $station_name, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, null, $station_id, $station_name, null, null, 0, 'It was not possible to securely add or update this station.');
            }
        }
        if (!array_key_exists('guid', $station)) {
            $station['guid'] = 0;
        }
        $station['error'] = $error;
        $station['message'] = $message;
        return $station;
    }

    /**
     * Add a WeatherLink station.
     *
     * @since 3.8.0
     */
    public function add_wlink() {
        // Check user capabilities
        if (!current_user_can($this->get_manage_options_cap())) {
            $station = array('error' => 403, 'message' => __('You do not have sufficient permissions to add stations.', 'live-weather-station'));
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to add WeatherLink station.');
            return $station;
        }
        
        // Verify the security token before any input processing or remote call
        if (!wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-wlink')) {
            return $this->reject_insecure_station_request(null);
        }

        $station = array();
        $error = 0;
        $message = '';
        if (array_key_exists('guid', $_POST) &&
            array_key_exists('station_id', $_POST) &&
            array_key_exists('service_did', $_POST) &&
            array_key_exists('service_apitoken', $_POST) &&
            array_key_exists('service_ownerpass', $_POST) &&
            array_key_exists('loc_country_code', $_POST)) {
            $station['station_type'] = LIVE_WEATHER_STATION_WLINK_SID;
            $station['guid'] = sanitize_text_field(wp_unslash($_POST['guid']));
            $station['station_id'] = sanitize_text_field(wp_unslash($_POST['station_id']));
            $station['loc_country_code'] = sanitize_text_field(wp_unslash($_POST['loc_country_code']));
            $wl_token = sanitize_text_field(wp_unslash($_POST['service_apitoken']));
            // A password is kept as typed (sanitize_text_field() would strip or change some characters): only control characters are removed, the separator and the length are checked by join_credentials().
            $wl_pass = is_string($_POST['service_ownerpass']) ? preg_replace('/[\x00-\x1F\x7F]/', '', wp_unslash($_POST['service_ownerpass'])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- credential of an external service, nonce verified above, checked by join_credentials().
            if (($wl_token === '' || $wl_pass === '') && $station['guid'] != 0) {
                // Secrets are never re-displayed: an empty field means "keep the stored value".
                $stored = $this->get_station_information_by_guid($station['guid']);
                $stored_parts = (is_array($stored) && array_key_exists('service_id', $stored)) ? explode(LIVE_WEATHER_STATION_SERVICE_SEPARATOR, (string)$stored['service_id']) : array();
                if (count($stored_parts) === 3) {
                    if ($wl_token === '') {
                        $wl_token = $stored_parts[1];
                    }
                    if ($wl_pass === '') {
                        $wl_pass = $stored_parts[2];
                    }
                }
            }
            $joined = \WeatherStation\SDK\WeatherLink\WLINKApiClient::join_credentials(sanitize_text_field(wp_unslash($_POST['service_did'])), $wl_token, $wl_pass);
            $station['service_id'] = $joined['service_id'];
            $collector = new WeatherLinkCollector();
            if ($joined['error'] !== '') {
                $message = $joined['error'];
                $error = 1;
            }
            elseif ($message = $collector->test_station($station['service_id'])) {
                $error = 1;
            }
            else {
                $station['station_id'] = $collector->station_id;
                if ($collector->detected_station_name != '') {
                    $station['station_name'] = $collector->detected_station_name;
                }
                else {
                    $station['station_name'] = __('no name', 'live-weather-station');
                }
                if ($collector->detected_station_model != '') {
                    $station['station_model'] = $collector->detected_station_model;
                }
                if ($collector->detected_timezone != '') {
                    $station['loc_timezone'] = $collector->detected_timezone;
                }
                if ($collector->detected_city != '') {
                    $station['loc_city'] = ucfirst($collector->detected_city);
                }
                if ($collector->detected_latitude) {
                    $station['loc_latitude'] = $collector->detected_latitude;
                }
                if ($collector->detected_longitude) {
                    $station['loc_longitude'] = $collector->detected_longitude;
                }
                if ($collector->detected_altitude) {
                    $station['loc_altitude'] = $collector->detected_altitude;
                }
            }
        }
        else {
            $error = 3;
        }
        if ($error == 0) {
            $update = true;
            if (array_key_exists('guid', $station)) {
                if ($station['guid'] == 0) {
                    unset($station['guid']);
                    $update = false;
                }
            }
            if (wp_verify_nonce((isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : ''), 'add-edit-wlink')) {
                if ($guid = $this->update_stations_table($station, true)) {
                    $st = $this->get_station_information_by_guid($guid);
                    $station_id = $st['station_id'];
                    $station_name = $st['station_name'];
                    if ($update) {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly updated.', 'live-weather-station');
                        $log = 'Station updated.';
                    }
                    else {
                        $message = /* translators: %s: name of the station */ __('The station %s has been correctly added.', 'live-weather-station');
                        $log = 'Station added.';
                    }
                    $message = sprintf($message, '<em>' . esc_html($station_name) . '</em>');
                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                    Logger::notice($this->service, null, $station_id, $station_name, null, null, null, $log);
                    $this->get_wlink();
                    $st = $this->get_station_information_by_guid($guid);
                    $this->modify_table(self::live_weather_station_log_table(), 'device_id', $station_id, $st['station_id']);
                }
                else {
                    if ($update) {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                        $log = 'Unable to update this station.';
                        $station_id = $station['station_id'];
                        $station_name = $station['station_name'];
                    }
                    else {
                        $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                        $log = 'Unable to add this station.';
                        $station_id = null;
                        $station_name = null;
                    }
                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::error($this->service, null, $station_id, $station_name, null, null, null, $log);
                }
            }
            else {
                if ($update) {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to update the station %s.', 'live-weather-station');
                    $station_id = $station['station_id'];
                    $station_name = $station['station_name'];
                }
                else {
                    $message = $message = /* translators: %s: name of the station */ __('Unable to add the station %s.', 'live-weather-station');
                    $station_id = null;
                    $station_name = null;
                }
                $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                add_settings_error('lws_nonce_error', 403, $message, 'error');
                Logger::critical('Security', null, $station_id, $station_name, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                Logger::error($this->service, null, $station_id, $station_name, null, null, 0, 'It was not possible to securely add or update this station.');
            }
        }
        if (!array_key_exists('guid', $station)) {
            $station['guid'] = 0;
        }
        $station['error'] = $error;
        $station['message'] = $message;
        return $station;
    }
}