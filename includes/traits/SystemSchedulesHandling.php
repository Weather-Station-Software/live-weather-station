<?php

namespace WeatherStation\System\Schedules;

use WeatherStation\System\Background\ProcessManager;
use WeatherStation\System\Cache\Cache;
use WeatherStation\System\Data\Data;
use WeatherStation\System\Analytics\Performance;
use WeatherStation\System\Logs\Logger;
use WeatherStation\SDK\MetOffice\Plugin\Pusher as Wow_Pusher;
use WeatherStation\SDK\PWSWeather\Plugin\Pusher as Pws_Pusher;
use WeatherStation\SDK\OpenWeatherMap\Plugin\Pusher as Owm_Pusher;
use WeatherStation\SDK\WeatherUnderground\Plugin\Pusher as Wug_Pusher;
use WeatherStation\SDK\Netatmo\Plugin\Updater as Netatmo_Updater;
use WeatherStation\SDK\Netatmo\Plugin\HCUpdater as Netatmo_HCUpdater;
use WeatherStation\SDK\Clientraw\Plugin\StationUpdater as Clientraw_Updater;
use WeatherStation\SDK\Realtime\Plugin\StationUpdater as Realtime_Updater;
use WeatherStation\SDK\Stickertags\Plugin\StationUpdater as Stickertags_Updater;
use WeatherStation\SDK\WeatherFlow\Plugin\StationUpdater as WFLW_Updater;
use WeatherStation\SDK\WeatherLink\Plugin\StationUpdater as WLINK_Updater;
use WeatherStation\SDK\ThingSpeak\Plugin\StationUpdater as THSP_Updater;
use WeatherStation\SDK\Pioupiou\Plugin\StationUpdater as PIOU_Updater;
use WeatherStation\SDK\BloomSky\Plugin\StationUpdater as BSKY_Updater;
use WeatherStation\SDK\Ambient\Plugin\StationUpdater as AMBT_Updater;
use WeatherStation\SDK\OpenWeatherMap\Plugin\CurrentUpdater as Owm_Current_Updater;
use WeatherStation\SDK\OpenWeatherMap\Plugin\PollutionUpdater as Owm_Pollution_Updater;
use WeatherStation\System\I18N\Handling as i18n;
use WeatherStation\Data\History\Builder as HistoryBuilder;
use WeatherStation\Data\History\Cleaner as HistoryCleaner;
use WeatherStation\System\Device\Manager as DeviceManager;
use WeatherStation\System\Notifications\Notifier;
use WeatherStation\System\Storage\Manager as FS;

/**
 * Functionalities for schedules & cron handling.
 *
 * @since 1.0.0
 */

trait Handling {

    public static $pools = array('system', 'push', 'pull', 'history');


    // WARNING: CRON NAMES MUST NOT HAVE MORE THAN 30 CAR...

    // SYSTEM
    public static $watchdog_name = 'lws_watchdog';
    public static $translation_update_name = 'lws_translation_update';
    public static $log_rotate_name = 'lws_log_rotate';
    public static $notif_rotate_name = 'lws_notif_rotate';
    public static $file_rotate_name = 'lws_file_rotate';
    public static $cache_flush_name = 'lws_cache_flush';
    public static $stats_clean_name = 'lws_stats_clean';
    public static $integrity_check_name = 'lws_integrity_check';
    public static $device_management_name = 'lws_device_management';
    public static $background_process_name = 'lws_background_process';
    public static $cron_system = array('lws_watchdog', 'lws_translation_update', 'lws_log_rotate', 'lws_cache_flush',
                                        'lws_stats_clean', 'lws_integrity_check', 'lws_device_management',
                                        'lws_background_process', 'lws_notif_rotate', 'lws_file_rotate');

    // HISTORY
    public static $history_build_name = 'lws_history_build';
    public static $history_clean_name = 'lws_history_clean';
    public static $cron_history = array('lws_history_build', 'lws_history_clean');

    // PULL
    public static $netatmo_update_schedule_name = 'lws_netatmo_update';
    public static $netatmo_hc_update_schedule_name = 'lws_netatmo_hc_update';
    public static $owm_update_current_schedule_name = 'lws_owm_current_update';
    public static $owm_update_pollution_schedule_name = 'lws_owm_pollution_update';
    public static $wflw_update_station_schedule_name = 'lws_wflw_station_update';
    public static $wlink_update_station_schedule_name = 'lws_wlink_station_update';
    public static $piou_update_station_schedule_name = 'lws_piou_station_update';
    public static $thsp_update_station_schedule_name = 'lws_thsp_station_update';
    public static $bsky_update_station_schedule_name = 'lws_bsky_station_update';
    public static $ambt_update_station_schedule_name = 'lws_ambt_station_update';
    public static $raw_update_station_schedule_name = 'lws_raw_station_update';
    public static $real_update_station_schedule_name = 'lws_real_station_update';
    public static $txt_update_station_schedule_name = 'lws_txt_station_update';
    public static $cron_pull = array('lws_netatmo_update', 'lws_netatmo_hc_update', 'lws_owm_current_update', 
                                    'lws_owm_pollution_update', 'lws_raw_station_update',
                                    'lws_real_station_update', 'lws_txt_station_update',
                                    'lws_wflw_station_update', 'lws_piou_station_update', 'lws_bsky_station_update', 
                                    'lws_ambt_station_update', 'lws_wlink_station_update', 'lws_thsp_station_update');

    // PUSH
    public static $wow_push_schedule_name = 'lws_wow_current_push';
    public static $owm_push_schedule_name = 'lws_owm_current_push';
    public static $pws_push_schedule_name = 'lws_pws_current_push';
    public static $wug_push_schedule_name = 'lws_wug_current_push';
    // The Weather Underground upload only runs when its sharing box is shown: without the box, nobody could stop it.
    public static $cron_push = LIVE_WEATHER_STATION_WU_ACTIVE
        ? array('lws_wow_current_push', 'lws_pws_current_push', 'lws_owm_current_push', 'lws_wug_current_push')
        : array('lws_wow_current_push', 'lws_pws_current_push', 'lws_owm_current_push');

    // Crons of removed or hidden features (OpenWeatherMap station, Weather Underground collection and upload, plugin statistics).
    // They are only cleared from the WP cron schedule, see delete_schedules() (called on every plugin update).
    public static $cron_old = array('lws_netatmo_push', 'lws_owm_update', 'lws_current_push',
                                    'lws_owm_station_update', 'lws_wug_station_update',
                                    'lws_plugin_stat', 'lws_wug_current_push');


    /**
     * Force a cron execution now.
     *
     * @param string $cron_id The cron task identifier.
     * @return boolean True if the cron has been executed, false otherwise.
     *
     * @since 3.2.0
     */
    private static function force_cron($cron_id) {
        $result = false;
        if (self::is_legitimate_cron($cron_id)) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- $cron_id is one of the plugin's own lws_* cron hooks, checked by self::is_legitimate_cron() just above
            do_action($cron_id);
            $result = true;
        }
        return $result;
    }

    /**
     * Take the (re)scheduling lock of a cron. add_option() is atomic (the option name is unique): only one request wins.
     * A lock older than one minute is considered stale (crashed request) and is taken over.
     *
     * @param string $cron_id The cron task identifier.
     * @return boolean True if the lock has been acquired.
     *
     * @since 4.0.0
     */
    private static function acquire_cron_lock($cron_id) {
        $key = 'lws_cron_lock_' . $cron_id;
        if (add_option($key, time(), '', 'no')) {
            return true;
        }
        $since = (int)get_option($key);
        if ($since > 0 && (time() - $since) > 60) {
            // Compare-and-swap: only the request which still sees the stale value takes the lock over.
            global $wpdb;
            $taken = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- atomic compare-and-swap on the lock option
                $wpdb->prepare("UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", (string)time(), $key, (string)$since));
            if ($taken === 1) {
                wp_cache_delete($key, 'options');
                wp_cache_delete('alloptions', 'options');
                return true;
            }
        }
        return false;
    }

    /**
     * Schedule or reschedule a cron.
     *
     * @param string $cron_id The cron task identifier.
     * @param string $system Optional. The system which have initiated the operation.
     * @param boolean $beforeforce Optional. Will the cron be forced just after?
     * @param boolean $random Optional. Is the time shift random?
     * @return boolean True if the cron has been rescheduled, false otherwise.
     *
     * @since 3.2.0
     */
    public static function reschedule_cron($cron_id, $system='Core', $beforeforce=false, $random=false) {
        $result = false;
        if (self::is_legitimate_cron($cron_id)) {
            $cron = str_replace('lws_', '', $cron_id);
            $launcher = 'launch_' . $cron . '_cron';
            $schedules = wp_get_schedules();
            $current = wp_get_schedule($cron_id);
            if ($current && array_key_exists($current, $schedules)) {
                $scheduled = $schedules[$current]['interval'];
            }
            else {
                $scheduled = 0;
            }
            if (method_exists(get_called_class(), $launcher)) {
                // The watchdog runs every three minutes for every task: when the task is already scheduled there is nothing to
                // do, so it must not take the lock (two writes in the options table) for nothing.
                if ($system == 'Watchdog' && !$beforeforce && wp_next_scheduled($cron_id)) {
                    return true;
                }
                // Clearing then re-adding the hook is not atomic: concurrent requests (WP-Cron can be triggered by anybody)
                // must not do it at the same time, or the task would be scheduled twice.
                // A held lock means another request is rescheduling this very task right now: the reschedule is
                // already pending, so report success instead of a spurious failure.
                if (!self::acquire_cron_lock($cron_id)) {
                    Logger::debug('Core', null, null, null, null, null, null, 'Reschedule of ' . $cron_id . ' skipped: already in progress.');
                    return true;
                }
                try {
                    $d = wp_next_scheduled($cron_id);
                    if ($d && ($system != 'Watchdog')) {
                        wp_clear_scheduled_hook($cron_id);
                    }
                    $now = time();
                    if (($d > $now) && !$beforeforce){
                        $dts = $d - $now;
                    }
                    else {
                        $dts = 0;
                    }
                    if ($dts < $scheduled) {
                        $dts += $scheduled;
                    }
                    if ($random) {
                        $dts = random_int(1,180);
                    }
                    call_user_func(array(get_called_class(), $launcher), $dts, $system);
                    $result = true;
                }
                finally {
                    delete_option('lws_cron_lock_' . $cron_id);
                }
            }
        }
        else {
            Logger::alert('Core', null, null, null, null, null, null, 'Trying to (re)schedule an unknown task: ' . substr(sanitize_text_field($cron_id), 0, 100));
        }
        return $result;
    }

    /**
     * @param string $cron_id The cron task identifier.
     * @return boolean True if the cron has been rescheduled, false otherwise.
     *
     * @since 3.2.0
     */
    protected static function define_cron($cron_id) {
        $result = false;
        if (self::is_legitimate_cron($cron_id)) {
            add_action($cron_id, array(Watchdog::class, $cron_id === self::$watchdog_name ? 'cron_run' : 'run_scheduled_task'));
            $result = true;
        }
        else {
            Logger::alert('Core', null, null, null, null, null, null, 'Trying to define an unknown task: ' . substr(sanitize_text_field($cron_id), 0, 100));
        }
        return $result;
    }

    /**
     * Get the class and the method which do the work of each task.
     *
     * @return array For each task identifier, the class name and the method name.
     *
     * @since 4.0.0
     */
    private static function get_task_runners() {
        return array(
            'lws_netatmo_update'       => array(Netatmo_Updater::class, 'cron_run'),
            'lws_netatmo_hc_update'    => array(Netatmo_HCUpdater::class, 'cron_run'),
            'lws_raw_station_update'   => array(Clientraw_Updater::class, 'cron_run'),
            'lws_real_station_update'  => array(Realtime_Updater::class, 'cron_run'),
            'lws_txt_station_update'   => array(Stickertags_Updater::class, 'cron_run'),
            'lws_wflw_station_update'  => array(WFLW_Updater::class, 'cron_run'),
            'lws_wlink_station_update' => array(WLINK_Updater::class, 'cron_run'),
            'lws_thsp_station_update'  => array(THSP_Updater::class, 'cron_run'),
            'lws_piou_station_update'  => array(PIOU_Updater::class, 'cron_run'),
            'lws_bsky_station_update'  => array(BSKY_Updater::class, 'cron_run'),
            'lws_ambt_station_update'  => array(AMBT_Updater::class, 'cron_run'),
            'lws_owm_current_update'   => array(Owm_Current_Updater::class, 'cron_run'),
            'lws_owm_pollution_update' => array(Owm_Pollution_Updater::class, 'cron_run'),
            'lws_log_rotate'           => array(Logger::class, 'rotate'),
            'lws_notif_rotate'         => array(Notifier::class, 'rotate'),
            'lws_file_rotate'          => array(FS::class, 'rotate'),
            'lws_background_process'   => array(ProcessManager::class, 'run'),
            'lws_history_build'        => array(HistoryBuilder::class, 'cron'),
            'lws_device_management'    => array(DeviceManager::class, 'cron'),
            'lws_history_clean'        => array(HistoryCleaner::class, 'cron'),
            'lws_cache_flush'          => array(Cache::class, 'flush'),
            'lws_stats_clean'          => array(Performance::class, 'rotate'),
            'lws_integrity_check'      => array(Data::class, 'full_check'),
            'lws_translation_update'   => array(i18n::class, 'cron_run'),
            'lws_wow_current_push'     => array(Wow_Pusher::class, 'cron_run'),
            'lws_pws_current_push'     => array(Pws_Pusher::class, 'cron_run'),
            'lws_owm_current_push'     => array(Owm_Pusher::class, 'cron_run'),
            'lws_wug_current_push'     => array(Wug_Pusher::class, 'cron_run'),
        );
    }

    /**
     * Run the task whose hook is being fired.
     *
     * The object of the task is only created here: the clients of the weather services are not loaded by the other requests.
     *
     * @since 4.0.0
     */
    public static function run_scheduled_task() {
        $runners = self::get_task_runners();
        $cron_id = current_action();
        if (!array_key_exists($cron_id, $runners)) {
            return;
        }
        list($class, $method) = $runners[$cron_id];
        $task = ($class === i18n::class) ? new $class() : new $class(LIVE_WEATHER_STATION_PLUGIN_NAME, LIVE_WEATHER_STATION_VERSION);
        $task->$method();
    }

    /**
     * Get the tasks this site needs: the internal ones, and those of the services used by at least one station.
     *
     * @return array The identifiers of the tasks.
     *
     * @since 4.0.0
     */
    public static function get_active_crons() {
        global $wpdb;
        $suppress = $wpdb->suppress_errors();
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table, no external value.
        $rows = $wpdb->get_results('SELECT station_type, MAX(owm_sync) AS owm, MAX(pws_sync) AS pws, MAX(wow_sync) AS wow, MAX(wug_sync) AS wug FROM ' . $wpdb->prefix . 'live_weather_station_stations GROUP BY station_type', ARRAY_A);
        $error = $wpdb->last_error;
        $wpdb->suppress_errors($suppress);
        if ($error !== '' || !is_array($rows)) {
            // The stations can not be read: no task is removed on a doubt.
            return array_merge(self::$cron_system, self::$cron_pull, self::$cron_push, self::$cron_history);
        }
        $types = array_map('intval', array_column($rows, 'station_type'));
        $owm_key = (get_option('live_weather_station_owm_apikey') != '');
        $pull = array(
            self::$netatmo_update_schedule_name => in_array(LIVE_WEATHER_STATION_NETATMO_SID, $types, true),
            self::$netatmo_hc_update_schedule_name => in_array(LIVE_WEATHER_STATION_NETATMOHC_SID, $types, true),
            // With a key, this task reads the current weather of every station. Without a key, it still computes the ephemeris of the stations which have no collection task of their own.
            self::$owm_update_current_schedule_name => ($owm_key ? count($types) > 0 : count(array_intersect($types, array(LIVE_WEATHER_STATION_LOC_SID, LIVE_WEATHER_STATION_OWM_SID, LIVE_WEATHER_STATION_WUG_SID, LIVE_WEATHER_STATION_BSKY_SID))) > 0),
            self::$owm_update_pollution_schedule_name => ($owm_key && count($types) > 0),
            self::$raw_update_station_schedule_name => in_array(LIVE_WEATHER_STATION_RAW_SID, $types, true),
            self::$real_update_station_schedule_name => in_array(LIVE_WEATHER_STATION_REAL_SID, $types, true),
            self::$txt_update_station_schedule_name => in_array(LIVE_WEATHER_STATION_TXT_SID, $types, true),
            self::$wflw_update_station_schedule_name => in_array(LIVE_WEATHER_STATION_WFLW_SID, $types, true),
            self::$piou_update_station_schedule_name => in_array(LIVE_WEATHER_STATION_PIOU_SID, $types, true),
            self::$bsky_update_station_schedule_name => (in_array(LIVE_WEATHER_STATION_BSKY_SID, $types, true) && BSKY_Updater::bloomsky_enabled()),
            self::$ambt_update_station_schedule_name => in_array(LIVE_WEATHER_STATION_AMBT_SID, $types, true),
            self::$wlink_update_station_schedule_name => in_array(LIVE_WEATHER_STATION_WLINK_SID, $types, true),
            self::$thsp_update_station_schedule_name => in_array(LIVE_WEATHER_STATION_THSP_SID, $types, true),
        );
        $shared = static function ($service) use ($rows) {
            return in_array(1, array_map('intval', array_column($rows, $service)), true);
        };
        $push = array(
            self::$wow_push_schedule_name => $shared('wow'),
            self::$pws_push_schedule_name => $shared('pws'),
            self::$owm_push_schedule_name => ($owm_key && $shared('owm')),
            self::$wug_push_schedule_name => $shared('wug'),
        );
        return array_merge(
            self::$cron_system,
            array_values(array_intersect(self::$cron_pull, array_keys(array_filter($pull)))),
            array_values(array_intersect(self::$cron_push, array_keys(array_filter($push)))),
            self::$cron_history
        );
    }

    /**
     * Attach every task to its hook.
     *
     * @since 3.2.0
     */
    protected static function define_schedules() {
        foreach (array_merge(self::$cron_system, self::$cron_pull, self::$cron_push, self::$cron_history) as $cron) {
            self::define_cron($cron);
        }
    }

    /**
     * @since 1.0.0
     */
    protected static function delete_schedules() {
        foreach (array_merge(self::$cron_system, self::$cron_pull, self::$cron_push, self::$cron_old, self::$cron_history) as $cron) {
            wp_clear_scheduled_hook($cron);
        }
    }

    /**
     * Schedule the tasks this site needs, and remove those no station uses any more.
     *
     * @since 2.0.0
     */
    protected static function init_schedules() {
        $active = self::get_active_crons();
        foreach (array_merge(self::$cron_system, self::$cron_pull, self::$cron_push, self::$cron_history) as $cron) {
            if ($cron === self::$watchdog_name) {
                continue;
            }
            if (in_array($cron, $active, true)) {
                self::reschedule_cron($cron, 'Watchdog', false, true);
            }
            elseif (wp_next_scheduled($cron)) {
                wp_clear_scheduled_hook($cron);
                Logger::info('Watchdog', null, null, null, null, null, null, 'Task "' . self::get_cron_name($cron) . '" removed: no station uses it.');
            }
        }
    }

    /**
     * Force a cron execution now.
     *
     * @param string $cron_id The cron task identifier.
     * @param string $system Optional. The system which have initiated the operation.
     * @return boolean True if the cron has been executed, false otherwise.
     *
     * @since 3.2.0
     */
    public static function force_and_reschedule_cron($cron_id, $system='Core') {
        if (self::reschedule_cron($cron_id, $system, true)) {
            return self::force_cron($cron_id);
        }
        return false;
    }

    /**
     * Get cron pool id.
     *
     * @param string $cron_id The cron task identifier.
     * @return boolean True if the cron is a Weather Station hook, false otherwise.
     *
     * @since 3.2.0
     */
    public static function is_legitimate_cron($cron_id) {
        return (in_array(self::get_cron_pool($cron_id), self::$pools));
    }

    /**
     * Get cron pool id.
     *
     * @param string $cron_id The cron task identifier.
     * @return string The cron pool id.
     *
     * @since 3.2.0
     */
    public static function get_cron_pool($cron_id) {
        $field_defs = array('system' => self::$cron_system, 'push' => self::$cron_push, 'pull' => self::$cron_pull, 'history' => self::$cron_history);
        foreach (self::$pools as $field) {
            foreach ($field_defs[$field] as $def) {
                if ($def == $cron_id) {
                    return $field;
                }
            }
        }
        return 'unknown';
    }

    /**
     * @param string $pool The pool.
     * @return string The pool name.
     *
     * @since 3.2.0
     */
    public static function get_pool_name($pool) {
        switch ($pool) {
            case 'system' :
                return __('system', 'live-weather-station');
                break;
            case 'push' :
                return __('sharing', 'live-weather-station');
                break;
            case 'pull' :
                return __('collection', 'live-weather-station');
                break;
            case 'history' :
                return __('history', 'live-weather-station');
                break;
            default :
                return __('generic', 'live-weather-station');
        }
    }

    /**
     * @param string $cron_id The cron.
     * @return string The cron name.
     *
     * @since 3.2.0
     */
    public static function get_cron_name($cron_id) {
        switch ($cron_id) {
            case 'lws_watchdog':
                return __('Watchdog', 'live-weather-station');
                break;
            case 'lws_translation_update':
                return __('Partial translation updates', 'live-weather-station');
                break;
            case 'lws_log_rotate':
                return __('Events log rotation', 'live-weather-station');
                break;
            case 'lws_notif_rotate':
                return __('Obsolete notifications deletion', 'live-weather-station');
                break;
            case 'lws_file_rotate':
                return __('Obsolete files deletion', 'live-weather-station');
                break;
            case 'lws_cache_flush':
                return __('Cache flushing', 'live-weather-station');
                break;
            case 'lws_background_process':
                return __('Background processing', 'live-weather-station');
                break;
            case 'lws_stats_clean':
                return __('Statistics cleaning', 'live-weather-station');
                break;
            case 'lws_device_management':
                return __('Device management', 'live-weather-station');
                break;
            case 'lws_integrity_check':
                return __('Data integrity checking', 'live-weather-station');
                break;
            case 'lws_history_build':
                return __('Historical data consolidation', 'live-weather-station');
                break;
            case 'lws_history_clean':
                return __('Historical data cleaning', 'live-weather-station');
                break;
            case 'lws_netatmo_update':
                return __('Netatmo - Weather station', 'live-weather-station');
                break;
            case 'lws_netatmo_hc_update':
                return __('Netatmo - Healthy Home Coach', 'live-weather-station');
                break;
            case 'lws_owm_current_update':
                return __('OpenWeatherMap - Current observations', 'live-weather-station');
                break;
            case 'lws_owm_pollution_update':
                return __('OpenWeatherMap - Air pollution', 'live-weather-station');
                break;
            case 'lws_wflw_station_update':
                return __('WeatherFlow - Weather station', 'live-weather-station');
                break;
            case 'lws_wlink_station_update':
                return __('WeatherLink - Weather station', 'live-weather-station');
                break;
            case 'lws_piou_station_update':
                return __('Pioupiou - Sensor', 'live-weather-station');
                break;
            case 'lws_thsp_station_update':
                return __('ThingSpeak - Channel', 'live-weather-station');
                break;
            case 'lws_bsky_station_update':
                return __('BloomSky - Weather station', 'live-weather-station');
                break;
            case 'lws_ambt_station_update':
                return __('Ambient - Weather station', 'live-weather-station');
                break;
            case 'lws_raw_station_update':
                return __('Clientraw - Weather station', 'live-weather-station');
                break;
            case 'lws_real_station_update':
                return __('Realtime - Weather station', 'live-weather-station');
                break;
            case 'lws_txt_station_update':
                return __('Stickertags - Weather station', 'live-weather-station');
                break;
            case 'lws_wow_current_push':
                return __('WOW-BE - Outdoor data', 'live-weather-station');
                break;
            case 'lws_owm_current_push':
                return __('OpenWeatherMap - Outdoor data', 'live-weather-station');
                break;
            case 'lws_pws_current_push':
                return __('PWS Weather - Outdoor data', 'live-weather-station');
                break;
            case 'lws_wug_current_push':
                return __('Weather Underground - Outdoor data', 'live-weather-station');
                break;
            default :
                return __('unknown', 'live-weather-station');
        }
    }

    /**
     * Launch the Netatmo Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 2.7.0
     */
    protected static function launch_netatmo_update_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$netatmo_update_schedule_name)) {
            wp_schedule_event(time() + $timeshift, 'five_minutes', self::$netatmo_update_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$netatmo_update_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the Netatmo HC Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.1.0
     */
    protected static function launch_netatmo_hc_update_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$netatmo_hc_update_schedule_name)) {
            wp_schedule_event(time() + $timeshift, 'five_minutes', self::$netatmo_hc_update_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$netatmo_hc_update_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the Clientraw Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.0.0
     */
    protected static function launch_raw_station_update_cron($timeshift=0, $system='Watchdog') {
        if (get_option('live_weather_station_cron_speed', 0) == 0) {
            $rec = 'five_minutes';
        }
        else {
            $rec = 'two_minutes';
        }
        if (!wp_next_scheduled(self::$raw_update_station_schedule_name)) {
            wp_schedule_event(time() + $timeshift, $rec, self::$raw_update_station_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$raw_update_station_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the Realtime Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.0.0
     */
    protected static function launch_real_station_update_cron($timeshift=0, $system='Watchdog') {
        if (get_option('live_weather_station_cron_speed', 0) == 0) {
            $rec = 'five_minutes';
        }
        else {
            $rec = 'two_minutes';
        }
        if (!wp_next_scheduled(self::$real_update_station_schedule_name)) {
            wp_schedule_event(time() + $timeshift, $rec, self::$real_update_station_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$real_update_station_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the Stickertags Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.3.0
     */
    protected static function launch_txt_station_update_cron($timeshift=0, $system='Watchdog') {
        if (get_option('live_weather_station_cron_speed', 0) == 0) {
            $rec = 'five_minutes';
        }
        else {
            $rec = 'two_minutes';
        }
        if (!wp_next_scheduled(self::$txt_update_station_schedule_name)) {
            wp_schedule_event(time() + $timeshift, $rec, self::$txt_update_station_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$txt_update_station_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the WeatherFlow Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.3.0
     */
    protected static function launch_wflw_station_update_cron($timeshift=0, $system='Watchdog') {
        if (get_option('live_weather_station_cron_speed', 0) == 0) {
            $rec = 'five_minutes';
        }
        else {
            $rec = 'two_minutes';
        }
        if (!wp_next_scheduled(self::$wflw_update_station_schedule_name)) {
            wp_schedule_event(time() + $timeshift, $rec, self::$wflw_update_station_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$wflw_update_station_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the WeatherLink Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.8.0
     */
    protected static function launch_wlink_station_update_cron($timeshift=0, $system='Watchdog') {
        if (get_option('live_weather_station_cron_speed', 0) == 0) {
            $rec = 'five_minutes';
        }
        else {
            $rec = 'two_minutes';
        }
        if (!wp_next_scheduled(self::$wlink_update_station_schedule_name)) {
            wp_schedule_event(time() + $timeshift, $rec, self::$wlink_update_station_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$wlink_update_station_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the ThingSpeak Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 4.0.0
     */
    protected static function launch_thsp_station_update_cron($timeshift=0, $system='Watchdog') {
        if (get_option('live_weather_station_cron_speed', 0) == 0) {
            $rec = 'five_minutes';
        }
        else {
            $rec = 'two_minutes';
        }
        if (!wp_next_scheduled(self::$thsp_update_station_schedule_name)) {
            wp_schedule_event(time() + $timeshift, $rec, self::$thsp_update_station_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$thsp_update_station_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the Pioupiou Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.5.0
     */
    protected static function launch_piou_station_update_cron($timeshift=0, $system='Watchdog') {
        if (get_option('live_weather_station_cron_speed', 0) == 0) {
            $rec = 'five_minutes';
        }
        else {
            $rec = 'two_minutes';
        }
        if (!wp_next_scheduled(self::$piou_update_station_schedule_name)) {
            wp_schedule_event(time() + $timeshift, $rec, self::$piou_update_station_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$piou_update_station_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the BloomSky Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.6.0
     */
    protected static function launch_bsky_station_update_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$bsky_update_station_schedule_name)) {
            wp_schedule_event(time() + $timeshift, 'seven_minutes', self::$bsky_update_station_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$bsky_update_station_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the Ambient Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.6.0
     */
    protected static function launch_ambt_station_update_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$ambt_update_station_schedule_name)) {
            wp_schedule_event(time() + $timeshift, 'ten_minutes', self::$ambt_update_station_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$ambt_update_station_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the OWM Current Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since    2.7.0
     */
    protected static function launch_owm_current_update_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$owm_update_current_schedule_name)) {
            wp_schedule_event(time() + $timeshift, 'fifteen_minutes', self::$owm_update_current_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$owm_update_current_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the OWM Pollution Updater cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 4.0.0
     */
    protected static function launch_owm_pollution_update_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$owm_update_pollution_schedule_name)) {
            // OpenWeather refreshes the air pollution of a place every hour.
            wp_schedule_event(time() + $timeshift, 'hourly', self::$owm_update_pollution_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$owm_update_pollution_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the log rotate cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 2.8.0
     */
    protected static function launch_log_rotate_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$log_rotate_name)) {
            wp_schedule_event(time() + $timeshift, 'daily', self::$log_rotate_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$log_rotate_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the notifications rotate cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.8.0
     */
    protected static function launch_notif_rotate_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$notif_rotate_name)) {
            wp_schedule_event(time() + $timeshift, 'twicedaily', self::$notif_rotate_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$notif_rotate_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the files rotate cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.8.0
     */
    protected static function launch_file_rotate_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$file_rotate_name)) {
            wp_schedule_event(time() + $timeshift, 'twicedaily', self::$file_rotate_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$file_rotate_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the background process cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.6.0
     */
    protected static function launch_background_process_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$background_process_name)) {
            wp_schedule_event(time() + $timeshift, 'ten_minutes', self::$background_process_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$background_process_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the historical data consolidation cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.3.2
     */
    protected static function launch_history_build_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$history_build_name)) {
            wp_schedule_event(time() + $timeshift, 'four_hours', self::$history_build_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$history_build_name).'" (re)scheduled.');
        }
    }



    /**
     * Launch the device management cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.4.0
     */
    protected static function launch_device_management_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$device_management_name)) {
            wp_schedule_event(time() + $timeshift, 'daily', self::$device_management_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$device_management_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the historical data consolidation cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.4.0
     */
    protected static function launch_history_clean_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$history_clean_name)) {
            wp_schedule_event(time() + $timeshift, 'daily', self::$history_clean_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$history_clean_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the cache flushing cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.1.0
     */
    protected static function launch_cache_flush_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$cache_flush_name)) {
            wp_schedule_event(time() + $timeshift, 'twicedaily', self::$cache_flush_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$cache_flush_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the stats cleaning cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.1.0
     */
    protected static function launch_stats_clean_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$stats_clean_name)) {
            wp_schedule_event(time() + $timeshift, 'daily', self::$stats_clean_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$stats_clean_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the data integrity check cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.1.0
     */
    protected static function launch_integrity_check_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$integrity_check_name)) {
            wp_schedule_event(time() + $timeshift, 'twicedaily', self::$integrity_check_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$integrity_check_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the log rotate cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since    2.8.0
     */
    protected static function launch_translation_update_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$translation_update_name)) {
            wp_schedule_event(time() + $timeshift, 'daily', self::$translation_update_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$translation_update_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the WOW Pusher cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.2.0
     */
    protected static function launch_wow_current_push_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$wow_push_schedule_name)) {
            wp_schedule_event(time() + $timeshift, 'twenty_minutes', self::$wow_push_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$wow_push_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the PWS Pusher cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 3.2.0
     */
    protected static function launch_pws_current_push_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$pws_push_schedule_name)) {
            wp_schedule_event(time() + $timeshift, 'ten_minutes', self::$pws_push_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$pws_push_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the OWM Pusher cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 4.0.0
     */
    protected static function launch_owm_current_push_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$owm_push_schedule_name)) {
            wp_schedule_event(time() + $timeshift, 'ten_minutes', self::$owm_push_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$owm_push_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Launch the WUG Pusher cron job if needed.
     *
     * @param integer $timeshift Optional. The first start for the cron from now on.
     * @param string $system Optional. The system which have initiated the launch.
     *
     * @since 4.0.0
     */
    protected static function launch_wug_current_push_cron($timeshift=0, $system='Watchdog') {
        if (!wp_next_scheduled(self::$wug_push_schedule_name)) {
            wp_schedule_event(time() + $timeshift, 'ten_minutes', self::$wug_push_schedule_name);
            Logger::info($system,null,null,null,null,null,null,'Task "'.self::get_cron_name(self::$wug_push_schedule_name).'" (re)scheduled.');
        }
    }

    /**
     * Add a new 3 minutes interval capacity to the WP cron feature.
     *
     * @since 3.3.0
     */
    public static function add_cron_02_minutes_interval($schedules) {
        $schedules['two_minutes'] = array(
            'interval' => 120,
            'display'  => __( 'Every two minutes', 'live-weather-station' ),
        );
        return $schedules;
    }

    /**
     * Add a new 3 minutes interval capacity to the WP cron feature.
     *
     * @since    2.7.0
     */
    public static function add_cron_03_minutes_interval($schedules) {
        $schedules['three_minutes'] = array(
            'interval' => 180,
            'display'  => __( 'Every three minutes', 'live-weather-station' ),
        );
        return $schedules;
    }

    /**
     * Add a new 5 minutes interval capacity to the WP cron feature.
     *
     * @since    2.4.0
     */
    public static function add_cron_05_minutes_interval($schedules) {
        $schedules['five_minutes'] = array(
            'interval' => 300,
            'display'  => __( 'Every five minutes', 'live-weather-station' ),
        );
        return $schedules;
    }

    /**
     * Add a new 6 minutes interval capacity to the WP cron feature.
     *
     * @since 3.2.4
     */
    public static function add_cron_06_minutes_interval($schedules) {
        $schedules['six_minutes'] = array(
            'interval' => 360,
            'display'  => __( 'Every six minutes', 'live-weather-station' ),
        );
        return $schedules;
    }

    /**
     * Add a new 7 minutes interval capacity to the WP cron feature.
     *
     * @since 3.6.0
     */
    public static function add_cron_07_minutes_interval($schedules) {
        $schedules['seven_minutes'] = array(
            'interval' => 420,
            'display'  => __( 'Every seven minutes', 'live-weather-station' ),
        );
        return $schedules;
    }

    /**
     * Add a new 10 minutes interval capacity to the WP cron feature.
     *
     * @since    1.0.0
     */
    public static function add_cron_10_minutes_interval($schedules) {
        $schedules['ten_minutes'] = array(
            'interval' => 600,
            'display'  => __( 'Every ten minutes', 'live-weather-station' ),
        );
        return $schedules;
    }

    /**
     * Add a new 15 minutes interval capacity to the WP cron feature.
     *
     * @since    2.0.0
     */
    public static function add_cron_15_minutes_interval($schedules) {
        $schedules['fifteen_minutes'] = array(
            'interval' => 900,
            'display'  => __( 'Every fifteen minutes', 'live-weather-station' ),
        );
        return $schedules;
    }

    /**
     * Add a new 20 minutes interval capacity to the WP cron feature.
     *
     * @since 3.2.4
     */
    public static function add_cron_20_minutes_interval($schedules) {
        $schedules['twenty_minutes'] = array(
            'interval' => 1200,
            'display'  => __( 'Every twenty minutes', 'live-weather-station' ),
        );
        return $schedules;
    }

    /**
     * Add a new 30 minutes interval capacity to the WP cron feature.
     *
     * @since    2.4.0
     */
    public static function add_cron_30_minutes_interval($schedules) {
        $schedules['thirty_minutes'] = array(
            'interval' => 1800,
            'display'  => __( 'Every thirty minutes', 'live-weather-station' ),
        );
        return $schedules;
    }

    /**
     * Add a new 4 hours interval capacity to the WP cron feature.
     *
     * @since 3.3.2
     */
    public static function add_cron_4_hours_interval($schedules) {
        $schedules['four_hours'] = array(
            'interval' => 14400,
            'display'  => __( 'Every four hours', 'live-weather-station' ),
        );
        return $schedules;
    }

    /**
     * Add a new 6 hours interval capacity to the WP cron feature.
     *
     * @since 3.4.0
     */
    public static function add_cron_6_hours_interval($schedules) {
        $schedules['six_hours'] = array(
            'interval' => 21600,
            'display'  => __( 'Every six hours', 'live-weather-station' ),
        );
        return $schedules;
    }
}