<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.§.0
 */

use WeatherStation\System\Output\Guard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$target = ((bool)get_option('live_weather_station_redirect_internal_links') ? ' target="_blank" rel="noopener noreferrer" ' : '');
$warning = sprintf(/* translators: %s: Name of the plugin. */ __('All stations associated to this service will be removed from %s.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME);

?>

<form action="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-settings', null, 'services')); ?>" method="POST" style="margin:0px;padding:0px;">
    <input type="hidden" name="action" value="manage-connection" />
    <input type="hidden" name="service" value="Bloomsky" />
    <input type="hidden" name="option_page" value="services" />
    <?php wp_nonce_field('Bloomsky', '_wpnonce', true ); ?>
    <div class="inside" style="padding: 11px;">
        <table cellspacing="0" class="lws-settings">
            <tbody>
            <?php if (get_option('live_weather_station_bloomsky_connected') == 0) { ?>
                <tr>
                    <th class="lws-login" width="35%" align="left" scope="row"><label for="bloomsky-apikey"><?php esc_html_e('API key', 'live-weather-station');?></label></th>
                    <td width="2%"/>
                    <td align="left">
                        <span class="login"><input id="bloomsky-apikey" name="apikey" type="password" size="20" value="" class="regular-text" autocomplete="off" spellcheck="false"></span>
                    </td>
                </tr>
            <?php } else {?>
                <tr>
                    <th class="lws-login" width="35%" align="left" scope="row"><?php esc_html_e('Status', 'live-weather-station');?></th>
                    <td width="2%"/>
                    <td align="left">
                        <span><?php esc_html_e('Up and running' ,'live-weather-station');?> (<a href="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-events', null, null, 'Bloomsky')); ?>"<?php echo $target; ?>><?php echo esc_html(live_weather_station_lcfirst(__('See events log', 'live-weather-station'))); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $target is either an empty string or the literal ' target="_blank" rel="noopener noreferrer" ' set at the top of this template. ?></a>)</span>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php if (get_option('live_weather_station_bloomsky_connected') == 0) { ?>
        <div class="lws-service-actions">
            <div class="lws-service-actions-buttons">
                <input type="submit" name="connect" id="bloomsky-connect" class="button button-primary" value="<?php esc_attr_e('Connect', 'live-weather-station');?>">
            </div>
        </div>
    <?php } else {?>
        <div class="lws-service-actions">
            <div class="lws-service-actions-buttons">
                <input type="submit" name="reconnect" id="bloomsky-reconnect" class="button button-primary" value="<?php esc_attr_e('Change', 'live-weather-station');?>">
                <input type="submit" name="disconnect" id="bloomsky-disconnect" class="button" onclick="lws_bloomsky_confirmation = confirm(<?php echo esc_attr(Guard::js($warning)); ?>); return lws_bloomsky_confirmation;" value="<?php esc_attr_e('Disconnect', 'live-weather-station'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>">
            </div>
        </div>
    <?php } ?>
</form>