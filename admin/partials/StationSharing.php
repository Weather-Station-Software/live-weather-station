<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.0.0
 */

use WeatherStation\System\Output\Guard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$service = Guard::token($service, '');
$warning = sprintf(/* translators: %s: plugin name */ __('%s will stop sending data from the station to this service.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME);

?>

<form name="<?php echo esc_attr($service); ?>-share-form" id="<?php echo esc_attr($service); ?>-share-form" action="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-stations', 'manage', 'view', 'station', false, $station['guid'])); ?>" method="POST" style="margin:0px;padding:0px;">
    <input type="hidden" name="guid" value="<?php echo esc_attr($station['guid']); ?>" />
    <?php wp_nonce_field('edit-station', '_wpnonce', false ); ?>
    <div class="inside" style="padding: 11px;">
        <?php if (!$connected && $service === 'owm') { ?>
            <p style="margin-top:0;"><?php esc_html_e('The station is sent with the OpenWeatherMap API key of the site (Settings > Services), with no user and no password. It is registered in your OpenWeather account at the first upload.', 'live-weather-station'); ?></p>
            <?php if (!empty($needs_key)) { ?>
                <p><strong><?php esc_html_e('Add an OpenWeatherMap API key in Settings > Services first.', 'live-weather-station'); ?></strong></p>
            <?php } ?>
        <?php } elseif (!$connected) { ?>
            <table cellspacing="0" class="lws-settings">
                <tbody>
                    <tr>
                        <th class="lws-login" width="38%" align="left" scope="row"><label for="<?php echo esc_attr($service); ?>-user"><?php echo esc_html($f1);?></label></th>
                        <td width="2%"></td>
                        <td align="left">
                            <span class="login"><input required id="<?php echo esc_attr($service); ?>-user" name="user" type="text" size="40" value="<?php echo esc_attr($user);?>" class="regular-text"></span>
                        </td>
                    </tr>
                    <tr>
                        <th class="lws-password" width="38%" align="left" scope="row"><label for="<?php echo esc_attr($service); ?>-password"><?php echo esc_html($f2);?></label></th>
                        <td width="2%"></td>
                        <td align="left">
                            <span class="password"><input required id="<?php echo esc_attr($service); ?>-password" name="password" type="password" size="40" value="" autocomplete="new-password" class="regular-text"></span>
                        </td>
                    </tr>
                </tbody>
            </table>
        <?php } else {?>
            <div style="margin-bottom: 10px;">
                <span><i style="color:#999" class="<?php echo esc_attr(LIVE_WEATHER_STATION_FAS);?> fa-lg fa-fw fa-share-alt" aria-hidden="true"></i>&nbsp;<?php echo wp_kses_post($shared); ?></span>
            </div>
        <?php } ?>
    </div>
    <?php if (!$connected) { ?>
        <div id="major-publishing-actions">
            <div id="publishing-action">
                <div id="delete-action" style="text-align: right; padding-right: 14px;height: 0px;">
                    <span id="<?php echo esc_attr($service); ?>-span-sync" style="display: none;"><i class="<?php echo esc_attr(LIVE_WEATHER_STATION_FAS);?> fa-cog fa-spin fa-lg fa-fw"></i>&nbsp;<strong><?php esc_html_e('Activating data sharing, please wait', 'live-weather-station');?>&hellip;</strong></span>
                </div>
                <input type="submit" name="<?php echo esc_attr($service); ?>-share" id="<?php echo esc_attr($service); ?>-share" class="button button-primary"<?php echo (!empty($needs_key) ? ' disabled' : ''); ?> value="<?php esc_attr_e('Connect', 'live-weather-station');?>">
            </div>
            <div class="clear"></div>
        </div>
    <?php } else {?>
        <div id="major-publishing-actions">
            <div id="publishing-action">
                <div id="delete-action" style="text-align: right; padding-right: 14px;height: 0px;">
                    <span id="<?php echo esc_attr($service); ?>-span-sync" style="display: none;"><i class="<?php echo esc_attr(LIVE_WEATHER_STATION_FAS);?> fa-cog fa-spin fa-lg fa-fw"></i>&nbsp;<strong><?php esc_html_e('Deactivating data sharing, please wait', 'live-weather-station');?>&hellip;</strong></span>
                </div>
                <input type="submit" name="<?php echo esc_attr($service); ?>-unshare" id="<?php echo esc_attr($service); ?>-unshare" class="button button-primary" onclick="lws_<?php echo esc_attr(preg_replace('/[^A-Za-z0-9_]/', '_', (string)$service)); ?>_confirmation = confirm(<?php echo esc_attr(Guard::js($warning)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() encodes with JSON_HEX_QUOT, JSON_HEX_AMP, JSON_HEX_APOS and JSON_HEX_TAG, so the literal is safe inside an HTML attribute and no quote can end it ?>); return lws_<?php echo esc_attr(preg_replace('/[^A-Za-z0-9_]/', '_', (string)$service)); ?>_confirmation;" value="<?php esc_attr_e('Disconnect', 'live-weather-station');?>">
            </div>
            <div class="clear"></div>
        </div>
    <?php } ?>
</form>