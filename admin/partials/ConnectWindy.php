<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.7.0
 */

use WeatherStation\System\Output\Guard;

use WeatherStation\System\Help\InlineHelp;
use WeatherStation\Utilities\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$settings = new Settings();
$windy_plan = $settings->get_windy_plan_array();

$current_plan = get_option('live_weather_station_windy_plan');
$has_key = (get_option('live_weather_station_windy_apikey') != '');
$plan_name = '';
foreach ($windy_plan as $plan) {
    if ($current_plan==$plan[0]) {
        $plan_name = $plan[1];
    }
}
$target = ((bool)get_option('live_weather_station_redirect_internal_links') ? ' target="_blank" rel="noopener noreferrer" ' : '');
$warning = __('All the maps associated to this service will no longer be displayed.', 'live-weather-station');

?>

<form action="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-settings', null, 'services')); ?>" method="POST">
    <input type="hidden" name="action" value="manage-connection" />
    <input type="hidden" name="service" value="Windy" />
    <input type="hidden" name="option_page" value="services" />
    <?php wp_nonce_field('Windy', '_wpnonce', true ); ?>
    <div class="inside" style="padding: 11px;">
        <table cellspacing="0" class="lws-settings">
            <tbody>
            <?php if (!$has_key) { ?>
                <tr>
                    <th class="lws-login" width="20%" align="left" scope="row"><label for="key"><?php esc_html_e('API key', 'live-weather-station');?></label></th>
                    <td width="2%"></td>
                    <td align="left">
                        <span class="login"><input id="key" name="key" type="text" size="20" value="" class="regular-text"></span>
                    </td>
                </tr>
                <tr>
                    <th class="lws-password" width="20%" align="left" scope="row"><label for="windy-plan"><?php esc_html_e('API plan', 'live-weather-station');?></label></th>
                    <td width="2%"></td>
                    <td align="left">
                        <span class="select-option">
                            <select class="option-at-100" id="windy-plan" name="plan">
                                <?php foreach ($windy_plan as $plan) { ?>
                                    <option value="<?php echo esc_attr($plan[0]) ?>"<?php selected($current_plan, $plan[0]); ?>><?php echo esc_html($plan[1]) ?></option>
                                <?php } ?>
                            </select>
                        </span>
                    </td>
                </tr>
            <?php } else {?>
                <tr>
                    <th class="lws-login" width="20%" align="left" scope="row"><?php esc_html_e('Status', 'live-weather-station');?></th>
                    <td width="2%"></td>
                    <td align="left">
                        <span><?php esc_html_e('Up and running' ,'live-weather-station');?> (<a href="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-events', null, null, 'Windy')); ?>"<?php echo $target; ?>><?php echo esc_html(live_weather_station_lcfirst(__('See events log', 'live-weather-station'))); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $target is either an empty string or the literal ' target="_blank" rel="noopener noreferrer" ' set at the top of this template. ?></a>)</span>
                    </td>
                </tr>
                <tr>
                    <th class="lws-login" width="20%" align="left" scope="row"><?php esc_html_e('API plan', 'live-weather-station');?></th>
                    <td width="2%"></td>
                    <td align="left">
                        <span><?php echo esc_html($plan_name) ?> (<?php echo InlineHelp::get(-35, '%s', __('get details', 'live-weather-station')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- InlineHelp builds links to fixed weather.station.software addresses from its own tables, the anchor text and message are translated literals passed by this template. ?>)</span>
                    </td>
                </tr>
            <?php } ?>
            <?php echo live_weather_station_config_credential_row('live_weather_station_windy_apikey'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the row is built from esc_html() and wp_kses() in live_weather_station_config_credential_row() ?>
            </tbody>
        </table>
        <p class="description" style="margin-top:10px;"><?php esc_html_e('A Windy Professional key is required for a site in production: the free "Testing" version of the Windy API is not allowed in production.', 'live-weather-station');?></p>
    </div>
    <?php if (!$has_key) { ?>
        <div id="major-publishing-actions">
            <div id="publishing-action">
                <div id="delete-action" style="text-align: right; padding-right: 14px;height: 0px;">
                    <span id="windy-span-sync" style="display: none;"><i class="<?php echo esc_attr( LIVE_WEATHER_STATION_FAS );?> fa-cog fa-spin fa-lg fa-fw"></i>&nbsp;<strong><?php echo esc_html__('Connecting to service, please wait', 'live-weather-station');?>&hellip;</strong></span>
                </div>
                <input type="submit" name="connect" id="windy-connect" class="button button-primary" value="<?php esc_attr_e('Connect', 'live-weather-station');?>">
            </div>
            <div class="clear"></div>
        </div>
    <?php } else {?>
        <div id="major-publishing-actions">
            <div id="publishing-action">
                <?php if (live_weather_station_credential_from_config('live_weather_station_windy_apikey') === null) { ?><input type="submit" name="reconnect" id="windy-reconnect" class="button button-primary" value="<?php esc_attr_e('Change', 'live-weather-station');?>"><?php } ?>
                <div id="delete-action" style="text-align: right; padding-right: 14px;height: 0px;">
                    <span id="windy-span-sync" style="display: none;"><i class="<?php echo esc_attr( LIVE_WEATHER_STATION_FAS );?> fa-cog fa-spin fa-lg fa-fw"></i>&nbsp;<strong><?php echo esc_html__('Disconnecting from service, please wait', 'live-weather-station');?>&hellip;</strong></span>
                </div>
                <?php if (live_weather_station_credential_from_config('live_weather_station_windy_apikey') === null) { ?><input type="submit" name="disconnect" id="windy-disconnect" class="button button-primary" onclick="lws_windy_confirmation = confirm(<?php echo Guard::js($warning); ?>); return lws_windy_confirmation;" value="<?php esc_attr_e('Disconnect', 'live-weather-station'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a JSON encoded JS literal (wp_json_encode with the HEX_TAG, HEX_AMP, HEX_APOS and HEX_QUOT flags), safe inside an inline script or an HTML attribute. ?>"><?php } ?>
            </div>
            <div class="clear"></div>
        </div>
    <?php } ?>
</form>