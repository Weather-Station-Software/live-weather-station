<?php

namespace WeatherStation\System\Plugin;

use WeatherStation\System\Logs\Logger;
use WeatherStation\System\Schedules\Watchdog;
use WeatherStation\System\URL\Handling as Url;
use WeatherStation\DB\Storage as Storage;
use WeatherStation\System\Cache\Cache;
use WeatherStation\System\Environment\Manager;
use WeatherStation\System\Notifications\Notifier;
use WeatherStation\System\Help\InlineHelp;

/**
 * Fired during plugin update.
 *
 * This class defines all code necessary to run during the plugin's update.
 *
 * @since 2.0.0
 */
class Updater {

    use Storage, Url;

    private static $transient_name = 'lws_updating_now' ;
    private static $transient_expiry = 600 ;

    /**
     * Updates the plugin.
     *
     * Creates table if needed and updates existing ones. Activates post update too.
     * The oldest version migrated is 3.0.0: a site older than that has to go through 3.2.5 first, the last release which migrates its data (3.3.0 and later erase them).
     *
     * @param string $oldversion Version id before migration.
     * @return boolean True if the migration ran, false if another one is already running (nothing was done).
     * @since 2.0.0
     */
    public static function update($oldversion) {
        if (get_transient(self::$transient_name)) {
            return false;
        }
        set_transient(self::$transient_name, 1, self::$transient_expiry);
        try {
            if (version_compare((string)$oldversion, '3.0.0', '<')) {
                Logger::warning('Updater',null,null,null,null,null,null,'Updating from a version older than 3.0.0 is not supported. Update to version 3.2.5 first, then to this one.', $oldversion);
            }
            Logger::notice('Updater',null,null,null,null,null,null,'Starting ' . LIVE_WEATHER_STATION_PLUGIN_NAME . ' update.', $oldversion);
            Watchdog::stop();
            self::create_tables();
            self::update_tables($oldversion);
            self::migrate_options($oldversion);
            Logger::notice('Updater',null,null,null,null,null,null,'Restarting ' . LIVE_WEATHER_STATION_PLUGIN_NAME . '.', $oldversion);
            Logger::notice('Updater',null,null,null,null,null,null, LIVE_WEATHER_STATION_PLUGIN_NAME . ' successfully updated from version ' . $oldversion . ' to version ' . LIVE_WEATHER_STATION_VERSION . '.');
            update_option('live_weather_station_last_update', time());
            Cache::reset();
            self::_clean_usermeta('lws-analytics');
            Logger::notice('Updater', null, null, null, null, null, 0, 'Analytics view has been reset to defaults.');
            Watchdog::start();
        }
        finally {
            delete_transient(self::$transient_name);
        }
        if (Manager::is_updated($oldversion)) {
            update_option('live_weather_station_show_update', 1);
            if (defined('DISABLE_NAG_NOTICES')) {
                if (DISABLE_NAG_NOTICES === true) {
                    update_option('live_weather_station_show_update', 0);
                }
            }
            Notifier::info(sprintf(/* translators: %s: plugin name */ __('%s has been updated.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME), InlineHelp::whats_new_url(), sprintf(/* translators: %s: plugin version number */ __('Your site now uses version %s.', 'live-weather-station'), LIVE_WEATHER_STATION_VERSION));
        }
        return true;
    }

    /**
     * Migrates the options removed or replaced by a new version.
     *
     * @param string $oldversion Version id before migration.
     * @since 4.0.0
     */
    private static function migrate_options($oldversion) {
        // Every step below is idempotent, so it also cleans the sites coming from a 4.0.0 pre-release.
        // The public CDN option (jsDelivr) and the hoster lookup (ip-api.com) were removed.
        delete_option('live_weather_station_use_cdn');
        delete_option('live_weather_station_hoster_lookup');
        // The plugin statistics (setting, daily job and cached WordPress.org data) only fed the plugin website (#209).
        delete_option('live_weather_station_plugin_stat');
        delete_option('live_weather_station_misc_stat');
        delete_option('live_weather_station_translation_stat');
        // WordPress loads the translations: the partial translations downloaded by the plugin are removed.
        delete_option('live_weather_station_partial_translation');
        $upload = wp_upload_dir(null, false);
        $files = glob(trailingslashit($upload['basedir']) . LIVE_WEATHER_STATION_PLUGIN_TEXT_DOMAIN . '/languages/' . LIVE_WEATHER_STATION_PLUGIN_TEXT_DOMAIN . '-*.mo');
        foreach ((is_array($files) ? $files : array()) as $file) {
            wp_delete_file($file);
        }
        // The plugin no longer forces its own automatic update: the sites that relied on it (the default) are added to the
        // list of WordPress itself, where the setting is visible and can be changed on the Plugins screen.
        // On a multisite network the list is shared: the preference of one site must not apply to all the others, so it is only
        // migrated when the network has no list yet.
        if (get_option('live_weather_station_auto_update')) {
            $basename = plugin_basename(LIVE_WEATHER_STATION_PLUGIN_DIR . 'live-weather-station.php');
            $list = get_site_option('auto_update_plugins', false);
            if (!is_multisite() || $list === false) {
                $enabled = (array)$list;
                if (!in_array($basename, $enabled, true)) {
                    $enabled[] = $basename;
                    update_site_option('auto_update_plugins', $enabled);
                }
            }
        }
        delete_option('live_weather_station_auto_update');
        // Font Awesome 4 is no longer shipped nor supported: the sites which used it (0: from the plugin, the former default,
        // 3: from the theme) get the Font Awesome of the plugin.
        if (in_array((int)get_option('live_weather_station_fa_mode', 1), array(0, 3), true)) {
            update_option('live_weather_station_fa_mode', 1);
        }
        // The feeds had no request limit by default before 4.0.0 (0): a site coming from 3.x gets the new default.
        // A 4.0.0 pre-release is not concerned, its value was chosen with the new default in place.
        if (version_compare((string)$oldversion, '4.0.0-dev', '<') && (int)get_option('live_weather_station_rate_limit_feed', 0) === 0) {
            update_option('live_weather_station_rate_limit_feed', 60);
        }
    }
}
