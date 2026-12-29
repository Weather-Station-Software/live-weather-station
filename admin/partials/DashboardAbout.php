<?php
/**
 * @since 3.0.0
 */

use WeatherStation\System\Help\InlineHelp as Help;


if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables are local.
$name = '<em>' . esc_html(LIVE_WEATHER_STATION_PLUGIN_NAME) . '</em>';
?>
<div class="activity-block" style="padding-bottom: 0px; padding-top: 0px;">
    <p>
        <?php echo wp_kses_post(sprintf(/* translators: 1: plugin name, 2: maintainer name, with a link to his site */ __('%1$s is free and open source software (GPLv2 or later). Pierre Lannoy created it in 2015; %2$s has maintained it since 2023.', 'live-weather-station'), $name, Help::get(-54, '%s', 'Jason Rouet')));?>
    </p>
    <p>
        <?php echo wp_kses_post(sprintf(/* translators: 1: list of names, 2: plugin name */ __('Thanks to the testers of the early versions (%1$s) and to all the volunteers who translate %2$s.', 'live-weather-station'), esc_html(wp_sprintf('%l', array('Cyril Lakech', 'Martin Punz', 'David Aguilera-Riquelme', 'Francis Gedeon', 'Patrice Corre'))), $name));?>
    </p>
    <ul>
        <li>
            <strong><?php echo wp_kses_post(sprintf(/* translators: 1: plugin name, 2: link labelled "write a review on WordPress.org" */ __('Is %1$s helpful? Please %2$s.', 'live-weather-station'), $name, Help::get(-5, '%s', __('write a review on WordPress.org', 'live-weather-station'))));?></strong>
        </li>
        <li>
            <strong><?php echo wp_kses_post(sprintf(/* translators: %s: link labelled "Open an issue on GitHub" */ __('Found a bug or have an idea? %s.', 'live-weather-station'), Help::get(-53, '%s', __('Open an issue on GitHub', 'live-weather-station'))));?></strong>
        </li>
        <li>
            <strong><?php echo wp_kses_post(sprintf(/* translators: %s: link labelled "Buy Jason a coffee" */ __('Want to support its development? %s.', 'live-weather-station'), Help::get(-55, '%s', __('Buy Jason a coffee', 'live-weather-station'))));?></strong>
        </li>
    </ul>
</div>
