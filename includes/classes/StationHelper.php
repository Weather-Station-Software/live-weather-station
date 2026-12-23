<?php

namespace WeatherStation\UI\Station;

use WeatherStation\Data\Output;
use WeatherStation\Engine\Page\Standalone\Framework;
use WeatherStation\System\Logs\Logger;
use WeatherStation\System\Cache\Cache;
use WeatherStation\Data\Arrays\Generator;
use WeatherStation\Data\ID\Handling as IDHandling;
use WeatherStation\System\Help\InlineHelp;
use WeatherStation\System\Output\Guard;

use WeatherStation\SDK\OpenWeatherMap\Plugin\Pusher as OWM_Pusher;
use WeatherStation\SDK\PWSWeather\Plugin\Pusher as PWS_Pusher;
use WeatherStation\SDK\MetOffice\Plugin\Pusher as WOW_Pusher;
use WeatherStation\SDK\WeatherUnderground\Plugin\Pusher as WUG_Pusher;

use WeatherStation\Engine\Module\Maintainer as ModuleMaintainer;
use WeatherStation\Engine\Module\Current\Gauge;
use WeatherStation\Engine\Module\Current\Icon;
use WeatherStation\Engine\Module\Current\Lcd;
use WeatherStation\Engine\Module\Current\Meter;
use WeatherStation\Engine\Module\Current\Snapshot;
use WeatherStation\Engine\Module\Current\Textual;
use WeatherStation\Engine\Module\Daily\AStream as DailyAStream;
use WeatherStation\Engine\Module\Daily\DistributionRC as DailyDistributionRC;
use WeatherStation\Engine\Module\Daily\ValueRC as DailyValueRC;
use WeatherStation\Engine\Module\Daily\Line as DailyLine;
use WeatherStation\Engine\Module\Daily\DoubleLine as DailyDoubleLine;
use WeatherStation\Engine\Module\Daily\Lines as DailyLines;
use WeatherStation\Engine\Module\Daily\Windrose as DailyWindrose;
use WeatherStation\Engine\Module\Yearly\AStream as YearlyAStream;
use WeatherStation\Engine\Module\Yearly\CStick as YearlyCStick;
use WeatherStation\Engine\Module\Yearly\Line as YearlyLine;
use WeatherStation\Engine\Module\Yearly\DoubleLine as YearlyDoubleLine;
use WeatherStation\Engine\Module\Yearly\Bar as YearlyBar;
use WeatherStation\Engine\Module\Yearly\Bars as YearlyBars;
use WeatherStation\Engine\Module\Yearly\CalendarHM as YearlyCalendarHM;
use WeatherStation\Engine\Module\Yearly\BCLine as YearlyBCLine;
use WeatherStation\Engine\Module\Yearly\DistributionRC as YearlyDistributionRC;
use WeatherStation\Engine\Module\Yearly\ValueRC as YearlyValueRC;
use WeatherStation\Engine\Module\Yearly\Lines as YearlyLines;
use WeatherStation\Engine\Module\Yearly\StackedAreas as YearlyStackedAreas;
use WeatherStation\Engine\Module\Yearly\Windrose as YearlyWindrose;
use WeatherStation\Engine\Module\Yearly\Timelapse;
use WeatherStation\Engine\Module\Yearly\Radial as YearlyRadial;
use WeatherStation\System\Device\Manager as DeviceManager;
use WeatherStation\System\Background\ProcessManager;
use WeatherStation\Engine\Module\Climat\Lines as ClimatLines;
use WeatherStation\Engine\Module\Climat\CalendarHM as ClimatCalendarHM;
use WeatherStation\Engine\Module\Climat\CCStick as ClimatCStick;
use WeatherStation\Engine\Module\Climat\Radial as ClimatRadial;
use WeatherStation\Engine\Module\Climat\Textual as ClimatTextual;


/**
 * This class builds elements of the station view.
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.0.0
 */

class Handling {

    use IDHandling, Output, Generator {
        Output::get_service_name insteadof Generator;
        Output::get_comparable_dimensions insteadof Generator;
        Output::get_module_type insteadof Generator;
        Output::get_fake_module_name insteadof Generator;
        Output::get_measurement_type insteadof Generator;
        Output::get_dimension_name insteadof Generator;
        Output::get_operation_name insteadof Generator;
        Output::get_extension_description insteadof Generator;
    }

    private $Live_Weather_Station;
    private $version;
    private $screen;
    private $screen_id;
    private $station_guid;
    private $station_id;
    private $station_name;
    private $station_type;
    private $station_information;
    private $arg_service;
    private $arg_tab;
    private $arg_action;
    private $service = 'Backend';
    private $publishable = array(LIVE_WEATHER_STATION_NETATMO_SID, LIVE_WEATHER_STATION_LOC_SID, LIVE_WEATHER_STATION_RAW_SID, LIVE_WEATHER_STATION_REAL_SID, LIVE_WEATHER_STATION_WFLW_SID, LIVE_WEATHER_STATION_AMBT_SID, LIVE_WEATHER_STATION_WLINK_SID);
    private $sharable = array(LIVE_WEATHER_STATION_NETATMO_SID, LIVE_WEATHER_STATION_RAW_SID, LIVE_WEATHER_STATION_REAL_SID, LIVE_WEATHER_STATION_WFLW_SID, LIVE_WEATHER_STATION_BSKY_SID, LIVE_WEATHER_STATION_AMBT_SID, LIVE_WEATHER_STATION_WLINK_SID);
    private $publishing_proto = array('txt', 'raw', 'real', 'yow');

    /**
     * Register all available modules.
     *
     * @since 3.4.0
     */
    private function register_modules() {
        live_weather_station_font_awesome();
        $bsky = self::is_bsky_station($this->station_id);
        Textual::register_module('current');
        Icon::register_module('current');
        Gauge::register_module('current');
        Lcd::register_module('current');
        Meter::register_module('current');
        if ($bsky) {
            Snapshot::register_module('current');
        }
        DailyLine::register_module('daily');
        DailyLines::register_module('daily');
        DailyDoubleLine::register_module('daily');
        DailyWindrose::register_module('daily');
        DailyDistributionRC::register_module('daily');
        DailyValueRC::register_module('daily');
        DailyAStream::register_module('daily');
        YearlyLine::register_module('yearly');
        YearlyBar::register_module('yearly');
        YearlyCStick::register_module('yearly');
        YearlyLines::register_module('yearly');
        YearlyBars::register_module('yearly');
        YearlyDoubleLine::register_module('yearly');
        YearlyBCLine::register_module('yearly');
        YearlyCalendarHM::register_module('yearly');
        YearlyStackedAreas::register_module('yearly');
        YearlyWindrose::register_module('yearly');
        YearlyDistributionRC::register_module('yearly');
        YearlyValueRC::register_module('yearly');
        YearlyAStream::register_module('yearly');
        YearlyRadial::register_module('yearly');
        if ($bsky) {
            Timelapse::register_module('yearly');
        }
        ClimatTextual::register_module('climat');
        ClimatLines::register_module('climat');
        ClimatCStick::register_module('climat');
        ClimatCalendarHM::register_module('climat');
        ClimatRadial::register_module('climat');
    }

    /**
     * Initialize the class and set its properties.
     *
     * @param string $Live_Weather_Station The name of this plugin.
     * @param string $version The version of this plugin.
     * @param string $station The station screen.
     * @since 3.0.0
     */
    public function __construct($Live_Weather_Station, $version, $station) {
        $page = (string)filter_input(INPUT_GET, 'page');
        if (strpos($page, 'lws-') === false) {
            return;
        }
        // This object is built for every admin user: nothing must be read or done without the capability.
        if (!current_user_can(live_weather_station_manage_capability())) {
            return;
        }
        $this->Live_Weather_Station = $Live_Weather_Station;
        $this->version = $version;
        $this->get_args();
        if ($this->station_guid != 0 && self::get_existing_station_guid($this->station_guid) === 0) {
            // Unknown station (typed by hand, deleted elsewhere, old bookmark): the admin page shows a clear message.
            $this->station_guid = 0;
        }
        if ($this->station_guid != 0) {
            $this->edit_station();
            $this->station_information = $this->get_station_information_by_guid($this->station_guid);
            $this->station_name = $this->station_information['station_name'];
            $this->station_id = $this->station_information['station_id'];
            $this->station_type = $this->station_information['station_type'];
            $this->screen = $station;
            $pref = 'lws-station-';
            if ($this->arg_action == 'shortcode') {
                $pref .= 'shortcode-';
                if ($this->arg_service != '') {
                    $pref .= $this->arg_service . '-';
                }
            }
            $this->screen_id = $pref . $this->station_guid;
            $this->register_modules();
        }
        if ($this->arg_action == 'manage') {
            add_action('load-' . $station, array($this, 'station_add_options'));
            add_action('admin_footer-' . $station, array($this, 'station_add_footer'));
            add_filter('screen_settings', array($this, 'append_screen_settings'), 10, 2);
        }
        else {
            add_action('admin_footer-' . $station, array($this, 'station_add_footer'));
        }
    }

    /**
     * Get the module array.
     *
     * @return array An array containing the available instantiated modules;
     * @since 3.4.0
     */
    private function get_modules() {
        $result = array();
        foreach (ModuleMaintainer::get_modules($this->arg_tab) as $class){
            $module = new $class($this->station_information);
            if ($this->arg_service == $module->get_id()) {
                $module->select();
            }
            $result[] = $module;
        }
        return $result;
    }

    /**
     * Get the inline help for module.
     *
     * @param string $type The type of module to view.
     * @return string The inline help, ready to insert.
     * @since 3.4.0
     */
    public function get_help_modules($type) {
        $result = '';
        foreach (ModuleMaintainer::get_modules($type) as $class){
            $module = new $class($this->station_information);
            $result .= '<p><i style="color:#666666" class="' . esc_attr($module->get_icon()) . '"></i>&nbsp;<strong>' . esc_html(ucfirst($module->get_name())) . '</strong> &mdash; ' . wp_kses_post($module->get_hint()) . '</p>';
        }
        return $result;
    }

    /**
     * Get all the args view.
     *
     * @since 3.4.0
     */
    private function get_args() {
        if (!($id = filter_input(INPUT_GET, 'id'))) {
            if (!($id = filter_input(INPUT_POST, 'id'))) {
                $id = 0;
            }
        }
        if (strpos($id, ':') > 0) {
            $id = $this->get_station_guid_by_station_id($id);
        }
        $this->station_guid = (is_numeric($id) ? (int)$id : 0);
        if (!($tab = filter_input(INPUT_POST, 'tab'))) {
            $tab = filter_input(INPUT_GET, 'tab');
        }
        $this->arg_tab = $tab;
        if (!($action = filter_input(INPUT_POST, 'action'))) {
            $action = filter_input(INPUT_GET, 'action');
        }
        $this->arg_action = $action;
        if (!($service = filter_input(INPUT_POST, 'service'))) {
            $service = filter_input(INPUT_GET, 'service');
        }
        $this->arg_service = $service;
        $this->arg_tab = Guard::token(strtolower((string)$this->arg_tab), '');
        $this->arg_action = Guard::token(strtolower((string)$this->arg_action), '');
        $this->arg_service = Guard::token(strtolower((string)$this->arg_service), '');
    }

    /**
     * Edit station details.
     *
     * @since 3.0.0
     */
    public function edit_station() {
        if (!current_user_can(live_weather_station_manage_capability())) {
            Logger::critical('Security', null, null, null, null, null, 0, 'Unauthorized attempt to edit a station.');
            return;
        }
        if ($this->arg_service == 'station' && $this->arg_tab == 'view' && $this->arg_action == 'manage') {
            $station = array();
            if (array_key_exists('_wpnonce', $_POST)) {
                // One nonce per action: the export, import and modules forms have their own.
                $nonce_action = 'edit-station';
                if (array_key_exists('do-export-data', $_POST)) {
                    $nonce_action = 'export-station-data';
                }
                elseif (array_key_exists('do-import-data', $_POST)) {
                    $nonce_action = 'import-station-data';
                }
                elseif (array_key_exists('do-manage-modules', $_POST) || array_key_exists('reset-manage-modules', $_POST)) {
                    $nonce_action = 'manage-station-modules';
                }
                if (is_string($_POST['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), $nonce_action)) {
                    if (array_key_exists('guid', $_POST)) {
                        $guid = sanitize_text_field(wp_unslash($_POST['guid']));
                        $save = false;
                        $reset = false;
                        $connect = false;
                        $owm = false;
                        $wug = false;
                        $pws = false;
                        $wow = false;
                        if (($guid != 0) && ($guid == $this->station_guid)) {
                            $station = $this->get_station_information_by_guid($guid);
                            $was_public = !empty($station['public_access']);
                            // Hiding or showing a module changes what the visitors may see, as the visibility of the station does.
                            $modules_changed = false;
                            $update = true;
                            if (array_key_exists('submit-visibility', $_POST)) {
                                $station['public_access'] = array_key_exists('public_access', $_POST) ? 1 : 0;
                                $save = true;
                            }
                            if (array_key_exists('submit-publish', $_POST)) {
                                foreach ($this->publishing_proto as $proto) {
                                    if (array_key_exists($proto . '_sync', $_POST)) {
                                        $station[$proto . '_sync'] = 1;
                                    } else {
                                        $station[$proto . '_sync'] = 0;
                                    }
                                }
                                $save = true;
                            }
                            if (array_key_exists('submit-pages', $_POST)) {
                                for ($i=1; $i<=3; $i++) {
                                    if (array_key_exists('st-link' . $i, $_POST)) {
                                        $station['link_' . $i] = (is_scalar($_POST['st-link' . $i]) ? esc_url_raw(trim(wp_unslash($_POST['st-link' . $i]))) : ''); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the value is unslashed, trimmed and then sanitized by esc_url_raw(); sanitize_text_field() would damage encoded URLs
                                    }
                                    else {
                                        $station['link_' . $i] = '';
                                    }
                                }
                                $save = true;
                            }
                            if (array_key_exists('wow-unshare', $_POST)) {
                                $station['wow_sync'] = 0;
                                $station['wow_user'] = '';
                                $station['wow_password'] = '';
                                $save = true;
                            }
                            if (array_key_exists('pws-unshare', $_POST)) {
                                $station['pws_sync'] = 0;
                                $station['pws_user'] = '';
                                $station['pws_password'] = '';
                                $save = true;
                            }
                            if (array_key_exists('owm-unshare', $_POST)) {
                                // The station stays registered in the OpenWeather account of the site key: only the upload stops.
                                $station['owm_sync'] = 0;
                                $station['owm_user'] = '';
                                $station['owm_password'] = '';
                                $save = true;
                            }
                            if (array_key_exists('wug-unshare', $_POST)) {
                                $station['wug_sync'] = 0;
                                $station['wug_user'] = '';
                                $station['wug_password'] = '';
                                $save = true;
                            }
                            if (array_key_exists('wow-share', $_POST)) {
                                if (array_key_exists('user', $_POST) && array_key_exists('password', $_POST)) {
                                    $station['wow_user'] = is_scalar($_POST['user']) ? (string)wp_unslash($_POST['user']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- credential of an external weather service: sanitize_text_field() would alter passwords, the nonce is verified above, the value is only stored and sent to that service
                                    $station['wow_password'] = is_scalar($_POST['password']) ? (string)wp_unslash($_POST['password']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- credential of an external weather service: sanitize_text_field() would alter passwords, the nonce is verified above, the value is only stored and sent to that service
                                    $station['wow_sync'] = 1;
                                    $wow = true;
                                    $connect = true;
                                }
                            }
                            if (array_key_exists('pws-share', $_POST)) {
                                if (array_key_exists('user', $_POST) && array_key_exists('password', $_POST)) {
                                    $station['pws_user'] = is_scalar($_POST['user']) ? (string)wp_unslash($_POST['user']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- credential of an external weather service: sanitize_text_field() would alter passwords, the nonce is verified above, the value is only stored and sent to that service
                                    $station['pws_password'] = is_scalar($_POST['password']) ? (string)wp_unslash($_POST['password']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- credential of an external weather service: sanitize_text_field() would alter passwords, the nonce is verified above, the value is only stored and sent to that service
                                    $station['pws_sync'] = 1;
                                    $pws = true;
                                    $connect = true;
                                }
                            }
                            if (array_key_exists('owm-share', $_POST)) {
                                // No user and no password: the API key of the site (Settings > Services) is used.
                                $station['owm_user'] = '';
                                $station['owm_password'] = '';
                                $station['owm_sync'] = 1;
                                $owm = true;
                                $connect = true;
                            }
                            if (array_key_exists('wug-share', $_POST)) {
                                if (array_key_exists('user', $_POST) && array_key_exists('password', $_POST)) {
                                    $station['wug_user'] = is_scalar($_POST['user']) ? (string)wp_unslash($_POST['user']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- credential of an external weather service: sanitize_text_field() would alter passwords, the nonce is verified above, the value is only stored and sent to that service
                                    $station['wug_password'] = is_scalar($_POST['password']) ? (string)wp_unslash($_POST['password']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- credential of an external weather service: sanitize_text_field() would alter passwords, the nonce is verified above, the value is only stored and sent to that service
                                    $station['wug_sync'] = 1;
                                    $wug = true;
                                    $connect = true;
                                }
                            }
                            if (array_key_exists('do-manage-modules', $_POST)) {
                                $m = array();
                                $modules = array();
                                foreach ($_POST as $key => $p) {
                                    $key = sanitize_text_field($key);
                                    if (strpos($key, 'lws-name-') === 0) {
                                        $k = str_replace('lws-name-', '', $key);
                                        if (!array_key_exists($k, $m)) {
                                            $m[$k] = array();
                                        }
                                        $m[$k]['screen_name'] = is_scalar($p) ? sanitize_text_field(htmlspecialchars_decode(stripslashes((string)$p), ENT_COMPAT | ENT_HTML401)) : '';
                                    }
                                    if (strpos($key, 'lws-hidden-') === 0) {
                                        $k = str_replace('lws-hidden-', '', $key);
                                        if (!array_key_exists($k, $m)) {
                                            $m[$k] = array();
                                        }
                                        $m[$k]['hidden'] = is_scalar($p) ? (int)stripslashes(htmlspecialchars_decode(sanitize_text_field((string)$p), ENT_COMPAT | ENT_HTML401)) : 0;
                                    }
                                }
                                if (count($m) > 0) {
                                    foreach ($m as $k => $module) {
                                        $add = array();
                                        $add['device_id'] = $station['station_id'];
                                        $add['module_id'] = $k;
                                        if (isset($module['screen_name']) && $module['screen_name'] != '') {
                                            $add['screen_name'] = $module['screen_name'];
                                        }
                                        $add['hidden'] = isset($module['hidden']) ? $module['hidden'] : 0;
                                        $modules[] = $add;
                                    }
                                    if (count($modules) > 0) {
                                        DeviceManager::set_modules_details($modules);
                                        $save = true;
                                        $modules_changed = true;
                                    }
                                }
                            }
                            if (array_key_exists('reset-manage-modules', $_POST)) {
                                DeviceManager::reset_modules_details($station['station_id']);
                                $reset = true;
                                $modules_changed = true;
                            }
                            if (array_key_exists('do-export-data', $_POST)) {
                                $success = false;
                                if (array_key_exists('lws-date-start', $_POST) && array_key_exists('lws-date-end', $_POST) && array_key_exists('lws-format', $_POST)) {
                                    $args = array();
                                    $args['init'] = array();
                                    $args['init']['station_id'] = $station['station_id'];
                                    $args['init']['start_date'] = sanitize_text_field(wp_unslash($_POST['lws-date-start']));
                                    $args['init']['end_date'] = sanitize_text_field(wp_unslash($_POST['lws-date-end']));
                                    $format = sanitize_key(wp_unslash($_POST['lws-format']));
                                    // The class name is built from the format: only known formats are accepted.
                                    if (in_array($format, array('csv', 'tsv', 'dsvp', 'dsvs', 'ndjson'), true)) {
                                        $classname = 'Line' . ucfirst($format) . 'Exporter';
                                        ProcessManager::register($classname, $args);
                                        $success = true;
                                    }
                                }
                                if ($success) {
                                    /* translators: %s: station name */
                                    $message = __('Data export for the station %s has been launched. You will be notified by email of the end of treatment.', 'live-weather-station');
                                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                                    Logger::notice('Export Manager', null, $station['station_id'], $station['station_name'], null, null, null, 'Data export launched.');
                                }
                                else {
                                    /* translators: %s: station name */
                                    $message = __('Unable to launch data export for the station %s.', 'live-weather-station');
                                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                                    add_settings_error('lws_nonce_error', 200, $message, 'error');
                                    Logger::error('Export Manager', null, $station['station_id'], $station['station_name'], null, null, null, 'Unable to launch data export.');
                                }
                                $update = false;
                            }

                            if (array_key_exists('do-import-data', $_POST)) {
                                $success = false;
                                if (array_key_exists('lws-date-start', $_POST) && array_key_exists('lws-date-end', $_POST) && array_key_exists('lws-format', $_POST)) {
                                    $go = true;
                                    $args = array();
                                    $args['init'] = array();
                                    $args['init']['station_id'] = $station['station_id'];
                                    $args['init']['start_date'] = sanitize_text_field(wp_unslash($_POST['lws-date-start']));
                                    $args['init']['end_date'] = sanitize_text_field(wp_unslash($_POST['lws-date-end']));
                                    $args['init']['force'] = array_key_exists('lws-option-override', $_POST);
                                    $format = sanitize_key(wp_unslash($_POST['lws-format']));
                                    if ($format === 'netatmo' && $station['station_type'] == LIVE_WEATHER_STATION_NETATMOHC_SID) {
                                        $format = 'NetatmoHC';
                                    }
                                    if ($format === 'netatmo' && $station['station_type'] == LIVE_WEATHER_STATION_NETATMO_SID) {
                                        $format = 'NetatmoStation';
                                    }
                                    if ($format === 'pioupiou' && $station['station_type'] == LIVE_WEATHER_STATION_PIOU_SID) {
                                        $format = 'Pioupiou';
                                    }
                                    if ($format === 'ndjson') {
                                        if (array_key_exists('lws-ndjson', $_POST)) {
                                            $args['init']['uuid'] = sanitize_text_field(wp_unslash($_POST['lws-ndjson']));
                                        }
                                        else {
                                            $go = false;
                                        }
                                        $format = 'LineNdjson';
                                    }
                                    // The class name is built from the format: only known formats are accepted.
                                    if ($go && in_array($format, array('NetatmoHC', 'NetatmoStation', 'Pioupiou', 'WeatherFlow', 'LineNdjson'), true)) {
                                        $classname = $format . 'Importer';
                                        ProcessManager::register($classname, $args);
                                        $success = true;
                                    }

                                }
                                if ($success) {
                                    /* translators: %s: station name */
                                    $message = __('Data import for the station %s has been launched. You will be notified by email of the end of treatment.', 'live-weather-station');
                                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                                    add_settings_error('lws_nonce_success', 200, $message, 'updated');
                                    Logger::notice('Import Manager', null, $station['station_id'], $station['station_name'], null, null, null, 'Data import launched.');
                                }
                                else {
                                    /* translators: %s: station name */
                                    $message = __('Unable to launch data import for the station %s.', 'live-weather-station');
                                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                                    add_settings_error('lws_nonce_error', 200, $message, 'error');
                                    Logger::error('Import Manager', null, $station['station_id'], $station['station_name'], null, null, null, 'Unable to launch data import.');
                                }
                                $update = false;
                            }


                            if ($connect) {
                                $this->update_stations_table($station);
                                $measurements = array();
                                $save = true;
                                $service_name = null;
                                $result = 'unknown reason...';
                                try {
                                    if ($owm) {
                                        $push = new OWM_Pusher();
                                        if (($result = $push->push_data(array($station))) != '') {
                                            $station['owm_sync'] = 0;
                                            $station['owm_user'] = '';
                                            $station['owm_password'] = '';
                                            $save = false;
                                            $service_name = 'OpenWeatherMap';
                                        }
                                    }
                                    if ($wug) {
                                        $push = new WUG_Pusher();
                                        if (($result = $push->push_data(array($station))) != '') {
                                            $station['wug_sync'] = 0;
                                            $station['wug_user'] = '';
                                            $station['wug_password'] = '';
                                            $save = false;
                                            $service_name = 'Weather Underground';
                                        }
                                    }
                                    if ($wow) {
                                        $push = new WOW_Pusher();
                                        if (($result = $push->push_data(array($station))) != '') {
                                            $station['wow_sync'] = 0;
                                            $station['wow_user'] = '';
                                            $station['wow_password'] = '';
                                            $save = false;
                                            $service_name = 'WOW Met Office';
                                        }
                                    }
                                    if ($pws) {
                                        $push = new PWS_Pusher();
                                        if (($result = $push->push_data(array($station))) != '') {
                                            $station['pws_sync'] = 0;
                                            $station['pws_user'] = '';
                                            $station['pws_password'] = '';
                                            $save = false;
                                            $service_name = 'PWS Weather';
                                        }
                                    }
                                    if (!$save) {
                                        /* translators: %s: name of the weather service */
                                        $message = __('Unable to activate data sharing with %s.', 'live-weather-station');
                                        $message = sprintf($message, '<em>' . esc_html($service_name) . '</em>');
                                        add_settings_error('lws_nonce_error', 403, $message, 'error');
                                        Logger::error($this->service, $service_name, $station['station_id'], $station['station_name'], null, null, null, 'Unable to share data with this service: ' . $result);
                                    }
                                } catch (\Exception $ex) {
                                    $save = false;
                                    /* translators: %s: station name */
                                    $message = __('Unable to activate data sharing for the station %s.', 'live-weather-station');
                                    add_settings_error('lws_nonce_error', 403, sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>'), 'error');
                                    Logger::error($this->service, null, $station['station_id'], $station['station_name'], null, null, null, 'Unable to share data: ' . $ex->getMessage());
                                }
                            }
                            if ($update) {
                                if ($this->update_stations_table($station)) {
                                    if ($save || $reset) {
                                        /* translators: %s: station name */
                                        $message = __('The station %s has been correctly updated.', 'live-weather-station');
                                        $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                                        add_settings_error('lws_nonce_success', 200, $message, 'updated');
                                        Logger::notice($this->service, null, $station['station_id'], $station['station_name'], null, null, null, 'Station updated.');
                                        Framework::apply_configuration();
                                        // A page cached while the station was public would keep showing it: the caches are emptied.
                                        if ($modules_changed || $was_public !== !empty($station['public_access'])) {
                                            Cache::flush_frontend(false);
                                            Cache::purge_page_caches();
                                            Logger::notice($this->service, null, $station['station_id'], $station['station_name'], null, null, null, 'Visibility changed: caches emptied.');
                                        }
                                    }
                                    // When neither $save nor $reset is true, the sharing was refused and the error has already been reported above: no second notice.
                                } else {
                                    /* translators: %s: station name */
                                    $message = __('Unable to update the station %s.', 'live-weather-station');
                                    $message = sprintf($message, '<em>' . esc_html($station['station_name']) . '</em>');
                                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                                    Logger::error($this->service, null, $station['station_id'], $station['station_name'], null, null, null, 'Unable to update the station.');
                                }
                            }
                        }
                    }
                } else {
                    $message = __('Unable to perform this operation.', 'live-weather-station');
                    add_settings_error('lws_nonce_error', 403, $message, 'error');
                    Logger::critical('Security', null, null, null, null, null, 0, 'Inconsistent or inexistent security token in a backend form submission via HTTP/POST.');
                    Logger::error($this->service, null, null, null, null, null, 0, 'It had not been possible to securely perform an update for a station.');
                }
            }
        }
    }

    /**
     * Add options.
     *
     * @since 3.0.0
     */
    public function station_add_options() {
        $this->add_metaboxes();
    }

    /**
     * Add footer scripts.
     *
     * @since 3.0.0
     */
    public function station_add_footer() {
        $result = '';
        $jsInitId = md5(random_bytes(18));
        $result .= live_weather_station_print_begin_script($jsInitId);
        $result .= "    jQuery(document).ready( function($) {";
        $result .= "        $('.if-js-closed').removeClass('if-js-closed').addClass('closed');";
        $result .= "        if(typeof postboxes !== 'undefined')";
        $result .= "            postboxes.add_postbox_toggles(" . Guard::js($this->screen_id) . ");";
        $result .= "    });";
        $result .= live_weather_station_print_end_script($jsInitId);
        echo $result; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- script built by live_weather_station_print_begin_script() / _end_script() (fixed markup) around constant JS, the screen id goes through Guard::js()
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
        if ($this->station_guid == 0) {
            return $current;
        }
        $current .= '<div id="lws_station" class="metabox-prefs custom-options-panel requires-autosave">';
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
        $result .= '<legend>' . esc_html__('Boxes', 'live-weather-station') . '</legend>';
        $result .= $this->meta_box_prefs($this->screen_id);
        $result .= '<legend>' . esc_html__('Modules', 'live-weather-station') . '</legend>';
        $result .= $this->meta_box_prefs($this->screen_id, true);
        $result .= '</fieldset>';
        return $result;
    }

    /**
     * Prints the meta box preferences for station screen meta.
     *
     * @param string|\WP_Screen $screen Screen object or name.
     * @param boolean $module Optional. Module boxes only.
     * @return string The HTML code to append.
     * @since 3.0.0
     */
    public function meta_box_prefs($screen, $module=false) {
        global $wp_meta_boxes;
        $result = '';
        if (empty($wp_meta_boxes[$screen])) {
            return '';
        }
        $hidden = get_hidden_meta_boxes($screen);
        foreach (array_keys($wp_meta_boxes[$screen]) as $context) {
            foreach (array('high', 'core', 'default', 'low') as $priority) {
                if (!isset( $wp_meta_boxes[$screen][$context][$priority])) {
                    continue;
                }
                foreach ($wp_meta_boxes[$screen][$context][$priority] as $box) {
                    if (false == $box || !$box['title']) {
                        continue;
                    }
                    if ('submitdiv' == $box['id'] || 'linksubmitdiv' == $box['id']) {
                        continue;
                    }
                    if (strpos($box['id'], 's-module-s') > 0) {
                        if (!$module) {
                            continue;
                        }
                    }
                    else {
                        if ($module) {
                            continue;
                        }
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
     * Get the full station.
     *
     * @since 3.0.0
     **/
    public function get() {
        echo '<div class="wrap">';
        echo '<h1>' . esc_html($this->station_name) . '</h1>';
        live_weather_station_admin_header_end();
        if ($this->station_type == LIVE_WEATHER_STATION_WUG_SID) {
            $this->wug_warning();
        }
        elseif ($this->station_type == LIVE_WEATHER_STATION_BSKY_SID) {
            echo '<div class="settings-error error"><p><strong>' . esc_html__('Service no longer available', 'live-weather-station') . '</strong> &mdash; ' . esc_html__('BloomSky stopped its service in 2022: this station is no longer updated, but its stored data are kept.', 'live-weather-station') . '</p></div>';
        }
        elseif ($this->station_type == LIVE_WEATHER_STATION_WFLW_SID) {
            $wflw_parts = explode(LIVE_WEATHER_STATION_SERVICE_SEPARATOR, (is_array($this->station_information) && isset($this->station_information['service_id'])) ? (string)$this->station_information['service_id'] : '', 2);
            if (count($wflw_parts) < 2 || $wflw_parts[1] === '') {
                echo '<div class="settings-error error"><p><strong>' . esc_html__('This station is no longer updated.', 'live-weather-station') . '</strong> &mdash; ' . esc_html__('WeatherFlow only lets you read the stations of your own account: edit this station and enter the personal access token of its owner.', 'live-weather-station') . '</p></div>';
            }
        }
        elseif ($this->station_type == LIVE_WEATHER_STATION_OWM_SID) {
            echo '<div class="settings-error error"><p><strong>' . esc_html__('Service no longer available', 'live-weather-station') . '</strong> &mdash; ' . esc_html__('This station is no longer collected because the OpenWeatherMap station service is no longer supported.', 'live-weather-station') . '</p></div>';
        }
        if (is_array($this->station_information) && empty($this->station_information['public_access'])) {
            echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__('This station is not public.', 'live-weather-station') . '</strong> &mdash; ' . esc_html__('The visitors of your site see nothing of it (shortcodes, widgets, maps and feeds). You, as an administrator, see everything. To show it, tick "Public" in the Visibility box.', 'live-weather-station') . '</p></div>';
        }
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/StationTab.php');
        settings_errors();
        if ($this->arg_action == 'manage') {
            echo '<form name="lws_station" method="post">';
            echo '<div id="dashboard-widgets-wrap">';
            wp_nonce_field('closedpostboxes', 'closedpostboxesnonce', false);
            wp_nonce_field('meta-box-order', 'meta-box-order-nonce', false);
            echo '    <div id="dashboard-widgets" class="metabox-holder">';
            echo '        <div id="postbox-container-1" class="postbox-container">';
            do_meta_boxes($this->screen_id, 'advanced', null);
            echo '        </div>';
            echo '        <div id="postbox-container-2" class="postbox-container">';
            do_meta_boxes($this->screen_id, 'side', null);
            echo '        </div>';
            echo '        <div id="postbox-container-3" class="postbox-container">';
            do_meta_boxes($this->screen_id, 'column3', null);
            echo '        </div>';
            echo '        <div id="postbox-container-4" class="postbox-container">';
            do_meta_boxes($this->screen_id, 'column4', null);
            echo '        </div>';
            echo '    </div>';
            echo '</div>';
            echo '</form>';
        }
        if ($this->arg_action == 'shortcode') {
            wp_enqueue_style('lws-font-chart-icons');
            wp_enqueue_script('lws-clipboard');
            $modules = $this->get_modules();
            echo '<div id="dashboard-widgets-wrap">';
            echo '    <div id="shortcodes-widgets" class="metabox-holder">';
            echo '        <div id="shortcodes-container" class="postbox-container" style="width:100%">';
            include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ChooseModuleType.php');
            foreach ($modules as $module) {
                if ($module->is_selected()) {
                    $module->print_form();
                }
            }
            echo '        </div>';
            echo '    </div>';
            echo '</div>';
        }
        echo '</div>';
    }

    /**
     * Add a warning for WUG stations.
     *
     * @since 3.7.0
     */
    public function wug_warning() {
        $result = '<div class="settings-error error"><p><strong>%s</strong></p></div>';
        /* translators: %s: name of this plugin */
        $s = esc_html(sprintf(__('This station is no longer collected by %s because Weather Underground no longer provides the corresponding service.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        $l = InlineHelp::get(-34, '%s', 'Weather Underground closes its doors to individual users') . '.';
        /* translators: %s: name of this plugin */
        $a = esc_html(sprintf(__('To know the reasons for this, and discover alternative methods to collect weather data with %s, please read the following article:', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME));
        echo sprintf($result, $s . ' ' . $a . ' ' . $l); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $s and $a are escaped above, $l is a link built by InlineHelp::get() from a constant URL (it carries the language marker span)
    }

    /**
     * Add all the needed meta boxes.
     *
     * @since 3.0.0
     */
    public function add_metaboxes() {
        if ($this->station_guid != 0) {
            $data = $this->get_all_formatted_measurements($this->station_guid);
            $station = $data['station'];
            $gid = strtolower(str_replace(':', '', $station['station_id']));
            // Left column
            add_meta_box('lws-station', __('Station', 'live-weather-station' ), array($this, 'station_widget'), $this->screen_id, 'advanced', 'default', array('station' => $station));
            add_meta_box('lws-visibility', __('Visibility', 'live-weather-station' ), array($this, 'visibility_widget'), $this->screen_id, 'advanced', 'default', array('station' => $station));
            add_meta_box('lws-location', __('Location', 'live-weather-station' ), array($this, 'location_widget'), $this->screen_id, 'advanced', 'default', array('station' => $station));
            add_meta_box('lws-tools', __('Tools', 'live-weather-station' ), array($this, 'tools_widget'), $this->screen_id, 'advanced', 'default', array('station' => $station));
            if (in_array($station['station_type'], $this->publishable)) {
                add_meta_box('lws-datapublishing', __('Data publishing', 'live-weather-station' ), array($this, 'publishing_widget'), $this->screen_id, 'advanced', 'default', array('station' => $station));
            }
            if (in_array($station['station_type'], $this->sharable)) {
                add_meta_box('lws-sharing-wow', __('Sharing with WOW-BE', 'live-weather-station'), array($this, 'sharing_widget'), $this->screen_id, 'advanced', 'default', array('station' => $station, 'service' => 'wow'));
                add_meta_box('lws-sharing-pws', __('Sharing with PWS Weather', 'live-weather-station'), array($this, 'sharing_widget'), $this->screen_id, 'advanced', 'default', array('station' => $station, 'service' => 'pws'));
                add_meta_box('lws-sharing-owm', __('Sharing with OpenWeatherMap', 'live-weather-station'), array($this, 'sharing_widget'), $this->screen_id, 'advanced', 'default', array('station' => $station, 'service' => 'owm'));
                if (LIVE_WEATHER_STATION_WU_ACTIVE) {
                    add_meta_box('lws-sharing-wug', __('Sharing with Weather Underground', 'live-weather-station'), array($this, 'sharing_widget'), $this->screen_id, 'advanced', 'default', array('station' => $station, 'service' => 'wug'));
                }
            }
            add_meta_box('lws-stationpages', __('Station pages', 'live-weather-station' ), array($this, 'stationpages_widget'), $this->screen_id, 'advanced', 'default', array('station' => $station));
            // Right column
            if (count($data) > 0) {
                if (count($data['module']) > 0) {
                    foreach ($data['module'] as $m) {
                        $id = 'lws-module-s' . $gid . '-m' . strtolower(str_replace(':', '', $m['module_id']));
                        add_meta_box($id, esc_html($m['module_name']), array($this, 'module_widget'), $this->screen_id, 'side', 'default', array('module' => $m));
                    }
                }
            }
        }
    }

    /**
     * Get content of the station widget box.
     *
     * @since 3.0.0
     */
    public function station_widget($n, $args) {
        $station = array();
        if (array_key_exists('station', $args['args'])) {
            $station = $args['args']['station'];
            $station['txt_location'] = $station['loc_city'] . ', ' . $this->get_country_name($station['loc_country_code']);
            $station['txt_timezone'] = $this->output_timezone($station['loc_timezone']);
            if ($station['oldest_data'] != '0000-00-00') {
                $station['oldest_data_txt'] = __('Oldest data from', 'live-weather-station') . ' ' .$this->output_value($station['oldest_data'], 'oldest_data', false, false, 'NAMain', $station['loc_timezone']);
                $station['oldest_data_diff_txt'] = self::get_positive_time_diff_from_mysql_utc($station['oldest_data']);
            }
            else {
                $station['oldest_data_txt'] = false;
            }
        }
        $station_name_icn = $this->output_iconic_value(0, 'station_name', false, false, '#999');
        $location_icn = $this->output_iconic_value(0, 'city', false, false, '#999');
        $timezone_icn = $this->output_iconic_value(0, 'timezone', false, false, '#999');
        $histo_icn = $this->output_iconic_value(0, 'historical', false, false, '#999');
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/StationStation.php');
    }

    /**
     * Get content of the location widget box.
     *
     * @since 3.0.0
     */
    public function location_widget($n, $args) {
        $station = array();
        if (array_key_exists('station', $args['args'])) {
            $station = $args['args']['station'];
            $station['txt_coordinates'] = $this->output_coordinate($station['loc_latitude'], 'loc_latitude', 5, true);
            $station['txt_coordinates'] .= ' ⁛ ' . $this->output_coordinate($station['loc_longitude'], 'loc_longitude', 5, true);
            $station['txt_altitude'] = $this->output_value($station['loc_altitude'], 'loc_altitude', true, true);
        }
        $location_icn = $this->output_iconic_value(0, 'location', false, false, '#999');
        $altitude_icn = $this->output_iconic_value(0, 'altitude', false, false, '#999');
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/StationLocation.php');
    }

    /**
     * Get content of the tools widget box.
     *
     * @since 3.5.0
     */
    public function tools_widget($n, $args) {
        $attributes = ((bool)get_option('live_weather_station_redirect_internal_links') ? ' target="_blank" rel="noopener noreferrer"' : '');
        $build_link = function($tab, $service, $label) use ($attributes) {
            $url = add_query_arg(array('page' => 'lws-stations', 'action' => 'form', 'tab' => $tab, 'service' => $service, 'id' => (string)$this->station_guid), admin_url('admin.php'));
            return '<a href="' . esc_url($url) . '"' . $attributes . '>' . esc_html($label) . '</a>';
        };
        $manage_link_icn = $this->output_iconic_value(0, 'module', false, false, '#999');
        $manage_link = $build_link('manage', 'modules', __('Manage modules', 'live-weather-station'));
        $import_link_icn = $this->output_iconic_value(0, 'import', false, false, '#999');
        $import_link = $build_link('import', 'data', __('Import historical data', 'live-weather-station'));
        $export_link_icn = $this->output_iconic_value(0, 'export', false, false, '#999');
        $export_link = $build_link('export', 'data', __('Export historical data', 'live-weather-station'));
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/StationTools.php');
    }

    /**
     * Get content of the datasharing widget box.
     *
     * @since 3.0.0
     */
    public function publishing_widget($n, $args) {
        $station = array();
        if (array_key_exists('station', $args['args'])) {
            $station = $args['args']['station'];
        }
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/StationPublishing.php');
    }

    /**
     * Get content of the visibility widget box (is the station shown to the visitors of the site?).
     *
     * @since 4.0.0
     */
    public function visibility_widget($n, $args) {
        $station = array();
        if (array_key_exists('station', $args['args'])) {
            $station = $args['args']['station'];
        }
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/StationVisibility.php');
    }

    /**
     * Get content of the station pages widget box.
     *
     * @since 3.8.0
     */
    public function stationpages_widget($n, $args) {
        $station = array();
        if (array_key_exists('station', $args['args'])) {
            $station = $args['args']['station'];
        }
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/StationPages.php');
    }

    /**
     * Get content of the publishing on... widget box.
     *
     * @since 3.0.0
     */
    public function sharing_widget($n, $args) {
        $station = array();
        if (array_key_exists('station', $args['args'])) {
            $station = $args['args']['station'];
        }
        $service = null;
        if (array_key_exists('service', $args['args'])) {
            $service = $args['args']['service'];
        }
        $connected = $station[$service.'_sync'];
        $user = $station[$service.'_user'];
        $password = $station[$service.'_password'];
        $needs_key = false;
        switch ($service) {
            case 'wow':
                $f1 = __('Station ID', 'live-weather-station');
                $f2 = __('Authentication key', 'live-weather-station');
                $url = 'https://wow.meteo.be/';
                break;
            case 'pws':
                $f1 = __('Station ID', 'live-weather-station');
                $f2 = __('Password', 'live-weather-station');
                $url = 'https://www.pwsweather.com/station/pws/' . rawurlencode($station['pws_user']);
                break;
            case 'owm':
                $f1 = '';
                $f2 = '';
                $url = 'https://home.openweathermap.org/';
                $needs_key = (get_option('live_weather_station_owm_apikey') == '');
                break;
            case 'wug':
                $f1 = __('Station ID', 'live-weather-station');
                // Weather Underground calls it the station key, shown in My Profile > My Devices.
                $f2 = __('Station key', 'live-weather-station');
                $url = 'https://www.wunderground.com/dashboard/pws/' . rawurlencode($station['wug_user']);
                break;
        }
        $target = ((bool)get_option('live_weather_station_redirect_external_links') ? ' target="_blank" rel="noopener noreferrer" ' : '');
        $shared = esc_html__('This station is currently shared on', 'live-weather-station') . ' <a href="' . esc_url($url) . '"' . $target . '>' . esc_html__('this page', 'live-weather-station') . '</a>';
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/StationSharing.php');
    }

    /**
     * Get content of the module widget box.
     *
     * @since 3.0.0
     */
    public function module_widget($n, $args) {
        $module = array();
        if (array_key_exists('module', $args['args'])) {
            $module = $args['args']['module'];
        }
        $module_icn = $this->output_iconic_value(0, 'module', false, false, '#999');
        $last_seen_icn = $this->output_iconic_value(0, 'last_seen', false, false, '#999');
        $firmware_icn = $this->output_iconic_value(0, 'firmware', false, false, '#999');
        $setup_icn = $this->output_iconic_value(0, 'first_setup', false, false, '#999');
        $refresh_icn = $this->output_iconic_value(0, 'refresh', false, false, '#999');
        $static_display = true;
        include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/StationModule.php');
    }
}