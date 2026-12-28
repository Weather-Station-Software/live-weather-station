<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 4.0.0
 */

use WeatherStation\System\Output\Guard;

use WeatherStation\System\Help\InlineHelp;
use WeatherStation\Utilities\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$settings = new Settings();
$warning = __('All the maps associated to this service will no longer be displayed.', 'live-weather-station');
$target = ((bool)get_option('live_weather_station_redirect_internal_links') ? ' target="_blank" rel="noopener noreferrer" ' : '');
?>

<form action="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-settings', null, 'services')); ?>" method="POST">
    <input type="hidden" name="action" value="manage-connection" />
    <input type="hidden" name="service" value="Stadia" />
    <input type="hidden" name="option_page" value="services" />
    <?php wp_nonce_field('Stadia', '_wpnonce', true ); ?>
    <div class="inside" style="padding: 11px;">
        <table cellspacing="0" class="lws-settings">
            <tbody>
            <?php if (get_option('live_weather_station_stadia_apikey') == '') { ?>
                <tr>
                    <th class="lws-login" width="20%" align="left" scope="row"><label for="stadia-key"><?php esc_html_e('API key', 'live-weather-station');?></label></th>
                    <td width="2%"/>
                    <td align="left">
                        <span class="login"><input id="stadia-key" name="key" type="password" size="20" value="" class="regular-text" autocomplete="off" spellcheck="false"></span>
                    </td>
                </tr>
            <?php } else {?>
                <tr>
                    <th class="lws-login" width="20%" align="left" scope="row"><?php esc_html_e('Status', 'live-weather-station');?></th>
                    <td width="2%"/>
                    <td align="left">
                        <span><?php esc_html_e('Up and running' ,'live-weather-station');?> (<a href="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-events', null, null, 'Stadia')); ?>"<?php echo $target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $target is set at the top of this file from two fixed attribute literals ?>><?php echo esc_html(live_weather_station_lcfirst(__('See events log', 'live-weather-station'))); ?></a>)</span>
                    </td>
                </tr>
            <?php } ?>
            <?php echo live_weather_station_config_credential_row('live_weather_station_stadia_apikey'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the row is built from esc_html() and wp_kses() in live_weather_station_config_credential_row() ?>
            </tbody>
        </table>
        <p class="description" style="margin-top:10px;"><?php esc_html_e('A Stadia Maps API key is required to display the Stamen maps (terrain, toner and watercolor). Without it, these maps are displayed with OpenStreetMap.', 'live-weather-station');?></p>
    </div>
    <?php if (get_option('live_weather_station_stadia_apikey') == '') { ?>
        <div class="lws-service-actions">
            <div class="lws-service-actions-buttons">
                <input type="submit" name="connect" id="stadia-connect" class="button button-primary" value="<?php esc_attr_e('Connect', 'live-weather-station');?>">
            </div>
        </div>
    <?php } else {?>
        <div class="lws-service-actions">
            <div class="lws-service-actions-buttons">
                <?php if (live_weather_station_credential_from_config('live_weather_station_stadia_apikey') === null) { ?><input type="submit" name="reconnect" id="stadia-reconnect" class="button button-primary" value="<?php esc_attr_e('Change', 'live-weather-station');?>"><?php } ?>
                <?php if (live_weather_station_credential_from_config('live_weather_station_stadia_apikey') === null) { ?><input type="submit" name="disconnect" id="stadia-disconnect" class="button" onclick="lws_stadia_confirmation = confirm(<?php echo esc_attr(Guard::js($warning)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() encodes the value with wp_json_encode() and the JSON_HEX_TAG/AMP/APOS/QUOT flags, so it is safe in an inline script and in an HTML attribute ?>); return lws_stadia_confirmation;" value="<?php esc_attr_e('Disconnect', 'live-weather-station');?>"><?php } ?>
            </div>
        </div>
    <?php } ?>
</form>