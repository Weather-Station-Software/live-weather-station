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
$brands = array('Ambient', 'Davis', 'Mapbox', 'MapTiler', 'Netatmo', 'OpenStreetMap', 'OpenWeatherMap', 'Pioupiou', 'Stadia Maps', 'Thunderforest', 'ThingSpeak', 'WeatherFlow', 'Weather Underground', 'Windy', 'YoWindow');
?>
<div class="activity-block" style="padding-bottom: 0px; padding-top: 0px;">
    <h3><?php echo esc_html__('Data shown on your site', 'live-weather-station');?></h3>
    <ul>
        <li>
            <strong>Pioupiou</strong> &mdash;
            <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- InlineHelp returns a fixed help link. ?>
            <?php echo sprintf(/* translators: %1$s: name of the license, with a link */ __('Wind data from the Pioupiou network are %1$s.', 'live-weather-station'), Help::get(-26));?> <?php echo esc_html__('Give credit and link to the Pioupiou website on the pages that show them.', 'live-weather-station');?>
        </li>
        <li>
            <strong>OpenWeatherMap</strong> &mdash;
            <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- InlineHelp returns a fixed help link. ?>
            <?php echo sprintf(/* translators: %1$s: name of the license, with a link */ __('Weather data from OpenWeatherMap are distributed under the %1$s.', 'live-weather-station'), Help::get(-9));?> <?php echo esc_html__('Name OpenWeatherMap as the source on the pages that show them.', 'live-weather-station');?>
        </li>
    </ul>
    <h3><?php echo esc_html__('Bundled software', 'live-weather-station');?></h3>
    <p>
        <?php echo wp_kses_post(sprintf(/* translators: %s: plugin name */ __('%s bundles other free software, like Weather Icons by Erik Flowers, SteelSeries by Gerrit Grunwald, JustGage by Bojan Đuričić, d3.js by Mike Bostock, NVD3, Cal-Heatmap and Leaflet. The full list, with versions and licenses, is in the readme.', 'live-weather-station'), $name));?>
    </p>
    <h3><?php echo esc_html__('Trademarks', 'live-weather-station');?></h3>
    <p>
        <?php echo esc_html(sprintf(/* translators: %s: comma separated list of company and product names */ __('This plugin is not official software from %s and, as such, is not endorsed or supported by these companies.', 'live-weather-station'), implode(', ', $brands)));?>
        <?php echo esc_html__('All brands, icons and graphic illustrations are registered trademarks of their respective owners.', 'live-weather-station');?>
    </p>
</div>
