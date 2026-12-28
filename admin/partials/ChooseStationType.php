<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.0.0
 */

use WeatherStation\UI\SVG\Handling as SVG;
use WeatherStation\System\Output\Guard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$dashboard = (isset($welcome) && $welcome);

if (get_option('live_weather_station_netatmo_connected')) {
    $netatmo_s = ucfirst(__('a Netatmo station to which you have access to.', 'live-weather-station'));
    $netatmo_l = live_weather_station_get_admin_page_url('lws-stations', 'form', 'add', 'Netatmo', $dashboard);
    $netatmo_t = '_self';
}
else {
    $netatmo_s = sprintf(/* translators: %s: Name of the plugin. */ __('To add a station of this type, you need to connect %s to your Netatmo account. To do it, click on this logo to be redirected to the services settings.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME);
    $netatmo_l = live_weather_station_get_admin_page_url('lws-settings', null, 'services');
    $netatmo_t = ((bool)get_option('live_weather_station_redirect_internal_links') ? '_blank' : '_self');
}

if (get_option('live_weather_station_netatmohc_connected')) {
    $netatmo_hc_s = ucfirst(__('a Netatmo "Healthy Home Coach" device to which you have access to.', 'live-weather-station'));
    $netatmo_hc_l = live_weather_station_get_admin_page_url('lws-stations', 'form', 'add', 'NetatmoHC', $dashboard);
    $netatmo_hc_t = '_self';
}
else {
    $netatmo_hc_s = sprintf(/* translators: %s: Name of the plugin. */ __('To add a station of this type, you need to connect %s to your Netatmo account. To do it, click on this logo to be redirected to the services settings.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME);
    $netatmo_hc_l = live_weather_station_get_admin_page_url('lws-settings', null, 'services');
    $netatmo_hc_t = ((bool)get_option('live_weather_station_redirect_internal_links') ? '_blank' : '_self');
}

if (get_option('live_weather_station_owm_apikey') != '') {
    $loc_s = ucfirst(__('a "virtual" weather station where only the coordinates or the city are known.', 'live-weather-station'));
    $loc_l = live_weather_station_get_admin_page_url('lws-stations', 'form', 'add-edit', 'Location', $dashboard);
    $loc_t = '_self';
}
else {
    $loc_s = __('To add a station of this type, you need to set an OpenWeatherMap API key. To set it, click on this logo to be redirected to the services settings.', 'live-weather-station');
    $loc_l = live_weather_station_get_admin_page_url('lws-settings', null, 'services');
    $loc_t = ((bool)get_option('live_weather_station_redirect_internal_links') ? '_blank' : '_self');
}

$real_s = ucfirst(__('a station exporting its data via a <em>realtime.txt</em> file (Cumulus, etc.).', 'live-weather-station'));
$real_l = live_weather_station_get_admin_page_url('lws-stations', 'form', 'add-edit', 'realtime', $dashboard);
$real_t = '_self';

$raw_s = ucfirst(__('a station exporting its data via a <em>clientraw.txt</em> file (Weather Display, WeeWX, etc.).', 'live-weather-station'));
$raw_l = live_weather_station_get_admin_page_url('lws-stations', 'form', 'add-edit', 'clientraw', $dashboard);
$raw_t = '_self';

$txt_s = ucfirst(__('a station exporting its data via a stickertags file (WeatherLink, WsWin32, MeteoBridge, etc.).', 'live-weather-station'));
$txt_l = live_weather_station_get_admin_page_url('lws-stations', 'form', 'add-edit', 'stickertags', $dashboard);
$txt_t = '_self';

$wflw_s = ucfirst(__('your own WeatherFlow station (personal access token).', 'live-weather-station'));
$wflw_l = live_weather_station_get_admin_page_url('lws-stations', 'form', 'add-edit', 'weatherflow', $dashboard);
$wflw_t = '_self';

$piou_s = ucfirst(__('a Pioupiou sensor as a station.', 'live-weather-station'));
$piou_l = live_weather_station_get_admin_page_url('lws-stations', 'form', 'add-edit', 'pioupiou', $dashboard);
$piou_t = '_self';


// BloomSky stopped its service in 2022: it is no longer offered when adding a station.

if (get_option('live_weather_station_ambient_connected')) {
    $ambient_s = ucfirst(__('a personal weather station published on Ambient Weather Network.', 'live-weather-station'));
    $ambient_l = live_weather_station_get_admin_page_url('lws-stations', 'form', 'add-edit', 'Ambient', $dashboard);
    $ambient_t = '_self';
}
else {
    $ambient_s = sprintf(/* translators: %s: Name of the plugin. */ __('To add a station of this type, you need to connect %s to your Ambient account. To do it, click on this logo to be redirected to the services settings.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME);
    $ambient_l = live_weather_station_get_admin_page_url('lws-settings', null, 'services');
    $ambient_t = ((bool)get_option('live_weather_station_redirect_internal_links') ? '_blank' : '_self');
}

$wlink_s = ucfirst(__('a personal weather station connected to WeatherLink 2.', 'live-weather-station'));
$wlink_l = live_weather_station_get_admin_page_url('lws-stations', 'form', 'add-edit', 'weatherlink', $dashboard);
$wlink_t = '_self';

$thsp_s = ucfirst(__('a ThingSpeak channel (public, or private with its read API key).', 'live-weather-station'));
$thsp_l = live_weather_station_get_admin_page_url('lws-stations', 'form', 'add-edit', 'thingspeak', $dashboard);
$thsp_t = '_self';



?>

<div id="normal-sortables" class="meta-box-sortables ui-sortable" style="overflow: hidden;">
    <div <?php if (isset($welcome) && $welcome) { ?>id="add-station" <?php } ?>class="postbox ">
        <?php if (!isset($welcome) || !$welcome) { ?>
            <h3 class="hndle" style="cursor:default;"><span><?php esc_html_e('Please, select the type of station you want to add', 'live-weather-station' );?>&hellip;</span></h3>
        <?php } ?>
        <div style="width: 100%;text-align: center;padding: 0px;" class="inside">
            <div style="display:flex;flex-direction:row;flex-wrap:wrap;">
                <style>
                    button.actionable {padding:0;margin:0;font:inherit;line-height:0;}
                    button.actionable:focus-visible {outline:2px solid #2271b1;outline-offset:2px;}
                    .actionable:hover {border-radius:6px;cursor:pointer; -moz-transition: all .2s ease-in; -o-transition: all .2s ease-in; -webkit-transition: all .2s ease-in; transition: all .2s ease-in; background: #f5f5f5;border:1px solid #e0e0e0;}
                    .actionable {border-radius:6px;cursor:pointer; -moz-transition: all .5s ease-in; -o-transition: all .5s ease-in; -webkit-transition: all .5s ease-in; transition: all .5s ease-in; background: transparent;border:1px solid transparent;}
                </style>
                <div style="flex:auto;padding:14px;"><button type="button" id="netatmo" class="actionable"><img style="width:80px;display:block;" alt="<?php echo esc_attr(__('Netatmo - Weather station', 'live-weather-station'));?>" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_netatmo_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="netatmohc" class="actionable"><img style="width:80px;display:block;" alt="<?php echo esc_attr(__('Netatmo - Healthy Home Coach', 'live-weather-station'));?>" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_netatmo_hc_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="weatherflow" class="actionable"><img style="width:80px;display:block;" alt="<?php echo esc_attr(__('WeatherFlow - Weather station', 'live-weather-station'));?>" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_weatherflow_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="pioupiou" class="actionable"><img style="width:80px;display:block;" alt="<?php echo esc_attr(__('Pioupiou - Sensor', 'live-weather-station'));?>" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_piou_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="weatherlink" class="actionable"><img style="width:80px;display:block;" alt="<?php echo esc_attr(__('WeatherLink - Weather station', 'live-weather-station'));?>" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_weatherlink_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="thingspeak" class="actionable"><img style="width:80px;display:block;" alt="<?php echo esc_attr(__('ThingSpeak - Channel', 'live-weather-station'));?>" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_thingspeak_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="loc" class="actionable"><img style="width:80px;display:block;" alt="<?php echo esc_attr(__('Location', 'live-weather-station'));?>" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_loc_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="ambient" class="actionable"><img style="width:80px;display:block;" alt="<?php echo esc_attr(__('Ambient - Weather station', 'live-weather-station'));?>" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_ambient_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="real" class="actionable"><img style="width:80px;display:block;" alt="<?php echo esc_attr(wp_strip_all_tags(__('Add a station via <em>realtime</em> file', 'live-weather-station')));?>" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_real_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="raw" class="actionable"><img style="width:80px;display:block;" alt="<?php echo esc_attr(wp_strip_all_tags(__('Add a station via <em>clientraw</em> file', 'live-weather-station')));?>" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_raw_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="txt" class="actionable"><img style="width:80px;display:block;" alt="<?php echo esc_attr(wp_strip_all_tags(__('Add a station via <em>stickertags</em> file', 'live-weather-station')));?>" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_txt_color_logo()));?>" /></button></div>
            </div>
        </div>
        <div id="major-publishing-actions">
            <div id="tip-text" aria-live="polite">&nbsp;</div>
            <div class="clear"></div>
        </div>
    </div>
    <script language="javascript" type="text/javascript">
        jQuery(document).ready(function($) {
            $(".actionable").mouseout(function() {
                $("#tip-text").html("&nbsp;");
            });
            // Keyboard users get the same hint as mouse users.
            $(".actionable").on("focus", function() {
                $(this).trigger("mouseover");
            }).on("blur", function() {
                $(this).trigger("mouseout");
            });
            $("#netatmo").mouseover(function() {
                $("#tip-text").html(<?php echo Guard::js($netatmo_s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#netatmo").click(function() {
                window.open(<?php echo Guard::js($netatmo_l); ?>, <?php echo Guard::js($netatmo_t); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#netatmohc").mouseover(function() {
                $("#tip-text").html(<?php echo Guard::js($netatmo_hc_s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#netatmohc").click(function() {
                window.open(<?php echo Guard::js($netatmo_hc_l); ?>, <?php echo Guard::js($netatmo_hc_t); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#weatherflow").mouseover(function() {
                $("#tip-text").html(<?php echo Guard::js($wflw_s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#weatherflow").click(function() {
                window.open(<?php echo Guard::js($wflw_l); ?>, <?php echo Guard::js($wflw_t); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#pioupiou").mouseover(function() {
                $("#tip-text").html(<?php echo Guard::js($piou_s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#pioupiou").click(function() {
                window.open(<?php echo Guard::js($piou_l); ?>, <?php echo Guard::js($piou_t); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#ambient").mouseover(function() {
                $("#tip-text").html(<?php echo Guard::js($ambient_s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#ambient").click(function() {
                window.open(<?php echo Guard::js($ambient_l); ?>, <?php echo Guard::js($ambient_t); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#loc").mouseover(function() {
                $("#tip-text").html(<?php echo Guard::js($loc_s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#loc").click(function() {
                window.open(<?php echo Guard::js($loc_l); ?>, <?php echo Guard::js($loc_t); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#real").mouseover(function() {
                $("#tip-text").html(<?php echo Guard::js($real_s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#real").click(function() {
                window.open(<?php echo Guard::js($real_l); ?>, <?php echo Guard::js($real_t); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#raw").mouseover(function() {
                $("#tip-text").html(<?php echo Guard::js($raw_s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#raw").click(function() {
                window.open(<?php echo Guard::js($raw_l); ?>, <?php echo Guard::js($raw_t); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#txt").mouseover(function() {
                $("#tip-text").html(<?php echo Guard::js($txt_s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#txt").click(function() {
                window.open(<?php echo Guard::js($txt_l); ?>, <?php echo Guard::js($txt_t); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#weatherlink").mouseover(function() {
                $("#tip-text").html(<?php echo Guard::js($wlink_s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#weatherlink").click(function() {
                window.open(<?php echo Guard::js($wlink_l); ?>, <?php echo Guard::js($wlink_t); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#thingspeak").mouseover(function() {
                $("#tip-text").html(<?php echo Guard::js($thsp_s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
            $("#thingspeak").click(function() {
                window.open(<?php echo Guard::js($thsp_l); ?>, <?php echo Guard::js($thsp_t); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>);
            });
        });
    </script>
</div>