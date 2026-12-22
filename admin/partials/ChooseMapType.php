<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.7.0
 */

use WeatherStation\UI\SVG\Handling as SVG;
use WeatherStation\System\Output\Guard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
if (get_option('live_weather_station_windy_apikey') != '') {
    $windy_s = ucfirst(__('a full featured map from Windy.com with many weather layers and animations.', 'live-weather-station'));
    $windy_l = add_query_arg('_wpnonce', wp_create_nonce('lws-new-map-windy'), live_weather_station_get_admin_page_url('lws-maps', 'form', 'add-edit', 'windy'));
    $windy_t = '_self';
}
else {
    $windy_s = __('To add a map of this type, you need to set a Windy API key. To set it, click on this logo to be redirected to the services settings.', 'live-weather-station');
    $windy_l = live_weather_station_get_admin_page_url('lws-settings', null, 'services');
    $windy_t = ((bool)get_option('live_weather_station_redirect_internal_links') ? '_blank' : '_self');
}

if (get_option('live_weather_station_owm_apikey') != '') {
    $owm_s = ucfirst(__('a full featured map from OpenWeatherMap with many weather and agricultural layers.', 'live-weather-station'));
    $owm_l = add_query_arg('_wpnonce', wp_create_nonce('lws-new-map-openweathermap'), live_weather_station_get_admin_page_url('lws-maps', 'form', 'add-edit', 'openweathermap'));
    $owm_t = '_self';
}
else {
    $owm_s = __('To add a map of this type, you need to set an OpenWeatherMap API key. To set it, click on this logo to be redirected to the services settings.', 'live-weather-station');
    $owm_l = live_weather_station_get_admin_page_url('lws-settings', null, 'services');
    $owm_t = ((bool)get_option('live_weather_station_redirect_internal_links') ? '_blank' : '_self');
}

if (get_option('live_weather_station_mapbox_apikey') != '') {
    $mapbox_s = ucfirst(sprintf(/* translators: %s: name of the map provider, Mapbox */ __('a beautiful static map from %s, powered by OpenStreetMap, with many overlays to choose from.', 'live-weather-station'), 'Mapbox'));
    $mapbox_l = add_query_arg('_wpnonce', wp_create_nonce('lws-new-map-mapbox'), live_weather_station_get_admin_page_url('lws-maps', 'form', 'add-edit', 'mapbox'));
    $mapbox_t = '_self';
}
else {
    $mapbox_s = __('To add a map of this type, you need to set a Mapbox API key. To set it, click on this logo to be redirected to the services settings.', 'live-weather-station');
    $mapbox_l = live_weather_station_get_admin_page_url('lws-settings', null, 'services');
    $mapbox_t = ((bool)get_option('live_weather_station_redirect_internal_links') ? '_blank' : '_self');
}

if (get_option('live_weather_station_maptiler_apikey') != '') {
    $maptiler_s = ucfirst(sprintf(/* translators: %s: name of the map provider, Maptiler */ __('a beautiful static map from %s, powered by OpenStreetMap, with many overlays to choose from.', 'live-weather-station'), 'Maptiler'));
    $maptiler_l = add_query_arg('_wpnonce', wp_create_nonce('lws-new-map-maptiler'), live_weather_station_get_admin_page_url('lws-maps', 'form', 'add-edit', 'maptiler'));
    $maptiler_t = '_self';
}
else {
    $maptiler_s = __('To add a map of this type, you need to set a Maptiler API key. To set it, click on this logo to be redirected to the services settings.', 'live-weather-station');
    $maptiler_l = live_weather_station_get_admin_page_url('lws-settings', null, 'services');
    $maptiler_t = ((bool)get_option('live_weather_station_redirect_internal_links') ? '_blank' : '_self');
}

if (get_option('live_weather_station_thunderforest_apikey') != '') {
    $thunderforest_s = ucfirst(sprintf(/* translators: %s: name of the map provider, Thunderforest */ __('a beautiful static map from %s, powered by OpenStreetMap, with many overlays to choose from.', 'live-weather-station'), 'Thunderforest'));
    $thunderforest_l = add_query_arg('_wpnonce', wp_create_nonce('lws-new-map-thunderforest'), live_weather_station_get_admin_page_url('lws-maps', 'form', 'add-edit', 'thunderforest'));
    $thunderforest_t = '_self';
}
else {
    $thunderforest_s = __('To add a map of this type, you need to set a Thunderforest API key. To set it, click on this logo to be redirected to the services settings.', 'live-weather-station');
    $thunderforest_l = live_weather_station_get_admin_page_url('lws-settings', null, 'services');
    $thunderforest_t = ((bool)get_option('live_weather_station_redirect_internal_links') ? '_blank' : '_self');
}

if (get_option('live_weather_station_stadia_apikey') != '') {
    $stamen_s = ucfirst(sprintf(/* translators: %s: name of the map provider, Stamen */ __('a beautiful static map from %s, powered by OpenStreetMap, with many overlays to choose from.', 'live-weather-station'), 'Stamen'));
    $stamen_l = add_query_arg('_wpnonce', wp_create_nonce('lws-new-map-stamen'), live_weather_station_get_admin_page_url('lws-maps', 'form', 'add-edit', 'stamen'));
    $stamen_t = '_self';
}
else {
    $stamen_s = __('To add a map of this type, you need to set a Stadia Maps API key. To set it, click on this logo to be redirected to the services settings.', 'live-weather-station');
    $stamen_l = live_weather_station_get_admin_page_url('lws-settings', null, 'services');
    $stamen_t = ((bool)get_option('live_weather_station_redirect_internal_links') ? '_blank' : '_self');
}

?>

<div id="normal-sortables" class="meta-box-sortables ui-sortable" style="overflow: hidden;">
    <div id="add-map" class="postbox ">
        <h3 class="hndle" style="cursor:default;"><span><?php esc_html_e('Please, select the type of map you want to add', 'live-weather-station' );?>&hellip;</span></h3>
        <div style="width: 100%;text-align: center;padding: 0px;" class="inside">
            <div style="display:flex;flex-direction:row;flex-wrap:wrap;">
                <style>
                    button.actionable {padding:0;margin:0;font:inherit;line-height:0;}
                    button.actionable:focus-visible {outline:2px solid #2271b1;outline-offset:2px;}
                    .actionable:hover {border-radius:6px;cursor:pointer; -moz-transition: all .2s ease-in; -o-transition: all .2s ease-in; -webkit-transition: all .2s ease-in; transition: all .2s ease-in; background: #f5f5f5;border:1px solid #e0e0e0;}
                    .actionable {border-radius:6px;cursor:pointer; -moz-transition: all .5s ease-in; -o-transition: all .5s ease-in; -webkit-transition: all .5s ease-in; transition: all .5s ease-in; background: transparent;border:1px solid transparent;}
                </style>
                <div style="flex:auto;padding:14px;"><button type="button" id="owm" class="actionable"><img style="width:80px;display:block;" alt="OpenWeatherMap" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_owm_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="mapbox" class="actionable"><img style="width:80px;display:block;" alt="Mapbox" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_mapbox_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="maptiler" class="actionable"><img style="width:80px;display:block;" alt="MapTiler" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_maptiler_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="stamen" class="actionable"><img style="width:80px;display:block;" alt="Stamen (Stadia Maps)" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_stamen_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="thunderforest" class="actionable"><img style="width:80px;display:block;" alt="Thunderforest" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_thunderforest_color_logo()));?>" /></button></div>
                <div style="flex:auto;padding:14px;"><button type="button" id="windy" class="actionable"><img style="width:80px;display:block;" alt="Windy" src="<?php echo esc_attr(set_url_scheme(SVG::get_base64_windy_color_logo()));?>" /></button></div>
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
            $("#windy").mouseover(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                $("#tip-text").html(<?php echo Guard::js($windy_s); ?>);
            });
            $("#windy").click(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                window.open(<?php echo Guard::js($windy_l); ?>, <?php echo Guard::js($windy_t); ?>);
            });
            $("#stamen").mouseover(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                $("#tip-text").html(<?php echo Guard::js($stamen_s); ?>);
            });
            $("#stamen").click(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                window.open(<?php echo Guard::js($stamen_l); ?>, <?php echo Guard::js($stamen_t); ?>);
            });
            $("#thunderforest").mouseover(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                $("#tip-text").html(<?php echo Guard::js($thunderforest_s); ?>);
            });
            $("#thunderforest").click(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                window.open(<?php echo Guard::js($thunderforest_l); ?>, <?php echo Guard::js($thunderforest_t); ?>);
            });
            $("#mapbox").mouseover(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                $("#tip-text").html(<?php echo Guard::js($mapbox_s); ?>);
            });
            $("#mapbox").click(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                window.open(<?php echo Guard::js($mapbox_l); ?>, <?php echo Guard::js($mapbox_t); ?>);
            });
            $("#maptiler").mouseover(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                $("#tip-text").html(<?php echo Guard::js($maptiler_s); ?>);
            });
            $("#maptiler").click(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                window.open(<?php echo Guard::js($maptiler_l); ?>, <?php echo Guard::js($maptiler_t); ?>);
            });
            $("#owm").mouseover(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                $("#tip-text").html(<?php echo Guard::js($owm_s); ?>);
            });
            $("#owm").click(function() {
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a wp_json_encode() literal with JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT, safe inside an inline script ?>
                window.open(<?php echo Guard::js($owm_l); ?>, <?php echo Guard::js($owm_t); ?>);
            });
        });
    </script>
</div>