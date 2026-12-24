<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.0.0
 */

use WeatherStation\UI\SVG\Handling as SVG;
use WeatherStation\System\Help\InlineHelp as Help;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$welcome_checked = get_user_meta(get_current_user_id(), 'show_lws_welcome_panel', true);
$lws_services = \WeatherStation\UI\Dashboard\Handling::get_connected_services();
$lws_stations = \WeatherStation\UI\Dashboard\Handling::get_stations_count();
$lws_steps = array(
    array(
        'done' => count($lws_services) > 0,
        'title' => __('Connect a service', 'live-weather-station'),
        'text' => count($lws_services) > 0
            ? sprintf(/* translators: %s: number of connected services */ _n('%s service connected.', '%s services connected.', count($lws_services), 'live-weather-station'), number_format_i18n(count($lws_services)))
            : __('Netatmo, Ambient, OpenWeatherMap…', 'live-weather-station'),
        'url' => live_weather_station_get_admin_page_url('lws-settings', null, 'services'),
        'action' => count($lws_services) > 0 ? __('Manage services', 'live-weather-station') : __('Connect a service', 'live-weather-station'),
    ),
    array(
        'done' => $lws_stations > 0,
        'title' => __('Add a station', 'live-weather-station'),
        'text' => $lws_stations > 0
            ? sprintf(/* translators: %s: number of weather stations */ _n('%s station.', '%s stations.', $lws_stations, 'live-weather-station'), number_format_i18n($lws_stations))
            : __('Your own station, or one created from a location.', 'live-weather-station'),
        'url' => live_weather_station_get_admin_page_url('lws-stations'),
        'action' => $lws_stations > 0 ? __('Manage stations', 'live-weather-station') : __('Add a station', 'live-weather-station'),
    ),
    array(
        'done' => \WeatherStation\UI\Dashboard\Handling::is_data_shown(),
        'title' => __('Show it on your site', 'live-weather-station'),
        'text' => __('Use a widget or a shortcode.', 'live-weather-station'),
        'url' => Help::url(19),
        'action' => __('See how', 'live-weather-station'),
    ),
);
$lws_next = null;
foreach ($lws_steps as $lws_index => $lws_step) {
    if (!$lws_step['done']) {
        $lws_next = $lws_index;
        break;
    }
}
?>
<div id="welcome-panel" class="welcome-panel lws-welcome<?php echo ($welcome_checked ? '' : ' hidden'); ?>">
    <?php wp_nonce_field('lws-welcome-panel-nonce', 'lwswelcomepanelnonce', false); ?>
    <a class="welcome-panel-close" href="#" aria-label="<?php esc_attr_e('Dismiss this welcome panel', 'live-weather-station'); ?>"><?php esc_html_e('Dismiss', 'live-weather-station'); ?></a>
    <div class="lws-welcome-head">
        <img alt="" class="lws-welcome-logo" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_lws_icon())); ?>" />
        <div>
            <h2><?php echo esc_html(sprintf(/* translators: %s: name of the plugin */ __('Welcome to %s!', 'live-weather-station'), LIVE_WEATHER_STATION_FULL_NAME)); ?></h2>
            <p><?php esc_html_e('Three steps to show your weather data on your site.', 'live-weather-station'); ?></p>
        </div>
    </div>
    <ol class="lws-welcome-steps">
        <?php foreach ($lws_steps as $lws_index => $lws_step) { ?>
            <li<?php echo ($lws_step['done'] ? ' class="lws-done"' : ''); ?>>
                <span class="lws-welcome-mark" aria-hidden="true"><?php echo ($lws_step['done'] ? '&#10003;' : esc_html((string)($lws_index + 1))); ?></span>
                <span class="lws-welcome-text">
                    <strong><?php echo esc_html($lws_step['title']); ?></strong>
                    <?php if ($lws_step['done']) { ?><span class="screen-reader-text"><?php esc_html_e('(done)', 'live-weather-station'); ?></span><?php } ?>
                    <span class="lws-welcome-desc"><?php echo esc_html($lws_step['text']); ?></span>
                </span>
                <a class="button<?php echo ($lws_next === $lws_index ? ' button-primary' : ''); ?>" href="<?php echo esc_url($lws_step['url']); ?>"><?php echo esc_html($lws_step['action']); ?></a>
            </li>
        <?php } ?>
    </ol>
    <p class="lws-welcome-foot"><?php esc_html_e('Need help?', 'live-weather-station'); ?> <a href="<?php echo esc_url(Help::url(14)); ?>"><?php esc_html_e('Getting started guide', 'live-weather-station'); ?></a> · <a href="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-events')); ?>"><?php esc_html_e('Events log', 'live-weather-station'); ?></a></p>
</div>
