<?php

namespace WeatherStation\System\Plugin;
/**
 * Define the internationalization functionality.
 *
 * Loads and defines the internationalization files for this plugin
 * so that it is ready for translation.
 *
 * @since 1.0.0
 */

class I18n {

	private $domain;

	/**
	 * Set the domain equal to that of the specified domain.
	 *
     * @param string $domain The domain that represents the locale of this plugin.
	 * @since 1.0.0
	 */
	public function set_domain($domain) {
		$this->domain = $domain;
	}

    /**
     * Complete the translation with the file shipped in the plugin, for the strings the language pack is missing.
     *
     * The pack of WordPress.org is loaded first, as usual: when a file is loaded for a
     * domain which already has translations, WordPress keeps the strings of the first and adds the missing ones of
     * the second. So the strings added by a release are translated before the community has translated them.
     *
     * @since 4.0.0
     */
    public function load_shipped_translation() {
        $domain = LIVE_WEATHER_STATION_PLUGIN_TEXT_DOMAIN;
        $locale = determine_locale();
        $file = LIVE_WEATHER_STATION_PLUGIN_DIR . 'languages/' . $domain . '-' . $locale . '.mo';
        if (!is_readable($file)) {
            return;
        }
        // Forces the normal loading of the domain (language pack) before ours.
        __('Weather Station', 'live-weather-station');
        load_textdomain($domain, $file, $locale);
    }

}
