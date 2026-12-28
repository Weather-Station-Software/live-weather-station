<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.0.0
 */

use WeatherStation\System\Output\Guard;

use WeatherStation\System\Help\InlineHelp;
use WeatherStation\Utilities\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$settings = new Settings();
$owm_plan = $settings->get_owm_plan_array();

$plan_name = '';
foreach ($owm_plan as $plan) {
    if (get_option('live_weather_station_owm_plan')==$plan[0]) {
        $plan_name = $plan[1];
    }
}
$target = ((bool)get_option('live_weather_station_redirect_internal_links') ? ' target="_blank" rel="noopener noreferrer" ' : '');
$warning = sprintf( /* translators: %s: name of the plugin */ __('All stations associated to this service will be removed from %s.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME );

?>

<form action="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-settings', null, 'services')); ?>" method="POST">
    <input type="hidden" name="action" value="manage-connection" />
    <input type="hidden" name="service" value="OpenWeatherMap" />
    <input type="hidden" name="option_page" value="services" />
    <?php wp_nonce_field('OpenWeatherMap', '_wpnonce', true ); ?>
    <div class="inside" style="padding: 11px;">
        <table cellspacing="0" class="lws-settings">
            <tbody>
            <?php if (get_option('live_weather_station_owm_apikey') == '') { ?>
                <tr>
                    <th class="lws-login" width="20%" align="left" scope="row"><label for="owm-key"><?php esc_html_e('API key', 'live-weather-station');?></label></th>
                    <td width="2%"/>
                    <td align="left">
                        <span class="login"><input id="owm-key" name="key" type="password" size="20" value="" class="regular-text" autocomplete="off" spellcheck="false"></span>
                    </td>
                </tr>
                <tr>
                    <th class="lws-password" width="20%" align="left" scope="row"><label for="owm-plan"><?php esc_html_e('API plan', 'live-weather-station');?></label></th>
                    <td width="2%"/>
                    <td align="left">
                        <span class="select-option">
                            <select class="option-at-100" id="owm-plan" name="plan">
                                <?php foreach ($owm_plan as $plan) { ?>
                                    <option value="<?php echo esc_attr($plan[0]) ?>"<?php if (get_option('live_weather_station_owm_plan')==$plan[0]):?> selected="selected"<?php endif;?>><?php echo esc_html($plan[1]) ?></option>;
                                <?php } ?>
                            </select>
                        </span>
                    </td>
                </tr>
                <?php if (live_weather_station_credential_from_config('live_weather_station_owm_tiles_apikey') === null) { ?>
                <tr>
                    <th class="lws-login" width="20%" align="left" scope="row"><label for="owm-tiles-key"><?php esc_html_e('Key for the maps', 'live-weather-station');?></label></th>
                    <td width="2%"/>
                    <td align="left">
                        <span class="login"><input id="owm-tiles-key" name="tiles_key" type="password" size="20" value="" class="regular-text" autocomplete="off" spellcheck="false"></span>
                    </td>
                </tr>
                <tr>
                    <td colspan="3">
                        <p class="description"><?php esc_html_e('Optional. The maps send their key to every visitor. Create a second key in your OpenWeatherMap account for the maps, so that the key of the collection stays private. Without it, the maps use the API key.', 'live-weather-station');?></p>
                    </td>
                </tr>
                <?php } ?>
            <?php } else {?>
                <tr>
                    <th class="lws-login" width="20%" align="left" scope="row"><?php esc_html_e('Status', 'live-weather-station');?></th>
                    <td width="2%"/>
                    <td align="left">
                        <span><?php esc_html_e('Up and running' ,'live-weather-station');?> (<a href="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-events', null, null, 'OpenWeatherMap')); ?>"<?php echo $target; ?>><?php echo esc_html(live_weather_station_lcfirst(__('See events log', 'live-weather-station'))); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $target is built above from the plugin option and fixed attribute text ?></a>)</span>
                    </td>
                </tr>
                <tr>
                    <th class="lws-login" width="20%" align="left" scope="row"><?php esc_html_e('API plan', 'live-weather-station');?></th>
                    <td width="2%"/>
                    <td align="left">
                        <span><?php echo esc_html($plan_name) ?> (<?php echo InlineHelp::get(-3, '%s', __('get details', 'live-weather-station')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- InlineHelp::get() builds an anchor from a fixed plugin URL; the anchor text is a plugin translated string ?>)</span>
                    </td>
                </tr>
                <tr>
                    <th class="lws-login" width="20%" align="left" scope="row"><?php esc_html_e('Key for the maps', 'live-weather-station');?></th>
                    <td width="2%"/>
                    <td align="left">
                        <span><?php echo esc_html((string)get_option('live_weather_station_owm_tiles_apikey', '') !== '' ? __('dedicated key', 'live-weather-station') : __('the API key', 'live-weather-station')); ?></span>
                    </td>
                </tr>
                <?php if ((string)get_option('live_weather_station_owm_tiles_apikey', '') === '') { ?>
                <tr>
                    <td colspan="3">
                        <p class="description"><?php esc_html_e('The maps send the API key to every visitor, who can then use it. To keep it private, change the connection and add a key for the maps, created in your OpenWeatherMap account.', 'live-weather-station');?></p>
                    </td>
                </tr>
                <?php } ?>
            <?php } ?>
            <?php echo live_weather_station_config_credential_row('live_weather_station_owm_apikey'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the row is built from esc_html() and wp_kses() in live_weather_station_config_credential_row() ?>
            <?php echo live_weather_station_config_credential_row('live_weather_station_owm_tiles_apikey'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the row is built from esc_html() and wp_kses() in live_weather_station_config_credential_row() ?>
            </tbody>
        </table>
    </div>
    <?php if (get_option('live_weather_station_owm_apikey') == '') { ?>
        <div class="lws-service-actions">
            <div class="lws-service-actions-buttons">
                <input type="submit" name="connect" id="owm-connect" class="button button-primary" value="<?php esc_attr_e('Connect', 'live-weather-station');?>">
            </div>
        </div>
    <?php } else {?>
        <div class="lws-service-actions">
            <div class="lws-service-actions-buttons">
                <?php if (live_weather_station_credential_from_config('live_weather_station_owm_apikey') === null) { ?><input type="submit" name="reconnect" id="owm-reconnect" class="button button-primary" value="<?php esc_attr_e('Change', 'live-weather-station');?>"><?php } ?>
                <?php if (live_weather_station_credential_from_config('live_weather_station_owm_apikey') === null) { ?><input type="submit" name="disconnect" id="owm-disconnect" class="button" onclick="lws_owm_confirmation = confirm(<?php echo esc_attr(Guard::js($warning)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() encodes the string with wp_json_encode() and JSON_HEX_TAG|AMP|APOS|QUOT, safe in an inline attribute ?>); return lws_owm_confirmation;" value="<?php esc_attr_e('Disconnect', 'live-weather-station');?>"><?php } ?>
            </div>
        </div>
    <?php } ?>
</form>