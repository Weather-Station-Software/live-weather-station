<?php

namespace WeatherStation\System\Options;

use WeatherStation\System\Logs\Logger;
use WeatherStation\System\Environment\Manager as EnvManager;

/**
 * Functionalities for options handling.
 *
 * @since 1.0.0
 */

trait Handling {

    private static $live_weather_station_partial_translation = 0 ;

    private static $live_weather_station_version = '-' ;
    private static $live_weather_station_logger_level = 5 ;
    private static $live_weather_station_logger_rotate = 10000 ;
    private static $live_weather_station_logger_retention = 14 ;
    private static $live_weather_station_analytics_cutoff = 7 ;

    private static $live_weather_station_quota_mode = 2 ;
    private static $live_weather_station_force_frontend_styling = true;
    private static $live_weather_station_mutation_observer = true;

    private static $live_weather_station_file_retention = 7 ;
    private static $live_weather_station_only_valid_files = true;
    private static $live_weather_station_logger_mask_sensitive = true;
    private static $live_weather_station_upload_allowed = false;

    private static $live_weather_station_footer_scripts = true;
    private static $live_weather_station_wait_for_dom = false;
    private static $live_weather_station_fa_mode = 0;
    private static $live_weather_station_advanced_mode = false;
    private static $live_weather_station_txt_cache_bypass = false;
    private static $live_weather_station_backend_cache = true;
    private static $live_weather_station_query_cache = true;
    private static $live_weather_station_frontend_cache = true;
    private static $live_weather_station_widget_cache = true;
    private static $live_weather_station_dgraph_cache = true;
    private static $live_weather_station_ygraph_cache = true;
    private static $live_weather_station_cgraph_cache = true;
    private static $live_weather_station_purge_cache = true;
    private static $live_weather_station_redirect_internal_links = false;
    private static $live_weather_station_redirect_external_links = true;
    private static $live_weather_station_time_shift_threshold = 30;
    private static $live_weather_station_auto_manage_netatmo = true;
    private static $live_weather_station_auto_manage_bloomsky = true;
    private static $live_weather_station_overload_hc = false;
    private static $live_weather_station_show_technical = false;
    private static $live_weather_station_show_analytics = false;
    private static $live_weather_station_show_tasks = false;
    private static $live_weather_station_cron_speed = 0;
    private static $live_weather_station_show_update = true;
    private static $live_weather_station_keep_tables = true;
    private static $live_weather_station_ajax_widget = false;
    private static $live_weather_station_collection_http_timeout = 45;
    private static $live_weather_station_rate_limit_public = 120;
    private static $live_weather_station_rate_limit_feed = 60;
    private static $live_weather_station_netatmo_import_rate = 50;
    private static $live_weather_station_late_collection_minutes = 60;
    private static $live_weather_station_cache_budget = 6000;
    private static $live_weather_station_cache_budget_text = 300;
    private static $live_weather_station_sharing_http_timeout = 45;
    private static $live_weather_station_system_http_timeout = 20;
    private static $live_weather_station_picture_retention = 31;
    private static $live_weather_station_video_retention = 31;

    private static $live_weather_station_map_zoom = 16;
    private static $live_weather_station_map_layer = 'X';

    private static $live_weather_station_netatmo_refresh_token = '';
    private static $live_weather_station_netatmo_access_token = '';
    private static $live_weather_station_netatmo_connected = false;
    private static $live_weather_station_netatmo_client_id = '';
    private static $live_weather_station_netatmo_client_secret = '';
    private static $live_weather_station_netatmo_own_keys = false;
    private static $live_weather_station_ambient_application_key = '';
    private static $live_weather_station_netatmohc_refresh_token = '';
    private static $live_weather_station_netatmohc_access_token = '';
    private static $live_weather_station_netatmohc_connected = false;
    private static $live_weather_station_netatmohc_client_id = '';
    private static $live_weather_station_netatmohc_client_secret = '';
    private static $live_weather_station_netatmohc_own_keys = false;
    private static $live_weather_station_bloomsky_key = '';
    private static $live_weather_station_bloomsky_connected = false;
    private static $live_weather_station_ambient_key = '';
    private static $live_weather_station_ambient_connected = false;
    private static $live_weather_station_owm_apikey = '';
    private static $live_weather_station_owm_tiles_apikey = '';
    private static $live_weather_station_owm_plan = 0;
    private static $live_weather_station_wug_apikey = '';
    private static $live_weather_station_wug_plan = 0;
    private static $live_weather_station_windy_apikey = '';
    private static $live_weather_station_windy_plan = 0;
    private static $live_weather_station_thunderforest_apikey = '';
    private static $live_weather_station_thunderforest_plan = 0;
    private static $live_weather_station_mapbox_apikey = '';
    private static $live_weather_station_mapbox_plan = 0;
    private static $live_weather_station_maptiler_apikey = '';
    private static $live_weather_station_stadia_apikey = '';
    private static $live_weather_station_maptiler_plan = 0;
    private static $live_weather_station_unit_temperature = 0;  
    private static $live_weather_station_unit_pressure = 0;     
    private static $live_weather_station_unit_wind_strength = 0;
    private static $live_weather_station_unit_altitude = 0;     
    private static $live_weather_station_unit_distance = 0;
    private static $live_weather_station_unit_psychrometry = 0;
    private static $live_weather_station_unit_rain_snow = 0;
    private static $live_weather_station_unit_gas = 0;
    private static $live_weather_station_measure_only = 0;
    private static $live_weather_station_obsolescence = 0;
    private static $live_weather_station_min_max_mode = 0;
    private static $live_weather_station_wind_semantics = 0;
    private static $live_weather_station_angle_semantics = 0;
    private static $live_weather_station_moon_icons = 0;
    private static $live_weather_station_lcd_font = 0;

    private static $live_weather_station_collect_history = false;
    private static $live_weather_station_build_history = false;
    private static $live_weather_station_full_history = false;
    private static $live_weather_station_retention_history = 5;

    private static $live_weather_station_retention_notifications = 30;

    private static $live_weather_station_styles_chart_cscheme_key = 'live_weather_station_styles_chart_cschemes';

    private static $live_weather_station_w_text_shadow_position = 'bottom-right';
    private static $live_weather_station_w_text_shadow_length = 'close';
    private static $live_weather_station_w_text_shadow_diffusion = 'medium';
    private static $live_weather_station_w_text_shadow_obscurity = 'light';
    private static $live_weather_station_w_text_shadow_color = '#000000';
    private static $live_weather_station_w_box_shadow_position = 'none';
    private static $live_weather_station_w_box_shadow_length = 'close';
    private static $live_weather_station_w_box_shadow_diffusion = 'medium';
    private static $live_weather_station_w_box_shadow_obscurity = 'light';
    private static $live_weather_station_w_box_shadow_color = '#000000';
    private static $live_weather_station_w_box_radius = 'medium';

    private static $do_not_export_import = array('live_weather_station_version', 'live_weather_station_logger_installed', 'live_weather_station_version');

    /**
     * Options that can be exported and imported, with the type of their value.
     * Types: bool, int, float, token (short identifier), color (#rrggbb), secret (credential, string), flag (connection state).
     * Any option which is not listed here is never written by an import (whatever its name).
     */
    private static $exportable_options = array(
        'live_weather_station_logger_level' => 'int', 'live_weather_station_logger_rotate' => 'int', 'live_weather_station_logger_retention' => 'int',
        'live_weather_station_analytics_cutoff' => 'int', 'live_weather_station_quota_mode' => 'int', 'live_weather_station_force_frontend_styling' => 'bool',
        'live_weather_station_mutation_observer' => 'bool', 'live_weather_station_logger_mask_sensitive' => 'bool', 'live_weather_station_file_retention' => 'int', 'live_weather_station_only_valid_files' => 'bool',
        'live_weather_station_upload_allowed' => 'bool', 'live_weather_station_footer_scripts' => 'bool',
        'live_weather_station_wait_for_dom' => 'bool', 'live_weather_station_fa_mode' => 'int', 'live_weather_station_advanced_mode' => 'bool',
        'live_weather_station_txt_cache_bypass' => 'bool', 'live_weather_station_backend_cache' => 'bool', 'live_weather_station_query_cache' => 'bool',
        'live_weather_station_frontend_cache' => 'bool', 'live_weather_station_widget_cache' => 'bool', 'live_weather_station_dgraph_cache' => 'bool',
        'live_weather_station_ygraph_cache' => 'bool', 'live_weather_station_cgraph_cache' => 'bool', 'live_weather_station_purge_cache' => 'bool',
        'live_weather_station_redirect_internal_links' => 'bool', 'live_weather_station_redirect_external_links' => 'bool',
        'live_weather_station_time_shift_threshold' => 'int', 'live_weather_station_auto_manage_netatmo' => 'bool', 'live_weather_station_auto_manage_bloomsky' => 'bool',
        'live_weather_station_overload_hc' => 'bool', 'live_weather_station_show_technical' => 'bool',
        'live_weather_station_show_analytics' => 'bool', 'live_weather_station_show_tasks' => 'bool', 
        'live_weather_station_cron_speed' => 'int', 'live_weather_station_show_update' => 'bool',
        'live_weather_station_keep_tables' => 'bool', 'live_weather_station_ajax_widget' => 'bool', 'live_weather_station_collection_http_timeout' => 'int', 'live_weather_station_rate_limit_public' => 'int', 'live_weather_station_rate_limit_feed' => 'int', 'live_weather_station_netatmo_import_rate' => 'int', 'live_weather_station_cache_budget' => 'int', 'live_weather_station_cache_budget_text' => 'int', 'live_weather_station_late_collection_minutes' => 'int',
        'live_weather_station_sharing_http_timeout' => 'int', 'live_weather_station_system_http_timeout' => 'int', 'live_weather_station_picture_retention' => 'int',
        'live_weather_station_video_retention' => 'int', 'live_weather_station_retention_notifications' => 'int', 'live_weather_station_partial_translation' => 'bool',
        'live_weather_station_map_zoom' => 'int', 'live_weather_station_map_layer' => 'token',
        'live_weather_station_netatmo_refresh_token' => 'secret', 'live_weather_station_ambient_application_key' => 'secret', 'live_weather_station_netatmo_access_token' => 'secret', 'live_weather_station_netatmo_connected' => 'flag', 'live_weather_station_netatmo_client_id' => 'secret', 'live_weather_station_netatmo_client_secret' => 'secret', 'live_weather_station_netatmo_own_keys' => 'flag',
        'live_weather_station_netatmohc_refresh_token' => 'secret', 'live_weather_station_netatmohc_access_token' => 'secret', 'live_weather_station_netatmohc_connected' => 'flag', 'live_weather_station_netatmohc_client_id' => 'secret', 'live_weather_station_netatmohc_client_secret' => 'secret', 'live_weather_station_netatmohc_own_keys' => 'flag',
        'live_weather_station_bloomsky_key' => 'secret', 'live_weather_station_bloomsky_connected' => 'flag',
        'live_weather_station_ambient_key' => 'secret', 'live_weather_station_ambient_connected' => 'flag',
        'live_weather_station_owm_apikey' => 'secret', 'live_weather_station_owm_tiles_apikey' => 'secret', 'live_weather_station_owm_plan' => 'int',
        'live_weather_station_wug_apikey' => 'secret', 'live_weather_station_wug_plan' => 'int',
        'live_weather_station_windy_apikey' => 'secret', 'live_weather_station_windy_plan' => 'int',
        'live_weather_station_thunderforest_apikey' => 'secret', 'live_weather_station_thunderforest_plan' => 'int',
        'live_weather_station_mapbox_apikey' => 'secret', 'live_weather_station_mapbox_plan' => 'int',
        'live_weather_station_maptiler_apikey' => 'secret', 'live_weather_station_maptiler_plan' => 'int',
        'live_weather_station_stadia_apikey' => 'secret',
        'live_weather_station_unit_temperature' => 'int', 'live_weather_station_unit_pressure' => 'int', 'live_weather_station_unit_wind_strength' => 'int',
        'live_weather_station_unit_altitude' => 'int', 'live_weather_station_unit_distance' => 'int', 'live_weather_station_unit_psychrometry' => 'int',
        'live_weather_station_unit_rain_snow' => 'int', 'live_weather_station_unit_gas' => 'int',
        'live_weather_station_measure_only' => 'int', 'live_weather_station_obsolescence' => 'int', 'live_weather_station_min_max_mode' => 'int',
        'live_weather_station_wind_semantics' => 'int', 'live_weather_station_angle_semantics' => 'int', 'live_weather_station_moon_icons' => 'int', 'live_weather_station_lcd_font' => 'int',
        'live_weather_station_collect_history' => 'bool', 'live_weather_station_build_history' => 'bool', 'live_weather_station_full_history' => 'bool',
        'live_weather_station_retention_history' => 'int',
        'live_weather_station_w_text_shadow_position' => 'token', 'live_weather_station_w_text_shadow_length' => 'token', 'live_weather_station_w_text_shadow_diffusion' => 'token',
        'live_weather_station_w_text_shadow_obscurity' => 'token', 'live_weather_station_w_text_shadow_color' => 'color',
        'live_weather_station_w_box_shadow_position' => 'token', 'live_weather_station_w_box_shadow_length' => 'token', 'live_weather_station_w_box_shadow_diffusion' => 'token',
        'live_weather_station_w_box_shadow_obscurity' => 'token', 'live_weather_station_w_box_shadow_color' => 'color', 'live_weather_station_w_box_radius' => 'token',
    );

    /**
     * Get the type of an exportable/importable option.
     *
     * @param string $name The name of the option.
     * @return string|boolean The type of the option (see $exportable_options), 'float' for thresholds, 'cschemes' for the color schemes option or false if the option can't be exported/imported.
     * @since 3.8.0
     */
    private static function get_exportable_option_type($name) {
        if (!is_string($name) || in_array($name, self::$do_not_export_import, true)) {
            return false;
        }
        if (array_key_exists($name, self::$exportable_options)) {
            return self::$exportable_options[$name];
        }
        if ($name === self::$live_weather_station_styles_chart_cscheme_key) {
            return 'cschemes';
        }
        if (array_key_exists($name, self::get_thresholds_options())) {
            return 'float';
        }
        return false;
    }

    /**
     * The range of the integer options that the settings screens bound: an imported value gets the same range.
     *
     * @return array array(min, max) by option name.
     * @since 4.0.0
     */
    private static function imported_int_ranges() {
        return array(
            'live_weather_station_analytics_cutoff' => array(3, 30),
            'live_weather_station_cache_budget' => array(0, 10000000),
            'live_weather_station_cache_budget_text' => array(0, 10000000),
            'live_weather_station_collection_http_timeout' => array(1, 90),
            'live_weather_station_file_retention' => array(1, 90),
            'live_weather_station_late_collection_minutes' => array(0, 10080),
            'live_weather_station_lcd_font' => array(0, 3),
            'live_weather_station_logger_retention' => array(2, 400),
            'live_weather_station_logger_rotate' => array(1000, 100000),
            'live_weather_station_netatmo_import_rate' => array(40, 400),
            'live_weather_station_rate_limit_feed' => array(0, 100000),
            'live_weather_station_rate_limit_public' => array(0, 100000),
            'live_weather_station_retention_history' => array(0, 600),
            'live_weather_station_retention_notifications' => array(1, 30),
            'live_weather_station_sharing_http_timeout' => array(1, 90),
            'live_weather_station_system_http_timeout' => array(1, 60),
            'live_weather_station_time_shift_threshold' => array(0, 300),
        );
    }

    /**
     * Check that an imported integer is in the range of its settings screen; any other integer is never negative nor
     * above 10,000,000, and an HTTP timeout never above 600 seconds.
     *
     * @param string $name The name of the option.
     * @param int $value The imported (already validated) integer.
     * @return boolean True if the value can be written.
     * @since 4.0.0
     */
    private static function is_imported_int_in_bounds($name, $value) {
        $ranges = self::imported_int_ranges();
        if (array_key_exists($name, $ranges)) {
            return ($value >= $ranges[$name][0]) && ($value <= $ranges[$name][1]);
        }
        if ($value < 0 || $value > 10000000) {
            return false;
        }
        if (substr($name, -13) === '_http_timeout' && $value > 600) {
            return false;
        }
        return true;
    }

    /**
     * The values accepted for the imported options which have a fixed list of choices.
     *
     * @return array The list of the values, by option name (the shadows are the same for the text and the box).
     * @since 4.0.0
     */
    private static function imported_choices() {
        $choices = array('live_weather_station_map_layer' => array('X'));
        foreach (array('text', 'box') as $kind) {
            $choices['live_weather_station_w_' . $kind . '_shadow_position'] = array('none', 'top-left', 'top-center', 'top-right', 'middle-left', 'middle-right', 'bottom-left', 'bottom-center', 'bottom-right');
            $choices['live_weather_station_w_' . $kind . '_shadow_length'] = array('close', 'medium', 'distant', 'faraway');
            $choices['live_weather_station_w_' . $kind . '_shadow_diffusion'] = array('precise', 'medium', 'soft');
            $choices['live_weather_station_w_' . $kind . '_shadow_obscurity'] = array('light', 'medium', 'strong');
        }
        $choices['live_weather_station_w_box_radius'] = array('none', 'short', 'medium', 'large');
        return $choices;
    }

    /**
     * Check that an imported value is one of the choices of its option, when the option has a fixed list of choices.
     *
     * @param string $name The name of the option.
     * @param mixed $value The imported (already validated) value.
     * @return boolean True if the value can be written.
     * @since 4.0.0
     */
    private static function is_imported_value_allowed($name, $value) {
        $choices = self::imported_choices();
        return !array_key_exists($name, $choices) || in_array($value, $choices[$name], true);
    }

    /**
     * Normalize and validate an imported option value.
     *
     * @param string $type The type of the option.
     * @param mixed $value The imported value.
     * @return mixed The clean value, or null if the value is not acceptable.
     * @since 3.8.0
     */
    private static function sanitize_imported_option($type, $value) {
        if ($type === 'cschemes') {
            if (!is_array($value)) {
                return null;
            }
            $result = array();
            foreach ($value as $id => $cscheme) {
                if (!is_string($id) || !preg_match('/^[a-z0-9_-]{1,20}$/', $id) || !is_array($cscheme) || !isset($cscheme['name']) || !is_scalar($cscheme['name']) || !isset($cscheme['colors']) || !is_array($cscheme['colors'])) {
                    continue;
                }
                $colors = array();
                foreach ($cscheme['colors'] as $color) {
                    if (!is_string($color) || !preg_match('/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color)) {
                        continue 2;
                    }
                    $colors[] = ltrim($color, '#');
                }
                $result[$id] = array('name' => sanitize_text_field((string)$cscheme['name']), 'colors' => $colors);
            }
            return (count($result) > 0 ? $result : null);
        }
        // All other options are scalars (and never PHP serialized data).
        if (!is_scalar($value) && $value !== null) {
            return null;
        }
        if (is_string($value) && is_serialized($value)) {
            return null;
        }
        switch ($type) {
            case 'bool':
            case 'flag':
                if ($value === true || $value === 1 || $value === '1') {
                    return 1;
                }
                if ($value === false || $value === null || $value === 0 || $value === '0' || $value === '') {
                    return 0;
                }
                return null;
            case 'int':
                return (is_int($value) || (is_string($value) && preg_match('/^-?[0-9]{1,12}$/', $value) === 1)) ? (int)$value : null;
            case 'float':
                return (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) ? $value + 0 : null;
            case 'token':
                return (is_string($value) && preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $value) === 1) ? $value : null;
            case 'color':
                return (is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1) ? $value : null;
            case 'secret':
                return (is_string($value) && strlen($value) <= 512 && preg_match('/^[\x21-\x7e]*$/', $value) === 1) ? $value : null;
        }
        return null;
    }

    /**
     * Get the thresholds options of the plugin.
     *
     * @return array The thresholds options of the plugin.
     *
     * @since 3.0.0
     */
    public static function get_thresholds_options() {
        $result = array();
        $thresholds = self::live_weather_station_thresholds();
        foreach ($thresholds as $measure => $threshold) {
            $s = 'live_weather_station_' . $measure;
            foreach ($threshold as $key => $val) {
                $result[$s.'_'.$key] = $val;
            }
        }
        return $result;
    }

    /**
     * Get the color schemes for the plugin.
     *
     * @return array The color schemes available for the plugin.
     * @since 3.6.0
     */
    public static function get_cschemes() {
        $result = get_option(self::$live_weather_station_styles_chart_cscheme_key, self::live_weather_station_cshemes());
        // Stored values can be overwritten (import): sanitize names and colors, shape is unchanged.
        if (is_array($result)) {
            foreach ($result as $key => $cscheme) {
                if (!is_array($cscheme)) {
                    continue;
                }
                if (isset($cscheme['name']) && is_scalar($cscheme['name'])) {
                    $result[$key]['name'] = sanitize_text_field((string)$cscheme['name']);
                }
                if (isset($cscheme['colors']) && is_array($cscheme['colors'])) {
                    foreach ($cscheme['colors'] as $i => $color) {
                        $result[$key]['colors'][$i] = preg_replace('/[^#0-9a-zA-Z]/', '', (string)$color);
                    }
                }
            }
        }
        return $result;
    }

    /**
     * Get the palette for the plugin.
     *
     * @param string $id The id of the color scheme.
     * @return array The corresponding palette.
     * @since 3.6.0
     */
    public static function get_cschemes_palette($id) {
        $cschemes = self::get_cschemes();
        if (array_key_exists(strtolower($id), $cschemes)) {
            return $cschemes[strtolower($id)]['colors'];
        }
        else {
            return array('fda403','f38d12','e9761a','de5d33','d24143','c6184f','a91352','8a1253');
        }
    }

    /**
     * Get the color scheme for the plugin.
     *
     * @param string $id The id of the color scheme.
     * @return array The corresponding scheme, or an empty array if the id is unknown.
     * @since 3.6.0
     */
    public static function get_cscheme($id) {
        $cschemes = self::get_cschemes();
        if (array_key_exists(strtolower($id), $cschemes)) {
            return array('id' => $id, 'detail' => $cschemes[strtolower($id)]);
        }
        return array();
    }

    /**
     * Update the color scheme.
     *
     * @param string $id The id of the color scheme.
     * @param array $value The value of the color scheme.
     * @since 3.6.0
     */
    public static function update_cscheme($id, $value) {
        $cschemes = self::get_cschemes();
        $id = strtolower((string)$id);
        $sanitized = array_key_exists($id, $cschemes) ? self::sanitize_imported_option('cschemes', array($id => $value)) : null;
        if ($sanitized !== null) {
            $cschemes[$id] = $sanitized[$id];
            update_option(self::$live_weather_station_styles_chart_cscheme_key, $cschemes);
        }
    }

    /**
     * Get the thresholds available for the plugin.
     *
     * @return array The thresholds available for the plugin.
     * @since 3.0.0
     */
    public static function get_thresholds() {
        $result = array();
        $thresholds = self::live_weather_station_thresholds();
        foreach ($thresholds as $measure => $threshold) {
            $result[] = $measure;
        }
        return $result;
    }

    /**
     * Get the color schemes for charts.
     *
     * @return array The color schemes.
     * @since 3.6.0
     */
    protected static function live_weather_station_cshemes(){
        return array(
            'cs00' => array('name' => __('Customized palette','live-weather-station') . ' #1', 'colors' => array('fda403','f38d12','e9761a','de5d33','d24143','c6184f','a91352','8a1253')),
            'cs01' => array('name' => __('Customized palette','live-weather-station') . ' #2', 'colors' => array('8a79af','b283ae','d58ead','e2a4ab','f0b9a9','fdcea6','ffe7b2','ffffc1')),
            'cs02' => array('name' => __('Customized palette','live-weather-station') . ' #3', 'colors' => array('13334c','114269','075288','6281ab','bcc5d0','fee1c9','ffa36e','fd5f00')),
            'cs03' => array('name' => __('Customized palette','live-weather-station') . ' #4', 'colors' => array('00a8b5','5a81a9','72589c','9b448e','c93880','eb496d','f5864d','fbb901')),
            'cs04' => array('name' => __('Customized palette','live-weather-station') . ' #5', 'colors' => array('618685','699899','71aaae','79bdc2','85d0d6','b1ded7','d9ecd8','fefbd8')),
            'cs05' => array('name' => __('Customized palette','live-weather-station') . ' #6', 'colors' => array('08141e','0f2a3f','20394f','4e495f','816271','997577','c3a38a','f6d6bd')),
        );
    }

    /**
     * Get the thresholds for all measurements types.
     *
     * @return array The min, max, low alarm and high alarm values.
     *
     * @since 3.0.0
     */
    protected static function live_weather_station_thresholds() {
        return array (
            'alt_density' => array (            'min_value' => -1000,
                                                'max_value' => 500,
                                                'min_alarm' => -1000,
                                                'max_alarm' => 500,
                                                'min_boundary' => -1500,
                                                'max_boundary' => 1000),
            'alt_pressure' => array (            'min_value' => -1000,
                                                'max_value' => 500,
                                                'min_alarm' => -1000,
                                                'max_alarm' => 500,
                                                'min_boundary' => -1500,
                                                'max_boundary' => 1000),
            'pressure' => array (               'min_value' => 900,
                                                'max_value' => 1080,
                                                'min_alarm' => 1000,
                                                'max_alarm' => 1025,
                                                'min_boundary' => 850,
                                                'max_boundary' => 1100),
            'pressure_sl' => array (            'min_value' => 900,
                                                'max_value' => 1080,
                                                'min_alarm' => 1000,
                                                'max_alarm' => 1025,
                                                'min_boundary' => 850,
                                                'max_boundary' => 1100),
            'humint' => array (                 'min_value' => 30,
                                                'max_value' => 90,
                                                'min_alarm' => 35,
                                                'max_alarm' => 55,
                                                'min_boundary' => 0,
                                                'max_boundary' => 100),
            'humext' => array (                 'min_value' => 0,
                                                'max_value' => 100,
                                                'min_alarm' => 25,
                                                'max_alarm' => 75,
                                                'min_boundary' => 0,
                                                'max_boundary' => 100),
            'tempint' => array (                'min_value' => 10,
                                                'max_value' => 25,
                                                'min_alarm' => 16,
                                                'max_alarm' => 22,
                                                'min_boundary' => -30,
                                                'max_boundary' => 50),
            'tempext' => array (                'min_value' => -20,
                                                'max_value' => 40,
                                                'min_alarm' => 0,
                                                'max_alarm' => 30,
                                                'min_boundary' => -70,
                                                'max_boundary' => 50),
            'dew_point' => array (              'min_value' => 0,
                                                'max_value' => 20,
                                                'min_alarm' => 0,
                                                'max_alarm' => 0,
                                                'min_boundary' => 0,
                                                'max_boundary' => 50),
            'frost_point' => array (            'min_value' => -20,
                                                'max_value' => 0,
                                                'min_alarm' => 0,
                                                'max_alarm' => 0,
                                                'min_boundary' => -70,
                                                'max_boundary' => 5),
            'heat_index' => array (             'min_value' => 21,
                                                'max_value' => 43,
                                                'min_alarm' => 20,
                                                'max_alarm' => 39,
                                                'min_boundary' => 20,
                                                'max_boundary' => 50),
            'humidex' => array (                'min_value' => 21,
                                                'max_value' => 43,
                                                'min_alarm' => 20,
                                                'max_alarm' => 44,
                                                'min_boundary' => 20,
                                                'max_boundary' => 50),
            'steadman' => array (               'min_value' => 21,
                                                'max_value' => 43,
                                                'min_alarm' => 20,
                                                'max_alarm' => 44,
                                                'min_boundary' => 20,
                                                'max_boundary' => 50),
            'summer_simmer' => array (          'min_value' => -10,
                                                'max_value' => 50,
                                                'min_alarm' => -10,
                                                'max_alarm' => 30,
                                                'min_boundary' => -10,
                                                'max_boundary' => 50),
            'delta_t' => array (                'min_value' => -8,
                                                'max_value' => 8,
                                                'min_alarm' => -10,
                                                'max_alarm' => 10,
                                                'min_boundary' => -10,
                                                'max_boundary' => 10),
            'wind_chill' => array (             'min_value' => -40,
                                                'max_value' => 10,
                                                'min_alarm' => 0,
                                                'max_alarm' => 0,
                                                'min_boundary' => -120,
                                                'max_boundary' => 10),
            'cloud_ceiling' => array (          'min_value' => 0,
                                                'max_value' => 3000,
                                                'min_alarm' => 30,
                                                'max_alarm' => 3000,
                                                'min_boundary' => 0,
                                                'max_boundary' => 9000),
            'cloud_cover' => array (            'min_value' => 0,
                                                'max_value' => 100,
                                                'min_alarm' => 0,
                                                'max_alarm' => 100,
                                                'min_boundary' => 0,
                                                'max_boundary' => 100),
            'rain' => array (                   'min_value' => 0,
                                                'max_value' => 10,
                                                'min_alarm' => 0,
                                                'max_alarm' => 8,
                                                'min_boundary' => 0,
                                                'max_boundary' => 100),
            'rain_hour_aggregated' => array (   'min_value' => 0,
                                                'max_value' => 20,
                                                'min_alarm' => 0,
                                                'max_alarm' => 10,
                                                'min_boundary' => 0,
                                                'max_boundary' => 100),
            'rain_day_aggregated' => array (    'min_value' => 0,
                                                'max_value' => 40,
                                                'min_alarm' => 0,
                                                'max_alarm' => 20,
                                                'min_boundary' => 0,
                                                'max_boundary' => 300),
            'rain_month_aggregated' => array (  'min_value' => 0,
                                                'max_value' => 100,
                                                'min_alarm' => 0,
                                                'max_alarm' => 50,
                                                'min_boundary' => 0,
                                                'max_boundary' => 1000),
            'rain_year_aggregated' => array (   'min_value' => 0,
                                                'max_value' => 1000,
                                                'min_alarm' => 0,
                                                'max_alarm' => 500,
                                                'min_boundary' => 0,
                                                'max_boundary' => 3000),
            'snow' => array (                   'min_value' => 0,
                                                'max_value' => 500,
                                                'min_alarm' => 0,
                                                'max_alarm' => 200,
                                                'min_boundary' => 0,
                                                'max_boundary' => 1000),
            'windangle' => array (              'min_value' => 0,
                                                'max_value' => 360,
                                                'min_alarm' => 0,
                                                'max_alarm' => 0,
                                                'min_boundary' => 0,
                                                'max_boundary' => 360),
            'windstrength' => array (           'min_value' => 0,
                                                'max_value' => 100,
                                                'min_alarm' => 0,
                                                'max_alarm' => 70,
                                                'min_boundary' => 0,
                                                'max_boundary' => 250),
            'visibility' => array (             'min_value' => 0,
                                                'max_value' => 20000,
                                                'min_alarm' => 1000,
                                                'max_alarm' => 20000,
                                                'min_boundary' => 0,
                                                'max_boundary' => 40000),
            'co2' => array (                    'min_value' => 0,
                                                'max_value' => 2000,
                                                'min_alarm' => 0,
                                                'max_alarm' => 1000,
                                                'min_boundary' => 0,
                                                'max_boundary' => 5000),
            'o3' => array (                     'min_value' => 100,
                                                'max_value' => 500,
                                                'min_alarm' => 200,
                                                'max_alarm' => 1000,
                                                'min_boundary' => 0,
                                                'max_boundary' => 1000),
            'co' => array (                     'min_value' => 0.1,
                                                'max_value' => 0.2,
                                                'min_alarm' => 0.11,
                                                'max_alarm' => 0.18,
                                                'min_boundary' => 0,
                                                'max_boundary' => 0.5),
            // Air quality from the OpenWeather Air Pollution API (#103): index 1 to 5, concentrations in µg/m³ (alarms on the
            // EU hourly or daily limits). The NAPollution module is not checked against the boundaries when it is stored.
            'aqi' => array (                   'min_value' => 1,
                                                'max_value' => 5,
                                                'min_alarm' => 1,
                                                'max_alarm' => 4,
                                                'min_boundary' => 1,
                                                'max_boundary' => 5),
            'pm25' => array (                  'min_value' => 0,
                                                'max_value' => 50,
                                                'min_alarm' => 0,
                                                'max_alarm' => 25,
                                                'min_boundary' => 0,
                                                'max_boundary' => 500),
            'pm10' => array (                  'min_value' => 0,
                                                'max_value' => 100,
                                                'min_alarm' => 0,
                                                'max_alarm' => 50,
                                                'min_boundary' => 0,
                                                'max_boundary' => 1000),
            'no_conc' => array (               'min_value' => 0,
                                                'max_value' => 200,
                                                'min_alarm' => 0,
                                                'max_alarm' => 200,
                                                'min_boundary' => 0,
                                                'max_boundary' => 1000),
            'no2_conc' => array (              'min_value' => 0,
                                                'max_value' => 200,
                                                'min_alarm' => 0,
                                                'max_alarm' => 200,
                                                'min_boundary' => 0,
                                                'max_boundary' => 1000),
            'o3_conc' => array (               'min_value' => 0,
                                                'max_value' => 240,
                                                'min_alarm' => 0,
                                                'max_alarm' => 180,
                                                'min_boundary' => 0,
                                                'max_boundary' => 1000),
            'so2_conc' => array (              'min_value' => 0,
                                                'max_value' => 350,
                                                'min_alarm' => 0,
                                                'max_alarm' => 350,
                                                'min_boundary' => 0,
                                                'max_boundary' => 2000),
            'co_conc' => array (               'min_value' => 0,
                                                'max_value' => 10000,
                                                'min_alarm' => 0,
                                                'max_alarm' => 10000,
                                                'min_boundary' => 0,
                                                'max_boundary' => 50000),
            'nh3_conc' => array (              'min_value' => 0,
                                                'max_value' => 200,
                                                'min_alarm' => 0,
                                                'max_alarm' => 200,
                                                'min_boundary' => 0,
                                                'max_boundary' => 1000),
            'noise' => array (                  'min_value' => 0,
                                                'max_value' => 90,
                                                'min_alarm' => 0,
                                                'max_alarm' => 55,
                                                'min_boundary' => 0,
                                                'max_boundary' => 100),
            'health_idx' => array (             'min_value' => 0,
                                                'max_value' => 100,
                                                'min_alarm' => 40,
                                                'max_alarm' => 100,
                                                'min_boundary' => 0,
                                                'max_boundary' => 100),
            'cbi' => array (                    'min_value' => -20,
                                                'max_value' => 120,
                                                'min_alarm' => -20,
                                                'max_alarm' => 75,
                                                'min_boundary' => -30,
                                                'max_boundary' => 160),
            'emc' => array (                    'min_value' => 0,
                                                'max_value' => 30,
                                                'min_alarm' => 5,
                                                'max_alarm' => 20,
                                                'min_boundary' => 0,
                                                'max_boundary' => 30),
            'air_density' => array (            'min_value' => 1,
                                                'max_value' => 2,
                                                'min_alarm' => 1.2,
                                                'max_alarm' => 1.8,
                                                'min_boundary' => 1,
                                                'max_boundary' => 2),
            'specific_enthalpy' => array (      'min_value' => 5000,
                                                'max_value' => 100000,
                                                'min_alarm' => 5000,
                                                'max_alarm' => 100000,
                                                'min_boundary' => 5000,
                                                'max_boundary' => 100000),
            'vapor_pressure' => array (         'min_value' => 500,
                                                'max_value' => 10000,
                                                'min_alarm' => 500,
                                                'max_alarm' => 10000,
                                                'min_boundary' => 500,
                                                'max_boundary' => 10000),
            'absolute_humidity' => array (      'min_value' => 0.0005,
                                                'max_value' => 0.05,
                                                'min_alarm' => 0.005,
                                                'max_alarm' => 0.05,
                                                'min_boundary' => 0.00001,
                                                'max_boundary' => 0.05),
            'uv_index' => array (               'min_value' => 0,
                                                'max_value' => 12,
                                                'min_alarm' => 0,
                                                'max_alarm' => 8,
                                                'min_boundary' => 0,
                                                'max_boundary' => 15),
            'irradiance' => array (             'min_value' => 0,
                                                'max_value' => 2000,
                                                'min_alarm' => 0,
                                                'max_alarm' => 2000,
                                                'min_boundary' => 0,
                                                'max_boundary' => 5000),
            'sunshine' => array (               'min_value' => 0,
                                                'max_value' => 86400,
                                                'min_alarm' => 1000,
                                                'max_alarm' => 40000,
                                                'min_boundary' => 0,
                                                'max_boundary' => 86400),
            'illuminance' => array (            'min_value' => 0,
                                                'max_value' => 110000,
                                                'min_alarm' => 0,
                                                'max_alarm' => 110000,
                                                'min_boundary' => 0,
                                                'max_boundary' => 120000),
            'soil_temperature' => array (       'min_value' => -5,
                                                'max_value' => 36,
                                                'min_alarm' => 0,
                                                'max_alarm' => 36,
                                                'min_boundary' => -20,
                                                'max_boundary' => 40),
            'leaf_wetness' => array (           'min_value' => 0,
                                                'max_value' => 100,
                                                'min_alarm' => 0,
                                                'max_alarm' => 40,
                                                'min_boundary' => 0,
                                                'max_boundary' => 100),
            'evapotranspiration' => array (     'min_value' => 0,
                                                'max_value' => 100,
                                                'min_alarm' => 0,
                                                'max_alarm' => 40,
                                                'min_boundary' => 0,
                                                'max_boundary' => 200),
            'moisture_content' => array (       'min_value' => 0,
                                                'max_value' => 100,
                                                'min_alarm' => 20,
                                                'max_alarm' => 70,
                                                'min_boundary' => 0,
                                                'max_boundary' => 100),
            'moisture_tension' => array (       'min_value' => 0,
                                                'max_value' => 30000,
                                                'min_alarm' => 0,
                                                'max_alarm' => 1000,
                                                'min_boundary' => 0,
                                                'max_boundary' => 60000),
            'strike_instant' => array (         'min_value' => 0,
                                                'max_value' => 10,
                                                'min_alarm' => 0,
                                                'max_alarm' => 2,
                                                'min_boundary' => 0,
                                                'max_boundary' => 10),
            'strike_count' => array (           'min_value' => 0,
                                                'max_value' => 20,
                                                'min_alarm' => 0,
                                                'max_alarm' => 20,
                                                'min_boundary' => 0,
                                                'max_boundary' => 10000),
            'strike_distance' => array (        'min_value' => 0,
                                                'max_value' => 20000,
                                                'min_alarm' => 5000,
                                                'max_alarm' => 20000,
                                                'min_boundary' => 0,
                                                'max_boundary' => 50000),
            'strike_bearing' => array (         'min_value' => 0,
                                                'max_value' => 360,
                                                'min_alarm' => 0,
                                                'max_alarm' => 0,
                                                'min_boundary' => 0,
                                                'max_boundary' => 360),
        );
    }

    /**
     * Delete the color schemes of the plugin.
     *
     * @since 3.6.0
     */
    protected static function delete_cschemes_options() {
        delete_option(self::$live_weather_station_styles_chart_cscheme_key);
    }

    /**
     * Delete the thresholds options of the plugin.
     *
     * @since 3.0.0
     */
    protected static function delete_thresholds_options() {
        $thresholds = self::get_thresholds_options();
        foreach ($thresholds as $key => $val) {
            delete_option($key);
        }
    }

    /**
     * Init the color schemes of the plugin.
     *
     * @param $id string Optional. Init only specified id.
     * @since 3.6.0
     */
    public static function init_cschemes_options($id=null) {
        if (isset($id)) {
            $sc = get_option(self::$live_weather_station_styles_chart_cscheme_key, self::live_weather_station_cshemes());
            $init = self::live_weather_station_cshemes();
            if (array_key_exists($id, $sc) && array_key_exists($id, $init)) {
                $sc[$id] = $init[$id];
                update_option(self::$live_weather_station_styles_chart_cscheme_key, $sc);
            }
        }
        else {
            update_option(self::$live_weather_station_styles_chart_cscheme_key, self::live_weather_station_cshemes());
        }
    }

    /**
     * Init the thresholds options of the plugin.
     *
     * @since 3.0.0
     */
    protected static function init_thresholds_options() {
        $thresholds = self::get_thresholds_options();
        foreach ($thresholds as $key => $val) {
            update_option($key, $val);
        }
    }

    /**
     * Delete all the options of the plugin.
     *
     * @since 1.0.0
     */
    protected static function delete_options() {
        delete_option('live_weather_station_use_cdn');
        delete_option('live_weather_station_only_valid_files');
        delete_option('live_weather_station_logger_mask_sensitive');
        delete_option('live_weather_station_upload_allowed');
        delete_option('live_weather_station_footer_scripts');
        delete_option('live_weather_station_wait_for_dom');
        delete_option('live_weather_station_fa_mode');
        delete_option('live_weather_station_partial_translation');
        delete_option('live_weather_station_news_consent');
        delete_option('live_weather_station_news_last');
        delete_option('live_weather_station_version');
        delete_option('live_weather_station_last_update');
        delete_option('live_weather_station_rewrite_flushed');
        delete_option('live_weather_station_logger_level');
        delete_option('live_weather_station_logger_rotate');
        delete_option('live_weather_station_logger_retention');
        delete_option('live_weather_station_file_retention');
        delete_option('live_weather_station_netatmo_refresh_token');
        delete_option('live_weather_station_netatmo_access_token');
        delete_option('live_weather_station_netatmo_connected');
        delete_option('live_weather_station_netatmo_client_id');
        delete_option('live_weather_station_netatmo_client_secret');
        delete_option('live_weather_station_netatmo_own_keys');
        delete_option('live_weather_station_ambient_application_key');
        delete_option('live_weather_station_netatmohc_refresh_token');
        delete_option('live_weather_station_netatmohc_access_token');
        delete_option('live_weather_station_netatmohc_connected');
        delete_option('live_weather_station_netatmohc_client_id');
        delete_option('live_weather_station_netatmohc_client_secret');
        delete_option('live_weather_station_netatmohc_own_keys');
        delete_option('live_weather_station_bloomsky_connected');
        delete_option('live_weather_station_bloomsky_key');
        delete_option('live_weather_station_ambient_connected');
        delete_option('live_weather_station_ambient_key');
        delete_option('live_weather_station_owm_apikey');
        delete_option('live_weather_station_owm_tiles_apikey');
        delete_option('live_weather_station_owm_plan');
        delete_option('live_weather_station_wug_apikey');
        delete_option('live_weather_station_wug_plan');
        delete_option('live_weather_station_windy_apikey');
        delete_option('live_weather_station_windy_plan');
        delete_option('live_weather_station_thunderforest_apikey');
        delete_option('live_weather_station_thunderforest_plan');
        delete_option('live_weather_station_mapbox_apikey');
        delete_option('live_weather_station_mapbox_plan');
        delete_option('live_weather_station_maptiler_apikey');
        delete_option('live_weather_station_maptiler_plan');
        delete_option('live_weather_station_stadia_apikey');
        delete_option('live_weather_station_navionics_apikey'); // Retired in 4.0.0, still removed on uninstall.
        delete_option('live_weather_station_unit_temperature');
        delete_option('live_weather_station_unit_pressure');
        delete_option('live_weather_station_unit_wind_strength');
        delete_option('live_weather_station_unit_altitude');
        delete_option('live_weather_station_unit_distance');
        delete_option('live_weather_station_unit_psychrometry');
        delete_option('live_weather_station_unit_rain_snow');
        delete_option('live_weather_station_unit_gas');
        delete_option('live_weather_station_measure_only');
        delete_option('live_weather_station_obsolescence');
        delete_option('live_weather_station_min_max_mode');
        delete_option('live_weather_station_wind_semantics');
        delete_option('live_weather_station_angle_semantics');
        delete_option('live_weather_station_moon_icons');
        delete_option('live_weather_station_lcd_font');
        delete_option('live_weather_station_logger_installed');
        delete_option('live_weather_station_advanced_mode');
        delete_option('live_weather_station_txt_cache_bypass');
        delete_option('live_weather_station_frontend_cache');
        delete_option('live_weather_station_widget_cache');
        delete_option('live_weather_station_dgraph_cache');
        delete_option('live_weather_station_ygraph_cache');
        delete_option('live_weather_station_cgraph_cache');
        delete_option('live_weather_station_query_cache');
        delete_option('live_weather_station_backend_cache');
        delete_option('live_weather_station_redirect_internal_links');
        delete_option('live_weather_station_redirect_external_links');
        delete_option('live_weather_station_time_shift_threshold');
        delete_option('live_weather_station_map_zoom');
        delete_option('live_weather_station_map_layer');
        delete_option('live_weather_station_auto_manage_netatmo');
        delete_option('live_weather_station_auto_manage_bloomsky');
        delete_option('live_weather_station_overload_hc');
        delete_option('live_weather_station_show_technical');
        delete_option('live_weather_station_show_analytics');
        delete_option('live_weather_station_show_tasks');
        delete_option('live_weather_station_analytics_cutoff');
        delete_option('live_weather_station_auto_update');
        delete_option('live_weather_station_quota_mode');
        delete_option('live_weather_station_force_frontend_styling');
        delete_option('live_weather_station_cron_speed');
        delete_option('live_weather_station_show_update');
        delete_option('live_weather_station_wow_be_notice');
        delete_option('live_weather_station_plugin_stat');
        delete_option('live_weather_station_misc_stat');
        delete_option('live_weather_station_translation_stat');
        delete_option('live_weather_station_keep_tables');
        delete_option('live_weather_station_ajax_widget');
        delete_option('live_weather_station_collection_http_timeout');
        delete_option('live_weather_station_rate_limit_public');
        delete_option('live_weather_station_rate_limit_feed');
        delete_option('live_weather_station_netatmo_import_rate');
        delete_option('live_weather_station_late_collection_minutes');
        delete_option('live_weather_station_cache_budget');
        delete_option('live_weather_station_cache_budget_text');
        delete_option('live_weather_station_sharing_http_timeout');
        delete_option('live_weather_station_system_http_timeout');
        delete_option('live_weather_station_picture_retention');
        delete_option('live_weather_station_video_retention');
        delete_option('live_weather_station_collect_history');
        delete_option('live_weather_station_build_history');
        delete_option('live_weather_station_full_history');
        delete_option('live_weather_station_retention_history');
        delete_option('live_weather_station_retention_notifications');
        delete_option('live_weather_station_purge_cache');
        delete_option('live_weather_station_mutation_observer');
        delete_option('live_weather_station_w_text_shadow_position');
        delete_option('live_weather_station_w_text_shadow_length');
        delete_option('live_weather_station_w_text_shadow_diffusion');
        delete_option('live_weather_station_w_text_shadow_obscurity');
        delete_option('live_weather_station_w_text_shadow_color');
        delete_option('live_weather_station_w_box_shadow_position');
        delete_option('live_weather_station_w_box_shadow_length');
        delete_option('live_weather_station_w_box_shadow_diffusion');
        delete_option('live_weather_station_w_box_shadow_obscurity');
        delete_option('live_weather_station_w_box_shadow_color');
        delete_option('live_weather_station_w_box_radius');
        self::delete_thresholds_options();
        self::delete_cschemes_options();
    }

    /**
     * Init the Netatmo options of the plugin.
     *
     * @since 3.0.0
     */
    protected static function init_netatmo_options() {
        update_option('live_weather_station_netatmo_refresh_token', self::$live_weather_station_netatmo_refresh_token);
        update_option('live_weather_station_netatmo_access_token', self::$live_weather_station_netatmo_access_token);
        update_option('live_weather_station_netatmo_connected', (self::$live_weather_station_netatmo_connected ? 1 : 0));
        update_option('live_weather_station_netatmo_own_keys', (self::$live_weather_station_netatmo_own_keys ? 1 : 0));
    }


    /**
     * Init the Bloomsky options of the plugin.
     *
     * @since 3.6.0
     */
    protected static function init_bloomsky_options() {
        update_option('live_weather_station_bloomsky_key', self::$live_weather_station_bloomsky_key);
        update_option('live_weather_station_bloomsky_connected', (self::$live_weather_station_bloomsky_connected ? 1 : 0));
    }

    /**
     * Init the Ambient options of the plugin.
     *
     * @since 3.6.0
     */
    protected static function init_ambient_options() {
        update_option('live_weather_station_ambient_key', self::$live_weather_station_ambient_key);
        update_option('live_weather_station_ambient_connected', (self::$live_weather_station_ambient_connected ? 1 : 0));
    }


    /**
     * Init the NetatmoHC options of the plugin.
     *
     * @since 3.1.0
     */
    protected static function init_netatmohc_options() {
        update_option('live_weather_station_netatmohc_refresh_token', self::$live_weather_station_netatmohc_refresh_token);
        update_option('live_weather_station_netatmohc_access_token', self::$live_weather_station_netatmohc_access_token);
        update_option('live_weather_station_netatmohc_connected', (self::$live_weather_station_netatmohc_connected ? 1 : 0));
        update_option('live_weather_station_netatmohc_own_keys', (self::$live_weather_station_netatmohc_own_keys ? 1 : 0));
    }

    /**
     * Init the OpenWeatherMap options of the plugin.
     *
     * @since 3.0.0
     */
    protected static function init_owm_options() {
        update_option('live_weather_station_owm_apikey', self::$live_weather_station_owm_apikey);
        update_option('live_weather_station_owm_tiles_apikey', self::$live_weather_station_owm_tiles_apikey);
        update_option('live_weather_station_owm_plan', self::$live_weather_station_owm_plan);
    }

    /**
     * Init the WeatherUnderground options of the plugin.
     *
     * @since 3.0.0
     */
    protected static function init_wug_options() {
        update_option('live_weather_station_wug_apikey', self::$live_weather_station_wug_apikey);
        update_option('live_weather_station_wug_plan', self::$live_weather_station_wug_plan);
    }

    /**
     * Init the Windy options of the plugin.
     *
     * @since 3.7.0
     */
    protected static function init_windy_options() {
        update_option('live_weather_station_windy_apikey', self::$live_weather_station_windy_apikey);
        update_option('live_weather_station_windy_plan', self::$live_weather_station_windy_plan);
    }

    /**
     * Init the Thunderforest options of the plugin.
     *
     * @since 3.7.0
     */
    protected static function init_thunderforest_options() {
        update_option('live_weather_station_thunderforest_apikey', self::$live_weather_station_thunderforest_apikey);
        update_option('live_weather_station_thunderforest_plan', self::$live_weather_station_thunderforest_plan);
    }

    /**
     * Init the Mapbox options of the plugin.
     *
     * @since 3.7.0
     */
    protected static function init_mapbox_options() {
        update_option('live_weather_station_mapbox_apikey', self::$live_weather_station_mapbox_apikey);
        update_option('live_weather_station_mapbox_plan', self::$live_weather_station_mapbox_plan);
    }

    /**
     * Init the Maptiler options of the plugin.
     *
     * @since 3.8.0
     */
    protected static function init_maptiler_options() {
        update_option('live_weather_station_maptiler_apikey', self::$live_weather_station_maptiler_apikey);
        update_option('live_weather_station_maptiler_plan', self::$live_weather_station_maptiler_plan);
    }

    /**
     * Init the Stadia Maps options of the plugin.
     *
     * @since 4.0.0
     */
    protected static function init_stadia_options() {
        update_option('live_weather_station_stadia_apikey', self::$live_weather_station_stadia_apikey);
    }

    /**
     * Init the system options of the plugin.
     *
     * @since 3.0.0
     */
    protected static function init_system_options() {
        update_option('live_weather_station_only_valid_files', self::$live_weather_station_only_valid_files);
        update_option('live_weather_station_logger_mask_sensitive', self::$live_weather_station_logger_mask_sensitive);
        update_option('live_weather_station_upload_allowed', self::$live_weather_station_upload_allowed);
        update_option('live_weather_station_footer_scripts', self::$live_weather_station_footer_scripts);
        update_option('live_weather_station_wait_for_dom', self::$live_weather_station_wait_for_dom);
        update_option('live_weather_station_fa_mode', self::$live_weather_station_fa_mode);
        update_option('live_weather_station_logger_level', self::$live_weather_station_logger_level);
        update_option('live_weather_station_logger_rotate', self::$live_weather_station_logger_rotate);
        update_option('live_weather_station_logger_retention', self::$live_weather_station_logger_retention);
        update_option('live_weather_station_file_retention', self::$live_weather_station_file_retention);
        update_option('live_weather_station_txt_cache_bypass', self::$live_weather_station_txt_cache_bypass);
        update_option('live_weather_station_frontend_cache', self::$live_weather_station_frontend_cache);
        update_option('live_weather_station_widget_cache', self::$live_weather_station_widget_cache);
        update_option('live_weather_station_dgraph_cache', self::$live_weather_station_dgraph_cache);
        update_option('live_weather_station_ygraph_cache', self::$live_weather_station_ygraph_cache);
        update_option('live_weather_station_cgraph_cache', self::$live_weather_station_cgraph_cache);
        update_option('live_weather_station_query_cache', self::$live_weather_station_query_cache);
        update_option('live_weather_station_backend_cache', self::$live_weather_station_backend_cache);
        update_option('live_weather_station_purge_cache', self::$live_weather_station_purge_cache);
        update_option('live_weather_station_redirect_internal_links', self::$live_weather_station_redirect_internal_links);
        update_option('live_weather_station_redirect_external_links', self::$live_weather_station_redirect_external_links);
        update_option('live_weather_station_time_shift_threshold', self::$live_weather_station_time_shift_threshold);
        update_option('live_weather_station_auto_manage_netatmo', self::$live_weather_station_auto_manage_netatmo);
        update_option('live_weather_station_auto_manage_bloomsky', self::$live_weather_station_auto_manage_bloomsky);
        update_option('live_weather_station_overload_hc', self::$live_weather_station_overload_hc);
        update_option('live_weather_station_show_technical', self::$live_weather_station_show_technical);
        update_option('live_weather_station_show_analytics', self::$live_weather_station_show_analytics);
        update_option('live_weather_station_show_tasks', self::$live_weather_station_show_tasks);
        update_option('live_weather_station_keep_tables', self::$live_weather_station_keep_tables);
        update_option('live_weather_station_ajax_widget', self::$live_weather_station_ajax_widget);
        update_option('live_weather_station_analytics_cutoff', self::$live_weather_station_analytics_cutoff);
        update_option('live_weather_station_quota_mode', self::$live_weather_station_quota_mode);
        update_option('live_weather_station_force_frontend_styling', self::$live_weather_station_force_frontend_styling);
        update_option('live_weather_station_cron_speed', self::$live_weather_station_cron_speed);
        update_option('live_weather_station_collection_http_timeout', self::$live_weather_station_collection_http_timeout);
        update_option('live_weather_station_rate_limit_public', self::$live_weather_station_rate_limit_public);
        update_option('live_weather_station_rate_limit_feed', self::$live_weather_station_rate_limit_feed);
        update_option('live_weather_station_netatmo_import_rate', self::$live_weather_station_netatmo_import_rate);
        update_option('live_weather_station_late_collection_minutes', self::$live_weather_station_late_collection_minutes);
        update_option('live_weather_station_cache_budget', self::$live_weather_station_cache_budget);
        update_option('live_weather_station_cache_budget_text', self::$live_weather_station_cache_budget_text);
        update_option('live_weather_station_sharing_http_timeout', self::$live_weather_station_sharing_http_timeout);
        update_option('live_weather_station_system_http_timeout', self::$live_weather_station_system_http_timeout);
        update_option('live_weather_station_picture_retention', self::$live_weather_station_picture_retention);
        update_option('live_weather_station_video_retention', self::$live_weather_station_video_retention);
        update_option('live_weather_station_mutation_observer', self::$live_weather_station_mutation_observer);
        update_option('live_weather_station_retention_notifications', self::$live_weather_station_retention_notifications);
    }

    /**
     * Init history options of the plugin.
     *
     * @since 3.3.2
     */
    protected static function init_history_options() {
        update_option('live_weather_station_collect_history', self::$live_weather_station_collect_history);
        update_option('live_weather_station_build_history', self::$live_weather_station_build_history);
        update_option('live_weather_station_full_history', self::$live_weather_station_full_history);
        update_option('live_weather_station_retention_history', self::$live_weather_station_retention_history);
    }

    /**
     * Init the mapping options of the plugin.
     *
     * @since 3.0.0
     */
    protected static function init_map_options() {
        update_option('live_weather_station_map_zoom', self::$live_weather_station_map_zoom);
        update_option('live_weather_station_map_layer', self::$live_weather_station_map_layer);
    }


    /**
     * Common base for the switching methods.
     *
     * @since 3.0.0
     */
    protected static function init_display_options() {
        update_option('live_weather_station_measure_only', self::$live_weather_station_measure_only);
        update_option('live_weather_station_obsolescence', self::$live_weather_station_obsolescence);
        update_option('live_weather_station_min_max_mode', self::$live_weather_station_min_max_mode);
        update_option('live_weather_station_wind_semantics', self::$live_weather_station_wind_semantics);
        update_option('live_weather_station_angle_semantics', self::$live_weather_station_angle_semantics);
        update_option('live_weather_station_moon_icons', self::$live_weather_station_moon_icons);
        update_option('live_weather_station_lcd_font', self::$live_weather_station_lcd_font);
        update_option('live_weather_station_unit_gas', self::$live_weather_station_unit_gas);
    }

    /**
     * Common base for the switching methods.
     *
     * @since 3.7.5
     */
    protected static function init_styles_options() {
        update_option('live_weather_station_w_text_shadow_position', self::$live_weather_station_w_text_shadow_position);
        update_option('live_weather_station_w_text_shadow_length', self::$live_weather_station_w_text_shadow_length);
        update_option('live_weather_station_w_text_shadow_diffusion', self::$live_weather_station_w_text_shadow_diffusion);
        update_option('live_weather_station_w_text_shadow_obscurity', self::$live_weather_station_w_text_shadow_obscurity);
        update_option('live_weather_station_w_text_shadow_color', self::$live_weather_station_w_text_shadow_color);
        update_option('live_weather_station_w_box_shadow_position', self::$live_weather_station_w_box_shadow_position);
        update_option('live_weather_station_w_box_shadow_length', self::$live_weather_station_w_box_shadow_length);
        update_option('live_weather_station_w_box_shadow_diffusion', self::$live_weather_station_w_box_shadow_diffusion);
        update_option('live_weather_station_w_box_shadow_obscurity', self::$live_weather_station_w_box_shadow_obscurity);
        update_option('live_weather_station_w_box_shadow_color', self::$live_weather_station_w_box_shadow_color);
        update_option('live_weather_station_w_box_radius', self::$live_weather_station_w_box_radius);
    }
    

    /**
     * Init all options of the plugin.
     *
     * @since 1.0.0
     */
    protected static function init_options() {
        self::init_netatmo_options();
        self::init_netatmohc_options();
        self::init_owm_options();
        self::init_wug_options();
        self::init_windy_options();
        self::init_thunderforest_options();
        self::init_mapbox_options();
        self::init_maptiler_options();
        self::init_stadia_options();
        self::init_bloomsky_options();
        self::init_ambient_options();
        self::init_system_options();
        self::init_display_options();
        self::init_cschemes_options();
        self::init_thresholds_options();
        self::init_styles_options();
        self::init_map_options();
        self::init_history_options();
        update_option('live_weather_station_unit_temperature', self::$live_weather_station_unit_temperature);
        update_option('live_weather_station_unit_pressure', self::$live_weather_station_unit_pressure);
        update_option('live_weather_station_unit_wind_strength', self::$live_weather_station_unit_wind_strength);
        update_option('live_weather_station_unit_altitude', self::$live_weather_station_unit_altitude);
        update_option('live_weather_station_unit_distance', self::$live_weather_station_unit_distance);
        update_option('live_weather_station_unit_psychrometry', self::$live_weather_station_unit_psychrometry);
        update_option('live_weather_station_unit_rain_snow', self::$live_weather_station_unit_rain_snow);
        update_option('live_weather_station_advanced_mode', (self::$live_weather_station_advanced_mode ? 1 : 0));
        update_option('live_weather_station_partial_translation', (self::$live_weather_station_partial_translation ? 1 : 0));
        update_option('live_weather_station_show_update', self::$live_weather_station_show_update);
    }

    /**
     * Switch the plugin to metric units and reset misc options.
     *
     * @param boolean $restrict Optional. Restrict to only display options;
     *
     * @since 3.0.0
     */
    protected static function switch_to_metric($restrict=false) {
        update_option('live_weather_station_unit_temperature', self::$live_weather_station_unit_temperature);
        update_option('live_weather_station_unit_pressure', self::$live_weather_station_unit_pressure);
        update_option('live_weather_station_unit_wind_strength', self::$live_weather_station_unit_wind_strength);
        update_option('live_weather_station_unit_altitude', self::$live_weather_station_unit_altitude);
        update_option('live_weather_station_unit_distance', self::$live_weather_station_unit_distance);
        update_option('live_weather_station_unit_psychrometry', self::$live_weather_station_unit_psychrometry);
        update_option('live_weather_station_unit_rain_snow', self::$live_weather_station_unit_rain_snow);
        self::init_display_options();
        if (!$restrict) {
            self::init_system_options();
            self::init_thresholds_options();
            self::init_map_options();
            self::init_history_options();
        }
    }

    /**
     * Switch the plugin to metric units and reset misc options.
     *
     * @since 3.0.0
     */
    protected static function switch_to_imperial($restrict=false) {
        update_option('live_weather_station_unit_temperature', 1);
        update_option('live_weather_station_unit_pressure', 1);
        update_option('live_weather_station_unit_wind_strength', 1);
        update_option('live_weather_station_unit_altitude', 1);
        update_option('live_weather_station_unit_distance', 1);
        update_option('live_weather_station_unit_psychrometry', 1);
        update_option('live_weather_station_unit_rain_snow', 1);
        self::init_display_options();
        if (!$restrict) {
            self::init_system_options();
            self::init_thresholds_options();
            self::init_map_options();
            self::init_history_options();
        }
    }

    /**
     * Verify (and completes) a string option of the plugin.
     *
     * @param string $option_name Name of the option.
     * @param string $val Default value if option doesn't exists.
     * @since 2.0.0
     */
    private static function verify_option_string($option_name, $val) {
        if (false === get_option($option_name)) {
            update_option($option_name, $val);
        }
    }

    /**
     * Verify (and completes) an integer option of the plugin.
     *
     * @param string $option_name Name of the option.
     * @param integer $val Default value if option doesn't exists.
     * @since 2.8.0
     */
    private static function verify_option_integer($option_name, $val) {
        self::verify_option_string($option_name, $val);
    }

    /**
     * Verify (and completes) a boolean option of the plugin.
     *
     * @param string $option_name Name of the option.
     * @param boolean $val Default value if option doesn't exists.
     * @since 3.0.0
     */
    private static function verify_option_boolean($option_name, $val) {
        if (false === get_option($option_name)) {
            update_option($option_name, ($val ? 1 : 0));
        }
    }

    /**
     * Verify the color schemes of the plugin.
     *
     * @since 3.6.0
     */
    private static function verify_option_cschemes() {
        if (false === get_option(self::$live_weather_station_styles_chart_cscheme_key)) {
            self::init_cschemes_options();
        }
    }

    /**
     * Verify the thresholds options of the plugin.
     *
     * @since 3.0.0
     */
    private static function verify_option_thresholds() {
        $thresholds = self::get_thresholds_options();
        foreach ($thresholds as $key => $val) {
            if (false === get_option($key)) {
                update_option($key, $val);
            }
        }
    }

    /**
     * Verify options of the plugin and, if needed, do a migration to 3.x options system.
     *
     * @since 1.1.0
     */
    protected static function verify_options() {
        self::verify_option_string('live_weather_station_version', self::$live_weather_station_version);
        self::verify_option_integer('live_weather_station_logger_level', self::$live_weather_station_logger_level);
        self::verify_option_integer('live_weather_station_logger_rotate', self::$live_weather_station_logger_rotate);
        self::verify_option_integer('live_weather_station_logger_retention', self::$live_weather_station_logger_retention);
        self::verify_option_integer('live_weather_station_file_retention', self::$live_weather_station_file_retention);
        self::verify_option_boolean('live_weather_station_txt_cache_bypass', self::$live_weather_station_txt_cache_bypass);
        self::verify_option_boolean('live_weather_station_only_valid_files', self::$live_weather_station_only_valid_files);
        self::verify_option_boolean('live_weather_station_logger_mask_sensitive', self::$live_weather_station_logger_mask_sensitive);
        self::verify_option_boolean('live_weather_station_upload_allowed', self::$live_weather_station_upload_allowed);
        self::verify_option_boolean('live_weather_station_footer_scripts', self::$live_weather_station_footer_scripts);
        self::verify_option_boolean('live_weather_station_wait_for_dom', self::$live_weather_station_wait_for_dom);
        self::verify_option_integer('live_weather_station_fa_mode', self::$live_weather_station_fa_mode);
        self::verify_option_boolean('live_weather_station_frontend_cache', self::$live_weather_station_frontend_cache);
        self::verify_option_boolean('live_weather_station_widget_cache', self::$live_weather_station_widget_cache);
        self::verify_option_boolean('live_weather_station_dgraph_cache', self::$live_weather_station_dgraph_cache);
        self::verify_option_boolean('live_weather_station_ygraph_cache', self::$live_weather_station_ygraph_cache);
        self::verify_option_boolean('live_weather_station_cgraph_cache', self::$live_weather_station_cgraph_cache);
        self::verify_option_boolean('live_weather_station_query_cache', self::$live_weather_station_query_cache);
        self::verify_option_boolean('live_weather_station_backend_cache', self::$live_weather_station_backend_cache);
        self::verify_option_boolean('live_weather_station_purge_cache', self::$live_weather_station_purge_cache);
        self::verify_option_boolean('live_weather_station_redirect_internal_links', self::$live_weather_station_redirect_internal_links);
        self::verify_option_boolean('live_weather_station_redirect_external_links', self::$live_weather_station_redirect_external_links);
        self::verify_option_integer('live_weather_station_time_shift_threshold', self::$live_weather_station_time_shift_threshold);
        self::verify_option_integer('live_weather_station_cron_speed', self::$live_weather_station_cron_speed);
        self::verify_option_integer('live_weather_station_collection_http_timeout', self::$live_weather_station_collection_http_timeout);
        self::verify_option_integer('live_weather_station_rate_limit_public', self::$live_weather_station_rate_limit_public);
        self::verify_option_integer('live_weather_station_rate_limit_feed', self::$live_weather_station_rate_limit_feed);
        self::verify_option_integer('live_weather_station_netatmo_import_rate', self::$live_weather_station_netatmo_import_rate);
        self::verify_option_integer('live_weather_station_late_collection_minutes', self::$live_weather_station_late_collection_minutes);
        self::verify_option_integer('live_weather_station_cache_budget', self::$live_weather_station_cache_budget);
        self::verify_option_integer('live_weather_station_cache_budget_text', self::$live_weather_station_cache_budget_text);
        self::verify_option_integer('live_weather_station_sharing_http_timeout', self::$live_weather_station_sharing_http_timeout);
        self::verify_option_integer('live_weather_station_system_http_timeout', self::$live_weather_station_system_http_timeout);
        self::verify_option_integer('live_weather_station_picture_retention', self::$live_weather_station_picture_retention);
        self::verify_option_integer('live_weather_station_video_retention', self::$live_weather_station_video_retention);
        self::verify_option_thresholds();
        self::verify_option_cschemes();
        self::verify_option_integer('live_weather_station_map_zoom', self::$live_weather_station_map_zoom);
        self::verify_option_string('live_weather_station_map_layer', self::$live_weather_station_map_layer);
        self::verify_option_boolean('live_weather_station_auto_manage_netatmo', self::$live_weather_station_auto_manage_netatmo);
        self::verify_option_boolean('live_weather_station_auto_manage_bloomsky', self::$live_weather_station_auto_manage_bloomsky);
        self::verify_option_boolean('live_weather_station_overload_hc', self::$live_weather_station_overload_hc);
        self::verify_option_boolean('live_weather_station_show_technical', self::$live_weather_station_show_technical);
        self::verify_option_boolean('live_weather_station_show_analytics', self::$live_weather_station_show_analytics);
        self::verify_option_boolean('live_weather_station_show_tasks', self::$live_weather_station_show_tasks);
        self::verify_option_integer('live_weather_station_analytics_cutoff', self::$live_weather_station_analytics_cutoff);
        self::verify_option_boolean('live_weather_station_advanced_mode', self::$live_weather_station_advanced_mode);
        self::verify_option_boolean('live_weather_station_partial_translation', self::$live_weather_station_partial_translation);
        self::verify_option_boolean('live_weather_station_show_update', self::$live_weather_station_show_update);
        self::verify_option_boolean('live_weather_station_keep_tables', self::$live_weather_station_keep_tables);
        self::verify_option_boolean('live_weather_station_ajax_widget', self::$live_weather_station_ajax_widget);
        self::verify_option_integer('live_weather_station_quota_mode', self::$live_weather_station_quota_mode);
        self::verify_option_boolean('live_weather_station_force_frontend_styling', self::$live_weather_station_force_frontend_styling);
        self::verify_option_string('live_weather_station_netatmo_refresh_token', self::$live_weather_station_netatmo_refresh_token);
        self::verify_option_string('live_weather_station_netatmo_access_token', self::$live_weather_station_netatmo_access_token);
        self::verify_option_boolean('live_weather_station_netatmo_connected', self::$live_weather_station_netatmo_connected);
        self::verify_option_string('live_weather_station_netatmo_client_id', self::$live_weather_station_netatmo_client_id);
        self::verify_option_string('live_weather_station_netatmo_client_secret', self::$live_weather_station_netatmo_client_secret);
        self::verify_option_boolean('live_weather_station_netatmo_own_keys', self::$live_weather_station_netatmo_own_keys);
        self::verify_option_string('live_weather_station_ambient_application_key', self::$live_weather_station_ambient_application_key);
        self::verify_option_string('live_weather_station_bloomsky_key', self::$live_weather_station_bloomsky_key);
        self::verify_option_boolean('live_weather_station_bloomsky_connected', self::$live_weather_station_bloomsky_connected);
        self::verify_option_string('live_weather_station_ambient_key', self::$live_weather_station_ambient_key);
        self::verify_option_boolean('live_weather_station_ambient_connected', self::$live_weather_station_ambient_connected);
        self::verify_option_string('live_weather_station_netatmohc_refresh_token', self::$live_weather_station_netatmohc_refresh_token);
        self::verify_option_string('live_weather_station_netatmohc_access_token', self::$live_weather_station_netatmohc_access_token);
        self::verify_option_boolean('live_weather_station_netatmohc_connected', self::$live_weather_station_netatmohc_connected);
        self::verify_option_string('live_weather_station_netatmohc_client_id', self::$live_weather_station_netatmohc_client_id);
        self::verify_option_string('live_weather_station_netatmohc_client_secret', self::$live_weather_station_netatmohc_client_secret);
        self::verify_option_boolean('live_weather_station_netatmohc_own_keys', self::$live_weather_station_netatmohc_own_keys);
        self::verify_option_string('live_weather_station_owm_apikey', self::$live_weather_station_owm_apikey);
        self::verify_option_string('live_weather_station_owm_tiles_apikey', self::$live_weather_station_owm_tiles_apikey);
        self::verify_option_integer('live_weather_station_owm_plan', self::$live_weather_station_owm_plan);
        self::verify_option_string('live_weather_station_wug_apikey', self::$live_weather_station_wug_apikey);
        self::verify_option_integer('live_weather_station_wug_plan', self::$live_weather_station_wug_plan);
        self::verify_option_string('live_weather_station_windy_apikey', self::$live_weather_station_windy_apikey);
        self::verify_option_integer('live_weather_station_windy_plan', self::$live_weather_station_windy_plan);
        self::verify_option_string('live_weather_station_thunderforest_apikey', self::$live_weather_station_thunderforest_apikey);
        self::verify_option_integer('live_weather_station_thunderforest_plan', self::$live_weather_station_thunderforest_plan);
        self::verify_option_string('live_weather_station_mapbox_apikey', self::$live_weather_station_mapbox_apikey);
        self::verify_option_integer('live_weather_station_mapbox_plan', self::$live_weather_station_mapbox_plan);
        self::verify_option_string('live_weather_station_maptiler_apikey', self::$live_weather_station_maptiler_apikey);
        self::verify_option_integer('live_weather_station_maptiler_plan', self::$live_weather_station_maptiler_plan);
        self::verify_option_string('live_weather_station_stadia_apikey', self::$live_weather_station_stadia_apikey);
        self::verify_option_integer('live_weather_station_unit_temperature', self::$live_weather_station_unit_temperature);
        self::verify_option_integer('live_weather_station_unit_pressure', self::$live_weather_station_unit_pressure);
        self::verify_option_integer('live_weather_station_unit_wind_strength', self::$live_weather_station_unit_wind_strength);
        self::verify_option_integer('live_weather_station_unit_altitude', self::$live_weather_station_unit_altitude);
        self::verify_option_integer('live_weather_station_unit_distance', self::$live_weather_station_unit_distance);
        self::verify_option_integer('live_weather_station_unit_psychrometry', self::$live_weather_station_unit_psychrometry);
        self::verify_option_integer('live_weather_station_unit_rain_snow', self::$live_weather_station_unit_rain_snow);
        self::verify_option_integer('live_weather_station_unit_gas', self::$live_weather_station_unit_gas);
        self::verify_option_integer('live_weather_station_measure_only', self::$live_weather_station_measure_only);
        self::verify_option_integer('live_weather_station_obsolescence', self::$live_weather_station_obsolescence);
        self::verify_option_integer('live_weather_station_min_max_mode', self::$live_weather_station_min_max_mode);
        self::verify_option_integer('live_weather_station_wind_semantics', self::$live_weather_station_wind_semantics);
        self::verify_option_integer('live_weather_station_angle_semantics', self::$live_weather_station_angle_semantics);
        self::verify_option_integer('live_weather_station_moon_icons', self::$live_weather_station_moon_icons);
        self::verify_option_integer('live_weather_station_lcd_font', self::$live_weather_station_lcd_font);
        self::verify_option_integer('live_weather_station_logger_rotate', self::$live_weather_station_logger_rotate);
        self::verify_option_boolean('live_weather_station_collect_history', self::$live_weather_station_collect_history);
        self::verify_option_boolean('live_weather_station_build_history', self::$live_weather_station_build_history);
        self::verify_option_boolean('live_weather_station_full_history', self::$live_weather_station_full_history);
        self::verify_option_integer('live_weather_station_retention_history', self::$live_weather_station_retention_history);
        self::verify_option_integer('live_weather_station_retention_notifications', self::$live_weather_station_retention_notifications);
        self::verify_option_boolean('live_weather_station_mutation_observer', self::$live_weather_station_mutation_observer);
        self::verify_option_string('live_weather_station_w_text_shadow_position', self::$live_weather_station_w_text_shadow_position);
        self::verify_option_string('live_weather_station_w_text_shadow_length', self::$live_weather_station_w_text_shadow_length);
        self::verify_option_string('live_weather_station_w_text_shadow_diffusion', self::$live_weather_station_w_text_shadow_diffusion);
        self::verify_option_string('live_weather_station_w_text_shadow_obscurity', self::$live_weather_station_w_text_shadow_obscurity);
        self::verify_option_string('live_weather_station_w_text_shadow_color', self::$live_weather_station_w_text_shadow_color);
        self::verify_option_string('live_weather_station_w_box_shadow_position', self::$live_weather_station_w_box_shadow_position);
        self::verify_option_string('live_weather_station_w_box_shadow_length', self::$live_weather_station_w_box_shadow_length);
        self::verify_option_string('live_weather_station_w_box_shadow_diffusion', self::$live_weather_station_w_box_shadow_diffusion);
        self::verify_option_string('live_weather_station_w_box_shadow_obscurity', self::$live_weather_station_w_box_shadow_obscurity);
        self::verify_option_string('live_weather_station_w_box_shadow_color', self::$live_weather_station_w_box_shadow_color);
        self::verify_option_string('live_weather_station_w_box_radius', self::$live_weather_station_w_box_radius);
    }

    /**
     * Get all options of the plugin - for backup purpose.
     * Only the options known by the plugin are exported. Credentials (API keys, tokens) and connection states are excluded by default.
     *
     * @param boolean $include_credentials Optional. Include the credentials in the result.
     * @return array An array containing all the options (key/value).
     * @since 3.8.0
     */
    public static function get_all_options($include_credentials=false) {
        $result = array();
        global $wpdb;
        foreach ($wpdb->get_col("SELECT option_name FROM " . $wpdb->options . " WHERE option_name LIKE 'live\_weather\_station%'") as $name) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- constant query on the core options table to list the plugin's own options (export/reset), it must reflect the live state
            $type = self::get_exportable_option_type($name);
            if ($type === false) {
                continue;
            }
            if (($type === 'secret' || $type === 'flag') && !$include_credentials) {
                continue;
            }
            // A credential defined in wp-config.php stays in that file: it is never exported.
            if (live_weather_station_credential_from_config($name) !== null) {
                continue;
            }
            $value = get_option($name);
            if ($type === 'cschemes') {
                $result[$name] = $value;
            }
            elseif (is_scalar($value) || $value === null) {
                $result[$name] = (string)$value;
            }
        }
        Logger::notice('Core', null, null, null, null, null, 600, 'Settings successfully exported' . ($include_credentials ? ' (with credentials).' : '.'));
        return $result;
    }

    /**
     * Set all options of the plugin - for restore purpose.
     * Only options known by the plugin are written, and each value is validated according to the type of its option. Empty credentials never overwrite existing ones.
     *
     * @param $options array An array containing all the options (key/value).
     * @since 3.8.0
     */
    public static function set_all_options($options) {
        if (!is_array($options)) {
            return;
        }
        $rejected = 0;
        foreach ($options as $key => $option) {
            $type = self::get_exportable_option_type($key);
            if ($type === false || strpos($key, 'live_weather_station_') !== 0) {
                $rejected++;
                continue;
            }
            if ($type === 'flag') {
                // The connection states (*_connected) are not imported: they say that an account is linked on this very site.
                // A flag copied from another site would show a service as connected without any token, and it is set again
                // by the service itself when the account is really connected.
                continue;
            }
            $value = self::sanitize_imported_option($type, $option);
            if ($value === null || ($type === 'int' && !self::is_imported_int_in_bounds($key, $value)) || !self::is_imported_value_allowed($key, $value)) {
                $rejected++;
                continue;
            }
            if (($type === 'secret' || $type === 'flag') && ($value === '' || $value === 0) && get_option($key)) {
                // Never wipe an existing credential with an empty value.
                continue;
            }
            update_option($key, $value);
        }
        self::verify_options();
        if ($rejected > 0) {
            Logger::warning('Core', null, null, null, null, null, 602, sprintf('%s unknown or invalid setting(s) ignored during import.', $rejected));
        }
        Logger::notice('Core', null, null, null, null, null, 601, 'Settings successfully imported and verified.');
    }

}
