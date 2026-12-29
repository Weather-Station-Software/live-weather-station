<?php
/**
 * @since 3.0.0
 */

use WeatherStation\System\Output\Guard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables are local.
$purge_warning = sprintf( /* translators: %s: name of the plugin */ __('All the data collected by %s for the stations will be deleted. Is this really what you want?', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME );
// The confirmation is asked before any other click handler (the one of the resynchronization disables the buttons).
$purge_confirm = ' onclick="if (!confirm(' . esc_attr(Guard::js($purge_warning)) . ')) {event.stopImmediatePropagation(); return false;}"';
$cache_warning = sprintf( /* translators: %s: name of the plugin */ __('The %s event log will be purged. Is this really what you want?', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME );

// The buttons which delete something send a form: a link can be followed again from the history or by a prefetch.
foreach (array('purge-data' => 'purge-data', 'sync-data' => 'sync-data', 'reset-cache' => 'reset-cache', 'purge-log' => 'reset-log') as $form_action => $form_nonce) { ?>
<form method="post" id="lws-maintenance-<?php echo esc_attr($form_action); ?>" action="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-settings', $form_action, 'maintenance')); ?>"><input type="hidden" name="_wpnonce" value="<?php echo esc_attr(wp_create_nonce($form_nonce)); ?>" /></form>
<?php } ?>

<p>&nbsp;</p>
<p><?php echo esc_html( sprintf( /* translators: %s: name of the plugin */ __('You can restore the layouts and box positions to their defaults for the views used by %s.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME ) );?><br/><em><?php echo esc_html__('To do it, just click on the corresponding button:', 'live-weather-station'); ?></em></p>
<p><a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(live_weather_station_get_admin_page_url('lws-settings', 'reset-dashboard', 'maintenance'), 'reset-dashboard')); ?>"><?php echo esc_html__('Reset Dashboard View', 'live-weather-station');?></a> &nbsp;&nbsp;&nbsp;
    <a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(live_weather_station_get_admin_page_url('lws-settings', 'reset-services', 'maintenance'), 'reset-services')); ?>"><?php echo esc_html__('Reset Services View', 'live-weather-station');?></a> &nbsp;&nbsp;&nbsp;
    <a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(live_weather_station_get_admin_page_url('lws-settings', 'reset-stations', 'maintenance'), 'reset-stations')); ?>"><?php echo esc_html__('Reset Station Views', 'live-weather-station');?></a> &nbsp;&nbsp;&nbsp;
    <a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(live_weather_station_get_admin_page_url('lws-settings', 'reset-analytics', 'maintenance'), 'reset-analytics')); ?>"><?php echo esc_html__('Reset Analytics Views', 'live-weather-station');?></a></p>

<p>&nbsp;</p>
<p><?php echo esc_html( sprintf( /* translators: %s: name of the plugin */ __('You can delete all data collected for the stations added in %s and wait for scheduled resynchronization, or you can force resynchronization just after deletion.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME ) );?><br/><em><?php echo esc_html__('To do it, just click on the corresponding button:', 'live-weather-station'); ?></em></p>
<p><button type="submit" form="lws-maintenance-purge-data" class="button button-primary"<?php echo $purge_confirm; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a safe JS literal. ?>><?php echo esc_html__('Purge Only', 'live-weather-station');?></button> &nbsp;&nbsp;&nbsp; <button type="submit" form="lws-maintenance-sync-data" id="link-sync" class="button button-primary"<?php echo $purge_confirm; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a safe JS literal. ?>><?php echo esc_html__('Purge & Resynchronize', 'live-weather-station');?></button> &nbsp;&nbsp;&nbsp;
    <span id="span-sync" style="display: none;"><i class="<?php echo esc_attr( LIVE_WEATHER_STATION_FAS );?> fa-cog fa-spin fa-lg fa-fw"></i>&nbsp;<strong><?php echo esc_html__('Synchronization in progress, please wait', 'live-weather-station');?>&hellip;</strong></span></p>

<p>&nbsp;</p>
<p><?php echo esc_html( sprintf( /* translators: %s: name of the plugin */ __('Finally, you can reset some subsystems of %s if something goes wrong.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME ) );?><br/><em><?php echo esc_html__('To do it, just click on the corresponding button:', 'live-weather-station'); ?></em></p>
<p><button type="submit" form="lws-maintenance-reset-cache" class="button button-primary"><?php echo esc_html__('Invalidate Cache', 'live-weather-station');?></button> &nbsp;&nbsp;&nbsp;
    <button type="submit" form="lws-maintenance-purge-log" class="button button-primary" onclick="return confirm(<?php echo esc_attr(Guard::js($cache_warning)); ?>);"><?php echo esc_html__('Purge Event Log', 'live-weather-station');?></button></p>

<p>&nbsp;</p>
<hr />
<h2><?php echo esc_html__('Configuration', 'live-weather-station');?></h2>
<p><?php echo esc_html( sprintf( /* translators: %s: name of the plugin */ __('If you want to back up your configuration or replicate it on another server, you can export the configuration of %s from here.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME ) );?><br/><em><?php echo esc_html__('To export all settings, station configuration and map definitions, just click on the following button:', 'live-weather-station'); ?></em></p>
    <a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(live_weather_station_get_admin_page_url('lws-settings', 'export-configuration', 'maintenance'), 'export-configuration')); ?>"><?php echo esc_html__('Export Configuration', 'live-weather-station');?></a></p>
<p><em><?php echo esc_html__('API keys, tokens and passwords are not included in this export. If you really need them (for example to move the site to another server), you can include them explicitly, but keep the resulting file private and delete it as soon as it is imported:', 'live-weather-station'); ?></em><br/>
    <a class="button" href="<?php echo esc_url(wp_nonce_url(add_query_arg('include-credentials', '1', live_weather_station_get_admin_page_url('lws-settings', 'export-configuration', 'maintenance')), 'export-configuration-credentials')); ?>"><?php echo esc_html__('Export Configuration with Credentials', 'live-weather-station');?></a></p>
